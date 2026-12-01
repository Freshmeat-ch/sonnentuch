<?php

declare(strict_types=1);

namespace Variabel\Stoffgenerator\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 * The content element «Stoffgenerator» is gone: every link to the Stoffgenerator page opens the overlay instead.
 */
#[UpgradeWizard('stoffgeneratorRemoveContentElement')]
final class RemoveStoffgeneratorContentElement implements UpgradeWizardInterface
{
    private const CTYPE = 'variabel_stoffgenerator';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function getTitle(): string
    {
        return 'Stoffgenerator: remove the content element';
    }

    public function getDescription(): string
    {
        return 'Marks content elements of the removed type variabel_stoffgenerator as deleted.';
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
            ->where(
                $queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter(self::CTYPE)),
                $queryBuilder->expr()->eq('deleted', 0),
            )
            ->executeQuery()
            ->fetchOne() > 0;
    }

    public function executeUpdate(): bool
    {
        $this->connectionPool->getConnectionForTable('tt_content')->update(
            'tt_content',
            ['deleted' => 1],
            ['CType' => self::CTYPE, 'deleted' => 0],
        );
        return true;
    }
}
