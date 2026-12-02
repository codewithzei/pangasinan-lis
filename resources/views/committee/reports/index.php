<?php
/**
 * Committee — Committee Reports List
 *
 * Variables supplied by CommitteeReportsController::index():
 *   $reports                   array   Paginated report rows
 *   $total                     int     Total matching reports
 *   $page                      int     Current page
 *   $totalPages                int     Total pages
 *   $search                    string  Active search string
 *   $type                      string  Active type filter
 *   $status                    string  Active status filter
 *   $dateFrom                  string  Active date-from filter
 *   $dateTo                    string  Active date-to filter
 *   $success                   string|null
 *   $error                     string|null
 */

$reports                  = $reports                  ?? [];
$total                    = $total                    ?? 0;
$page                     = $page                     ?? 1;
$totalPages               = $totalPages               ?? 1;
$search                   = $search                   ?? '';
$type                     = $type                     ?? '';
$status                   = $status                   ?? '';
$dateFrom                 = $dateFrom                 ?? '';
$dateTo                   = $dateTo                   ?? '';
$reportTypeCounts         = $reportTypeCounts         ?? ['COMMITTEE_REPORT' => 0, 'JOINT_COMMITTEE_REPORT' => 0];
$activeFilterCount        = (int) ($search !== '') + (int) ($type !== '') + (int) ($status !== '')
    + (int) ($dateFrom !== '') + (int) ($dateTo !== '');
$paginationQuery = [];
if ($search !== '') $paginationQuery['search'] = $search;
if ($type !== '') $paginationQuery['type'] = $type;
if ($status !== '') $paginationQuery['status'] = $status;
if ($dateFrom !== '') $paginationQuery['date_from'] = $dateFrom;
if ($dateTo !== '') $paginationQuery['date_to'] = $dateTo;

$headerTitle = $headerTitle ?? 'Reports';
ob_start();
?>

