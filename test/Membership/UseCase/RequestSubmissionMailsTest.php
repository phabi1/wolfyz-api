<?php

declare(strict_types=1);

namespace App\Test\Membership\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Membership\Request\RequestMails;
use App\Membership\Request\RequestNotifications;
use App\Membership\UseCase\Request\RegisterToCampaignInput;
use App\Membership\UseCase\Request\RegisterToCampaignUseCase;
use App\Membership\UseCase\Request\UpdateRequestInput;
use App\Membership\UseCase\Request\UpdateRequestUseCase;
use PHPUnit\Framework\TestCase;

/** Submitting or updating a membership request sends both request mails. */
final class RequestSubmissionMailsTest extends TestCase
{
    private EntityRepositoryInterface $campaigns;

    private EntityRepositoryInterface $requests;

    private EntityRepositoryInterface $logs;

    private EntityManager $entityManager;

    private object $campaign;

    private object $request;

    protected function setUp(): void
    {
        $this->campaigns = $this->createMock(EntityRepositoryInterface::class);
        $this->requests = $this->createMock(EntityRepositoryInterface::class);
        $this->logs = $this->createMock(EntityRepositoryInterface::class);
        $this->entityManager = $this->createMock(EntityManager::class);
        $this->entityManager->method('getRepository')->willReturnCallback(fn (string $name) => match ($name) {
            'wolf-memberships.campaign' => $this->campaigns,
            'wolf-memberships.request' => $this->requests,
            'wolf-memberships.request_log' => $this->logs,
        });
        $this->campaign = (object) ['id' => 5, 'title' => 'Saison 2026', 'registration_start' => null, 'registration_end' => null];
        $this->request = (object) ['id' => 8, 'token' => 'req-token', 'status' => 'pending', 'email' => 'alice@example.com'];
        $this->campaigns->method('findById')->with(5)->willReturn($this->campaign);
    }

    public function testRegisteringSendsTheConfirmationAndTheNotice(): void
    {
        $this->requests->method('insert')->willReturn($this->request);
        $notifications = $this->createMock(RequestNotifications::class);
        $notifications->expects(self::once())->method('newRequest')->with($this->campaign, $this->request);
        $useCase = new RegisterToCampaignUseCase($this->entityManager, $this->expectMails(), $notifications);

        self::assertSame(8, $useCase->execute(new RegisterToCampaignInput(...$this->params()))->requestId);
    }

    public function testUpdatingSendsTheConfirmationAndTheNotice(): void
    {
        $this->requests->method('findById')->with(8)->willReturn($this->request);
        $this->requests->method('update')->willReturn($this->request);
        $this->logs->method('insert')->willReturn((object) ['id' => 31]);
        $notifications = $this->createMock(RequestNotifications::class);
        $notifications->expects(self::once())->method('updatedRequest')->with($this->campaign, $this->request, 31);
        $useCase = new UpdateRequestUseCase($this->entityManager, $this->expectMails(), $notifications);

        self::assertSame(8, $useCase->execute(new UpdateRequestInput(...['requestId' => 8, 'token' => 'req-token'] + $this->params()))->requestId);
    }

    private function expectMails(): RequestMails
    {
        $mails = $this->createMock(RequestMails::class);
        $mails->expects(self::once())->method('sendConfirmation')->with($this->campaign, $this->request)->willReturn(true);
        $mails->expects(self::once())->method('sendNewRequest')->with($this->campaign, $this->request)->willReturn(true);

        return $mails;
    }

    private function params(): array
    {
        return [
            'campaignId' => 5,
            'contact' => ['firstname' => 'Alice', 'lastname' => 'Martin', 'email' => 'alice@example.com', 'phone' => null],
            'data' => [],
        ];
    }
}
