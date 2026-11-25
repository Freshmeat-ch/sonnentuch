<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Crypto\PasswordHashing\InvalidPasswordHashException;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Takes the frontend users and groups of the old website over with their uids, so the import can be
 * repeated against a fresh dump at go-live. Runs only while both tables are empty.
 *
 * Hashed passwords stay as they are, TYPO3 updates them to the current hash at the next login.
 * Passwords set in the old backend without hashing are hashed here.
 */
#[AsCommand(
    name: 'sonnentuch:legacy:import-fe-users',
    description: 'Imports frontend users and groups from the old website database (only into empty tables).',
)]
final class LegacyImportFrontendUsersCommand extends Command
{
    private const GROUP_COLUMNS = ['uid', 'tstamp', 'crdate', 'hidden', 'title', 'description', 'subgroup'];
    private const USER_COLUMNS = [
        'uid', 'tstamp', 'crdate', 'disable', 'starttime', 'endtime', 'description', 'username', 'password',
        'usergroup', 'name', 'first_name', 'middle_name', 'last_name', 'address', 'telephone', 'fax', 'email',
        'title', 'zip', 'city', 'country', 'www', 'company', 'lastlogin',
    ];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly PasswordHashFactory $passwordHashFactory,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('pid', null, InputOption::VALUE_REQUIRED, 'Storage folder for users and groups');
        $this->addOption('connection', null, InputOption::VALUE_REQUIRED, 'TYPO3 database connection of the old website', 'Legacy');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $pid = (int)$input->getOption('pid');
        if ($pid <= 0) {
            $io->error('Pass the storage folder with --pid.');
            return Command::FAILURE;
        }

        $target = $this->connectionPool->getConnectionForTable('fe_users');
        foreach (['fe_groups', 'fe_users'] as $table) {
            if ((int)$target->count('*', $table, []) > 0) {
                $io->error(sprintf('Table %s is not empty. The import only runs into empty tables.', $table));
                return Command::FAILURE;
            }
        }

        $legacy = $this->connectionPool->getConnectionByName((string)$input->getOption('connection'));
        $groups = $this->fetchRows($legacy, 'fe_groups', self::GROUP_COLUMNS);
        $users = $this->fetchRows($legacy, 'fe_users', self::USER_COLUMNS);
        $groupUids = array_map(static fn(array $group): int => (int)$group['uid'], $groups);

        $defaultHash = $this->passwordHashFactory->getDefaultHashInstance('FE');
        $hashedHere = 0;
        $hashTypes = [];

        $target->beginTransaction();
        try {
            foreach ($groups as $group) {
                $target->insert('fe_groups', ['pid' => $pid, ...$group]);
            }
            foreach ($users as $user) {
                try {
                    $hashType = $this->passwordHashFactory->get($user['password'], 'FE')::class;
                    $hashTypes[$hashType] = ($hashTypes[$hashType] ?? 0) + 1;
                } catch (InvalidPasswordHashException) {
                    $user['password'] = $defaultHash->getHashedPassword($user['password']);
                    $hashedHere++;
                }
                $user['usergroup'] = implode(',', array_intersect(
                    GeneralUtility::intExplode(',', $user['usergroup'], true),
                    $groupUids
                ));
                $target->insert('fe_users', ['pid' => $pid, ...$user]);
            }
            $target->commit();
        } catch (\Throwable $exception) {
            $target->rollBack();
            throw $exception;
        }

        $io->success(sprintf('Imported %d groups and %d users into page %d.', count($groups), count($users), $pid));
        $rows = [];
        foreach ($hashTypes as $class => $count) {
            $rows[] = [substr(strrchr($class, '\\') ?: $class, 1), $count];
        }
        $rows[] = ['plain text, hashed now with ' . substr(strrchr($defaultHash::class, '\\') ?: '', 1), $hashedHere];
        $io->table(['Password', 'Users'], $rows);
        return Command::SUCCESS;
    }

    /**
     * @param list<string> $columns
     * @return list<array<string, mixed>>
     */
    private function fetchRows(Connection $connection, string $table, array $columns): array
    {
        $queryBuilder = $connection->createQueryBuilder();
        $queryBuilder->getRestrictions()->removeAll();
        return $queryBuilder
            ->select(...$columns)
            ->from($table)
            ->where($queryBuilder->expr()->eq('deleted', 0))
            ->orderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();
    }
}
