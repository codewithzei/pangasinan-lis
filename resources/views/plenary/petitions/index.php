<?php
/**
 * Plenary Petitions — Noted Petitions (Complaints / Administrative Cases)
 *
 * Variables supplied by PlenaryPetitionsController::index():
 *   $petitions, $page, $totalPages, $total, $search, $documentTypeId,
 *   $documentTypes, $tabCounts, $success, $error
 */

$petitions       = $petitions       ?? [];
$page            = $page            ?? 1;
$totalPages      = $totalPages      ?? 1;
$total           = $total           ?? 0;
$perPage         = $perPage         ?? 20;
$search          = $search          ?? '';
$documentTypeId  = $documentTypeId  ?? 0;
$documentTypes   = $documentTypes   ?? [];
$tabCounts       = $tabCounts       ?? ['noted' => 0];
$notedCount      = (int) ($tabCounts['noted'] ?? 0);
$filterIsActive  = $search !== '' || (int) $documentTypeId > 0;
$paginationQuery = array_filter([
    'search' => $search,
    'document_type_id' => (int) $documentTypeId > 0 ? (int) $documentTypeId : null,
], static fn($value) => $value !== '' && $value !== null);
$paginationSuffix = $paginationQuery !== [] ? '&' . http_build_query($paginationQuery) : '';
$firstRecord = $total > 0 ? (($page - 1) * $perPage) + 1 : 0;
$lastRecord = min($page * $perPage, $total);

$headerTitle = $headerTitle ?? 'Petitions';
ob_start();
?>

