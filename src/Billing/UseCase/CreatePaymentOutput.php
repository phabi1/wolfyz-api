<?php

namespace App\Billing\UseCase;

final class CreatePaymentOutput
{
    public function __construct(
        public readonly string $redirectUrl,
    ) {
    }
}
