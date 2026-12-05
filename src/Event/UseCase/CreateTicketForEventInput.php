<?php

namespace App\Event\UseCase;

final class CreateTicketForEventInput
{
    /**
     * @param array<string, mixed> $data Fields of the ticket.
     */
    public function __construct(
        public readonly int $eventId,
        public readonly array $data,
    ) {
    }
}
