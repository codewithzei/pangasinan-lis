<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$hearingIndex = file_get_contents($root . '/resources/views/committee/hearing/index.php');
$routes = file_get_contents($root . '/routes/web.php');
$sidebar = file_get_contents($root . '/resources/views/layouts/sidebar.php');
$historyController = file_get_contents($root . '/app/controllers/Plenary/PlenaryReadingController.php');
$historyView = file_get_contents($root . '/resources/views/plenary/status-list/show.php');

$checks = [
    'MFR detail URL uses a Committee route and carries hearing context' =>
        str_contains($hearingIndex, "return BASE_URL . '/committee/hearing/document-history/show?'")
        && str_contains($hearingIndex, "'source' => 'committee/hearing'")
        && !str_contains($hearingIndex, "return BASE_URL . '/plenary/resubmissions/show?'")
        && !str_contains($hearingIndex, "return BASE_URL . '/committee/inbox/show?'"),
    'Committee history route invokes the shared read-only detail action' =>
        str_contains($routes, "'committee/hearing/document-history/show' => [")
        && str_contains($routes, "'controller' => 'Plenary/PlenaryReadingController'")
        && str_contains($routes, "'action'     => 'resubmissionShow'"),
    'MFR View actions use the document detail URL with or without a report' =>
        substr_count($hearingIndex, "hearingDocumentViewUrl((int) \$doc['document_id'], true") === 2
        && substr_count($hearingIndex, "hearingDocumentViewUrl((int) \$doc['document_id'], \$isMfr") === 2,
    'Committee sidebar highlights the hearing list from history details' =>
        str_contains($sidebar, "\$currentRoute === 'committee/hearing/document-history/show'")
        && str_contains($sidebar, "\$currentRoute = 'committee/hearing';"),
    'shared history returns to the filtered Committee hearing list' =>
        str_contains($historyController, "\$_GET['source'] ?? ''")
        && str_contains($historyController, "'committee/hearing'")
        && str_contains($historyController, "\$documentHistoryBackRoute = 'committee/hearing'")
        && str_contains($historyController, "\$documentHistoryBackLabel = 'Back to Committee Hearings'"),
    'history view uses the controller-provided return destination and label' =>
        str_contains($historyView, '$documentHistoryBackRoute = $documentHistoryBackRoute ??')
        && str_contains($historyView, '$documentHistoryBackLabel'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
