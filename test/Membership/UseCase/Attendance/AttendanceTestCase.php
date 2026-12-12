<?php

declare(strict_types=1);

namespace App\Test\Membership\UseCase\Attendance;

use App\Core\Db\Db;
use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Campaign 3 (2026-09-01 to 2027-06-30), lesson 7 on Wednesday with the
 * fictitious members 1 (Alice Martin) and 2 (Bruno Petit) enrolled, taught
 * by the account "coach-1" (Camille Coach) when $teachers is not changed.
 */
abstract class AttendanceTestCase extends TestCase
{
    /** @var array<string, EntityRepositoryInterface&MockObject> */
    protected array $repositories = [];

    protected EntityManager&MockObject $entityManager;

    protected Db&MockObject $db;

    protected ?\stdClass $occurrence = null;

    /** @var \stdClass[] */
    protected array $attendances = [];

    /** @var \stdClass[] teachers of the lesson 7 */
    protected array $teachers = [];

    protected function setUp(): void
    {
        $this->db = $this->createMock(Db::class);
        $this->entityManager = $this->createMock(EntityManager::class);
        $this->entityManager->method('getDb')->willReturn($this->db);

        foreach (['lesson', 'campaign', 'lesson_occurrence', 'attendance', 'session', 'member', 'lesson_teacher'] as $name) {
            $this->repositories[$name] = $this->createMock(EntityRepositoryInterface::class);
        }
        $this->entityManager->method('getRepository')->willReturnCallback(
            fn (string $name) => $this->repositories[substr($name, strlen('wolf-memberships.'))]
        );

        $this->repositories['lesson']->method('findById')->willReturnCallback(fn ($id) => (int) $id === 7 ? (object) [
            'id' => 7,
            'campaign_id' => 3,
            'title' => 'Débutants',
            'day' => 3,
            'lesson_start' => mktime(18, 0, 0, 1, 1, 2026),
            'lesson_end' => mktime(19, 0, 0, 1, 1, 2026),
        ] : null);
        $this->repositories['campaign']->method('findById')->willReturn((object) [
            'id' => 3,
            'start_date' => mktime(0, 0, 0, 9, 1, 2026),
            'end_date' => mktime(0, 0, 0, 6, 30, 2027),
        ]);
        $this->repositories['lesson_occurrence']->method('findOne')->willReturnCallback(fn () => $this->occurrence);
        $this->repositories['attendance']->method('find')->willReturnCallback(fn () => $this->attendances);
        $this->repositories['session']->method('find')->willReturn([
            (object) ['id' => 20, 'lesson_id' => 7, 'member_id' => 2],
            (object) ['id' => 21, 'lesson_id' => 7, 'member_id' => 1],
        ]);
        $this->teachers = [(object) ['id' => 60, 'lesson_id' => 7, 'user_id' => 'coach-1', 'name' => 'Camille Coach', 'email' => 'camille@example.com']];
        $this->repositories['lesson_teacher']->method('find')->willReturnCallback(fn () => $this->teachers);
        $this->repositories['member']->method('find')->willReturnCallback(function (array $filters) {
            $members = [
                1 => (object) ['id' => 1, 'firstname' => 'Alice', 'lastname' => 'Martin', 'avatar_url' => null, 'birthdate' => null],
                2 => (object) ['id' => 2, 'firstname' => 'Bruno', 'lastname' => 'Petit', 'avatar_url' => null, 'birthdate' => null],
                5 => (object) ['id' => 5, 'firstname' => 'Chloé', 'lastname' => 'Roux', 'avatar_url' => null, 'birthdate' => null],
            ];
            return array_values(array_intersect_key($members, array_flip($filters['id']['in'])));
        });
    }

    protected function occurrence(int $id, ?string $comment = null): \stdClass
    {
        return (object) ['id' => $id, 'lesson_id' => 7, 'campaign_id' => 3, 'date' => mktime(0, 0, 0, 12, 2, 2026), 'comment' => $comment];
    }

    protected function attendance(int $id, int $memberId, bool $present): \stdClass
    {
        return (object) ['id' => $id, 'occurrence_id' => 40, 'member_id' => $memberId, 'present' => $present];
    }
}
