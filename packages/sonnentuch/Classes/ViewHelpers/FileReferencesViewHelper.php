<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\ViewHelpers;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * The file references of a field including the hidden ones, for backend previews: the record data of Content Blocks
 * leaves hidden references out, so an element whose image is hidden would show none. Check «properties.hidden».
 *
 * <st:fileReferences table="{data.mainType}" uid="{data.uid}" field="image" as="images">…</st:fileReferences>
 */
#[Autoconfigure(public: true)]
final class FileReferencesViewHelper extends AbstractViewHelper
{
    protected $escapeOutput = false;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly ResourceFactory $resourceFactory,
    ) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('table', 'string', 'Table of the record', true);
        $this->registerArgument('uid', 'int', 'Uid of the record', true);
        $this->registerArgument('field', 'string', 'Field holding the references', true);
        $this->registerArgument('as', 'string', 'Variable name for the references', false, 'references');
    }

    public function render(): string
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file_reference');
        $queryBuilder->getRestrictions()->removeAll()->add(new DeletedRestriction());
        $uids = $queryBuilder
            ->select('uid')
            ->from('sys_file_reference')
            ->where(
                $queryBuilder->expr()->eq('tablenames', $queryBuilder->createNamedParameter($this->arguments['table'])),
                $queryBuilder->expr()->eq('fieldname', $queryBuilder->createNamedParameter($this->arguments['field'])),
                $queryBuilder->expr()->eq('uid_foreign', $queryBuilder->createNamedParameter((int)$this->arguments['uid'], Connection::PARAM_INT)),
            )
            ->orderBy('sorting_foreign')
            ->executeQuery()
            ->fetchFirstColumn();
        $references = array_map(fn($uid) => $this->resourceFactory->getFileReferenceObject((int)$uid), $uids);

        // Fluid sets the context before render(), the property is only nullable for construction.
        assert($this->renderingContext !== null);
        $variables = $this->renderingContext->getVariableProvider();
        $variables->add($this->arguments['as'], $references);
        $content = (string)$this->renderChildren();
        $variables->remove($this->arguments['as']);
        return $content;
    }
}
