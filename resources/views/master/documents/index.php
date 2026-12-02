<?php
$headerTitle = $headerTitle ?? 'Document Registry';
ob_start();
?>
<?php
$filterType = $filterType ?? '';
$filterStatus = $filterStatus ?? '';
$filterEditedByMe = $filterEditedByMe ?? false;
$documentTypes = $documentTypes ?? [];
$documentStatuses = $documentStatuses ?? [];
?>
<div class="space-y-6">
    <section class="overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative px-6 py-7 sm:px-8">
            <div class="relative z-10 max-w-3xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100">SUPER ADMIN · SYSTEM-WIDE TRACKING</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl"><?= htmlspecialchars($pageTitle) ?></h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100"><?= htmlspecialchars($pageSubtitle) ?></p>
            </div>
            <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
            <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
        </div>
    </section>

    <?php if ($success): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <section class="grid gap-4 sm:grid-cols-2">
        <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <span class="absolute inset-x-0 top-0 h-1 bg-primary"></span>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-gray-500">All system documents</p>
                    <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format($totalDocuments) ?></p>
                    <p class="mt-1 text-[11px] text-gray-400">Across all divisions</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-primary">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </span>
            </div>
        </article>
        <a href="<?= BASE_URL ?>/master/documents?edited_by=me"
            class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:bg-blue-50">
            <span class="absolute inset-x-0 top-0 h-1 bg-blue-500"></span>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-gray-500">Documents I Modified</p>
                    <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format($modifiedDocumentsCount) ?></p>
                    <p class="mt-1 text-[11px] text-gray-400">Your document corrections</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </span>
            </div>
        </a>
    </section>

    <section id="master-document-registry-list" class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <?php
        $responsiveInboxId = 'master-document-registry-list';
        $responsiveInboxLabels = ['Tracking Number', 'Subject Matter / Type', 'Status', 'Division', 'Date Routed', 'Routed By', 'Actions'];
        require __DIR__ . '/../../partials/responsive-inbox-table.php';
        ?>
        <div class="flex flex-col gap-4 border-b border-gray-100 px-6 py-5 2xl:flex-row 2xl:items-center 2xl:justify-between">
            <div>
                <h2 class="font-semibold text-gray-900">Document Registry</h2>
                <p class="mt-1 text-xs text-gray-500"><?= number_format($totalRows) ?> record<?= $totalRows !== 1 ? 's' : '' ?> found</p>
            </div>
            <form method="GET" action="<?= BASE_URL ?>/master/documents"
                  class="hidden w-full min-w-0 flex-wrap items-center justify-end gap-2 2xl:flex 2xl:flex-1">
                <?php if ($filterEditedByMe): ?>
                    <input type="hidden" name="edited_by" value="me">
                <?php endif; ?>
                <div class="relative min-w-0 2xl:w-64 2xl:flex-none">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search tracking no., subject, source..."
                           class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white py-2 pl-9 pr-3 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <label class="sr-only" for="registry-type-filter">Document type</label>
                <select id="registry-type-filter" name="type"
                        class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 2xl:w-auto 2xl:flex-none">
                    <option value="">All Document Types</option>
                    <?php foreach ($documentTypes as $type): ?>
                        <option value="<?= (int)$type['id'] ?>" <?= $filterType === (string)$type['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($type['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label class="sr-only" for="registry-status-filter">Document status</label>
                <select id="registry-status-filter" name="status"
                        class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 2xl:w-auto 2xl:flex-none">
                    <option value="">All Statuses</option>
                    <?php foreach ($documentStatuses as $status): ?>
                        <option value="<?= (int)$status['id'] ?>" <?= $filterStatus === (string)$status['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($status['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit"
                        class="inline-flex shrink-0 items-center justify-center whitespace-nowrap rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                    Filter
                </button>
                <?php if ($search !== '' || $filterType !== '' || $filterStatus !== '' || $filterEditedByMe): ?>
                    <a href="<?= BASE_URL ?>/master/documents"
                       class="inline-flex shrink-0 items-center justify-center whitespace-nowrap rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Clear
                    </a>
                <?php endif; ?>
            </form>

            <div class="flex min-w-0 items-center gap-2 2xl:hidden">
                <form method="GET" action="<?= BASE_URL ?>/master/documents" class="relative min-w-0 flex-1">
                    <input type="hidden" name="type" value="<?= htmlspecialchars($filterType, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus, ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($filterEditedByMe): ?>
                        <input type="hidden" name="edited_by" value="me">
                    <?php endif; ?>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search documents..."
                           class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </form>
                <button type="button" data-inbox-filter-target="#master-documents-filter-sheet"
                        aria-label="Open filters" aria-haspopup="dialog"
                        class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 hover:bg-gray-50">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M6 12h12m-9 8h6"/>
                    </svg>
                    <?php if ($filterType !== '' || $filterStatus !== '' || $filterEditedByMe): ?>
                        <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary"></span>
                    <?php endif; ?>
                </button>
            </div>
        </div>

        <div id="master-documents-filter-sheet" class="fixed inset-0 z-50 hidden 2xl:hidden">
            <button type="button" class="inbox-filter-backdrop absolute inset-0 bg-gray-950/40" aria-label="Close filters"></button>
            <form method="GET" action="<?= BASE_URL ?>/master/documents" role="dialog" aria-modal="true"
                  aria-labelledby="master-documents-filter-title"
                  class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-2xl bg-white p-5 shadow-2xl">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($filterEditedByMe): ?>
                    <input type="hidden" name="edited_by" value="me">
                <?php endif; ?>
                <div class="mb-5 flex items-center justify-between">
                    <h3 id="master-documents-filter-title" class="font-semibold text-gray-900">Filters</h3>
                    <button type="button" class="inbox-filter-close rounded-lg px-3 py-2 text-sm text-gray-600 hover:bg-gray-100">Close</button>
                </div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700" for="master-documents-mobile-type">Document type</label>
                <select id="master-documents-mobile-type" name="type"
                        class="mb-4 block w-full min-w-0 rounded-xl border border-gray-200 bg-white px-3 py-3 text-sm text-gray-800">
                    <option value="">All Document Types</option>
                    <?php foreach ($documentTypes as $type): ?>
                        <option value="<?= (int)$type['id'] ?>" <?= $filterType === (string)$type['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($type['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label class="mb-1.5 block text-sm font-medium text-gray-700" for="master-documents-mobile-status">Document status</label>
                <select id="master-documents-mobile-status" name="status"
                        class="mb-5 block w-full min-w-0 rounded-xl border border-gray-200 bg-white px-3 py-3 text-sm text-gray-800">
                    <option value="">All Statuses</option>
                    <?php foreach ($documentStatuses as $status): ?>
                        <option value="<?= (int)$status['id'] ?>" <?= $filterStatus === (string)$status['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($status['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="grid <?= $search !== '' || $filterType !== '' || $filterStatus !== '' || $filterEditedByMe ? 'grid-cols-2' : 'grid-cols-1' ?> gap-3">
                    <button type="submit" class="w-full rounded-xl bg-primary px-4 py-3 text-sm font-semibold text-white hover:opacity-90">Apply Filters</button>
                    <?php if ($search !== '' || $filterType !== '' || $filterStatus !== '' || $filterEditedByMe): ?>
                        <a href="<?= BASE_URL ?>/master/documents"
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
                        <th class="px-6 py-3 font-bold">Tracking Number</th>
                        <th class="px-6 py-3 font-bold">Subject Matter / Type</th>
                        <th class="px-6 py-3 font-bold">Status</th>
                        <th class="px-6 py-3 font-bold">Division</th>
                        <th class="px-6 py-3 font-bold">Date Routed</th>
                        <th class="px-6 py-3 font-bold">Routed By</th>
                        <th class="px-6 py-3 text-right font-bold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if ($documents === []): ?>
                        <tr class="inbox-empty-row">
                            <td colspan="7" class="px-6 py-16 text-center">
                                <p class="text-sm font-medium text-gray-700">No documents found.</p>
                                <p class="mt-1 text-xs text-gray-500">Try changing your search terms.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($documents as $document): ?>
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="whitespace-nowrap px-6 py-4">
                                    <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($document['tracking_number']) ?></p>
                                    <p class="mt-1 text-xs text-gray-500">Received: <?= htmlspecialchars(date('M j, Y', strtotime($document['date_received']))) ?></p>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="max-w-xs">
                                        <p class="line-clamp-2 text-sm font-medium text-gray-900"><?= htmlspecialchars($document['subject_matter']) ?></p>
                                        <?php $typeBadgeColor = $document['document_type_badge_color'] ?: '#2563EB'; ?>
                                        <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs font-semibold"
                                            style="background-color: <?= htmlspecialchars($typeBadgeColor, ENT_QUOTES, 'UTF-8') ?>1a; color: <?= htmlspecialchars($typeBadgeColor, ENT_QUOTES, 'UTF-8') ?>;">
                                            <?= htmlspecialchars($document['document_type_name'] ?? 'No type assigned') ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <?php $statusBadgeColor = $document['status_badge_color'] ?: '#6B7280'; ?>
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                                        style="background-color: <?= htmlspecialchars($statusBadgeColor, ENT_QUOTES, 'UTF-8') ?>1a; color: <?= htmlspecialchars($statusBadgeColor, ENT_QUOTES, 'UTF-8') ?>;">
                                        <span class="h-1.5 w-1.5 rounded-full" style="background-color: <?= htmlspecialchars($statusBadgeColor, ENT_QUOTES, 'UTF-8') ?>;"></span>
                                        <?= htmlspecialchars($document['status_name'] ?? '—') ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="inline-flex items-center rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-700">
                                        <?= htmlspecialchars(match ($document['current_phase']) {
                                            'RECEIVING' => 'Receiving',
                                            'ADMIN' => 'Admin',
                                            'SP_SECRETARY' => 'SP Secretary',
                                            'PLENARY' => 'Plenary',
                                            'COMMITTEE' => 'Committee',
                                            'FINALIZED' => 'Finalized',
                                            'FILED' => 'Filed',
                                            default => str_replace('_', ' ', $document['current_phase']),
                                        }) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <?php if (!empty($document['routed_at'])): ?>
                                        <p class="text-sm text-gray-900"><?= htmlspecialchars(date('M j, Y', strtotime($document['routed_at']))) ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars(date('g:i A', strtotime($document['routed_at']))) ?></p>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">No routing yet</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">
                                    <?= htmlspecialchars($document['routed_by_username'] ?? '—') ?>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <a href="<?= BASE_URL ?>/master/documents/edit?id=<?= (int)$document['id'] ?>"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary"
                                        title="Review or edit document" aria-label="Review or edit document">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        <span>Review</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
            <nav aria-label="Document registry pagination"
                 class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-6 py-4 sm:flex-row">
                <p class="text-xs text-gray-500">
                    Showing page <span class="font-medium text-gray-700"><?= $page ?></span> of
                    <span class="font-medium text-gray-700"><?= $totalPages ?></span>
                    (<?= number_format($totalRows) ?> total records)
                </p>
                <div class="flex flex-wrap items-center justify-center gap-1">
                    <?php
                    $query = [];
                    if ($search !== '') $query['search'] = $search;
                    if ($filterType !== '') $query['type'] = $filterType;
                    if ($filterStatus !== '') $query['status'] = $filterStatus;
                    if ($filterEditedByMe) $query['edited_by'] = 'me';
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
<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
