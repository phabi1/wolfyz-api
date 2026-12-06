<?php

namespace App\Event\UseCase\Registration;

/**
 * Answer of the payment page of a registration: an error, the URL to redirect
 * the payer to, or what the page shows.
 */
final class CheckoutPaymentOutput
{
    /**
     * @param string|null $error One of the CheckoutPaymentUseCase::ERROR_* constants
     * @param array{id: mixed, title: mixed, event_start: mixed, event_end: mixed}|null $event
     * @param list<array{firstname: mixed, lastname: mixed, ticket: mixed}>|null $participants
     * @param array<mixed>|null $paymentMethods
     */
    private function __construct(
        public readonly ?string $error = null,
        public readonly mixed $status = null,
        public readonly ?string $redirectUrl = null,
        public readonly ?int $amount = null,
        public readonly ?string $currency = null,
        public readonly ?string $reference = null,
        public readonly ?array $event = null,
        public readonly ?array $participants = null,
        public readonly ?array $paymentMethods = null,
    ) {
    }

    public static function error(string $error): self
    {
        return new self(error: $error);
    }

    /** The registration can no longer be paid: its current status. */
    public static function notPending(string $error, mixed $status): self
    {
        return new self(error: $error, status: $status);
    }

    public static function redirect(string $redirectUrl): self
    {
        return new self(redirectUrl: $redirectUrl);
    }

    /**
     * @param array{id: mixed, title: mixed, event_start: mixed, event_end: mixed} $event
     * @param list<array{firstname: mixed, lastname: mixed, ticket: mixed}> $participants
     * @param array<mixed> $paymentMethods
     */
    public static function page(mixed $status, int $amount, string $currency, string $reference, array $event, array $participants, array $paymentMethods): self
    {
        return new self(
            status: $status,
            amount: $amount,
            currency: $currency,
            reference: $reference,
            event: $event,
            participants: $participants,
            paymentMethods: $paymentMethods,
        );
    }
}
