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

use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Imaging\ImageManipulation\CropVariantCollection;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\ProcessedFile;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Utility\StringUtility;

/**
 * renderType "connMapPins" (Map & Location, FlexForm settings.pins):
 * shows the illustration image (or the placeholder grid) with one draggable
 * pin per selected location. The value is JSON, {"<location uid>": [x, y]}
 * in percent of the image (default crop variant).
 *
 * Reads the location selection of the same sheet (settings.source /
 * settings.locations / settings.locationsFolder), so after changing it the
 * form reloads (onChange) and shows the new locations; the image is read
 * from the saved record.
 *
 * On a Location record (TCA config "pinImageField"): one pin on the record's
 * own map image, value {"self": [x, y]}.
 */
final class MapPinsElement extends AbstractFormElement
{
    private const LOCATION_TABLE = 'tx_conn_t3wtk_elements_domain_model_location';
    private const IMAGE_FIELD = 'tx_conn_t3wtk_elements_map_illustration_image';
    private const LLL = 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang_be.xlf:map.pins.';
    private const LLL_FIELD = 'LLL:EXT:conn_t3wtk_elements/Resources/Private/Language/locallang_be.xlf:map.pins';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly ResourceFactory $resourceFactory,
    ) {}

    public function render(): array
    {
        $resultArray = $this->initializeResultArray();
        $parameterArray = $this->data['parameterArray'];
        $lang = $this->getLanguageService();
        $fieldId = StringUtility::getUniqueId('formengine-map-pins-');

        $value = (string)($parameterArray['itemFormElValue'] ?? '');
        $pinImageField = (string)($parameterArray['fieldConf']['config']['pinImageField'] ?? '');
        if ($pinImageField !== '') {
            // Single pin on this record's own image.
            $table = (string)$this->data['tableName'];
            $image = $this->image($table, $pinImageField);
            $row = $this->data['databaseRow'] ?? [];
            $locations = $image !== null ? ['self' => $this->name($row)] : [];
            $emptyMessage = 'no_image';
        } else {
            $locations = $this->selectedLocations();
            $image = $this->image('tt_content', self::IMAGE_FIELD);
            $emptyMessage = 'no_locations';
        }

        $fieldInformationResult = $this->renderFieldInformation();
        $resultArray = $this->mergeChildReturnIntoExistingResult($resultArray, $fieldInformationResult, false);

        $html = [];
        $html[] = '<div class="formengine-field-item t3js-formengine-field-item">';
        $html[] = $fieldInformationResult['html'];
        $html[] = '<div class="form-control-wrap conn-map-pins" id="' . htmlspecialchars($fieldId) . '"'
            . ' data-label-not-placed="' . htmlspecialchars($lang->sL(self::LLL . 'not_placed')) . '"'
            . ' data-label-remove="' . htmlspecialchars($lang->sL(self::LLL . 'remove')) . '">';
        $html[] = '<input type="hidden" class="conn-map-pins__value" name="' . htmlspecialchars($parameterArray['itemFormElName']) . '" value="' . htmlspecialchars($value) . '">';

        if ($locations === []) {
            $html[] = '<p class="text-body-secondary">' . htmlspecialchars($lang->sL(self::LLL . $emptyMessage)) . '</p>';
        } else {
            $ratio = $image !== null ? $image['width'] . ' / ' . $image['height'] : '16 / 9';
            $ratioNumber = $image !== null ? round($image['width'] / $image['height'], 4) : round(16 / 9, 4);
            $html[] = '<div class="conn-map-pins__layout" role="group" aria-label="' . htmlspecialchars($lang->sL(self::LLL_FIELD)) . '">';
            $html[] = '<div class="conn-map-pins__toolbar">'
                . '<button type="button" class="btn btn-default btn-sm conn-map-pins__expand" aria-expanded="false"'
                . ' data-label-expand="' . htmlspecialchars($lang->sL(self::LLL . 'enlarge')) . '"'
                . ' data-label-collapse="' . htmlspecialchars($lang->sL(self::LLL . 'close')) . '">'
                . htmlspecialchars($lang->sL(self::LLL . 'enlarge'))
                . '</button></div>';
            $html[] = '<div class="conn-map-pins__stage' . ($image === null ? ' conn-map-pins__stage--placeholder' : '') . '" style="aspect-ratio: ' . $ratio . '; --conn-map-pins-ratio: ' . $ratioNumber . ';">';
            if ($image !== null) {
                $html[] = '<img class="conn-map-pins__image" src="' . htmlspecialchars($image['url']) . '" alt="" draggable="false">';
            }
            $html[] = '</div>';
            $html[] = '<ol class="conn-map-pins__list">';
            foreach ($locations as $uid => $name) {
                $html[] = '<li class="conn-map-pins__entry" data-uid="' . $uid . '">'
                    . '<button type="button" class="btn btn-default btn-sm conn-map-pins__select" data-uid="' . $uid . '" aria-pressed="false">'
                    . '<span class="conn-map-pins__dot" aria-hidden="true"></span>'
                    . '<span class="conn-map-pins__name">' . htmlspecialchars($name) . '</span>'
                    . '<span class="conn-map-pins__state"></span>'
                    . '</button>'
                    . '<button type="button" class="btn btn-link btn-sm conn-map-pins__remove" data-uid="' . $uid . '" hidden>'
                    . htmlspecialchars($lang->sL(self::LLL . 'remove'))
                    . '</button>'
                    . '</li>';
            }
            $html[] = '</ol>';
            $html[] = '</div>';
            $html[] = '<p class="conn-map-pins__help">' . htmlspecialchars($lang->sL(self::LLL . 'help')) . '</p>';
            $html[] = '<p class="conn-map-pins__help text-body-secondary">' . htmlspecialchars($lang->sL(self::LLL . 'save_hint')) . '</p>';
        }
        $html[] = '</div>';
        $html[] = '</div>';

        $resultArray['html'] = $this->wrapWithFieldsetAndLegend(implode(LF, $html));
        $resultArray['stylesheetFiles'][] = 'EXT:conn_t3wtk_elements/Resources/Public/Css/map-pins.css';
        $resultArray['javaScriptModules'][] = JavaScriptModuleInstruction::create('@connetation/t3wtk-elements/map-pins.js')
            ->instance($fieldId);

        return $resultArray;
    }

    /**
     * Locations of the current selection in this sheet.
     *
     * @return array<int|string, string> uid => name ("contact" for the single address)
     */
    private function selectedLocations(): array
    {
        $row = $this->data['flexFormRowData'] ?? [];
        $source = $this->firstValue($row['settings.source']['vDEF'] ?? 'contact');

        if ($source === 'manual') {
            $names = [];
            foreach ($this->uids($row['settings.locations']['vDEF'] ?? '') as $uid) {
                $record = BackendUtility::getRecord(self::LOCATION_TABLE, $uid, 'uid,name,city');
                if ($record !== null) {
                    $names[$uid] = $this->name($record);
                }
            }
            return $names;
        }

        if ($source === 'folder') {
            $folder = $this->uids($row['settings.locationsFolder']['vDEF'] ?? '')[0] ?? 0;
            if ($folder === 0) {
                return [];
            }
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::LOCATION_TABLE);
            $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
            $records = $queryBuilder
                ->select('uid', 'name', 'city')
                ->from(self::LOCATION_TABLE)
                ->where($queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($folder, \Doctrine\DBAL\ParameterType::INTEGER)))
                ->andWhere($queryBuilder->expr()->lte('t3ver_wsid', 0))
                ->orderBy('sorting')
                ->executeQuery()
                ->fetchAllAssociative();
            $names = [];
            foreach ($records as $record) {
                $names[(int)$record['uid']] = $this->name($record);
            }
            return $names;
        }

        // Single address (site settings / overrides in this sheet): one pin.
        $company = trim((string)$this->firstValue($row['settings.contact.address.company']['vDEF'] ?? ''));
        $city = trim((string)$this->firstValue($row['settings.contact.address.city']['vDEF'] ?? ''));
        $label = $company !== '' ? $company : ($city !== '' ? $city : $this->getLanguageService()->sL(self::LLL . 'address'));
        return ['contact' => $label];
    }

    private function name(array $record): string
    {
        $name = is_scalar($record['name'] ?? null) ? trim((string)$record['name']) : '';
        $city = is_scalar($record['city'] ?? null) ? trim((string)$record['city']) : '';
        return $name !== '' ? $name : ($city !== '' ? $city : '#' . ($record['uid'] ?? ''));
    }

    /**
     * First image of a file field of the saved record, default crop applied.
     *
     * @return array{url: string, width: int, height: int}|null
     */
    private function image(string $table, string $field): ?array
    {
        $uid = (int)($this->data['vanillaUid'] ?? 0);
        if ($uid <= 0) {
            return null;
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file_reference');
        $referenceUid = $queryBuilder
            ->select('uid')
            ->from('sys_file_reference')
            ->where(
                $queryBuilder->expr()->eq('tablenames', $queryBuilder->createNamedParameter($table)),
                $queryBuilder->expr()->eq('fieldname', $queryBuilder->createNamedParameter($field)),
                $queryBuilder->expr()->eq('uid_foreign', $queryBuilder->createNamedParameter($uid, \Doctrine\DBAL\ParameterType::INTEGER)),
            )
            ->orderBy('sorting_foreign')
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne();
        if (!$referenceUid) {
            return null;
        }

        try {
            $reference = $this->resourceFactory->getFileReferenceObject((int)$referenceUid);
            $processed = $reference->getOriginalFile()->process(
                ProcessedFile::CONTEXT_IMAGECROPSCALEMASK,
                array_filter(['maxWidth' => 2000, 'crop' => $this->defaultCrop($reference)])
            );
            $width = (int)$processed->getProperty('width');
            $height = (int)$processed->getProperty('height');
            $url = (string)$processed->getPublicUrl();
        } catch (\Throwable) {
            return null;
        }

        return $url !== '' && $width > 0 && $height > 0 ? ['url' => $url, 'width' => $width, 'height' => $height] : null;
    }

    private function defaultCrop(FileReference $reference): ?\TYPO3\CMS\Core\Imaging\ImageManipulation\Area
    {
        $area = CropVariantCollection::create((string)$reference->getProperty('crop'))->getCropArea('default');
        return $area->isEmpty() ? null : $area->makeAbsoluteBasedOnFile($reference);
    }

    /** First value of a select (string, or the item list FormEngine passes). */
    private function firstValue(mixed $value): string
    {
        if (is_array($value)) {
            $value = reset($value);
        }
        return is_scalar($value) ? (string)$value : '';
    }

    /**
     * Uids from a group value: "12,14", "tx_…_12", or the processed item list
     * (['uid' => 12, …] / ['table' => …, 'uid' => 12]).
     *
     * @return int[]
     */
    private function uids(mixed $value): array
    {
        $items = is_array($value) ? $value : explode(',', (string)$value);
        $uids = [];
        foreach ($items as $item) {
            if (is_array($item)) {
                $item = $item['uid'] ?? '';
            }
            if (preg_match('/(\d+)$/', trim((string)$item), $m) && (int)$m[1] > 0) {
                $uids[] = (int)$m[1];
            }
        }
        return array_values(array_unique($uids));
    }
}
