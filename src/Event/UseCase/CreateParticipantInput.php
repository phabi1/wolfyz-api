<?php

namespace App\Event\UseCase;

final class CreateParticipantInput
{
    /**
     * @param array<mixed> $fields Values keyed by participant field id.
     */
    public function __construct(
        public readonly int $eventId,
        public readonly int $ticketId,
        public readonly string $firstname,
        public readonly string $lastname,
        public readonly ?int $checkoutId = null,
        public readonly array $fields = [],
    ) {
    }
}
