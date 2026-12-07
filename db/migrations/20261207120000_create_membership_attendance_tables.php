<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Attendance register of the lessons: a dated occurrence of a lesson (created
 * the first time a coach takes the attendance at that date) and the presence
 * of each member enrolled in the lesson.
 */
final class CreateMembershipAttendanceTables extends AbstractMigration
{
    public function change(): void
    {
        // The legacy tables predate the migrations: the foreign keys follow
        // the signedness of their id instead
        $campaignIdSigned = $this->isIdSigned('wolf_memberships_campaign');
        $lessonIdSigned = $this->isIdSigned('wolf_memberships_lesson');
        $memberIdSigned = $this->isIdSigned('wolf_memberships_member');

        $this->table('wolf_memberships_lesson_occurrence')
            ->addColumn('campaign_id', 'integer', ['null' => false, 'signed' => $campaignIdSigned])
            ->addColumn('lesson_id', 'integer', ['null' => false, 'signed' => $lessonIdSigned])
            ->addColumn('date', 'date', ['null' => false])
            ->addColumn('comment', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addIndex(['lesson_id', 'date'], ['unique' => true])
            ->addIndex(['campaign_id', 'date'])
            ->addForeignKey('campaign_id', 'wolf_memberships_campaign', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->addForeignKey('lesson_id', 'wolf_memberships_lesson', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->create();

        $this->table('wolf_memberships_attendance')
            ->addColumn('occurrence_id', 'integer', ['null' => false, 'signed' => false])
            ->addColumn('member_id', 'integer', ['null' => false, 'signed' => $memberIdSigned])
            ->addColumn('present', 'boolean', ['null' => false, 'default' => false])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['occurrence_id', 'member_id'], ['unique' => true])
            ->addForeignKey('occurrence_id', 'wolf_memberships_lesson_occurrence', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->addForeignKey('member_id', 'wolf_memberships_member', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->create();
    }

    private function isIdSigned(string $table): bool
    {
        foreach ($this->table($table)->getColumns() as $column) {
            if ($column->getName() === 'id') {
                return $column->isSigned();
            }
        }
        return true;
    }
}
