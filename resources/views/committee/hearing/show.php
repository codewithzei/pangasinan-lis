<?php
/**
 * Committee — Hearing Detail + Outcome Form
 *
 * Variables supplied by CommitteeHearingController::show():
 *   $document            array   Full document row with type/status joins
 *   $agenda              array   Latest agenda row
 *   $agendaCommittees    array   [{id, name}] committees from agenda_committees
 *   $agendaChairpersons  array   [{sp_member_id, first_name, …}] from agenda_chairpersons
 *   $attachments         array   document_attachments rows
 *   $events              array   document_events rows
 *   $existingHearing     array|false  committee_hearings row (if already recorded)
 *   $existingReport      array|null   committee_reports row if report created for approved hearing
 *   $isOnGoing           bool    true when document is still in On Going stage
 *   $success             string|null
 *   $error               string|null
 *   $errors              array
 */

$document           = $document           ?? [];
$agenda             = $agenda             ?? [];
$agendaCommittees   = $agendaCommittees   ?? [];
$agendaChairpersons = $agendaChairpersons ?? [];
$attachments        = $attachments        ?? [];
$events             = $events             ?? [];
$existingHearing    = $existingHearing    ?? false;
$existingReport     = $existingReport     ?? null;
$isOnGoing          = $isOnGoing          ?? true;

$documentId  = (int) ($document['id'] ?? 0);
$agendaId    = (int) ($agenda['id']   ?? 0);
$alreadyDone = ($existingHearing !== false);
// Show outcome form only when document is still On Going AND no hearing recorded yet
$canRecordOutcome = $isOnGoing && !$alreadyDone;

// Outcome labels and colours
$outcomeConfig = [
    'APPROVED' => [
        'label'      => 'Approved',
        'desc'       => 'Document approved. A Committee Report will be required.',
        'selected'   => 'has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 has-[:checked]:ring-2 has-[:checked]:ring-emerald-500/25',
        'text'       => 'text-emerald-800',
        'icon_color' => 'text-emerald-500',
        'badge_bg'   => 'bg-emerald-100',
        'badge_text' => 'text-emerald-800',
        'icon'       => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>',
    ],
    'DEFERRED' => [
        'label'      => 'Deferred',
        'desc'       => 'Document deferred for further review at a later session.',
        'selected'   => 'has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 has-[:checked]:ring-2 has-[:checked]:ring-amber-500/25',
        'text'       => 'text-amber-800',
        'icon_color' => 'text-amber-500',
        'badge_bg'   => 'bg-amber-100',
        'badge_text' => 'text-amber-800',
        'icon'       => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>',
    ],
    'REMANDED' => [
        'label'      => 'Remanded',
        'desc'       => 'Document remanded back to the originating body.',
        'selected'   => 'has-[:checked]:border-red-500 has-[:checked]:bg-red-50 has-[:checked]:ring-2 has-[:checked]:ring-red-500/25',
        'text'       => 'text-red-800',
        'icon_color' => 'text-red-500',
        'badge_bg'   => 'bg-red-100',
        'badge_text' => 'text-red-800',
        'icon'       => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>',
    ],
    'WITHDRAWN' => [
        'label'      => 'Withdrawn',
        'desc'       => 'Document withdrawn from the legislative process.',
        'selected'   => 'has-[:checked]:border-gray-500 has-[:checked]:bg-gray-50 has-[:checked]:ring-2 has-[:checked]:ring-gray-500/25',
        'text'       => 'text-gray-800',
        'icon_color' => 'text-gray-500',
        'badge_bg'   => 'bg-gray-100',
        'badge_text' => 'text-gray-700',
        'icon'       => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>',
    ],
    'COMPLETED_TERMINATED' => [
        'label'      => 'Completed/Terminated',
        'desc'       => 'Final hearing record. No further committee action or report will follow.',
        'selected'   => 'has-[:checked]:border-slate-500 has-[:checked]:bg-slate-50 has-[:checked]:ring-2 has-[:checked]:ring-slate-500/25',
        'text'       => 'text-slate-800',
        'icon_color' => 'text-slate-500',
        'badge_bg'   => 'bg-slate-100',
        'badge_text' => 'text-slate-800',
        'icon'       => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
    ],
    'RESET' => [
        'label'      => 'Reset',
        'desc'       => 'Return the document to Ready for Agenda so a new agenda can be scheduled.',
        'selected'   => 'has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 has-[:checked]:ring-2 has-[:checked]:ring-blue-500/25',
        'text'       => 'text-blue-800',
        'icon_color' => 'text-blue-500',
        'badge_bg'   => 'bg-blue-100',
        'badge_text' => 'text-blue-800',
        'icon'       => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v6h6M21 17a9 9 0 00-15-6.7L3 13"/>',
    ],
];

