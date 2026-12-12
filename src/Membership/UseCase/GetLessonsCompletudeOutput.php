<?php

namespace App\Membership\UseCase;

final class GetLessonsCompletudeOutput
{
    /**
     * @param list<array{id: int, day: int, lesson_start: int|null, lesson_end: int|null, participant_max: int, participant_nb: int}> $lessons
     */
    public function __construct(
        public readonly array $lessons,
    ) {
    }
}
