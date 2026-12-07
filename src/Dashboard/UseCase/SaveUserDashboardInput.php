<?php

namespace App\Dashboard\UseCase;

final class SaveUserDashboardInput
{
    /**
     * @param string[] $permissions of the user
     * @param mixed $widgets as sent by the client
     */
    public function __construct(
        public readonly string $name,
        public readonly string $userId,
        public readonly array $permissions,
        public readonly mixed $widgets,
    ) {
    }
}
