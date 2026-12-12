<?php

declare(strict_types=1);

namespace App\Test\Membership\Listener;

use App\Membership\Event\RequestStatusChangedEvent;
use App\Membership\Listener\RequestProcessedNotificationsListener;
use App\Membership\Request\RequestNotifications;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequestProcessedNotificationsListenerTest extends TestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function statuses(): iterable
    {
        yield 'approved' => ['approved', true];
        yield 'rejected' => ['rejected', true];
        yield 'paid' => ['paid', true];
        yield 'cancelled' => ['cancelled', true];
        yield 'pending' => ['pending', false];
    }

    #[DataProvider('statuses')]
    public function testWithdrawsOnceTheRequestIsProcessed(string $status, bool $withdrawn): void
    {
        $request = (object) ['id' => 8, 'campaign_id' => 5];
        $notifications = $this->createMock(RequestNotifications::class);
        $notifications->expects($withdrawn ? self::once() : self::never())->method('withdraw')->with($request);

        (new RequestProcessedNotificationsListener($notifications))->onStatusChanged(new RequestStatusChangedEvent($request, $status));
    }
}
