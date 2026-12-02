<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/committee/referred/index.php');
$tableStart = strpos($view, '<table class="referred-table referred-documents-table');
$tableEnd = $tableStart === false ? false : strpos($view, '</table>', $tableStart);

if ($tableStart === false || $tableEnd === false) {
    fwrite(STDOUT, "[FAIL] Referred documents table is present\n");
    exit(1);
}

$table = substr($view, $tableStart, $tableEnd - $tableStart);
$readyTableStart = strpos($view, '<table class="referred-table ready-agenda-table');
$readyTableEnd = $readyTableStart === false ? false : strpos($view, '</table>', $readyTableStart);
if ($readyTableStart === false || $readyTableEnd === false) {
    fwrite(STDOUT, "[FAIL] Ready for Agenda table is present\n");
    exit(1);
}
$readyTable = substr($view, $readyTableStart, $readyTableEnd - $readyTableStart);

$checks = [
    'tracking and subject columns are clearly labeled' =>
        str_contains($table, '>Tracking #</th>')
        && str_contains($table, 'data-label="Tracking #"')
        && str_contains($table, 'Subject Matter / Document Type'),
    'date, referrer, status, and action each have columns' =>
        str_contains($table, '>Date Referred</th>')
        && str_contains($table, '>Referred By</th>')
        && str_contains($table, '>Status</th>')
        && str_contains($table, '>Action</th>'),
    'empty-state colspan matches six columns' => str_contains($table, 'colspan="6"'),
    'referrer identity is displayed' =>
        str_contains($table, 'data-label="Referred By"')
        && str_contains($table, '$doc[\'referred_by_username\']')
        && str_contains($table, '$doc[\'referred_by_name\']'),
    'referrer comes from the incoming route to Committee' =>
        str_contains(
            (string) file_get_contents($root . '/app/controllers/Committee/CommitteeReferredController.php'),
            "LEFT JOIN user_accounts rb  ON rb.id  = referral.routed_by"
        )
        && str_contains(
            (string) file_get_contents($root . '/app/controllers/Committee/CommitteeReferredController.php'),
            "WHERE to_phase = 'COMMITTEE' AND from_phase <> 'COMMITTEE'"
        ),
    'desktop column widths total 100 percent' =>
        str_contains($view, 'referred-table.referred-documents-table td:nth-child(1) { width: 17%; }')
        && str_contains($view, 'referred-table.referred-documents-table td:nth-child(2) { width: 28%; }')
        && str_contains($view, 'referred-table.referred-documents-table td:nth-child(3) { width: 12%; }')
        && str_contains($view, 'referred-table.referred-documents-table td:nth-child(4) { width: 17%; }')
        && str_contains($view, 'referred-table.referred-documents-table td:nth-child(5) { width: 12%; }')
        && str_contains($view, 'referred-table.referred-documents-table td:nth-child(6) { width: 14%; }'),
    'mobile card does not repeat referral date' =>
        substr_count($view, 'Date Referred</dt>') === 1,
    'Ready for Agenda table labels tracking and subject fields clearly' =>
        str_contains($readyTable, '>Tracking #</th>')
        && str_contains($readyTable, 'data-label="Tracking #"')
        && str_contains($readyTable, 'Subject Matter / Document Type'),
    'Ready for Agenda table groups status and resolution notes' =>
        str_contains($readyTable, 'Status / Resolution Notes')
        && str_contains($readyTable, 'No resolution notes'),
    'Ready for Agenda empty state spans five columns' =>
        str_contains($readyTable, 'colspan="5"'),
    'desktop and mobile both offer details and schedule actions' =>
        substr_count($readyTable, '/committee/referred/agenda?id=') === 1
        && substr_count($view, '/committee/referred/agenda?id=<?= (int) $doc[\'document_id\'] ?>') >= 2,
    'mobile card includes resolved date and time' =>
        str_contains($view, 'Date Resolved</dt>')
        && str_contains($view, "date('g:i A', strtotime(\$doc['resolved_at']))"),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Committee referred tab UI regression: OK\n");
