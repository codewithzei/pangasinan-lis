<?php
/**
 * Plenary document — read-only full-history detail view
 *
 * Variables supplied by PlenaryReadingController::statusListShow() and
 * PlenaryReadingController::resubmissionShow():
 *   $document             array        Document row + status/type joins
 *   $backTab              string       'legislative' | 'communications'
 *   $plenaryDetails       array|null
 *   $source               array        Source information (joined lookup names)
 *   $authors              array
 *   $coAuthors            array
 *   $docCommittees        array
 *   $events               array        document_events, chronological ASC
 *   $assignments          array        document_assignments, chronological ASC
 *   $attachments          array
 *   $firstReading         array|null
 *   $secondReading        array|null
 *   $secondReadingDetails array|null
 *   $commFirstReading     array|null
 *   $commAdoption         array|null
 *   $resolutionFiles      array
 *   $casesFirstReading    array|null   Petition First Reading row (Petitions tab only)
 *   $casesAdoption        array|null   Adopted Committee Report row (Petitions tab only)
 *   $casesAdoptionFiles   array        Attachment files for adopted committee report
 *   $committeeCase            array|null   Committee case record linked by document_id (Petitions tab only)
 *   $committeeCaseProceedings array        Timeline proceedings from committee_case_actions
 *   $isPetition           bool         true when the document is on the Petitions tab
 *   $pageTitle            string
 *   $success, $error      string|null
 */

$document             = $document             ?? [];
$backTab              = $backTab              ?? 'legislative';
$plenaryDetails       = $plenaryDetails       ?? null;
$source               = $source               ?? [];
$authors              = $authors              ?? [];
$coAuthors            = $coAuthors            ?? [];
$docCommittees        = $docCommittees        ?? [];
$events               = $events               ?? [];
$assignments          = $assignments          ?? [];
$attachments          = $attachments          ?? [];
$firstReading         = $firstReading         ?? null;
$secondReading        = $secondReading        ?? null;
$secondReadingDetails = $secondReadingDetails ?? null;
$commFirstReading     = $commFirstReading     ?? null;
$commAdoption         = $commAdoption         ?? null;
$resolutionFiles      = $resolutionFiles      ?? [];
$casesFirstReading    = $casesFirstReading    ?? null;
$casesAdoption        = $casesAdoption        ?? null;
$casesAdoptionFiles   = $casesAdoptionFiles   ?? [];
$committeeCase            = $committeeCase            ?? null;
$committeeCaseProceedings = $committeeCaseProceedings ?? [];
$isResubmissionDetailView = $isResubmissionDetailView ?? false;
$documentHistoryBackRoute = $documentHistoryBackRoute ?? (in_array(auth_role(), ['Super Admin', 'Plenary'], true)
    ? 'plenary/status-list?tab=' . rawurlencode($backTab)
    : dashboard_route_for_role(auth_role()));
$documentHistoryBackLabel = $documentHistoryBackLabel
    ?? ($isResubmissionDetailView ? 'Back to documents' : 'Back to finalized documents');

$isCommTab    = ($backTab === 'communications');
$isPetition   = ($backTab === 'petitions');

function slShowDate(?string $d, string $fmt = 'M j, Y'): string {
    if (empty($d) || str_starts_with((string) $d, '0000')) { return '—'; }
    $ts = strtotime((string) $d);
    return $ts ? date($fmt, $ts) : '—';
}

function slShowDateTime(?string $d): string {
    return slShowDate($d, 'M j, Y g:i A');
}

function slShowTimelineDateTime(?string $d): string {
    if ($d !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
        return slShowDate($d);
    }
    return slShowDateTime($d);
}

function slShowPhase(?string $phase): string {
    return match ($phase) {
        'RECEIVING'    => 'Receiving',
        'ADMIN'        => 'Admin',
        'SP_SECRETARY' => 'SP Secretary',
        'PLENARY'      => 'Plenary',
        'COMMITTEE'    => 'Committee',
        'FINALIZED'    => 'Finalized',
        'FILED'        => 'Filed',
        default        => ($phase !== '' && $phase !== null) ? $phase : '—',
    };
}

function slShowDecision(?string $d): string {
    return match ($d) {
        'PENDING'   => 'Pending',
        'ACCEPTED'  => 'Accepted',
        'DECLINED'  => 'Declined',
        'NOTED'     => 'Noted',
        'REJECTED'  => 'Rejected',
        'COMPLETED' => 'Completed',
        default     => ($d !== '' && $d !== null) ? $d : '—',
    };
}

function slShowEventLabel(?string $et): string {
    return match ($et) {
        'DOCUMENT_RECEIVED'               => 'Document Received',
        'DOCUMENT_EDITED'                 => 'Document Details Updated',
        'ROUTED_TO_ADMIN'                 => 'Routed to Admin',
        'ADMIN_ACCEPTED'                  => 'Admin Accepted',
        'ADMIN_DECLINED'                  => 'Admin Declined',
        'ADMIN_RETURNED_TO_RECEIVING'     => 'Returned to Receiving',
        'ROUTED_TO_SP_SECRETARY'          => 'Routed to SP Secretary',
        'ROUTED_TO_PLENARY'               => 'Routed to Plenary',
        'ROUTED_TO_COMMITTEE'             => 'Routed to Committee',
        'DOCUMENT_NOTED'                  => 'Marked as Noted',
        'SP_SECRETARY_ACCEPTED'           => 'SP Secretary Accepted',
        'SP_SECRETARY_REJECTED'           => 'SP Secretary Rejected',
        'SP_SECRETARY_RETURNED_TO_ADMIN'  => 'SP Secretary Returned to Admin',
        'COMM_SENT_TO_FIRST_READING'      => 'Communication Sent to First Reading',
        'COMMITTEE_ACCEPTED'              => 'Committee Accepted',
        'COMMITTEE_RETURNED_TO_ADMIN'     => 'Returned to Admin by Committee',
        'COMMITTEE_RETURNED_TO_ORIGIN'    => 'Returned to Origin by Committee',
        'COMMITTEE_REPORT_CREATED'        => 'Committee Report Created',
        'COMMITTEE_ENDORSED_REFERRED'     => 'Committee Referred the Document',
        'COMMITTEE_COMMUNICATION_CREATED' => 'Committee Communication Created',
        'COMMITTEE_COMMUNICATION_AGENDA_SCHEDULED' => 'Committee Communication Agenda Scheduled',
        'COMMITTEE_COMMUNICATION_HEARING_RECORDED' => 'Committee Communication Hearing Recorded',
        'COMMITTEE_COMMUNICATION_REPORT_CREATED' => 'Committee Communication Report Created',
        'COMMITTEE_CASE_CREATED'          => 'Committee Case Created',
        'OPINION_REQUESTED'               => 'Opinion Requested',
        'AGENDA_SCHEDULED'                => 'Committee Agenda Scheduled',
        'PLENARY_ACCEPTED'                => 'Plenary Accepted',
        'PLENARY_PRE_DECISION'            => 'Pre-Decision Status Saved',
        'PLENARY_PROCESSING_SAVED'        => 'Plenary Processing Data Saved',
        'PLENARY_COMPLIANCE_SUBMITTED'    => 'Plenary Compliance Submitted',
        'PLENARY_RETURNED_TO_ADMIN'       => 'Plenary Returned to Admin',
        'RETURNED_TO_PLENARY'             => 'Returned to Plenary',
        'SECOND_READING_APPROVED'         => 'Second Reading Approved',
        'DOCUMENT_FINALIZED'              => 'Document Finalized',
        'DOCUMENT_FILED'                  => 'Document Filed',
        'PLENARY_FIRST_READING_COMPLETED' => 'First Reading Completed',
        'PLENARY_REFERRED_TO_COMMITTEE'   => 'Referred to Committee',
        'PLENARY_SECOND_READING_APPROVED' => 'Second Reading Approved',
        'PLENARY_SECOND_READING_DEFERRED' => 'Second Reading Deferred',
        'PLENARY_SECOND_READING_WITHDRAWN' => 'Second Reading Withdrawn',
        'PLENARY_SECOND_READING_REFERRED_TO_COMMITTEE' => 'Referred to Committee (Second Reading)',
        'PLENARY_FINALIZED'               => 'Finalized',
        'PLENARY_CASES_FIRST_READING_NOTED' => 'Petition Noted at First Reading',
        'PLENARY_CASES_FIRST_READING_REFERRED' => 'Petition Referred to Committee',
        'PLENARY_CASES_ADOPTED'           => 'Committee Report Adopted (Petition)',
        'PLENARY_CASES_FINALIZED'         => 'Petition Finalized',
        'PLENARY_COMM_FIRST_READING_NOTED'    => 'Communication Noted (First Reading)',
        'PLENARY_COMM_FIRST_READING_REFERRED' => 'Communication Referred to Committee',
        'PLENARY_COMM_FIRST_READING_APPROVED' => 'Communication Approved for Resolution',
        'PLENARY_COMM_ADOPTED'            => 'Committee Report Adopted',
        'PLENARY_COMM_FINALIZED'          => 'Communication Finalized',
        default                           => ($et !== '' && $et !== null) ? $et : 'Activity',
    };
}

