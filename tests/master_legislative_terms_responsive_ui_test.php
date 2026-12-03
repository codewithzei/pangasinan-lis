<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/master/legislative-terms/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Master/TermController.php');

$checks = [
    'active term card uses a flat blue theme and solid progress bar' => str_contains($view, 'rounded-2xl border border-blue-200 bg-blue-50 p-6')
        && str_contains($view, 'rounded-2xl bg-blue-100')
        && str_contains($view, 'text-primary')
        && str_contains($view, 'h-full rounded-full bg-primary transition-all')
        && !str_contains($view, 'bg-gradient-to-br from-emerald-50')
        && !str_contains($view, 'bg-gradient-to-r from-emerald-400 to-primary'),
    'terms table uses the shared responsive card layout' => str_contains($view, "require __DIR__ . '/../../partials/responsive-inbox-table.php';")
        && str_contains($view, '<table class="inbox-responsive-table w-full text-left text-sm">')
        && str_contains($view, "['Term', 'Session', 'Year', 'Date Range', 'Members', 'Status', 'Actions']"),
    'mobile filters preserve the search while editing year and status' => str_contains($view, 'id="master-terms-filter-sheet"')
        && str_contains($view, 'data-inbox-filter-target="#master-terms-filter-sheet"')
        && str_contains($view, 'name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, \'UTF-8\') ?>"')
        && str_contains($view, 'id="master-terms-mobile-year"')
        && str_contains($view, 'id="master-terms-mobile-status"')
        && str_contains($view, 'Apply Filters'),
    'empty table state is excluded from responsive data cards' => str_contains($view, '<tr class="inbox-empty-row">'),
    'active term uses a calendar icon and responsive row actions stay horizontal' => str_contains($view, 'd="M8 7V3m8 4V3m-9 8h10')
        && !str_contains($view, 'd="M13 10V3L4 14h7v7l9-11h-7z"')
        && str_contains($view, '#master-terms-list .inbox-responsive-table tbody > tr:not(.inbox-empty-row) > td:last-child > div')
        && str_contains($view, 'flex-direction: row;')
        && str_contains($view, 'Total Terms'),
    'server-side search and year/status filters remain active' => str_contains($controller, '(t.name LIKE ? OR t.description LIKE ?)')
        && str_contains($controller, 't.year = ?')
        && str_contains($controller, 't.is_active = ?'),
    'pagination clamps page requests to the last available page' => strpos($controller, '$page = min($page, $totalPages);')
        > strpos($controller, '$totalPages = max(1, (int)ceil($totalRows / $perPage));')
        && strpos($controller, '$page = min($page, $totalPages);')
        < strpos($controller, '$offset = ($page - 1) * $perPage;'),
    'pagination keeps active filters and wraps on narrow screens' => str_contains($view, 'if ($search !== \'\') $query[\'search\'] = $search;')
        && str_contains($view, 'if ($filterYear !== \'\') $query[\'year\'] = $filterYear;')
        && str_contains($view, 'if ($filterStatus !== \'\') $query[\'status\'] = $filterStatus;')
        && str_contains($view, 'http_build_query($query)')
        && str_contains($view, 'aria-label="Legislative terms pagination"')
        && !str_contains($view, '<?php if ($totalPages > 1): ?>')
        && str_contains($view, 'flex-wrap items-center justify-center'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Master legislative terms responsive UI: OK\n");
