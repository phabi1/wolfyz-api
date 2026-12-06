<?php

namespace App\Membership\UseCase\Request;

final class GetUserRequestsOutput
{
    /**
     * @param list<array{id: mixed, status: mixed, total_amount: mixed, created_at: mixed, campaign: array{id: mixed, title: mixed, start_date: mixed, end_date: mixed}|null, participants: list<array{firstname: ?string, lastname: ?string}>, payment_url: ?string, edit_url: ?string}> $items
     */
    public function __construct(
        public readonly array $items = [],
    ) {
    }
}
