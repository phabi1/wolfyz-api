<?php

namespace App\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\Repositories;
use App\Core\UseCase\UseCaseInterface;
use App\Event\Entity\Repository\EventRepositoryInterface;
use App\Event\Entity\Repository\ParticipantRepositoryInterface;
use App\Event\Entity\Repository\TicketRepositoryInterface;

/**
 * @implements UseCaseInterface<CreateParticipantInput, \stdClass>
 */
final class CreateParticipantUseCase implements UseCaseInterface
{
    private readonly EventRepositoryInterface $eventRepository;
    private readonly TicketRepositoryInterface $ticketRepository;
    private readonly ParticipantRepositoryInterface $participantRepository;

    public function __construct(
        EntityManager $entityManager
    ) {
        $this->eventRepository = Repositories::expect($entityManager->getRepository('wolf-events.event'), EventRepositoryInterface::class);
        $this->ticketRepository = Repositories::expect($entityManager->getRepository('wolf-events.ticket'), TicketRepositoryInterface::class);
        $this->participantRepository = Repositories::expect($entityManager->getRepository('wolf-events.participant'), ParticipantRepositoryInterface::class);
    }

    public function execute(object $input)
    {
        $event = $this->eventRepository->findById($input->eventId);
        if (!$event) {
            throw new \Exception("Event not found");
        }

        $ticket = $this->ticketRepository->findById($input->ticketId);
        if (!$ticket) {
            throw new \Exception("Ticket not found");
        }

        $participantData = [
            'event_id' => $input->eventId,
            'ticket_id' => $input->ticketId,
            'checkout_id' => $input->checkoutId,
            'firstname' => $input->firstname,
            'lastname' => $input->lastname,
            'fields' => $input->fields
        ];

        $participant = $this->participantRepository->insert($participantData);
        $this->eventRepository->updateParticipantCount($input->eventId);
        $this->ticketRepository->updateParticipantCount($input->ticketId);

        return $participant;
    }
}