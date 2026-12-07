<?php

namespace App\Dashboard\UseCase;

use App\Core\Entity\EntityManager;
use App\Core\Entity\Exception\DuplicateEntityException;
use App\Dashboard\Catalog;

/**
 * Shared by the dashboard use cases: the stored layouts (default and per
 * user), their validation and the dashboard shown to a user.
 *
 * A widget is ['id' => string, 'type' => string, 'x' => int, 'y' => int,
 * 'cols' => int, 'rows' => int, 'settings' => array].
 */
final class Dashboards
{
    public const GRID_COLUMNS = 12;
    public const MAX_WIDGETS = 50;
    public const MAX_ROWS = 200;
    public const MAX_SETTINGS_LENGTH = 2000;

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly Catalog $catalog,
    ) {
    }

    /** The stored dashboard (its default layout) */
    public function dashboard(string $name): \stdClass
    {
        $dashboard = $this->catalog->has($name)
            ? $this->entityManager->getRepository('wolf-dashboard.dashboard')->findOne(['name' => ['eq' => $name]])
            : null;
        if ($dashboard === null) {
            throw new DashboardException(DashboardException::DASHBOARD_NOT_FOUND, "Dashboard \"{$name}\" not found.");
        }
        return $dashboard;
    }

    /** The layout of the user, null when they did not customize the dashboard */
    public function userDashboard(\stdClass $dashboard, string $userId): ?\stdClass
    {
        return $this->entityManager->getRepository('wolf-dashboard.user_dashboard')->findOne([
            'dashboard_id' => ['eq' => (int) $dashboard->id],
            'user_id' => ['eq' => $userId],
        ]);
    }

    /**
     * The dashboard as the user sees it: their layout or the default one,
     * without the widgets their permissions do not give access to
     *
     * @param string[] $permissions
     */
    public function forUser(string $name, string $userId, array $permissions): DashboardOutput
    {
        $dashboard = $this->dashboard($name);
        $userDashboard = $this->userDashboard($dashboard, $userId);
        $types = $this->catalog->types($name, $permissions);

        $widgets = array_values(array_filter(
            self::decode(($userDashboard ?? $dashboard)->widgets),
            fn (array $widget) => isset($types[$widget['type'] ?? ''])
        ));

        return new DashboardOutput($name, $widgets, $userDashboard !== null, self::catalogItems($types));
    }

    /** The default layout, with every widget and type */
    public function defaultLayout(string $name): DashboardOutput
    {
        $types = $this->catalog->types($name);
        $widgets = array_values(array_filter(
            self::decode($this->dashboard($name)->widgets),
            fn (array $widget) => isset($types[$widget['type'] ?? ''])
        ));

        return new DashboardOutput($name, $widgets, false, self::catalogItems($types));
    }

    /**
     * Saves the layout of the user (replaces the previous one)
     *
     * @param mixed $widgets as sent by the client
     * @param string[] $permissions
     */
    public function saveForUser(string $name, string $userId, array $permissions, mixed $widgets): void
    {
        $dashboard = $this->dashboard($name);
        $widgets = $this->validate($widgets, $this->catalog->types($name, $permissions));

        $repository = $this->entityManager->getRepository('wolf-dashboard.user_dashboard');
        $existing = $this->userDashboard($dashboard, $userId);
        if ($existing !== null) {
            $repository->update($existing->id, ['widgets' => $widgets]);
            return;
        }
        try {
            $repository->insert(['dashboard_id' => (int) $dashboard->id, 'user_id' => $userId, 'widgets' => $widgets]);
        } catch (DuplicateEntityException $e) {
            // Saved meanwhile from another tab
            $existing = $this->userDashboard($dashboard, $userId) ?? throw $e;
            $repository->update($existing->id, ['widgets' => $widgets]);
        }
    }

    /** Back to the default layout */
    public function resetForUser(string $name, string $userId): void
    {
        $dashboard = $this->dashboard($name);
        $this->entityManager->getRepository('wolf-dashboard.user_dashboard')->deleteBy([
            'dashboard_id' => ['eq' => (int) $dashboard->id],
            'user_id' => ['eq' => $userId],
        ]);
    }

    /**
     * Saves the default layout
     *
     * @param mixed $widgets as sent by the client
     */
    public function saveDefault(string $name, mixed $widgets): void
    {
        $dashboard = $this->dashboard($name);
        $widgets = $this->validate($widgets, $this->catalog->types($name));
        $this->entityManager->getRepository('wolf-dashboard.dashboard')->update($dashboard->id, ['widgets' => $widgets]);
    }

    /**
     * The widgets sent by the client, checked against the allowed types
     *
     * @param array<string, array{permissions: string[], cols: int, rows: int, settings: array<string, mixed>}> $types
     * @return list<array<string, mixed>>
     */
    public function validate(mixed $widgets, array $types): array
    {
        if (!is_array($widgets) || !array_is_list($widgets)) {
            throw self::invalid('The widgets must be a list.');
        }
        if (count($widgets) > self::MAX_WIDGETS) {
            throw self::invalid('Too many widgets (max ' . self::MAX_WIDGETS . ').');
        }

        $valid = [];
        $ids = [];
        foreach ($widgets as $index => $widget) {
            if (!is_array($widget)) {
                throw self::invalid("Widget {$index} must be an object.");
            }
            $id = $widget['id'] ?? null;
            if (!is_string($id) || $id === '' || strlen($id) > 64) {
                throw self::invalid("Widget {$index}: invalid id.");
            }
            if (isset($ids[$id])) {
                throw self::invalid("Widget {$index}: duplicate id \"{$id}\".");
            }
            $ids[$id] = true;

            $type = $widget['type'] ?? null;
            if (!is_string($type) || !isset($types[$type])) {
                throw self::invalid("Widget {$index}: unknown or forbidden type.");
            }

            $position = [];
            foreach (['x' => 0, 'y' => 0, 'cols' => 1, 'rows' => 1] as $field => $min) {
                $value = $widget[$field] ?? null;
                if (!is_int($value) || $value < $min) {
                    throw self::invalid("Widget {$index}: invalid {$field}.");
                }
                $position[$field] = $value;
            }
            if ($position['x'] + $position['cols'] > self::GRID_COLUMNS) {
                throw self::invalid("Widget {$index}: outside of the grid.");
            }
            if ($position['y'] + $position['rows'] > self::MAX_ROWS) {
                throw self::invalid("Widget {$index}: too far down the grid.");
            }

            $settings = $widget['settings'] ?? [];
            if (!is_array($settings) || ($settings !== [] && array_is_list($settings))) {
                throw self::invalid("Widget {$index}: the settings must be an object.");
            }
            if (strlen((string) json_encode($settings)) > self::MAX_SETTINGS_LENGTH) {
                throw self::invalid("Widget {$index}: settings too long.");
            }

            $valid[] = ['id' => $id, 'type' => $type] + $position + ['settings' => $settings];
        }

        return $valid;
    }

    /**
     * Stored widgets (decoded JSON objects) as arrays
     *
     * @return list<array<string, mixed>>
     */
    private static function decode(mixed $widgets): array
    {
        $widgets = json_decode((string) json_encode($widgets ?? []), true);
        return is_array($widgets) ? array_values(array_filter($widgets, 'is_array')) : [];
    }

    /**
     * @param array<string, array{permissions: string[], cols: int, rows: int, settings: array<string, mixed>}> $types
     * @return list<array{type: string, cols: int, rows: int, settings: array<string, mixed>}>
     */
    private static function catalogItems(array $types): array
    {
        $items = [];
        foreach ($types as $type => $definition) {
            $items[] = ['type' => $type, 'cols' => $definition['cols'], 'rows' => $definition['rows'], 'settings' => $definition['settings']];
        }
        return $items;
    }

    private static function invalid(string $message): DashboardException
    {
        return new DashboardException(DashboardException::INVALID_WIDGETS, $message);
    }
}
