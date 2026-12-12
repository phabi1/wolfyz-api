<?php

namespace App\Membership\Request;

use App\Core\Watchdog\WatchdogAwareInterface;
use App\Core\Watchdog\WatchdogAwareTrait;
use App\Membership\Permissions;
use App\Notification\NotificationClient;

/**
 * In-app notifications (bell of the club app) about the membership requests,
 * through the notifications service, for the users who process the requests
 * (permission membership.request.edit), withdrawn once the request is
 * processed. Nothing is published while the service is not configured; a
 * failure is logged and never stops the request.
 */
class RequestNotifications implements WatchdogAwareInterface
{
    use WatchdogAwareTrait;

    public function __construct(private NotificationClient $notifications)
    {
    }

    /**
     * A new request arrived.
     */
    public function newRequest(object $campaign, object $request): void
    {
        $this->publish(
            $campaign,
            $request,
            'membership.request.new',
            // Published once, even if the registration is retried
            sprintf('membership-request-%d-new', $request->id),
            'Nouvelle demande d’adhésion',
            '%s a déposé une demande pour %s.',
        );
    }

    /**
     * The member changed their request (pending again).
     *
     * @param int|null $logId entry of the request log of this change: the
     *                        notification is published once per change
     */
    public function updatedRequest(object $campaign, object $request, ?int $logId): void
    {
        $this->publish(
            $campaign,
            $request,
            'membership.request.updated',
            $logId !== null ? sprintf('membership-request-%d-updated-%d', $request->id, $logId) : null,
            'Demande d’adhésion modifiée',
            '%s a modifié sa demande pour %s.',
        );
    }

    /**
     * The request was processed (approved, rejected, paid, cancelled): its
     * notifications leave every inbox.
     */
    public function withdraw(object $request): void
    {
        if (!$this->notifications->isConfigured()) {
            return;
        }

        try {
            $this->notifications->deleteGroup(self::group($request));
        } catch (\Throwable $e) {
            $this->logFailure('Withdrawal of the notifications', $request, $e);
        }
    }

    /**
     * Group of the notifications of a request, deleted together.
     */
    private static function group(object $request): string
    {
        return sprintf('membership-request-%d', $request->id);
    }

    /**
     * @param string $body sprintf format: member name, campaign title
     */
    private function publish(
        object $campaign,
        object $request,
        string $type,
        ?string $idempotencyKey,
        string $title,
        string $body,
    ): void {
        if (!$this->notifications->isConfigured()) {
            return;
        }

        $member = trim(($request->firstname ?? '') . ' ' . ($request->lastname ?? ''));
        $notification = [
            'type' => $type,
            'permission' => Permissions::REQUEST_EDIT,
            'title' => $title,
            'body' => sprintf($body, $member !== '' ? $member : ($request->email ?? 'Un membre'), $campaign->title),
            // Path of the request in the club app
            'link' => sprintf('/membership/campaign/%d/requests/%d', $campaign->id, $request->id),
            'data' => ['campaign_id' => (int) $campaign->id, 'request_id' => (int) $request->id],
            'group' => self::group($request),
        ];
        if ($idempotencyKey !== null) {
            $notification = ['idempotency_key' => $idempotencyKey] + $notification;
        }

        try {
            $this->notifications->publish($notification);
        } catch (\Throwable $e) {
            $this->logFailure('Notification ' . $type, $request, $e);
        }
    }

    private function logFailure(string $what, object $request, \Throwable $e): void
    {
        try {
            $this->watchdogService?->error(sprintf('%s failed: %s', $what, $e->getMessage()), [
                'request_id' => $request->id,
            ]);
        } catch (\Throwable) {
            error_log('[notifications] ' . $e->getMessage());
        }
    }
}
