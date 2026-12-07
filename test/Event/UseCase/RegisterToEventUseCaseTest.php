<?php

namespace App\Test\Event\UseCase;

use App\Billing\UseCase\CreatePaymentOutput;
use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Helper\PhoneHelper;
use App\Core\UseCase\UseCaseBus;
use App\Event\Entity\Repository\EventRepository;
use App\Event\Entity\Repository\TicketRepository;
use App\Event\UseCase\PaidCheckoutInput;
use App\Event\UseCase\Registration\RegisterToEventInput;
use App\Event\UseCase\Registration\RegisterToEventUseCase;
use App\Event\UseCase\Registration\StartCheckoutPaymentUseCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RegisterToEventUseCaseTest extends TestCase
{
    private array $calls = [];
    private array $checkouts = [];

    public function testPayWithTheChosenMethod(): void
    {
        $res = $this->useCase($this->methods())->execute($this->params(['payment_method' => 'check']));

        $token = $this->checkouts[0]['token'];
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $token);
        $this->assertSame(['https://pay.test', 12, $token], [$res->paymentUrl, $res->checkoutId, $res->token]);
        [$name, $payment] = $this->calls[0];
        $this->assertSame('wolf-billing.create_payment', $name);
        $this->assertSame('check', $payment->paymentMethod);
        $this->assertSame(3000, $payment->amount);
        $this->assertSame('EVT-12', $payment->reference);
        $this->assertSame(['id' => 'check', 'type' => 'check', 'title' => 'Chèque'], $this->checkouts[0]['meta']['payment_method']);
        $this->assertSame('+33612345678', $this->checkouts[0]['seller_phone']);
    }

    public function testPayInInstallments(): void
    {
        $this->useCase($this->methods())->execute($this->params(['payment_method' => 'cb3']));

        $payment = $this->calls[0][1];
        $this->assertSame('multiplehelloasso', $payment->paymentMethod);
        $this->assertSame(3000, array_sum(array_column($payment->items, 'amount')));
        $this->assertCount(3, $payment->items);
    }

    public function testUnknownMethodIsRefusedBeforeSaving(): void
    {
        try {
            $this->useCase($this->methods())->execute($this->params(['payment_method' => 'cash']));
            $this->fail('Exception expected');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame(RegisterToEventUseCase::ERROR_PAYMENT_METHOD, $e->getMessage());
        }
        $this->assertSame([], $this->checkouts);
        $this->assertSame([], $this->calls);
    }

    public function testWithoutChosenMethodTheFirstOneIsUsed(): void
    {
        // Website plugin older than the payment methods: no payment_method.
        $this->useCase($this->methods())->execute($this->params());

        $this->assertSame('multiplehelloasso', $this->calls[0][1]->paymentMethod);
        $this->assertSame('cb3', $this->checkouts[0]['meta']['payment_method']['id']);
    }

    public function testEventWithoutMethodsKeepsHelloAsso(): void
    {
        $this->useCase([])->execute($this->params());

        $this->assertSame('helloasso', $this->calls[0][1]->paymentMethod);
    }

    public function testFreeRegistrationIsPaidWithoutPayment(): void
    {
        $res = $this->useCase($this->methods(), 0)->execute($this->params());

        $this->assertSame([null, null, null], [$res->paymentUrl, $res->checkoutId, $res->token]);
        $this->assertNull($res->paymentUrl);
        $this->assertEquals([['wolf-events.paid_checkout', new PaidCheckoutInput(checkoutId: 12)]], $this->calls);
    }

    public function testOpenRegistrationIsAccepted(): void
    {
        $this->useCase($this->methods(), 1500, ['registration_start' => time() - 3600, 'registration_end' => time() + 3600])
            ->execute($this->params(['payment_method' => 'check']));

        $this->assertCount(1, $this->checkouts);
    }

    /** @return array<string, array{array<string, int>}> */
    public static function closedRegistrations(): array
    {
        return [
            'not open yet' => [['registration_start' => time() + 3600]],
            'closed' => [['registration_end' => time() - 3600]],
        ];
    }

    /** @param array<string, int> $dates */
    #[DataProvider('closedRegistrations')]
    public function testRegistrationOutsideTheDatesIsRefusedBeforeSaving(array $dates): void
    {
        try {
            $this->useCase($this->methods(), 1500, $dates)->execute($this->params(['payment_method' => 'check']));
            $this->fail('Exception expected');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame(RegisterToEventUseCase::ERROR_REGISTRATION_CLOSED, $e->getMessage());
        }
        $this->assertSame([], $this->checkouts);
        $this->assertSame([], $this->calls);
    }

    private function methods(): array
    {
        $future = date('Y-m-d', strtotime('+1 month'));
        $later = date('Y-m-d', strtotime('+2 months'));
        return [
            ['id' => 'cb3', 'title' => 'En 3 fois', 'type' => 'credit_card_x', 'options' => ['periods' => [date('Y-m-d'), $future, $later]]],
            ['id' => 'check', 'title' => 'Chèque', 'type' => 'check'],
        ];
    }

    /**
     * @param array{payment_method?: string} $extra
     */
    private function params(array $extra = []): RegisterToEventInput
    {
        return new RegisterToEventInput(
            eventId: 5,
            contact: ['firstname' => 'Ada', 'lastname' => 'Lovelace', 'email' => 'ada@example.test', 'phone' => '06 12 34 56 78'],
            participants: [
                ['firstname' => 'Ada', 'lastname' => 'Lovelace', 'ticket_id' => 1],
                ['firstname' => 'Bob', 'lastname' => 'Lovelace', 'ticket_id' => 1],
            ],
            paymentMethod: $extra['payment_method'] ?? null,
        );
    }

    /**
     * @param array<string, int> $dates registration_start / registration_end
     */
    private function useCase(array $methods, int $ticketAmount = 1500, array $dates = []): RegisterToEventUseCase
    {
        $event = json_decode(json_encode(['id' => 5, 'title' => 'Stage', 'payment_methods' => $methods] + $dates));

        $events = $this->createMock(EventRepository::class);
        $events->method('findById')->willReturn($event);
        $tickets = $this->createMock(TicketRepository::class);
        $tickets->method('findByEventId')->willReturn([(object) ['id' => 1, 'amount' => $ticketAmount]]);

        $checkouts = $this->createMock(EntityRepositoryInterface::class);
        $checkouts->method('insert')->willReturnCallback(function (array $data) {
            $this->checkouts[] = $data;
            return (object) ($data + ['id' => 12]);
        });
        $participants = $this->createMock(EntityRepositoryInterface::class);
        $participants->method('insert')->willReturn((object) ['id' => 1]);

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturnMap([
            ['wolf-events.participant', $participants],
            ['wolf-events.checkout', $checkouts],
            ['wolf-events.event', $events],
            ['wolf-events.ticket', $tickets],
        ]);

        $bus = $this->createMock(UseCaseBus::class);
        $bus->method('execute')->willReturnCallback(function (string $name, array|object $params) use (&$bus) {
            // The real payment start: the calls recorded are the billing ones.
            if ($name === 'wolf-events.start_checkout_payment') {
                return (new StartCheckoutPaymentUseCase($bus))->execute($params);
            }
            $this->calls[] = [$name, $params];
            return new CreatePaymentOutput('https://pay.test');
        });

        return new RegisterToEventUseCase($entityManager, $bus, new PhoneHelper());
    }
}
