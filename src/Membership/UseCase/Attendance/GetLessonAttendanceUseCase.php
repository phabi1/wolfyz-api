<?php

namespace App\Membership\UseCase\Attendance;

use App\Core\UseCase\UseCaseInterface;

/**
 * The attendance sheet of a lesson at a date: the members enrolled in the
 * lesson with their presence (null when not taken yet). Members recorded at
 * this date but no longer enrolled are kept, so the history stays complete.
 * Also gives the teachers of the lesson and whether the caller may take the
 * attendance.
 *
 * @implements UseCaseInterface<GetLessonAttendanceInput, LessonAttendanceOutput>
 */
final class GetLessonAttendanceUseCase implements UseCaseInterface
{
    public function __construct(private readonly LessonRoster $roster)
    {
    }

    public function execute(object $input)
    {
        $lesson = $this->roster->lesson($input->campaignId, $input->lessonId);
        $date = $this->roster->date($input->campaignId, $input->date);

        $occurrence = $this->roster->occurrence($lesson->id, $date);
        $attendances = $this->roster->attendances($occurrence);
        $enrolled = $this->roster->enrolledMemberIds($lesson->id);
        $teachers = $this->roster->teachers((int) $lesson->id);

        $members = array_map(function ($member) use ($attendances, $enrolled) {
            $attendance = $attendances[(int) $member->id] ?? null;
            return [
                'member_id' => (int) $member->id,
                'firstname' => $member->firstname,
                'lastname' => $member->lastname,
                'avatar_url' => $member->avatar_url ?? null,
                'birthdate' => $member->birthdate ?? null,
                'enrolled' => in_array((int) $member->id, $enrolled, true),
                'present' => $attendance === null ? null : (bool) $attendance->present,
            ];
        }, $this->roster->members(array_unique(array_merge($enrolled, array_keys($attendances)))));

        return new LessonAttendanceOutput(
            lesson: self::lessonToArray($lesson),
            date: $input->date,
            occurrence: $occurrence === null ? null : [
                'id' => (int) $occurrence->id,
                'comment' => $occurrence->comment,
            ],
            members: $members,
            teachers: array_map(fn ($teacher) => [
                'user_id' => $teacher['user_id'],
                'name' => $teacher['name'],
            ], $teachers),
            canEdit: $input->actor?->canTake(array_column($teachers, 'user_id')) ?? false,
        );
    }

    /** @return array{id: int, title: string, day: int, lesson_start: ?int, lesson_end: ?int} */
    public static function lessonToArray(\stdClass $lesson): array
    {
        return [
            'id' => (int) $lesson->id,
            'title' => $lesson->title,
            'day' => (int) $lesson->day,
            'lesson_start' => $lesson->lesson_start,
            'lesson_end' => $lesson->lesson_end,
        ];
    }
}
