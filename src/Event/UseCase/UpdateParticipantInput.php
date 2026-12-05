<?php

namespace App\Event\UseCase;

final class UpdateParticipantInput
{
    /**
     * Null values are left unchanged.
     *
     * @param array<mixed>|null $fields Values keyed by participant field id.
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $firstname = null,
        public readonly ?string $lastname = null,
        public readonly ?array $fields = null,
    ) {
    }
}
