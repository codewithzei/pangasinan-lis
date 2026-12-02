<?php

$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryReportsController.php');
$receivingView = (string) file_get_contents($root . '/resources/views/receiving/routed-documents/show.php');

function render_plenary_report_document_workflow(array $data = []): string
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

$showStart = strpos($controller, 'public function documentShow(): void');
$showEnd = $showStart !== false
    ? strpos($controller, 'private function buildSearchClause(', $showStart)
    : false;
$showAction = $showStart !== false && $showEnd !== false
    ? substr($controller, $showStart, $showEnd - $showStart)
    : '';

$rendered = render_plenary_report_document_workflow([
    'plenaryDetails' => ['proposed_number' => 'SB-2026-027'],
    'plenaryReadings' => [[
        'reading_number' => 1,
        'action' => 'REFERRED_TO_COMMITTEE',
        'reading_date' => '2026-02-01',
    ]],
    'committeeHearings' => [[
        'outcome' => 'APPROVED',
        'agenda_number' => 'A-27',
        'performed_at' => '2026-02-10 09:00:00',
    ]],
    'committeeReports' => [[
        'report_number' => 'CR-2026-027',
        'report_type' => 'COMMITTEE_REPORT',
        'summary_of_findings' => 'Report recommendation',
    ]],
]);
$empty = render_plenary_report_document_workflow();

$checks = [
    'Plenary report document action loads full Plenary and Committee details' => str_contains($showAction, 'ds.name AS plenary_status_name')
        && str_contains($showAction, '$plenaryReadingsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeHearingsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeCaseStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeCommunicationStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeReportsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeEndorsementsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeEndorsementFilesStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeCaseActionsStmt = $this->pdo->prepare('),
    'Routed document template includes shared workflow details' => str_contains($receivingView, "require __DIR__ . '/../../partials/document-workflow-details.php';"),
    'Plenary report action prevents duplicate legacy Plenary details' => str_contains($showAction, '$hideLegacyPlenaryDetails = true;'),
    'Shared Plenary and Committee panels render available data' => str_contains($rendered, 'SB-2026-027')
        && str_contains($rendered, 'Plenary Details')
        && str_contains($rendered, 'Committee Details')
        && str_contains($rendered, 'Agenda A-27')
        && str_contains($rendered, 'CR-2026-027'),
    'Shared panels remain hidden without workflow records' => !str_contains($empty, 'Plenary Details')
        && !str_contains($empty, 'Committee Details'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Plenary Report Document Details: OK\n");
