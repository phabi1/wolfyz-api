<?php

namespace App\Membership\UseCase;

use App\Core\Db\Db;
use App\Core\UseCase\UseCaseInterface;

/**
 * Number of participants of each lesson of a campaign, by day (Monday first)
 * and start time.
 *
 * @implements UseCaseInterface<GetLessonsCompletudeInput, GetLessonsCompletudeOutput>
 */
final class GetLessonsCompletudeUseCase implements UseCaseInterface
{
    public function __construct(private readonly Db $db)
    {
    }

    public function execute(object $input)
    {
        $campaignId = $input->campaignId;
        if (!$campaignId) {
            throw new \InvalidArgumentException('Campaign ID is required for GetLessonsCompletudeUseCase');
        }

        $lessons = array_map(fn ($lesson) => [
            'id' => (int) $lesson->id,
            'day' => (int) $lesson->day,
            // Timestamps, like the lessons of the API
            'lesson_start' => $lesson->lesson_start ? (int) strtotime($lesson->lesson_start) : null,
            'lesson_end' => $lesson->lesson_end ? (int) strtotime($lesson->lesson_end) : null,
            'participant_max' => (int) $lesson->participant_max,
            'participant_nb' => (int) $lesson->participant_nb,
        ], $this->getLessons($campaignId));

        // Sunday (0) after Saturday
        usort($lessons, fn ($a, $b) => [($a['day'] ?: 7), $a['lesson_start']] <=> [($b['day'] ?: 7), $b['lesson_start']]);

        return new GetLessonsCompletudeOutput($lessons);
    }

    /** @return list<\stdClass> */
    private function getLessons(int $campaignId): array
    {
        $sql = $this->db->createQuery()
            ->select('l.id', 'id')
            ->select('l.day', 'day')
            ->select('l.lesson_start', 'lesson_start')
            ->select('l.lesson_end', 'lesson_end')
            ->select('l.participant_max', 'participant_max')
            ->select('COUNT(s.lesson_id)', 'participant_nb')
            ->from('wolf_memberships_lesson', 'l')
            ->leftJoin('wolf_memberships_session', 's', 's.lesson_id = l.id')
            ->where($this->db->expr()->eq('l.campaign_id', $campaignId))
            ->groupBy('l.id');

        return $this->db->rows($sql);
    }
}
