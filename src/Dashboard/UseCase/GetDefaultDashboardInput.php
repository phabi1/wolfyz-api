<?php

namespace App\Dashboard\UseCase;

final class GetDefaultDashboardInput
{
    public function __construct(public readonly string $name)
    {
    }
}
