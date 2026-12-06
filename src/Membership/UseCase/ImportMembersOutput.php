<?php

namespace App\Membership\UseCase;

final class ImportMembersOutput
{
    public function __construct(
        public readonly int $created,
        public readonly int $updated,
        public readonly int $skipped,
    ) {
    }
}
