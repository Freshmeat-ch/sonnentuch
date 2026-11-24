<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\EventListener;

use TYPO3\CMS\Backend\Controller\Event\AfterPageTreeItemsPreparedEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Shows the date in front of news pages in the page tree. It goes into the prefix, not the name,
 * because the name is what inline renaming in the tree writes back to the title.
 */
#[AsEventListener]
final readonly class AddNewsDateToPageTree
{
    private const NEWS_DOKTYPE = 1795525600;

    public function __construct(private ConnectionPool $connectionPool) {}

    public function __invoke(AfterPageTreeItemsPreparedEvent $event): void
    {
        $items = $event->getItems();
        $newsUids = [];
        foreach ($items as $item) {
            if ($item['doktype'] === self::NEWS_DOKTYPE) {
                $newsUids[] = (int)$item['_page']['uid'];
            }
        }
        if ($newsUids === []) {
            return;
        }

        // The page tree only loads its own set of fields, the date is not among them.
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll();
        $dates = $queryBuilder
            ->select('uid', 'variabel_news_date')
            ->from('pages')
            ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($newsUids, Connection::PARAM_INT_ARRAY)))
            ->executeQuery()
            ->fetchAllKeyValue();

        foreach ($items as &$item) {
            $date = (int)($dates[$item['_page']['uid'] ?? 0] ?? 0);
            if ($item['doktype'] === self::NEWS_DOKTYPE && $date > 0) {
                $item['prefix'] .= htmlspecialchars(date('d.m.Y', $date) . ' · ');
            }
        }
        unset($item);
        $event->setItems($items);
    }
}
