<?php
return array_merge(
    [
        'event-event-copy' => [
            'path' => '/event/events/{id}/copy',
            'methods' => ['POST'],
            'controller' => [\App\Event\Controller\EventController::class, 'copy'],
            'permission' => ['event.edit'],
            'requirements' => [
                'id' => '[0-9]+',
            ],
        ],
        // Payment received outside of HelloAsso (check, bank transfer).
        'event-checkout-paid' => [
            'path' => '/event/events/{id}/checkouts/{checkout_id}/paid',
            'methods' => ['POST'],
            'controller' => [\App\Event\Controller\CheckoutController::class, 'paid'],
            'permission' => ['event.edit'],
            'requirements' => [
                'id' => '[0-9]+',
                'checkout_id' => '[0-9]+',
            ],
        ],
    ],
    \App\Core\Rest\Routes::create(
        'event-event',
        '/event/events',
        \App\Event\Controller\EventController::class,
        [
            'permission' => [
                'view' => ['event.view'],
                'edit' => ['event.edit'],
            ],
        ]
    )
);