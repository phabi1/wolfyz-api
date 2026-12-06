<?php

namespace App\Billing\UseCase;

use App\Billing\Payment\PaymentManager;
use App\Core\UseCase\UseCaseInterface;

/**
 * @implements UseCaseInterface<CreatePaymentInput, CreatePaymentOutput>
 */
final class CreatePaymentUseCase implements UseCaseInterface
{

    public function __construct(private readonly PaymentManager $paymentManager)
    {
    }

    public function execute(object $input)
    {
        $payment = $this->paymentManager->resolve($input->paymentMethod);

        // The strategies still take the payment as an array.
        $response = $payment->payment([
            'payment_method' => $input->paymentMethod,
            'amount' => $input->amount,
            'currency' => $input->currency,
            'name' => $input->name,
            'payer' => $input->payer,
            'items' => $input->items,
            'metadata' => $input->metadata,
            'reference' => $input->reference,
            'return_url' => $input->returnUrl,
            'back_url' => $input->backUrl,
            'error_url' => $input->errorUrl,
        ]);

        return new CreatePaymentOutput((string) $response['redirect_url']);
    }
}
