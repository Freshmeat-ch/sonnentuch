<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 * Keeps the pages without content of their own out of the site search, the sitemap and search engines: the dealer
 * area (only the login form), the search result page and the 404 page.
 */
#[UpgradeWizard('sonnentuchNoIndexPages')]
final class NoIndexPagesWizard implements UpgradeWizardInterface
{
    private const SITE_IDENTIFIER = 'sonnentuch';
    private const SETTINGS = ['download.loginPage', 'sonnentuch.pages.search'];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly SiteFinder $siteFinder,
    ) {}

    public function getTitle(): string
    {
        return 'Sonnentuch: exclude dealer area, search and 404 page from search and sitemap';
    }

    public function getDescription(): string
    {
        return sprintf(
            'Sets «No search» and «noindex» on the pages of the site settings %s and on the 404 page of the site.',
            implode(', ', self::SETTINGS),
        );
    }

    public function getPrerequisites(): array
    {
        return [DatabaseUpdatedPrerequisite::class];
    }

    public function updateNecessary(): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        return (int)$queryBuilder
            ->count('uid')
            ->from('pages')
            ->where(
                $queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($this->pageUids(), Connection::PARAM_INT_ARRAY)),
                $queryBuilder->expr()->or(
                    $queryBuilder->expr()->eq('no_search', 0),
                    $queryBuilder->expr()->eq('no_index', 0),
                ),
            )
            ->executeQuery()
            ->fetchOne() > 0;
    }

    public function executeUpdate(): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder
            ->update('pages')
            ->set('no_search', 1)
            ->set('no_index', 1)
            ->set('tstamp', time())
            ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($this->pageUids(), Connection::PARAM_INT_ARRAY)))
            ->executeStatement();
        return true;
    }

    /** @return list<int> */
    private function pageUids(): array
    {
        $site = $this->siteFinder->getSiteByIdentifier(self::SITE_IDENTIFIER);
        $uids = [];
        foreach (self::SETTINGS as $setting) {
            $uid = (int)$site->getSettings()->get($setting);
            if ($uid <= 0) {
                throw new \RuntimeException(sprintf('Site setting %s is not set.', $setting), 1796710001);
            }
            $uids[] = $uid;
        }
        $uids[] = $this->notFoundPageUid($site);
        return $uids;
    }

    private function notFoundPageUid(Site $site): int
    {
        foreach ($site->getConfiguration()['errorHandling'] ?? [] as $handler) {
            if ((int)($handler['errorCode'] ?? 0) === 404
                && preg_match('/^t3:\/\/page\?uid=(\d+)$/', (string)($handler['errorContentSource'] ?? ''), $match) === 1
            ) {
                return (int)$match[1];
            }
        }
        throw new \RuntimeException(sprintf('Site %s has no 404 handler with a page (t3://page?uid=…).', self::SITE_IDENTIFIER), 1796710002);
    }
}
