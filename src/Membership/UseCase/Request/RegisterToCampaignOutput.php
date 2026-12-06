<?php

namespace App\Membership\UseCase\Request;

final class RegisterToCampaignOutput
{
    public function __construct(
        public readonly int $requestId,
    ) {
    }
}
