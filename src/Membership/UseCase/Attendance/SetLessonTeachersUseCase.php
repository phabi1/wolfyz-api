<?php

namespace App\Membership\UseCase\Attendance;

use App\Core\Entity\EntityManager;
use App\Core\UseCase\UseCaseInterface;

/**
 * Replaces the teachers of a lesson: accounts of the auth server, picked by
 * the managers of the campaign among the coaches. Their name and email are
 * kept as given, to show them without asking the auth server.
 *
 * @implements UseCaseInterface<LessonTeachersInput, LessonTeachersOutput>
 */
final class SetLessonTeachersUseCase implements UseCaseInterface
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly LessonRoster $roster,
    ) {
    }

    public function execute(object $input)
    {
        $lesson = $this->roster->lesson($input->campaignId, $input->lessonId);

        $teachers = [];
        foreach ($input->teachers ?? [] as $teacher) {
            $userId = trim((string) ($teacher['user_id'] ?? ''));
            if ($userId === '' || strlen($userId) > 64) {
                throw new AttendanceException(AttendanceException::INVALID_TEACHER, 'Each teacher needs a user_id (64 characters at most).');
            }
            $teachers[$userId] = [
                'name' => self::text($teacher['name'] ?? null),
                'email' => self::text($teacher['email'] ?? null),
            ];
        }

        $repository = $this->entityManager->getRepository('wolf-memberships.lesson_teacher');
        $current = [];
        foreach ($repository->find(['lesson_id' => ['eq' => (int) $lesson->id]]) as $teacher) {
            $current[(string) $teacher->user_id] = $teacher;
        }

        $db = $this->entityManager->getDb();
        $db->beginTransaction();
        try {
            foreach ($current as $userId => $teacher) {
                if (!isset($teachers[$userId])) {
                    $repository->delete($teacher->id);
                }
            }
            foreach ($teachers as $userId => $data) {
                $existing = $current[$userId] ?? null;
                if ($existing === null) {
                    $repository->insert(['lesson_id' => (int) $lesson->id, 'user_id' => (string) $userId] + $data);
                } elseif ($existing->name !== $data['name'] || $existing->email !== $data['email']) {
                    $repository->update($existing->id, $data);
                }
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }

        return new LessonTeachersOutput($this->roster->teachers((int) $lesson->id));
    }

    private static function text(mixed $value): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';
        return $value === '' ? null : mb_substr($value, 0, 255);
    }
}
