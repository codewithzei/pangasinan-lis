<?php
/**
 * Committee — Hearing Index (tabbed, table layout)
 *
 * Variables supplied by CommitteeHearingController::index():
 *   $tab         string   Active tab key: all|scheduled|approved|deferred|remanded|withdrawn|reset
 *   $documents   array    Paginated hearing rows
 *   $total       int
 *   $totalPages  int
 *   $page        int
 *   $perPage     int
 *   $search      string
 *   $counts     array    {all, scheduled, approved, deferred, remanded, withdrawn, noted, reset}
 *   $success     string|null
 *   $error       string|null
 */

$tab        = $tab        ?? 'all';
$documents  = $documents  ?? [];
$total      = $total      ?? 0;
$totalPages = $totalPages ?? 1;
$page       = $page       ?? 1;
$perPage    = $perPage    ?? 20;
$search     = $search     ?? '';
$documentTypeId = $documentTypeId ?? 0;
$documentTypes  = $documentTypes ?? [];
$counts     = $counts     ?? ['all' => 0, 'scheduled' => 0, 'approved' => 0, 'deferred' => 0, 'remanded' => 0, 'withdrawn' => 0, 'noted' => 0, 'reset' => 0];
$caseReturnParams = [
    'return_to' => 'hearing',
    'hearing_tab' => $tab,
];
if ($search !== '') {
    $caseReturnParams['hearing_search'] = $search;
}
if ($documentTypeId > 0) {
    $caseReturnParams['hearing_document_type_id'] = (int) $documentTypeId;
}
if ($page > 1) {
    $caseReturnParams['hearing_page'] = $page;
}
$outcomeCount = array_sum(array_map(
    static fn (string $key): int => (int) ($counts[$key] ?? 0),
    ['approved', 'deferred', 'remanded', 'withdrawn', 'noted', 'reset']
));

// Tab configuration: key => label
$tabConfig = [
    'all'       => 'All Hearings',
    'scheduled' => 'Scheduled',
    'approved'  => 'Approved',
    'deferred'  => 'Deferred',
    'remanded'  => 'Remanded',
    'withdrawn' => 'Withdrawn',
    'noted'     => 'Noted',
    'reset'     => 'Reset',
];

// Outcome badge styles
$outcomeBadge = [
    'APPROVED'  => 'bg-emerald-100 text-emerald-800',
    'DEFERRED'  => 'bg-amber-100 text-amber-800',
    'REMANDED'  => 'bg-red-100 text-red-800',
    'WITHDRAWN' => 'bg-gray-100 text-gray-700',
    'NOTED'     => 'bg-cyan-100 text-cyan-800',
    'COMPLETED_TERMINATED' => 'bg-slate-100 text-slate-800',
    'RESET'     => 'bg-blue-100 text-blue-800',
];

/**
 * Build a pagination-preserving URL.
 * Omits `tab` when 'all', omits `search` when empty, omits `page` when 1.
 */
function hearingUrl(
    string $newTab = '',
    string $newSearch = '',
    int $newPage = 1,
    int $newDocumentTypeId = 0
): string
{
    $params = [];
    if ($newTab    !== '' && $newTab    !== 'all') $params['tab']    = $newTab;
    if ($newSearch !== '')                          $params['search'] = $newSearch;
    if ($newPage   > 1)                             $params['page']   = $newPage;
    if ($newDocumentTypeId > 0)                     $params['document_type_id'] = $newDocumentTypeId;
    $qs = $params ? ('?' . http_build_query($params)) : '';
    return BASE_URL . '/committee/hearing' . $qs;
}

function hearingShowUrl(
    int $documentId,
    string $tab,
    string $search,
    int $page,
    int $documentTypeId
): string
{
    $params = ['id' => $documentId];
    if ($tab !== 'all') $params['return_tab'] = $tab;
    if ($search !== '') $params['return_search'] = $search;
    if ($documentTypeId > 0) $params['return_document_type_id'] = $documentTypeId;
    if ($page > 1) $params['return_page'] = $page;
    return BASE_URL . '/committee/hearing/show?' . http_build_query($params);
}

function hearingReportUrl(
    int $documentId,
    int $hearingId,
    string $tab,
    string $search,
    int $page,
    int $documentTypeId
): string
{
    $params = ['document_id' => $documentId, 'hearing_id' => $hearingId];
    if ($tab !== 'all') $params['return_tab'] = $tab;
    if ($search !== '') $params['return_search'] = $search;
    if ($documentTypeId > 0) $params['return_document_type_id'] = $documentTypeId;
    if ($page > 1) $params['return_page'] = $page;
    return BASE_URL . '/committee/hearing/report?' . http_build_query($params);
}

function hearingDocumentViewUrl(
    int $documentId,
    bool $isMfr,
    string $tab,
    string $search,
    int $page,
    int $documentTypeId
): string
{
    if (!$isMfr) {
        return hearingShowUrl($documentId, $tab, $search, $page, $documentTypeId);
    }

    $params = [
        'id' => $documentId,
        'source' => 'committee/hearing',
        'return_tab' => $tab,
        'return_search' => $search,
        'return_document_type_id' => $documentTypeId,
        'return_page' => $page,
    ];
    return BASE_URL . '/committee/hearing/document-history/show?' . http_build_query($params);
}

// Count documents on this page that can be shared in a report.
$eligibleCount = 0;
foreach ($documents as $d) {
    $isCaseOutcome = !empty($d['is_case_outcome']);
    $isCaseOwner = (int) ($d['case_owner_id'] ?? 0) === (int) ($userId ?? 0);
    $isShareableCase = $isCaseOutcome && $isCaseOwner;
    $isShareableHearing = !$isCaseOutcome
        && !empty($d['hearing_outcome'])
        && $d['hearing_outcome'] !== 'RESET';

    if (empty($d['report_id']) && ($isShareableCase || $isShareableHearing)) {
        $eligibleCount++;
    }
}

$headerTitle = $headerTitle ?? 'Hearings';
ob_start();
?>

