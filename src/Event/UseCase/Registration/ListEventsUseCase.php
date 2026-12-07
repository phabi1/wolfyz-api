<?php

namespace App\Event\UseCase\Registration;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseInterface;

/**
 * Events the website can link to (registration button block of the editor):
 * public fields only, most recent first.
 *
 * @implements UseCaseInterface<ListEventsInput, ListEventsOutput>
 */
final class ListEventsUseCase implements UseCaseInterface
{
    private const LIMIT = 200;

    private const FIELDS = ['id', 'title', 'event_start', 'event_end', 'registration_start', 'registration_end'];

    private readonly EntityRepositoryInterface $eventRepository;

    public function __construct(EntityManager $entityManager)
    {
        $this->eventRepository = $entityManager->getRepository('wolf-events.event');
    }

    public function execute(object $input)
    {
        $events = $this->eventRepository->find([], [
            'sort' => 'event_start',
            'order' => 'desc',
            'limit' => self::LIMIT,
            'fields' => self::FIELDS,
        ]);

        return new ListEventsOutput(
            events: array_map(fn (\stdClass $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'event_start' => $event->event_start ?? null,
                'event_end' => $event->event_end ?? null,
                'registration_start' => $event->registration_start ?? null,
                'registration_end' => $event->registration_end ?? null,
            ], array_values($events)),
        );
    }
}
