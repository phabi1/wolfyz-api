<?php

namespace App\Membership\UseCase\Request;

final class SendInvoiceEmailFromRequestOutput
{
    public function __construct(
        public readonly int $requestId,
        public readonly string $email,
    ) {
    }
}