<div class="space-y-6">

    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-6 px-6 py-7 sm:px-8 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-3xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100">Committee · Reports</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Committee Reports</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100">
                    Shared reports stay together as their documents and files move to Plenary individually.
                </p>
            </div>
            <div class="flex items-center gap-3 border-t border-white/15 pt-4 lg:border-l lg:border-t-0 lg:pl-6 lg:pt-0">
                <span class="h-2.5 w-2.5 rounded-full bg-blue-200 ring-4 ring-blue-200/20"></span>
                <div>
                    <p class="text-xs font-medium text-white">Committee report records</p>
                    <p class="mt-0.5 text-xs text-blue-100/80"><?= htmlspecialchars(date('l, F j, Y')) ?></p>
                </div>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <nav class="flex items-center gap-2 text-sm text-gray-500" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/committee/hearing" class="transition hover:text-primary">Committee</a>
        <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
        <span class="font-medium text-gray-700">Committee Reports</span>
    </nav>

    <section aria-labelledby="reports-glance-title">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-primary">At a glance</p>
                <h2 id="reports-glance-title" class="mt-1 text-xl font-semibold text-gray-900">Report activity</h2>
            </div>
            <p class="text-xs text-gray-500">A quick summary of the current list</p>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <span class="absolute inset-x-0 top-0 h-1 bg-blue-500"></span>
                <p class="text-sm text-gray-500">Total Reports</p>
                <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format($total) ?></p>
                <p class="mt-3 text-[11px] text-gray-400">Reports matching your current filters</p>
            </article>
            <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <span class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></span>
                <p class="text-sm text-gray-500">Committee Reports</p>
                <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format((int) ($reportTypeCounts['COMMITTEE_REPORT'] ?? 0)) ?></p>
                <p class="mt-3 text-[11px] text-gray-400">Matching reports created by a committee</p>
            </article>
            <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <span class="absolute inset-x-0 top-0 h-1 bg-violet-500"></span>
                <p class="text-sm text-gray-500">Joint Committee Reports</p>
                <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format((int) ($reportTypeCounts['JOINT_COMMITTEE_REPORT'] ?? 0)) ?></p>
                <p class="mt-3 text-[11px] text-gray-400">Matching reports shared by committees</p>
            </article>
        </div>
    </section>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="reports-list-title">
        <div class="flex min-w-0 flex-col gap-4 border-b border-gray-100 px-5 py-5 sm:px-6 2xl:flex-row 2xl:items-center 2xl:justify-between">
            <div>
                <h2 id="reports-list-title" class="text-base font-semibold text-gray-900">Committee Reports List</h2>
                <p class="mt-1 text-xs text-gray-500">
                    <?= number_format($total) ?> record<?= $total !== 1 ? 's' : '' ?> found
                </p>
            </div>

            <form method="GET" action="<?= BASE_URL ?>/committee/reports"
                  class="hidden w-full min-w-0 items-center justify-end gap-2 2xl:flex 2xl:flex-1">
                <div class="relative w-full min-w-0 max-w-xs flex-1">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search reports..."
                           class="block w-full rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <select name="type" aria-label="Filter by report type"
                        class="w-40 min-w-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">All Types</option>
                    <option value="COMMITTEE_REPORT" <?= $type === 'COMMITTEE_REPORT' ? 'selected' : '' ?>>Committee Report</option>
                    <option value="JOINT_COMMITTEE_REPORT" <?= $type === 'JOINT_COMMITTEE_REPORT' ? 'selected' : '' ?>>Joint Committee</option>
                </select>
                <select name="status" aria-label="Filter by report status"
                        class="w-48 min-w-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">All Statuses</option>
                    <option value="Committee Report Created" <?= $status === 'Committee Report Created' ? 'selected' : '' ?>>Committee Report Created</option>
                    <option value="Partially Returned" <?= $status === 'Partially Returned' ? 'selected' : '' ?>>Partially Returned</option>
                    <option value="Returned to Plenary" <?= $status === 'Returned to Plenary' ? 'selected' : '' ?>>Returned to Plenary</option>
                </select>
                <input type="date" name="date_from" aria-label="Created from" value="<?= htmlspecialchars($dateFrom) ?>"
                       class="w-36 min-w-0 rounded-lg border border-gray-200 bg-white px-2 py-2.5 text-sm text-gray-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                <input type="date" name="date_to" aria-label="Created to" value="<?= htmlspecialchars($dateTo) ?>"
                       class="w-36 min-w-0 rounded-lg border border-gray-200 bg-white px-2 py-2.5 text-sm text-gray-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                <button type="submit"
                        class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                    Filter
                </button>
                <?php if ($activeFilterCount > 0): ?>
                    <a href="<?= BASE_URL ?>/committee/reports"
                       class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                        Clear
                    </a>
                <?php endif; ?>
            </form>

            <div class="flex min-w-0 flex-col gap-2 2xl:hidden">
                <div class="flex min-w-0 items-center gap-2">
                    <form method="GET" action="<?= BASE_URL ?>/committee/reports" class="relative min-w-0 flex-1">
                        <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">
                        <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
                        <input type="hidden" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
                        <input type="hidden" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                               placeholder="Search reports..."
                               class="block w-full min-w-0 rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </form>
                    <button type="button" data-inbox-filter-target="#committee-report-filter-sheet"
                            aria-label="Open report filters" aria-haspopup="dialog"
                            class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition hover:border-primary hover:bg-blue-50 hover:text-primary">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M6 12h12m-9 8h6"/>
                        </svg>
                        <?php if ($activeFilterCount > 0): ?>
                            <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary"></span>
                        <?php endif; ?>
                    </button>
                </div>
                <?php if ($activeFilterCount > 0): ?>
                    <a href="<?= BASE_URL ?>/committee/reports" class="self-start text-xs font-medium text-primary hover:underline">Clear all filters</a>
                <?php endif; ?>
            </div>
        </div>

        <div id="committee-report-filter-sheet" class="fixed inset-0 z-50 hidden 2xl:hidden">
            <button type="button" class="inbox-filter-backdrop absolute inset-0 bg-gray-950/40" aria-label="Close report filters"></button>
            <form method="GET" action="<?= BASE_URL ?>/committee/reports"
                  class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-2xl bg-white p-5 pb-8 shadow-2xl sm:p-6">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">Filters</h3>
                    <button type="button" class="inbox-filter-close text-sm text-gray-500">Close</button>
                </div>
                <div class="space-y-4">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-medium text-gray-600">Report type</span>
                        <select name="type" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            <option value="">All Types</option>
                            <option value="COMMITTEE_REPORT" <?= $type === 'COMMITTEE_REPORT' ? 'selected' : '' ?>>Committee Report</option>
                            <option value="JOINT_COMMITTEE_REPORT" <?= $type === 'JOINT_COMMITTEE_REPORT' ? 'selected' : '' ?>>Joint Committee Report</option>
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-medium text-gray-600">Status</span>
                        <select name="status" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            <option value="">All Statuses</option>
                            <option value="Committee Report Created" <?= $status === 'Committee Report Created' ? 'selected' : '' ?>>Committee Report Created</option>
                            <option value="Partially Returned" <?= $status === 'Partially Returned' ? 'selected' : '' ?>>Partially Returned</option>
                            <option value="Returned to Plenary" <?= $status === 'Returned to Plenary' ? 'selected' : '' ?>>Returned to Plenary</option>
                        </select>
                    </label>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-medium text-gray-600">Created from</span>
                            <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>"
                                   class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-medium text-gray-600">Created to</span>
                            <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>"
                                   class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        </label>
                    </div>
                </div>
                <div class="mt-6 flex gap-3 border-t border-gray-100 pt-4">
                    <?php if ($activeFilterCount > 0): ?>
                        <a href="<?= BASE_URL ?>/committee/reports"
                           class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg border border-gray-200 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                            Clear filters
                        </a>
                    <?php endif; ?>
                    <button type="submit"
                            class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg bg-primary px-4 text-sm font-semibold text-white transition hover:bg-primary/90">
                        Apply Filter
                    </button>
                </div>
            </form>
        </div>

        <?php require __DIR__ . '/../../partials/inbox-mobile-filter-script.php'; ?>

        <div class="hidden overflow-x-auto 2xl:block">
            <table class="w-full min-w-[920px] text-left text-sm">
                <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-3 py-3 font-bold">Report</th>
                        <th class="px-3 py-3 font-bold">Tracking No.</th>
                        <th class="px-3 py-3 font-bold">Created</th>
                        <th class="px-3 py-3 font-bold">Status</th>
                        <th class="px-3 py-3 text-right font-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($reports)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <p class="text-sm font-medium text-gray-700">No committee reports found.</p>
                                <p class="mt-1 text-xs text-gray-500">Try adjusting your search or filters.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reports as $rpt): ?>
                            <?php
                            $isJoint = ($rpt['report_type'] ?? '') === 'JOINT_COMMITTEE_REPORT';
                            $reportIdVal = (int) ($rpt['report_id'] ?? 0);
                            $hasPendingDocuments = (int) ($rpt['pending_document_count'] ?? 0) > 0;
                            $statusName = trim((string) ($rpt['status'] ?? ''));
                            $statusKey = strtolower($statusName);
                            if (str_contains($statusKey, 'partial')) {
                                $statusClass = 'bg-amber-50 text-amber-700';
                                $dotClass = 'bg-amber-500';
                            } elseif (str_contains($statusKey, 'returned')) {
                                $statusClass = 'bg-violet-50 text-violet-700';
                                $dotClass = 'bg-violet-500';
                            } else {
                                $statusClass = 'bg-emerald-50 text-emerald-700';
                                $dotClass = 'bg-emerald-500';
                            }
                            ?>
                            <tr class="border-b border-gray-100 transition last:border-b-0 hover:bg-blue-50/30">
                                <td class="px-5 py-5">
                                    <p class="flex items-center gap-2 text-sm font-bold text-gray-900">
                                        <?= htmlspecialchars($rpt['report_number'] ?? '—') ?>
                                        <?php if ($hasPendingDocuments): ?>
                                            <span class="relative inline-flex h-2.5 w-2.5 shrink-0" title="Has documents not yet returned to Plenary" role="img" aria-label="Has documents not yet returned to Plenary">
                                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-yellow-400 opacity-75"></span>
                                                <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-yellow-500 shadow-[0_0_8px_2px_rgba(234,179,8,0.65)]"></span>
                                            </span>
                                        <?php endif; ?>
                                    </p>
                                    <span class="mt-1.5 inline-flex rounded-full px-2.5 py-1 text-xs font-medium <?= $isJoint ? 'bg-violet-50 text-violet-700' : 'bg-blue-50 text-blue-700' ?>">
                                        <?= $isJoint ? 'Joint' : 'Committee' ?>
                                    </span>
                                </td>
                                <td class="max-w-[180px] px-5 py-5 text-sm font-semibold text-gray-900"><?= htmlspecialchars($rpt['tracking_number'] ?? '—') ?></td>
                                <td class="px-5 py-5">
                                    <span class="block text-xs text-gray-400">
                                        <?= !empty($rpt['created_at']) ? htmlspecialchars(date('M j, Y', strtotime($rpt['created_at']))) : '—' ?>
                                    </span>
                                    <span class="mt-1 block max-w-[220px] truncate text-sm font-medium text-gray-700"><?= htmlspecialchars($rpt['created_by_name'] ?? $rpt['created_by_username'] ?? '—') ?></span>
                                </td>
                                <td class="px-5 py-5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold <?= $statusClass ?>">
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full <?= $dotClass ?>"></span>
                                        <?= htmlspecialchars($statusName ?: '—') ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-5 text-right">
                                    <a href="<?= BASE_URL ?>/committee/reports/show?id=<?= $reportIdVal ?>"
                                       class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary">
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        View Report
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="divide-y divide-gray-100 2xl:hidden">
            <?php if (empty($reports)): ?>
                <div class="px-5 py-12 text-center">
                    <p class="text-sm font-medium text-gray-700">No committee reports found.</p>
                    <p class="mt-1 text-xs text-gray-500">Try adjusting your search or filters.</p>
                </div>
            <?php else: ?>
                <?php foreach ($reports as $rpt): ?>
                    <?php
                    $isJoint = ($rpt['report_type'] ?? '') === 'JOINT_COMMITTEE_REPORT';
                    $reportIdVal = (int) ($rpt['report_id'] ?? 0);
                    $hasPendingDocuments = (int) ($rpt['pending_document_count'] ?? 0) > 0;
                    $statusName = trim((string) ($rpt['status'] ?? ''));
                    $statusKey = strtolower($statusName);
                    if (str_contains($statusKey, 'partial')) {
                        $statusClass = 'bg-amber-50 text-amber-700';
                        $dotClass = 'bg-amber-500';
                    } elseif (str_contains($statusKey, 'returned')) {
                        $statusClass = 'bg-violet-50 text-violet-700';
                        $dotClass = 'bg-violet-500';
                    } else {
                        $statusClass = 'bg-emerald-50 text-emerald-700';
                        $dotClass = 'bg-emerald-500';
                    }
                    ?>
                    <article class="px-5 py-6 sm:px-6">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-4">
                            <div class="min-w-0">
                                <p class="flex items-center gap-2 break-words text-sm font-bold text-gray-900">
                                    <?= htmlspecialchars($rpt['report_number'] ?? '—') ?>
                                    <?php if ($hasPendingDocuments): ?>
                                        <span class="relative inline-flex h-2.5 w-2.5 shrink-0" title="Has documents not yet returned to Plenary" role="img" aria-label="Has documents not yet returned to Plenary">
                                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-yellow-400 opacity-75"></span>
                                            <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-yellow-500 shadow-[0_0_8px_2px_rgba(234,179,8,0.65)]"></span>
                                        </span>
                                    <?php endif; ?>
                                </p>
                                <span class="mt-1.5 inline-flex rounded-full px-2.5 py-1 text-xs font-medium <?= $isJoint ? 'bg-violet-50 text-violet-700' : 'bg-blue-50 text-blue-700' ?>">
                                    <?= $isJoint ? 'Joint Committee Report' : 'Committee Report' ?>
                                </span>
                            </div>
                            <span class="inline-flex max-w-full items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold <?= $statusClass ?>">
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full <?= $dotClass ?>"></span>
                                <?= htmlspecialchars($statusName ?: '—') ?>
                            </span>
                        </div>

                        <dl class="mt-4 grid grid-cols-1 gap-x-5 gap-y-4 sm:grid-cols-2">
                            <div class="border-b border-gray-100 pb-3 sm:border-b-0 sm:pb-0">
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Tracking number</dt>
                                <dd class="mt-1 break-words text-sm font-semibold text-gray-900"><?= htmlspecialchars($rpt['tracking_number'] ?? '—') ?></dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Created</dt>
                                <dd class="mt-1 text-xs text-gray-400"><?= !empty($rpt['created_at']) ? htmlspecialchars(date('M j, Y', strtotime($rpt['created_at']))) : '—' ?></dd>
                                <dd class="mt-1 break-words text-sm font-medium text-gray-700"><?= htmlspecialchars($rpt['created_by_name'] ?? $rpt['created_by_username'] ?? '—') ?></dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex justify-end border-t border-gray-100 pt-3">
                            <a href="<?= BASE_URL ?>/committee/reports/show?id=<?= $reportIdVal ?>"
                               class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                View Report
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <nav class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:px-6"
             aria-label="Committee report pagination">
            <p class="text-xs text-gray-500">
                Showing page <span class="font-medium text-gray-700"><?= $page ?></span> of
                <span class="font-medium text-gray-700"><?= $totalPages ?></span>
                <span class="hidden sm:inline">(<?= number_format($total) ?> total records)</span>
            </p>
            <div class="flex flex-wrap items-center justify-center gap-1">
                <?php if ($page > 1): ?>
                    <a href="<?= BASE_URL ?>/committee/reports?<?= htmlspecialchars(http_build_query(array_merge($paginationQuery, ['page' => $page - 1])), ENT_QUOTES, 'UTF-8') ?>"
                       class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                        Previous
                    </a>
                <?php endif; ?>
                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                for ($i = $startPage; $i <= $endPage; $i++):
                ?>
                    <a href="<?= BASE_URL ?>/committee/reports?<?= htmlspecialchars(http_build_query(array_merge($paginationQuery, ['page' => $i])), ENT_QUOTES, 'UTF-8') ?>"
                       <?= $i === $page ? 'aria-current="page"' : '' ?>
                       class="rounded-lg border px-3 py-1.5 text-sm font-medium transition <?= $i === $page ? 'border-primary bg-primary text-white' : 'border-gray-200 text-gray-700 hover:bg-gray-50' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= BASE_URL ?>/committee/reports?<?= htmlspecialchars(http_build_query(array_merge($paginationQuery, ['page' => $page + 1])), ENT_QUOTES, 'UTF-8') ?>"
                       class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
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
?>
