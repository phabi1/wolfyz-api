<?php

namespace App\Event\UseCase;

final class PrintParticipantsOutput
{
    /**
     * @param string $pdf Base64-encoded PDF content
     */
    public function __construct(
        public readonly string $pdf,
        public readonly string $filename,
    ) {
    }
}
