<?php

namespace App\Membership\UseCase\Request;

final class RegisterToCampaignInput
{
    /**
     * @param array{firstname?: string|null, lastname?: string|null, email?: string|null, phone?: string|null} $contact
     * @param array<string, mixed> $data Form data of the request (contact, participants...)
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly array $contact,
        public readonly array $data = [],
        public readonly int $discountAmount = 0,
    ) {
    }
}
