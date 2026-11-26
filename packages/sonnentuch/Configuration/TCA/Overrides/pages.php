<?php

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

$ll = 'LLL:EXT:sonnentuch/Resources/Private/Language/locallang_be.xlf:';

$pictograms = [
    'pikto_gelenkarmmarkise' => 'Gelenkarmmarkise',
    'pikto_terrassenmarkise' => 'Terrassenmarkise',
    'pikto_wintergartenmarkise' => 'Wintergartenmarkise',
    'pikto_sonnenschirm' => 'Sonnenschirm',
    'pikto_fassadenmarkise' => 'Fassadenmarkise',
    'pikto_rollo' => 'Rollo',
    'pikto_korbmarkise' => 'Korbmarkise',
    'pikto_seitenbeschattung_wandklappschirm' => 'Seitenbeschattung Wandklappschirm',
    'pikto_seitenbeschattung_sonnroll_sicht_windwand' => 'Seitenbeschattung Sonn-Roll / Sicht- und Windwand',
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
    'tx_sonnentuch_nav_secondary' => [
        'label' => $ll . 'pages.tx_sonnentuch_nav_secondary',
        'description' => $ll . 'pages.tx_sonnentuch_nav_secondary.description',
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
    'showitem' => 'tx_sonnentuch_nav_icon, tx_sonnentuch_nav_secondary, --linebreak--, abstract, --linebreak--, tx_sonnentuch_nav_link_label, tx_sonnentuch_nav_overview_label, --linebreak--, tx_sonnentuch_nav_hide_in_footer',
];

ExtensionManagementUtility::addToAllTCAtypes(
    'pages',
    '--div--;' . $ll . 'pages.tab.navigation, --palette--;;tx_sonnentuch_navigation',
    '1,3,4'
);
