<?php

namespace App\Membership\UseCase\Attendance;

final class ListOccurrencesOutput
{
    public function __construct(
        /** @var array<int, array{id: int, lesson_id: int, date: int, comment: ?string, present_nb: int, recorded_nb: int}> */
        public readonly array $items,
    ) {
    }
}
