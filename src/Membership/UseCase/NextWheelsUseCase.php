<?php

namespace App\Membership\UseCase;

use App\Core\UseCase\UseCaseInterface;
use App\Core\Db\Db;

/**
 * @implements UseCaseInterface<NextWheelsInput, NextWheelsOutput>
 */
final class NextWheelsUseCase implements UseCaseInterface
{

    public function __construct(private readonly Db $db)
    {
    }

    public function execute(object $input)
    {
        $campaignId = (int) $input->campaignId;

        // For each member of the campaign, the wheels they can obtain next:
        // the children not assigned yet of their assigned wheels, or the root
        // wheels for members who have none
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
next_from_progress AS (
    SELECT a.member_id, w_child.id AS next_wheel_id
    FROM assigned AS a
    INNER JOIN wolf_memberships_wheel AS w_child ON w_child.parent_id = a.wheel_id
    LEFT JOIN assigned AS a_child ON a_child.wheel_id = w_child.id AND a_child.member_id = a.member_id
    WHERE a_child.wheel_id IS NULL
),
next_for_new_members AS (
    SELECT m.id AS member_id, w.id AS next_wheel_id
    FROM members AS m
    INNER JOIN wolf_memberships_wheel AS w ON w.parent_id IS NULL
    WHERE NOT EXISTS (
        SELECT 1 FROM assigned AS a WHERE a.member_id = m.id
    )
),
combined AS (
    SELECT member_id, next_wheel_id FROM next_from_progress
    UNION
    SELECT member_id, next_wheel_id FROM next_for_new_members
)
SELECT
    m.id AS member_id,
    m.firstname,
    m.lastname,
    w.id AS wheel_id,
    w.title AS wheel_title
FROM combined AS c
INNER JOIN wolf_memberships_wheel AS w ON w.id = c.next_wheel_id
INNER JOIN wolf_memberships_member AS m ON m.id = c.member_id
ORDER BY m.id, w.id";
        $res = $this->db->rows($sql);
        return new NextWheelsOutput(array_map(function ($row) {
            return [
                'member_id' => (int)$row->member_id,
                'firstname' => $row->firstname,
                'lastname' => $row->lastname,
                'wheel_id' => (int)$row->wheel_id,
                'wheel_title' => $row->wheel_title,
            ];
        }, $res));
    }
}