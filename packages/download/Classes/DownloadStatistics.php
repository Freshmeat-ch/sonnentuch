<?php

declare(strict_types=1);

namespace Variabel\Download;

use Doctrine\DBAL\Exception;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

/**
 * Reads the download log for a range of days, optionally narrowed by a search term on file, page and
 * user. The backend module lists it, the module and the console command export it as CSV in the column
 * layout of the old monthly files.
 */
final readonly class DownloadStatistics
{
    private const HEADER = ['Datum', 'Datei', 'Username', 'Benutzer', 'Firma', 'Seite'];
    private const SEARCH_FIELDS = ['log.identifier', 'log.page', 'user.username', 'user.name', 'user.company'];

    public function __construct(
        private ConnectionPool $connectionPool,
    ) {}

    public static function parseDay(string $value): ?\DateTimeImmutable
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $day !== false && $day->format('Y-m-d') === $value ? $day : null;
    }

    /**
     * Newest first, for the list in the backend module. Both days are included.
     */
    public function query(\DateTimeImmutable $from, \DateTimeImmutable $to, string $search = ''): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(DownloadLog::TABLE);
        // Deleted or disabled users still show who downloaded.
        $queryBuilder->getRestrictions()->removeAll();
        $queryBuilder
            ->select('log.uid', 'log.crdate', 'log.identifier', 'log.page', 'user.username', 'user.name', 'user.company')
            ->from(DownloadLog::TABLE, 'log')
            ->leftJoin('log', 'fe_users', 'user', $queryBuilder->expr()->eq('user.uid', $queryBuilder->quoteIdentifier('log.fe_user')))
            ->where(
                $queryBuilder->expr()->gte('log.crdate', $queryBuilder->createNamedParameter($from->getTimestamp(), Connection::PARAM_INT)),
                $queryBuilder->expr()->lt('log.crdate', $queryBuilder->createNamedParameter($to->modify('+1 day')->getTimestamp(), Connection::PARAM_INT)),
            )
            ->orderBy('log.crdate', 'DESC')
            ->addOrderBy('log.uid', 'DESC');

        $search = trim($search);
        if ($search !== '') {
            $pattern = $queryBuilder->createNamedParameter('%' . $queryBuilder->escapeLikeWildcards($search) . '%');
            $queryBuilder->andWhere($queryBuilder->expr()->or(
                ...array_map(static fn(string $field) => $queryBuilder->expr()->like($field, $pattern), self::SEARCH_FIELDS)
            ));
        }
        return $queryBuilder;
    }

    public function count(\DateTimeImmutable $from, \DateTimeImmutable $to, string $search = ''): int
    {
        return (int)$this->query($from, $to, $search)->count('log.uid')->resetOrderBy()->executeQuery()->fetchOne();
    }

    /**
     * Oldest first, like the old monthly files.
     *
     * @param resource $stream
     * @throws Exception
     */
    public function writeCsv($stream, \DateTimeImmutable $from, \DateTimeImmutable $to, string $search = ''): void
    {
        $rows = $this->query($from, $to, $search)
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
}
