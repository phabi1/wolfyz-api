<?php

namespace App\Membership\Controller;

use App\Core\Mvc\Controller\ApiController;
use App\Core\Security\Identity;
use App\Membership\UseCase\Attendance\AttendanceActor;
use App\Membership\UseCase\Attendance\AttendanceException;
use App\Membership\UseCase\Attendance\GetLessonAttendanceInput;
use App\Membership\UseCase\Attendance\LessonAttendanceOutput;
use App\Membership\UseCase\Attendance\LessonTeachersInput;
use App\Membership\UseCase\Attendance\LessonTeachersOutput;
use App\Membership\UseCase\Attendance\ListOccurrencesInput;
use App\Membership\UseCase\Attendance\ListOccurrencesOutput;
use App\Membership\UseCase\Attendance\SaveLessonAttendanceInput;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Attendance register of the lessons, taken by the teachers of each lesson
 */
class AttendanceController extends ApiController
{
    /** @return array<string, mixed>|JsonResponse */
    public function getAction(Request $request): array|JsonResponse
    {
        return $this->handle(function () use ($request) {
            /** @var LessonAttendanceOutput $output */
            $output = $this->useCaseBus('wolf-memberships.get_lesson_attendance', new GetLessonAttendanceInput(
                campaignId: (int) $request->attributes->get('campaign_id'),
                lessonId: (int) $request->attributes->get('lesson_id'),
                date: (string) $request->query->get('date', date('Y-m-d')),
                actor: self::actor($request),
            ));
            return $output->toArray();
        });
    }

    /** @return array<string, mixed>|JsonResponse */
    public function saveAction(Request $request): array|JsonResponse
    {
        $body = $request->getPayload()->all();

        $attendances = [];
        foreach ((array) ($body['attendances'] ?? []) as $attendance) {
            if (!is_array($attendance) || !isset($attendance['member_id']) || !array_key_exists('present', $attendance)) {
                return new JsonResponse(['errors' => ['attendances' => 'Each attendance needs a member_id and present.']], 400);
            }
            $attendances[(int) $attendance['member_id']] = (bool) $attendance['present'];
        }

        return $this->handle(function () use ($request, $body, $attendances) {
            /** @var LessonAttendanceOutput $output */
            $output = $this->useCaseBus('wolf-memberships.save_lesson_attendance', new SaveLessonAttendanceInput(
                campaignId: (int) $request->attributes->get('campaign_id'),
                lessonId: (int) $request->attributes->get('lesson_id'),
                date: (string) ($body['date'] ?? ''),
                comment: isset($body['comment']) ? (string) $body['comment'] : null,
                attendances: $attendances,
                actor: self::actor($request),
            ));
            return $output->toArray();
        });
    }

    /** @return array<string, mixed>|JsonResponse */
    public function occurrencesAction(Request $request): array|JsonResponse
    {
        return $this->handle(function () use ($request) {
            /** @var ListOccurrencesOutput $output */
            $output = $this->useCaseBus('wolf-memberships.list_occurrences', new ListOccurrencesInput(
                campaignId: (int) $request->attributes->get('campaign_id'),
                lessonId: (int) $request->attributes->get('lesson_id'),
            ));
            return ['items' => $output->items, 'total' => count($output->items)];
        });
    }

    /** @return array<string, mixed>|JsonResponse */
    public function teachersAction(Request $request): array|JsonResponse
    {
        return $this->handle(function () use ($request) {
            /** @var LessonTeachersOutput $output */
            $output = $this->useCaseBus('wolf-memberships.get_lesson_teachers', new LessonTeachersInput(
                campaignId: (int) $request->attributes->get('campaign_id'),
                lessonId: (int) $request->attributes->get('lesson_id'),
            ));
            return ['items' => $output->items, 'total' => count($output->items)];
        });
    }

    /** @return array<string, mixed>|JsonResponse */
    public function saveTeachersAction(Request $request): array|JsonResponse
    {
        $teachers = $request->getPayload()->all()['teachers'] ?? null;
        if (!is_array($teachers) || array_filter($teachers, fn ($teacher) => !is_array($teacher)) !== []) {
            return new JsonResponse(['errors' => ['teachers' => 'A list of teachers ({user_id, name, email}) is expected.']], 400);
        }

        return $this->handle(function () use ($request, $teachers) {
            /** @var LessonTeachersOutput $output */
            $output = $this->useCaseBus('wolf-memberships.set_lesson_teachers', new LessonTeachersInput(
                campaignId: (int) $request->attributes->get('campaign_id'),
                lessonId: (int) $request->attributes->get('lesson_id'),
                teachers: array_values($teachers),
            ));
            return ['items' => $output->items, 'total' => count($output->items)];
        });
    }

    /** The caller, to know whether they may take the attendance */
    private static function actor(Request $request): AttendanceActor
    {
        $identity = $request->attributes->get('_identity');
        if (!$identity instanceof Identity) {
            return new AttendanceActor(null, []);
        }
        return new AttendanceActor(
            $identity->isUser() ? (string) $identity->getId() : null,
            $identity->getPermissions(),
        );
    }

    /**
     * @param callable(): array<string, mixed> $callback
     * @return array<string, mixed>|JsonResponse
     */
    private function handle(callable $callback): array|JsonResponse
    {
        try {
            return $callback();
        } catch (AttendanceException $e) {
            $status = match ($e->errorCode) {
                AttendanceException::LESSON_NOT_FOUND => 404,
                AttendanceException::NOT_TEACHER => 403,
                default => 400,
            };
            return new JsonResponse(['error' => $e->errorCode, 'message' => $e->getMessage()], $status);
        }
    }
}
