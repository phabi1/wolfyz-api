<?php

declare(strict_types=1);

namespace App\Test\Membership\UseCase\Attendance;

use App\Membership\UseCase\Attendance\AttendanceException;
use App\Membership\UseCase\Attendance\GetLessonTeachersUseCase;
use App\Membership\UseCase\Attendance\LessonRoster;
use App\Membership\UseCase\Attendance\LessonTeachersInput;
use App\Membership\UseCase\Attendance\SetLessonTeachersUseCase;

final class SetLessonTeachersUseCaseTest extends AttendanceTestCase
{
    private function set(array $teachers, int $lessonId = 7): array
    {
        $useCase = new SetLessonTeachersUseCase($this->entityManager, new LessonRoster($this->entityManager));
        return $useCase->execute(new LessonTeachersInput(3, $lessonId, $teachers))->items;
    }

    public function testTheTeachersAreReplaced(): void
    {
        $this->teachers[] = (object) ['id' => 61, 'lesson_id' => 7, 'user_id' => 'coach-2', 'name' => 'Dominique Ancien', 'email' => null];

        $this->repositories['lesson_teacher']->expects($this->once())->method('delete')
            ->with(61)
            ->willReturnCallback(function () {
                $this->teachers = array_values(array_filter($this->teachers, fn ($teacher) => $teacher->id !== 61));
                return true;
            });
        $this->repositories['lesson_teacher']->expects($this->once())->method('update')
            ->with(60, ['name' => 'Camille Coach-Martin', 'email' => 'camille@example.com'])
            ->willReturnCallback(function (int $id, array $data) {
                $this->teachers[0] = (object) (['id' => 60, 'lesson_id' => 7, 'user_id' => 'coach-1'] + $data);
                return $this->teachers[0];
            });
        $this->repositories['lesson_teacher']->expects($this->once())->method('insert')
            ->with(['lesson_id' => 7, 'user_id' => '42', 'name' => 'Alex Nouveau', 'email' => null])
            ->willReturnCallback(function (array $data) {
                return $this->teachers[] = (object) (['id' => 62] + $data);
            });
        $this->db->expects($this->once())->method('commit');

        $items = $this->set([
            ['user_id' => 'coach-1', 'name' => ' Camille Coach-Martin ', 'email' => 'camille@example.com'],
            ['user_id' => '42', 'name' => 'Alex Nouveau', 'email' => ''],
        ]);

        $this->assertSame(['42', 'coach-1'], array_column($items, 'user_id'));
        $this->assertSame(['Alex Nouveau', 'Camille Coach-Martin'], array_column($items, 'name'));
    }

    public function testNoChangeWritesNothing(): void
    {
        foreach (['insert', 'update', 'delete'] as $method) {
            $this->repositories['lesson_teacher']->expects($this->never())->method($method);
        }

        $this->set([['user_id' => 'coach-1', 'name' => 'Camille Coach', 'email' => 'camille@example.com']]);
    }

    public function testATeacherNeedsAnAccount(): void
    {
        $this->db->expects($this->never())->method('beginTransaction');

        $this->expectExceptionObject(new AttendanceException(AttendanceException::INVALID_TEACHER, 'Each teacher needs a user_id (64 characters at most).'));
        $this->set([['user_id' => ' ', 'name' => 'Sans compte']]);
    }

    public function testTheLessonMustBelongToTheCampaign(): void
    {
        $this->expectExceptionObject(new AttendanceException(AttendanceException::LESSON_NOT_FOUND, 'Lesson 8 not found.'));
        $this->set([], 8);
    }

    public function testTheTeachersAreRead(): void
    {
        $useCase = new GetLessonTeachersUseCase(new LessonRoster($this->entityManager));

        $this->assertSame(
            [['user_id' => 'coach-1', 'name' => 'Camille Coach', 'email' => 'camille@example.com']],
            $useCase->execute(new LessonTeachersInput(3, 7))->items,
        );
    }
}
