<?php

namespace App\Test\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\Exception\EntityNotFoundException;
use App\Event\Entity\Repository\CheckoutRepository;
use App\Event\Entity\Repository\EventRepository;
use App\Event\Entity\Repository\ParticipantRepository;
use App\Event\Entity\Repository\TicketRepository;
use App\Event\Model\CheckoutStatus;
use App\Event\Model\ParticipantStatus;
use App\Event\UseCase\CancelParticipantsInput;
use App\Event\UseCase\CancelParticipantsUseCase;
use PHPUnit\Framework\TestCase;

class CancelParticipantsUseCaseTest extends TestCase
{
    /** @var list<array{0: mixed, 1: array}> */
    private array $participantUpdates = [];
    /** @var list<array{0: mixed, 1: array}> */
    private array $checkoutUpdates = [];
    /** @var list<mixed> */
    private array $eventCounts = [];
    /** @var list<mixed> */
    private array $ticketCounts = [];

    /** Participants of checkout 12 (event 5). */
    private array $participants = [];

    protected function setUp(): void
    {
        $this->participants = [
            (object) ['id' => 1, 'checkout_id' => 12, 'ticket_id' => 30, 'status' => ParticipantStatus::ACTIVE],
            (object) ['id' => 2, 'checkout_id' => 12, 'ticket_id' => 31, 'status' => ParticipantStatus::ACTIVE],
            (object) ['id' => 3, 'checkout_id' => 12, 'ticket_id' => 30, 'status' => ParticipantStatus::ACTIVE],
        ];
    }

    public function testCancelsOneParticipant(): void
    {
        $this->useCase()->execute(new CancelParticipantsInput(eventId: 5, checkoutId: 12, participantIds: [2]));

        $this->assertCount(1, $this->participantUpdates);
        $this->assertSame(2, $this->participantUpdates[0][0]);
        $this->assertSame(ParticipantStatus::CANCELLED, $this->participantUpdates[0][1]['status']);
        $this->assertIsInt($this->participantUpdates[0][1]['cancelled_at']);
        $this->assertSame([5], $this->eventCounts);
        $this->assertSame([31], $this->ticketCounts);
        // Other participants are left: the registration stays.
        $this->assertSame([], $this->checkoutUpdates);
    }

    public function testCancelsSeveralParticipantsOfTheRegistrationAtOnce(): void
    {
        $this->useCase()->execute(new CancelParticipantsInput(eventId: 5, checkoutId: 12, participantIds: [1, 3]));

        $this->assertSame([1, 3], array_column($this->participantUpdates, 0));
        // Counted once, for the single ticket concerned.
        $this->assertSame([5], $this->eventCounts);
        $this->assertSame([30], $this->ticketCounts);
        $this->assertSame([], $this->checkoutUpdates);
    }

    public function testRegistrationIsCancelledWhenNoParticipantIsLeft(): void
    {
        $this->participants[0]->status = ParticipantStatus::CANCELLED;

        $this->useCase()->execute(new CancelParticipantsInput(eventId: 5, checkoutId: 12, participantIds: [2, 3]));

        $this->assertSame([[12, ['status' => CheckoutStatus::CANCELLED]]], $this->checkoutUpdates);
    }

    public function testAlreadyCancelledParticipantsAreLeftAlone(): void
    {
        $this->participants[1]->status = ParticipantStatus::CANCELLED;

        $this->useCase()->execute(new CancelParticipantsInput(eventId: 5, checkoutId: 12, participantIds: [2]));

        $this->assertSame([], $this->participantUpdates);
        $this->assertSame([], $this->eventCounts);
        $this->assertSame([], $this->checkoutUpdates);
    }

    public function testParticipantOfAnotherRegistrationIsRefusedAndNothingIsSaved(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(CancelParticipantsUseCase::ERROR_UNKNOWN_PARTICIPANT);

        try {
            $this->useCase()->execute(new CancelParticipantsInput(eventId: 5, checkoutId: 12, participantIds: [1, 99]));
        } finally {
            $this->assertSame([], $this->participantUpdates);
            $this->assertSame([], $this->eventCounts);
        }
    }

    public function testNoParticipantIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(CancelParticipantsUseCase::ERROR_NO_PARTICIPANT);

        $this->useCase()->execute(new CancelParticipantsInput(eventId: 5, checkoutId: 12, participantIds: []));
    }

    public function testCheckoutOfAnotherEventIsNotFound(): void
    {
        $this->expectException(EntityNotFoundException::class);

        try {
            $this->useCase()->execute(new CancelParticipantsInput(eventId: 6, checkoutId: 12, participantIds: [1]));
        } finally {
            $this->assertSame([], $this->participantUpdates);
        }
    }

    public function testUnknownCheckoutIsNotFound(): void
    {
        $this->expectException(EntityNotFoundException::class);

        $this->useCase()->execute(new CancelParticipantsInput(eventId: 5, checkoutId: 99, participantIds: [1]));
    }

    private function useCase(): CancelParticipantsUseCase
    {
        $checkouts = $this->createMock(CheckoutRepository::class);
        $checkouts->method('findById')->willReturnCallback(
            fn ($id) => (int) $id === 12 ? (object) ['id' => 12, 'event_id' => 5, 'status' => CheckoutStatus::PAID] : null
        );
        $checkouts->method('update')->willReturnCallback(function ($id, array $data) {
            $this->checkoutUpdates[] = [$id, $data];
            return (object) $data;
        });

        $participants = $this->createMock(ParticipantRepository::class);
        $participants->method('find')->willReturnCallback(
            fn (array $filters) => ($filters['checkout_id']['eq'] ?? null) == 12 ? $this->participants : []
        );
        $participants->method('update')->willReturnCallback(function ($id, array $data) {
            $this->participantUpdates[] = [$id, $data];
            return (object) $data;
        });

        $events = $this->createMock(EventRepository::class);
        $events->method('updateParticipantCount')->willReturnCallback(function ($id) {
            $this->eventCounts[] = $id;
        });

        $tickets = $this->createMock(TicketRepository::class);
        $tickets->method('updateParticipantCount')->willReturnCallback(function ($id) {
            $this->ticketCounts[] = $id;
        });

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturnMap([
            ['wolf-events.checkout', $checkouts],
            ['wolf-events.participant', $participants],
            ['wolf-events.event', $events],
            ['wolf-events.ticket', $tickets],
        ]);

        return new CancelParticipantsUseCase($entityManager);
    }
}
