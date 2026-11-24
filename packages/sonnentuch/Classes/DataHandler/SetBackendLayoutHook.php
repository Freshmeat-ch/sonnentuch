<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\DataHandler;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;

/**
 * News pages always use the news backend layout, whose template renders the news fields.
 */
final class SetBackendLayoutHook
{
    private const NEWS_DOKTYPE = 1795525600;
    private const NEWS_LAYOUT = 'pagets__News';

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
        if ($doktype === self::NEWS_DOKTYPE) {
            $incomingFieldArray['backend_layout'] = self::NEWS_LAYOUT;
        } elseif (($incomingFieldArray['backend_layout'] ?? $current['backend_layout'] ?? '') === self::NEWS_LAYOUT) {
            // Without the news fields the news template has no image to render.
            $incomingFieldArray['backend_layout'] = '';
        }
    }
}
