<?php

namespace App\Membership\UseCase\Attendance;

final class LessonTeachersOutput
{
    public function __construct(
        /** @var array<int, array{user_id: string, name: ?string, email: ?string}> */
        public readonly array $items,
    ) {
    }
}
