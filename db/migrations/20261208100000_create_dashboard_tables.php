<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Dashboards of the club served by the API: the default layout of each
 * dashboard, and the layouts customized by the users. The default layouts are
 * those the club had in its code.
 */
final class CreateDashboardTables extends AbstractMigration
{
    private const DEFAULTS = [
        'home' => [
            ['id' => '1', 'type' => 'welcome', 'x' => 0, 'y' => 0, 'cols' => 2, 'rows' => 2, 'settings' => []],
            ['id' => '2', 'type' => 'current-campaign', 'x' => 2, 'y' => 0, 'cols' => 2, 'rows' => 2, 'settings' => []],
            ['id' => '3', 'type' => 'bank-amount', 'x' => 0, 'y' => 2, 'cols' => 1, 'rows' => 2, 'settings' => []],
        ],
        'membership-campaign' => [
            ['id' => '6', 'type' => 'total-requests', 'x' => 0, 'y' => 0, 'cols' => 2, 'rows' => 1, 'settings' => []],
            ['id' => '1', 'type' => 'total-subscriptions', 'x' => 2, 'y' => 0, 'cols' => 2, 'rows' => 1, 'settings' => []],
            ['id' => '2', 'type' => 'total-lessons', 'x' => 4, 'y' => 0, 'cols' => 2, 'rows' => 1, 'settings' => []],
            ['id' => '3', 'type' => 'total-periods', 'x' => 6, 'y' => 0, 'cols' => 2, 'rows' => 1, 'settings' => []],
            ['id' => '4', 'type' => 'lesson-completude', 'x' => 4, 'y' => 1, 'cols' => 2, 'rows' => 4, 'settings' => []],
            ['id' => '5', 'type' => 'print-period', 'x' => 6, 'y' => 1, 'cols' => 2, 'rows' => 2, 'settings' => []],
            ['id' => '7', 'type' => 'total-request-status', 'x' => 0, 'y' => 1, 'cols' => 1, 'rows' => 1, 'settings' => ['status' => 'pending']],
            ['id' => '8', 'type' => 'total-request-status', 'x' => 1, 'y' => 1, 'cols' => 1, 'rows' => 1, 'settings' => ['status' => 'paid']],
            ['id' => '9', 'type' => 'latest-requests', 'x' => 0, 'y' => 2, 'cols' => 2, 'rows' => 4, 'settings' => []],
            ['id' => '10', 'type' => 'gender-distribution', 'x' => 2, 'y' => 2, 'cols' => 2, 'rows' => 3, 'settings' => []],
            ['id' => '11', 'type' => 'age-distribution', 'x' => 2, 'y' => 5, 'cols' => 4, 'rows' => 3, 'settings' => []],
        ],
    ];

    public function up(): void
    {
        $this->table('wolf_dashboard')
            ->addColumn('name', 'string', ['limit' => 64, 'null' => false])
            ->addColumn('widgets', 'text', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['name'], ['unique' => true])
            ->create();

        $this->table('wolf_dashboard_user')
            ->addColumn('dashboard_id', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('user_id', 'string', ['limit' => 191, 'null' => false])
            ->addColumn('widgets', 'text', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['dashboard_id', 'user_id'], ['unique' => true])
            ->addForeignKey('dashboard_id', 'wolf_dashboard', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->create();

        $rows = [];
        foreach (self::DEFAULTS as $name => $widgets) {
            $rows[] = [
                'name' => $name,
                'widgets' => json_encode($widgets),
                'updated_at' => date('Y-m-d H:i:s'),
            ];
        }
        $this->table('wolf_dashboard')->insert($rows)->saveData();
    }

    public function down(): void
    {
        $this->table('wolf_dashboard_user')->drop()->save();
        $this->table('wolf_dashboard')->drop()->save();
    }
}
