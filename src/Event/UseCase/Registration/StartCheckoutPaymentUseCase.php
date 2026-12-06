<?php

namespace App\Event\UseCase\Registration;

use App\Billing\UseCase\CreatePaymentOutput;
use App\Billing\UseCase\CreatePaymentInput;
use App\Core\UseCase\UseCaseBus;
use App\Core\UseCase\UseCaseInterface;
use App\Event\Model\PaymentMethods;

/**
 * Starts the payment of an event registration (checkout), at registration or
 * later from the payment page of the website.
 *
 * Input: StartCheckoutPaymentInput (method null for events without methods:
 * paymentType or HelloAsso).
 * Returns the billing response (CreatePaymentOutput: redirect URL).
 *
 * @implements UseCaseInterface<StartCheckoutPaymentInput, CreatePaymentOutput>
 */
final class StartCheckoutPaymentUseCase implements UseCaseInterface
{
    public function __construct(private UseCaseBus $useCaseBus)
    {
    }

    public function execute(object $input)
    {
        $checkout = $input->checkout;
        $event = $input->event;
        $method = $input->method;

        $items = [];
        if ($method !== null && $method['type'] === PaymentMethods::CREDIT_CARD_X) {
            $items = PaymentMethods::installments($method, (int) $checkout->amount, time());
        }

        return $this->useCaseBus->execute('wolf-billing.create_payment', new CreatePaymentInput(
            paymentMethod: $method === null ? ($input->paymentType ?? 'helloasso') : PaymentMethods::strategy($method),
            amount: (int) $checkout->amount,
            name: 'Inscription à l\'événement ' . $event->title,
            payer: [
                'first_name' => $checkout->seller_firstname,
                'last_name' => $checkout->seller_lastname,
                'email' => $checkout->seller_email,
            ],
            returnUrl: getenv('SITE_EVENT_RETURN_URL') ?: null,
            metadata: ['external_id' => 'event:' . $checkout->id],
            items: $items,
            // Shown on the check / bank transfer instructions page.
            reference: 'EVT-' . $checkout->id,
        ));
    }
}
