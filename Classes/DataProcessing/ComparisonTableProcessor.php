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

namespace Connetation\T3wtkElements\DataProcessing;

use Connetation\T3wtkBase\DataProcessing\AbstractItemsProcessor;
use Connetation\T3wtkBase\Service\ButtonStyleItemsProcFunc;

/**
 * Comparison Table (conn_comparison_table): package columns from the FlexForm,
 * feature rows from tx_conn_t3wtk_elements_domain_model_comparison_row.
 *
 * Template variables:
 *   settings.tableColumns  list of {title, subtitle, buttonLabel, buttonLink, buttonClass, highlight}
 *   settings.columnCount   2–4, settings.colspan = columnCount + 1
 *   settings.hasButtons    any column has a button
 *   sections               list of {title, rows}; a group-heading row starts a new
 *                          section, rows before the first heading get an untitled one
 *   rows[].cells           list of {type: yes|no|text|empty, text, highlight}
 */
final class ComparisonTableProcessor extends AbstractItemsProcessor
{
    private const TABLE = 'tx_conn_t3wtk_elements_domain_model_comparison_row';
    private const SETTINGS_FIELD = 'tx_conn_t3wtk_elements_comparison_table_settings';

    private const YES = ['yes', '✓', '✔'];
    private const NO = ['no', '✗', '✘'];

    protected function getTable(): string
    {
        return self::TABLE;
    }

    protected function getDefaultTargetVariable(): string
    {
        return 'rows';
    }

    protected function getSettingsField(array $processorConfiguration): string
    {
        return $processorConfiguration['settingsField'] ?? self::SETTINGS_FIELD;
    }

    protected function resolveSettings(array $raw, string $settingsField): array
    {
        $count = (int)($raw['columnCount'] ?? 3);
        $count = $count >= 2 && $count <= 4 ? $count : 3;
        $highlight = (int)($raw['highlight'] ?? 0);
        $highlight = $highlight >= 1 && $highlight <= $count ? $highlight : 0;

        $buttonStyle = trim((string)($raw['buttonStyle'] ?? ''));
        $buttonStyle = ButtonStyleItemsProcFunc::isButtonClass($buttonStyle) ? $buttonStyle : '';

        $columns = [];
        $hasButtons = false;
        for ($i = 1; $i <= $count; $i++) {
            $label = trim((string)($raw['column' . $i . 'ButtonLabel'] ?? ''));
            $link = trim((string)($raw['column' . $i . 'ButtonLink'] ?? ''));
            $hasButtons = $hasButtons || ($label !== '' && $link !== '');
            $columns[] = [
                'title'       => trim((string)($raw['column' . $i . 'Title'] ?? '')),
                'subtitle'    => trim((string)($raw['column' . $i . 'Subtitle'] ?? '')),
                'buttonLabel' => $label,
                'buttonLink'  => $link,
                // Like Pricing: the highlighted package gets the filled button.
                'buttonClass' => $buttonStyle !== ''
                    ? $buttonStyle
                    : ($i === $highlight ? 'btn btn-primary' : 'btn btn-outline-primary'),
                'highlight'   => $i === $highlight,
            ];
        }

        return [
            'columnCount'    => $count,
            'colspan'        => $count + 1,
            'tableColumns'   => $columns,
            'hasButtons'     => $hasButtons,
            'highlight'      => $highlight,
            'highlightBadge' => trim((string)($raw['highlightBadge'] ?? '')),
            'featureLabel'   => trim((string)($raw['featureLabel'] ?? '')),
            'stickyHeader'   => (bool)($raw['stickyHeader'] ?? true),
            'striped'        => (bool)($raw['striped'] ?? false),
        ];
    }

    protected function defaultSettings(string $settingsField): array
    {
        return $this->resolveSettings([], $settingsField);
    }

    protected function finalizeProcessedData(
        array $processedData,
        array $rows,
        array $settings,
        string $settingsField,
        int $contentElementUid
    ): array {
        $sections = [];
        $current = ['title' => '', 'rows' => []];
        foreach ($rows as $row) {
            if (($row['row_type'] ?? 'feature') === 'group') {
                if ($current['title'] !== '' || $current['rows'] !== []) {
                    $sections[] = $current;
                }
                $current = ['title' => (string)$row['label'], 'rows' => []];
                continue;
            }
            $cells = [];
            for ($i = 1; $i <= $settings['columnCount']; $i++) {
                $cells[] = $this->cell((string)($row['value_' . $i] ?? '')) + ['highlight' => $i === $settings['highlight']];
            }
            $current['rows'][] = [
                'uid'         => (int)$row['uid'],
                'label'       => (string)$row['label'],
                'description' => (string)($row['description'] ?? ''),
                'cells'       => $cells,
            ];
        }
        if ($current['title'] !== '' || $current['rows'] !== []) {
            $sections[] = $current;
        }

        $processedData['sections'] = $sections;

        return $processedData;
    }

    /**
     * @return array{type: string, text: string}
     */
    private function cell(string $value): array
    {
        $value = trim($value);
        $key = mb_strtolower($value);

        return match (true) {
            $value === '' => ['type' => 'empty', 'text' => ''],
            in_array($key, self::YES, true) => ['type' => 'yes', 'text' => ''],
            in_array($key, self::NO, true) => ['type' => 'no', 'text' => ''],
            default => ['type' => 'text', 'text' => $value],
        };
    }
}
