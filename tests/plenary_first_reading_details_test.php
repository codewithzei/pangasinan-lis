<?php

$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryReadingController.php');
$view = (string) file_get_contents($root . '/resources/views/plenary/first-reading/show.php');
$workflowPartial = (string) file_get_contents($root . '/resources/views/partials/document-workflow-details.php');

function render_first_reading_workflow(?array $details): string
{
    $plenaryDetails = $details;
    $plenaryReadings = [];
    ob_start();
    require __DIR__ . '/../resources/views/partials/document-workflow-details.php';
    return (string) ob_get_clean();
}

$showStart = strpos($controller, 'private function firstReadingShowLegislative(): void');
$showEnd = $showStart !== false
    ? strpos($controller, 'public function firstReadingStore(): void', $showStart)
    : false;
$showAction = $showStart !== false && $showEnd !== false
    ? substr($controller, $showStart, $showEnd - $showStart)
    : '';

$checks = [
    'First Reading controller loads Plenary details for the document' => str_contains($showAction, '$plenaryDetails  = $this->fetchPlenaryDetails($documentId);'),
    'First Reading view uses shared Plenary Details between document and source information' => str_contains($view, "require __DIR__ . '/../../partials/document-workflow-details.php'")
        && strpos($view, 'Document Information') < strpos($view, 'document-workflow-details.php')
        && strpos($view, 'document-workflow-details.php') < strpos($view, "partials/source-information.php"),
    'Plenary details only render when Plenary detail or reading records exist' => preg_match('/<\?php if \(!empty\(\$plenaryDetails\) \|\| !empty\(\$plenaryReadings\)\): \?>\s*<section/', $workflowPartial) === 1
        && !str_contains($workflowPartial, 'No Plenary details have been recorded for this document.'),
    'Proposed Number uses the same standard text style as other detail values' => str_contains($workflowPartial, '<dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($plenaryDetails[\'proposed_number\'] ?? \'—\') ?></dd>')
        && !str_contains($workflowPartial, 'font-mono text-sm font-medium text-gray-900"><?= htmlspecialchars($plenaryDetails[\'proposed_number\']'),
    'Proposed number, session type, and target date are not duplicated in Document Information' => !str_contains($view, '$proposedNumber')
        && !str_contains($view, '$sessionType')
        && !str_contains($view, '$targetDate'),
    'First Reading renders Plenary Details when a record exists and hides empty sections' => str_contains(
        render_first_reading_workflow([
            'proposed_number' => 'SB-2026-001',
            'session_type' => 'REGULAR',
        ]),
        'SB-2026-001'
    ) && !str_contains(render_first_reading_workflow(null), 'Plenary Details')
        && !str_contains(render_first_reading_workflow(null), 'Committee Details'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Plenary First Reading Details: OK\n");
