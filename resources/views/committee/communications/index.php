<?php
/**
 * Committee Communications — Index / Listing
 *
 * Variables supplied by CommitteeCommunicationsController::index():
 *   $communications      array   committee_communications rows with document joins
 *   $page                int
 *   $totalPages          int
 *   $total               int     total rows matching current filter
 *   $search              string
 *   $tab                 string  active|completed_terminated
 *   $tabCounts           array   counts for active and Completed/Terminated tabs
 *   $totalCommunications int     all communications created by this user (unfiltered)
 *   $success             string|null
 *   $error               string|null
 *   $errors              array
 */

$communications      = $communications      ?? [];
$page                = $page                ?? 1;
$totalPages          = $totalPages          ?? 1;
$total               = $total               ?? 0;
$search              = $search              ?? '';
$status              = $status              ?? 0;
$statusOptions       = $statusOptions       ?? [];
$tab                 = $tab                 ?? 'active';
$tabCounts           = $tabCounts           ?? ['active' => 0, 'completed_terminated' => 0];
$totalCommunications = $totalCommunications ?? 0;

function committeeCommunicationsUrl(string $tab, string $search = '', int $page = 1, int $status = 0): string
{
    $params = [];
    if ($tab !== 'active') {
        $params['tab'] = $tab;
    }
    if ($search !== '') {
        $params['search'] = $search;
    }
    if ($page > 1) {
        $params['page'] = $page;
    }
    if ($status > 0) {
        $params['status'] = $status;
    }

    return BASE_URL . '/committee/communications'
        . ($params ? '?' . http_build_query($params) : '');
}

$headerTitle = $headerTitle ?? 'Communications';
ob_start();
?>

