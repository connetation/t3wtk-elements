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

defined('TYPO3') or die();

$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1752000001] = [
    'nodeName' => 'connIconSelect',
    'priority'  => 40,
    'class'     => \Connetation\T3wtkElements\Form\Element\IconPreviewSelectElement::class,
];

$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1752000002] = [
    'nodeName' => 'connIconStyleSelect',
    'priority'  => 40,
    'class'     => \Connetation\T3wtkElements\Form\Element\IconStyleSelectElement::class,
];

$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1752000003] = [
    'nodeName' => 'connResponsiveRange',
    'priority'  => 40,
    'class'     => \Connetation\T3wtkElements\Form\Element\ResponsiveRangeElement::class,
];

// Page module: lets "2 Columns" grids show at their ratio (see RatioGrid.html).
$GLOBALS['TYPO3_CONF_VARS']['BE']['stylesheets']['conn_t3wtk_elements_page_layout_grid'] =
    'EXT:conn_t3wtk_elements/Resources/Public/Css/page-layout-grid.css';
// Page module: content element previews (Templates/Backend/Preview/, page.tsconfig).
$GLOBALS['TYPO3_CONF_VARS']['BE']['stylesheets']['conn_t3wtk_elements_page_layout_preview'] =
    'EXT:conn_t3wtk_elements/Resources/Public/Css/page-layout-preview.css';

$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1752000004] = [
    'nodeName' => 'connGridPreview',
    'priority'  => 40,
    'class'     => \Connetation\T3wtkElements\Form\Element\GridPreviewElement::class,
];

// Map & Location: pins of the selected locations on the illustration (FlexForm settings.pins).
$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1752000005] = [
    'nodeName' => 'connMapPins',
    'priority'  => 40,
    'class'     => \Connetation\T3wtkElements\Form\Element\MapPinsElement::class,
];
