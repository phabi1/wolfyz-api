<?php

namespace App\Membership\UseCase\Member;

final class ExistsMemberOutput
{
    /**
     * @param array<mixed> $suggestions
     */
    public function __construct(
        public readonly bool $exists,
        public readonly ?int $id,
        public readonly ?\stdClass $member,
        public readonly array $suggestions,
    ) {
    }
}
