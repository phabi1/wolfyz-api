<?php

namespace App\Membership\UseCase\Request;

final class SendInvoiceEmailFromRequestInput
{
    public function __construct(
        public readonly int $campaignId,
        public readonly int $requestId,
    ) {
    }
}
