<?php

declare(strict_types=1);

namespace App\Test\Membership\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Events\EventDispatcher;
use App\Membership\Event\RequestStatusChangedEvent;
use App\Membership\Request\RequestMails;
use App\Membership\UseCase\Request\MarkAsCancelledRequestInput;
use App\Membership\UseCase\Request\MarkAsCancelledRequestUseCase;
use PHPUnit\Framework\TestCase;

final class MarkAsCancelledRequestUseCaseTest extends TestCase
{
    private object $campaign;

    protected function setUp(): void
    {
        $this->campaign = (object) ['id' => 7, 'title' => 'Saison 2026'];
    }

    public function testExecuteCancelsRequestAndDispatchesEvent(): void
    {
        $requestRepository = $this->createMock(EntityRepositoryInterface::class);
        $requestLogRepository = $this->createMock(EntityRepositoryInterface::class);
        $entityManager = $this->createEntityManager($requestRepository, $requestLogRepository);

        $mails = $this->createMock(RequestMails::class);
        $dispatcher = $this->createMock(EventDispatcher::class);

        $request = (object) ['id' => 3, 'status' => 'approved'];
        $updatedRequest = (object) [
            'id' => 3,
            'email' => 'user@example.com',
            'firstname' => 'Jane',
            'lastname' => 'Doe',
        ];

        $requestRepository->expects(self::once())
            ->method('findById')
            ->with(3)
            ->willReturn($request);
        $requestRepository->expects(self::once())
            ->method('update')
            ->with(3, ['status' => 'cancelled'])
            ->willReturn($updatedRequest);

        $requestLogRepository->expects(self::once())
            ->method('insert')
            ->with(self::callback(function (array $log): bool {
                return $log['request_id'] === 3
                    && $log['status'] === 'cancelled'
                    && $log['changed_by'] === '12'
                    && is_int($log['changed_at']);
            }))
            ->willReturn((object) []);

        $mails->expects(self::once())
            ->method('sendCancellation')
            ->with($this->campaign, $updatedRequest)
            ->willReturn(true);

        $dispatcher->expects(self::once())
            ->method('dispatch')
            ->with(
                RequestStatusChangedEvent::EVENT,
                self::callback(function ($event) use ($updatedRequest): bool {
                    return $event instanceof RequestStatusChangedEvent
                        && $event->getStatus() === 'cancelled'
                        && $event->getRequest() === $updatedRequest;
                })
            );

        $useCase = new MarkAsCancelledRequestUseCase($entityManager, $mails, $dispatcher);
        self::assertSame([], $useCase->execute(new MarkAsCancelledRequestInput(
            campaignId: 7,
            requestId: 3,
            userId: '12',
        )));
    }

    public function testExecuteThrowsWhenRequestIsPaid(): void
    {
        $requestRepository = $this->createMock(EntityRepositoryInterface::class);
        $requestRepository->method('findById')->willReturn((object) ['status' => 'paid']);

        $useCase = new MarkAsCancelledRequestUseCase(
            $this->createEntityManager(
                $requestRepository,
                $this->createMock(EntityRepositoryInterface::class)
            ),
            $this->createMock(RequestMails::class),
            $this->createMock(EventDispatcher::class)
        );

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Paid requests cannot be cancelled.');

        $useCase->execute(new MarkAsCancelledRequestInput(
            campaignId: 1,
            requestId: 2,
        ));
    }

    public function testExecuteContinuesWhenMailerThrows(): void
    {
        $requestRepository = $this->createMock(EntityRepositoryInterface::class);
        $requestLogRepository = $this->createMock(EntityRepositoryInterface::class);
        $entityManager = $this->createEntityManager($requestRepository, $requestLogRepository);

        $mails = $this->createMock(RequestMails::class);
        $dispatcher = $this->createMock(EventDispatcher::class);

        $requestRepository->method('findById')->willReturn((object) ['id' => 4, 'status' => 'approved']);
        $updatedRequest = (object) [
            'id' => 4,
            'email' => 'user@example.com',
            'firstname' => 'Jane',
            'lastname' => 'Doe',
        ];
        $requestRepository->method('update')->willReturn($updatedRequest);
        $requestLogRepository->method('insert')->willReturn((object) []);

        $mails->expects(self::once())
            ->method('sendCancellation')
            ->willThrowException(new \RuntimeException('smtp down'));

        $dispatcher->expects(self::once())
            ->method('dispatch')
            ->with(
                RequestStatusChangedEvent::EVENT,
                self::callback(function ($event): bool {
                    return $event instanceof RequestStatusChangedEvent && $event->getStatus() === 'cancelled';
                })
            );

        $useCase = new MarkAsCancelledRequestUseCase($entityManager, $mails, $dispatcher);
        self::assertSame([], $useCase->execute(new MarkAsCancelledRequestInput(
            campaignId: 10,
            requestId: 4,
            userId: '3',
        )));
    }

    private function createEntityManager(
        EntityRepositoryInterface $requestRepository,
        EntityRepositoryInterface $requestLogRepository
    ): EntityManager {
        $campaignRepository = $this->createMock(EntityRepositoryInterface::class);
        $campaignRepository->method('findById')
            ->willReturnCallback(fn ($id) => (int) $id === $this->campaign->id ? $this->campaign : null);

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')
            ->willReturnCallback(function (string $name) use ($requestRepository, $requestLogRepository, $campaignRepository) {
                return match ($name) {
                    'wolf-memberships.request' => $requestRepository,
                    'wolf-memberships.request_log' => $requestLogRepository,
                    'wolf-memberships.campaign' => $campaignRepository,
                    default => throw new \InvalidArgumentException('Unexpected repository ' . $name),
                };
            });

        return $entityManager;
    }
}