function slShowReadingAction(?string $a): string {
    return match ($a) {
        'REFERRED_TO_COMMITTEE'        => 'Referred to Committee',
        'ADOPTED_SUSPENDED_RULES'      => 'Adopted under Suspended Rules',
        'APPROVED'                     => 'Approved',
        'DEFERRED'                     => 'Deferred',
        'WITHDRAWN'                    => 'Withdrawn',
        'REFERRED_TO_COMMITTEE_SECOND' => 'Referred to Committee',
        default                        => ($a !== '' && $a !== null) ? str_replace('_', ' ', $a) : '—',
    };
}

function slShowCommDecision(?string $d): string {
    return match ($d) {
        'REFER_TO_COMMITTEE' => 'Referred to Committee',
        'APPROVED'           => 'Approved for Resolution',
        'NOTED'              => 'Noted',
        default              => ($d !== '' && $d !== null) ? $d : '—',
    };
}

// ── Build one chronological timeline from workflow events and milestones ─────
$timeline = [];
$acceptedEventPhases = [];
$firstReadingEventId = null;
$secondReadingEventId = null;
$hasSecondReadingApprovalEvent = false;
$hasCommFirstReadingEvent = false;
$hasCasesFirstReadingEvent = false;
$hasCommAdoptionEvent = false;
$hasCasesAdoptionEvent = false;
foreach ($events as $ev) {
    $metadata = json_decode((string) ($ev['metadata'] ?? ''), true);
    $metadata = is_array($metadata) ? $metadata : [];
    $eventType = (string) ($ev['event_type'] ?? '');
    $toStatus = (string) ($ev['to_status_name'] ?? '');

    $hasCommFirstReadingEvent = $hasCommFirstReadingEvent
        || str_starts_with($eventType, 'PLENARY_COMM_FIRST_READING_');
    $hasCasesFirstReadingEvent = $hasCasesFirstReadingEvent
        || str_starts_with($eventType, 'PLENARY_CASES_FIRST_READING_');
    $hasCommAdoptionEvent = $hasCommAdoptionEvent || $eventType === 'PLENARY_COMM_ADOPTED';
    $hasCasesAdoptionEvent = $hasCasesAdoptionEvent || $eventType === 'PLENARY_CASES_ADOPTED';

    if ($firstReading && $eventType === 'PLENARY_FIRST_READING_COMPLETED'
        && (int) ($metadata['reading_id'] ?? 0) === (int) ($firstReading['id'] ?? 0)) {
        $firstReadingEventId = (int) ($ev['id'] ?? 0);
    }
    if ($secondReading && in_array($eventType, [
        'PLENARY_SECOND_READING_APPROVED',
        'PLENARY_SECOND_READING_REFERRED_TO_COMMITTEE',
        'PLENARY_SECOND_READING_DEFERRED',
        'PLENARY_SECOND_READING_WITHDRAWN',
        'SECOND_READING_APPROVED',
    ], true)
        && (int) ($metadata['reading_id'] ?? 0) === (int) ($secondReading['id'] ?? 0)) {
        $secondReadingEventId = (int) ($ev['id'] ?? 0);
    }
    if (in_array($eventType, ['PLENARY_SECOND_READING_APPROVED', 'SECOND_READING_APPROVED'], true)
        && $toStatus === 'Second Reading Approved') {
        $hasSecondReadingApprovalEvent = true;
    }
}
foreach ($events as $ev) {
    $eventType = $ev['event_type'] ?? '';
    $eventId = (int) ($ev['id'] ?? 0);
    $toStatus = (string) ($ev['to_status_name'] ?? '');

    if (in_array($eventType, ['PLENARY_FINALIZED', 'DOCUMENT_FINALIZED'], true)
        && $toStatus === 'Second Reading Approved'
        && $hasSecondReadingApprovalEvent) {
        continue;
    }

    $eventTitle = slShowEventLabel($eventType);
    $eventStatus = $toStatus;
    if ($eventType === 'PLENARY_FIRST_READING_COMPLETED' && $firstReading
        && $eventId === $firstReadingEventId) {
        $eventTitle = 'First Reading — ' . slShowReadingAction($firstReading['action'] ?? '');
    } elseif ($eventType === 'PLENARY_SECOND_READING_APPROVED' && $toStatus === 'Awaiting Second Reading') {
        $eventTitle = 'Advanced to Second Reading';
    } elseif (in_array($eventType, ['PLENARY_SECOND_READING_APPROVED', 'SECOND_READING_APPROVED'], true)
        && $toStatus === 'Second Reading Approved' && $secondReading) {
        $eventTitle = 'Second Reading — ' . slShowReadingAction($secondReading['action'] ?? 'APPROVED');
        $eventStatus = '';
    } elseif ($eventType === 'PLENARY_FINALIZED' && $toStatus === 'Second Reading Approved') {
        $eventTitle = 'Second Reading — ' . slShowReadingAction($secondReading['action'] ?? 'APPROVED');
        $eventStatus = '';
    }
    $timeline[] = [
        'ts'     => $ev['created_at'] ?? '',
        'title'  => $eventTitle,
        'status' => $eventStatus,
        'phase'  => slShowPhase($ev['phase'] ?? ''),
        'actor'  => $ev['performed_by_username'] ?? '',
        'detail' => $ev['remarks'] ?? '',
        'tone'   => 'indigo',
    ];
    if (strpos(strtoupper((string) ($ev['event_type'] ?? '')), 'ACCEPTED') !== false) {
        $acceptedEventPhases[(string) ($ev['phase'] ?? '')] = true;
    }
}
foreach ($assignments as $assignment) {
    $phase = (string) ($assignment['phase'] ?? '');
    $role = (string) ($assignment['role_name'] ?? slShowPhase($phase));
    if (!empty($assignment['received_at'])) {
        $timeline[] = [
            'ts'     => $assignment['received_at'],
            'title'  => 'Received by ' . $role,
            'status' => '',
            'phase'  => slShowPhase($phase),
            'actor'  => '',
            'detail' => '',
            'tone'   => 'indigo',
        ];
    }
    if (!empty($assignment['accepted_at']) && empty($acceptedEventPhases[$phase])) {
        $timeline[] = [
            'ts'     => $assignment['accepted_at'],
            'title'  => 'Accepted by ' . $role,
            'status' => '',
            'phase'  => slShowPhase($phase),
            'actor'  => $assignment['accepted_by_username'] ?? '',
            'detail' => $assignment['remarks'] ?? '',
            'tone'   => 'indigo',
        ];
        $acceptedEventPhases[$phase] = true;
    }
}
if (!empty($document['date_received']) && !array_filter(
    $events,
    static fn(array $event): bool => ($event['event_type'] ?? '') === 'DOCUMENT_RECEIVED'
)) {
    $timeline[] = [
        'ts'     => $document['date_received'],
        'title'  => 'Document Received',
        'status' => '',
        'phase'  => 'Receiving',
        'actor'  => '',
        'detail' => '',
        'tone'   => 'indigo',
    ];
}
if ($firstReading && $firstReadingEventId === null) {
    $timeline[] = [
        'ts'     => $firstReading['reading_date'] ?? '',
        'title'  => 'First Reading — ' . slShowReadingAction($firstReading['action'] ?? ''),
        'status' => '', 'phase' => 'Plenary',
        'actor'  => $firstReading['performed_by_username'] ?? ($firstReading['performed_by_name'] ?? ''),
        'detail' => $firstReading['remarks'] ?? '', 'tone' => 'blue',
    ];
}
if ($commFirstReading && !$hasCommFirstReadingEvent) {
    $timeline[] = [
        'ts'     => $commFirstReading['reading_date'] ?? '',
        'title'  => 'Plenary First Reading — ' . slShowCommDecision($commFirstReading['decision'] ?? ''),
        'status' => '', 'phase' => 'Plenary',
        'actor'  => $commFirstReading['performed_by_username'] ?? '',
        'detail' => $commFirstReading['remarks'] ?? '', 'tone' => 'blue',
    ];
}
if ($secondReading && $secondReadingEventId === null && !$hasSecondReadingApprovalEvent) {
    $timeline[] = [
        'ts'     => $secondReading['reading_date'] ?? '',
        'title'  => 'Second Reading — ' . slShowReadingAction($secondReading['action'] ?? ''),
        'status' => '', 'phase' => 'Plenary',
        'actor'  => $secondReading['performed_by_username'] ?? ($secondReading['performed_by_name'] ?? ''),
        'detail' => $secondReading['remarks'] ?? '', 'tone' => 'blue',
    ];
}
if ($commAdoption && !$hasCommAdoptionEvent) {
    $timeline[] = [
        'ts'     => $commAdoption['adopted_at'] ?? '',
        'title'  => 'Committee Report Adopted',
        'status' => '', 'phase' => 'Plenary',
        'actor'  => $commAdoption['adopted_by_username'] ?? '',
        'detail' => $commAdoption['remarks'] ?? '', 'tone' => 'emerald',
    ];
}
if ($casesFirstReading && !$hasCasesFirstReadingEvent) {
    $casesFrDecision = $casesFirstReading['decision'] ?? '';
    $casesFrLabel    = match ($casesFrDecision) {
        'REFER_TO_COMMITTEE' => 'Referred to Committee',
        'NOTED'              => 'Noted',
        default              => $casesFrDecision,
    };
    $timeline[] = [
        'ts'     => $casesFirstReading['reading_date'] ?? '',
        'title'  => 'Plenary First Reading — ' . $casesFrLabel,
        'status' => '', 'phase' => 'Plenary',
        'actor'  => $casesFirstReading['performed_by_username'] ?? '',
        'detail' => $casesFirstReading['remarks'] ?? '', 'tone' => 'blue',
    ];
}
if ($casesAdoption && !$hasCasesAdoptionEvent) {
    $timeline[] = [
        'ts'     => $casesAdoption['adopted_at'] ?? '',
        'title'  => 'Adopted Committee Report (Petition)',
        'status' => '', 'phase' => 'Plenary',
        'actor'  => $casesAdoption['adopted_by_username'] ?? '',
        'detail' => $casesAdoption['remarks'] ?? '', 'tone' => 'emerald',
    ];
}
usort($timeline, static fn($a, $b) => strcmp((string) $a['ts'], (string) $b['ts']));

