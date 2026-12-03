<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/master/audit-logs/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Master/AuditLogController.php');
$routes = (string) file_get_contents($root . '/routes/web.php');

$checks = [
    'CSV export is removed from the page and route' => !str_contains($view, 'Export CSV')
        && !str_contains($controller, 'function exportCsv')
        && !str_contains($routes, "'master/audit-logs/export-csv'"),
    'audit logs use the shared responsive card table' => str_contains($view, "require __DIR__ . '/../../partials/responsive-inbox-table.php';")
        && str_contains($view, '<table class="inbox-responsive-table w-full text-left text-sm">')
        && str_contains($view, "['Action', 'Description', 'Entity', 'User / IP', 'Changes', 'Timestamp', 'Details']"),
    'mobile search preserves all filters and filter sheet exposes each filter' => str_contains($view, 'data-inbox-filter-target="#master-audit-logs-filter-sheet"')
        && str_contains($view, 'id="master-audit-logs-filter-sheet"')
        && str_contains($view, 'name="action" value="<?= htmlspecialchars((string)$filterAction')
        && str_contains($view, 'name="date_from" value="<?= htmlspecialchars((string)$filterDateFrom')
        && str_contains($view, 'name="date_to" value="<?= htmlspecialchars((string)$filterDateTo')
        && str_contains($view, 'id="master-audit-logs-mobile-action"')
        && str_contains($view, 'id="master-audit-logs-mobile-date-from"')
        && str_contains($view, 'id="master-audit-logs-mobile-date-to"')
        && str_contains($view, 'Apply Filters'),
    'empty state marker is on the empty tbody row, not the table header' => preg_match('/<tbody[^>]*>\s*<\?php if \(empty\(\$logs\)\): \?>\s*<tr class="inbox-empty-row">/', $view) === 1
        && preg_match('/<thead[\s\S]*?class="inbox-empty-row"[\s\S]*?<\/thead>/', $view) !== 1,
    'existing server-side search and filters remain active' => str_contains($controller, '(al.description LIKE ? OR al.entity_type LIKE ? OR al.entity_id LIKE ?)')
        && str_contains($controller, 'al.action = ?')
        && str_contains($controller, 'DATE(al.created_at) >= ?')
        && str_contains($controller, 'DATE(al.created_at) <= ?'),
    'pagination clamps requests to the last available page' => strpos($controller, '$page = min($page, $totalPages);')
        > strpos($controller, '$totalPages = max(1, (int)ceil($totalRows / $perPage));')
        && strpos($controller, '$page = min($page, $totalPages);')
        < strpos($controller, '$offset = ($page - 1) * $perPage;'),
    'pagination remains visible, accessible, and preserves every filter' => str_contains($view, 'if ($search !== \'\') $query[\'search\'] = $search;')
        && str_contains($view, 'if ($filterAction !== \'\') $query[\'action\'] = $filterAction;')
        && str_contains($view, 'if ($filterDateFrom !== \'\') $query[\'date_from\'] = $filterDateFrom;')
        && str_contains($view, 'if ($filterDateTo !== \'\') $query[\'date_to\'] = $filterDateTo;')
        && str_contains($view, 'http_build_query($query)')
        && str_contains($view, 'aria-label="Audit logs pagination"')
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

fwrite(STDOUT, "Master audit logs responsive UI: OK\n");
