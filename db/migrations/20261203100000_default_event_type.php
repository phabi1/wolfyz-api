<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Type of an event: camp (stage), competition, general_assembly or other
 * (see App\Event\Model\EventType). Events created before it are "other".
 */
final class DefaultEventType extends AbstractMigration
{
    public function up(): void
    {
        $this->execute("UPDATE wolf_events_event SET event_type = 'other' WHERE event_type IS NULL OR event_type = ''");
        $this->table('wolf_events_event')
            ->changeColumn('event_type', 'string', ['limit' => 32, 'null' => false, 'default' => 'other'])
            ->update();
    }

    public function down(): void
    {
        $this->table('wolf_events_event')
            ->changeColumn('event_type', 'string', ['limit' => 32, 'null' => false])
            ->update();
    }
}
