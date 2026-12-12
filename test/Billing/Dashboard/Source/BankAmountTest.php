<?php

declare(strict_types=1);

namespace App\Test\Billing\Dashboard\Source;

use App\Billing\Dashboard\Source\BankAmount;
use App\Billing\UseCase\GetBankAmountInput;
use App\Core\UseCase\UseCaseBus;
use PHPUnit\Framework\TestCase;

final class BankAmountTest extends TestCase
{
    public function testAmountOfThePayments(): void
    {
        $bus = $this->createMock(UseCaseBus::class);
        $bus->expects(self::once())->method('execute')
            ->with('wolf-billing.get_bank_amount', self::isInstanceOf(GetBankAmountInput::class))
            ->willReturn(123450);

        self::assertSame(['value' => 123450], (new BankAmount($bus))->source());
    }
}
