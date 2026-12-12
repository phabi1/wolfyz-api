<?php

namespace App\Membership\UseCase\Attendance;

use App\Core\Entity\EntityManager;
use App\Core\Entity\Exception\DuplicateEntityException;
use App\Core\UseCase\UseCaseInterface;

/**
 * Takes the attendance of a lesson at a date: creates the occurrence the
 * first time, then records the presence of each given member. The date may
 * differ from the day of the lesson (make-up lesson), but must be in the
 * campaign. Only the teachers of the lesson and the managers of the campaign
 * take it (see AttendanceActor).
 *
 * @implements UseCaseInterface<SaveLessonAttendanceInput, LessonAttendanceOutput>
 */
final class SaveLessonAttendanceUseCase implements UseCaseInterface
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly LessonRoster $roster,
        private readonly GetLessonAttendanceUseCase $getLessonAttendance,
    ) {
    }

    public function execute(object $input)
    {
        $lesson = $this->roster->lesson($input->campaignId, $input->lessonId);
        $teacherIds = array_column($this->roster->teachers((int) $lesson->id), 'user_id');
        if ($input->actor === null || !$input->actor->canTake($teacherIds)) {
            throw new AttendanceException(
                AttendanceException::NOT_TEACHER,
                "Only the teachers of the lesson {$lesson->id} take its attendance."
            );
        }
        $date = $this->roster->date($input->campaignId, $input->date);

        $occurrence = $this->roster->occurrence($lesson->id, $date);
        $attendances = $this->roster->attendances($occurrence);

        // Members enrolled, or already recorded (since unenrolled)
        $allowed = array_merge($this->roster->enrolledMemberIds($lesson->id), array_keys($attendances));
        foreach (array_keys($input->attendances) as $memberId) {
            if (!in_array((int) $memberId, $allowed, true)) {
                throw new AttendanceException(
                    AttendanceException::MEMBER_NOT_ENROLLED,
                    "Member {$memberId} is not enrolled in the lesson {$lesson->id}."
                );
            }
        }

        $comment = trim((string) $input->comment);
        $comment = $comment === '' ? null : mb_substr($comment, 0, 255);

        $db = $this->entityManager->getDb();
        $db->beginTransaction();
        try {
            $occurrence = $this->saveOccurrence($occurrence, $lesson, $date, $comment);
            $attendanceRepository = $this->entityManager->getRepository('wolf-memberships.attendance');
            foreach ($input->attendances as $memberId => $present) {
                $existing = $attendances[(int) $memberId] ?? null;
                if ($existing === null) {
                    $attendanceRepository->insert([
                        'occurrence_id' => (int) $occurrence->id,
                        'member_id' => (int) $memberId,
                        'present' => (bool) $present,
                    ]);
                } elseif ((bool) $existing->present !== (bool) $present) {
                    $attendanceRepository->update($existing->id, ['present' => (bool) $present]);
                }
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }

        return $this->getLessonAttendance->execute(new GetLessonAttendanceInput(
            campaignId: $input->campaignId,
            lessonId: $input->lessonId,
            date: $input->date,
            actor: $input->actor,
        ));
    }

    private function saveOccurrence(?\stdClass $occurrence, \stdClass $lesson, int $date, ?string $comment): \stdClass
    {
        $repository = $this->entityManager->getRepository('wolf-memberships.lesson_occurrence');
        if ($occurrence !== null) {
            if ($occurrence->comment !== $comment) {
                $occurrence = $repository->update($occurrence->id, ['comment' => $comment]);
            }
            return $occurrence;
        }

        try {
            return $repository->insert([
                'campaign_id' => (int) $lesson->campaign_id,
                'lesson_id' => (int) $lesson->id,
                'date' => $date,
                'comment' => $comment,
            ]);
        } catch (DuplicateEntityException $e) {
            // Created meanwhile by another coach
            $occurrence = $this->roster->occurrence((int) $lesson->id, $date);
            if ($occurrence === null) {
                throw $e;
            }
            return $occurrence;
        }
    }
}
