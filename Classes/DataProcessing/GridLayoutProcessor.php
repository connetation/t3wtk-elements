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

use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Builds the Bootstrap row/column classes for the grid containers from the
 * "Grid" palette fields (gutter, vertical align, stack breakpoint, ratio,
 * reverse order on mobile).
 *
 * The field defaults (gutter 4, no align, breakpoint md, ratio 6, no reverse)
 * reproduce the markup the grids rendered before these fields existed, so
 * existing records render unchanged.
 *
 * Exposes {grid.row} and {grid.columns.N} to the Grid*.html templates.
 */
final class GridLayoutProcessor implements DataProcessorInterface
{
    public const FIELD_RATIO = 'tx_conn_t3wtk_elements_grid_ratio';
    public const FIELD_GUTTER = 'tx_conn_t3wtk_elements_grid_gutter';
    public const FIELD_ALIGN = 'tx_conn_t3wtk_elements_grid_align';
    public const FIELD_BREAKPOINT = 'tx_conn_t3wtk_elements_grid_breakpoint';
    public const FIELD_REVERSE = 'tx_conn_t3wtk_elements_grid_reverse';

    public const RATIOS = [3, 4, 5, 6, 7, 8, 9];
    private const GUTTERS = [0, 1, 2, 3, 4, 5];
    private const ALIGNS = ['start', 'center', 'end'];
    private const BREAKPOINTS = ['sm', 'md', 'lg'];

    private const DEFAULT_RATIO = 6;
    private const DEFAULT_GUTTER = 4;
    private const DEFAULT_BREAKPOINT = 'md';

    /** Column spans for grids whose split is fixed by the CType. conn_grid_2col reads the ratio field. */
    private const FIXED_SPANS = [
        'conn_grid_3col' => [4, 4, 4],
        'conn_grid_4col' => [3, 3, 3, 3],
        // Deprecated, kept rendering until ConsolidateTwoColumnGridsUpdate has run.
        'conn_grid_4_8' => [4, 8],
        'conn_grid_8_4' => [8, 4],
    ];

    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData
    ): array {
        $data = $processedData['data'] ?? [];
        $cType = (string)($data['CType'] ?? '');

        $gutter = $this->pickInt($data[self::FIELD_GUTTER] ?? null, self::GUTTERS, self::DEFAULT_GUTTER);
        $ratio = $this->pickInt($data[self::FIELD_RATIO] ?? null, self::RATIOS, self::DEFAULT_RATIO);
        $align = in_array($data[self::FIELD_ALIGN] ?? '', self::ALIGNS, true) ? $data[self::FIELD_ALIGN] : '';
        $breakpoint = in_array($data[self::FIELD_BREAKPOINT] ?? '', self::BREAKPOINTS, true)
            ? $data[self::FIELD_BREAKPOINT]
            : self::DEFAULT_BREAKPOINT;

        $spans = self::FIXED_SPANS[$cType] ?? [$ratio, 12 - $ratio];
        // Only meaningful with exactly two columns: swap them while stacked.
        $reverse = count($spans) === 2 && (bool)($data[self::FIELD_REVERSE] ?? false);

        $columns = [];
        foreach ($spans as $index => $span) {
            $classes = ['col-12'];
            // 4 columns keep their 2×2 step on small screens, as before.
            if ($cType === 'conn_grid_4col' && $breakpoint !== 'sm') {
                $classes[] = 'col-sm-6';
            }
            $classes[] = 'col-' . $breakpoint . '-' . $span;
            if ($reverse) {
                // Stacked: column 2 first. From the breakpoint up: source order.
                $classes[] = 'order-' . (2 - $index);
                $classes[] = 'order-' . $breakpoint . '-' . ($index + 1);
            }
            $columns[] = implode(' ', $classes);
        }

        $rowClasses = ['row', 'g-' . $gutter];
        if ($align !== '') {
            $rowClasses[] = 'align-items-' . $align;
        }

        $processedData[$processorConfiguration['as'] ?? 'grid'] = [
            'row' => implode(' ', $rowClasses),
            'columns' => $columns,
        ];

        return $processedData;
    }

    /**
     * @param list<int> $allowed
     */
    private function pickInt(mixed $value, array $allowed, int $default): int
    {
        if ($value === null || $value === '') {
            return $default;
        }
        $value = (int)$value;

        return in_array($value, $allowed, true) ? $value : $default;
    }
}
