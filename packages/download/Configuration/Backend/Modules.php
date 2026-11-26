<?php

use Variabel\Download\Controller\StatisticsController;

return [
    'download_statistics' => [
        'parent' => 'media',
        'access' => 'user',
        'path' => '/module/media/download-statistics',
        'iconIdentifier' => 'module-info',
        'labels' => 'download.modules.statistics',
        'inheritNavigationComponentFromMainModule' => false,
        'routes' => [
            '_default' => [
                'target' => StatisticsController::class . '::indexAction',
            ],
            'export' => [
                'target' => StatisticsController::class . '::exportAction',
                'methods' => ['POST'],
            ],
        ],
    ],
];
