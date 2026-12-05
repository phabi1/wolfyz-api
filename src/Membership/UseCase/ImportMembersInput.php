<?php

namespace App\Membership\UseCase;

final class ImportMembersInput
{
    /**
     * @param string $file Path of the CSV file to import.
     */
    public function __construct(
        public readonly string $file,
    ) {
    }
}
