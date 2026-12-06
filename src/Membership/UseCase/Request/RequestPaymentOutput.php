<?php

namespace App\Membership\UseCase\Request;

/**
 * One of: an error (not found, not approved), the payment page (status,
 * payment methods, amount) or the URL to redirect the payer to.
 */
final class RequestPaymentOutput
{
    /**
     * @param list<array{id: mixed, title: mixed, type: mixed}>|null $paymentMethods
     * @param list<array{type: string, participant_index: int|null, name: string, amount: int, currency: string}>|null $items
     */
    private function __construct(
        public readonly ?string $error = null,
        public readonly mixed $status = null,
        public readonly ?array $paymentMethods = null,
        public readonly ?int $totalAmount = null,
        public readonly ?string $currency = null,
        public readonly ?array $items = null,
        public readonly ?string $redirectUrl = null,
    ) {
    }

    public static function notFound(): self
    {
        return new self(error: RequestPaymentUseCase::ERROR_NOT_FOUND);
    }

    public static function notApproved(mixed $status): self
    {
        return new self(error: RequestPaymentUseCase::ERROR_NOT_APPROVED, status: $status);
    }

    /**
     * @param list<array{id: mixed, title: mixed, type: mixed}> $paymentMethods
     * @param list<array{type: string, participant_index: int|null, name: string, amount: int, currency: string}> $items
     */
    public static function page(mixed $status, array $paymentMethods, int $totalAmount, string $currency, array $items): self
    {
        return new self(status: $status, paymentMethods: $paymentMethods, totalAmount: $totalAmount, currency: $currency, items: $items);
    }

    public static function redirect(string $redirectUrl): self
    {
        return new self(redirectUrl: $redirectUrl);
    }
}
