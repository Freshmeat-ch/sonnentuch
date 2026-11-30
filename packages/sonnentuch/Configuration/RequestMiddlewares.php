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
    ],
];
