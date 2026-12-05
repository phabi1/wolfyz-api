<?php

namespace App\Event\UseCase;

final class UpdateEventInput
{
    /**
     * @param array<string, mixed> $changes New values of the event fields, by
     *   field name; unknown fields and participant_nb are ignored.
     * @param list<array<string, mixed>> $sessions New sessions (with "id" for
     *   the existing ones); empty leaves the sessions as they are.
     * @param list<array<string, mixed>> $tickets Same for the tickets.
     */
    public function __construct(
        public readonly int $id,
        public readonly array $changes = [],
        public readonly array $sessions = [],
        public readonly array $tickets = [],
    ) {
    }
}
