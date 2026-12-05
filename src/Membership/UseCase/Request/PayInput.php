<?php

namespace App\Membership\UseCase\Request;

final class PayInput
{
    /**
     * @param string $paymentMethod Id of one of the payment methods of the campaign
     * @param array{total_amount: int, items: list<array{type: string, amount: int}>} $pay Result of calculate_registration_total
     * @param string|null $returnUrl Result page of the payment (http or https)
     */
    public function __construct(
        public readonly \stdClass $campaign,
        public readonly \stdClass $request,
        public readonly string $paymentMethod,
        public readonly array $pay,
        public readonly ?string $returnUrl,
    ) {
    }
}
