<?php

namespace App\Membership\UseCase;

final class PrintPeriodInput
{
    public function __construct(
        public readonly int $periodId,
    ) {
    }
}
