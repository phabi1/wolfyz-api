<?php

namespace App\Membership\UseCase\Request;

use App\Core\UseCase\UseCaseInterface;
use App\Billing\UseCase\CreatePaymentInput;
use App\Billing\UseCase\CreatePaymentOutput;
use App\Core\UseCase\UseCaseBus;

/**
 * @implements UseCaseInterface<PayInput, CreatePaymentOutput>
 */
final class PayUseCase implements UseCaseInterface
{

    public function __construct(private readonly UseCaseBus $useCaseBus)
    {
    }

    public function execute(object $input): CreatePaymentOutput
    {
        $paymentMethodId = $input->paymentMethod;
        $returnUrl = $input->returnUrl;
        if (!is_string($returnUrl) || !preg_match('#^https?://#', $returnUrl)) {
            throw new \InvalidArgumentException('A return URL (result page) is required.');
        }

        $campaign = $input->campaign;
        $request = $input->request;

        $externalId = 'membership:' . $campaign->id . ':' . $request->id;

        $paymentMethod = null;
        if (isset($campaign->settings->payment_methods)) {
            foreach ($campaign->settings->payment_methods as $method) {
                if ($method->id === $paymentMethodId) {
                    $paymentMethod = $method;
                    break;
                }
            }
        }

        if ($paymentMethod === null) {
            throw new \InvalidArgumentException('Invalid payment method.');
        }

        switch ($paymentMethod->type) {
            case 'credit_card':
                return $this->processCreditCardPayment($input->pay->totalAmount, $campaign, $request, $externalId, $returnUrl);
            case 'credit_card_x':
                return $this->processCreditCardXPayment($input->pay, $paymentMethod->options, $campaign, $request, $externalId, $returnUrl);
            case 'bank_transfer':
                return $this->processBankTransferPayment($input->pay->totalAmount, $campaign, $request, $externalId, $returnUrl);
            case 'check':
                return $this->processCheckPayment($input->pay->totalAmount, $campaign, $request, $externalId, $returnUrl);
            default:
                throw new \InvalidArgumentException('Invalid type of payment method.');
        }
    }

    /**
     * Process credit card payment
     *
     * @param int $amount
     * @param \stdClass $campaign
     * @param \stdClass $request
     * @param string $externalId
     * @param string $returnUrl Result page of the website
     * @return CreatePaymentOutput
     */
    private function processCreditCardPayment(int $amount, \stdClass $campaign, \stdClass $request, string $externalId, string $returnUrl)
    {
        return $this->useCaseBus->execute('wolf-billing.create_payment', new CreatePaymentInput(
            amount: $amount,
            currency: 'EUR',
            paymentMethod: 'multiplehelloasso',
            name: $this->buildTitle($campaign),
            payer: $this->buildPayer($request),
            metadata: ['external_id' => $externalId],
            returnUrl: $returnUrl,
        ));
    }

    /**
     * Process credit card x payment
     *
     * @param CalculateRegistrationTotalOutput $pay
     * @param \stdClass $campaign
     * @param \stdClass $request
     * @param string $externalId
     * @param string $returnUrl Result page of the website
     * @return CreatePaymentOutput
     */
    private function processCreditCardXPayment(CalculateRegistrationTotalOutput $pay, \stdClass $options, \stdClass $campaign, \stdClass $request, string $externalId, string $returnUrl)
    {
        $amount = $pay->totalAmount;
        $periods = $options->periods ?? [];
        $nbPeriods = count($periods);

        $fees = 0;
        $amount = 0;
        foreach ($pay->items as $item) {
            if ($item['type'] === 'fee') {
                $fees += (int) $item['amount'];
            } else {
                $amount += (int) $item['amount'];
            }
        }

        $baseAmount = floor($amount / $nbPeriods);

        $terms = [];
        $terms[] = [
            'amount' => $baseAmount + $fees,
            'date' => time(),
        ];
        $amount -= $baseAmount;

        // Remove the first period as it has already been accounted for in the initial term
        array_shift($periods);

        foreach ($periods as $period) {
            $terms[] = [
                'amount' => $baseAmount,
                'date' => strtotime($period),
            ];
            $amount -= $baseAmount;
        }

        // Regularize the last term to account for any rounding differences
        if ($amount > 0) {
            $terms[count($terms) - 1]['amount'] += $amount;
        }

        return $this->useCaseBus->execute('wolf-billing.create_payment', new CreatePaymentInput(
            amount: $pay->totalAmount,
            currency: 'EUR',
            paymentMethod: 'multiplehelloasso',
            name: $this->buildTitle($campaign),
            payer: $this->buildPayer($request),
            items: $terms,
            metadata: ['external_id' => $externalId],
            returnUrl: $returnUrl,
        ));
    }

    /**
     * Process bank transfer payment
     *
     * @param int $amount
     * @param \stdClass $campaign
     * @param \stdClass $request
     * @param string $externalId
     * @param string $returnUrl Result page of the website
     * @return CreatePaymentOutput
     */
    private function processBankTransferPayment(int $amount, \stdClass $campaign, \stdClass $request, string $externalId, string $returnUrl)
    {
        return $this->useCaseBus->execute('wolf-billing.create_payment', new CreatePaymentInput(
            amount: $amount,
            currency: 'EUR',
            paymentMethod: 'bank_transfer',
            name: $this->buildTitle($campaign),
            payer: $this->buildPayer($request),
            metadata: ['external_id' => $externalId],
            returnUrl: $returnUrl,
        ));
    }

    /**
     * Process check payment
     *
     * @param int $amount
     * @param \stdClass $campaign
     * @param \stdClass $request
     * @param string $externalId
     * @param string $returnUrl Result page of the website
     * @return CreatePaymentOutput
     */
    private function processCheckPayment(int $amount, \stdClass $campaign, \stdClass $request, string $externalId, string $returnUrl)
    {
        return $this->useCaseBus->execute('wolf-billing.create_payment', new CreatePaymentInput(
            amount: $amount,
            currency: 'EUR',
            paymentMethod: 'check',
            name: $this->buildTitle($campaign),
            payer: $this->buildPayer($request),
            metadata: ['external_id' => $externalId],
            returnUrl: $returnUrl,
        ));
    }

    /**
     * Build payer
     * @param \stdClass $request
     * @return array{email: mixed, first_name: mixed, last_name: mixed}
     */
    private function buildPayer(\stdClass $request): array
    {
        return [
            'first_name' => $request->firstname,
            'last_name' => $request->lastname,
            'email' => $request->email
        ];
    }

    /**
     * Build title for the payment
     * @param \stdClass $campaign
     * @return string
     */
    private function buildTitle(\stdClass $campaign): string
    {
        return 'Inscription à la campagne "' . $campaign->title . '"';
    }

}