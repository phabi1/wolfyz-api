<?php

namespace App\Membership\UseCase;

final class WheelProgressInput
{
    public function __construct(
        public readonly int $campaignId,
    ) {
    }
}
