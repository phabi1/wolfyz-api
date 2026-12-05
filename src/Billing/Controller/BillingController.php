<?php

namespace App\Billing\Controller;

use App\Billing\UseCase\GetBankAmountInput;
use App\Core\Mvc\Controller\ApiController;

class BillingController extends ApiController
{
    public function bankAmountAction()
    {
        $amount = $this->useCaseBus('wolf-billing.get_bank_amount', new GetBankAmountInput());
        return ['amount' => $amount];
    }
}