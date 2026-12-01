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

namespace Connetation\T3wtkElements\ViewHelpers\Backend;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\Domain\RecordFactory;
use TYPO3\CMS\Core\Domain\RecordInterface;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Backend preview helper for conn_people with source "folder": the resolved
 * {record} only carries the folder, not the persons stored in it. Returns the
 * person records of that folder (sorted like the frontend,
 * hidden ones included so editors see them) plus the total count.
 *
 *   {namespace conn=Connetation\T3wtkElements\ViewHelpers}
 *   <f:variable name="result" value="{conn:backend.peopleInFolder(folder: folderUid, limit: 8)}" />
 *   {result.total}  <f:for each="{result.people}" as="person">…</f:for>
 *
 * Only meant for the page module preview (Templates/Backend/Preview/People.html).
 */
final class PeopleInFolderViewHelper extends AbstractViewHelper
{
    private const TABLE = 'tx_conn_t3wtk_elements_domain_model_person';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly RecordFactory $recordFactory,
    ) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('folder', 'int', 'uid of the storage folder', true);
        $this->registerArgument('limit', 'int', 'max. number of persons to return', false, 8);
    }

    /**
     * @return array{people: list<RecordInterface>, total: int}
     */
    public function render(): array
    {
        $folder = (int)$this->arguments['folder'];
        if ($folder <= 0) {
            return ['people' => [], 'total' => 0];
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()
            ->removeAll()
            ->add(new DeletedRestriction())
            ->add(new WorkspaceRestriction((int)($GLOBALS['BE_USER']->workspace ?? 0)));
        $rows = $queryBuilder
            ->select('*')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($folder, Connection::PARAM_INT))
            )
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative();

        $people = [];
        foreach (array_slice($rows, 0, max(0, (int)$this->arguments['limit'])) as $row) {
            $people[] = $this->recordFactory->createResolvedRecordFromDatabaseRow(self::TABLE, $row);
        }

        return ['people' => $people, 'total' => count($rows)];
    }
}
