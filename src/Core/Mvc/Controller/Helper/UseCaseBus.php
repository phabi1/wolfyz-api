<?php

namespace App\Core\Mvc\Controller\Helper;

use App\Core\UseCase\UseCaseBus as UseCaseBusService;

class UseCaseBus
{

    private UseCaseBusService $useCaseBus;

    public function __construct(UseCaseBusService $useCaseBus)
    {
        $this->useCaseBus = $useCaseBus;
    }

    public function __invoke(string $useCase, object $input): mixed
    {
        return $this->execute($useCase, $input);
    }

    public function execute(string $useCase, object $input): mixed
    {
        return $this->useCaseBus->execute($useCase, $input);
    }
}