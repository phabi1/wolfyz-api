<?php

declare(strict_types=1);

namespace App\Test\Membership\Dashboard\Source;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Core\UseCase\UseCaseBus;
use App\Membership\Dashboard\Source\GetPeriodsForPrint;
use App\Membership\Dashboard\Source\LatestRequests;
use App\Membership\Dashboard\Source\LessonsCompletude;
use App\Membership\Dashboard\Source\SubscriptionsByAge;
use App\Membership\Dashboard\Source\SubscriptionsByGender;
use App\Membership\Entity\Repository\SubscriptionEntityRepositoryInterface;
use App\Membership\UseCase\GetLessonsCompletudeInput;
use App\Membership\UseCase\GetLessonsCompletudeOutput;
use App\Dashboard\Source\SourceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Sources of the campaign dashboard widgets: only what the widget shows.
 */
final class MembershipSourcesTest extends TestCase
{
    public function testSubscriptionsByGender(): void
    {
        $subscriptions = $this->createMock(SubscriptionEntityRepositoryInterface::class);
        $subscriptions->expects(self::once())->method('countByGender')->with(3)
            ->willReturn(['male' => 4, 'female' => 6, 'other' => 0]);

        $source = new SubscriptionsByGender($this->entityManager(['wolf-memberships.subscription' => $subscriptions]));

        self::assertSame(['counts' => ['male' => 4, 'female' => 6, 'other' => 0]], $source->source(['campaign_id' => '3']));
    }

    public function testSubscriptionsByAgeAtTheStartOfTheCampaign(): void
    {
        $campaigns = $this->createMock(EntityRepositoryInterface::class);
        $campaigns->method('findById')->with(3)->willReturn((object) ['id' => 3, 'start_date' => mktime(12, 0, 0, 9, 1, 2026)]);
        $subscriptions = $this->createMock(SubscriptionEntityRepositoryInterface::class);
        $subscriptions->expects(self::once())->method('countByAge')
            ->with(3, self::callback(fn (\DateTimeInterface $date) => $date->format('Y-m-d') === '2026-09-01'))
            ->willReturn(['ages' => [8 => 2, 12 => 1], 'unknown' => 1]);

        $source = new SubscriptionsByAge($this->entityManager([
            'wolf-memberships.campaign' => $campaigns,
            'wolf-memberships.subscription' => $subscriptions,
        ]));
        $data = $source->source(['campaign_id' => '3']);

        self::assertSame('2026-09-01', $data['reference_date']);
        self::assertEquals((object) [8 => 2, 12 => 1], $data['ages']);
        self::assertSame(1, $data['unknown']);
    }

    public function testSubscriptionsByAgeOfAnUnknownCampaign(): void
    {
        $campaigns = $this->createMock(EntityRepositoryInterface::class);
        $campaigns->method('findById')->willReturn(null);

        $this->expectException(\InvalidArgumentException::class);
        (new SubscriptionsByAge($this->entityManager(['wolf-memberships.campaign' => $campaigns])))->source(['campaign_id' => '3']);
    }

    public function testLatestRequestsMostRecentFirstWithOnlyWhatIsShown(): void
    {
        $requests = $this->createMock(EntityRepositoryInterface::class);
        $requests->expects(self::once())->method('find')
            ->with(['campaign_id' => ['eq' => 3]], [
                'sort' => 'updated_at',
                'order' => 'desc',
                'limit' => LatestRequests::LIMIT,
                'fields' => ['id', 'firstname', 'lastname', 'status', 'updated_at'],
            ])
            ->willReturn([
                (object) ['id' => 9, 'firstname' => 'Alex', 'lastname' => 'Martin', 'status' => 'paid', 'updated_at' => 1765000000],
                (object) ['id' => 4, 'firstname' => 'Sam', 'lastname' => 'Durand', 'status' => 'pending', 'updated_at' => null],
            ]);

        $source = new LatestRequests($this->entityManager(['wolf-memberships.request' => $requests]));

        self::assertSame(['items' => [
            ['id' => 9, 'firstname' => 'Alex', 'lastname' => 'Martin', 'status' => 'paid', 'updated_at' => 1765000000],
            ['id' => 4, 'firstname' => 'Sam', 'lastname' => 'Durand', 'status' => 'pending', 'updated_at' => null],
        ]], $source->source(['campaign_id' => '3']));
    }

    public function testPeriodsForPrint(): void
    {
        $periods = $this->createMock(EntityRepositoryInterface::class);
        $periods->expects(self::once())->method('find')
            ->with(['campaign_id' => ['eq' => 3]], ['fields' => ['id', 'title']])
            ->willReturn([(object) ['id' => 1, 'title' => 'Trimestre 1']]);

        $source = new GetPeriodsForPrint($this->entityManager(['wolf-memberships.period' => $periods]));

        self::assertSame(['periods' => [['id' => 1, 'title' => 'Trimestre 1']]], $source->source(['campaign_id' => '3']));
    }

    public function testLessonsCompletude(): void
    {
        $lessons = [['id' => 1, 'day' => 1, 'lesson_start' => 1, 'lesson_end' => 2, 'participant_max' => 10, 'participant_nb' => 4]];
        $bus = $this->createMock(UseCaseBus::class);
        $bus->expects(self::once())->method('execute')
            ->with('wolf-memberships.get_lessons_completude', self::callback(fn (GetLessonsCompletudeInput $input) => $input->campaignId === 3))
            ->willReturn(new GetLessonsCompletudeOutput($lessons));

        self::assertSame(['lessons' => $lessons], (new LessonsCompletude($bus))->source(['campaign_id' => '3']));
    }

    /** @return array<string, array{0: string}> */
    public static function sources(): array
    {
        return [
            'gender' => [SubscriptionsByGender::class],
            'age' => [SubscriptionsByAge::class],
            'latest requests' => [LatestRequests::class],
            'periods' => [GetPeriodsForPrint::class],
            'lessons' => [LessonsCompletude::class],
        ];
    }

    #[DataProvider('sources')]
    public function testCampaignRequired(string $class): void
    {
        $dependency = $class === LessonsCompletude::class
            ? $this->createMock(UseCaseBus::class)
            : $this->createMock(EntityManager::class);
        /** @var SourceInterface $source */
        $source = new $class($dependency);

        $this->expectException(\InvalidArgumentException::class);
        $source->source(['campaign_id' => 'abc']);
    }

    /** @param array<string, object> $repositories */
    private function entityManager(array $repositories): EntityManager
    {
        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturnCallback(fn (string $name) => $repositories[$name]);
        return $entityManager;
    }
}
