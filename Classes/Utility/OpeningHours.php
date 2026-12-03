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

namespace Connetation\T3wtkElements\Utility;

/**
 * Opening hours of Location records (Map & Location):
 * normalises the stored times/dates and builds the week.
 *
 * Rows: tx_conn_t3wtk_elements_domain_model_location_hours (days bitmask,
 * bit 0 = Monday … bit 6 = Sunday, opens, closes) and
 * tx_conn_t3wtk_elements_domain_model_location_exception (date_from, date_to,
 * closed, opens, closes, note). Weekdays are numbered 1 (Monday) to 7 (Sunday)
 * like ISO-8601 / PHP date('N').
 */
final class OpeningHours
{
    public const DAYS = [1, 2, 3, 4, 5, 6, 7];

    /**
     * "08:00" from "08:00:00", "8:00", an ISO date-time ("1970-01-01T08:00:00Z")
     * or seconds since midnight; null if empty or invalid.
     */
    public static function normalizeTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            $seconds = (int)$value % 86400;
            return sprintf('%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60));
        }
        if (is_string($value) && preg_match('/(?:^|T|\s)(\d{1,2}):(\d{2})/', $value, $m)) {
            $hours = (int)$m[1];
            $minutes = (int)$m[2];
            if ($hours <= 24 && $minutes < 60) {
                return sprintf('%02d:%02d', $hours, $minutes);
            }
        }
        return null;
    }

    /** "2026-12-24" from a DATE value, an ISO date-time or a timestamp; null if empty. */
    public static function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0' || $value === '0000-00-00') {
            return null;
        }
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return date('Y-m-d', (int)$value);
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_string($value) && preg_match('/^(\d{4}-\d{2}-\d{2})/', $value, $m)) {
            return $m[1];
        }
        return null;
    }

    /** Weekdays (1–7) set in a days bitmask. */
    public static function daysFromMask(int $mask): array
    {
        return array_values(array_filter(self::DAYS, static fn (int $day): bool => ($mask & (1 << ($day - 1))) !== 0));
    }

    /**
     * Ranges of consecutive weekdays: [1,2,3,4,5,7] → [[1,5],[7,7]].
     *
     * @param int[] $days
     * @return array<int, array{int, int}>
     */
    public static function dayRanges(array $days): array
    {
        $ranges = [];
        foreach ($days as $day) {
            $last = array_key_last($ranges);
            if ($last !== null && $ranges[$last][1] === $day - 1) {
                $ranges[$last][1] = $day;
            } else {
                $ranges[] = [$day, $day];
            }
        }
        return $ranges;
    }

    /**
     * Time slots per weekday, sorted by opening time.
     * A closing time of 00:00 means midnight (24:00).
     *
     * @return array<int, array<int, array{string, string}>> 1..7 => [[opens, closes], …]
     */
    public static function week(array $hoursRows): array
    {
        $week = array_fill_keys(self::DAYS, []);
        foreach ($hoursRows as $row) {
            $slot = self::slot($row['opens'] ?? null, $row['closes'] ?? null);
            if ($slot === null) {
                continue;
            }
            foreach (self::daysFromMask((int)($row['days'] ?? 0)) as $day) {
                $week[$day][] = $slot;
            }
        }
        foreach ($week as &$slots) {
            usort($slots, static fn (array $a, array $b): int => strcmp($a[0], $b[0]));
            $slots = array_values(array_unique($slots, SORT_REGULAR));
        }
        return $week;
    }

    /**
     * Consecutive weekdays with the same hours as one group, for a compact
     * table: Mon–Thu 08:00–12:00, 13:00–17:00 / Fri 08:00–14:00 / Sat–Sun closed.
     *
     * @param array<int, array<int, array{string, string}>> $week from week()
     * @return array<int, array{from: int, to: int, days: int[], slots: array<int, array{string, string}>}>
     */
    public static function groups(array $week): array
    {
        $groups = [];
        foreach (self::DAYS as $day) {
            $slots = $week[$day] ?? [];
            $last = array_key_last($groups);
            if ($last !== null && $groups[$last]['slots'] === $slots) {
                $groups[$last]['to'] = $day;
                $groups[$last]['days'][] = $day;
            } else {
                $groups[] = ['from' => $day, 'to' => $day, 'days' => [$day], 'slots' => $slots];
            }
        }
        return $groups;
    }

    /**
     * Special opening hours, sorted by start date. Rows without a start date
     * are skipped; a missing end date means a single day.
     *
     * @return array<int, array{from: string, to: string, closed: bool, slots: array<int, array{string, string}>, note: string}>
     */
    public static function exceptions(array $exceptionRows): array
    {
        $exceptions = [];
        foreach ($exceptionRows as $row) {
            $from = self::normalizeDate($row['date_from'] ?? null);
            if ($from === null) {
                continue;
            }
            $to = self::normalizeDate($row['date_to'] ?? null) ?? $from;
            if ($to < $from) {
                [$from, $to] = [$to, $from];
            }
            $slot = (bool)($row['closed'] ?? true) ? null : self::slot($row['opens'] ?? null, $row['closes'] ?? null);
            $exceptions[] = [
                'from'   => $from,
                'to'     => $to,
                // "Closed" unticked but no valid times: treat as closed.
                'closed' => $slot === null,
                'slots'  => $slot === null ? [] : [$slot],
                'note'   => trim((string)($row['note'] ?? '')),
            ];
        }
        usort($exceptions, static fn (array $a, array $b): int => strcmp($a['from'], $b['from']));
        return $exceptions;
    }

    /** @return array{string, string}|null */
    private static function slot(mixed $opens, mixed $closes): ?array
    {
        $opens = self::normalizeTime($opens);
        $closes = self::normalizeTime($closes);
        if ($opens === null || $closes === null) {
            return null;
        }
        if ($closes === '00:00') {
            $closes = '24:00';
        }
        return $closes > $opens ? [$opens, $closes] : null;
    }
}
