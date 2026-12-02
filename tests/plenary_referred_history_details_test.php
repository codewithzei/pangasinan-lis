<?php

$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryReadingController.php');
$historyView = (string) file_get_contents($root . '/resources/views/plenary/referred-to-committee/show.php');
$receivingView = (string) file_get_contents($root . '/resources/views/receiving/routed-documents/show.php');
$workflowPartial = (string) file_get_contents($root . '/resources/views/partials/document-workflow-details.php');

function render_referred_history_details(?array $details, array $committeeDetails = []): string
{
    $plenaryDetails = $details;
    $plenaryReadings = [];
    $committeeHearings = $committeeDetails['hearings'] ?? [];
    $committeeCase = $committeeDetails['case'] ?? null;
    $committeeCommunication = $committeeDetails['communication'] ?? null;
    $committeeReports = $committeeDetails['reports'] ?? [];
    $committeeEndorsements = $committeeDetails['endorsements'] ?? [];
    $committeeEndorsementFiles = $committeeDetails['endorsement_files'] ?? [];
    $committeeCaseActions = $committeeDetails['case_actions'] ?? [];
    ob_start();
    require __DIR__ . '/../resources/views/partials/document-workflow-details.php';
    return (string) ob_get_clean();
}

$showStart = strpos($controller, 'public function referredToCommitteeShow(): void');
$showEnd = $showStart !== false
    ? strpos($controller, 'public function referredToCommitteeIndex(): void', $showStart)
    : false;
$showAction = $showStart !== false && $showEnd !== false
    ? substr($controller, $showStart, $showEnd - $showStart)
    : '';

$renderedDetails = render_referred_history_details([
    'proposed_number' => 'SB-2026-071',
    'legislative_term_name' => '2025-2028',
    'session_type' => 'REGULAR',
    'plenary_status_name' => 'Referred to Committee',
    'plenary_status_badge_color' => '#2563EB',
], [
    'hearings' => [[
        'outcome' => 'REFERRED_TO_COMMITTEE',
        'agenda_number' => 'A-12',
        'agenda_date' => '2026-02-10',
        'performed_at' => '2026-02-10 09:00:00',
        'remarks' => 'Hearing scheduled',
    ]],
    'case' => [
        'docket_number' => 'CC-2026-001',
        'nature_of_case' => 'Test case',
    ],
    'communication' => [
        'subject' => 'Committee inquiry',
        'date_logged' => '2026-02-11',
    ],
    'reports' => [[
        'report_number' => 'CR-2026-001',
        'report_type' => 'COMMITTEE_REPORT',
        'summary_of_findings' => 'Report summary',
    ]],
    'endorsements' => [[
        'endorsement_id' => 1,
        'office_name' => 'Budget Office',
        'endorsement_number' => 2,
        'cycle_number' => 1,
        'opinion_type' => 'FAVORABLE',
    ]],
    'case_actions' => [[
        'action_type' => 'HEARING',
        'action_date' => '2026-02-12',
        'description' => 'Initial hearing',
    ]],
]);
$emptyCommitteeDetails = render_referred_history_details(null);

$checks = [
    'Referred history controller fetches full Plenary details' => str_contains($showAction, '$plenaryDetails = $this->fetchPlenaryDetails($documentId);'),
    'Referred history loads all Committee Details records' => str_contains($showAction, '$committeeCommunicationStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeEndorsementsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeEndorsementFilesStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeHearings = $hearings;')
        && str_contains($showAction, '$committeeCase = $caseRecord;')
        && str_contains($showAction, '$committeeReports = $reports;')
        && str_contains($showAction, '$committeeCaseActions = $caseActions;'),
    'Referred history passes Plenary details to the shared routed view' => str_contains($historyView, '$plenaryDetails = $plenaryDetails ?? null;')
        && str_contains($historyView, '$committeeHearings = $committeeHearings ?? [];')
        && str_contains($historyView, '$hideLegacyPlenaryDetails = true;')
        && str_contains($historyView, "require __DIR__ . '/../../receiving/routed-documents/show.php';"),
    'Referred history does not duplicate Proposed Number outside Plenary Details' => !str_contains($historyView, 'Proposed number')
        && str_contains($receivingView, 'empty($hideLegacyPlenaryDetails)'),
    'Shared Plenary Details render the record without empty states or duplicate legacy section' => str_contains($renderedDetails, 'SB-2026-071')
        && str_contains($renderedDetails, '2025-2028')
        && str_contains($renderedDetails, 'Plenary Status')
        && !str_contains($workflowPartial, 'No Plenary details have been recorded for this document.'),
    'Shared Committee Details render available workflow records' => str_contains($renderedDetails, 'Committee Details')
        && str_contains($renderedDetails, 'Agenda A-12')
        && str_contains($renderedDetails, 'CC-2026-001')
        && str_contains($renderedDetails, 'Committee inquiry')
        && str_contains($renderedDetails, 'CR-2026-001')
        && str_contains($renderedDetails, 'Budget Office')
        && str_contains($renderedDetails, 'Initial hearing'),
    'Committee Details stay hidden when no committee records exist' => !str_contains($emptyCommitteeDetails, 'Committee Details'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Referred-to-Committee workflow details: OK\n");
