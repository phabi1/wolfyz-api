<?php

namespace App\Membership\UseCase\Attendance;

use App\Membership\Permissions;

/**
 * Who reads or takes the attendance: the managers of the campaign take the
 * attendance of every lesson, the coaches ("membership.attendance.edit") only
 * that of their lessons; the others only read it.
 */
final class AttendanceActor
{
    /**
     * @param string|null $userId subject of the token (null: not a user)
     * @param string[] $permissions
     */
    public function __construct(
        public readonly ?string $userId,
        public readonly array $permissions,
    ) {
    }

    /** @param string[] $teacherIds users teaching the lesson */
    public function canTake(array $teacherIds): bool
    {
        if (in_array(Permissions::CAMPAIGN_EDIT, $this->permissions, true)) {
            return true;
        }
        return $this->userId !== null
            && in_array(Permissions::ATTENDANCE_EDIT, $this->permissions, true)
            && in_array($this->userId, $teacherIds, true);
    }
}
