<?php

declare(strict_types=1);

namespace App\Test\Core\Entity;

use App\Core\Db\Db;
use App\Core\Entity\Definition\Definition;
use App\Core\Entity\Definition\Field;
use App\Core\Entity\Definition\Relation;
use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\Entity\EntityService;
use PHPUnit\Framework\TestCase;

/**
 * The fields asked for a related entity are only its own visible fields,
 * plus its id: the names come from the request and go into the query.
 */
final class EntityServiceRelationFieldsTest extends TestCase
{
    public function testOnlyKnownFieldsAndTheIdAreReadFromTheRelatedEntity(): void
    {
        $handler = new class () {
            public string $prefix = '';

            /** @return list<object> */
            public function fetchAll(string $sql): array
            {
                return [(object) ['id' => '5', 'member_id' => '3', 'member_ids' => 3]];
            }

            public function escape(string $value): string
            {
                return '"' . $value . '"';
            }
        };

        $subscriptions = $this->createMock(EntityRepositoryInterface::class);
        $subscriptions->method('getDefinition')->willReturn(new Definition([
            'table' => 'wolf_memberships_subscription',
            'fields' => [
                'id' => ['type' => Field::TYPE_INTEGER],
                'member_id' => ['type' => Field::TYPE_INTEGER],
            ],
            'relations' => [
                'member' => [
                    'type' => Relation::TYPE_ONE_TO_ONE,
                    'target_entity' => 'wolf-memberships.member',
                    'options' => ['join_field' => 'member_id'],
                ],
            ],
        ]));
        $subscriptions->method('unserialize')->willReturnCallback(
            fn (object $row) => (object) ['id' => (int) $row->id]
        );

        $members = $this->createMock(EntityRepositoryInterface::class);
        $members->method('getDefinition')->willReturn(new Definition([
            'table' => 'wolf_memberships_member',
            'fields' => [
                'id' => ['type' => Field::TYPE_INTEGER],
                'firstname' => ['type' => Field::TYPE_STRING],
                'lastname' => ['type' => Field::TYPE_STRING],
                'secret' => ['type' => Field::TYPE_STRING, 'hidden' => true],
            ],
        ]));
        $members->expects(self::once())->method('findByIds')
            ->with(['3'], ['fields' => ['id', 'firstname', 'lastname']])
            ->willReturn([(object) ['id' => 3, 'firstname' => 'Alex', 'lastname' => 'Martin']]);

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getDb')->willReturn(new Db($handler));
        $entityManager->method('getRepository')->willReturnMap([
            ['wolf-memberships.subscription', $subscriptions],
            ['wolf-memberships.member', $members],
        ]);

        $service = new class ($entityManager) extends EntityService {
            /**
             * @param list<int> $ids
             * @param list<string> $fields
             * @return list<object>
             */
            public function load(array $ids, array $fields): array
            {
                return $this->loadByIds($ids, $fields);
            }
        };
        $service->setEntityName('wolf-memberships.subscription');

        $items = $service->load([5], [
            'id',
            'member.firstname',
            'member.lastname',
            'member.secret',
            'member.(SELECT password FROM users)',
        ]);

        self::assertSame('Alex', $items[0]->member->firstname);
    }
}
