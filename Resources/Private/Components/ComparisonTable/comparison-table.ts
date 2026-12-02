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

/**
 * Connetation Elements – Comparison Table
 *
 * The table itself is plain HTML/CSS. This adds:
 *  - is-fitting when the table fits its column: the wrapper stops scrolling
 *    horizontally, so the sticky header row can stick to the viewport
 *  - is-overflow-start/-end on the scroll wrapper (right edge fade, shadow
 *    on the pinned feature column) and a one-time nudge hinting that the
 *    table swipes — same cue as the Tabs nav on mobile
 *  - --conn-ct-sticky-top: height of a fixed/sticky navbar, so the sticky
 *    header row ends up below it instead of underneath
 */

class ComparisonTable {

    private static readonly NUDGE_DISTANCE = 64;

    private readonly scroll: HTMLElement | null;
    private readonly table: HTMLTableElement | null;

    constructor(private readonly el: HTMLElement) {
        this.scroll = el.querySelector('.conn-comparison-table__scroll');
        this.table = el.querySelector('.conn-comparison-table__table');
        if (!this.scroll || !this.table) return;
        this.init();
    }

    private init(): void {
        const scroll = this.scroll!;
        const update = () => this.update();

        scroll.addEventListener('scroll', () => this.updateOverflow(), { passive: true });
        const resizeObserver = new ResizeObserver(update);
        resizeObserver.observe(scroll);
        resizeObserver.observe(this.table!);
        update();

        this.initNudge();
    }

    private update(): void {
        const scroll = this.scroll!;
        // The table's width does not depend on the wrapper's overflow, so this
        // also works while is-fitting (overflow: visible) is set.
        const fits = this.table!.offsetWidth <= scroll.clientWidth + 1;
        this.el.classList.toggle('is-fitting', fits);
        // Only a scrolling wrapper needs to be reachable by keyboard.
        if (fits) {
            scroll.removeAttribute('tabindex');
        } else {
            scroll.setAttribute('tabindex', '0');
        }

        const navbar = document.querySelector<HTMLElement>('.navbar.fixed-top, .navbar.sticky-top');
        const navHeight = navbar?.getBoundingClientRect().height ?? 0;
        this.el.style.setProperty('--conn-ct-sticky-top', `${Math.round(navHeight)}px`);

        this.updateOverflow();
    }

    private updateOverflow(): void {
        const scroll = this.scroll!;
        const fitting = this.el.classList.contains('is-fitting');
        const max = scroll.scrollWidth - scroll.clientWidth;
        scroll.classList.toggle('is-overflow-start', !fitting && scroll.scrollLeft > 1);
        scroll.classList.toggle('is-overflow-end', !fitting && scroll.scrollLeft < max - 1);
    }

    /**
     * The first time an overflowing table scrolls fully into view, slide it a
     * little to the left and spring back. Skipped for reduced motion, or once
     * the user has touched the table.
     */
    private initNudge(): void {
        const scroll = this.scroll!;
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        let touched = false;
        const markTouched = () => { touched = true; };
        scroll.addEventListener('pointerdown', markTouched, { once: true });
        scroll.addEventListener('wheel', markTouched, { once: true, passive: true });
        scroll.addEventListener('keydown', markTouched, { once: true });

        const observer = new IntersectionObserver((entries) => {
            if (!entries[0]?.isIntersecting) return;
            observer.disconnect();
            if (touched || !scroll.classList.contains('is-overflow-end')) return;
            window.setTimeout(() => { if (!touched) this.nudge(); }, 400);
        }, { threshold: 0.6 });
        observer.observe(scroll);
    }

    private nudge(): void {
        const scroll = this.scroll!;
        const from = scroll.scrollLeft;
        const distance = Math.min(ComparisonTable.NUDGE_DISTANCE, scroll.scrollWidth - scroll.clientWidth - from);
        const duration = 900;
        const t0 = performance.now();

        // Out with ease-out over the first 40 %, back with ease-in-out after
        const step = (now: number) => {
            const t = Math.min((now - t0) / duration, 1);
            const p = t < 0.4
                ? 1 - (1 - t / 0.4) ** 3
                : 1 - (u => (u < 0.5 ? 2 * u * u : 1 - (-2 * u + 2) ** 2 / 2))((t - 0.4) / 0.6);
            scroll.scrollLeft = from + distance * p;
            if (t < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    }
}

import { registry } from '../Shared/registry';
registry.register('.conn-comparison-table', el => new ComparisonTable(el));
