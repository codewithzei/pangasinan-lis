<?php

$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryReadingController.php');
$view = (string) file_get_contents($root . '/resources/views/plenary/second-reading/show.php');

function render_second_reading_workflow(array $data = []): string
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

$showStart = strpos($controller, 'public function secondReadingShow(): void');
$showEnd = $showStart !== false
    ? strpos($controller, 'public function validateSecondReadingNumber(): void', $showStart)
    : false;
$showAction = $showStart !== false && $showEnd !== false
    ? substr($controller, $showStart, $showEnd - $showStart)
    : '';

$rendered = render_second_reading_workflow([
    'plenaryDetails' => ['proposed_number' => 'SB-2026-001'],
    'plenaryReadings' => [[
        'reading_number' => 1,
        'action' => 'REFERRED_TO_COMMITTEE',
        'reading_date' => '2026-01-15',
    ]],
    'committeeHearings' => [[
        'outcome' => 'APPROVED',
        'agenda_number' => 'A-15',
        'performed_at' => '2026-01-20 09:00:00',
    ]],
    'committeeReports' => [[
        'report_number' => 'CR-2026-001',
        'report_type' => 'COMMITTEE_REPORT',
        'summary_of_findings' => 'Committee recommendation',
    ]],
]);
$empty = render_second_reading_workflow();

$checks = [
    'Second Reading controller loads Plenary and Committee records' => str_contains($showAction, '$plenaryDetails = $this->fetchPlenaryDetails($documentId);')
        && str_contains($showAction, '$plenaryReadingsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeHearingsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeCommunicationStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeReportsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeEndorsementsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$committeeEndorsementFilesStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$this->fetchCommitteeCaseForDocument($documentId)')
        && str_contains($showAction, '$this->fetchCaseProceedingsForDocument('),
    'Second Reading view renders the shared workflow details after Document Information' => strpos($view, 'Document Information') < strpos($view, 'document-workflow-details.php')
        && strpos($view, 'document-workflow-details.php') < strpos($view, "partials/source-information.php"),
    'Shared Plenary and Committee details render available records' => str_contains($rendered, 'SB-2026-001')
        && str_contains($rendered, 'Plenary Details')
        && str_contains($rendered, 'Committee Details')
        && str_contains($rendered, 'Agenda A-15')
        && str_contains($rendered, 'CR-2026-001'),
    'Shared workflow sections remain hidden when no records exist' => !str_contains($empty, 'Plenary Details')
        && !str_contains($empty, 'Committee Details'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Plenary Second Reading Details: OK\n");
