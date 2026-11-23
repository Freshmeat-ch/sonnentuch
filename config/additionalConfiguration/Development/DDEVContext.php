<?php

use TYPO3\CMS\Core\Cache\Backend\NullBackend;

if (getenv('IS_DDEV_PROJECT') == 'true') {
    $GLOBALS['TYPO3_CONF_VARS'] = array_replace_recursive(
        $GLOBALS['TYPO3_CONF_VARS'],
        [
            'DB' => [
                'Connections' => [
                    'Default' => [
                        'dbname' => 'db',
                        'driver' => 'mysqli',
                        'host' => 'db',
                        'password' => 'db',
                        'port' => 3306,
                        'user' => 'db',
                    ],
                    // Database of the old sonnentuch.ch, read by the sonnentuch:legacy:* commands.
                    // Import with: ddev import-db --database=legacy --file=<dump.sql.gz>
                    'Legacy' => [
                        'charset' => 'utf8mb4',
                        'dbname' => 'legacy',
                        'driver' => 'mysqli',
                        'host' => 'db',
                        'password' => 'db',
                        'port' => 3306,
                        'user' => 'db',
                    ],
                ],
            ],
            // This GFX configuration allows processing by installed ImageMagick 6
            'GFX' => [
                'processor' => 'ImageMagick',
                'processor_path' => '/usr/bin/',
                'processor_path_lzw' => '/usr/bin/',
            ],
            // This mail configuration sends all emails to mailpit
            'MAIL' => [
                'transport' => 'smtp',
                'transport_smtp_encrypt' => false,
                'transport_smtp_server' => 'localhost:1025',
            ],
            'SYS' => [
                'trustedHostsPattern' => '.*.*',
                'devIPmask' => '*',
                'displayErrors' => 1,
                'caching' => [
                    'cacheConfigurations' => [
                        'cache_core' => [
                            'backend' => NullBackend::class,
                        ],
                        'cache_pagesection' => [
                            'backend' => NullBackend::class,
                        ],
                    ],
                ],
            ],
        ]
    );
}
