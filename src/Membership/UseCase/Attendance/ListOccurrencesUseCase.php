<?php

namespace App\Membership\UseCase\Attendance;

use App\Core\Db\Db;
use App\Core\UseCase\UseCaseInterface;

/**
 * The occurrences of a lesson, latest first, with the number
 * of members present and recorded
 *
 * @implements UseCaseInterface<ListOccurrencesInput, ListOccurrencesOutput>
 */
final class ListOccurrencesUseCase implements UseCaseInterface
{
    public function __construct(private readonly Db $db)
    {
    }

    public function execute(object $input)
    {
        $where = [
            'o.campaign_id = ' . (int) $input->campaignId,
            'o.lesson_id = ' . (int) $input->lessonId,
        ];

        $sql = "SELECT
    o.id,
    o.lesson_id,
    o.date,
    o.comment,
    COALESCE(SUM(a.present), 0) AS present_nb,
    COUNT(a.id) AS recorded_nb
FROM wolf_memberships_lesson_occurrence AS o
LEFT JOIN wolf_memberships_attendance AS a ON a.occurrence_id = o.id
WHERE " . implode(' AND ', $where) . "
GROUP BY o.id, o.lesson_id, o.date, o.comment
ORDER BY o.date DESC, o.lesson_id";

        return new ListOccurrencesOutput(array_map(fn ($row) => [
            'id' => (int) $row->id,
            'lesson_id' => (int) $row->lesson_id,
            'date' => $this->timestamp($row->date),
            'comment' => $row->comment,
            'present_nb' => (int) $row->present_nb,
            'recorded_nb' => (int) $row->recorded_nb,
        ], $this->db->rows($sql)));
    }

    /** Same format as the date fields of the entities: a timestamp at midnight */
    private function timestamp(string $date): int
    {
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        return mktime(0, 0, 0, $month, $day, $year);
    }
}
