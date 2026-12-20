<?php
ob_start();

$document       = $document       ?? [];
$authors        = $authors        ?? [];
$committees     = $committees     ?? [];
$attachments    = $attachments    ?? [];
$routes         = $routes         ?? [];
$checklistItems = $checklistItems ?? [];
$plenaryDetails = $plenaryDetails ?? null;
$plenaryReadings = $plenaryReadings ?? [];
$committeeHearings = $committeeHearings ?? [];
$committeeCase = $committeeCase ?? null;
$committeeCaseActions = $committeeCaseActions ?? [];
$committeeCommunication = $committeeCommunication ?? null;
$committeeReports = $committeeReports ?? [];
$committeeEndorsements = $committeeEndorsements ?? [];
$pageTitle      = $pageTitle      ?? 'Document Details';
$headerTitle    = $headerTitle    ?? 'Document Details';
$pageSubtitle   = $pageSubtitle   ?? '';

// Helper: format phase keys to human-readable labels
function formatPhaseName(string $phase): string
{
    $phaseMap = [
        'RECEIVING'    => 'Receiving',
        'ADMIN'        => 'Admin',
        'SP_SECRETARY' => 'SP Secretary',
        'PLENARY'      => 'Plenary',
        'COMMITTEE'    => 'Committee',
        'FINALIZED'    => 'Finalized',
        'FILED'        => 'Filed',
    ];
    return $phaseMap[$phase] ?? $phase;
}

// Helper: human-readable file size
function formatFileSize(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' bytes';
}

$statusBadgeColor = !empty($document['status_badge_color']) ? $document['status_badge_color'] : '#6B7280';
$workflowBadgeClasses = [
    'APPROVED' => 'bg-emerald-100 text-emerald-800',
    'ADOPTED_SUSPENDED_RULES' => 'bg-emerald-100 text-emerald-800',
    'DEFERRED' => 'bg-amber-100 text-amber-800',
    'REMANDED' => 'bg-red-100 text-red-800',
    'WITHDRAWN' => 'bg-gray-100 text-gray-700',
    'NOTED' => 'bg-cyan-100 text-cyan-800',
    'COMPLETED_TERMINATED' => 'bg-slate-100 text-slate-800',
    'RESET' => 'bg-blue-100 text-blue-800',
    'REFERRED_TO_COMMITTEE' => 'bg-blue-100 text-blue-800',
    'REFERRED_TO_COMMITTEE_SECOND' => 'bg-blue-100 text-blue-800',
    'FAVORABLE' => 'bg-emerald-100 text-emerald-800',
    'UNFAVORABLE' => 'bg-red-100 text-red-800',
];
$workflowBadgeDotClasses = [
    'APPROVED' => 'bg-emerald-500',
    'ADOPTED_SUSPENDED_RULES' => 'bg-emerald-500',
    'DEFERRED' => 'bg-amber-500',
    'REMANDED' => 'bg-red-500',
    'WITHDRAWN' => 'bg-gray-500',
    'NOTED' => 'bg-cyan-500',
    'COMPLETED_TERMINATED' => 'bg-slate-500',
    'RESET' => 'bg-blue-500',
    'REFERRED_TO_COMMITTEE' => 'bg-blue-500',
    'REFERRED_TO_COMMITTEE_SECOND' => 'bg-blue-500',
    'FAVORABLE' => 'bg-emerald-500',
    'UNFAVORABLE' => 'bg-red-500',
];
?>

<div class="detail-page space-y-6">



    <!-- ── Page header ─────────────────────────────────────────────────────── -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-5 px-5 py-6 sm:flex-row sm:items-center sm:px-8 sm:py-7">
            <a href="<?= BASE_URL ?>/admin/routed"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white
                      transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100">DOCUMENT DETAILS</p>
                <h1 class="mt-1 break-words text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    <?= htmlspecialchars($pageSubtitle) ?>
                </h1>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <!-- ── Two-column layout ───────────────────────────────────────────────── -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        <!-- ── Main column ─────────────────────────────────────────────────── -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Document Information -->
            <?php
