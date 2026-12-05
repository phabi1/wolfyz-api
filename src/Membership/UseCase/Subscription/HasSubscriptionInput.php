<?php

namespace App\Membership\UseCase\Subscription;

final class HasSubscriptionInput
{
    public function __construct(
        public readonly ?int $memberId,
        public readonly ?int $campaignId,
    ) {
    }
}
