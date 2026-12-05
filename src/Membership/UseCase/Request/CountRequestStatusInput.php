<?php

namespace App\Membership\UseCase\Request;

final class CountRequestStatusInput
{
    public function __construct(
        public readonly int $campaignId,
    ) {
    }
}
