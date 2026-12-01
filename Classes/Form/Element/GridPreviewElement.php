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

namespace Connetation\T3wtkElements\Form\Element;

use Connetation\T3wtkElements\DataProcessing\GridLayoutProcessor;
use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\StringUtility;

/**
 * Live diagram for the "Grid layout" palette (renderType "connGridPreview",
 * field type "none", so no database column).
 *
 * Shows the grid at the current ratio / gutter / alignment, a Desktop/Mobile
 * toggle and the resulting Bootstrap classes. grid-preview.js redraws on every
 * change of the palette's select fields, before the record is saved. Column
 * boxes list the titles of the content elements already inside the container.
 *
 * Class logic mirrors GridLayoutProcessor; keep both in sync.
 */
final class GridPreviewElement extends AbstractFormElement
{
    private const LLL = 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang_be.xlf:grid.preview.';
    private const MAX_TITLES = 3;

    /** colPos per column, as registered in TCA (b13/container). */
    private const COLPOS = [
        'conn_grid_2col' => [200, 201],
        'conn_grid_3col' => [210, 211, 212],
        'conn_grid_4col' => [220, 221, 222, 223],
        'conn_grid_4_8' => [230, 231],
        'conn_grid_8_4' => [240, 241],
    ];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function render(): array
    {
        $resultArray = $this->initializeResultArray();
        $row = $this->data['databaseRow'];
        $cType = $this->first($row['CType'] ?? '');
        if (!isset(self::COLPOS[$cType])) {
            return $resultArray;
        }

        $id = StringUtility::getUniqueId('conn-grid-preview-');
        $lang = $this->getLanguageService();
        $titles = $this->childTitles($row, self::COLPOS[$cType]);

        $state = [
            'cType' => $cType,
            'ratio' => (int)$this->first($row[GridLayoutProcessor::FIELD_RATIO] ?? 6),
            'gutter' => (int)$this->first($row[GridLayoutProcessor::FIELD_GUTTER] ?? 4),
            'align' => $this->first($row[GridLayoutProcessor::FIELD_ALIGN] ?? ''),
            'breakpoint' => $this->first($row[GridLayoutProcessor::FIELD_BREAKPOINT] ?? 'md'),
            'reverse' => (bool)$this->first($row[GridLayoutProcessor::FIELD_REVERSE] ?? 0),
            'columns' => $titles,
            // "data[tt_content][123]" — the sibling select fields are "<prefix>[<field>]".
            'fieldPrefix' => preg_replace('/\[[^\[\]]+\]$/', '', (string)$this->data['parameterArray']['itemFormElName']),
            'labels' => [
                'column' => $lang->sL(self::LLL . 'column'),
                'empty' => $lang->sL(self::LLL . 'empty'),
                'more' => $lang->sL(self::LLL . 'more'),
                'stackedBelow' => $lang->sL(self::LLL . 'stacked_below'),
                'sideBySideFrom' => $lang->sL(self::LLL . 'side_by_side_from'),
                'reversed' => $lang->sL(self::LLL . 'reversed'),
            ],
        ];

        $desktop = htmlspecialchars($lang->sL(self::LLL . 'desktop'));
        $mobile = htmlspecialchars($lang->sL(self::LLL . 'mobile'));
        $resultArray['html'] = '
            <div class="formengine-field-item t3js-formengine-field-item">
                <div class="form-wizards-wrap">
                    <div class="form-wizards-element">
                        <div class="conn-grid-preview" id="' . htmlspecialchars($id) . '"
                             data-state="' . htmlspecialchars((string)json_encode($state, JSON_THROW_ON_ERROR)) . '">
                            <div class="conn-grid-preview__bar">
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-default active" data-view="desktop" aria-pressed="true">' . $desktop . '</button>
                                    <button type="button" class="btn btn-default" data-view="mobile" aria-pressed="false">' . $mobile . '</button>
                                </div>
                                <span class="conn-grid-preview__hint" data-hint></span>
                            </div>
                            <div class="conn-grid-preview__stage">
                                <div class="conn-grid-preview__frame" data-frame>
                                    <div class="conn-grid-preview__row" data-row></div>
                                </div>
                            </div>
                            <code class="conn-grid-preview__classes" data-classes></code>
                        </div>
                    </div>
                </div>
            </div>';

        $resultArray['stylesheetFiles'][] = 'EXT:conn_t3wtk_elements/Resources/Public/Css/grid-preview.css';
        $resultArray['javaScriptModules'][] = JavaScriptModuleInstruction::create('@connetation/t3wtk-elements/grid-preview.js')
            ->instance($id);

        return $resultArray;
    }

    /**
     * Titles of the content elements in each column of this container.
     *
     * @param list<int> $colPosList
     * @return list<array{titles: list<string>, more: int}> per column: up to MAX_TITLES titles and the count of the rest
     */
    private function childTitles(array $row, array $colPosList): array
    {
        $empty = array_fill(0, count($colPosList), ['titles' => [], 'more' => 0]);
        $uid = $row['uid'] ?? 0;
        if (!is_numeric($uid) || (int)$uid <= 0) {
            return $empty;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $queryBuilder->getRestrictions()->add(
            new WorkspaceRestriction((int)$this->getBackendUser()->workspace)
        );
        $records = $queryBuilder
            ->select('*')
            ->from('tt_content')
            ->where(
                $queryBuilder->expr()->eq('tx_container_parent', $queryBuilder->createNamedParameter((int)$uid, Connection::PARAM_INT)),
                $queryBuilder->expr()->in('colPos', $queryBuilder->createNamedParameter($colPosList, Connection::PARAM_INT_ARRAY))
            )
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative();

        $columns = $empty;
        $index = array_flip($colPosList);
        foreach ($records as $record) {
            $i = $index[(int)$record['colPos']] ?? null;
            if ($i === null) {
                continue;
            }
            if (count($columns[$i]['titles']) < self::MAX_TITLES) {
                $columns[$i]['titles'][] = BackendUtility::getRecordTitle('tt_content', $record);
            } else {
                $columns[$i]['more']++;
            }
        }

        return $columns;
    }

    /**
     * FormEngine hands select values over as arrays.
     */
    private function first(mixed $value): string
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        return (string)($value ?? '');
    }
}
