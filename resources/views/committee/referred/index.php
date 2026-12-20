<?php
/**
 * Committee — Referred Documents (all tabs)
 *
 * Variables supplied by CommitteeReferredController::index():
 *   $documents           array         Rows for the active tab
 *   $tab                 string        'referred'|'for_opinion'|'ready_for_agenda'|'withdrawn'
 *   $page                int
 *   $totalPages          int
 *   $total               int
 *   $search              string
 *   $filterDocType       int           0 = no filter
 *   $documentTypes       array         [{id, name}, …] for the type dropdown
 *   $referredCount       int
 *   $forOpinionCount     int
 *   $readyForAgendaCount int
 *   $withdrawnCount      int
 *   $success             string|null
 *   $error               string|null
 *   $errors              array
 */

$documents           = $documents           ?? [];
$tab                 = $tab                 ?? 'referred';
$page                = $page                ?? 1;
$totalPages          = $totalPages          ?? 1;
$total               = $total               ?? 0;
$search              = $search              ?? '';
$filterDocType       = (int) ($filterDocType ?? 0);
$documentTypes       = $documentTypes       ?? [];
$referredCount       = $referredCount       ?? 0;
$forOpinionCount     = $forOpinionCount     ?? 0;
$readyForAgendaCount = $readyForAgendaCount ?? 0;
$withdrawnCount      = $withdrawnCount      ?? 0;

$headerTitle = $headerTitle ?? 'Referred Documents';
ob_start();

// ─────────────────────────────────────────────────────────────────────────────
// Helper: build a query string preserving tab / search / doc_type / page,
// merging any $overrides on top.  Strips blank / zero values.
// ─────────────────────────────────────────────────────────────────────────────
function referredQueryWith(array $overrides): string
{
    $base = [
        'tab'      => $_GET['tab']      ?? 'referred',
        'search'   => $_GET['search']   ?? '',
        'doc_type' => $_GET['doc_type'] ?? '',
        'page'     => $_GET['page']     ?? 1,
    ];
    $merged = array_merge($base, $overrides);
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== '0');
    return http_build_query($merged);
}

function referredDocumentViewUrl(int $documentId): string
{
    $params = [
        'id' => $documentId,
        'tab' => $_GET['tab'] ?? 'referred',
        'search' => $_GET['search'] ?? '',
        'doc_type' => $_GET['doc_type'] ?? '',
        'page' => $_GET['page'] ?? 1,
    ];
    $params = array_filter($params, fn($value) => $value !== '' && $value !== null && $value !== 0 && $value !== '0');
    return BASE_URL . '/committee/referred/show?' . http_build_query($params);
}

$tabs = [
    'referred'         => ['label' => 'Referred',          'badge' => $referredCount],
    'for_opinion'      => ['label' => 'For Opinion',        'badge' => $forOpinionCount],
    'ready_for_agenda' => ['label' => 'Ready for Agenda',   'badge' => $readyForAgendaCount],
    'withdrawn'        => ['label' => 'Withdrawn',          'badge' => $withdrawnCount],
];

// Document-type filter is supported by all workflow tabs.
$tabsWithDocTypeFilter = array_keys($tabs);

$hasFilter = $search !== '' || $filterDocType > 0;
?>

