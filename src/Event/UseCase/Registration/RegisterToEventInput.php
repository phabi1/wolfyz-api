<?php

namespace App\Event\UseCase\Registration;

final class RegisterToEventInput
{
    /**
     * @param array{firstname: string, lastname: string, email: string, phone?: string|null} $contact
     * @param list<array{firstname: string, lastname: string, ticket_id?: int|null, fields?: array<mixed>}> $participants
     * @param string|null $userId Account of the person registering, when signed in.
     * @param string|null $paymentMethod Id of a payment method of the event.
     * @param string|null $paymentType Billing strategy for events without payment methods.
     */
    public function __construct(
        public readonly int $eventId,
        public readonly array $contact,
        public readonly array $participants,
        public readonly ?string $userId = null,
        public readonly ?string $paymentMethod = null,
        public readonly ?string $paymentType = null,
    ) {
    }
}
