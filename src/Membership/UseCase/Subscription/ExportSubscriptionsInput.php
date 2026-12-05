<?php

namespace App\Membership\UseCase\Subscription;

final class ExportSubscriptionsInput
{
    /**
     * @param array<string, mixed> $filters Entity filters, as the datagrid sends them.
     * @param list<int> $ids Selected subscriptions, or the excluded ones when $reverse is true.
     * @param string $format ExportSubscriptionsUseCase::FORMAT_CSV or FORMAT_XLSX.
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly array $filters = [],
        public readonly bool $reverse = false,
        public readonly array $ids = [],
        public readonly string $format = ExportSubscriptionsUseCase::FORMAT_XLSX,
    ) {
    }
}
