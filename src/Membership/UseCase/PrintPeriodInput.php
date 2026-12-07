<?php

namespace App\Membership\UseCase;

final class PrintPeriodInput
{
    public function __construct(
        public readonly int $periodId,
        /** Only this lesson, instead of every lesson of the campaign */
        public readonly ?int $lessonId = null,
    ) {
    }
}
