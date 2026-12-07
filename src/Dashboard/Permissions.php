<?php

namespace App\Dashboard;

/**
 * Dashboard permissions of the auth server, used by the routes
 * (config/routes/dashboard.php).
 */
final class Permissions
{
    /** Edit the default layout of the dashboards (seen by the users who did not customize theirs). */
    public const EDIT = 'dashboard.edit';
}
