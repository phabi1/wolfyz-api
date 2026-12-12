<?php

declare(strict_types=1);

namespace App\Test\Membership\UseCase\Attendance;

use App\Membership\UseCase\Attendance\AttendanceActor;
use App\Membership\UseCase\Attendance\AttendanceException;
use App\Membership\UseCase\Attendance\GetLessonAttendanceUseCase;
use App\Membership\UseCase\Attendance\LessonRoster;
use App\Membership\UseCase\Attendance\SaveLessonAttendanceInput;
use App\Membership\UseCase\Attendance\SaveLessonAttendanceUseCase;

final class SaveLessonAttendanceUseCaseTest extends AttendanceTestCase
{
    private function save(array $attendances, ?string $comment = null, string $date = '2026-12-02', ?AttendanceActor $actor = null): array
    {
        $roster = new LessonRoster($this->entityManager);
        $useCase = new SaveLessonAttendanceUseCase($this->entityManager, $roster, new GetLessonAttendanceUseCase($roster));
        $actor ??= new AttendanceActor('coach-1', ['membership.attendance.edit']);
        return $useCase->execute(new SaveLessonAttendanceInput(3, 7, $date, $comment, $attendances, $actor))->toArray();
    }

    public function testOnlyTheTeachersAndTheManagersTakeTheAttendance(): void
    {
        $this->repositories['lesson_occurrence']->method('insert')
            ->willReturnCallback(fn () => $this->occurrence = $this->occurrence(40));
        $this->repositories['attendance']->method('insert')
            ->willReturnCallback(fn (array $data) => $this->attendance(1, $data['member_id'], $data['present']));

        // The manager of the campaign, without being a teacher
        $sheet = $this->save([1 => true], null, '2026-12-02', new AttendanceActor('manager', ['membership.campaign.edit']));
        $this->assertTrue($sheet['can_edit']);

        $refused = [
            'another coach' => new AttendanceActor('coach-2', ['membership.attendance.edit']),
            'the teacher without the permission' => new AttendanceActor('coach-1', ['membership.attendance.view']),
            'a client of the website' => new AttendanceActor(null, ['membership.attendance.edit']),
        ];
        foreach ($refused as $who => $actor) {
            try {
                $this->save([1 => true], null, '2026-12-02', $actor);
                $this->fail("Accepted for {$who}");
            } catch (AttendanceException $e) {
                $this->assertSame(AttendanceException::NOT_TEACHER, $e->errorCode, $who);
            }
        }
    }

    public function testARefusedAttendanceChangesNothing(): void
    {
        $this->db->expects($this->never())->method('beginTransaction');
        $this->repositories['lesson_occurrence']->expects($this->never())->method('insert');

        $this->expectExceptionObject(new AttendanceException(AttendanceException::NOT_TEACHER, 'Only the teachers of the lesson 7 take its attendance.'));
        $this->save([1 => true], null, '2026-12-02', new AttendanceActor('coach-2', ['membership.attendance.edit']));
    }

    public function testTheFirstAttendanceCreatesTheOccurrence(): void
    {
        $this->repositories['lesson_occurrence']->expects($this->once())
            ->method('insert')
            ->with([
                'campaign_id' => 3,
                'lesson_id' => 7,
                'date' => mktime(0, 0, 0, 12, 2, 2026),
                'comment' => 'Gymnase B',
            ])
            ->willReturnCallback(fn () => $this->occurrence = $this->occurrence(40, 'Gymnase B'));

        $inserted = [];
        $this->repositories['attendance']->expects($this->exactly(2))
            ->method('insert')
            ->willReturnCallback(function (array $data) use (&$inserted) {
                $inserted[] = $data;
                $attendance = $this->attendance(count($inserted), $data['member_id'], $data['present']);
                $this->attendances[] = $attendance;
                return $attendance;
            });
        $this->db->expects($this->once())->method('commit');

        $sheet = $this->save([1 => true, 2 => false], '  Gymnase B ');

        $this->assertSame([
            ['occurrence_id' => 40, 'member_id' => 1, 'present' => true],
            ['occurrence_id' => 40, 'member_id' => 2, 'present' => false],
        ], $inserted);
        $this->assertSame(40, $sheet['occurrence']['id']);
        $this->assertSame([true, false], array_column($sheet['members'], 'present'));
    }

    public function testAnExistingOccurrenceIsReusedAndOnlyTheChangesAreSaved(): void
    {
        $this->occurrence = $this->occurrence(40);
        $this->attendances = [$this->attendance(11, 1, true), $this->attendance(12, 2, true)];

        $this->repositories['lesson_occurrence']->expects($this->never())->method('insert');
        $this->repositories['lesson_occurrence']->expects($this->never())->method('update');
        $this->repositories['attendance']->expects($this->never())->method('insert');
        $this->repositories['attendance']->expects($this->once())
            ->method('update')
            ->with(12, ['present' => false])
            ->willReturn($this->attendance(12, 2, false));

        $this->save([1 => true, 2 => false]);
    }

    public function testAMemberNotEnrolledIsRefused(): void
    {
        $this->repositories['lesson_occurrence']->expects($this->never())->method('insert');
        $this->db->expects($this->never())->method('beginTransaction');

        $this->expectExceptionObject(new AttendanceException(AttendanceException::MEMBER_NOT_ENROLLED, 'Member 5 is not enrolled in the lesson 7.'));
        $this->save([1 => true, 5 => true]);
    }

    public function testADateOutOfTheCampaignIsRefused(): void
    {
        $this->repositories['lesson_occurrence']->expects($this->never())->method('insert');

        $this->expectExceptionObject(new AttendanceException(AttendanceException::DATE_OUT_OF_CAMPAIGN, 'The date 2026-08-31 is not in the campaign.'));
        $this->save([1 => true], null, '2026-08-31');
    }

    public function testTheTransactionIsRolledBackOnError(): void
    {
        $this->repositories['lesson_occurrence']->method('insert')->willThrowException(new \RuntimeException('db down'));
        $this->db->expects($this->once())->method('rollback');
        $this->db->expects($this->never())->method('commit');

        $this->expectExceptionMessage('db down');
        $this->save([1 => true]);
    }
}
