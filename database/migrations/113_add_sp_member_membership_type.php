<?php

class AddSpMemberMembershipType
{
    public function up(PDO $pdo): void
    {
        if (!$this->columnExists($pdo)) {
            $pdo->exec(
                "ALTER TABLE sp_members
                 ADD COLUMN membership_type VARCHAR(24) NOT NULL DEFAULT 'board' AFTER position"
            );
        }

        $pdo->exec("
            UPDATE sp_members
            SET membership_type = 'sectoral'
            WHERE LOWER(TRIM(position)) = 'sectoral representative'
              AND membership_type = 'board'
        ");
        $pdo->exec("
            UPDATE sp_members
            SET membership_type = 'ex_officio'
            WHERE district_id IS NULL
              AND COALESCE(TRIM(representation), '') <> ''
              AND membership_type = 'board'
        ");
    }

    public function down(PDO $pdo): void
    {
        if ($this->columnExists($pdo)) {
            $pdo->exec("ALTER TABLE sp_members DROP COLUMN membership_type");
        }
    }

    private function columnExists(PDO $pdo): bool
    {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'sp_members'
              AND COLUMN_NAME = 'membership_type'
        ");
        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }
}
