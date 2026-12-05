<?php

namespace App\Membership\UseCase\Request;

final class GetRegistrationInput
{
    /**
     * @param int $requestId 0 for a new registration; with a token, loads that request
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly int $requestId = 0,
        public readonly ?string $token = null,
    ) {
    }
}
