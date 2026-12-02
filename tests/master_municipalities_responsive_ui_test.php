<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/master/municipalities/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Master/MuniCityController.php');

$checks = [
    'municipalities table uses the shared responsive card layout' => str_contains($view, "require __DIR__ . '/../../partials/responsive-inbox-table.php';")
        && str_contains($view, '<table class="inbox-responsive-table w-full text-left text-sm">')
        && str_contains($view, "['Municipality / City', 'District', 'Type', 'Sort', 'Status', 'Actions']"),
    'mobile filters preserve search and expose district and status controls' => str_contains($view, 'id="master-municipalities-filter-sheet"')
        && str_contains($view, 'data-inbox-filter-target="#master-municipalities-filter-sheet"')
        && str_contains($view, 'id="master-municipalities-mobile-district"')
        && str_contains($view, 'id="master-municipalities-mobile-status"')
        && str_contains($view, 'name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, \'UTF-8\') ?>"')
        && str_contains($view, 'name="district_id" value="<?= htmlspecialchars((string)$districtFilter, ENT_QUOTES, \'UTF-8\') ?>"')
        && str_contains($view, 'Apply Filters'),
    'empty table state is excluded from responsive data cards' => preg_match('/<tbody[^>]*>\s*<\?php if \(empty\(\$municipalities\)\): \?>\s*<tr class="inbox-empty-row">/', $view) === 1
        && preg_match('/<thead[\s\S]*?class="inbox-empty-row"[\s\S]*?<\/thead>/', $view) !== 1,
    'server-side search and filters remain active' => str_contains($controller, '(m.name LIKE ? OR m.type LIKE ? OR m.description LIKE ? OR d.name LIKE ?)')
        && str_contains($controller, 'm.is_active = ?')
        && str_contains($controller, 'm.district_id = ?'),
    'pagination clamps page requests to the last available page' => strpos($controller, '$page = min($page, $totalPages);')
        > strpos($controller, '$totalPages = max(1, (int)ceil($totalRows / $perPage));')
        && strpos($controller, '$page = min($page, $totalPages);')
        < strpos($controller, '$offset = ($page - 1) * $perPage;'),
    'pagination is always visible, preserves every filter, and wraps on narrow screens' => str_contains($view, 'if ($search !== \'\') $query[\'search\'] = $search;')
        && str_contains($view, 'if ($filterStatus !== \'\') $query[\'status\'] = $filterStatus;')
        && str_contains($view, 'if ($districtFilter !== \'\') $query[\'district_id\'] = $districtFilter;')
        && str_contains($view, 'http_build_query($query)')
        && str_contains($view, 'aria-label="Municipalities pagination"')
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

fwrite(STDOUT, "Master municipalities responsive UI: OK\n");
