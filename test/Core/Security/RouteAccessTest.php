<?php

declare(strict_types=1);

namespace App\Test\Core\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Access control declared on the routes ("auth" and "permission" keys, see
 * App\Core\Security\Firewall).
 */
final class RouteAccessTest extends TestCase
{
    private static function routes(): array
    {
        return require __DIR__ . '/../../../config/routes.php';
    }

    /** @return array<string, array{0: string, 1: array}> */
    public static function allRoutes(): array
    {
        $routes = [];
        foreach (self::routes() as $name => $route) {
            $routes[$name] = [$name, $route];
        }

        return $routes;
    }

    /** A "jwt" route without permission would be denied to every user of the club. */
    #[DataProvider('allRoutes')]
    public function testEveryUserRouteDeclaresAPermission(string $name, array $route): void
    {
        $auth = (array) ($route['auth'] ?? ['jwt']);

        self::assertNotSame([], $auth);
        self::assertSame([], array_diff($auth, ['jwt', 'public']), "Route \"$name\": unknown strategy.");
        if (in_array('jwt', $auth, true) && empty($route['self'])) {
            self::assertNotEmpty($route['permission'] ?? [], "Route \"$name\" declares no permission.");
        }
    }

    public static function expectedAccess(): array
    {
        $anyView = [
            'membership.campaign.view',
            'membership.request.view',
            'membership.subscription.view',
            'membership.attendance.view',
            'membership.attendance.edit',
        ];
        $attendanceRead = ['membership.attendance.view', 'membership.attendance.edit', 'membership.campaign.edit'];

        return [
            'attendance sheet read by the coaches' => ['membership-attendance-get', ['jwt'], $attendanceRead],
            'attendance taken by the coaches' => ['membership-attendance-save', ['jwt'], ['membership.attendance.edit', 'membership.campaign.edit']],
            'attendance history' => ['membership-attendance-lesson-occurrences', ['jwt'], $attendanceRead],
            'lessons listed for the coaches' => ['membership-lesson-items', ['jwt'], $anyView],
            'lessons edited by the managers only' => ['membership-lesson-update', ['jwt'], ['membership.campaign.edit']],
            'period sheet printed by the coaches' => ['membership-period-print', ['jwt'], $anyView],
            'read uses the view permission' => ['membership-subscription-items', ['jwt'], ['membership.subscription.view']],
            'write uses the edit permission' => ['membership-subscription-update', ['jwt'], ['membership.subscription.edit']],
            'request action' => ['membership-request-approve', ['jwt'], ['membership.request.edit']],
            'current campaign, home page of the club: every club permission' => ['membership-campaign-current', ['jwt'], [...$anyView, 'membership.campaign.edit', 'membership.request.edit', 'membership.subscription.edit', 'event.view', 'event.edit', 'billing.view', 'billing.edit', 'users.manage', 'roles.manage', 'dashboard.edit']],
            'campaign read by every membership page' => ['membership-campaign-item', ['jwt'], $anyView],
            'campaign settings' => ['membership-campaign-settings-update', ['jwt'], ['membership.campaign.edit']],
            'billing' => ['billing-payment-create', ['jwt'], ['billing.edit']],
            'event' => ['event-event-items', ['jwt'], ['event.view']],
            'website only' => ['membership-register', ['jwt'], ['membership.registration']],
            'event website form' => ['event-registration-register', ['jwt'], ['event.registration']],
            'website and club' => ['membership-file-upload-post', ['jwt'], ['membership.subscription.edit', 'membership.registration']],
            'public' => ['hello-asso-webhooks-handle', ['public'], []],
            'default dashboard read' => ['dashboard-default-get', ['jwt'], ['dashboard.edit']],
            'default dashboard edited' => ['dashboard-default-save', ['jwt'], ['dashboard.edit']],
        ];
    }

    /** The dashboard of each user: any signed-in user, their own layout only. */
    public function testDashboardOfTheUserIsSelf(): void
    {
        foreach (['dashboard-get', 'dashboard-mine-save', 'dashboard-mine-reset'] as $name) {
            $route = self::routes()[$name];
            self::assertTrue($route['self'] ?? false, "Route \"$name\" is not \"self\".");
            self::assertArrayNotHasKey('permission', $route);
        }
    }

    #[DataProvider('expectedAccess')]
    public function testAccess(string $name, array $auth, array $permission): void
    {
        $route = self::routes()[$name];

        self::assertSame($auth, (array) ($route['auth'] ?? ['jwt']));
        self::assertSame($permission, (array) ($route['permission'] ?? []));
    }
}
