<?php

namespace App\Membership\UseCase\Request;

final class GetHistoryOfRequestInput
{
    public function __construct(
        public readonly int $requestId,
    ) {
    }
}
