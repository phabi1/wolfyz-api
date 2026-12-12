<?php

declare(strict_types=1);

namespace App\Test\Membership\UseCase;

use App\Core\Db\Db;
use App\Membership\UseCase\GetLessonsCompletudeInput;
use App\Membership\UseCase\GetLessonsCompletudeUseCase;
use PHPUnit\Framework\TestCase;

final class GetLessonsCompletudeUseCaseTest extends TestCase
{
    public function testParticipantsOfEachLessonMondayFirst(): void
    {
        $handler = new class () {
            public string $prefix = '';

            /** @return list<object> */
            public function fetchAll(string $sql): array
            {
                return [
                    (object) ['id' => '3', 'day' => '0', 'lesson_start' => '2026-01-01 10:00:00', 'lesson_end' => '2026-01-01 11:00:00', 'participant_max' => '12', 'participant_nb' => '5'],
                    (object) ['id' => '2', 'day' => '1', 'lesson_start' => '2026-01-01 19:00:00', 'lesson_end' => '2026-01-01 20:00:00', 'participant_max' => '10', 'participant_nb' => '10'],
                    (object) ['id' => '1', 'day' => '1', 'lesson_start' => '2026-01-01 18:00:00', 'lesson_end' => '2026-01-01 19:00:00', 'participant_max' => null, 'participant_nb' => '0'],
                ];
            }

            public function escape(string $value): string
            {
                return '"' . $value . '"';
            }
        };

        $output = (new GetLessonsCompletudeUseCase(new Db($handler)))->execute(new GetLessonsCompletudeInput(campaignId: 4));

        self::assertSame([1, 2, 3], array_column($output->lessons, 'id'));
        self::assertSame([
            'id' => 2,
            'day' => 1,
            'lesson_start' => strtotime('2026-01-01 19:00:00'),
            'lesson_end' => strtotime('2026-01-01 20:00:00'),
            'participant_max' => 10,
            'participant_nb' => 10,
        ], $output->lessons[1]);
        self::assertSame(0, $output->lessons[0]['participant_max']);
    }
}
