<?php
/**
 * Plenary Inbox — Document detail, Accept, Pre-decision, and Processing forms
 *
 * Variables supplied by PlenaryInboxController::show():
 *   $document              array        Full document row with joins
 *   $activeAssignment      array|false  Current PENDING/ACCEPTED Plenary assignment
 *   $allAssignments        array
 *   $plenaryDetails        array|null   plenary_document_details row (with joined status)
 *   $authors               array        AUTHOR rows with full_name
 *   $coAuthors             array        CO_AUTHOR rows with full_name
 *   $docCommittees         array        document_committees rows with committee_name
 *   $spMembers             array        All active SP Members for selects
 *   $committees            array        All active Committees for selects
 *   $preDecisionStatuses   array        Allowed pre-decision statuses
 *   $attachments           array
 *   $routes                array
 *   $events                array
 *   $revisions             array
 *   $canAccept             bool
 *   $canProcess            bool
 *   $proposedNumberExempt  bool
 *   $isCommunication       bool         True when the document type is a Communication
 *   $success               string|null
 *   $error                 string|null
 *   $errors                array
 */

$document             = $document             ?? [];
$activeAssignment     = $activeAssignment     ?? false;
$allAssignments       = $allAssignments       ?? [];
$headerTitle          = $headerTitle          ?? 'Document Details';
$plenaryDetails       = $plenaryDetails       ?? null;
$authors              = $authors              ?? [];
$coAuthors            = $coAuthors            ?? [];
$docCommittees        = $docCommittees        ?? [];
$spMembers            = $spMembers            ?? [];
$committees           = $committees           ?? [];
$preDecisionStatuses  = $preDecisionStatuses  ?? [];
$attachments          = $attachments          ?? [];
$routes               = $routes               ?? [];
$events               = $events               ?? [];
$revisions            = $revisions            ?? [];
$errors               = $errors               ?? [];

$documentId            = (int) ($document['id'] ?? 0);
$trackingNumber        = $document['tracking_number'] ?? '';
$proposedNumberExempt  = $proposedNumberExempt ?? false;
$isCommunication       = $isCommunication ?? false;
// Complaints / Administrative Cases skip the full processing details form.
$isCases               = $isCases ?? false;

if (!isset($canAccept))  { $canAccept  = false; }
if (!isset($canProcess)) { $canProcess = false; }
$canReturn = $canReturn ?? false;
$returnOriginLabel = $returnOriginLabel ?? null;
$returnOriginError = $returnOriginError ?? null;

// Determine if pre-decision is "For Encoding" to show the processing form
// Use plenary_details for internal workflow logic, but display shared status
$currentPreDecisionStatus = strtolower(trim($plenaryDetails['plenary_status_name'] ?? ''));
$isOnProcess = ($currentPreDecisionStatus === 'for encoding');

// Outcome-specific flags (status-based tabs)
$isDeferred        = ($currentPreDecisionStatus === 'deferred');
$isLayOnTheTable   = ($currentPreDecisionStatus === 'lay on the table');
$isTerminalOutcome = in_array($currentPreDecisionStatus, ['noted', 'remanded', 'withdrawn'], true);
$hasRecordedPreDecision = !empty($plenaryDetails['status_id']);

// Use shared document status for display (now synchronized with Plenary status)
$displayStatusName = $document['status_name'] ?? '';
$displayStatusBadgeColor = $document['status_badge_color'] ?? '#6B7280';

// Terminal outcomes stop every further Plenary action; only the read-only
// history remains. Non-terminal outcomes keep the normal forms available.
$canEditPreDecision   = $canProcess && !$isTerminalOutcome;
$canSaveProcessing    = $canProcess && $isOnProcess && !$isTerminalOutcome;
$canSubmitCompliance  = $canProcess && $isDeferred && !$isTerminalOutcome;

// Session type labels
$sessionTypeLabels = [
    'REGULAR'        => 'Regular',
    'REGULAR_ONLINE' => 'Regular (Online)',
    'SPECIAL'        => 'Special',
    'SPECIAL_ONLINE' => 'Special (Online)',
];

function plenaryShowPhase(string $phase): string
{
    return match ($phase) {
        'RECEIVING'    => 'Receiving',
        'ADMIN'        => 'Admin',
        'SP_SECRETARY' => 'SP Secretary',
        'PLENARY'      => 'Plenary',
        'COMMITTEE'    => 'Committee',
        'FINALIZED'    => 'Finalized',
        'FILED'        => 'Filed',
        default        => $phase,
    };
}

function plenaryShowDecision(string $d): string
{
    return match ($d) {
        'PENDING'   => 'Pending',
        'ACCEPTED'  => 'Accepted',
        'DECLINED'  => 'Declined',
        'NOTED'     => 'Noted',
        'REJECTED'  => 'Rejected',
        'COMPLETED' => 'Completed',
        default     => $d,
    };
}

function plenaryShowEvent(string $et): string
{
    return match ($et) {
        'DOCUMENT_RECEIVED'           => 'Document Received',
        'ROUTED_TO_ADMIN'             => 'Routed to Admin',
        'ADMIN_ACCEPTED'              => 'Admin Accepted',
        'ADMIN_DECLINED'              => 'Admin Declined',
        'ADMIN_RETURNED_TO_RECEIVING' => 'Returned to Receiving',
        'ROUTED_TO_SP_SECRETARY'      => 'Routed to SP Secretary',
        'ROUTED_TO_PLENARY'           => 'Routed to Plenary',
        'ROUTED_TO_COMMITTEE'         => 'Routed to Committee',
        'DOCUMENT_NOTED'              => 'Marked as Noted',
        'DOCUMENT_EDITED'             => 'Document Edited',
        'SP_SECRETARY_ACCEPTED'       => 'SP Secretary Accepted',
        'SP_SECRETARY_RETURNED_TO_ADMIN' => 'SP Secretary Returned to Admin',
        'COMMITTEE_ACCEPTED'          => 'Committee Accepted',
        'COMMITTEE_RETURNED_TO_ADMIN' => 'Returned to Admin by Committee',
        'PLENARY_ACCEPTED'            => 'Plenary Accepted',
        'PLENARY_PRE_DECISION'        => 'Pre-Decision Status Saved',
        'PLENARY_PROCESSING_SAVED'    => 'Plenary Processing Data Saved',
        'PLENARY_RETURNED_TO_ADMIN'   => 'Plenary Returned to Admin',
        'RETURNED_TO_PLENARY'         => 'Returned to Plenary',
        'SECOND_READING_APPROVED'     => 'Second Reading Approved',
        'DOCUMENT_FINALIZED'          => 'Document Finalized',
        'DOCUMENT_FILED'              => 'Document Filed',
        default                       => $et,
    };
}

// Old values for form repopulation after validation failure
$old = old_get();

ob_start();
?>

