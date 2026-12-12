<?php

namespace App\Membership\UseCase\Attendance;

use App\Core\Entity\EntityManager;

/**
 * Shared by the attendance use cases: the lesson of the campaign, the date of
 * an occurrence and the members enrolled in the lesson.
 */
final class LessonRoster
{
    public function __construct(private readonly EntityManager $entityManager)
    {
    }

    /** The lesson, if it belongs to the campaign */
    public function lesson(int $campaignId, int $lessonId): \stdClass
    {
        $lesson = $this->entityManager->getRepository('wolf-memberships.lesson')->findById($lessonId);
        if ($lesson === null || (int) $lesson->campaign_id !== $campaignId) {
            throw new AttendanceException(AttendanceException::LESSON_NOT_FOUND, "Lesson {$lessonId} not found.");
        }
        return $lesson;
    }

    /**
     * A "Y-m-d" date of the campaign, as a timestamp at midnight (the format
     * of the date fields of the entities)
     */
    public function date(int $campaignId, string $date): int
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new AttendanceException(AttendanceException::INVALID_DATE, "Invalid date \"{$date}\", expected YYYY-MM-DD.");
        }
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        $timestamp = mktime(0, 0, 0, $month, $day, $year);

        $campaign = $this->entityManager->getRepository('wolf-memberships.campaign')->findById($campaignId);
        if (
            $campaign === null
            || ($campaign->start_date && $timestamp < $campaign->start_date)
            || ($campaign->end_date && $timestamp > $campaign->end_date)
        ) {
            throw new AttendanceException(AttendanceException::DATE_OUT_OF_CAMPAIGN, "The date {$date} is not in the campaign.");
        }

        return $timestamp;
    }

    /** The occurrence of the lesson at the date, null until the attendance is taken */
    public function occurrence(int $lessonId, int $date): ?\stdClass
    {
        return $this->entityManager->getRepository('wolf-memberships.lesson_occurrence')->findOne([
            'lesson_id' => ['eq' => $lessonId],
            'date' => ['eq' => date('Y-m-d', $date)],
        ]);
    }

    /**
     * The attendances of an occurrence
     *
     * @return array<int, \stdClass> by member id
     */
    public function attendances(?\stdClass $occurrence): array
    {
        if ($occurrence === null) {
            return [];
        }
        $attendances = [];
        foreach ($this->entityManager->getRepository('wolf-memberships.attendance')->find([
            'occurrence_id' => ['eq' => $occurrence->id],
        ]) as $attendance) {
            $attendances[(int) $attendance->member_id] = $attendance;
        }
        return $attendances;
    }

    /**
     * Teachers of the lesson, sorted by name
     *
     * @return array<int, array{user_id: string, name: ?string, email: ?string}>
     */
    public function teachers(int $lessonId): array
    {
        $teachers = array_map(fn ($teacher) => [
            'user_id' => (string) $teacher->user_id,
            'name' => $teacher->name,
            'email' => $teacher->email,
        ], $this->entityManager->getRepository('wolf-memberships.lesson_teacher')->find([
            'lesson_id' => ['eq' => $lessonId],
        ]));
        usort($teachers, fn ($a, $b) => strcasecmp((string) $a['name'], (string) $b['name']) ?: strcmp($a['user_id'], $b['user_id']));
        return $teachers;
    }

    /**
     * Ids of the members enrolled in the lesson
     *
     * @return int[]
     */
    public function enrolledMemberIds(int $lessonId): array
    {
        $sessions = $this->entityManager->getRepository('wolf-memberships.session')->find([
            'lesson_id' => ['eq' => $lessonId],
        ]);
        return array_values(array_unique(array_map(fn ($session) => (int) $session->member_id, $sessions)));
    }

    /**
     * Members by id, sorted by name
     *
     * @param int[] $memberIds
     * @return \stdClass[]
     */
    public function members(array $memberIds): array
    {
        if (empty($memberIds)) {
            return [];
        }
        $members = $this->entityManager->getRepository('wolf-memberships.member')->find([
            'id' => ['in' => array_values($memberIds)],
        ]);
        usort($members, fn ($a, $b) => strcasecmp(
            $a->lastname . ' ' . $a->firstname,
            $b->lastname . ' ' . $b->firstname
        ));
        return $members;
    }
}
