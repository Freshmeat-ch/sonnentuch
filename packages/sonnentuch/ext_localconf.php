<?php

declare(strict_types=1);

use Variabel\Sonnentuch\DataHandler\SetBackendLayoutHook;

defined('TYPO3') or die();

$GLOBALS['TYPO3_CONF_VARS']['BE']['stylesheets']['sonnentuch'] = 'EXT:sonnentuch/Resources/Public/Css/backend.css';

$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][] = SetBackendLayoutHook::class;

$GLOBALS['TYPO3_CONF_VARS']['RTE']['Presets']['sonnentuch'] = 'EXT:sonnentuch/Configuration/RTE/Sonnentuch.yaml';

// Site layout for all mails (form, password recovery) instead of the TYPO3-branded core layout «SystemEmail».
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['layoutRootPaths'][100] = 'EXT:sonnentuch/Resources/Private/Templates/Email/Layouts/';

// No de_CH language pack exists; Swiss spelling (ss instead of ß) for the labels the frontend shows.
$GLOBALS['TYPO3_CONF_VARS']['LANG']['resourceOverrides']['de-CH']['EXT:felogin/Resources/Private/Language/locallang.xlf'][]
    = 'EXT:sonnentuch/Resources/Private/Language/Overrides/felogin/de-CH.locallang.xlf';
$GLOBALS['TYPO3_CONF_VARS']['LANG']['resourceOverrides']['de-CH']['EXT:core/Resources/Private/Language/locallang_password_policy.xlf'][]
    = 'EXT:sonnentuch/Resources/Private/Language/Overrides/core/de-CH.locallang_password_policy.xlf';
