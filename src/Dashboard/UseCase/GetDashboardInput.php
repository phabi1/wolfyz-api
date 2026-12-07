<?php

namespace App\Dashboard\UseCase;

final class GetDashboardInput
{
    /** @param string[] $permissions of the user */
    public function __construct(
        public readonly string $name,
        public readonly string $userId,
        public readonly array $permissions,
    ) {
    }
}
