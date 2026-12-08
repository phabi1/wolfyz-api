<?php

namespace App\Test\Membership\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Membership\UseCase\Request\SetPassSportStatusInput;
use App\Membership\UseCase\Request\SetPassSportStatusUseCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SetPassSportStatusUseCaseTest extends TestCase
{
    /** @var array<int, array{0: int, 1: array<string, mixed>}> */
    private array $updates = [];

    public function testValidatesTheCodeOfTheParticipant(): void
    {
        $res = $this->useCase($this->request('pending'))->execute(new SetPassSportStatusInput(3, 7, 1, 'validated'));

        $this->assertSame('validated', $res->status);
        $this->assertCount(1, $this->updates);
        [$id, $values] = $this->updates[0];
        $this->assertSame(7, $id);
        $this->assertSame('validated', $values['data']['participants'][1]['pass_sport_status']);
        $this->assertSame('Alice', $values['data']['participants'][0]['firstname']);
        $this->assertNull($values['data']['participants'][0]['pass_sport_status']);
    }

    /**
     * @return iterable<string, array{0: string, 1: int, 2: string, 3: int}>
     */
    public static function refusedCases(): iterable
    {
        yield 'unknown status' => ['pending', 1, 'pending', 3];
        yield 'participant without code' => ['pending', 0, 'validated', 3];
        yield 'missing participant' => ['pending', 5, 'validated', 3];
        yield 'approved request' => ['approved', 1, 'validated', 3];
        yield 'other campaign' => ['pending', 1, 'validated', 4];
    }

    #[DataProvider('refusedCases')]
    public function testRefused(string $requestStatus, int $index, string $status, int $campaignId): void
    {
        $this->expectException(\InvalidArgumentException::class);

        try {
            $this->useCase($this->request($requestStatus))->execute(new SetPassSportStatusInput($campaignId, 7, $index, $status));
        } finally {
            $this->assertSame([], $this->updates);
        }
    }

    private function request(string $status): \stdClass
    {
        return (object) [
            'id' => 7,
            'campaign_id' => 3,
            'status' => $status,
            'data' => (object) ['participants' => [
                (object) ['firstname' => 'Alice', 'pass_sport_code' => null, 'pass_sport_status' => null],
                (object) ['firstname' => 'Bob', 'pass_sport_code' => 'AB12', 'pass_sport_status' => 'pending'],
            ]],
        ];
    }

    private function useCase(\stdClass $request): SetPassSportStatusUseCase
    {
        $repository = $this->createMock(EntityRepositoryInterface::class);
        $repository->method('findById')->willReturnCallback(fn ($id) => (int) $id === 7 ? $request : null);
        $repository->method('update')->willReturnCallback(function ($id, array $values) use ($request) {
            $this->updates[] = [$id, $values];

            return $request;
        });
        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturn($repository);

        return new SetPassSportStatusUseCase($entityManager);
    }
}
