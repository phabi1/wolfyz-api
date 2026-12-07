<?php

namespace App\Event\UseCase\Registration;

final class ListEventsOutput
{
    /**
     * @param list<array{id: mixed, title: mixed, event_start: mixed, event_end: mixed, registration_start: mixed, registration_end: mixed}> $events
     */
    public function __construct(
        public readonly array $events,
    ) {
    }
}
