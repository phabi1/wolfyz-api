<?php

namespace App\Dashboard;

use App\Membership\Permissions as MembershipPermissions;

/**
 * Widget types each dashboard of the club can show: the permissions needed to
 * see a type (any of them, none = every user; the API refuses the data of the
 * widget otherwise), its default size and settings when added.
 *
 * The types are rendered by the club (provideDashboardWidgets of each page):
 * a new type needs both.
 */
final class Catalog
{
    /**
     * @var array<string, array<string, array{permissions: string[], cols: int, rows: int, settings: array<string, mixed>}>>
     */
    private const DASHBOARDS = [
        'home' => [
            'welcome' => ['permissions' => [], 'cols' => 2, 'rows' => 2, 'settings' => []],
            'current-campaign' => ['permissions' => MembershipPermissions::ANY_VIEW, 'cols' => 2, 'rows' => 2, 'settings' => []],
            'bank-amount' => ['permissions' => ['billing.view'], 'cols' => 1, 'rows' => 2, 'settings' => []],
        ],
        'membership-campaign' => [
            'total-requests' => ['permissions' => [MembershipPermissions::REQUEST_VIEW], 'cols' => 2, 'rows' => 1, 'settings' => []],
            'total-request-status' => ['permissions' => [MembershipPermissions::REQUEST_VIEW], 'cols' => 1, 'rows' => 1, 'settings' => ['status' => 'pending']],
            'latest-requests' => ['permissions' => [MembershipPermissions::REQUEST_VIEW], 'cols' => 2, 'rows' => 4, 'settings' => []],
            'total-subscriptions' => ['permissions' => [MembershipPermissions::SUBSCRIPTION_VIEW], 'cols' => 2, 'rows' => 1, 'settings' => []],
            'gender-distribution' => ['permissions' => [MembershipPermissions::SUBSCRIPTION_VIEW], 'cols' => 2, 'rows' => 3, 'settings' => []],
            'age-distribution' => ['permissions' => [MembershipPermissions::SUBSCRIPTION_VIEW], 'cols' => 4, 'rows' => 3, 'settings' => []],
            'total-lessons' => ['permissions' => MembershipPermissions::ANY_VIEW, 'cols' => 2, 'rows' => 1, 'settings' => []],
            'total-periods' => ['permissions' => MembershipPermissions::ANY_VIEW, 'cols' => 2, 'rows' => 1, 'settings' => []],
            'lesson-completude' => ['permissions' => MembershipPermissions::ANY_VIEW, 'cols' => 2, 'rows' => 4, 'settings' => []],
            'print-period' => ['permissions' => MembershipPermissions::ANY_VIEW, 'cols' => 2, 'rows' => 2, 'settings' => []],
        ],
    ];

    /**
     * @param array<string, array<string, array{permissions: string[], cols: int, rows: int, settings: array<string, mixed>}>>|null $dashboards
     */
    public function __construct(private readonly ?array $dashboards = null)
    {
    }

    public function has(string $dashboard): bool
    {
        return isset($this->all()[$dashboard]);
    }

    /**
     * The types of the dashboard, limited to the given permissions (null: all)
     *
     * @param string[]|null $permissions
     * @return array<string, array{permissions: string[], cols: int, rows: int, settings: array<string, mixed>}>
     */
    public function types(string $dashboard, ?array $permissions = null): array
    {
        $types = $this->all()[$dashboard] ?? [];
        if ($permissions === null) {
            return $types;
        }
        return array_filter(
            $types,
            fn (array $type) => $type['permissions'] === [] || array_intersect($type['permissions'], $permissions) !== []
        );
    }

    /** @return array<string, array<string, array{permissions: string[], cols: int, rows: int, settings: array<string, mixed>}>> */
    private function all(): array
    {
        return $this->dashboards ?? self::DASHBOARDS;
    }
}
