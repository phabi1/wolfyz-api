<?php

namespace App\Membership\UseCase;

final class CurrentWheelsInput
{
    public function __construct(
        public readonly int $campaignId,
    ) {
    }
}
