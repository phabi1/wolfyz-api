<?php

namespace App\Event\UseCase;

final class CancelParticipantsInput
{
    /**
     * @param int $eventId The checkout must belong to this event.
     * @param int $checkoutId Registration the participants belong to.
     * @param list<int> $participantIds Participants of this registration to cancel.
     */
    public function __construct(
        public readonly int $eventId,
        public readonly int $checkoutId,
        public readonly array $participantIds,
    ) {
    }
}
