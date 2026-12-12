<?php

declare(strict_types=1);

namespace App\Test\Membership\Controller;

use App\Core\Entity\Definition\Definition;
use App\Core\Entity\Definition\Field;
use App\Core\Entity\Definition\Relation;
use App\Core\Entity\EntityServiceInterface;
use App\Membership\Controller\SubscriptionController;
use PHPUnit\Framework\TestCase;

/**
 * A subscription is sent without its campaign, which the caller already has.
 */
final class SubscriptionSerializationTest extends TestCase
{
    public function testTheCampaignIsNotSerialized(): void
    {
        $service = $this->createMock(EntityServiceInterface::class);
        $service->method('getDefinition')->willReturn(new Definition([
            'table' => 'wolf_memberships_subscription',
            'fields' => [
                'id' => ['type' => Field::TYPE_INTEGER],
                'campaign_id' => ['type' => Field::TYPE_INTEGER],
                'member_id' => ['type' => Field::TYPE_INTEGER],
            ],
            'relations' => [
                'campaign' => [
                    'type' => Relation::TYPE_ONE_TO_ONE,
                    'target_entity' => 'wolf-memberships.campaign',
                    'options' => ['join_field' => 'campaign_id'],
                ],
                'member' => [
                    'type' => Relation::TYPE_ONE_TO_ONE,
                    'target_entity' => 'wolf-memberships.member',
                    'options' => ['join_field' => 'member_id'],
                ],
            ],
        ]));

        $controller = new class ($service) extends SubscriptionController {
            public function __construct(EntityServiceInterface $service)
            {
                $this->entityService = $service;
            }

            /** @return array<string, mixed> */
            public function serializeEntity(object $entity): array
            {
                return $this->serializeItem($entity);
            }
        };

        $member = (object) ['id' => 3, 'firstname' => 'Alex'];
        $data = $controller->serializeEntity((object) [
            'id' => 5,
            'campaign_id' => 2,
            'member_id' => 3,
            'campaign' => (object) ['id' => 2, 'title' => '2026-2027'],
            'member' => $member,
        ]);

        self::assertSame(['id' => 5, 'campaign_id' => 2, 'member_id' => 3, 'member' => $member], $data);
    }
}
