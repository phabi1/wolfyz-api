<?php

declare(strict_types=1);

namespace App\Test\Membership\Request;

use App\Core\Watchdog\WatchdogService;
use App\Membership\Request\RequestNotifications;
use App\Notification\NotificationClient;
use App\Notification\NotificationException;
use PHPUnit\Framework\TestCase;

final class RequestNotificationsTest extends TestCase
{
    private object $campaign;

    private object $request;

    protected function setUp(): void
    {
        $this->campaign = (object) ['id' => 5, 'title' => 'Saison 2026'];
        $this->request = (object) ['id' => 8, 'firstname' => 'Alice', 'lastname' => 'Martin', 'email' => 'alice@example.com'];
    }

    public function testNotifiesTheUsersWhoProcessTheRequests(): void
    {
        $client = $this->client(true);
        $client->expects(self::once())->method('publish')->with([
            'idempotency_key' => 'membership-request-8-new',
            'type' => 'membership.request.new',
            'permission' => 'membership.request.edit',
            'title' => 'Nouvelle demande d’adhésion',
            'body' => 'Alice Martin a déposé une demande pour Saison 2026.',
            'link' => '/membership/campaign/5/requests/8',
            'data' => ['campaign_id' => 5, 'request_id' => 8],
            'group' => 'membership-request-8',
        ])->willReturn(['success' => true]);

        (new RequestNotifications($client))->newRequest($this->campaign, $this->request);
    }

    public function testNotifiesEachChangeOfARequest(): void
    {
        $client = $this->client(true);
        $client->expects(self::once())->method('publish')->with([
            'idempotency_key' => 'membership-request-8-updated-31',
            'type' => 'membership.request.updated',
            'permission' => 'membership.request.edit',
            'title' => 'Demande d’adhésion modifiée',
            'body' => 'Alice Martin a modifié sa demande pour Saison 2026.',
            'link' => '/membership/campaign/5/requests/8',
            'data' => ['campaign_id' => 5, 'request_id' => 8],
            'group' => 'membership-request-8',
        ])->willReturn(['success' => true]);

        (new RequestNotifications($client))->updatedRequest($this->campaign, $this->request, 31);
    }

    public function testNothingWithoutNotificationsService(): void
    {
        $client = $this->client(false);
        $client->expects(self::never())->method('publish');

        (new RequestNotifications($client))->newRequest($this->campaign, $this->request);
    }

    public function testAFailureIsLoggedNotThrown(): void
    {
        $client = $this->client(true);
        $client->method('publish')->willThrowException(new NotificationException('Notifications service unreachable', 0, null, true));
        $watchdog = $this->createMock(WatchdogService::class);
        $watchdog->expects(self::once())->method('error')->with(self::stringContains('membership.request.new failed: Notifications service unreachable'), ['request_id' => 8]);

        $notifications = new RequestNotifications($client);
        $notifications->setWatchdogService($watchdog);
        $notifications->newRequest($this->campaign, $this->request);
    }

    public function testWithdrawsTheNotificationsOfAProcessedRequest(): void
    {
        $client = $this->client(true);
        $client->expects(self::once())->method('deleteGroup')->with('membership-request-8')->willReturn(2);

        (new RequestNotifications($client))->withdraw($this->request);
    }

    public function testAFailedWithdrawalIsLoggedNotThrown(): void
    {
        $client = $this->client(true);
        $client->method('deleteGroup')->willThrowException(new NotificationException('Notifications service: 500 InternalError: Internal error', 500));
        $watchdog = $this->createMock(WatchdogService::class);
        $watchdog->expects(self::once())->method('error')->with(self::stringContains('Withdrawal of the notifications failed'), ['request_id' => 8]);

        $notifications = new RequestNotifications($client);
        $notifications->setWatchdogService($watchdog);
        $notifications->withdraw($this->request);
    }

    public function testNoWithdrawalWithoutNotificationsService(): void
    {
        $client = $this->client(false);
        $client->expects(self::never())->method('deleteGroup');

        (new RequestNotifications($client))->withdraw($this->request);
    }

    private function client(bool $configured): NotificationClient&\PHPUnit\Framework\MockObject\MockObject
    {
        $client = $this->createMock(NotificationClient::class);
        $client->method('isConfigured')->willReturn($configured);

        return $client;
    }
}