<div class="space-y-6">

    <!-- Page header ---------------------------------------------------------->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-6 px-5 py-7 sm:px-8 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-3xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100">Committee · Communications</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    Communications
                </h1>
                <p class="mt-2 max-w-xl text-sm leading-6 text-blue-100">
                    Communication documents you have logged for Committee review, hearing, and reporting.
                </p>
            </div>
            <div class="flex items-center gap-3 border-t border-white/15 pt-4 lg:border-l lg:border-t-0 lg:pl-6 lg:pt-0">
                <span class="h-2.5 w-2.5 shrink-0 rounded-full ring-4
                             <?= $tab === 'completed_terminated'
                                 ? 'bg-slate-200 ring-slate-200/30'
                                 : 'bg-emerald-400 ring-emerald-400/30' ?>"></span>
                <div>
                    <p class="text-xs font-medium text-white">
                        <?= $tab === 'completed_terminated' ? 'Completed/Terminated' : 'In progress' ?>
                    </p>
                    <p class="mt-0.5 text-xs text-blue-100/80">
                        <?= number_format($totalCommunications) ?> total communication<?= $totalCommunications !== 1 ? 's' : '' ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <!-- Communications status tabs ------------------------------------------>
    <section>
        <div class="border-b border-gray-200">
            <nav class="-mb-px flex gap-6 overflow-x-auto" aria-label="Communication status tabs">
                <?php
                $communicationTabs = [
                    'active' => ['label' => 'In Progress', 'count' => (int) ($tabCounts['active'] ?? 0)],
                    'completed_terminated' => [
                        'label' => 'Completed/Terminated',
                        'count' => (int) ($tabCounts['completed_terminated'] ?? 0),
                    ],
                ];
                foreach ($communicationTabs as $key => $config):
                    $isActiveTab = $tab === $key;
                ?>
                    <a href="<?= htmlspecialchars(committeeCommunicationsUrl($key, $search, 1, (int) $status)) ?>"
                       class="<?= $isActiveTab
                           ? 'border-primary text-primary'
                           : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' ?>
                              whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium transition"
                       <?= $isActiveTab ? 'aria-current="page"' : '' ?>>
                        <?= htmlspecialchars($config['label']) ?>
                        <?php if ($config['count'] > 0): ?>
                            <span class="ml-2 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold
                                         <?= $isActiveTab ? 'bg-primary text-white' : 'bg-gray-100 text-gray-700' ?>">
                                <?= number_format($config['count']) ?>
                            </span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </section>

    <!-- Communications list card --------------------------------------------->
    <section id="committee-communications-list" class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <!-- Toolbar: title and responsive search/filter controls -->
        <div class="flex min-w-0 flex-col gap-4 border-b border-gray-100 px-5 py-5 md:px-6 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h2 class="font-semibold text-gray-900">Communications List</h2>
                <p class="mt-1 text-xs text-gray-500">
                    <?php if ($search !== ''): ?>
                        <?= $total ?> result<?= $total !== 1 ? 's' : '' ?> for
                        "<span class="font-medium text-gray-700"><?= htmlspecialchars($search) ?></span>"
                    <?php else: ?>
                        <?= $total ?> communication<?= $total !== 1 ? 's' : '' ?>
                    <?php endif; ?>
                </p>
            </div>
            <form method="GET" action="<?= BASE_URL ?>/committee/communications"
                  class="hidden w-full min-w-0 items-center justify-end gap-2 xl:flex xl:flex-1">
                <?php if ($tab !== 'active'): ?>
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                <?php endif; ?>
                <div class="relative w-full min-w-0 flex-none" style="max-width: 320px;">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text"
                           name="search"
                           value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search tracking no., subject, sender…"
                           class="block w-full min-w-0 rounded-lg border border-gray-200 bg-white py-2.5 pl-9 pr-3 text-sm
                                  text-gray-800 placeholder-gray-400
                                  focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <select name="status" aria-label="Filter by status"
                        class="w-48 shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-700
                               focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="0">All statuses</option>
                    <?php foreach ($statusOptions as $option): ?>
                        <option value="<?= (int) $option['id'] ?>"
                            <?= (int) $status === (int) $option['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($option['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit"
                        class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium
                               text-gray-700 transition hover:bg-gray-50">
                    Filter
                </button>
                <?php if ($search !== '' || (int) $status > 0): ?>
                    <a href="<?= htmlspecialchars(committeeCommunicationsUrl($tab)) ?>"
                       class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium
                              text-gray-700 transition hover:bg-gray-50 text-center">
                        Clear filters
                    </a>
                <?php endif; ?>
            </form>

            <button type="button" data-inbox-filter-target="#committee-communications-filter-sheet"
                    aria-label="Open communication filters" aria-haspopup="dialog"
                    class="relative inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50 xl:hidden">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M6 12h12m-9 8h6"/>
                </svg>
                Filter
                <?php if ($search !== '' || (int) $status > 0): ?>
                    <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-primary" aria-hidden="true"></span>
                <?php endif; ?>
            </button>
        </div>

        <div id="committee-communications-filter-sheet" class="fixed inset-0 z-50 hidden xl:hidden">
            <button type="button" class="inbox-filter-backdrop absolute inset-0 bg-gray-950/40" aria-label="Close communication filters"></button>
            <form method="GET" action="<?= BASE_URL ?>/committee/communications"
                  role="dialog" aria-modal="true" aria-labelledby="committee-communications-filter-title"
                  class="absolute inset-x-0 bottom-0 rounded-t-2xl bg-white p-5 shadow-2xl">
                <?php if ($tab !== 'active'): ?>
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                <?php endif; ?>
                <div class="mb-4 flex items-center justify-between">
                    <h3 id="committee-communications-filter-title" class="font-semibold text-gray-900">Filter communications</h3>
                    <button type="button" class="inbox-filter-close rounded-lg px-3 py-2 text-sm text-gray-600 hover:bg-gray-100">Close</button>
                </div>
                <label for="mobileCommunicationSearch" class="mb-1 block text-sm font-medium text-gray-700">Tracking number, subject, or sender</label>
                <input id="mobileCommunicationSearch" type="search" name="search" value="<?= htmlspecialchars($search) ?>"
                       placeholder="Search communications…"
                       class="mb-3 block w-full rounded-lg border border-gray-200 px-3 py-3 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                <label for="mobileCommunicationStatus" class="mb-1 block text-sm font-medium text-gray-700">Status</label>
                <select id="mobileCommunicationStatus" name="status"
                        class="mb-3 block w-full rounded-lg border border-gray-200 bg-white px-3 py-3 text-sm text-gray-700
                               focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="0">All statuses</option>
                    <?php foreach ($statusOptions as $option): ?>
                        <option value="<?= (int) $option['id'] ?>"
                            <?= (int) $status === (int) $option['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($option['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="w-full rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-white transition hover:bg-primary-hover">
                    Apply Filters
                </button>
                <?php if ($search !== '' || (int) $status > 0): ?>
                    <a href="<?= htmlspecialchars(committeeCommunicationsUrl($tab)) ?>"
                       class="mt-2 block w-full rounded-lg border border-gray-200 px-4 py-3 text-center text-sm font-medium text-gray-700">
                        Clear filters
                    </a>
                <?php endif; ?>
            </form>
        </div>
        <?php require __DIR__ . '/../../partials/inbox-mobile-filter-script.php'; ?>

        <!-- Table ------------------------------------------------------------>
        <div class="hidden overflow-x-auto xl:block">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3 font-medium">Tracking No.</th>
                        <th class="px-6 py-3 font-medium">Subject</th>
                        <th class="px-6 py-3 font-medium">Sender</th>
                        <th class="px-6 py-3 font-medium">Date Logged</th>
                        <th class="px-6 py-3 font-medium">Status</th>
                        <th class="px-6 py-3 font-medium">Progress</th>
                        <th class="px-6 py-3 font-medium text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">

                    <?php if (empty($communications)): ?>
                        <!-- Empty state (in-table) -->
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                              d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0
                                                 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <?php if ($search !== '' || (int) $status > 0): ?>
                                    <p class="mt-4 text-sm font-medium text-gray-700">No communications match these filters.</p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Try changing or clearing the search and status filters.
                                        <a href="<?= htmlspecialchars(committeeCommunicationsUrl($tab)) ?>"
                                           class="text-primary hover:underline">Clear filters</a>
                                    </p>
                                <?php else: ?>
                                    <p class="mt-4 text-sm font-medium text-gray-700">
                                        <?= $tab === 'completed_terminated'
                                            ? 'No Completed/Terminated communications.'
                                            : 'No communications in progress.' ?>
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        <?= $tab === 'completed_terminated'
                                            ? 'Communications with this hearing outcome will appear here.'
                                            : 'Communications with a recorded hearing outcome continue on the Hearings page.' ?>
                                    </p>
                                    <?php if ($tab === 'active'): ?>
                                        <a href="<?= BASE_URL ?>/committee/inbox"
                                           class="mt-5 inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2
                                                  text-sm font-semibold text-white hover:bg-blue-700 transition">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2
                                                         2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414
                                                         2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414
                                                         -2.414A1 1 0 006.586 13H4"/>
                                            </svg>
                                            Go to Inbox
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php else: ?>
                        <?php foreach ($communications as $comm):
                            $hasAgenda  = !empty($comm['agenda_id']);
                            $hasHearing = !empty($comm['hearing_id']);
                            $step       = 1 + (int)$hasAgenda + (int)$hasHearing;
                            $sBadge     = $comm['status_badge_color'] ?? '#2563EB';
                        ?>
                            <tr class="hover:bg-gray-50/50 transition">

                                <!-- Tracking number -->
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="font-sans text-sm font-semibold text-black">
                                        <?= htmlspecialchars($comm['tracking_number'] ?? '') ?>
                                    </span>
                                </td>

                                <!-- Subject + document-type badge -->
                                <td class="px-6 py-4 max-w-xs">
                                    <div class="font-medium text-gray-900 truncate"
                                         title="<?= htmlspecialchars($comm['subject'] ?? '') ?>">
                                        <?= htmlspecialchars(mb_strimwidth($comm['subject'] ?? '', 0, 60, '…')) ?>
                                    </div>
                                    <?php if (!empty($comm['document_type_name'])): ?>
                                        <?php $dtBadge = $comm['document_type_badge_color'] ?? '#2563EB'; ?>
                                        <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                              style="background-color:<?= htmlspecialchars($dtBadge) ?>1a;
                                                     color:<?= htmlspecialchars($dtBadge) ?>;">
                                            <?= htmlspecialchars($comm['document_type_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Sender -->
                                <td class="px-6 py-4 max-w-[200px]">
                                    <div class="truncate text-gray-600"
                                         title="<?= htmlspecialchars($comm['sender_details'] ?? '') ?>">
                                        <?= htmlspecialchars(mb_strimwidth($comm['sender_details'] ?? '', 0, 50, '…')) ?>
                                    </div>
                                </td>

                                <!-- Date logged -->
                                <td class="whitespace-nowrap px-6 py-4 text-gray-600">
                                    <?= htmlspecialchars(
                                        !empty($comm['date_logged'])
                                            ? date('M j, Y', strtotime($comm['date_logged']))
                                            : '—'
                                    ) ?>
                                </td>

                                <!-- Document status badge -->
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                          style="background-color:<?= htmlspecialchars($sBadge) ?>1a;
                                                 color:<?= htmlspecialchars($sBadge) ?>;">
                                        <?= htmlspecialchars($comm['status'] ?? '—') ?>
                                    </span>
                                </td>

                                <!-- Three-step workflow progress indicator -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-1" title="Step <?= $step ?> of 3">
                                        <?php
                                        $stepLabels = ['Logged', 'Agenda', 'Hearing'];
                                        foreach ($stepLabels as $i => $label):
                                            $done = $i < $step;
                                        ?>
                                            <div class="group relative">
                                                <div class="h-2.5 w-2.5 rounded-full transition
                                                            <?= $done ? 'bg-primary' : 'bg-gray-200' ?>">
                                                </div>
                                                <span class="pointer-events-none absolute -top-7 left-1/2 -translate-x-1/2
                                                             whitespace-nowrap rounded bg-gray-800 px-1.5 py-0.5
                                                             text-xs text-white opacity-0 group-hover:opacity-100 transition">
                                                    <?= $label ?>
                                                </span>
                                            </div>
                                            <?php if ($i < 2): ?>
                                                <div class="h-px w-3 <?= ($i + 1 < $step) ? 'bg-primary/40' : 'bg-gray-200' ?>"></div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                        <span class="ml-2 text-xs text-gray-400"><?= $step ?>/3</span>
                                    </div>
                                </td>

                                <!-- View action -->
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <a href="<?= BASE_URL ?>/committee/communications/show?id=<?= (int)$comm['id'] ?>"
                                       class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                       title="View communication" aria-label="View communication">
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943
                                                     9.542 7-1.274 4.057-5.064 7-9.542 7-4.477
                                                     0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span class="text-xs font-medium">View</span>
                                    </a>
                                </td>

                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                </tbody>
            </table>
        </div>

        <div class="space-y-3 p-4 xl:hidden">
            <?php if (empty($communications)): ?>
                <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-5 py-10 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-white text-gray-400 shadow-sm">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0
                                     002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <?php if ($search !== '' || (int) $status > 0): ?>
                        <p class="mt-4 text-sm font-medium text-gray-700">No communications match these filters.</p>
                        <p class="mt-1 text-xs text-gray-500">
                            Try changing or clearing the search and status filters.
                            <a href="<?= htmlspecialchars(committeeCommunicationsUrl($tab)) ?>" class="text-primary hover:underline">Clear filters</a>
                        </p>
                    <?php else: ?>
                        <p class="mt-4 text-sm font-medium text-gray-700">
                            <?= $tab === 'completed_terminated'
                                ? 'No Completed/Terminated communications.'
                                : 'No communications in progress.' ?>
                        </p>
                        <p class="mt-1 text-xs text-gray-500">
                            <?= $tab === 'completed_terminated'
                                ? 'Communications with this hearing outcome will appear here.'
                                : 'Communications with a recorded hearing outcome continue on the Hearings page.' ?>
                        </p>
                        <?php if ($tab === 'active'): ?>
                            <a href="<?= BASE_URL ?>/committee/inbox"
                               class="mt-4 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-hover">
                                Go to Inbox
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php foreach ($communications as $comm):
                    $hasAgenda  = !empty($comm['agenda_id']);
                    $hasHearing = !empty($comm['hearing_id']);
                    $step       = 1 + (int)$hasAgenda + (int)$hasHearing;
                    $sBadge     = $comm['status_badge_color'] ?? '#2563EB';
                ?>
                    <article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Tracking number</p>
                                <p class="mt-1 break-words font-sans text-sm font-semibold text-black">
                                    <?= htmlspecialchars($comm['tracking_number'] ?? '') ?>
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Logged <?= htmlspecialchars(
                                        !empty($comm['date_logged'])
                                            ? date('M j, Y', strtotime($comm['date_logged']))
                                            : '—'
                                    ) ?>
                                </p>
                            </div>
                            <span class="inline-flex max-w-full items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                                  style="background-color:<?= htmlspecialchars($sBadge) ?>1a; color:<?= htmlspecialchars($sBadge) ?>;">
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full" style="background-color:<?= htmlspecialchars($sBadge) ?>;" aria-hidden="true"></span>
                                <?= htmlspecialchars($comm['status'] ?? '—') ?>
                            </span>
                        </div>

                        <div class="mt-3 border-t border-gray-100 pt-3">
                            <p class="break-words text-sm font-semibold leading-5 text-gray-900">
                                <?= htmlspecialchars($comm['subject'] ?? '') ?>
                            </p>
                            <?php if (!empty($comm['document_type_name'])): ?>
                                <?php $dtBadge = $comm['document_type_badge_color'] ?? '#2563EB'; ?>
                                <span class="mt-2 inline-flex max-w-full rounded-full px-2.5 py-1 text-xs font-medium"
                                      style="background-color:<?= htmlspecialchars($dtBadge) ?>1a; color:<?= htmlspecialchars($dtBadge) ?>;">
                                    <?= htmlspecialchars($comm['document_type_name']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <dl class="mt-3 grid grid-cols-1 gap-3 border-t border-gray-100 pt-3 sm:grid-cols-2">
                            <div class="min-w-0">
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Sender</dt>
                                <dd class="mt-1 break-words text-sm text-gray-700"><?= htmlspecialchars($comm['sender_details'] ?? '—') ?></dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Workflow progress</dt>
                                <dd class="mt-1 flex items-center gap-1">
                                    <?php for ($i = 0; $i < 3; $i++): ?>
                                        <span class="h-2.5 w-2.5 rounded-full <?= $i < $step ? 'bg-primary' : 'bg-gray-200' ?>" aria-hidden="true"></span>
                                        <?php if ($i < 2): ?>
                                            <span class="h-px w-3 <?= $i + 1 < $step ? 'bg-primary/40' : 'bg-gray-200' ?>" aria-hidden="true"></span>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                    <span class="ml-1 text-xs text-gray-500">Step <?= $step ?> of 3</span>
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex justify-end border-t border-gray-100 pt-3">
                            <a href="<?= BASE_URL ?>/committee/communications/show?id=<?= (int) $comm['id'] ?>"
                               class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                               aria-label="View communication <?= htmlspecialchars($comm['tracking_number'] ?? '') ?>">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943
                                             9.542 7-1.274 4.057-5.064 7-9.542 7-4.477
                                             0-8.268-2.943-9.542-7z"/>
                                </svg>
                                View
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pagination ------------------------------------------------------->
        <nav aria-label="Communications pagination"
             class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:px-6">
                <p class="text-xs text-gray-500">
                    Showing page <span class="font-medium text-gray-700"><?= $page ?></span> of
                    <span class="font-medium text-gray-700"><?= $totalPages ?></span>
                    (<?= $total ?> total record<?= $total !== 1 ? 's' : '' ?>)
                </p>
                <div class="flex flex-wrap items-center justify-center gap-1">
                    <?php if ($page > 1): ?>
                        <a href="<?= htmlspecialchars(committeeCommunicationsUrl($tab, $search, $page - 1, (int) $status)) ?>"
                           aria-label="Previous page"
                           class="rounded-lg border border-gray-200 px-2.5 py-1.5 text-sm font-medium
                                  text-gray-700 transition hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 sm:px-3">
                            Prev
                        </a>
                    <?php endif; ?>

                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage   = min($totalPages, $page + 2);
                    for ($i = $startPage; $i <= $endPage; $i++):
                    ?>
                        <a href="<?= htmlspecialchars(committeeCommunicationsUrl($tab, $search, $i, (int) $status)) ?>"
                           <?= $i === $page ? 'aria-current="page"' : '' ?>
                           class="min-w-9 rounded-lg border px-2.5 py-1.5 text-center text-sm font-medium transition
                                  <?= $i === $page
                                      ? 'border-primary bg-primary text-white'
                                      : 'border-gray-200 text-gray-700 hover:bg-gray-50' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= htmlspecialchars(committeeCommunicationsUrl($tab, $search, $page + 1, (int) $status)) ?>"
                           aria-label="Next page"
                           class="rounded-lg border border-gray-200 px-2.5 py-1.5 text-sm font-medium
                                  text-gray-700 transition hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 sm:px-3">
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
