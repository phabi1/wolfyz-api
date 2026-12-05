<?php

namespace App\Billing\UseCase;

final class CreatePaymentInput
{
    /**
     * @param string $paymentMethod Payment strategy: helloasso, multiplehelloasso, bank_transfer, check
     * @param int $amount In cents
     * @param array{first_name: mixed, last_name: mixed, email: mixed} $payer
     * @param array<string, mixed> $metadata
     * @param array<int, array{amount: int|float, date: int|false}> $items Installments (multiplehelloasso)
     * @param string $reference Shown on the check / bank transfer instructions page
     */
    public function __construct(
        public readonly string $paymentMethod,
        public readonly int $amount,
        public readonly string $name,
        public readonly array $payer,
        public readonly ?string $returnUrl = null,
        public readonly array $metadata = [],
        public readonly array $items = [],
        public readonly string $reference = '',
        public readonly string $currency = 'EUR',
        public readonly ?string $backUrl = null,
        public readonly ?string $errorUrl = null,
    ) {
    }
}
