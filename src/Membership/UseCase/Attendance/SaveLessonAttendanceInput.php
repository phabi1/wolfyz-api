<?php

namespace App\Membership\UseCase\Attendance;

final class SaveLessonAttendanceInput
{
    public function __construct(
        public readonly int $campaignId,
        public readonly int $lessonId,
        /** Y-m-d */
        public readonly string $date,
        public readonly ?string $comment,
        /** @var array<int, bool> presence by member id */
        public readonly array $attendances,
        /** null: read only (no user) */
        public readonly ?AttendanceActor $actor = null,
    ) {
    }
}
