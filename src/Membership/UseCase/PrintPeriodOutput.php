<?php

namespace App\Membership\UseCase;

final class PrintPeriodOutput
{
    /**
     * @param string $pdf PDF content
     */
    public function __construct(
        public readonly string $pdf,
        public readonly string $filename,
    ) {
    }
}
