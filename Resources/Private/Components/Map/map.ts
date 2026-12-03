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
 * Connetation Elements – Map & Location
 *
 * Builds the Google Maps embed client-side from a plain address string, so
 * the server never has to URL-encode anything and — more importantly — so
 * nothing is requested from Google until either the page loads with
 * "Click to load" off, or the visitor explicitly clicks "Load map".
 *
 * With Location records (.conn-map--locations): tabs and pins switch the
 * shown location (the Google map follows it), pins are laid over the part of
 * the illustration that is visible (object-fit: cover), and "Open now",
 * today's row and past special opening hours are set here, because the page
 * is cached. Times are evaluated in the site's time zone (data-time-zone).
 */

class ConnMap {

    private iframe: HTMLIFrameElement | null = null;

    constructor(private readonly el: HTMLElement) {
        this.init();
    }

    private init(): void {
        if (this.el.dataset.provider !== 'google') {
            return;
        }

        if (this.el.dataset.autoLoad === '1') {
            this.loadMap();
            return;
        }

        const loadButton = this.el.querySelector<HTMLButtonElement>('.conn-map__load-button');
        loadButton?.addEventListener('click', () => this.loadMap());
    }

    /** Show another address (location tab); reloads the embed only if it is already loaded. */
    setAddress(address: string): void {
        this.el.dataset.address = address;
        if (this.iframe) {
            this.iframe.src = this.embedUrl(address);
        }
    }

    private embedUrl(address: string): string {
        const zoom = this.el.dataset.zoom || '15';
        return `https://www.google.com/maps?q=${encodeURIComponent(address)}&z=${encodeURIComponent(zoom)}&output=embed`;
    }

    private loadMap(): void {
        const address = (this.el.dataset.address ?? '').trim();
        if (!address) {
            return;
        }

        const iframe = document.createElement('iframe');
        iframe.className = 'conn-map__iframe';
        iframe.loading = 'lazy';
        iframe.referrerPolicy = 'no-referrer-when-downgrade';
        iframe.src = this.embedUrl(address);

        const decorative = this.el.querySelector('.conn-map__decorative');
        decorative?.remove();
        this.el.appendChild(iframe);
        this.iframe = iframe;
    }

}

type Slot = [string, string];
interface Schedule {
    week: Slot[][];
    exceptions: { from: string; to: string; slots: Slot[] }[];
}

const WEEKDAYS: Record<string, number> = { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 };

/** Date, weekday (1 = Monday) and minutes since midnight in the given time zone. */
function nowIn(timeZone: string): { date: string; day: number; minutes: number } {
    let parts: Intl.DateTimeFormatPart[];
    try {
        parts = new Intl.DateTimeFormat('en-US', {
            timeZone, year: 'numeric', month: '2-digit', day: '2-digit',
            hour: '2-digit', minute: '2-digit', hourCycle: 'h23', weekday: 'short',
        }).formatToParts(new Date());
    } catch {
        // Unknown time zone: the visitor's own.
        return nowIn(Intl.DateTimeFormat().resolvedOptions().timeZone);
    }
    const get = (type: string): string => parts.find((part) => part.type === type)?.value ?? '';
    return {
        date: `${get('year')}-${get('month')}-${get('day')}`,
        day: WEEKDAYS[get('weekday')] ?? 1,
        minutes: Number(get('hour')) * 60 + Number(get('minute')),
    };
}

const toMinutes = (time: string): number => Number(time.slice(0, 2)) * 60 + Number(time.slice(3, 5));

class ConnMapLocations {

    private readonly locations: HTMLElement[];
    private readonly tabs: HTMLButtonElement[];
    private readonly pins: HTMLButtonElement[];
    private readonly canvas: HTMLElement | null;
    private readonly views: HTMLElement[];
    private readonly timeZone: string;

