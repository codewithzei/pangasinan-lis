<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/master/users/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Master/UserAccountController.php');

$checks = [
    'user accounts table uses the shared responsive card layout' => str_contains($view, "require __DIR__ . '/../../partials/responsive-inbox-table.php';")
        && str_contains($view, '<table class="inbox-responsive-table w-full text-left text-sm">')
        && str_contains($view, "['Name', 'Username', 'Email', 'Role', 'Status', 'Actions']"),
    'mobile filters preserve search and expose all account statuses' => str_contains($view, 'id="master-users-filter-sheet"')
        && str_contains($view, 'data-inbox-filter-target="#master-users-filter-sheet"')
        && str_contains($view, 'name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, \'UTF-8\') ?>"')
        && str_contains($view, 'id="master-users-mobile-status"')
        && str_contains($view, 'value="deactivated"')
        && str_contains($view, 'value="blocked"')
        && str_contains($view, 'Apply Filters'),
    'empty table state is excluded from responsive data cards' => preg_match('/<tbody[^>]*>\s*<\?php if \(empty\(\$accounts\)\): \?>\s*<tr class="inbox-empty-row">/', $view) === 1
        && preg_match('/<thead[\s\S]*?class="inbox-empty-row"[\s\S]*?<\/thead>/', $view) !== 1,
    'change status is disabled for the signed-in account and rejected by the controller' => str_contains($view, "<?= \$isSelf ? 'disabled' : '' ?>")
        && str_contains($view, 'Cannot change your own account status')
        && str_contains($controller, 'if ($userId !== null && (int)$id === (int)$userId)')
        && str_contains($controller, 'You cannot change the status of your own signed-in account.'),
    'user profiles support photo upload, replacement, and initials fallback' => str_contains($view, 'enctype="multipart/form-data"')
        && str_contains($view, 'name="photo" id="accountPhoto"')
        && str_contains($view, 'id="accountPhotoRemoveBtn" onclick="removeAccountPhoto()"')
        && str_contains($view, 'name="remove_photo" id="accountPhotoRemove"')
        && str_contains($view, 'function removeAccountPhoto()')
        && str_contains($view, 'Undo remove')
        && str_contains($view, 'BASE}/public/${currentAccountPhotoPath')
        && str_contains($view, 'accountInitials($a)')
        && str_contains($controller, 'ui.profile_path')
        && str_contains($controller, 'function handlePhotoUpload(array $file)')
        && str_contains($controller, 'profile_path = ?')
        && str_contains($controller, "\$_POST['remove_photo'] ?? '0') === '1' ? null : \$oldPhotoPath")
        && str_contains($controller, '$photoPath = $upload[\'path\'];'),
    'server-side search and account status filters remain active' => str_contains($controller, 'ua.username LIKE ? OR ua.email LIKE ?')
        && str_contains($controller, 'ua.status = ?')
        && str_contains($controller, "'active', 'deactivated', 'blocked'"),
    'pagination clamps page requests to the last available page' => strpos($controller, '$page = min($page, $totalPages);')
        > strpos($controller, '$totalPages = max(1, (int)ceil($totalRows / $perPage));')
        && strpos($controller, '$page = min($page, $totalPages);')
        < strpos($controller, '$offset = ($page - 1) * $perPage;'),
    'pagination is always visible, preserves filters, and wraps on narrow screens' => str_contains($view, 'if ($search !== \'\') $query[\'search\'] = $search;')
        && str_contains($view, 'if ($filterStatus !== \'\') $query[\'status\'] = $filterStatus;')
        && str_contains($view, 'http_build_query($query)')
        && str_contains($view, 'aria-label="User accounts pagination"')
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

fwrite(STDOUT, "Master user accounts responsive UI: OK\n");
