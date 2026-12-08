<?php

namespace App\Membership\UseCase\Request;

final class SetPassSportStatusOutput
{
    public function __construct(
        public readonly string $status,
    ) {
    }
}
