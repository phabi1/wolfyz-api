<?php

namespace App\Membership\UseCase\Request;

final class MarkAsRejectedRequestInput
{
    /**
     * @param string|null $userId Who made the change, kept in the request history
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly int $requestId,
        public readonly ?string $userId = null,
        public readonly string $reason = '',
    ) {
    }
}
