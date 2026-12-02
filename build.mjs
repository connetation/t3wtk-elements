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

import * as esbuild from 'esbuild';
import { readdirSync, rmSync } from 'node:fs';
import { join } from 'node:path';

const watch = process.argv.includes('--watch');
const dev   = watch || process.argv.includes('--dev');

/** @type {import('esbuild').BuildOptions} */
const config = {
    entryPoints: {
        accordion:     'Resources/Private/Components/Accordion/accordion.ts',
        'card-group':  'Resources/Private/Components/CardGroup/card-group.ts',
        'hero-slider':     'Resources/Private/Components/HeroSlider/hero-slider.ts',
        slider:            'Resources/Private/Components/Slider/slider.ts',
        'thumbs-slider':   'Resources/Private/Components/ThumbsSlider/thumbs-slider.ts',
        'parallax-slider': 'Resources/Private/Components/ParallaxSlider/parallax-slider.ts',
        'text-animation':  'Resources/Private/Components/TextAnimation/text-animation.ts',
        'card-stack':      'Resources/Private/Components/CardStack/card-stack.ts',
        'shift-carousel':   'Resources/Private/Components/ShiftCarousel/shift-carousel.ts',
        'lightbox-gallery':    'Resources/Private/Components/LightboxGallery/lightbox-gallery.ts',
        'mosaic-gallery':   'Resources/Private/Components/MosaicGallery/mosaic-gallery.ts',
        'navbar-megamenu': 'Resources/Private/Components/Navbar/navbar-megamenu.ts',
        'navbar-sidebar':  'Resources/Private/Components/Navbar/navbar-sidebar.ts',
        'timeline':        'Resources/Private/Components/Timeline/timeline.ts',
        'stats':           'Resources/Private/Components/Stats/stats.ts',
        'logo-wall':       'Resources/Private/Components/LogoWall/logo-wall.ts',
        'testimonials':    'Resources/Private/Components/Testimonials/testimonials.ts',
        'pricing':         'Resources/Private/Components/Pricing/pricing.ts',
        'feature-grid':    'Resources/Private/Components/FeatureGrid/feature-grid.ts',
        'people':          'Resources/Private/Components/People/people.ts',
        'tabs':            'Resources/Private/Components/Tabs/tabs.ts',
        'before-after':    'Resources/Private/Components/BeforeAfter/before-after.ts',
        'process':         'Resources/Private/Components/Process/process.ts',
        'alert':           'Resources/Private/Components/Alert/alert.ts',
        'video-hero':      'Resources/Private/Components/VideoHero/video-hero.ts',
        'map':             'Resources/Private/Components/Map/map.ts',
        'flip-card':       'Resources/Private/Components/FlipCard/flip-card.ts',
        'comparison-table': 'Resources/Private/Components/ComparisonTable/comparison-table.ts',
    },
    bundle:    true,
    splitting: true,
    format:    'esm',
    outdir:    'Resources/Public/Js/components',
    minify:    !dev,
    sourcemap: dev ? 'inline' : false,
};

// Code splitting mints new content-hashed chunk-*.js names on every build —
// remove previous chunks first so orphans don't accumulate in git.
function cleanChunks() {
    for (const file of readdirSync(config.outdir)) {
        if (/^chunk-[A-Z0-9]+\.js$/.test(file)) {
            rmSync(join(config.outdir, file));
        }
    }
}

if (watch) {
    const ctx = await esbuild.context(config);
    await ctx.watch();
    console.log('[elements] watching…');
} else {
    cleanChunks();
    await esbuild.build(config);
    console.log('[elements] built');
}
