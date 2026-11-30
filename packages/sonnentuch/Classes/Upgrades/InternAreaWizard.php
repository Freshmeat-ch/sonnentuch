<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Upgrades;

use TYPO3\CMS\Core\Attribute\UpgradeWizard;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Upgrades\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardInterface;

/**
 * Creates the internal area: the users folder, the user group and the page /intern with its login element, with the
 * uids of the site settings. config/sites is deployed from Git, so the settings cannot follow records created on the
 * server; the records follow the settings instead. If a uid already belongs to another record, the wizard fails and
 * names it.
 */
#[UpgradeWizard('sonnentuchInternArea')]
final class InternAreaWizard implements UpgradeWizardInterface
{
    private const SITE_IDENTIFIER = 'sonnentuch';
    private const FOLDER_SETTING = 'sonnentuch.pages.internUsers';
    private const FOLDER_TITLE = 'Interne Benutzer';
    private const GROUP_SETTING = 'sonnentuch.internGroup';
    private const GROUP_TITLE = 'Intern';
    private const PAGE_SETTING = 'sonnentuch.pages.intern';
    private const PAGE_TITLE = 'Intern';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly SiteFinder $siteFinder,
    ) {}

    public function getTitle(): string
    {
        return 'Sonnentuch: create the internal area';
    }

    public function getDescription(): string
    {
        return sprintf(
            'Creates the folder «%s», the frontend user group «%s» and the page «%s» with a login element, with the uids of the site settings %s, %s and %s.',
            self::FOLDER_TITLE,
            self::GROUP_TITLE,
            self::PAGE_TITLE,
            self::FOLDER_SETTING,
            self::GROUP_SETTING,
            self::PAGE_SETTING,
        );
    }

    public function getPrerequisites(): array
    {
        return [DatabaseUpdatedPrerequisite::class];
    }

    public function updateNecessary(): bool
    {
        $site = $this->site();
        return !$this->isFolder($this->find('pages', $this->uid($site, self::FOLDER_SETTING)))
            || !$this->isGroup($this->find('fe_groups', $this->uid($site, self::GROUP_SETTING)))
            || !$this->isPage($this->find('pages', $this->uid($site, self::PAGE_SETTING)));
    }

    public function executeUpdate(): bool
    {
        $site = $this->site();
        $rootPageId = $site->getRootPageId();
        $root = $this->find('pages', $rootPageId)
            ?? throw new \RuntimeException(sprintf('Site root page %d not found.', $rootPageId), 1796700001);
        $folderUid = $this->uid($site, self::FOLDER_SETTING);
        $groupUid = $this->uid($site, self::GROUP_SETTING);
        $pageUid = $this->uid($site, self::PAGE_SETTING);
        $now = time();

        $folder = $this->find('pages', $folderUid);
        if (!$this->isFolder($folder)) {
            $this->assertFree('pages', $folderUid, $folder, self::FOLDER_TITLE, self::FOLDER_SETTING);
            $this->insertPage($root, [
                'uid' => $folderUid,
                'title' => self::FOLDER_TITLE,
                'slug' => '/interne-benutzer',
                'doktype' => PageRepository::DOKTYPE_SYSFOLDER,
                'crdate' => $now,
                'tstamp' => $now,
            ]);
        }

        $group = $this->find('fe_groups', $groupUid);
        if (!$this->isGroup($group)) {
            $this->assertFree('fe_groups', $groupUid, $group, self::GROUP_TITLE, self::GROUP_SETTING);
            $this->connectionPool->getConnectionForTable('fe_groups')->insert('fe_groups', [
                'uid' => $groupUid,
                'pid' => $folderUid,
                'title' => self::GROUP_TITLE,
                'crdate' => $now,
                'tstamp' => $now,
            ]);
        }

        $page = $this->find('pages', $pageUid);
        if (!$this->isPage($page)) {
            $this->assertFree('pages', $pageUid, $page, self::PAGE_TITLE, self::PAGE_SETTING);
            $this->insertPage($root, [
                'uid' => $pageUid,
                'title' => self::PAGE_TITLE,
                'slug' => '/intern',
                'doktype' => PageRepository::DOKTYPE_DEFAULT,
                'nav_hide' => 1,
                'no_search' => 1,
                'no_index' => 1,
                'crdate' => $now,
                'tstamp' => $now,
            ]);
            // Public, like the login of the dealer area; content added later defaults to the group (page.tsconfig).
            $this->connectionPool->getConnectionForTable('tt_content')->insert('tt_content', [
                'pid' => $pageUid,
                'CType' => 'felogin_login',
                'header' => 'Login',
                'header_layout' => 100,
                'colPos' => 0,
                'sorting' => 256,
                'crdate' => $now,
                'tstamp' => $now,
            ]);
        }
        return true;
    }

    private function site(): Site
    {
        return $this->siteFinder->getSiteByIdentifier(self::SITE_IDENTIFIER);
    }

    private function uid(Site $site, string $setting): int
    {
        $uid = (int)$site->getSettings()->get($setting);
        if ($uid <= 0) {
            throw new \RuntimeException(sprintf('Site setting %s is not set.', $setting), 1796700002);
        }
        return $uid;
    }

    /** @param array<string, mixed>|null $page */
    private function isFolder(?array $page): bool
    {
        return $page !== null
            && (int)$page['deleted'] === 0
            && (int)$page['doktype'] === PageRepository::DOKTYPE_SYSFOLDER
            && $page['title'] === self::FOLDER_TITLE;
    }

    /** @param array<string, mixed>|null $group */
    private function isGroup(?array $group): bool
    {
        return $group !== null && (int)$group['deleted'] === 0 && $group['title'] === self::GROUP_TITLE;
    }

    /** @param array<string, mixed>|null $page */
    private function isPage(?array $page): bool
    {
        return $page !== null
            && (int)$page['deleted'] === 0
            && (int)$page['doktype'] === PageRepository::DOKTYPE_DEFAULT
            && $page['title'] === self::PAGE_TITLE;
    }

    /** @param array<string, mixed>|null $record */
    private function assertFree(string $table, int $uid, ?array $record, string $title, string $setting): void
    {
        if ($record !== null) {
            throw new \RuntimeException(sprintf(
                'Record %s:%d («%s», possibly deleted) already exists, so «%s» cannot get that uid. Set %s in config/sites/%s/settings.yaml to a free uid.',
                $table,
                $uid,
                $record['title'],
                $title,
                $setting,
                self::SITE_IDENTIFIER,
            ), 1796700003);
        }
    }

    /**
     * Raw insert: DataHandler cannot create a record with a given uid.
     *
     * @param array<string, mixed> $root
     * @param array<string, mixed> $fields
     */
    private function insertPage(array $root, array $fields): void
    {
        $connection = $this->connectionPool->getConnectionForTable('pages');
        $queryBuilder = $connection->createQueryBuilder();
        $lastSorting = (int)$queryBuilder
            ->selectLiteral('MAX(sorting)')
            ->from('pages')
            ->where($queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($root['uid'], Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchOne();

        $connection->insert('pages', $fields + [
            'pid' => $root['uid'],
            'sorting' => $lastSorting + 256,
            'perms_userid' => $root['perms_userid'],
            'perms_groupid' => $root['perms_groupid'],
            // Like the other pages and folders below the root.
            'perms_user' => 31,
            'perms_group' => 31,
            'perms_everybody' => 0,
        ]);
    }

    /**
     * Deleted records count too: their uid is still taken.
     *
     * @return array<string, mixed>|null
     */
    private function find(string $table, int $uid): ?array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();
        $record = $queryBuilder
            ->select('*')
            ->from($table)
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAssociative();
        return $record === false ? null : $record;
    }
}
