<?php

namespace App\Membership\UseCase\Attendance;

final class GetLessonAttendanceInput
{
    public function __construct(
        public readonly int $campaignId,
        public readonly int $lessonId,
        /** Y-m-d */
        public readonly string $date,
    ) {
    }
}
