<?php

namespace App\Membership\UseCase\Member;

final class ExistsMemberInput
{
    /**
     * @param string|null $birthdate Y-m-d
     * @param bool $suggestions Also look for close members when none matches exactly.
     */
    public function __construct(
        public readonly ?string $lastname,
        public readonly ?string $firstname,
        public readonly ?string $birthdate,
        public readonly bool $suggestions = false,
    ) {
    }
}
