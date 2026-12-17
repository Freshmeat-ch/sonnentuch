<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 * The tile text and the subpages switch are new columns without a database default: existing tiles would lose
 * «Entdecken» and the page tiles their subpage links. Content Blocks only applies the defaults to new records.
 */
#[UpgradeWizard('sonnentuchTileLabelMigration')]
final class TileLabelMigration implements UpgradeWizardInterface
{
    private const UPDATES = [
        'variabel_categories' => ['variabel_categories_tile_label' => 'Entdecken'],
        'variabel_productcategories' => [
            'variabel_productcategories_tile_label' => 'Entdecken',
            'variabel_productcategories_show_subpages' => 1,
        ],
    ];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function getTitle(): string
    {
        return 'Sonnentuch: keep «Entdecken» and the subpage links on existing tiles';
    }

    public function getDescription(): string
    {
        return 'Sets the new tile text of the categories and page tiles elements to «Entdecken» and turns on the subpage links of the page tiles.';
    }

    public function getPrerequisites(): array
    {
        return [DatabaseUpdatedPrerequisite::class];
    }

    public function updateNecessary(): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $queryBuilder->getRestrictions()->removeAll();
        return (int)$queryBuilder
            ->count('uid')
            ->from('tt_content')
            ->where($queryBuilder->expr()->or(
                $queryBuilder->expr()->and(
                    $queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter('variabel_categories')),
                    $queryBuilder->expr()->eq('variabel_categories_tile_label', $queryBuilder->createNamedParameter('')),
                ),
                $queryBuilder->expr()->and(
                    $queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter('variabel_productcategories')),
                    $queryBuilder->expr()->eq('variabel_productcategories_tile_label', $queryBuilder->createNamedParameter('')),
                ),
            ))
            ->executeQuery()
            ->fetchOne() > 0;
    }

    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable('tt_content');
        foreach (self::UPDATES as $cType => $values) {
            $connection->update('tt_content', $values, ['CType' => $cType]);
        }
        return true;
    }
}
