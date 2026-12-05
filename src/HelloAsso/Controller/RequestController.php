<?php

namespace App\HelloAsso\Controller;

use App\Core\Mvc\Controller\ApiController;
use App\HelloAsso\UseCase\SyncRequestsInput;
use Symfony\Component\HttpFoundation\Request;

class RequestController extends ApiController
{
    public function syncAction(Request $request) {
        $this->useCaseBus('wolf-helloasso.sync_requests', new SyncRequestsInput());
        return ['success' => true];
    }
}