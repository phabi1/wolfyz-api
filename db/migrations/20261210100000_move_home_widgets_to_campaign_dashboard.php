<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * The home page of the club is now the dashboard of the current campaign: the
 * "home" dashboard goes away (with the layouts customized by the users), its
 * widgets "welcome" and "bank-amount" join the default layout of
 * "membership-campaign". "current-campaign" is dropped: it linked to the
 * campaign the dashboard already shows.
 */
final class MoveHomeWidgetsToCampaignDashboard extends AbstractMigration
{
    private const MOVED = [
        ['id' => 'welcome', 'type' => 'welcome', 'x' => 6, 'y' => 3, 'cols' => 2, 'rows' => 2, 'settings' => []],
        ['id' => 'bank-amount', 'type' => 'bank-amount', 'x' => 8, 'y' => 0, 'cols' => 1, 'rows' => 2, 'settings' => []],
    ];

    private const HOME = [
        ['id' => '1', 'type' => 'welcome', 'x' => 0, 'y' => 0, 'cols' => 2, 'rows' => 2, 'settings' => []],
        ['id' => '2', 'type' => 'current-campaign', 'x' => 2, 'y' => 0, 'cols' => 2, 'rows' => 2, 'settings' => []],
        ['id' => '3', 'type' => 'bank-amount', 'x' => 0, 'y' => 2, 'cols' => 1, 'rows' => 2, 'settings' => []],
    ];

    public function up(): void
    {
        $widgets = $this->campaignWidgets();
        $ids = array_column($widgets, 'id');
        foreach (self::MOVED as $widget) {
            if (!in_array($widget['id'], $ids, true)) {
                $widgets[] = $widget;
            }
        }
        $this->saveCampaignWidgets($widgets);

        $this->execute("DELETE FROM wolf_dashboard_user WHERE dashboard_id IN (SELECT id FROM wolf_dashboard WHERE name = 'home')");
        $this->execute("DELETE FROM wolf_dashboard WHERE name = 'home'");
    }

    public function down(): void
    {
        $moved = array_column(self::MOVED, 'id');
        $this->saveCampaignWidgets(array_values(array_filter(
            $this->campaignWidgets(),
            fn (array $widget) => !in_array($widget['id'] ?? null, $moved, true)
        )));

        $this->table('wolf_dashboard')->insert([[
            'name' => 'home',
            'widgets' => json_encode(self::HOME),
            'updated_at' => date('Y-m-d H:i:s'),
        ]])->saveData();
    }

    /** @return list<array<string, mixed>> */
    private function campaignWidgets(): array
    {
        $row = $this->fetchRow("SELECT widgets FROM wolf_dashboard WHERE name = 'membership-campaign'");
        $widgets = $row ? json_decode((string) $row['widgets'], true) : [];
        return is_array($widgets) ? array_values($widgets) : [];
    }

    /** @param list<array<string, mixed>> $widgets */
    private function saveCampaignWidgets(array $widgets): void
    {
        $this->getQueryBuilder('update')
            ->update('wolf_dashboard')
            ->set('widgets', json_encode($widgets))
            ->set('updated_at', date('Y-m-d H:i:s'))
            ->where(['name' => 'membership-campaign'])
            ->execute();
    }
}
