<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * The date a wheel was obtained is not always known: legacy assignments were
 * stored with '0000-00-00', which strict mode refuses. It becomes optional
 * and those dates are emptied.
 */
final class NullableAssignedAtOfWheelAssignment extends AbstractMigration
{
    private const TABLE = 'wolf_memberships_wheel_assignment';

    public function up(): void
    {
        $this->withZeroDates(function (): void {
            $this->table(self::TABLE)
                ->changeColumn('assigned_at', 'date', ['null' => true, 'default' => null])
                ->update();
            $this->execute("UPDATE " . self::TABLE . " SET assigned_at = NULL WHERE assigned_at = '0000-00-00'");
        });
    }

    public function down(): void
    {
        $this->withZeroDates(function (): void {
            $this->execute("UPDATE " . self::TABLE . " SET assigned_at = '0000-00-00' WHERE assigned_at IS NULL");
            $this->table(self::TABLE)
                ->changeColumn('assigned_at', 'date', ['null' => false])
                ->update();
        });
    }

    /**
     * Rebuilding the table and reading the zero dates are refused by strict
     * mode: zero dates are allowed for this migration only
     */
    private function withZeroDates(callable $callback): void
    {
        $this->execute('SET @wheel_assignment_sql_mode = @@SESSION.sql_mode');
        $this->execute("SET SESSION sql_mode = REPLACE(REPLACE(@@SESSION.sql_mode, 'NO_ZERO_IN_DATE', ''), 'NO_ZERO_DATE', '')");
        try {
            $callback();
        } finally {
            $this->execute('SET SESSION sql_mode = @wheel_assignment_sql_mode');
        }
    }
}
