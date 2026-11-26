<?php

declare(strict_types=1);

use Variabel\Sonnentuch\DataHandler\SetBackendLayoutHook;

defined('TYPO3') or die();

$GLOBALS['TYPO3_CONF_VARS']['BE']['stylesheets']['sonnentuch'] = 'EXT:sonnentuch/Resources/Public/Css/backend.css';

$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][] = SetBackendLayoutHook::class;

$GLOBALS['TYPO3_CONF_VARS']['RTE']['Presets']['sonnentuch'] = 'EXT:sonnentuch/Configuration/RTE/Sonnentuch.yaml';
