<?php

namespace App\Dashboard\UseCase;

final class SaveDefaultDashboardInput
{
    /** @param mixed $widgets as sent by the client */
    public function __construct(
        public readonly string $name,
        public readonly mixed $widgets,
    ) {
    }
}
