<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\Backend\Preview;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Preview\StandardContentPreviewRenderer;
use TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem;

/**
 * Page module footer of the two-columns container: the background like in the Content Blocks previews
 * (Partials/Backend/Background). The container has no Fluid preview of its own, b13/container uses the core renderer.
 */
#[Autoconfigure(public: true)]
class TwoColumnsPreviewRenderer extends StandardContentPreviewRenderer
{
    private const COLORS = [1 => 'sand', 2 => 'yellow', 3 => 'slate'];

    public function renderPageModulePreviewFooter(GridColumnItem $item): string
    {
        $footer = parent::renderPageModulePreviewFooter($item);
        $color = self::COLORS[(int)($item->getRecord()->getRawRecord()?->get('layout') ?? 0)] ?? null;
        if ($color === null) {
            return $footer;
        }
        $ll = 'LLL:EXT:sonnentuch/Resources/Private/Language/locallang_be.xlf:';
        $languageService = $this->getLanguageService();
        $background = htmlspecialchars(
            $languageService->sL($ll . 'preview.background') . ': ' . $languageService->sL($ll . 'tt_content.layout.' . $color)
        );
        return $footer === '' ? $background : $background . '<br>' . $footer;
    }
}
