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
 * A one-to-one relation is read from the join field of the entity itself:
 * each wheel assignment gets its own wheel.
 */
final class EntityServiceOneToOneTest extends TestCase
{
    /** @var list<string> */
    private array $queries = [];

    public function testEachEntityGetsTheEntityOfItsJoinField(): void
    {
        $handler = new class ($this->queries) {
            public string $prefix = '';

            /** @param list<string> $queries */
            public function __construct(private array &$queries)
            {
            }

            /** @return list<object> */
            public function fetchAll(string $sql): array
            {
                $this->queries[] = $sql;
                // The ids of the related entities as the database gives them: integers
                return [
                    (object) ['id' => '13', 'wheel_id' => '1', 'wheel_ids' => 1],
                    (object) ['id' => '14', 'wheel_id' => '2', 'wheel_ids' => 2],
                    (object) ['id' => '15', 'wheel_id' => '3', 'wheel_ids' => 3],
                ];
            }

            public function escape(string $value): string
            {
                return '"' . $value . '"';
            }
        };
        $db = new Db($handler);

        $assignments = $this->createMock(EntityRepositoryInterface::class);
        $assignments->method('getDefinition')->willReturn(new Definition([
            'table' => 'wolf_memberships_wheel_assignment',
            'fields' => [
                'id' => ['type' => Field::TYPE_INTEGER],
                'wheel_id' => ['type' => Field::TYPE_INTEGER],
            ],
            'relations' => [
                'wheel' => [
                    'type' => Relation::TYPE_ONE_TO_ONE,
                    'target_entity' => 'wolf-memberships.wheel',
                    'options' => ['join_field' => 'wheel_id'],
                ],
            ],
        ]));
        $assignments->method('unserialize')->willReturnCallback(
            fn (object $row) => (object) ['id' => (int) $row->id, 'wheel_id' => (int) $row->wheel_id]
        );

        $wheels = $this->createMock(EntityRepositoryInterface::class);
        $wheels->method('getDefinition')->willReturn(new Definition([
            'table' => 'wolf_memberships_wheel',
            'fields' => ['id' => ['type' => Field::TYPE_INTEGER]],
        ]));
        $wheels->expects(self::once())->method('findByIds')
            ->with(['1', '2', '3'])
            ->willReturn([
                (object) ['id' => 1, 'title' => 'Jaune'],
                (object) ['id' => 2, 'title' => 'Verte'],
                (object) ['id' => 3, 'title' => 'Bleue'],
            ]);

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getDb')->willReturn($db);
        $entityManager->method('getRepository')->willReturnMap([
            ['wolf-memberships.member_wheel_assignment', $assignments],
            ['wolf-memberships.wheel', $wheels],
        ]);

        $service = new class ($entityManager) extends EntityService {
            /** @param list<int> $ids */
            public function load(array $ids): array
            {
                return $this->loadByIds($ids);
            }
        };
        $service->setEntityName('wolf-memberships.member_wheel_assignment');

        $items = $service->load([13, 14, 15]);

        self::assertSame(['Jaune', 'Verte', 'Bleue'], array_map(fn ($item) => $item->wheel->title, $items));
        self::assertCount(1, $this->queries);
        self::assertStringContainsString('a1.wheel_id AS wheel_ids', $this->queries[0]);
        self::assertStringNotContainsString('JOIN', $this->queries[0]);
        self::assertStringNotContainsString('GROUP_CONCAT', $this->queries[0]);
    }
}
