<?php

declare(strict_types=1);

namespace Variabel\Download;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

/**
 * Reads the download log for a range of days, as CSV in the column layout of the old monthly files.
 * The console command and the backend module both use it, so they deliver the same file.
 */
final readonly class DownloadStatistics
{
    private const HEADER = ['Datum', 'Datei', 'Username', 'Benutzer', 'Firma', 'Seite'];

    public function __construct(
        private ConnectionPool $connectionPool,
    ) {}

    public static function parseDay(string $value): ?\DateTimeImmutable
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $day !== false && $day->format('Y-m-d') === $value ? $day : null;
    }

    public function count(\DateTimeImmutable $from, \DateTimeImmutable $to): int
    {
        return (int)$this->inRange($from, $to)->count('*')->executeQuery()->fetchOne();
    }

    /**
     * @param resource $stream
     */
    public function writeCsv($stream, \DateTimeImmutable $from, \DateTimeImmutable $to): void
    {
        $queryBuilder = $this->inRange($from, $to);
        $rows = $queryBuilder
            ->select('log.crdate', 'log.identifier', 'user.username', 'user.name', 'user.company', 'log.page')
            // Deleted or disabled users still show who downloaded.
            ->leftJoin('log', 'fe_users', 'user', $queryBuilder->expr()->eq('user.uid', $queryBuilder->quoteIdentifier('log.fe_user')))
            ->orderBy('log.crdate')
            ->addOrderBy('log.uid')
            ->executeQuery();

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
    }

    /**
     * Both days are included.
     */
    private function inRange(\DateTimeImmutable $from, \DateTimeImmutable $to): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(DownloadLog::TABLE);
        $queryBuilder->getRestrictions()->removeAll();
        return $queryBuilder
            ->from(DownloadLog::TABLE, 'log')
            ->where(
                $queryBuilder->expr()->gte('log.crdate', $from->getTimestamp()),
                $queryBuilder->expr()->lt('log.crdate', $to->modify('+1 day')->getTimestamp()),
            );
    }
}
