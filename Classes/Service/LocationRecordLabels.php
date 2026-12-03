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

namespace Connetation\T3wtkElements\Service;

use Connetation\T3wtkElements\Utility\OpeningHours;
use TYPO3\CMS\Core\Localization\LanguageService;

/**
 * Record titles (ctrl.label_userFunc) for the opening hours rows of a
 * Location, so the list reads "Mo–Fr 08:00–12:00" / "24.12.2026 Closed".
 */
final class LocationRecordLabels
{
    private const LLL = 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang.xlf:';

    public function hours(array &$parameters): void
    {
        $row = $parameters['row'] ?? [];
        $days = $this->daysLabel($this->mask($row['days'] ?? 0));
        $times = $this->times($row['opens'] ?? null, $row['closes'] ?? null);
        $parameters['title'] = trim($days . ' ' . $times) ?: '–';
    }

    public function exception(array &$parameters): void
    {
        $row = $parameters['row'] ?? [];
        $from = OpeningHours::normalizeDate($row['date_from'] ?? null);
        $to = OpeningHours::normalizeDate($row['date_to'] ?? null);
        $dates = $from === null ? '–' : $this->date($from) . ($to !== null && $to !== $from ? ' – ' . $this->date($to) : '');
        $closed = (bool)($row['closed'] ?? true);
        $hours = $closed
            ? $this->translate('hours.closed')
            : $this->times($row['opens'] ?? null, $row['closes'] ?? null);
        $note = trim((string)($row['note'] ?? ''));
        $parameters['title'] = $dates . ': ' . $hours . ($note !== '' ? ' (' . $note . ')' : '');
    }

    /** Bitmask from the stored int, or from the item list FormEngine passes for inline headers. */
    private function mask(mixed $value): int
    {
        if (is_array($value)) {
            $mask = 0;
            foreach ($value as $bit) {
                $mask |= (int)$bit;
            }
            return $mask;
        }
        return (int)$value;
    }

    private function daysLabel(int $mask): string
    {
        $parts = [];
        foreach (OpeningHours::dayRanges(OpeningHours::daysFromMask($mask)) as [$first, $last]) {
            $parts[] = $first === $last
                ? $this->translate('day.short.' . $first)
                : $this->translate('day.short.' . $first) . '–' . $this->translate('day.short.' . $last);
        }
        return implode(', ', $parts);
    }

    private function times(mixed $opens, mixed $closes): string
    {
        $opens = OpeningHours::normalizeTime($opens);
        $closes = OpeningHours::normalizeTime($closes);
        return $opens !== null && $closes !== null ? $opens . '–' . $closes : '';
    }

    private function date(string $isoDate): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $isoDate);
        return $date ? $date->format($this->translate('date.format') ?: 'd.m.Y') : $isoDate;
    }

    private function translate(string $key): string
    {
        $languageService = $GLOBALS['LANG'] ?? null;
        return $languageService instanceof LanguageService ? (string)$languageService->sL(self::LLL . $key) : '';
    }
}
