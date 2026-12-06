<?php

namespace App\Membership\UseCase\Subscription;

final class TakeLicenseOutput
{
    public function __construct(
        public readonly int $updated,
    ) {
    }
}
