<?php

class AddLegislativeTermToDocuments
{
    public function up(PDO $pdo): void
    {
        $columnRows = $pdo->query("SHOW COLUMNS FROM documents")
            ->fetchAll(PDO::FETCH_ASSOC);
        $columns = array_column($columnRows, 'Field');

        if (!in_array('legislative_term_id', $columns, true)) {
            $pdo->exec("
                ALTER TABLE documents
                    ADD COLUMN legislative_term_id BIGINT NULL
                    AFTER is_public
            ");
        } else {
            foreach ($columnRows as $column) {
                if ($column['Field'] === 'legislative_term_id' && stripos((string) $column['Type'], 'unsigned') !== false) {
                    $pdo->exec("
                        ALTER TABLE documents
                            MODIFY COLUMN legislative_term_id BIGINT NULL
                    ");
                    break;
                }
            }
        }

        $indexes = $pdo->query("
            SELECT INDEX_NAME
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'documents'
              AND INDEX_NAME = 'idx_documents_legislative_term'
        ")->fetchAll(PDO::FETCH_COLUMN);
        if (!$indexes) {
            $pdo->exec("
                ALTER TABLE documents
                    ADD INDEX idx_documents_legislative_term (legislative_term_id)
            ");
        }

        $foreignKey = $pdo->query("
            SELECT CONSTRAINT_NAME
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'documents'
              AND CONSTRAINT_NAME = 'fk_documents_legislative_term'
              AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        ")->fetchColumn();
        if (!$foreignKey) {
            $pdo->exec("
                ALTER TABLE documents
                    ADD CONSTRAINT fk_documents_legislative_term
                        FOREIGN KEY (legislative_term_id)
                        REFERENCES terms(id)
                        ON DELETE SET NULL
            ");
        }

        $pdo->exec("
            UPDATE documents d
            INNER JOIN plenary_document_details pdd
                ON pdd.document_id = d.id
               AND pdd.legislative_term_id IS NOT NULL
            SET d.legislative_term_id = pdd.legislative_term_id
            WHERE d.legislative_term_id IS NULL
        ");

        $pdo->exec("
            UPDATE documents d
            INNER JOIN terms t
                ON d.date_received BETWEEN t.start_date AND t.end_date
               AND t.is_deleted = 0
            SET d.legislative_term_id = t.id
            WHERE d.legislative_term_id IS NULL
        ");

        $activeTermId = $pdo->query("
            SELECT id
            FROM terms
            WHERE is_active = 1
              AND is_deleted = 0
            ORDER BY id DESC
            LIMIT 1
        ")->fetchColumn();

        if ($activeTermId) {
            $pdo->prepare("
                UPDATE documents
                SET legislative_term_id = ?
                WHERE legislative_term_id IS NULL
            ")->execute([(int) $activeTermId]);
        }
    }

    public function down(PDO $pdo): void
    {
        $foreignKey = $pdo->query("
            SELECT CONSTRAINT_NAME
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'documents'
              AND CONSTRAINT_NAME = 'fk_documents_legislative_term'
              AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        ")->fetchColumn();
        if ($foreignKey) {
            $pdo->exec("
                ALTER TABLE documents
                    DROP FOREIGN KEY fk_documents_legislative_term
            ");
        }

        $indexes = $pdo->query("
            SELECT INDEX_NAME
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'documents'
              AND INDEX_NAME = 'idx_documents_legislative_term'
        ")->fetchAll(PDO::FETCH_COLUMN);
        if ($indexes) {
            $pdo->exec("
                ALTER TABLE documents
                    DROP INDEX idx_documents_legislative_term
            ");
        }

        $columns = $pdo->query("SHOW COLUMNS FROM documents")
            ->fetchAll(PDO::FETCH_COLUMN, 0);
        if (in_array('legislative_term_id', $columns, true)) {
            $pdo->exec("
                ALTER TABLE documents
                    DROP COLUMN legislative_term_id
            ");
        }
    }
}
