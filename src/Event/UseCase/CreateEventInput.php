<?php

namespace App\Event\UseCase;

final class CreateEventInput
{
    /**
     * @param mixed $eventType Normalized by EventType::normalize().
     * @param mixed $paymentMethods Normalized by PaymentMethods::normalize(), null for none.
     * @param array<mixed> $participantFields
     * @param list<array{title: string, session_start: mixed, session_end: mixed}> $sessions
     * @param list<array{title: string, amount: mixed, participant_fields?: array<mixed>}> $tickets
     */
    public function __construct(
        public readonly string $title = 'Untitled Event',
        public readonly mixed $eventType = null,
        public readonly ?string $slug = null,
        public readonly int|string|null $eventStart = null,
        public readonly int|string|null $eventEnd = null,
        public readonly int|string|null $registrationStart = null,
        public readonly int|string|null $registrationEnd = null,
        public readonly ?int $participantMax = null,
        public readonly mixed $paymentMethods = null,
        public readonly array $participantFields = [],
        public readonly array $sessions = [],
        public readonly array $tickets = [],
    ) {
    }
}
