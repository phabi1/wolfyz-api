<?php

namespace App\Membership\UseCase\Subscription;

final class TakeLicenseInput
{
    /**
     * @param list<int> $ids Selected subscriptions, or the excluded ones when $reverse is true.
     * @param int|null $takenAt Timestamp, or null to unmark the license.
     * @param bool $onlyMissing When marking, keep the date already set.
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly array $ids = [],
        public readonly bool $reverse = false,
        public readonly ?int $takenAt = null,
        public readonly bool $onlyMissing = true,
    ) {
    }
}