$headerTitle = $headerTitle ?? 'Document Details';
ob_start();
?>

<div class="detail-page space-y-6">



    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex items-start gap-3 px-5 py-6 sm:items-center sm:gap-4 sm:px-8 sm:py-7">
            <a href="<?= htmlspecialchars($detailBackUrl, ENT_QUOTES, 'UTF-8') ?>"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white
                      transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
               aria-label="<?= htmlspecialchars($detailBackLabel, ENT_QUOTES, 'UTF-8') ?>"
               title="<?= htmlspecialchars($detailBackLabel, ENT_QUOTES, 'UTF-8') ?>">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100">Committee · Hearing</p>
                <h1 class="mt-1 break-words text-xl font-bold tracking-tight text-white sm:text-2xl">
                    <?= htmlspecialchars($document['tracking_number'] ?? 'Committee Hearing') ?>
                </h1>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-2.5 py-1 text-xs font-semibold text-white">
                        <span class="h-1.5 w-1.5 rounded-full <?= $alreadyDone ? 'bg-emerald-300' : ($canRecordOutcome ? 'bg-amber-300' : 'bg-gray-300') ?>"></span>
                        <?= $alreadyDone ? 'Outcome recorded' : ($canRecordOutcome ? 'Outcome required' : 'View only') ?>
                    </span>
                    <span class="text-xs text-blue-100">
                        <?= htmlspecialchars($document['document_type_name'] ?? 'Hearing details') ?>
                    </span>
                </div>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <?php
    $resubmissionSharedDetailRoute = 'committee/hearing/document-history';
    $resubmissionDetailQuery = '&source=committee%2Fhearing';
    require __DIR__ . '/../../partials/resubmission-relationship.php';
    ?>

    <?php ob_start(); ?>

        <!-- Hearing agenda -->
        <div class="space-y-4">

            <!-- Agenda card -->
            <div class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">Hearing Agenda</h2>
                    <p class="mt-1 text-xs text-gray-500">Schedule and committee assignments</p>
                </div>
                <?php if (!empty($agenda['agenda_number'])): ?>
                    <p class="rounded-xl bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-800">
                        #<?= htmlspecialchars($agenda['agenda_number']) ?>
                        <?= !empty($agenda['agenda_type']) ? '— ' . htmlspecialchars($agenda['agenda_type']) : '' ?>
                    </p>
                <?php endif; ?>
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-1">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Date &amp; Time</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            <?= !empty($agenda['agenda_date'])
                                ? htmlspecialchars(date('F j, Y', strtotime($agenda['agenda_date'])))
                                : '—' ?>
                            <?= !empty($agenda['agenda_time'])
                                ? 'at ' . htmlspecialchars(date('g:i A', strtotime($agenda['agenda_time'])))
                                : '' ?>
                        </dd>
                    </div>
                    <?php if (!empty($agenda['venue'])): ?>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Venue</dt>
                            <dd class="mt-1 break-words text-sm text-gray-800"><?= htmlspecialchars($agenda['venue']) ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>

                <?php if (!empty($agendaCommittees)): ?>
                    <div class="border-t border-gray-100 pt-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Committee Referral</p>
                        <ul class="mt-2 space-y-2">
                            <?php foreach ($agendaCommittees as $comm): ?>
                                <li class="flex items-start gap-2 text-sm text-gray-800">
                                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span>
                                    <span><?= htmlspecialchars($comm['name']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (!empty($agendaChairpersons)): ?>
                    <div class="border-t border-gray-100 pt-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Chairperson(s)</p>
                        <ul class="mt-2 space-y-2">
                            <?php foreach ($agendaChairpersons as $sp): ?>
                                <?php $name = trim(implode(' ', array_filter([
                                    $sp['first_name'], $sp['middle_name'] ?? null,
                                    $sp['last_name'], $sp['suffix'] ?? null,
                                ]))); ?>
                                <li class="flex items-start gap-2 text-sm text-gray-800">
                                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-400"></span>
                                    <span><?= htmlspecialchars($name) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    <?php $hearingAgendaHtml = ob_get_clean(); ?>

    <?php ob_start(); ?>
        <!-- Outcome form or recorded result -->
        <div class="space-y-5">

            <?php if ($canRecordOutcome): ?>
            <!-- ── Outcome selection form ───────────────────────────────────── -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-primary">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">Record Hearing Outcome</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Select the outcome of this committee hearing. This action requires confirmation before submission.
                        </p>
                    </div>
                </div>

                <!-- Outcome cards (radio buttons) -->
                <div id="outcomeError" class="mt-4 hidden rounded-xl border border-red-200 bg-red-50 p-3 text-sm font-medium text-red-700">
                    Please select a hearing outcome before submitting.
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2" id="outcomeCards">
                    <?php foreach ($outcomeConfig as $value => $cfg): ?>
                        <label class="outcome-card group relative flex cursor-pointer flex-col gap-2 rounded-2xl
                                      border-2 border-gray-200 p-4 transition hover:border-gray-300
                                      <?= $cfg['selected'] ?>"
                               data-outcome="<?= $value ?>">
                            <input type="radio" name="outcome_select" value="<?= $value ?>"
                                   class="sr-only outcome-radio">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <svg class="h-5 w-5 <?= $cfg['icon_color'] ?>" fill="none"
                                         stroke="currentColor" viewBox="0 0 24 24">
                                        <?= $cfg['icon'] ?>
                                    </svg>
                                    <span class="text-sm font-semibold <?= $cfg['text'] ?>">
                                        <?= $cfg['label'] ?>
                                    </span>
                                </div>
                                <!-- Checkmark indicator -->
                                <div class="outcome-check hidden h-5 w-5 items-center justify-center
                                            rounded-full <?= str_replace('text-', 'bg-', $cfg['icon_color']) ?>">
                                    <svg class="h-3 w-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>
                            </div>
                            <p class="text-xs text-gray-500 leading-relaxed"><?= $cfg['desc'] ?></p>
                        </label>
                    <?php endforeach; ?>
                </div>

                <!-- Remarks -->
                <div class="mt-5">
                    <label for="hearingRemarks" class="block text-sm font-semibold text-gray-700 mb-1">
                        Remarks
                        <span class="font-normal text-gray-400">(optional)</span>
                    </label>
                    <textarea id="hearingRemarks" rows="3"
                              class="block w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-800
                                     focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                              placeholder="Additional notes about this hearing outcome…"></textarea>
                </div>

                <!-- Submit -->
                <div class="mt-6 flex flex-col-reverse gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:items-center sm:justify-end">
                    <button type="button" id="openConfirmBtn"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary px-5 py-2.5
                                   text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Submit Outcome
                    </button>
                </div>
            </div>

            <?php else: ?>
            <!-- ── Already recorded / not actionable: show recorded outcome summary ─────────── -->
            <?php $cfg = $outcomeConfig[$existingHearing['outcome'] ?? ''] ?? null; ?>
            <div class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-base font-semibold text-gray-900">Recorded Outcome</h2>
                <?php if ($alreadyDone): ?>
                <div class="flex items-center gap-3">
                    <?php if ($cfg): ?>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1
                                     text-sm font-semibold <?= $cfg['badge_bg'] ?> <?= $cfg['badge_text'] ?>">
                            <svg class="h-4 w-4 <?= $cfg['icon_color'] ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <?= $cfg['icon'] ?>
                            </svg>
                            <?= htmlspecialchars($cfg['label']) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($existingHearing['remarks'])): ?>
                    <p class="text-sm italic text-gray-600">
                        <span class="font-medium">Remarks:</span>
                        &ldquo;<?= htmlspecialchars($existingHearing['remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;
                    </p>
                <?php endif; ?>
                <p class="text-sm text-gray-500">
                    Recorded by <span class="font-medium text-gray-700"><?= htmlspecialchars($existingHearing['performed_by_username'] ?? '—') ?></span>
                    <span class="block text-xs text-gray-400 sm:inline sm:ml-1">
                        on <?= htmlspecialchars(date('F j, Y \a\t g:i A', strtotime($existingHearing['performed_at']))) ?>
                    </span>
                </p>

                <?php if ($existingHearing['outcome'] === 'APPROVED'): ?>
                    <?php if ($existingReport): ?>
                        <a href="<?= BASE_URL ?>/committee/hearing/report/show?id=<?= (int) $existingReport['id'] ?>"
                           class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5
                                  text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 sm:w-fit">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            View Committee Report #<?= htmlspecialchars($existingReport['report_number']) ?>
                        </a>
                    <?php else: ?>
                        <?php
                        $createReportParams = [
                            'document_id' => $documentId,
                            'hearing_id' => (int) $existingHearing['id'],
                            'return_tab' => $returnTab ?? 'all',
                            'return_search' => $returnSearch ?? '',
                            'return_document_type_id' => (int) ($returnDocumentTypeId ?? 0),
                            'return_page' => (int) ($returnPage ?? 1),
                        ];
                        ?>
                        <a href="<?= BASE_URL ?>/committee/hearing/report?<?= htmlspecialchars(http_build_query($createReportParams), ENT_QUOTES, 'UTF-8') ?>"
                           class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5
                                  text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 sm:w-fit">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Create Committee Report
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
                <?php else: ?>
                    <!-- No outcome recorded and not On Going — view only -->
                    <p class="text-sm text-gray-500">
                        This document is currently in the
                        <span class="font-semibold"><?= htmlspecialchars($document['status'] ?? '—') ?></span>
                        stage. No hearing outcome has been recorded yet.
                    </p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>
    <?php $hearingOutcomeHtml = ob_get_clean(); ?>

    <?php
    $backUrl = $detailBackUrl;
    require __DIR__ . '/../referred/document-show.php';
    ?>
</div>

<!-- ── Confirmation Modal ─────────────────────────────────────────────────── -->
<div id="confirmModal"
     class="fixed inset-0 z-[100] hidden items-center justify-center bg-gray-900/50 backdrop-blur-sm px-4"
     role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl">
        <div class="p-6">
            <div class="flex items-start gap-3">
                <div class="shrink-0 flex h-10 w-10 items-center justify-center rounded-full bg-blue-100">
                    <svg class="h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="modalTitle" class="text-base font-semibold text-gray-900">
                        Confirm Hearing Outcome
                    </h3>
                    <p class="mt-1 text-sm text-gray-600">
                        You are about to record the hearing outcome as
                        <strong id="modalOutcomeLabel" class="text-gray-900">—</strong>.
                        <span id="modalOutcomeDescription">This action will update the document status.</span>
                    </p>
                </div>
            </div>

            <!-- Hidden real form (submitted on confirm) -->
            <form id="hearingForm" method="POST" action="<?= BASE_URL ?>/committee/hearing/store" class="mt-5">
                <input type="hidden" name="document_id" value="<?= $documentId ?>">
                <input type="hidden" name="agenda_id"   value="<?= $agendaId ?>">
                <input type="hidden" name="return_tab" value="<?= htmlspecialchars($returnTab, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="return_search" value="<?= htmlspecialchars($returnSearch, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="return_document_type_id" value="<?= (int) $returnDocumentTypeId ?>">
                <input type="hidden" name="return_page" value="<?= (int) $returnPage ?>">
                <input type="hidden" name="outcome"     id="modalOutcomeInput">
                <input type="hidden" name="remarks"     id="modalRemarksInput">

                <div class="flex items-center justify-end gap-3">
                    <button type="button" id="cancelConfirmBtn"
                            class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm
                                   font-medium text-gray-600 hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="submit" id="confirmSubmitBtn"
                            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2
                                   text-sm font-semibold text-white hover:bg-blue-700 transition">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M5 13l4 4L19 7"/>
                        </svg>
                        Confirm &amp; Submit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const openBtn       = document.getElementById('openConfirmBtn');
    const cancelBtn     = document.getElementById('cancelConfirmBtn');
    const modal         = document.getElementById('confirmModal');
    const modalLabel    = document.getElementById('modalOutcomeLabel');
    const modalDescription = document.getElementById('modalOutcomeDescription');
    const modalOutcome  = document.getElementById('modalOutcomeInput');
    const modalRemarks  = document.getElementById('modalRemarksInput');
    const remarksInput  = document.getElementById('hearingRemarks');
    const outcomeError  = document.getElementById('outcomeError');
    const confirmBtn    = document.getElementById('confirmSubmitBtn');

    const outcomeLabels = {
        'APPROVED':  'Approved',
        'DEFERRED':  'Deferred',
        'REMANDED':  'Remanded',
        'WITHDRAWN': 'Withdrawn',
        'RESET':     'Reset',
    };
    const outcomeDescriptions = {
        'RESET': 'The document will return to Ready for Agenda so a new agenda can be scheduled. The existing agenda and hearing record will remain in the history.',
    };

    // Track selected outcome via card clicks
    let selectedOutcome = null;

    document.querySelectorAll('.outcome-card').forEach(function (card) {
        card.addEventListener('click', function () {
            selectedOutcome = this.dataset.outcome;

            // Update radio
            this.querySelector('.outcome-radio').checked = true;

            // Visual: show checkmark on selected, hide on others
            document.querySelectorAll('.outcome-card').forEach(function (c) {
                const check = c.querySelector('.outcome-check');
                if (c === card) {
                    check.classList.remove('hidden');
                    check.classList.add('flex');
                } else {
                    check.classList.add('hidden');
                    check.classList.remove('flex');
                }
            });

            // Clear error
            if (outcomeError) outcomeError.classList.add('hidden');
        });
    });

    // Open modal
    if (openBtn) {
        openBtn.addEventListener('click', function () {
            if (!selectedOutcome) {
                if (outcomeError) outcomeError.classList.remove('hidden');
                document.getElementById('outcomeCards').scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }
            // Populate modal
            modalLabel.textContent  = outcomeLabels[selectedOutcome] || selectedOutcome;
            modalDescription.textContent = outcomeDescriptions[selectedOutcome] || 'This action will update the document status.';
            modalOutcome.value      = selectedOutcome;
            modalRemarks.value      = remarksInput ? remarksInput.value.trim() : '';

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });
    }

    // Close modal
    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

    // Close on backdrop click
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    // Close on Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
    });

    // Prevent double-submit
    if (confirmBtn) {
        document.getElementById('hearingForm').addEventListener('submit', function () {
            confirmBtn.disabled = true;
            confirmBtn.innerHTML =
                '<svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">' +
                '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>' +
                '<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>' +
                '</svg><span class="ml-1">Submitting…</span>';
        });
    }
});
</script>


<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
