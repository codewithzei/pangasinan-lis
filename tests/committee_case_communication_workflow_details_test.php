<?php

$root = dirname(__DIR__);
$casesController = (string) file_get_contents($root . '/app/controllers/Committee/CommitteeCasesController.php');
$communicationsController = (string) file_get_contents($root . '/app/controllers/Committee/CommitteeCommunicationsController.php');
$casesView = (string) file_get_contents($root . '/resources/views/committee/cases/show.php');
$communicationsView = (string) file_get_contents($root . '/resources/views/committee/communications/show.php');
$workflowService = (string) file_get_contents($root . '/app/services/DocumentWorkflowDetailsService.php');

function render_committee_detail_workflow(array $data = []): string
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

function render_action_timeline(array $events): string
{
    $documentEvents = $events;
    ob_start();
    require __DIR__ . '/../resources/views/partials/document-action-timeline.php';
    return (string) ob_get_clean();
}

$caseShowStart = strpos($casesController, 'public function show(): void');
$caseShowEnd = $caseShowStart !== false
    ? strpos($casesController, '// 4. Add timeline action', $caseShowStart)
    : false;
$caseShowAction = $caseShowStart !== false && $caseShowEnd !== false
    ? substr($casesController, $caseShowStart, $caseShowEnd - $caseShowStart)
    : '';

$communicationShowStart = strpos($communicationsController, 'public function show(): void');
$communicationShowEnd = $communicationShowStart !== false
    ? strpos($communicationsController, '// 4. Agenda Show', $communicationShowStart)
    : false;
$communicationShowAction = $communicationShowStart !== false && $communicationShowEnd !== false
    ? substr($communicationsController, $communicationShowStart, $communicationShowEnd - $communicationShowStart)
    : '';

$sample = render_committee_detail_workflow([
    'plenaryDetails' => ['proposed_number' => 'SB-2026-081'],
    'plenaryReadings' => [[
        'reading_number' => 1,
        'action' => 'REFERRED_TO_COMMITTEE',
        'reading_date' => '2026-03-01',
        'remarks' => 'First <reading> note',
        'remark_source' => 'Plenary Communication First Reading',
        'remark_author' => 'Alex Reader',
    ]],
    'committeeHearings' => [[
        'outcome' => 'APPROVED',
        'agenda_number' => 'A-81',
        'performed_at' => '2026-03-02 09:00:00',
        'remarks' => 'Hearing note',
        'remark_author' => 'Jordan Chair',
    ]],
    'committeeCase' => [
        'final_outcome_remarks' => 'Case outcome note',
        'outcome_remark_author' => 'Case Clerk',
    ],
    'committeeEndorsements' => [[
        'endorsement_id' => 12,
        'endorsement_number' => 1,
        'cycle_number' => 1,
        'office_name' => 'Legal Office',
        'submission_remarks' => 'Opinion note',
        'submission_remark_author' => 'Legal Reviewer',
        'remarks' => 'Committee request note',
    ]],
    'committeeCaseActions' => [[
        'action_type' => 'Review',
        'action_date' => '2026-03-03',
        'notes' => 'Action note',
        'notes_author' => 'Action Clerk',
    ]],
    'committeeReports' => [[
        'report_number' => 'CR-2026-081',
        'report_type' => 'COMMITTEE_REPORT',
        'summary_of_findings' => 'Recommendation',
    ]],
]);
$empty = render_committee_detail_workflow();
$timeline = render_action_timeline([[
    'event_type' => 'DOCUMENT_RECEIVED',
    'phase' => 'RECEIVING',
    'performed_by_name' => 'Morgan Receiver',
    'remarks' => 'Received <in good order>',
    'created_at' => '2026-03-01 09:00:00',
]]);

$checks = [
    'Shared workflow data service loads Plenary and Committee records' => str_contains($workflowService, 'function fetch(int $documentId): array')
        && str_contains($workflowService, 'FROM plenary_document_details')
        && str_contains($workflowService, 'FROM plenary_readings')
        && str_contains($workflowService, 'FROM committee_hearings')
        && str_contains($workflowService, 'FROM committee_cases')
        && str_contains($workflowService, 'FROM committee_communications')
        && str_contains($workflowService, 'FROM committee_report_documents')
        && str_contains($workflowService, 'FROM committee_cycle_endorsements')
        && str_contains($workflowService, 'FROM committee_case_actions'),
    'Committee case detail action supplies shared workflow data' => str_contains($caseShowAction, 'new DocumentWorkflowDetailsService($this->pdo)')
        && str_contains($caseShowAction, '$workflowDetails[\'plenaryDetails\']')
        && str_contains($caseShowAction, '$workflowDetails[\'committeeCaseActions\']'),
    'Committee communication detail action supplies shared workflow data' => str_contains($communicationShowAction, 'new DocumentWorkflowDetailsService($this->pdo)')
        && str_contains($communicationShowAction, '$workflowDetails[\'plenaryDetails\']')
        && str_contains($communicationShowAction, '$workflowDetails[\'committeeEndorsementFiles\']'),
    'Both detail views render the shared panel in the document-details column' => strpos($casesView, 'Document Information') < strpos($casesView, 'document-workflow-details.php')
        && strpos($casesView, 'document-workflow-details.php') < strpos($casesView, 'source-information.php')
        && strpos($communicationsView, 'Communication Information') < strpos($communicationsView, 'document-workflow-details.php')
        && strpos($communicationsView, 'document-workflow-details.php') < strpos($communicationsView, 'Hearing information'),
    'Shared workflow panel renders available Plenary and Committee data' => str_contains($sample, 'SB-2026-081')
        && str_contains($sample, 'Plenary Details')
        && str_contains($sample, 'Committee Details')
        && str_contains($sample, 'Agenda A-81')
        && str_contains($sample, 'CR-2026-081')
        && str_contains($sample, '&ldquo;First &lt;reading&gt; note&rdquo;')
        && str_contains($sample, 'From Plenary Communication First Reading · By Alex Reader')
        && str_contains($sample, '&ldquo;Hearing note&rdquo;')
        && str_contains($sample, 'From Committee · Hearing · By Jordan Chair')
        && str_contains($sample, 'From Committee · Case Outcome · By Case Clerk')
        && str_contains($sample, 'From Opinion Office · Legal Office · By Legal Reviewer')
        && str_contains($sample, 'From Committee · Endorsement')
        && str_contains($sample, 'From Committee · Case Action · By Action Clerk')
        && str_contains($timeline, '&ldquo;Received &lt;in good order&gt;&rdquo;')
        && str_contains($timeline, 'Receiving')
        && str_contains($timeline, 'Morgan Receiver'),
    'Shared workflow sections are hidden when no workflow records exist' => !str_contains($empty, 'Plenary Details')
        && !str_contains($empty, 'Committee Details'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Committee case/communication workflow details: OK\n");
