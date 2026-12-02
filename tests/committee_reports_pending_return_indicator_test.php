<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/controllers/Committee/CommitteeReportsController.php');
$view = (string) file_get_contents($root . '/resources/views/committee/reports/index.php');

$checks = [
    'Report query counts linked documents that have not been returned' =>
        str_contains($controller, 'SUM(CASE WHEN document_rows.is_returned = 0 THEN 1 ELSE 0 END) AS pending_count')
        && str_contains($controller, 'COALESCE(rir.pending_count, 0)    AS pending_document_count'),
    'Reports with recently added documents sort to the top' =>
        str_contains($controller, 'MAX(crd.created_at)                AS latest_document_added_at')
        && str_contains($controller, 'ORDER BY latest_document_added_at DESC, cr.created_at DESC, cr.id DESC'),
    'Desktop and mobile report lists show a yellow glow for pending documents' =>
        substr_count($view, '$hasPendingDocuments = (int) ($rpt[\'pending_document_count\'] ?? 0) > 0;') === 2
        && substr_count($view, 'title="Has documents not yet returned to Plenary"') === 2
        && substr_count($view, 'animate-ping rounded-full bg-yellow-400') === 2
        && substr_count($view, 'shadow-[0_0_8px_2px_rgba(234,179,8,0.65)]') === 2,
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }

    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Committee reports pending-return indicator: OK\n");
