<?php

namespace App\Event\UseCase\Registration;

final class RegisterToEventOutput
{
    /**
     * @param string|null $paymentUrl Null: nothing to pay, the registration is complete
     * @param int|null $checkoutId With $token, to pay later from the payment page of the website
     */
    private function __construct(
        public readonly ?string $paymentUrl,
        public readonly ?int $checkoutId,
        public readonly ?string $token,
    ) {
    }

    /** Nothing to pay: the registration is complete. */
    public static function completed(): self
    {
        return new self(null, null, null);
    }

    public static function toPay(string $paymentUrl, int $checkoutId, string $token): self
    {
        return new self($paymentUrl, $checkoutId, $token);
    }
}
