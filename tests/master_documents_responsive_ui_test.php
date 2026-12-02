<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/master/documents/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Master/DocumentRegistryController.php');

$checks = [
    'summary cards follow the routed documents card style' => str_contains($view, 'relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm')
        && str_contains($view, 'All system documents')
        && str_contains($view, 'Documents I Modified'),
    'document registry table uses the shared responsive card layout' => str_contains($view, "require __DIR__ . '/../../partials/responsive-inbox-table.php';")
        && str_contains($view, '<table class="inbox-responsive-table w-full text-left text-sm">')
        && str_contains($view, "['Tracking Number', 'Subject Matter / Type', 'Status', 'Division', 'Date Routed', 'Routed By', 'Actions']"),
    'responsive document cards use the routed page action and status badge styles' => !str_contains($view, '#master-document-registry-list .inbox-responsive-table')
        && str_contains($view, 'rounded-full px-2.5 py-1 text-xs font-semibold')
        && str_contains($view, 'h-1.5 w-1.5 rounded-full')
        && str_contains($view, '<span>Review</span>'),
    'mobile controls preserve search and modified-by-me filter state' => str_contains($view, 'id="master-documents-filter-sheet"')
        && str_contains($view, 'data-inbox-filter-target="#master-documents-filter-sheet"')
        && str_contains($view, 'name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, \'UTF-8\') ?>"')
        && str_contains($view, 'name="edited_by" value="me"')
        && str_contains($view, 'Apply Filters'),
    'mobile filter sheet includes the document type and status options' => str_contains($view, 'id="master-documents-mobile-type"')
        && str_contains($view, 'id="master-documents-mobile-status"')
        && str_contains($view, 'foreach ($documentTypes as $type)')
        && str_contains($view, 'foreach ($documentStatuses as $status)'),
    'empty table state is excluded from responsive data cards' => preg_match('/<tbody[^>]*>\s*<\?php if \(\$documents === \[\]\): \?>\s*<tr class="inbox-empty-row">/', $view) === 1
        && preg_match('/<thead[\s\S]*?class="inbox-empty-row"[\s\S]*?<\/thead>/', $view) !== 1,
    'server-side search, type, status, and edited-by-me filters remain active' => str_contains($controller, 'd.tracking_number LIKE ?')
        && str_contains($controller, 'd.document_type_id = ?')
        && str_contains($controller, 'd.current_status_id = ?')
        && str_contains($controller, 'if ($filterEditedByMe)'),
    'pagination clamps page requests to the last available page' => strpos($controller, '$page = min($page, $totalPages);')
        > strpos($controller, '$totalPages = max(1, (int)ceil($totalRows / $perPage));')
        && strpos($controller, '$page = min($page, $totalPages);')
        < strpos($controller, '$offset = ($page - 1) * $perPage;'),
    'pagination is always visible, preserves all filters, and wraps on narrow screens' => str_contains($view, 'if ($search !== \'\') $query[\'search\'] = $search;')
        && str_contains($view, 'if ($filterType !== \'\') $query[\'type\'] = $filterType;')
        && str_contains($view, 'if ($filterStatus !== \'\') $query[\'status\'] = $filterStatus;')
        && str_contains($view, 'if ($filterEditedByMe) $query[\'edited_by\'] = \'me\';')
        && str_contains($view, 'http_build_query($query)')
        && str_contains($view, 'aria-label="Document registry pagination"')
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

fwrite(STDOUT, "Master documents responsive UI: OK\n");
