<?php return [
    'wolf-events.controller.checkout' => [
        'class' => \App\Event\Controller\CheckoutController::class,
    ],
    'wolf-events.controller.event' => [
        'class' => \App\Event\Controller\EventController::class,
        'arguments' => [
            '@wolf-events.event.entity.service'
        ]
    ],
    'wolf-events.controller.participant' => [
        'class' => \App\Event\Controller\ParticipantController::class,
        'arguments' => [
            '@wolf-events.participant.entity.service'
        ]
    ],
    'wolf-events.controller.session' => [
        'class' => \App\Event\Controller\SessionController::class
    ],
    'wolf-events.controller.ticket' => [
        'class' => \App\Event\Controller\TicketController::class
    ],
    'wolf-events.controller.registration' => [
        'class' => \App\Event\Controller\RegistrationController::class
    ],
    'wolf-events.repository.event' => [
        'class' => \App\Event\Entity\Repository\EventRepository::class
    ],
    'wolf-events.repository.participant' => [
        'class' => \App\Event\Entity\Repository\ParticipantRepository::class
    ],
    'wolf-events.event.entity.service' => [
        'class' => \App\Event\Entity\Service\EventEntityService::class,
        'arguments' => ['@use-case-bus', '@entity.manager']
    ],
    'wolf-events.participant.entity.service' => [
        'class' => \App\Event\Entity\Service\ParticipantEntityService::class,
        'arguments' => ['@use-case-bus', '@entity.manager']
    ],
    'wolf-events.token.service' => [
        'class' => \App\Event\Token\TokenService::class,
    ],
    'wolf-events.use-case.get_event' => [
        'class' => \App\Event\UseCase\Registration\GetEventUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.get_event']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.create_event' => [
        'class' => \App\Event\UseCase\CreateEventUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.create_event']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.update_event' => [
        'class' => \App\Event\UseCase\UpdateEventUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.update_event']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.copy_event' => [
        'class' => \App\Event\UseCase\CopyEventUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.copy_event']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.create_session_for_event' => [
        'class' => \App\Event\UseCase\CreateSessionForEventUseCase::class,
        'arguments' => [
            '@entity.manager'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-events.create_session_for_event'
            ]
        ]
    ],
    'wolf-events.use-case.create_ticket_for_event' => [
        'class' => \App\Event\UseCase\CreateTicketForEventUseCase::class,
        'arguments' => [
            '@entity.manager'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-events.create_ticket_for_event'
            ]
        ]
    ],
    'wolf-events.use-case.check_subscription' => [
        'class' => \App\Event\UseCase\Registration\CheckSubscriptionUseCase::class,
        'arguments' => ['@use-case-bus'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.check_subscription']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.get_user_registrations' => [
        'class' => \App\Event\UseCase\Registration\GetUserRegistrationsUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.get_user_registrations']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.register_to_event' => [
        'class' => \App\Event\UseCase\Registration\RegisterToEventUseCase::class,
        'arguments' => ['@entity.manager', '@use-case-bus', '@helper.phone'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.register_to_event']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.start_checkout_payment' => [
        'class' => \App\Event\UseCase\Registration\StartCheckoutPaymentUseCase::class,
        'arguments' => ['@use-case-bus'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.start_checkout_payment']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.checkout_payment' => [
        'class' => \App\Event\UseCase\Registration\CheckoutPaymentUseCase::class,
        'arguments' => ['@entity.manager', '@use-case-bus'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.checkout_payment']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.paid_checkout' => [
        'class' => \App\Event\UseCase\PaidCheckoutUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.paid_checkout']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.get_checkout_result' => [
        'class' => \App\Event\UseCase\GetCheckoutResultUseCase::class,
        'arguments' => ['@entity.manager', '@wolf-events.token.service'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.get_checkout_result']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.print_participants' => [
        'class' => \App\Event\UseCase\PrintParticipantsUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.print_participants']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.import_participants' => [
        'class' => \App\Event\UseCase\ImportParticipantsUseCase::class,
        'arguments' => ['@entity.manager', '@helper.name', '@helper.phone'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.import_participants']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.create_participant' => [
        'class' => \App\Event\UseCase\CreateParticipantUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.create_participant']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.update_participant' => [
        'class' => \App\Event\UseCase\UpdateParticipantUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.update_participant']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.delete_participant' => [
        'class' => \App\Event\UseCase\DeleteParticipantUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.delete_participant']
        ],
        'shared' => false
    ],
    'wolf-events.use-case.get_amount_for_event' => [
        'class' => \App\Event\UseCase\GetAmountForEventUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-events.get_amount_for_event']
        ],
        'shared' => false
    ],
    'wolf-events.order_success_listener' => [
        'class' => \App\Event\Listener\OrderSuccessListener::class,
        'arguments' => ['@use-case-bus', '@helper'],
        'tags' => [
            [
                'name' => 'event.listener',
                'event' => \App\HelloAsso\Event\OrderSuccessEvent::EVENT,
                'method' => 'onOrderSuccess'
            ]
        ]
    ]
];