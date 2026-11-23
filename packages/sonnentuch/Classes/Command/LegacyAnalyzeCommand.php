<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Command;

use Doctrine\DBAL\Connection as DbalConnection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Reads only: the old database stays untouched.
 */
#[AsCommand(
    name: 'sonnentuch:legacy:analyze',
    description: 'Writes an inventory of the old website database and a page mapping template to var/legacy/.',
)]
final class LegacyAnalyzeCommand extends Command
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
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
        $connection = $this->connectionPool->getConnectionByName((string)$input->getOption('connection'));
        $tables = $connection->createSchemaManager()->listTableNames();

        if (!in_array('pages', $tables, true)) {
            $io->error(sprintf(
                'No table "pages" in database "%s". Import the dump first: ddev import-db --database=legacy --file=<dump.sql.gz>',
                $connection->getDatabase()
            ));
            return Command::FAILURE;
        }

        $pageColumns = $this->columnNames($connection, 'pages');
        $pages = $this->fetchPages($connection, $pageColumns);
        $contentByPage = in_array('tt_content', $tables, true) ? $this->countContentByPage($connection) : [];

        $markdown = ['# Inventar alte Website', '', 'Datenbank: `' . $connection->getDatabase() . '`, erstellt ' . date('Y-m-d H:i'), ''];
        $markdown[] = '## Seitenbaum';
        $markdown[] = '';
        $markdown[] = 'uid · Titel · doktype · [versteckt] [nicht im Menü] · Anzahl Inhaltselemente';
        $markdown[] = '';
        $this->appendTree($markdown, $pages, $contentByPage, 0, 0);
        $markdown[] = '';

        if (in_array('tt_content', $tables, true)) {
            $contentColumns = $this->columnNames($connection, 'tt_content');
            $markdown[] = '## Inhaltselemente nach Typ';
            $markdown[] = '';
            $markdown = [...$markdown, ...$this->countTable($connection, 'tt_content', 'CType')];
            if (in_array('list_type', $contentColumns, true)) {
                $markdown[] = '';
                $markdown[] = '## Plugins (list_type)';
                $markdown[] = '';
                $markdown = [...$markdown, ...$this->countTable($connection, 'tt_content', 'list_type', "list_type <> ''")];
            }
            $markdown[] = '';
        }

        $markdown[] = '## Extension-Tabellen mit Datensätzen';
        $markdown[] = '';
        $markdown[] = '| Tabelle | Datensätze |';
        $markdown[] = '|---|---|';
        foreach ($tables as $table) {
            if (str_starts_with($table, 'tx_')) {
                $count = (int)$connection->executeQuery('SELECT COUNT(*) FROM ' . $connection->quoteIdentifier($table))->fetchOne();
                if ($count > 0) {
                    $markdown[] = '| `' . $table . '` | ' . $count . ' |';
                }
            }
        }
        $markdown[] = '';

        if (in_array('sys_file', $tables, true)) {
            $markdown[] = '## Dateien (FAL)';
            $markdown[] = '';
            $markdown = [...$markdown, ...$this->countTable($connection, 'sys_file', 'extension')];
            if (in_array('sys_file_reference', $tables, true)) {
                $markdown[] = '';
                $markdown[] = 'Referenzen nach Tabelle und Feld:';
                $markdown[] = '';
                $markdown = [...$markdown, ...$this->countTable($connection, 'sys_file_reference', "CONCAT(tablenames, '.', fieldname)", 'deleted = 0')];
            }
            $markdown[] = '';
        }

        $directory = Environment::getVarPath() . '/legacy';
        GeneralUtility::mkdir_deep($directory);
        GeneralUtility::writeFile($directory . '/inventory.md', implode("\n", $markdown) . "\n");
        $this->writeMappingTemplate($directory . '/pages.csv', $pages, $pageColumns);

        $io->success(sprintf('%d pages analysed. Written: var/legacy/inventory.md, var/legacy/pages.csv', count(array_merge(...array_values($pages)))));
        return Command::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function columnNames(DbalConnection $connection, string $table): array
    {
        return array_values(array_map(
            static fn($column): string => $column->getName(),
            $connection->createSchemaManager()->listTableColumns($table)
        ));
    }

    /**
     * Default-language pages only; translations follow their default page in the mapping.
     *
     * @param list<string> $columns
     * @return array<int, list<array<string, mixed>>> pid => pages
     */
    private function fetchPages(DbalConnection $connection, array $columns): array
    {
        $optional = array_values(array_intersect(['slug', 'nav_hide', 'shortcut', 'url'], $columns));
        $select = implode(', ', array_map($connection->quoteIdentifier(...), ['uid', 'pid', 'title', 'doktype', 'hidden', ...$optional]));
        $where = 'deleted = 0';
        if (in_array('sys_language_uid', $columns, true)) {
            $where .= ' AND sys_language_uid = 0';
        }
        $rows = $connection->executeQuery('SELECT ' . $select . ' FROM pages WHERE ' . $where . ' ORDER BY pid, sorting')->fetchAllAssociative();

        $byPid = [];
        foreach ($rows as $row) {
            $byPid[(int)$row['pid']][] = $row;
        }
        return $byPid;
    }

    /**
     * @return array<int, int> pid => number of content elements
     */
    private function countContentByPage(DbalConnection $connection): array
    {
        $rows = $connection->executeQuery('SELECT pid, COUNT(*) AS c FROM tt_content WHERE deleted = 0 GROUP BY pid')->fetchAllAssociative();
        return array_column(array_map(static fn(array $row): array => [(int)$row['pid'], (int)$row['c']], $rows), 1, 0);
    }

    /**
     * @param list<string> $lines
     * @param array<int, list<array<string, mixed>>> $pages
     * @param array<int, int> $contentByPage
     */
    private function appendTree(array &$lines, array $pages, array $contentByPage, int $pid, int $depth): void
    {
        foreach ($pages[$pid] ?? [] as $page) {
            $flags = trim(($page['hidden'] ? '[versteckt] ' : '') . (($page['nav_hide'] ?? 0) ? '[nicht im Menü]' : ''));
            $lines[] = sprintf(
                '%s- %d · %s · %d%s · %d',
                str_repeat('  ', $depth),
                $page['uid'],
                $page['title'],
                $page['doktype'],
                $flags !== '' ? ' · ' . $flags : '',
                $contentByPage[(int)$page['uid']] ?? 0
            );
            $this->appendTree($lines, $pages, $contentByPage, (int)$page['uid'], $depth + 1);
        }
    }

    /**
     * @return list<string> Markdown table
     */
    private function countTable(DbalConnection $connection, string $table, string $expression, string $where = ''): array
    {
        if ($where === '' && in_array('deleted', $this->columnNames($connection, $table), true)) {
            $where = 'deleted = 0';
        }
        $rows = $connection->executeQuery(
            'SELECT ' . $expression . ' AS value, COUNT(*) AS c FROM ' . $connection->quoteIdentifier($table)
            . ($where !== '' ? ' WHERE ' . $where : '') . ' GROUP BY value ORDER BY c DESC'
        )->fetchAllAssociative();

        $lines = ['| Wert | Anzahl |', '|---|---|'];
        foreach ($rows as $row) {
            $lines[] = '| `' . $row['value'] . '` | ' . $row['c'] . ' |';
        }
        return $lines;
    }

    /**
     * new_uid stays empty: the target page in the new tree is decided by hand, then used for content migration and redirects.
     *
     * @param array<int, list<array<string, mixed>>> $pages
     * @param list<string> $columns
     */
    private function writeMappingTemplate(string $file, array $pages, array $columns): void
    {
        $handle = fopen($file, 'w');
        if ($handle === false) {
            throw new \RuntimeException('Cannot write ' . $file, 1763900002);
        }
        fputcsv($handle, ['old_uid', 'old_pid', 'title', 'doktype', 'hidden', 'old_slug', 'new_uid', 'note'], ';', '"', '');
        $write = function (int $pid) use (&$write, $handle, $pages, $columns): void {
            foreach ($pages[$pid] ?? [] as $page) {
                fputcsv($handle, [
                    $page['uid'], $page['pid'], $page['title'], $page['doktype'], $page['hidden'],
                    in_array('slug', $columns, true) ? $page['slug'] : '', '', '',
                ], ';', '"', '');
                $write((int)$page['uid']);
            }
        };
        $write(0);
        fclose($handle);
    }
}
