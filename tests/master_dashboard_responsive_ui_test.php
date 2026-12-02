<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/master/dashboard.php');

$checks = [
    'audit activity table uses responsive cards with all columns labeled' => str_contains($view, "['When', 'Actor', 'Action', 'Target', 'IP', 'Description']")
        && str_contains($view, '<table class="inbox-responsive-table w-full text-left text-sm">')
        && str_contains($view, '#master-dashboard-audit-list .inbox-responsive-table tbody > tr:not(.inbox-empty-row) > td:last-child::before')
        && str_contains($view, 'content: "Description";'),
    'recent users table uses responsive cards with all columns labeled' => str_contains($view, "['Name', 'Username', 'Role', 'Status', 'Created']")
        && str_contains($view, '#master-dashboard-recent-users .inbox-responsive-table tbody > tr:not(.inbox-empty-row) > td:last-child::before')
        && str_contains($view, 'content: "Created";')
        && substr_count($view, "require __DIR__ . '/../partials/responsive-inbox-table.php';") === 2,
    'dashboard table content can wrap within responsive cards' => str_contains($view, 'text-xs text-gray-500"><?= htmlspecialchars($row[\'created_at\']')
        && str_contains($view, 'max-w-xs break-words text-xs text-gray-600 xl:truncate'),
    'dashboard sections and action links wrap on small screens' => str_contains($view, 'flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between')
        && str_contains($view, 'flex flex-wrap items-center gap-2')
        && str_contains($view, 'flex min-w-0 items-start gap-4')
        && str_contains($view, 'grid w-full min-w-0 grid-cols-2 gap-4 sm:w-auto'),
    'tables no longer rely on horizontal-scroll-only layout' => !str_contains($view, '<table class="master-responsive-table w-full text-left text-sm">'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Master dashboard responsive UI: OK\n");
