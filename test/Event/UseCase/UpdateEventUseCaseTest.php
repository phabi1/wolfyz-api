<?php

namespace App\Test\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Entity\Exception\EntityValidationException;
use App\Event\Entity\Repository\EventRepository;
use App\Event\Entity\Repository\TicketRepository;
use App\Event\UseCase\UpdateEventInput;
use App\Event\UseCase\UpdateEventUseCase;
use PHPUnit\Framework\TestCase;

class UpdateEventUseCaseTest extends TestCase
{
    private array $updates = [];

    public function testUpdatesChangedFieldsIncludingNullOnes(): void
    {
        $methods = [['id' => 'check_1', 'title' => 'Chèque', 'type' => 'check']];

        $res = $this->useCase()->execute(new UpdateEventInput(id: 5, changes: [
            'title' => 'Nouveau titre',
            'participant_max' => 20,
            'registration_start' => 1800000000,
            'payment_methods' => $methods,
            'unknown' => 'ignored',
        ]));

        $this->assertSame(5, $res);
        $this->assertSame([[5, [
            'title' => 'Nouveau titre',
            'registration_start' => 1800000000,
            'payment_methods' => $methods,
        ]]], $this->updates);
    }

    public function testNothingChanged(): void
    {
        $this->useCase()->execute(new UpdateEventInput(id: 5, changes: ['title' => 'Stage', 'participant_max' => 20, 'participant_nb' => 3]));

        $this->assertSame([], $this->updates, 'participant_nb is never updated');
    }

    public function testUnchangedPaymentMethodsAreNotRewritten(): void
    {
        $methods = [['id' => 'check_1', 'title' => 'Chèque', 'type' => 'check']];
        // Stored JSON is decoded as objects.
        $stored = json_decode(json_encode($methods));

        $this->useCase($stored)->execute(new UpdateEventInput(id: 5, changes: ['payment_methods' => $methods]));

        $this->assertSame([], $this->updates);
    }

    public function testEventType(): void
    {
        $this->useCase()->execute(new UpdateEventInput(id: 5, changes: ['event_type' => 'competition']));
        $this->assertSame([[5, ['event_type' => 'competition']]], $this->updates);
    }

    public function testEmptyEventTypeIsOther(): void
    {
        $this->useCase()->execute(new UpdateEventInput(id: 5, changes: ['event_type' => '']));
        $this->assertSame([], $this->updates, 'already "other"');
    }

    public function testUnknownEventTypeIsRefused(): void
    {
        $this->expectException(EntityValidationException::class);

        $this->useCase()->execute(new UpdateEventInput(id: 5, changes: ['event_type' => 'party']));
    }

    public function testInvalidPaymentMethodsAreRefused(): void
    {
        $this->expectException(EntityValidationException::class);

        $this->useCase()->execute(new UpdateEventInput(id: 5, changes: ['payment_methods' => [['id' => 'x', 'title' => 'X', 'type' => 'cash']]]));
    }

    private function useCase($paymentMethods = null): UpdateEventUseCase
    {
        $event = (object) [
            'id' => 5,
            'title' => 'Stage',
            'participant_max' => 20,
            'participant_nb' => 12,
            'registration_start' => null,
            'event_type' => 'other',
            'payment_methods' => $paymentMethods,
        ];

        $events = $this->createMock(EventRepository::class);
        $events->method('findById')->with(5)->willReturn($event);
        $events->method('update')->willReturnCallback(function ($id, array $data) {
            $this->updates[] = [$id, $data];
            return (object) $data;
        });

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturnMap([
            ['wolf-events.event', $events],
            ['wolf-events.ticket', $this->createMock(TicketRepository::class)],
            ['wolf-events.session', $this->createMock(EntityRepositoryInterface::class)],
        ]);

        return new UpdateEventUseCase($entityManager);
    }
}
