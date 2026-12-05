<?php

namespace App\Event\UseCase;

final class PaidCheckoutInput
{
    /**
     * @param int|null $eventId When given (club app), the checkout must belong to this event.
     * @param int|null $payedAt Timestamp, now when null.
     * @param int|null $paymentId Billing payment that paid the checkout.
     */
    public function __construct(
        public readonly int $checkoutId,
        public readonly ?int $eventId = null,
        public readonly ?int $payedAt = null,
        public readonly ?int $paymentId = null,
    ) {
    }
}