$headerTitle = $headerTitle ?? 'Document Details';
ob_start();
?>

<div class="detail-page flex flex-col gap-6">



    <?php if (!empty($success)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Page header -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-4 px-5 py-6 sm:flex-row sm:items-center sm:px-8 sm:py-7">
            <a href="<?= BASE_URL ?>/<?= htmlspecialchars($isResubmissionDetailView ? $documentHistoryBackRoute : 'plenary/status-list?tab=' . rawurlencode($backTab)) ?>"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
               aria-label="<?= htmlspecialchars($isResubmissionDetailView ? $documentHistoryBackLabel : 'Back to finalized documents') ?>">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100">
                    <?= $isResubmissionDetailView ? 'Document History' : 'Plenary · Finalized Document' ?>
                </p>
                <h1 class="mt-1 break-words text-xl font-bold tracking-tight text-white sm:text-2xl">
                    <?= htmlspecialchars($document['tracking_number'] ?? '') ?>
                </h1>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <!-- Document details -->
    <?php
// Linked resubmission and Motion for Reconsideration details use the read-only history page.
$mfrSharedDetailRoute = $mfrSharedDetailRoute ?? 'plenary/resubmissions';
$mfrDetailRoute = $mfrDetailRoute ?? $mfrSharedDetailRoute;
$resubmissionSharedDetailRoute = $resubmissionSharedDetailRoute ?? 'plenary/resubmissions';
$resubmissionDetailRoute = $resubmissionDetailRoute ?? $resubmissionSharedDetailRoute;
require __DIR__ . '/../../partials/resubmission-relationship.php';
require __DIR__ . '/../../partials/mfr-relationship.php';
?>

            <section class="rounded-2xl border border-gray-200 bg-white p-6">
        <h2 class="mb-4 text-base font-semibold text-gray-900">Document Details</h2>
        <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Tracking Number</dt>
                <dd class="mt-1 text-sm font-medium text-gray-900"><?= htmlspecialchars($document['tracking_number'] ?? '—') ?></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Document Type</dt>
                <dd class="mt-1 text-sm text-gray-900">
                    <?php if (!empty($document['document_type_name'])): ?>
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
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
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Date Received</dt>
                <dd class="mt-1 text-sm text-gray-900"><?= slShowDate($document['date_received'] ?? null) ?></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Current Phase</dt>
                <dd class="mt-1">
                    <span class="inline-flex items-center rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-700">
                        <?= htmlspecialchars(slShowPhase($document['current_phase'] ?? '')) ?>
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                    <?= $isResubmissionDetailView ? 'Current Status' : 'Finalized At' ?>
                </dt>
                <?php if ($isResubmissionDetailView): ?>
                    <?php $currentStatusColor = !empty($document['status_badge_color']) ? $document['status_badge_color'] : '#6B7280'; ?>
                    <dd class="mt-1">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                              style="background-color: <?= htmlspecialchars($currentStatusColor) ?>1a; color: <?= htmlspecialchars($currentStatusColor) ?>;">
                            <span class="h-1.5 w-1.5 rounded-full" style="background-color:<?= htmlspecialchars($currentStatusColor) ?>;"></span>
                            <?= htmlspecialchars($document['status_name'] ?? '—') ?>
                        </span>
                    </dd>
                <?php else: ?>
                    <dd class="mt-1 text-sm font-medium text-emerald-700"><?= slShowDateTime($document['finalized_at'] ?? null) ?></dd>
                <?php endif; ?>
            </div>
            <?php if ($plenaryDetails): ?>
                <?php if (!empty($plenaryDetails['legislative_term_name'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Legislative Term</dt>
                        <dd class="mt-1">
                            <span class="inline-flex rounded-full bg-indigo-50 px-3 py-1 text-sm font-semibold text-indigo-700">
                                <?= htmlspecialchars($plenaryDetails['legislative_term_name']) ?>
                            </span>
                        </dd>
                    </div>
                <?php endif; ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Proposed Number</dt>
                    <dd class="mt-1 font-mono text-sm text-gray-900">
                        <?= !empty($plenaryDetails['proposed_number'])
                            ? htmlspecialchars($plenaryDetails['proposed_number'])
                            : '<span class="font-sans italic text-gray-400">—</span>' ?>
                    </dd>
                </div>
            <?php endif; ?>
        </dl>
        <?php if (!empty($document['subject_matter'])): ?>
            <div class="mt-5 border-t border-gray-100 pt-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                    <?= $isCommTab && !empty($commFirstReading['approved_subject_matter'])
                        && $commFirstReading['approved_subject_matter'] !== $document['subject_matter']
                        ? 'Original Subject Matter'
                        : 'Subject Matter' ?>
                </dt>
                <dd class="mt-1 whitespace-pre-line text-sm text-gray-800"><?= escape_trimmed_text($document['subject_matter']) ?></dd>
            </div>
        <?php endif; ?>
        <?php if (!empty($document['remarks'])): ?>
            <div class="mt-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Remarks</dt>
                <dd class="mt-1 whitespace-pre-line text-sm text-gray-700"><?= escape_trimmed_text($document['remarks']) ?></dd>
            </div>
        <?php endif; ?>
    </section>

    <!-- Source information -->
    <?php if (!empty(array_filter($source))) : ?>
        <?php $sourceTypeName = trim((string) ($source['source_type_name'] ?? '')); ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-6">
            <h2 class="mb-4 text-base font-semibold text-gray-900">Source Information</h2>
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Source Type</dt>
                    <dd class="mt-1 text-sm text-gray-900"><?= !empty($source['source_type_name']) ? htmlspecialchars($source['source_type_name']) : '<span class="italic text-gray-400">—</span>' ?></dd>
                </div>
                <?php if ($sourceTypeName === 'Provincial Government Offices' && !empty($source['external_office_name'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Provincial Government Offices</dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['external_office_name']) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if ($sourceTypeName === 'Hospital' && !empty($source['hospital_name'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Hospital</dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['hospital_name']) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if ($sourceTypeName === 'Client' && !empty($source['municity_name'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Municipality / City</dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['municity_name']) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if (in_array($sourceTypeName, ['SP Member', 'Agency', 'Client'], true) && !empty($source['source_name'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                            <?= $sourceTypeName === 'SP Member' ? 'SP Member' : ($sourceTypeName === 'Agency' ? 'Agency Name' : 'Client Name') ?>
                        </dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['source_name']) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if (!empty($source['source_contact_number'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Contact Number</dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['source_contact_number']) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if (!empty($source['source_liaison_name'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Liaison</dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['source_liaison_name']) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if (!empty($source['source_address'])): ?>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Address</dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['source_address']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </section>
    <?php endif; ?>

    <!-- Authors / Committees -->
    <section class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">Authors &amp; Sponsors</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Authors and co-authors on this document</p>
                </div>
            </div>
            <?php if (empty($authors) && empty($coAuthors)): ?>
                <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-6 text-center">
                    <p class="text-sm font-medium text-gray-600">No authors recorded</p>
                    <p class="mt-1 text-xs text-gray-400">Author details will appear here when available.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ([
                        [$authors, 'Authors / Sponsors', 'Author'],
                        [$coAuthors, 'Co-authors / Co-sponsors', 'Co-Author'],
                    ] as [$roleAuthors, $groupLabel, $roleLabel]): ?>
                        <?php if (!empty($roleAuthors)): ?>
                            <div>
                                <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-400">
                                    <?= htmlspecialchars($groupLabel) ?>
                                </p>
                                <div class="space-y-2">
                                    <?php if (!empty($roleAuthors[0]['is_all_selected'])): ?>
                                        <div class="flex items-center gap-3 rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                                            <p class="text-sm font-semibold text-gray-900">All</p>
                                            <span class="ml-auto inline-flex shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= $roleLabel === 'Co-Author' ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700' ?>">
                                                <?= htmlspecialchars($roleLabel) ?>
                                            </span>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($roleAuthors as $rank => $author): ?>
                                            <div class="flex items-start gap-3 rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                                                <span class="shrink-0 pt-0.5 text-xs font-semibold text-gray-500"><?= $rank + 1 ?>.</span>
                                                <div class="min-w-0">
                                                    <p class="break-words text-sm font-semibold text-gray-900">
                                                        <?= htmlspecialchars($author['full_name'] ?? '') ?>
                                                    </p>
                                                    <?php if (!empty($author['member_position'])): ?>
                                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($author['member_position']) ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">Referred Committees</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Committees assigned to this document</p>
                </div>
                <?php if (!empty($docCommittees)): ?>
                    <span class="inline-flex shrink-0 items-center rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                        <?= count($docCommittees) ?> assigned
                    </span>
                <?php endif; ?>
            </div>
            <?php if (empty($docCommittees)): ?>
                <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-6 text-center">
                    <p class="text-sm font-medium text-gray-600">No committees involved</p>
                    <p class="mt-1 text-xs text-gray-400">Committee assignments will appear here when available.</p>
                </div>
            <?php else: ?>
                <ul class="divide-y divide-gray-100">
                    <?php foreach ($docCommittees as $c): ?>
                        <li class="py-3 first:pt-0 last:pb-0">
                            <p class="break-words text-sm font-medium text-gray-900"><?= htmlspecialchars($c['committee_name'] ?? '—') ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>

    <!-- Legislative readings -->
    <?php if ($firstReading || $secondReading || $secondReadingDetails): ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-6">
            <h2 class="mb-4 text-base font-semibold text-gray-900">Reading Details</h2>
            <div class="grid grid-cols-1 gap-4">
                <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">First Reading</p>
                    <?php if ($firstReading): ?>
                        <p class="mt-1 text-sm font-medium text-gray-900"><?= htmlspecialchars(slShowReadingAction($firstReading['action'] ?? '')) ?></p>
                        <p class="mt-0.5 text-xs text-gray-500"><?= slShowDate($firstReading['reading_date'] ?? null) ?></p>
                        <?php if (!empty($firstReading['remarks'])): ?>
                            <p class="mt-1 text-xs italic text-gray-500">"<?= htmlspecialchars($firstReading['remarks']) ?>"</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="mt-1 text-sm italic text-gray-400">No record.</p>
                    <?php endif; ?>
                </div>
                <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Second Reading</p>
                    <?php if ($secondReading): ?>
                        <p class="mt-1 text-sm font-medium text-gray-900"><?= htmlspecialchars(slShowReadingAction($secondReading['action'] ?? '')) ?></p>
                        <p class="mt-0.5 text-xs text-gray-500"><?= slShowDate($secondReading['reading_date'] ?? null) ?></p>
                        <?php if ($secondReadingDetails): ?>
                            <dl class="mt-2 space-y-1 text-xs text-gray-600">
                                <?php if (!empty($secondReadingDetails['approved_no'])): ?>
                                    <div><span class="text-gray-400">Approved No:</span> <span class="font-semibold text-primary"><?= htmlspecialchars($secondReadingDetails['approved_no']) ?></span></div>
                                <?php endif; ?>
                                <?php if (!empty($secondReadingDetails['date_finalized'])): ?>
                                    <div><span class="text-gray-400">Date Approved:</span> <?= slShowDate($secondReadingDetails['date_finalized']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($secondReadingDetails['approved_subject_matter'])): ?>
                                    <div><span class="text-gray-400">Approved Subject:</span> <?= htmlspecialchars($secondReadingDetails['approved_subject_matter']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($secondReadingDetails['approval_files'])): ?>
                                    <div class="pt-1">
                                        <span class="text-gray-400">Approval Attachments:</span>
                                        <ul class="mt-2 space-y-2">
                                            <?php foreach ($secondReadingDetails['approval_files'] as $file): ?>
                                                <?php
                                                $approvalFilePath = preg_replace(
                                                    '#^(?:public/)+#i',
                                                    '',
                                                    ltrim((string) ($file['file_path'] ?? ''), '/\\')
                                                );
                                                $approvalFileUrl = BASE_URL . '/public/' . $approvalFilePath;
                                                $approvalFileSize = (int) ($file['file_size'] ?? 0);
                                                $approvalFileSizeLabel = $approvalFileSize >= 1048576
                                                    ? number_format($approvalFileSize / 1048576, 1) . ' MB'
                                                    : number_format($approvalFileSize / 1024) . ' KB';
                                                ?>
                                                <li>
                                                    <div class="flex flex-col gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3 sm:flex-row sm:items-center sm:justify-between">
                                                        <div class="flex min-w-0 flex-1 items-center gap-3">
                                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-primary">
                                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                                          d="M7 3h7l5 5v11a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2zm7 0v5h5m-9 5h4m-4 4h6"/>
                                                                </svg>
                                                            </span>
                                                            <div class="min-w-0 flex-1">
                                                                <p class="truncate text-sm font-medium text-gray-800"
                                                                   title="<?= htmlspecialchars($file['original_filename'] ?? '') ?>">
                                                                    <?= htmlspecialchars($file['original_filename'] ?? 'Approval attachment') ?>
                                                                </p>
                                                                <p class="mt-0.5 text-xs text-gray-500">
                                                                    <?= htmlspecialchars($approvalFileSizeLabel) ?>
                                                                    <?php if (!empty($file['uploaded_at'])): ?>
                                                                        · Uploaded <?= slShowDate($file['uploaded_at']) ?>
                                                                    <?php endif; ?>
                                                                </p>
                                                            </div>
                                                        </div>
                                                        <div class="grid grid-cols-2 gap-2 sm:flex sm:shrink-0 sm:items-center">
                                                            <a href="<?= htmlspecialchars($approvalFileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                                               target="_blank" rel="noopener"
                                                               data-attachment-preview
                                                               data-preview-url="<?= htmlspecialchars($approvalFileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                                               data-preview-name="<?= htmlspecialchars($file['original_filename'] ?? 'Approval attachment', ENT_QUOTES, 'UTF-8') ?>"
                                                               data-download-url="<?= htmlspecialchars($approvalFileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                                               class="inline-flex justify-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                                               aria-label="Preview <?= htmlspecialchars($file['original_filename'] ?? 'approval attachment', ENT_QUOTES, 'UTF-8') ?>">
                                                                Preview
                                                            </a>
                                                            <a href="<?= htmlspecialchars($approvalFileUrl, ENT_QUOTES, 'UTF-8') ?>" download
                                                               class="inline-flex justify-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-100">
                                                                Download
                                                            </a>
                                                        </div>
                                                    </div>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($secondReadingDetails['date_deferred'])): ?>
                                    <div><span class="text-gray-400">Deferred:</span> <?= slShowDate($secondReadingDetails['date_deferred']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($secondReadingDetails['date_withdrawn'])): ?>
                                    <div><span class="text-gray-400">Withdrawn:</span> <?= slShowDate($secondReadingDetails['date_withdrawn']) ?></div>
                                <?php endif; ?>
                            </dl>
                        <?php endif; ?>
                        <?php if (!empty($secondReading['remarks'])): ?>
                            <p class="mt-1 text-xs italic text-gray-500">"<?= htmlspecialchars($secondReading['remarks']) ?>"</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="mt-1 text-sm italic text-gray-400">No record.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Communications processing -->
    <?php if ($isCommTab && ($commFirstReading || $commAdoption || !empty($resolutionFiles))): ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-6">
            <h2 class="mb-4 text-base font-semibold text-gray-900">Communication Processing</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Plenary First Reading</p>
                    <?php if ($commFirstReading): ?>
                        <p class="mt-1 text-sm font-medium text-gray-900"><?= htmlspecialchars(slShowCommDecision($commFirstReading['decision'] ?? '')) ?></p>
                        <p class="mt-0.5 text-xs text-gray-500"><?= slShowDate($commFirstReading['reading_date'] ?? null) ?></p>
                        <dl class="mt-2 space-y-1 text-xs text-gray-600">
                            <?php if (!empty($commFirstReading['communication_category_name'])): ?>
                                <div><span class="text-gray-400">Category:</span> <?= htmlspecialchars($commFirstReading['communication_category_name']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($commFirstReading['approved_subject_matter'])): ?>
                                <div>
                                    <span class="text-gray-400">Approved Subject Matter:</span>
                                    <p class="mt-0.5 whitespace-pre-line text-gray-700"><?= escape_trimmed_text($commFirstReading['approved_subject_matter']) ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($commFirstReading['resolution_number'])): ?>
                                <div><span class="text-gray-400">Resolution No:</span> <span class="font-semibold text-primary"><?= htmlspecialchars($commFirstReading['resolution_number']) ?></span></div>
                            <?php endif; ?>
                            <?php if (!empty($commFirstReading['final_output_type'])): ?>
                                <div><span class="text-gray-400">Final Output Type:</span> <?= htmlspecialchars(ucfirst(strtolower($commFirstReading['final_output_type']))) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($commFirstReading['proposed_number'])): ?>
                                <div><span class="text-gray-400">Proposed No:</span> <?= htmlspecialchars($commFirstReading['proposed_number']) ?></div>
                            <?php endif; ?>
                        </dl>
                        <?php if (!empty($commFirstReading['remarks'])): ?>
                            <p class="mt-1 text-xs italic text-gray-500">"<?= htmlspecialchars($commFirstReading['remarks']) ?>"</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="mt-1 text-sm italic text-gray-400">No record.</p>
                    <?php endif; ?>
                </div>
                <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Adopted Committee Report</p>
                    <?php if ($commAdoption): ?>
                        <p class="mt-0.5 text-xs text-gray-500"><?= slShowDateTime($commAdoption['adopted_at'] ?? null) ?></p>
                        <dl class="mt-2 space-y-1 text-xs text-gray-600">
                            <div><span class="text-gray-400">Resolution No:</span> <span class="font-semibold text-primary"><?= htmlspecialchars($commAdoption['resolution_number'] ?? '—') ?></span></div>
                            <?php if (!empty($commAdoption['final_output_type'])): ?>
                                <div><span class="text-gray-400">Final Output Type:</span> <?= htmlspecialchars(ucfirst(strtolower($commAdoption['final_output_type']))) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($commAdoption['proposed_number'])): ?>
                                <div><span class="text-gray-400">Proposed No:</span> <?= htmlspecialchars($commAdoption['proposed_number']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($commAdoption['approved_subject_matter'])): ?>
                                <div class="sm:col-span-2">
                                    <span class="text-gray-400">Approved Subject Matter:</span>
                                    <p class="mt-0.5 whitespace-pre-line text-gray-700"><?= escape_trimmed_text($commAdoption['approved_subject_matter']) ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($commAdoption['adopted_by_username'])): ?>
                                <div><span class="text-gray-400">Adopted By:</span> <?= htmlspecialchars($commAdoption['adopted_by_username']) ?></div>
                            <?php endif; ?>
                        </dl>
                        <?php if (!empty($commAdoption['remarks'])): ?>
                            <p class="mt-1 text-xs italic text-gray-500">"<?= htmlspecialchars($commAdoption['remarks']) ?>"</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="mt-1 text-sm italic text-gray-400">Not applicable.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!empty($resolutionFiles)): ?>
                <div class="mt-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Resolution Files</p>
                    <ul class="mt-2 space-y-2">
                        <?php foreach ($resolutionFiles as $rf): ?>
                            <?php
                            $resolutionFileName = (string) ($rf['original_filename'] ?? 'Resolution file');
                            $resolutionFilePath = preg_replace(
                                '#^(?:public/)+#i',
                                '',
                                ltrim((string) ($rf['file_path'] ?? ''), '/\\')
                            );
                            $resolutionFileUrl = BASE_URL . '/public/' . $resolutionFilePath;
                            $resolutionFileSize = (int) ($rf['file_size'] ?? 0);
                            $resolutionFileSizeLabel = $resolutionFileSize >= 1048576
                                ? number_format($resolutionFileSize / 1048576, 1) . ' MB'
                                : number_format($resolutionFileSize / 1024) . ' KB';
                            ?>
                            <li class="flex flex-col gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex min-w-0 flex-1 items-center gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-primary">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-gray-900" title="<?= htmlspecialchars($resolutionFileName, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($resolutionFileName, ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            <?= htmlspecialchars($resolutionFileSizeLabel, ENT_QUOTES, 'UTF-8') ?>
                                            &bull; <?= htmlspecialchars(slShowDate((string) ($rf['uploaded_at'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                    </div>
                                </div>
                                <?php if (!empty($rf['file_path'])): ?>
                                    <div class="grid grid-cols-2 gap-2 sm:ml-4 sm:flex sm:shrink-0 sm:items-center">
                                        <a href="<?= htmlspecialchars($resolutionFileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                           target="_blank" rel="noopener"
                                           data-attachment-preview
                                           data-preview-url="<?= htmlspecialchars($resolutionFileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                           data-preview-name="<?= htmlspecialchars($resolutionFileName, ENT_QUOTES, 'UTF-8') ?>"
                                           data-download-url="<?= htmlspecialchars($resolutionFileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                           class="inline-flex justify-center rounded-lg bg-primary px-3 py-2 text-xs font-semibold text-white transition hover:bg-primary-hover sm:py-1.5">Preview</a>
                                        <a href="<?= htmlspecialchars($resolutionFileUrl, ENT_QUOTES, 'UTF-8') ?>" download
                                           class="inline-flex justify-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-medium text-gray-600 transition hover:bg-gray-50 sm:py-1.5">Download</a>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- Petitions processing (Adopted Committee Report flow) -->
    <?php if ($isPetition && ($casesFirstReading || $casesAdoption || !empty($casesAdoptionFiles))): ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-6">
            <h2 class="mb-4 text-base font-semibold text-gray-900">Petitions Processing</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <!-- First Reading -->
                <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Plenary First Reading</p>
                    <?php if ($casesFirstReading): ?>
                        <?php
                            $frDec = $casesFirstReading['decision'] ?? '';
                            $frDecLabel = match ($frDec) {
                                'REFER_TO_COMMITTEE' => 'Referred to Committee',
                                'NOTED'              => 'Noted',
                                default              => $frDec ?: '—',
                            };
                        ?>
                        <p class="mt-1 text-sm font-medium text-gray-900"><?= htmlspecialchars($frDecLabel) ?></p>
                        <p class="mt-0.5 text-xs text-gray-500"><?= slShowDate($casesFirstReading['reading_date'] ?? null) ?></p>
                        <?php if (!empty($casesFirstReading['performed_by_username'])): ?>
                            <p class="mt-0.5 text-xs text-gray-500">By: <?= htmlspecialchars($casesFirstReading['performed_by_username']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($casesFirstReading['remarks'])): ?>
                            <p class="mt-1 text-xs italic text-gray-500">"<?= htmlspecialchars($casesFirstReading['remarks']) ?>"</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="mt-1 text-sm italic text-gray-400">No record.</p>
                    <?php endif; ?>
                </div>
                <!-- Adopted Committee Report -->
                <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Adopted Committee Report</p>
                    <?php if ($casesAdoption): ?>
                        <p class="mt-0.5 text-xs text-gray-500"><?= slShowDateTime($casesAdoption['adopted_at'] ?? null) ?></p>
                        <dl class="mt-2 space-y-1 text-xs text-gray-600">
                            <div>
                                <span class="text-gray-400">Resolution No:</span>
                                <span class="font-semibold text-primary"><?= htmlspecialchars($casesAdoption['resolution_number'] ?? '—') ?></span>
                            </div>
                            <?php if (!empty($casesAdoption['final_output_type'])): ?>
                                <div>
                                    <span class="text-gray-400">Final Output Type:</span>
                                    <?= htmlspecialchars(ucfirst(strtolower($casesAdoption['final_output_type']))) ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($casesAdoption['proposed_number'])): ?>
                                <div>
                                    <span class="text-gray-400">Proposed No:</span>
                                    <?= htmlspecialchars($casesAdoption['proposed_number']) ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($casesAdoption['approved_subject_matter'])): ?>
                                <div>
                                    <span class="text-gray-400">Approved Subject Matter:</span>
                                    <p class="mt-0.5 whitespace-pre-line text-gray-700"><?= escape_trimmed_text($casesAdoption['approved_subject_matter']) ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($casesAdoption['adopted_by_username'])): ?>
                                <div>
                                    <span class="text-gray-400">Adopted By:</span>
                                    <?= htmlspecialchars($casesAdoption['adopted_by_username']) ?>
                                </div>
                            <?php endif; ?>
                        </dl>
                        <?php if (!empty($casesAdoption['remarks'])): ?>
                            <p class="mt-1 text-xs italic text-gray-500">"<?= htmlspecialchars($casesAdoption['remarks']) ?>"</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="mt-1 text-sm italic text-gray-400">Not applicable.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!empty($casesAdoptionFiles)): ?>
                <div class="mt-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                        Committee Report Attachments
                        <span class="ml-1 font-normal text-gray-400">(<?= count($casesAdoptionFiles) ?>)</span>
                    </p>
                    <ul class="mt-2 space-y-2">
                        <?php foreach ($casesAdoptionFiles as $af): ?>
                            <?php
                            $adoptionFileName = (string) ($af['original_filename'] ?? 'Committee report attachment');
                            $adoptionFilePath = preg_replace(
                                '#^(?:public/)+#i',
                                '',
                                ltrim((string) ($af['file_path'] ?? ''), '/\\')
                            );
                            $adoptionFileUrl = BASE_URL . '/public/' . $adoptionFilePath;
                            $adoptionFileSize = (int) ($af['file_size'] ?? 0);
                            $adoptionFileSizeLabel = $adoptionFileSize >= 1048576
                                ? number_format($adoptionFileSize / 1048576, 1) . ' MB'
                                : number_format($adoptionFileSize / 1024) . ' KB';
                            ?>
                            <li class="flex flex-col gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex min-w-0 flex-1 items-center gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-primary">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-gray-900" title="<?= htmlspecialchars($adoptionFileName, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($adoptionFileName, ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            <?= htmlspecialchars($adoptionFileSizeLabel, ENT_QUOTES, 'UTF-8') ?>
                                            &bull; <?= htmlspecialchars(slShowDate((string) ($af['uploaded_at'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                    </div>
                                </div>
                                <?php if (!empty($af['file_path'])): ?>
                                    <div class="grid grid-cols-2 gap-2 sm:ml-4 sm:flex sm:shrink-0 sm:items-center">
                                        <a href="<?= htmlspecialchars($adoptionFileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                           target="_blank" rel="noopener"
                                           data-attachment-preview
                                           data-preview-url="<?= htmlspecialchars($adoptionFileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                           data-preview-name="<?= htmlspecialchars($adoptionFileName, ENT_QUOTES, 'UTF-8') ?>"
                                           data-download-url="<?= htmlspecialchars($adoptionFileUrl, ENT_QUOTES, 'UTF-8') ?>"
                                           class="inline-flex justify-center rounded-lg bg-primary px-3 py-2 text-xs font-semibold text-white transition hover:bg-primary-hover sm:py-1.5">Preview</a>
                                        <a href="<?= htmlspecialchars($adoptionFileUrl, ENT_QUOTES, 'UTF-8') ?>" download
                                           class="inline-flex justify-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-medium text-gray-600 transition hover:bg-gray-50 sm:py-1.5">Download</a>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- Committee Case Details (Petitions tab only) -->
    <?php if ($isPetition && $committeeCase): ?>
        <section class="rounded-2xl border border-indigo-100 bg-white p-6">
            <h2 class="mb-4 text-base font-semibold text-gray-900">Committee Case Details</h2>

            <!-- Core case identifiers -->
            <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Docket Number</dt>
                    <dd class="mt-1 font-mono text-sm font-semibold text-indigo-700">
                        <?= !empty($committeeCase['docket_number'])
                            ? htmlspecialchars($committeeCase['docket_number'])
                            : '<span class="font-sans font-normal italic text-gray-400">Not assigned</span>' ?>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Date Assigned</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        <?= !empty($committeeCase['date_assigned'])
                            ? htmlspecialchars(date('F j, Y', strtotime($committeeCase['date_assigned'])))
                            : '<span class="italic text-gray-400">—</span>' ?>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Municipality / City</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                        <?= !empty($committeeCase['complainant_municipality'])
                            ? htmlspecialchars($committeeCase['complainant_municipality'])
                            : '<span class="italic text-gray-400">—</span>' ?>
                    </dd>
                </div>
                <?php if (!empty($committeeCase['final_outcome'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Final Outcome</dt>
                    <dd class="mt-1">
                        <?php
                            $outcomeColor = match ($committeeCase['final_outcome']) {
                                'APPROVED'  => ['bg' => '#059669', 'label' => 'Approved'],
                                'DEFERRED'  => ['bg' => '#D97706', 'label' => 'Deferred'],
                                'WITHDRAWN' => ['bg' => '#6B7280', 'label' => 'Withdrawn'],
                                'NOTED'     => ['bg' => '#0891B2', 'label' => 'Noted'],
                                default     => ['bg' => '#6B7280', 'label' => htmlspecialchars($committeeCase['final_outcome'])],
                            };
                        ?>
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                              style="background-color: <?= $outcomeColor['bg'] ?>1a; color: <?= $outcomeColor['bg'] ?>;">
                            <?= $outcomeColor['label'] ?>
                        </span>
                    </dd>
                </div>
                <?php endif; ?>
                <?php if (!empty($committeeCase['finalized_at'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Case Finalized At</dt>
                    <dd class="mt-1 text-sm text-gray-900"><?= slShowDateTime($committeeCase['finalized_at']) ?></dd>
                </div>
                <?php endif; ?>
                <?php if (!empty($committeeCase['finalized_by_username'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Finalized By</dt>
                    <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($committeeCase['finalized_by_username']) ?></dd>
                </div>
                <?php endif; ?>
            </dl>

            <!-- Nature of Case -->
            <?php if (!empty($committeeCase['nature_of_case'])): ?>
            <div class="mt-5 border-t border-gray-100 pt-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Nature of Case</dt>
                <dd class="mt-1 whitespace-pre-line text-sm text-gray-800"><?= escape_trimmed_text($committeeCase['nature_of_case']) ?></dd>
            </div>
            <?php endif; ?>

            <!-- Complainant Details -->
            <?php if (!empty($committeeCase['complainant_details'])): ?>
            <div class="mt-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Complainant</dt>
                <dd class="mt-1 whitespace-pre-line text-sm text-gray-800"><?= escape_trimmed_text($committeeCase['complainant_details']) ?></dd>
            </div>
            <?php endif; ?>

            <!-- Respondents -->
            <?php if (!empty($committeeCase['respondents'])): ?>
            <div class="mt-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Respondents</dt>
                <dd class="mt-1 whitespace-pre-line text-sm text-gray-800"><?= escape_trimmed_text($committeeCase['respondents']) ?></dd>
            </div>
            <?php endif; ?>

            <!-- Final Outcome Remarks -->
            <?php if (!empty($committeeCase['final_outcome_remarks'])): ?>
            <div class="mt-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Outcome Remarks</dt>
                <dd class="mt-1 whitespace-pre-line text-sm italic text-gray-600"><?= escape_trimmed_text($committeeCase['final_outcome_remarks']) ?></dd>
            </div>
            <?php endif; ?>

            <!-- Proceedings / Timeline Actions -->
            <?php if (!empty($committeeCaseProceedings)): ?>
            <div class="mt-5 border-t border-gray-100 pt-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                    Proceedings
                    <span class="ml-1 font-normal text-gray-400">(<?= count($committeeCaseProceedings) ?> entr<?= count($committeeCaseProceedings) !== 1 ? 'ies' : 'y' ?>)</span>
                </p>
                <ol class="relative mt-3 space-y-4 border-l border-indigo-100 pl-6">
                    <?php foreach ($committeeCaseProceedings as $proc): ?>
                        <li class="relative">
                            <span class="absolute -left-[29px] top-1 h-3 w-3 rounded-full border-2 border-white bg-indigo-400"></span>
                            <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($proc['action_type'] ?? '—') ?></p>
                            <p class="text-xs text-gray-400">
                                <?= slShowDate($proc['action_date'] ?? null) ?>
                                <?php if (!empty($proc['created_by_username'])): ?> — <?= htmlspecialchars($proc['created_by_username']) ?><?php endif; ?>
                                <?php if ((int) ($proc['attachment_count'] ?? 0) > 0): ?>
                                    <span class="ml-2 inline-flex items-center rounded-full bg-gray-100 px-1.5 py-0.5 text-xs text-gray-500">
                                        <?= (int) $proc['attachment_count'] ?> file<?= (int) $proc['attachment_count'] !== 1 ? 's' : '' ?>
                                    </span>
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($proc['description'])): ?>
                                <p class="mt-0.5 text-sm text-gray-700"><?= htmlspecialchars($proc['description']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($proc['notes'])): ?>
                                <p class="mt-0.5 text-xs italic text-gray-500"><?= htmlspecialchars($proc['notes']) ?></p>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <section class="grid grid-cols-1 gap-4">
        <!-- Attachments -->
        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">Attachments</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Files associated with this document</p>
                </div>
                <span class="inline-flex shrink-0 items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">
                    <?= count($attachments) ?> file<?= count($attachments) !== 1 ? 's' : '' ?>
                </span>
            </div>
            <?php if (empty($attachments)): ?>
                <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-8 text-center">
                    <p class="text-sm font-medium text-gray-600">No attachments</p>
                    <p class="mt-1 text-xs text-gray-400">Uploaded files will appear here.</p>
                </div>
            <?php else: ?>
                <ul class="space-y-2">
                    <?php foreach ($attachments as $att): ?>
                        <?php
                        $attachmentName = (string) ($att['file_name'] ?? 'Attachment');
                        $attachmentPath = preg_replace(
                            '#^(?:public/)+#i',
                            '',
                            ltrim((string) ($att['stored_path'] ?? ''), '/\\')
                        );
                        $attachmentUrl = BASE_URL . '/public/' . $attachmentPath;
                        $attachmentSize = (int) ($att['file_size'] ?? 0);
                        $attachmentSizeLabel = $attachmentSize >= 1048576
                            ? number_format($attachmentSize / 1048576, 1) . ' MB'
                            : number_format($attachmentSize / 1024) . ' KB';
                        ?>
                        <li class="flex items-center justify-between rounded-lg border border-gray-200 bg-gray-50 p-3">
                            <div class="flex min-w-0 flex-1 items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-primary">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-gray-900" title="<?= htmlspecialchars($attachmentName, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($attachmentName, ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        <?= htmlspecialchars($attachmentSizeLabel, ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($att['phase'])): ?>
                                            &bull; <?= htmlspecialchars(slShowPhase((string) $att['phase']), ENT_QUOTES, 'UTF-8') ?>
                                        <?php endif; ?>
                                        <?php if (!empty($att['created_at'])): ?>
                                            &bull; <?= htmlspecialchars(slShowDate((string) $att['created_at']), ENT_QUOTES, 'UTF-8') ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                            <?php if (!empty($att['stored_path'])): ?>
                                <a href="<?= htmlspecialchars($attachmentUrl, ENT_QUOTES, 'UTF-8') ?>"
                                   target="_blank" rel="noopener"
                                   class="ml-3 shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50">
                                        Download
                                </a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <?php
        $documentEvents = array_map(static fn(array $item): array => [
            'event_label' => $item['title'],
            'phase' => $item['phase'],
            'performed_by_name' => $item['actor'],
            'created_at' => $item['ts'],
            'from_status_name' => '',
            'to_status_name' => $item['status'],
            'remarks' => $item['detail'],
        ], $timeline);
        require __DIR__ . '/../../partials/document-action-timeline.php';
        ?>
    </section>

    <!-- Assignment history -->
    <?php require __DIR__ . '/../../partials/assignment-history.php'; ?>

</div>



<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
