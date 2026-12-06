<?php

namespace App\Membership\UseCase\Request;

final class GetRegistrationOutput
{
    /**
     * @param array<mixed> $lessons Lessons of the campaign, with their completude
     * @param mixed $request Data of the request being edited (only with a request id)
     * @param mixed $discount Discount of the request being edited (only with a request id)
     */
    public function __construct(
        public readonly mixed $registrationStart,
        public readonly mixed $registrationEnd,
        public readonly array $lessons,
        public readonly bool $hasRequest = false,
        public readonly mixed $request = null,
        public readonly mixed $discount = null,
    ) {
    }
}
