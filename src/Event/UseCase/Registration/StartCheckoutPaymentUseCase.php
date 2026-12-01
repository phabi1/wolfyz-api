<?php

namespace App\Event\UseCase\Registration;

use App\Core\UseCase\UseCaseBus;
use App\Core\UseCase\UseCaseInterface;
use App\Event\Model\PaymentMethods;

/**
 * Starts the payment of an event registration (checkout), at registration or
 * later from the payment page of the website.
 *
 * Params: checkout, event (stdClass), method (payment method of the event,
 * null for events without methods: payment_type or HelloAsso).
 * Returns the billing response (redirect_url).
 */
class StartCheckoutPaymentUseCase implements UseCaseInterface
{
    public function __construct(private UseCaseBus $useCaseBus)
    {
    }

    public function execute(array $params = [])
    {
        $checkout = $params['checkout'];
        $event = $params['event'];
        $method = $params['method'] ?? null;

        $payment = [
            'amount' => (int) $checkout->amount,
            'currency' => 'EUR',
            'payment_method' => $method === null ? ($params['payment_type'] ?? 'helloasso') : PaymentMethods::strategy($method),
            'name' => 'Inscription à l\'événement ' . $event->title,
            'payer' => [
                'first_name' => $checkout->seller_firstname,
                'last_name' => $checkout->seller_lastname,
                'email' => $checkout->seller_email
            ],
            'return_url' => getenv('SITE_EVENT_RETURN_URL'),
            'metadata' => ['external_id' => 'event:' . $checkout->id],
            // Shown on the check / bank transfer instructions page.
            'reference' => 'EVT-' . $checkout->id,
        ];
        if ($method !== null && $method['type'] === PaymentMethods::CREDIT_CARD_X) {
            $payment['items'] = PaymentMethods::installments($method, (int) $checkout->amount, time());
        }

        return $this->useCaseBus->execute('wolf-billing.create_payment', $payment);
    }
}
