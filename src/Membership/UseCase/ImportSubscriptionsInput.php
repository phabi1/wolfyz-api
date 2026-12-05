<?php

namespace App\Membership\UseCase;

final class ImportSubscriptionsInput
{
    /**
     * @param string $file Path of the CSV file to import.
     * @param array<string, string>|null $fields Field => CSV column header; null for the HelloAsso export columns.
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly string $file,
        public readonly string $separator = ',',
        public readonly ?array $fields = null,
    ) {
    }
}
