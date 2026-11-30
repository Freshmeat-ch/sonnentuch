<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Takes the backend users of the old website over and creates the editor group for the new one.
 * The rights of the old group refer to DCE, Gridelements and old plugins, so the group is built new.
 *
 * Group uid 1 is fixed, page TSconfig (TCEMAIN.permissions.groupid) gives new pages to it.
 * Hashed passwords stay as they are, TYPO3 updates them to the current hash at the next login.
 */
#[AsCommand(
    name: 'sonnentuch:legacy:import-be-users',
    description: 'Creates the editor group and imports the backend users of the old website (only into an empty setup).',
)]
final class LegacyImportBackendUsersCommand extends Command
{
    /** The old «admin» is not taken over, the new installation has its own. */
    private const USERNAMES = ['sonnentuch', 'editor'];

    private const USER_COLUMNS = [
        'tstamp', 'crdate', 'disable', 'starttime', 'endtime', 'description', 'username', 'password', 'admin',
        'realName', 'email', 'lang', 'options', 'file_permissions', 'workspace_perms', 'lastlogin',
    ];

    private const GROUP_UID = 1;

    private const FILE_MOUNTS = [
        'Uploads' => '1:/user_upload/',
        'Downloads' => '1:/downloads/',
        'Bilder' => '1:/images/',
    ];

    /** Plus the inline tables of the Content Blocks (variabel_*), which TCA adds as the blocks change. */
    private const TABLES = [
        'pages', 'tt_content', 'sys_file', 'sys_file_metadata', 'sys_file_reference', 'sys_category',
        'fe_users', 'fe_groups', 'tx_sonnentuch_color', 'tx_sonnentuch_dealerrequest', 'sys_redirect',
    ];

    /** Configuration that belongs to the integrator, not to the editors. */
    private const DENIED_FIELDS = [
        'pages:TSconfig', 'pages:tsconfig_includes', 'pages:php_tree_stop', 'pages:editlock',
        'tt_content:editlock', 'fe_users:TSconfig', 'fe_groups:TSconfig',
    ];

    /** Standard page, shortcut, link, folder, product, news. */
    private const PAGE_TYPES = [1, 4, 3, 254, 1795537544, 1795525600];

    private const EXTRA_CONTENT_TYPES = ['html', 'felogin_login'];

    /** The containers content_status (Info) and link_management have access «user» too, without them their modules stay hidden. */
    private const MODULES = [
        'web_layout', 'records', 'page_preview', 'content_status', 'web_info_overview', 'recycler', 'media_management',
        'download_statistics', 'link_management', 'redirects', 'user_setup', 'about',
    ];

    private const FILE_PERMISSIONS = 'readFolder,writeFolder,addFolder,renameFolder,moveFolder,deleteFolder,'
        . 'readFile,writeFile,addFile,renameFile,replaceFile,moveFile,deleteFile';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly PasswordHashFactory $passwordHashFactory,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('connection', null, InputOption::VALUE_REQUIRED, 'TYPO3 database connection of the old website', 'Legacy');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $target = $this->connectionPool->getConnectionForTable('be_users');

        foreach (['be_groups', 'sys_filemounts'] as $table) {
            if ((int)$target->count('*', $table, []) > 0) {
                $io->error(sprintf('Table %s is not empty. The import only runs into an empty setup.', $table));
                return Command::FAILURE;
            }
        }
        $existing = $target->createQueryBuilder();
        $existing->getRestrictions()->removeAll();
        $taken = $existing->select('username')->from('be_users')
            ->where($existing->expr()->in('username', $existing->createNamedParameter(self::USERNAMES, Connection::PARAM_STR_ARRAY)))
            ->executeQuery()->fetchFirstColumn();
        if ($taken !== []) {
            $io->error(sprintf('Backend users already exist: %s', implode(', ', $taken)));
            return Command::FAILURE;
        }
        $rootPages = $target->select(['uid'], 'pages', ['pid' => 0, 'is_siteroot' => 1, 'deleted' => 0])->fetchFirstColumn();
        if (count($rootPages) !== 1) {
            $io->error(sprintf('Expected one site root, found %d.', count($rootPages)));
            return Command::FAILURE;
        }

