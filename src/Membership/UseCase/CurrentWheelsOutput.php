<?php

namespace App\Membership\UseCase;

final class CurrentWheelsOutput
{
    /**
     * @param array<array{wheel_id: int, wheel_title: string, count: int}> $items
     */
    public function __construct(
        public readonly array $items,
    ) {
    }
}
