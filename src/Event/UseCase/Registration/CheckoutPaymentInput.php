<?php

namespace App\Event\UseCase\Registration;

final class CheckoutPaymentInput
{
    /**
     * @param bool $startPayment False: what the payment page shows; true:
     *   starts the payment with $paymentMethod.
     * @param string|null $paymentMethod Id of a payment method of the event.
     */
    public function __construct(
        public readonly int $eventId,
        public readonly int $checkoutId,
        public readonly string $token = '',
        public readonly bool $startPayment = false,
        public readonly ?string $paymentMethod = null,
    ) {
    }
}
