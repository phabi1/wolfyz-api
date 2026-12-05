<?php

namespace App\Event\UseCase;

final class GetAmountForEventInput
{
    public function __construct(
        public readonly int $eventId,
    ) {
    }
}
