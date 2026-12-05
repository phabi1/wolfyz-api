<?php

namespace App\Membership\UseCase\Request;

final class ConvertRequestToSubscriptionsInput
{
    public function __construct(
        public readonly int $campaignId,
        public readonly int $requestId,
    ) {
    }
}
