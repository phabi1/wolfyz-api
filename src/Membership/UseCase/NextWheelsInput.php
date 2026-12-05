<?php

namespace App\Membership\UseCase;

final class NextWheelsInput
{
    public function __construct(
        public readonly int $campaignId,
    ) {
    }
}
