<?php

return [
    'wolf-weather.dashboard.presets' => [
        'class' => \App\Weather\Dashboard\WeatherPresets::class,
        'tags' => [['name' => 'dashboard.presets']],
    ],
    'wolf-weather.dashboard.source.weather' => [
        'class' => \App\Weather\Dashboard\Source\WeatherSource::class,
        'arguments' => [CACHE_DIR . '/weather'],
        'tags' => [['name' => 'dashboard.source', 'value' => 'weather']],
    ],
    'wolf-weather.geocoding' => [
        'class' => \App\Weather\Geocoding::class,
        'arguments' => [CACHE_DIR . '/geocoding'],
    ],
];
