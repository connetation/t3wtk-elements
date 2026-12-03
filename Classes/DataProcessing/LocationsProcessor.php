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

use Connetation\T3wtkBase\Utility\PhoneUtility;
use Connetation\T3wtkElements\Utility\OpeningHours;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\FrontendRestrictionContainer;
use TYPO3\CMS\Core\Imaging\ImageManipulation\CropVariantCollection;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Resource\FileCollector;
use TYPO3\CMS\Core\Service\FlexFormService;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Map & Location with source "Locations": loads the selected Location records
 * (hand-picked or all of a folder) with their opening hours, special opening
 * hours and the pin positions set in the element.
 *
 * Adds to the view:
 *  - locations:          list of locations, see buildLocation()
 *  - locationsTimeZone:  time zone for "Open now" (PHP default time zone)
 *  - locationsJsonLd:    LocalBusiness JSON-LD (only with settings.structuredData)
 *  - contactPin:         source "contact" (single address): its pin on the
 *                        illustration ({"contact": [x, y]} in settings.pins)
 *  - locationsMapRatio:  aspect ratio of the element's illustration (default
 *                        crop, "4069 / 2160"), 16 / 9 for the placeholder like
 *                        in the pin picker; used when the map is stacked
 *
 * Each location may have its own map image with one pin (mapImage, mapRatio,
 * mapPin), shown instead of the element's illustration while it is selected.
 *
 * Empty "locations" when the element uses the site/element contact data
 * (source "contact", the default and the behaviour before 3.5.0).
 */
final class LocationsProcessor implements DataProcessorInterface
{
    private const TABLE = 'tx_conn_t3wtk_elements_domain_model_location';
    private const TABLE_HOURS = 'tx_conn_t3wtk_elements_domain_model_location_hours';
    private const TABLE_EXCEPTIONS = 'tx_conn_t3wtk_elements_domain_model_location_exception';

    private const IMAGE_FIELD = 'tx_conn_t3wtk_elements_map_illustration_image';

