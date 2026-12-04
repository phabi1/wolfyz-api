<?php

declare(strict_types=1);

namespace App\Test\Membership\Listener;

use App\Core\UseCase\UseCaseBus;
use App\Membership\Event\RequestStatusChangedEvent;
use App\Membership\Listener\RequestStatusChangedListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequestStatusChangedListenerTest extends TestCase
{
    public function testApprovedRequestIsConvertedToSubscriptions(): void
    {
        $useCaseBus = $this->createMock(UseCaseBus::class);
        $useCaseBus->expects(self::once())
            ->method('execute')
            ->with('wolf-memberships.convert_request_to_subscriptions', [
                'campaign_id' => 5,
                'request_id' => 1,
            ]);

        (new RequestStatusChangedListener($useCaseBus))->onStatusChanged(
            new RequestStatusChangedEvent((object) ['id' => 1, 'campaign_id' => 5], 'approved')
        );
    }

    #[DataProvider('statusProvider')]
    public function testOtherStatusesDoNothing(string $status): void
    {
        $useCaseBus = $this->createMock(UseCaseBus::class);
        $useCaseBus->expects(self::never())->method('execute');

        (new RequestStatusChangedListener($useCaseBus))->onStatusChanged(
            new RequestStatusChangedEvent((object) ['id' => 1, 'campaign_id' => 5], $status)
        );
    }

    public static function statusProvider(): array
    {
        return [
            'pending' => ['pending'],
            'rejected' => ['rejected'],
            'cancelled' => ['cancelled'],
            'paid' => ['paid'],
            'unknown' => ['unknown'],
        ];
    }
}
