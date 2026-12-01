<?php

declare(strict_types=1);

namespace Variabel\Stoffgenerator\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 * Apache serves the directory public/stoffgenerator before TYPO3 sees the request, so a page slug
 * /stoffgenerator (the shortcut in the service navigation) could never be reached.
 */
#[UpgradeWizard('stoffgeneratorMoveShortcutSlug')]
final class MoveStoffgeneratorShortcutSlug implements UpgradeWizardInterface
{
    private const SLUG = '/stoffgenerator';
    // TYPO3's own suffix for a taken slug, as for /fachhaendlerbereich-1 in the same folder.
    private const NEW_SLUG = '/stoffgenerator-1';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    public function getTitle(): string
    {
        return 'Stoffgenerator: free the slug /stoffgenerator';
    }

    public function getDescription(): string
    {
        return 'Moves pages with the slug /stoffgenerator to /stoffgenerator-1, the path belongs to the Stoffgenerator app.';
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
            ->where($queryBuilder->expr()->eq('slug', $queryBuilder->createNamedParameter(self::SLUG)))
            ->executeQuery()
            ->fetchOne() > 0;
    }

    public function executeUpdate(): bool
    {
        $this->connectionPool->getConnectionForTable('pages')->update(
            'pages',
            ['slug' => self::NEW_SLUG],
            ['slug' => self::SLUG],
        );
        return true;
    }
}
