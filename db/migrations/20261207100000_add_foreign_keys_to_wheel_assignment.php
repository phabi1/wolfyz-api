<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Links the wheel assignments to their member and wheel with foreign keys:
 * deleting a member or a wheel deletes its assignments.
 */
final class AddForeignKeysToWheelAssignment extends AbstractMigration
{
    private const TABLE = 'wolf_memberships_wheel_assignment';

    private const REFERENCES = [
        'member_id' => 'wolf_memberships_member',
        'wheel_id' => 'wolf_memberships_wheel',
    ];

    public function up(): void
    {
        $prefix = $this->getAdapter()->getOption('table_prefix') ?? '';
        $table = $this->table(self::TABLE);

        foreach (self::REFERENCES as $column => $referencedTable) {
            // Assignments of a member or a wheel deleted before the foreign
            // keys existed would prevent their creation
            $this->execute(sprintf(
                'DELETE a FROM %1$s a LEFT JOIN %2$s r ON r.id = a.%3$s WHERE r.id IS NULL',
                $prefix . self::TABLE,
                $prefix . $referencedTable,
                $column
            ));

            // The column must have the exact type of the referenced id: the
            // referenced ids are not altered (other foreign keys may use them).
            // Only altered when needed
            $signed = $this->isColumnSigned(self::TABLE, $column);
            if ($signed !== $this->isColumnSigned($referencedTable, 'id')) {
                $table->changeColumn($column, 'integer', [
                    'null' => false,
                    'signed' => !$signed,
                ]);
            }
            $table->addForeignKey($column, $referencedTable, 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
            ]);
        }

        // Adding a foreign key rebuilds the table, which strict mode refuses
        // because of legacy '0000-00-00' assigned_at values: zero dates are
        // allowed for this migration only, the data is left as it is
        $this->execute('SET @wheel_assignment_sql_mode = @@SESSION.sql_mode');
        $this->execute("SET SESSION sql_mode = REPLACE(REPLACE(@@SESSION.sql_mode, 'NO_ZERO_IN_DATE', ''), 'NO_ZERO_DATE', '')");
        try {
            $table->update();
        } finally {
            $this->execute('SET SESSION sql_mode = @wheel_assignment_sql_mode');
        }
    }

    public function down(): void
    {
        $table = $this->table(self::TABLE);
        foreach (array_keys(self::REFERENCES) as $column) {
            $table->dropForeignKey($column);
        }
        $table->update();
    }

    private function isColumnSigned(string $tableName, string $columnName): bool
    {
        foreach ($this->table($tableName)->getColumns() as $column) {
            if ($column->getName() === $columnName) {
                return $column->isSigned();
            }
        }
        return true;
    }
}