    constructor(private readonly root: HTMLElement) {
        this.locations = [...root.querySelectorAll<HTMLElement>('.conn-map__location')];
        this.tabs = [...root.querySelectorAll<HTMLButtonElement>('.conn-map__tab')];
        this.pins = [...root.querySelectorAll<HTMLButtonElement>('button.conn-map__pin')];
        this.canvas = root.querySelector<HTMLElement>('.conn-map__canvas--views');
        this.views = [...root.querySelectorAll<HTMLElement>('.conn-map__view')];
        this.timeZone = root.dataset.timeZone || Intl.DateTimeFormat().resolvedOptions().timeZone;

        this.tabs.forEach((tab) => {
            tab.addEventListener('click', () => this.activate(tab.dataset.location ?? ''));
            tab.addEventListener('keydown', (event) => this.onTabKeyDown(event));
        });
        this.pins.forEach((pin) => {
            pin.addEventListener('click', () => this.activate(pin.dataset.location ?? '', true));
        });

        this.updateHours();
        window.setInterval(() => this.updateHours(), 60_000);

        if (this.canvas) {
            const layout = (): void => this.layoutView();
            this.views.forEach((view) => view.querySelector('img')?.addEventListener('load', layout));
            new ResizeObserver(layout).observe(this.canvas);
            layout();
        }
    }

