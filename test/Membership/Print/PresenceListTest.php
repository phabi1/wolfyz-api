<?php

declare(strict_types=1);

namespace App\Test\Membership\Print;

use App\Membership\Print\PresenceList;
use PHPUnit\Framework\TestCase;

final class PresenceListTest extends TestCase
{
    private function lesson(int $day): object
    {
        return (object) [
            'id' => 7,
            'title' => 'Débutants',
            'day' => $day,
            'lesson_start' => mktime(18, 0, 0, 1, 1, 2026),
            'lesson_end' => mktime(19, 0, 0, 1, 1, 2026),
        ];
    }

    private function presenceList(): PresenceList
    {
        // December 2026: Wednesdays 2, 9, 16, 23, 30 and Sundays 6, 13, 20, 27
        return (new PresenceList())->setPeriod((object) [
            'title' => 'Décembre',
            'start_date' => mktime(0, 0, 0, 12, 1, 2026),
            'end_date' => mktime(0, 0, 0, 12, 31, 2026),
        ]);
    }

    private function call(PresenceList $list, string $method, mixed ...$args): mixed
    {
        return (new \ReflectionMethod($list, $method))->invoke($list, ...$args);
    }

    public function testOneColumnPerLessonDayOfThePeriod(): void
    {
        $list = $this->presenceList();

        $wednesdays = array_column($this->call($list, 'buildHeaders', $this->lesson(3)), 'date');
        $this->assertSame(['2026-12-02', '2026-12-09', '2026-12-16', '2026-12-23', '2026-12-30'], array_values(array_filter($wednesdays)));

        // Sunday is 0 in the club, 7 in older data
        foreach ([0, 7] as $sunday) {
            $sundays = array_column($this->call($list, 'buildHeaders', $this->lesson($sunday)), 'date');
            $this->assertSame(['2026-12-06', '2026-12-13', '2026-12-20', '2026-12-27'], array_values(array_filter($sundays)));
        }
    }

    public function testTheRecordedPresencesFillTheDayColumns(): void
    {
        $list = $this->presenceList();
        $headers = $this->call($list, 'buildHeaders', $this->lesson(3));
        $members = [
            (object) ['id' => 1, 'firstname' => 'Alice', 'lastname' => 'Martin', 'birthdate' => null, 'phone' => ''],
            (object) ['id' => 2, 'firstname' => 'Bruno', 'lastname' => 'Petit', 'birthdate' => null, 'phone' => ''],
        ];

        $rows = $this->call($list, 'transformMembersToRows', $members, $headers, [
            1 => ['2026-12-02' => true, '2026-12-09' => false],
        ]);

        $dayCells = fn (array $row) => array_map(
            fn ($cell) => $cell['symbols'] ?? null,
            array_values(array_filter($row, fn ($cell, $index) => isset($headers[$index]['date']), ARRAY_FILTER_USE_BOTH))
        );
        // ZapfDingbats: '4' = check mark, '8' = cross
        $this->assertSame([['4'], ['8'], null, null, null], $dayCells($rows[0]));
        $this->assertSame([null, null, null, null, null], $dayCells($rows[1]));
    }

    public function testRendersAPdf(): void
    {
        $list = $this->presenceList()
            ->setLessons([$this->lesson(3)])
            ->setMembers([7 => [(object) ['id' => 1, 'firstname' => 'Alice', 'lastname' => 'Martin', 'birthdate' => null, 'phone' => '']]])
            ->setAttendances([7 => [1 => ['2026-12-02' => true]]]);

        $this->assertStringStartsWith('%PDF', $list->render());
    }
}
