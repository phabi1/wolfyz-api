<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * The widgets of the dashboards come from presets (see App\Dashboard\Catalog):
 * each stored widget gets the preset named after its type, the requests by
 * status one preset per status ("total-requests-<status>"), and the totals
 * (requests, subscriptions, lessons, periods) become presets of the generic
 * "total" type reading a source. Default and per-user layouts.
 */
final class DashboardWidgetsToPresets extends AbstractMigration
{
    private const TOTALS = ['total-requests', 'total-subscriptions', 'total-lessons', 'total-periods'];

    public function up(): void
    {
        $this->convert(function (array $widget): array {
            $type = (string) ($widget['type'] ?? '');
            $preset = (string) ($widget['preset'] ?? match ($type) {
                'total-request-status' => 'total-requests-' . ($widget['settings']['status'] ?? 'pending'),
                // Added by hand before the presets: its source names it
                'total' => $widget['settings']['source'] ?? $type,
                default => $type,
            });
            $widget['preset'] = $preset;
            if (in_array($preset, self::TOTALS, true)) {
                $widget['type'] = 'total';
                $widget['settings'] = ['source' => $preset];
            }
            return $widget;
        });
    }

    public function down(): void
    {
        $this->convert(function (array $widget): array {
            $preset = $widget['preset'] ?? null;
            unset($widget['preset']);
            if (in_array($preset, self::TOTALS, true)) {
                $widget['type'] = $preset;
                $widget['settings'] = [];
            }
            return $widget;
        });
    }

    /** @param callable(array<string, mixed>): array<string, mixed> $convert */
    private function convert(callable $convert): void
    {
        foreach (['wolf_dashboard', 'wolf_dashboard_user'] as $table) {
            foreach ($this->fetchAll("SELECT id, widgets FROM {$table}") as $row) {
                $widgets = json_decode((string) $row['widgets'], true);
                if (!is_array($widgets)) {
                    continue;
                }
                $widgets = array_map(
                    fn (mixed $widget) => is_array($widget) ? self::objectSettings($convert($widget)) : $widget,
                    array_values($widgets)
                );
                $this->getQueryBuilder('update')
                    ->update($table)
                    ->set('widgets', json_encode($widgets))
                    ->where(['id' => $row['id']])
                    ->execute();
            }
        }
    }

    /**
     * Empty settings stay a JSON object
     *
     * @param array<string, mixed> $widget
     * @return array<string, mixed>
     */
    private static function objectSettings(array $widget): array
    {
        $widget['settings'] = ($widget['settings'] ?? []) ?: new \stdClass();
        return $widget;
    }
}
