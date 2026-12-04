<?php

namespace App\Billing\Payment\Strategy;
use App\Billing\Payment\Strategy\StrategyInterface;
use App\Core\Config\Parameters;

class BankTransfert implements StrategyInterface
{
    private ?string $instructionsUrl;

    public function __construct(Parameters $parameters)
    {
        $this->instructionsUrl = $parameters->get('site_billing_bank_transfer_instructions_url') ?: null;
    }

    public function payment(array $params)
    {
        $amount = $params['amount'] ?? 0;
        $reference = $params['reference'] ?? '';

        $paymentUrl = $this->instructionsUrl
            ?? throw new \RuntimeException('The bank transfer instructions page is not configured (site_billing_bank_transfer_instructions_url).');

        // Append the amount and reference as query parameters to the payment URL
        $paymentUrl = $this->addQueryArgs([
            'amount' => $amount,
            'reference' => $reference,
        ], $paymentUrl);

        return [
            'redirect_url' => $paymentUrl,
        ];
    }

    private function addQueryArgs(array $args, string $url): string
    {
        $query = http_build_query($args);
        return $url . (strpos($url, '?') === false ? '?' : '&') . $query;
    }

    public function callback(array $params)
    {
        // Implement callback logic for bank transfer payment here
    }
}