<?php

namespace App\Event\UseCase;

final class CreateSessionForEventInput
{
    /**
     * @param array<string, mixed> $data Fields of the session.
     */
    public function __construct(
        public readonly int $eventId,
        public readonly array $data,
    ) {
    }
}
