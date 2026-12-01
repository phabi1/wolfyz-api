<?php

namespace App\Test\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Event\Entity\Repository\EventRepository;
use App\Event\Entity\Repository\TicketRepository;
use App\Event\UseCase\UpdateEventUseCase;
use PHPUnit\Framework\TestCase;

class UpdateEventUseCaseTest extends TestCase
{
    private array $updates = [];

    public function testUpdatesChangedFieldsIncludingNullOnes(): void
    {
        $methods = [['id' => 'check_1', 'title' => 'Chèque', 'type' => 'check']];

        $res = $this->useCase()->execute([
            'id' => 5,
            'title' => 'Nouveau titre',
            'participant_max' => 20,
            'registration_start' => 1800000000,
            'payment_methods' => $methods,
            'unknown' => 'ignored',
        ]);

        $this->assertSame(5, $res);
        $this->assertSame([[5, [
            'title' => 'Nouveau titre',
            'registration_start' => 1800000000,
            'payment_methods' => $methods,
        ]]], $this->updates);
    }

    public function testNothingChanged(): void
    {
        $this->useCase()->execute(['id' => 5, 'title' => 'Stage', 'participant_max' => 20]);

        $this->assertSame([], $this->updates);
    }

    private function useCase(): UpdateEventUseCase
    {
        $event = (object) [
            'id' => 5,
            'title' => 'Stage',
            'participant_max' => 20,
            'registration_start' => null,
            'payment_methods' => null,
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
