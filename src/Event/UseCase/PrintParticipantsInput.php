<?php

namespace App\Event\UseCase;

final class PrintParticipantsInput
{
    public function __construct(
        public readonly int $eventId,
    ) {
    }
}
