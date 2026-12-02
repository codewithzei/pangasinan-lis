<?php

$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/controllers/Committee/CommitteeHearingController.php');
$delegatedView = (string) file_get_contents($root . '/resources/views/committee/referred/document-show.php');
$receivingView = (string) file_get_contents($root . '/resources/views/receiving/routed-documents/show.php');

function render_committee_hearing_workflow_details(array $data = []): string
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

$showStart = strpos($controller, 'public function show(): void');
$showEnd = $showStart !== false
    ? strpos($controller, 'public function store(): void', $showStart)
    : false;
$showAction = $showStart !== false && $showEnd !== false
    ? substr($controller, $showStart, $showEnd - $showStart)
    : '';

$rendered = render_committee_hearing_workflow_details([
    'plenaryDetails' => ['proposed_number' => 'SB-2026-032'],
    'plenaryReadings' => [[
        'reading_number' => 1,
        'action' => 'REFERRED_TO_COMMITTEE',
        'reading_date' => '2026-03-01',
    ]],
    'committeeHearings' => [[
        'outcome' => 'APPROVED',
        'agenda_number' => 'A-32',
        'performed_at' => '2026-03-02 09:00:00',
    ]],
    'committeeReports' => [[
        'report_number' => 'CR-2026-032',
        'report_type' => 'COMMITTEE_REPORT',
        'summary_of_findings' => 'Committee report summary',
    ]],
]);
$empty = render_committee_hearing_workflow_details();

$checks = [
    'Hearing controller loads Plenary detail and reading records' => str_contains($showAction, '$plenaryDetailsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$plenaryReadings = $plenaryFirstReading ? [['),
    'Hearing controller loads all Committee workflow types and files' => str_contains($showAction, '$committeeHearingsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeCaseStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeCommunicationStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeReportsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeEndorsementsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeEndorsementFilesStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeCaseActionsStmt = $this->pdo->prepare('),
    'Hearing view delegates to the routed detail template with shared workflow panel' => str_contains($delegatedView, "require __DIR__ . '/../../receiving/routed-documents/show.php';")
        && str_contains($receivingView, "require __DIR__ . '/../../partials/document-workflow-details.php';")
        && str_contains($showAction, '$hideLegacyPlenaryDetails = true;'),
    'Shared Plenary and Committee panels render available workflow data' => str_contains($rendered, 'SB-2026-032')
        && str_contains($rendered, 'Plenary Details')
        && str_contains($rendered, 'Committee Details')
        && str_contains($rendered, 'Agenda A-32')
        && str_contains($rendered, 'CR-2026-032'),
    'Workflow panels remain hidden without records' => !str_contains($empty, 'Plenary Details')
        && !str_contains($empty, 'Committee Details'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Committee Hearing workflow details: OK\n");