    private const SCHEMA_DAYS = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly FlexFormService $flexFormService,
        private readonly ResourceFactory $resourceFactory,
    ) {}

    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData
    ): array {
        $fieldName = (string)$cObj->stdWrapValue('fieldName', $processorConfiguration, 'pi_flexform');
        $flexData = $this->flexFormService->convertFlexFormContentToArray((string)($processedData['data'][$fieldName] ?? ''));
        $settings = is_array($flexData['settings'] ?? null) ? $flexData['settings'] : [];

        $processedData['locations'] = [];
        $processedData['locationsTimeZone'] = date_default_timezone_get();
        $processedData['locationsJsonLd'] = '';
        $processedData['locationsMapRatio'] = $this->illustrationRatio($processedData['data'] ?? []) ?? '16 / 9';
        // Single address (source "contact"): its pin on the illustration
        $processedData['contactPin'] = null;

        $source = (string)($settings['source'] ?? 'contact');
        $rows = match ($source) {
            'manual' => $this->fetchByUids($this->uidsFromGroupField((string)($settings['locations'] ?? ''))),
            'folder' => $this->fetchByFolder($this->uidsFromGroupField((string)($settings['locationsFolder'] ?? ''))[0] ?? 0),
            default  => [],
        };
        if ($rows === []) {
            if (!in_array($source, ['manual', 'folder'], true)) {
                $processedData['contactPin'] = $this->decodePins((string)($settings['pins'] ?? ''), 'contact');
            }
            return $processedData;
        }

        $uids = array_map(static fn (array $row): int => (int)$row['uid'], $rows);
        $hours = $this->fetchChildren(self::TABLE_HOURS, $uids);
        $exceptions = $this->fetchChildren(self::TABLE_EXCEPTIONS, $uids);
        $pins = $this->decodePins((string)($settings['pins'] ?? ''));

        $site = $cObj->getRequest()->getAttribute('site');
        $siteCompany = $site instanceof Site ? trim((string)($site->getSettings()->get('contact.address.company', '') ?? '')) : '';

        // Hide special opening hours that ended before yesterday (the page may
        // stay cached for a day; the browser hides the rest).
        $yesterday = (new \DateTimeImmutable('yesterday'))->format('Y-m-d');

        $locations = [];
        foreach ($rows as $row) {
            $uid = (int)$row['uid'];
            $location = $this->buildLocation(
                $row,
                $hours[$uid] ?? [],
                array_values(array_filter(
                    OpeningHours::exceptions($exceptions[$uid] ?? []),
                    static fn (array $exception): bool => $exception['to'] >= $yesterday
                )),
                $pins[$uid] ?? null,
                $siteCompany
            );
            $location['mapImage'] = $this->firstFile(self::TABLE, 'map_image', $row);
            $location['mapRatio'] = $location['mapImage'] !== null ? $this->ratio($location['mapImage']) : null;
            $location['mapPin'] = $this->decodePins((string)($row['map_pin'] ?? ''), 'self');
            $locations[] = $location;
        }

        $processedData['locations'] = $locations;
        if ((bool)($settings['structuredData'] ?? false)) {
            $processedData['locationsJsonLd'] = $this->jsonLd($locations, count($locations) > 1);
        }

        return $processedData;
    }

    private function buildLocation(array $row, array $hoursRows, array $exceptions, ?array $pin, string $siteCompany): array
    {
        $street = trim((string)$row['street']);
        $zip = trim((string)$row['zip']);
        $city = trim((string)$row['city']);
        $country = trim((string)$row['country']);
        $latitude = $this->coordinate((string)$row['latitude'], 90);
        $longitude = $this->coordinate((string)$row['longitude'], 180);
        $addressText = implode(', ', array_filter([$street, trim($zip . ' ' . $city), $country]));
        $hasCoordinates = $latitude !== null && $longitude !== null;
        // Google Maps query: the address (shows the place name), else the coordinates.
        $mapsQuery = $addressText !== '' ? $addressText : ($hasCoordinates ? $latitude . ',' . $longitude : '');

        $directionsUrl = trim((string)$row['directions_url']);
        if ($directionsUrl === '' && $mapsQuery !== '') {
            $directionsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($hasCoordinates ? $latitude . ',' . $longitude : $mapsQuery);
        }

        $week = OpeningHours::week($hoursRows);
        $days = [];
        foreach (OpeningHours::groups($week) as $group) {
            $days[] = [
                'from'     => $group['from'],
                'to'       => $group['to'],
                'range'    => $group['from'] !== $group['to'],
                'daysList' => implode(',', $group['days']),
                'slots'    => array_map(static fn (array $slot): string => $slot[0] . '–' . $slot[1], $group['slots']),
            ];
        }
        $hasHours = array_filter($week) !== [];

        $phone = trim((string)$row['phone']);

        return [
            'uid'           => (int)$row['uid'],
            'name'          => trim((string)$row['name']),
            'company'       => trim((string)$row['company']) ?: $siteCompany,
            'street'        => $street,
            'zip'           => $zip,
            'city'          => $city,
            'country'       => $country,
            'addressText'   => $addressText,
            'phone'         => $phone,
            'phoneDial'     => $phone !== '' ? PhoneUtility::sanitizeForDialing($phone) : '',
            'email'         => trim((string)$row['email']),
            'directionsUrl' => $directionsUrl,
            'mapsQuery'     => $mapsQuery,
            'latitude'      => $latitude,
            'longitude'     => $longitude,
            'hasHours'      => $hasHours,
            'days'          => $days,
            'week'          => $week,
            'exceptions'    => array_map(static fn (array $exception): array => $exception + [
                'fromDate'  => new \DateTimeImmutable($exception['from']),
                'toDate'    => new \DateTimeImmutable($exception['to']),
                'singleDay' => $exception['from'] === $exception['to'],
                'slotsText' => implode(', ', array_map(static fn (array $slot): string => $slot[0] . '–' . $slot[1], $exception['slots'])),
            ], $exceptions),
            'hoursNote'     => trim((string)($row['hours_note'] ?? '')),
            // For "Open now" / today's row in the browser (the page is cached).
            'schedule'      => json_encode([
                'week'       => array_values($week),
                'exceptions' => array_map(
                    static fn (array $exception): array => ['from' => $exception['from'], 'to' => $exception['to'], 'slots' => $exception['slots']],
                    $exceptions
                ),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            'pin'           => $pin,
        ];
    }

    /** @param array<int, array<string, mixed>> $locations */
    private function jsonLd(array $locations, bool $multiple): string
    {
        $graph = [];
        foreach ($locations as $location) {
            $name = $location['company'] !== ''
                ? $location['company'] . ($multiple && $location['name'] !== '' ? ' – ' . $location['name'] : '')
                : $location['name'];
            $business = array_filter([
                '@type'     => 'LocalBusiness',
                'name'      => $name,
                'telephone' => $location['phone'],
                'email'     => $location['email'],
                'address'   => array_filter([
                    '@type'           => 'PostalAddress',
                    'streetAddress'   => $location['street'],
                    'postalCode'      => $location['zip'],
                    'addressLocality' => $location['city'],
                    'addressCountry'  => $location['country'],
                ]),
            ]);
            if ($location['latitude'] !== null && $location['longitude'] !== null) {
                $business['geo'] = [
                    '@type'     => 'GeoCoordinates',
                    'latitude'  => (float)$location['latitude'],
                    'longitude' => (float)$location['longitude'],
                ];
            }

            // One specification per time slot, with all weekdays sharing it.
            $bySlot = [];
            foreach ($location['week'] as $day => $slots) {
                foreach ($slots as [$opens, $closes]) {
                    $bySlot[$opens . '-' . $closes]['days'][] = self::SCHEMA_DAYS[$day];
                    $bySlot[$opens . '-' . $closes]['opens'] = $opens;
                    $bySlot[$opens . '-' . $closes]['closes'] = $closes === '24:00' ? '23:59' : $closes;
                }
            }
            foreach ($bySlot as $slot) {
                $business['openingHoursSpecification'][] = [
                    '@type'     => 'OpeningHoursSpecification',
                    'dayOfWeek' => $slot['days'],
                    'opens'     => $slot['opens'],
                    'closes'    => $slot['closes'],
                ];
            }
            foreach ($location['exceptions'] as $exception) {
                // schema.org: closed all day = opens and closes at 00:00.
                $slots = $exception['closed'] ? [['00:00', '00:00']] : $exception['slots'];
                foreach ($slots as [$opens, $closes]) {
                    $business['specialOpeningHoursSpecification'][] = [
                        '@type'         => 'OpeningHoursSpecification',
                        'validFrom'     => $exception['from'],
                        'validThrough'  => $exception['to'],
                        'opens'         => $opens,
                        'closes'        => $closes === '24:00' ? '23:59' : $closes,
                    ];
                }
            }
            $graph[] = $business;
        }

        $data = ['@context' => 'https://schema.org'] + (count($graph) === 1 ? $graph[0] : ['@graph' => $graph]);

        // JSON_HEX_TAG: no "</script>" can end the script element early.
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    /** Aspect ratio of the element's illustration with its default crop, e.g. "4069 / 2160". */
    private function illustrationRatio(array $record): ?string
    {
        $file = $this->firstFile('tt_content', self::IMAGE_FIELD, $record);
        return $file !== null ? $this->ratio($file) : null;
    }

    /** First file of a file field (language/workspace overlays handled by FileCollector). */
    private function firstFile(string $table, string $field, array $record): ?FileReference
    {
        if ((int)($record['uid'] ?? 0) <= 0 || (int)($record[$field] ?? 0) <= 0) {
            return null;
        }
        $collector = GeneralUtility::makeInstance(FileCollector::class);
        $collector->addFilesFromRelation($table, $field, $record);
        $file = $collector->getFiles()[0] ?? null;
        return $file instanceof FileReference ? $file : null;
    }

    /** Aspect ratio with the default crop, e.g. "4069 / 2160". */
    private function ratio(FileReference $reference): ?string
    {
        $width = (float)$reference->getProperty('width');
        $height = (float)$reference->getProperty('height');
        if ($width <= 0 || $height <= 0) {
            return null;
        }
        $area = CropVariantCollection::create((string)$reference->getProperty('crop'))->getCropArea('default');
        if (!$area->isEmpty()) {
            $width *= $area->getWidth();
            $height *= $area->getHeight();
        }
        return round($width) . ' / ' . round($height);
    }

    /** "47.8095" (normalised decimal) or null if empty or out of range. */
    private function coordinate(string $value, int $limit): ?string
    {
        $value = str_replace(',', '.', trim($value));
        if ($value === '' || !is_numeric($value) || abs((float)$value) > $limit) {
            return null;
        }
        return rtrim(rtrim(number_format((float)$value, 6, '.', ''), '0'), '.');
    }

    /**
     * Pins set with the pin picker: {"<location uid>": [x, y]} in percent of the image.
     * With $singleKey (a Location's own map, {"self": [x, y]}): that one pin or null.
     *
     * @return array<int|string, array{x: float, y: float}>|array{x: float, y: float}|null
     */
    private function decodePins(string $json, ?string $singleKey = null): ?array
    {
        try {
            $data = json_decode($json, true, 4, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $singleKey !== null ? null : [];
        }
        $pins = [];
        foreach (is_array($data) ? $data : [] as $uid => $position) {
            if (!is_array($position) || !is_numeric($position[0] ?? null) || !is_numeric($position[1] ?? null)) {
                continue;
            }
            $pins[$singleKey !== null ? (string)$uid : (int)$uid] = [
                'x' => round(max(0.0, min(100.0, (float)$position[0])), 2),
                'y' => round(max(0.0, min(100.0, (float)$position[1])), 2),
            ];
        }
        return $singleKey !== null ? ($pins[$singleKey] ?? null) : $pins;
    }

    private function fetchByUids(array $uids): array
    {
        if ($uids === []) {
            return [];
        }
        $queryBuilder = $this->queryBuilder(self::TABLE);
        $rows = $queryBuilder
            ->select('*')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($uids, ArrayParameterType::INTEGER)))
            ->executeQuery()
            ->fetchAllAssociative();

        $byUid = array_column($rows, null, 'uid');
        $ordered = [];
        foreach ($uids as $uid) {
            if (isset($byUid[$uid])) {
                $ordered[] = $byUid[$uid];
            }
        }
        return $ordered;
    }

    private function fetchByFolder(int $folderUid): array
    {
        if ($folderUid === 0) {
            return [];
        }
        $queryBuilder = $this->queryBuilder(self::TABLE);
        return $queryBuilder
            ->select('*')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($folderUid, ParameterType::INTEGER)))
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative();
    }

    /** @return array<int, array<int, array<string, mixed>>> rows grouped by location uid */
    private function fetchChildren(string $table, array $locationUids): array
    {
        $queryBuilder = $this->queryBuilder($table);
        $rows = $queryBuilder
            ->select('*')
            ->from($table)
            ->where($queryBuilder->expr()->in('location', $queryBuilder->createNamedParameter($locationUids, ArrayParameterType::INTEGER)))
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int)$row['location']][] = $row;
        }
        return $grouped;
    }

    /** Uids from a group field value ("12,14" or "tx_…_location_12,tx_…_location_14"). */
    private function uidsFromGroupField(string $value): array
    {
        $uids = [];
        foreach (explode(',', $value) as $item) {
            if (preg_match('/(\d+)$/', trim($item), $m) && (int)$m[1] > 0) {
                $uids[] = (int)$m[1];
            }
        }
        return array_values(array_unique($uids));
    }

    private function queryBuilder(string $table): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->setRestrictions(new FrontendRestrictionContainer());
        return $queryBuilder;
    }
}
