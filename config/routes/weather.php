<?php

use App\Weather\Controller\WeatherController;

return [
    // Places for the settings of the weather widget, any signed-in user
    'weather-geocoding' => [
        'path' => '/weather/geocoding',
        'methods' => 'GET',
        'controller' => [WeatherController::class, 'geocoding'],
        'self' => true,
    ],
];
