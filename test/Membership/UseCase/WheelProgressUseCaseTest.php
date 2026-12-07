<?php

declare(strict_types=1);

namespace App\Test\Membership\UseCase;

use App\Core\Db\Db;
use App\Membership\UseCase\WheelProgressInput;
use App\Membership\UseCase\WheelProgressUseCase;
use PHPUnit\Framework\TestCase;

final class WheelProgressUseCaseTest extends TestCase
{
    public function testGroupsTheAssignmentsByMember(): void
    {
        $db = $this->createMock(Db::class);
        $db->expects($this->once())
            ->method('rows')
            ->with($this->stringContains('s.campaign_id = 3'))
            ->willReturn([
                $this->row(1, 'Alice', 'Martin', 10, 1, '2025-06-07'),
                $this->row(1, 'Alice', 'Martin', 11, 2, null),
                $this->row(2, 'Bruno', 'Petit', null, null, null),
                $this->row(3, 'Chloé', 'Roux', 12, 1, '0000-00-00'),
            ]);

        $output = (new WheelProgressUseCase($db))->execute(new WheelProgressInput(campaignId: 3));

        $this->assertSame([
            [
                'member_id' => 1,
                'firstname' => 'Alice',
                'lastname' => 'Martin',
                'assignments' => [
                    ['id' => 10, 'wheel_id' => 1, 'assigned_at' => mktime(0, 0, 0, 6, 7, 2025)],
                    ['id' => 11, 'wheel_id' => 2, 'assigned_at' => null],
                ],
            ],
            [
                'member_id' => 2,
                'firstname' => 'Bruno',
                'lastname' => 'Petit',
                'assignments' => [],
            ],
            [
                'member_id' => 3,
                'firstname' => 'Chloé',
                'lastname' => 'Roux',
                'assignments' => [
                    ['id' => 12, 'wheel_id' => 1, 'assigned_at' => null],
                ],
            ],
        ], $output->items);
    }

    private function row(int $memberId, string $firstname, string $lastname, ?int $assignmentId, ?int $wheelId, ?string $assignedAt): object
    {
        return (object) [
            'member_id' => (string) $memberId,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'assignment_id' => $assignmentId === null ? null : (string) $assignmentId,
            'wheel_id' => $wheelId === null ? null : (string) $wheelId,
            'assigned_at' => $assignedAt,
        ];
    }
}
