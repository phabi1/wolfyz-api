<?php

namespace App\Test\Event\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\Exception\EntityNotFoundException;
use App\Event\Entity\Repository\CheckoutRepository;
use App\Event\Model\CheckoutStatus;
use App\Event\UseCase\PaidCheckoutInput;
use App\Event\UseCase\PaidCheckoutUseCase;
use PHPUnit\Framework\TestCase;

class PaidCheckoutUseCaseTest extends TestCase
{
    private array $updates = [];

    public function testMarksTheCheckoutOfTheEventAsPaid(): void
    {
        $this->useCase()->execute(new PaidCheckoutInput(checkoutId: 12, eventId: 5));

        $this->assertSame(12, $this->updates[0][0]);
        $this->assertSame(CheckoutStatus::PAID, $this->updates[0][1]['status']);
    }

    public function testCheckoutOfAnotherEventIsNotFound(): void
    {
        $this->expectException(EntityNotFoundException::class);

        try {
            $this->useCase()->execute(new PaidCheckoutInput(checkoutId: 12, eventId: 6));
        } finally {
            $this->assertSame([], $this->updates);
        }
    }

    public function testUnknownCheckoutIsNotFound(): void
    {
        $this->expectException(EntityNotFoundException::class);

        $this->useCase()->execute(new PaidCheckoutInput(checkoutId: 99, eventId: 5));
    }

    private function useCase(): PaidCheckoutUseCase
    {
        $checkouts = $this->createMock(CheckoutRepository::class);
        $checkouts->method('findById')->willReturnCallback(
            fn ($id) => (int) $id === 12 ? (object) ['id' => 12, 'event_id' => 5, 'status' => CheckoutStatus::PENDING] : null
        );
        $checkouts->method('update')->willReturnCallback(function ($id, array $data) {
            $this->updates[] = [$id, $data];
            return (object) $data;
        });

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturn($checkouts);

        return new PaidCheckoutUseCase($entityManager);
    }
}
