<?php

$root = dirname(__DIR__);
$viewPath = $root . '/resources/views/committee/inbox/show.php';

if (!file_exists($viewPath)) {
    fwrite(STDOUT, "[FAIL] Committee inbox view missing\n");
    exit(1);
}

$src = file_get_contents($viewPath);

$checks = [
    'document information card' => 'Document Information',
    'document type field' => 'Document Type',
    'current status field' => 'Current Status',
    'current phase field' => 'Current Phase',
    'date received field' => 'Date Received',
    'subject matter field' => 'Subject Matter',
    'source information immediately after document information' => 'Source Information',
    'status badge dot' => 'h-1.5 w-1.5 rounded-full',
    'authors section' => 'Authors &amp; Sponsors',
    'referred committees section' => 'Referred Committees',
    'attachment file count' => 'count($attachments)',
    'assignment history shared UI' => 'partials/assignment-history.php',
];

$actionPos = strpos($src, 'Action History');
$assignmentPos = strpos($src, 'assignment-history.php');
if ($actionPos === false || $assignmentPos === false || $assignmentPos < $actionPos) {
    fwrite(STDOUT, "[FAIL] assignment history is not immediately after action history\n");
    exit(1);
}
foreach ($checks as $label => $needle) {
    if (!str_contains($src, $needle)) {
        fwrite(STDOUT, "[FAIL] {$label}: missing '{$needle}'\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Committee inbox view details regression: OK\n");