<div class="detail-page flex min-w-0 flex-col space-y-5 sm:space-y-6">
    <!-- Back + Page header --------------------------------------------------->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md" style="order: -4">
        <div class="relative z-10 flex flex-col gap-5 px-5 py-6 sm:flex-row sm:items-center sm:px-8 sm:py-7">
            <a href="<?= BASE_URL ?>/plenary/inbox"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white
                      transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
               aria-label="Back to Plenary Inbox">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100">DOCUMENT DETAILS</p>
                <h1 class="mt-1 break-words text-2xl font-bold tracking-tight text-white sm:text-3xl"><?= htmlspecialchars($trackingNumber) ?></h1>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <!-- Accept action — kept directly below the page header, before details -->
    <?php if ($canAccept): ?>
        <section class="rounded-2xl border border-blue-200 bg-blue-50 p-4 sm:p-6" style="order: -3">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-blue-900">Accept This Document</h2>
                    <p class="mt-1 text-sm text-blue-700">
                        Accepting claims this document for your exclusive processing. Other Plenary users
                        will no longer see it in their inbox.
                    </p>
                </div>
                <form id="acceptForm" method="POST" action="<?= BASE_URL ?>/plenary/inbox/accept" class="w-full sm:w-auto">
                    <input type="hidden" name="document_id" value="<?= $documentId ?>">
                    <button type="submit" id="acceptBtn"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5
                                   text-sm font-semibold text-white hover:bg-primary-hover transition
                                   focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Accept Document
                    </button>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <!-- Flash messages -------------------------------------------------------->
    <?php if (!empty($success ?? null)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" style="order: -3">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error ?? null)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" style="order: -3">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" style="order: -3">
            <p class="font-semibold mb-1">Please fix the following errors:</p>
            <ul class="list-disc list-inside space-y-1">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- ─────────────────────────────────────────────────────────────────────── -->
    <!-- Section 1: Document Information                                        -->
    <!-- ─────────────────────────────────────────────────────────────────────── -->
    <?php
// MFR relationship links (Referenced Original Case / Related Motions)
$mfrDetailRoute = 'plenary/inbox';
$resubmissionDetailQuery = '&' . http_build_query([
    'source' => 'plenary/inbox',
    'return_document_id' => (int) $documentId,
]);
require __DIR__ . '/../../partials/resubmission-relationship.php';
require __DIR__ . '/../../partials/mfr-relationship.php';
?>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-6">
        <h2 class="mb-4 text-base font-semibold text-gray-900">Document Information</h2>
        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Tracking Number</dt>
                <dd class="mt-1 font-mono text-sm font-medium text-gray-900">
                    <?= htmlspecialchars($trackingNumber) ?>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Document Type</dt>
                <dd class="mt-1 text-sm text-gray-900">
                    <?php if (!empty($document['document_type_name'])): ?>
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold"
                              style="background-color: <?= htmlspecialchars($document['document_type_badge_color'] ?? '#2563EB') ?>1a;
                                     color: <?= htmlspecialchars($document['document_type_badge_color'] ?? '#2563EB') ?>;">
                            <?= htmlspecialchars($document['document_type_name']) ?>
                        </span>
                    <?php else: ?>
                        <span class="italic text-gray-400">—</span>
                    <?php endif; ?>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Status</dt>
                <dd class="mt-1">
                    <?php $bc = $document['status_badge_color'] ?? '#6B7280'; ?>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                          style="background-color: <?= htmlspecialchars($bc) ?>1a;
                                 color: <?= htmlspecialchars($bc) ?>;">
                        <span class="h-1.5 w-1.5 rounded-full" style="background-color: <?= htmlspecialchars($bc) ?>;"></span>
                        <?= htmlspecialchars($document['status_name'] ?? 'Unknown') ?>
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Date Received</dt>
                <dd class="mt-1 text-sm text-gray-900">
                    <?= htmlspecialchars(date('F j, Y', strtotime($document['date_received']))) ?>
                    <span class="text-xs text-gray-500">
                        at <?= htmlspecialchars(date('g:i A', strtotime($document['time_received']))) ?>
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Current Phase</dt>
                <dd class="mt-1 text-sm text-gray-900">
                    <?= htmlspecialchars(plenaryShowPhase($document['current_phase'] ?? '')) ?>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Source Type</dt>
                <dd class="mt-1 text-sm text-gray-900">
                    <?= htmlspecialchars($document['source_type_name'] ?? '—') ?>
                </dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Subject Matter</dt>
                <dd class="mt-1 text-sm text-gray-900 whitespace-pre-wrap leading-6"><?= escape_trimmed_text($document['subject_matter'] ?? '—') ?></dd>
            </div>
            <?php require __DIR__ . '/../../partials/subject-matter-revisions.php'; ?>
            <?php if (!empty($document['source_name'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Source</dt>
                    <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['source_name']) ?></dd>
                </div>
            <?php endif; ?>
            <?php if (!empty($document['remarks'])): ?>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Remarks</dt>
                    <dd class="mt-1 text-sm italic text-gray-900 whitespace-pre-wrap leading-6">&ldquo;<?= escape_trimmed_text($document['remarks']) ?>&rdquo;</dd>
                </div>
            <?php endif; ?>
        </dl>
    </section>

    <?php require __DIR__ . '/../../partials/source-information.php'; ?>

    <!-- Attachments --------------------------------------------------------->
    <section class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-6">
        <h2 class="mb-4 text-base font-semibold text-gray-900">
            Attachments
            <span class="ml-1.5 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">
                <?= count($attachments) ?>
            </span>
        </h2>
        <?php if (empty($attachments)): ?>
            <p class="text-sm text-gray-400">No attachments.</p>
        <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($attachments as $att): ?>
                    <?php
                    $attachmentPath = ltrim((string) ($att['stored_path'] ?? ''), '/');
                    $attachmentUrl = BASE_URL . '/public/' . $attachmentPath;
                    $attachmentName = (string) ($att['file_name'] ?? 'Attachment');
                    ?>
                    <div class="flex flex-col gap-3 rounded-xl border border-gray-100 bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-start gap-3 sm:items-center">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-primary">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="break-words text-sm font-medium text-gray-800 sm:truncate">
                                    <?= htmlspecialchars($attachmentName) ?>
                                </p>
                                <p class="mt-0.5 break-words text-xs leading-relaxed text-gray-500">
                                    <?= htmlspecialchars(number_format(((int) ($att['file_size'] ?? 0)) / 1024, 1)) ?> KB
                                    <?php if (!empty($att['phase'])): ?>
                                        &middot; <?= htmlspecialchars(plenaryShowPhase($att['phase'])) ?>
                                    <?php endif; ?>
                                    <?php if (!empty($att['uploaded_by_username'])): ?>
                                        &middot; by <?= htmlspecialchars($att['uploaded_by_username']) ?>
                                    <?php endif; ?>
                                    <?php if (!empty($att['created_at'])): ?>
                                        &middot; <?= htmlspecialchars(date('M j, Y g:i A', strtotime($att['created_at']))) ?>
                                    <?php endif; ?>
                                    <?php if (!empty($att['attachment_type'])): ?>
                                        &middot; <?= htmlspecialchars(ucwords(strtolower(str_replace('_', ' ', $att['attachment_type'])))) ?>
                                    <?php endif; ?>
                                    <?php if (!empty($att['report_number'])): ?>
                                        &middot; Committee Report #<?= htmlspecialchars($att['report_number']) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <?php if ($attachmentPath !== ''): ?>
                            <div class="grid grid-cols-2 gap-2 sm:ml-4 sm:flex sm:shrink-0 sm:items-center">
                                <a href="<?= htmlspecialchars($attachmentUrl) ?>"
                                   target="_blank" rel="noopener"
                                   class="inline-flex justify-center rounded-lg bg-primary px-3 py-2 text-xs font-semibold text-white hover:bg-primary-hover transition sm:py-1.5">
                                    Preview
                                </a>
                                <a href="<?= htmlspecialchars($attachmentUrl) ?>"
                                   download
                                   class="inline-flex justify-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-medium text-gray-600 hover:bg-gray-50 transition sm:py-1.5">
                                    Download
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- ─────────────────────────────────────────────────────────────────────── -->
    <!-- Terminal outcome notice (Noted / Remanded / Withdrawn)                 -->
    <!-- ─────────────────────────────────────────────────────────────────────── -->
    <?php if ($isTerminalOutcome): ?>
        <section class="rounded-2xl border border-gray-300 bg-gray-100 p-4 sm:p-6">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-200">
                    <svg class="h-5 w-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">
                        Status: <?= htmlspecialchars($displayStatusName) ?>
                    </h2>
                    <p class="mt-1 text-sm text-gray-600">
                        This outcome is final. No further Plenary processing actions can be taken. The document
                        record, its files and its full history are retained below.
                    </p>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- ─────────────────────────────────────────────────────────────────────── -->
    <!-- Section 3: Pre-Decision Form (only for the owning user after accept)   -->
    <!-- ─────────────────────────────────────────────────────────────────────── -->
    <?php if ($canEditPreDecision): ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-6" style="order: -2">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-gray-900">Pre-Decision Status</h2>
            </div>

            <?php if ($hasRecordedPreDecision): ?>
                <p class="text-sm text-gray-600">
                    This pre-decision status has already been recorded and cannot be changed.
                </p>
            <?php else: ?>
            <form method="POST" action="<?= BASE_URL ?>/plenary/inbox/process" class="space-y-4">
                <input type="hidden" name="document_id" value="<?= $documentId ?>">
                <input type="hidden" name="action"      value="pre_decision">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <!-- Pre-decision status -->
                    <div>
                        <label for="pre_decision_status_id"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Status <span class="text-red-500">*</span>
                        </label>
                        <select id="pre_decision_status_id" name="pre_decision_status_id" required
                                class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm
                                       text-gray-800 focus:border-primary focus:outline-none focus:ring-2
                                       focus:ring-primary/20">
                            <option value="">— Select status —</option>
                            <?php foreach ($preDecisionStatuses as $ps): ?>
                                <option value="<?= (int) $ps['id'] ?>"
                                    <?= (int) ($old['pre_decision_status_id'] ?? ($plenaryDetails['status_id'] ?? 0)) === (int) $ps['id']
                                        ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ps['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($isDeferred): ?>
                            <p class="mt-1 text-xs text-amber-600">
                                You may also submit compliance updates below to resume processing.
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Remarks -->
                    <div>
                        <label for="predecision_remarks"
                               class="block text-sm font-medium text-gray-700 mb-1">Remarks</label>
                        <textarea id="predecision_remarks" name="remarks" rows="2"
                                  class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm
                                         text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none
                                         focus:ring-2 focus:ring-primary/20"
                                  placeholder="Optional remarks for this pre-decision status…"><?= htmlspecialchars(
                            $old['remarks'] ?? ($plenaryDetails['remarks'] ?? '')
                        ) ?></textarea>
                    </div>
                </div>

                <div class="flex flex-col items-stretch gap-3 sm:flex-row sm:items-center sm:justify-end">
                    <button type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5
                                   text-sm font-semibold text-white hover:bg-primary-dark transition
                                   focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M5 13l4 4L19 7"/>
                        </svg>
                        Save Pre-Decision
                    </button>
                </div>
            </form>
            <?php endif; ?>
        </section>

        <!-- ─────────────────────────────────────────────────────────────────── -->
        <!-- Section 3b: Compliance Submission (Deferred → resume processing)   -->
        <!-- ─────────────────────────────────────────────────────────────────── -->
        <?php if ($canSubmitCompliance): ?>
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-6">
                <div class="mb-4 flex items-start gap-2">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100">
                        <svg class="h-4 w-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-amber-900">Submit Compliance Updates</h2>
                        <p class="mt-1 text-xs text-amber-700">
                            This document is <strong>Deferred</strong> and is on standby. Record your compliance
                            remarks and attach one or more compliance files to return it to processing. Existing
                            files and remarks are kept in the document history.
                        </p>
                    </div>
                </div>

                <form method="POST" action="<?= BASE_URL ?>/plenary/inbox/process"
                      enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="document_id" value="<?= $documentId ?>">
                    <input type="hidden" name="action"      value="submit_compliance">

                    <div>
                        <label for="compliance_remarks" class="block text-sm font-medium text-gray-700 mb-1">
                            Compliance Remarks <span class="text-red-500">*</span>
                        </label>
                        <textarea id="compliance_remarks" name="remarks" rows="3" required
                                  class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm
                                         text-gray-800 placeholder-gray-400 focus:border-amber-400 focus:outline-none
                                         focus:ring-2 focus:ring-amber-400/20"
                                  placeholder="Describe the compliance action taken…"><?= htmlspecialchars(
                            $old['remarks'] ?? ''
                        ) ?></textarea>
                    </div>

                    <div>
                        <label for="compliance_files" class="block text-sm font-medium text-gray-700 mb-1">
                            Compliance Files <span class="text-red-500">*</span>
                        </label>
                        <input type="file" id="compliance_files" name="compliance_files[]" multiple required
                               accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.webp"
                               class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm
                                      text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-amber-100
                                      file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-amber-700
                                      hover:file:bg-amber-200 focus:border-amber-400 focus:outline-none
                                      focus:ring-2 focus:ring-amber-400/20">
                        <p class="mt-1 text-xs text-gray-400">
                            Attach one or more files (maximum 10, up to 25&nbsp;MB each).
                        </p>
                    </div>

                    <div class="flex flex-col items-stretch gap-3 sm:flex-row sm:items-center">
                        <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-amber-600 px-4 py-2.5
                                       text-sm font-semibold text-white hover:bg-amber-700 transition
                                       focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 sm:w-auto">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M5 13l4 4L19 7"/>
                            </svg>
                            Submit Compliance &amp; Resume Processing
                        </button>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <!-- ─────────────────────────────────────────────────────────────────── -->
        <!-- Section 4: Plenary Processing Form (For Encoding only)         -->
        <!-- ─────────────────────────────────────────────────────────────────── -->
        <?php if ($canSaveProcessing): ?>
            <?php if ($isCases): ?>
            <!-- ── Cases fast-path: no details needed, just advance to FR ── -->
            <section class="rounded-2xl border border-indigo-200 bg-indigo-50 p-4 sm:p-6" style="order: -1" aria-label="Send to First Reading">
                <div class="mb-4 flex items-start gap-2">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-100">
                        <svg class="h-4 w-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-indigo-900">Send to First Reading — Petitions</h2>
                        <p class="mt-1 text-xs text-indigo-700 leading-5">
                            Complaints and Administrative Cases do not require Proposed Number, Authors,
                            Committees, or Session Type at this stage.
                            Clicking <strong>Send to First Reading</strong> will advance this document
                            directly to the <strong>First Reading → Petitions</strong> queue.
                        </p>
                    </div>
                </div>
                <form id="sendPetitionsToFirstReadingForm" method="POST" action="<?= BASE_URL ?>/plenary/inbox/process" class="space-y-4">
                    <input type="hidden" name="document_id" value="<?= $documentId ?>">
                    <input type="hidden" name="action"      value="save_processing">
                    <div class="flex flex-col items-stretch gap-3 pt-1 sm:flex-row sm:items-center">
                        <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5
                                       text-sm font-semibold text-white hover:bg-indigo-700 transition
                                       focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 sm:w-auto">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                            Send to First Reading
                        </button>
                    </div>
                </form>
                <div id="confirmSendPetitionsDialog"
                     class="fixed inset-0 z-[9999] hidden items-center justify-center p-4"
                     role="dialog" aria-modal="true" aria-labelledby="confirmSendPetitionsTitle">
                    <button type="button" id="confirmSendPetitionsBackdrop"
                            class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm"
                            aria-label="Close confirmation"></button>
                    <div class="relative z-10 max-h-[calc(100vh-2rem)] w-full max-w-lg overflow-y-auto rounded-2xl
                                border border-gray-100 bg-white shadow-2xl">
                        <div class="p-6">
                            <h3 id="confirmSendPetitionsTitle" class="text-lg font-semibold text-gray-900">
                                Confirm Send to First Reading
                            </h3>
                            <p class="mt-2 text-sm leading-6 text-gray-600">
                                This document will move directly to the <strong>First Reading → Petitions</strong> queue.
                                No proposed number, authors, committees, or session type will be required at this stage.
                            </p>
                            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                                <button type="button" id="cancelSendPetitions"
                                        class="inline-flex justify-center rounded-xl border border-gray-300 bg-white px-4 py-2.5
                                               text-sm font-semibold text-gray-700 transition hover:bg-gray-50
                                               focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2">
                                    Cancel
                                </button>
                                <button type="button" id="confirmSendPetitions"
                                        class="inline-flex justify-center rounded-xl bg-indigo-600 px-4 py-2.5
                                               text-sm font-semibold text-white transition hover:bg-indigo-700
                                               focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    Yes, Send to First Reading
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <script>
                    (function () {
                        var form = document.getElementById('sendPetitionsToFirstReadingForm');
                        var modal = document.getElementById('confirmSendPetitionsDialog');
                        var cancelButton = document.getElementById('cancelSendPetitions');
                        var confirmButton = document.getElementById('confirmSendPetitions');
                        var backdrop = document.getElementById('confirmSendPetitionsBackdrop');

                        if (!form || !modal || !cancelButton || !confirmButton || !backdrop) return;

                        function closeModal() {
                            modal.classList.add('hidden');
                            modal.classList.remove('flex');
                        }

                        form.addEventListener('submit', function (event) {
                            if (form.dataset.confirmed === 'true') return;
                            event.preventDefault();
                            modal.classList.remove('hidden');
                            modal.classList.add('flex');
                            confirmButton.focus();
                        });

                        cancelButton.addEventListener('click', function () {
                            closeModal();
                        });

                        backdrop.addEventListener('click', closeModal);

                        document.addEventListener('keydown', function (event) {
                            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                                closeModal();
                            }
                        });

                        confirmButton.addEventListener('click', function () {
                            form.dataset.confirmed = 'true';
                            closeModal();
                            form.requestSubmit();
                            delete form.dataset.confirmed;
                        });
                    })();
                </script>
            </section>
            <?php else: ?>
            <section class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-6" style="order: -1">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-gray-900">Plenary Processing Details</h2>
                    <p class="text-xs text-gray-600">Available because status is "For Encoding"</p>
                </div>

                <?php
                // Current proposed number, dates, etc. for pre-population
                $currentProposedNum  = $old['proposed_number']          ?? ($plenaryDetails['proposed_number']          ?? '');
                $currentSequenceNum  = $old['proposed_number_sequence'] ?? ($currentProposedSequence ?? '');
                $currentProposedYear = (int) ($currentProposedYear ?? date('Y'));
                $currentSubject      = $old['subject_matter']            ?? $document['subject_matter'];
                $currentTargetDate   = $old['target_first_reading_date'] ?? ($plenaryDetails['target_first_reading_date'] ?? '');
                $currentSessionType  = $old['session_type']              ?? ($plenaryDetails['session_type']             ?? '');
                $currentAddlDetails  = $old['additional_details']        ?? ($plenaryDetails['additional_details']       ?? '');
                $currentAuthorIds    = isset($old['author_ids'])    ? array_map('intval', (array)$old['author_ids'])    : array_column($authors,   'sp_member_id');
                $currentCoAuthorIds  = isset($old['co_author_ids']) ? array_map('intval', (array)$old['co_author_ids']) : array_column($coAuthors, 'sp_member_id');
                $currentCmtIds       = isset($old['committee_ids']) ? array_map('intval', (array)$old['committee_ids']) : array_column($docCommittees, 'committee_id');

                // Normalise option lists for the searchable multi-select widgets.
                $spMembersForJs = array_map(static function ($m) {
                    return [
                        'sp_member_id' => (int) ($m['sp_member_id'] ?? 0),
                        'full_name'    => trim(implode(' ', array_filter([
                            $m['first_name']  ?? '',
                            $m['middle_name'] ?? '',
                            $m['last_name']   ?? '',
                            $m['suffix']      ?? '',
                        ]))),
                        'position'     => $m['position'] ?? '',
                        'is_selectable' => !empty($m['is_active'])
                            && empty($m['is_deleted'])
                            && !empty($m['is_in_active_term']),
                    ];
                }, $spMembers);

                $committeesForJs = array_map(static function ($c) {
                    return [
                        'id' => (int) ($c['id'] ?? 0),
                        'name' => $c['name'] ?? '',
                        'is_selectable' => !empty($c['is_active']) && empty($c['is_deleted']),
                    ];
                }, $committees);

                $spMembersJson  = json_encode(array_values($spMembersForJs),  JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                $committeesJson = json_encode(array_values($committeesForJs), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                ?>

                <form method="POST" action="<?= BASE_URL ?>/plenary/inbox/process" class="space-y-6"
                      data-ms-processing-form>
                    <input type="hidden" name="document_id" value="<?= $documentId ?>">
                    <input type="hidden" name="action"      value="save_processing">
                    <!-- Selections made in the searchable dropdowns are serialized here on submit. -->
                    <div data-ms-post hidden></div>

                    <!-- Subject Matter -->
                    <div>
                        <label for="subject_matter" class="block text-sm font-medium text-gray-700 mb-1">
                            Subject Matter <span class="text-red-500">*</span>
                        </label>
                        <textarea id="subject_matter" name="subject_matter" rows="3" required
                                  maxlength="5000"
                                  class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm
                                         text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none
                                         focus:ring-2 focus:ring-primary/20"
                                  placeholder="Subject matter of the document…"><?= htmlspecialchars($currentSubject) ?></textarea>
                        <p class="mt-1 text-xs text-gray-400">
                            <?php if ($isCommunication): ?>
                                This updates the communication's title.
                            <?php else: ?>
                                Preserve or update the subject matter as needed for the plenary record.
                            <?php endif; ?>
                        </p>
                    </div>

                    <?php if (!$isCommunication): ?>
                    <!-- Proposed Number -->
                    <div data-proposed-number-validation
                         data-validation-url="<?= htmlspecialchars(BASE_URL . '/plenary/inbox/proposed-number-validation', ENT_QUOTES, 'UTF-8') ?>"
                         data-document-id="<?= $documentId ?>"
                         data-prefix="<?= htmlspecialchars($standardPrefix, ENT_QUOTES, 'UTF-8') ?>"
                         data-year="<?= (int) $currentProposedYear ?>">
                        <label for="proposed_number" class="block text-sm font-medium text-gray-700 mb-1">
                            Proposed No.
                            <?php if (!$proposedNumberExempt): ?>
                                <span class="text-red-500">*</span>
                            <?php else: ?>
                                <span class="text-xs font-normal text-gray-400">
                                    (not required for <?= htmlspecialchars($document['document_type_name'] ?? 'this type') ?>)
                                </span>
                            <?php endif; ?>
                        </label>
                        <?php if (!empty($standardPrefix)): ?>
                            <div class="mt-1 flex items-center gap-2 font-mono text-sm">
                                <span class="shrink-0 font-sans text-gray-600"><?= htmlspecialchars($standardPrefix) ?> -</span>
                                <input type="text" id="proposed_number_sequence" name="proposed_number_sequence"
                                       data-proposed-number-input
                                       required maxlength="10" inputmode="numeric" pattern="[0-9]{1,10}"
                                       value="<?= htmlspecialchars($currentSequenceNum) ?>"
                                       placeholder="e.g. 123"
                                       autocomplete="off"
                                       class="min-w-0 flex-1 rounded-xl border border-gray-300 bg-white px-3 py-2 font-sans text-sm
                                              text-gray-800 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                                <span class="shrink-0 font-sans text-gray-600">- <?= htmlspecialchars((string) $currentProposedYear) ?></span>
                            </div>
                            <input type="hidden" name="proposed_number" data-proposed-number-value value="<?= htmlspecialchars($currentProposedNum) ?>">
                        <?php else: ?>
                            <input type="text" id="proposed_number" name="proposed_number"
                                   data-proposed-number-input
                                   value="<?= htmlspecialchars($currentProposedNum) ?>"
                                   maxlength="50"
                                   <?= !$proposedNumberExempt ? 'required' : '' ?>
                                   placeholder="e.g. SB-2026-001"
                                   class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm
                                          text-gray-800 placeholder-gray-400 focus:border-primary focus:outline-none
                                          focus:ring-2 focus:ring-primary/20">
                        <?php endif; ?>
                        <p class="mt-1 text-xs text-gray-400">
                            <?php if (!empty($standardPrefix)): ?>
                                Legislative Term: <strong><?= htmlspecialchars($legislativeTerm['name'] ?? 'No active term') ?></strong>
                                <br>Enter the sequence only. The sequence resets to 1 in each legislative term.
                            <?php else: ?>
                                Enter the proposed number in the format used by your office.
                            <?php endif; ?>
                            <br>Duplicate numbers are allowed only for documents in the same resubmission chain.
                        </p>
                        <p class="mt-1 hidden text-sm" data-proposed-number-status aria-live="polite"></p>
                    </div>

                    <!-- Authors and Co-Authors -->
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <!-- Authors -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Authors
                                <span class="text-xs font-normal text-gray-400">(select one or more)</span>
                            </label>
                            <p class="mb-2 text-xs text-gray-500">
                                Search and select members assigned to the active legislative term.
                            </p>
                            <div class="ar-multi-select" data-list-key="spMembers" data-role="AUTHOR"
                                 data-selected="<?= htmlspecialchars(json_encode(array_values($currentAuthorIds)), ENT_QUOTES, 'UTF-8') ?>">
                                <button type="button" class="ar-select-all mb-2 rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">
                                    Select all members
                                </button>
                                <div class="ar-multi-control">
                                    <div class="ar-multi-chips"></div>
                                    <input type="text" class="ar-multi-filter"
                                           placeholder="Search authors…"
                                           aria-label="Search authors" role="combobox"
                                           aria-expanded="false" aria-autocomplete="list" autocomplete="off">
                                    <button type="button" class="ar-multi-toggle" aria-label="Show author options">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                </div>
                                <div class="ar-multi-dropdown hidden" role="listbox" aria-multiselectable="true"><div class="ar-multi-options"></div></div>
                                <div class="ar-multi-post-fields hidden"></div>
                            </div>
                        </div>

                        <!-- Co-Authors -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Co-Authors
                                <span class="text-xs font-normal text-gray-400">(select zero or more)</span>
                            </label>
                            <p class="mb-2 text-xs text-gray-500">
                                Search and select active-term members. A member already set as an Author cannot be chosen here.
                            </p>
                            <div class="ar-multi-select" data-list-key="spMembers" data-role="CO_AUTHOR"
                                 data-selected="<?= htmlspecialchars(json_encode(array_values($currentCoAuthorIds)), ENT_QUOTES, 'UTF-8') ?>">
                                <button type="button" class="ar-select-all mb-2 rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">
                                    Select all members
                                </button>
                                <div class="ar-multi-control">
                                    <div class="ar-multi-chips"></div>
                                    <input type="text" class="ar-multi-filter"
                                           placeholder="Search co-authors…"
                                           aria-label="Search co-authors" role="combobox"
                                           aria-expanded="false" aria-autocomplete="list" autocomplete="off">
                                    <button type="button" class="ar-multi-toggle" aria-label="Show co-author options">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                </div>
                                <div class="ar-multi-dropdown hidden" role="listbox" aria-multiselectable="true"><div class="ar-multi-options"></div></div>
                                <div class="ar-multi-post-fields hidden"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Committee Referral -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Committee Referral
                            <span class="text-xs font-normal text-gray-400">(select one or more)</span>
                        </label>
                        <p class="mb-2 text-xs text-gray-500">Search and select multiple committees.</p>
                        <div class="ar-multi-select" data-list-key="committees"
                             data-selected="<?= htmlspecialchars(json_encode(array_values($currentCmtIds)), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="button" class="ar-select-all mb-2 rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50"
                                    data-select-label="committees">
                                Select all committees
                            </button>
                            <div class="ar-multi-control">
                                <div class="ar-multi-chips"></div>
                                <input type="text" class="ar-multi-filter"
                                       placeholder="Search and select committees…"
                                       aria-label="Search committees" role="combobox"
                                       aria-expanded="false" aria-autocomplete="list" autocomplete="off">
                                <button type="button" class="ar-multi-toggle" aria-label="Show committee options">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                            </div>
                            <div class="ar-multi-dropdown hidden" role="listbox" aria-multiselectable="true"><div class="ar-multi-options"></div></div>
                            <div class="ar-multi-post-fields hidden"></div>
                        </div>
                    </div>
                    <?php endif; // !$isCommunication (Proposed Number + authors + committees) ?>

                    <!-- Target First Reading Date + Session Type -->
                    <div class="grid grid-cols-1 gap-4 <?= $isCommunication ? '' : 'sm:grid-cols-2' ?>">
                        <div>
                            <label for="target_first_reading_date"
                                   class="block text-sm font-medium text-gray-700 mb-1">
                                Target First Reading Date
                            </label>
                            <input type="date" id="target_first_reading_date"
                                   name="target_first_reading_date"
                                   value="<?= htmlspecialchars($currentTargetDate) ?>"
                                   class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2
                                          text-sm text-gray-800 focus:border-primary focus:outline-none
                                          focus:ring-2 focus:ring-primary/20">
                        </div>

                        <?php if (!$isCommunication): ?>
                        <div>
                            <label for="session_type"
                                   class="block text-sm font-medium text-gray-700 mb-1">
                                Session Type
                            </label>
                            <select id="session_type" name="session_type"
                                    class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2
                                           text-sm text-gray-800 focus:border-primary focus:outline-none
                                           focus:ring-2 focus:ring-primary/20">
                                <option value="">— Select session type —</option>
                                <?php foreach ($sessionTypeLabels as $val => $label): ?>
                                    <option value="<?= htmlspecialchars($val) ?>"
                                        <?= $currentSessionType === $val ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Additional Details -->
                    <?php if (!$isCommunication): ?>
                    <div>
                        <label for="additional_details" class="block text-sm font-medium text-gray-700 mb-1">
                            Additional Details
                        </label>
                        <textarea id="additional_details" name="additional_details" rows="3"
                                  class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2
                                         text-sm text-gray-800 placeholder-gray-400 focus:border-primary
                                         focus:outline-none focus:ring-2 focus:ring-primary/20"
                                  placeholder="Any additional notes or details…"><?= htmlspecialchars($currentAddlDetails) ?></textarea>
                    </div>
                    <?php endif; ?>

                    <div class="flex flex-col items-stretch gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:items-center sm:justify-end">
                        <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary px-5 py-2.5
                                       text-sm font-semibold text-white hover:bg-primary-dark transition
                                       focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 sm:w-auto">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                            </svg>
                            Save Processing Details
                        </button>
                    </div>
                </form>

                <style>
                /* Searchable multi-select — mirrors the archived-records pattern. */
                .ar-multi-select { position:relative; }
                .ar-multi-control { display:flex; min-height:2.75rem; flex-wrap:wrap; align-items:center; gap:0.375rem; border:1px solid #e5e7eb; border-radius:0.75rem; background:#fff; padding:0.375rem 0.5rem 0.375rem 0.75rem; }
                .ar-multi-control:focus-within { border-color:var(--color-primary,#1d4ed8); box-shadow:0 0 0 3px rgba(29,78,216,.12); }
                .ar-multi-chips { display:contents; }
                .ar-multi-filter { min-width:10rem; flex:1; border:0; background:transparent; padding:0.25rem 0; color:#1f2937; font-size:0.875rem; outline:none; }
                .ar-multi-filter::placeholder { color:#9ca3af; }
                .ar-multi-toggle { display:flex; height:1.75rem; width:1.75rem; flex-shrink:0; align-items:center; justify-content:center; border:0; border-radius:0.5rem; background:transparent; color:#9ca3af; cursor:pointer; }
                .ar-multi-toggle:hover { background:#f3f4f6; color:#4b5563; }
                .ar-multi-dropdown { position:absolute; top:calc(100% + 4px); left:0; right:0; z-index:210; max-height:15rem; overflow-y:auto; border:1px solid #e5e7eb; border-radius:0.75rem; background:#fff; box-shadow:0 10px 25px -5px rgba(0,0,0,.12),0 4px 10px -3px rgba(0,0,0,.07); }
                .ar-multi-dropdown.hidden { display:none; }
                .ar-multi-option { display:flex; width:100%; align-items:center; gap:0.625rem; border:0; background:#fff; padding:0.625rem 0.75rem; text-align:left; color:#374151; font-size:0.875rem; cursor:pointer; }
                .ar-multi-option:hover,.ar-multi-option.ar-option-focused { background:#eff6ff; color:#1d4ed8; }
                .ar-multi-option[aria-selected="true"] { background:#eff6ff; color:#1d4ed8; font-weight:600; }
                .ar-multi-option.ar-option-disabled,.ar-multi-option.ar-option-disabled:hover { background:#f9fafb; color:#9ca3af; cursor:not-allowed; }
                .ar-multi-option-check { display:flex; height:1rem; width:1rem; flex-shrink:0; align-items:center; justify-content:center; border:1px solid #d1d5db; border-radius:0.25rem; }
                .ar-multi-option[aria-selected="true"] .ar-multi-option-check { border-color:#1d4ed8; background:#1d4ed8; color:#fff; }
                .ar-multi-chip { display:inline-flex; max-width:100%; align-items:center; gap:0.25rem; border:1px solid #bfdbfe; border-radius:9999px; background:#eff6ff; padding:0.2rem 0.35rem 0.2rem 0.625rem; color:#1d4ed8; font-size:0.75rem; font-weight:500; }
                .ar-multi-chip-label { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
                .ar-multi-chip-remove { display:flex; height:1rem; width:1rem; flex-shrink:0; align-items:center; justify-content:center; border:0; border-radius:50%; background:transparent; color:#60a5fa; cursor:pointer; }
                .ar-multi-chip-remove:hover { background:#bfdbfe; color:#1d4ed8; }
                .ar-multi-empty { padding:0.75rem; color:#9ca3af; text-align:center; font-size:0.8125rem; }
                </style>

                <script>
                // Searchable multi-select for Authors, Co-Authors and Committees.
                // Selections are serialized into the original POST field names on submit;
                // SP members already chosen as Authors are disabled in the Co-Authors list.
                (function () {
                'use strict';

                var DATA = {
                    spMembers:  <?= $spMembersJson ?>,
                    committees: <?= $committeesJson ?>
                };

                var widgets = [];

                function showErrorToast(message) {
                    var container = document.getElementById('multi-select-toast-container');
                    if (!container) {
                        container = document.createElement('div');
                        container.id = 'multi-select-toast-container';
                        container.className = 'pointer-events-none fixed top-24 right-6 z-50 space-y-2';
                        document.body.appendChild(container);
                    }

                    var toast = document.createElement('div');
                    toast.className = 'pointer-events-auto flex max-w-sm items-center gap-3 rounded-xl border border-red-100 bg-red-50 px-4 py-3 shadow-lg';
                    toast.setAttribute('role', 'alert');

                    var iconBox = document.createElement('div');
                    iconBox.className = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600';
                    iconBox.innerHTML = '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>';

                    var content = document.createElement('div');
                    content.className = 'min-w-0 flex-1';
                    var title = document.createElement('p');
                    title.className = 'text-sm font-semibold text-red-800';
                    title.textContent = 'Error';
                    var text = document.createElement('p');
                    text.className = 'break-words text-xs text-red-700';
                    text.textContent = message;
                    content.append(title, text);
                    toast.append(iconBox, content);
                    container.appendChild(toast);

                    setTimeout(function () {
                        toast.style.transition = 'opacity 300ms, transform 300ms';
                        toast.style.opacity = '0';
                        toast.style.transform = 'translateX(20px)';
                    }, 4500);
                    setTimeout(function () { toast.remove(); }, 5000);
                }

                function initMultiSelect(widget) {
                    if (widget.dataset.msInited) { return; }
                    widget.dataset.msInited = '1';

                    var listKey   = widget.dataset.listKey;
                    var idField   = listKey === 'spMembers' ? 'sp_member_id' : 'id';
                    var nameField = listKey === 'spMembers' ? 'full_name'    : 'name';
                    var items     = DATA[listKey] || [];
                    var role      = widget.dataset.role || '';
                    var form      = widget.closest('form');

                    var chips    = widget.querySelector('.ar-multi-chips');
                    var filter   = widget.querySelector('.ar-multi-filter');
                    var toggle   = widget.querySelector('.ar-multi-toggle');
                    var dropdown = widget.querySelector('.ar-multi-dropdown');
                    var options  = widget.querySelector('.ar-multi-options');

                    var selected   = new Set(JSON.parse(widget.dataset.selected || '[]').map(String));
                    var focusedIdx = -1;

                    function saveSelection() {
                        widget.dataset.selected = JSON.stringify(Array.from(selected));
                    }

                    function renderSelectAllButton() {
                        var selectAll = widget.querySelector('.ar-select-all');
                        if (!selectAll) { return; }
                        var itemLabel = selectAll.dataset.selectLabel || 'members';
                        var selectableItems = items.filter(function (item) { return item.is_selectable !== false; });
                        var allSelected = selectableItems.length > 0 && selectableItems.every(function (item) {
                            return selected.has(String(item[idField]));
                        });
                        selectAll.textContent = allSelected ? 'Clear all' : 'Select all ' + itemLabel;
                        selectAll.setAttribute('aria-pressed', String(allSelected));
                    }

                    // A member chosen in the opposite role (AUTHOR vs CO_AUTHOR) is locked out.
                    function assignedToOtherRole(id) {
                        if (listKey !== 'spMembers' || !role || !form) { return false; }
                        return Array.prototype.slice
                            .call(form.querySelectorAll('.ar-multi-select[data-list-key="spMembers"]'))
                            .some(function (other) {
                                return other !== widget &&
                                    other.dataset.role !== role &&
                                    JSON.parse(other.dataset.selected || '[]').map(String).indexOf(String(id)) !== -1;
                            });
                    }

                    // Keep the sibling role's option list in sync after add/remove.
                    function refreshSiblings() {
                        widgets.forEach(function (other) {
                            if (other !== widget && other.dataset.listKey === 'spMembers' && other.__renderOptions) {
                                other.__renderOptions(other.querySelector('.ar-multi-filter').value);
                            }
                        });
                    }

                    function renderChips() {
                        chips.replaceChildren();
                        selected.forEach(function (id) {
                            var item = items.filter(function (o) { return String(o[idField]) === id; })[0];
                            if (!item) { return; }
                            var chip = document.createElement('span');
                            chip.className = 'ar-multi-chip';
                            var label = document.createElement('span');
                            label.className = 'ar-multi-chip-label';
                            label.textContent = String(item[nameField] || '');
                            var remove = document.createElement('button');
                            remove.type = 'button';
                            remove.className = 'ar-multi-chip-remove';
                            remove.setAttribute('aria-label', 'Remove ' + String(item[nameField] || 'selection'));
                            remove.textContent = '\u00d7';
                            remove.addEventListener('click', function (event) {
                                event.stopPropagation();
                                selected.delete(id);
                                saveSelection();
                                renderChips();
                                renderOptions(filter.value);
                                refreshSiblings();
                                filter.focus();
                            });
                            chip.append(label, remove);
                            chips.appendChild(chip);
                        });
                    }

                    function renderOptions(query) {
                        var q = String(query || '').trim().toLocaleLowerCase();
                        options.replaceChildren();
                        focusedIdx = -1;
                        var matching = items.filter(function (item) {
                            return String(item[nameField] || '').toLocaleLowerCase().indexOf(q) !== -1;
                        });
                        matching.sort(function (a, b) {
                            var aSelected = selected.has(String(a[idField]));
                            var bSelected = selected.has(String(b[idField]));
                            if (aSelected !== bSelected) { return aSelected ? -1 : 1; }
                            return 0;
                        });
                        if (!matching.length) {
                            var empty = document.createElement('div');
                            empty.className = 'ar-multi-empty';
                            empty.textContent = q ? 'No matching options' : 'No options available';
                            options.appendChild(empty);
                            renderSelectAllButton();
                            return;
                        }
                        matching.forEach(function (item) {
                            var id         = String(item[idField]);
                            var isSelected = selected.has(id);
                            var isUnavailable = item.is_selectable === false && !isSelected;
                            var isBlocked  = (assignedToOtherRole(id) && !isSelected) || isUnavailable;
                            var option = document.createElement('button');
                            option.type = 'button';
                            option.className = 'ar-multi-option' + (isBlocked ? ' ar-option-disabled' : '');
                            option.setAttribute('role', 'option');
                            option.setAttribute('aria-selected', String(isSelected));
                            option.disabled = isBlocked;
                            var check = document.createElement('span');
                            check.className = 'ar-multi-option-check';
                            if (isSelected) { check.textContent = '\u2713'; }
                            var label = document.createElement('span');
                            label.textContent = String(item[nameField] || '') +
                                (listKey === 'spMembers' && item.position ? ' \u2014 ' + item.position : '');
                            option.append(check, label);
                            option.addEventListener('click', function (event) {
                                event.stopPropagation();
                                if (isBlocked || assignedToOtherRole(id)) { return; }
                                if (selected.has(id)) { selected.delete(id); } else { selected.add(id); }
                                saveSelection();
                                renderChips();
                                renderOptions(filter.value);
                                renderSelectAllButton();
                                refreshSiblings();
                                filter.focus();
                            });
                            options.appendChild(option);
                        });
                        renderSelectAllButton();
                    }

                    function focusOption(delta) {
                        var opts = Array.prototype.slice.call(
                            options.querySelectorAll('.ar-multi-option:not(:disabled)')
                        );
                        if (!opts.length) { return; }
                        if (focusedIdx >= 0 && opts[focusedIdx]) {
                            opts[focusedIdx].classList.remove('ar-option-focused');
                        }
                        focusedIdx += delta;
                        if (focusedIdx < 0) { focusedIdx = opts.length - 1; }
                        if (focusedIdx >= opts.length) { focusedIdx = 0; }
                        opts[focusedIdx].classList.add('ar-option-focused');
                        opts[focusedIdx].scrollIntoView({ block: 'nearest' });
                    }

                    function openDropdown() {
                        dropdown.classList.remove('hidden');
                        filter.setAttribute('aria-expanded', 'true');
                        renderOptions(filter.value);
                    }
                    function closeDropdown() {
                        dropdown.classList.add('hidden');
                        filter.setAttribute('aria-expanded', 'false');
                    }

                    filter.addEventListener('focus', openDropdown);
                    filter.addEventListener('input', function () { renderOptions(filter.value); });
                    var selectAll = widget.querySelector('.ar-select-all');
                    if (selectAll) {
                        selectAll.addEventListener('click', function () {
                            var allIds = items.filter(function (item) {
                                return item.is_selectable !== false;
                            }).map(function (item) { return String(item[idField]); });
                            var blockedIds = allIds.filter(assignedToOtherRole);
                            if (blockedIds.length > 0) {
                                showErrorToast('Remove the selections in the other role before selecting all members here.');
                                return;
                            }
                            if (allIds.length > 0 && allIds.every(function (id) { return selected.has(id); })) {
                                selected.clear();
                            } else {
                                allIds.forEach(function (id) { selected.add(id); });
                            }
                            saveSelection();
                            renderChips();
                            renderOptions(filter.value);
                            refreshSiblings();
                        });
                    }
                    filter.addEventListener('keydown', function (event) {
                        if (event.key === 'Escape') { closeDropdown(); return; }
                        if (event.key === 'ArrowDown') { event.preventDefault(); focusOption(1); return; }
                        if (event.key === 'ArrowUp')   { event.preventDefault(); focusOption(-1); return; }
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            var target = focusedIdx >= 0
                                ? options.querySelectorAll('.ar-multi-option:not(:disabled)')[focusedIdx]
                                : options.querySelector('.ar-multi-option:not(:disabled)');
                            if (target) { target.click(); }
                            return;
                        }
                        if (event.key === 'Backspace' && !filter.value && selected.size) {
                            selected.delete(Array.from(selected).pop());
                            saveSelection(); renderChips(); renderOptions(''); refreshSiblings();
                        }
                    });

                    toggle.addEventListener('click', function (event) {
                        event.stopPropagation();
                        if (dropdown.classList.contains('hidden')) { filter.focus(); openDropdown(); }
                        else { closeDropdown(); }
                    });
                    widget.querySelector('.ar-multi-control').addEventListener('click', function (event) {
                        if (event.target !== toggle && !event.target.closest('.ar-multi-chip-remove')) {
                            filter.focus();
                        }
                    });

                    widget.__renderOptions = renderOptions;
                    renderChips();
                    renderOptions('');
                    renderSelectAllButton();
                }

                // Close any open dropdown when clicking outside of it.
                document.addEventListener('click', function (event) {
                    document.querySelectorAll('.ar-multi-select .ar-multi-dropdown:not(.hidden)').forEach(function (dropdown) {
                        var widget = dropdown.closest('.ar-multi-select');
                        if (!widget.contains(event.target)) {
                            dropdown.classList.add('hidden');
                            var f = widget.querySelector('.ar-multi-filter');
                            if (f) { f.setAttribute('aria-expanded', 'false'); }
                        }
                    });
                });

                // Emit hidden inputs using the field names the backend expects.
                function serializeMultiSelects(form) {
                    var post = form.querySelector('[data-ms-post]');
                    if (!post) { return; }
                    post.replaceChildren();
                    form.querySelectorAll('.ar-multi-select').forEach(function (widget) {
                        var name = widget.dataset.listKey === 'committees'
                            ? 'committee_ids[]'
                            : (widget.dataset.role === 'CO_AUTHOR' ? 'co_author_ids[]' : 'author_ids[]');
                        JSON.parse(widget.dataset.selected || '[]').map(String).forEach(function (id) {
                            var input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = name;
                            input.value = id;
                            post.appendChild(input);
                        });
                    });
                }

                var form = document.querySelector('[data-ms-processing-form]');
                if (form) {
                    form.querySelectorAll('.ar-multi-select').forEach(function (widget) {
                        widgets.push(widget);
                        initMultiSelect(widget);
                    });
                    form.addEventListener('submit', function () { serializeMultiSelects(form); });
                }
                })();
                </script>
            </section>
            <?php endif; // $isCases — end of Cases fast-path vs full-form branch ?>
        <?php else: ?>
            <!-- Processing form is locked — show current data read-only -->
            <?php if ($plenaryDetails): ?>
                <section class="rounded-2xl border border-gray-200 bg-gray-50 p-4 sm:p-6" style="order: -1">
                    <div class="mb-3 flex items-center gap-2">
                        <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <p class="text-sm text-gray-500 italic">
                            Plenary processing form is available only when the pre-decision status is
                            <strong>"For Encoding"</strong>.
                        </p>
                    </div>
                    <?php require __DIR__ . '/../../partials/plenary-details.php'; ?>
                </section>
            <?php endif; ?>
        <?php endif; ?>

    <?php endif; /* end $canEditPreDecision ($canProcess && !terminal) */ ?>

    <?php if ($canReturn): ?>
        <section class="rounded-2xl border border-red-200 bg-red-50 p-4 sm:p-6" style="order: -1">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-red-900">Return Document</h2>
                <p class="mt-1 text-sm text-red-700">
                    Return this document to <?= htmlspecialchars($returnOriginLabel ?? 'its original office') ?> for correction or re-routing.
                </p>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/plenary/inbox/process" class="space-y-4">
                <input type="hidden" name="document_id" value="<?= $documentId ?>">
                <input type="hidden" name="action" value="return_to_origin">
                <div>
                    <label for="return_remarks" class="block text-sm font-medium text-red-900">
                        Return reason <span class="text-red-600">*</span>
                    </label>
                    <textarea id="return_remarks" name="remarks" rows="3" required
                              class="mt-1 w-full rounded-xl border border-red-200 bg-white px-3 py-2 text-sm
                                     text-gray-800 placeholder-gray-400 focus:border-red-400 focus:outline-none
                                     focus:ring-2 focus:ring-red-400/20"
                              placeholder="Explain why this document is being returned…"><?= htmlspecialchars($old['remarks'] ?? '') ?></textarea>
                </div>
                <div class="flex flex-col items-stretch gap-3 sm:flex-row sm:justify-end">
                    <button type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-2.5
                                   text-sm font-semibold text-white transition hover:bg-red-700 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 14 4 9l5-5M4 9h11a5 5 0 0 1 5 5v0a5 5 0 0 1-5 5h-1"/>
                        </svg>
                        Return to <?= htmlspecialchars($returnOriginLabel ?? 'original office') ?>
                    </button>
                </div>
            </form>
        </section>
    <?php elseif ($canProcess && $returnOriginError !== null): ?>
        <section class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <?= htmlspecialchars($returnOriginError) ?>
        </section>
    <?php endif; ?>

    <!-- ─────────────────────────────────────────────────────────────────── -->
    <!-- Section 6: Saved Plenary Details (read-only, shown to all owners)  -->
    <!-- ─────────────────────────────────────────────────────────────────── -->
    <?php if ((!$canProcess || $isTerminalOutcome) && $plenaryDetails): ?>
        <section class="rounded-2xl border border-indigo-100 bg-indigo-50 p-4 sm:p-6">
            <h2 class="mb-4 text-base font-semibold text-indigo-900">Plenary Details (Saved)</h2>
            <?php require __DIR__ . '/../../partials/plenary-details.php'; ?>

            <!-- Authors / Co-Authors (read-only) -->
            <?php if (!empty($authors) || !empty($coAuthors)): ?>
                <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <?php if (!empty($authors)): ?>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-indigo-400">Authors</dt>
                            <dd class="mt-2 space-y-1">
                                <?php if (!empty($authors[0]['is_all_selected'])): ?>
                                    <div class="text-sm text-indigo-900">ALL</div>
                                <?php else: ?>
                                    <ol class="list-decimal space-y-1 pl-5">
                                        <?php foreach ($authors as $a): ?>
                                            <li class="text-sm text-indigo-900"><?= htmlspecialchars($a['full_name'] ?? '') ?></li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php endif; ?>
                            </dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($coAuthors)): ?>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-indigo-400">Co-Authors</dt>
                            <dd class="mt-2 space-y-1">
                                <?php if (!empty($coAuthors[0]['is_all_selected'])): ?>
                                    <div class="text-sm text-indigo-900">ALL</div>
                                <?php else: ?>
                                    <ol class="list-decimal space-y-1 pl-5">
                                        <?php foreach ($coAuthors as $a): ?>
                                            <li class="text-sm text-indigo-900"><?= htmlspecialchars($a['full_name'] ?? '') ?></li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php endif; ?>
                            </dd>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Committees (read-only) -->
            <?php if (!empty($docCommittees)): ?>
                <div class="mt-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-indigo-400">Committee Referral</dt>
                    <dd class="mt-2 flex flex-wrap gap-2">
                        <?php foreach ($docCommittees as $dc): ?>
                            <span class="inline-flex items-center rounded-lg bg-indigo-100 px-2.5 py-1
                                         text-xs font-medium text-indigo-700">
                                <?= htmlspecialchars($dc['committee_name'] ?? '') ?>
                            </span>
                        <?php endforeach; ?>
                    </dd>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- ─────────────────────────────────────────────────────────────────── -->
    <!-- Action History                                                      -->
    <!-- ─────────────────────────────────────────────────────────────────── -->
    <section class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-6">
        <h2 class="mb-4 text-base font-semibold text-gray-900">Action History</h2>
        <?php if (empty($events)): ?>
            <p class="text-sm text-gray-400">No action history recorded.</p>
        <?php else: ?>
            <ol class="relative ml-3 space-y-5 border-l border-gray-200">
                <?php foreach ($events as $ev): ?>
                    <li class="ml-6">
                        <span class="absolute -left-3 flex h-6 w-6 items-center justify-center rounded-full bg-indigo-600 text-white ring-4 ring-white">
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <p class="break-words text-sm font-semibold text-gray-800">
                            <?= htmlspecialchars(plenaryShowEvent($ev['event_type'] ?? '')) ?>
                            <?php if (!empty($ev['to_status_name'])): ?>
                                <span class="text-xs font-normal text-gray-500">
                                    → <?= htmlspecialchars($ev['to_status_name']) ?>
                                </span>
                            <?php endif; ?>
                        </p>
                        <p class="break-words text-xs text-gray-400">
                            <?= htmlspecialchars(plenaryShowPhase($ev['phase'] ?? '')) ?>
                            <?php if (!empty($ev['performed_by_username'])): ?>
                                &middot; by <?= htmlspecialchars($ev['performed_by_username']) ?>
                            <?php endif; ?>
                            <?php if (!empty($ev['created_at'])): ?>
                                &middot; <?= htmlspecialchars(date('M j, Y g:i A', strtotime($ev['created_at']))) ?>
                            <?php endif; ?>
                        </p>
                        <?php if (!empty($ev['remarks'])): ?>
                            <p class="mt-1 break-words text-xs text-gray-500 italic">
                                &ldquo;<?= htmlspecialchars($ev['remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;
                            </p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>

    <!-- Assignment History --------------------------------------------------->
    <section class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-6">
        <h2 class="mb-4 text-base font-semibold text-gray-900">Assignment History</h2>
        <?php if (empty($allAssignments)): ?>
            <p class="text-sm text-gray-400">No assignments yet.</p>
        <?php else: ?>
            <div class="space-y-3 sm:hidden">
                <?php foreach ($allAssignments as $asgn): ?>
                    <?php
                    $decision = $asgn['decision'] ?? '';
                    $decisionClass = match ($decision) {
                        'COMPLETED', 'NOTED' => 'bg-green-50 text-green-700',
                        'ACCEPTED' => 'bg-blue-50 text-blue-700',
                        'DECLINED', 'REJECTED' => 'bg-red-50 text-red-700',
                        default => 'bg-amber-50 text-amber-700',
                    };
                    ?>
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                                    <?= htmlspecialchars(plenaryShowPhase($asgn['phase'] ?? '')) ?>
                                </p>
                                <p class="mt-1 break-words text-sm font-semibold text-gray-800">
                                    <?= htmlspecialchars($asgn['role_name'] ?? $asgn['assigned_to_username'] ?? '—') ?>
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-1 text-xs font-semibold <?= $decisionClass ?>">
                                <?= htmlspecialchars(plenaryShowDecision($decision)) ?>
                            </span>
                        </div>
                        <dl class="mt-3 grid grid-cols-2 gap-3 text-xs">
                            <div>
                                <dt class="text-gray-400">Accepted By</dt>
                                <dd class="mt-0.5 break-words font-medium text-blue-700">
                                    <?= htmlspecialchars($asgn['accepted_by_username'] ?? '—') ?>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-gray-400">Date</dt>
                                <dd class="mt-0.5 break-words text-gray-600">
                                    <?= !empty($asgn['created_at'])
                                        ? htmlspecialchars(date('M j, Y', strtotime($asgn['created_at'])))
                                        : '—' ?>
                                </dd>
                            </div>
                            <?php if (!empty($asgn['accepted_at'])): ?>
                                <div class="col-span-2">
                                    <dt class="text-gray-400">Accepted At</dt>
                                    <dd class="mt-0.5 break-words text-gray-600">
                                        <?= htmlspecialchars(date('M j, Y g:i A', strtotime($asgn['accepted_at']))) ?>
                                    </dd>
                                </div>
                            <?php endif; ?>
                        </dl>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full divide-y divide-gray-100 text-left text-sm">
                    <thead>
                        <tr class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                            <th class="pb-2 pr-3">Phase</th>
                            <th class="pb-2 pr-3">Role</th>
                            <th class="pb-2 pr-3">Decision</th>
                            <th class="pb-2 pr-3">Accepted By</th>
                            <th class="pb-2">Accepted At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($allAssignments as $asgn): ?>
                            <?php
                            $decision = $asgn['decision'] ?? '';
                            $decisionClass = match ($decision) {
                                'COMPLETED', 'NOTED' => 'bg-green-50 text-green-700',
                                'ACCEPTED' => 'bg-blue-50 text-blue-700',
                                'DECLINED', 'REJECTED' => 'bg-red-50 text-red-700',
                                default => 'bg-amber-50 text-amber-700',
                            };
                            ?>
                            <tr class="text-gray-700">
                                <td class="py-2 pr-3"><?= htmlspecialchars(plenaryShowPhase($asgn['phase'] ?? '')) ?></td>
                                <td class="py-2 pr-3"><?= htmlspecialchars($asgn['role_name'] ?? $asgn['assigned_to_username'] ?? '—') ?></td>
                                <td class="py-2 pr-3">
                                    <span class="rounded-full px-2 py-1 text-xs font-semibold <?= $decisionClass ?>">
                                        <?= htmlspecialchars(plenaryShowDecision($decision)) ?>
                                    </span>
                                </td>
                                <td class="py-2 pr-3">
                                    <?php if (!empty($asgn['accepted_by_username'])): ?>
                                        <span class="font-medium text-blue-700"><?= htmlspecialchars($asgn['accepted_by_username']) ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2">
                                    <?= !empty($asgn['accepted_at'])
                                        ? htmlspecialchars(date('M j, Y g:i A', strtotime($asgn['accepted_at'])))
                                        : '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

</div>

<?php require __DIR__ . '/../../partials/accept-document-modal.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const numberField = document.querySelector('[data-proposed-number-validation]');
    const proposedNumberInput = numberField ? numberField.querySelector('[data-proposed-number-input]') : null;
    const processingForm = proposedNumberInput ? proposedNumberInput.closest('form') : null;
    const numberStatus = numberField ? numberField.querySelector('[data-proposed-number-status]') : null;

    if (numberField && proposedNumberInput && processingForm && numberStatus) {
        let validationTimer;
        let activeRequest;

        function setNumberStatus(message, state) {
            numberStatus.textContent = message;
            numberStatus.classList.remove('hidden', 'text-emerald-700', 'text-red-600', 'text-gray-500');
            numberStatus.classList.add(state === 'available' ? 'text-emerald-700' : (state === 'invalid' ? 'text-red-600' : 'text-gray-500'));
        }

        function getProposedNumber() {
            const value = proposedNumberInput.value.trim();
            const prefix = numberField.dataset.prefix;

            if (prefix) {
                if (!/^\d{1,10}$/.test(value) || Number(value) < 1) {
                    return { value: '', error: value ? 'Enter a positive sequence of up to 10 digits.' : '' };
                }

                const proposedNumber = prefix + '-' + Number(value) + '-' + numberField.dataset.year;
                const hiddenInput = processingForm.querySelector('[data-proposed-number-value]');
                if (hiddenInput) {
                    hiddenInput.value = proposedNumber;
                }
                return { value: proposedNumber, error: '' };
            }

            return { value: value, error: '' };
        }

        async function validateProposedNumber() {
            const candidate = getProposedNumber();
            proposedNumberInput.setCustomValidity('');
            if (candidate.error) {
                setNumberStatus(candidate.error, 'invalid');
                proposedNumberInput.setCustomValidity(candidate.error);
                return false;
            }
            if (!candidate.value) {
                numberStatus.classList.add('hidden');
                return true;
            }

            if (activeRequest) {
                activeRequest.abort();
            }
            activeRequest = new AbortController();
            setNumberStatus('Checking Proposed Number…', 'checking');

            const params = new URLSearchParams({
                document_id: numberField.dataset.documentId,
                proposed_number: candidate.value
            });

            try {
                const response = await fetch(numberField.dataset.validationUrl + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' },
                    signal: activeRequest.signal
                });
                const result = await response.json();
                if (!response.ok) {
                    throw new Error(result.message || 'Unable to validate this Proposed Number.');
                }

                setNumberStatus(result.message, result.available ? 'available' : 'invalid');
                proposedNumberInput.setCustomValidity(result.available ? '' : result.message);
                return result.available;
            } catch (error) {
                if (error.name === 'AbortError') {
                    return false;
                }
                const message = error.message || 'Unable to validate this Proposed Number. Please try again.';
                setNumberStatus(message, 'invalid');
                proposedNumberInput.setCustomValidity(message);
                return false;
            }
        }

        proposedNumberInput.addEventListener('input', function () {
            proposedNumberInput.setCustomValidity('');
            delete processingForm.dataset.numberValidationPassed;
            if (activeRequest) {
                activeRequest.abort();
            }
            clearTimeout(validationTimer);

            const candidate = getProposedNumber();
            if (candidate.error) {
                setNumberStatus(candidate.error, 'invalid');
                proposedNumberInput.setCustomValidity(candidate.error);
            } else if (!candidate.value) {
                numberStatus.classList.add('hidden');
            } else {
                validationTimer = setTimeout(validateProposedNumber, 350);
            }
        });

        processingForm.addEventListener('submit', function (event) {
            if (processingForm.dataset.numberValidationPassed === 'true') {
                delete processingForm.dataset.numberValidationPassed;
                return;
            }

            event.preventDefault();
            clearTimeout(validationTimer);
            validateProposedNumber().then(function (available) {
                if (!available) {
                    proposedNumberInput.reportValidity();
                    return;
                }
                processingForm.dataset.numberValidationPassed = 'true';
                processingForm.requestSubmit();
            });
        });

        if (proposedNumberInput.value.trim()) {
            validateProposedNumber();
        }
    }

    const acceptForm = document.getElementById('acceptForm');
    const acceptBtn  = document.getElementById('acceptBtn');

    if (acceptForm && acceptBtn) {
        acceptForm.addEventListener('submit', function (event) {
            if (acceptForm.dataset.confirmed !== 'true') {
                event.preventDefault();
                return;
            }

            acceptBtn.disabled = true;
            acceptBtn.innerHTML = 'Accepting…';
        });
    }
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
