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
    'wolf-memberships.request.notifications' => [
        'class' => \App\Membership\Request\RequestNotifications::class,
        'arguments' => ['@notification.client'],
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
                'name' => 'dashboard.source',
                'value' => 'lessons-completude'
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
                'name' => 'dashboard.source',
                'value' => 'get-periods-for-print'
            ]
        ]
    ],
    'wolf-memberships.dashboard.source.total_requests' => [
        'class' => \App\Membership\Dashboard\Source\CampaignCount::class,
        'arguments' => ['@entity.manager', 'wolf-memberships.request', ['status']],
        'tags' => [['name' => 'dashboard.source', 'value' => 'total-requests']],
    ],
    'wolf-memberships.dashboard.source.total_subscriptions' => [
        'class' => \App\Membership\Dashboard\Source\CampaignCount::class,
        'arguments' => ['@entity.manager', 'wolf-memberships.subscription'],
        'tags' => [['name' => 'dashboard.source', 'value' => 'total-subscriptions']],
    ],
    'wolf-memberships.dashboard.source.total_lessons' => [
        'class' => \App\Membership\Dashboard\Source\CampaignCount::class,
        'arguments' => ['@entity.manager', 'wolf-memberships.lesson'],
        'tags' => [['name' => 'dashboard.source', 'value' => 'total-lessons']],
    ],
    'wolf-memberships.dashboard.source.total_periods' => [
        'class' => \App\Membership\Dashboard\Source\CampaignCount::class,
        'arguments' => ['@entity.manager', 'wolf-memberships.period'],
        'tags' => [['name' => 'dashboard.source', 'value' => 'total-periods']],
    ],
    'wolf-memberships.dashboard.source.subscriptions_by_gender' => [
        'class' => \App\Membership\Dashboard\Source\SubscriptionsByGender::class,
        'arguments' => ['@entity.manager'],
        'tags' => [['name' => 'dashboard.source', 'value' => 'subscriptions-by-gender']],
    ],
    'wolf-memberships.dashboard.source.subscriptions_by_age' => [
        'class' => \App\Membership\Dashboard\Source\SubscriptionsByAge::class,
        'arguments' => ['@entity.manager'],
        'tags' => [['name' => 'dashboard.source', 'value' => 'subscriptions-by-age']],
    ],
    'wolf-memberships.dashboard.source.latest_requests' => [
        'class' => \App\Membership\Dashboard\Source\LatestRequests::class,
        'arguments' => ['@entity.manager'],
        'tags' => [['name' => 'dashboard.source', 'value' => 'latest-requests']],
    ],
    'wolf-memberships.dashboard.presets' => [
        'class' => \App\Membership\Dashboard\MembershipPresets::class,
        'tags' => [['name' => 'dashboard.presets']],
    ],
    'wolf-memberships.use-case.get_lessons_completude' => [
        'class' => \App\Membership\UseCase\GetLessonsCompletudeUseCase::class,
        'arguments' => [
            '@db',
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
            '@wolf-memberships.request.mails',
            '@wolf-memberships.request.notifications'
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
            '@wolf-memberships.request.mails',
            '@wolf-memberships.request.notifications'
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
    'wolf-memberships.use-case.set_pass_sport_status' => [
        'class' => \App\Membership\UseCase\Request\SetPassSportStatusUseCase::class,
        'arguments' => [
            '@entity.manager',
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.set_pass_sport_status'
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
            '@wolf-memberships.request.mails',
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
            '@wolf-memberships.helper.member'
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
            '@mailer',
            '@parameters'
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
    'wolf-memberships.use-case.wheel_progress' => [
        'class' => \App\Membership\UseCase\WheelProgressUseCase::class,
        'arguments' => [
            '@db'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.wheel_progress'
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
    'wolf-memberships.attendance.lesson_roster' => [
        'class' => \App\Membership\UseCase\Attendance\LessonRoster::class,
        'arguments' => [
            '@entity.manager'
        ]
    ],
    'wolf-memberships.use-case.get_lesson_attendance' => [
        'class' => \App\Membership\UseCase\Attendance\GetLessonAttendanceUseCase::class,
        'arguments' => [
            '@wolf-memberships.attendance.lesson_roster'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.get_lesson_attendance'
            ]
        ]
    ],
    'wolf-memberships.use-case.save_lesson_attendance' => [
        'class' => \App\Membership\UseCase\Attendance\SaveLessonAttendanceUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@wolf-memberships.attendance.lesson_roster',
            '@wolf-memberships.use-case.get_lesson_attendance'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.save_lesson_attendance'
            ]
        ]
    ],
    'wolf-memberships.use-case.get_lesson_teachers' => [
        'class' => \App\Membership\UseCase\Attendance\GetLessonTeachersUseCase::class,
        'arguments' => [
            '@wolf-memberships.attendance.lesson_roster'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.get_lesson_teachers'
            ]
        ]
    ],
    'wolf-memberships.use-case.set_lesson_teachers' => [
        'class' => \App\Membership\UseCase\Attendance\SetLessonTeachersUseCase::class,
        'arguments' => [
            '@entity.manager',
            '@wolf-memberships.attendance.lesson_roster'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.set_lesson_teachers'
            ]
        ]
    ],
    'wolf-memberships.use-case.list_occurrences' => [
        'class' => \App\Membership\UseCase\Attendance\ListOccurrencesUseCase::class,
        'arguments' => [
            '@db'
        ],
        'tags' => [
            [
                'name' => 'use-case',
                'value' => 'wolf-memberships.list_occurrences'
            ]
        ]
    ],
    'wolf-memberships.request_processed_notifications_listener' => [
        'class' => \App\Membership\Listener\RequestProcessedNotificationsListener::class,
        'arguments' => ['@wolf-memberships.request.notifications'],
        'tags' => [
            [
                'name' => 'event.listener',
                'event' => \App\Membership\Event\RequestStatusChangedEvent::EVENT,
                'method' => 'onStatusChanged'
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