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

import FormEngine from '@typo3/backend/form-engine.js';

// Backend for renderType "connMapPins" (MapPinsElement.php): one pin per
// selected location on the illustration. The hidden field holds
// {"<location uid>": [x, y]} in percent of the image, one decimal.
const STEP = 0.5;
const SHIFT_STEP = 5;

class MapPins {
    constructor(id) {
        const root = document.getElementById(id);
        if (!root || root.dataset.initialized) {
            return;
        }
        root.dataset.initialized = '1';
        this.root = root;
        this.hidden = root.querySelector('.conn-map-pins__value');
        this.stage = root.querySelector('.conn-map-pins__stage');
        if (!this.stage) {
            return;
        }
        this.entries = [...root.querySelectorAll('.conn-map-pins__entry')];
        this.uids = this.entries.map((entry) => entry.dataset.uid);
        this.names = Object.fromEntries(this.entries.map((entry) => [entry.dataset.uid, entry.querySelector('.conn-map-pins__name').textContent]));
        this.pins = this.read();
        this.selected = this.uids.find((uid) => !this.pins[uid]) ?? this.uids[0];
        this.dragging = null;

        this.stage.addEventListener('click', (event) => this.onStageClick(event));
        this.stage.addEventListener('pointermove', (event) => this.onPointerMove(event));
        this.stage.addEventListener('pointerup', () => this.onPointerUp());
        this.stage.addEventListener('pointercancel', () => this.onPointerUp());
        root.querySelectorAll('.conn-map-pins__select').forEach((button) => {
            button.addEventListener('click', () => this.select(button.dataset.uid, true));
        });
        root.querySelectorAll('.conn-map-pins__remove').forEach((button) => {
            button.addEventListener('click', () => {
                delete this.pins[button.dataset.uid];
                this.select(button.dataset.uid, false);
                this.write();
            });
        });
        this.expandButton = root.querySelector('.conn-map-pins__expand');
        this.expandButton?.addEventListener('click', () => this.toggleExpanded());
        this.onKeyDown = (event) => {
            if (event.key === 'Escape' && this.root.classList.contains('is-expanded')) {
                event.preventDefault();
                event.stopPropagation();
                this.toggleExpanded(false);
            }
        };
        this.render();
    }

    // Large view: the picker fills the module area for more precise pins.
    toggleExpanded(force) {
        const expanded = force ?? !this.root.classList.contains('is-expanded');
        this.root.classList.toggle('is-expanded', expanded);
        document.documentElement.classList.toggle('conn-map-pins-open', expanded);
        this.expandButton.setAttribute('aria-expanded', String(expanded));
        this.expandButton.textContent = expanded ? this.expandButton.dataset.labelCollapse : this.expandButton.dataset.labelExpand;
        if (expanded) {
            document.addEventListener('keydown', this.onKeyDown, true);
        } else {
            document.removeEventListener('keydown', this.onKeyDown, true);
        }
        this.expandButton.focus();
    }

    read() {
        try {
            const data = JSON.parse(this.hidden.value || '{}');
            const pins = {};
            for (const uid of this.uids) {
                const position = data[uid];
                if (Array.isArray(position) && position.length === 2 && position.every(Number.isFinite)) {
                    pins[uid] = position;
                }
            }
            return pins;
        } catch {
            return {};
        }
    }

    write() {
        // Only pins of currently selected locations are kept.
        const pins = {};
        for (const uid of this.uids) {
            if (this.pins[uid]) {
                pins[uid] = this.pins[uid].map((value) => Math.round(value * 10) / 10);
            }
        }
        this.hidden.value = Object.keys(pins).length ? JSON.stringify(pins) : '';
        FormEngine.markFieldAsChanged(this.hidden);
        this.render();
    }

    select(uid, focusPin) {
        this.selected = uid;
        this.render();
        if (focusPin) {
            this.stage.querySelector(`.conn-map-pins__pin[data-uid="${uid}"]`)?.focus();
        }
    }

