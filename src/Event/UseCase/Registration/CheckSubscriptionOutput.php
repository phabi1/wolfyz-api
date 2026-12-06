<?php

namespace App\Event\UseCase\Registration;

final class CheckSubscriptionOutput
{
    /**
     * @param list<string> $errors e.g. "member.required"
     */
    public function __construct(
        public readonly bool $valid,
        public readonly array $errors = [],
    ) {
    }
}
