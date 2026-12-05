<?php

namespace App\Billing\UseCase;

use App\Billing\Payment\PaymentManager;
use App\Core\UseCase\UseCaseInterface;

/**
 * @implements UseCaseInterface<CreatePaymentInput, array{redirect_url: string}>
 */
class CreatePaymentUseCase implements UseCaseInterface
{
    private PaymentManager $paymentManager;

    public function __construct(PaymentManager $paymentManager)
    {
        $this->paymentManager = $paymentManager;
    }

    public function execute(object $input)
    {
        $payment = $this->paymentManager->resolve($input->paymentMethod);

        // The strategies still take the payment as an array.
        return $payment->payment([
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
    }
}
