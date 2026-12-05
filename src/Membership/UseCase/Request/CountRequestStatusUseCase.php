<?php

namespace App\Membership\UseCase\Request;

use App\Membership\Entity\Repository\RequestEntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Core\Entity\Repositories;

/**
 * @implements UseCaseInterface<CountRequestStatusInput, array<string, int>>
 */
class CountRequestStatusUseCase implements UseCaseInterface
{
    private RequestEntityRepositoryInterface $requestRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->requestRepository = Repositories::expect($entityManager->getRepository('wolf-memberships.request'), RequestEntityRepositoryInterface::class);
    }

    public function execute(object $input): array
    {
        $campaignId = $input->campaignId;
        $status = ['pending', 'approved', 'rejected', 'cancelled', 'paid'];
        $countByStatus = $this->requestRepository->countByStatus($campaignId, $status);

        return array_reduce($status, function ($carry, $s) use ($countByStatus) {
            $carry[$s] = isset($countByStatus[$s]) ? $countByStatus[$s] : 0;
            return $carry;
        }, []);
    }
}