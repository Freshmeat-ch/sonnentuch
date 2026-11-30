<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\DataHandler;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;

/**
 * News and product pages always use their own backend layout, whose template renders the fields of the page type.
 */
final class SetBackendLayoutHook
{
    private const LAYOUT_MAP = [
        1795525600 => 'pagets__News',
        1795537544 => 'pagets__Product',
    ];

    /**
     * @param array<string, mixed> $incomingFieldArray
     */
    public function processDatamap_preProcessFieldArray(
        array &$incomingFieldArray,
        string $table,
        int|string $id,
        DataHandler $dataHandler
    ): void {
        if ($table !== 'pages') {
            return;
        }
        $current = is_numeric($id) ? BackendUtility::getRecord('pages', (int)$id, 'doktype, backend_layout') : null;
        $doktype = (int)($incomingFieldArray['doktype'] ?? $current['doktype'] ?? 1);
        if (isset(self::LAYOUT_MAP[$doktype])) {
            $incomingFieldArray['backend_layout'] = self::LAYOUT_MAP[$doktype];
        } elseif (in_array($incomingFieldArray['backend_layout'] ?? $current['backend_layout'] ?? '', self::LAYOUT_MAP, true)) {
            // Without the fields of the page type these templates have nothing to render.
            $incomingFieldArray['backend_layout'] = '';
        }
    }
}