        $legacy = $this->connectionPool->getConnectionByName((string)$input->getOption('connection'));
        $query = $legacy->createQueryBuilder();
        $query->getRestrictions()->removeAll();
        $users = $query->select(...self::USER_COLUMNS)->from('be_users')
            ->where(
                $query->expr()->eq('deleted', 0),
                $query->expr()->in('username', $query->createNamedParameter(self::USERNAMES, Connection::PARAM_STR_ARRAY)),
            )
            ->orderBy('uid')
            ->executeQuery()->fetchAllAssociative();
        $missing = array_diff(self::USERNAMES, array_column($users, 'username'));
        if ($missing !== []) {
            $io->error(sprintf('Not found in the old database: %s', implode(', ', $missing)));
            return Command::FAILURE;
        }
        foreach ($users as $user) {
            // Throws for a password the new TYPO3 cannot verify, rather than importing a user who cannot log in.
            $this->passwordHashFactory->get($user['password'], 'BE');
        }

        $now = time();
        $tables = $this->tables();
        $target->beginTransaction();
        try {
            $mountUids = [];
            foreach (self::FILE_MOUNTS as $title => $identifier) {
                $target->insert('sys_filemounts', ['pid' => 0, 'tstamp' => $now, 'title' => $title, 'identifier' => $identifier]);
                $mountUids[] = (int)$target->lastInsertId();
            }
            $target->insert('be_groups', [
                'uid' => self::GROUP_UID,
                'pid' => 0,
                'tstamp' => $now,
                'crdate' => $now,
                'title' => 'Redakteur',
                'db_mountpoints' => (string)$rootPages[0],
                'file_mountpoints' => implode(',', $mountUids),
                'file_permissions' => self::FILE_PERMISSIONS,
                'tables_select' => implode(',', $tables),
                'tables_modify' => implode(',', $tables),
                'non_exclude_fields' => implode(',', $this->nonExcludeFields($tables)),
                'pagetypes_select' => implode(',', self::PAGE_TYPES),
                'explicit_allowdeny' => implode(',', $this->contentTypes()),
                'groupMods' => implode(',', self::MODULES),
                'TSconfig' => "options.clearCache.pages = 1\noptions.clearCache.all = 1",
            ]);
            foreach ($users as $user) {
                $target->insert('be_users', [
                    'pid' => 0,
                    ...$user,
                    'usergroup' => (int)$user['admin'] === 1 ? '' : (string)self::GROUP_UID,
                ]);
            }
            $pages = $target->update('pages', ['perms_groupid' => self::GROUP_UID, 'perms_group' => 31], ['deleted' => 0]);
            $target->commit();
        } catch (\Throwable $exception) {
            $target->rollBack();
            throw $exception;
        }

        $io->success(sprintf(
            'Created group «Redakteur» with %d file mounts, imported %s, gave %d pages to the group.',
            count($mountUids),
            implode(', ', array_column($users, 'username')),
            $pages,
        ));
        return Command::SUCCESS;
    }

    /** @return list<string> */
    private function tables(): array
    {
        $tables = self::TABLES;
        foreach (array_keys($GLOBALS['TCA']) as $table) {
            if (str_starts_with((string)$table, 'variabel_')) {
                $tables[] = (string)$table;
            }
        }
        return $tables;
    }

    /**
     * @param list<string> $tables
     * @return list<string>
     */
    private function nonExcludeFields(array $tables): array
    {
        $fields = [];
        foreach ($tables as $table) {
            foreach ($GLOBALS['TCA'][$table]['columns'] ?? [] as $field => $column) {
                if (($column['exclude'] ?? false) && !in_array($table . ':' . $field, self::DENIED_FIELDS, true)) {
                    $fields[] = $table . ':' . $field;
                }
            }
        }
        return $fields;
    }

    /** @return list<string> The Content Blocks of the site and the extra core types, in the format of authMode explicitAllow. */
    private function contentTypes(): array
    {
        $types = [];
        foreach ($GLOBALS['TCA']['tt_content']['columns']['CType']['config']['items'] as $item) {
            $value = (string)$item['value'];
            if (str_starts_with($value, 'variabel_') || in_array($value, self::EXTRA_CONTENT_TYPES, true)) {
                $types[] = 'tt_content:CType:' . $value;
            }
        }
        return $types;
    }
}
