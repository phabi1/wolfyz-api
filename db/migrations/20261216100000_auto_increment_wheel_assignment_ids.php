<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * The wheel assignment table comes from the former WordPress plugin: on
 * some databases its `id` is neither a primary key nor auto-incremented,
 * so every assignment was stored with the id 0. Loading an assignment by
 * id then gave the first row of the table (the subscription page showed
 * the same yellow wheel for every assignment) and deleting one would
 * delete them all.
 *
 * The assignments without a unique id are numbered, then `id` becomes an
 * auto-incremented primary key. Nothing references these ids. Other tables
 * of the API with the same flaw are only reported in the output.
 *
 * A member gets a wheel only once: a unique key on (member_id, wheel_id) is
 * added when the table has none. The duplicates are deleted first, keeping
 * the assignment obtained first (earliest date, then lowest id).
 */
final class AutoIncrementWheelAssignmentIds extends AbstractMigration
{
    private const TABLE = 'wolf_memberships_wheel_assignment';

    private const UNIQUE_KEY = 'member_wheel';

    public function up(): void
    {
        $table = $this->tableName(self::TABLE);
        $id = $this->idColumn(self::TABLE);
        if ($id === null) {
            return;
        }

        if (!str_contains((string) $id['EXTRA'], 'auto_increment')) {
            $this->numberRowsWithoutUniqueId($table);

            $primaryKey = $this->hasPrimaryKey(self::TABLE) ? '' : ', ADD PRIMARY KEY (`id`)';
            $this->withZeroDates(function () use ($table, $id, $primaryKey): void {
                $this->execute(sprintf(
                    'ALTER TABLE `%s` MODIFY `id` %s NOT NULL AUTO_INCREMENT%s',
                    $table,
                    $id['COLUMN_TYPE'],
                    $primaryKey
                ));
            });
            $this->getOutput()->writeln(sprintf('<info>%s.id is now an auto-incremented primary key</info>', $table));
        }

        if (!$this->hasUniqueKeyOn(self::TABLE, ['member_id', 'wheel_id'])) {
            $deleted = $this->deleteDuplicatedAssignments($table);
            $this->withZeroDates(function () use ($table): void {
                $this->execute(sprintf(
                    'ALTER TABLE `%s` ADD UNIQUE KEY `%s` (`member_id`, `wheel_id`)',
                    $table,
                    self::UNIQUE_KEY
                ));
            });
            $this->getOutput()->writeln(sprintf(
                '<info>%s: unique key on (member_id, wheel_id) added, %d duplicated assignment(s) deleted</info>',
                $table,
                $deleted
            ));
        }

        $this->reportTablesWithoutAutoIncrementId();
    }

    public function down(): void
    {
        // The ids given to the assignments and the deleted duplicates are
        // kept: only the unique key added here is dropped
        $table = $this->tableName(self::TABLE);
        $row = $this->fetchRow(sprintf(
            "SELECT COUNT(*) AS n FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '%s' AND INDEX_NAME = '%s'",
            $table,
            self::UNIQUE_KEY
        ));
        if ($row && (int) $row['n'] > 0) {
            $this->execute(sprintf('ALTER TABLE `%s` DROP INDEX `%s`', $table, self::UNIQUE_KEY));
        }
    }

    /**
     * Deletes the assignments of a wheel a member already has, keeping the one
     * obtained first: earliest date (an unknown date comes last), then lowest id
     *
     * @return int The number of assignments deleted
     */
    private function deleteDuplicatedAssignments(string $table): int
    {
        return (int) $this->execute(sprintf(
            'DELETE later FROM `%1$s` AS later
            INNER JOIN `%1$s` AS first
                ON first.`member_id` = later.`member_id` AND first.`wheel_id` = later.`wheel_id`
                AND (
                    (first.`assigned_at` IS NOT NULL AND later.`assigned_at` IS NULL)
                    OR first.`assigned_at` < later.`assigned_at`
                    OR (first.`assigned_at` <=> later.`assigned_at` AND first.`id` < later.`id`)
                )',
            $table
        ));
    }

    /** @param list<string> $columns */
    private function hasUniqueKeyOn(string $tableName, array $columns): bool
    {
        $rows = $this->fetchAll(sprintf(
            "SELECT INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY COLUMN_NAME) AS cols
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '%s' AND NON_UNIQUE = 0
            GROUP BY INDEX_NAME",
            $this->tableName($tableName)
        ));
        sort($columns);
        foreach ($rows as $row) {
            if ($row['cols'] === implode(',', $columns)) {
                return true;
            }
        }
        return false;
    }

    /** Gives an id after the highest one to the rows with 0 or a duplicate id */
    private function numberRowsWithoutUniqueId(string $table): void
    {
        $this->execute(sprintf('SET @wheel_assignment_next_id = (SELECT COALESCE(MAX(`id`), 0) FROM `%s`)', $table));
        $this->execute(sprintf(
            'UPDATE `%1$s` SET `id` = (@wheel_assignment_next_id := @wheel_assignment_next_id + 1)
            WHERE `id` = 0 OR `id` IN (
                SELECT `id` FROM (SELECT `id` FROM `%1$s` GROUP BY `id` HAVING COUNT(*) > 1) AS duplicated
            )
            ORDER BY `member_id`, `wheel_id`',
            $table
        ));
    }

    private function reportTablesWithoutAutoIncrementId(): void
    {
        $rows = $this->fetchAll(
            "SELECT TABLE_NAME FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'id'
            AND TABLE_NAME LIKE 'wolf\\_%' AND EXTRA NOT LIKE '%auto_increment%'"
        );
        foreach ($rows as $row) {
            $this->getOutput()->writeln(sprintf(
                '<comment>Warning: %s.id is not auto-incremented (rows may share the id 0)</comment>',
                $row['TABLE_NAME']
            ));
        }
    }

    /** @return array{COLUMN_TYPE: string, EXTRA: string}|null */
    private function idColumn(string $tableName): ?array
    {
        $row = $this->fetchRow(sprintf(
            "SELECT COLUMN_TYPE, EXTRA FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '%s' AND COLUMN_NAME = 'id'",
            $this->tableName($tableName)
        ));
        return $row ? ['COLUMN_TYPE' => (string) $row['COLUMN_TYPE'], 'EXTRA' => (string) $row['EXTRA']] : null;
    }

    private function hasPrimaryKey(string $tableName): bool
    {
        $row = $this->fetchRow(sprintf(
            "SELECT COUNT(*) AS n FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '%s' AND CONSTRAINT_TYPE = 'PRIMARY KEY'",
            $this->tableName($tableName)
        ));
        return $row && (int) $row['n'] > 0;
    }

    private function tableName(string $name): string
    {
        return ($this->getAdapter()->getOption('table_prefix') ?? '') . $name;
    }

    /** Zero dates of legacy rows make MySQL strict mode refuse the table rebuild */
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