// MFR relationship links (Referenced Original Case / Related Motions)
$mfrDetailRoute = 'admin/routed';
$mfrSharedDetailRoute = 'admin/document-history';
$mfrDetailQuery = '&source=admin%2Frouted';
$resubmissionSharedDetailRoute = 'admin/document-history';
$resubmissionDetailQuery = '&source=admin%2Frouted';
$resubmissionTopMargin = 'mt-0';
require __DIR__ . '/../../partials/resubmission-relationship.php';
unset($resubmissionTopMargin);
require __DIR__ . '/../../partials/mfr-relationship.php';
?>

            <section class="rounded-2xl border border-gray-200 bg-white p-6">
                <h2 class="text-lg font-semibold text-gray-900">Document Information</h2>

                <div class="mt-4 space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-medium text-gray-500">Tracking Number</p>
                            <p class="mt-1 text-sm font-semibold text-gray-900">
                                <?= htmlspecialchars($document['tracking_number']) ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500">Date &amp; Time Received</p>
                            <p class="mt-1 text-sm text-gray-900">
                                <?= htmlspecialchars(date('F j, Y', strtotime($document['date_received']))) ?>
                                at
                                <?= htmlspecialchars(date('g:i A', strtotime($document['time_received']))) ?>
                            </p>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-gray-500">Subject Matter</p>
                        <p class="mt-1 text-sm text-gray-900 whitespace-pre-wrap"><?= escape_trimmed_text($document['subject_matter']) ?></p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-gray-500">Document Type</p>
                        <span class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                              style="background-color: <?= htmlspecialchars($document['document_type_badge_color'] ?? '#2563EB') ?>1a;
                                     color: <?= htmlspecialchars($document['document_type_badge_color'] ?? '#2563EB') ?>;">
                            <?= htmlspecialchars($document['document_type_name']) ?>
                        </span>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-gray-500">Current Status</p>
                        <span class="mt-1 inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                              style="background-color: <?= htmlspecialchars($statusBadgeColor) ?>1a;
                                     color: <?= htmlspecialchars($statusBadgeColor) ?>;">
                            <span class="h-1.5 w-1.5 rounded-full" style="background-color: <?= htmlspecialchars($statusBadgeColor) ?>;"></span>
                            <?= htmlspecialchars($document['status']) ?>
                        </span>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-gray-500">Current Division / Phase</p>
                        <span class="mt-1 inline-flex items-center rounded-lg bg-gray-50 border border-gray-200
                                     px-2.5 py-1 text-xs font-medium text-gray-700">
                            <?= htmlspecialchars(formatPhaseName($document['current_phase'])) ?>
                        </span>
                    </div>

                    <?php if (!empty($document['remarks'])): ?>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Remarks / Notes</p>
                        <p class="mt-1 text-sm italic text-gray-900 whitespace-pre-wrap">&ldquo;<?= escape_trimmed_text($document['remarks']) ?>&rdquo;</p>
                    </div>
                    <?php endif; ?>
                </div>
            </section>

            <?php require __DIR__ . '/../../partials/subject-matter-revisions.php'; ?>

            <!-- Source Information -->
            <section class="rounded-2xl border border-gray-200 bg-white p-6">
                <h2 class="text-lg font-semibold text-gray-900">Source Information</h2>

                <div class="mt-4 space-y-4">
                    <div>
                        <p class="text-xs font-medium text-gray-500">Source Type</p>
                        <p class="mt-1 text-sm text-gray-900">
                            <?= htmlspecialchars($document['source_type'] ?? '—') ?>
                        </p>
                    </div>

                    <?php if (!empty($document['external_office_name'])): ?>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Provincial Government Offices</p>
                        <p class="mt-1 text-sm text-gray-900">
                            <?= htmlspecialchars($document['external_office_name']) ?>
                            <?php if (!empty($document['external_office_abbr'])): ?>
                                (<?= htmlspecialchars($document['external_office_abbr']) ?>)
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($document['hospital_name'])): ?>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Hospital</p>
                        <p class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['hospital_name']) ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($document['municipality_name'])): ?>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Municipality / City</p>
                        <p class="mt-1 text-sm text-gray-900">
                            <?= htmlspecialchars($document['municipality_name']) ?>
                            <?= ($document['municipality_type'] === 'City') ? '(City)' : '' ?>
                        </p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($document['source_name'])): ?>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Source Name</p>
                        <p class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['source_name']) ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($document['source_contact_number'])): ?>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Contact Number</p>
                        <p class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['source_contact_number']) ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($document['source_address'])): ?>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Address</p>
                        <p class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['source_address']) ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($document['source_liaison_name'])): ?>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Liaison / Contact Person</p>
                        <p class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['source_liaison_name']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </section>

            <?php if (!empty($plenaryDetails) || !empty($plenaryReadings)): ?>
            <!-- Plenary Details -->
            <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">Plenary Details</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Processing and legislative information recorded by Plenary.</p>
                </div>

                <?php if (!empty($plenaryDetails)): ?>
                    <?php
                    $sessionLabels = [
                        'REGULAR' => 'Regular',
                        'REGULAR_ONLINE' => 'Regular (Online)',
                        'SPECIAL' => 'Special',
                        'SPECIAL_ONLINE' => 'Special (Online)',
                    ];
                    $sessionLabel = $sessionLabels[$plenaryDetails['session_type'] ?? ''] ?? '—';
                    ?>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Proposed Number</dt>
                            <dd class="mt-1 font-mono text-sm font-medium text-gray-900"><?= htmlspecialchars($plenaryDetails['proposed_number'] ?? '—') ?></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Legislative Term</dt>
                            <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($plenaryDetails['legislative_term_name'] ?? '—') ?></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Target First Reading Date</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                <?= !empty($plenaryDetails['target_first_reading_date']) ? htmlspecialchars(date('F j, Y', strtotime($plenaryDetails['target_first_reading_date']))) : '—' ?>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Session Type</dt>
                            <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($sessionLabel) ?></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Plenary Status</dt>
                            <dd class="mt-1">
                                <?php if (!empty($plenaryDetails['plenary_status_name'])): ?>
                                    <?php $plenaryStatusColor = $plenaryDetails['plenary_status_badge_color'] ?: '#6B7280'; ?>
                                    <span class="mt-1 inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                          style="background-color: <?= htmlspecialchars($plenaryStatusColor) ?>1a; color: <?= htmlspecialchars($plenaryStatusColor) ?>;">
                                        <span class="h-1.5 w-1.5 rounded-full" style="background-color: <?= htmlspecialchars($plenaryStatusColor) ?>;"></span>
                                        <?= htmlspecialchars($plenaryDetails['plenary_status_name']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-sm text-gray-900">—</span>
                                <?php endif; ?>
                            </dd>
                        </div>
                        <?php if (!empty($plenaryDetails['additional_details'])): ?>
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Additional Details</dt>
                                <dd class="mt-1 whitespace-pre-wrap text-sm leading-6 text-gray-900"><?= htmlspecialchars($plenaryDetails['additional_details']) ?></dd>
                            </div>
                        <?php endif; ?>
                    </dl>

                    <?php if (!empty($plenaryReadings)): ?>
                        <div class="mt-5 border-t border-gray-200 pt-4">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-400">Reading Records</p>
                            <div class="space-y-2">
                                <?php foreach ($plenaryReadings as $reading): ?>
                                    <?php $readingAction = $reading['action'] ?? $reading['decision'] ?? ''; ?>
                                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <p class="text-sm font-semibold text-gray-900"><?= (int) $reading['reading_number'] ?><?= (int) $reading['reading_number'] === 1 ? 'st' : ((int) $reading['reading_number'] === 2 ? 'nd' : 'rd') ?> Reading</p>
                                            <?php if ($readingAction !== ''): ?>
                                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $workflowBadgeClasses[$readingAction] ?? 'bg-gray-100 text-gray-700' ?>"><?= htmlspecialchars(str_replace('_', ' ', $readingAction)) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($reading['reading_date'])): ?>
                                            <p class="mt-1 text-xs text-gray-500"><?= htmlspecialchars(date('F j, Y', strtotime($reading['reading_date']))) ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($reading['remarks'])): ?>
                                            <p class="mt-2 whitespace-pre-wrap text-sm italic text-gray-700">&ldquo;<?= htmlspecialchars($reading['remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <?php if (!empty($committeeHearings) || !empty($committeeCase) || !empty($committeeCommunication) || !empty($committeeReports) || !empty($committeeEndorsements) || !empty($committeeCaseActions)): ?>
            <!-- Committee Details -->
            <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">Committee Details</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Assignments, hearings, reports, cases, and communication records.</p>
                </div>

                <div class="space-y-4">
                    <?php if (!empty($committeeHearings)): ?>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Committee Hearings</p>
                            <div class="mt-3 space-y-3">
                                <?php foreach ($committeeHearings as $hearing): ?>
                                    <?php $hearingOutcome = strtoupper((string) ($hearing['outcome'] ?? '')); ?>
                                    <div class="border-l-2 border-gray-300 pl-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <?php
                                            $hearingOutcomeLabel = [
                                                'COMPLETED_TERMINATED' => 'Completed/Terminated',
                                                'REFERRED_TO_COMMITTEE' => 'Referred to Committee',
                                                'REFERRED_TO_COMMITTEE_SECOND' => 'Referred to Committee',
                                                'ADOPTED_SUSPENDED_RULES' => 'Adopted under Suspended Rules',
                                            ][$hearingOutcome] ?? ucfirst(strtolower(str_replace('_', ' ', $hearingOutcome !== '' ? $hearingOutcome : 'Recorded')));
                                            ?>
                                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $workflowBadgeClasses[$hearingOutcome] ?? 'bg-gray-100 text-gray-700' ?>">
                                                <span class="h-1.5 w-1.5 rounded-full <?= $workflowBadgeDotClasses[$hearingOutcome] ?? 'bg-gray-500' ?>"></span>
                                                <?= htmlspecialchars($hearingOutcomeLabel) ?>
                                            </span>
                                            <?php if (!empty($hearing['performed_at'])): ?>
                                                <span class="text-xs text-gray-500"><?= htmlspecialchars(date('M j, Y g:i A', strtotime($hearing['performed_at']))) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($hearing['agenda_number']) || !empty($hearing['agenda_date']) || !empty($hearing['venue'])): ?>
                                            <p class="mt-1 text-xs text-gray-500">
                                                <?= !empty($hearing['agenda_number']) ? 'Agenda ' . htmlspecialchars($hearing['agenda_number']) : 'Agenda' ?>
                                                <?= !empty($hearing['agenda_date']) ? ' · ' . htmlspecialchars(date('M j, Y', strtotime($hearing['agenda_date']))) : '' ?>
                                                <?= !empty($hearing['venue']) ? ' · ' . htmlspecialchars($hearing['venue']) : '' ?>
                                            </p>
                                        <?php endif; ?>
                                        <?php
                                        $automaticMfrRemark = false;
                                        if (!empty($hearing['remarks'])) {
                                            $normalizedRemark = strtolower(trim(preg_replace('/\s+/', ' ', (string) $hearing['remarks']) ?? ''));
                                            $automaticMfrRemark = str_contains($normalizedRemark, 'motion for reconsideration')
                                                && str_contains($normalizedRemark, 'automatically approved')
                                                && str_contains($normalizedRemark, 'no agenda')
                                                && str_contains($normalizedRemark, 'hearing required');
                                        }
                                        ?>
                                        <?php if (!empty($hearing['remarks']) && !$automaticMfrRemark): ?>
                                            <p class="mt-2 whitespace-pre-wrap text-sm italic text-gray-700">&ldquo;<?= htmlspecialchars($hearing['remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($committeeCase)): ?>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Committee Case</p>
                            <dl class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div><dt class="text-xs text-gray-500">Docket Number</dt><dd class="mt-1 text-sm font-semibold text-gray-900"><?= htmlspecialchars($committeeCase['docket_number'] ?? '—') ?></dd></div>
                                <div><dt class="text-xs text-gray-500">Date Assigned</dt><dd class="mt-1 text-sm text-gray-900"><?= !empty($committeeCase['date_assigned']) ? htmlspecialchars(date('M j, Y', strtotime($committeeCase['date_assigned']))) : '—' ?></dd></div>
                                <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Nature of Case</dt><dd class="mt-1 whitespace-pre-wrap text-sm text-gray-900"><?= htmlspecialchars($committeeCase['nature_of_case'] ?? '—') ?></dd></div>
                                <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Complainant Details</dt><dd class="mt-1 whitespace-pre-wrap text-sm text-gray-900"><?= htmlspecialchars($committeeCase['complainant_details'] ?? '—') ?></dd></div>
                                <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Respondents</dt><dd class="mt-1 whitespace-pre-wrap text-sm text-gray-900"><?= htmlspecialchars($committeeCase['respondents'] ?? '—') ?></dd></div>
                                <?php if (!empty($committeeCase['final_outcome'])): ?>
                                    <?php $caseOutcome = strtoupper((string) $committeeCase['final_outcome']); ?>
                                    <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Final Outcome</dt><dd class="mt-1"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $workflowBadgeClasses[$caseOutcome] ?? 'bg-gray-100 text-gray-700' ?>"><?= htmlspecialchars(str_replace('_', ' ', $caseOutcome)) ?></span></dd></div>
                                <?php endif; ?>
                                <?php if (!empty($committeeCase['final_outcome_remarks'])): ?>
                                    <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Outcome Remarks</dt><dd class="mt-1 whitespace-pre-wrap text-sm italic text-gray-900">&ldquo;<?= htmlspecialchars($committeeCase['final_outcome_remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</dd></div>
                                <?php endif; ?>
                            </dl>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($committeeCommunication)): ?>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Committee Communication</p>
                            <dl class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div><dt class="text-xs text-gray-500">Date Logged</dt><dd class="mt-1 text-sm text-gray-900"><?= !empty($committeeCommunication['date_logged']) ? htmlspecialchars(date('M j, Y', strtotime($committeeCommunication['date_logged']))) : '—' ?></dd></div>
                                <?php if (!empty($committeeCommunication['report_number'])): ?><div><dt class="text-xs text-gray-500">Committee Report</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($committeeCommunication['report_number']) ?></dd></div><?php endif; ?>
                                <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Subject</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($committeeCommunication['subject'] ?? '—') ?></dd></div>
                                <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Sender Details</dt><dd class="mt-1 whitespace-pre-wrap text-sm text-gray-900"><?= htmlspecialchars($committeeCommunication['sender_details'] ?? '—') ?></dd></div>
                                <?php if (!empty($committeeCommunication['notes'])): ?><div class="sm:col-span-2"><dt class="text-xs text-gray-500">Notes</dt><dd class="mt-1 whitespace-pre-wrap text-sm italic text-gray-900">&ldquo;<?= htmlspecialchars($committeeCommunication['notes'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</dd></div><?php endif; ?>
                            </dl>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($committeeReports)): ?>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Committee Reports</p>
                            <div class="mt-3 space-y-3">
                                <?php foreach ($committeeReports as $report): ?>
                                    <div class="border-l-2 border-gray-300 pl-3">
                                        <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($report['report_number'] ?: str_replace('_', ' ', $report['report_type'])) ?></p>
                                        <?php if (!empty($report['summary_of_findings'])): ?><p class="mt-1 whitespace-pre-wrap text-sm text-gray-700"><?= htmlspecialchars($report['summary_of_findings']) ?></p><?php endif; ?>
                                        <?php if (!empty($report['created_at'])): ?><p class="mt-1 text-xs text-gray-500">Created <?= htmlspecialchars(date('M j, Y', strtotime($report['created_at']))) ?></p><?php endif; ?>
                                        <?php if (!empty($report['returned_to_plenary_at'])): ?><p class="text-xs text-gray-500">Returned to Plenary <?= htmlspecialchars(date('M j, Y g:i A', strtotime($report['returned_to_plenary_at']))) ?></p><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($committeeEndorsements)): ?>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Committee Opinions &amp; Endorsements</p>
                            <div class="mt-3 space-y-3">
                                <?php foreach ($committeeEndorsements as $endorsement): ?>
                                    <?php
                                    $endorsementStatus = (string) ($endorsement['opinion_type'] ?? $endorsement['opinion_status'] ?? 'Pending');
                                    $endorsementBadgeKey = strtoupper($endorsementStatus);
                                    ?>
                                    <div class="border-l-2 border-gray-300 pl-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($endorsement['office_name'] ?? 'Opinion Office') ?></p>
                                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $workflowBadgeClasses[$endorsementBadgeKey] ?? 'bg-gray-100 text-gray-700' ?>"><?= htmlspecialchars(ucwords(strtolower(str_replace('_', ' ', $endorsementStatus)))) ?></span>
                                        </div>
                                        <p class="mt-1 text-xs text-gray-500">Cycle <?= (int) ($endorsement['cycle_number'] ?? 0) ?> · Issue <?= (int) ($endorsement['endorsement_number'] ?? 0) ?></p>
                                        <?php if (!empty($endorsement['submission_remarks'])): ?><p class="mt-2 whitespace-pre-wrap text-sm italic text-gray-700">&ldquo;<?= htmlspecialchars($endorsement['submission_remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</p><?php endif; ?>
                                        <?php if (!empty($endorsement['remarks'])): ?><p class="mt-2 whitespace-pre-wrap text-sm italic text-gray-700">&ldquo;<?= htmlspecialchars($endorsement['remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</p><?php endif; ?>
                                        <?php
                                        $endorsementFiles = $committeeEndorsementFiles[(int) $endorsement['endorsement_id']] ?? [];
                                        foreach (['opinion' => 'Opinion Files', 'compliance' => 'Compliance Files'] as $fileType => $fileLabel):
                                            $files = $endorsementFiles[$fileType] ?? [];
                                            if ($files === []) {
                                                continue;
                                            }
                                        ?>
                                            <div class="mt-3">
                                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500"><?= htmlspecialchars($fileLabel) ?></p>
                                                <div class="space-y-2">
                                                    <?php foreach ($files as $file): ?>
                                                        <?php
                                                        $storedPath = preg_replace(
                                                            '#^(?:public/)+#i',
                                                            '',
                                                            ltrim((string) $file['stored_path'], '/\\')
                                                        ) ?? '';
                                                        $fileUrl = BASE_URL . '/public/' . $storedPath;
                                                        ?>
                                                        <div class="flex flex-col gap-2 rounded-lg border border-gray-200 bg-white p-3 sm:flex-row sm:items-center sm:justify-between">
                                                            <div class="min-w-0">
                                                                <p class="break-words text-sm font-medium text-gray-900"><?= htmlspecialchars($file['file_name']) ?></p>
                                                                <p class="mt-0.5 text-xs text-gray-500"><?= formatFileSize((int) $file['file_size']) ?></p>
                                                            </div>
                                                            <div class="flex shrink-0 gap-2">
                                                                <a href="<?= htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
                                                                   class="inline-flex items-center justify-center rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-primary-hover">
                                                                    Preview
                                                                </a>
                                                                <a href="<?= htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8') ?>" download
                                                                   class="inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50">
                                                                    Download
                                                                </a>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($committeeCaseActions)): ?>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Case Actions</p>
                            <div class="mt-3 space-y-3">
                                <?php foreach ($committeeCaseActions as $action): ?>
                                    <div class="border-l-2 border-gray-300 pl-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($action['action_type'] ?? 'Case Action') ?></p>
                                            <?php if (!empty($action['action_date'])): ?><span class="text-xs text-gray-500"><?= htmlspecialchars(date('M j, Y', strtotime($action['action_date']))) ?></span><?php endif; ?>
                                        </div>
                                        <?php if (!empty($action['description'])): ?><p class="mt-1 whitespace-pre-wrap text-sm text-gray-700"><?= htmlspecialchars($action['description']) ?></p><?php endif; ?>
                                        <?php if (!empty($action['notes'])): ?><p class="mt-1 whitespace-pre-wrap text-sm italic text-gray-700">&ldquo;<?= htmlspecialchars($action['notes'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</p><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </section>
            <?php endif; ?>

            <?php if (!empty($authors)): ?>
            <!-- Authors -->
            <section class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Authors &amp; Sponsors</h2>
                <?php if (!empty($authors)): ?>
                    <div class="mt-5 space-y-5">
                        <?php foreach ([
                            ['AUTHOR', 'Authors / Sponsors', 'Author'],
                            ['CO_AUTHOR', 'Co-authors / Co-sponsors', 'Co-Author'],
                        ] as [$role, $groupLabel, $roleLabel]): ?>
                            <?php
                            $roleAuthors = array_values(array_filter(
                                $authors,
                                static fn(array $author): bool => $author['author_role'] === $role
                            ));
                            ?>
                            <?php if (!empty($roleAuthors)): ?>
                                <div>
                                    <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-400">
                                        <?= htmlspecialchars($groupLabel) ?>
                                    </p>
                                    <div class="space-y-2">
                                        <?php if (!empty($roleAuthors[0]['is_all_selected'])): ?>
                                            <div class="flex items-center gap-3 rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                                                <div class="min-w-0">
                                                    <p class="text-sm font-semibold text-gray-900">All</p>
                                                </div>
                                                <span class="ml-auto inline-flex shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= $role === 'CO_AUTHOR' ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700' ?>">
                                                    <?= htmlspecialchars($roleLabel) ?>
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <?php foreach ($roleAuthors as $rank => $author): ?>
                                                <div class="flex items-start gap-3 rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                                                    <span class="shrink-0 pt-0.5 text-xs font-semibold text-gray-500"><?= $rank + 1 ?>.</span>
                                                    <div class="min-w-0">
                                                        <p class="truncate text-sm font-semibold text-gray-900">
                                                            <?= htmlspecialchars($author['full_name']) ?>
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
            </section>
            <?php endif; ?>

            <?php if (!empty($committees)): ?>
            <!-- Committees -->
            <section class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Committees</h2>
                <?php if (!empty($committees)): ?>
                    <ul class="mt-3 divide-y divide-gray-100">
                        <?php foreach ($committees as $committee): ?>
                            <li class="py-3 first:pt-0 last:pb-0">
                                <p class="break-words text-sm font-medium text-gray-900">
                                    <?= htmlspecialchars($committee['committee_name'] ?? '—') ?>
                                </p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <!-- Attachments -->
            <section class="rounded-2xl border border-gray-200 bg-white p-6">
                <h2 class="text-lg font-semibold text-gray-900">Attachments</h2>

                <?php if (empty($attachments)): ?>
                    <div class="mt-4 py-8 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293
                                     l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <p class="mt-2 text-sm text-gray-500">No attachments found</p>
                    </div>
                <?php else: ?>
                    <div class="mt-4 space-y-2">
                        <?php foreach ($attachments as $attachment): ?>
                            <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-gray-50 p-3">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-primary">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586
                                                     a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-gray-900">
                                            <?= htmlspecialchars($attachment['file_name']) ?>
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            <?= formatFileSize((int)$attachment['file_size']) ?>
                                            &bull;
                                            <?= htmlspecialchars(formatPhaseName($attachment['phase'])) ?>
                                            &bull;
                                            <?= htmlspecialchars(date('M j, Y', strtotime($attachment['created_at']))) ?>
                                        </p>
                                    </div>
                                </div>
                                <a href="<?= BASE_URL ?>/public/<?= htmlspecialchars(
                                    preg_replace('#^(?:public/)+#i', '', ltrim((string) $attachment['stored_path'], '/\\')) ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                   target="_blank"
                                   class="ml-3 rounded-lg border border-gray-200 bg-white px-3 py-1.5
                                          text-xs font-medium text-gray-700 hover:bg-gray-50 transition">
                                    Download
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <?php require __DIR__ . '/../../partials/document-action-timeline.php'; ?>

            <?php require __DIR__ . '/../../partials/assignment-history.php'; ?>

        </div>

        <!-- ── Sidebar column ──────────────────────────────────────────────── -->
        <div class="space-y-6">

            <!-- Checklist -->
            <section class="rounded-2xl border border-gray-200 bg-white p-6">
                <h2 class="text-lg font-semibold text-gray-900">Checklist</h2>

                <?php if (empty($checklistItems)): ?>
                    <div class="mt-4 py-6 text-center">
                        <svg class="mx-auto h-10 w-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                  d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2
                                     M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                        <p class="mt-2 text-xs text-gray-500">No checklist items</p>
                    </div>
                <?php else: ?>
                    <div class="mt-4 space-y-2">
                        <?php foreach ($checklistItems as $item): ?>
                            <div class="flex items-start gap-2 rounded-lg border border-gray-200 bg-gray-50 p-3">
                                <div class="flex h-5 items-center">
                                    <?php if ($item['is_completed']): ?>
                                        <svg class="h-5 w-5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd"
                                                  d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414
                                                     L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                                  clip-rule="evenodd"/>
                                        </svg>
                                    <?php else: ?>
                                        <svg class="h-5 w-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd"
                                                  d="M10 18a8 8 0 100-16 8 8 0 000 16zm0-2a6 6 0 100-12 6 6 0 000 12z"
                                                  clip-rule="evenodd"/>
                                        </svg>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900">
                                        <?= htmlspecialchars($item['checklist_name']) ?>
                                    </p>
                                    <?php if (!empty($item['checklist_description'])): ?>
                                        <p class="mt-0.5 text-xs text-gray-500">
                                            <?= htmlspecialchars($item['checklist_description']) ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($item['is_completed'] && !empty($item['completed_at'])): ?>
                                        <p class="mt-1 text-xs text-green-600">
                                            Completed on <?= htmlspecialchars(date('M j, Y', strtotime($item['completed_at']))) ?>
                                            <?php if (!empty($item['completed_by_username'])): ?>
                                                by <?= htmlspecialchars($item['completed_by_username']) ?>
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Document Metadata -->
            <section class="rounded-2xl border border-gray-200 bg-white p-6">
                <h2 class="text-lg font-semibold text-gray-900">Metadata</h2>

                <div class="mt-4 space-y-3">

                    <div>
                        <p class="text-xs font-medium text-gray-500">Created</p>
                        <p class="mt-1 text-xs text-gray-900">
                            <?= htmlspecialchars(date('F j, Y g:i A', strtotime($document['created_at']))) ?>
                            <?php if (!empty($document['created_by_username'])): ?>
                                <br>by <?= htmlspecialchars($document['created_by_username']) ?>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-gray-500">Last Updated</p>
                        <p class="mt-1 text-xs text-gray-900">
                            <?= htmlspecialchars(date('F j, Y g:i A', strtotime($document['updated_at']))) ?>
                            <?php if (!empty($document['updated_by_username'])): ?>
                                <br>by <?= htmlspecialchars($document['updated_by_username']) ?>
                            <?php endif; ?>
                        </p>
                    </div>

                    <?php if (!empty($document['current_owner_username'])): ?>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Current Owner</p>
                        <p class="mt-1 text-xs text-gray-900">
                            <?= htmlspecialchars($document['current_owner_username']) ?>
                        </p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($document['finalized_at'])): ?>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Finalized</p>
                        <p class="mt-1 text-xs text-gray-900">
                            <?= htmlspecialchars(date('F j, Y g:i A', strtotime($document['finalized_at']))) ?>
                        </p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($document['filed_at'])): ?>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Filed</p>
                        <p class="mt-1 text-xs text-gray-900">
                            <?= htmlspecialchars(date('F j, Y g:i A', strtotime($document['filed_at']))) ?>
                        </p>
                    </div>
                    <?php endif; ?>

                    <div>
                        <p class="text-xs font-medium text-gray-500">Public Access</p>
                        <p class="mt-1 text-xs text-gray-900">
                            <?= !empty($document['is_public']) ? 'Yes' : 'No' ?>
                        </p>
                    </div>

                </div>
            </section>

        </div><!-- /sidebar column -->

    </div><!-- /grid -->

</div>



<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
?>
