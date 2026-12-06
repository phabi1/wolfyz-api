<?php

namespace App\Membership\UseCase;

final class GetLessonsCompletudeOutput
{
    /**
     * @param list<array{id: int, title: string, max_participants: int, total: int, completude: float|int}> $lessons
     */
    public function __construct(
        public readonly array $lessons,
    ) {
    }
}
