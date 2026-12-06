<?php

namespace App\Membership\UseCase\Request;

final class GetHistoryOfRequestOutput
{
    /**
     * @param list<\stdClass> $items Log entries of the request (changed_by resolved to the user, or null)
     */
    public function __construct(
        public readonly array $items,
    ) {
    }
}
