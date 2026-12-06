<?php

namespace App\Event\UseCase;

use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;
use App\Core\Entity\EntityManager;
use App\Core\Entity\Repositories;
use App\Event\Entity\Repository\TicketRepositoryInterface;
use App\Event\Model\EventType;
use App\Event\Model\PaymentMethods;

/**
 * @implements UseCaseInterface<CreateEventInput, \stdClass>
 */
final class CreateEventUseCase implements UseCaseInterface
{
    private readonly EntityRepositoryInterface $eventRepository;

    private readonly TicketRepositoryInterface $ticketRepository;

    private readonly EntityRepositoryInterface $sessionRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->eventRepository = $entityManager->getRepository('wolf-events.event');
        $this->ticketRepository = Repositories::expect($entityManager->getRepository('wolf-events.ticket'), TicketRepositoryInterface::class);
        $this->sessionRepository = $entityManager->getRepository('wolf-events.session');
    }

    public function execute(object $input)
    {
        $data = [
            'title' => $input->title,
            'event_type' => EventType::normalize($input->eventType),
            'slug' => $input->slug,
            'event_start' => $input->eventStart,
            'event_end' => $input->eventEnd,
            'registration_start' => $input->registrationStart,
            'registration_end' => $input->registrationEnd,
            'participant_max' => $input->participantMax,
            'payment_methods' => $input->paymentMethods !== null ? PaymentMethods::normalize($input->paymentMethods) : null,
            'participant_fields' => $input->participantFields
        ];

        $event= $this->eventRepository->insert($data);

        foreach ($input->sessions as $session) {
            $this->sessionRepository->insert([
                'title' => $session['title'],
                'session_start' => $session['session_start'],
                'session_end' => $session['session_end'],
                'event_id' => $event->id
            ]);
        }

        foreach ($input->tickets as $ticket) {
            $this->ticketRepository->insert([
                'title' => $ticket['title'],
                'amount' => $ticket['amount'],
                'participant_fields' => $ticket['participant_fields'] ?? [],
                'event_id' => $event->id
            ]);
        }

        return $event;
    }
}