<div class="space-y-6">

    <!-- ── Page header ───────────────────────────────────────────────────── -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-6 px-6 py-7 sm:px-8 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-3xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100">Committee · Hearings</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    Committee Hearings
                </h1>
                <p class="mt-2 max-w-xl text-sm leading-6 text-blue-100">
                    Manage scheduled hearings, approved outcomes, and finalized cases.
                </p>
            </div>
            <div class="flex items-center gap-3 border-t border-white/15 pt-4 lg:border-l lg:border-t-0 lg:pl-6 lg:pt-0">
                <span class="h-2.5 w-2.5 rounded-full bg-blue-200 ring-4 ring-blue-200/20"></span>
                <div>
                    <p class="text-xs font-medium text-white">Hearing records</p>
                    <p class="mt-0.5 text-xs text-blue-100/80"><?= htmlspecialchars(date('l, F j, Y')) ?></p>
                </div>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <!-- Overview stats -->
    <section aria-label="Hearing overview">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-primary">At a glance</p>
                <h2 class="mt-1 text-xl font-semibold text-gray-900">Hearing activity</h2>
            </div>
            <p class="text-xs text-gray-500">Scheduled hearings and recorded outcomes</p>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <span class="absolute inset-x-0 top-0 h-1 bg-blue-600"></span>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm text-gray-500">All Hearings & Cases</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900">
                            <?= number_format((int) ($counts['all'] ?? 0)) ?>
                        </p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </div>
                <p class="mt-3 text-[11px] text-gray-400">Hearings and finalized committee cases</p>
            </article>

            <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <span class="absolute inset-x-0 top-0 h-1 bg-amber-500"></span>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm text-gray-500">Scheduled</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900">
                            <?= number_format((int) ($counts['scheduled'] ?? 0)) ?>
                        </p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <p class="mt-3 text-[11px] text-gray-400">Hearings awaiting an outcome</p>
            </article>

            <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:col-span-2 lg:col-span-1">
                <span class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></span>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm text-gray-500">Outcomes Recorded</p>
                        <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900">
                            <?= number_format($outcomeCount) ?>
                        </p>
                    </div>
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <p class="mt-3 text-[11px] text-gray-400">Outcomes finalized across hearings and cases</p>
            </article>
        </div>
    </section>

    <!-- ── Tab navigation ────────────────────────────────────────────────── -->
    <section>
    <div class="border-b border-gray-200">
        <nav class="-mb-px flex flex-nowrap gap-6 overflow-x-auto overscroll-x-contain" aria-label="Hearing tabs">
            <?php foreach ($tabConfig as $key => $label): ?>
                <a href="<?= hearingUrl($key, $search, 1, (int) $documentTypeId) ?>"
                   class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium
                          transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary
                          <?= $tab === $key
                              ? 'border-primary text-primary'
                              : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' ?>"
                   <?= $tab === $key ? 'aria-current="page"' : '' ?>>
                    <?= htmlspecialchars($label) ?>
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold
                                 <?= $tab === $key ? 'bg-primary/10 text-primary' : 'bg-gray-100 text-gray-600' ?>">
                        <?= number_format((int) ($counts[$key] ?? 0)) ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
    </section>

    <!-- ── Main list card ────────────────────────────────────────────────── -->
    <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

        <!-- Toolbar: title + record count + search -->
        <div class="flex min-w-0 flex-col gap-4 border-b border-gray-100 px-5 py-5 md:px-6 xl:flex-row xl:items-center xl:justify-between">
            <div class="min-w-0">
                <h2 class="font-semibold text-gray-900"><?= htmlspecialchars($tabConfig[$tab][0] ?? 'Hearings') ?></h2>
                <p class="mt-1 text-xs text-gray-500">
                    <?= number_format($total) ?> record<?= $total !== 1 ? 's' : '' ?> found
                </p>
            </div>

            <form method="GET" action="<?= BASE_URL ?>/committee/hearing"
                  class="hidden w-full min-w-0 items-center justify-end gap-2 xl:flex xl:flex-1" role="search">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                <div class="relative w-full min-w-0 flex-none xl:flex-1" style="max-width: 360px;">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <label class="sr-only" for="hearing-desktop-search">Search hearings</label>
                    <input type="search" name="search" id="hearing-desktop-search"
                           value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search tracking number or subject…"
                           class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm
                                  text-gray-800 placeholder-gray-400
                                  focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <label class="sr-only" for="hearing-desktop-document-type">Document type</label>
                <select id="hearing-desktop-document-type" name="document_type_id"
                        class="w-48 min-w-0 rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700
                               focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">All document types</option>
                    <?php foreach ($documentTypes as $documentType): ?>
                        <option value="<?= (int) $documentType['id'] ?>"
                            <?= (int) $documentTypeId === (int) $documentType['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($documentType['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="shrink-0 rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                    Filter
                </button>
                <?php if ($search !== '' || $documentTypeId > 0): ?>
                    <a href="<?= hearingUrl($tab) ?>"
                       class="shrink-0 rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-center text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                        Clear
                    </a>
                <?php endif; ?>
            </form>

            <div class="flex min-w-0 items-center gap-2 xl:hidden">
                <form method="GET" action="<?= BASE_URL ?>/committee/hearing" class="relative min-w-0 flex-1">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                    <input type="hidden" name="document_type_id" value="<?= (int) $documentTypeId ?>">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <label class="sr-only" for="hearing-mobile-search">Search hearings</label>
                    <input type="search" id="hearing-mobile-search" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search tracking # or subject"
                           class="block w-full min-w-0 rounded-xl border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </form>
                <button type="button" data-inbox-filter-target="#hearing-filter-sheet"
                        aria-label="Open filters" aria-haspopup="dialog"
                        class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M6 12h12m-9 8h6"/>
                    </svg>
                    <?php if ($documentTypeId > 0): ?>
                        <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary"></span>
                    <?php endif; ?>
                </button>
            </div>
        </div>

        <div id="hearing-filter-sheet" class="fixed inset-0 z-50 hidden xl:hidden"
             role="dialog" aria-modal="true" aria-labelledby="hearing-filter-title">
            <button type="button" class="inbox-filter-backdrop absolute inset-0 bg-gray-950/40" aria-label="Close filters"></button>
            <form method="GET" action="<?= BASE_URL ?>/committee/hearing"
                  class="absolute inset-x-0 bottom-0 rounded-t-2xl bg-white p-5 shadow-2xl">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <div class="mb-4 flex items-center justify-between">
                    <h3 id="hearing-filter-title" class="font-semibold text-gray-900">Filters</h3>
                    <button type="button" class="inbox-filter-close text-sm text-gray-500">Close</button>
                </div>
                <label for="hearing-mobile-document-type" class="mb-1 block text-xs font-medium text-gray-600">Document type</label>
                <select id="hearing-mobile-document-type" name="document_type_id"
                        class="mb-4 w-full rounded-xl border border-gray-200 bg-white px-3 py-3 text-sm text-gray-700">
                    <option value="">All document types</option>
                    <?php foreach ($documentTypes as $documentType): ?>
                        <option value="<?= (int) $documentType['id'] ?>"
                            <?= (int) $documentTypeId === (int) $documentType['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($documentType['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-xl bg-primary px-4 py-3 text-sm font-semibold text-white">Apply filters</button>
                    <?php if ($search !== '' || $documentTypeId > 0): ?>
                        <a href="<?= hearingUrl($tab) ?>"
                           class="rounded-xl border border-gray-200 px-4 py-3 text-center text-sm font-medium text-gray-700">
                            Clear
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <?php require __DIR__ . '/../../partials/inbox-mobile-filter-script.php'; ?>

         <!-- Shared report selection toolbar -->
         <?php if (!empty($documents)): ?>
             <div id="hearingToolbar"
               class="flex flex-col gap-3 border-b border-gray-100 bg-gray-50 px-6 py-3
                        sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-700 select-none
                                  <?= $eligibleCount === 0 ? 'opacity-40 cursor-not-allowed' : '' ?>">
                   <input type="checkbox" id="selectAllDocuments"
                               class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                       aria-label="Select all available hearing documents and finalized cases on this page"
                               <?= $eligibleCount === 0 ? 'disabled' : '' ?>>
                   Select All Available
                        <?php if ($eligibleCount > 0): ?>
                            <span class="ml-1 rounded-full bg-gray-200 px-1.5 py-0.5 text-xs font-semibold text-gray-700">
                                <?= $eligibleCount ?>
                            </span>
                        <?php endif; ?>
                    </label>
                    <span id="selectionCounter"
                          class="rounded-full bg-primary px-2.5 py-0.5 text-xs font-semibold text-white hidden"
                          aria-live="polite">
                        0 selected
                    </span>
                </div>
                <a href="#" id="openSharePageBtn"
                   class="inline-flex w-full items-center justify-center gap-2 whitespace-normal rounded-xl bg-primary px-4 py-2
                          text-center text-sm font-semibold text-white hover:bg-indigo-700 transition sm:w-auto
                          shadow-sm hover:shadow focus:outline-none focus-visible:ring-2 focus-visible:ring-primary
                          opacity-50 pointer-events-none"
                   aria-disabled="true"
                   role="button">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/>
                    </svg>
                    Add to Shared Committee Report
                </a>
            </div>
        <?php endif; ?>

        <!-- Table -->
        <div class="hidden overflow-x-auto 2xl:block">
            <table class="w-full min-w-[1050px] text-left text-sm">
                <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="w-10 px-4 py-3 font-bold" aria-label="Select document"></th>
                        <th class="px-4 py-3 font-bold">Tracking Number / Proposed Number</th>
                        <th class="px-4 py-3 font-bold">Subject Matter / Document Type</th>
                        <th class="px-4 py-3 font-bold">Outcome / Status</th>
                        <th class="px-4 py-3 font-bold">Agenda / Recorded By</th>
                        <th class="px-4 py-3 font-bold">Report</th>
                        <th class="px-4 py-3 text-right font-bold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">

                    <?php if (empty($documents)): ?>
                        <!-- Empty state -->
                        <tr>
                            <td colspan="7"
                                class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2
                                                 M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-gray-700">
                                    <?php if ($search !== '' || $documentTypeId > 0): ?>
                                        No results match the selected filters.
                                    <?php elseif ($tab === 'scheduled'): ?>
                                        No scheduled hearings.
                                    <?php elseif ($tab === 'approved'): ?>
                                        No approved hearings.
                                    <?php elseif ($tab === 'deferred'): ?>
                                        No deferred hearings.
                                    <?php elseif ($tab === 'remanded'): ?>
                                        No remanded hearings.
                                    <?php elseif ($tab === 'withdrawn'): ?>
                                        No withdrawn hearings.
                                    <?php elseif ($tab === 'noted'): ?>
                                        No noted cases or hearings.
                                    <?php elseif ($tab === 'reset'): ?>
                                        No documents are waiting to be rescheduled.
                                    <?php else: ?>
                                        No hearings found.
                                    <?php endif; ?>
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    <?php if ($search !== '' || $documentTypeId > 0): ?>
                                        Try different filters or
                                        <a href="<?= hearingUrl($tab) ?>" class="font-medium text-primary hover:underline">clear all filters</a>.
                                    <?php elseif ($tab === 'scheduled'): ?>
                                        Documents will appear here once an agenda is scheduled and their status is <strong>On Going</strong>.
                                    <?php elseif ($tab === 'all'): ?>
                                        Documents with a scheduled agenda and finalized cases without an agenda will appear here.
                                    <?php elseif ($tab === 'reset'): ?>
                                        Documents reset from a hearing will appear here until a new agenda is scheduled.
                                    <?php else: ?>
                                        No hearings with this outcome have been recorded yet.
                                    <?php endif; ?>
                                </p>
                            </td>
                        </tr>

                    <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                            <?php
                            // ── Derived flags ─────────────────────────────────────────────
                            $outcomeLabel   = $doc['hearing_outcome'] ?? null;
                            $outcomeCls     = $outcomeBadge[$outcomeLabel] ?? 'bg-gray-100 text-gray-700';
                            $outcomeDisplay = match ($outcomeLabel) {
                                'COMPLETED_TERMINATED' => 'Completed/Terminated',
                                'RESET' => 'Reset',
                                default => $outcomeLabel ? ucfirst(strtolower($outcomeLabel)) : null,
                            };
                            $isScheduled    = ($outcomeLabel === null);
                            $isApproved     = ($outcomeLabel === 'APPROVED');
                            $isReset        = ($outcomeLabel === 'RESET');
                            $isMfr          = ($doc['document_type_name'] ?? '') === 'Motion for Reconsideration';
                            $isCaseOutcome  = !empty($doc['is_case_outcome']);
                            $isCaseOwner    = $isCaseOutcome
                                && (int) ($doc['case_owner_id'] ?? 0) === (int) ($userId ?? 0);
                            $hasReport      = !empty($doc['report_id']);
                            $canCreateReport = !$hasReport && (
                                ($isCaseOutcome && $isCaseOwner)
                                || (!$isCaseOutcome && !$isScheduled && !$isReset && !empty($doc['hearing_id']))
                            );
                            $isEligible     = !$hasReport
                                && (($isCaseOutcome && $isCaseOwner)
                                    || (!$isCaseOutcome && !$isScheduled && !$isReset));

                            // ── Formatted dates ───────────────────────────────────────────
                            $agendaDate = !empty($doc['agenda_date'])
                                ? date('M j, Y', strtotime($doc['agenda_date'])) : '—';
                            $agendaTime = !empty($doc['agenda_time'])
                                ? date('g:i A', strtotime($doc['agenda_time'])) : '';
                            $outcomeDate = !empty($doc['outcome_date'])
                                ? date('M j, Y', strtotime($doc['outcome_date'])) : '';
                            $proposedNumber = trim((string) ($doc['proposed_number'] ?? ''));
                            ?>
                            <tr class="transition hover:bg-blue-50/40
                                       <?= $isEligible ? 'shareable-doc-row' : '' ?>"
                                data-doc-id="<?= (int) $doc['document_id'] ?>"
                                data-tracking="<?= htmlspecialchars($doc['tracking_number'] ?? '') ?>"
                                data-has-report="<?= $hasReport ? '1' : '0' ?>">

                                <!-- ── Checkbox: eligible hearing or case item ───────── -->
                                <td class="px-3 py-3">
                                    <?php if ($isEligible): ?>
                                        <input type="checkbox"
                                               class="doc-checkbox h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                                               value="<?= (int) $doc['document_id'] ?>"
                                               aria-label="Select document <?= htmlspecialchars($doc['tracking_number'] ?? '') ?>">
                                    <?php endif; ?>
                                </td>

                                <!-- ── Tracking number and proposed number ─────────────── -->
                                <td class="px-4 py-3">
                                    <div class="flex flex-col gap-1">
                                        <span class="inline-flex items-center gap-2 font-sans text-sm font-bold text-gray-900">
                                            <?php if ($isScheduled): ?>
                                                <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-amber-500 ring-2 ring-amber-100 animate-pulse" aria-hidden="true"></span>
                                            <?php endif; ?>
                                            <?= htmlspecialchars($doc['tracking_number'] ?? '—') ?>
                                        </span>
                                        <?php if ($proposedNumber !== ''): ?>
                                            <span class="text-xs text-gray-500">
                                                Proposed:
                                                <span class="font-sans font-normal text-gray-700"><?= htmlspecialchars($proposedNumber) ?></span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- ── Subject matter and document type ───────────────── -->
                                <td class="px-4 py-3">
                                    <p class="max-w-xs whitespace-normal break-words text-sm font-medium text-gray-900">
                                        <?= htmlspecialchars($doc['subject_matter'] ?? '—') ?>
                                    </p>
                                    <?php if (!empty($doc['document_type_name'])): ?>
                                        <span class="mt-1 inline-flex max-w-full items-center rounded-full px-2.5 py-1 text-xs font-semibold leading-4"
                                              style="background-color: <?= htmlspecialchars($doc['document_type_badge_color'] ?? '#2563EB') ?>1a;
                                                     color: <?= htmlspecialchars($doc['document_type_badge_color'] ?? '#2563EB') ?>;">
                                            <?= htmlspecialchars($doc['document_type_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- ── Outcome / document status ──────────────────────── -->
                                <td class="px-4 py-3">
                                    <div class="flex max-w-full flex-col items-start gap-1.5">
                                        <?php if ($isScheduled): ?>
                                            <span class="inline-flex max-w-full items-center gap-1 rounded-full
                                                         bg-amber-100 px-2.5 py-1 text-xs font-semibold leading-4 text-amber-700">
                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse" aria-hidden="true"></span>
                                                Scheduled
                                            </span>
                                        <?php elseif ($outcomeDisplay): ?>
                                            <span class="inline-flex max-w-full items-center rounded-full px-2.5 py-1
                                                         text-xs font-semibold leading-4 <?= $outcomeCls ?>">
                                                <?= htmlspecialchars($outcomeDisplay) ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($doc['status'])): ?>
                                            <?php $statusBadgeColor = $doc['status_badge_color'] ?? '#6B7280'; ?>
                                            <span class="inline-flex max-w-full items-center gap-1.5 rounded-full px-2.5 py-1
                                                         text-xs font-semibold leading-4"
                                                  style="background-color: <?= htmlspecialchars($statusBadgeColor) ?>1a; color: <?= htmlspecialchars($statusBadgeColor) ?>;">
                                                <span class="h-1.5 w-1.5 shrink-0 rounded-full"
                                                      style="background-color: <?= htmlspecialchars($statusBadgeColor) ?>;"></span>
                                                <?= htmlspecialchars($doc['status']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- ── Agenda details and recorded-by information ────── -->
                                <td class="px-4 py-3">
                                    <div class="flex flex-col gap-0.5 text-xs text-gray-600 whitespace-nowrap">
                                        <span class="flex items-center gap-1">
                                            <svg class="h-3.5 w-3.5 shrink-0 text-gray-400" fill="none" stroke="currentColor"
                                                 viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <?= htmlspecialchars($agendaDate) ?>
                                        </span>
                                        <?php if ($agendaTime !== ''): ?>
                                            <span class="pl-4 text-gray-400"><?= htmlspecialchars($agendaTime) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($doc['venue'])): ?>
                                            <span class="flex items-center gap-1 text-gray-500 mt-0.5">
                                                <svg class="h-3.5 w-3.5 shrink-0 text-gray-400" fill="none" stroke="currentColor"
                                                     viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                </svg>
                                                <span class="line-clamp-1 max-w-[10rem]"><?= htmlspecialchars($doc['venue']) ?></span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($doc['outcome_by']) || $outcomeDate !== ''): ?>
                                        <div class="mt-2 border-t border-gray-100 pt-2 text-xs">
                                            <?php if (!empty($doc['outcome_by'])): ?>
                                                <p class="font-medium text-gray-700">
                                                    <span class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Recorded by</span>
                                                    <span class="ml-1"><?= htmlspecialchars($doc['outcome_by']) ?></span>
                                                </p>
                                            <?php endif; ?>
                                            <?php if ($outcomeDate !== ''): ?>
                                                <p class="mt-0.5 text-gray-500"><?= htmlspecialchars($outcomeDate) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- ── Committee report ───────────────────────────────── -->
                                <td class="px-4 py-3">
                                    <?php if ($hasReport && !empty($doc['report_number'])): ?>
                                        <div class="flex flex-col gap-1">
                                                          <a href="<?= BASE_URL ?>/committee/reports/show?id=<?= (int) $doc['report_id'] ?>"
                                                              class="inline-flex w-fit items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                </svg>
                                                #<?= htmlspecialchars($doc['report_number']) ?>
                                            </a>
                                            <?php if (!empty($doc['report_type'])): ?>
                                                <span class="text-[10px] text-gray-400 leading-tight max-w-[9rem]">
                                                    <?= htmlspecialchars(str_replace('_', ' ', $doc['report_type'])) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php elseif ($hasReport): ?>
                                                     <a href="<?= BASE_URL ?>/committee/reports/show?id=<?= (int) $doc['report_id'] ?>"
                                                         class="inline-flex w-fit items-center gap-1 rounded-full bg-orange-50 border border-orange-200 px-2 py-0.5 text-xs font-semibold text-orange-700 hover:bg-orange-100">
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                            </svg>
                                            Assigned
                                        </a>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-500">Not set</span>
                                    <?php endif; ?>
                                </td>

                                <!-- ── Actions ────────────────────────────────────────── -->
                                <td class="px-4 py-3 text-right">
                                    <div class="ml-auto flex w-full max-w-56 flex-col items-end gap-1">

                                        <?php if ($isCaseOutcome): ?>
                                            <?php if ($isCaseOwner): ?>
                                                <a href="<?= BASE_URL ?>/committee/cases/show?id=<?= (int) $doc['case_id'] ?>&<?= htmlspecialchars(http_build_query($caseReturnParams)) ?>"
                                                   class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                                   title="View"
                                                   aria-label="View">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                    </svg>
                                                    <span>View</span>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($canCreateReport): ?>
                                                <a href="<?= BASE_URL ?>/committee/cases/report?case_id=<?= (int) $doc['case_id'] ?>"
                                                   class="inline-flex max-w-full items-center justify-center gap-1.5 whitespace-normal rounded-lg bg-primary px-3 py-1.5 text-center text-xs font-medium leading-4 text-white transition hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                                   title="Create Committee Report"
                                                   aria-label="Create Committee Report">
                                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                    </svg>
                                                    <span>Create report</span>
                                                </a>
                                            <?php endif; ?>

                                        <?php elseif ($isScheduled): ?>
                                            <a href="<?= hearingShowUrl((int) $doc['document_id'], $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                               class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                               title="Record Hearing Outcome"
                                               aria-label="Record Hearing Outcome">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M8 5h8a2 2 0 012 2v13H6V7a2 2 0 012-2zm2-2h4v4h-4zM9 12h6m-6 4h6"/>
                                                </svg>
                                                <span>Record outcome</span>
                                            </a>

                                        <?php elseif (!$isScheduled && !$isReset && empty($doc['report_id'])): ?>
                                            <?php if ($isMfr && $canCreateReport): ?>
                                                <a href="<?= hearingReportUrl((int) $doc['document_id'], (int) $doc['hearing_id'], $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                                   class="order-2 inline-flex max-w-full items-center justify-center gap-1.5 whitespace-normal rounded-lg bg-primary px-3 py-1.5 text-center text-xs font-medium leading-4 text-white transition hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                                   title="Create Committee Report"
                                                   aria-label="Create Committee Report">
                                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2-2z"/>
                                                    </svg>
                                                    <span>Create report</span>
                                                </a>
                                                <a href="<?= hearingDocumentViewUrl((int) $doc['document_id'], true, $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                                   class="order-1 inline-flex max-w-full items-center justify-center gap-1.5 whitespace-normal rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-center text-xs font-medium leading-4 text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                                   title="View Document Details"
                                                   aria-label="View Document Details">
                                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                                    </svg>
                                                    <span>View</span>
                                                </a>
                                            <?php else: ?>
                                            <a href="<?= hearingShowUrl((int) $doc['document_id'], $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                               class="inline-flex max-w-full items-center justify-center gap-1.5 whitespace-normal rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-center text-xs font-medium leading-4 text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                               title="View Hearing Details"
                                               aria-label="View Hearing Details">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                <span>View</span>
                                            </a>
                                            <?php if ($canCreateReport && !empty($doc['hearing_id'])): ?>
                                                <a href="<?= hearingReportUrl((int) $doc['document_id'], (int) $doc['hearing_id'], $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                                   class="inline-flex max-w-full items-center justify-center gap-1.5 whitespace-normal rounded-lg bg-primary px-3 py-1.5 text-center text-xs font-medium leading-4 text-white transition hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                                   title="Create Committee Report"
                                                   aria-label="Create Committee Report">
                                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                    </svg>
                                                    <span>Create report</span>
                                                </a>
                                            <?php endif; ?>
                                            <?php endif; ?>

                                        <?php elseif ($isApproved && !empty($doc['report_id'])): ?>
                                            <a href="<?= hearingDocumentViewUrl((int) $doc['document_id'], $isMfr, $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                               class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                               title="<?= $isMfr ? 'View Document Details' : 'View Hearing Details' ?>"
                                               aria-label="<?= $isMfr ? 'View Document Details' : 'View Hearing Details' ?>">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                <span>View</span>
                                            </a>
                                            <a href="<?= BASE_URL ?>/committee/hearing/report/show?id=<?= (int) $doc['report_id'] ?>"
                                               class="inline-flex max-w-full items-center justify-center gap-1.5 whitespace-normal rounded-lg bg-primary px-3 py-1.5 text-center text-xs font-medium leading-4 text-white transition hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                               title="View Committee Report"
                                               aria-label="View Committee Report">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                </svg>
                                                <span>View report</span>
                                            </a>

                                        <?php elseif ($isReset): ?>
                                            <a href="<?= BASE_URL ?>/committee/referred/agenda?id=<?= (int) $doc['document_id'] ?>"
                                               class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                               title="Reschedule Agenda"
                                               aria-label="Reschedule Agenda">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M3 7v6h6M21 17a9 9 0 00-15-6.7L3 13"/>
                                                </svg>
                                                <span>Reschedule</span>
                                            </a>
                                            <a href="<?= hearingShowUrl((int) $doc['document_id'], $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                               class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                               title="View Hearing Details"
                                               aria-label="View Hearing Details">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                <span>View</span>
                                            </a>

                                        <?php else: ?>
                                            <a href="<?= hearingShowUrl((int) $doc['document_id'], $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                               class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                               title="View Hearing Details"
                                               aria-label="View Hearing Details">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                <span>View</span>
                                            </a>
                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                </tbody>
            </table>
        </div>

        <div class="divide-y divide-gray-100 2xl:hidden">
            <?php if (empty($documents)): ?>
                <div class="px-5 py-12 text-center">
                    <p class="text-sm font-medium text-gray-700">
                        <?php if ($search !== '' || $documentTypeId > 0): ?>
                            No results match the selected filters.
                        <?php elseif ($tab === 'scheduled'): ?>
                            No scheduled hearings.
                        <?php elseif ($tab === 'approved'): ?>
                            No approved hearings.
                        <?php elseif ($tab === 'deferred'): ?>
                            No deferred hearings.
                        <?php elseif ($tab === 'remanded'): ?>
                            No remanded hearings.
                        <?php elseif ($tab === 'withdrawn'): ?>
                            No withdrawn hearings.
                        <?php elseif ($tab === 'noted'): ?>
                            No noted cases or hearings.
                        <?php elseif ($tab === 'reset'): ?>
                            No documents are waiting to be rescheduled.
                        <?php else: ?>
                            No hearings found.
                        <?php endif; ?>
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        <?php if ($search !== '' || $documentTypeId > 0): ?>
                            Try different filters or
                            <a href="<?= hearingUrl($tab) ?>" class="font-medium text-primary hover:underline">clear all filters</a>.
                        <?php elseif ($tab === 'scheduled'): ?>
                            Documents will appear here once an agenda is scheduled and their status is <strong>On Going</strong>.
                        <?php elseif ($tab === 'all'): ?>
                            Documents with a scheduled agenda and finalized cases without an agenda will appear here.
                        <?php elseif ($tab === 'reset'): ?>
                            Documents reset from a hearing will appear here until a new agenda is scheduled.
                        <?php else: ?>
                            No hearings with this outcome have been recorded yet.
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <?php foreach ($documents as $doc):
                    $outcomeLabel = $doc['hearing_outcome'] ?? null;
                    $outcomeCls = $outcomeBadge[$outcomeLabel] ?? 'bg-gray-100 text-gray-700';
                    $outcomeDisplay = match ($outcomeLabel) {
                        'COMPLETED_TERMINATED' => 'Completed/Terminated',
                        'RESET' => 'Reset',
                        default => $outcomeLabel ? ucfirst(strtolower($outcomeLabel)) : null,
                    };
                    $isScheduled = ($outcomeLabel === null);
                    $isApproved = ($outcomeLabel === 'APPROVED');
                    $isReset = ($outcomeLabel === 'RESET');
                    $isMfr = ($doc['document_type_name'] ?? '') === 'Motion for Reconsideration';
                    $isCaseOutcome = !empty($doc['is_case_outcome']);
                    $isCaseOwner = $isCaseOutcome
                        && (int) ($doc['case_owner_id'] ?? 0) === (int) ($userId ?? 0);
                    $hasReport = !empty($doc['report_id']);
                    $canCreateReport = !$hasReport && (
                        ($isCaseOutcome && $isCaseOwner)
                        || (!$isCaseOutcome && !$isScheduled && !$isReset && !empty($doc['hearing_id']))
                    );
                    $isEligible = !$hasReport
                        && (($isCaseOutcome && $isCaseOwner)
                            || (!$isCaseOutcome && !$isScheduled && !$isReset));
                    $agendaDate = !empty($doc['agenda_date'])
                        ? date('M j, Y', strtotime($doc['agenda_date'])) : '—';
                    $agendaTime = !empty($doc['agenda_time'])
                        ? date('g:i A', strtotime($doc['agenda_time'])) : '';
                    $outcomeDate = !empty($doc['outcome_date'])
                        ? date('M j, Y', strtotime($doc['outcome_date'])) : '';
                    $proposedNumber = trim((string) ($doc['proposed_number'] ?? ''));
                    $statusBadgeColor = $doc['status_badge_color'] ?? '#6B7280';
                    $mobileActionClass = 'inline-flex max-w-full items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-center text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2';
                    $mobilePrimaryActionClass = 'inline-flex max-w-full items-center justify-center gap-1.5 whitespace-normal rounded-lg bg-primary px-3 py-2 text-center text-xs font-medium leading-4 text-white transition hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2';
                ?>
                    <article class="p-5 sm:p-6 <?= $isEligible ? 'shareable-mobile-card' : '' ?>"
                             data-doc-id="<?= (int) $doc['document_id'] ?>">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="flex items-center gap-2 break-words font-sans font-semibold text-gray-900">
                                    <?php if ($isScheduled): ?>
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-amber-500 ring-2 ring-amber-100 animate-pulse" aria-hidden="true"></span>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($doc['tracking_number'] ?? '—') ?>
                                </p>
                                <?php if ($proposedNumber !== ''): ?>
                                    <p class="mt-1 break-words text-xs text-gray-500">
                                        Proposed: <span class="font-sans font-normal text-gray-700"><?= htmlspecialchars($proposedNumber) ?></span>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <?php if ($isEligible): ?>
                                <input type="checkbox"
                                       class="doc-checkbox mt-1 h-4 w-4 shrink-0 rounded border-gray-300 text-primary focus:ring-primary"
                                       value="<?= (int) $doc['document_id'] ?>"
                                       aria-label="Select document <?= htmlspecialchars($doc['tracking_number'] ?? '') ?>">
                            <?php endif; ?>
                        </div>

                        <p class="mt-4 break-words text-sm font-medium leading-6 text-gray-900">
                            <?= htmlspecialchars($doc['subject_matter'] ?? '—') ?>
                        </p>
                        <?php if (!empty($doc['document_type_name'])): ?>
                            <span class="mt-2 inline-flex max-w-full whitespace-normal break-words rounded-full px-2.5 py-1 text-xs font-semibold"
                                  style="background-color: <?= htmlspecialchars($doc['document_type_badge_color'] ?? '#2563EB') ?>1a; color: <?= htmlspecialchars($doc['document_type_badge_color'] ?? '#2563EB') ?>;">
                                <?= htmlspecialchars($doc['document_type_name']) ?>
                            </span>
                        <?php endif; ?>

                        <dl class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 border-t border-gray-100 pt-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Outcome / Status</dt>
                                <dd class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <?php if ($isScheduled): ?>
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                                            Scheduled
                                        </span>
                                    <?php elseif ($outcomeDisplay): ?>
                                        <span class="inline-flex max-w-full whitespace-normal rounded-full px-2.5 py-1 text-xs font-semibold <?= $outcomeCls ?>">
                                            <?= htmlspecialchars($outcomeDisplay) ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!empty($doc['status'])): ?>
                                        <span class="inline-flex max-w-full whitespace-normal items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                                              style="background-color: <?= htmlspecialchars($statusBadgeColor) ?>1a; color: <?= htmlspecialchars($statusBadgeColor) ?>;">
                                            <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: <?= htmlspecialchars($statusBadgeColor) ?>;"></span>
                                            <?= htmlspecialchars($doc['status']) ?>
                                        </span>
                                    <?php endif; ?>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Agenda</dt>
                                <dd class="mt-1 text-sm text-gray-700">
                                    <?= htmlspecialchars($agendaDate) ?>
                                    <?php if ($agendaTime !== ''): ?> · <?= htmlspecialchars($agendaTime) ?><?php endif; ?>
                                    <?php if (!empty($doc['venue'])): ?>
                                        <span class="mt-1 block break-words text-xs text-gray-500"><?= htmlspecialchars($doc['venue']) ?></span>
                                    <?php endif; ?>
                                </dd>
                            </div>
                            <?php if (!empty($doc['outcome_by']) || $outcomeDate !== ''): ?>
                                <div>
                                    <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Recorded by</dt>
                                    <dd class="mt-1 text-sm text-gray-700">
                                        <?= htmlspecialchars($doc['outcome_by'] ?? '—') ?>
                                        <?php if ($outcomeDate !== ''): ?>
                                            <span class="block text-xs text-gray-500"><?= htmlspecialchars($outcomeDate) ?></span>
                                        <?php endif; ?>
                                    </dd>
                                </div>
                            <?php endif; ?>
                            <div>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Committee Report</dt>
                                <dd class="mt-1 text-sm text-gray-700">
                                    <?php if ($hasReport && !empty($doc['report_number'])): ?>
                                        <a href="<?= BASE_URL ?>/committee/reports/show?id=<?= (int) $doc['report_id'] ?>"
                                           class="font-medium text-primary hover:underline">
                                            #<?= htmlspecialchars($doc['report_number']) ?>
                                        </a>
                                        <?php if (!empty($doc['report_type'])): ?>
                                            <span class="block text-xs text-gray-500"><?= htmlspecialchars(str_replace('_', ' ', $doc['report_type'])) ?></span>
                                        <?php endif; ?>
                                    <?php elseif ($hasReport): ?>
                                        <a href="<?= BASE_URL ?>/committee/reports/show?id=<?= (int) $doc['report_id'] ?>"
                                           class="font-medium text-primary hover:underline">Assigned</a>
                                    <?php else: ?>
                                        Not set
                                    <?php endif; ?>
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex flex-col items-end gap-2 border-t border-gray-100 pt-3">
                            <?php if ($isCaseOutcome): ?>
                                <?php if ($isCaseOwner): ?>
                                    <a href="<?= BASE_URL ?>/committee/cases/show?id=<?= (int) $doc['case_id'] ?>&<?= htmlspecialchars(http_build_query($caseReturnParams)) ?>"
                                       class="<?= $mobileActionClass ?>">
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>View</span>
                                    </a>
                                <?php endif; ?>
                                <?php if ($canCreateReport): ?>
                                    <a href="<?= BASE_URL ?>/committee/cases/report?case_id=<?= (int) $doc['case_id'] ?>"
                                       class="<?= $mobilePrimaryActionClass ?>">
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span>Create report</span>
                                    </a>
                                <?php endif; ?>
                            <?php elseif ($isScheduled): ?>
                                <a href="<?= hearingShowUrl((int) $doc['document_id'], $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                   class="<?= $mobileActionClass ?>">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5h8a2 2 0 012 2v13H6V7a2 2 0 012-2zm2-2h4v4h-4zM9 12h6m-6 4h6"/>
                                    </svg>
                                    <span>Record outcome</span>
                                </a>
                            <?php elseif (!$isScheduled && !$isReset && empty($doc['report_id'])): ?>
                                <?php if ($isMfr && $canCreateReport): ?>
                                    <a href="<?= hearingReportUrl((int) $doc['document_id'], (int) $doc['hearing_id'], $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                       class="<?= $mobilePrimaryActionClass ?> order-2">
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span>Create report</span>
                                    </a>
                                <?php endif; ?>
                                <a href="<?= hearingDocumentViewUrl((int) $doc['document_id'], true, $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                   class="<?= $mobileActionClass ?> order-1">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>View</span>
                                </a>
                                <?php if (!$isMfr && $canCreateReport): ?>
                                    <a href="<?= hearingReportUrl((int) $doc['document_id'], (int) $doc['hearing_id'], $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                       class="<?= $mobilePrimaryActionClass ?>">
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2-2z"/>
                                        </svg>
                                        <span>Create report</span>
                                    </a>
                                <?php endif; ?>
                            <?php elseif ($isApproved && !empty($doc['report_id'])): ?>
                                <a href="<?= hearingDocumentViewUrl((int) $doc['document_id'], $isMfr, $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                   class="<?= $mobileActionClass ?>">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>View</span>
                                </a>
                                <a href="<?= BASE_URL ?>/committee/hearing/report/show?id=<?= (int) $doc['report_id'] ?>"
                                   class="<?= $mobilePrimaryActionClass ?>">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2-2z"/>
                                    </svg>
                                    <span>View report</span>
                                </a>
                            <?php elseif ($isReset): ?>
                                <a href="<?= BASE_URL ?>/committee/referred/agenda?id=<?= (int) $doc['document_id'] ?>"
                                   class="<?= $mobileActionClass ?>">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v6h6M21 17a9 9 0 00-15-6.7L3 13"/>
                                    </svg>
                                    <span>Reschedule</span>
                                </a>
                                <a href="<?= hearingShowUrl((int) $doc['document_id'], $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                   class="<?= $mobileActionClass ?>">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>View</span>
                                </a>
                            <?php else: ?>
                                <a href="<?= hearingShowUrl((int) $doc['document_id'], $tab, $search, (int) $page, (int) $documentTypeId) ?>"
                                   class="<?= $mobileActionClass ?>">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>View</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- ── Pagination ─────────────────────────────────────────────────── -->
        <?php if ($totalPages > 1): ?>
            <div class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-6 py-4 sm:flex-row">
                <p class="text-xs text-gray-500">
                    Showing
                    <span class="font-medium text-gray-700"><?= number_format(($page - 1) * $perPage + 1) ?>-<?= number_format(min($page * $perPage, $total)) ?></span>
                    of
                    <span class="font-medium text-gray-700"><?= number_format($total) ?></span>
                    records
                </p>
                <nav class="flex flex-wrap justify-center gap-1" aria-label="Pagination">
                    <?php if ($page > 1): ?>
                            <a href="<?= hearingUrl($tab, $search, $page - 1, (int) $documentTypeId) ?>"
                               class="rounded-xl border border-gray-200 px-3 py-2 text-sm font-medium
                                      text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary
                                      focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                               aria-label="Previous page">
                                Previous
                            </a>
                    <?php endif; ?>

                    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                        <a href="<?= hearingUrl($tab, $search, $p, (int) $documentTypeId) ?>"
                           class="rounded-xl border px-3 py-2 text-sm font-semibold transition
                                  <?= $p === $page
                                      ? 'border-primary bg-primary text-white shadow-sm'
                                      : 'border-gray-200 text-gray-700 hover:border-primary hover:bg-blue-50 hover:text-primary' ?>"
                           <?= $p === $page ? 'aria-current="page"' : '' ?>>
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= hearingUrl($tab, $search, $page + 1, (int) $documentTypeId) ?>"
                           class="rounded-xl border border-gray-200 px-3 py-2 text-sm font-medium
                                  text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary
                                  focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                           aria-label="Next page">
                            Next
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        <?php endif; ?>

    </section>

</div>


<!-- ═══════════════════════════════════════════════════════════════════════════
     JAVASCRIPT — approved-tab multi-select + navigate to share page
     ═══════════════════════════════════════════════════════════════════════════ -->
<?php if (!empty($documents)): ?>
<script>
(function () {
    'use strict';

    const BASE_URL         = '<?= rtrim(BASE_URL, '/') ?>';
    const selectAllCb      = document.getElementById('selectAllDocuments');
    const selectionCounter = document.getElementById('selectionCounter');
    const shareBtn         = document.getElementById('openSharePageBtn');

    /* ── Helpers ─────────────────────────────────────────────────────────── */

    function getDocCheckboxes() {
        return Array.from(document.querySelectorAll('.doc-checkbox'));
    }

    function getUniqueCheckboxes(checkboxes) {
        const unique = new Map();
        checkboxes.forEach(function (cb) { unique.set(cb.value, cb); });
        return Array.from(unique.values());
    }

    function syncDocumentCheckboxes(source) {
        getDocCheckboxes().forEach(function (cb) {
            if (cb.value === source.value) cb.checked = source.checked;
        });
    }

    function getEligibleCheckboxes() {
        return getUniqueCheckboxes(getDocCheckboxes().filter(function (cb) { return !cb.disabled; }));
    }

    function getCheckedCheckboxes() {
        return getUniqueCheckboxes(getDocCheckboxes().filter(function (cb) { return cb.checked && !cb.disabled; }));
    }

    /* ── Update toolbar UI after any checkbox change ─────────────────────── */

    function updateSelectionUI() {
        var checked  = getCheckedCheckboxes();
        var eligible = getEligibleCheckboxes();
        var count    = checked.length;

        // Counter badge
        if (count > 0) {
            selectionCounter.textContent = count + ' selected';
            selectionCounter.classList.remove('hidden');
        } else {
            selectionCounter.classList.add('hidden');
        }

        // Share button — enable and set href when at least one doc is checked
        if (count > 0) {
            var ids = checked.map(function (cb) {
                return 'document_ids%5B%5D=' + encodeURIComponent(cb.value);
            });
            var url = BASE_URL + '/committee/hearing/share-to-report?' + ids.join('&');
            shareBtn.setAttribute('href', url);
            shareBtn.removeAttribute('aria-disabled');
            shareBtn.classList.remove('opacity-50', 'pointer-events-none');
        } else {
            shareBtn.setAttribute('href', '#');
            shareBtn.setAttribute('aria-disabled', 'true');
            shareBtn.classList.add('opacity-50', 'pointer-events-none');
        }

        // Select-all indeterminate state
        var eligibleTotal   = eligible.length;
        var eligibleChecked = eligible.filter(function (cb) { return cb.checked; }).length;

        if (eligibleTotal === 0 || eligibleChecked === 0) {
            selectAllCb.checked       = false;
            selectAllCb.indeterminate = false;
        } else if (eligibleChecked === eligibleTotal) {
            selectAllCb.checked       = true;
            selectAllCb.indeterminate = false;
        } else {
            selectAllCb.checked       = false;
            selectAllCb.indeterminate = true;
        }

        // Highlight selected rows
        getDocCheckboxes().forEach(function (cb) {
            var row = cb.closest('.shareable-doc-row, .shareable-mobile-card');
            if (!row) return;
            if (cb.checked && !cb.disabled) {
                row.classList.add('bg-blue-50', 'ring-1', 'ring-inset', 'ring-blue-300');
            } else {
                row.classList.remove('bg-blue-50', 'ring-1', 'ring-inset', 'ring-blue-300');
            }
        });
    }

    /* ── Wire per-document checkboxes ────────────────────────────────────── */

    getDocCheckboxes().forEach(function (cb) {
        cb.addEventListener('change', function () {
            syncDocumentCheckboxes(cb);
            updateSelectionUI();
        });
    });

    /* ── Select All ──────────────────────────────────────────────────────── */

    if (selectAllCb) {
        selectAllCb.addEventListener('change', function () {
            getDocCheckboxes().forEach(function (cb) {
                cb.checked = selectAllCb.checked;
            });
            updateSelectionUI();
        });
    }

    /* ── Click anywhere on an approved eligible row to toggle checkbox ───── */

    document.querySelectorAll('.shareable-doc-row').forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.closest('a, button, input')) return;
            var cb = row.querySelector('.doc-checkbox');
            if (cb && !cb.disabled) {
                cb.checked = !cb.checked;
                syncDocumentCheckboxes(cb);
                updateSelectionUI();
            }
        });
        // Pointer cursor for eligible rows
        var cb = row.querySelector('.doc-checkbox');
        if (cb && !cb.disabled) {
            row.style.cursor = 'pointer';
        }
    });

    /* ── Prevent navigation when share button is aria-disabled ──────────── */

    if (shareBtn) {
        shareBtn.addEventListener('click', function (e) {
            if (this.getAttribute('aria-disabled') === 'true') {
                e.preventDefault();
            }
        });
    }

    // Apply initial state
    updateSelectionUI();

}());
</script>
<?php endif; ?>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
