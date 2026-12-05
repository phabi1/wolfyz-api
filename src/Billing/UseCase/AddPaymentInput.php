<?php

namespace App\Billing\UseCase;

final class AddPaymentInput
{
    /**
     * @param int $amount In cents
     * @param int $payedAt Timestamp
     * @param array{firstname: ?string, lastname: ?string, email: ?string} $payer
     * @param array<string, mixed>|null $meta
     */
    public function __construct(
        public readonly int $amount,
        public readonly string $currency,
        public readonly string $paymentMethod,
        public readonly int $payedAt,
        public readonly string $externalId,
        public readonly array $payer = ['firstname' => null, 'lastname' => null, 'email' => null],
        public readonly string $type = 'credit',
        public readonly ?array $meta = null,
    ) {
    }
}
