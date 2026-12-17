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
 * The subpages the tile elements show, for their backend previews. The frontend gets them from a TypoScript
 * directory menu (the slider with includeNotInMenu, the grid without), which does not run in the backend; keep the
 * filters in sync.
 * «media» holds the file references like the field of a page record, so the preview renders both alike.
 *
 * <st:subpages pageUid="{data.pid}" inMenuOnly="1" as="pages">…</st:subpages>
 */
#[Autoconfigure(public: true)]
final class SubpagesViewHelper extends AbstractViewHelper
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
        $this->registerArgument('pageUid', 'int', 'Page whose subpages are shown', true);
        $this->registerArgument('as', 'string', 'Variable name for the subpages', false, 'pages');
        $this->registerArgument('inMenuOnly', 'bool', 'Leave out pages hidden in menus', false, false);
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
            ->select('uid', 'title')
            ->from('pages')
            ->where(
                $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter((int)$this->arguments['pageUid'], Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('sys_language_uid', 0),
                $queryBuilder->expr()->notIn('doktype', self::EXCLUDED_DOKTYPES),
            )
            ->orderBy('sorting');
        if ($this->arguments['inMenuOnly']) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq('nav_hide', 0));
        }
        $pages = $queryBuilder
            ->executeQuery()
            ->fetchAllAssociative();
        foreach ($pages as &$page) {
            $page['media'] = $this->fileRepository->findByRelation('pages', 'media', (int)$page['uid']);
        }
        unset($page);

        // Fluid sets the context before render(), the property is only nullable for construction.
        assert($this->renderingContext !== null);
        $variables = $this->renderingContext->getVariableProvider();
        $variables->add($this->arguments['as'], $pages);
        $content = (string)$this->renderChildren();
        $variables->remove($this->arguments['as']);
        return $content;
    }
}
