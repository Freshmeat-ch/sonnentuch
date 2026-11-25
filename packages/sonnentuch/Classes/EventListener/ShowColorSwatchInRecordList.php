<?php

declare(strict_types=1);

namespace Variabel\Sonnentuch\EventListener;

use TYPO3\CMS\Backend\RecordList\Event\AfterRecordListRowPreparedEvent;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Attribute\AsEventListener;

/**
 * Replaces the record icon of colours in the list module with a swatch of the colour,
 * so editors recognise them without opening each record. Record icons are registered
 * per type, not per value, hence the swap after the row is prepared.
 */
#[AsEventListener]
final readonly class ShowColorSwatchInRecordList
{
    private const TABLE = 'tx_sonnentuch_color';

    // Same gradient as the frontend for a colour without value (Figma «Sonderfarbe»).
    private const SPECIAL_COLOR = 'linear-gradient(to right, #ffd600, #d94033, #335999)';

    public function __invoke(AfterRecordListRowPreparedEvent $event): void
    {
        if ($event->getTable() !== self::TABLE) {
            return;
        }
        $data = $event->getData();
        if (!isset($data['icon'])) {
            return;
        }
        // The list module only loads the fields it displays, the colour is not among them.
        $row = BackendUtility::getRecord(self::TABLE, $event->getRecord()->getUid(), 'variabel_color_color, variabel_color_note') ?? [];
        $color = (string)($row['variabel_color_color'] ?? '');
        $background = preg_match('/^#[0-9a-f]{3,8}$/i', $color) === 1 ? $color : self::SPECIAL_COLOR;

        $swatch = '<span class="t3js-icon icon icon-size-small" title="' . htmlspecialchars((string)($row['variabel_color_note'] ?? '')) . '">'
            . '<span class="icon-markup"><span style="display:block; width:100%; height:100%; border-radius:50%; '
            . 'background:' . $background . '; box-shadow:inset 0 0 0 1px rgb(0 0 0 / 25%);"></span></span></span>';
        $data['icon'] = BackendUtility::wrapClickMenuOnIcon($swatch, self::TABLE, $event->getRecord()->getUid());
        $event->setData($data);
    }
}
