<?php

namespace App\Event\UseCase\Registration;

final class GetEventInput
{
    public function __construct(
        public readonly int $id,
    ) {
    }
}
