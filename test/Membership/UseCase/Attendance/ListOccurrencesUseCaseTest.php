<?php

declare(strict_types=1);

namespace App\Test\Membership\UseCase\Attendance;

use App\Core\Db\Db;
use App\Membership\UseCase\Attendance\ListOccurrencesInput;
use App\Membership\UseCase\Attendance\ListOccurrencesUseCase;
use PHPUnit\Framework\TestCase;

final class ListOccurrencesUseCaseTest extends TestCase
{
    public function testTheHistoryOfALesson(): void
    {
        $db = $this->createMock(Db::class);
        $db->expects($this->once())
            ->method('rows')
            ->with($this->logicalAnd(
                $this->stringContains('o.campaign_id = 3'),
                $this->stringContains('o.lesson_id = 7')
            ))
            ->willReturn([
                (object) ['id' => '41', 'lesson_id' => '7', 'date' => '2026-12-09', 'comment' => null, 'present_nb' => '12', 'recorded_nb' => '14'],
                (object) ['id' => '40', 'lesson_id' => '7', 'date' => '2026-12-02', 'comment' => 'Gymnase B', 'present_nb' => '0', 'recorded_nb' => '0'],
            ]);

        $output = (new ListOccurrencesUseCase($db))->execute(new ListOccurrencesInput(3, 7));

        $this->assertSame([
            ['id' => 41, 'lesson_id' => 7, 'date' => mktime(0, 0, 0, 12, 9, 2026), 'comment' => null, 'present_nb' => 12, 'recorded_nb' => 14],
            ['id' => 40, 'lesson_id' => 7, 'date' => mktime(0, 0, 0, 12, 2, 2026), 'comment' => 'Gymnase B', 'present_nb' => 0, 'recorded_nb' => 0],
        ], $output->items);
    }
}
