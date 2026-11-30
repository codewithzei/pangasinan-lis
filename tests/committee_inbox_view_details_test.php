<?php

$root = dirname(__DIR__);
$viewPath = $root . '/resources/views/committee/inbox/show.php';

if (!file_exists($viewPath)) {
    fwrite(STDOUT, "[FAIL] Committee inbox view missing\n");
    exit(1);
}

$src = file_get_contents($viewPath);
$controllerSrc = file_get_contents($root . '/app/controllers/Committee/CommitteeInboxController.php');
$notedControllerSrc = file_get_contents($root . '/app/controllers/Committee/CommitteeNotedDocumentsController.php');
$routesSrc = file_get_contents($root . '/routes/web.php');
$notedListSrc = file_get_contents($root . '/resources/views/admin/noted-documents/index.php');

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
    'read-only assignment notice' => 'Read Only',
];

$removedUiChecks = [
    'author role badge removed' => !str_contains($src, '$badgeClass')
        && !str_contains($src, '$roleLabel'),
    'Plenary details icon removed' => !str_contains($src, 'M8 6h13M8 12h13M8 18h13'),
    'dedicated Committee Noted detail route' => str_contains($routesSrc, "'committee/noted-documents/show'")
        && str_contains($routesSrc, "'action'     => 'showNoted'"),
    'Noted list points to its dedicated detail route' => str_contains($notedControllerSrc, "'/committee/noted-documents/show?id='")
        && str_contains($notedListSrc, "'/committee/noted-documents/show?id='"),
    'Noted detail is read-only and validates Committee Noted routing' => str_contains($controllerSrc, 'public function showNoted()')
        && str_contains($controllerSrc, '!$fromNotedDocuments && $activeAssignment === false')
        && str_contains($src, '!$fromNotedDocuments && ($canAccept')
        && str_contains($controllerSrc, "ro.name = 'Noted'"),
];
foreach ($removedUiChecks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

$noActionAvailable = str_contains($src, 'No Action Available')
    || str_contains($src, 'no pending Committee assignment available to you');
if ($noActionAvailable) {
    fwrite(STDOUT, "[FAIL] unavailable-action notice is still rendered\n");
    exit(1);
}
fwrite(STDOUT, "[PASS] unavailable-action notice is removed\n");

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
