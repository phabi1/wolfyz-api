<?php

namespace App\Membership\Dashboard;

use App\Dashboard\Preset\PresetProviderInterface;
use App\Membership\Permissions as MembershipPermissions;

/**
 * Presets of the memberships on the campaign dashboard: totals (sources of
 * App\Membership\Dashboard\Source; the requests also by status, filters
 * sent to the source), requests, members, lessons and links to the sections
 * of the campaign.
 */
final class MembershipPresets implements PresetProviderInterface
{
    /** Settings a user may change on a total */
    public const TOTAL = ['title', 'icon', 'color', 'url'];

    /** Settings a user may change on a call to action */
    public const CALL_TO_ACTION = ['label', 'icon', 'url'];

    public function presets(): array
    {
        return [
            'membership-campaign' => [
                'total-requests' => ['type' => 'total', 'permissions' => [MembershipPermissions::REQUEST_VIEW], 'cols' => 3, 'rows' => 1, 'settings' => ['source' => 'total-requests', 'title' => 'Demandes', 'icon' => 'assignment', 'color' => 'blue', 'url' => '/membership/campaign/{campaign_id}/requests'], 'configurable' => self::TOTAL],
                'total-requests-pending' => ['type' => 'total', 'permissions' => [MembershipPermissions::REQUEST_VIEW], 'cols' => 3, 'rows' => 1, 'settings' => ['source' => 'total-requests', 'filters' => ['status' => 'pending'], 'title' => 'Demandes en attente', 'icon' => 'hourglass_empty', 'color' => 'amber', 'url' => '/membership/campaign/{campaign_id}/requests?filters=status:pending'], 'configurable' => self::TOTAL],
                'total-requests-approved' => ['type' => 'total', 'permissions' => [MembershipPermissions::REQUEST_VIEW], 'cols' => 3, 'rows' => 1, 'settings' => ['source' => 'total-requests', 'filters' => ['status' => 'approved'], 'title' => 'Demandes approuvées', 'icon' => 'check_circle', 'color' => 'green', 'url' => '/membership/campaign/{campaign_id}/requests?filters=status:approved'], 'configurable' => self::TOTAL],
                'total-requests-rejected' => ['type' => 'total', 'permissions' => [MembershipPermissions::REQUEST_VIEW], 'cols' => 3, 'rows' => 1, 'settings' => ['source' => 'total-requests', 'filters' => ['status' => 'rejected'], 'title' => 'Demandes refusées', 'icon' => 'cancel', 'color' => 'red', 'url' => '/membership/campaign/{campaign_id}/requests?filters=status:rejected'], 'configurable' => self::TOTAL],
                'total-requests-paid' => ['type' => 'total', 'permissions' => [MembershipPermissions::REQUEST_VIEW], 'cols' => 3, 'rows' => 1, 'settings' => ['source' => 'total-requests', 'filters' => ['status' => 'paid'], 'title' => 'Demandes payées', 'icon' => 'payments', 'color' => 'blue', 'url' => '/membership/campaign/{campaign_id}/requests?filters=status:paid'], 'configurable' => self::TOTAL],
                'total-requests-cancelled' => ['type' => 'total', 'permissions' => [MembershipPermissions::REQUEST_VIEW], 'cols' => 3, 'rows' => 1, 'settings' => ['source' => 'total-requests', 'filters' => ['status' => 'cancelled'], 'title' => 'Demandes annulées', 'icon' => 'block', 'color' => 'slate', 'url' => '/membership/campaign/{campaign_id}/requests?filters=status:cancelled'], 'configurable' => self::TOTAL],
                'latest-requests' => ['type' => 'latest-requests', 'permissions' => [MembershipPermissions::REQUEST_VIEW], 'cols' => 6, 'rows' => 4, 'settings' => ['source' => 'latest-requests']],
                'total-subscriptions' => ['type' => 'total', 'permissions' => [MembershipPermissions::SUBSCRIPTION_VIEW], 'cols' => 3, 'rows' => 1, 'settings' => ['source' => 'total-subscriptions', 'title' => 'Adhérents', 'icon' => 'groups', 'color' => 'green', 'url' => '/membership/campaign/{campaign_id}/subscriptions'], 'configurable' => self::TOTAL],
                'gender-distribution' => ['type' => 'gender-distribution', 'permissions' => [MembershipPermissions::SUBSCRIPTION_VIEW], 'cols' => 4, 'rows' => 3, 'settings' => ['source' => 'subscriptions-by-gender']],
                'age-distribution' => ['type' => 'age-distribution', 'permissions' => [MembershipPermissions::SUBSCRIPTION_VIEW], 'cols' => 8, 'rows' => 3, 'settings' => ['source' => 'subscriptions-by-age']],
                'total-lessons' => ['type' => 'total', 'permissions' => MembershipPermissions::ANY_VIEW, 'cols' => 3, 'rows' => 1, 'settings' => ['source' => 'total-lessons', 'title' => 'Cours', 'icon' => 'school', 'color' => 'violet', 'url' => '/membership/campaign/{campaign_id}/lessons'], 'configurable' => self::TOTAL],
                'total-periods' => ['type' => 'total', 'permissions' => MembershipPermissions::ANY_VIEW, 'cols' => 3, 'rows' => 1, 'settings' => ['source' => 'total-periods', 'title' => 'Périodes', 'icon' => 'date_range', 'color' => 'amber', 'url' => '/membership/campaign/{campaign_id}/periods'], 'configurable' => self::TOTAL],
                'lesson-completude' => ['type' => 'lesson-completude', 'permissions' => MembershipPermissions::ANY_VIEW, 'cols' => 6, 'rows' => 4, 'settings' => ['source' => 'lessons-completude']],
                'print-period' => ['type' => 'print-period', 'permissions' => MembershipPermissions::ANY_VIEW, 'cols' => 6, 'rows' => 2, 'settings' => ['source' => 'get-periods-for-print']],
                'cta-requests' => ['type' => 'call-to-action', 'permissions' => [MembershipPermissions::REQUEST_VIEW], 'cols' => 3, 'rows' => 1, 'settings' => ['label' => 'Voir les demandes', 'icon' => 'assignment', 'url' => '/membership/campaign/{campaign_id}/requests'], 'configurable' => self::CALL_TO_ACTION],
                'cta-subscriptions' => ['type' => 'call-to-action', 'permissions' => [MembershipPermissions::SUBSCRIPTION_VIEW], 'cols' => 3, 'rows' => 1, 'settings' => ['label' => 'Voir les adhérents', 'icon' => 'groups', 'url' => '/membership/campaign/{campaign_id}/subscriptions'], 'configurable' => self::CALL_TO_ACTION],
                'cta-attendance' => ['type' => 'call-to-action', 'permissions' => [MembershipPermissions::ATTENDANCE_VIEW, MembershipPermissions::ATTENDANCE_EDIT, MembershipPermissions::CAMPAIGN_EDIT], 'cols' => 3, 'rows' => 1, 'settings' => ['label' => 'Présences', 'icon' => 'how_to_reg', 'url' => '/membership/campaign/{campaign_id}/attendance'], 'configurable' => self::CALL_TO_ACTION],
            ],
        ];
    }
}
