<?php

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

$ll = 'LLL:EXT:sonnentuch/Resources/Private/Language/locallang_be.xlf:';

// The wizard shows the groups in this order; ahead of "default" so they come before the plugin groups.
foreach (['text', 'header', 'teaser', 'overview', 'product'] as $group) {
    ExtensionManagementUtility::addTcaSelectItemGroup(
        'tt_content',
        'CType',
        'sonnentuch_' . $group,
        $ll . 'tt_content.CType.group.' . $group,
        'before:default'
    );
}
