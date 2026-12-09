<?php

declare(strict_types=1);

namespace App\Test\Dashboard\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\EntityRepositoryInterface;
use App\Dashboard\Catalog;
use App\Dashboard\UseCase\DashboardException;
use App\Dashboard\UseCase\Dashboards;
use App\Dashboard\UseCase\GetDashboardInput;
use App\Dashboard\UseCase\GetDashboardUseCase;
use App\Dashboard\UseCase\GetDefaultDashboardInput;
use App\Dashboard\UseCase\GetDefaultDashboardUseCase;
use App\Dashboard\UseCase\ResetUserDashboardUseCase;
use App\Dashboard\UseCase\SaveDefaultDashboardInput;
use App\Dashboard\UseCase\SaveDefaultDashboardUseCase;
use App\Dashboard\UseCase\SaveUserDashboardInput;
use App\Dashboard\UseCase\SaveUserDashboardUseCase;
use App\Test\Dashboard\Preset\FixedPresets;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Dashboard "home" (id 1) with the presets "welcome" (every user),
 * "bank-amount" (billing.view, type "amount") and "greeting" (every user, type
 * "welcome" with a title); user "user-1".
 */
final class DashboardUseCasesTest extends TestCase
{
    private EntityRepositoryInterface&MockObject $dashboardRepository;

    private EntityRepositoryInterface&MockObject $userRepository;

    private Dashboards $dashboards;

    private ?\stdClass $userDashboard = null;

    protected function setUp(): void
    {
        $this->dashboardRepository = $this->createMock(EntityRepositoryInterface::class);
        $this->userRepository = $this->createMock(EntityRepositoryInterface::class);

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->method('getRepository')->willReturnCallback(fn (string $name) => match ($name) {
            'wolf-dashboard.dashboard' => $this->dashboardRepository,
            'wolf-dashboard.user_dashboard' => $this->userRepository,
        });

        $this->dashboardRepository->method('findOne')->willReturnCallback(
            fn (array $filters) => $filters['name']['eq'] === 'home' ? (object) [
                'id' => 1,
                'name' => 'home',
                // As decoded by the entity repository (JSON objects)
                'widgets' => json_decode(json_encode([
                    self::widget('1', 'welcome', 0),
                    self::widget('2', 'bank-amount', 2),
                    self::widget('3', 'removed-preset', 4),
                ])),
            ] : null
        );
        $this->userRepository->method('findOne')->willReturnCallback(fn () => $this->userDashboard);

        $this->dashboards = new Dashboards($entityManager, new Catalog([new FixedPresets([
            'home' => [
                'welcome' => ['type' => 'welcome', 'permissions' => [], 'cols' => 2, 'rows' => 2, 'settings' => []],
                'bank-amount' => ['type' => 'amount', 'permissions' => ['billing.view'], 'cols' => 1, 'rows' => 2, 'settings' => ['currency' => 'EUR'], 'configurable' => ['title']],
                'greeting' => ['type' => 'welcome', 'permissions' => [], 'cols' => 2, 'rows' => 2, 'settings' => ['title' => 'Hi'], 'configurable' => ['title']],
                // The source is never configurable
                'lessons' => ['type' => 'total', 'permissions' => [], 'cols' => 2, 'rows' => 1, 'settings' => ['source' => 'lessons'], 'configurable' => ['source', 'title']],
            ],
        ])]));
    }

    private const TYPES = ['welcome' => 'welcome', 'bank-amount' => 'amount', 'greeting' => 'welcome', 'lessons' => 'total'];

    /**
     * A widget as stored: the type of its preset, no configured settings
     *
     * @return array<string, mixed>
     */
    private static function widget(string $id, string $preset, int $x): array
    {
        return [
            'id' => $id,
            'preset' => $preset,
            'type' => self::TYPES[$preset] ?? $preset,
            'x' => $x,
            'y' => 0,
            'cols' => 2,
            'rows' => 2,
            'settings' => [],
        ];
    }

    private function get(array $permissions): array
    {
        return (new GetDashboardUseCase($this->dashboards))
            ->execute(new GetDashboardInput('home', 'user-1', $permissions))
            ->toArray();
    }

