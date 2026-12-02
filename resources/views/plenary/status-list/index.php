<?php
/**
 * Plenary Finalized Documents — Legislative, Communications, and Petitions tabs
 *
 * Variables supplied by PlenaryReadingController::statusList():
 *   $documents               array   (legislative tab)
 *   $communicationDocuments  array   (communications tab)
 *   $tab                     string  ('legislative' | 'communications')
 *   $tabCounts               array   ['legislative', 'communications']
 *   $page                    int
 *   $totalPages              int
 *   $total                   int
 *   $search                  string
 *   $success                 string|null
 *   $error                   string|null
 */

$documents              = $documents              ?? [];
$communicationDocuments = $communicationDocuments ?? [];
$tab                    = $tab                    ?? 'legislative';
$tabCounts              = $tabCounts              ?? ['legislative' => 0, 'communications' => 0];
$page                   = $page                   ?? 1;
$totalPages             = $totalPages             ?? 1;
$total                  = $total                  ?? 0;
$search                 = $search                 ?? '';
$documentTypeId         = $documentTypeId         ?? 0;
$perPage                = $perPage                ?? 20;
$page                   = max(1, (int) $page);
$totalPages             = max(1, (int) $totalPages);
$firstRecord            = $total > 0 ? (($page - 1) * $perPage) + 1 : 0;
$lastRecord             = min($page * $perPage, $total);
$tabCounts['petitions'] = $tabCounts['petitions'] ?? 0;
$hasStatusListFilters = $search !== '' || ($tab === 'legislative' && $documentTypeId > 0);
$listTitle = $tab === 'communications'
    ? 'Finalized Communications'
    : ($tab === 'petitions' ? 'Finalized Petitions' : 'Finalized Documents');

$headerTitle = $headerTitle ?? 'Documents';
ob_start();

function slTabUrl(string $targetTab, string $search = ''): string {
    $qs = 'tab=' . $targetTab;
    if ($search !== '') { $qs .= '&search=' . urlencode($search); }
    return BASE_URL . '/plenary/status-list?' . $qs;
}

function slPageUrl(string $tab, int $pageNum, string $search, int $documentTypeId = 0): string {
    $qs = 'tab=' . $tab . '&page=' . $pageNum;
    if ($search !== '') { $qs .= '&search=' . urlencode($search); }
    if ($documentTypeId > 0 && $tab === 'legislative') { $qs .= '&document_type_id=' . $documentTypeId; }
    return BASE_URL . '/plenary/status-list?' . $qs;
}

function slDecisionLabel(string $decision): string {
    return match ($decision) {
        'NOTED'              => 'Noted',
        'APPROVED'           => 'Approved for Resolution',
        'REFER_TO_COMMITTEE' => 'Referred to Committee',
        default              => $decision,
    };
}
?>

