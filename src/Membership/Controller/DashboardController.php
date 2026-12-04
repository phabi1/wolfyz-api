<?php

namespace App\Membership\Controller;

use App\Core\Mvc\Controller\AbstractController;
use App\Membership\Dashboard\SourceBus;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class DashboardController extends AbstractController
{
    private $sourceBus;

    public function __construct(SourceBus $sourceBus)
    {
        $this->sourceBus = $sourceBus;
    }

    public function sourceAction(Request $request)
    {
        $data = $request->query->all();
        if (empty($data['type'])) {
            return new JsonResponse(['error' => 'missing_type', 'message' => 'Type parameter is required'], 400);
        }
        return $this->sourceBus->execute($data['type'], $data);
    }
}
