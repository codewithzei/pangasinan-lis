<?php
ob_start();

$success = $success ?? null;
$error = $error ?? null;
$pageTitle = $pageTitle ?? 'Audit Logs';
$headerTitle = $headerTitle ?? 'Audit Logs';
$pageSubtitle = $pageSubtitle ?? '';
$totalLogs = $totalLogs ?? 0;
$createLogs = $createLogs ?? 0;
$updateLogs = $updateLogs ?? 0;
$deleteLogs = $deleteLogs ?? 0;
$totalRows = $totalRows ?? 0;
$search = $search ?? '';
$filterAction = $filterAction ?? '';
$filterDateFrom = $filterDateFrom ?? '';
$filterDateTo = $filterDateTo ?? '';
$logs = $logs ?? [];
$totalPages = $totalPages ?? 1;
$page = $page ?? 1;
$accent = $accent ?? 'emerald';

function actionBadgeClass(string $action): string {
    return match (strtoupper($action)) {
        'CREATE' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        'UPDATE', 'ARCHIVE', 'RESTORE' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        'DELETE' => 'bg-red-50 text-red-700 ring-1 ring-red-200',
        'LOGIN' => 'bg-blue-50 text-blue-700',
        'LOGOUT' => 'bg-gray-100 text-gray-700',
        'VIEW' => 'bg-indigo-50 text-indigo-700',
        'EXPORT' => 'bg-purple-50 text-purple-700',
        'IMPORT' => 'bg-pink-50 text-pink-700',
        default => 'bg-gray-100 text-gray-700',
    };
}
?>

