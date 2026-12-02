<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/user/history/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/UserHistoryController.php');

$checks = [
    'admin logs route renders the shared responsive history view' => str_contains($controller, "'admin/logs' => 'admin/logs',")
        && str_contains($controller, "require __DIR__ . '/../../resources/views/user/history/index.php';"),
    'receiving logs route renders the shared responsive history view' => str_contains($controller, "'receiving/logs' => 'receiving/logs',")
        && str_contains($controller, "require __DIR__ . '/../../resources/views/user/history/index.php';"),
    'SPSEC logs route renders the shared responsive history view' => str_contains($controller, "'spsec/logs' => 'spsec/logs',")
        && str_contains($controller, "require __DIR__ . '/../../resources/views/user/history/index.php';"),
    'Plenary logs route renders the shared responsive history view' => str_contains($controller, "'plenary/logs' => 'plenary/logs',")
        && str_contains($controller, "require __DIR__ . '/../../resources/views/user/history/index.php';"),
    'activity history uses the responsive card-table partial' => str_contains($view, "require __DIR__ . '/../../partials/responsive-inbox-table.php';")
        && str_contains($view, '<table class="inbox-responsive-table w-full text-left text-sm">')
        && str_contains($view, "['Date / Time', 'Action', 'Activity', 'Record']"),
    'mobile record card resets action-column alignment' => str_contains($view, 'td:first-child {')
        && str_contains($view, 'padding-right: 0;')
        && str_contains($view, 'td:last-child {')
        && str_contains($view, 'display: block;'),
    'long activity and record text can wrap on small screens' => str_contains($view, 'class="break-words px-6 py-4 text-gray-700"')
        && str_contains($view, 'class="break-words font-medium text-gray-800"'),
    'mobile filter and pagination controls fit narrow viewports' => str_contains($view, 'data-inbox-filter-target="#user-history-filter-sheet"')
        && str_contains($view, 'flex max-w-full flex-wrap items-center justify-center gap-1'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "User history responsive UI: OK\n");