<?php

namespace App\Membership\UseCase\Request;

final class CalculateRegistrationTotalInput
{
    /**
     * @param array<int, array<string, mixed>|\stdClass> $participants Each with an optional birthdate
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly array $participants = [],
        public readonly int $discountAmount = 0,
    ) {
    }
}
