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

use Connetation\T3wtkElements\DataProcessing\GridLayoutProcessor;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Upgrades\ChattyInterface;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 * Migrates the deprecated "Narrow + Wide" (conn_grid_4_8) and "Wide + Narrow"
 * (conn_grid_8_4) containers to conn_grid_2col with the matching ratio, and
 * moves their child records to the 2-column colPos values (200/201).
 *
 * Touches every record (deleted, hidden, all languages, workspace versions) so
 * a later restore or publish does not bring back an orphaned colPos.
 *
 * Deliberately declares NO prerequisites (see RenameBsPrefixedCTypesUpdate for
 * why DatabaseUpdatedPrerequisite is avoided in this package). Instead it
 * refuses to run, without being marked done, until the ratio column exists.
 *
 * Project-level configuration that names the old CTypes (TSconfig, TypoScript,
 * template overrides of Grid4_8.html / Grid8_4.html, container "allowed" lists)
 * is not touched and has to be updated by hand.
 */
#[UpgradeWizard('connElementsConsolidateTwoColumnGrids')]
final class ConsolidateTwoColumnGridsUpdate implements UpgradeWizardInterface, ChattyInterface
{
    private const TABLE = 'tt_content';
    private const TARGET_CTYPE = 'conn_grid_2col';
    private const TARGET_COLPOS = [200, 201];
    private const CHUNK = 500;

    /** old CType => [ratio, old colPos column 1, old colPos column 2] */
    private const MAPPING = [
        'conn_grid_4_8' => [4, 230, 231],
        'conn_grid_8_4' => [8, 240, 241],
    ];

    private ?OutputInterface $output = null;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function setOutput(OutputInterface $output): void
    {
        $this->output = $output;
    }

    public function getTitle(): string
    {
        return 'EXT:conn_t3wtk_elements: Merge "Narrow + Wide" / "Wide + Narrow" grids into "2 Columns"';
    }

    public function getDescription(): string
    {
        return 'Converts conn_grid_4_8 and conn_grid_8_4 containers to conn_grid_2col with column ratio 4/8 '
            . 'or 8/4 and moves their content (colPos 230/231, 240/241) to colPos 200/201. Frontend output '
            . 'stays the same. Check your sitepackage for TSconfig/TypoScript or template overrides that '
            . 'still reference the old CTypes.';
    }

    public function getPrerequisites(): array
    {
        return [];
    }

    public function updateNecessary(): bool
    {
        return $this->findContainerUids(array_keys(self::MAPPING)) !== [];
    }

    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);

        $columns = $connection->createSchemaManager()->introspectTable(self::TABLE)->getColumns();
        $hasRatioColumn = false;
        foreach ($columns as $column) {
            if (strtolower($column->getName()) === GridLayoutProcessor::FIELD_RATIO) {
                $hasRatioColumn = true;
                break;
            }
        }
        if (!$hasRatioColumn) {
            $this->output?->writeln(
                '<error>Column tt_content.' . GridLayoutProcessor::FIELD_RATIO . ' is missing. '
                . 'Run the database schema update (e.g. "typo3 extension:setup") first, then run this wizard again.</error>'
            );

            return false;
        }

        $connection->beginTransaction();
        try {
            foreach (self::MAPPING as $oldCType => [$ratio, $oldColPos1, $oldColPos2]) {
                $containerUids = $this->findContainerUids([$oldCType]);
                if ($containerUids === []) {
                    continue;
                }

                // Children first: if the run is interrupted, the containers still carry
                // the old CType and the wizard remains "necessary".
                foreach (array_chunk($containerUids, self::CHUNK) as $chunk) {
                    foreach ([$oldColPos1 => self::TARGET_COLPOS[0], $oldColPos2 => self::TARGET_COLPOS[1]] as $from => $to) {
                        $queryBuilder = $connection->createQueryBuilder();
                        $queryBuilder->getRestrictions()->removeAll();
                        $queryBuilder
                            ->update(self::TABLE)
                            ->set('colPos', $to)
                            ->where(
                                $queryBuilder->expr()->in(
                                    'tx_container_parent',
                                    $queryBuilder->createNamedParameter($chunk, Connection::PARAM_INT_ARRAY)
                                ),
                                $queryBuilder->expr()->eq('colPos', $queryBuilder->createNamedParameter($from, Connection::PARAM_INT))
                            )
                            ->executeStatement();
                    }
                }

                $connection->update(
                    self::TABLE,
                    ['CType' => self::TARGET_CTYPE, GridLayoutProcessor::FIELD_RATIO => $ratio],
                    ['CType' => $oldCType]
                );

                $this->output?->writeln(sprintf(
                    'Migrated %d %s record(s) to %s (ratio %d).',
                    count($containerUids),
                    $oldCType,
                    self::TARGET_CTYPE,
                    $ratio
                ));
            }
            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            $this->output?->writeln('<error>' . $e->getMessage() . '</error>');

            return false;
        }

        return true;
    }

    /**
     * @param list<string> $cTypes
     * @return list<int>
     */
    private function findContainerUids(array $cTypes): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();

        return array_map('intval', $queryBuilder
            ->select('uid')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->in(
                    'CType',
                    $queryBuilder->createNamedParameter($cTypes, Connection::PARAM_STR_ARRAY)
                )
            )
            ->executeQuery()
            ->fetchFirstColumn());
    }
}
