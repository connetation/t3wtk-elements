/*
 * This file is part of the Connetation TYPO3 Web Toolkit - T3WTK.
 *
 * Copyright (c) Connetation Web Engineering GmbH
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

// Backend for renderType "connGridPreview" (GridPreviewElement.php): a live
// diagram of the grid container next to the "Grid layout" palette. It reads
// the palette's select fields and redraws on every change, before saving.
// Class logic mirrors GridLayoutProcessor.php — keep both in sync.

const FIELDS = {
    ratio: 'tx_conn_t3wtk_elements_grid_ratio',
    gutter: 'tx_conn_t3wtk_elements_grid_gutter',
    align: 'tx_conn_t3wtk_elements_grid_align',
    breakpoint: 'tx_conn_t3wtk_elements_grid_breakpoint',
};

const REVERSE_FIELD = 'tx_conn_t3wtk_elements_grid_reverse';

const FIXED_SPANS = {
    conn_grid_3col: [4, 4, 4],
    conn_grid_4col: [3, 3, 3, 3],
    conn_grid_4_8: [4, 8],
    conn_grid_8_4: [8, 4],
};

const BREAKPOINT_PX = { sm: 576, md: 768, lg: 992 };
// Bootstrap g-0 … g-5 (0, .25, .5, 1, 1.5, 3rem), at half scale for the diagram.
const GUTTER_PX = [0, 2, 4, 8, 12, 24];
const RATIOS = [3, 4, 5, 6, 7, 8, 9];

class GridPreview {
    constructor(id) {
        this.root = document.getElementById(id);
        if (!this.root) {
            return;
        }
        this.state = JSON.parse(this.root.dataset.state);
        this.view = 'desktop';
        this.row = this.root.querySelector('[data-row]');
        this.frame = this.root.querySelector('[data-frame]');
        this.hint = this.root.querySelector('[data-hint]');
        this.classes = this.root.querySelector('[data-classes]');
        this.form = this.root.closest('form') || document;

        this.root.querySelectorAll('[data-view]').forEach((button) => {
            button.addEventListener('click', () => {
                this.view = button.dataset.view;
                this.root.querySelectorAll('[data-view]').forEach((b) => {
                    const on = b === button;
                    b.classList.toggle('active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                this.draw();
            });
        });

        Object.values(FIELDS).forEach((field) => {
            const el = this.field(field);
            if (el) {
                el.addEventListener('change', () => this.draw());
            }
        });
        const toggle = this.reverseToggle();
        if (toggle) {
            toggle.addEventListener('change', () => this.draw());
        }

        this.draw();
    }

    field(name) {
        return this.form.querySelector(`[name="${CSS.escape(`${this.state.fieldPrefix}[${name}]`)}"]`);
    }

    // checkboxToggle: the visible checkbox carries the field name in
    // data-formengine-input-name; the hidden input is only synced by FormEngine.
    reverseToggle() {
        const name = `${this.state.fieldPrefix}[${REVERSE_FIELD}]`;
        return this.form.querySelector(`input[type="checkbox"][data-formengine-input-name="${CSS.escape(name)}"]`);
    }

    // Live value from the form; falls back to the saved value when a field is
    // not rendered (e.g. ratio on 3/4-column grids).
    value(key) {
        const el = this.field(FIELDS[key]);
        return el ? el.value : String(this.state[key] ?? '');
    }

    settings() {
        const ratio = parseInt(this.value('ratio'), 10);
        const gutter = parseInt(this.value('gutter'), 10);
        const align = this.value('align');
        const breakpoint = this.value('breakpoint');
        return {
            ratio: RATIOS.includes(ratio) ? ratio : 6,
            gutter: gutter >= 0 && gutter <= 5 ? gutter : 4,
            align: ['start', 'center', 'end'].includes(align) ? align : '',
            breakpoint: BREAKPOINT_PX[breakpoint] ? breakpoint : 'md',
            reverse: this.reverseToggle() ? this.reverseToggle().checked : Boolean(this.state.reverse),
        };
    }

    draw() {
        const s = this.settings();
        const cType = this.state.cType;
        const spans = FIXED_SPANS[cType] || [s.ratio, 12 - s.ratio];
        const reverse = s.reverse && spans.length === 2;
        const mobile = this.view === 'mobile';
        const labels = this.state.labels;

        // Classes, exactly as GridLayoutProcessor renders them.
        const rowClass = ['row', `g-${s.gutter}`].concat(s.align ? [`align-items-${s.align}`] : []).join(' ');
        const colClasses = spans.map((span, i) => {
            const c = ['col-12'];
            if (cType === 'conn_grid_4col' && s.breakpoint !== 'sm') {
                c.push('col-sm-6');
            }
            c.push(`col-${s.breakpoint}-${span}`);
            if (reverse) {
                c.push(`order-${2 - i}`, `order-${s.breakpoint}-${i + 1}`);
            }
            return c.join(' ');
        });

        this.frame.classList.toggle('is-mobile', mobile);
        this.row.style.gap = `${GUTTER_PX[s.gutter]}px`;
        this.row.style.alignItems = { '': 'stretch', start: 'flex-start', center: 'center', end: 'flex-end' }[s.align];

        this.row.replaceChildren(...spans.map((span, i) => {
            const col = document.createElement('div');
            col.className = 'conn-grid-preview__col';
            col.style.flex = mobile ? '1 1 100%' : `0 0 calc((100% - ${GUTTER_PX[s.gutter] * (spans.length - 1)}px) * ${span} / 12)`;
            col.style.order = mobile && reverse ? String(2 - i) : '';

            const head = document.createElement('div');
            head.className = 'conn-grid-preview__col-head';
            head.textContent = `${labels.column} ${i + 1}`;
            const size = document.createElement('span');
            size.className = 'conn-grid-preview__span';
            size.textContent = mobile ? '12/12' : `${span}/12`;
            head.append(' ', size);
            col.append(head);

            const column = this.state.columns[i] || { titles: [], more: 0 };
            const list = document.createElement('ul');
            list.className = 'conn-grid-preview__items';
            if (column.titles.length === 0) {
                const li = document.createElement('li');
                li.className = 'is-empty';
                li.textContent = labels.empty;
                list.append(li);
            } else {
                column.titles.forEach((title) => {
                    const li = document.createElement('li');
                    li.textContent = title;
                    list.append(li);
                });
                if (column.more > 0) {
                    const li = document.createElement('li');
                    li.className = 'is-more';
                    li.textContent = labels.more.replace('%d', column.more);
                    list.append(li);
                }
            }
            col.append(list);

            // Uneven placeholder heights so the vertical alignment is visible.
            const filler = document.createElement('div');
            filler.className = 'conn-grid-preview__filler';
            filler.style.height = `${[56, 24, 40, 16][i % 4]}px`;
            col.append(filler);
            return col;
        }));

        const px = BREAKPOINT_PX[s.breakpoint];
        this.hint.textContent = mobile
            ? labels.stackedBelow.replace('%d', px) + (reverse ? ` · ${labels.reversed}` : '')
            : labels.sideBySideFrom.replace('%d', px);
        this.classes.textContent = [rowClass].concat(colClasses).join('  ·  ');
    }
}

export default GridPreview;
