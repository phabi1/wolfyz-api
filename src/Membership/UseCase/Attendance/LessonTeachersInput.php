<?php

namespace App\Membership\UseCase\Attendance;

final class LessonTeachersInput
{
    public function __construct(
        public readonly int $campaignId,
        public readonly int $lessonId,
        /**
         * The new teachers (they replace the current ones), null to read them
         *
         * As sent by the client ({user_id, name, email}), checked by the use case
         *
         * @var array<int, array<string, mixed>>|null
         */
        public readonly ?array $teachers = null,
    ) {
    }
}
