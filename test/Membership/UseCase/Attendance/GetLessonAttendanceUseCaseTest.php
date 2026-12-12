<?php

declare(strict_types=1);

namespace App\Test\Membership\UseCase\Attendance;

use App\Membership\UseCase\Attendance\AttendanceActor;
use App\Membership\UseCase\Attendance\AttendanceException;
use App\Membership\UseCase\Attendance\GetLessonAttendanceInput;
use App\Membership\UseCase\Attendance\GetLessonAttendanceUseCase;
use App\Membership\UseCase\Attendance\LessonRoster;

final class GetLessonAttendanceUseCaseTest extends AttendanceTestCase
{
    private function get(string $date, int $lessonId = 7, int $campaignId = 3, ?AttendanceActor $actor = null): array
    {
        $useCase = new GetLessonAttendanceUseCase(new LessonRoster($this->entityManager));
        return $useCase->execute(new GetLessonAttendanceInput($campaignId, $lessonId, $date, $actor))->toArray();
    }

    public function testTheTeachersAreGivenWithoutTheirEmail(): void
    {
        $this->teachers[] = (object) ['id' => 61, 'lesson_id' => 7, 'user_id' => 'coach-0', 'name' => 'Andréa Bloc', 'email' => null];

        $sheet = $this->get('2026-12-02');

        $this->assertSame([
            ['user_id' => 'coach-0', 'name' => 'Andréa Bloc'],
            ['user_id' => 'coach-1', 'name' => 'Camille Coach'],
        ], $sheet['teachers']);
    }

    public function testWhoMayTakeTheAttendance(): void
    {
        $cases = [
            'nobody' => [null, false],
            'the teacher' => [new AttendanceActor('coach-1', ['membership.attendance.edit']), true],
            'another coach' => [new AttendanceActor('coach-2', ['membership.attendance.edit']), false],
            'the teacher who only reads' => [new AttendanceActor('coach-1', ['membership.attendance.view']), false],
            'a reader' => [new AttendanceActor('reader', ['membership.attendance.view']), false],
            'a manager' => [new AttendanceActor('manager', ['membership.campaign.edit']), true],
        ];
        foreach ($cases as $who => [$actor, $canEdit]) {
            $this->assertSame($canEdit, $this->get('2026-12-02', 7, 3, $actor)['can_edit'], $who);
        }
    }

    public function testTheMembersAreNotTakenBeforeTheFirstAttendance(): void
    {
        $sheet = $this->get('2026-12-02');

        $this->assertNull($sheet['occurrence']);
        $this->assertSame('2026-12-02', $sheet['date']);
        $this->assertSame(7, $sheet['lesson']['id']);
        $this->assertSame(['Martin', 'Petit'], array_column($sheet['members'], 'lastname'));
        $this->assertSame([null, null], array_column($sheet['members'], 'present'));
        $this->assertSame([true, true], array_column($sheet['members'], 'enrolled'));
    }

    public function testTheRecordedPresencesAreReturned(): void
    {
        $this->occurrence = $this->occurrence(40, 'Gymnase B');
        $this->attendances = [$this->attendance(1, 1, true)];

        $sheet = $this->get('2026-12-02');

        $this->assertSame(['id' => 40, 'comment' => 'Gymnase B'], $sheet['occurrence']);
        $this->assertSame([true, null], array_column($sheet['members'], 'present'));
    }

    public function testAMemberRecordedThenUnenrolledIsKept(): void
    {
        $this->occurrence = $this->occurrence(40);
        $this->attendances = [$this->attendance(1, 5, false)];

        $sheet = $this->get('2026-12-02');

        $this->assertSame(['Martin', 'Petit', 'Roux'], array_column($sheet['members'], 'lastname'));
        $this->assertSame([true, true, false], array_column($sheet['members'], 'enrolled'));
        $this->assertSame([null, null, false], array_column($sheet['members'], 'present'));
    }

    public function testTheLessonMustBelongToTheCampaign(): void
    {
        $this->expectExceptionObject(new AttendanceException(AttendanceException::LESSON_NOT_FOUND, 'Lesson 7 not found.'));
        $this->get('2026-12-02', 7, 4);
    }

    public function testTheDateMustBeValid(): void
    {
        $this->expectExceptionObject(new AttendanceException(AttendanceException::INVALID_DATE, 'Invalid date "2026-02-30", expected YYYY-MM-DD.'));
        $this->get('2026-02-30');
    }

    public function testTheDateMustBeInTheCampaign(): void
    {
        $this->expectExceptionObject(new AttendanceException(AttendanceException::DATE_OUT_OF_CAMPAIGN, 'The date 2027-07-01 is not in the campaign.'));
        $this->get('2027-07-01');
    }
}
