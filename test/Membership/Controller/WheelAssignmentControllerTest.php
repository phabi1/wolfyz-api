<?php

declare(strict_types=1);

namespace App\Test\Membership\Controller;

use App\Core\Entity\Definition\Definition;
use App\Core\Entity\Definition\Field;
use App\Core\Entity\Definition\Relation;
use App\Core\Entity\EntityServiceInterface;
use App\Membership\Controller\WheelAssignmentController;
use PHPUnit\Framework\TestCase;

/**
 * A wheel assignment is sent with its wheel, never with the member's record.
 */
final class WheelAssignmentControllerTest extends TestCase
{
    public function testTheMemberIsNotSerialized(): void
    {
        $service = $this->createMock(EntityServiceInterface::class);
        $service->method('getDefinition')->willReturn(new Definition([
            'table' => 'wolf_memberships_wheel_assignment',
            'fields' => [
                'id' => ['type' => Field::TYPE_INTEGER],
                'member_id' => ['type' => Field::TYPE_INTEGER],
                'wheel_id' => ['type' => Field::TYPE_INTEGER],
                'assigned_at' => ['type' => Field::TYPE_STRING],
            ],
            'relations' => [
                'member' => [
                    'type' => Relation::TYPE_ONE_TO_ONE,
                    'target_entity' => 'wolf-memberships.member',
                    'options' => ['join_field' => 'member_id'],
                ],
                'wheel' => [
                    'type' => Relation::TYPE_ONE_TO_ONE,
                    'target_entity' => 'wolf-memberships.wheel',
                    'options' => ['join_field' => 'wheel_id'],
                ],
            ],
        ]));

        $controller = new class ($service) extends WheelAssignmentController {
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

        $wheel = (object) ['id' => 2, 'name' => 'Verte'];
        $data = $controller->serializeEntity((object) [
            'id' => 7,
            'member_id' => 3,
            'wheel_id' => 2,
            'assigned_at' => '2026-10-01',
            'member' => (object) ['id' => 3, 'firstname' => 'Alex', 'phone' => '0600000000'],
            'wheel' => $wheel,
        ]);

        self::assertSame(
            ['id' => 7, 'member_id' => 3, 'wheel_id' => 2, 'assigned_at' => '2026-10-01', 'wheel' => $wheel],
            $data
        );
    }
}
