<?php
/**
 * Committee Communications — Record Detail & Workflow Progress
 *
 * Variables supplied by CommitteeCommunicationsController::show():
 *   $comm          array         committee_communications row + document joins
 *   $attachments   array         document_attachments rows
 *   $events        array         document_events rows
 *   $allAssignments array        document assignment history
 *   $linkedAgenda  array|null    agendas row (if scheduled)
 *   $linkedHearing array|null    committee_hearings row (if recorded)
 *   $linkedReport  array|null    committee_reports row (if created)
 *   $success       string|null
 *   $error         string|null
 *   $errors        array
 */

$comm          = $comm          ?? [];
$attachments   = $attachments   ?? [];
$events        = $events        ?? [];
$allAssignments = $allAssignments ?? [];
$linkedAgenda  = $linkedAgenda  ?? null;
$linkedHearing = $linkedHearing ?? null;
$linkedReport  = $linkedReport  ?? null;

$commId     = (int)    ($comm['id']          ?? 0);
$documentId = (int)    ($comm['document_id'] ?? 0);
$subject    = (string) ($comm['subject']     ?? '');
$sBadge     = $comm['status_badge_color'] ?? '#0D9488';
$isMotionForReconsideration = ($comm['document_type_name'] ?? null) === 'Motion for Reconsideration';

// Workflow step helper — which step are we currently on?
$hasAgenda  = !empty($comm['agenda_id']);
$hasHearing = !empty($comm['hearing_id']);
$hasReport  = !empty($comm['report_id']);

$hearingOutcome = $linkedHearing['outcome'] ?? null;
$hearingApproved = $hearingOutcome === 'APPROVED';
$hearingOutcomeLabel = $hearingOutcome === 'COMPLETED_TERMINATED'
    ? 'Completed/Terminated'
    : ucfirst(strtolower(str_replace('_', ' ', (string)$hearingOutcome)));
$communicationsBackUrl = match ($hearingOutcome) {
    'APPROVED' => BASE_URL . '/committee/hearing?tab=approved',
    'DEFERRED' => BASE_URL . '/committee/hearing?tab=deferred',
    'REMANDED' => BASE_URL . '/committee/hearing?tab=remanded',
    'WITHDRAWN' => BASE_URL . '/committee/hearing?tab=withdrawn',
    'COMPLETED_TERMINATED' => BASE_URL . '/committee/communications?tab=completed_terminated',
    default => BASE_URL . '/committee/communications',
};

$headerTitle = $headerTitle ?? 'Document Details';
ob_start();
?>

