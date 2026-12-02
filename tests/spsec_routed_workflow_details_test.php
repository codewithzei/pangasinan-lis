<?php

$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/controllers/Spsec/SpsecRoutedDocumentController.php');
$view = (string) file_get_contents($root . '/resources/views/spsec/routed/show.php');
$workflowPartial = (string) file_get_contents($root . '/resources/views/partials/document-workflow-details.php');

$showStart = strpos($controller, 'public function show(): void');
$showEnd = $showStart !== false
    ? strpos($controller, 'private function markAllSelectedAuthorGroups', $showStart)
    : false;
$showAction = $showStart !== false && $showEnd !== false
    ? substr($controller, $showStart, $showEnd - $showStart)
    : '';

$checks = [
    'SP Secretary show loads Plenary and Committee workflow records' => str_contains($showAction, 'FROM plenary_document_details pdd')
        && str_contains($showAction, 'FROM plenary_readings')
        && str_contains($showAction, 'FROM committee_hearings ch')
        && str_contains($showAction, 'FROM committee_cases')
        && str_contains($showAction, 'FROM committee_communications cc')
        && str_contains($showAction, 'FROM committee_report_documents crd')
        && str_contains($showAction, 'FROM committee_cycle_endorsements e')
        && str_contains($showAction, 'FROM committee_case_actions cca')
        && str_contains($showAction, 'committee_endorsement_submission_files cesf'),
    'SP Secretary view includes shared workflow details after document information' => str_contains($view, "require __DIR__ . '/../../partials/document-workflow-details.php'")
        && strpos($view, 'Document Information') < strpos($view, 'document-workflow-details.php')
        && strpos($view, 'document-workflow-details.php') < strpos($view, 'Source Information'),
    'SP Secretary author and committee empty states use neutral borders without icons' => str_contains($view, '<div class="mt-4 rounded-xl border border-gray-200 bg-gray-50/50 p-4">')
        && str_contains($view, '<div class="mt-3 rounded-xl border border-gray-200 bg-gray-50/50 p-4">')
        && str_contains($view, 'No authors have been assigned to this document.')
        && str_contains($view, 'No committees have been assigned to this document.'),
    'Shared Plenary and Committee sections stay hidden when empty' => preg_match('/<\?php if \(!empty\(\$plenaryDetails\) \|\| !empty\(\$plenaryReadings\)\): \?>\s*<section/', $workflowPartial) === 1
        && preg_match('/<\?php if \(!empty\(\$committeeHearings\).*?\): \?>\s*<section/s', $workflowPartial) === 1
        && !str_contains($workflowPartial, 'No Plenary details have been recorded for this document.')
        && !str_contains($workflowPartial, 'No Committee details have been recorded for this document.'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "SP Secretary routed workflow details: OK\n");
