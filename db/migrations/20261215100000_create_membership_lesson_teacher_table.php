<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Teachers of the lessons: accounts of the auth server (subject of their
 * tokens) who take the attendance of the lesson. Their name is kept to show
 * it without asking the auth server.
 */
final class CreateMembershipLessonTeacherTable extends AbstractMigration
{
    public function change(): void
    {
        // The legacy lesson table predates the migrations: the foreign key
        // follows the signedness of its id
        $lessonIdSigned = true;
        foreach ($this->table('wolf_memberships_lesson')->getColumns() as $column) {
            if ($column->getName() === 'id') {
                $lessonIdSigned = $column->isSigned();
            }
        }

        $this->table('wolf_memberships_lesson_teacher')
            ->addColumn('lesson_id', 'integer', ['null' => false, 'signed' => $lessonIdSigned])
            ->addColumn('user_id', 'string', ['limit' => 64, 'null' => false])
            ->addColumn('name', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('email', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addIndex(['lesson_id', 'user_id'], ['unique' => true])
            ->addIndex(['user_id'])
            ->addForeignKey('lesson_id', 'wolf_memberships_lesson', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->create();
    }
}
