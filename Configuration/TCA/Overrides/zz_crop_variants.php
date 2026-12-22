<?php

declare(strict_types=1);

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

use Connetation\T3wtkBase\Utility\CropVariants;

defined('TYPO3') or die();

// Crop per screen size (Desktop, Tablet, Phone) in the image editor of every
// photo field that is shown cropped. conn:responsiveImage picks the cropped
// variants up automatically (<picture> sources); backgrounds use
// conn:backgroundVariants. Uncropped variants change nothing.
//
// Aspect ratios: where the element fixes the shape, only Free plus the
// shapes the element can have (a different ratio would just be cropped again
// by the layout); where the shape follows the screen or the content, all.
//
// Named zz_ so it runs after tt_content.php has added the element fields.
// Not here: logos and icons, small avatars (People, Testimonials, Quote,
// Feature grid icons), Before/After (both images must stay aligned),
// Lightbox gallery and Video Hero (one image for all sizes).

$all = CropVariants::ALL_RATIOS;
$fields = [
    // Card group: always 16:9 (template aspectRatio)
    ['tx_conn_t3wtk_elements_domain_model_card_item', 'image', ['16:9']],
    // Carousel / Flip card / Mosaic gallery: shape is an element setting
    ['tx_conn_t3wtk_elements_domain_model_carousel_slide', 'image', ['21:9', '16:9', '4:3', '1:1']],
    ['tx_conn_t3wtk_elements_domain_model_flip_card_item', 'image', ['4:3', '1:1', '3:4']],
    ['tx_conn_t3wtk_elements_domain_model_flip_card_item', 'back_image', ['4:3', '1:1', '3:4']],
    ['tx_conn_t3wtk_elements_domain_model_mosaic_item', 'image', $all],
    ['tx_conn_t3wtk_elements_domain_model_shift_carousel_item', 'image', $all],
    ['tx_conn_t3wtk_elements_domain_model_stack_card', 'image', $all],
    ['tx_conn_t3wtk_elements_domain_model_timeline_item', 'image', $all],
];

foreach ($fields as [$table, $column, $ratios]) {
    CropVariants::addToField($table, $column, $ratios);
}

// No Crop / Focus point switch, always the crop editor: the parallax
// background is drawn by conn:backgroundVariants, and the map illustration is
// framed around its pins by map.ts (the pin is the focus point).
CropVariants::addToField('tt_content', 'tx_conn_t3wtk_elements_parallax_slider_bg_image', $all, imageFitting: false);
CropVariants::addToField('tt_content', 'tx_conn_t3wtk_elements_map_illustration_image', $all, imageFitting: false);

// Hero / Slider / Thumbs slider: Phone preselects portrait, as before.
CropVariants::addToField('tx_conn_t3wtk_elements_domain_model_slide_item', 'image', $all, ['sm' => '3:4']);

// CTA Banner uses the core "image" field; only for this CType.
$GLOBALS['TCA']['tt_content']['types']['conn_cta_banner']['columnsOverrides']['image']['config'] = CropVariants::addToConfig(
    $GLOBALS['TCA']['tt_content']['types']['conn_cta_banner']['columnsOverrides']['image']['config'] ?? []
);

unset($all, $fields, $table, $column, $ratios);
