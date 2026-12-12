<?php

declare(strict_types=1);

namespace App\Test\Dashboard;

use App\Billing\Dashboard\BillingPresets;
use App\Core\Di\Container;
use App\Dashboard\Catalog;
use App\Dashboard\CatalogFactory;
use App\Dashboard\Preset\ClubPresets;
use App\Membership\Dashboard\MembershipPresets;
use App\Weather\Dashboard\WeatherPresets;
use App\Test\Dashboard\Preset\FixedPresets;
use App\Membership\Permissions as MembershipPermissions;
use PHPUnit\Framework\TestCase;

final class CatalogTest extends TestCase
{
    private static function club(): Catalog
    {
        return new Catalog([new BillingPresets(), new MembershipPresets(), new ClubPresets(), new WeatherPresets()]);
    }

    /** @return array{type: string, permissions: string[], cols: int, rows: int, settings: array<string, mixed>} */
    private static function preset(array $permissions = [], array $settings = []): array
    {
        return ['type' => 'total', 'permissions' => $permissions, 'cols' => 1, 'rows' => 1, 'settings' => $settings];
    }

    public function testDashboardsOfTheClub(): void
    {
        $catalog = self::club();

        self::assertFalse($catalog->has('home'));
        self::assertTrue($catalog->has('membership-campaign'));
        self::assertFalse($catalog->has('nope'));
    }

    public function testPresetsOfTheModulesLimitedToThePermissions(): void
    {
        $catalog = self::club();

        self::assertSame(['welcome', 'cta-website', 'weather'], array_keys($catalog->presets('membership-campaign', [])));
        self::assertSame(['bank-amount', 'welcome', 'cta-website', 'weather'], array_keys($catalog->presets('membership-campaign', ['billing.view'])));
        self::assertSame(
            [
                'total-requests', 'total-requests-pending', 'total-requests-approved', 'total-requests-rejected', 'total-requests-paid',
                'total-requests-cancelled', 'latest-requests', 'total-lessons', 'total-periods', 'lesson-completude', 'print-period',
                'cta-requests', 'welcome', 'cta-website', 'weather',
            ],
            array_keys($catalog->presets('membership-campaign', ['membership.request.view']))
        );
        self::assertCount(21, $catalog->presets('membership-campaign'));
        self::assertSame('total', $catalog->presets('membership-campaign')['total-lessons']['type']);
        self::assertSame('total-lessons', $catalog->presets('membership-campaign')['total-lessons']['settings']['source']);

        $paid = $catalog->presets('membership-campaign')['total-requests-paid'];
        self::assertSame('total', $paid['type']);
        self::assertSame('total-requests', $paid['settings']['source']);
        self::assertSame(['status' => 'paid'], $paid['settings']['filters']);
    }

    public function testConfigurableSettingsOfTheClubPresets(): void
    {
        $presets = self::club()->presets('membership-campaign');

        foreach ($presets as $name => $preset) {
            $configurable = $preset['configurable'] ?? [];
            // Settings the widget has, never its source
            self::assertSame([], array_diff($configurable, array_keys($preset['settings'])), $name);
            self::assertNotContains('source', $configurable, $name);
        }
        self::assertSame(['title', 'icon', 'color', 'url'], $presets['total-requests-paid']['configurable'] ?? null);
        self::assertSame(['label', 'icon', 'url'], $presets['cta-website']['configurable'] ?? null);
        self::assertSame(['location', 'latitude', 'longitude'], $presets['weather']['configurable'] ?? null);
        self::assertArrayNotHasKey('configurable', $presets['welcome']);
    }

    public function testPresetsAggregatedByDashboard(): void
    {
        $catalog = new Catalog([
            new FixedPresets(['a' => ['x' => self::preset()], 'b' => ['y' => self::preset()]]),
            new FixedPresets(['a' => ['z' => self::preset()]]),
        ]);

        self::assertSame(['x', 'z'], array_keys($catalog->presets('a')));
        self::assertSame(['y'], array_keys($catalog->presets('b')));
    }

    public function testAPresetProvidedTwice(): void
    {
        $catalog = new Catalog([
            new FixedPresets(['a' => ['x' => self::preset()]]),
            new FixedPresets(['a' => ['x' => self::preset(['p'])]]),
        ]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Dashboard "a": preset "x" provided twice');
        $catalog->presets('a');
    }

    public function testPermissionsOfASource(): void
    {
        $catalog = new Catalog([
            new FixedPresets(['a' => [
                'x' => self::preset(['p1'], ['source' => 'count']),
                'y' => self::preset(['p2', 'p1'], ['source' => 'count']),
                'open' => self::preset([], ['source' => 'open']),
            ]]),
            new FixedPresets(['b' => [
                'z' => self::preset(['p3'], ['source' => 'count']),
                'open-too' => self::preset(['p1'], ['source' => 'open']),
            ]]),
        ]);

        self::assertSame(['p1', 'p2', 'p3'], $catalog->sourcePermissions('count'));
        self::assertSame([], $catalog->sourcePermissions('open'));
        self::assertNull($catalog->sourcePermissions('nope'));
    }

    public function testSourcesOfTheClub(): void
    {
        $catalog = self::club();

        self::assertSame(['membership.request.view'], $catalog->sourcePermissions('total-requests'));
        self::assertSame(MembershipPermissions::ANY_VIEW, $catalog->sourcePermissions('lessons-completude'));
        self::assertSame([MembershipPermissions::SUBSCRIPTION_VIEW], $catalog->sourcePermissions('subscriptions-by-age'));
        self::assertSame(['billing.view'], $catalog->sourcePermissions('bank-amount'));
        self::assertNull($catalog->sourcePermissions('nope'));
    }

    public function testFactoryCollectsTheTaggedProviders(): void
    {
        $container = new Container([
            'presets.a' => ['class' => ClubPresets::class, 'tags' => [['name' => 'dashboard.presets']]],
            'presets.b' => ['class' => BillingPresets::class, 'tags' => [['name' => 'dashboard.presets']]],
            'other' => ['class' => \stdClass::class],
        ]);

        self::assertSame(['welcome', 'cta-website', 'bank-amount'], array_keys(CatalogFactory::create($container)->presets('membership-campaign')));
    }

    public function testFactoryRefusesAServiceThatIsNoProvider(): void
    {
        $container = new Container(['presets.a' => ['class' => \stdClass::class, 'tags' => [['name' => 'dashboard.presets']]]]);

        $this->expectException(\LogicException::class);
        CatalogFactory::create($container);
    }
}
