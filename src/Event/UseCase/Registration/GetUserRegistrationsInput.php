<?php

namespace App\Event\UseCase\Registration;

final class GetUserRegistrationsInput
{
    /**
     * @param string|null $email Verified email of the user: their registrations
     *   made without being signed in are included.
     */
    public function __construct(
        public readonly string $userId,
        public readonly ?string $email = null,
    ) {
    }
}
