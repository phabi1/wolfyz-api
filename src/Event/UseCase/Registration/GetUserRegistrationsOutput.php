<?php

namespace App\Event\UseCase\Registration;

final class GetUserRegistrationsOutput
{
    /**
     * @param list<array{id: mixed, status: mixed, amount: mixed, payed_at: mixed, token: mixed, event: array{id: mixed, title: mixed, event_start: mixed, event_end: mixed}|null, participants: list<array{firstname: mixed, lastname: mixed, ticket: mixed, status: mixed}>}> $items
     */
    public function __construct(
        public readonly array $items = [],
    ) {
    }
}
