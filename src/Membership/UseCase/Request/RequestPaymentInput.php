<?php

namespace App\Membership\UseCase\Request;

final class RequestPaymentInput
{
    /**
     * @param string|null $paymentMethod None: what the payment page shows; given: starts the payment
     * @param string|null $returnUrl Result page of the payment, required with a payment method
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly int $requestId,
        public readonly string $token = '',
        public readonly ?string $paymentMethod = null,
        public readonly ?string $returnUrl = null,
    ) {
    }
}
