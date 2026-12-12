<?php

namespace App\Membership\UseCase\Attendance;

use App\Core\UseCase\UseCaseInterface;

/**
 * The teachers of a lesson
 *
 * @implements UseCaseInterface<LessonTeachersInput, LessonTeachersOutput>
 */
final class GetLessonTeachersUseCase implements UseCaseInterface
{
    public function __construct(private readonly LessonRoster $roster)
    {
    }

    public function execute(object $input)
    {
        $lesson = $this->roster->lesson($input->campaignId, $input->lessonId);
        return new LessonTeachersOutput($this->roster->teachers((int) $lesson->id));
    }
}
