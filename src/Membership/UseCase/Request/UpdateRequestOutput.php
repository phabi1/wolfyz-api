<?php

namespace App\Membership\UseCase\Request;

final class UpdateRequestOutput
{
    public function __construct(
        public readonly int $requestId,
    ) {
    }
}
