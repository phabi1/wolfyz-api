<?php

namespace App\Membership\UseCase;

final class WheelProgressOutput
{
    /**
     * @param array<array{
     *     member_id: int,
     *     firstname: string,
     *     lastname: string,
     *     assignments: array<array{id: int, wheel_id: int, assigned_at: ?int}>
     * }> $items
     */
    public function __construct(
        public readonly array $items,
    ) {
    }
}
