<?php

namespace App\Membership;

/**
 * Membership permissions of the auth server, used by the routes
 * (config/routes/membership/*.php).
 */
final class Permissions
{
    public const CAMPAIGN_VIEW = 'membership.campaign.view';
    public const CAMPAIGN_EDIT = 'membership.campaign.edit';
    public const REQUEST_VIEW = 'membership.request.view';
    public const REQUEST_EDIT = 'membership.request.edit';
    public const SUBSCRIPTION_VIEW = 'membership.subscription.view';
    public const SUBSCRIPTION_EDIT = 'membership.subscription.edit';
    /** Attendance register of the lessons: read it. */
    public const ATTENDANCE_VIEW = 'membership.attendance.view';
    /** Coaches: take the attendance of the lessons they teach (see AttendanceActor). */
    public const ATTENDANCE_EDIT = 'membership.attendance.edit';
    /** Registration form of the website (WordPress, client_credentials token). */
    public const REGISTRATION = 'membership.registration';

    /** Any membership view: the campaign structure is read by every membership page. */
    public const ANY_VIEW = [
        self::CAMPAIGN_VIEW,
        self::REQUEST_VIEW,
        self::SUBSCRIPTION_VIEW,
        self::ATTENDANCE_VIEW,
        self::ATTENDANCE_EDIT,
    ];

    /**
     * Every permission of the club app (not those of the website): the current
     * campaign is the home of the club, all its sections live under it.
     */
    public const CLUB = [
        ...self::ANY_VIEW,
        self::CAMPAIGN_EDIT,
        self::REQUEST_EDIT,
        self::SUBSCRIPTION_EDIT,
        'event.view',
        'event.edit',
        'billing.view',
        'billing.edit',
        'users.manage',
        'roles.manage',
        'dashboard.edit',
    ];

    /** Reading the attendance register: coaches, and the managers of the campaign. */
    public const ATTENDANCE_READ = [self::ATTENDANCE_VIEW, self::ATTENDANCE_EDIT, self::CAMPAIGN_EDIT];
}
