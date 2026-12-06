<?php

namespace App\Membership\UseCase;

final class SyncSubscriptionsOutput
{
    /**
     * @param array{created: int, updated: int, skipped: int, error: int} $subscriptions
     * @param array{created: int, updated: int, skipped: int, deleted: int, error: int} $contacts
     */
    public function __construct(
        public readonly array $subscriptions,
        public readonly array $contacts,
    ) {
    }
}
