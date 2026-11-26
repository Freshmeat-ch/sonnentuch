<?php

declare(strict_types=1);

namespace Variabel\Download\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use Variabel\Download\DownloadLog;

/**
 * Writes the download statistics as CSV to stdout, in the column layout of the old monthly files.
 */
#[AsCommand(
    name: 'download:export',
    description: 'Exports the download statistics of a date range as CSV (semicolon, UTF-8).',
)]
final class ExportCommand extends Command
{
    private const HEADER = ['Datum', 'Datei', 'Username', 'Benutzer', 'Firma', 'Seite'];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('from', null, InputOption::VALUE_REQUIRED, 'First day, YYYY-MM-DD');
        $this->addOption('to', null, InputOption::VALUE_REQUIRED, 'Last day (included), YYYY-MM-DD');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $from = $this->day((string)$input->getOption('from'));
        $to = $this->day((string)$input->getOption('to'));
        if ($from === null || $to === null) {
            $output->writeln('<error>Pass --from and --to as YYYY-MM-DD.</error>');
            return Command::FAILURE;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(DownloadLog::TABLE);
        // Deleted or disabled users still show who downloaded.
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder
            ->select('log.crdate', 'log.identifier', 'user.username', 'user.name', 'user.company', 'log.page')
            ->from(DownloadLog::TABLE, 'log')
            ->leftJoin('log', 'fe_users', 'user', $queryBuilder->expr()->eq('user.uid', $queryBuilder->quoteIdentifier('log.fe_user')))
            ->where(
                $queryBuilder->expr()->gte('log.crdate', $from->getTimestamp()),
                $queryBuilder->expr()->lt('log.crdate', $to->modify('+1 day')->getTimestamp()),
            )
            ->orderBy('log.crdate')
            ->addOrderBy('log.uid')
            ->executeQuery();

        $stream = fopen('php://output', 'w') ?: throw new \RuntimeException('Cannot write to stdout', 1795700000);
        // BOM, so Excel reads the umlauts as UTF-8.
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, self::HEADER, ';', '"', '');
        while ($row = $rows->fetchAssociative()) {
            fputcsv($stream, [
                date('Y-m-d H:i:s', (int)$row['crdate']),
                $row['identifier'],
                $row['username'] ?? '',
                $row['name'] ?? '',
                $row['company'] ?? '',
                $row['page'],
            ], ';', '"', '');
        }
        fclose($stream);
        return Command::SUCCESS;
    }

    private function day(string $value): ?\DateTimeImmutable
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $day !== false && $day->format('Y-m-d') === $value ? $day : null;
    }
}
