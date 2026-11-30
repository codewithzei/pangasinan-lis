<?php

/**
 * Migration 110 — Support custom names for the Others opinion office option.
 */
class AddCustomOpinionOfficeNames
{
    public function up(PDO $pdo): void
    {
        $column = $pdo->prepare("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'committee_cycle_endorsements'
              AND COLUMN_NAME = 'custom_office_name'
        ");
        $column->execute();

        if ((int) $column->fetchColumn() === 0) {
            $pdo->exec("
                ALTER TABLE committee_cycle_endorsements
                ADD COLUMN custom_office_name VARCHAR(255) NULL AFTER opinion_office_id
            ");
        }

        $pdo->prepare("
            INSERT INTO opinion_offices
                (name, abbreviation, sort_order, is_active, is_deleted, created_by, updated_by)
            VALUES ('Others', 'OTHERS', 18, 1, 0, 1, 1)
            ON DUPLICATE KEY UPDATE
                abbreviation = VALUES(abbreviation),
                is_active = 1,
                is_deleted = 0,
                sort_order = VALUES(sort_order),
                updated_by = 1
        ")->execute();
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE committee_cycle_endorsements
            DROP COLUMN custom_office_name
        ");

        $pdo->prepare("
            UPDATE opinion_offices
            SET is_deleted = 1, is_active = 0, updated_by = 1
            WHERE name = 'Others'
        ")->execute();
    }
}
