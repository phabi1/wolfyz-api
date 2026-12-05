<?php

namespace App\Event\UseCase;

final class ImportParticipantsInput
{
    /**
     * @param array<array<string, mixed>> $rows See ImportParticipantsUseCase.
     * @param bool $dryRun When true nothing is saved, the report says what would be done.
     */
    public function __construct(
        public readonly int $eventId,
        public readonly array $rows = [],
        public readonly bool $dryRun = false,
    ) {
    }
}
