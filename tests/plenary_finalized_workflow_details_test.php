<?php

$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryReadingController.php');
$view = (string) file_get_contents($root . '/resources/views/plenary/status-list/show.php');

function render_finalized_workflow_details(array $data = []): string
{
    $plenaryDetails = $data['plenaryDetails'] ?? null;
    $plenaryReadings = $data['plenaryReadings'] ?? [];
    $committeeHearings = $data['committeeHearings'] ?? [];
    $committeeCase = $data['committeeCase'] ?? null;
    $committeeCommunication = $data['committeeCommunication'] ?? null;
    $committeeReports = $data['committeeReports'] ?? [];
    $committeeEndorsements = $data['committeeEndorsements'] ?? [];
    $committeeEndorsementFiles = $data['committeeEndorsementFiles'] ?? [];
    $committeeCaseActions = $data['committeeCaseActions'] ?? [];
    ob_start();
    require __DIR__ . '/../resources/views/partials/document-workflow-details.php';
    return (string) ob_get_clean();
}

$showStart = strpos($controller, 'public function statusListShow(): void');
$showEnd = $showStart !== false
    ? strpos($controller, 'public function resubmissionShow(): void', $showStart)
    : false;
$showAction = $showStart !== false && $showEnd !== false
    ? substr($controller, $showStart, $showEnd - $showStart)
    : '';

$rendered = render_finalized_workflow_details([
    'plenaryDetails' => ['proposed_number' => 'SB-2026-002'],
    'plenaryReadings' => [[
        'reading_number' => 2,
        'action' => 'APPROVED',
        'reading_date' => '2026-02-02',
    ]],
    'committeeHearings' => [[
        'outcome' => 'APPROVED',
        'agenda_number' => 'A-02',
        'performed_at' => '2026-02-10 09:00:00',
    ]],
    'committeeReports' => [[
        'report_number' => 'CR-2026-002',
        'report_type' => 'COMMITTEE_REPORT',
        'summary_of_findings' => 'Final recommendation',
    ]],
]);
$empty = render_finalized_workflow_details();

$checks = [
    'Finalized detail action loads Plenary reading and Committee workflow records' => str_contains($showAction, '$plenaryReadings = array_values(array_filter([$firstReading, $secondReading]));')
        && str_contains($showAction, '$committeeHearingsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeCommunicationStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeReportsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeEndorsementsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeEndorsementFilesStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeCaseActions = $committeeCaseProceedings;'),
    'Finalized detail view includes the shared workflow panel' => str_contains($view, "require __DIR__ . '/../../partials/document-workflow-details.php';")
        && strpos($view, 'Document Details') < strpos($view, 'document-workflow-details.php')
        && strpos($view, 'document-workflow-details.php') < strpos($view, 'Source Information'),
    'Proposed Number is shown only in the shared Plenary panel' => !str_contains($view, '>Proposed Number</dt>'),
    'Shared Plenary and Committee panels render available records' => str_contains($rendered, 'SB-2026-002')
        && str_contains($rendered, 'Plenary Details')
        && str_contains($rendered, 'Committee Details')
        && str_contains($rendered, 'Agenda A-02')
        && str_contains($rendered, 'CR-2026-002'),
    'Shared workflow panels remain hidden without workflow records' => !str_contains($empty, 'Plenary Details')
        && !str_contains($empty, 'Committee Details'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Finalized Plenary Workflow Details: OK\n");
