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
 * Connetation Elements – Logo Wall
 * Grid: GSAP stagger entrance on scroll.
 * Marquee: repeats the items as often as the wall's width needs for a
 * seamless infinite scroll; pauses on hover.
 */

import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { registry } from '../Shared/registry';

gsap.registerPlugin(ScrollTrigger);

class LogoWall {

    private static readonly TRACK_SEL = '.conn-logo-wall__track';
    private static readonly ITEM_SEL  = '.conn-logo-wall__item';

    constructor(private readonly el: HTMLElement) {
        this.init();
    }

    private init(): void {
        const layout = this.el.dataset.layout || 'grid';

        if (layout === 'marquee') {
            this.initMarquee();
        } else {
            this.initGrid();
        }
    }

    private initMarquee(): void {
        const track = this.el.querySelector<HTMLElement>(LogoWall.TRACK_SEL);
        if (!track) return;

        const originals = Array.from(track.querySelectorAll<HTMLElement>(LogoWall.ITEM_SEL));
        if (!originals.length) return;

        // Seconds for one pass of the original items
        const speed = parseInt(this.el.dataset.speed || '30', 10);
        const append = (): void => originals.forEach(item => track.appendChild(item.cloneNode(true)));

        // The track consists of two equal halves and loops at -50%. Each half
        // must be at least as wide as the wall, else the end of the loop shows
        // a gap: repeat the items per half until it is. The duration grows
        // with it, so the logos keep their speed.
        let repeats = 0;
        const fill = (): void => {
            const itemsWidth = originals.reduce((sum, item) => sum + item.getBoundingClientRect().width, 0);
            // -0.01: rounding must not add a repeat when the items fit exactly
            const needed = itemsWidth > 0 ? Math.max(1, Math.ceil(this.el.clientWidth / itemsWidth - 0.01)) : 1;
            if (needed <= repeats) return;
            for (let sets = repeats === 0 ? 1 : repeats * 2; sets < needed * 2; sets++) append();
            repeats = needed;
            this.el.style.setProperty('--conn-marquee-duration', `${speed * repeats}s`);
        };
        fill();
        new ResizeObserver(fill).observe(this.el);

        this.el.addEventListener('mouseenter', () => this.el.classList.add('conn-logo-wall--paused'));
        this.el.addEventListener('mouseleave', () => this.el.classList.remove('conn-logo-wall--paused'));
    }

    private initGrid(): void {
        const items = this.el.querySelectorAll(LogoWall.ITEM_SEL);
        if (!items.length) return;

        gsap.from(items, {
            opacity: 0,
            duration: 0.4,
            stagger: 0.05,
            ease: 'power2.out',
            scrollTrigger: {
                trigger: this.el,
                start: 'top 80%',
                once: true,
            },
        });
    }

}

registry.register('.conn-logo-wall', el => new LogoWall(el));
