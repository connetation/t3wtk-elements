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
 * Regular opening hours of a Location: one time slot on the ticked weekdays.
 * Two rows with the same days give a lunch break (08:00–12:00, 13:00–17:00).
 * "days" is a bitmask, bit 0 = Monday … bit 6 = Sunday.
 */

$l = 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang_be.xlf:location_hours.';
$day = 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang.xlf:day.short.';

$time = static fn(string $field): array => [
    'label'  => $l . $field,
    'config' => [
        'type'     => 'datetime',
        'format'   => 'time',
        'dbType'   => 'time',
        'nullable' => true,
        'required' => true,
    ],
];

return [
    'ctrl' => [
        'title'            => 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang_be.xlf:model.location_hours',
        'label'            => 'days',
        'label_userFunc'   => \Connetation\T3wtkElements\Service\LocationRecordLabels::class . '->hours',
        'sortby'           => 'sorting',
        'tstamp'           => 'tstamp',
        'crdate'           => 'crdate',
        'delete'           => 'deleted',
        'versioningWS'     => true,
        'enablecolumns'    => ['disabled' => 'hidden'],
        'typeicon_classes' => ['default' => 'actions-clock'],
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
        'days' => [
            'label'  => $l . 'days',
            'config' => [
                'type'    => 'check',
                'cols'    => 'inline',
                'items'   => [
                    ['label' => $day . '1'],
                    ['label' => $day . '2'],
                    ['label' => $day . '3'],
                    ['label' => $day . '4'],
                    ['label' => $day . '5'],
                    ['label' => $day . '6'],
                    ['label' => $day . '7'],
                ],
                // Mon–Fri
                'default' => 31,
            ],
        ],
        'opens'  => $time('opens'),
        'closes' => $time('closes'),
    ],
    'palettes' => [
        'times' => [
            'showitem' => 'opens, closes',
        ],
    ],
    'types' => [
        '1' => [
            'showitem' => 'days, --palette--;;times, hidden',
        ],
    ],
];
