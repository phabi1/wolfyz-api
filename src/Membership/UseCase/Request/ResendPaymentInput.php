<?php

namespace App\Membership\UseCase\Request;

final class ResendPaymentInput
{
    /**
     * @param string|null $userId Who resent it, kept in the request history
     */
    public function __construct(
        public readonly int $requestId,
        public readonly ?string $userId = null,
    ) {
    }
}
