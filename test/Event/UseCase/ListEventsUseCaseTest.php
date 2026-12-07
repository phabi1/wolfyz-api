<?php

namespace App\Test\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Event\UseCase\Registration\ListEventsInput;
use App\Event\UseCase\Registration\ListEventsUseCase;
use PHPUnit\Framework\TestCase;

class ListEventsUseCaseTest extends TestCase
{
    public function testListsThePublicFieldsMostRecentFirst(): void
    {
        $events = $this->createMock(EntityRepositoryInterface::class);
        $events->expects($this->once())
            ->method('find')
            ->with([], $this->callback(fn (array $options) => $options['sort'] === 'event_start'
                && $options['order'] === 'desc'
                && !in_array('payment_methods', $options['fields'], true)))
            ->willReturn([
                (object) ['id' => 3, 'title' => 'Stage d\'hiver', 'event_start' => 1798448400, 'event_end' => 1798534800, 'registration_start' => null, 'registration_end' => 1798362000],
                (object) ['id' => 1, 'title' => 'Randonnée', 'event_start' => null],
            ]);

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturnMap([['wolf-events.event', $events]]);

        $res = (new ListEventsUseCase($entityManager))->execute(new ListEventsInput());

        $this->assertSame([
            ['id' => 3, 'title' => 'Stage d\'hiver', 'event_start' => 1798448400, 'event_end' => 1798534800, 'registration_start' => null, 'registration_end' => 1798362000],
            ['id' => 1, 'title' => 'Randonnée', 'event_start' => null, 'event_end' => null, 'registration_start' => null, 'registration_end' => null],
        ], $res->events);
    }
}
