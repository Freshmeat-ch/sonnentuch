<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 * Creates the storage folder of the dealer requests with the uid of the site setting sonnentuch.pages.dealerRequests.
 * config/sites is deployed from Git, so the setting cannot follow a folder created on the server; the folder follows
 * the setting instead. If the uid already belongs to another page, the wizard fails and names it.
 */
#[UpgradeWizard('sonnentuchDealerRequestFolder')]
final class DealerRequestFolderWizard implements UpgradeWizardInterface
{
    private const SITE_IDENTIFIER = 'sonnentuch';
    private const SETTING = 'sonnentuch.pages.dealerRequests';
    private const TITLE = 'Fachhändleranfragen';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly SiteFinder $siteFinder,
    ) {}

    public function getTitle(): string
    {
        return 'Sonnentuch: create the dealer requests folder';
    }

    public function getDescription(): string
    {
        return sprintf('Creates the folder «%s» below the site root, with the uid of the site setting %s.', self::TITLE, self::SETTING);
    }

    public function getPrerequisites(): array
    {
        return [DatabaseUpdatedPrerequisite::class];
    }

    public function updateNecessary(): bool
    {
        $page = $this->findPage($this->folderUid());
        return $page === null
            || (int)$page['deleted'] === 1
            || (int)$page['doktype'] !== PageRepository::DOKTYPE_SYSFOLDER
            || $page['title'] !== self::TITLE;
    }

    public function executeUpdate(): bool
    {
        $uid = $this->folderUid();
        $page = $this->findPage($uid);
        if ($page !== null) {
            throw new \RuntimeException(sprintf(
                'Page %d («%s», possibly deleted) already exists, so the folder «%s» cannot get that uid. Set %s in config/sites/%s/settings.yaml to a free uid.',
                $uid,
                $page['title'],
                self::TITLE,
                self::SETTING,
                self::SITE_IDENTIFIER,
            ), 1796650001);
        }

        $rootPageId = $this->siteFinder->getSiteByIdentifier(self::SITE_IDENTIFIER)->getRootPageId();
        $root = $this->findPage($rootPageId)
            ?? throw new \RuntimeException(sprintf('Site root page %d not found.', $rootPageId), 1796650002);
        $connection = $this->connectionPool->getConnectionForTable('pages');
        $queryBuilder = $connection->createQueryBuilder();
        $lastSorting = (int)$queryBuilder
            ->selectLiteral('MAX(sorting)')
            ->from('pages')
            ->where($queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($rootPageId, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchOne();

        $now = time();
        // Raw insert: DataHandler cannot create a record with a given uid.
        $connection->insert('pages', [
            'uid' => $uid,
            'pid' => $rootPageId,
            'title' => self::TITLE,
            'slug' => '/fachhaendleranfragen',
            'doktype' => PageRepository::DOKTYPE_SYSFOLDER,
            'sorting' => $lastSorting + 256,
            'perms_userid' => $root['perms_userid'],
            'perms_groupid' => $root['perms_groupid'],
            // Like the other folders below the root.
            'perms_user' => 31,
            'perms_group' => 31,
            'perms_everybody' => 0,
            'crdate' => $now,
            'tstamp' => $now,
        ]);
        return true;
    }

    private function folderUid(): int
    {
        $uid = (int)$this->siteFinder->getSiteByIdentifier(self::SITE_IDENTIFIER)->getSettings()->get(self::SETTING);
        if ($uid <= 0) {
            throw new \RuntimeException(sprintf('Site setting %s is not set.', self::SETTING), 1796650003);
        }
        return $uid;
    }

    /**
     * Deleted pages count too: their uid is still taken.
     *
     * @return array<string, mixed>|null
     */
    private function findPage(int $uid): ?array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll();
        $page = $queryBuilder
            ->select('*')
            ->from('pages')
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAssociative();
        return $page === false ? null : $page;
    }
}
