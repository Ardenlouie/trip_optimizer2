<?php

return [
    'name' => 'TRIP OPTIMIZER',
    'offline_sync_enabled' => env('FEATURE_OFFLINE_SYNC', true),
    'manifest' => [
        'name' => env('APP_NAME', 'Trip Optimizer'),
        'short_name' => 'Trip Optimizer',
        'start_url' => '/home',
        'background_color' => '#ffffff',
        'theme_color' => '#000000',
        'display' => 'standalone',
        'orientation'=> 'any',
        'status_bar'=> 'black',
        'icons' => [
            '72x72' => [
                'path' => '/images/trip-logo-nobg.png',
                'purpose' => 'any'
            ],
            '96x96' => [
                'path' => '/images/trip-logo-nobg.png',
                'purpose' => 'any'
            ],
            '128x128' => [
                'path' => '/images/trip-logo-nobg.png',
                'purpose' => 'any'
            ],
            '144x144' => [
                'path' => '/images/trip-logo-nobg.png',
                'purpose' => 'any'
            ],
            '152x152' => [
                'path' => '/images/trip-logo-nobg.png',
                'purpose' => 'any'
            ],
            '192x192' => [
                'path' => '/images/trip-logo-nobg.png',
                'purpose' => 'any'
            ],
            '512x512' => [
                'path' => '/images/trip-logo-nobg.png',
                'purpose' => 'any'
            ],
        ],
        'splash' => [],
        'shortcuts' => [
            [
                'name' => 'Shortcut Link 1',
                'description' => 'Shortcut Link 1 Description',
                'url' => '/shortcutlink1',
                'icons' => [
                    "src" => "/favicons/favicon2.png",
                    "purpose" => "any"
                ]
            ],
            [
                'name' => 'Shortcut Link 2',
                'description' => 'Shortcut Link 2 Description',
                'url' => '/shortcutlink2'
            ]
        ],
        'custom' => []
    ]
];
