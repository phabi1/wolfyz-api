<?php

return [
    'wolf-billing.repository.payment' => [
        'class' => \App\Billing\Entity\Repository\PaymentRepository::class,
        'tags' => [
            ['name' => 'entity.repository', 'value' => 'billing.payment']
        ]
    ],
    'wolf-billing.dashboard.presets' => [
        'class' => \App\Billing\Dashboard\BillingPresets::class,
        'tags' => [['name' => 'dashboard.presets']],
    ],
    'wolf-billing.dashboard.source.bank_amount' => [
        'class' => \App\Billing\Dashboard\Source\BankAmount::class,
        'arguments' => ['@use-case-bus'],
        'tags' => [['name' => 'dashboard.source', 'value' => 'bank-amount']],
    ],
    'wolf-billing.payment_manager' => [
        'class' => \App\Billing\Payment\PaymentManager::class
    ],
    'wolf-billing.payment.strategy.check' => [
        'class' => \App\Billing\Payment\Strategy\Check::class,
        'arguments' => ['@parameters'],
        'tags' => [
            ['name' => 'wolf_billing.payment.strategy', 'value' => 'check']
        ]
    ],
    'wolf-billing.payment.strategy.bank_transfer' => [
        'class' => \App\Billing\Payment\Strategy\BankTransfert::class,
        'arguments' => ['@parameters'],
        'tags' => [
            ['name' => 'wolf_billing.payment.strategy', 'value' => 'bank_transfer']
        ]
    ],
    'wolf-billing.use-case.create_payment' => [
        'class' => \App\Billing\UseCase\CreatePaymentUseCase::class,
        'arguments' => ['@wolf-billing.payment_manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-billing.create_payment']
        ],
        'shared' => false
    ],
    'wolf-billing.use-case.add_payment' => [
        'class' => \App\Billing\UseCase\AddPaymentUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-billing.add_payment']
        ],
        'shared' => false
    ],
    'wolf-billing.use-case.get_bank_amount' => [
        'class' => \App\Billing\UseCase\GetBankAmountUseCase::class,
        'arguments' => ['@entity.manager'],
        'tags' => [
            ['name' => 'use-case', 'value' => 'wolf-billing.get_bank_amount']
        ],
        'shared' => false
    ]
];