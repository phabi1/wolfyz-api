<?php

namespace App\HelloAsso\Webhook\Handler;

use App\Billing\UseCase\AddPaymentInput;
use App\Core\UseCase\UseCaseBus;

class ReceivePaymentHandler implements WebhookHandlerInterface
{
    private $useCaseBus;

    public function __construct(
        UseCaseBus $useCaseBus
    ) {
        $this->useCaseBus = $useCaseBus;
    }

    public function handle(array $payload = []): void
    {
        if ($payload['data']['state'] !== 'Authorized') {
            return;
        }

        $data = $payload['data'] ?? [];

        $externalId = $payload['metadata']['external_id'] ?? '';
        $orderId = $data['order']['id'] ?? '';
        $amount = $data['amount'] ?? 0;
        $payedAt = !empty($data['date']) ? strtotime($data['date']) : time();
        $installmentNumber = $data['installmentNumber'] ?? 0;

        $this->addPayment($amount, $payedAt, [
            'firstname' => $data['payer']['firstName'] ?? '',
            'lastname' => $data['payer']['lastName'] ?? '',
            'email' => $data['payer']['email'] ?? '',
        ], $externalId, [
            'provider' => 'helloasso',
            'order_id' => $orderId,
            'installment_number' => $installmentNumber,
        ]);
    }

    /**
     * @param array{firstname: string, lastname: string, email: string} $payer
     * @param array<string, mixed> $meta
     */
    private function addPayment(int $amount, int $payedAt, array $payer, string $externalId, array $meta = []): void
    {
        $this->useCaseBus->execute('wolf-billing.add_payment', new AddPaymentInput(
            amount: $amount,
            currency: 'EUR',
            paymentMethod: 'credit_card',
            payedAt: $payedAt,
            externalId: $externalId,
            payer: $payer,
            type: 'credit',
            meta: $meta,
        ));
    }
}