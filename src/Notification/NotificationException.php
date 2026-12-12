<?php

namespace App\Notification;

class NotificationException extends \RuntimeException
{
    /**
     * @param bool $unreachable the request did not reach the service (connection failed)
     */
    public function __construct(string $message, int $code = 0, ?\Throwable $previous = null, private bool $unreachable = false)
    {
        parent::__construct($message, $code, $previous);
    }

    public function isUnreachable(): bool
    {
        return $this->unreachable;
    }
}