<div class="space-y-6">

    <style>
        @media (min-width: 1536px) {
            .referred-table {
                table-layout: fixed;
            }

            .referred-table.referred-documents-table th:nth-child(1),
            .referred-table.referred-documents-table td:nth-child(1) { width: 17%; }

            .referred-table.referred-documents-table th:nth-child(2),
            .referred-table.referred-documents-table td:nth-child(2) { width: 28%; }

            .referred-table.referred-documents-table th:nth-child(3),
            .referred-table.referred-documents-table td:nth-child(3) { width: 12%; }

            .referred-table.referred-documents-table th:nth-child(4),
            .referred-table.referred-documents-table td:nth-child(4) { width: 17%; }

            .referred-table.referred-documents-table th:nth-child(5),
            .referred-table.referred-documents-table td:nth-child(5) { width: 12%; }

            .referred-table.referred-documents-table th:nth-child(6),
            .referred-table.referred-documents-table td:nth-child(6) { width: 14%; }

            .referred-table.ready-agenda-table th:nth-child(1),
            .referred-table.ready-agenda-table td:nth-child(1) { width: 18%; }

            .referred-table.ready-agenda-table th:nth-child(2),
            .referred-table.ready-agenda-table td:nth-child(2) { width: 30%; }

            .referred-table.ready-agenda-table th:nth-child(3),
            .referred-table.ready-agenda-table td:nth-child(3) { width: 20%; }

            .referred-table.ready-agenda-table th:nth-child(4),
            .referred-table.ready-agenda-table td:nth-child(4) { width: 14%; }

            .referred-table.ready-agenda-table th:nth-child(5),
            .referred-table.ready-agenda-table td:nth-child(5) { width: 18%; }

            .referred-table th:nth-child(1),
            .referred-table td:nth-child(1) { width: 18%; }

            .referred-table th:nth-child(2),
            .referred-table td:nth-child(2) { width: 24%; }

            .referred-table th:nth-child(3),
            .referred-table td:nth-child(3) { width: 12%; }

            .referred-table th:nth-child(4),
            .referred-table td:nth-child(4) { width: 24%; }

            .referred-table th:nth-child(5),
            .referred-table td:nth-child(5) { width: 12%; }

            .referred-table th:nth-child(6),
            .referred-table td:nth-child(6) { width: 10%; }

            .for-opinion-table th:nth-child(1),
            .for-opinion-table td:nth-child(1) { width: 15%; }

            .for-opinion-table th:nth-child(2),
            .for-opinion-table td:nth-child(2) { width: 24%; }

            .for-opinion-table th:nth-child(3),
            .for-opinion-table td:nth-child(3) { width: 12%; }

            .for-opinion-table th:nth-child(4),
            .for-opinion-table td:nth-child(4) { width: 35%; }

            .for-opinion-table th:nth-child(5),
            .for-opinion-table td:nth-child(5) { width: 14%; }

            .for-opinion-table th:nth-child(2),
            .for-opinion-table td:nth-child(2),
            .for-opinion-table th:nth-child(3),
            .for-opinion-table td:nth-child(3) {
                padding-left: 1rem;
                padding-right: 1rem;
                text-align: left;
            }
        }

        @media (min-width: 1280px) and (max-width: 1535px) {
            .referred-table,
            .referred-table tbody {
                display: block;
                width: 100%;
            }

            .referred-table thead { display: none; }
            .referred-table tbody { padding: 1rem; }

            .referred-table tbody tr[data-empty-row] { display: block; }

            .referred-table tbody tr:not([data-empty-row]) {
                display: block;
                margin-bottom: 0.75rem;
                padding: 0.5rem 1rem;
                border: 1px solid #e5e7eb;
                border-radius: 0.75rem;
                background: #fff;
            }

            .referred-table tbody tr:not([data-empty-row]):last-child { margin-bottom: 0; }

            .referred-table td {
                display: grid;
                grid-template-columns: minmax(9rem, 28%) minmax(0, 1fr);
                align-items: start;
                gap: 0.75rem;
                padding: 0.75rem 0;
                border-bottom: 1px solid #f3f4f6;
                text-align: left;
            }

            .referred-table td::before {
                content: attr(data-label);
                color: #9ca3af;
                font-size: 0.65rem;
                font-weight: 600;
                letter-spacing: 0.06em;
                line-height: 1rem;
                text-transform: uppercase;
            }

            .referred-table td > span.inline-flex {
                justify-self: start;
                width: fit-content;
                max-width: 100%;
            }

            .referred-table td:last-child { border-bottom: 0; }
            .referred-table td[data-label=""]::before { display: none; }
            .referred-table td[data-label=""] { display: block; text-align: center; }
            .referred-table td[data-label="Action"] .flex { justify-content: flex-start; }
        }

        @media (max-width: 1279px) {
            .referred-table,
            .referred-table tbody {
                display: block;
                width: 100%;
            }

            .referred-table thead {
                display: none;
            }

            .referred-table tbody {
                padding: 1rem;
            }

            .referred-table tbody tr[data-empty-row] {
                display: block;
            }

            .referred-table tbody tr:not([data-empty-row]) {
                display: block;
                margin-bottom: 0.75rem;
                padding: 0.5rem 1rem;
                border: 1px solid #e5e7eb;
                border-radius: 0.75rem;
                background: #fff;
            }

            .referred-table tbody tr:not([data-empty-row]):last-child {
                margin-bottom: 0;
            }

            .referred-table td {
                display: grid;
                grid-template-columns: minmax(7rem, 34%) minmax(0, 1fr);
                align-items: start;
                gap: 0.75rem;
                padding: 0.75rem 0;
                border-bottom: 1px solid #f3f4f6;
                text-align: left;
            }

            .referred-table td > span.inline-flex {
                justify-self: start;
                width: fit-content;
                max-width: 100%;
            }

            .referred-table td::before {
                content: attr(data-label);
                color: #9ca3af;
                font-size: 0.65rem;
                font-weight: 600;
                letter-spacing: 0.06em;
                line-height: 1rem;
                text-transform: uppercase;
            }

            .referred-table td:last-child {
                border-bottom: 0;
            }

            .referred-table td[data-label=""]::before {
                display: none;
            }

            .referred-table td[data-label=""] {
                display: block;
                text-align: center;
            }

            .referred-table td[data-label="Action"] {
                text-align: left;
            }

            .referred-table td[data-label="Action"] .flex {
                justify-content: flex-start;
            }
        }
    </style>

    <!-- ── Page header ──────────────────────────────────────────────────────── -->
    <section class="overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative flex flex-col gap-6 px-6 py-7 sm:px-8 lg:flex-row lg:items-end lg:justify-between">
            <div class="relative z-10 max-w-3xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100">Committee · Legislative Workflow</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Referred Documents</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100">
                    Documents endorsed by Committee as Referred, and their subsequent workflow status.
                </p>
            </div>
            <div class="relative z-10 flex items-center gap-3 border-t border-white/15 pt-4 lg:border-l lg:border-t-0 lg:pl-6 lg:pt-0">
                <span class="h-2.5 w-2.5 rounded-full bg-blue-200 ring-4 ring-blue-200/20"></span>
                <div>
                    <p class="text-xs font-medium text-white">Committee workflow</p>
                    <p class="mt-0.5 text-xs text-blue-100/80"><?= htmlspecialchars(date('l, F j, Y')) ?></p>
                </div>
            </div>
            <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
            <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
        </div>
    </section>

    <!-- ── At a glance ──────────────────────────────────────────────────────── -->
    <section>
        <div class="mb-4">
            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-primary">At a glance</p>
            <h2 class="mt-1 text-xl font-semibold text-gray-900">Referred workflow</h2>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <?php foreach ([
                ['Referred', $referredCount, 'Active Committee referrals', 'bg-blue-500'],
                ['For Opinion', $forOpinionCount, 'Awaiting office opinions', 'bg-amber-500'],
                ['Ready for Agenda', $readyForAgendaCount, 'Resolved for scheduling', 'bg-emerald-500'],
                ['Withdrawn', $withdrawnCount, 'Withdrawn from workflow', 'bg-gray-400'],
            ] as [$label, $count, $description, $accent]): ?>
                <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <span class="absolute inset-x-0 top-0 h-1 <?= $accent ?>"></span>
                    <p class="text-sm text-gray-500"><?= htmlspecialchars($label) ?></p>
                    <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format((int) $count) ?></p>
                    <p class="mt-3 text-[11px] text-gray-400"><?= htmlspecialchars($description) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── Tab navigation ───────────────────────────────────────────────────── -->
    <div class="border-b border-gray-200">
        <nav class="-mb-px flex gap-1 overflow-x-auto" aria-label="Referred document tabs">
            <?php foreach ($tabs as $tabKey => $tabCfg): ?>
                <?php
                $isActive    = $tabKey === $tab;
                $tabUrl      = BASE_URL . '/committee/referred?' . referredQueryWith(['tab' => $tabKey, 'page' => 1]);
                $activeClass = $isActive
                    ? 'border-primary text-primary font-semibold'
                    : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 font-medium';
                ?>
                <a href="<?= htmlspecialchars($tabUrl) ?>"
                   class="<?= $activeClass ?> whitespace-nowrap border-b-2 px-3 py-3 text-sm transition"
                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                    <?= htmlspecialchars($tabCfg['label']) ?>
                    <?php if ($tabCfg['badge'] > 0): ?>
                        <span class="ml-1.5 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold
                                     <?= $isActive ? 'bg-primary text-white' : 'bg-gray-100 text-gray-600' ?>">
                            <?= (int) $tabCfg['badge'] ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════════════
         TAB: REFERRED
         ═══════════════════════════════════════════════════════════════════════ -->
    <?php if ($tab === 'referred'): ?>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <!-- Toolbar -->
        <div class="flex flex-col gap-4 border-b border-gray-100 px-5 py-5 md:px-6 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h2 class="font-semibold text-gray-900">Referred Documents</h2>
                <p class="mt-1 text-xs text-gray-500">
                    <?= number_format($total) ?> record<?= $total !== 1 ? 's' : '' ?> found
                </p>
            </div>
            <form method="GET" action="<?= BASE_URL ?>/committee/referred"
                  class="flex w-full min-w-0 items-center gap-2 xl:w-auto xl:flex-1 xl:justify-end">
                <input type="hidden" name="tab" value="referred">
                <div class="relative min-w-0 flex-1 xl:max-w-80">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search tracking # or subject…"
                           aria-label="Search referred documents"
                           class="block w-full min-w-0 rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm
                                  text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none
                                  focus:ring-2 focus:ring-primary/20">
                </div>
                <?php if (!empty($documentTypes)): ?>
                    <select name="doc_type" aria-label="Filter by document type"
                            class="hidden w-44 min-w-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-800
                                   focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 xl:block">
                        <option value="">All Types</option>
                        <?php foreach ($documentTypes as $dt): ?>
                            <option value="<?= (int) $dt['id'] ?>"
                                    <?= $filterDocType === (int) $dt['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dt['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <button type="submit"
                        class="hidden shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700
                               transition hover:bg-gray-50 xl:inline-flex xl:items-center xl:justify-center">
                    Filter
                </button>
                <?php if (!empty($documentTypes)): ?>
                    <button type="button" data-referred-filter-open
                            class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200
                                   bg-white text-gray-600 transition hover:bg-gray-50 xl:hidden"
                            aria-label="Open filters">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 4h18M6 12h12m-9 8h6"/>
                        </svg>
                        <?php if ($filterDocType > 0): ?>
                            <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary"></span>
                        <?php endif; ?>
                    </button>
                <?php endif; ?>
                <?php if ($hasFilter): ?>
                    <a href="<?= BASE_URL ?>/committee/referred?tab=referred"
                       class="hidden shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium
                              text-gray-700 hover:bg-gray-50 transition text-center xl:inline-flex">
                        Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Desktop table / mobile cards -->
        <div class="hidden overflow-x-auto 2xl:block">
            <table class="referred-table referred-documents-table w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3 font-bold">Tracking #</th>
                        <th class="px-4 py-3 text-left font-bold">Subject Matter / Document Type</th>
                        <th class="px-6 py-3 font-bold">Date Referred</th>
                        <th class="px-6 py-3 font-bold">Referred By</th>
                        <th class="px-4 py-3 text-left font-bold">Status</th>
                        <th class="px-6 py-3 text-right font-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($documents)): ?>
                        <tr data-empty-row>
                            <td data-label="" colspan="6" class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-gray-700">No referred documents found.</p>
                                <p class="mt-1 text-xs text-gray-500">
                                    <?= $hasFilter
                                        ? 'Try adjusting your search or clearing the filters.'
                                        : 'Documents endorsed as Referred from the Committee inbox will appear here.' ?>
                                </p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                            <?php
                            $dtColor = htmlspecialchars($doc['document_type_badge_color'] ?? '#2563EB');
                            $stColor = htmlspecialchars($doc['status_badge_color']        ?? '#6B7280');
                            $referredByUsername = trim((string) ($doc['referred_by_username'] ?? ''));
                            $referredByName = trim((string) ($doc['referred_by_name'] ?? ''));
                            $referredByDisplay = $referredByUsername !== ''
                                ? $referredByUsername
                                : ($referredByName !== '' ? $referredByName : '—');
                            ?>
                            <tr class="transition hover:bg-gray-50/50">

                                <!-- Tracking # + cycle -->
                                <td data-label="Tracking #" class="px-6 py-4">
                                    <div class="font-medium text-gray-900">
                                        <?= htmlspecialchars($doc['tracking_number']) ?>
                                    </div>
                                    <?php if (!empty($doc['proposed_number'])): ?>
                                        <div class="mt-1 text-xs text-gray-500">
                                            Proposed: <span class="font-medium text-gray-700"><?= htmlspecialchars($doc['proposed_number']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($doc['cycle_number'])): ?>
                                        <div class="mt-0.5">
                                            <span class="inline-flex items-center rounded-lg bg-gray-50 border border-gray-200
                                                         px-2 py-0.5 text-xs font-medium text-gray-600">
                                                Cycle #<?= (int) $doc['cycle_number'] ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Subject matter -->
                                <td data-label="Subject Matter / Document Type" class="px-4 py-4">
                                    <div class="text-sm text-gray-900 whitespace-normal break-words">
                                        <?= htmlspecialchars($doc['subject_matter'] ?? '—') ?>
                                    </div>
                                    <?php if (!empty($doc['document_type_name'])): ?>
                                        <span class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                              style="background-color:<?= $dtColor ?>1a; color:<?= $dtColor ?>;">
                                            <?= htmlspecialchars($doc['document_type_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Date referred -->
                                <td data-label="Date Referred" class="px-6 py-4">
                                    <?php if (!empty($doc['endorsed_at'])): ?>
                                        <div class="text-sm text-gray-900">
                                            <?= htmlspecialchars(date('M j, Y', strtotime($doc['endorsed_at']))) ?>
                                        </div>
                                        <div class="mt-0.5 text-xs text-gray-500">
                                            <?= htmlspecialchars(date('g:i A', strtotime($doc['endorsed_at']))) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Referred by -->
                                <td data-label="Referred By" class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-800">
                                        <?= htmlspecialchars($referredByDisplay) ?>
                                    </div>
                                    <?php if ($referredByUsername !== '' && $referredByName !== '' && $referredByName !== $referredByUsername): ?>
                                        <div class="text-xs text-gray-400">
                                            <?= htmlspecialchars($referredByName) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Status -->
                                <td data-label="Status" class="px-4 py-4">
                                    <?php if (!empty($doc['status'])): ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1
                                                     text-xs font-semibold"
                                              style="background-color:<?= $stColor ?>1a; color:<?= $stColor ?>;">
                                            <span class="h-1.5 w-1.5 rounded-full" style="background-color:<?= $stColor ?>;"></span>
                                            <?= htmlspecialchars($doc['status']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Action -->
                                <td data-label="Action" class="px-6 py-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="<?= htmlspecialchars(referredDocumentViewUrl((int) $doc['document_id']), ENT_QUOTES, 'UTF-8') ?>"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200
                                                  bg-white px-3 py-1.5 text-xs font-semibold text-gray-700
                                                  hover:bg-gray-50 transition">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            View Details
                                        </a>
                                        <a href="<?= BASE_URL ?>/committee/referred/endorse?id=<?= (int) $doc['document_id'] ?>"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200
                                                  bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700
                                                  hover:bg-indigo-100 transition">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806
                                                         3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806
                                                         3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946
                                                         3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946
                                                         3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806
                                                         3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806
                                                         3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946
                                                         3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946
                                                         3.42 3.42 0 013.138-3.138z"/>
                                            </svg>
                                            Endorse
                                        </a>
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
                    <p class="text-sm font-medium text-gray-700">No referred documents found.</p>
                    <p class="mt-1 text-xs text-gray-500">Documents endorsed as Referred from the Committee inbox will appear here.</p>
                </div>
            <?php else: ?>
                <?php foreach ($documents as $doc): ?>
                    <?php
                    $dtColor = htmlspecialchars($doc['document_type_badge_color'] ?? '#2563EB');
                    $stColor = htmlspecialchars($doc['status_badge_color'] ?? '#6B7280');
                    $referredByUsername = trim((string) ($doc['referred_by_username'] ?? ''));
                    $referredByName = trim((string) ($doc['referred_by_name'] ?? ''));
                    $referredByDisplay = $referredByUsername !== ''
                        ? $referredByUsername
                        : ($referredByName !== '' ? $referredByName : '—');
                    ?>
                    <article class="p-5 sm:p-6">
                        <div class="font-semibold text-gray-900"><?= htmlspecialchars($doc['tracking_number']) ?></div>
                        <?php if (!empty($doc['proposed_number'])): ?><div class="mt-1 text-xs text-gray-500">Proposed: <span class="font-medium text-gray-700"><?= htmlspecialchars($doc['proposed_number']) ?></span></div><?php endif; ?>
                        <?php if (!empty($doc['cycle_number'])): ?><div class="mt-1 text-xs text-gray-500">Cycle #<?= (int) $doc['cycle_number'] ?></div><?php endif; ?>
                        <p class="mt-4 whitespace-pre-wrap break-words text-gray-900"><?= htmlspecialchars($doc['subject_matter'] ?? '—') ?></p>
                        <?php if (!empty($doc['document_type_name'])): ?><span class="mt-2 inline-flex max-w-full rounded-full px-2.5 py-0.5 text-xs font-semibold" style="background-color:<?= $dtColor ?>1a;color:<?= $dtColor ?>;"><?= htmlspecialchars($doc['document_type_name']) ?></span><?php endif; ?>
                        <dl class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 border-t border-gray-100 pt-4 sm:grid-cols-2">
                            <div><dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Date Referred</dt><dd class="mt-1 text-sm text-gray-700"><?= !empty($doc['endorsed_at']) ? htmlspecialchars(date('M j, Y', strtotime($doc['endorsed_at']))) : '—' ?></dd></div>
                            <div>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Referred By</dt>
                                <dd class="mt-1 break-words text-sm font-medium text-gray-700"><?= htmlspecialchars($referredByDisplay) ?></dd>
                                <?php if ($referredByUsername !== '' && $referredByName !== '' && $referredByName !== $referredByUsername): ?>
                                    <dd class="text-xs text-gray-400"><?= htmlspecialchars($referredByName) ?></dd>
                                <?php endif; ?>
                            </div>
                            <div><dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Status</dt><dd class="mt-1"><?php if (!empty($doc['status'])): ?><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold" style="background-color:<?= $stColor ?>1a;color:<?= $stColor ?>;"><span class="h-1.5 w-1.5 rounded-full" style="background-color:<?= $stColor ?>;"></span><?= htmlspecialchars($doc['status']) ?></span><?php else: ?><span class="text-xs text-gray-400">—</span><?php endif; ?></dd></div>
                        </dl>
                        <div class="mt-4 flex flex-wrap justify-end gap-2 border-t border-gray-100 pt-3">
                            <a href="<?= htmlspecialchars(referredDocumentViewUrl((int) $doc['document_id']), ENT_QUOTES, 'UTF-8') ?>" class="inline-flex max-w-56 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary"><span>View Details</span></a>
                            <a href="<?= BASE_URL ?>/committee/referred/endorse?id=<?= (int) $doc['document_id'] ?>" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100"><svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg><span>Endorse</span></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php include __DIR__ . '/_pagination.php'; ?>

    </section>


    <!-- ═══════════════════════════════════════════════════════════════════════
         TAB: FOR OPINION
         ═══════════════════════════════════════════════════════════════════════ -->
    <?php elseif ($tab === 'for_opinion'): ?>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <!-- Toolbar -->
        <div class="flex flex-col gap-4 border-b border-gray-100 px-5 py-5 md:px-6 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h2 class="font-semibold text-gray-900">For Opinion</h2>
                <p class="mt-1 text-xs text-gray-500">
                    <?= number_format($total) ?> record<?= $total !== 1 ? 's' : '' ?> found
                </p>
            </div>
            <form method="GET" action="<?= BASE_URL ?>/committee/referred"
                  class="flex w-full min-w-0 items-center gap-2 xl:w-auto xl:flex-1 xl:justify-end">
                <input type="hidden" name="tab" value="for_opinion">
                <div class="relative min-w-0 flex-1 xl:max-w-80">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search tracking # or subject…"
                           aria-label="Search referred documents"
                           class="block w-full min-w-0 rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm
                                  text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none
                                  focus:ring-2 focus:ring-primary/20">
                </div>
                <?php if (!empty($documentTypes)): ?>
                    <select name="doc_type" aria-label="Filter by document type"
                            class="hidden w-44 min-w-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-800
                                   focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 xl:block">
                        <option value="">All Types</option>
                        <?php foreach ($documentTypes as $dt): ?>
                            <option value="<?= (int) $dt['id'] ?>"
                                    <?= $filterDocType === (int) $dt['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dt['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <button type="submit"
                        class="hidden shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700
                               transition hover:bg-gray-50 xl:inline-flex xl:items-center xl:justify-center">
                    Filter
                </button>
                <?php if (!empty($documentTypes)): ?>
                    <button type="button" data-referred-filter-open
                            class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200
                                   bg-white text-gray-600 transition hover:bg-gray-50 xl:hidden"
                            aria-label="Open filters">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 4h18M6 12h12m-9 8h6"/>
                        </svg>
                        <?php if ($filterDocType > 0): ?>
                            <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary"></span>
                        <?php endif; ?>
                    </button>
                <?php endif; ?>
                <?php if ($hasFilter): ?>
                    <a href="<?= BASE_URL ?>/committee/referred?tab=for_opinion"
                       class="hidden shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium
                              text-gray-700 hover:bg-gray-50 transition text-center xl:inline-flex">
                        Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Desktop table / mobile cards -->
        <div class="hidden overflow-x-auto 2xl:block">
            <table class="referred-table for-opinion-table w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3 font-bold">Tracking #</th>
                        <th class="px-4 py-3 text-left font-bold">Subject Matter</th>
                        <th class="px-4 py-3 text-left font-bold">Status</th>
                        <th class="px-6 py-3 font-bold">Offices</th>
                        <th class="px-6 py-3 text-right font-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($documents)): ?>
                        <tr data-empty-row>
                            <td data-label="" colspan="5" class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                                              d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8
                                                 a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042
                                                 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-gray-700">No documents awaiting opinion.</p>
                                <p class="mt-1 text-xs text-gray-500">
                                    <?= $hasFilter
                                        ? 'Try adjusting your filters.'
                                        : 'Documents endorsed to opinion offices will appear here.' ?>
                                </p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                            <?php
                            // Per-office review state, collapsed to the highest
                            // endorsement number per office by the controller.
                            $progress      = $doc['progress'] ?? [];
                            $officeMap     = $progress['offices'] ?? [];
                            $totalOffices  = (int) ($progress['total'] ?? 0);
                            // Progress advances on *cleared* (Favorable) offices only.
                            // An Unfavorable opinion awaiting another numbered endorsement
                            // never advances the indicator.
                            $clearedCount  = (int) ($progress['cleared'] ?? 0);
                            $dtColor       = htmlspecialchars($doc['document_type_badge_color'] ?? '#6B7280');
                            $stColor       = htmlspecialchars($doc['status_badge_color'] ?? '#6B7280');

                            $progressPct   = $totalOffices > 0 ? round(($clearedCount / $totalOffices) * 100) : 0;
                            $allCleared    = $totalOffices > 0 && $clearedCount >= $totalOffices;
                            $hasUnfavorable = (bool) array_filter(
                                $officeMap,
                                static fn(array $office): bool =>
                                    strtoupper((string) ($office['display_opinion_type'] ?? $office['opinion_type'] ?? ''))
                                        === 'UNFAVORABLE'
                            );
                            ?>
                            <tr class="hover:bg-gray-50/50 transition align-top">

                                <!-- Tracking # + cycle -->
                                <td data-label="Tracking #" class="px-6 py-4">
                                    <div class="font-medium text-gray-900">
                                        <?= htmlspecialchars($doc['tracking_number']) ?>
                                    </div>
                                    <?php if (!empty($doc['proposed_number'])): ?>
                                        <div class="mt-1 text-xs text-gray-500">
                                            <?= htmlspecialchars($doc['proposed_number']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($doc['cycle_number'])): ?>
                                        <div class="mt-0.5">
                                            <span class="inline-flex items-center rounded-lg bg-gray-50 border
                                                         border-gray-200 px-2 py-0.5 text-xs font-medium text-gray-600">
                                                Cycle #<?= (int) $doc['cycle_number'] ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Subject matter -->
                                <td data-label="Subject Matter" class="px-4 py-4">
                                    <div class="text-sm text-gray-900 whitespace-normal break-words">
                                        <?= htmlspecialchars($doc['subject_matter'] ?? '—') ?>
                                    </div>
                                    <?php if (!empty($doc['document_type_name'])): ?>
                                        <span class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                              style="background-color:<?= $dtColor ?>1a; color:<?= $dtColor ?>;">
                                            <?= htmlspecialchars($doc['document_type_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Status -->
                                <td data-label="Status" class="px-4 py-4">
                                    <?php if (!empty($doc['status'])): ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1
                                                     text-xs font-semibold"
                                              style="background-color:<?= $stColor ?>1a; color:<?= $stColor ?>;">
                                            <span class="h-1.5 w-1.5 rounded-full" style="background-color:<?= $stColor ?>;"></span>
                                            <?= htmlspecialchars($doc['status']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Opinion office actions -->
                                <td data-label="Offices" class="px-4 py-4">
                                    <div class="mb-2 flex items-center gap-2 rounded-lg border border-gray-100 bg-gray-50 px-2.5 py-1.5">
                                        <span class="text-[11px] font-medium text-gray-600">Progress</span>
                                        <div class="ml-auto flex items-center gap-2">
                                            <span class="text-[11px] font-semibold text-gray-700"><?= $clearedCount ?>/<?= $totalOffices ?></span>
                                            <div class="h-1.5 w-16 overflow-hidden rounded-full bg-gray-200">
                                                <div class="h-full rounded-full transition-all <?= $allCleared ? 'bg-emerald-500' : 'bg-primary' ?>"
                                                     style="width:<?= $progressPct ?>%"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if (empty($officeMap)): ?>
                                        <span class="text-xs text-gray-400">—</span>
                                    <?php else: ?>
                                        <div class="min-w-0 space-y-1.5" data-office-section>
                                            <?php
                                            $officeIndex = 0;
                                            foreach ($officeMap as $officeId => $end):
                                                $oFullName = $end['office_name']      ?? '—';
                                                $endNum    = (int) ($end['endorsement_number'] ?? 1);
                                                $endId     = (int) ($end['endorsement_id']     ?? 0);
                                                $opType    = $end['opinion_type'] ?? null;
                                                $displayOpType = $end['display_opinion_type'] ?? $opType;
                                                $isCleared = !empty($end['cleared']);
                                                $awaiting  = !empty($end['awaiting_next_endorsement']);
                                                $awaitingCurrent = !empty($end['awaiting_current_opinion']);
                                                $lastSubmittedNumber = $end['last_submitted_endorsement_number'] ?? null;
                                                $pending   = $end['pending_action'] ?? null;

                                                $statusLabel = trim((string) ($end['display_status_name'] ?? '')) ?: match($displayOpType) {
                                                    'FAVORABLE'   => 'Favorable',
                                                    'UNFAVORABLE' => 'Unfavorable',
                                                    default       => 'Pending',
                                                };

                                                [$chipBg, $chipText] = match(true) {
                                                    $awaiting                => ['bg-amber-50 border-amber-200',    'text-amber-700'],
                                                    $isCleared               => ['bg-emerald-50 border-emerald-200','text-emerald-700'],
                                                    str_starts_with($statusLabel, 'For ')
                                                                              => ['bg-amber-50 border-amber-200',    'text-amber-700'],
                                                    $displayOpType === 'UNFAVORABLE'
                                                                              => ['bg-red-50 border-red-200',      'text-red-700'],
                                                    default                  => ['bg-gray-50 border-gray-200',     'text-gray-600'],
                                                };
                                            ?>
                                                <div class="w-full rounded-lg border border-gray-200 bg-white p-2.5 <?= $officeIndex >= 1 ? 'hidden' : '' ?>" data-office-extra="<?= $officeIndex >= 1 ? 'true' : 'false' ?>">
                                                    <div class="flex min-w-0 items-start justify-between gap-2">
                                                        <div class="min-w-0 flex-1">
                                                            <p class="break-words text-[11px] font-semibold leading-4 text-gray-800">
                                                                <?= htmlspecialchars($oFullName) ?>
                                                            </p>
                                                            <div class="mt-1 flex flex-wrap items-center gap-1">
                                                                <span class="text-[10px] text-gray-500">Endorsement #<?= $endNum ?></span>
                                                                <span class="inline-flex rounded-full border px-2 py-0.5
                                                                             text-[10px] font-semibold <?= $chipBg ?> <?= $chipText ?>">
                                                                    <?= htmlspecialchars($statusLabel) ?>
                                                                </span>
                                                            </div>
                                                            <?php if ($awaitingCurrent): ?>
                                                                <p class="mt-1 text-[10px] leading-4 text-gray-500">
                                                                    Awaiting opinion #<?= $endNum ?>
                                                                    <?php if ($lastSubmittedNumber !== null): ?>
                                                                        &middot; last submitted #<?= (int) $lastSubmittedNumber ?>
                                                                    <?php endif; ?>
                                                                </p>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if ($pending === 'SUBMIT_OPINION' && $endId > 0): ?>
                                                            <a href="<?= BASE_URL ?>/committee/referred/opinion?endorsement_id=<?= $endId ?>"
                                                               class="inline-flex shrink-0 items-center gap-1 rounded-md border border-gray-200 bg-white
                                                                      px-2.5 py-1.5 text-[11px] font-semibold text-gray-700
                                                                      transition hover:border-primary hover:bg-blue-50 hover:text-primary
                                                                      focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-1">
                                                                Submit
                                                            </a>
                                                        <?php elseif ($pending === 'NEXT_ENDORSEMENT' && $endId > 0): ?>
                                                            <a href="<?= BASE_URL ?>/committee/referred/opinion?endorsement_id=<?= $endId ?>"
                                                               class="inline-flex shrink-0 items-center rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-[11px] font-semibold text-amber-800">
                                                                Issue #<?= $endNum + 1 ?>
                                                            </a>
                                                        <?php elseif ($endId > 0): ?>
                                                            <a href="<?= BASE_URL ?>/committee/referred/opinion?endorsement_id=<?= $endId ?>"
                                                               class="inline-flex shrink-0 items-center rounded-md border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-gray-700 hover:border-primary hover:text-primary">
                                                                View
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php
                                            $officeIndex++;
                                            endforeach;
                                            ?>
                                            <?php if (count($officeMap) > 1): ?>
                                                <button type="button"
                                                        data-office-toggle
                                                        aria-expanded="false"
                                                        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-gray-700 hover:border-primary hover:text-primary">
                                                    Show all <?= count($officeMap) ?> offices
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Action -->
                                <td data-label="Action" class="px-6 py-4 text-right">
                                    <div class="flex flex-col items-end gap-2">
                                        <a href="<?= htmlspecialchars(referredDocumentViewUrl((int) $doc['document_id']), ENT_QUOTES, 'UTF-8') ?>"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white
                                                  px-3 py-1.5 text-xs font-semibold text-gray-700 transition
                                                  hover:border-primary hover:bg-blue-50 hover:text-primary">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            View Details
                                        </a>
                                        <?php if ($allCleared): ?>
                                            <form method="POST" action="<?= BASE_URL ?>/committee/referred/resolve">
                                                <input type="hidden" name="document_id" value="<?= (int) $doc['document_id'] ?>">
                                                <input type="hidden" name="cycle_id" value="<?= (int) $doc['cycle_id'] ?>">
                                                <input type="hidden" name="resolution" value="PROCEED_TO_AGENDA">
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600
                                                               px-3 py-1.5 text-xs font-semibold text-white shadow-sm
                                                               transition hover:bg-emerald-700 focus:outline-none
                                                               focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                    Proceed to Agenda
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($hasUnfavorable): ?>
                                            <a href="<?= BASE_URL ?>/committee/referred/resolve?id=<?= (int) $doc['document_id'] ?>"
                                               class="inline-flex items-center gap-1.5 rounded-lg border border-orange-200
                                                      bg-orange-50 px-3 py-1.5 text-xs font-semibold text-orange-700
                                                      hover:bg-orange-100 transition">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M5 13l4 4L19 7"/>
                                                </svg>
                                                Resolve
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
                <div class="px-5 py-12 text-center"><p class="text-sm font-medium text-gray-700">No documents awaiting opinion.</p></div>
            <?php else: ?>
                <?php foreach ($documents as $doc): ?>
                    <?php
                    $progress = $doc['progress'] ?? [];
                    $officeMap = $progress['offices'] ?? [];
                    $totalOffices = (int) ($progress['total'] ?? 0);
                    $clearedCount = (int) ($progress['cleared'] ?? 0);
                    $progressPct = $totalOffices > 0 ? round(($clearedCount / $totalOffices) * 100) : 0;
                    $allCleared = $totalOffices > 0 && $clearedCount >= $totalOffices;
                    $hasUnfavorable = (bool) array_filter(
                        $officeMap,
                        static fn(array $office): bool =>
                            strtoupper((string) ($office['display_opinion_type'] ?? $office['opinion_type'] ?? '')) === 'UNFAVORABLE'
                    );
                    $dtColor = htmlspecialchars($doc['document_type_badge_color'] ?? '#6B7280');
                    $stColor = htmlspecialchars($doc['status_badge_color'] ?? '#6B7280');
                    ?>
                    <article class="p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Tracking #</p>
                                <p class="mt-1 break-words font-semibold text-gray-900"><?= htmlspecialchars($doc['tracking_number']) ?></p>
                            </div>
                            <?php if (!empty($doc['cycle_number'])): ?>
                                <span class="shrink-0 rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-600">
                                    Cycle #<?= (int) $doc['cycle_number'] ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($doc['proposed_number'])): ?>
                            <p class="mt-2 text-xs text-gray-500">Proposed: <span class="font-medium text-gray-700"><?= htmlspecialchars($doc['proposed_number']) ?></span></p>
                        <?php endif; ?>

                        <p class="mt-4 whitespace-pre-wrap break-words text-sm text-gray-900"><?= htmlspecialchars($doc['subject_matter'] ?? '—') ?></p>
                        <?php if (!empty($doc['document_type_name'])): ?>
                            <span class="mt-2 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold" style="background-color:<?= $dtColor ?>1a;color:<?= $dtColor ?>;"><?= htmlspecialchars($doc['document_type_name']) ?></span>
                        <?php endif; ?>

                        <dl class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 border-t border-gray-100 pt-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Status</dt>
                                <dd class="mt-1">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold" style="background-color:<?= $stColor ?>1a;color:<?= $stColor ?>;"><span class="h-1.5 w-1.5 rounded-full" style="background-color:<?= $stColor ?>;"></span><?= htmlspecialchars($doc['status'] ?? '—') ?></span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Progress</dt>
                                <dd class="mt-1 text-sm font-medium text-gray-700"><?= $clearedCount ?> / <?= $totalOffices ?> cleared</dd>
                            </div>
                        </dl>

                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full <?= $clearedCount >= $totalOffices && $totalOffices > 0 ? 'bg-emerald-500' : 'bg-primary' ?>" style="width:<?= $progressPct ?>%"></div>
                        </div>

                        <?php if (!empty($officeMap)): ?>
                            <div class="mt-4">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Opinion Offices</p>
                                <div class="mt-2 space-y-2" data-office-section>
                                    <?php
                                    $officeIndex = 0;
                                    foreach ($officeMap as $officeId => $office):
                                        $officeStatus = trim((string) ($office['display_status_name'] ?? $office['label'] ?? $office['display_opinion_type'] ?? 'Pending'));
                                        $officePending = $office['pending_action'] ?? null;
                                        $officeEndId = (int) ($office['endorsement_id'] ?? 0);
                                    ?>
                                        <div class="flex flex-col gap-2 rounded-xl border border-gray-200 bg-gray-50 p-3 sm:flex-row sm:items-center sm:justify-between <?= $officeIndex >= 1 ? 'hidden' : '' ?>" data-office-extra="<?= $officeIndex >= 1 ? 'true' : 'false' ?>">
                                            <div class="min-w-0">
                                                <p class="break-words text-sm font-medium text-gray-800"><?= htmlspecialchars($office['office_name'] ?? 'Opinion Office') ?></p>
                                                <p class="mt-1 text-xs text-gray-500"><?= htmlspecialchars($officeStatus) ?></p>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                <?php if ($officePending === 'SUBMIT_OPINION' && $officeEndId > 0): ?>
                                                    <a href="<?= BASE_URL ?>/committee/referred/opinion?endorsement_id=<?= $officeEndId ?>" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white">
                                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 20h9M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                                        Submit
                                                    </a>
                                                <?php elseif ($officePending === 'NEXT_ENDORSEMENT' && $officeEndId > 0): ?>
                                                    <a href="<?= BASE_URL ?>/committee/referred/opinion?endorsement_id=<?= $officeEndId ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800">
                                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5-5 5M6 12h12"/></svg>
                                                        Issue Next
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (!in_array($officePending, ['SUBMIT_OPINION', 'NEXT_ENDORSEMENT'], true) && $officeEndId > 0): ?>
                                                    <a href="<?= BASE_URL ?>/committee/referred/opinion?endorsement_id=<?= $officeEndId ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:border-primary hover:text-primary">
                                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/></svg>
                                                        View
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php
                                    $officeIndex++;
                                    endforeach;
                                    ?>
                                    <?php if (count($officeMap) > 1): ?>
                                        <button type="button"
                                                data-office-toggle
                                                aria-expanded="false"
                                                class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:border-primary hover:text-primary">
                                            Show all <?= count($officeMap) ?> offices
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="mt-4 flex flex-wrap justify-end gap-2 border-t border-gray-100 pt-3">
                            <a href="<?= htmlspecialchars(referredDocumentViewUrl((int) $doc['document_id']), ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:border-primary hover:bg-blue-50 hover:text-primary">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/></svg>
                                View Details
                            </a>
                            <?php if ($allCleared): ?>
                                <form method="POST" action="<?= BASE_URL ?>/committee/referred/resolve">
                                    <input type="hidden" name="document_id" value="<?= (int) $doc['document_id'] ?>">
                                    <input type="hidden" name="cycle_id" value="<?= (int) $doc['cycle_id'] ?>">
                                    <input type="hidden" name="resolution" value="PROCEED_TO_AGENDA">
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700"><svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>Proceed to Agenda</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($hasUnfavorable): ?>
                                <a href="<?= BASE_URL ?>/committee/referred/resolve?id=<?= (int) $doc['document_id'] ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-orange-200 bg-orange-50 px-3 py-1.5 text-xs font-semibold text-orange-700 hover:bg-orange-100"><svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>Resolve</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php include __DIR__ . '/_pagination.php'; ?>

    </section>


    <!-- ═══════════════════════════════════════════════════════════════════════
         TAB: READY FOR AGENDA
         ═══════════════════════════════════════════════════════════════════════ -->
    <?php elseif ($tab === 'ready_for_agenda'): ?>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <!-- Toolbar -->
        <div class="flex flex-col gap-4 border-b border-gray-100 px-5 py-5 md:px-6 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h2 class="font-semibold text-gray-900">Ready for Agenda</h2>
                <p class="mt-1 text-xs text-gray-500">
                    <?= number_format($total) ?> record<?= $total !== 1 ? 's' : '' ?> found
                </p>
            </div>
            <form method="GET" action="<?= BASE_URL ?>/committee/referred"
                  class="flex w-full min-w-0 items-center gap-2 xl:w-auto xl:flex-1 xl:justify-end">
                <input type="hidden" name="tab" value="ready_for_agenda">
                <div class="relative min-w-0 flex-1 xl:max-w-80">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search tracking # or subject…"
                           aria-label="Search referred documents"
                           class="block w-full min-w-0 rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm
                                  text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none
                                  focus:ring-2 focus:ring-primary/20">
                </div>
                <?php if (!empty($documentTypes)): ?>
                    <select name="doc_type" aria-label="Filter by document type"
                            class="hidden w-44 min-w-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-800
                                   focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 xl:block">
                        <option value="">All Types</option>
                        <?php foreach ($documentTypes as $dt): ?>
                            <option value="<?= (int) $dt['id'] ?>"
                                    <?= $filterDocType === (int) $dt['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dt['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <button type="submit"
                        class="hidden shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700
                               transition hover:bg-gray-50 xl:inline-flex xl:items-center xl:justify-center">
                    Filter
                </button>
                <?php if (!empty($documentTypes)): ?>
                    <button type="button" data-referred-filter-open
                            class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200
                                   bg-white text-gray-600 transition hover:bg-gray-50 xl:hidden"
                            aria-label="Open filters">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 4h18M6 12h12m-9 8h6"/>
                        </svg>
                        <?php if ($filterDocType > 0): ?>
                            <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary"></span>
                        <?php endif; ?>
                    </button>
                <?php endif; ?>
                <?php if ($hasFilter): ?>
                    <a href="<?= BASE_URL ?>/committee/referred?tab=ready_for_agenda"
                       class="hidden shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium
                              text-gray-700 hover:bg-gray-50 transition text-center xl:inline-flex">
                        Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Desktop table / mobile cards -->
        <div class="hidden overflow-x-auto 2xl:block">
            <table class="referred-table ready-agenda-table w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3 font-bold">Tracking #</th>
                        <th class="px-4 py-3 text-left font-bold">Subject Matter / Document Type</th>
                        <th class="px-4 py-3 text-left font-bold">Status / Resolution Notes</th>
                        <th class="px-6 py-3 font-bold">Date Resolved</th>
                        <th class="px-6 py-3 text-right font-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($documents)): ?>
                        <tr data-empty-row>
                            <td data-label="" colspan="5" class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5
                                                 a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-gray-700">No documents ready for agenda.</p>
                                <p class="mt-1 text-xs text-gray-500">
                                    <?= $hasFilter
                                        ? 'Try adjusting your search or clearing the filters.'
                                        : 'Documents resolved as Proceed to Agenda will appear here.' ?>
                                </p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                            <?php
                            $dtColor = htmlspecialchars($doc['document_type_badge_color'] ?? '#2563EB');
                            $stColor = htmlspecialchars($doc['status_badge_color']        ?? '#059669');
                            $notes   = trim($doc['resolution_remarks'] ?? '');
                            ?>
                            <tr class="hover:bg-gray-50/50 transition">

                                <!-- Tracking # + cycle -->
                                <td data-label="Tracking #" class="px-6 py-4">
                                    <div class="font-medium text-gray-900">
                                        <?= htmlspecialchars($doc['tracking_number']) ?>
                                    </div>
                                    <?php if (!empty($doc['proposed_number'])): ?>
                                        <div class="mt-1 text-xs text-gray-500">
                                            Proposed: <span class="font-medium text-gray-700"><?= htmlspecialchars($doc['proposed_number']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="mt-0.5">
                                        <span class="inline-flex items-center rounded-lg bg-gray-50 border
                                                     border-gray-200 px-2 py-0.5 text-xs font-medium text-gray-600">
                                            Cycle #<?= (int) ($doc['cycle_number'] ?? 0) ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Subject matter -->
                                <td data-label="Subject Matter / Document Type" class="px-4 py-4">
                                    <div class="text-sm text-gray-900 whitespace-normal break-words">
                                        <?= htmlspecialchars($doc['subject_matter'] ?? '—') ?>
                                    </div>
                                    <?php if (!empty($doc['document_type_name'])): ?>
                                        <span class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                              style="background-color:<?= $dtColor ?>1a; color:<?= $dtColor ?>;">
                                            <?= htmlspecialchars($doc['document_type_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Status + resolution notes -->
                                <td data-label="Status / Resolution Notes" class="px-4 py-4">
                                    <?php if (!empty($doc['status'])): ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1
                                                     text-xs font-semibold"
                                              style="background-color:<?= $stColor ?>1a; color:<?= $stColor ?>;">
                                            <span class="h-1.5 w-1.5 rounded-full" style="background-color:<?= $stColor ?>;"></span>
                                            <?= htmlspecialchars($doc['status']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">—</span>
                                    <?php endif; ?>
                                    <?php if ($notes !== ''): ?>
                                        <p class="mt-2 whitespace-normal break-words text-xs italic leading-5 text-gray-500">
                                            &ldquo;<?= htmlspecialchars($notes, ENT_QUOTES, 'UTF-8') ?>&rdquo;
                                        </p>
                                    <?php else: ?>
                                        <p class="mt-2 text-xs text-gray-400">No resolution notes</p>
                                    <?php endif; ?>
                                </td>

                                <!-- Date resolved -->
                                <td data-label="Date Resolved" class="px-6 py-4">
                                    <?php if (!empty($doc['resolved_at'])): ?>
                                        <div class="text-sm text-gray-900">
                                            <?= htmlspecialchars(date('M j, Y', strtotime($doc['resolved_at']))) ?>
                                        </div>
                                        <div class="mt-0.5 text-xs text-gray-500">
                                            <?= htmlspecialchars(date('g:i A', strtotime($doc['resolved_at']))) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Actions -->
                                <td data-label="Action" class="px-6 py-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="<?= htmlspecialchars(referredDocumentViewUrl((int) $doc['document_id']), ENT_QUOTES, 'UTF-8') ?>"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50">
                                            View Details
                                        </a>
                                    <a href="<?= BASE_URL ?>/committee/referred/agenda?id=<?= (int) $doc['document_id'] ?>"
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200
                                              bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700
                                              hover:bg-emerald-100 transition">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7
                                                     a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        Schedule Agenda
                                    </a>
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
                <div class="px-5 py-12 text-center"><p class="text-sm font-medium text-gray-700">No documents ready for agenda.</p></div>
            <?php else: ?>
                <?php foreach ($documents as $doc): ?>
                    <?php $dtColor = htmlspecialchars($doc['document_type_badge_color'] ?? '#2563EB'); $stColor = htmlspecialchars($doc['status_badge_color'] ?? '#059669'); $notes = trim($doc['resolution_remarks'] ?? ''); ?>
                    <article class="p-5 sm:p-6">
                        <div class="font-semibold text-gray-900"><?= htmlspecialchars($doc['tracking_number']) ?></div>
                        <?php if (!empty($doc['proposed_number'])): ?><div class="mt-1 text-xs text-gray-500">Proposed: <span class="font-medium text-gray-700"><?= htmlspecialchars($doc['proposed_number']) ?></span></div><?php endif; ?>
                        <?php if (!empty($doc['cycle_number'])): ?><div class="mt-1 text-xs text-gray-500">Cycle #<?= (int) $doc['cycle_number'] ?></div><?php endif; ?>
                        <p class="mt-4 whitespace-pre-wrap break-words text-gray-900"><?= htmlspecialchars($doc['subject_matter'] ?? '—') ?></p>
                        <?php if (!empty($doc['document_type_name'])): ?><span class="mt-2 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold" style="background-color:<?= $dtColor ?>1a;color:<?= $dtColor ?>;"><?= htmlspecialchars($doc['document_type_name']) ?></span><?php endif; ?>
                        <dl class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 border-t border-gray-100 pt-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Status / Resolution Notes</dt>
                                <dd class="mt-1">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold" style="background-color:<?= $stColor ?>1a;color:<?= $stColor ?>;"><span class="h-1.5 w-1.5 rounded-full" style="background-color:<?= $stColor ?>;"></span><?= htmlspecialchars($doc['status'] ?? '—') ?></span>
                                    <?php if ($notes !== ''): ?>
                                        <p class="mt-2 whitespace-normal break-words text-xs leading-5 text-gray-500 italic">&ldquo;<?= htmlspecialchars($notes, ENT_QUOTES, 'UTF-8') ?>&rdquo;</p>
                                    <?php else: ?>
                                        <p class="mt-2 text-xs text-gray-400">No resolution notes</p>
                                    <?php endif; ?>
                                </dd>
                            </div>
                            <div><dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Date Resolved</dt><dd class="mt-1 text-sm text-gray-700"><?= !empty($doc['resolved_at']) ? htmlspecialchars(date('M j, Y', strtotime($doc['resolved_at']))) : '—' ?></dd><dd class="text-xs text-gray-400"><?= !empty($doc['resolved_at']) ? htmlspecialchars(date('g:i A', strtotime($doc['resolved_at']))) : '' ?></dd></div>
                        </dl>
                        <div class="mt-4 flex flex-wrap justify-end gap-2 border-t border-gray-100 pt-3">
                            <a href="<?= htmlspecialchars(referredDocumentViewUrl((int) $doc['document_id']), ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-700 hover:border-primary hover:bg-blue-50 hover:text-primary"><span>View Details</span></a>
                            <a href="<?= BASE_URL ?>/committee/referred/agenda?id=<?= (int) $doc['document_id'] ?>" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"><span>Schedule Agenda</span></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php include __DIR__ . '/_pagination.php'; ?>

    </section>


    <!-- ═══════════════════════════════════════════════════════════════════════
         TAB: WITHDRAWN
         ═══════════════════════════════════════════════════════════════════════ -->
    <?php elseif ($tab === 'withdrawn'): ?>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <!-- Toolbar -->
        <div class="flex flex-col gap-4 border-b border-gray-100 px-5 py-5 md:px-6 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h2 class="font-semibold text-gray-900">Withdrawn Documents</h2>
                <p class="mt-1 text-xs text-gray-500">
                    <?= number_format($total) ?> record<?= $total !== 1 ? 's' : '' ?> found
                </p>
            </div>
            <form method="GET" action="<?= BASE_URL ?>/committee/referred"
                  class="flex w-full min-w-0 items-center gap-2 xl:w-auto xl:flex-1 xl:justify-end">
                <input type="hidden" name="tab" value="withdrawn">
                <div class="relative min-w-0 flex-1 xl:max-w-80">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search tracking # or subject…"
                           aria-label="Search referred documents"
                           class="block w-full min-w-0 rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm
                                  text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none
                                  focus:ring-2 focus:ring-primary/20">
                </div>
                <?php if (!empty($documentTypes)): ?>
                    <select name="doc_type" aria-label="Filter by document type"
                            class="hidden w-44 min-w-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-800
                                   focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 xl:block">
                        <option value="">All Types</option>
                        <?php foreach ($documentTypes as $dt): ?>
                            <option value="<?= (int) $dt['id'] ?>"
                                    <?= $filterDocType === (int) $dt['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dt['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <button type="submit"
                        class="hidden shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700
                               transition hover:bg-gray-50 xl:inline-flex xl:items-center xl:justify-center">
                    Filter
                </button>
                <?php if (!empty($documentTypes)): ?>
                    <button type="button" data-referred-filter-open
                            class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200
                                   bg-white text-gray-600 transition hover:bg-gray-50 xl:hidden"
                            aria-label="Open filters">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 4h18M6 12h12m-9 8h6"/>
                        </svg>
                        <?php if ($filterDocType > 0): ?>
                            <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary"></span>
                        <?php endif; ?>
                    </button>
                <?php endif; ?>
                <?php if ($hasFilter): ?>
                    <a href="<?= BASE_URL ?>/committee/referred?tab=withdrawn"
                       class="hidden shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium
                              text-gray-700 hover:bg-gray-50 transition text-center xl:inline-flex">
                        Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Desktop table / mobile cards -->
        <div class="hidden overflow-x-auto 2xl:block">
            <table class="referred-table w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3 font-bold">Tracking #</th>
                        <th class="px-4 py-3 text-left font-bold">Subject Matter</th>
                        <th class="px-4 py-3 text-left font-bold">Status</th>
                        <th class="px-6 py-3 font-bold">Withdrawn At / By</th>
                        <th class="px-6 py-3 text-right font-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($documents)): ?>
                        <tr data-empty-row>
                            <td data-label="" colspan="6" class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                                              d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728
                                                 A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-gray-700">No withdrawn documents found.</p>
                                <p class="mt-1 text-xs text-gray-500">
                                    <?= $hasFilter
                                        ? 'Try adjusting your search or clearing the filters.'
                                        : 'Documents withdrawn by Committee decision will appear here.' ?>
                                </p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                            <?php
                            $dtColor = htmlspecialchars($doc['document_type_badge_color'] ?? '#6B7280');
                            $stColor = htmlspecialchars($doc['status_badge_color']        ?? '#6B7280');
                            $reason  = trim($doc['withdrawal_remarks'] ?? '');
                            $wbName  = trim($doc['withdrawn_by_name']  ?? '');
                            ?>
                            <tr class="hover:bg-gray-50/50 transition">

                                <!-- Tracking # + cycle -->
                                <td data-label="Tracking #" class="px-6 py-4">
                                    <div class="font-medium text-gray-900">
                                        <?= htmlspecialchars($doc['tracking_number']) ?>
                                    </div>
                                    <?php if (!empty($doc['proposed_number'])): ?>
                                        <div class="mt-1 text-xs text-gray-500">
                                            <?= htmlspecialchars($doc['proposed_number']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="mt-0.5">
                                        <span class="inline-flex items-center rounded-lg bg-gray-50 border
                                                     border-gray-200 px-2 py-0.5 text-xs font-medium text-gray-500">
                                            Cycle #<?= (int) ($doc['cycle_number'] ?? 0) ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Subject matter -->
                                <td data-label="Subject Matter" class="px-4 py-4">
                                    <div class="text-sm text-gray-700 whitespace-normal break-words">
                                        <?= htmlspecialchars($doc['subject_matter'] ?? '—') ?>
                                    </div>
                                    <?php if (!empty($doc['document_type_name'])): ?>
                                        <span class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                              style="background-color:<?= $dtColor ?>1a; color:<?= $dtColor ?>;">
                                            <?= htmlspecialchars($doc['document_type_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Status and remarks -->
                                <td data-label="Status" class="px-4 py-4">
                                    <?php if (!empty($doc['status'])): ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1
                                                     text-xs font-semibold"
                                              style="background-color:<?= $stColor ?>1a; color:<?= $stColor ?>;">
                                            <span class="h-1.5 w-1.5 rounded-full" style="background-color:<?= $stColor ?>;"></span>
                                            <?= htmlspecialchars($doc['status']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">—</span>
                                    <?php endif; ?>
                                    <?php if ($reason !== ''): ?>
                                        <p class="mt-2 max-w-[180px] whitespace-normal break-words text-xs leading-4 text-gray-500 italic"
                                           title="<?= htmlspecialchars($reason) ?>">
                                            <?= htmlspecialchars($reason) ?>
                                        </p>
                                    <?php endif; ?>
                                </td>

                                <!-- Withdrawn at / by -->
                                <td data-label="Withdrawn At / By" class="px-6 py-4">
                                    <?php if (!empty($doc['withdrawn_at'])): ?>
                                        <div class="text-sm font-medium text-gray-900">
                                            <?= htmlspecialchars(date('M j, Y · g:i A', strtotime($doc['withdrawn_at']))) ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-sm text-gray-400">—</div>
                                    <?php endif; ?>
                                    <div class="mt-1 text-xs text-gray-500">
                                        by <?= htmlspecialchars($wbName !== '' ? $wbName : '—') ?>
                                    </div>
                                </td>

                                <!-- Action -->
                                <td data-label="Action" class="px-6 py-4 text-right">
                                    <a href="<?= htmlspecialchars(referredDocumentViewUrl((int) $doc['document_id']), ENT_QUOTES, 'UTF-8') ?>"
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white
                                              px-3 py-1.5 text-xs font-semibold text-gray-700 transition
                                              hover:border-primary hover:bg-blue-50 hover:text-primary">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7S3.732 16.057 2.458 12z"/>
                                        </svg>
                                        View Details
                                    </a>
                                </td>

                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="divide-y divide-gray-100 2xl:hidden">
            <?php if (empty($documents)): ?>
                <div class="px-5 py-12 text-center"><p class="text-sm font-medium text-gray-700">No withdrawn documents found.</p></div>
            <?php else: ?>
                <?php foreach ($documents as $doc): ?>
                    <?php $dtColor = htmlspecialchars($doc['document_type_badge_color'] ?? '#6B7280'); $stColor = htmlspecialchars($doc['status_badge_color'] ?? '#6B7280'); $reason = trim($doc['withdrawal_remarks'] ?? ''); $wbName = trim($doc['withdrawn_by_name'] ?? ''); ?>
                    <article class="p-5 sm:p-6">
                        <div class="font-semibold text-gray-900"><?= htmlspecialchars($doc['tracking_number']) ?></div>
                        <?php if (!empty($doc['proposed_number'])): ?><div class="mt-1 text-xs text-gray-500">Proposed: <span class="font-medium text-gray-700"><?= htmlspecialchars($doc['proposed_number']) ?></span></div><?php endif; ?>
                        <?php if (!empty($doc['cycle_number'])): ?><div class="mt-1 text-xs text-gray-500">Cycle #<?= (int) $doc['cycle_number'] ?></div><?php endif; ?>
                        <p class="mt-4 whitespace-pre-wrap break-words text-gray-900"><?= htmlspecialchars($doc['subject_matter'] ?? '—') ?></p>
                        <?php if (!empty($doc['document_type_name'])): ?><span class="mt-2 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold" style="background-color:<?= $dtColor ?>1a;color:<?= $dtColor ?>;"><?= htmlspecialchars($doc['document_type_name']) ?></span><?php endif; ?>
                        <dl class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 border-t border-gray-100 pt-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Status</dt>
                                <dd class="mt-1">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold" style="background-color:<?= $stColor ?>1a;color:<?= $stColor ?>;"><span class="h-1.5 w-1.5 rounded-full" style="background-color:<?= $stColor ?>;"></span><?= htmlspecialchars($doc['status'] ?? '—') ?></span>
                                    <?php if ($reason !== ''): ?>
                                        <p class="mt-2 whitespace-normal break-words text-xs leading-5 text-gray-500 italic"><?= htmlspecialchars($reason) ?></p>
                                    <?php endif; ?>
                                </dd>
                            </div>
                            <div class="sm:col-span-2"><dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Withdrawn At / By</dt><dd class="mt-1 text-sm text-gray-700"><?= !empty($doc['withdrawn_at']) ? htmlspecialchars(date('M j, Y · g:i A', strtotime($doc['withdrawn_at']))) : '—' ?> <span class="text-gray-500">by <?= htmlspecialchars($wbName !== '' ? $wbName : '—') ?></span></dd></div>
                        </dl>
                        <div class="mt-4 flex justify-end border-t border-gray-100 pt-3">
                            <a href="<?= htmlspecialchars(referredDocumentViewUrl((int) $doc['document_id']), ENT_QUOTES, 'UTF-8') ?>"
                               class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-700 hover:border-primary hover:bg-blue-50 hover:text-primary">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7S3.732 16.057 2.458 12z"/>
                                </svg>
                                View Details
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php include __DIR__ . '/_pagination.php'; ?>

    </section>

    <?php endif; ?>

    <?php if (in_array($tab, $tabsWithDocTypeFilter, true) && !empty($documentTypes)): ?>
        <div id="referred-filter-sheet" class="fixed inset-0 z-50 hidden xl:hidden" aria-hidden="true">
            <button type="button" data-referred-filter-close
                    class="absolute inset-0 bg-gray-950/40" aria-label="Close filters"></button>
            <form method="GET" action="<?= BASE_URL ?>/committee/referred"
                  class="absolute inset-x-0 bottom-0 rounded-t-2xl bg-white p-5 shadow-2xl">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tab, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-gray-900">Filters</h2>
                    <button type="button" data-referred-filter-close class="text-sm font-medium text-gray-500 hover:text-gray-700">
                        Close
                    </button>
                </div>
                <label for="referred-doc-type-filter" class="mb-1.5 block text-xs font-medium text-gray-600">
                    Document Type
                </label>
                <select id="referred-doc-type-filter" name="doc_type"
                        class="mb-5 w-full rounded-lg border border-gray-200 px-3 py-3 text-sm text-gray-800">
                    <option value="">All Types</option>
                    <?php foreach ($documentTypes as $dt): ?>
                        <option value="<?= (int) $dt['id'] ?>"
                                <?= $filterDocType === (int) $dt['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($dt['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="flex gap-2">
                    <button type="submit"
                            class="flex-1 rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-white hover:bg-blue-700">
                        Apply Filters
                    </button>
                    <?php if ($hasFilter): ?>
                        <a href="<?= BASE_URL ?>/committee/referred?tab=<?= urlencode($tab) ?>"
                           class="rounded-lg border border-gray-200 px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Clear
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <script>
            (() => {
                const sheet = document.getElementById('referred-filter-sheet');
                if (!sheet) return;

                const setOpen = (open) => {
                    sheet.classList.toggle('hidden', !open);
                    sheet.setAttribute('aria-hidden', String(!open));
                    document.body.classList.toggle('overflow-hidden', open);
                };

                document.querySelectorAll('[data-referred-filter-open]').forEach((button) => {
                    button.addEventListener('click', () => setOpen(true));
                });
                sheet.querySelectorAll('[data-referred-filter-close]').forEach((button) => {
                    button.addEventListener('click', () => setOpen(false));
                });
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && !sheet.classList.contains('hidden')) setOpen(false);
                });
            })();
        </script>
    <?php endif; ?>

    <script>
        (() => {
            document.querySelectorAll('[data-office-section]').forEach((section) => {
                const toggle = section.querySelector('[data-office-toggle]');
                if (!toggle) return;

                const extras = section.querySelectorAll('[data-office-extra="true"]');
                const officeCount = section.querySelectorAll('[data-office-extra]').length;
                let expanded = false;

                toggle.addEventListener('click', () => {
                    expanded = !expanded;
                    extras.forEach((office) => office.classList.toggle('hidden', !expanded));
                    toggle.setAttribute('aria-expanded', String(expanded));
                    toggle.textContent = expanded
                        ? 'Show less'
                        : `Show all ${officeCount} offices`;
                });
            });
        })();
    </script>

</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
