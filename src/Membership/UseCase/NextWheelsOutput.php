<?php

namespace App\Membership\UseCase;

final class NextWheelsOutput
{
    /**
     * @param array<array{member_id: int, firstname: string, lastname: string, wheel_id: int, wheel_title: string}> $items
     */
    public function __construct(
        public readonly array $items,
    ) {
    }
}
