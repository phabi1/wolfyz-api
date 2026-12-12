<?php

namespace App\Billing\Dashboard\Source;

use App\Billing\UseCase\GetBankAmountInput;
use App\Core\UseCase\UseCaseBus;
use App\Dashboard\Source\SourceInterface;

/**
 * Amount of all the payments, in cents: the bank amount widget.
 */
class BankAmount implements SourceInterface
{
    public function __construct(private readonly UseCaseBus $useCaseBus)
    {
    }

    /** @return array{value: int} */
    public function source(array $params = []): array
    {
        return ['value' => (int) $this->useCaseBus->execute('wolf-billing.get_bank_amount', new GetBankAmountInput())];
    }
}