    public function testDefaultLayoutLimitedToThePermissions(): void
    {
        $dashboard = $this->get([]);

        self::assertFalse($dashboard['customized']);
        self::assertSame(['welcome'], array_column($dashboard['widgets'], 'preset'));
        self::assertSame(['welcome', 'greeting', 'lessons'], array_column($dashboard['catalog'], 'preset'));
        self::assertSame(['welcome', 'welcome', 'total'], array_column($dashboard['catalog'], 'type'));
        self::assertEquals(new \stdClass(), $dashboard['widgets'][0]['settings']);
        self::assertSame([], $dashboard['widgets'][0]['configurable']);
        self::assertSame([[], ['title'], ['source', 'title']], array_column($dashboard['catalog'], 'configurable'));

        $dashboard = $this->get(['billing.view']);
        self::assertSame(['welcome', 'bank-amount'], array_column($dashboard['widgets'], 'preset'));
        self::assertSame('amount', $dashboard['widgets'][1]['type']);
        self::assertSame(['currency' => 'EUR'], $dashboard['catalog'][1]['settings']);
    }

    public function testLayoutOfTheUser(): void
    {
        $this->userDashboard = (object) [
            'id' => 9,
            'dashboard_id' => 1,
            'user_id' => 'user-1',
            'widgets' => json_decode(json_encode([self::widget('a', 'bank-amount', 0), self::widget('b', 'welcome', 4)])),
        ];

        $dashboard = $this->get(['billing.view']);
        self::assertTrue($dashboard['customized']);
        self::assertSame(['a', 'b'], array_column($dashboard['widgets'], 'id'));

        // Permission lost since: the widget is hidden
        self::assertSame(['b'], array_column($this->get([])['widgets'], 'id'));
    }

    public function testTypeOfThePresetAndStoredSettingsFirst(): void
    {
        $stored = ['type' => 'other', 'settings' => ['title' => 'Mine', 'currency' => 'USD']] + self::widget('a', 'bank-amount', 0);
        $this->userDashboard = (object) ['id' => 9, 'dashboard_id' => 1, 'user_id' => 'user-1', 'widgets' => json_decode(json_encode([
            $stored,
            // Stored before the presets: no preset, hidden
            ['id' => 'b', 'type' => 'welcome', 'x' => 2, 'y' => 0, 'cols' => 2, 'rows' => 2, 'settings' => []],
        ]))];

        $widgets = $this->get(['billing.view'])['widgets'];
        self::assertSame(['a'], array_column($widgets, 'id'));
        self::assertSame('amount', $widgets[0]['type']);
        // Configurable stored settings first, the preset gives the others
        self::assertSame(['currency' => 'EUR', 'title' => 'Mine'], $widgets[0]['settings']);
        self::assertSame(['title'], $widgets[0]['configurable']);
    }

    public function testSourceAlwaysThatOfThePreset(): void
    {
        $stored = ['settings' => ['source' => 'secret', 'title' => 'Mine']] + self::widget('a', 'lessons', 0);
        $this->userDashboard = (object) ['id' => 9, 'dashboard_id' => 1, 'user_id' => 'user-1', 'widgets' => json_decode(json_encode([$stored]))];

        self::assertSame(['source' => 'lessons', 'title' => 'Mine'], $this->get([])['widgets'][0]['settings']);

        $this->userRepository->expects(self::once())->method('update')
            ->with(9, ['widgets' => [['settings' => ['title' => 'Mine']] + self::widget('a', 'lessons', 0)]]);
        (new SaveUserDashboardUseCase($this->dashboards))
            ->execute(new SaveUserDashboardInput('home', 'user-1', [], [$stored]));
    }

    public function testUnknownDashboard(): void
    {
        $this->expectExceptionObject(new DashboardException(DashboardException::DASHBOARD_NOT_FOUND, 'Dashboard "nope" not found.'));
        (new GetDashboardUseCase($this->dashboards))->execute(new GetDashboardInput('nope', 'user-1', []));
    }

    public function testSaveCreatesTheLayoutOfTheUser(): void
    {
        // Type of the client ignored: that of the preset; its configurable settings kept only
        $widgets = [['type' => 'amount', 'settings' => ['title' => 'Hello', 'color' => 'red']] + self::widget('x', 'greeting', 6)];
        $this->userRepository->expects(self::once())->method('insert')
            ->with(['dashboard_id' => 1, 'user_id' => 'user-1', 'widgets' => [['settings' => ['title' => 'Hello']] + self::widget('x', 'greeting', 6)]])
            ->willReturnCallback(function (array $data) {
                $this->userDashboard = (object) (['id' => 9] + $data);
                return $this->userDashboard;
            });
        $this->userRepository->expects(self::never())->method('update');

        $dashboard = (new SaveUserDashboardUseCase($this->dashboards))
            ->execute(new SaveUserDashboardInput('home', 'user-1', [], $widgets))
            ->toArray();

        self::assertTrue($dashboard['customized']);
        self::assertSame(['x'], array_column($dashboard['widgets'], 'id'));
    }

