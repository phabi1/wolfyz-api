<?php

namespace App\Membership\UseCase\Request;

final class SetPassSportStatusInput
{
    /**
     * @param string $status validated or refused
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly int $requestId,
        public readonly int $participantIndex,
        public readonly string $status,
    ) {
    }
}
