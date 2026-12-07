<?php

namespace App\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\Exception\EntityNotFoundException;
use App\Core\Entity\Repositories;
use App\Core\UseCase\UseCaseInterface;
use App\Event\Entity\Repository\CheckoutRepositoryInterface;
use App\Event\Entity\Repository\EventRepositoryInterface;
use App\Event\Entity\Repository\ParticipantRepositoryInterface;
use App\Event\Entity\Repository\TicketRepositoryInterface;
use App\Event\Model\CheckoutStatus;
use App\Event\Model\ParticipantStatus;

/**
 * Cancels one or more participants of a registration (checkout), from the
 * club app. A cancelled participant stays listed but takes no place anymore.
 * When no participant of the registration is left, the registration is
 * cancelled too (nothing is refunded, its amount is kept).
 *
 * @implements UseCaseInterface<CancelParticipantsInput, void>
 */
final class CancelParticipantsUseCase implements UseCaseInterface
{
    public const ERROR_NO_PARTICIPANT = 'no_participant';
    public const ERROR_UNKNOWN_PARTICIPANT = 'unknown_participant';

    private readonly CheckoutRepositoryInterface $checkoutRepository;
    private readonly ParticipantRepositoryInterface $participantRepository;
    private readonly EventRepositoryInterface $eventRepository;
    private readonly TicketRepositoryInterface $ticketRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->checkoutRepository = Repositories::expect($entityManager->getRepository('wolf-events.checkout'), CheckoutRepositoryInterface::class);
        $this->participantRepository = Repositories::expect($entityManager->getRepository('wolf-events.participant'), ParticipantRepositoryInterface::class);
        $this->eventRepository = Repositories::expect($entityManager->getRepository('wolf-events.event'), EventRepositoryInterface::class);
        $this->ticketRepository = Repositories::expect($entityManager->getRepository('wolf-events.ticket'), TicketRepositoryInterface::class);
    }

    public function execute(object $input)
    {
        $checkout = $this->checkoutRepository->findById($input->checkoutId);
        if (!$checkout || (int) $checkout->event_id !== $input->eventId) {
            throw new EntityNotFoundException('wolf-events.checkout', "Checkout not found");
        }

        $ids = array_values(array_unique(array_map('intval', $input->participantIds)));
        if ($ids === []) {
            throw new \InvalidArgumentException(self::ERROR_NO_PARTICIPANT);
        }

        $participants = [];
        foreach ($this->participantRepository->find(['checkout_id' => ['eq' => $checkout->id]]) as $participant) {
            $participants[(int) $participant->id] = $participant;
        }

        // Checked before anything is saved.
        foreach ($ids as $id) {
            if (!isset($participants[$id])) {
                throw new \InvalidArgumentException(self::ERROR_UNKNOWN_PARTICIPANT);
            }
        }

        $now = time();
        $ticketIds = [];
        foreach ($ids as $id) {
            $participant = $participants[$id];
            if (($participant->status ?? ParticipantStatus::ACTIVE) === ParticipantStatus::CANCELLED) {
                continue;
            }
            $this->participantRepository->update($id, [
                'status' => ParticipantStatus::CANCELLED,
                'cancelled_at' => $now,
            ]);
            $participant->status = ParticipantStatus::CANCELLED;
            $ticketIds[(int) $participant->ticket_id] = true;
        }

        if ($ticketIds === []) {
            return;
        }

        $this->eventRepository->updateParticipantCount($checkout->event_id);
        foreach (array_keys($ticketIds) as $ticketId) {
            $this->ticketRepository->updateParticipantCount($ticketId);
        }

        foreach ($participants as $participant) {
            if (($participant->status ?? ParticipantStatus::ACTIVE) !== ParticipantStatus::CANCELLED) {
                return;
            }
        }

        if ($checkout->status !== CheckoutStatus::CANCELLED) {
            $this->checkoutRepository->update($checkout->id, ['status' => CheckoutStatus::CANCELLED]);
        }
    }
}
