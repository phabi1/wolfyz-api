<?php

namespace App\Event\UseCase\Registration;

final class StartCheckoutPaymentInput
{
    /**
     * @param array<string, mixed>|null $method Payment method of the event, null
     *   for events without methods ($paymentType, or HelloAsso).
     */
    public function __construct(
        public readonly \stdClass $checkout,
        public readonly \stdClass $event,
        public readonly ?array $method = null,
        public readonly ?string $paymentType = null,
    ) {
    }
}
