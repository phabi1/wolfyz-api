<?php

namespace App\Test\Event\Model;

use App\Core\Entity\Exception\EntityValidationException;
use App\Event\Model\PaymentMethods;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PaymentMethodsTest extends TestCase
{
    public function testMethodsOfTheEvent(): void
    {
        $event = $this->event();

        $this->assertSame(['cb', 'cb3', 'check'], array_column(PaymentMethods::of($event), 'id'), 'Unknown types are ignored');
        $this->assertSame('check', PaymentMethods::find($event, 'check')['type']);
        $this->assertNull(PaymentMethods::find($event, 'unknown'));
        $this->assertNull(PaymentMethods::find($event, null));
        $this->assertSame([], PaymentMethods::of((object) ['payment_methods' => null]));
    }

    public function testChooseWithoutIdTakesTheCreditCardOrTheFirst(): void
    {
        $this->assertSame('cb', PaymentMethods::choose($this->event(), null)['id']);
        $this->assertSame('cb', PaymentMethods::choose($this->event(), '')['id']);
        $this->assertSame('check', PaymentMethods::choose($this->event(), 'check')['id']);
        $this->assertNull(PaymentMethods::choose($this->event(), 'unknown'));

        $withoutCard = json_decode(json_encode(['payment_methods' => [
            ['id' => 'tr', 'title' => 'Virement', 'type' => 'bank_transfer'],
            ['id' => 'check', 'title' => 'Chèque', 'type' => 'check'],
        ]]));
        $this->assertSame('tr', PaymentMethods::choose($withoutCard, null)['id']);
    }

    public function testBadStoredMethodsAreIgnored(): void
    {
        $event = json_decode(json_encode(['payment_methods' => ['check', ['type' => ['x']], ['id' => 'ok', 'title' => 'OK', 'type' => 'check']]]));

        $this->assertSame(['ok'], array_column(PaymentMethods::of($event), 'id'));
    }

    public function testNormalize(): void
    {
        $this->assertSame([], PaymentMethods::normalize(null));
        $this->assertSame([
            ['id' => 'cb3', 'title' => 'En 3 fois', 'type' => 'credit_card_x', 'options' => ['periods' => ['2026-12-05', '2027-01-05']]],
            ['id' => 'check', 'title' => 'Chèque', 'type' => 'check'],
        ], PaymentMethods::normalize([
            ['id' => 'cb3', 'title' => ' En 3 fois ', 'type' => 'credit_card_x', 'options' => ['periods' => ['2027-01-05', '2026-12-05', '2027-01-05']]],
            ['id' => 'check', 'title' => 'Chèque', 'type' => 'check', 'options' => ['periods' => ['ignored']]],
        ]));
    }

    #[DataProvider('invalidMethods')]
    public function testNormalizeRefusesInvalidMethods($methods): void
    {
        $this->expectException(EntityValidationException::class);
        PaymentMethods::normalize($methods);
    }

    public static function invalidMethods(): array
    {
        $check = ['id' => 'check', 'title' => 'Chèque', 'type' => 'check'];
        return [
            'not a list' => [['a' => $check]],
            'not an object' => [['check']],
            'no id' => [[['title' => 'X', 'type' => 'check']]],
            'duplicate id' => [[$check, $check]],
            'no title' => [[['id' => 'x', 'title' => ' ', 'type' => 'check']]],
            'unknown type' => [[['id' => 'x', 'title' => 'X', 'type' => 'cash']]],
            'type not a string' => [[['id' => 'x', 'title' => 'X', 'type' => ['check']]]],
            'no dates' => [[['id' => 'x', 'title' => 'X', 'type' => 'credit_card_x']]],
            'bad date' => [[['id' => 'x', 'title' => 'X', 'type' => 'credit_card_x', 'options' => ['periods' => ['2027-01-01', '01/02/2027']]]]],
            'one distinct date' => [[['id' => 'x', 'title' => 'X', 'type' => 'credit_card_x', 'options' => ['periods' => ['2027-01-01', '2027-01-01']]]]],
        ];
    }

    public function testStrategies(): void
    {
        $this->assertSame('helloasso', PaymentMethods::strategy(['type' => 'credit_card']));
        $this->assertSame('multiplehelloasso', PaymentMethods::strategy(['type' => 'credit_card_x']));
        $this->assertSame('bank_transfer', PaymentMethods::strategy(['type' => 'bank_transfer']));
        $this->assertSame('check', PaymentMethods::strategy(['type' => 'check']));
    }

    public function testInstallments(): void
    {
        $method = PaymentMethods::find($this->event(), 'cb3');
        $now = strtotime('2026-12-01 10:00:00');

        $terms = PaymentMethods::installments($method, 10000, $now);

        $this->assertSame([
            ['amount' => 3334, 'date' => $now],
            ['amount' => 3333, 'date' => strtotime('2027-01-05')],
            ['amount' => 3333, 'date' => strtotime('2027-02-05')],
        ], $terms);
    }

    public function testPassedInstallmentsAreDropped(): void
    {
        $method = PaymentMethods::find($this->event(), 'cb3');
        $now = strtotime('2027-01-10');

        $terms = PaymentMethods::installments($method, 10000, $now);

        $this->assertSame([5000, 5000], array_column($terms, 'amount'));
        $this->assertSame(10000, array_sum(array_column($terms, 'amount')));
    }

    public function testForRegistration(): void
    {
        $this->assertSame([
            ['id' => 'cb', 'title' => 'Carte bancaire', 'type' => 'credit_card'],
            ['id' => 'cb3', 'title' => 'En 3 fois', 'type' => 'credit_card_x', 'installments' => 3],
            ['id' => 'check', 'title' => 'Chèque', 'type' => 'check'],
        ], PaymentMethods::forRegistration($this->event(), strtotime('2026-12-01')));
    }

    private function event(): \stdClass
    {
        // As decoded from the JSON column (objects).
        return json_decode(json_encode(['payment_methods' => [
            ['id' => 'cb', 'title' => 'Carte bancaire', 'type' => 'credit_card'],
            ['id' => 'cb3', 'title' => 'En 3 fois', 'type' => 'credit_card_x', 'options' => ['periods' => ['2027-02-05', '2026-12-05', '2027-01-05']]],
            ['id' => 'check', 'title' => 'Chèque', 'type' => 'check'],
            ['id' => 'cash', 'title' => 'Espèces', 'type' => 'cash'],
        ]]));
    }
}
