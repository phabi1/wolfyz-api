<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Default layout of the campaign dashboard arranged by importance, on a grid
 * of 4 columns of 3:
 *
 * - row 0: the totals (requests, members, lessons, periods);
 * - rows 1-2: the requests to handle (pending, paid), the bank amount, the
 *   print of a period, the welcome;
 * - rows 3-6: the latest requests, the fill rate of the lessons;
 * - rows 7-9: the gender and age distributions.
 *
 * The widgets of the default layout keep their id and settings; one of
 * another preset (added since by an editor), or a second one of a preset,
 * goes below at the first free place. The layouts customized by the users
 * stay as they are.
 *
 * Down does nothing: the previous arrangement is not kept.
 */
final class ArrangeCampaignDashboard extends AbstractMigration
{
    private const COLUMNS = 12;

    /** x, y, cols, rows by preset */
    private const LAYOUT = [
        'total-requests' => [0, 0, 3, 1],
        'total-subscriptions' => [3, 0, 3, 1],
        'total-lessons' => [6, 0, 3, 1],
        'total-periods' => [9, 0, 3, 1],
        'total-requests-pending' => [0, 1, 3, 1],
        'total-requests-paid' => [0, 2, 3, 1],
        'bank-amount' => [3, 1, 3, 2],
        'print-period' => [6, 1, 3, 2],
        'welcome' => [9, 1, 3, 2],
        'latest-requests' => [0, 3, 6, 4],
        'lesson-completude' => [6, 3, 6, 4],
        'gender-distribution' => [0, 7, 4, 3],
        'age-distribution' => [4, 7, 8, 3],
    ];

    public function up(): void
    {
        $row = $this->fetchRow("SELECT id, widgets FROM wolf_dashboard WHERE name = 'membership-campaign'");
        $widgets = $row ? json_decode((string) $row['widgets'], true) : null;
        if (!is_array($widgets)) {
            return;
        }

        $placed = [];
        $others = [];
        foreach ($widgets as $widget) {
            if (!is_array($widget)) {
                continue;
            }
            $preset = $widget['preset'] ?? null;
            if (is_string($preset) && isset(self::LAYOUT[$preset]) && !isset($placed[$preset])) {
                [$widget['x'], $widget['y'], $widget['cols'], $widget['rows']] = self::LAYOUT[$preset];
                $placed[$preset] = $widget;
            } else {
                $others[] = $widget;
            }
        }

        // In the order of the layout, then the others below
        $arranged = array_values(array_filter(array_map(fn (string $preset) => $placed[$preset] ?? null, array_keys(self::LAYOUT))));
        $bottom = max(0, ...array_map(fn (array $widget) => $widget['y'] + $widget['rows'], $arranged));
        foreach ($others as $widget) {
            $widget['x'] = min(max(0, (int) ($widget['x'] ?? 0)), self::COLUMNS - max(1, (int) ($widget['cols'] ?? 1)));
            $widget['y'] = $bottom;
            $arranged[] = self::freePlace($widget, $arranged);
        }

        $this->getQueryBuilder('update')
            ->update('wolf_dashboard')
            ->set('widgets', json_encode(array_map(self::objectSettings(...), $arranged)))
            ->set('updated_at', date('Y-m-d H:i:s'))
            ->where(['id' => $row['id']])
            ->execute();
    }

    public function down(): void
    {
    }

    /**
     * The widget at the first place where it overlaps none of the placed ones:
     * on its row to the right, then to the left, then on the next rows
     *
     * @param array<string, mixed> $widget
     * @param list<array<string, mixed>> $placed
     * @return array<string, mixed>
     */
    private static function freePlace(array $widget, array $placed): array
    {
        $x = (int) $widget['x'];
        $columns = [...range($x, self::COLUMNS - max(1, (int) ($widget['cols'] ?? 1))), ...($x > 0 ? range($x - 1, 0) : [])];
        for ($y = (int) $widget['y']; ; $y++) {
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
        return $a['x'] < $b['x'] + ($b['cols'] ?? 1) && $b['x'] < $a['x'] + ($a['cols'] ?? 1)
            && $a['y'] < $b['y'] + ($b['rows'] ?? 1) && $b['y'] < $a['y'] + ($a['rows'] ?? 1);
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
