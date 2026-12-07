<?php

namespace App\Dashboard\UseCase;

/**
 * A request on a dashboard that cannot be fulfilled: the code is returned to
 * the client (dashboard_not_found => 404, the others => 400).
 */
final class DashboardException extends \RuntimeException
{
    public const DASHBOARD_NOT_FOUND = 'dashboard_not_found';
    public const INVALID_WIDGETS = 'invalid_widgets';

    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }
}
