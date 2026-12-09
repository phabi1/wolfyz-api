<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * The widgets of the "total" presets take 3 columns × 1 row (their new
 * default size), in the default and per-user layouts. Placed again in
 * reading order (row, then column), a widget overlapping another one moves
 * to the first free place: on its row to the right, then to the left, then
 * on the next rows. The others keep their place.
 *
 * Down gives them back their previous default size (2 × 1, 1 × 1 for the
 * requests by status), without moving the widgets back.
 */
final class ResizeTotalWidgets extends AbstractMigration
{
    private const COLUMNS = 12;

    private const STATUSES = ['pending', 'approved', 'rejected', 'paid', 'cancelled'];

    private const TOTALS = ['total-requests', 'total-subscriptions', 'total-lessons', 'total-periods'];

    public function up(): void
    {
        $this->convert(fn (string $preset) => [3, 1], reflow: true);
    }

    public function down(): void
    {
        $this->convert(fn (string $preset) => in_array($preset, self::TOTALS, true) ? [2, 1] : [1, 1], reflow: false);
    }

    /** @param callable(string): array{int, int} $size cols and rows of a total preset */
    private function convert(callable $size, bool $reflow): void
    {
        $presets = [...self::TOTALS, ...array_map(fn (string $status) => "total-requests-{$status}", self::STATUSES)];

        foreach (['wolf_dashboard', 'wolf_dashboard_user'] as $table) {
            foreach ($this->fetchAll("SELECT id, widgets FROM {$table}") as $row) {
                $widgets = json_decode((string) $row['widgets'], true);
                if (!is_array($widgets)) {
                    continue;
                }

                $changed = false;
                foreach ($widgets as &$widget) {
                    if (!is_array($widget) || !in_array($widget['preset'] ?? null, $presets, true)) {
                        continue;
                    }
                    [$cols, $rows] = $size($widget['preset']);
                    $widget['cols'] = $cols;
                    $widget['rows'] = $rows;
                    $widget['x'] = min((int) ($widget['x'] ?? 0), self::COLUMNS - $cols);
                    $changed = true;
                }
                unset($widget);
                if (!$changed) {
                    continue;
                }

                $widgets = array_values($widgets);
                if ($reflow) {
                    $widgets = self::reflow($widgets);
                }
                $this->getQueryBuilder('update')
                    ->update($table)
                    ->set('widgets', json_encode(array_map(self::objectSettings(...), $widgets)))
                    ->where(['id' => $row['id']])
                    ->execute();
            }
        }
    }

    /**
     * Widgets placed in reading order, each one at its place or the first
     * free one (see the class)
     *
     * @param list<mixed> $widgets
     * @return list<mixed>
     */
    private static function reflow(array $widgets): array
    {
        $order = array_keys($widgets);
        usort($order, fn (int $a, int $b) => [self::int($widgets[$a], 'y'), self::int($widgets[$a], 'x')]
            <=> [self::int($widgets[$b], 'y'), self::int($widgets[$b], 'x')]);

        $placed = [];
        foreach ($order as $index) {
            $widget = $widgets[$index];
            if (!is_array($widget)) {
                continue;
            }
            $placed[] = $widgets[$index] = self::freePlace($widget, $placed);
        }
        return $widgets;
    }

    /**
     * The widget at the first place where it overlaps none of the placed ones
     *
     * @param array<string, mixed> $widget
     * @param list<array<string, mixed>> $placed
     * @return array<string, mixed>
     */
    private static function freePlace(array $widget, array $placed): array
    {
        $x = self::int($widget, 'x');
        $lastX = self::COLUMNS - self::int($widget, 'cols', 1);
        $columns = [...range($x, $lastX), ...($x > 0 ? range($x - 1, 0) : [])];
        for ($y = self::int($widget, 'y'); ; $y++) {
            foreach ($columns as $column) {
                $candidate = ['x' => $column, 'y' => $y] + $widget;
                if (array_filter($placed, fn (array $other) => self::overlap($candidate, $other)) === []) {
                    return $candidate;
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $a
     * @param array<string, mixed> $b
     */
    private static function overlap(array $a, array $b): bool
    {
        return self::int($a, 'x') < self::int($b, 'x') + self::int($b, 'cols', 1)
            && self::int($b, 'x') < self::int($a, 'x') + self::int($a, 'cols', 1)
            && self::int($a, 'y') < self::int($b, 'y') + self::int($b, 'rows', 1)
            && self::int($b, 'y') < self::int($a, 'y') + self::int($a, 'rows', 1);
    }

    private static function int(mixed $widget, string $field, int $default = 0): int
    {
        return is_array($widget) ? (int) ($widget[$field] ?? $default) : $default;
    }

    /** Empty settings stay a JSON object */
    private static function objectSettings(mixed $widget): mixed
    {
        if (is_array($widget)) {
            $widget['settings'] = ($widget['settings'] ?? []) ?: new \stdClass();
        }
        return $widget;
    }
}
