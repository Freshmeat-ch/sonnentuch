<?php

use B13\Container\Tca\ContainerConfiguration;
use B13\Container\Tca\Registry;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Variabel\Sonnentuch\Backend\Preview\TwoColumnsPreviewRenderer;

defined('TYPO3') or die();

$ll = 'LLL:EXT:sonnentuch/Resources/Private/Language/locallang_be.xlf:';

// A container instead of a Content Block: Content Blocks cannot hold child elements in columns of their own.
GeneralUtility::makeInstance(Registry::class)->configureContainer(
    (new ContainerConfiguration(
        'variabel_twocolumns',
        $ll . 'tt_content.CType.variabel_twocolumns',
        $ll . 'tt_content.CType.variabel_twocolumns.description',
        [
            [
                ['name' => $ll . 'tt_content.variabel_twocolumns.left', 'colPos' => 201],
                ['name' => $ll . 'tt_content.variabel_twocolumns.right', 'colPos' => 202],
            ],
        ]
    ))
        ->setIcon('EXT:sonnentuch/Resources/Public/Container/container-2col.svg')
        ->setGroup('sonnentuch_text')
);

ExtensionManagementUtility::addTCAcolumns('tt_content', [
    'tx_sonnentuch_column_width' => [
        'label' => $ll . 'tt_content.tx_sonnentuch_column_width',
        'config' => [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'items' => [
                ['label' => $ll . 'tt_content.tx_sonnentuch_column_width.33', 'value' => '33'],
                ['label' => $ll . 'tt_content.tx_sonnentuch_column_width.50', 'value' => '50'],
                ['label' => $ll . 'tt_content.tx_sonnentuch_column_width.66', 'value' => '66'],
            ],
            'default' => '50',
        ],
    ],
]);

$GLOBALS['TCA']['tt_content']['types']['variabel_twocolumns']['showitem'] = '
    layout, header, header_layout, tx_sonnentuch_column_width,
    --div--;' . $ll . 'tabs.spacing, space_before_class, space_after_class,
';
$GLOBALS['TCA']['tt_content']['types']['variabel_twocolumns']['previewRenderer'] = TwoColumnsPreviewRenderer::class;
