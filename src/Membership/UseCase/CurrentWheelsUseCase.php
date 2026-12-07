<?php

namespace App\Membership\UseCase;

use App\Core\Db\Db;
use App\Core\UseCase\UseCaseInterface;

/**
 * @implements UseCaseInterface<CurrentWheelsInput, CurrentWheelsOutput>
 */
final class CurrentWheelsUseCase implements UseCaseInterface
{

    public function __construct(private readonly Db $db)
    {
    }

    public function execute(object $input)
    {
        $campaignId = (int) $input->campaignId;

        // For each member of the campaign, the wheels they reached (assigned
        // wheels none of whose children is assigned), counted per wheel
        $sql = "WITH
members AS (
    SELECT DISTINCT s.member_id AS id
    FROM wolf_memberships_subscription AS s
    WHERE s.campaign_id = {$campaignId}
),
assigned AS (
    SELECT DISTINCT wa.member_id, wa.wheel_id
    FROM wolf_memberships_wheel_assignment AS wa
    INNER JOIN members AS m ON m.id = wa.member_id
),
latest_per_branch AS (
    SELECT a.member_id, a.wheel_id
    FROM assigned AS a
    WHERE NOT EXISTS (
        SELECT 1
        FROM wolf_memberships_wheel AS w_child
        INNER JOIN assigned AS a2 ON a2.wheel_id = w_child.id AND a2.member_id = a.member_id
        WHERE w_child.parent_id = a.wheel_id
    )
)
SELECT
    w.id AS wheel_id,
    w.title AS wheel_title,
    COUNT(DISTINCT l.member_id) AS count
FROM latest_per_branch AS l
INNER JOIN wolf_memberships_wheel AS w ON w.id = l.wheel_id
GROUP BY w.id, w.title
ORDER BY w.id";

        $items = $this->db->rows($sql);

        return new CurrentWheelsOutput(array_map(function ($row) {
            return [
                'wheel_id' => (int) $row->wheel_id,
                'wheel_title' => $row->wheel_title,
                'count' => (int) $row->count,
            ];
        }, $items));
    }
}