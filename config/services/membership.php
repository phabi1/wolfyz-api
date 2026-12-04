<?php
return [
    'wolf-memberships.entity.repository.member' => [
        'class' => \App\Membership\Entity\Repository\MemberEntityRepository::class,
        'arguments' => [
            '@helper.string',
            '@wolf-memberships.helper.member'
        ],
        'tags' => [
            [
                'name' => 'entity.repository',
                'value' => 'wolf-memberships.member'
            ]
        ]
    ],
    'wolf-memberships.entity.repository.request' => [
        'class' => \App\Membership\Entity\Repository\RequestEntityRepository::class,
        'tags' => [
            [
                'name' => 'entity.repository',
                'value' => 'wolf-memberships.request'
            ]
        ]
    ],
    'wolf-memberships.entity.repository.subscription' => [
        'class' => \App\Membership\Entity\Repository\SubscriptionEntityRepository::class,
        'arguments' => [
            '@entity.manager'
        ],
        'tags' => [
            [
                'name' => 'entity.repository',
                'value' => 'wolf-memberships.subscription'
            ]
        ]
    ],
    'wolf-memberships.controller.dashboard' => [
        'class' => \App\Membership\Controller\DashboardController::class,
        'arguments' => [
            '@wolf-memberships.dashboard.source_bus'
        ]
    ],
    'wolf-memberships.controller.campaign' => [
        'class' => \App\Membership\Controller\CampaignController::class
    ],
    'wolf-memberships.controller.member' => [
        'class' => \App\Membership\Controller\MemberController::class,
        'arguments' => [
            '@use-case-bus',
            '@wolf-memberships.entity.service.member'
        ]
    ],
    'wolf-memberships.controller.subscription' => [
        'class' => \App\Membership\Controller\SubscriptionController::class,
        'arguments' => [
            '@use-case-bus'
        ]
    ],
    'wolf-memberships.controller.discipline' => [
        'class' => \App\Membership\Controller\DisciplineController::class
    ],
    'wolf-memberships.controller.subscription_discipline' => [
        'class' => \App\Membership\Controller\SubscriptionDisciplineController::class
    ],
    'wolf-memberships.controller.session' => [
        'class' => \App\Membership\Controller\SessionController::class
    ],
    'wolf-memberships.controller.lesson' => [
        'class' => \App\Membership\Controller\LessonController::class,
        'arguments' => [
            '@use-case-bus'
        ]
    ],
    'wolf-memberships.controller.period' => [
        'class' => \App\Membership\Controller\PeriodController::class,
        'arguments' => [
            '@use-case-bus'
        ]
    ],
    'wolf-memberships.controller.registration' => [
        'class' => \App\Membership\Controller\RegistrationController::class,
        'arguments' => [
            '@use-case-bus'
        ]
    ],
    'wolf-memberships.controller.contact' => [
        'class' => \App\Membership\Controller\ContactController::class
    ],
    'wolf-memberships.controller.wheel' => [
        'class' => \App\Membership\Controller\WheelController::class
    ],
    'wolf-memberships.controller.wheel_assignment' => [
        'class' => \App\Membership\Controller\WheelAssignmentController::class
    ],
    'wolf-memberships.controller.request' => [
        'class' => \App\Membership\Controller\RequestController::class
    ],
    'wolf-memberships.controller.file' => [
        'class' => \App\Membership\Controller\FileController::class
    ],
    'wolf-memberships.dashboard.source_bus' => [
        'class' => \App\Membership\Dashboard\SourceBus::class
    ],
    'wolf-memberships.helper.member' => [
        'class' => \App\Membership\Helper\MemberHelper::class,
        'arguments' => [
            '@helper.string'
        ]
    ],
    'wolf-memberships.entity.service.subscription' => [
        'class' => \App\Membership\Entity\Service\SubscriptionEntityService::class,
        'arguments' => [
            '@entity.manager',
        ]
    ],
    'wolf-memberships.request.mails' => [
        'class' => \App\Membership\Request\RequestMails::class,
        'arguments' => [
            '@mailer',
            '@parameters'
        ]
    ],
    'wolf-memberships.request.invoice' => [
        'class' => \App\Membership\Request\Invoice::class,
        'arguments' => [
            '!base_url'
        ]
    ],
    'wolf-memberships.dashboard.source.lessons_completude' => [
        'class' => \App\Membership\Dashboard\Source\LessonsCompletude::class,
        'arguments' => [
            '@use-case-bus'
        ],
        'tags' => [
            [
                'name' => 'wolf-memberships.dashboard.source',
                'value' => 'lessons_completude'
            ]
        ]
    ],
    'wolf-memberships.dashboard.source.get_periods_for_print' => [
        'class' => \App\Membership\Dashboard\Source\GetPeriodsForPrint::class,
        'arguments' => [
            '@entity.manager'
        ],
        'tags' => [
            [
                'name' => 'wolf-memberships.dashboard.source',
                'value' => 'get_periods_for_print'
            ]
        ]
    ],
    'wolf-memberships.use-case.get_lessons_completude' => [
        'class' => \App\Membership\UseCase\GetLessonsCompletudeUseCase::class,
        'arguments' => [
            '@db',
            '@helper.date'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.get_lessons_completude'
            ]
        ]
    ],
    'wolf-memberships.use-case.import_members' => [
        'class' => \App\Membership\UseCase\ImportMembersUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@wolf-memberships.helper.member'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.import_members'
            ]
        ]
    ],
    'wolf-memberships.use-case.import_subscriptions' => [
        'class' => \App\Membership\UseCase\ImportSubscriptionsUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@wolf-memberships.helper.member',
            '@helper'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.import_subscriptions'
            ]
        ]
    ],
    'wolf-memberships.use-case.export_subscriptions' => [
        'class' => \App\Membership\UseCase\Subscription\ExportSubscriptionsUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@helper',
            '@translator'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.export_subscriptions'
            ]
        ]
    ],
    'wolf-memberships.use-case.take_license' => [
        'class' => \App\Membership\UseCase\Subscription\TakeLicenseUseCase::class,
        'arguments' => [
            '@entity.manager',
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.take_license'
            ]
        ]
    ],
    'wolf-memberships.use-case.sync_subscriptions' => [
        'class' => \App\Membership\UseCase\SyncSubscriptionsUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@wolf-memberships.helper.member',
            '@helper'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.sync_subscriptions'
            ]
        ]
    ],
    'wolf-memberships.use-case.print_period' => [
        'class' => \App\Membership\UseCase\PrintPeriodUseCase::class,
        'arguments' => [
            '@entity.manager'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.print_period'
            ]
        ]
    ],
    'wolf-memberships.use-case.exists_member' => [
        'class' => \App\Membership\UseCase\Member\ExistsMemberUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@wolf-memberships.helper.member'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.exists_member'
            ]
        ]
    ],
    'wolf-memberships.use-case.has_subscription' => [
        'class' => \App\Membership\UseCase\Subscription\HasSubscriptionUseCase::class,
        'arguments' => [
            '@entity.manager'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.has_subscription'
            ]
        ]
    ],
    'wolf-memberships.use-case.get_registration_for_campaign' => [
        'class' => \App\Membership\UseCase\Request\GetRegistrationUseCase::class,
        'arguments' => [
            '@entity.manager'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.get_registration_for_campaign'
            ]
        ]
    ],
    'wolf-memberships.use-case.register_to_campaign' => [
        'class' => \App\Membership\UseCase\Request\RegisterToCampaignUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@wolf-memberships.request.mails'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.register_to_campaign'
            ]
        ]
    ],
    'wolf-memberships.use-case.update_request' => [
        'class' => \App\Membership\UseCase\Request\UpdateRequestUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@wolf-memberships.request.mails'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.update_request'
            ]
        ]
    ],
    'wolf-memberships.use-case.calculate_registration_total' => [
        'class' => \App\Membership\UseCase\Request\CalculateRegistrationTotalUseCase::class,
        'arguments' => [
            '@entity.manager',
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.calculate_registration_total'
            ]
        ]
    ],
    'wolf-memberships.use-case.request_payment' => [
        'class' => \App\Membership\UseCase\Request\RequestPaymentUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@use-case-bus'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.request_payment'
            ]
        ]
    ],
    'wolf-memberships.use-case.pay' => [
        'class' => \App\Membership\UseCase\Request\PayUseCase::class,
        'arguments' => [
            '@use-case-bus'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.pay'
            ]
        ]
    ],
    'wolf-memberships.use-case.send_invoice_email_from_request' => [
        'class' => \App\Membership\UseCase\Request\SendInvoiceEmailFromRequestUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@use-case-bus',
            '@mailer',
            '@wolf-memberships.request.invoice'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.send_invoice_email_from_request'
            ]
        ]
    ],
    'wolf-memberships.use-case.download_invoice_from_request' => [
        'class' => \App\Membership\UseCase\Request\DownloadInvoiceFromRequestUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@use-case-bus',
            '@parameters'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.download_invoice_from_request'
            ]
        ]
    ],
    'wolf-memberships.use-case.mark_as_approved_request' => [
        'class' => \App\Membership\UseCase\Request\MarkAsApprovedRequestUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@mailer',
            '@parameters',
            '@event.dispatcher',
            '@use-case-bus'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.approve_request'
            ]
        ]
    ],
    'wolf-memberships.use-case.mark_as_rejected_request' => [
        'class' => \App\Membership\UseCase\Request\MarkAsRejectedRequestUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@mailer',
            '@parameters',
            '@event.dispatcher'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.reject_request'
            ]
        ]
    ],
    'wolf-memberships.use-case.mark_as_paid_request' => [
        'class' => \App\Membership\UseCase\Request\MarkAsPaidRequestUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@mailer',
            '@parameters',
            '@event.dispatcher',
            '@wolf-memberships.request.invoice'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.paid_request'
            ]
        ]
    ],
    'wolf-memberships.use-case.mark_as_cancelled_request' => [
        'class' => \App\Membership\UseCase\Request\MarkAsCancelledRequestUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@mailer',
            '@parameters',
            '@event.dispatcher'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.cancel_request'
            ]
        ]
    ],
    'wolf-memberships.use-case.get_history_of_request' => [
        'class' => \App\Membership\UseCase\Request\GetHistoryOfRequestUseCase::class,
        'arguments' => [
            '@entity.manager'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.get_history_of_request'
            ]
        ]
    ],
    'wolf-memberships.use-case.convert_request_to_subscriptions' => [
        'class' => \App\Membership\UseCase\Request\ConvertRequestToSubscriptionsUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@wolf-memberships.helper.member',
            '@helper.date'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.convert_request_to_subscriptions'
            ]
        ]
    ],
    'wolf-memberships.use-case.update_campaign_settings' => [
        'class' => \App\Membership\UseCase\UpdateCampaignSettingsUseCase::class,
        'arguments' => [
            '@entity.manager'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.update_campaign_settings'
            ]
        ]
    ],
    'wolf-memberships.use-case.get_current_campaign' => [
        'class' => \App\Membership\UseCase\Campaign\GetCurrentCampaignUseCase::class,
        'arguments' => [
            '@entity.manager'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.get_current_campaign'
            ]
        ]
    ],
    'wolf-memberships.use-case.get_user_requests' => [
        'class' => \App\Membership\UseCase\Request\GetUserRequestsUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@parameters'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.get_user_requests'
            ]
        ]
    ],
    'wolf-memberships.use-case.resend_payment' => [
        'class' => \App\Membership\UseCase\Request\ResendPaymentUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@mailer'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.resend_payment'
            ]
        ]
    ],
    'wolf-memberships.use-case.current_wheels' => [
        'class' => \App\Membership\UseCase\CurrentWheelsUseCase::class,
        'arguments' => [
            '@db'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.current_wheels'
            ]
        ]
    ],
    'wolf-memberships.use-case.next_wheels' => [
        'class' => \App\Membership\UseCase\NextWheelsUseCase::class,
        'arguments' => [
            '@db'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.next_wheels'
            ]
        ]
    ],
    'wolf-memberships.request_status_changed_listener' => [
        'class' => \App\Membership\Listener\RequestStatusChangedListener::class,
        'arguments' => ['@use-case-bus'],
        'tags' => [
            [
                'name' => 'event.listener',
                'event' => \App\Membership\Event\RequestStatusChangedEvent::EVENT,
                'method' => 'onStatusChanged'
            ]
        ]
    ],
    'wolf-memberships.request.use-case.count-request-status' => [
        'class' => \App\Membership\UseCase\Request\CountRequestStatusUseCase::class,
        'arguments' => [
            '@entity.manager'
        ],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-memberships.count-request-status']
        ]
    ]
];