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
 * One row of the Comparison Table (conn_comparison_table): either a feature
 * row with up to four cell values, or a group heading that starts a new
 * section of the table.
 */

$l = 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang_be.xlf:comparison_row.';

$valueField = static fn(int $column): array => [
    'label'       => $l . 'value_' . $column,
    'description' => $l . 'value.description',
    'config'      => [
        'type'        => 'input',
        'size'        => 20,
        'max'         => 255,
        'eval'        => 'trim',
        'valuePicker' => [
            'items' => [
                ['label' => $l . 'value.yes', 'value' => 'yes'],
                ['label' => $l . 'value.no', 'value' => 'no'],
            ],
        ],
    ],
];

return [
    'ctrl' => [
        'title'         => 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang_be.xlf:model.comparison_row',
        'label'         => 'label',
        'sortby'        => 'sorting',
        'tstamp'        => 'tstamp',
        'crdate'        => 'crdate',
        'delete'        => 'deleted',
        'versioningWS'  => true,
        'enablecolumns' => ['disabled' => 'hidden'],
        'type'          => 'row_type',
        'typeicon_column'  => 'row_type',
        'typeicon_classes' => [
            'default' => 'conn-ce-comparison-table',
            'group'   => 'content-header',
        ],
        'rootLevel'     => -1,
        'security'      => ['ignorePageTypeRestriction' => true],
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
        'content_element' => [
            'config' => ['type' => 'passthrough'],
        ],
        'row_type' => [
            'label'    => $l . 'row_type',
            'onChange' => 'reload',
            'config'   => [
                'type'       => 'select',
                'renderType' => 'selectSingle',
                'items'      => [
                    ['label' => $l . 'row_type.feature', 'value' => 'feature'],
                    ['label' => $l . 'row_type.group', 'value' => 'group'],
                ],
                'default'    => 'feature',
            ],
        ],
        'label' => [
            'label'  => $l . 'label',
            'config' => [
                'type'     => 'input',
                'size'     => 50,
                'max'      => 255,
                'eval'     => 'trim',
                'required' => true,
            ],
        ],
        'description' => [
            'label'       => $l . 'description',
            'config'      => [
                'type' => 'text',
                'rows' => 2,
                'cols' => 50,
                'eval' => 'trim',
            ],
        ],
        'value_1' => $valueField(1),
        'value_2' => $valueField(2),
        'value_3' => $valueField(3),
        'value_4' => $valueField(4),
    ],
    'palettes' => [
        'values' => [
            'label'    => $l . 'palette.values',
            'showitem' => 'value_1, value_2, --linebreak--, value_3, value_4',
        ],
    ],
    'types' => [
        'feature' => [
            'showitem' => '
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:general,
                    row_type, label, description, --palette--;;values,
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access,
                    hidden,
            ',
        ],
        'group' => [
            'showitem' => '
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:general,
                    row_type, label,
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access,
                    hidden,
            ',
        ],
    ],
];
