<?php

namespace App\Event\UseCase;

final class DeleteParticipantInput
{
    public function __construct(
        public readonly int $id,
    ) {
    }
}
