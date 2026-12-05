<?php

namespace App\Membership\UseCase\Request;

final class UpdateRequestInput
{
    /**
     * @param array{firstname?: string|null, lastname?: string|null, email?: string|null, phone?: string|null} $contact
     * @param array<string, mixed> $data Form data of the request (contact, participants...)
     * @param int|null $discountAmount Null keeps the current discount of the request
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly int $requestId,
        public readonly ?string $token,
        public readonly array $contact,
        public readonly array $data = [],
        public readonly ?int $discountAmount = null,
    ) {
    }
}
