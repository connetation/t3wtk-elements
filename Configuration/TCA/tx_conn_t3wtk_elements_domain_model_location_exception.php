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

/*
 * Special opening hours of a Location for a date or a date range (public
 * holidays, company holidays, Christmas Eve with shorter hours). They replace
 * the regular opening hours on those days.
 */

$l = 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang_be.xlf:location_exception.';

$date = static fn(string $field, bool $required): array => [
    'label'  => $l . $field,
    'config' => [
        'type'     => 'datetime',
        'format'   => 'date',
        'dbType'   => 'date',
        'nullable' => true,
        'required' => $required,
    ],
];
$time = static fn(string $field): array => [
    'label'       => $l . $field,
    'displayCond' => 'FIELD:closed:REQ:false',
    'config'      => [
        'type'     => 'datetime',
        'format'   => 'time',
        'dbType'   => 'time',
        'nullable' => true,
    ],
];

return [
    'ctrl' => [
        'title'            => 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang_be.xlf:model.location_exception',
        'label'            => 'date_from',
        'label_userFunc'   => \Connetation\T3wtkElements\Service\LocationRecordLabels::class . '->exception',
        'sortby'           => 'sorting',
        'tstamp'           => 'tstamp',
        'crdate'           => 'crdate',
        'delete'           => 'deleted',
        'versioningWS'     => true,
        'enablecolumns'    => ['disabled' => 'hidden'],
        'typeicon_classes' => ['default' => 'actions-calendar'],
        'hideTable'        => true,
        'security'         => ['ignorePageTypeRestriction' => true],
    ],
    'columns' => [
        'hidden' => [
            'exclude' => true,
            'label'   => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.visible',
            'config'  => [
                'type'       => 'check',
                'renderType' => 'checkboxToggle',
                'items'      => [['label' => '', 'invertStateDisplay' => true]],
            ],
        ],
        'sorting' => [
            'config' => ['type' => 'passthrough'],
        ],
        'location' => [
            'config' => ['type' => 'passthrough'],
        ],
        'date_from' => $date('date_from', true),
        'date_to'   => $date('date_to', false) + ['description' => $l . 'date_to.description'],
        'closed' => [
            'label'    => $l . 'closed',
            'onChange' => 'reload',
            'config'   => [
                'type'       => 'check',
                'renderType' => 'checkboxToggle',
                'default'    => 1,
            ],
        ],
        'opens'  => $time('opens'),
        'closes' => $time('closes'),
        'note' => [
            'label'       => $l . 'note',
            'description' => $l . 'note.description',
            'config'      => [
                'type' => 'input',
                'size' => 40,
                'max'  => 255,
                'eval' => 'trim',
            ],
        ],
    ],
    'palettes' => [
        'dates' => ['showitem' => 'date_from, date_to'],
        'times' => ['showitem' => 'opens, closes'],
    ],
    'types' => [
        '1' => [
            'showitem' => '--palette--;;dates, note, closed, --palette--;;times, hidden',
        ],
    ],
];