    private activate(uid: string, fromPin = false): void {
        const location = this.locations.find((el) => el.dataset.location === uid);
        if (!location) {
            return;
        }
        this.locations.forEach((el) => el.classList.toggle('is-inactive', el !== location));
        this.tabs.forEach((tab) => {
            const active = tab.dataset.location === uid;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
        });
        this.pins.forEach((pin) => {
            const active = pin.dataset.location === uid;
            pin.classList.toggle('is-active', active);
            pin.setAttribute('aria-pressed', String(active));
        });

        // Illustrative map: the location's own map image, else the overview.
        if (this.canvas) {
            const view = this.views.find((el) => el.dataset.view === uid)
                ?? this.views.find((el) => el.dataset.view === 'overview');
            this.views.forEach((el) => el.classList.toggle('is-inactive', el !== view));
            this.layoutView();
        }

        const canvas = this.root.querySelector<HTMLElement>('.conn-map__canvas');
        const map = canvas ? maps.get(canvas) : undefined;
        map?.setAddress(location.dataset.mapsQuery ?? '');

        // From a pin: bring the details into view on phones (panel below the map).
        if (fromPin && location.getBoundingClientRect().top > window.innerHeight) {
            location.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    private onTabKeyDown(event: KeyboardEvent): void {
        const index = this.tabs.indexOf(event.currentTarget as HTMLButtonElement);
        const last = this.tabs.length - 1;
        const target = {
            ArrowRight: index === last ? 0 : index + 1,
            ArrowLeft: index === 0 ? last : index - 1,
            Home: 0,
            End: last,
        }[event.key];
        if (target === undefined) {
            return;
        }
        event.preventDefault();
        const tab = this.tabs[target];
        tab.focus();
        this.activate(tab.dataset.location ?? '');
    }

    /**
     * Lays out the shown view. Stacked (the canvas has the image's aspect
     * ratio) the whole image is visible. Side by side the canvas has the
     * panel's height: the image is scaled as large as possible (up to
     * filling the canvas, like object-fit: cover) while all pins stay inside
     * with some room for marker and label, and moved so the pins are centered
     * as far as the image allows. Only if the pins are far apart a band
     * remains; it is filled with a blurred copy of the image (is-letterboxed).
     * The image and the pin layer get the same box.
     */
    private layoutView(): void {
        const canvas = this.canvas;
        const view = this.views.find((el) => !el.classList.contains('is-inactive'));
        if (!canvas || !view) {
            return;
        }
        if (view.dataset.ratio) {
            canvas.style.setProperty('--conn-map-ratio', view.dataset.ratio);
        }
        const layer = view.querySelector<HTMLElement>('.conn-map__pins');
        const image = view.querySelector<HTMLImageElement>('.conn-map__illustration-img');
        if (!image || !image.naturalWidth || !image.naturalHeight) {
            return;
        }
        const pins = [...view.querySelectorAll<HTMLElement>('.conn-map__pin')];
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;
        const ratio = image.naturalWidth / image.naturalHeight;
        const positions = pins.map((pin) => [
            parseFloat(pin.style.getPropertyValue('--conn-map-pin-x')) / 100,
            parseFloat(pin.style.getPropertyValue('--conn-map-pin-y')) / 100,
        ]);
        const xs = positions.map(([x]) => x);
        const ys = positions.map(([, y]) => y);
        const clamp = (value: number, min: number, max: number): number => Math.min(max, Math.max(min, value));
        const center = (values: number[]): number => (values.length ? (Math.min(...values) + Math.max(...values)) / 2 : 0.5);
        const spread = (values: number[]): number => (values.length ? Math.max(...values) - Math.min(...values) : 0);

        // Room for marker and label around the outermost pins (px).
        const marginX = 56;
        const marginY = 72;
        const coverWidth = width / height > ratio ? width : height * ratio;
        const containWidth = width / height > ratio ? height * ratio : width;
        let boxWidth = coverWidth;
        if (spread(xs) > 0) {
            boxWidth = Math.min(boxWidth, Math.max(0, width - 2 * marginX) / spread(xs));
        }
        if (spread(ys) > 0) {
            boxWidth = Math.min(boxWidth, ratio * Math.max(0, height - 2 * marginY) / spread(ys));
        }
        boxWidth = Math.max(boxWidth, containWidth);
        const boxHeight = boxWidth / ratio;

        // Centered on the pins, without showing more than the image.
        const place = (size: number, available: number, pinCenter: number): number => (size >= available
            ? clamp(available / 2 - size * pinCenter, available - size, 0)
            : (available - size) / 2);
        const left = place(boxWidth, width, center(xs));
        const top = place(boxHeight, height, center(ys));

        const box = { left: `${left}px`, top: `${top}px`, width: `${boxWidth}px`, height: `${boxHeight}px` };
        Object.assign(image.style, box, { objectFit: 'fill' });
        if (layer) {
            Object.assign(layer.style, box);
        }

        const letterboxed = boxWidth < width - 1 || boxHeight < height - 1;
        view.classList.toggle('is-letterboxed', letterboxed);
        if (letterboxed) {
            view.style.setProperty('--conn-map-backdrop', `url("${(image.currentSrc || image.src).replace(/"/g, '%22')}")`);
        }
    }

    private updateHours(): void {
        const now = nowIn(this.timeZone);
        this.locations.forEach((location) => {
            let schedule: Schedule;
            try {
                schedule = JSON.parse(location.dataset.schedule ?? '');
            } catch {
                return;
            }
            const exception = schedule.exceptions.find((e) => e.from <= now.date && now.date <= e.to);
            const slots = exception ? exception.slots : (schedule.week[now.day - 1] ?? []);
            const open = slots.some(([opens, closes]) => toMinutes(opens) <= now.minutes && now.minutes < toMinutes(closes));

            const status = location.querySelector<HTMLElement>('.conn-map-hours__status');
            const hasAnyHours = schedule.week.some((day) => day.length > 0) || schedule.exceptions.length > 0;
            if (status && hasAnyHours) {
                status.hidden = false;
                status.classList.toggle('is-open', open);
                status.classList.toggle('is-closed', !open);
                status.textContent = (open ? status.dataset.labelOpen : status.dataset.labelClosed) ?? '';
            }

            location.querySelectorAll<HTMLTableRowElement>('.conn-map-hours__table tr').forEach((row) => {
                const today = (row.dataset.days ?? '').split(',').map(Number).includes(now.day);
                row.classList.toggle('is-today', today);
                if (today) {
                    row.setAttribute('aria-current', 'date');
                } else {
                    row.removeAttribute('aria-current');
                }
            });

            const special = location.querySelector<HTMLElement>('.conn-map-hours__special');
            if (special) {
                let visible = 0;
                special.querySelectorAll<HTMLElement>('li[data-to]').forEach((item) => {
                    const past = (item.dataset.to ?? '') < now.date;
                    item.hidden = past;
                    visible += past ? 0 : 1;
                });
                special.hidden = visible === 0;
            }
        });
    }

}

const maps = new WeakMap<HTMLElement, ConnMap>();

import { registry } from '../Shared/registry';
registry.register('.conn-map__canvas', (el) => {
    const map = new ConnMap(el);
    maps.set(el, map);
    return map;
});
// Locations, or the single address with a pin on the illustration (views).
registry.register('.conn-map--locations, .conn-map--views', (el) => new ConnMapLocations(el));
