<?php

namespace App\Event\UseCase;

final class CopyEventInput
{
    /**
     * @param string $title Title of the copy, "<source title> (copy)" when empty.
     */
    public function __construct(
        public readonly int $eventId,
        public readonly string $title = '',
    ) {
    }
}
