<?php

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/services/DocumentService.php';

$pdo = (new Database())->connect();
$service = new DocumentService($pdo);

$pdo->beginTransaction();
try {
    $pdo->exec('UPDATE terms SET is_active = 0 WHERE is_deleted = 0');

    $errors = $service->validateSubmission([
        'date_received' => date('Y-m-d'),
        'time_received' => '09:00:00',
        'subject_matter' => 'No active term guard test',
        'document_type_id' => 1,
        'source_type_id' => 1,
        'checklist_items' => [],
    ]);

    if (!in_array(
        'An active legislative term is required before receiving documents.',
        $errors,
        true
    )) {
        throw new RuntimeException('Submission was not rejected when no legislative term was active.');
    }

    echo "PASS: Document submissions require an active legislative term.\n";
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}
