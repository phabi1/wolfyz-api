<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Secret of an event registration (checkout): authorizes its payment page on
 * the website (?event_id=&checkout_id=&token=), like the token of the
 * membership requests. Existing registrations get one too.
 */
final class AddTokenToEventCheckout extends AbstractMigration
{
    public function up(): void
    {
        $this->table('wolf_events_checkout')
            ->addColumn('token', 'string', ['limit' => 64, 'null' => true, 'after' => 'user_id'])
            ->update();

        foreach ($this->fetchAll('SELECT id FROM wolf_events_checkout WHERE token IS NULL') as $row) {
            $this->getUpdateBuilder()
                ->update('wolf_events_checkout')
                ->set('token', bin2hex(random_bytes(16)))
                ->where(['id' => (int) $row['id']])
                ->execute();
        }
    }

    public function down(): void
    {
        $this->table('wolf_events_checkout')->removeColumn('token')->update();
    }
}
