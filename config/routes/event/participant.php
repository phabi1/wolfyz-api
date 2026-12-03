<?php
return array_merge(
    [
        // Before the REST routes: "import" is not an id.
        'event-participant-import' => [
            'path' => '/event/events/{event_id}/participants/import',
            'methods' => ['POST'],
            'controller' => [\App\Event\Controller\ParticipantController::class, 'import'],
            'permission' => ['event.edit'],
            'requirements' => [
                'event_id' => '[0-9]+',
            ],
        ],
    ],
    \App\Core\Rest\Routes::create(
        'event-participant',
        '/event/events/{event_id}/participants',
        \App\Event\Controller\ParticipantController::class,
        [
            'permission' => [
                'view' => ['event.view'],
                'edit' => ['event.edit'],
            ],
        ]
    )
);