<div class="detail-page space-y-6">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-4 px-5 py-6 sm:flex-row sm:items-center sm:px-8 sm:py-7">
            <a href="<?= htmlspecialchars($communicationsBackUrl, ENT_QUOTES, 'UTF-8') ?>"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
               aria-label="Back to Communications">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100">Committee · Communication Details</p>
                <h1 class="mt-1 break-words text-xl font-bold tracking-tight text-white sm:text-2xl">
                    <?= htmlspecialchars($comm['tracking_number'] ?? 'Communication Details') ?>
                </h1>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

        <!-- Left: record info + events (2/3) ---------------------------------->
        <div class="order-2 space-y-6 xl:order-none xl:col-span-2">

            <!-- Agenda information (if scheduled) ---------------------------->
            <?php if ($linkedAgenda): ?>
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm sm:p-6">
                    <div class="mb-4">
                        <h2 class="text-base font-semibold text-emerald-900">Agenda Scheduled</h2>
                    </div>
                    <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 text-sm">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-emerald-600">Agenda No.</dt>
                            <dd class="mt-0.5 break-words font-semibold text-emerald-900">
                                <?= htmlspecialchars($linkedAgenda['agenda_number'] ?? '—') ?>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-emerald-600">Type</dt>
                            <dd class="mt-0.5 break-words text-emerald-800">
                                <?= htmlspecialchars($linkedAgenda['agenda_type'] ?? '—') ?>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-emerald-600">Date</dt>
                            <dd class="mt-0.5 break-words text-emerald-800">
                                <?= htmlspecialchars(
                                    !empty($linkedAgenda['agenda_date'])
                                        ? date('F j, Y', strtotime($linkedAgenda['agenda_date']))
                                        : '—'
                                ) ?>
                                <?php if (!empty($linkedAgenda['agenda_time'])): ?>
                                    &mdash; <?= htmlspecialchars(date('g:i A', strtotime($linkedAgenda['agenda_time']))) ?>
                                <?php endif; ?>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-emerald-600">Venue</dt>
                            <dd class="mt-0.5 break-words text-emerald-800">
                                <?= htmlspecialchars($linkedAgenda['venue'] ?? '—') ?>
                            </dd>
                        </div>
                        <?php if (!empty($linkedAgenda['committees'])): ?>
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-medium uppercase tracking-wide text-emerald-600">Committees</dt>
                                <dd class="mt-2 flex flex-wrap gap-2">
                                    <?php foreach ($linkedAgenda['committees'] as $committee): ?>
                                        <span class="inline-flex max-w-full items-center rounded-full border border-emerald-200 bg-white px-3 py-1 text-sm font-medium text-emerald-800">
                                            <?= htmlspecialchars($committee, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php endforeach; ?>
                                </dd>
                            </div>
                        <?php endif; ?>
                    </dl>
                </div>
            <?php endif; ?>

            <!-- Communication summary ---------------------------------------->
            <?php
// MFR relationship links (Referenced Original Case / Related Motions)
$mfrDetailRoute = 'committee/communications';
$resubmissionSharedDetailRoute = 'committee/hearing/document-history';
$resubmissionDetailQuery = '&' . http_build_query([
    'source' => 'committee/communications',
    'return_id' => $commId,
]);
require __DIR__ . '/../../partials/resubmission-relationship.php';
require __DIR__ . '/../../partials/mfr-relationship.php';
?>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-base font-semibold text-gray-900">Communication Information</h2>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                          style="background-color:<?= htmlspecialchars($sBadge) ?>1a;
                                 color:<?= htmlspecialchars($sBadge) ?>;">
                        <span class="h-1.5 w-1.5 rounded-full" style="background-color:<?= htmlspecialchars($sBadge) ?>;" aria-hidden="true"></span>
                        <?= htmlspecialchars($comm['status'] ?? '') ?>
                    </span>
                </div>
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Tracking Number</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            <?= htmlspecialchars($comm['tracking_number'] ?? '') ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Document Type</dt>
                        <dd class="mt-1">
                            <?php $dtBadge = $comm['document_type_badge_color'] ?? '#0D9488'; ?>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                  style="background-color:<?= htmlspecialchars($dtBadge) ?>1a;
                                         color:<?= htmlspecialchars($dtBadge) ?>;">
                                <?= htmlspecialchars($comm['document_type_name'] ?? '') ?>
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Date Logged</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            <?= htmlspecialchars(
                                !empty($comm['date_logged'])
                                    ? date('F j, Y', strtotime($comm['date_logged']))
                                    : '—'
                            ) ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Logged On</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            <?= htmlspecialchars(
                                !empty($comm['created_at'])
                                    ? date('F j, Y g:i A', strtotime($comm['created_at']))
                                    : '—'
                            ) ?>
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Subject / Summary</dt>
                        <dd class="mt-1 break-words text-sm text-gray-800 whitespace-pre-wrap"><?= escape_trimmed_text($comm['subject'] ?? '') ?></dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Sender / Originating Party</dt>
                        <dd class="mt-1 break-words text-sm text-gray-800 whitespace-pre-wrap"><?= escape_trimmed_text($comm['sender_details'] ?? '') ?></dd>
                    </div>
                    <?php if (!empty($comm['notes'])): ?>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Notes</dt>
                            <dd class="mt-1 break-words text-sm text-gray-700 whitespace-pre-wrap italic">&ldquo;<?= escape_trimmed_text($comm['notes']) ?>&rdquo;</dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($comm['source_type'])): ?>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Source Type</dt>
                            <dd class="mt-1 text-sm text-gray-800"><?= htmlspecialchars($comm['source_type']) ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($comm['external_office_name'])): ?>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Provincial Government Offices</dt>
                            <dd class="mt-1 text-sm text-gray-800">
                                <?= htmlspecialchars($comm['external_office_name']) ?>
                                <?php if (!empty($comm['external_office_abbr'])): ?>
                                    <span class="text-gray-400">(<?= htmlspecialchars($comm['external_office_abbr']) ?>)</span>
                                <?php endif; ?>
                            </dd>
                        </div>
                    <?php endif; ?>
                </dl>
            </div>

            <?php require __DIR__ . '/../../partials/source-information.php'; ?>

            <?php require __DIR__ . '/../../partials/document-workflow-details.php'; ?>

            <!-- Hearing information (if recorded) ---------------------------->
            <?php if ($linkedHearing): ?>
                <?php
                $outcomeColors = [
                    'APPROVED'  => ['bg' => 'bg-green-100',  'text' => 'text-green-800',  'border' => 'border-green-200'],
                    'DEFERRED'  => ['bg' => 'bg-amber-100',  'text' => 'text-amber-800',  'border' => 'border-amber-200'],
                    'REMANDED'  => ['bg' => 'bg-red-100',    'text' => 'text-red-800',    'border' => 'border-red-200'],
                    'WITHDRAWN' => ['bg' => 'bg-gray-100',   'text' => 'text-gray-800',   'border' => 'border-gray-200'],
                    'COMPLETED_TERMINATED' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-800', 'border' => 'border-slate-200'],
                ];
                $oc = $outcomeColors[$hearingOutcome] ?? $outcomeColors['DEFERRED'];
                ?>
                <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-blue-100">
                                <svg class="h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2
                                             13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9
                                             M7 16h6M7 8h6v4H7V8z"/>
                                </svg>
                            </div>
                            <p class="text-sm font-semibold text-blue-900">Hearing Outcome Recorded</p>
                        </div>
                        <span class="inline-flex max-w-full items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold
                                     <?= $oc['bg'] ?> <?= $oc['text'] ?> <?= $oc['border'] ?>">
                            <?= htmlspecialchars($hearingOutcomeLabel) ?>
                        </span>
                    </div>
                    <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 text-sm">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-blue-600">Outcome</dt>
                            <dd class="mt-0.5 break-words font-semibold text-blue-900">
                                <?= htmlspecialchars($hearingOutcomeLabel) ?>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-blue-600">Recorded By</dt>
                            <dd class="mt-0.5 break-words text-blue-800">
                                <?= htmlspecialchars($linkedHearing['performed_by_username'] ?? '—') ?>
                            </dd>
                        </div>
                        <?php
                        $linkedHearingRemark = (string) ($linkedHearing['remarks'] ?? '');
                        $normalizedLinkedHearingRemark = strtolower(trim(preg_replace('/\s+/', ' ', $linkedHearingRemark) ?? ''));
                        $automaticMfrLinkedHearingRemark = str_contains($normalizedLinkedHearingRemark, 'motion for reconsideration')
                            && str_contains($normalizedLinkedHearingRemark, 'automatically approved')
                            && str_contains($normalizedLinkedHearingRemark, 'no agenda')
                            && str_contains($normalizedLinkedHearingRemark, 'hearing required');
                        ?>
                        <?php if ($linkedHearingRemark !== '' && !$automaticMfrLinkedHearingRemark): ?>
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-medium uppercase tracking-wide text-blue-600">Remarks</dt>
                                <dd class="mt-0.5 break-words text-sm italic text-blue-800 whitespace-pre-wrap">&ldquo;<?= escape_trimmed_text($linkedHearingRemark) ?>&rdquo;</dd>
                            </div>
                        <?php endif; ?>
                    </dl>
                </div>
            <?php endif; ?>

            <!-- Document Attachments ----------------------------------------->
            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">Attachments</h2>
                        <p class="mt-0.5 text-xs text-gray-500">Files associated with this communication</p>
                    </div>
                    <span class="inline-flex shrink-0 items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">
                        <?= count($attachments) ?> file<?= count($attachments) !== 1 ? 's' : '' ?>
                    </span>
                </div>

                <?php if (empty($attachments)): ?>
                    <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-8 text-center">
                        <p class="text-sm font-medium text-gray-600">No attachments</p>
                        <p class="mt-1 text-xs text-gray-400">Files associated with this communication will appear here.</p>
                    </div>
                <?php else: ?>
                    <ul class="space-y-2">
                        <?php foreach ($attachments as $att): ?>
                            <?php
                            $attachmentSize = (int) ($att['file_size'] ?? 0);
                            $attachmentSizeLabel = $attachmentSize >= 1048576
                                ? number_format($attachmentSize / 1048576, 1) . ' MB'
                                : number_format($attachmentSize / 1024) . ' KB';
                            $attachmentPhase = match ($att['phase'] ?? '') {
                                'RECEIVING' => 'Receiving',
                                'ADMIN' => 'Admin',
                                'SP_SECRETARY' => 'SP Secretary',
                                'PLENARY' => 'Plenary',
                                'COMMITTEE' => 'Committee',
                                'FINALIZED' => 'Finalized',
                                'FILED' => 'Filed',
                                default => $att['phase'] ?? '',
                            };
                            ?>
                            <li class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-primary">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1
                                                     0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="break-words text-sm font-medium text-gray-900">
                                            <?= htmlspecialchars($att['file_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            <?= htmlspecialchars($attachmentSizeLabel) ?>
                                            <?php if (!empty($attachmentPhase)): ?>
                                                &bull; <?= htmlspecialchars($attachmentPhase, ENT_QUOTES, 'UTF-8') ?>
                                            <?php endif; ?>
                                            <?php if (!empty($att['uploaded_by_username'])): ?>
                                                &bull; by <?= htmlspecialchars($att['uploaded_by_username'], ENT_QUOTES, 'UTF-8') ?>
                                            <?php endif; ?>
                                            <?php if (!empty($att['created_at'])): ?>
                                                &bull; <?= htmlspecialchars(date('M j, Y', strtotime($att['created_at']))) ?>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                                <?php if (!empty($att['stored_path'])):
                                    $attachmentPath = preg_replace('#^(?:public/)+#i', '', ltrim((string) $att['stored_path'], '/\\'));
                                ?>
                                    <a href="<?= BASE_URL ?>/public/<?= htmlspecialchars($attachmentPath, ENT_QUOTES, 'UTF-8') ?>"
                                       target="_blank" rel="noopener"
                                       class="inline-flex shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-blue-50 hover:text-primary sm:py-1.5">
                                        Download
                                    </a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <?php
            $documentEvents = $events;
            $documentActionTimelineTitle = 'Action History';
            require __DIR__ . '/../../partials/document-action-timeline.php';
            unset($documentActionTimelineTitle);
            ?>

            <?php
            $assignments = $allAssignments;
            require __DIR__ . '/../../partials/assignment-history.php';
            ?>

        </div><!-- /left column -->

        <!-- Right: workflow action panel (1/3) -------------------------------->
        <div class="order-1 xl:order-none xl:col-span-1">
            <div class="space-y-4 xl:sticky xl:top-6">

                <!-- Workflow progress stepper --------------------------------->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="mb-4 text-base font-semibold text-gray-900">Workflow Progress</h2>
                    <ol class="space-y-3">
                        <?php
                        $steps = $isMotionForReconsideration
                            ? [
                                ['label' => 'Motion for Reconsideration Logged', 'done' => true],
                                ['label' => 'Automatically Approved',           'done' => $hearingApproved],
                                ['label' => 'Committee Report',                  'done' => $hasReport],
                                ['label' => 'Returned to Plenary',               'done' => !empty($linkedReport['returned_to_plenary_at'])],
                            ]
                            : [
                                ['label' => 'Communication Logged', 'done' => true],
                                ['label' => 'Agenda Scheduled',      'done' => $hasAgenda],
                                ['label' => 'Hearing Outcome',       'done' => $hasHearing],
                                ['label' => 'Committee Report',      'done' => $hasReport],
                                ['label' => 'Returned to Plenary',   'done' => !empty($linkedReport['returned_to_plenary_at'])],
                            ];
                        foreach ($steps as $i => $step):
                            $isDone = $step['done'];
                        ?>
                            <li class="flex items-center gap-3">
                                <?php if ($isDone): ?>
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center
                                                 rounded-full bg-teal-500 text-white">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                  d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                <?php else: ?>
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center
                                                 rounded-full border-2 border-gray-300 text-xs font-bold
                                                 text-gray-400">
                                        <?= $i + 1 ?>
                                    </span>
                                <?php endif; ?>
                                <span class="text-sm <?= $isDone ? 'text-gray-800 font-medium' : 'text-gray-400' ?>">
                                    <?= htmlspecialchars($step['label']) ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>

                <!-- Next-step action card ------------------------------------->
                <?php if ($isMotionForReconsideration && !$hasReport): ?>
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-emerald-600">
                            Automatically Approved
                        </p>
                        <p class="mb-4 text-sm text-emerald-800">
                            This Motion for Reconsideration skips agenda scheduling and the hearing. Share it to a Committee Report from Approved Hearings.
                        </p>
                        <a href="<?= BASE_URL ?>/committee/hearing?tab=approved"
                           class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600
                                  px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                            Go to Approved Hearings
                        </a>
                    </div>

                <?php elseif (!$isMotionForReconsideration && !$hasAgenda): ?>
                    <!-- Step 2: Schedule Agenda -->
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-emerald-600">
                            Next Step
                        </p>
                        <p class="mb-4 text-sm text-emerald-800">
                            Schedule the committee hearing agenda for this communication.
                        </p>
                        <a href="<?= BASE_URL ?>/committee/communications/agenda?id=<?= $commId ?>"
                           class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600
                                  px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0
                                         00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            Schedule Agenda
                        </a>
                    </div>

                <?php elseif ($hasAgenda && !$hasHearing): ?>
                    <!-- Step 3: Record Hearing -->
                    <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-blue-600">
                            Next Step
                        </p>
                        <p class="mb-4 text-sm text-blue-800">
                            Agenda is scheduled. Record the committee hearing outcome.
                        </p>
                        <a href="<?= BASE_URL ?>/committee/communications/hearing?id=<?= $commId ?>"
                           class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600
                                  px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 transition">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2
                                         13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9
                                         M7 16h6M7 8h6v4H7V8z"/>
                            </svg>
                            Record Hearing Outcome
                        </a>
                    </div>

                <?php elseif ($hasHearing && $hearingApproved && !$hasReport): ?>
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-emerald-600">
                            Hearing Completed
                        </p>
                        <p class="mb-4 text-sm text-emerald-800">
                            Hearing approved. Create and manage the Committee Report from the Hearings page.
                        </p>
                        <a href="<?= BASE_URL ?>/committee/hearing?tab=approved"
                           class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600
                                  px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0
                                         00.707-.293l5.414-5.414A1 1 0 0121 4.586V19a2 2 0 01-2 2z"/>
                            </svg>
                            Go to Approved Hearings
                        </a>
                    </div>

                <?php elseif ($hasHearing && !$hearingApproved): ?>
                    <!-- Hearing not approved — terminal state -->
                    <div class="rounded-2xl border border-gray-200 bg-gray-50 p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">
                            Workflow Closed
                        </p>
                        <p class="text-sm text-gray-600">
                            Hearing outcome was
                            <span class="font-semibold">
                                <?= htmlspecialchars($hearingOutcomeLabel) ?>
                            </span>.
                            No Committee Report is required.
                        </p>
                    </div>

                <?php elseif ($hasReport): ?>
                    <!-- Step 5: Report exists — show link + Return to Plenary -->
                    <div class="rounded-2xl border border-green-200 bg-green-50 p-5">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-green-600">
                            Committee Report Created
                        </p>
                        <p class="mb-1 text-sm font-semibold text-green-800">
                            #<?= htmlspecialchars($linkedReport['report_number'] ?? '—') ?>
                        </p>
                        <?php if (!empty($linkedReport['returned_to_plenary_at'])): ?>
                            <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-violet-100
                                         px-2 py-0.5 text-xs font-medium text-violet-700">
                                Returned to Plenary
                            </span>
                        <?php else: ?>
                            <p class="mt-2 mb-3 text-xs text-green-700">
                                Use the Reports page to return this report to Plenary.
                            </p>
                        <?php endif; ?>
                        <a href="<?= BASE_URL ?>/committee/reports/show?id=<?= (int) ($linkedReport['id'] ?? 0) ?>"
                           class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl
                                  border border-green-300 bg-white px-4 py-2 text-sm font-semibold
                                  text-green-700 hover:bg-green-50 transition">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943
                                         9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            View Report
                        </a>
                    </div>
                <?php endif; ?>

            </div>
        </div><!-- /right column -->

    </div><!-- /grid -->

</div>



<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
