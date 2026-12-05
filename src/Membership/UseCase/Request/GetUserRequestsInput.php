<?php

namespace App\Membership\UseCase\Request;

final class GetUserRequestsInput
{
    /**
     * @param string|null $email Verified email of the user; none gives no request
     */
    public function __construct(
        public readonly ?string $email,
    ) {
    }
}
