<?php

require_once __DIR__ . '/../config/database.php';

class SubjectMatterRevisionService
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? (new Database())->connect();
    }

    public function revisions(int $documentId): array
    {
        $revisions = [];

        try {
            $this->pdo->query('SELECT 1 FROM document_subject_history LIMIT 1');
            $stmt = $this->pdo->prepare("
                SELECT h.*, ua.username
                FROM document_subject_history h
                LEFT JOIN user_accounts ua ON ua.id = h.changed_by
                WHERE h.document_id = ?
                ORDER BY h.changed_at ASC
            ");
            $stmt->execute([$documentId]);
            foreach ($stmt->fetchAll() as $row) {
                $revisions[] = [
                    'old' => $row['old_subject_matter'],
                    'new' => $row['new_subject_matter'],
                    'changed_by' => $row['username'] ?: 'Unknown user',
                    'changed_at' => $row['changed_at'],
                    'source' => 'History',
                ];
            }
        } catch (Throwable $e) {
            // The table is optional in deployments that predate subject history.
        }

        $stmt = $this->pdo->prepare("
            SELECT al.*, ua.username
            FROM audit_logs al
            LEFT JOIN user_accounts ua ON ua.id = al.user_id
            WHERE al.entity_type = 'Document' AND CAST(al.entity_id AS CHAR) = ?
            ORDER BY al.created_at ASC
        ");
        $stmt->execute([(string)$documentId]);

        $auditRows = $stmt->fetchAll();
        $initialSubject = null;
        $latestAudit = null;
        foreach ($auditRows as $row) {
            $oldValues = json_decode((string)$row['old_values'], true);
            $newValues = json_decode((string)$row['new_values'], true);
            $oldSubject = is_array($oldValues) ? ($oldValues['subject_matter'] ?? null) : null;
            $newSubject = is_array($newValues) ? ($newValues['subject_matter'] ?? null) : null;

            if ($initialSubject === null && strtoupper((string)$row['action']) === 'CREATE' && $newSubject !== null) {
                $initialSubject = $newSubject;
            }
            if (strtoupper((string)$row['action']) === 'UPDATE') {
                $latestAudit = $row;
            }

            if ($oldSubject !== null && $newSubject !== null && $oldSubject !== $newSubject) {
                $revisions[] = [
                    'old' => $oldSubject,
                    'new' => $newSubject,
                    'changed_by' => $row['username'] ?: 'Unknown user',
                    'changed_at' => $row['created_at'],
                    'source' => 'Audit log',
                ];
            }
        }

        $documentStmt = $this->pdo->prepare('SELECT subject_matter FROM documents WHERE id = ?');
        $documentStmt->execute([$documentId]);
        $currentSubject = $documentStmt->fetchColumn();

        $hasExplicitRevision = array_filter(
            $revisions,
            fn($revision) => $revision['source'] === 'Audit log'
                || $revision['source'] === 'Document event'
                || $revision['source'] === 'History'
        ) !== [];

        if (
            !$hasExplicitRevision
            && $initialSubject !== null
            && $currentSubject !== false
            && (string)$initialSubject !== (string)$currentSubject
        ) {
            $revisions[] = [
                'old' => $initialSubject,
                'new' => $currentSubject,
                'changed_by' => $latestAudit['username'] ?? 'Not recorded',
                'changed_at' => $latestAudit['created_at'] ?? null,
                'source' => 'Initial-to-current comparison',
            ];
        }

        try {
            $stmt = $this->pdo->prepare("
                SELECT de.*, ua.username
                FROM document_events de
                LEFT JOIN user_accounts ua ON ua.id = de.performed_by
                WHERE de.document_id = ? AND de.event_type = 'SUBJECT_MATTER_CHANGED'
                ORDER BY de.created_at ASC
            ");
            $stmt->execute([$documentId]);
            foreach ($stmt->fetchAll() as $row) {
                $metadata = json_decode((string)$row['metadata'], true);
                if (!is_array($metadata)) {
                    continue;
                }
                $oldSubject = $metadata['old_subject_matter'] ?? $metadata['old_subject'] ?? null;
                $newSubject = $metadata['new_subject_matter'] ?? $metadata['new_subject'] ?? null;
                if ($oldSubject === null || $newSubject === null) {
                    continue;
                }
                $revisions[] = [
                    'old' => $oldSubject,
                    'new' => $newSubject,
                    'changed_by' => $row['username'] ?: 'Unknown user',
                    'changed_at' => $row['created_at'],
                    'source' => 'Document event',
                ];
            }
        } catch (Throwable $e) {
            // Document events are optional if the table is unavailable.
        }

        usort($revisions, fn($a, $b) => strcmp((string)$a['changed_at'], (string)$b['changed_at']));
        return $revisions;
    }
}
