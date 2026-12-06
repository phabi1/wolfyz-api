<?php

namespace App\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\Repositories;
use App\Core\UseCase\UseCaseInterface;
use App\Event\Entity\Repository\CheckoutRepositoryInterface;

/**
 * @implements UseCaseInterface<GetAmountForEventInput, float|int>
 */
final class GetAmountForEventUseCase implements UseCaseInterface
{

    private readonly CheckoutRepositoryInterface $checkoutRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->checkoutRepository = Repositories::expect($entityManager->getRepository('wolf-events.checkout'), CheckoutRepositoryInterface::class);
    }

    public function execute(object $input)
    {
        return $this->checkoutRepository->getTotalAmountForEvent($input->eventId);
    }
}