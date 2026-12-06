<?php

namespace App\Membership\UseCase\Request;

final class ConvertRequestToSubscriptionsOutput
{
    public function __construct(
        public readonly int $created,
        public readonly int $skipped,
    ) {
    }
}
