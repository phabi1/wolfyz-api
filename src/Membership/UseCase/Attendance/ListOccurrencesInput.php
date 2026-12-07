<?php

namespace App\Membership\UseCase\Attendance;

final class ListOccurrencesInput
{
    public function __construct(
        public readonly int $campaignId,
        /** The history of one lesson */
        public readonly int $lessonId,
    ) {
    }
}
