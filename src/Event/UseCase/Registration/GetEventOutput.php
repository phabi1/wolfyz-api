<?php

namespace App\Event\UseCase\Registration;

final class GetEventOutput
{
    /**
     * @param array{id: mixed, title: mixed, event_start: mixed, event_end: mixed, registration_start: mixed, registration_end: mixed, participant_nb: mixed, participant_max: mixed} $event
     * @param list<\stdClass> $tickets With their participant fields
     * @param array<mixed> $paymentMethods Public view of the payment methods
     */
    public function __construct(
        public readonly array $event,
        public readonly array $tickets,
        public readonly array $paymentMethods,
    ) {
    }
}
