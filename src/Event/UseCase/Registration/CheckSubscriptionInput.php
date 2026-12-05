<?php

namespace App\Event\UseCase\Registration;

final class CheckSubscriptionInput
{
    public function __construct(
        public readonly ?string $firstname = null,
        public readonly ?string $lastname = null,
        public readonly ?string $birthdate = null,
    ) {
    }
}