<div class="space-y-6">

    <section class="overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative px-6 py-7 sm:px-8">
            <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100">USER ACTIVITY &amp; ACCOUNTABILITY</p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100">
                        <?= htmlspecialchars($pageSubtitle) ?>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="#"
                        class="hidden inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-primary shadow-sm hover:bg-blue-50 transition">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        Export CSV
                    </a>
                    <button type="button" onclick="openPurgeModal()"
                        class="inline-flex items-center gap-2 rounded-xl bg-white/10 border border-white/20 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/20 transition">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Purge Old
                    </button>
                </div>
            </div>
            <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
            <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
        </div>
    </section>

    <section>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Total Actions</p>
                        <p class="mt-2 text-3xl font-bold text-gray-900"><?= number_format($totalLogs) ?></p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-primary">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-2 text-xs">
                    <span class="rounded-full bg-blue-50 px-2 py-1 font-medium text-primary">All recorded activity</span>
                </div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Created</p>
                        <p class="mt-2 text-3xl font-bold text-gray-900"><?= number_format($createLogs) ?></p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-green-50 text-green-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M12 4v16m8-8H4"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-2 text-xs">
                    <span class="rounded-full bg-blue-50 px-2 py-1 font-medium text-primary">CREATE actions</span>
                </div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Updated</p>
                        <p class="mt-2 text-3xl font-bold text-gray-900"><?= number_format($updateLogs) ?></p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-2 text-xs">
                    <span class="rounded-full bg-amber-50 px-2 py-1 font-medium text-amber-700">UPDATE actions</span>
                </div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Deleted</p>
                        <p class="mt-2 text-3xl font-bold text-gray-900"><?= number_format($deleteLogs) ?></p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50 text-red-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-2 text-xs">
                    <span class="rounded-full bg-red-50 px-2 py-1 font-medium text-red-700">DELETE actions</span>
                </div>
            </div>
        </div>
    </section>

    <section id="master-audit-logs-list" class="rounded-2xl border border-gray-200 bg-white shadow-sm">
        <?php
        $responsiveInboxId = 'master-audit-logs-list';
        $responsiveInboxLabels = ['Action', 'Description', 'Entity', 'User / IP', 'Changes', 'Timestamp', 'Details'];
        require __DIR__ . '/../../partials/responsive-inbox-table.php';
        ?>
        <style>
            @media (max-width: 1279px) {
                #master-audit-logs-list .inbox-responsive-table tbody > tr:not(.inbox-empty-row) > td:last-child {
                    position: static;
                    display: flex;
                    width: 100%;
                    margin-top: 0.25rem;
                    padding: 0.75rem 0 0;
                    justify-content: flex-end;
                    border-top: 1px solid #f3f4f6;
                }
                #master-audit-logs-list .inbox-responsive-table tbody > tr:not(.inbox-empty-row) > td:first-child {
                    padding-right: 0;
                }
                #master-audit-logs-list .inbox-responsive-table tbody > tr:not(.inbox-empty-row) > td:last-child > div {
                    flex-direction: row;
                    align-items: center;
                    justify-content: flex-end;
                }
            }
        </style>
        <div class="flex flex-col gap-4 border-b border-gray-100 px-6 py-5 2xl:flex-row 2xl:items-center 2xl:justify-between">
            <div>
                <h2 class="font-semibold text-gray-900">Audit Trail</h2>
                <p class="mt-1 text-xs text-gray-500">
                    <?= $totalRows ?> record<?= $totalRows !== 1 ? 's' : '' ?> found
                </p>
            </div>
            <form method="GET" action="<?= BASE_URL ?>/master/audit-logs"
                  class="hidden w-full min-w-0 flex-wrap items-center justify-end gap-2 2xl:flex 2xl:flex-1">
                <div class="relative min-w-0 2xl:w-64 2xl:flex-none">
                    <label for="audit-search" class="sr-only">Search audit logs</label>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input id="audit-search" type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search description, entity..."
                           class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white py-2 pl-9 pr-3 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <label class="sr-only" for="audit-action">Action</label>
                <select id="audit-action" name="action" class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 2xl:w-auto 2xl:flex-none">
                        <option value="">All Actions</option>
                        <option value="CREATE" <?= $filterAction === 'CREATE' ? 'selected' : '' ?>>CREATE</option>
                        <option value="UPDATE" <?= $filterAction === 'UPDATE' ? 'selected' : '' ?>>UPDATE</option>
                        <option value="DELETE" <?= $filterAction === 'DELETE' ? 'selected' : '' ?>>DELETE</option>
                        <option value="LOGIN" <?= $filterAction === 'LOGIN' ? 'selected' : '' ?>>LOGIN</option>
                        <option value="LOGOUT" <?= $filterAction === 'LOGOUT' ? 'selected' : '' ?>>LOGOUT</option>
                        <option value="VIEW" <?= $filterAction === 'VIEW' ? 'selected' : '' ?>>VIEW</option>
                        <option value="EXPORT" <?= $filterAction === 'EXPORT' ? 'selected' : '' ?>>EXPORT</option>
                        <option value="ARCHIVE" <?= $filterAction === 'ARCHIVE' ? 'selected' : '' ?>>ARCHIVE</option>
                        <option value="RESTORE" <?= $filterAction === 'RESTORE' ? 'selected' : '' ?>>RESTORE</option>
                        <option value="OTHER" <?= $filterAction === 'OTHER' ? 'selected' : '' ?>>OTHER</option>
                </select>
                <label class="sr-only" for="audit-date-from">From date</label>
                <input id="audit-date-from" type="date" name="date_from" value="<?= htmlspecialchars($filterDateFrom) ?>"
                       class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 2xl:w-auto 2xl:flex-none">
                <label class="sr-only" for="audit-date-to">To date</label>
                <input id="audit-date-to" type="date" name="date_to" value="<?= htmlspecialchars($filterDateTo) ?>"
                       class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 2xl:w-auto 2xl:flex-none">
                <div class="flex shrink-0 items-center gap-2">
                    <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Filter
                    </button>
                    <?php if ($search !== '' || $filterAction !== '' || $filterDateFrom !== '' || $filterDateTo !== ''): ?>
                        <a href="<?= BASE_URL ?>/master/audit-logs"
                           class="inline-flex items-center justify-center whitespace-nowrap rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                            Clear
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="flex min-w-0 items-center gap-2 2xl:hidden">
                <form method="GET" action="<?= BASE_URL ?>/master/audit-logs" class="relative min-w-0 flex-1">
                    <input type="hidden" name="action" value="<?= htmlspecialchars((string)$filterAction, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="date_from" value="<?= htmlspecialchars((string)$filterDateFrom, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="date_to" value="<?= htmlspecialchars((string)$filterDateTo, ENT_QUOTES, 'UTF-8') ?>">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search description, entity..."
                           aria-label="Search audit logs"
                           class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </form>
                <button type="button" data-inbox-filter-target="#master-audit-logs-filter-sheet"
                        aria-label="Open filters" aria-haspopup="dialog"
                        class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 hover:bg-gray-50">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M6 12h12m-9 8h6"/>
                    </svg>
                    <?php if ($filterAction !== '' || $filterDateFrom !== '' || $filterDateTo !== ''): ?>
                        <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary"></span>
                    <?php endif; ?>
                </button>
            </div>
        </div>

        <div id="master-audit-logs-filter-sheet" class="fixed inset-0 z-50 hidden 2xl:hidden">
            <button type="button" class="inbox-filter-backdrop absolute inset-0 bg-gray-950/40" aria-label="Close filters"></button>
            <form method="GET" action="<?= BASE_URL ?>/master/audit-logs" role="dialog" aria-modal="true"
                  aria-labelledby="master-audit-logs-filter-title"
                  class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-2xl bg-white p-5 shadow-2xl">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-5 flex items-center justify-between">
                    <h3 id="master-audit-logs-filter-title" class="font-semibold text-gray-900">Filters</h3>
                    <button type="button" class="inbox-filter-close rounded-lg px-3 py-2 text-sm text-gray-600 hover:bg-gray-100">Close</button>
                </div>
                <div class="space-y-4">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700" for="master-audit-logs-mobile-action">Action</label>
                        <select id="master-audit-logs-mobile-action" name="action" class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white px-3 py-3 text-sm text-gray-800">
                            <option value="">All Actions</option>
                            <option value="CREATE" <?= $filterAction === 'CREATE' ? 'selected' : '' ?>>CREATE</option>
                            <option value="UPDATE" <?= $filterAction === 'UPDATE' ? 'selected' : '' ?>>UPDATE</option>
                            <option value="DELETE" <?= $filterAction === 'DELETE' ? 'selected' : '' ?>>DELETE</option>
                            <option value="LOGIN" <?= $filterAction === 'LOGIN' ? 'selected' : '' ?>>LOGIN</option>
                            <option value="LOGOUT" <?= $filterAction === 'LOGOUT' ? 'selected' : '' ?>>LOGOUT</option>
                            <option value="VIEW" <?= $filterAction === 'VIEW' ? 'selected' : '' ?>>VIEW</option>
                            <option value="EXPORT" <?= $filterAction === 'EXPORT' ? 'selected' : '' ?>>EXPORT</option>
                            <option value="ARCHIVE" <?= $filterAction === 'ARCHIVE' ? 'selected' : '' ?>>ARCHIVE</option>
                            <option value="RESTORE" <?= $filterAction === 'RESTORE' ? 'selected' : '' ?>>RESTORE</option>
                            <option value="OTHER" <?= $filterAction === 'OTHER' ? 'selected' : '' ?>>OTHER</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="master-audit-logs-mobile-date-from">From date</label>
                            <input id="master-audit-logs-mobile-date-from" type="date" name="date_from" value="<?= htmlspecialchars($filterDateFrom) ?>"
                                   class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white px-3 py-3 text-sm text-gray-800">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700" for="master-audit-logs-mobile-date-to">To date</label>
                            <input id="master-audit-logs-mobile-date-to" type="date" name="date_to" value="<?= htmlspecialchars($filterDateTo) ?>"
                                   class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white px-3 py-3 text-sm text-gray-800">
                        </div>
                    </div>
                </div>
                <div class="mt-5 grid <?= $search !== '' || $filterAction !== '' || $filterDateFrom !== '' || $filterDateTo !== '' ? 'grid-cols-2' : 'grid-cols-1' ?> gap-3">
                    <button type="submit" class="w-full rounded-xl bg-primary px-4 py-3 text-sm font-semibold text-white hover:opacity-90">Apply Filters</button>
                    <?php if ($search !== '' || $filterAction !== '' || $filterDateFrom !== '' || $filterDateTo !== ''): ?>
                        <a href="<?= BASE_URL ?>/master/audit-logs"
                           class="flex w-full items-center justify-center rounded-xl border border-gray-200 px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <?php require __DIR__ . '/../../partials/inbox-mobile-filter-script.php'; ?>

        <div class="overflow-x-auto">
            <table class="inbox-responsive-table w-full text-left text-sm">
                <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-6 py-3 font-bold">Action</th>
                        <th class="px-6 py-3 font-bold">Description</th>
                        <th class="px-6 py-3 font-bold">Entity</th>
                        <th class="px-6 py-3 font-bold">User / IP</th>
                        <th class="px-6 py-3 font-bold">Changes</th>
                        <th class="px-6 py-3 font-bold">Timestamp</th>
                        <th class="px-6 py-3 font-bold text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($logs)): ?>
                        <tr class="inbox-empty-row">
                            <td colspan="7" class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                              d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-gray-700">No audit logs found.</p>
                                <p class="mt-1 text-xs text-gray-500">User actions will appear here as they are performed.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-bold tracking-wide <?= actionBadgeClass($l['action']) ?>">
                                    <?= htmlspecialchars($l['action']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="max-w-md">
                                    <div class="font-medium text-gray-900 line-clamp-2"><?= htmlspecialchars($l['description'] ?? '—') ?></div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <?php if ($l['entity_type']): ?>
                                    <div class="inline-flex items-center rounded-md bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700">
                                        <?= htmlspecialchars($l['entity_type']) ?>
                                    </div>
                                    <?php if ($l['entity_id']): ?>
                                        <div class="mt-0.5 text-[11px] text-gray-400 font-mono">#<?= htmlspecialchars($l['entity_id']) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-xs text-gray-400">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <?php $fullName = trim(($l['first_name'] ?? '') . ' ' . ($l['last_name'] ?? '')); ?>
                                <?php if ($fullName): ?>
                                    <div class="text-sm font-medium text-gray-800"><?= htmlspecialchars($fullName) ?></div>
                                    <?php if (!empty($l['user_username'])): ?>
                                        <div class="text-[11px] text-gray-400">@<?= htmlspecialchars($l['user_username']) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="text-sm text-gray-500"><?= $l['user_id'] ? 'User #' . $l['user_id'] : 'System' ?></div>
                                <?php endif; ?>
                                <?php if (!empty($l['ip_address'])): ?>
                                    <div class="mt-0.5 inline-flex items-center rounded-md bg-gray-100 px-1.5 py-0.5 text-[10px] font-mono text-gray-600">
                                        <?= htmlspecialchars($l['ip_address']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <?php
                                $hasOld = $l['old_values'] && $l['old_values'] !== 'null' && $l['old_values'] !== '[]' && $l['old_values'] !== '{}';
                                $hasNew = $l['new_values'] && $l['new_values'] !== 'null' && $l['new_values'] !== '[]' && $l['new_values'] !== '{}';
                                ?>
                                <div class="flex flex-wrap gap-1">
                                    <?php if ($hasOld): ?>
                                        <span class="inline-flex items-center rounded-md bg-rose-50 text-rose-700 ring-1 ring-rose-200 px-1.5 py-0.5 text-[10px] font-semibold">OLD</span>
                                    <?php endif; ?>
                                    <?php if ($hasNew): ?>
                                        <span class="inline-flex items-center rounded-md bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 px-1.5 py-0.5 text-[10px] font-semibold">NEW</span>
                                    <?php endif; ?>
                                    <?php if (!$hasOld && !$hasNew): ?>
                                        <span class="text-[11px] text-gray-400 italic">No diff</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-gray-800"><?= date('M j, Y', strtotime($l['created_at'])) ?></div>
                                <div class="text-[11px] text-gray-400"><?= date('h:i A', strtotime($l['created_at'])) ?></div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <button type="button" onclick="viewLog(<?= $l['id'] ?>)"
                                    class="rounded-lg border border-gray-200 p-1.5 text-gray-500 hover:border-blue-400 hover:bg-blue-50 hover:text-blue-600 transition"
                                    title="View Details">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <nav aria-label="Audit logs pagination"
             class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-6 py-4 sm:flex-row">
            <p class="text-xs text-gray-500">
                Showing page <span class="font-medium text-gray-700"><?= $page ?></span> of
                <span class="font-medium text-gray-700"><?= $totalPages ?></span>
                (<?= $totalRows ?> total records)
            </p>
            <div class="flex flex-wrap items-center justify-center gap-1">
                <?php
                $query = [];
                if ($search !== '') $query['search'] = $search;
                if ($filterAction !== '') $query['action'] = $filterAction;
                if ($filterDateFrom !== '') $query['date_from'] = $filterDateFrom;
                if ($filterDateTo !== '') $query['date_to'] = $filterDateTo;
                $queryString = !empty($query) ? '&' . http_build_query($query) : '';
                ?>
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?><?= $queryString ?>"
                       aria-label="Previous page"
                       class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Prev
                    </a>
                <?php endif; ?>
                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                for ($i = $startPage; $i <= $endPage; $i++):
                ?>
                    <a href="?page=<?= $i ?><?= $queryString ?>"
                       aria-label="Page <?= $i ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>
                       class="rounded-lg border px-3 py-1.5 text-sm font-medium transition <?= $i === $page
                           ? 'border-primary bg-primary text-white'
                           : 'border-gray-200 text-gray-700 hover:bg-gray-50' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?><?= $queryString ?>"
                       aria-label="Next page"
                       class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Next
                    </a>
                <?php endif; ?>
            </div>
        </nav>
    </section>

</div>

<!-- Log Detail Modal -->
<div id="logDetailModal" class="fixed inset-0 z-[100] hidden items-center justify-center" role="dialog" aria-modal="true">
    <div id="logDetailModalBackdrop" class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity opacity-0"></div>
    <div id="logDetailModalPanel" class="relative z-10 w-full max-w-3xl mx-4 bg-white rounded-2xl shadow-2xl border border-gray-100 transform scale-95 opacity-0 transition-all duration-200 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-5">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">Audit Log Details</h3>
                <p id="logDetailSubtitle" class="mt-0.5 text-xs text-gray-500">—</p>
            </div>
            <button type="button" onclick="closeLogDetailModal()" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div id="logDetailContent" class="p-6 space-y-4">
            <div class="text-center py-8 text-gray-400">Loading...</div>
        </div>
        <div class="flex items-center justify-end gap-3 border-t border-gray-100 px-6 py-4 bg-gray-50 rounded-b-2xl">
            <button type="button" onclick="closeLogDetailModal()"
                class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 transition">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Purge Modal -->
<div id="purgeModal" class="fixed inset-0 z-[100] hidden items-center justify-center" role="dialog" aria-modal="true">
    <div id="purgeModalBackdrop" class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity opacity-0"></div>
    <div id="purgeModalPanel" class="relative z-10 w-full max-w-md mx-4 bg-white rounded-2xl shadow-2xl border border-gray-100 transform scale-95 opacity-0 transition-all duration-200">
        <div class="p-6">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-red-100">
                    <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <h3 class="text-lg font-semibold text-gray-900">Purge Old Audit Logs</h3>
                    <p class="mt-1 text-sm text-gray-600">This permanently deletes audit records older than the specified days. This action cannot be undone.</p>
                </div>
            </div>
            <div class="mt-5">
                <label class="mb-1.5 block text-xs font-semibold text-gray-700">
                    Delete logs older than (days)
                </label>
                <input type="number" id="purgeDays" min="7" value="90"
                    class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-red-400 focus:outline-none focus:ring-2 focus:ring-red-400/20">
                <p class="mt-1 text-[11px] text-gray-500">Minimum 7 days retention required.</p>
            </div>
        </div>
        <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 bg-gray-50 rounded-b-2xl">
            <button type="button" onclick="closePurgeModal()"
                class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 transition">
                Cancel
            </button>
            <button type="button" onclick="executePurge()"
                class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 transition shadow-sm">
                <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                Purge Logs
            </button>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div id="toastContainer" class="fixed top-4 right-4 z-[200] space-y-2 pointer-events-none"></div>

<script>
const BASE = '<?= BASE_URL ?>';

function actionBadgeClass(action) {
    const map = {
        'CREATE': 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        'UPDATE': 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        'ARCHIVE': 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        'RESTORE': 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        'DELETE': 'bg-red-50 text-red-700 ring-1 ring-red-200',
        'LOGIN': 'bg-blue-50 text-blue-700',
        'LOGOUT': 'bg-gray-100 text-gray-700',
        'VIEW': 'bg-indigo-50 text-indigo-700',
        'EXPORT': 'bg-purple-50 text-purple-700',
        'IMPORT': 'bg-pink-50 text-pink-700'
    };
    return map[action] || 'bg-gray-100 text-gray-700';
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    const colors = {
        success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
        error: 'border-red-200 bg-red-50 text-red-800',
        info: 'border-blue-200 bg-blue-50 text-blue-800'
    };
    const icons = {
        success: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>',
        error: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>',
        info: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>'
    };
    const iconColors = {
        success: 'bg-emerald-100 text-emerald-600',
        error: 'bg-red-100 text-red-600',
        info: 'bg-blue-100 text-blue-600'
    };
    toast.className = `pointer-events-auto max-w-sm rounded-xl border px-4 py-3 flex items-center gap-3 shadow-lg transform transition-all duration-300 translate-x-full ${colors[type]}`;
    toast.innerHTML = `
        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full ${iconColors[type]}">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">${icons[type]}</svg>
        </div>
        <p class="text-sm font-medium flex-1">${message}</p>
        <button type="button" onclick="this.parentElement.remove()" class="text-current opacity-60 hover:opacity-100">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    `;
    container.appendChild(toast);
    requestAnimationFrame(() => toast.classList.remove('translate-x-full'));
    setTimeout(() => {
        toast.classList.add('translate-x-full');
        setTimeout(() => toast.remove(), 300);
    }, 4500);
}

let logDetailModalOpen = false;
function openLogDetailModal() {
    if (logDetailModalOpen) return;
    logDetailModalOpen = true;
    const m = document.getElementById('logDetailModal');
    const b = document.getElementById('logDetailModalBackdrop');
    const p = document.getElementById('logDetailModalPanel');
    m.classList.remove('hidden');
    m.classList.add('flex');
    requestAnimationFrame(() => {
        b.classList.remove('opacity-0');
        p.classList.remove('scale-95', 'opacity-0');
        p.classList.add('scale-100', 'opacity-100');
    });
}
function closeLogDetailModal() {
    if (!logDetailModalOpen) return;
    logDetailModalOpen = false;
    const m = document.getElementById('logDetailModal');
    const b = document.getElementById('logDetailModalBackdrop');
    const p = document.getElementById('logDetailModalPanel');
    b.classList.add('opacity-0');
    p.classList.remove('scale-100', 'opacity-100');
    p.classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        m.classList.remove('flex');
        m.classList.add('hidden');
    }, 200);
}
document.getElementById('logDetailModalBackdrop')?.addEventListener('click', closeLogDetailModal);

function isPlainObject(v) { return v !== null && typeof v === 'object' && !Array.isArray(v); }

function diffToHtml(oldVal, newVal) {
    const changed = [];
    const keys = new Set();
    if (isPlainObject(oldVal)) Object.keys(oldVal).forEach(k => keys.add(k));
    if (isPlainObject(newVal)) Object.keys(newVal).forEach(k => keys.add(k));
    keys.forEach(k => {
        const o = isPlainObject(oldVal) ? oldVal[k] : undefined;
        const n = isPlainObject(newVal) ? newVal[k] : undefined;
        const oStr = o === undefined ? '(not set)' : (typeof o === 'object' ? JSON.stringify(o) : String(o));
        const nStr = n === undefined ? '(not set)' : (typeof n === 'object' ? JSON.stringify(n) : String(n));
        if (oStr !== nStr) {
            changed.push(`
                <div class="space-y-1.5 py-2 border-b border-gray-100 last:border-0">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">${k}</div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <div class="rounded-lg bg-rose-50 border border-rose-200 p-2.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-rose-500 mb-0.5">Old</div>
                            <div class="text-xs text-rose-800 font-mono break-all whitespace-pre-wrap">${String(oStr).replace(/</g, '&lt;')}</div>
                        </div>
                        <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-2.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 mb-0.5">New</div>
                            <div class="text-xs text-emerald-800 font-mono break-all whitespace-pre-wrap">${String(nStr).replace(/</g, '&lt;')}</div>
                        </div>
                    </div>
                </div>`);
        }
    });
    return changed.length ? changed.join('') : '<p class="text-xs text-gray-400 italic">No field-level changes detected.</p>';
}

async function viewLog(id) {
    document.getElementById('logDetailContent').innerHTML = '<div class="text-center py-8 text-gray-400">Loading...</div>';
    openLogDetailModal();
    try {
        const res = await fetch(`<?= BASE_URL ?>/master/audit-logs/show?id=${id}`);
        const data = await res.json();
        if (!data.success) {
            document.getElementById('logDetailContent').innerHTML = `<div class="text-center py-8 text-red-500">${data.message}</div>`;
            return;
        }
        const l = data.data;
        const fullName = (l.first_name || l.last_name) ? `${l.first_name || ''} ${l.last_name || ''}`.trim() : (l.user_id ? `User #${l.user_id}` : 'System');
        document.getElementById('logDetailSubtitle').textContent = `Audit #${l.id} — ${l.created_at}`;

        const oldHtml = l.old_values && Object.keys(l.old_values).length
            ? `<pre class="mt-2 rounded-lg bg-gray-900 p-4 text-[11px] leading-relaxed text-gray-100 overflow-x-auto">${JSON.stringify(l.old_values, null, 2)}</pre>`
            : '<span class="text-xs text-gray-400 italic">No old values</span>';

        const newHtml = l.new_values && Object.keys(l.new_values).length
            ? `<pre class="mt-2 rounded-lg bg-gray-900 p-4 text-[11px] leading-relaxed text-gray-100 overflow-x-auto">${JSON.stringify(l.new_values, null, 2)}</pre>`
            : '<span class="text-xs text-gray-400 italic">No new values</span>';

        const hasDiff = (l.old_values && Object.keys(l.old_values).length) || (l.new_values && Object.keys(l.new_values).length);
        const diffHtml = hasDiff ? diffToHtml(l.old_values, l.new_values) : '<p class="text-xs text-gray-400 italic">No change data available.</p>';

        document.getElementById('logDetailContent').innerHTML = `
            <div class="space-y-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-md px-2.5 py-1 text-[11px] font-bold tracking-wide ${actionBadgeClass(l.action)}">${l.action}</span>
                    ${l.entity_type ? `<span class="inline-flex items-center rounded-md bg-indigo-50 text-indigo-700 px-2 py-0.5 text-[11px] font-semibold">${l.entity_type}</span>` : ''}
                    ${l.entity_id ? `<span class="text-[11px] font-mono text-gray-500">#${l.entity_id}</span>` : ''}
                </div>

                ${l.description ? `
                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                    <p class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Description</p>
                    <p class="text-sm text-gray-800 whitespace-pre-wrap">${l.description.replace(/</g, '&lt;')}</p>
                </div>` : ''}

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-gray-200 p-4">
                        <p class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Performed By</p>
                        <p class="text-sm font-medium text-gray-800">${fullName}</p>
                        ${l.user_username ? `<p class="text-[11px] text-gray-400">@${l.user_username}</p>` : ''}
                    </div>
                    <div class="rounded-xl border border-gray-200 p-4">
                        <p class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">IP Address</p>
                        <p class="text-sm font-mono text-gray-800">${l.ip_address || '—'}</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 p-4">
                        <p class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Timestamp</p>
                        <p class="text-sm text-gray-800">${l.created_at}</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 p-4">
                        <p class="mb-1 text-[10px] font-semibold uppercase tracking-wider text-gray-400">User Agent</p>
                        <p class="text-xs text-gray-600 truncate" title="${l.user_agent || ''}">${l.user_agent || '—'}</p>
                    </div>
                </div>

                ${hasDiff ? `
                <div class="rounded-xl border border-gray-200 p-4">
                    <p class="mb-2.5 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Field-by-Field Diff</p>
                    <div class="space-y-1">${diffHtml}</div>
                </div>` : ''}

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-gray-200 p-4">
                        <p class="mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Old Values (JSON)</p>
                        ${oldHtml}
                    </div>
                    <div class="rounded-xl border border-gray-200 p-4">
                        <p class="mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-gray-400">New Values (JSON)</p>
                        ${newHtml}
                    </div>
                </div>
            </div>
        `;
    } catch (e) {
        document.getElementById('logDetailContent').innerHTML = '<div class="text-center py-8 text-red-500">Failed to load log details.</div>';
    }
}

let purgeModalOpen = false;
function openPurgeModal() {
    if (purgeModalOpen) return;
    purgeModalOpen = true;
    document.getElementById('purgeDays').value = 90;
    const m = document.getElementById('purgeModal');
    const b = document.getElementById('purgeModalBackdrop');
    const p = document.getElementById('purgeModalPanel');
    m.classList.remove('hidden');
    m.classList.add('flex');
    requestAnimationFrame(() => {
        b.classList.remove('opacity-0');
        p.classList.remove('scale-95', 'opacity-0');
        p.classList.add('scale-100', 'opacity-100');
    });
}
function closePurgeModal() {
    if (!purgeModalOpen) return;
    purgeModalOpen = false;
    const m = document.getElementById('purgeModal');
    const b = document.getElementById('purgeModalBackdrop');
    const p = document.getElementById('purgeModalPanel');
    b.classList.add('opacity-0');
    p.classList.remove('scale-100', 'opacity-100');
    p.classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        m.classList.remove('flex');
        m.classList.add('hidden');
    }, 200);
}
document.getElementById('purgeModalBackdrop')?.addEventListener('click', closePurgeModal);

async function executePurge() {
    const days = parseInt(document.getElementById('purgeDays').value);
    if (isNaN(days) || days < 7) {
        showToast('Retention must be at least 7 days.', 'error');
        return;
    }
    try {
        const fd = new FormData();
        fd.append('days', days);
        const res = await fetch('<?= BASE_URL ?>/master/audit-logs/clear-old', { method: 'POST', body: fd });
        const data = await res.json();
        showToast(data.message, data.success ? 'success' : 'error');
        if (data.success) {
            closePurgeModal();
            setTimeout(() => location.reload(), 900);
        }
    } catch (e) { showToast('Network error.', 'error'); }
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        if (logDetailModalOpen) closeLogDetailModal();
        if (purgeModalOpen) closePurgeModal();
    }
});
<?php if ($success): ?>
showToast(<?= json_encode((string)$success) ?>, 'success');
<?php endif; ?>
<?php if ($error): ?>
showToast(<?= json_encode((string)$error) ?>, 'error');
<?php endif; ?>
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
