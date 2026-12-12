<?php

declare(strict_types=1);

namespace App\Test\Membership\Controller;

use App\Core\Entity\Definition\Definition;
use App\Core\Entity\Definition\Field;
use App\Core\Entity\Definition\Relation;
use App\Core\Entity\EntityServiceInterface;
use App\Membership\Controller\MemberController;
use App\Membership\UseCase\Member\ExistsMemberOutput;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * A member is sent with what its callers use, not its whole record.
 */
final class MemberControllerTest extends TestCase
{
    public function testTheExistsCheckOnlySendsWhatIsShownOfTheMember(): void
    {
        $found = (object) [
            'id' => 3,
            'firstname' => 'Alex',
            'lastname' => 'Martin',
            'birthdate' => 946684800,
            'phone' => '0600000000',
            'email' => 'alex@example.test',
            'address' => (object) ['city' => 'Nulle-Part'],
            'hash' => 'abc',
        ];
        $controller = new class (new ExistsMemberOutput(true, 3, $found, [])) extends MemberController {
            public function __construct(private ExistsMemberOutput $result)
            {
            }

            public function __call($method, $args)
            {
                return match ($method) {
                    'useCaseBus' => $this->result,
                    'serialize' => $args[0],
                    default => parent::__call($method, $args),
                };
            }
        };

        $request = Request::create('/exists', 'GET', [
            'lastname' => 'Martin',
            'firstname' => 'Alex',
            'birthdate' => '2000-01-01',
        ]);
        $output = $controller->dispatch('exists', $request);

        self::assertInstanceOf(ExistsMemberOutput::class, $output);
        self::assertTrue($output->exists);
        self::assertSame(3, $output->id);
        self::assertEquals(
            (object) ['id' => 3, 'firstname' => 'Alex', 'lastname' => 'Martin', 'birthdate' => 946684800],
            $output->member
        );
    }

    public function testAMemberIsSentWithoutItsSubscriptionsAndWheelAssignments(): void
    {
        $service = $this->createMock(EntityServiceInterface::class);
        $service->method('getDefinition')->willReturn(new Definition([
            'table' => 'wolf_memberships_member',
            'fields' => [
                'id' => ['type' => Field::TYPE_INTEGER],
                'firstname' => ['type' => Field::TYPE_STRING],
            ],
            'relations' => [
                'subscriptions' => [
                    'type' => Relation::TYPE_ONE_TO_MANY,
                    'target_entity' => 'wolf-memberships.subscription',
                    'options' => ['join_field' => 'member_id'],
                ],
                'wheel_assignments' => [
                    'type' => Relation::TYPE_ONE_TO_MANY,
                    'target_entity' => 'wolf-memberships.member_wheel_assignment',
                    'options' => ['join_field' => 'member_id'],
                ],
            ],
        ]));

        $controller = new class ($service) extends MemberController {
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

        $data = $controller->serializeEntity((object) [
            'id' => 3,
            'firstname' => 'Alex',
            'subscriptions' => [(object) ['id' => 5]],
            'wheel_assignments' => [(object) ['id' => 7]],
        ]);

        self::assertSame(['id' => 3, 'firstname' => 'Alex'], $data);
    }
}
