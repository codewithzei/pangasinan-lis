<?php
/**
 * Committee Cases — Index / List
 *
 * Variables supplied by CommitteeCasesController::index():
 *   $cases        array   committee_cases rows with document joins
 *   $page         int
 *   $totalPages   int
 *   $total        int
 *   $search       string
 *   $caseStats    array   case status counts for this user
 *   $success      string|null
 *   $error        string|null
 *   $errors       array
 */

$cases      = $cases      ?? [];
$page       = $page       ?? 1;
$totalPages = $totalPages ?? 1;
$total      = $total      ?? 0;
$search     = $search     ?? '';
$caseStats = $caseStats ?? [];
$detailsPendingFilter = $detailsPendingFilter ?? false;

$headerTitle = $headerTitle ?? 'Cases';
ob_start();
?>

<div class="space-y-6">

    <!-- Page header ---------------------------------------------------------->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-6 px-6 py-7 sm:px-8 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-3xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100">Committee · Cases</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Cases</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100">
                    Administrative cases and complaints you have docketed for Committee review.
                </p>
            </div>
            <div class="flex items-center gap-3 border-t border-white/15 pt-4 lg:border-l lg:border-t-0 lg:pl-6 lg:pt-0">
                <span class="flex h-2.5 w-2.5 rounded-full bg-emerald-300 ring-4 ring-emerald-300/20"></span>
                <div>
                    <p class="text-xs font-medium text-white">Active case workflow</p>
                    <p class="mt-0.5 text-xs text-blue-100/80"><?= htmlspecialchars(date('l, F j, Y')) ?></p>
                </div>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <?php require __DIR__ . '/_overview_cards.php'; ?>

    <!-- Navigation tabs -------------------------------------------------------->
    <section>
        <div class="border-b border-gray-200">
            <nav class="-mb-px flex flex-nowrap gap-6 overflow-x-auto overscroll-x-contain" aria-label="Case views">
                <a href="<?= BASE_URL ?>/committee/cases<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>"
                   class="<?= !$detailsPendingFilter ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' ?> shrink-0 whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium transition">
                    Active Cases
                    <?php if (($caseStats['active_cases'] ?? 0) > 0): ?>
                        <span class="ml-2 inline-flex min-w-6 items-center justify-center rounded-full px-2 py-0.5 text-xs font-semibold <?= !$detailsPendingFilter ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600' ?>"><?= (int) ($caseStats['active_cases'] ?? 0) ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>/committee/cases?details_pending=1<?= $search !== '' ? '&search=' . urlencode($search) : '' ?>"
                   class="<?= $detailsPendingFilter ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' ?> shrink-0 whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium transition">
                    Needs Details
                    <?php if (($caseStats['details_pending'] ?? 0) > 0): ?>
                        <span class="ml-2 inline-flex min-w-6 items-center justify-center rounded-full px-2 py-0.5 text-xs font-semibold <?= $detailsPendingFilter ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600' ?>"><?= (int) ($caseStats['details_pending'] ?? 0) ?></span>
                    <?php endif; ?>
                </a>
            </nav>
        </div>
    </section>

    <!-- Cases table ---------------------------------------------------------->
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <!-- Table toolbar -->
        <div class="flex min-w-0 flex-col gap-4 border-b border-gray-100 px-5 py-5 md:px-6 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h2 class="text-base font-semibold text-gray-900">Cases List</h2>
                <p class="mt-1 text-xs text-gray-500"><?= $total ?> record<?= $total !== 1 ? 's' : '' ?> found</p>
            </div>
            <form method="GET" action="<?= BASE_URL ?>/committee/cases" class="hidden w-full min-w-0 items-center justify-end gap-2 xl:flex xl:flex-1">
                <?php if ($detailsPendingFilter): ?><input type="hidden" name="details_pending" value="1"><?php endif; ?>
                <div class="relative w-full min-w-0 flex-none" style="max-width: 320px;">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search docket #, tracking # or subject…" class="block w-full rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <select name="details_pending" aria-label="Filter by case details" class="w-40 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">All Cases</option>
                    <option value="1" <?= $detailsPendingFilter ? 'selected' : '' ?>>Needs Details</option>
                </select>
                <button type="submit" class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Filter</button>
                <?php if ($search !== '' || $detailsPendingFilter): ?><a href="<?= BASE_URL ?>/committee/cases" class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Clear</a><?php endif; ?>
            </form>

            <div class="flex min-w-0 items-center gap-2 xl:hidden">
                <form method="GET" action="<?= BASE_URL ?>/committee/cases" class="relative min-w-0 flex-1">
                    <?php if ($detailsPendingFilter): ?><input type="hidden" name="details_pending" value="1"><?php endif; ?>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search docket #, tracking # or subject…" class="block w-full rounded-lg border border-gray-200 py-2.5 pl-9 pr-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </form>
                <button type="button" data-inbox-filter-target="#committee-cases-filter-sheet" aria-label="Open filters" class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M6 12h12m-9 8h6"/></svg>
                    <?php if ($detailsPendingFilter): ?><span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary"></span><?php endif; ?>
                </button>
            </div>
        </div>

        <div id="committee-cases-filter-sheet" class="fixed inset-0 z-50 hidden xl:hidden">
            <button type="button" class="inbox-filter-backdrop absolute inset-0 bg-gray-950/40" aria-label="Close filters"></button>
            <form method="GET" action="<?= BASE_URL ?>/committee/cases" class="absolute inset-x-0 bottom-0 rounded-t-2xl bg-white p-5 shadow-2xl">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <div class="mb-4 flex items-center justify-between"><h3 class="font-semibold text-gray-900">Filters</h3><button type="button" class="inbox-filter-close text-sm text-gray-500">Close</button></div>
                <select name="details_pending" aria-label="Filter by case details" class="mb-3 w-full rounded-lg border border-gray-200 px-3 py-3 text-sm"><option value="">All Cases</option><option value="1" <?= $detailsPendingFilter ? 'selected' : '' ?>>Needs Details</option></select>
                <button type="submit" class="w-full rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-white">Apply Filter</button>
                <?php if ($search !== '' || $detailsPendingFilter): ?><a href="<?= BASE_URL ?>/committee/cases" class="mt-2 block w-full rounded-lg border border-gray-200 px-4 py-3 text-center text-sm font-medium text-gray-700">Clear filters</a><?php endif; ?>
            </form>
        </div>

        <!-- Table and mobile cards -->
        <div class="hidden overflow-x-auto xl:block">
            <?php require __DIR__ . '/../../partials/inbox-mobile-filter-script.php'; ?>
            <table class="w-full text-left text-sm" aria-label="Committee cases">
                <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-6 py-3 font-bold">Docket / Tracking Number</th>
                        <th class="px-6 py-3 font-bold">Subject Matter / Document Type</th>
                        <th class="px-6 py-3 font-bold">Status</th>
                        <th class="px-6 py-3 font-bold">Case Type</th>
                        <th class="px-6 py-3 font-bold">Actions</th>
                        <th class="px-6 py-3 font-bold">Date Docketed</th>
                        <th class="px-6 py-3 text-right font-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($cases)): ?>
                        <tr><td colspan="7" class="px-6 py-16 text-center"><p class="text-sm font-medium text-gray-900">No cases found</p><p class="mt-1 text-xs text-gray-500"><?= $search !== '' ? 'Try adjusting your search terms.' : 'Cases you docket will appear here.' ?></p></td></tr>
                    <?php else: ?>
                        <?php foreach ($cases as $case): ?>
                            <?php $docTypeBadge = $case['document_type_badge_color'] ?? '#2563EB'; $statusBadge = $case['status_badge_color'] ?? '#6B7280'; $docketDate = !empty($case['date_assigned']) ? date('M d, Y', strtotime($case['date_assigned'])) : 'Not set'; $detailsPending = (bool) ($case['details_pending'] ?? false); $actionCount = (int) ($case['action_count'] ?? 0); ?>
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="px-6 py-4"><div class="font-semibold text-gray-900"><?= htmlspecialchars($case['docket_number'] ?: 'Docket pending') ?></div><div class="mt-0.5 text-xs text-gray-500"><?= htmlspecialchars($case['tracking_number'] ?? '—') ?></div></td>
                                <td class="px-6 py-4"><div class="max-w-xs"><div class="text-sm font-medium text-gray-900 break-words"><?= htmlspecialchars($case['subject_matter'] ?? '—') ?></div><span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs font-semibold" style="background-color: <?= htmlspecialchars($docTypeBadge) ?>1a; color: <?= htmlspecialchars($docTypeBadge) ?>;"><?= htmlspecialchars($case['document_type_name'] ?? '—') ?></span></div></td>
                                <td class="px-6 py-4"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold" style="background-color: <?= htmlspecialchars($statusBadge) ?>1a; color: <?= htmlspecialchars($statusBadge) ?>;"><span class="h-1.5 w-1.5 rounded-full" style="background-color: <?= htmlspecialchars($statusBadge) ?>;"></span><?= htmlspecialchars($case['status'] ?? '—') ?></span></td>
                                <td class="px-6 py-4"><?= $detailsPending ? '<span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Details pending</span>' : '<span class="text-sm text-gray-700">' . htmlspecialchars($case['nature_of_case'] ?? '—') . '</span>' ?></td>
                                <td class="px-6 py-4 text-xs text-gray-500"><span class="font-medium text-gray-700"><?= $actionCount ?></span> action<?= $actionCount !== 1 ? 's' : '' ?></td>
                                <td class="px-6 py-4 text-xs text-gray-500"><?= $docketDate ?></td>
                                <td class="w-36 px-3 py-4 text-right"><a href="<?= BASE_URL ?>/committee/cases/show?id=<?= (int) $case['id'] ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary"><svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>View Details</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="divide-y divide-gray-100 xl:hidden">
            <?php if (empty($cases)): ?>
                <div class="px-5 py-12 text-center"><p class="text-sm font-medium text-gray-700">No cases found</p><p class="mt-1 text-xs text-gray-500"><?= $search !== '' ? 'Try adjusting your search terms.' : 'Cases you docket will appear here.' ?></p></div>
            <?php else: ?>
                <?php foreach ($cases as $case): ?>
                    <?php $docTypeBadge = $case['document_type_badge_color'] ?? '#2563EB'; $statusBadge = $case['status_badge_color'] ?? '#6B7280'; $docketDate = !empty($case['date_assigned']) ? date('M d, Y', strtotime($case['date_assigned'])) : 'Not set'; $detailsPending = (bool) ($case['details_pending'] ?? false); $actionCount = (int) ($case['action_count'] ?? 0); ?>
                    <article class="px-5 py-5">
                        <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="text-xs text-gray-400">Docket Number</p><a href="<?= BASE_URL ?>/committee/cases/show?id=<?= (int) $case['id'] ?>" class="mt-1 block font-semibold text-gray-900 hover:text-primary"><?= htmlspecialchars($case['docket_number'] ?: 'Docket pending') ?></a></div><span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold" style="background-color: <?= htmlspecialchars($statusBadge) ?>1a; color: <?= htmlspecialchars($statusBadge) ?>;"><span class="h-1.5 w-1.5 rounded-full" style="background-color: <?= htmlspecialchars($statusBadge) ?>;"></span><?= htmlspecialchars($case['status'] ?? '—') ?></span></div>
                        <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm"><div><dt class="text-xs text-gray-400">Tracking Number</dt><dd class="mt-1 font-medium text-gray-800"><?= htmlspecialchars($case['tracking_number'] ?? '—') ?></dd></div><div><dt class="text-xs text-gray-400">Date Docketed</dt><dd class="mt-1 text-gray-700"><?= $docketDate ?></dd></div><div class="col-span-2"><dt class="text-xs text-gray-400">Subject Matter</dt><dd class="mt-1 font-medium text-gray-900"><?= htmlspecialchars($case['subject_matter'] ?? '—') ?></dd></div><div><dt class="text-xs text-gray-400">Document Type</dt><dd class="mt-1"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold" style="background-color: <?= htmlspecialchars($docTypeBadge) ?>1a; color: <?= htmlspecialchars($docTypeBadge) ?>;"><?= htmlspecialchars($case['document_type_name'] ?? '—') ?></span></dd></div><div><dt class="text-xs text-gray-400">Case Type</dt><dd class="mt-1"><?= $detailsPending ? '<span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Details pending</span>' : '<span class="text-gray-700">' . htmlspecialchars($case['nature_of_case'] ?? '—') . '</span>' ?></dd></div></dl>
                        <div class="mt-4 flex items-center justify-between gap-3 border-t border-gray-100 pt-4"><p class="text-xs text-gray-500"><span class="font-medium text-gray-700"><?= $actionCount ?></span> action<?= $actionCount !== 1 ? 's' : '' ?></p><a href="<?= BASE_URL ?>/committee/cases/show?id=<?= (int) $case['id'] ?>" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary"><svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>View Details</a></div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pagination -------------------------------------------------------->
            <?php
                $paginationQuery = [];
                if ($search !== '') {
                    $paginationQuery['search'] = $search;
                }
                if ($detailsPendingFilter) {
                    $paginationQuery['details_pending'] = '1';
                }
            ?>
            <nav class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:px-6"
                 aria-label="Committee cases pagination">
                <p class="text-xs text-gray-500">
                    Showing page <span class="font-medium text-gray-700"><?= $page ?></span> of
                    <span class="font-medium text-gray-700"><?= $totalPages ?></span>
                    <span class="hidden sm:inline">(<?= number_format($total) ?> total records)</span>
                </p>
                <div class="flex flex-wrap items-center justify-center gap-1">
                    <?php if ($page > 1): ?>
                        <a href="<?= BASE_URL ?>/committee/cases?<?= htmlspecialchars(http_build_query(array_merge($paginationQuery, ['page' => $page - 1])), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex h-9 items-center justify-center rounded-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                            Previous
                        </a>
                    <?php endif; ?>

                    <?php
                        $rangeStart = max(1, $page - 2);
                        $rangeEnd = min($totalPages, $page + 2);
                        for ($p = $rangeStart; $p <= $rangeEnd; $p++):
                    ?>
                        <a href="<?= BASE_URL ?>/committee/cases?<?= htmlspecialchars(http_build_query(array_merge($paginationQuery, ['page' => $p])), ENT_QUOTES, 'UTF-8') ?>"
                           <?= $p === $page ? 'aria-current="page"' : '' ?>
                           class="flex h-9 min-w-9 items-center justify-center rounded-lg border px-2 text-sm font-medium transition <?= $p === $page ? 'border-primary bg-primary text-white' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50' ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= BASE_URL ?>/committee/cases?<?= htmlspecialchars(http_build_query(array_merge($paginationQuery, ['page' => $page + 1])), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex h-9 items-center justify-center rounded-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                            Next
                        </a>
                    <?php endif; ?>
                </div>
            </nav>

    </section>

</div>

<!-- No modal JavaScript needed: "Proceed to Cases" now navigates to the
     Cases page only. Case details and processing are entered via the
     View Details link → committee/cases/show?id=… -->

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
