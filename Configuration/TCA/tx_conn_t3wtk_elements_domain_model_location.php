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
 * Location: one office / branch with address, opening hours and special
 * opening hours. Standalone record in a storage folder (like Person), shown by
 * Map & Location (source "Locations"). Pins on the map illustration are set in
 * the content element, not here: their position depends on the image.
 */

$l = 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang_be.xlf:location.';

$input = static fn(string $field, int $size = 40, int $max = 255, array $extra = []): array => [
    'label'  => $l . $field,
    'config' => array_replace([
        'type' => 'input',
        'size' => $size,
        'max'  => $max,
        'eval' => 'trim',
    ], $extra),
];

return [
    'ctrl' => [
        'title'           => 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang_be.xlf:model.location',
        'label'           => 'name',
        'label_alt'       => 'city',
        'label_alt_force' => true,
        'sortby'          => 'sorting',
        'tstamp'          => 'tstamp',
        'crdate'          => 'crdate',
        'delete'          => 'deleted',
        'versioningWS'    => true,
        'enablecolumns'   => [
            'disabled'  => 'hidden',
            'starttime' => 'starttime',
            'endtime'   => 'endtime',
        ],
        'typeicon_classes' => ['default' => 'conn-ce-map'],
        'security'        => ['ignorePageTypeRestriction' => true],
        'searchFields'    => 'name,company,street,city',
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
        'starttime' => [
            'exclude' => true,
            'label'   => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.starttime',
            'config'  => ['type' => 'datetime', 'default' => 0],
        ],
        'endtime' => [
            'exclude' => true,
            'label'   => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.endtime',
            'config'  => [
                'type'    => 'datetime',
                'default' => 0,
                'range'   => ['upper' => mktime(0, 0, 0, 1, 1, 2038)],
            ],
        ],
        'sorting' => [
            'config' => ['type' => 'passthrough'],
        ],
        'name' => $input('name', 40, 255, ['required' => true]) + ['description' => $l . 'name.description'],
        'company' => $input('company') + ['description' => $l . 'company.description'],
        'street'  => $input('street'),
        'zip'     => $input('zip', 10, 20),
        'city'    => $input('city', 30),
        'country' => $input('country', 30),
        'phone'   => $input('phone', 30, 60),
        'email'   => [
            'label'  => $l . 'email',
            'config' => ['type' => 'email', 'size' => 40],
        ],
        'directions_url' => [
            'label'       => $l . 'directions_url',
            'description' => $l . 'directions_url.description',
            'config'      => [
                'type'         => 'link',
                'allowedTypes' => ['url'],
            ],
        ],
        'latitude'  => $input('latitude', 12, 20, ['placeholder' => '47.8095']),
        'longitude' => $input('longitude', 12, 20, ['placeholder' => '13.0550']),
        'opening_hours' => [
            'label'       => $l . 'opening_hours',
            'description' => $l . 'opening_hours.description',
            'config'      => [
                'type'          => 'inline',
                'foreign_table' => 'tx_conn_t3wtk_elements_domain_model_location_hours',
                'foreign_field' => 'location',
                'maxitems'      => 50,
                'appearance'    => [
                    'levelLinksPosition' => 'top',
                    'useSortable'        => true,
                    'enabledControls'    => ['dragdrop' => true],
                ],
            ],
        ],
        'exceptions' => [
            'label'       => $l . 'exceptions',
            'description' => $l . 'exceptions.description',
            'config'      => [
                'type'          => 'inline',
                'foreign_table' => 'tx_conn_t3wtk_elements_domain_model_location_exception',
                'foreign_field' => 'location',
                'maxitems'      => 100,
                'appearance'    => [
                    'collapseAll'        => true,
                    'levelLinksPosition' => 'top',
                    'useSortable'        => true,
                    'enabledControls'    => ['dragdrop' => true],
                ],
            ],
        ],
        'map_image' => [
            'label'       => $l . 'map_image',
            'description' => $l . 'map_image.description',
            'config'      => [
                'type'     => 'file',
                'allowed'  => 'common-image-types',
                'maxitems' => 1,
            ],
        ],
        'map_pin' => [
            'label'       => $l . 'map_pin',
            'description' => $l . 'map_pin.description',
            'config'      => [
                'type'          => 'input',
                'renderType'    => 'connMapPins',
                // Pin on the image of this field; value {"self": [x, y]}
                'pinImageField' => 'map_image',
            ],
        ],
        'hours_note' => [
            'label'       => $l . 'hours_note',
            'description' => $l . 'hours_note.description',
            'config'      => [
                'type' => 'text',
                'rows' => 2,
                'cols' => 50,
                'eval' => 'trim',
            ],
        ],
    ],
    'palettes' => [
        'address' => [
            'label'    => $l . 'palette.address',
            'showitem' => 'company, --linebreak--, street, --linebreak--, zip, city, country',
        ],
        'contact' => [
            'label'    => $l . 'palette.contact',
            'showitem' => 'phone, email, --linebreak--, directions_url',
        ],
        'coordinates' => [
            'label'       => $l . 'palette.coordinates',
            'description' => $l . 'coordinates.description',
            'showitem' => 'latitude, longitude',
        ],
    ],
    'types' => [
        '1' => [
            'showitem' => '
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:general,
                    name, --palette--;;address, --palette--;;contact, --palette--;;coordinates,
                --div--;' . $l . 'tab.hours,
                    opening_hours, exceptions, hours_note,
                --div--;' . $l . 'tab.map,
                    map_image, map_pin,
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access,
                    hidden, starttime, endtime,
            ',
        ],
    ],
];
