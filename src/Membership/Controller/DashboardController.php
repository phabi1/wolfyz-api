<?php

namespace App\Membership\Controller;

use App\Core\Mvc\Controller\AbstractController;
use App\Membership\Dashboard\SourceBus;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class DashboardController extends AbstractController
{
    public function sourceAction(Request $request)
    {
        $data = $request->query->all();
        if (empty($data['type'])) {
            return new JsonResponse(['error' => 'missing_type', 'message' => 'Type parameter is required'], 400);
        }
        $sourceBus = $this->getService('wolf-memberships.dashboard.source_bus');
        if (!$sourceBus instanceof SourceBus) {
            throw new \LogicException('wolf-memberships.dashboard.source_bus must be a ' . SourceBus::class);
        }

        return $sourceBus->execute($data['type'], $data);
    }
}
