<?php

use App\Event\Controller\RegistrationController;

return [
    // Registrations of the signed-in user ("My registrations" block of the website).
    'event-registration-mine' => [
        'path' => '/event/me/registrations',
        'controller' => [RegistrationController::class, 'mine'],
        'self' => true,
        'methods' => 'GET',
    ],
    // Events the website can link to (registration button block of the editor).
    'event-registration-list' => [
        'path' => '/event/registration/events',
        'controller' => [RegistrationController::class, 'list'],
        'permission' => ['event.registration'],
        'methods' => 'GET',
    ],
    'event-registration-info' => [
        'path' => '/event/registration/{id}/infos',
        'controller' => [RegistrationController::class, 'info'],
        'permission' => ['event.registration'],
        'methods' => 'GET',
        'requirements' => [
            'id' => '\d+'
        ]
    ],
    'event-registration-check-subscription' => [
        'path' => '/event/registration/{id}/check-subscription',
        'controller' => [RegistrationController::class, 'checkSubscription'],
        'permission' => ['event.registration'],
        'methods' => 'POST',
        'requirements' => [
            'id' => '\d+'
        ]
    ],
    'event-registration-register' => [
        'path' => '/event/registration/{id}/register',
        'controller' => [RegistrationController::class, 'register'],
        'permission' => ['event.registration'],
        'methods' => 'POST',
        'requirements' => [
            'id' => '\d+'
        ]
    ],
    // Payment page of a registration on the website (authorized by its token).
    'event-registration-payment' => [
        'path' => '/event/registration/{id}/checkouts/{checkout_id}/payment',
        'controller' => [RegistrationController::class, 'payment'],
        'permission' => ['event.registration'],
        'methods' => ['GET', 'POST'],
        'requirements' => [
            'id' => '\d+',
            'checkout_id' => '\d+',
        ]
    ],
    'event-registration-upload-file' => [
        'path' => '/event/registration/{id}/upload-file',
        'controller' => [RegistrationController::class, 'uploadFile'],
        'permission' => ['event.registration'],
        'methods' => 'POST'
    ],
    'event-registration-remove-file' => [
        'path' => '/event/registration/{id}/remove-file',
        'controller' => [RegistrationController::class, 'removeFile'],
        'permission' => ['event.registration'],
        'methods' => 'POST'
    ],
    'event-registration-download-file' => [
        'path' => '/event/registration/{id}/download-file',
        'controller' => [RegistrationController::class, 'downloadFile'],
        'permission' => ['event.registration'],
        'methods' => 'POST'
    ],
];