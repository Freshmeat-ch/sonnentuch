<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\ViewHelpers;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\EndTimeRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\HiddenRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\StartTimeRestriction;
use TYPO3\CMS\Core\Resource\FileRepository;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * The news the news teaser shows, for its backend preview. The frontend gets them from a TypoScript menu,
 * which does not run in the backend; keep both filters in sync. Unlike the product overview, hidden news
 * are left out: with a limit, the preview has to show the same news as the frontend.
 *
 * <st:news pageUid="{site.settings.all.sonnentuch.pages.news}" limit="{data.limit}" as="news">…</st:news>
 */
#[Autoconfigure(public: true)]
final class NewsViewHelper extends AbstractViewHelper
{
    // Not shown by the frontend menu either: backend user section, spacer, folder, recycler.
    private const EXCLUDED_DOKTYPES = [6, 199, 254, 255];

    protected $escapeOutput = false;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly FileRepository $fileRepository,
    ) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('pageUid', 'int', 'Page whose subpages are the news', true);
        $this->registerArgument('limit', 'int', 'Number of news, 0 for all', false, 0);
        $this->registerArgument('as', 'string', 'Variable name for the news', false, 'news');
    }

    public function render(): string
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll()
            ->add(new DeletedRestriction())
            ->add(new HiddenRestriction())
            ->add(new StartTimeRestriction())
            ->add(new EndTimeRestriction());
        $queryBuilder
            ->select('uid', 'title', 'variabel_news_date')
            ->from('pages')
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter((int)$this->arguments['pageUid'], Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('sys_language_uid', 0),
                $queryBuilder->expr()->notIn('doktype', self::EXCLUDED_DOKTYPES),
            )
            ->orderBy('variabel_news_date', 'DESC');
        if ((int)$this->arguments['limit'] > 0) {
            $queryBuilder->setMaxResults((int)$this->arguments['limit']);
        }
        $news = $queryBuilder->executeQuery()->fetchAllAssociative();
        foreach ($news as &$item) {
            $item['image'] = $this->fileRepository->findByRelation('pages', 'media', (int)$item['uid'])[0] ?? null;
        }
        unset($item);

        // Fluid sets the context before render(), the property is only nullable for construction.
        assert($this->renderingContext !== null);
        $variables = $this->renderingContext->getVariableProvider();
        $variables->add($this->arguments['as'], $news);
        $content = (string)$this->renderChildren();
        $variables->remove($this->arguments['as']);
        return $content;
    }
}