    public function testSaveReplacesTheLayoutOfTheUser(): void
    {
        $this->userDashboard = (object) ['id' => 9, 'dashboard_id' => 1, 'user_id' => 'user-1', 'widgets' => []];
        $widgets = [self::widget('x', 'welcome', 0)];
        $this->userRepository->expects(self::once())->method('update')->with(9, ['widgets' => $widgets]);
        $this->userRepository->expects(self::never())->method('insert');

        (new SaveUserDashboardUseCase($this->dashboards))
            ->execute(new SaveUserDashboardInput('home', 'user-1', [], $widgets));
    }

    public function testUserCannotAddAWidgetOfTheirPermissions(): void
    {
        $this->userRepository->expects(self::never())->method('insert');
        $this->expectException(DashboardException::class);
        $this->expectExceptionMessage('unknown or forbidden preset');

        (new SaveUserDashboardUseCase($this->dashboards))
            ->execute(new SaveUserDashboardInput('home', 'user-1', [], [self::widget('x', 'bank-amount', 0)]));
    }

    /** @return array<string, array{0: mixed, 1: string}> */
    public static function invalidWidgets(): array
    {
        $widget = self::widget('x', 'welcome', 0);

        return [
            'not a list' => [['a' => $widget], 'must be a list'],
            'not an object' => [['welcome'], 'must be an object'],
            'no id' => [[['id' => ''] + $widget], 'invalid id'],
            'duplicate id' => [[$widget, ['x' => 4] + $widget], 'duplicate id'],
            'no preset' => [[array_diff_key($widget, ['preset' => true])], 'unknown or forbidden preset'],
            'unknown preset' => [[['preset' => 'nope'] + $widget], 'unknown or forbidden preset'],
            'type instead of a preset' => [[['preset' => 'amount'] + $widget], 'unknown or forbidden preset'],
            'negative x' => [[['x' => -1] + $widget], 'invalid x'],
            'string y' => [[['y' => '1'] + $widget], 'invalid y'],
            'no cols' => [[['cols' => 0] + $widget], 'invalid cols'],
            'outside of the grid' => [[['x' => 11] + $widget], 'outside of the grid'],
            'too far down' => [[['y' => 199] + $widget], 'too far down'],
            'settings list' => [[['settings' => [1, 2]] + $widget], 'settings must be an object'],
            'settings too long' => [[['settings' => ['a' => str_repeat('a', 2001)]] + $widget], 'settings too long'],
            'too many widgets' => [array_map(fn (int $i) => ['id' => (string) $i] + $widget, range(1, 51)), 'Too many widgets'],
        ];
    }

    #[DataProvider('invalidWidgets')]
    public function testInvalidWidgets(mixed $widgets, string $message): void
    {
        $this->expectException(DashboardException::class);
        $this->expectExceptionMessage($message);

        (new SaveUserDashboardUseCase($this->dashboards))
            ->execute(new SaveUserDashboardInput('home', 'user-1', ['billing.view'], $widgets));
    }

    public function testReset(): void
    {
        $this->userRepository->expects(self::once())->method('deleteBy')
            ->with(['dashboard_id' => ['eq' => 1], 'user_id' => ['eq' => 'user-1']]);

        $dashboard = (new ResetUserDashboardUseCase($this->dashboards))
            ->execute(new GetDashboardInput('home', 'user-1', []))
            ->toArray();

        self::assertFalse($dashboard['customized']);
    }

    public function testDefaultLayoutHasEveryKnownPreset(): void
    {
        $dashboard = (new GetDefaultDashboardUseCase($this->dashboards))
            ->execute(new GetDefaultDashboardInput('home'))
            ->toArray();

        self::assertSame(['welcome', 'bank-amount'], array_column($dashboard['widgets'], 'preset'));
        self::assertSame(['welcome', 'bank-amount', 'greeting', 'lessons'], array_column($dashboard['catalog'], 'preset'));
    }

    public function testSaveDefaultLayout(): void
    {
        $widgets = [self::widget('x', 'bank-amount', 0)];
        $this->dashboardRepository->expects(self::once())->method('update')->with(1, ['widgets' => $widgets]);

        (new SaveDefaultDashboardUseCase($this->dashboards))
            ->execute(new SaveDefaultDashboardInput('home', $widgets));
    }

    public function testDashboardOfTheCatalogOnly(): void
    {
        $this->dashboardRepository->expects(self::never())->method('findOne');
        $this->expectException(DashboardException::class);

        (new GetDefaultDashboardUseCase($this->dashboards))->execute(new GetDefaultDashboardInput('unknown'));
    }
}
