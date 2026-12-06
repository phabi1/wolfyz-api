<?php

namespace App\Membership\UseCase\Request;

final class CountRequestStatusOutput
{
    public function __construct(
        public readonly int $pending,
        public readonly int $approved,
        public readonly int $rejected,
        public readonly int $cancelled,
        public readonly int $paid,
    ) {
    }
}
