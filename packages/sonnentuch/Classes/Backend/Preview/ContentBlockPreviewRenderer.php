<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Backend\Preview;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem;
use TYPO3\CMS\ContentBlocks\Backend\Preview\PreviewRenderer;

/**
 * Content Blocks replace the core footer (start, stop, access) with their Footer section; this keeps both.
 * Replaces the Content Blocks renderer in Services.yaml, the TCA of every block names that class.
 */
#[Autoconfigure(public: true)]
class ContentBlockPreviewRenderer extends PreviewRenderer
{
    public function renderPageModulePreviewFooter(GridColumnItem $item): string
    {
        $footer = trim(parent::renderPageModulePreviewFooter($item));
        $standardFooter = $this->standardContentPreviewRenderer->renderPageModulePreviewFooter($item);
        if ($footer === $standardFooter || $standardFooter === '') {
            return $footer;
        }
        return $footer === '' ? $standardFooter : $footer . '<br>' . $standardFooter;
    }
}
