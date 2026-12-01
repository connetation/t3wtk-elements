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
 * Central component registry.
 *
 * Components call registry.register(selector, factory) as a module side-effect.
 * A single DOMContentLoaded listener fires all of them.
 * Call registry.init(root) after injecting AJAX content to reinitialise
 * per-element components within that subtree.
 */

type ElementFactory = (el: HTMLElement) => void;

interface PerElementDef {
    kind: 'element';
    selector: string;
    factory: ElementFactory;
}

interface PageDef {
    kind: 'page';
    factory: () => void;
}

type ComponentDef = PerElementDef | PageDef;

/**
 * Components inside a content element that is hidden on some devices
 * ("Visible on", wrapper [data-conn-hidden-on] from t3wtk-base's layout)
 * start only once the element is actually visible: a slider or animation
 * measured while display:none gets wrong sizes, and initialising it is
 * wasted work if it never becomes visible on this device. A ResizeObserver
 * fires when the element gets a size (e.g. a tablet rotated to landscape).
 * Everything outside such a wrapper starts immediately, as before.
 */
function startWhenVisible(el: HTMLElement, factory: ElementFactory): void {
    if (!el.closest('[data-conn-hidden-on]') || el.getClientRects().length > 0) {
        factory(el);
        return;
    }
    const observer = new ResizeObserver((entries) => {
        if (entries.some((entry) => entry.contentRect.width > 0 || entry.contentRect.height > 0)) {
            observer.disconnect();
            factory(el);
        }
    });
    observer.observe(el);
}

class ConnElementsRegistry {
    private readonly defs: ComponentDef[] = [];
    private domReady = false;

    constructor() {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                this.domReady = true;
                this.runAll(document);
            }, { once: true });
        } else {
            this.domReady = true;
        }
    }

    /**
     * Register a per-element component.
     * factory(el) is called once for every matching element found.
     * Works correctly with registry.init(root) for AJAX subtrees.
     */
    register(selector: string, factory: ElementFactory): void {
        this.defs.push({ kind: 'element', selector, factory });
        if (this.domReady) {
            document.querySelectorAll<HTMLElement>(selector).forEach((el) => startWhenVisible(el, factory));
        }
    }

    /**
     * Register a page-level singleton initialiser (navbar, animations, etc.).
     * Runs once on DOMContentLoaded and is intentionally skipped when
     * registry.init(root) is called with a non-document root.
     */
    registerPage(factory: () => void): void {
        this.defs.push({ kind: 'page', factory });
        if (this.domReady) factory();
    }

    /**
     * Initialise all per-element components within root.
     * Pass a newly inserted DOM node after AJAX content loads.
     * Page-level singletons are only re-run when root is the document itself.
     */
    init(root: ParentNode = document): void {
        const isDocument = root === document;
        this.defs.forEach(def => {
            if (def.kind === 'element') {
                root.querySelectorAll<HTMLElement>(def.selector).forEach((el) => startWhenVisible(el, def.factory));
            } else if (isDocument) {
                def.factory();
            }
        });
    }

    private runAll(root: ParentNode): void {
        this.defs.forEach(def => {
            if (def.kind === 'element') {
                root.querySelectorAll<HTMLElement>(def.selector).forEach((el) => startWhenVisible(el, def.factory));
            } else {
                def.factory();
            }
        });
    }
}

export const registry = new ConnElementsRegistry();
