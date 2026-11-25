<?php

declare(strict_types=1);

return [
    'frontend' => [
        'variabel/sonnentuch/download-route' => [
            'target' => \Variabel\Sonnentuch\Middleware\DownloadRoute::class,
            // Needs the frontend user for the login area, but no page.
            'after' => [
                'typo3/cms-frontend/authentication',
            ],
            'before' => [
                'typo3/cms-frontend/page-resolver',
            ],
        ],
    ],
];
