<?php

$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryCommController.php');
$view = (string) file_get_contents($root . '/resources/views/plenary/communications/show.php');
$adminView = (string) file_get_contents($root . '/resources/views/admin/communications/show.php');

$showStart = strpos($controller, 'public function show(): void');
$showEnd = $showStart !== false
    ? strpos($controller, '// Private helpers', $showStart)
    : false;
$showAction = $showStart !== false && $showEnd !== false
    ? substr($controller, $showStart, $showEnd - $showStart)
    : '';

$checks = [
    'Plenary Communication controller loads source, creator and attachment data' => str_contains($showAction, 'st.name        AS source_type')
        && str_contains($showAction, 'creator.username AS created_by_username')
        && str_contains($showAction, '$attachmentsStmt = $this->pdo->prepare(')
        && str_contains($showAction, '$attachments = $attachmentsStmt->fetchAll(PDO::FETCH_ASSOC);'),
    'Plenary Communication page matches the Admin detail hierarchy' => str_contains($view, 'bg-gradient-to-br from-primary')
        && str_contains($view, '>Document Information</h2>')
        && str_contains($view, "require __DIR__ . '/../../partials/source-information.php';")
        && str_contains($view, '>Attachments</h2>')
        && str_contains($view, '>Metadata</h2>')
        && str_contains($adminView, '>Document Information</h2>')
        && str_contains($adminView, '>Attachments</h2>')
        && str_contains($adminView, '>Metadata</h2>'),
    'Plenary Communication layout keeps Plenary-specific details and navigation' => str_contains($view, '>Plenary First Reading</h2>')
        && str_contains($view, 'aria-label="Back to Plenary Communications"')
        && !str_contains($view, 'Back to Communications')
        && str_contains($view, 'communication_category_name'),
    'Main content and sidebar use responsive order like the Admin sample' => str_contains($view, 'order-2 flex min-w-0 flex-col gap-6 lg:order-1 lg:col-span-2')
        && str_contains($view, 'order-1 min-w-0 space-y-6 lg:order-2'),
    'Shared history panels remain connected' => str_contains($view, "require __DIR__ . '/../../partials/document-action-timeline.php';")
        && str_contains($view, "require __DIR__ . '/../../partials/assignment-history.php';"),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Plenary Communication detail layout: OK\n");
