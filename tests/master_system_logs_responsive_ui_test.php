<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/master/system-logs/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Master/SystemLogController.php');
$routes = (string) file_get_contents($root . '/routes/web.php');

$checks = [
    'CSV export is removed from the page and route' => !str_contains($view, 'Export CSV')
        && !str_contains($controller, 'function exportCsv')
        && !str_contains($routes, "'master/system-logs/export-csv'"),
    'system logs use the shared responsive card table' => str_contains($view, "require __DIR__ . '/../../partials/responsive-inbox-table.php';")
        && str_contains($view, '<table class="inbox-responsive-table w-full text-left text-sm">')
        && str_contains($view, "['Level', 'Message', 'User / IP', 'Request', 'Timestamp', 'Actions']"),
    'mobile search preserves all filters and filter sheet exposes each filter' => str_contains($view, 'data-inbox-filter-target="#master-system-logs-filter-sheet"')
        && str_contains($view, 'id="master-system-logs-filter-sheet"')
        && str_contains($view, 'name="level" value="<?= htmlspecialchars((string)$filterLevel')
        && str_contains($view, 'name="method" value="<?= htmlspecialchars((string)$filterMethod')
        && str_contains($view, 'name="date_from" value="<?= htmlspecialchars((string)$filterDateFrom')
        && str_contains($view, 'name="date_to" value="<?= htmlspecialchars((string)$filterDateTo')
        && str_contains($view, 'id="master-system-logs-mobile-level"')
        && str_contains($view, 'id="master-system-logs-mobile-method"')
        && str_contains($view, 'id="master-system-logs-mobile-date-from"')
        && str_contains($view, 'id="master-system-logs-mobile-date-to"')
        && str_contains($view, 'Apply Filters'),
    'empty state marker is on the empty tbody row, not the table header' => preg_match('/<tbody[^>]*>\s*<\?php if \(empty\(\$logs\)\): \?>\s*<tr class="inbox-empty-row">/', $view) === 1
        && preg_match('/<thead[\s\S]*?class="inbox-empty-row"[\s\S]*?<\/thead>/', $view) !== 1,
    'existing server-side search and filters remain active' => str_contains($controller, '(sl.message LIKE ? OR sl.request_url LIKE ? OR sl.ip_address LIKE ?)')
        && str_contains($controller, 'sl.log_level = ?')
        && str_contains($controller, 'sl.request_method = ?')
        && str_contains($controller, 'DATE(sl.created_at) >= ?')
        && str_contains($controller, 'DATE(sl.created_at) <= ?'),
    'pagination clamps requests to the last available page' => strpos($controller, '$page = min($page, $totalPages);')
        > strpos($controller, '$totalPages = max(1, (int)ceil($totalRows / $perPage));')
        && strpos($controller, '$page = min($page, $totalPages);')
        < strpos($controller, '$offset = ($page - 1) * $perPage;'),
    'pagination remains visible, accessible, and preserves every filter' => str_contains($view, 'if ($search !== \'\') $query[\'search\'] = $search;')
        && str_contains($view, 'if ($filterLevel !== \'\') $query[\'level\'] = $filterLevel;')
        && str_contains($view, 'if ($filterMethod !== \'\') $query[\'method\'] = $filterMethod;')
        && str_contains($view, 'if ($filterDateFrom !== \'\') $query[\'date_from\'] = $filterDateFrom;')
        && str_contains($view, 'if ($filterDateTo !== \'\') $query[\'date_to\'] = $filterDateTo;')
        && str_contains($view, 'http_build_query($query)')
        && str_contains($view, 'aria-label="System logs pagination"')
        && str_contains($view, 'aria-current="page"')
        && !str_contains($view, '<?php if ($totalPages > 1): ?>')
        && str_contains($view, 'flex flex-wrap items-center justify-center'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Master system logs responsive UI: OK\n");
