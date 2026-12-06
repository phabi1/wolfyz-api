<?php

namespace App\Event\UseCase;

final class ImportParticipantsOutput
{
    /**
     * @param list<array{index: int, status: 'created'|'duplicate'|'error', message?: string}> $rows Report of each row
     */
    public function __construct(
        public readonly bool $dryRun,
        public readonly int $created,
        public readonly int $duplicates,
        public readonly int $errors,
        public readonly array $rows,
    ) {
    }
}
