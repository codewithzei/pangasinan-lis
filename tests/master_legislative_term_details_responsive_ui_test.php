<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/master/legislative-terms/show.php');

$checks = [
    'responsive detail sections have a fixed layout gap' => str_contains($view, '<div class="detail-page flex flex-col gap-6">'),
    'term header follows the list-page guide and omits the breadcrumb' => str_contains($view, 'bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md')
        && str_contains($view, 'LEGISLATIVE TERM MANAGEMENT')
        && str_contains($view, 'sm:flex-row sm:items-center sm:px-8 sm:py-7')
        && !str_contains($view, '<nav')
        && str_contains($view, 'min-w-0 flex-1')
        && str_contains($view, 'break-words text-2xl font-bold')
        && !str_contains($view, 'h-14 w-14 shrink-0 items-center justify-center rounded-2xl'),
    'back control matches the routed detail icon button' => str_contains($view, 'aria-label="Back to legislative terms"')
        && str_contains($view, 'bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white')
        && str_contains($view, 'M15 19l-7-7 7-7'),
    'term summary cards follow the routed page accent and icon style' => str_contains($view, 'grid grid-cols-1 gap-4 sm:grid-cols-2')
        && substr_count($view, 'relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm') === 2
        && str_contains($view, 'absolute inset-x-0 top-0 h-1 bg-primary')
        && str_contains($view, 'absolute inset-x-0 top-0 h-1 bg-emerald-500')
        && str_contains($view, 'text-3xl font-bold tabular-nums text-gray-900'),
    'assigned members use the shared responsive card table' => str_contains($view, "require __DIR__ . '/../../partials/responsive-inbox-table.php';")
        && str_contains($view, '<table class="inbox-responsive-table w-full text-left text-sm">')
        && str_contains($view, "['Member', 'Position', 'District', 'Assigned', 'Actions']")
        && str_contains($view, 'id="master-term-assigned-members"'),
    'empty assigned-members state is excluded from responsive data cards' => preg_match('/<tbody[^>]*>\s*<\?php if \(empty\(\$legislators\)\): \?>\s*<tr class="inbox-empty-row">/', $view) === 1
        && preg_match('/<thead[\s\S]*?class="inbox-empty-row"[\s\S]*?<\/thead>/', $view) !== 1,
    'member assignment search and row actions remain available' => str_contains($view, 'id="memberSearch"')
        && str_contains($view, 'name="member_ids[]"')
        && str_contains($view, 'id="selectAllMembers"')
        && str_contains($view, 'onclick="removeMember('),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Legislative term details responsive UI: OK\n");
