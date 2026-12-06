<?php

namespace App\Membership\UseCase\Request;

final class CalculateRegistrationTotalOutput
{
    /**
     * @param list<array{type: 'discount'|'fee'|'participant', participant_index: int|null, name: string, amount: int, currency: string}> $items Pricing breakdown
     * @param int $totalAmount In cents
     */
    public function __construct(
        public readonly array $items,
        public readonly int $totalAmount,
        public readonly string $currency,
    ) {
    }
}
