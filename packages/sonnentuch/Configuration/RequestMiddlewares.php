<?php

declare(strict_types=1);

return [
    'frontend' => [
        'variabel/sonnentuch/dealer-count' => [
            'target' => \Variabel\Sonnentuch\DealerSearch\DealerCountRoute::class,
            // Needs neither user nor page.
            'before' => [
                'typo3/cms-frontend/authentication',
            ],
        ],
        'variabel/sonnentuch/intern-map' => [
            'target' => \Variabel\Sonnentuch\InternMap\InternMapRoute::class,
            // Needs the frontend user and its groups, but no page.
            'after' => [
                'typo3/cms-frontend/authentication',
            ],
            'before' => [
                'typo3/cms-frontend/page-resolver',
            ],
        ],
    ],
];