<div class="space-y-6">

    <?php if (!empty($success ?? null)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($error ?? null)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-6 px-6 py-7 sm:px-8 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-3xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100">Plenary · Petitions</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Plenary Petitions</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100">
                    Complaints and Administrative Cases noted at Plenary First Reading.
                    Petitions finalized after committee report adoption appear in
                    <a href="<?= BASE_URL ?>/plenary/status-list?tab=petitions"
                       class="font-medium text-white underline underline-offset-2 hover:text-blue-100">
                        Finalized Documents → Petitions
                    </a>.
                </p>
            </div>
            <div class="flex items-center gap-3 border-t border-white/15 pt-4 lg:border-l lg:border-t-0 lg:pl-6 lg:pt-0">
                <span class="flex h-2.5 w-2.5 rounded-full bg-emerald-300 ring-4 ring-emerald-300/20"></span>
                <div>
                    <p class="text-xs font-medium text-white">Noted petitions</p>
                    <p class="mt-0.5 text-xs text-blue-100/80"><?= htmlspecialchars(date('l, F j, Y')) ?></p>
                </div>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
    </section>

    <section>
        <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-primary">At a glance</p>
                <h2 class="mt-1 text-xl font-semibold text-gray-900">Petitions activity</h2>
            </div>
            <p class="text-xs text-gray-500">Marked as Noted at Plenary First Reading</p>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <span class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></span>
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Noted Petitions</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format($notedCount) ?></p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                </div>
                <p class="mt-3 text-[11px] text-gray-400">Documents marked Noted by Plenary</p>
            </article>
            <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <span class="absolute inset-x-0 top-0 h-1 bg-teal-500"></span>
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Document Types</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format(count($documentTypes)) ?></p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                    </div>
                </div>
                <p class="mt-3 text-[11px] text-gray-400">Complaint and Administrative Case types</p>
            </article>
        </div>
    </section>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex min-w-0 flex-col gap-4 border-b border-gray-100 px-5 py-5 md:px-6 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h2 class="font-semibold text-gray-900">Petitions List</h2>
                <p class="mt-1 text-xs text-gray-500"><?= number_format($total) ?> record<?= $total !== 1 ? 's' : '' ?> found</p>
            </div>

            <form method="GET" action="<?= BASE_URL ?>/plenary/petitions"
                  class="hidden w-full min-w-0 items-center justify-end gap-2 xl:flex xl:flex-1">
                <div class="relative w-full min-w-0 flex-none" style="max-width: 320px;">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search tracking # or subject..."
                           class="block w-full min-w-0 rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <select name="document_type_id" aria-label="Filter by document type"
                        class="w-52 min-w-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="0">All document types</option>
                    <?php foreach ($documentTypes as $documentType): ?>
                        <option value="<?= (int) $documentType['id'] ?>" <?= (int) $documentTypeId === (int) $documentType['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($documentType['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">Filter</button>
                <?php if ($filterIsActive): ?>
                    <a href="<?= BASE_URL ?>/plenary/petitions" class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-sm font-medium text-gray-700 transition hover:bg-gray-50">Clear</a>
                <?php endif; ?>
            </form>

            <div class="flex min-w-0 items-center gap-2 xl:hidden">
                <form method="GET" action="<?= BASE_URL ?>/plenary/petitions" class="relative min-w-0 flex-1">
                    <?php if ((int) $documentTypeId > 0): ?>
                        <input type="hidden" name="document_type_id" value="<?= (int) $documentTypeId ?>">
                    <?php endif; ?>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search tracking # or subject..."
                           class="block w-full min-w-0 rounded-lg border border-gray-200 py-2.5 pl-9 pr-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </form>
                <button type="button" data-inbox-filter-target="#plenary-petitions-filter-sheet"
                        aria-label="Open filters"
                        class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M6 12h12m-9 8h6"/>
                    </svg>
                    <?php if ((int) $documentTypeId > 0): ?>
                        <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary"></span>
                    <?php endif; ?>
                </button>
            </div>
        </div>

        <div id="plenary-petitions-filter-sheet" class="fixed inset-0 z-50 hidden xl:hidden">
            <button type="button" class="inbox-filter-backdrop absolute inset-0 bg-gray-950/40" aria-label="Close filters"></button>
            <form method="GET" action="<?= BASE_URL ?>/plenary/petitions" class="absolute inset-x-0 bottom-0 rounded-t-2xl bg-white p-5 shadow-2xl">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">Filters</h3>
                    <button type="button" class="inbox-filter-close text-sm text-gray-500">Close</button>
                </div>
                <label for="plenary-petitions-document-type" class="mb-1 block text-xs font-medium text-gray-600">Document type</label>
                <select id="plenary-petitions-document-type" name="document_type_id" class="mb-4 w-full rounded-lg border border-gray-200 px-3 py-3 text-sm">
                    <option value="0">All document types</option>
                    <?php foreach ($documentTypes as $documentType): ?>
                        <option value="<?= (int) $documentType['id'] ?>" <?= (int) $documentTypeId === (int) $documentType['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($documentType['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="w-full rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-white">Apply Filter</button>
                <?php if ($filterIsActive): ?>
                    <a href="<?= BASE_URL ?>/plenary/petitions" class="mt-2 block w-full rounded-lg border border-gray-200 px-4 py-3 text-center text-sm font-medium text-gray-700">Clear filters</a>
                <?php endif; ?>
            </form>
        </div>
        <?php require __DIR__ . '/../../partials/inbox-mobile-filter-script.php'; ?>

        <div class="hidden overflow-x-auto xl:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-6 py-3 font-bold">Tracking Number</th>
                        <th class="px-6 py-3 font-bold">Subject Matter / Document Type</th>
                        <th class="px-6 py-3 font-bold">Date Noted</th>
                        <th class="px-6 py-3 font-bold">Noted By</th>
                        <th class="px-6 py-3 text-right font-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100/90">
                    <?php if (empty($petitions)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-gray-700"><?= $filterIsActive ? 'No petitions match these filters.' : 'No noted petitions yet.' ?></p>
                                <p class="mt-1 text-xs text-gray-500">Complaints and Administrative Cases marked Noted at Plenary First Reading will appear here.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($petitions as $row): ?>
                            <?php
                            $typeColor = !empty($row['document_type_badge_color']) ? $row['document_type_badge_color'] : '#2563EB';
                            $detailUrl = BASE_URL . '/plenary/petitions/show?id=' . (int) $row['id'];
                            ?>
                            <tr class="transition hover:bg-gray-50/70">
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="font-medium text-gray-900"><?= htmlspecialchars($row['tracking_number']) ?></div>
                                    <div class="mt-0.5 text-xs text-gray-400">Received: <?= !empty($row['date_received']) ? htmlspecialchars(date('M j, Y', strtotime($row['date_received']))) : '—' ?></div>
                                </td>
                                <td class="max-w-2xl px-6 py-4">
                                    <p class="whitespace-pre-wrap break-words text-sm font-medium text-gray-900"><?= htmlspecialchars($row['subject_matter']) ?></p>
                                    <span class="mt-1.5 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                          style="background-color: <?= htmlspecialchars($typeColor) ?>1a; color: <?= htmlspecialchars($typeColor) ?>;">
                                        <?= htmlspecialchars($row['document_type_name'] ?? '—') ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?= !empty($row['noted_at']) ? htmlspecialchars(date('M j, Y', strtotime($row['noted_at']))) : '—' ?>
                                    </div>
                                    <?php if (!empty($row['noted_at'])): ?>
                                        <div class="text-xs text-gray-500"><?= htmlspecialchars(date('g:i A', strtotime($row['noted_at']))) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?= htmlspecialchars($row['noted_by_username'] ?? '—') ?>
                                    </div>
                                    <?php if (!empty(trim($row['noted_by_fullname'] ?? ''))): ?>
                                        <div class="text-xs text-gray-400">
                                            <?= htmlspecialchars(trim($row['noted_by_fullname'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right align-bottom">
                                    <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>"
                                       aria-label="View details for <?= htmlspecialchars($row['tracking_number'], ENT_QUOTES, 'UTF-8') ?>"
                                       class="inline-flex max-w-full items-center justify-center gap-1.5 whitespace-normal rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-center text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>View details</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="divide-y divide-gray-100 xl:hidden">
            <?php if (empty($petitions)): ?>
                <div class="px-5 py-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-gray-100 text-gray-400">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-medium text-gray-700"><?= $filterIsActive ? 'No petitions match these filters.' : 'No noted petitions yet.' ?></p>
                    <p class="mt-1 text-xs text-gray-500">Complaints and Administrative Cases marked Noted at Plenary First Reading will appear here.</p>
                </div>
            <?php else: ?>
                <?php foreach ($petitions as $row): ?>
                    <?php
                    $typeColor = !empty($row['document_type_badge_color']) ? $row['document_type_badge_color'] : '#2563EB';
                    $detailUrl = BASE_URL . '/plenary/petitions/show?id=' . (int) $row['id'];
                    ?>
                    <article class="p-5">
                        <div class="flex min-w-0 items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="break-words font-semibold text-gray-900 hover:text-primary">
                                    <?= htmlspecialchars($row['tracking_number']) ?>
                                </a>
                                <p class="mt-1 text-xs text-gray-400">
                                    Received <?= !empty($row['date_received']) ? htmlspecialchars(date('M j, Y', strtotime($row['date_received']))) : '—' ?>
                                </p>
                            </div>
                        </div>
                        <p class="mt-3 break-words text-sm font-medium text-gray-900"><?= htmlspecialchars($row['subject_matter']) ?></p>
                        <span class="mt-1.5 inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                              style="background-color: <?= htmlspecialchars($typeColor) ?>14; color: <?= htmlspecialchars($typeColor) ?>;">
                            <?= htmlspecialchars($row['document_type_name'] ?? '—') ?>
                        </span>
                        <dl class="mt-4 grid grid-cols-1 gap-3 border-t border-gray-100 pt-3 sm:grid-cols-2">
                            <div>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Date Noted</dt>
                                <dd class="mt-1 text-sm font-medium text-gray-900">
                                    <?= !empty($row['noted_at']) ? htmlspecialchars(date('M j, Y', strtotime($row['noted_at']))) : '—' ?>
                                </dd>
                                <?php if (!empty($row['noted_at'])): ?>
                                    <dd class="text-xs text-gray-400"><?= htmlspecialchars(date('g:i A', strtotime($row['noted_at']))) ?></dd>
                                <?php endif; ?>
                            </div>
                            <div>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Noted By</dt>
                                <dd class="mt-1 break-words text-sm font-medium text-gray-700">
                                    <?= htmlspecialchars($row['noted_by_username'] ?? '—') ?>
                                </dd>
                                <?php if (!empty(trim($row['noted_by_fullname'] ?? ''))): ?>
                                    <dd class="text-xs text-gray-400"><?= htmlspecialchars(trim($row['noted_by_fullname'])) ?></dd>
                                <?php endif; ?>
                            </div>
                        </dl>
                        <div class="mt-4 border-t border-gray-100 pt-3">
                            <div class="ml-auto flex w-full max-w-56 flex-col items-end gap-2">
                                <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>"
                                   aria-label="View details for <?= htmlspecialchars($row['tracking_number'], ENT_QUOTES, 'UTF-8') ?>"
                                   class="inline-flex max-w-full items-center justify-center gap-1.5 whitespace-normal rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-center text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>View details</span>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row md:px-6">
            <p class="text-xs text-gray-500">
                Showing <span class="font-medium text-gray-700"><?= number_format($firstRecord) ?>–<?= number_format($lastRecord) ?></span>
                of <span class="font-medium text-gray-700"><?= number_format($total) ?></span> petitions
            </p>
            <nav class="flex items-center gap-1" aria-label="Petitions pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?><?= $paginationSuffix ?>" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">Prev</a>
                <?php endif; ?>
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?= $i ?><?= $paginationSuffix ?>"
                       <?= $i === $page ? 'aria-current="page"' : '' ?>
                       class="rounded-lg border px-3 py-1.5 text-sm font-medium transition <?= $i === $page ? 'border-primary bg-primary text-white' : 'border-gray-200 text-gray-700 hover:bg-gray-50' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?><?= $paginationSuffix ?>" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">Next</a>
                <?php endif; ?>
            </nav>
        </div>
    </section>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
