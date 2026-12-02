<?php

class AddSpMemberProfileFields
{
    public function up(PDO $pdo): void
    {
        $columns = [
            'profile_slug' => 'VARCHAR(191) NULL',
            'representation' => 'VARCHAR(255) NULL',
            'biography' => 'JSON NULL',
            'education' => 'JSON NULL',
            'experience' => 'JSON NULL',
            'committees' => 'JSON NULL',
        ];

        foreach ($columns as $name => $definition) {
            if (!$this->columnExists($pdo, $name)) {
                $pdo->exec("ALTER TABLE sp_members ADD COLUMN `{$name}` {$definition}");
            }
        }

        if (!$this->indexExists($pdo, 'uq_sp_members_profile_slug')) {
            $pdo->exec("ALTER TABLE sp_members ADD UNIQUE KEY uq_sp_members_profile_slug (profile_slug)");
        }
    }

    public function down(PDO $pdo): void
    {
        if ($this->indexExists($pdo, 'uq_sp_members_profile_slug')) {
            $pdo->exec("ALTER TABLE sp_members DROP INDEX uq_sp_members_profile_slug");
        }

        foreach (['committees', 'experience', 'education', 'biography', 'representation', 'profile_slug'] as $name) {
            if ($this->columnExists($pdo, $name)) {
                $pdo->exec("ALTER TABLE sp_members DROP COLUMN `{$name}`");
            }
        }
    }

    private function columnExists(PDO $pdo, string $name): bool
    {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'sp_members'
              AND COLUMN_NAME = ?
        ");
        $stmt->execute([$name]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function indexExists(PDO $pdo, string $name): bool
    {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'sp_members'
              AND INDEX_NAME = ?
        ");
        $stmt->execute([$name]);

        return (int) $stmt->fetchColumn() > 0;
    }
}
