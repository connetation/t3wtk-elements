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

namespace Connetation\T3wtkElements\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\DataHandling\TableColumnType;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Schema\TcaSchema;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Upgrades\RepeatableInterface;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 * Removes values from this package's element settings (FlexForm fields
 * "tx_conn_t3wtk_elements_*" on tt_content) that the element's current
 * FlexForm no longer defines.
 *
 * When a FlexForm is restructured (sheets renamed/split, options moved),
 * records saved with the old structure keep the old sheets. They are not
 * editable anymore and mostly harmless, but if the same field name ends up in
 * two stored sheets TYPO3 throws "Given id "settings.x" is ambiguous since the
 * field exists in multiple sheets" when the values are read via the record
 * API, and the backend preview of the element fails.
 *
 * Same cleanup as the core command `cleanup:flexforms` (EXT:lowlevel), but
 * limited to this package's fields. Repeatable: it is offered again whenever
 * a later FlexForm change leaves stale values behind.
 */
#[UpgradeWizard('connElementsCleanStaleFlexFormValues')]
readonly class CleanStaleFlexFormValuesUpdate implements UpgradeWizardInterface, RepeatableInterface
{
    private const TABLE = 'tt_content';

    private const FIELD_PREFIX = 'tx_conn_t3wtk_elements_';

    public function __construct(
        private ConnectionPool $connectionPool,
        private FlexFormTools $flexFormTools,
        private TcaSchemaFactory $tcaSchemaFactory,
    ) {}

    public function getTitle(): string
    {
        return 'EXT:conn_t3wtk_elements: Remove stale element settings';
    }

    public function getDescription(): string
    {
        return 'Removes settings of t3wtk elements that their current configuration no longer '
            . 'contains (left over from earlier versions). Fixes backend previews failing with '
            . '"Given id … is ambiguous since the field exists in multiple sheets". '
            . 'Only values that cannot be edited anymore are removed.';
    }

    public function getPrerequisites(): array
    {
        return [];
    }

    public function updateNecessary(): bool
    {
        foreach ($this->findDirtyRecords() as $_) {
            return true;
        }
        return false;
    }

    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        foreach ($this->findDirtyRecords() as [$uid, $field, $cleanXml]) {
            $connection->update(
                self::TABLE,
                [$field => $cleanXml],
                ['uid' => $uid],
                [$field => Connection::PARAM_STR]
            );
        }
        return true;
    }

    /**
     * @return \Generator<array{int, string, string}> [uid, field, cleaned XML]
     */
    private function findDirtyRecords(): \Generator
    {
        if (!$this->tcaSchemaFactory->has(self::TABLE)) {
            return;
        }
        /** @var TcaSchema $schema */
        $schema = $this->tcaSchemaFactory->get(self::TABLE);
        $fields = [];
        foreach ($schema->getFieldsOfType(TableColumnType::FLEX) as $field) {
            if (str_starts_with($field->getName(), self::FIELD_PREFIX)) {
                $fields[] = $field->getName();
            }
        }
        if ($fields === []) {
            return;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        // Like cleanup:flexforms: soft-deleted records are left alone.
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
        $orWheres = array_map(
            static fn (string $field) => $queryBuilder->expr()->neq($field, $queryBuilder->createNamedParameter('')),
            $fields
        );
        $result = $queryBuilder
            ->select('*')
            ->from(self::TABLE)
            ->where($queryBuilder->expr()->or(...$orWheres))
            ->orderBy('uid')
            ->executeQuery();

        while ($record = $result->fetchAssociative()) {
            foreach ($fields as $field) {
                if ((string)($record[$field] ?? '') === '') {
                    continue;
                }
                try {
                    $cleanXml = $this->flexFormTools->cleanFlexFormXML(self::TABLE, $field, $record, $schema);
                } catch (\Throwable) {
                    continue; // no data structure resolvable for this record (e.g. unknown CType)
                }
                if ($cleanXml !== $record[$field]) {
                    yield [(int)$record['uid'], $field, $cleanXml];
                }
            }
        }
    }
}
