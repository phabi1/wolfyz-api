<?php

namespace App\Test\Event\UseCase;

use App\Core\Mvc\Controller\Helper\Serialize;
use App\Billing\UseCase\CreatePaymentOutput;
use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseBus;
use App\Event\UseCase\Registration\CheckoutPaymentInput;
use App\Event\UseCase\Registration\CheckoutPaymentUseCase;
use PHPUnit\Framework\TestCase;

class CheckoutPaymentUseCaseTest extends TestCase
{
    private const TOKEN = '0123456789abcdef0123456789abcdef';

    private array $calls = [];
    private array $updates = [];

    public function testPage(): void
    {
        $res = $this->useCase()->execute($this->params());

        $this->assertSame('pending', $res->status);
        $this->assertSame(3000, $res->amount);
        $this->assertSame('EVT-12', $res->reference);
        $this->assertSame('Stage', $res->event['title']);
        $this->assertSame([['firstname' => 'Ada', 'lastname' => 'Lovelace', 'ticket' => 'Adulte']], $res->participants);
        $this->assertSame(['check'], array_column($res->paymentMethods, 'id'));
        $this->assertSame([], $this->calls);
    }

    public function testWrongTokenOrEventIsNotFound(): void
    {
        $useCase = $this->useCase();

        $this->assertSame(['error' => 'not_found'], (new Serialize())($useCase->execute($this->params(['token' => 'other'])), skipNull: true));
        $this->assertSame(['error' => 'not_found'], (new Serialize())($useCase->execute($this->params(['token' => ''])), skipNull: true));
        $this->assertSame(['error' => 'not_found'], (new Serialize())($useCase->execute($this->params(['event_id' => 6])), skipNull: true));
        $this->assertSame(['error' => 'not_found'], (new Serialize())($useCase->execute($this->params(['checkout_id' => 99])), skipNull: true));
        $this->assertSame(['error' => 'not_found'], (new Serialize())($this->useCase(['token' => null])->execute($this->params()), skipNull: true));
        $this->assertSame([], $this->calls);
    }

    public function testPay(): void
    {
        $res = $this->useCase()->execute($this->params(['payment_method' => 'check']));

        $this->assertSame(['redirect_url' => 'https://pay.test'], (new Serialize())($res, skipNull: true));
        [$name, $params] = $this->calls[0];
        $this->assertSame('wolf-events.start_checkout_payment', $name);
        $this->assertSame('check', $params->method['id']);
        $this->assertSame(12, $params->checkout->id);
        $this->assertSame([12, ['meta' => [
            'other' => 'kept',
            'payment_method' => ['id' => 'check', 'type' => 'check', 'title' => 'Chèque'],
        ]]], $this->updates[0]);
    }

    public function testPayNeedsAPendingRegistration(): void
    {
        $res = $this->useCase(['status' => 'paid'])->execute($this->params(['payment_method' => 'check']));

        $this->assertSame(['error' => 'not_pending', 'status' => 'paid'], (new Serialize())($res, skipNull: true));
        $this->assertSame([], $this->calls);
    }

    public function testPayRefusesAnUnknownMethod(): void
    {
        $res = $this->useCase()->execute($this->params(['payment_method' => 'cash']));

        $this->assertSame(['error' => 'invalid_payment_method'], (new Serialize())($res, skipNull: true));
        $this->assertSame([], $this->calls);
    }

    public function testEventWithoutMethodsPaysWithHelloAsso(): void
    {
        $this->useCase([], [])->execute($this->params(['payment_method' => null]));

        $this->assertNull($this->calls[0][1]->method);
        $this->assertSame([], $this->updates);
    }

    /**
     * @param array<string, mixed> $extra With "payment_method" (even null): starts the payment.
     */
    private function params(array $extra = []): CheckoutPaymentInput
    {
        $params = $extra + ['event_id' => 5, 'checkout_id' => 12, 'token' => self::TOKEN];

        return new CheckoutPaymentInput(
            eventId: $params['event_id'],
            checkoutId: $params['checkout_id'],
            token: $params['token'],
            startPayment: array_key_exists('payment_method', $params),
            paymentMethod: $params['payment_method'] ?? null,
        );
    }

    private function useCase(array $checkout = [], ?array $methods = null): CheckoutPaymentUseCase
    {
        $checkout = (object) ($checkout + [
            'id' => 12,
            'event_id' => 5,
            'token' => self::TOKEN,
            'status' => 'pending',
            'amount' => 3000,
            'meta' => (object) ['other' => 'kept'],
        ]);
        $event = json_decode(json_encode([
            'id' => 5,
            'title' => 'Stage',
            'payment_methods' => $methods ?? [['id' => 'check', 'title' => 'Chèque', 'type' => 'check']],
        ]));

        $checkouts = $this->createMock(EntityRepositoryInterface::class);
        $checkouts->method('findById')->willReturnCallback(fn ($id) => (int) $id === 12 ? $checkout : null);
        $checkouts->method('update')->willReturnCallback(function ($id, array $data) {
            $this->updates[] = [$id, $data];
            return (object) $data;
        });
        $events = $this->createMock(EntityRepositoryInterface::class);
        $events->method('findById')->willReturnCallback(fn ($id) => (int) $id === 5 ? $event : null);
        $participants = $this->createMock(EntityRepositoryInterface::class);
        $participants->method('find')->willReturn([(object) ['firstname' => 'Ada', 'lastname' => 'Lovelace', 'ticket_id' => 1]]);
        $tickets = $this->createMock(EntityRepositoryInterface::class);
        $tickets->method('find')->willReturn([(object) ['id' => 1, 'title' => 'Adulte']]);

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturnMap([
            ['wolf-events.checkout', $checkouts],
            ['wolf-events.event', $events],
            ['wolf-events.participant', $participants],
            ['wolf-events.ticket', $tickets],
        ]);

        $bus = $this->createMock(UseCaseBus::class);
        $bus->method('execute')->willReturnCallback(function (string $name, object $params) {
            $this->calls[] = [$name, $params];
            return new CreatePaymentOutput('https://pay.test');
        });

        return new CheckoutPaymentUseCase($entityManager, $bus);
    }
}