<div class="space-y-6">

    <?php if (!empty($success ?? null)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($error ?? null)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Header -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-5 px-6 py-7 sm:px-8 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-3xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100">Plenary · Legislative Workflow</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">Finalized Documents</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100">Browse finalized legislative documents, communications, and petitions.</p>
            </div>
            <div class="flex items-center gap-3 border-t border-white/15 pt-4 lg:border-l lg:border-t-0 lg:pl-6 lg:pt-0">
                <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-300 ring-4 ring-emerald-300/20"></span>
                <div>
                    <p class="text-xs font-medium text-white">Finalized records</p>
                    <p class="mt-0.5 text-xs text-blue-100/80"><?= htmlspecialchars(date('l, F j, Y')) ?></p>
                </div>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <!-- At a glance -->
    <section>
        <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-primary">At a glance</p>
                <h2 class="mt-1 text-xl font-semibold text-gray-900">Finalized records</h2>
            </div>
            <p class="text-xs text-gray-500">Records by document category</p>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <?php foreach ([
                ['label' => 'Legislative Documents', 'count' => $tabCounts['legislative'], 'accent' => 'bg-emerald-500', 'icon' => 'text-emerald-600 bg-emerald-50'],
                ['label' => 'Communications', 'count' => $tabCounts['communications'], 'accent' => 'bg-blue-500', 'icon' => 'text-blue-600 bg-blue-50'],
                ['label' => 'Petitions', 'count' => $tabCounts['petitions'], 'accent' => 'bg-violet-500', 'icon' => 'text-violet-600 bg-violet-50'],
            ] as $stat): ?>
                <article class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <span class="absolute inset-x-0 top-0 h-1 <?= $stat['accent'] ?>"></span>
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm text-gray-500"><?= htmlspecialchars($stat['label']) ?></p>
                            <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format((int) $stat['count']) ?></p>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl <?= $stat['icon'] ?>">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-[11px] text-gray-400">Finalized records in this category</p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Tabs -->
    <section>
        <div class="border-b border-gray-200">
            <nav class="-mb-px flex flex-nowrap gap-6 overflow-x-auto overscroll-x-contain" aria-label="Finalized documents tabs">
                <?php
                $tabs = [
                    'legislative'    => ['label' => 'Legislative Documents', 'count' => $tabCounts['legislative']],
                    'communications' => ['label' => 'Communications',        'count' => $tabCounts['communications']],
                    'petitions'      => ['label' => 'Petitions',             'count' => $tabCounts['petitions'] ?? 0],
                ];
                foreach ($tabs as $tabKey => $tabInfo):
                    $isActive = ($tab === $tabKey);
                ?>
                <a href="<?= slTabUrl($tabKey, $search) ?>"
                   class="<?= $isActive ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' ?>
                          inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium transition">
                    <?= htmlspecialchars($tabInfo['label']) ?>
                    <span class="inline-flex min-w-6 items-center justify-center rounded-full px-2 py-0.5 text-xs font-semibold
                                 <?= $isActive ? 'bg-primary/10 text-primary' : 'bg-gray-100 text-gray-600' ?>">
                        <?= number_format($tabInfo['count']) ?>
                    </span>
                </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </section>

    <!-- List -->
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <!-- List heading and filters -->
        <div class="flex min-w-0 flex-col gap-4 border-b border-gray-100 px-5 py-5 md:px-6 xl:flex-row xl:items-center xl:justify-between">
            <div class="min-w-0">
                <h2 class="text-base font-semibold text-gray-900"><?= htmlspecialchars($listTitle) ?></h2>
                <p class="mt-1 text-xs text-gray-500">
                    <?php if ($total > 0): ?>
                        Showing <?= number_format($firstRecord) ?>–<?= number_format($lastRecord) ?> of <?= number_format($total) ?> records
                    <?php else: ?>
                        No records found
                    <?php endif; ?>
                </p>
            </div>
            <form method="GET" action="<?= BASE_URL ?>/plenary/status-list"
                  class="hidden w-full min-w-0 items-center justify-end gap-2 xl:flex xl:flex-1">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                <div class="relative w-full min-w-0 flex-none xl:flex-1" style="max-width: 360px;">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <label class="sr-only" for="status-list-desktop-search">Search finalized records</label>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                           id="status-list-desktop-search" placeholder="Search tracking #, subject, type, or document number"
                           class="block w-full min-w-0 rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm
                                  text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none
                                  focus:ring-2 focus:ring-primary/20">
                </div>
                <?php if ($tab === 'legislative'): ?>
                    <label class="sr-only" for="status-list-desktop-document-type">Document type</label>
                    <select id="status-list-desktop-document-type" name="document_type_id"
                            class="w-48 min-w-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700
                                   focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="0">All document types</option>
                        <?php foreach ($legislativeDocumentTypes as $documentType): ?>
                            <option value="<?= (int) $documentType['id'] ?>"
                                <?= (int) $documentType['id'] === (int) $documentTypeId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($documentType['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <button type="submit" class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                    Filter
                </button>
                <?php if ($hasStatusListFilters): ?>
                    <a href="<?= slTabUrl($tab) ?>"
                       class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                        Clear
                    </a>
                <?php endif; ?>
            </form>

            <div class="flex min-w-0 items-center gap-2 xl:hidden">
                <form method="GET" action="<?= BASE_URL ?>/plenary/status-list" class="relative min-w-0 flex-1">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                    <?php if ($tab === 'legislative'): ?>
                        <input type="hidden" name="document_type_id" value="<?= (int) $documentTypeId ?>">
                    <?php endif; ?>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <label class="sr-only" for="status-list-mobile-search">Search finalized records</label>
                    <input type="search" id="status-list-mobile-search" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search tracking #, subject, or document number"
                           class="block w-full min-w-0 rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </form>
                <?php if ($tab === 'legislative'): ?>
                    <button type="button" data-inbox-filter-target="#status-list-filter-sheet"
                            aria-label="Open filters" aria-haspopup="dialog"
                            class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M6 12h12m-9 8h6"/>
                        </svg>
                        <?php if ($documentTypeId > 0): ?>
                            <span class="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary"></span>
                        <?php endif; ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($tab === 'legislative'): ?>
            <div id="status-list-filter-sheet" class="fixed inset-0 z-50 hidden xl:hidden">
                <button type="button" class="inbox-filter-backdrop absolute inset-0 bg-gray-950/40" aria-label="Close filters"></button>
                <form method="GET" action="<?= BASE_URL ?>/plenary/status-list"
                      class="absolute inset-x-0 bottom-0 rounded-t-2xl bg-white p-5 shadow-2xl">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-semibold text-gray-900">Filters</h3>
                        <button type="button" class="inbox-filter-close text-sm text-gray-500">Close</button>
                    </div>
                    <label for="status-list-mobile-document-type" class="mb-1 block text-xs font-medium text-gray-600">Document type</label>
                    <select id="status-list-mobile-document-type" name="document_type_id"
                            class="mb-4 w-full rounded-lg border border-gray-200 bg-white px-3 py-3 text-sm text-gray-700">
                        <option value="0">All document types</option>
                        <?php foreach ($legislativeDocumentTypes as $documentType): ?>
                            <option value="<?= (int) $documentType['id'] ?>"
                                <?= (int) $documentType['id'] === (int) $documentTypeId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($documentType['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-white">Apply filters</button>
                        <?php if ($hasStatusListFilters): ?>
                            <a href="<?= slTabUrl($tab) ?>"
                               class="rounded-lg border border-gray-200 px-4 py-3 text-center text-sm font-medium text-gray-700">
                                Clear
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <?php require __DIR__ . '/../../partials/inbox-mobile-filter-script.php'; ?>
        <?php endif; ?>

        <?php if ($tab === 'communications'): ?>
        <!-- ── Communications Table ──────────────────────────────────────── -->
        <div class="hidden overflow-x-auto 2xl:block">
            <table class="w-full min-w-[1320px] text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3 font-bold">Document Tracking</th>
                        <th class="px-6 py-3 font-bold">Subject Matter / Type</th>
                        <th class="px-6 py-3 font-bold">Decision</th>
                        <th class="px-6 py-3 font-bold">Finalized</th>
                        <th class="px-6 py-3 font-bold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($communicationDocuments)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-gray-700">No finalized Communications yet.</p>
                                <p class="mt-1 text-xs text-gray-500">Communications approved at First Reading or via adopted committee report will appear here.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($communicationDocuments as $row):
                            $frDecision    = $row['fr_decision'] ?? '';
                            $isAdopted     = !empty($row['adoption_id']);
                            $resNum        = $isAdopted ? ($row['adoption_resolution_number'] ?? '') : ($row['fr_resolution_number'] ?? '');
                            $finalOutputType = $isAdopted
                                ? ($row['adoption_final_output_type'] ?? '')
                                : ($row['fr_final_output_type'] ?? '');
                            $propNum       = $isAdopted ? ($row['adoption_proposed_number']  ?? '') : ($row['fr_proposed_number']  ?? '');
                            $finalizedDate = $row['finalized_at'] ?? null;
                        ?>
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-900"><?= htmlspecialchars($row['tracking_number']) ?></div>
                                    <?php if (!empty($propNum)): ?>
                                        <div class="mt-1 text-xs text-gray-500">Proposed: <span class="font-medium text-gray-700"><?= htmlspecialchars($propNum) ?></span></div>
                                    <?php endif; ?>
                                    <?php if (!empty($resNum)): ?>
                                        <div class="mt-1 text-xs text-gray-500"><?= htmlspecialchars($finalOutputType ?: 'Resolution') ?>: <span class="font-medium text-primary"><?= htmlspecialchars($resNum) ?></span></div>
                                    <?php endif; ?>
                                    <div class="mt-1 text-xs text-gray-500"><?= htmlspecialchars(date('M j, Y', strtotime($row['date_received']))) ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <?php $approvedSubject = $row['adoption_approved_subject_matter'] ?: $row['fr_approved_subject_matter']; ?>
                                    <p class="break-words text-gray-800">
                                        <?= htmlspecialchars($approvedSubject ?: $row['subject_matter']) ?>
                                    </p>
                                    <?php if (!empty($approvedSubject)
                                        && $approvedSubject !== $row['subject_matter']): ?>
                                        <p class="mt-1 max-w-xs line-clamp-2 text-xs text-gray-500">
                                            Original: <?= htmlspecialchars($row['subject_matter']) ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if (!empty($row['document_type_name'])): ?>
                                        <span class="mt-2 inline-flex max-w-full whitespace-normal break-words rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                              style="background-color:<?= htmlspecialchars($row['document_type_badge_color'] ?? '#2563EB') ?>1a;color:<?= htmlspecialchars($row['document_type_badge_color'] ?? '#2563EB') ?>;">
                                            <?= htmlspecialchars($row['document_type_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($isAdopted): ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Adopted Comm. Report</span>
                                    <?php elseif ($frDecision === 'APPROVED'): ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700"><span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>Approved for Resolution</span>
                                    <?php elseif ($frDecision === 'NOTED'): ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Noted</span>
                                        <?php if (!empty($row['communication_category_name'])): ?>
                                            <div class="text-xs text-gray-500 mt-0.5"><?= htmlspecialchars($row['communication_category_name']) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600"><span class="h-1.5 w-1.5 rounded-full bg-gray-400"></span><?= htmlspecialchars(slDecisionLabel($frDecision)) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm font-medium text-emerald-700">
                                    <?= !empty($finalizedDate)
                                        ? htmlspecialchars(date('M j, Y', strtotime($finalizedDate)))
                                        : '<span class="italic text-gray-400">—</span>' ?>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <a href="<?= BASE_URL ?>/plenary/status-list/show?id=<?= (int) $row['document_id'] ?>"
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white
                                              px-3 py-1.5 text-xs font-medium text-gray-700 hover:border-primary
                                              hover:bg-blue-50 hover:text-primary transition">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php elseif ($tab === 'petitions'): ?>
        <!-- ── Petitions Table (Complaints / Administrative Cases) ──────── -->
        <div class="hidden overflow-x-auto 2xl:block">
            <table class="w-full min-w-[1240px] text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3 font-bold">Document Tracking</th>
                        <th class="px-6 py-3 font-bold">Subject Matter / Type</th>
                        <th class="px-6 py-3 font-bold">Decision</th>
                        <th class="px-6 py-3 font-bold">Date Approved</th>
                        <th class="px-6 py-3 font-bold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($petitionsDocuments ?? [])): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-gray-700">No finalized Petitions yet.</p>
                                <p class="mt-1 text-xs text-gray-500">Petitions finalized via Adopted Committee Report will appear here. Noted petitions are on the <a href="<?= BASE_URL ?>/plenary/petitions" class="text-primary underline">Petitions page</a>.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($petitionsDocuments as $row):
                            $typeColor   = $row['document_type_badge_color'] ?? '#2563EB';
                            $statusColor = $row['status_badge_color'] ?? '#6B7280';
                            $frDecision  = $row['fr_decision'] ?? '';
                            $resolutionNo = !empty($row['adoption_resolution_number'])
                                ? $row['adoption_resolution_number'] : '';
                            $finalOutputType = $row['adoption_final_output_type'] ?? '';
                        ?>
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900"><?= htmlspecialchars($row['tracking_number']) ?></div>
                                <?php if (!empty($row['adoption_proposed_number'])): ?>
                                    <div class="mt-1 text-xs text-gray-500">Proposed: <span class="font-medium text-gray-700"><?= htmlspecialchars($row['adoption_proposed_number']) ?></span></div>
                                <?php endif; ?>
                                <?php if (!empty($resolutionNo)): ?>
                                    <div class="mt-1 text-xs text-gray-500"><?= htmlspecialchars($finalOutputType ?: 'Resolution') ?>: <span class="font-medium text-primary"><?= htmlspecialchars($resolutionNo) ?></span></div>
                                <?php endif; ?>
                                <div class="mt-1 text-xs text-gray-500"><?= htmlspecialchars(date('M j, Y', strtotime($row['date_received']))) ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <p class="break-words font-medium text-gray-900"><?= htmlspecialchars($row['adoption_approved_subject_matter'] ?: $row['subject_matter']) ?></p>
                                <?php if (!empty($row['adoption_approved_subject_matter'])
                                    && $row['adoption_approved_subject_matter'] !== $row['subject_matter']): ?>
                                    <p class="mt-1 break-words text-xs text-gray-500">Original: <?= htmlspecialchars($row['subject_matter']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($row['document_type_name'])): ?>
                                    <span class="mt-2 inline-flex max-w-full whitespace-normal break-words rounded-full px-2 py-0.5 text-xs font-semibold"
                                          style="background-color:<?= htmlspecialchars($typeColor) ?>1a;color:<?= htmlspecialchars($typeColor) ?>;">
                                        <?= htmlspecialchars($row['document_type_name']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                <?php if ($frDecision === 'REFER_TO_COMMITTEE'): ?>
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>Adopted Committee Report
                                    </span>
                                <?php elseif ($frDecision === 'NOTED'): ?>
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Noted
                                    </span>
                                <?php else: ?>
                                    <span class="text-xs italic text-gray-400">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                <?php if (!empty($row['finalized_at'])): ?>
                                    <?= htmlspecialchars(date('M j, Y', strtotime($row['finalized_at']))) ?>
                                <?php elseif (!empty($row['adopted_at'])): ?>
                                    <?= htmlspecialchars(date('M j, Y', strtotime($row['adopted_at']))) ?>
                                <?php else: ?>
                                    <span class="text-xs italic text-gray-400">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="<?= BASE_URL ?>/plenary/status-list/show?id=<?= (int) $row['document_id'] ?>"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 transition">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <!-- ── Legislative Documents Table ──────────────────────────────── -->                <div class="hidden overflow-x-auto 2xl:block">
            <table class="w-full table-fixed min-w-[960px] text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="w-[17%] px-3 py-3 font-bold">Document Tracking</th>
                        <th class="w-[29%] px-3 py-3 font-bold">Subject Matter / Type</th>
                        <th class="w-[19%] px-3 py-3 font-bold">Authors / Sponsors</th>
                        <th class="w-[14%] px-3 py-3 font-bold">Reading Dates</th>
                        <th class="w-[10%] px-2 py-3 font-bold">Date Approved</th>
                        <th class="w-[11%] px-2 py-3 font-bold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($documents)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <p class="mt-4 text-sm font-medium text-gray-700">No finalized documents yet.</p>
                                <p class="mt-1 text-xs text-gray-500">Documents approved on Second Reading will appear here.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($documents as $row): ?>
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="px-3 py-4">
                                    <div class="break-words font-semibold text-gray-900"><?= htmlspecialchars($row['tracking_number']) ?></div>
                                    <?php if (!empty($row['approved_no'])): ?>
                                        <div class="mt-1 text-xs text-gray-500">Approved: <span class="font-medium text-primary"><?= htmlspecialchars($row['approved_no']) ?></span></div>
                                    <?php endif; ?>
                                    <?php if (!empty($row['proposed_number'])): ?>
                                        <div class="mt-1 text-xs text-gray-500">Proposed: <span class="font-medium text-gray-700"><?= htmlspecialchars($row['proposed_number']) ?></span></div>
                                    <?php endif; ?>
                                    <div class="mt-1 text-xs text-gray-500"><?= htmlspecialchars(date('M j, Y', strtotime($row['date_received']))) ?></div>
                                </td>
                                <td class="px-3 py-4">
                                    <p class="whitespace-pre-wrap break-words text-gray-900"><?= htmlspecialchars($row['approved_subject_matter'] ?: $row['subject_matter']) ?></p>
                                    <?php if (!empty($row['document_type_name'])): ?>
                                        <span class="mt-2 inline-flex max-w-full whitespace-normal break-words rounded-full px-2 py-0.5 text-xs font-semibold"
                                              style="background-color: <?= htmlspecialchars($row['document_type_badge_color'] ?? '#2563EB') ?>1a;
                                                     color: <?= htmlspecialchars($row['document_type_badge_color'] ?? '#2563EB') ?>;">
                                            <?= htmlspecialchars($row['document_type_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-4 text-xs text-gray-700">
                                    <?php if (!empty($row['author_names']) || !empty($row['coauthor_names'])): ?>
                                        <?php foreach ([
                                            ['label' => 'Author', 'names' => $row['author_names'] ?? ''],
                                            ['label' => 'Co-author', 'names' => $row['coauthor_names'] ?? ''],
                                        ] as $authorGroup): ?>
                                            <?php if ($authorGroup['names']): ?>
                                                <p class="mt-1 text-[10px] font-medium uppercase tracking-wide text-gray-400"><?= $authorGroup['label'] ?></p>
                                                <p class="text-xs leading-5 text-gray-700"><?= htmlspecialchars($authorGroup['names']) ?></p>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="italic text-gray-400">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-4 text-xs text-gray-700">
                                    <?php if (!empty($row['first_reading_date'])): ?>
                                        <div><span class="font-medium text-gray-500">1st:</span> <?= htmlspecialchars(date('M j, Y', strtotime($row['first_reading_date']))) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($row['second_reading_date'])): ?>
                                        <div class="mt-1"><span class="font-medium text-gray-500">2nd:</span> <?= htmlspecialchars(date('M j, Y', strtotime($row['second_reading_date']))) ?></div>
                                    <?php endif; ?>
                                    <?php if (empty($row['first_reading_date']) && empty($row['second_reading_date'])): ?>
                                        <span class="italic text-gray-400">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap px-2 py-4 text-xs font-medium text-emerald-700">
                                    <?= !empty($row['date_finalized'])
                                        ? htmlspecialchars(date('M j, Y', strtotime($row['date_finalized'])))
                                        : '<span class="italic text-gray-400">—</span>' ?>
                                </td>
                                <td class="px-2 py-4 text-right whitespace-nowrap">
                                    <a href="<?= BASE_URL ?>/plenary/status-list/show?id=<?= (int) $row['document_id'] ?>"
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white
                                              px-3 py-1.5 text-xs font-medium text-gray-700 hover:border-primary
                                              hover:bg-blue-50 hover:text-primary transition">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <div class="divide-y divide-gray-100 2xl:hidden">
            <?php if ($tab === 'communications'): ?>
                <?php if (empty($communicationDocuments)): ?>
                    <div class="px-5 py-12 text-center">
                        <p class="text-sm font-medium text-gray-700">No finalized Communications yet.</p>
                        <p class="mt-1 text-xs text-gray-500">Communications approved at First Reading or via adopted committee report will appear here.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($communicationDocuments as $row):
                        $frDecision = $row['fr_decision'] ?? '';
                        $isAdopted = !empty($row['adoption_id']);
                        $approvedSubject = $row['adoption_approved_subject_matter'] ?: $row['fr_approved_subject_matter'];
                        $resNum = $isAdopted ? ($row['adoption_resolution_number'] ?? '') : ($row['fr_resolution_number'] ?? '');
                        $finalOutputType = $isAdopted
                            ? ($row['adoption_final_output_type'] ?? '')
                            : ($row['fr_final_output_type'] ?? '');
                        $propNum = $isAdopted ? ($row['adoption_proposed_number'] ?? '') : ($row['fr_proposed_number'] ?? '');
                        $finalizedDate = $row['finalized_at'] ?? null;
                        if ($isAdopted) {
                            $decisionLabel = 'Adopted Comm. Report';
                            $decisionClass = 'bg-emerald-50 text-emerald-700';
                            $decisionDot = 'bg-emerald-500';
                        } elseif ($frDecision === 'APPROVED') {
                            $decisionLabel = 'Approved for Resolution';
                            $decisionClass = 'bg-blue-50 text-blue-700';
                            $decisionDot = 'bg-blue-500';
                        } elseif ($frDecision === 'NOTED') {
                            $decisionLabel = 'Noted';
                            $decisionClass = 'bg-emerald-50 text-emerald-700';
                            $decisionDot = 'bg-emerald-500';
                        } else {
                            $decisionLabel = slDecisionLabel($frDecision);
                            $decisionClass = 'bg-gray-100 text-gray-700';
                            $decisionDot = 'bg-gray-400';
                        }
                    ?>
                        <article class="p-5 sm:p-6">
                            <div class="min-w-0">
                                <p class="break-words font-semibold text-gray-900"><?= htmlspecialchars($row['tracking_number']) ?></p>
                                <p class="mt-1 text-xs text-gray-400"><?= htmlspecialchars(date('M j, Y', strtotime($row['date_received']))) ?></p>
                            </div>
                            <p class="mt-4 text-sm font-medium leading-6 text-gray-900"><?= htmlspecialchars($approvedSubject ?: $row['subject_matter']) ?></p>
                            <?php if (!empty($approvedSubject) && $approvedSubject !== $row['subject_matter']): ?>
                                <p class="mt-1 text-xs leading-5 text-gray-500">Original: <?= htmlspecialchars($row['subject_matter']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($row['document_type_name'])): ?>
                                <span class="mt-2 inline-flex max-w-full whitespace-normal break-words rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                      style="background-color:<?= htmlspecialchars($row['document_type_badge_color'] ?? '#2563EB') ?>1a;color:<?= htmlspecialchars($row['document_type_badge_color'] ?? '#2563EB') ?>;">
                                    <?= htmlspecialchars($row['document_type_name']) ?>
                                </span>
                            <?php endif; ?>
                            <dl class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 border-t border-gray-100 pt-4 sm:grid-cols-2">
                                <div>
                                    <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400"></dt>Decision
                                    <dd class="mt-1">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold <?= $decisionClass ?>">
                                            <span class="h-1.5 w-1.5 rounded-full <?= $decisionDot ?>"></span><?= htmlspecialchars($decisionLabel ?: '—') ?>
                                        </span>
                                        <?php if (!empty($row['communication_category_name'])): ?>
                                            <span class="ml-1 text-xs text-gray-500"><?= htmlspecialchars($row['communication_category_name']) ?></span>
                                        <?php endif; ?>
                                    </dd>
                                </div>
                                <div><dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Proposed No.</dt><dd class="mt-1 text-sm text-gray-700"><?= htmlspecialchars($propNum ?: '—') ?></dd></div>
                                <div>
                                    <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Resolution No.</dt>
                                    <dd class="mt-1 text-sm text-gray-700">
                                        <?php if ($finalOutputType !== ''): ?><span class="mr-1 inline-flex rounded-full bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700"><?= htmlspecialchars(ucfirst(strtolower($finalOutputType))) ?></span><?php endif; ?>
                                        <?= htmlspecialchars($resNum ?: '—') ?>
                                    </dd>
                                </div>
                                <div><dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Finalized</dt><dd class="mt-1 text-sm text-gray-700"><?= $finalizedDate ? htmlspecialchars(date('M j, Y', strtotime($finalizedDate))) : '—' ?></dd></div>
                            </dl>
                            <div class="mt-4 flex justify-end border-t border-gray-100 pt-3">
                                <a href="<?= BASE_URL ?>/plenary/status-list/show?id=<?= (int) $row['document_id'] ?>"
                                   class="inline-flex max-w-56 items-center justify-center gap-1.5 whitespace-normal rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-center text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>View</span>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php elseif ($tab === 'petitions'): ?>
                <?php if (empty($petitionsDocuments ?? [])): ?>
                    <div class="px-5 py-12 text-center">
                        <p class="text-sm font-medium text-gray-700">No finalized Petitions yet.</p>
                        <p class="mt-1 text-xs text-gray-500">Petitions finalized via Adopted Committee Report will appear here. Noted petitions are on the <a href="<?= BASE_URL ?>/plenary/petitions" class="text-primary underline">Petitions page</a>.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($petitionsDocuments as $row):
                        $frDecision = $row['fr_decision'] ?? '';
                        $resolutionNo = $row['adoption_resolution_number'] ?? '';
                        $finalOutputType = $row['adoption_final_output_type'] ?? '';
                        $typeColor = $row['document_type_badge_color'] ?? '#2563EB';
                        if ($frDecision === 'REFER_TO_COMMITTEE') {
                            $decisionLabel = 'Adopted Committee Report';
                            $decisionClass = 'bg-indigo-50 text-indigo-700';
                            $decisionDot = 'bg-indigo-500';
                        } elseif ($frDecision === 'NOTED') {
                            $decisionLabel = 'Noted';
                            $decisionClass = 'bg-emerald-50 text-emerald-700';
                            $decisionDot = 'bg-emerald-500';
                        } else {
                            $decisionLabel = '—';
                            $decisionClass = 'bg-gray-100 text-gray-600';
                            $decisionDot = 'bg-gray-400';
                        }
                    ?>
                        <article class="p-5 sm:p-6">
                            <div class="min-w-0">
                                <p class="break-words font-semibold text-gray-900"><?= htmlspecialchars($row['tracking_number']) ?></p>
                                <p class="mt-1 text-xs text-gray-400"><?= htmlspecialchars(date('M j, Y', strtotime($row['date_received']))) ?></p>
                            </div>
                            <p class="mt-4 text-sm font-medium leading-6 text-gray-900"><?= htmlspecialchars($row['adoption_approved_subject_matter'] ?: $row['subject_matter']) ?></p>
                            <?php if (!empty($row['adoption_approved_subject_matter']) && $row['adoption_approved_subject_matter'] !== $row['subject_matter']): ?>
                                <p class="mt-1 text-xs leading-5 text-gray-500">Original: <?= htmlspecialchars($row['subject_matter']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($row['document_type_name'])): ?>
                                <span class="mt-2 inline-flex max-w-full whitespace-normal break-words rounded-full px-2.5 py-0.5 text-xs font-medium"
                                      style="background-color: <?= htmlspecialchars($typeColor) ?>14; color: <?= htmlspecialchars($typeColor) ?>;">
                                    <?= htmlspecialchars($row['document_type_name']) ?>
                                </span>
                            <?php endif; ?>
                            <dl class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 border-t border-gray-100 pt-4 sm:grid-cols-2">
                                <div>
                                    <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Decision</dt>
                                    <dd class="mt-1"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold <?= $decisionClass ?>"><span class="h-1.5 w-1.5 rounded-full <?= $decisionDot ?>"></span><?= htmlspecialchars($decisionLabel) ?></span></dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Resolution No.</dt>
                                    <dd class="mt-1 text-sm text-gray-700">
                                        <?php if ($finalOutputType !== ''): ?><span class="mr-1 inline-flex rounded-full bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700"><?= htmlspecialchars(ucfirst(strtolower($finalOutputType))) ?></span><?php endif; ?>
                                        <?= htmlspecialchars($resolutionNo ?: '—') ?>
                                        <?php if (!empty($row['adoption_proposed_number'])): ?><span class="mt-1 block text-xs text-gray-400">Proposed: <?= htmlspecialchars($row['adoption_proposed_number']) ?></span><?php endif; ?>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Date Approved</dt>
                                    <dd class="mt-1 text-sm text-gray-700">
                                        <?php if (!empty($row['finalized_at'])): ?>
                                            <?= htmlspecialchars(date('M j, Y', strtotime($row['finalized_at']))) ?>
                                        <?php elseif (!empty($row['adopted_at'])): ?>
                                            <?= htmlspecialchars(date('M j, Y', strtotime($row['adopted_at']))) ?>
                                        <?php else: ?>—<?php endif; ?>
                                    </dd>
                                </div>
                            </dl>
                            <div class="mt-4 flex justify-end border-t border-gray-100 pt-3">
                                <a href="<?= BASE_URL ?>/plenary/status-list/show?id=<?= (int) $row['document_id'] ?>"
                                   class="inline-flex max-w-56 items-center justify-center gap-1.5 whitespace-normal rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-center text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>View</span>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php else: ?>
                <?php if (empty($documents)): ?>
                    <div class="px-5 py-12 text-center">
                        <p class="text-sm font-medium text-gray-700">No finalized documents yet.</p>
                        <p class="mt-1 text-xs text-gray-500">Documents approved on Second Reading will appear here.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($documents as $row):
                        $typeColor = $row['document_type_badge_color'] ?? '#2563EB';
                    ?>
                        <article class="p-5 sm:p-6">
                            <div class="min-w-0">
                                <p class="break-words font-semibold text-gray-900"><?= htmlspecialchars($row['tracking_number']) ?></p>
                                <p class="mt-1 text-xs text-gray-400"><?= htmlspecialchars(date('M j, Y', strtotime($row['date_received']))) ?></p>
                            </div>
                            <p class="mt-4 whitespace-pre-wrap break-words text-sm font-medium leading-6 text-gray-900"><?= htmlspecialchars($row['approved_subject_matter'] ?: $row['subject_matter']) ?></p>
                            <?php if (!empty($row['document_type_name'])): ?>
                                <span class="mt-2 inline-flex max-w-full whitespace-normal break-words rounded-full px-2.5 py-0.5 text-xs font-medium"
                                      style="background-color: <?= htmlspecialchars($typeColor) ?>14; color: <?= htmlspecialchars($typeColor) ?>;">
                                    <?= htmlspecialchars($row['document_type_name']) ?>
                                </span>
                            <?php endif; ?>
                            <dl class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 border-t border-gray-100 pt-4 sm:grid-cols-2">
                                <div>
                                    <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Approved No.</dt>
                                    <dd class="mt-1 text-sm font-semibold text-primary"><?= htmlspecialchars($row['approved_no'] ?: '—') ?></dd>
                                </div>
                                <div><dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Authors / Sponsors</dt><dd class="mt-1 text-sm text-gray-700"><?= htmlspecialchars(trim(($row['author_names'] ?? '') . (!empty($row['coauthor_names']) ? ' | Co-author: ' . $row['coauthor_names'] : '')) ?: '—') ?></dd></div>
                                <div>
                                    <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Reading Dates</dt>
                                    <dd class="mt-1 text-sm text-gray-700">
                                        <?php if (!empty($row['first_reading_date'])): ?>
                                            <div><span class="font-medium text-gray-500">1st:</span> <?= htmlspecialchars(date('M j, Y', strtotime($row['first_reading_date']))) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($row['second_reading_date'])): ?>
                                            <div class="mt-1"><span class="font-medium text-gray-500">2nd:</span> <?= htmlspecialchars(date('M j, Y', strtotime($row['second_reading_date']))) ?></div>
                                        <?php endif; ?>
                                        <?php if (empty($row['first_reading_date']) && empty($row['second_reading_date'])): ?>—<?php endif; ?>
                                    </dd>
                                </div>
                                <div><dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Date Approved</dt><dd class="mt-1 text-sm font-medium text-emerald-700"><?= !empty($row['date_finalized']) ? htmlspecialchars(date('M j, Y', strtotime($row['date_finalized']))) : '—' ?></dd></div>
                            </dl>
                            <?php if (!empty($row['proposed_number'])): ?>
                                <p class="mt-3 text-xs text-gray-500">Proposed: <?= htmlspecialchars($row['proposed_number']) ?></p>
                            <?php endif; ?>
                            <div class="mt-4 flex justify-end border-t border-gray-100 pt-3">
                                <a href="<?= BASE_URL ?>/plenary/status-list/show?id=<?= (int) $row['document_id'] ?>"
                                   class="inline-flex max-w-56 items-center justify-center gap-1.5 whitespace-normal rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-center text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>View</span>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-6 py-4 sm:flex-row">
            <p class="text-xs text-gray-500">
                Showing page <span class="font-medium text-gray-700"><?= $page ?></span> of
                <span class="font-medium text-gray-700"><?= $totalPages ?></span>
                (<?= number_format($total) ?> total records)
            </p>
            <nav class="flex items-center gap-1" aria-label="Finalized documents pagination">
                <?php if ($page > 1): ?>
                    <a href="<?= slPageUrl($tab, $page - 1, $search, $documentTypeId) ?>"
                       class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                        Prev
                    </a>
                <?php endif; ?>

                <?php
                $startPage = max(1, $page - 2);
                $endPage   = min($totalPages, $page + 2);
                for ($i = $startPage; $i <= $endPage; $i++):
                ?>
                    <a href="<?= slPageUrl($tab, $i, $search, $documentTypeId) ?>"
                       <?= $i === $page ? 'aria-current="page"' : '' ?>
                       class="rounded-lg border px-3 py-1.5 text-sm font-medium transition <?= $i === $page
                           ? 'border-primary bg-primary text-white'
                           : 'border-gray-200 text-gray-700 hover:bg-gray-50' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= slPageUrl($tab, $page + 1, $search, $documentTypeId) ?>"
                       class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                        Next
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </section>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
