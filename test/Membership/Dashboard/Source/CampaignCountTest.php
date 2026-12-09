<?php

declare(strict_types=1);

namespace App\Test\Membership\Dashboard\Source;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Membership\Dashboard\Source\CampaignCount;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CampaignCountTest extends TestCase
{
    public function testCountOfTheCampaign(): void
    {
        $repository = $this->createMock(EntityRepositoryInterface::class);
        $repository->expects(self::once())->method('count')->with(['campaign_id' => ['eq' => 3]])->willReturn(12);
        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->with('wolf-memberships.lesson')->willReturn($repository);

        self::assertSame(['value' => 12], (new CampaignCount($entityManager, 'wolf-memberships.lesson'))->source(['campaign_id' => '3']));
    }

    public function testCountFilteredOnTheAllowedFields(): void
    {
        $repository = $this->createMock(EntityRepositoryInterface::class);
        $repository->expects(self::once())->method('count')
            ->with(['campaign_id' => ['eq' => 3], 'status' => ['eq' => 'paid']])
            ->willReturn(4);
        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturn($repository);

        $source = new CampaignCount($entityManager, 'wolf-memberships.request', ['status', 'type']);
        // Not allowed or empty: ignored
        self::assertSame(['value' => 4], $source->source(['campaign_id' => '3', 'status' => 'paid', 'type' => '', 'user_id' => 'x']));
    }

    public function testFiltersOfTheSourceOnly(): void
    {
        $repository = $this->createMock(EntityRepositoryInterface::class);
        $repository->expects(self::once())->method('count')->with(['campaign_id' => ['eq' => 3]])->willReturn(9);
        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturn($repository);

        self::assertSame(['value' => 9], (new CampaignCount($entityManager, 'wolf-memberships.lesson'))->source(['campaign_id' => '3', 'status' => 'paid']));
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function invalidParams(): array
    {
        return [
            'none' => [[]],
            'not a number' => [['campaign_id' => 'abc']],
            'zero' => [['campaign_id' => '0']],
        ];
    }

    #[DataProvider('invalidParams')]
    public function testCampaignRequired(array $params): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CampaignCount($this->createMock(EntityManager::class), 'wolf-memberships.lesson'))->source($params);
    }
}
