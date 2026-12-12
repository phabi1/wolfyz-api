<?php

namespace App\Membership\UseCase\Attendance;

/**
 * The attendance sheet of a lesson at a date
 */
final class LessonAttendanceOutput
{
    /**
     * @param array<string, mixed> $lesson
     * @param array{id: int, comment: ?string}|null $occurrence
     * @param array<int, array<string, mixed>> $members
     * @param array<int, array{user_id: string, name: ?string}> $teachers
     */
    public function __construct(
        public readonly array $lesson,
        /** Y-m-d */
        public readonly string $date,
        /** null until the attendance is taken at this date */
        public readonly ?array $occurrence,
        public readonly array $members,
        public readonly array $teachers = [],
        /** The caller may take the attendance (teacher of the lesson, or manager) */
        public readonly bool $canEdit = false,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'lesson' => $this->lesson,
            'date' => $this->date,
            'occurrence' => $this->occurrence,
            'members' => $this->members,
            'teachers' => $this->teachers,
            'can_edit' => $this->canEdit,
        ];
    }
}
