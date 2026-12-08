<?php

declare(strict_types=1);

namespace App\Test\Membership\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Entity\Exception\EntityNotFoundException;
use App\Membership\Entity\Repository\SessionEntityRepositoryInterface;
use App\Membership\UseCase\Request\GetRegistrationInput;
use App\Membership\UseCase\Request\GetRegistrationUseCase;
use PHPUnit\Framework\TestCase;

final class GetRegistrationUseCaseTest extends TestCase
{
    public function testUnknownCampaignThrowsNotFound(): void
    {
        $campaigns = $this->createMock(EntityRepositoryInterface::class);
        $campaigns->method('findById')->with(999)->willReturn(null);

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturnMap([
            ['wolf-memberships.campaign', $campaigns],
            ['wolf-memberships.lesson', $this->createMock(EntityRepositoryInterface::class)],
            ['wolf-memberships.session', $this->createMock(SessionEntityRepositoryInterface::class)],
            ['wolf-memberships.request', $this->createMock(EntityRepositoryInterface::class)],
        ]);

        // The kernel answers this exception with a 404 (it was a 500)
        $this->expectException(EntityNotFoundException::class);
        $this->expectExceptionMessage('Campaign not found.');

        (new GetRegistrationUseCase($entityManager))->execute(new GetRegistrationInput(campaignId: 999, requestId: 0, token: null));
    }
}
