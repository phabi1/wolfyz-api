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
 * @implements UseCaseInterface<UpdateEventInput, int>
 */
final class UpdateEventUseCase implements UseCaseInterface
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
        $oldEvent = $this->eventRepository->findById($input->id);
        if (!$oldEvent) {
            throw new \RuntimeException('Event not found');
        }

        $newEvent = [];

        foreach ($input->changes as $key => $value) {
            // participant_nb is maintained by the registrations.
            if (in_array($key, ['id', 'sessions', 'tickets', 'participant_fields', 'participant_nb'], true)) {
                continue;
            }
            if ($key === 'event_type') {
                $value = EventType::normalize($value);
            }
            if ($key === 'payment_methods') {
                $value = PaymentMethods::normalize($value);
                // Stored JSON is decoded as objects: compare as arrays.
                $old = json_decode(json_encode($oldEvent->payment_methods ?? []), true);
                if ($old != $value) {
                    $newEvent[$key] = $value;
                }
                continue;
            }
            // property_exists, not isset: a field that is null in the
            // database (e.g. no payment methods yet) must still be updatable.
            if (property_exists($oldEvent, $key) && $oldEvent->$key != $value) {
                $newEvent[$key] = $value;
            }
        }

        if (!empty($newEvent)) {
            $this->eventRepository->update($oldEvent->id, $newEvent);
        }

        if ($input->sessions !== []) {
            $this->updateSessions($input->sessions, $this->sessionRepository->find(['event_id' => ['eq' => $oldEvent->id]]), $oldEvent->id);
        }

        if ($input->tickets !== []) {
            $this->updateTickets($input->tickets, $this->ticketRepository->find(['event_id' => ['eq' => $oldEvent->id]]), $oldEvent->id);
        }

        return $oldEvent->id;
    }

    private function updateSessions($newSessions, $oldSessions, $eventId)
    {
        foreach ($newSessions as $session) {
            if (isset($session['id'])) {
                $oldSession = $this->sessionRepository->findById($session['id']);
                $newSessionData = [];

                foreach ($session as $key => $value) {
                    if ($key === 'id') {
                        continue;
                    }
                    if (property_exists($oldSession, $key) && $oldSession->$key != $value) {
                        $newSessionData[$key] = $value;
                    }
                }

                if (!empty($newSessionData)) {
                    $this->sessionRepository->update($session['id'], $newSessionData);
                }
            } else {
                $this->sessionRepository->insert([
                    'title' => $session['title'],
                    'session_start' => $session['session_start'],
                    'session_end' => $session['session_end'],
                    'event_id' => $eventId
                ]);
            }
        }

        // Remove sessions that are not in the new sessions list
        foreach ($oldSessions as $oldSession) {
            if (!in_array($oldSession->id, array_column($newSessions, 'id'))) {
                $this->sessionRepository->delete($oldSession->id);
            }
        }
    }

    private function updateTickets($newTickets, $oldTickets, $eventId)
    {
        foreach ($newTickets as $ticket) {
            if (isset($ticket['id'])) {
                $oldTicket = $this->ticketRepository->findById($ticket['id']);
                $newTicketData = [];

                foreach ($ticket as $key => $value) {
                    if ($key === 'id') {
                        continue;
                    }
                    if (property_exists($oldTicket, $key) && $oldTicket->$key != $value) {
                        $newTicketData[$key] = $value;
                    }
                }

                if (!empty($newTicketData)) {
                    $this->ticketRepository->update($ticket['id'], $newTicketData);
                }
            } else {
                $this->ticketRepository->insert([
                    'title' => $ticket['title'],
                    'amount' => $ticket['amount'],
                    'participant_fields' => $ticket['participant_fields'] ?? [],
                    'event_id' => $eventId
                ]);
            }
        }

        // Remove tickets that are not in the new tickets list
        foreach ($oldTickets as $oldTicket) {
            if (!in_array($oldTicket->id, array_column($newTickets, 'id'))) {
                $this->ticketRepository->delete($oldTicket->id);
            }
        }
    }
}