<?php

namespace App\Membership\Controller;

use App\Core\Mvc\Controller\EntityController;

class WheelAssignmentController extends EntityController
{
    protected $entityName = 'wolf-memberships.member_wheel_assignment';

    protected $usePagination = false;

    protected function buildFilters($request)
    {
        $filters = parent::buildFilters($request);
        $memberId = $request->query->get('member_id');
        if ($memberId) {
            $filters['member_id'] = ['eq' => $memberId];
        }
        return $filters;
    }

    /**
     * An assignment only carries its wheel: the member's record (address,
     * phone...) is not sent with it, the caller already knows the member_id.
     *
     * @param object $entity
     * @return array<string, mixed>
     */
    protected function serializeItem($entity)
    {
        $data = parent::serializeItem($entity);
        unset($data['member']);
        return $data;
    }
}