    position(event) {
        const rect = this.stage.getBoundingClientRect();
        const clamp = (value) => Math.min(100, Math.max(0, value));
        return [
            clamp(((event.clientX - rect.left) / rect.width) * 100),
            clamp(((event.clientY - rect.top) / rect.height) * 100),
        ];
    }

    onStageClick(event) {
        if (event.target.closest('.conn-map-pins__pin') || !this.selected) {
            return;
        }
        this.pins[this.selected] = this.position(event);
        this.write();
        // Next location without a pin, so several can be placed click by click.
        const next = this.uids.find((uid) => !this.pins[uid]);
        if (next) {
            this.select(next, false);
        }
    }

    onPinPointerDown(event, uid) {
        event.preventDefault();
        this.select(uid, true);
        this.dragging = uid;
        this.stage.setPointerCapture(event.pointerId);
    }

    onPointerMove(event) {
        if (!this.dragging) {
            return;
        }
        this.pins[this.dragging] = this.position(event);
        this.render();
    }

    onPointerUp() {
        if (!this.dragging) {
            return;
        }
        this.dragging = null;
        this.write();
    }

    onPinKeyDown(event, uid) {
        const moves = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] };
        if (event.key === 'Delete' || event.key === 'Backspace') {
            event.preventDefault();
            delete this.pins[uid];
            this.write();
            this.root.querySelector(`.conn-map-pins__select[data-uid="${uid}"]`)?.focus();
            return;
        }
        const move = moves[event.key];
        if (!move) {
            return;
        }
        event.preventDefault();
        const step = event.shiftKey ? SHIFT_STEP : STEP;
        const [x, y] = this.pins[uid];
        const clamp = (value) => Math.min(100, Math.max(0, value));
        this.pins[uid] = [clamp(x + move[0] * step), clamp(y + move[1] * step)];
        this.write();
        this.stage.querySelector(`.conn-map-pins__pin[data-uid="${uid}"]`)?.focus();
    }

    render() {
        const labelNotPlaced = this.root.dataset.labelNotPlaced;
        this.stage.querySelectorAll('.conn-map-pins__pin').forEach((pin) => {
            if (!this.pins[pin.dataset.uid]) {
                pin.remove();
            }
        });
        for (const uid of this.uids) {
            const position = this.pins[uid];
            const entry = this.root.querySelector(`.conn-map-pins__entry[data-uid="${uid}"]`);
            entry.querySelector('.conn-map-pins__select').setAttribute('aria-pressed', String(uid === this.selected));
            entry.classList.toggle('is-selected', uid === this.selected);
            entry.querySelector('.conn-map-pins__state').textContent = position
                ? `${position[0].toFixed(1)} % / ${position[1].toFixed(1)} %`
                : labelNotPlaced;
            entry.querySelector('.conn-map-pins__remove').hidden = !position;

            if (!position) {
                continue;
            }
            let pin = this.stage.querySelector(`.conn-map-pins__pin[data-uid="${uid}"]`);
            if (!pin) {
                pin = document.createElement('button');
                pin.type = 'button';
                pin.className = 'conn-map-pins__pin';
                pin.dataset.uid = uid;
                pin.innerHTML = '<span class="conn-map-pins__pin-label"></span>';
                pin.querySelector('.conn-map-pins__pin-label').textContent = this.names[uid];
                pin.setAttribute('aria-label', this.names[uid]);
                pin.addEventListener('pointerdown', (event) => this.onPinPointerDown(event, uid));
                pin.addEventListener('keydown', (event) => this.onPinKeyDown(event, uid));
                this.stage.appendChild(pin);
            }
            pin.style.left = `${position[0]}%`;
            pin.style.top = `${position[1]}%`;
            pin.classList.toggle('is-selected', uid === this.selected);
        }
        this.stage.classList.toggle('is-placing', Boolean(this.selected) && !this.pins[this.selected]);
    }
}

export default MapPins;
