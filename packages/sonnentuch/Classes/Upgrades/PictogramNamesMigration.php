<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

#[UpgradeWizard('sonnentuchPictogramNamesMigration')]
final class PictogramNamesMigration implements UpgradeWizardInterface
{
    // The combined «Terrassen- & Wintergartenmarkisen» gets the terrace pictogram until the page is split.
    // «Seitenbeschattungen» has no new pictogram.
    private const MAP = [
        'gelenkarmmarkisen' => 'pikto_gelenkarmmarkise',
        'terrassen-wintergartenmarkisen' => 'pikto_terrassenmarkise',
        'seitenbeschattungen' => '',
        'sonnenschirme' => 'pikto_sonnenschirm',
        'fassadenmarkisen' => 'pikto_fassadenmarkise',
        'rollos' => 'pikto_rollo',
        'korbmarkisen' => 'pikto_korbmarkise',
        'wandklappschirm' => 'pikto_seitenbeschattung_wandklappschirm',
        'sonn-roll' => 'pikto_seitenbeschattung_sonnroll_sicht_windwand',
    ];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function getTitle(): string
    {
        return 'Sonnentuch: rename megamenu pictograms';
    }

    public function getDescription(): string
    {
        return 'Maps pages.tx_sonnentuch_nav_icon from the old pictogram names to the new pikto_* files.';
    }

    public function getPrerequisites(): array
    {
        return [DatabaseUpdatedPrerequisite::class];
    }

    public function updateNecessary(): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll();
        return (int)$queryBuilder
            ->count('uid')
            ->from('pages')
            ->where($queryBuilder->expr()->in(
                'tx_sonnentuch_nav_icon',
                $queryBuilder->createNamedParameter(array_keys(self::MAP), Connection::PARAM_STR_ARRAY),
            ))
            ->executeQuery()
            ->fetchOne() > 0;
    }

    public function executeUpdate(): bool
    {
        $connection = $this->connectionPool->getConnectionForTable('pages');
        foreach (self::MAP as $old => $new) {
            $connection->update('pages', ['tx_sonnentuch_nav_icon' => $new], ['tx_sonnentuch_nav_icon' => $old]);
        }
        return true;
    }
}
