<?php

declare(strict_types=1);

namespace App\Test\Membership\UseCase;

use App\Core\Config\Parameters;
use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Membership\UseCase\Request\GetUserRequestsInput;
use App\Membership\UseCase\Request\GetUserRequestsUseCase;
use PHPUnit\Framework\TestCase;

final class GetUserRequestsUseCaseTest extends TestCase
{
    private function useCase(EntityRepositoryInterface $requests, ?EntityRepositoryInterface $campaigns = null): GetUserRequestsUseCase
    {
        $campaigns ??= $this->createMock(EntityRepositoryInterface::class);
        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturnMap([
            ['wolf-memberships.request', $requests],
            ['wolf-memberships.campaign', $campaigns],
        ]);

        $parameters = $this->createMock(Parameters::class);
        $parameters->method('get')->willReturnMap([
            ['site_membership_request_payment_url', 'https://site/pay'],
            ['site_membership_request_edit_url', 'https://site/edit'],
        ]);

        return new GetUserRequestsUseCase($entityManager, $parameters);
    }

    public function testNoVerifiedEmailReturnsNothing(): void
    {
        $requests = $this->createMock(EntityRepositoryInterface::class);
        $requests->expects($this->never())->method('find');

        $this->assertSame(['items' => []], $this->useCase($requests)->execute(new GetUserRequestsInput(email: null)));
    }

    public function testListsRequestsOfTheEmailWithLinksByStatus(): void
    {
        $requests = $this->createMock(EntityRepositoryInterface::class);
        $requests->expects($this->once())->method('find')
            ->with(['email' => ['eq' => 'jo@example.com']], $this->anything())
            ->willReturn([
                (object) [
                    'id' => 3, 'status' => 'approved', 'total_amount' => 12000, 'created_at' => 100,
                    'campaign_id' => 5, 'token' => 'tok3',
                    'data' => (object) ['participants' => [(object) ['firstname' => 'Lou', 'lastname' => 'Jo', 'birthdate' => '2015-01-01']]],
                ],
                (object) [
                    'id' => 2, 'status' => 'rejected', 'total_amount' => 0, 'created_at' => 50,
                    'campaign_id' => 5, 'token' => 'tok2', 'data' => null,
                ],
                (object) [
                    'id' => 1, 'status' => 'paid', 'total_amount' => 9000, 'created_at' => 10,
                    'campaign_id' => 4, 'token' => 'tok1', 'data' => null,
                ],
            ]);

        $campaigns = $this->createMock(EntityRepositoryInterface::class);
        $campaigns->method('findByIds')->willReturn([
            (object) ['id' => 5, 'title' => 'Saison 2026', 'start_date' => 1, 'end_date' => 2],
        ]);

        $items = $this->useCase($requests, $campaigns)->execute(new GetUserRequestsInput(email: 'jo@example.com'))['items'];

        $this->assertCount(3, $items);
        $this->assertSame('https://site/pay?campaign_id=5&request_id=3&token=tok3', $items[0]['payment_url']);
        $this->assertNull($items[0]['edit_url']);
        $this->assertSame([['firstname' => 'Lou', 'lastname' => 'Jo']], $items[0]['participants']);
        $this->assertSame('Saison 2026', $items[0]['campaign']['title']);

        $this->assertSame('https://site/edit?campaign_id=5&request_id=2&token=tok2', $items[1]['edit_url']);
        $this->assertNull($items[1]['payment_url']);

        $this->assertNull($items[2]['payment_url']);
        $this->assertNull($items[2]['edit_url']);
        $this->assertNull($items[2]['campaign']);
        $this->assertArrayNotHasKey('token', $items[2]);
    }
}
