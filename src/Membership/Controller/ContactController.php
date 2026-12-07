<?php

namespace App\Membership\Controller;

use App\Core\Mvc\Controller\EntityController;

class ContactController extends EntityController
{
    protected $entityName = 'wolf-memberships.contact';

    protected function buildFilters($request)
    {
        $filters = parent::buildFilters($request);
        $memberId = $request->query->get('member_id');
        if ($memberId) {
            $filters['member_id'] = ['eq' => $memberId];
        }
        return $filters;
    }

}