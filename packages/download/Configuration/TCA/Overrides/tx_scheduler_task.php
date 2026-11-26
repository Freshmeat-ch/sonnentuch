<?php

defined('TYPO3') or die();

// Download statistics are kept for one year; the days can be changed on the scheduler task.
$GLOBALS['TCA']['tx_scheduler_task']['types'][\TYPO3\CMS\Scheduler\Task\TableGarbageCollectionTask::class]['taskOptions']['tables'][\Variabel\Download\DownloadLog::TABLE] = [
    'dateField' => 'crdate',
    'expirePeriod' => 365,
];
