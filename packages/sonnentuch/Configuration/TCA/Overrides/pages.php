<?php

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

$ll = 'LLL:EXT:sonnentuch/Resources/Private/Language/locallang_be.xlf:';

$pictograms = [
    'gelenkarmmarkisen' => 'Gelenkarmmarkisen',
    'terrassen-wintergartenmarkisen' => 'Terrassen- & Wintergartenmarkisen',
    'seitenbeschattungen' => 'Seitenbeschattungen',
    'sonnenschirme' => 'Sonnenschirme',
    'fassadenmarkisen' => 'Fassadenmarkisen',
    'rollos' => 'Rollos',
    'korbmarkisen' => 'Korbmarkisen',
    'wandklappschirm' => 'Wandklappschirm',
    'sonn-roll' => 'Sonn-Roll',
];
$iconItems = [['label' => '', 'value' => '']];
foreach ($pictograms as $value => $label) {
    $iconItems[] = [
        'label' => $label,
        'value' => $value,
        'icon' => 'EXT:sonnentuch/Resources/Public/Images/pictograms/' . $value . '.svg',
    ];
}

ExtensionManagementUtility::addTCAcolumns('pages', [
    'tx_sonnentuch_nav_icon' => [
        'label' => $ll . 'pages.tx_sonnentuch_nav_icon',
        'description' => $ll . 'pages.tx_sonnentuch_nav_icon.description',
        'config' => [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'items' => $iconItems,
            'fieldWizard' => ['selectIcons' => ['disabled' => false]],
            'default' => '',
        ],
    ],
    'tx_sonnentuch_nav_highlight' => [
        'label' => $ll . 'pages.tx_sonnentuch_nav_highlight',
        'description' => $ll . 'pages.tx_sonnentuch_nav_highlight.description',
        'config' => [
            'type' => 'check',
            'renderType' => 'checkboxToggle',
        ],
    ],
    'tx_sonnentuch_nav_link_label' => [
        'label' => $ll . 'pages.tx_sonnentuch_nav_link_label',
        'description' => $ll . 'pages.tx_sonnentuch_nav_link_label.description',
        'config' => [
            'type' => 'input',
            'size' => 30,
            'max' => 255,
        ],
    ],
    'tx_sonnentuch_nav_overview_label' => [
        'label' => $ll . 'pages.tx_sonnentuch_nav_overview_label',
        'description' => $ll . 'pages.tx_sonnentuch_nav_overview_label.description',
        'config' => [
            'type' => 'input',
            'size' => 30,
            'max' => 255,
        ],
    ],
    'tx_sonnentuch_nav_hide_in_footer' => [
        'label' => $ll . 'pages.tx_sonnentuch_nav_hide_in_footer',
        'config' => [
            'type' => 'check',
            'renderType' => 'checkboxToggle',
        ],
    ],
]);

$GLOBALS['TCA']['pages']['palettes']['tx_sonnentuch_navigation'] = [
    'label' => $ll . 'pages.palette.navigation',
    'showitem' => 'tx_sonnentuch_nav_icon, tx_sonnentuch_nav_highlight, --linebreak--, abstract, --linebreak--, tx_sonnentuch_nav_link_label, tx_sonnentuch_nav_overview_label, --linebreak--, tx_sonnentuch_nav_hide_in_footer',
];

ExtensionManagementUtility::addToAllTCAtypes(
    'pages',
    '--div--;' . $ll . 'pages.tab.navigation, --palette--;;tx_sonnentuch_navigation',
    '1,3,4'
);
