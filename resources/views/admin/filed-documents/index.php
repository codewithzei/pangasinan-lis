<?php
/**
 * Admin → Filed Documents — index view
 *
 * Rendered via AdminFiledDocumentsController::index()
 * Layout is applied by the controller (ob_start / ob_get_clean pattern).
 */
$pageTitle       = $pageTitle       ?? 'Filed Documents';
$headerTitle     = $headerTitle     ?? 'Filed Documents';
$pageSubtitle    = $pageSubtitle    ?? '';
$toBeFiledDocs   = $toBeFiledDocs   ?? [];
$toBeFiledCount  = $toBeFiledCount  ?? 0;
$filedDocuments  = $filedDocuments  ?? [];
$totalRows       = $totalRows       ?? 0;
$totalPages      = $totalPages      ?? 1;
$page            = $page            ?? 1;
$search          = $search          ?? '';
$filterType      = $filterType      ?? '';
$filterYear      = $filterYear      ?? '';
$documentTypes   = $documentTypes   ?? [];
$approvalYears   = $approvalYears   ?? [];
$totalFiledCount = $totalFiledCount ?? 0;
$publicCount     = $publicCount     ?? 0;

$flashErrors  = flash_peek('errors', []);
$filingDocId  = (int) (flash_get('filing_doc_id') ?? 0);
// Re-open the modal when server-side validation fails
$autoOpenModal = ($filingDocId > 0 && !empty($flashErrors));
$filingEditErrors = flash_get('filing_edit_errors', []);
$filingEditForm = flash_get('filing_edit_form', []);
$autoOpenEditModal = !empty($filingEditErrors) && !empty($filingEditForm['id']);

// Pre-populate modal from failed submission
$prevDescription = htmlspecialchars($_POST['description'] ?? '');
$prevTags        = htmlspecialchars($_POST['tags'] ?? '');
$prevIsPublic    = !empty($_POST['is_public']);
?>

