<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Status of a participant of an event: a cancelled participant stays listed
 * but no longer takes a place nor appears on the attendance list.
 */
final class AddStatusToEventParticipant extends AbstractMigration
{
    public function change(): void
    {
        $this->table('wolf_events_participant')
            ->addColumn('status', 'string', ['limit' => 16, 'null' => false, 'default' => 'active', 'after' => 'lastname'])
            ->addColumn('cancelled_at', 'datetime', ['null' => true, 'after' => 'status'])
            ->update();
    }
}
