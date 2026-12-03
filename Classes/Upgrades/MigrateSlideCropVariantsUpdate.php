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

use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Upgrades\ChattyInterface;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 * Moves the crops of the former six crop variants of the Hero slider / Slider /
 * Thumbs slider image (default, xl, lg, md, sm, base) to the three variants of
 * Connetation\T3wtkBase\Utility\CropVariants: Desktop (default), Tablet (lg,
 * 768–1199 px), Phone (sm, below 768 px).
 *
 * Per file reference:
 *  - Phone (sm)  := the former "base" crop (phones held upright) if it was
 *                   cropped, else the former "sm" crop
 *  - Tablet (lg) := the former "md" crop (tablets held upright) if it was
 *                   cropped, else the former "lg" crop
 *  - "xl", "md", "base" are removed; 1200–1399 px now uses the Desktop crop
 *  - former ratio ids "free" / "portrait" become "NaN" / "3:4"
 *
 * Without this wizard the old crops would still be stored but no longer
 * editable (the image editor only shows the three new variants).
 * Touches all records (deleted, hidden, all languages, workspace versions).
 */
#[UpgradeWizard('connElementsSlideCropVariants')]
final class MigrateSlideCropVariantsUpdate implements UpgradeWizardInterface, ChattyInterface
{
    private const TABLE = 'sys_file_reference';
    private const TABLENAMES = 'tx_conn_t3wtk_elements_domain_model_slide_item';
    private const FIELDNAME = 'image';
    private const LEGACY = ['xl', 'md', 'base'];
    private const RATIO_IDS = ['free' => 'NaN', 'portrait' => '3:4'];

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
        return 'EXT:conn_t3wtk_elements: Move Hero/Slider image crops to the Desktop / Tablet / Phone variants';
    }

    public function getDescription(): string
    {
        return 'Slider images had six crop variants (xl, lg, md, sm, base + default); there are now three: '
            . 'Desktop, Tablet (768–1199 px) and Phone (below 768 px). Moves the phone crop ("base") to Phone, '
            . 'the tablet crop ("md") to Tablet and removes the rest, so all crops stay editable.';
    }

    public function getPrerequisites(): array
    {
        return [];
    }

    public function updateNecessary(): bool
    {
        return $this->findRows() !== [];
    }

    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        $migrated = 0;

        $connection->beginTransaction();
        try {
            foreach ($this->findRows() as $row) {
                $crop = json_decode((string)$row['crop'], true);
                if (!is_array($crop)) {
                    continue;
                }
                $connection->update(
                    self::TABLE,
                    ['crop' => json_encode($this->migrate($crop), JSON_THROW_ON_ERROR)],
                    ['uid' => (int)$row['uid']]
                );
                $migrated++;
            }
            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            $this->output?->writeln('<error>' . $e->getMessage() . '</error>');

            return false;
        }

        $this->output?->writeln(sprintf('Migrated the crops of %d slider image(s).', $migrated));

        return true;
    }

    /**
     * @param array<string, mixed> $crop
     * @return array<string, mixed>
     */
    private function migrate(array $crop): array
    {
        if ($this->isCropped($crop['base'] ?? null)) {
            $crop['sm'] = $crop['base'];
        }
        if ($this->isCropped($crop['md'] ?? null)) {
            $crop['lg'] = $crop['md'];
        }
        foreach (self::LEGACY as $variant) {
            unset($crop[$variant]);
        }
        foreach ($crop as $variant => $config) {
            if (is_array($config) && isset($config['selectedRatio'], self::RATIO_IDS[$config['selectedRatio']])) {
                $crop[$variant]['selectedRatio'] = self::RATIO_IDS[$config['selectedRatio']];
            }
        }

        return $crop;
    }

    /** A variant with a crop area other than the full image. */
    private function isCropped(mixed $variant): bool
    {
        $area = is_array($variant) ? ($variant['cropArea'] ?? null) : null;
        if (!is_array($area)) {
            return false;
        }

        return (float)($area['x'] ?? 0) !== 0.0
            || (float)($area['y'] ?? 0) !== 0.0
            || (float)($area['width'] ?? 1) !== 1.0
            || (float)($area['height'] ?? 1) !== 1.0;
    }

    /**
     * Slider image references whose crop still has a former variant.
     *
     * @return list<array{uid: int, crop: string}>
     */
    private function findRows(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        $orX = [];
        foreach (self::LEGACY as $variant) {
            $orX[] = $queryBuilder->expr()->like('crop', $queryBuilder->createNamedParameter('%"' . $variant . '":%'));
        }

        return $queryBuilder
            ->select('uid', 'crop')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq('tablenames', $queryBuilder->createNamedParameter(self::TABLENAMES)),
                $queryBuilder->expr()->eq('fieldname', $queryBuilder->createNamedParameter(self::FIELDNAME)),
                $queryBuilder->expr()->or(...$orX)
            )
            ->executeQuery()
            ->fetchAllAssociative();
    }
}