<div class="space-y-6">

    <!-- ── Page header ───────────────────────────────────────────────────── -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-6 px-6 py-7 sm:px-8 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100">Document Archive</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                        <?= htmlspecialchars($pageTitle) ?>
                    </h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100">
                        <?= htmlspecialchars($pageSubtitle) ?>
                    </p>
                </div>
                <div class="flex items-center gap-3 border-t border-white/15 pt-4 lg:border-l lg:border-t-0 lg:pl-6 lg:pt-0">
                    <span class="flex h-2.5 w-2.5 rounded-full bg-emerald-300 ring-4 ring-emerald-300/20"></span>
                    <div>
                        <p class="text-xs font-medium text-white">Filing archive</p>
                        <p class="mt-0.5 text-xs text-blue-100/80"><?= htmlspecialchars(date('l, F j, Y')) ?></p>
                    </div>
                </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <!-- ── Statistics ────────────────────────────────────────────────────── -->
    <section>
        <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-primary">At a glance</p>
                <h2 class="mt-1 text-xl font-semibold text-gray-900">Filing activity</h2>
            </div>
            <p class="text-xs text-gray-500">Documents filed and awaiting filing</p>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <span class="absolute inset-x-0 top-0 h-1 bg-amber-500"></span>
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm text-gray-500">To Be Filed</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format($toBeFiledCount) ?></p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-500">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-400">Finalized, awaiting filing</p>
            </article>

            <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <span class="absolute inset-x-0 top-0 h-1 bg-primary"></span>
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Total Filed</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format($totalFiledCount) ?></p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-primary">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 19a2 2 0 01-2-2V7a2 2 0 012-2h4l2 2h4a2 2 0 012 2v1M5 19h14a2 2 0 002-2v-5a2 2 0 00-2-2H9a2 2 0 00-2 2v5a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-400">Documents in the archive</p>
            </article>

            <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <span class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></span>
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Public Records</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format($publicCount) ?></p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-500">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064"/>
                        </svg>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-400">Visible on public portal</p>
            </article>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <!-- ── SECTION 1: To Be Filed ──────────────────────────────────────── -->
    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 md:px-6">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-semibold text-gray-900">To Be Filed</h2>
                    <p class="text-xs text-gray-500">
                        <?= number_format($toBeFiledCount) ?> document<?= $toBeFiledCount !== 1 ? 's' : '' ?> awaiting filing
                    </p>
                </div>
            </div>
            <?php if ($toBeFiledCount > 0): ?>
                <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">
                    <?= number_format($toBeFiledCount) ?> pending
                </span>
            <?php endif; ?>
        </div>

        <div class="max-h-[480px] overflow-y-auto bg-gray-50/50 px-5 py-5 md:px-6">
            <?php if (empty($toBeFiledDocs)): ?>
                <div class="flex flex-col items-center justify-center py-12 text-center">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-400">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <p class="mt-4 text-sm font-medium text-gray-700">All caught up!</p>
                    <p class="mt-1 text-xs text-gray-500">No finalized documents are waiting to be filed.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <?php foreach ($toBeFiledDocs as $doc): ?>
                        <?php
                        $typeColor   = $doc['document_type_badge_color'] ?? '#2563EB';
                        $displayDate = !empty($doc['date_approved'])
                            ? date('M j, Y', strtotime($doc['date_approved']))
                            : (!empty($doc['finalized_at']) ? date('M j, Y', strtotime($doc['finalized_at'])) : '—');
                        $isThisDocFailing = $autoOpenModal && $filingDocId === (int)$doc['id'];
                        ?>
                        <div class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-4 shadow-sm
                                    transition hover:border-primary/40 hover:shadow-md
                                    <?= $isThisDocFailing ? 'ring-2 ring-red-300' : '' ?>">

                            <!-- Header -->
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-gray-900 truncate">
                                        <?= htmlspecialchars($doc['tracking_number']) ?>
                                    </p>
                                    <p class="mt-1 break-words text-xs text-gray-500">
                                        <?= htmlspecialchars($doc['subject_matter']) ?>
                                    </p>
                                </div>
                                <span class="ml-2 shrink-0 inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium whitespace-nowrap"
                                      style="background-color:<?= htmlspecialchars($typeColor) ?>1a; color:<?= htmlspecialchars($typeColor) ?>;">
                                    <?= htmlspecialchars($doc['document_type_name'] ?? '—') ?>
                                </span>
                            </div>

                            <!-- Meta -->
                            <div class="mt-3 flex items-center gap-3 text-[11px] text-gray-500">
                                <span class="font-medium text-gray-700">
                                    <?= !empty($doc['approved_number'])
                                        ? htmlspecialchars($doc['approved_number'])
                                        : 'No Approved No.' ?>
                                </span>
                                <span class="text-gray-300">·</span>
                                <span><?= htmlspecialchars($displayDate) ?></span>
                            </div>

                            <!-- Actions -->
                            <div class="mt-3 flex items-center gap-2">
                                <a href="<?= BASE_URL ?>/admin/filed/source-show?id=<?= (int)$doc['id'] ?>"
                                   class="flex-1 rounded-lg border border-gray-200 py-1.5 text-center text-xs
                                          font-medium text-gray-700 hover:bg-white hover:border-primary
                                          hover:text-primary transition">
                                    View
                                </a>
                                <button type="button"
                                        onclick="openFilingModal(
                                            <?= (int)$doc['id'] ?>,
                                            <?= htmlspecialchars(json_encode($doc['tracking_number']), ENT_QUOTES) ?>,
                                            <?= htmlspecialchars(json_encode($doc['subject_matter']), ENT_QUOTES) ?>,
                                            <?= htmlspecialchars(json_encode($doc['document_type_name'] ?? '—'), ENT_QUOTES) ?>,
                                            <?= htmlspecialchars(json_encode($displayDate), ENT_QUOTES) ?>
                                        )"
                                        class="flex-1 rounded-lg bg-primary py-2 text-center text-xs
                                               font-semibold text-white transition hover:bg-blue-700">
                                    File
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <!-- ── SECTION 2: Filed Documents Table ───────────────────────────── -->
    <!-- ═══════════════════════════════════════════════════════════════════ -->
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <!-- Table header / filters -->
        <div class="flex min-w-0 flex-col gap-4 border-b border-gray-100 px-5 py-5 md:px-6 xl:flex-row xl:items-center xl:justify-between">
            <div class="shrink-0">
                <h2 class="font-semibold text-gray-900">Filed Documents</h2>
                <p class="mt-1 text-xs text-gray-500">
                    <?= number_format($totalRows) ?> record<?= $totalRows !== 1 ? 's' : '' ?> found
                </p>
            </div>

            <form method="GET" action="<?= BASE_URL ?>/admin/filed"
                  class="hidden w-full min-w-0 items-center justify-end gap-2 xl:flex xl:flex-1">

                <div class="relative w-full min-w-0 flex-none" style="max-width: 320px;">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search tracking #, subject, approved no..."
                           class="block w-full min-w-0 rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>

                <select name="type" aria-label="Filter by document type"
                        class="w-48 min-w-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">All types</option>
                    <?php foreach ($documentTypes as $dt): ?>
                        <option value="<?= (int)$dt['id'] ?>" <?= $filterType == $dt['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($dt['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="year" aria-label="Filter by approval year"
                        class="w-36 min-w-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">All years</option>
                    <?php foreach ($approvalYears as $yr): ?>
                        <option value="<?= (int)$yr ?>" <?= $filterYear == $yr ? 'selected' : '' ?>>
                            <?= (int)$yr ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                    Filter
                </button>

                <?php if ($search !== '' || $filterType !== '' || $filterYear !== ''): ?>
                    <a href="<?= BASE_URL ?>/admin/filed"
                       class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                        Clear
                    </a>
                <?php endif; ?>
            </form>

            <div class="flex min-w-0 items-center gap-2 xl:hidden">
                <form method="GET" action="<?= BASE_URL ?>/admin/filed" class="relative min-w-0 flex-1">
                    <input type="hidden" name="type" value="<?= htmlspecialchars($filterType) ?>">
                    <input type="hidden" name="year" value="<?= htmlspecialchars($filterYear) ?>">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search filed documents..."
                           class="block w-full min-w-0 rounded-lg border border-gray-200 py-2.5 pl-9 pr-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </form>
                <button type="button" data-inbox-filter-target="#admin-filed-filter-sheet"
                        aria-label="Open filters" aria-haspopup="dialog"
                        class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M6 12h12m-9 8h6"/>
                    </svg>
                    <?php if ($filterType !== '' || $filterYear !== ''): ?>
                        <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary"></span>
                    <?php endif; ?>
                </button>
            </div>
        </div>

        <div id="admin-filed-filter-sheet" class="fixed inset-0 z-50 hidden xl:hidden">
            <button type="button" class="inbox-filter-backdrop absolute inset-0 bg-gray-950/40" aria-label="Close filters"></button>
            <form method="GET" action="<?= BASE_URL ?>/admin/filed"
                  class="absolute inset-x-0 bottom-0 rounded-t-2xl bg-white p-5 shadow-2xl">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">Filters</h3>
                    <button type="button" class="inbox-filter-close text-sm text-gray-500">Close</button>
                </div>
                <label for="filed-type-filter" class="mb-1 block text-xs font-medium text-gray-600">Document type</label>
                <select id="filed-type-filter" name="type" class="mb-3 w-full rounded-lg border border-gray-200 px-3 py-3 text-sm">
                    <option value="">All types</option>
                    <?php foreach ($documentTypes as $dt): ?>
                        <option value="<?= (int)$dt['id'] ?>" <?= $filterType == $dt['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($dt['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label for="filed-year-filter" class="mb-1 block text-xs font-medium text-gray-600">Approval year</label>
                <select id="filed-year-filter" name="year" class="mb-4 w-full rounded-lg border border-gray-200 px-3 py-3 text-sm">
                    <option value="">All years</option>
                    <?php foreach ($approvalYears as $yr): ?>
                        <option value="<?= (int)$yr ?>" <?= $filterYear == $yr ? 'selected' : '' ?>><?= (int)$yr ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-white">Apply filters</button>
                    <?php if ($search !== '' || $filterType !== '' || $filterYear !== ''): ?>
                        <a href="<?= BASE_URL ?>/admin/filed"
                           class="rounded-lg border border-gray-200 px-4 py-3 text-sm font-medium text-gray-700">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <?php require __DIR__ . '/../../partials/inbox-mobile-filter-script.php'; ?>

        <!-- Table -->
        <div class="hidden overflow-x-auto xl:block">
            <table class="w-full min-w-[1200px] text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-5 py-3 font-bold">Approved No.</th>
                        <th class="px-5 py-3 font-bold">Subject &amp; Type</th>
                        <th class="px-5 py-3 font-bold">Authors / Sponsors</th>
                        <th class="px-5 py-3 font-bold">Tags</th>
                        <th class="whitespace-nowrap px-5 py-3 font-bold">Date Approved</th>
                        <th class="px-5 py-3 text-right font-bold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($filedDocuments)): ?>
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                              d="M5 19a2 2 0 01-2-2V7a2 2 0 012-2h4l2 2h4a2 2 0 012 2v1M5 19h14a2 2 0 002-2v-5a2 2 0 00-2-2H9a2 2 0 00-2 2v5a2 2 0 01-2 2z"/>
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-gray-700">No filed documents found.</p>
                                <p class="mt-1 text-xs text-gray-500">
                                    <?= ($search !== '' || $filterType !== '' || $filterYear !== '')
                                        ? 'Try adjusting your filters.'
                                        : 'Filed documents will appear here once documents are filed.' ?>
                                </p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($filedDocuments as $fd): ?>
                            <?php $typeColor = $fd['document_type_badge_color'] ?? '#2563EB'; ?>
                            <tr class="hover:bg-gray-50/50 transition">

                                <!-- Approved No. -->
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-gray-900 text-sm">
                                        <?= htmlspecialchars($fd['approved_number'] ?? $fd['tracking_number']) ?>
                                    </div>
                                    <?php if (!empty($fd['approved_number'])): ?>
                                        <div class="mt-0.5 text-[11px] text-gray-400">
                                            TN: <?= htmlspecialchars($fd['tracking_number']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($fd['filing_is_public'])): ?>
                                        <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700">
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064"/>
                                            </svg>
                                            Public
                                        </span>
                                    <?php else: ?>
                                        <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-medium text-gray-500">
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                            </svg>
                                            Private
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Subject & Type -->
                                <td class="px-5 py-4">
                                    <p class="break-words text-sm text-gray-800">
                                        <?= htmlspecialchars($fd['subject_matter']) ?>
                                    </p>
                                    <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium"
                                      style="background-color:<?= htmlspecialchars($typeColor) ?>14; color:<?= htmlspecialchars($typeColor) ?>;">
                                        <?= htmlspecialchars($fd['document_type_name'] ?? '—') ?>
                                    </span>
                                </td>

                                <!-- Authors/Sponsors -->
                                <td class="max-w-[220px] px-5 py-4">
                                    <?php if (!empty($fd['authors']) || !empty($fd['authors_all']) || !empty($fd['co_authors_all'])): ?>
                                        <div class="space-y-2">
                                            <?php foreach (['AUTHOR', 'CO_AUTHOR'] as $role): ?>
                                                <?php
                                                $roleAuthors = array_values(array_filter(
                                                    $fd['authors'],
                                                    static fn(array $author): bool => $author['author_role'] === $role
                                                ));
                                                $allSelected = !empty($fd[$role === 'AUTHOR' ? 'authors_all' : 'co_authors_all'])
                                                    || (!empty($roleAuthors) && !empty($roleAuthors[0]['is_all_selected']));
                                                ?>
                                                <?php if ($allSelected || !empty($roleAuthors)): ?>
                                                    <?php if ($allSelected): ?>
                                                        <div class="flex flex-wrap items-center gap-1.5">
                                                            <span class="text-[10px] font-medium uppercase tracking-wide text-gray-400">
                                                                <?= $role === 'CO_AUTHOR' ? 'Co-author' : 'Author' ?>
                                                            </span>
                                                            <span class="inline-flex rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-blue-700">
                                                                All
                                                            </span>
                                                        </div>
                                                    <?php else: ?>
                                                        <div>
                                                            <p class="text-[10px] font-medium uppercase tracking-wide text-gray-400">
                                                                <?= $role === 'CO_AUTHOR' ? 'Co-author' : 'Author' ?>
                                                            </p>
                                                            <p class="mt-0.5 break-words text-xs leading-5 text-gray-700">
                                                                <?= implode(', ', array_map(
                                                                    static fn(array $author): string => htmlspecialchars($author['full_name']),
                                                                    $roleAuthors
                                                                )) ?>
                                                            </p>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Tags -->
                                <td class="px-5 py-4 max-w-[160px]">
                                    <?php if (!empty($fd['tags'])): ?>
                                        <div class="flex flex-wrap gap-1">
                                            <?php foreach (array_slice($fd['tags'], 0, 3) as $tag): ?>
                                                <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600">
                                                    <?= htmlspecialchars($tag) ?>
                                                </span>
                                            <?php endforeach; ?>
                                            <?php if (count($fd['tags']) > 3): ?>
                                                <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-[11px] text-gray-500">
                                                    +<?= count($fd['tags']) - 3 ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Date Approved -->
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <?php $displayDate = $fd['date_approved'] ?: $fd['finalized_at']; ?>
                                    <?php if (!empty($displayDate)): ?>
                                        <div class="text-sm text-gray-900">
                                            <?= htmlspecialchars(date('M j, Y', strtotime($displayDate))) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button"
                                                data-edit-filing
                                                data-document-id="<?= (int) $fd['id'] ?>"
                                                data-description="<?= htmlspecialchars($fd['filing_description'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-tags="<?= htmlspecialchars(implode(', ', $fd['tags']), ENT_QUOTES, 'UTF-8') ?>"
                                                data-is-public="<?= !empty($fd['filing_is_public']) ? '1' : '0' ?>"
                                                class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary"
                                                title="Edit filing" aria-label="Edit filing">
                                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.862 4.487l2.651 2.651M8 16l8.862-8.862a1.875 1.875 0 012.651 2.651L10.65 18.651 7 19l.349-3.65z"/>
                                            </svg>
                                            <span>Edit</span>
                                        </button>
                                        <a href="<?= BASE_URL ?>/admin/filed/show?id=<?= (int)$fd['id'] ?>"
                                           class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary"
                                           title="View filed document" aria-label="View filed document">
                                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            <span>View</span>
                                        </a>
                                        <a href="<?= BASE_URL ?>/admin/filed/download-all?id=<?= (int)$fd['id'] ?>"
                                           class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary"
                                           title="Download all attachments" aria-label="Download all attachments">
                                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                            </svg>
                                            <span>Download</span>
                                        </a>
                                    </div>
                                </td>

                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="divide-y divide-gray-100 xl:hidden">
            <?php if (empty($filedDocuments)): ?>
                <div class="px-5 py-12 text-center">
                    <p class="text-sm font-medium text-gray-700">No filed documents found.</p>
                    <p class="mt-1 text-xs text-gray-500">
                        <?= ($search !== '' || $filterType !== '' || $filterYear !== '')
                            ? 'Try adjusting your filters.'
                            : 'Filed documents will appear here once documents are filed.' ?>
                    </p>
                </div>
            <?php else: ?>
                <?php foreach ($filedDocuments as $fd): ?>
                    <?php $typeColor = $fd['document_type_badge_color'] ?? '#2563EB'; ?>
                    <article class="px-5 py-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="break-words font-semibold text-gray-900">
                                    <?= htmlspecialchars($fd['approved_number'] ?? $fd['tracking_number']) ?>
                                </p>
                                <?php if (!empty($fd['approved_number'])): ?>
                                    <p class="mt-1 break-words text-xs text-gray-400">
                                        Tracking No. <?= htmlspecialchars($fd['tracking_number']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($fd['filing_is_public'])): ?>
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Public
                                </span>
                            <?php else: ?>
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                                    <span class="h-1.5 w-1.5 rounded-full bg-gray-400"></span>Private
                                </span>
                            <?php endif; ?>
                        </div>

                        <p class="mt-3 break-words text-sm font-medium text-gray-900">
                            <?= htmlspecialchars($fd['subject_matter']) ?>
                        </p>
                        <span class="mt-1.5 inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium"
                              style="background-color:<?= htmlspecialchars($typeColor) ?>14; color:<?= htmlspecialchars($typeColor) ?>;">
                            <?= htmlspecialchars($fd['document_type_name'] ?? '—') ?>
                        </span>

                        <div class="mt-4 grid grid-cols-1 gap-3 border-t border-gray-100 pt-3 sm:grid-cols-2">
                            <div class="min-w-0">
                                <p class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Authors / Sponsors</p>
                                <?php if (!empty($fd['authors']) || !empty($fd['authors_all']) || !empty($fd['co_authors_all'])): ?>
                                    <div class="mt-1 space-y-1">
                                        <?php foreach (['AUTHOR', 'CO_AUTHOR'] as $role): ?>
                                            <?php
                                            $roleAuthors = array_values(array_filter(
                                                $fd['authors'],
                                                static fn(array $author): bool => $author['author_role'] === $role
                                            ));
                                            $allSelected = !empty($fd[$role === 'AUTHOR' ? 'authors_all' : 'co_authors_all'])
                                                || (!empty($roleAuthors) && !empty($roleAuthors[0]['is_all_selected']));
                                            ?>
                                            <?php if ($allSelected || !empty($roleAuthors)): ?>
                                                <?php if ($allSelected): ?>
                                                    <p class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
                                                        <span class="text-xs font-medium text-gray-500"><?= $role === 'CO_AUTHOR' ? 'Co-author' : 'Author' ?></span>
                                                        <span class="inline-flex rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-blue-700">All</span>
                                                    </p>
                                                <?php else: ?>
                                                    <p class="break-words text-sm leading-5 text-gray-600">
                                                        <span class="text-xs font-medium text-gray-500"><?= $role === 'CO_AUTHOR' ? 'Co-author' : 'Author' ?>:</span>
                                                        <?= implode(', ', array_map(
                                                            static fn(array $author): string => htmlspecialchars($author['full_name']),
                                                            $roleAuthors
                                                        )) ?>
                                                    </p>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="mt-1 text-sm text-gray-400">—</p>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Tags</p>
                                <?php if (!empty($fd['tags'])): ?>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        <?php foreach (array_slice($fd['tags'], 0, 3) as $tag): ?>
                                            <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600">
                                                <?= htmlspecialchars($tag) ?>
                                            </span>
                                        <?php endforeach; ?>
                                        <?php if (count($fd['tags']) > 3): ?>
                                            <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-[11px] text-gray-500">
                                                +<?= count($fd['tags']) - 3 ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="mt-1 text-sm text-gray-400">—</p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Date Approved</p>
                                <p class="mt-1 text-sm text-gray-600">
                                    <?php $displayDate = $fd['date_approved'] ?: $fd['finalized_at']; ?>
                                    <?= !empty($displayDate) ? htmlspecialchars(date('M j, Y', strtotime($displayDate))) : '—' ?>
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 pt-3">
                            <button type="button"
                                    data-edit-filing
                                    data-document-id="<?= (int) $fd['id'] ?>"
                                    data-description="<?= htmlspecialchars($fd['filing_description'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    data-tags="<?= htmlspecialchars(implode(', ', $fd['tags']), ENT_QUOTES, 'UTF-8') ?>"
                                    data-is-public="<?= !empty($fd['filing_is_public']) ? '1' : '0' ?>"
                                    class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary"
                                    title="Edit filing" aria-label="Edit filing">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16.862 4.487l2.651 2.651M8 16l8.862-8.862a1.875 1.875 0 012.651 2.651L10.65 18.651 7 19l.349-3.65z"/>
                                </svg>
                                <span>Edit</span>
                            </button>
                            <a href="<?= BASE_URL ?>/admin/filed/show?id=<?= (int)$fd['id'] ?>"
                               class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary"
                               title="View filed document" aria-label="View filed document">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <span>View</span>
                            </a>
                            <a href="<?= BASE_URL ?>/admin/filed/download-all?id=<?= (int)$fd['id'] ?>"
                               class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary"
                               title="Download all attachments" aria-label="Download all attachments">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                </svg>
                                <span>Download</span>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <div class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row md:px-6">
            <p class="text-xs text-gray-500">
                Showing page <span class="font-medium text-gray-700"><?= $page ?></span> of
                <span class="font-medium text-gray-700"><?= $totalPages ?></span>
                (<?= number_format($totalRows) ?> total records)
            </p>
            <div class="flex flex-wrap items-center justify-center gap-1">
                <?php
                $qArgs = [];
                if ($search !== '')     $qArgs['search'] = $search;
                if ($filterType !== '') $qArgs['type']   = $filterType;
                if ($filterYear !== '') $qArgs['year']   = $filterYear;
                $qs = !empty($qArgs) ? '&' . http_build_query($qArgs) : '';
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                ?>
                <?php if ($page > 1): ?>
                    <a href="<?= BASE_URL ?>/admin/filed?page=<?= $page - 1 ?><?= $qs ?>"
                       class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Prev
                    </a>
                <?php endif; ?>
                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                    <a href="<?= BASE_URL ?>/admin/filed?page=<?= $i ?><?= $qs ?>"
                       class="rounded-lg border px-3 py-1.5 text-sm font-medium transition
                              <?= $i === $page ? 'border-primary bg-primary text-white' : 'border-gray-200 text-gray-700 hover:bg-gray-50' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= BASE_URL ?>/admin/filed?page=<?= $page + 1 ?><?= $qs ?>"
                       class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Next
                    </a>
                <?php endif; ?>
            </div>
        </div>

    </section>

</div><!-- end main wrapper -->

<!-- ════════════════════════════════════════════════════════════════════════ -->
<!-- ── Filing Modal ────────────────────────────────────────────────────── -->
<!-- ════════════════════════════════════════════════════════════════════════ -->
<?php
/*
 * Build the data needed to auto-reopen the modal when validation fails.
 * We echo the JSON so JavaScript can read it synchronously on DOMContentLoaded.
 */
$autoReopenData = null;
if ($autoOpenModal) {
    foreach ($toBeFiledDocs as $tbf) {
        if ((int)$tbf['id'] === $filingDocId) {
            $autoReopenData = [
                'id'          => (int)$tbf['id'],
                'tracking'    => $tbf['tracking_number'],
                'subject'     => $tbf['subject_matter'],
                'docType'     => $tbf['document_type_name'] ?? '—',
                'approvedDate'=> !empty($tbf['date_approved'])
                                    ? date('M j, Y', strtotime($tbf['date_approved']))
                                    : (!empty($tbf['finalized_at']) ? date('M j, Y', strtotime($tbf['finalized_at'])) : '—'),
            ];
            break;
        }
    }
}
?>

<!-- Backdrop + modal wrapper -->
<div id="filingModal"
     class="fixed inset-0 z-[100] hidden items-center justify-center p-4"
     role="dialog" aria-modal="true" aria-labelledby="filingModalTitle">

    <!-- Backdrop -->
    <div id="filingModalBackdrop"
         class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm"></div>

    <!-- Panel -->
    <div id="filingModalPanel"
         class="relative z-10 w-full max-w-xl rounded-2xl bg-white shadow-2xl">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
            <h3 id="filingModalTitle" class="text-base font-semibold text-gray-900">
                File Document
            </h3>
            <button type="button" id="filingModalClose"
                    class="flex h-8 w-8 items-center justify-center rounded-xl text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Validation errors (re-shown after failed submission) -->
        <?php if (!empty($flashErrors) && $autoOpenModal): ?>
            <div class="mx-6 mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3">
                <ul class="space-y-1 text-sm text-red-700">
                    <?php foreach ($flashErrors as $err): ?>
                        <li class="flex items-start gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <?= htmlspecialchars($err) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Source document summary -->
        <div class="mx-6 mt-4 rounded-xl border border-gray-100 bg-gray-50 px-4 py-3">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Source Document</p>
            <div class="mt-2 space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="w-24 shrink-0 text-xs font-medium text-gray-500">Tracking No.</span>
                    <span id="modal-tracking" class="text-xs font-semibold text-gray-900"></span>
                </div>
                <div class="flex items-start gap-2">
                    <span class="w-24 shrink-0 text-xs font-medium text-gray-500">Subject</span>
                    <span id="modal-subject" class="text-xs text-gray-800 line-clamp-2"></span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-24 shrink-0 text-xs font-medium text-gray-500">Type</span>
                    <span id="modal-type" class="text-xs text-gray-800"></span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-24 shrink-0 text-xs font-medium text-gray-500">Date</span>
                    <span id="modal-date" class="text-xs text-gray-800"></span>
                </div>
            </div>
        </div>

        <!-- Form -->
        <form id="filingForm"
              action="<?= BASE_URL ?>/admin/filed/file"
              method="POST"
              class="px-6 pb-6 pt-4 space-y-4">

            <input type="hidden" id="filingDocumentId" name="document_id" value="">

            <!-- Description -->
            <div>
                <label for="filing-description" class="block text-sm font-medium text-gray-700">
                    Filing Description <span class="text-red-500">*</span>
                </label>
                <textarea id="filing-description"
                          name="description"
                          rows="3"
                          required
                          placeholder="Brief description of this filing…"
                          class="mt-1.5 w-full rounded-xl border border-gray-200 px-3 py-2 text-sm
                                 text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none
                                 focus:ring-2 focus:ring-primary/20 resize-none"><?= $prevDescription ?></textarea>
            </div>

            <!-- Tags -->
            <div>
                <label for="filing-tags" class="block text-sm font-medium text-gray-700">
                    Tags
                    <span class="text-xs font-normal text-gray-400">(comma-separated)</span>
                </label>
                <input type="text"
                       id="filing-tags"
                       name="tags"
                       value="<?= $prevTags ?>"
                       placeholder="e.g. ordinance, health, 2024"
                       class="mt-1.5 w-full rounded-xl border border-gray-200 px-3 py-2 text-sm
                              text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none
                              focus:ring-2 focus:ring-primary/20">
            </div>

            <!-- Set as Public toggle -->
            <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-gray-50 px-4 py-3">
                <div>
                    <p class="text-sm font-medium text-gray-700">Set as Public</p>
                    <p class="text-xs text-gray-500">Make this filing visible on the public portal</p>
                </div>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="checkbox" id="filingIsPublic" name="is_public" value="1"
                           class="sr-only peer" <?= $prevIsPublic ? 'checked' : '' ?>>
                    <div class="h-6 w-11 rounded-full bg-gray-200 after:absolute after:left-[2px] after:top-[2px]
                                after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all
                                after:content-[''] peer-checked:bg-primary peer-checked:after:translate-x-5
                                peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary/20"></div>
                </label>
            </div>

            <!-- Buttons -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" id="filingCancelBtn"
                        class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium
                               text-gray-700 hover:bg-gray-50 transition">
                    Cancel
                </button>
                <button type="submit" id="filingSubmitBtn"
                        class="rounded-xl bg-primary px-5 py-2 text-sm font-semibold text-white
                               hover:bg-primary/90 transition">
                    File Document
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit filing modal -->
<div id="filingEditModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div id="filingEditModalBackdrop" class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm"></div>
    <div class="relative z-10 max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
            <h3 class="text-base font-semibold text-gray-900">Edit Filing</h3>
            <button type="button" id="filingEditModalClose"
                    class="flex h-8 w-8 items-center justify-center rounded-xl text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"
                    aria-label="Close edit filing modal">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <?php if (!empty($filingEditErrors) && $autoOpenEditModal): ?>
            <div class="mx-6 mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3">
                <ul class="space-y-1 text-sm text-red-700">
                    <?php foreach ($filingEditErrors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form id="filingEditForm" action="<?= BASE_URL ?>/admin/filed/edit" method="POST" class="space-y-4 px-6 pb-6 pt-4">
            <input type="hidden" id="filingEditDocumentId" name="document_id" value="">

            <div>
                <label for="filing-edit-description" class="block text-sm font-medium text-gray-700">
                    Filing Description <span class="text-red-500">*</span>
                </label>
                <textarea id="filing-edit-description" name="description" rows="3" maxlength="5000" required
                          class="mt-1.5 w-full resize-none rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"><?= htmlspecialchars($filingEditForm['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div>
                <label for="filing-edit-tags" class="block text-sm font-medium text-gray-700">
                    Tags <span class="text-xs font-normal text-gray-400">(comma-separated)</span>
                </label>
                <input type="text" id="filing-edit-tags" name="tags"
                       value="<?= htmlspecialchars($filingEditForm['tags'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="e.g. ordinance, health, 2024"
                       class="mt-1.5 w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </div>

            <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-gray-50 px-4 py-3">
                <div>
                    <p class="text-sm font-medium text-gray-700">Set as Public</p>
                    <p class="text-xs text-gray-500">Make this filing visible on the public portal</p>
                </div>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="checkbox" id="filingEditIsPublic" name="is_public" value="1" class="sr-only peer"
                           <?= !empty($filingEditForm['is_public']) ? 'checked' : '' ?>>
                    <div class="h-6 w-11 rounded-full bg-gray-200 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-all after:content-[''] peer-checked:bg-primary peer-checked:after:translate-x-5 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary/20"></div>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" id="filingEditCancelBtn"
                        class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" id="filingEditSubmitBtn"
                        class="rounded-xl bg-primary px-5 py-2 text-sm font-semibold text-white transition hover:bg-primary/90">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// ── Filing Modal Controller ─────────────────────────────────────────────────
(function () {
    'use strict';

    var modal         = document.getElementById('filingModal');
    var backdrop      = document.getElementById('filingModalBackdrop');
    var closeBtn      = document.getElementById('filingModalClose');
    var cancelBtn     = document.getElementById('filingCancelBtn');
    var submitBtn     = document.getElementById('filingSubmitBtn');
    var form          = document.getElementById('filingForm');
    var docIdInput    = document.getElementById('filingDocumentId');
    var editModal     = document.getElementById('filingEditModal');
    var editForm      = document.getElementById('filingEditForm');
    var editSubmitBtn = document.getElementById('filingEditSubmitBtn');

    function openModal(id, tracking, subject, docType, approvedDate) {
        docIdInput.value = id;
        document.getElementById('modal-tracking').textContent = tracking;
        document.getElementById('modal-subject').textContent  = subject;
        document.getElementById('modal-type').textContent     = docType;
        document.getElementById('modal-date').textContent     = approvedDate;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        closeBtn.focus();
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
        submitBtn.disabled = false;
        submitBtn.textContent = 'File Document';
    }

    function openEditModal(documentId, description, tags, isPublic) {
        document.getElementById('filingEditDocumentId').value = documentId;
        document.getElementById('filing-edit-description').value = description;
        document.getElementById('filing-edit-tags').value = tags;
        document.getElementById('filingEditIsPublic').checked = isPublic;
        editModal.classList.remove('hidden');
        editModal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        document.getElementById('filingEditModalClose').focus();
    }

    function closeEditModal() {
        editModal.classList.add('hidden');
        editModal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
        editSubmitBtn.disabled = false;
        editSubmitBtn.textContent = 'Save Changes';
    }

    document.querySelectorAll('[data-edit-filing]').forEach(function (button) {
        button.addEventListener('click', function () {
            openEditModal(
                button.dataset.documentId,
                button.dataset.description,
                button.dataset.tags,
                button.dataset.isPublic === '1'
            );
        });
    });
    document.getElementById('filingEditModalClose').addEventListener('click', closeEditModal);
    document.getElementById('filingEditCancelBtn').addEventListener('click', closeEditModal);
    document.getElementById('filingEditModalBackdrop').addEventListener('click', closeEditModal);
    editForm.addEventListener('submit', function () {
        editSubmitBtn.disabled = true;
        editSubmitBtn.textContent = 'Saving…';
    });

    // Public hook called from button onclick attributes
    window.openFilingModal = openModal;

    if (closeBtn)  closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (backdrop)  backdrop.addEventListener('click', closeModal);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (!editModal.classList.contains('hidden')) {
                closeEditModal();
            } else if (!modal.classList.contains('hidden')) {
                closeModal();
            }
        }
    });

    // ── Form submit guard ─────────────────────────────────────────────────
    form.addEventListener('submit', function () {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<svg class="mr-2 inline h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">'
            + '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>'
            + '<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>'
            + '</svg>Filing…';
    });

    // ── Auto re-open modal after server-side validation failure ───────────
    var autoReopen = <?= $autoReopenData ? json_encode($autoReopenData) : 'null' ?>;
    if (autoReopen) {
        document.addEventListener('DOMContentLoaded', function () {
            openModal(
                autoReopen.id,
                autoReopen.tracking,
                autoReopen.subject,
                autoReopen.docType,
                autoReopen.approvedDate
            );
        });
    }

    var editReopen = <?= $autoOpenEditModal ? json_encode([
        'id'          => (int) $filingEditForm['id'],
        'description' => $filingEditForm['description'] ?? '',
        'tags'        => $filingEditForm['tags'] ?? '',
        'isPublic'    => !empty($filingEditForm['is_public']),
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) : 'null' ?>;
    if (editReopen) {
        document.addEventListener('DOMContentLoaded', function () {
            openEditModal(editReopen.id, editReopen.description, editReopen.tags, editReopen.isPublic);
        });
    }

}());
</script>
