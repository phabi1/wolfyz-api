<?php

namespace App\Membership\Request;

use App\Core\Watchdog\WatchdogAwareInterface;
use App\Core\Watchdog\WatchdogAwareTrait;
use App\Membership\Permissions;
use App\Notification\NotificationClient;

/**
 * In-app notifications (bell of the club app) about the membership requests,
 * through the notifications service. Nothing is published while the service
 * is not configured; a failure is logged and never stops the request.
 */
class RequestNotifications implements WatchdogAwareInterface
{
    use WatchdogAwareTrait;

    public function __construct(private NotificationClient $notifications)
    {
    }

    /**
     * Tells the users who process the requests (permission
     * membership.request.edit) that a new request arrived.
     */
    public function newRequest(object $campaign, object $request): void
    {
        if (!$this->notifications->isConfigured()) {
            return;
        }

        $member = trim(($request->firstname ?? '') . ' ' . ($request->lastname ?? ''));
        try {
            $this->notifications->publish([
                'type' => 'membership.request.new',
                // Published once, even if the registration is retried
                'idempotency_key' => sprintf('membership-request-%d-new', $request->id),
                'permission' => Permissions::REQUEST_EDIT,
                'title' => 'Nouvelle demande d’adhésion',
                'body' => sprintf(
                    '%s a déposé une demande pour %s.',
                    $member !== '' ? $member : ($request->email ?? 'Un membre'),
                    $campaign->title,
                ),
                // Path of the request in the club app
                'link' => sprintf('/membership/campaign/%d/requests/%d', $campaign->id, $request->id),
                'data' => ['campaign_id' => (int) $campaign->id, 'request_id' => (int) $request->id],
            ]);
        } catch (\Throwable $e) {
            try {
                $this->watchdogService?->error('Notification of a new membership request failed: ' . $e->getMessage(), [
                    'request_id' => $request->id,
                ]);
            } catch (\Throwable) {
                error_log('[notifications] ' . $e->getMessage());
            }
        }
    }
}
