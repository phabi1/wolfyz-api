<?php

namespace App\Membership\Listener;

use App\Membership\Event\RequestStatusChangedEvent;
use App\Membership\Request\RequestNotifications;

/**
 * Withdraws the notifications of a request (new request, changes) from the
 * inboxes once it is processed: nothing left to do for the staff.
 */
class RequestProcessedNotificationsListener
{
    private const PROCESSED = ['approved', 'rejected', 'paid', 'cancelled'];

    public function __construct(private RequestNotifications $notifications)
    {
    }

    public function onStatusChanged(RequestStatusChangedEvent $event): void
    {
        if (in_array($event->getStatus(), self::PROCESSED, true)) {
            $this->notifications->withdraw($event->getRequest());
        }
    }
}
