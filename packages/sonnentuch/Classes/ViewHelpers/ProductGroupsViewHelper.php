<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\ViewHelpers;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Resource\FileRepository;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Groups and product pages below a category page, for the backend preview of the product overview.
 * The frontend gets them from TypoScript menus, which do not run in the backend; keep both filters in sync.
 * Product pages directly below the page come first as a group without page (no group title, like in the frontend);
 * its «head» is the page itself, whose title and abstract the frontend shows as page head.
 * With groupPages, those pages are the groups and there are no direct products (mode «Selected pages as groups»).
 * Hidden pages are included and flagged, so editors see what is missing in the frontend.
 *
 * <st:productGroups pageUid="{data.pid}" as="groups">…</st:productGroups>
 * <st:productGroups groupPages="{data.pages}" as="groups">…</st:productGroups>
 */
#[Autoconfigure(public: true)]
final class ProductGroupsViewHelper extends AbstractViewHelper
{
    private const PRODUCT_DOKTYPE = 1795537544;

    // Not shown by the frontend menu either: backend user section, spacer, folder, recycler.
    private const EXCLUDED_GROUP_DOKTYPES = [6, 199, 254, 255];

    protected $escapeOutput = false;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly FileRepository $fileRepository,
    ) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('pageUid', 'int', 'Page whose subpages are the groups', false, 0);
        $this->registerArgument('groupPages', 'iterable', 'Selected pages (records) that are the groups themselves', false, null);
        $this->registerArgument('as', 'string', 'Variable name for the groups', false, 'groups');
    }

    public function render(): string
    {
        $groups = [];
        if ($this->arguments['groupPages'] !== null) {
            $uids = [];
            foreach ($this->arguments['groupPages'] as $page) {
                $uids[] = $page->getUid();
            }
            $groupPages = $this->fetchPagesByUid($uids);
        } else {
            $pageUid = (int)$this->arguments['pageUid'];
            $directProducts = $this->fetchProducts($pageUid);
            if ($directProducts !== []) {
                $groups[] = ['page' => null, 'head' => $this->fetchPagesByUid([$pageUid])[0] ?? null, 'products' => $directProducts];
            }
            $groupPages = $this->fetchPages($pageUid, false);
        }
        foreach ($groupPages as $group) {
            $products = $this->fetchProducts((int)$group['uid']);
            if ($products !== []) {
                $groups[] = ['page' => $group, 'products' => $products];
            }
        }

        // Fluid sets the context before render(), the property is only nullable for construction.
        assert($this->renderingContext !== null);
        $variables = $this->renderingContext->getVariableProvider();
        $variables->add($this->arguments['as'], $groups);
        $content = (string)$this->renderChildren();
        $variables->remove($this->arguments['as']);
        return $content;
    }

    /**
     * @param list<int> $uids
     * @return list<array<string, mixed>> in the order of $uids, like the selection in the element
     */
    private function fetchPagesByUid(array $uids): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
        $rows = $queryBuilder
            ->select('uid', 'title', 'abstract', 'hidden')
            ->from('pages')
            ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)))
            ->executeQuery()
            ->fetchAllAssociativeIndexed();
        return array_values(array_filter(array_map(static fn(int $uid): ?array => isset($rows[$uid]) ? ['uid' => $uid] + $rows[$uid] : null, $uids)));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchProducts(int $pid): array
    {
        $products = $this->fetchPages($pid, true);
        foreach ($products as &$product) {
            $product['image'] = $this->fileRepository->findByRelation('pages', 'media', (int)$product['uid'])[0] ?? null;
        }
        unset($product);
        return $products;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchPages(int $pid, bool $products): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
        $queryBuilder
            ->select('uid', 'title', 'hidden')
            ->from('pages')
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($pid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('sys_language_uid', 0),
            )
            ->orderBy('sorting');
        if ($products) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq('doktype', self::PRODUCT_DOKTYPE));
        } else {
            // Only for groups: product pages are hidden in menus on purpose.
            $queryBuilder->andWhere(
                $queryBuilder->expr()->notIn('doktype', self::EXCLUDED_GROUP_DOKTYPES),
                $queryBuilder->expr()->eq('nav_hide', 0),
            );
        }
        return $queryBuilder->executeQuery()->fetchAllAssociative();
    }
}
