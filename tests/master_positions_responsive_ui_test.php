<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/master/positions/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Master/PositionController.php');
$sortTableColumnsHidden = true;
foreach (glob($root . '/resources/views/master/*/index.php') as $masterView) {
    $content = (string) file_get_contents($masterView);
    if (preg_match('/<th[^>]*>[^<]*Sort(?: Order)?[^<]*<\/th>/i', $content)
        || preg_match('/\[.*[\'"]Sort[\'"].*\]/', $content)
        || preg_match('/#<\?=\s*\(int\)\$[^[]+\[\'sort_order\'\]\s*\?>/', $content)) {
        $sortTableColumnsHidden = false;
        break;
    }
}

$checks = [
    'positions table uses the shared responsive card layout' => str_contains($view, "require __DIR__ . '/../../partials/responsive-inbox-table.php';")
        && str_contains($view, '<table class="inbox-responsive-table w-full text-left text-sm">')
        && str_contains($view, "['Position', 'Status', 'Actions']")
        && !str_contains($view, "['Position', 'Abbreviation', 'Sort', 'Status', 'Actions']")
        && !str_contains($view, "['Position', 'Sort', 'Status', 'Actions']"),
    'sort table columns are hidden across master index pages' => $sortTableColumnsHidden,
    'mobile filters preserve search and expose the status filter' => str_contains($view, 'id="master-positions-filter-sheet"')
        && str_contains($view, 'data-inbox-filter-target="#master-positions-filter-sheet"')
        && str_contains($view, 'name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, \'UTF-8\') ?>"')
        && str_contains($view, 'id="master-positions-mobile-status"')
        && str_contains($view, 'Apply Filters'),
    'empty table state is excluded from responsive data cards' => preg_match('/<tbody[^>]*>\s*<\?php if \(empty\(\$positions\)\): \?>\s*<tr class="inbox-empty-row">/', $view) === 1
        && preg_match('/<thead[\s\S]*?class="inbox-empty-row"[\s\S]*?<\/thead>/', $view) !== 1,
    'server-side search and status filters remain active' => str_contains($controller, '(p.name LIKE ? OR p.abbreviation LIKE ? OR p.description LIKE ?)')
        && str_contains($controller, 'p.is_active = ?'),
    'pagination clamps page requests to the last available page' => strpos($controller, '$page = min($page, $totalPages);')
        > strpos($controller, '$totalPages = max(1, (int)ceil($totalRows / $perPage));')
        && strpos($controller, '$page = min($page, $totalPages);')
        < strpos($controller, '$offset = ($page - 1) * $perPage;'),
    'pagination is always visible, preserves filters, and wraps on narrow screens' => str_contains($view, 'if ($search !== \'\') $query[\'search\'] = $search;')
        && str_contains($view, 'if ($filterStatus !== \'\') $query[\'status\'] = $filterStatus;')
        && str_contains($view, 'http_build_query($query)')
        && str_contains($view, 'aria-label="Positions pagination"')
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

fwrite(STDOUT, "Master positions responsive UI: OK\n");
