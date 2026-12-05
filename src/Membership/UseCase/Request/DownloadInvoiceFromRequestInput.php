<?php

namespace App\Membership\UseCase\Request;

final class DownloadInvoiceFromRequestInput
{
    public function __construct(
        public readonly int $campaignId,
        public readonly int $requestId,
        public readonly string $token,
    ) {
    }
}
