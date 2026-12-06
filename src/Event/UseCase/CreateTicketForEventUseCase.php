<?php

namespace App\Event\UseCase;

use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Entity\EntityManager;
use App\Core\UseCase\UseCaseInterface;

/**
 * @implements UseCaseInterface<CreateTicketForEventInput, \stdClass>
 */
final class CreateTicketForEventUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $ticketRepository;

    public function __construct(
        EntityManager $entityManager
    ) {
        $this->ticketRepository = $entityManager->getRepository('wolf-events.ticket');
    }

    public function execute(object $input)
    {
        $ticketData = $input->data;
        $ticketData['event_id'] = $input->eventId;
        return $this->ticketRepository->insert($ticketData);
    }
}