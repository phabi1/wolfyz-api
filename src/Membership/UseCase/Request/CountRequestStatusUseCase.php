<?php

namespace App\Membership\UseCase\Request;

use App\Membership\Entity\Repository\RequestEntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Core\Entity\Repositories;

/**
 * @implements UseCaseInterface<CountRequestStatusInput, CountRequestStatusOutput>
 */
final class CountRequestStatusUseCase implements UseCaseInterface
{
    private readonly RequestEntityRepositoryInterface $requestRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->requestRepository = Repositories::expect($entityManager->getRepository('wolf-memberships.request'), RequestEntityRepositoryInterface::class);
    }

    public function execute(object $input): CountRequestStatusOutput
    {
        $campaignId = $input->campaignId;
        $status = ['pending', 'approved', 'rejected', 'cancelled', 'paid'];
        $countByStatus = $this->requestRepository->countByStatus($campaignId, $status);

        return new CountRequestStatusOutput(
            pending: (int) ($countByStatus['pending'] ?? 0),
            approved: (int) ($countByStatus['approved'] ?? 0),
            rejected: (int) ($countByStatus['rejected'] ?? 0),
            cancelled: (int) ($countByStatus['cancelled'] ?? 0),
            paid: (int) ($countByStatus['paid'] ?? 0),
        );
    }
}