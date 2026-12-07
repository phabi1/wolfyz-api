<?php

namespace App\Membership\UseCase;

use App\Core\Db\Db;
use App\Core\UseCase\UseCaseInterface;

/**
 * The members of a campaign with all the wheels they obtained, to manage the
 * wheels passed at the end of the season
 *
 * @implements UseCaseInterface<WheelProgressInput, WheelProgressOutput>
 */
final class WheelProgressUseCase implements UseCaseInterface
{
    public function __construct(private readonly Db $db)
    {
    }

    public function execute(object $input)
    {
        $campaignId = (int) $input->campaignId;

        $sql = "SELECT
    m.id AS member_id,
    m.firstname,
    m.lastname,
    wa.id AS assignment_id,
    wa.wheel_id,
    wa.assigned_at
FROM wolf_memberships_member AS m
INNER JOIN (
    SELECT DISTINCT s.member_id
    FROM wolf_memberships_subscription AS s
    WHERE s.campaign_id = {$campaignId}
) AS cm ON cm.member_id = m.id
LEFT JOIN wolf_memberships_wheel_assignment AS wa ON wa.member_id = m.id
ORDER BY m.lastname, m.firstname, m.id, wa.assigned_at, wa.id";

        $members = [];
        foreach ($this->db->rows($sql) as $row) {
            $memberId = (int) $row->member_id;
            if (!isset($members[$memberId])) {
                $members[$memberId] = [
                    'member_id' => $memberId,
                    'firstname' => $row->firstname,
                    'lastname' => $row->lastname,
                    'assignments' => [],
                ];
            }
            if ($row->assignment_id !== null) {
                $members[$memberId]['assignments'][] = [
                    'id' => (int) $row->assignment_id,
                    'wheel_id' => (int) $row->wheel_id,
                    'assigned_at' => $this->timestamp($row->assigned_at),
                ];
            }
        }

        return new WheelProgressOutput(array_values($members));
    }

    /** Same format as the date fields of the entities: a timestamp at midnight */
    private function timestamp(?string $date): ?int
    {
        if (!$date || $date === '0000-00-00') {
            return null;
        }
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        return mktime(0, 0, 0, $month, $day, $year);
    }
}
