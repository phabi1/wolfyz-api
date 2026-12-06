<?php

namespace App\Event\UseCase;

use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Event\Entity\Repository\EventRepository;
use App\Event\Entity\Repository\ParticipantRepositoryInterface;
use App\Event\Entity\Repository\TicketRepository;

/**
 * @implements UseCaseInterface<DeleteParticipantInput, true>
 */
final class DeleteParticipantUseCase implements UseCaseInterface
{
    private readonly ParticipantRepositoryInterface $participantRepository;
    private readonly EventRepository $eventRepository;

    private readonly TicketRepository $ticketRepository;

    public function __construct(
        EntityManager $entityManager,
    ) {
        $participantRepository = $entityManager->getRepository('wolf-events.participant');
        if (!($participantRepository instanceof ParticipantRepositoryInterface)) {
            throw new \Exception("Participant repository must be instance of ParticipantRepositoryInterface");
        }
        $this->participantRepository = $participantRepository;

        $eventRepository = $entityManager->getRepository('wolf-events.event');
        if (!($eventRepository instanceof EventRepository)) {
            throw new \Exception("Event repository must be instance of EventRepository");
        }
        $this->eventRepository = $eventRepository;

        $ticketRepository = $entityManager->getRepository('wolf-events.ticket');
        if (!($ticketRepository instanceof TicketRepository)) {
            throw new \Exception("Ticket repository must be instance of TicketRepository");
        }
        $this->ticketRepository = $ticketRepository;
    }

    public function execute(object $input)
    {
        $participant = $this->participantRepository->findById($input->id);
        if (!$participant) {
            throw new \Exception('Participant not found');
        }

        $this->participantRepository->delete($participant->id);

        $this->eventRepository->updateParticipantCount($participant->event_id);
        $this->ticketRepository->updateParticipantCount($participant->ticket_id);

        return true;
    }
}