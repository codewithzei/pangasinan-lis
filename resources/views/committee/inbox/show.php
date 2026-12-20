<?php
/**
 * Committee Inbox — Document detail & processing
 *
 * Variables supplied by CommitteeInboxController::show():
 *   $document             array       Full document row with all joins
 *   $activeAssignment     array|false The open PENDING/ACCEPTED Committee assignment (false = none)
 *   $allAssignments       array       All historical assignments for this document
 *   $committeeAssignments array       Named committee (document_committees) rows
 *   $attachments          array
 *   $routes               array
 *   $events               array
 *   $revisions            array
 *   $canAccept            bool
 *   $canProcess           bool
 *   $success              string|null
 *   $error                string|null
 *   $errors               array
 */

$document             = $document             ?? [];
$activeAssignment     = $activeAssignment     ?? false;
$allAssignments       = $allAssignments       ?? [];
$committeeAssignments = $committeeAssignments ?? [];
$attachments          = $attachments          ?? [];
$routes               = $routes               ?? [];
$events               = $events               ?? [];
$revisions            = $revisions            ?? [];
$plenaryDetails       = $plenaryDetails       ?? [];
$plenaryAuthors       = $plenaryAuthors       ?? [];
$plenaryFirstReading  = $plenaryFirstReading  ?? null;

$documentId     = (int) ($document['id'] ?? 0);
$trackingNumber = $document['tracking_number'] ?? '';
$committeeShowBackUrl = $committeeShowBackUrl ?? BASE_URL . '/committee/inbox';
$fromNotedDocuments = $fromNotedDocuments ?? false;
$committeeShowBackLabel = $fromNotedDocuments ? 'Back to Noted Documents' : 'Back to Committee Inbox';

// ── Assignment state (controller-computed; re-guarded here as a safety net) ──
$assignmentDecision = $activeAssignment !== false
    ? ($activeAssignment['decision'] ?? null)
    : null;

if (!isset($canAccept)) {
    $canAccept = $assignmentDecision === 'PENDING'
        && empty($activeAssignment['accepted_by'])
        && (
            empty($activeAssignment['assigned_to_user_id'])
            || (int) $activeAssignment['assigned_to_user_id'] === (int) (auth_id() ?? 0)
        );
}
if (!isset($canProcess)) {
    $canProcess = false;
}
$showProceedToCases = $showProceedToCases ?? false;
$existingCase       = $existingCase       ?? null;
$showActionColumn   = !$fromNotedDocuments && ($canAccept || $canProcess || $assignmentDecision === 'ACCEPTED');

// ── Phase / decision / event label helpers ────────────────────────────────────
function committeeShowPhase(string $phase): string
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

function committeeShowDecision(string $d): string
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

function committeeShowEvent(string $et): string
{
    return match ($et) {
        'DOCUMENT_RECEIVED'           => 'Document Received',
        'RESUBMISSION_LINKED'         => 'Resubmission Reference Linked',
        'ROUTED_TO_ADMIN'             => 'Routed to Admin',
        'ADMIN_ACCEPTED'              => 'Admin Accepted',
        'ADMIN_DECLINED'              => 'Admin Declined',
        'ADMIN_RETURNED_TO_RECEIVING' => 'Returned to Receiving',
        'ROUTED_TO_SP_SECRETARY'      => 'Routed to SP Secretary',
        'ROUTED_TO_PLENARY'           => 'Routed to Plenary',
        'ROUTED_TO_COMMITTEE'         => 'Routed to Committee',
        'DOCUMENT_NOTED'              => 'Marked as Noted',
        'DOCUMENT_EDITED'             => 'Document Edited',
        'SP_SECRETARY_REJECTED'       => 'SP Secretary Rejected',
        'SP_SECRETARY_ACCEPTED'       => 'SP Secretary Accepted',
        'SP_SECRETARY_RETURNED_TO_ADMIN' => 'SP Secretary Returned to Admin',
        'COMMITTEE_ACCEPTED'          => 'Committee Accepted',
        'COMMITTEE_RETURNED_TO_ADMIN' => 'Returned to Admin by Committee',
        'COMMITTEE_ENDORSED_REFERRED' => 'Endorsed as Referred by Committee',
        'SUBJECT_MATTER_CHANGED'      => 'Subject Matter Changed',
        'REFERRED_TO_COMMITTEE'       => 'Referred to Committee',
        'OPINION_REQUESTED'           => 'Opinion Requested',
        'AGENDA_SCHEDULED'            => 'Agenda Scheduled',
        'HEARING_COMPLETED'           => 'Hearing Completed',
        'RETURNED_TO_PLENARY'         => 'Returned to Plenary',
        'SECOND_READING_APPROVED'     => 'Second Reading Approved',
        'DOCUMENT_FINALIZED'          => 'Document Finalized',
        'DOCUMENT_FILED'              => 'Document Filed',
        default                       => $et,
    };
}

$headerTitle = $headerTitle ?? 'Document Details';
ob_start();
?>

<div class="detail-page space-y-6">



    <!-- Back + Page header --------------------------------------------------->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-4 px-5 py-6 sm:flex-row sm:items-center sm:px-8 sm:py-7">
            <a href="<?= htmlspecialchars($committeeShowBackUrl, ENT_QUOTES, 'UTF-8') ?>"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white
                      transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
               aria-label="<?= htmlspecialchars($committeeShowBackLabel, ENT_QUOTES, 'UTF-8') ?>">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100">Committee · Document Details</p>
                <h1 class="mt-1 break-words text-xl font-bold tracking-tight text-white sm:text-2xl"><?= htmlspecialchars($trackingNumber) ?></h1>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <!-- Main 2-column layout ------------------------------------------------->
    <div class="grid grid-cols-1 gap-6 <?= $showActionColumn ? 'xl:grid-cols-3' : '' ?>">

        <!-- Left column (2/3): document info + history ----------------------->
        <div class="order-2 space-y-6 xl:order-none <?= $showActionColumn ? 'xl:col-span-2' : 'xl:col-span-3' ?>">

            <!-- Document information -------------------------------------->
            <section class="rounded-2xl border border-gray-200 bg-white p-6">
                <h2 class="mb-4 text-base font-semibold text-gray-900">Document Information</h2>
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Tracking Number</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900"><?= htmlspecialchars($trackingNumber ?: '—') ?></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Document Type</dt>
                        <dd class="mt-1">
                            <?php if (!empty($document['document_type_name'])): ?>
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                      style="background-color: <?= htmlspecialchars($document['document_type_badge_color'] ?? '#2563EB') ?>1a; color: <?= htmlspecialchars($document['document_type_badge_color'] ?? '#2563EB') ?>">
                                    <?= htmlspecialchars($document['document_type_name']) ?>
                                </span>
                            <?php else: ?>
                                <span class="text-sm italic text-gray-400">—</span>
                            <?php endif; ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Date Received</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            <?= !empty($document['date_received']) ? htmlspecialchars(date('M j, Y', strtotime($document['date_received']))) : '—' ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Current Phase</dt>
                        <dd class="mt-1">
                            <span class="inline-flex items-center rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-700">
                                <?= htmlspecialchars(committeeShowPhase($document['current_phase'] ?? '')) ?>
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Current Status</dt>
                        <dd class="mt-1">
                            <?php if (!empty($document['status'])):
                                $statusColor = $document['status_badge_color'] ?? '#6B7280'; ?>
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                                      style="background-color: <?= htmlspecialchars($statusColor) ?>1a; color: <?= htmlspecialchars($statusColor) ?>">
                                    <span class="h-1.5 w-1.5 rounded-full" style="background-color: <?= htmlspecialchars($statusColor) ?>"></span>
                                    <?= htmlspecialchars($document['status']) ?>
                                </span>
                            <?php else: ?>
                                <span class="text-sm italic text-gray-400">—</span>
                            <?php endif; ?>
                        </dd>
                    </div>
                </dl>
                <?php if (!empty($document['subject_matter'])): ?>
                    <div class="mt-5 border-t border-gray-100 pt-4">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Subject Matter</dt>
                        <dd class="mt-1 whitespace-pre-line break-words text-sm text-gray-800"><?= escape_trimmed_text($document['subject_matter']) ?></dd>
                    </div>
                <?php endif; ?>
                <?php require __DIR__ . '/../../partials/subject-matter-revisions.php'; ?>
                <?php if (!empty($document['remarks'])): ?>
                    <div class="mt-4">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Remarks</dt>
                        <dd class="mt-1 whitespace-pre-line text-sm italic text-gray-700">&ldquo;<?= escape_trimmed_text($document['remarks']) ?>&rdquo;</dd>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Source information ------------------------------------------>
            <section class="rounded-2xl border border-gray-200 bg-white p-6">
                <h2 class="mb-4 text-base font-semibold text-gray-900">Source Information</h2>
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Source Type</dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['source_type'] ?? '—') ?></dd>
                    </div>
                    <?php if (!empty($document['external_office_name'])): ?>
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Provincial Government Offices</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['external_office_name']) ?><?= !empty($document['external_office_abbr']) ? ' <span class="text-gray-400">(' . htmlspecialchars($document['external_office_abbr']) . ')</span>' : '' ?></dd></div>
                    <?php endif; ?>
                    <?php if (!empty($document['hospital_name'])): ?>
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Hospital</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['hospital_name']) ?></dd></div>
                    <?php endif; ?>
                    <?php if (!empty($document['municipality_name'])): ?>
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Municipality / City</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['municipality_name']) ?><?= ($document['municipality_type'] ?? '') === 'City' ? ' <span class="text-gray-400">(City)</span>' : '' ?></dd></div>
                    <?php endif; ?>
                    <?php if (!empty($document['source_name'])): ?>
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Source Name</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['source_name']) ?></dd></div>
                    <?php endif; ?>
                    <?php if (!empty($document['source_contact_number'])): ?>
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Contact Number</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['source_contact_number']) ?></dd></div>
                    <?php endif; ?>
                    <?php if (!empty($document['source_liaison_name'])): ?>
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Liaison</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($document['source_liaison_name']) ?></dd></div>
                    <?php endif; ?>
                    <?php if (!empty($document['source_address'])): ?>
                        <div class="sm:col-span-2 lg:col-span-3"><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Address</dt><dd class="mt-1 whitespace-pre-line text-sm text-gray-900"><?= escape_trimmed_text($document['source_address']) ?></dd></div>
                    <?php endif; ?>
                </dl>
            </section>

            <!-- Document relationships ------------------------------------->
            <?php
// MFR relationship links (Referenced Original Case / Related Motions)
$mfrDetailRoute = 'committee/inbox';
$resubmissionSharedDetailRoute = 'committee/hearing/document-history';
$resubmissionDetailQuery = '&' . http_build_query([
    'source' => 'committee/inbox',
    'return_id' => $documentId,
]);
require __DIR__ . '/../../partials/resubmission-relationship.php';
require __DIR__ . '/../../partials/mfr-relationship.php';
?>

            <!-- Plenary First Reading details ------------------------------>
            <?php if ($plenaryDetails !== [] || $plenaryAuthors !== [] || $plenaryFirstReading !== null): ?>
                <section class="rounded-2xl border border-violet-100 bg-white p-6">
                    <div class="mb-4">
                        <h2 class="text-base font-semibold text-gray-900">Plenary First Reading Details</h2>
                        <p class="text-xs text-gray-500">Plenary information recorded before referral to Committee</p>
                    </div>

                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Proposed Number</dt>
                            <dd class="mt-1 text-sm text-gray-800"><?= htmlspecialchars($plenaryDetails['proposed_number'] ?? '—') ?></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Target First Reading Date</dt>
                            <dd class="mt-1 text-sm text-gray-800">
                                <?= !empty($plenaryDetails['target_first_reading_date'])
                                    ? htmlspecialchars(date('F j, Y', strtotime($plenaryDetails['target_first_reading_date'])))
                                    : '—' ?>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Session Type</dt>
                            <dd class="mt-1 text-sm text-gray-800">
                                <?= !empty($plenaryDetails['session_type'])
                                    ? htmlspecialchars(ucwords(strtolower(str_replace('_', ' ', $plenaryDetails['session_type']))))
                                    : '—' ?>
                            </dd>
                        </div>

                        <?php foreach (['AUTHOR' => 'Author(s)', 'CO_AUTHOR' => 'Co-Author(s)'] as $role => $label): ?>
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-400"><?= $label ?></dt>
                                <dd class="mt-1 text-sm text-gray-800">
                                    <?php
                                    $names = array_values(array_filter(array_map(
                                        static fn(array $author): string => trim((string) ($author['full_name'] ?? '')),
                                        array_filter($plenaryAuthors, static fn(array $author): bool => ($author['author_role'] ?? '') === $role)
                                    )));
                                    $allSelected = $role === 'AUTHOR'
                                        ? !empty($plenaryDetails['authors_all'])
                                        : !empty($plenaryDetails['co_authors_all']);
                                    ?>
                                    <?= $allSelected ? 'ALL' : htmlspecialchars($names !== [] ? implode(', ', $names) : '—') ?>
                                </dd>
                            </div>
                        <?php endforeach; ?>

                        <?php if (!empty($plenaryDetails['additional_details'])): ?>
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Additional Plenary Details</dt>
                                <dd class="mt-1 whitespace-pre-wrap text-sm text-gray-800"><?= escape_trimmed_text($plenaryDetails['additional_details']) ?></dd>
                            </div>
                        <?php endif; ?>

                        <?php if ($plenaryFirstReading !== null): ?>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">First Reading Type</dt>
                                <dd class="mt-1 text-sm text-gray-800"><?= htmlspecialchars($plenaryFirstReading['reading_type']) ?></dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">First Reading Date</dt>
                                <dd class="mt-1 text-sm text-gray-800">
                                    <?= !empty($plenaryFirstReading['reading_date'])
                                        ? htmlspecialchars(date('F j, Y', strtotime($plenaryFirstReading['reading_date'])))
                                        : '—' ?>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Plenary Decision</dt>
                                <dd class="mt-1 text-sm font-medium text-gray-800">
                                    <?= htmlspecialchars(ucwords(strtolower(str_replace('_', ' ', $plenaryFirstReading['decision'] ?? '')))) ?>
                                </dd>
                            </div>
                            <?php if (!empty($plenaryFirstReading['remarks'])): ?>
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">First Reading Remarks</dt>
                                    <dd class="mt-1 whitespace-pre-wrap text-sm italic text-gray-800">&ldquo;<?= escape_trimmed_text($plenaryFirstReading['remarks']) ?>&rdquo;</dd>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </dl>
                </section>
            <?php endif; ?>

            <!-- Authors and referred committees ------------------------------>
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4">
                        <h2 class="text-base font-semibold text-gray-900">Authors &amp; Sponsors</h2>
                        <p class="mt-0.5 text-xs text-gray-500">Authors and co-authors on this document</p>
                    </div>
                    <?php if (empty($plenaryAuthors)): ?>
                        <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-6 text-center">
                            <p class="text-sm font-medium text-gray-600">No authors recorded</p>
                            <p class="mt-1 text-xs text-gray-400">Author details will appear here when available.</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ([
                                ['AUTHOR', 'Authors / Sponsors'],
                                ['CO_AUTHOR', 'Co-authors / Co-sponsors'],
                            ] as [$role, $groupLabel]): ?>
                                <?php $roleAuthors = array_values(array_filter($plenaryAuthors, static fn(array $a): bool => ($a['author_role'] ?? '') === $role)); ?>
                                <?php if (!empty($roleAuthors)): ?>
                                    <div>
                                        <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-400"><?= htmlspecialchars($groupLabel) ?></p>
                                        <div class="space-y-2">
                                            <?php foreach ($roleAuthors as $rank => $author): ?>
                                                <div class="flex items-start gap-3 rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                                                    <span class="shrink-0 pt-0.5 text-xs font-semibold text-gray-500"><?= $rank + 1 ?>.</span>
                                                    <p class="break-words text-sm font-semibold text-gray-900"><?= htmlspecialchars($author['full_name'] ?? '—') ?></p>
                                                </div>
                                            <?php endforeach; ?>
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
                        <?php if (!empty($committeeAssignments)): ?>
                            <span class="inline-flex shrink-0 items-center rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700"><?= count($committeeAssignments) ?> assigned</span>
                        <?php endif; ?>
                    </div>
                    <?php if (empty($committeeAssignments)): ?>
                        <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-6 text-center">
                            <p class="text-sm font-medium text-gray-600">No committees involved</p>
                            <p class="mt-1 text-xs text-gray-400">Committee assignments will appear here when available.</p>
                        </div>
                    <?php else: ?>
                        <ul class="divide-y divide-gray-100">
                            <?php foreach ($committeeAssignments as $committee): ?>
                                <li class="py-3 first:pt-0 last:pb-0">
                                    <p class="break-words text-sm font-medium text-gray-900"><?= htmlspecialchars($committee['committee_name'] ?? '—') ?></p>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Accountability / Ownership ---------------------------------------->
            <?php
            $accountabilityAssignment = null;
            foreach ($allAssignments as $asgn) {
                if ($asgn['phase'] === 'COMMITTEE' && !empty($asgn['accepted_by'])) {
                    $accountabilityAssignment = $asgn;
                }
            }
            ?>
            <?php if ($accountabilityAssignment !== null): ?>
                <div class="rounded-2xl border border-blue-100 bg-blue-50 p-6">
                    <h2 class="mb-4 text-base font-semibold text-blue-900">Accountability</h2>
                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-blue-500">Accepted By</dt>
                            <dd class="mt-1 text-sm font-semibold text-blue-900">
                                <?= htmlspecialchars($accountabilityAssignment['accepted_by_username'] ?? '—') ?>
                            </dd>
                            <?php
                            $acceptedFullName = trim($accountabilityAssignment['accepted_by_name'] ?? '');
                            if ($acceptedFullName !== ''): ?>
                                <dd class="text-xs text-blue-600"><?= htmlspecialchars($acceptedFullName) ?></dd>
                            <?php endif; ?>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-blue-500">Accepted At</dt>
                            <dd class="mt-1 text-sm text-blue-900">
                                <?php if (!empty($accountabilityAssignment['accepted_at'])): ?>
                                    <?= htmlspecialchars(date('F j, Y', strtotime($accountabilityAssignment['accepted_at']))) ?>
                                    <span class="block text-xs text-blue-600">
                                        <?= htmlspecialchars(date('g:i A', strtotime($accountabilityAssignment['accepted_at']))) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-blue-400">—</span>
                                <?php endif; ?>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-blue-500">Assignment Decision</dt>
                            <dd class="mt-1">
                                <?php
                                $dColor = match ($accountabilityAssignment['decision']) {
                                    'ACCEPTED'  => 'bg-blue-100 text-blue-700',
                                    'COMPLETED' => 'bg-green-100 text-green-700',
                                    'NOTED'     => 'bg-green-100 text-green-700',
                                    'DECLINED'  => 'bg-red-100 text-red-700',
                                    default     => 'bg-gray-100 text-gray-700',
                                };
                                ?>
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $dColor ?>">
                                    <?= htmlspecialchars(committeeShowDecision($accountabilityAssignment['decision'])) ?>
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-blue-500">Current Owner</dt>
                            <dd class="mt-1 text-sm text-blue-900">
                                <?= htmlspecialchars($accountabilityAssignment['accepted_by_username'] ?? '—') ?>
                            </dd>
                        </div>
                    </dl>
                </div>
            <?php endif; ?>


            <!-- Attachments -------------------------------------------------->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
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
                                        <p class="truncate text-sm font-medium text-gray-900" title="<?= htmlspecialchars($att['file_name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($att['file_name'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="text-xs text-gray-500">
                                            <?= htmlspecialchars($attachmentSizeLabel) ?>
                                            <?php if (!empty($att['phase'])): ?> &bull; <?= htmlspecialchars(committeeShowPhase($att['phase'])) ?><?php endif; ?>
                                            <?php if (!empty($att['uploaded_by_username'])): ?> &bull; by <?= htmlspecialchars($att['uploaded_by_username']) ?><?php endif; ?>
                                            <?php if (!empty($att['created_at'])): ?> &bull; <?= htmlspecialchars(date('M j, Y', strtotime($att['created_at']))) ?><?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                                <?php if (!empty($att['stored_path'])):
                                    $attachmentPath = preg_replace('#^(?:public/)+#i', '', ltrim((string) $att['stored_path'], '/\\'));
                                ?>
                                    <a href="<?= BASE_URL ?>/public/<?= htmlspecialchars($attachmentPath, ENT_QUOTES, 'UTF-8') ?>" target="_blank"
                                       class="ml-3 inline-flex shrink-0 items-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50">Download</a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <!-- Additional attachment upload (only when user owns the document) -->
                <?php if ($canProcess && !$fromNotedDocuments): ?>
                    <div class="mt-6 border-t border-gray-100 pt-5">
                        <p class="mb-3 text-sm font-semibold text-gray-700">Upload Additional Files</p>
                        <form method="POST" action="<?= BASE_URL ?>/committee/inbox/upload"
                              enctype="multipart/form-data" id="uploadForm">
                            <input type="hidden" name="document_id" value="<?= $documentId ?>">
                            <div class="flex items-center justify-center w-full">
                                <label for="extra_attachments" data-attachment-dropzone
                                       class="flex h-32 w-full cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 transition hover:bg-gray-100">
                                    <div class="flex flex-col items-center justify-center px-4 py-5 text-center">
                                        <svg class="mb-2 h-8 w-8 text-gray-400" fill="none" stroke="currentColor"
                                             viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9
                                                     M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                        </svg>
                                        <p class="mb-1 text-sm text-gray-600">
                                            <span class="font-semibold">Click to upload</span> or drag and drop
                                        </p>
                                        <p class="text-xs text-gray-500">PDF, DOC, DOCX, XLS, XLSX, JPG, PNG (MAX. 25 MB each)</p>
                                    </div>
                                    <input id="extra_attachments" name="attachments[]" type="file"
                                           multiple class="hidden"
                                           accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.webp">
                                </label>
                            </div>
                            <div id="extraFileList" class="mt-3 space-y-1.5"></div>
                            <div class="mt-3 flex justify-end">
                                <button type="submit" id="uploadBtn"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-primary px-4 py-2
                                               text-sm font-medium text-white hover:bg-blue-700 transition">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9
                                                 M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                    </svg>
                                    Upload Files
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Action history ---------------------------------------------->
            <div class="rounded-2xl border border-gray-200 bg-white p-6">
                <h2 class="mb-4 text-base font-semibold text-gray-900">Action History</h2>
                <?php if (empty($events)): ?>
                    <p class="text-sm text-gray-400">No action history recorded.</p>
                <?php else: ?>
                    <ol class="relative border-l border-gray-200 ml-3 space-y-5">
                        <?php foreach ($events as $ev): ?>
                            <li class="ml-6">
                                <span class="absolute -left-3 flex h-6 w-6 items-center justify-center
                                             rounded-full bg-indigo-600 text-white ring-4 ring-white">
                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </span>
                                <p class="text-sm font-semibold text-gray-800">
                                    <?= htmlspecialchars(committeeShowEvent($ev['event_type'])) ?>
                                </p>
                                <p class="text-xs text-gray-400">
                                    <?= htmlspecialchars(committeeShowPhase($ev['phase'])) ?>
                                    <?php if (!empty($ev['performed_by_username'])): ?>
                                        &middot; by <?= htmlspecialchars($ev['performed_by_username']) ?>
                                    <?php endif; ?>
                                    &middot; <?= htmlspecialchars(date('M j, Y g:i A', strtotime($ev['created_at']))) ?>
                                </p>
                                <?php if (!empty($ev['remarks'])): ?>
                                    <p class="mt-1 text-xs text-gray-500 italic">
                                        &ldquo;<?= htmlspecialchars($ev['remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;
                                    </p>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>

            <!-- Assignment history -->
            <?php
            $assignments = $allAssignments;
            require __DIR__ . '/../../partials/assignment-history.php';
            ?>

            <!-- Revision history --------------------------------------------->
            <div class="rounded-2xl border border-gray-200 bg-white p-6">
                <h2 class="mb-4 text-base font-semibold text-gray-900">Revision History</h2>
                <?php if (empty($revisions)): ?>
                    <p class="text-sm text-gray-400">No revisions recorded.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm divide-y divide-gray-100">
                            <thead>
                                <tr class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                                    <th class="pb-2 text-left">Rev</th>
                                    <th class="pb-2 text-left">Phase</th>
                                    <th class="pb-2 text-left">Changed By</th>
                                    <th class="pb-2 text-left">Reason</th>
                                    <th class="pb-2 text-left">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php foreach ($revisions as $rev): ?>
                                    <tr class="text-gray-700">
                                        <td class="py-2 font-mono text-xs">#<?= (int) $rev['revision_number'] ?></td>
                                        <td class="py-2">
                                            <?= htmlspecialchars(committeeShowPhase($rev['phase'])) ?>
                                        </td>
                                        <td class="py-2 text-gray-500">
                                            <?= !empty($rev['changed_by_username'])
                                                    ? htmlspecialchars($rev['changed_by_username'])
                                                    : '—' ?>
                                        </td>
                                        <td class="py-2 text-xs text-gray-500">
                                            <?= htmlspecialchars($rev['change_reason'] ?? '—') ?>
                                        </td>
                                        <td class="py-2 text-xs text-gray-400">
                                            <?= htmlspecialchars(date('M j, Y', strtotime($rev['created_at']))) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div><!-- /left column -->

        <?php if ($showActionColumn): ?>
        <!-- Right column (1/3): action panel --------------------------------->
        <div class="order-1 xl:order-none xl:col-span-1">
            <div class="space-y-4 xl:sticky xl:top-6">

                <!-- ═══════════════════════════════════════════════════════════
                     SECTION A — PENDING: Accept button
                     Only shown when $canAccept is true (PENDING, unclaimed).
                ════════════════════════════════════════════════════════════ -->
                <?php if ($canAccept): ?>
                    <div class="rounded-2xl border border-blue-200 bg-blue-50 p-6">
                        <div class="mb-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1
                                         text-xs font-semibold text-amber-700">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Pending — available to claim
                            </span>
                            <p class="mt-2 text-xs text-blue-700">
                                Accept this document to take ownership and begin Committee review.
                            </p>
                        </div>

                        <form method="POST" action="<?= BASE_URL ?>/committee/inbox/process"
                              id="acceptForm" novalidate>
                            <input type="hidden" name="document_id" value="<?= $documentId ?>">
                            <input type="hidden" name="action"      value="accept">

                            <div class="mb-4">
                                <label for="acceptRemarks"
                                       class="block text-xs font-semibold uppercase tracking-wide text-blue-600 mb-1">
                                    Remarks / Notes
                                    <span class="font-normal text-blue-400">(optional)</span>
                                </label>
                                <textarea name="remarks" id="acceptRemarks" rows="3"
                                          class="block w-full rounded-xl border border-blue-200 bg-white px-3 py-2
                                                 text-sm focus:border-primary focus:ring-1 focus:ring-primary"
                                          placeholder="Optional remarks…"><?= htmlspecialchars(old('remarks') ?? '') ?></textarea>
                            </div>

                            <button type="submit" id="acceptBtn"
                                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600
                                           px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 transition">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M5 13l4 4L19 7"/>
                                </svg>
                                Accept Document
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- ═══════════════════════════════════════════════════════════
                     SECTION B — ACCEPTED (owned by me): post-accept actions
                       • Communication      → Proceed to Communications + Return to Origin
                       • Administrative Cases / Complaint → Proceed to Cases + Return to Origin
                       • everything else    → Proceed to Endorsement + Return to Origin
                ════════════════════════════════════════════════════════════ -->
                <?php
                $isCommEligibleType = $isCommEligibleType ?? false;
                $showProceedToComms = $showProceedToComms ?? false;
                $existingComm       = $existingComm       ?? null;
                ?>
                <?php if ($canProcess): ?>
                    <div class="rounded-2xl border border-gray-200 bg-white p-6">
                        <div class="mb-5 flex items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-3 py-1
                                         text-xs font-semibold text-blue-700">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Accepted
                            </span>
                        </div>
                        <h2 class="mb-1 text-base font-semibold text-gray-900">Process Document</h2>
                        <p class="mb-5 text-xs text-gray-400">Choose an action for this document.</p>

                        <form method="POST" action="<?= BASE_URL ?>/committee/inbox/process"
                              id="processForm" novalidate>
                            <input type="hidden" name="document_id" value="<?= $documentId ?>">
                            <input type="hidden" name="action"      id="actionInput" value="">

                            <!-- Remarks / Notes ---------------------------->
                            <div class="mb-4">
                                <label for="remarks"
                                       class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1">
                                    Remarks / Reason
                                    <span id="remarksRequiredHint" class="text-red-500 hidden">*</span>
                                </label>
                                <textarea name="remarks" id="remarks" rows="4"
                                          class="block w-full rounded-xl border border-gray-300 px-3 py-2 text-sm
                                                 focus:border-primary focus:ring-1 focus:ring-primary"
                                          placeholder="Enter remarks…"><?= htmlspecialchars(old('remarks') ?? '') ?></textarea>
                                <p id="remarksHelp" class="mt-1 text-xs text-gray-400 hidden">
                                    Remarks are required for this action.
                                </p>
                            </div>

                            <!-- Action buttons ---------------------------->
                            <div class="space-y-2">

                            <?php if ($isCommEligibleType): ?>
                                <?php /* Communication documents: Communications hand-off + return to origin. */ ?>

                                <?php if ($showProceedToComms): ?>
                                    <button type="button" data-action="proceed_to_communications"
                                            class="action-btn w-full inline-flex items-center justify-center gap-2
                                                   rounded-xl bg-teal-600 px-4 py-2.5 text-sm
                                                   font-semibold text-white hover:bg-teal-700 transition">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                        </svg>
                                        Proceed to Communications
                                    </button>
                                <?php endif; ?>

                                <!-- Return to Origin — label derived from the actual routing history.
                                     The server resolves the same origin at POST time via resolveOrigin().
                                     The destination shown here always matches what the server will use. -->
                                <?php if ($returnOriginLabel !== null): ?>
                                    <button type="button" data-action="return_to_origin"
                                            class="action-btn w-full inline-flex items-center justify-center gap-2
                                                   rounded-xl border border-red-300 bg-red-50 px-4 py-2.5 text-sm
                                                   font-semibold text-red-700 hover:bg-red-100 transition">
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                                        </svg>
                                        Return to <?= htmlspecialchars($returnOriginLabel) ?>
                                    </button>
                                    <?php if ($returnOriginSenderName !== null): ?>
                                        <p class="text-xs text-gray-400 text-center -mt-1">
                                            Sender: <?= htmlspecialchars($returnOriginSenderName) ?>
                                        </p>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <!-- Origin cannot be determined — disable the action and explain why. -->
                                    <button type="button" disabled
                                            class="w-full inline-flex items-center justify-center gap-2
                                                   rounded-xl border border-gray-200 bg-gray-100 px-4 py-2.5 text-sm
                                                   font-semibold text-gray-400 cursor-not-allowed"
                                            title="<?= htmlspecialchars($returnOriginError ?? 'Origin could not be determined.') ?>">
                                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                                        </svg>
                                        Return (origin unknown)
                                    </button>
                                    <p class="text-xs text-red-500 leading-snug mt-1">
                                        <?= htmlspecialchars($returnOriginError ?? 'The originating office could not be determined from the routing history. Contact the System Administrator.') ?>
                                    </p>
                                <?php endif; ?>

                            <?php elseif ($isCaseEligibleType): ?>
                                <?php /* Administrative Cases / Complaint documents:
                                         Cases workflow link + Return to originating office.
                                         Endorsement is never available for these types. */ ?>

                                <?php if ($showProceedToCases): ?>
                                    <!-- Proceed to Cases — dockets the document and moves it to the
                                         Committee Cases page, where the case details are entered.
                                         This never opens the standalone Create Case page. -->
                                    <button type="button" data-action="proceed_to_cases"
                                            class="action-btn w-full inline-flex items-center justify-center gap-2
                                                   rounded-xl bg-purple-600 px-4 py-2.5 text-sm
                                                   font-semibold text-white hover:bg-purple-700 transition">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6
                                                     2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0
                                                     16V5m0 16H9m3 0h3"/>
                                        </svg>
                                        Proceed to Cases
                                    </button>
                                <?php elseif ($existingCase !== null): ?>
                                    <!-- Case already docketed — show link to the existing record -->
                                    <a href="<?= BASE_URL ?>/committee/cases/show?id=<?= (int) $existingCase['id'] ?>"
                                       class="w-full inline-flex items-center justify-center gap-2 rounded-xl
                                              border border-purple-300 bg-purple-50 px-4 py-2.5 text-sm
                                              font-semibold text-purple-700 hover:bg-purple-100 transition">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943
                                                     9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        View Case (<?= htmlspecialchars($existingCase['docket_number'] ?? 'Pending details') ?>)
                                    </a>
                                <?php endif; ?>

                                <!-- Divider -->
                                <div class="relative my-2">
                                    <div class="absolute inset-0 flex items-center">
                                        <div class="w-full border-t border-gray-100"></div>
                                    </div>
                                    <div class="relative flex justify-center">
                                        <span class="bg-white px-2 text-xs text-gray-400">or</span>
                                    </div>
                                </div>

                                <?php if ($returnOriginLabel !== null): ?>
                                    <button type="button" data-action="return_to_origin"
                                            class="action-btn w-full inline-flex items-center justify-center gap-2
                                                   rounded-xl border border-red-300 bg-red-50 px-4 py-2.5 text-sm
                                                   font-semibold text-red-700 hover:bg-red-100 transition">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                                        </svg>
                                        Return to <?= htmlspecialchars($returnOriginLabel) ?>
                                    </button>
                                <?php else: ?>
                                    <p class="text-xs text-red-500">
                                        <?= htmlspecialchars($returnOriginError ?? 'The originating office could not be determined.') ?>
                                    </p>
                                <?php endif; ?>

                            <?php else: ?>
                                <?php /* All other document types (ordinances, resolutions, etc.):
                                         Proceed to Endorsement + Return to originating office. */ ?>

                                <!-- Proceed to Endorsement (Referred) -->
                                <button type="button" data-action="endorse"
                                        class="action-btn w-full inline-flex items-center justify-center gap-2
                                               rounded-xl bg-indigo-600 px-4 py-2.5 text-sm
                                               font-semibold text-white hover:bg-indigo-700 transition">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    Proceed to Endorsement
                                </button>

                                <!-- Divider -->
                                <div class="relative my-2">
                                    <div class="absolute inset-0 flex items-center">
                                        <div class="w-full border-t border-gray-100"></div>
                                    </div>
                                    <div class="relative flex justify-center">
                                        <span class="bg-white px-2 text-xs text-gray-400">or</span>
                                    </div>
                                </div>

                                <?php if ($returnOriginLabel !== null): ?>
                                    <button type="button" data-action="return_to_origin"
                                            class="action-btn w-full inline-flex items-center justify-center gap-2
                                                   rounded-xl border border-red-300 bg-red-50 px-4 py-2.5 text-sm
                                                   font-semibold text-red-700 hover:bg-red-100 transition">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                                        </svg>
                                        Return to <?= htmlspecialchars($returnOriginLabel) ?>
                                    </button>
                                <?php else: ?>
                                    <p class="text-xs text-red-500">
                                        <?= htmlspecialchars($returnOriginError ?? 'The originating office could not be determined.') ?>
                                    </p>
                                <?php endif; ?>
                            <?php endif; ?>

                            <div class="relative my-2">
                                <div class="absolute inset-0 flex items-center">
                                    <div class="w-full border-t border-gray-100"></div>
                                </div>
                                <div class="relative flex justify-center">
                                    <span class="bg-white px-2 text-xs text-gray-400">or</span>
                                </div>
                            </div>

                            <button type="button" data-action="noted"
                                    class="action-btn w-full inline-flex items-center justify-center gap-2
                                           rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2.5
                                           text-sm font-semibold text-emerald-700 hover:bg-emerald-100 transition">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M5 13l4 4L19 7"/>
                                </svg>
                                Mark as Noted
                            </button>

                            </div><!-- /action buttons -->
                        </form>

                    </div><!-- /processing card -->
                <?php endif; ?>

                <!-- ═══════════════════════════════════════════════════════════
                     SECTION B2 — Cases: case already docketed (read-only info)
                     The "Proceed to Cases" action lives in SECTION B's Cases
                     branch.  This block only provides a read-only detail card
                     when a case record already exists and the user is not in
                     the active processing state (e.g. document is PENDING).
                ════════════════════════════════════════════════════════════ -->
                <?php if ($existingCase !== null && !$canProcess): ?>
                    <!-- Case docketed — read-only view for non-processing users -->
                    <div class="rounded-2xl border border-purple-200 bg-purple-50 p-6">
                        <div class="mb-3 flex items-center gap-2">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-purple-100">
                                <svg class="h-5 w-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-purple-600">
                                    Cases Workflow
                                </p>
                                <p class="text-sm font-semibold text-purple-900">Case Docketed</p>
                            </div>
                        </div>
                        <p class="mb-1 text-xs text-purple-700">
                            Docket No.:
                            <span class="font-mono font-semibold">
                                <?= htmlspecialchars($existingCase['docket_number'] ?? 'Pending details') ?>
                            </span>
                        </p>
                        <a href="<?= BASE_URL ?>/committee/cases/show?id=<?= (int) $existingCase['id'] ?>"
                           class="mt-3 w-full inline-flex items-center justify-center gap-2 rounded-xl
                                  border border-purple-300 bg-white px-4 py-2.5 text-sm font-semibold
                                  text-purple-700 hover:bg-purple-50 transition">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943
                                         9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            View Case Details
                        </a>
                    </div>
                <?php endif; ?>

                <!-- ═══════════════════════════════════════════════════════════
                     SECTION B3 — Communication record already logged
                     The "Proceed to Communications" action lives in SECTION B
                     (it is the actionable hand-off). This block only provides a
                     read-only link to the existing Communication record.
                ════════════════════════════════════════════════════════════ -->
                <?php if ($existingComm !== null && $canProcess): ?>
                    <!-- Communication already exists — show link to record -->
                    <div class="rounded-2xl border border-teal-200 bg-teal-50 p-6">
                        <div class="mb-3 flex items-center gap-2">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-100">
                                <svg class="h-5 w-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-teal-600">
                                    Communications Workflow
                                </p>
                                <p class="text-sm font-semibold text-teal-900">Communication Logged</p>
                            </div>
                        </div>
                        <p class="mb-1 text-xs text-teal-700 truncate" title="<?= htmlspecialchars($existingComm['subject'] ?? '') ?>">
                            <?= htmlspecialchars(mb_strimwidth($existingComm['subject'] ?? '', 0, 60, '…')) ?>
                        </p>
                        <a href="<?= BASE_URL ?>/committee/communications/show?id=<?= (int) $existingComm['id'] ?>"
                           class="mt-3 w-full inline-flex items-center justify-center gap-2 rounded-xl
                                  border border-teal-300 bg-white px-4 py-2.5 text-sm font-semibold
                                  text-teal-700 hover:bg-teal-50 transition">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943
                                         9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            View Communication Details
                        </a>
                    </div>
                <?php endif; ?>

                <!-- ═══════════════════════════════════════════════════════════
                     SECTION C — Read-only assignment.
                ════════════════════════════════════════════════════════════ -->
                <?php if (!$canAccept && !$canProcess && $assignmentDecision === 'ACCEPTED'): ?>
                    <div class="rounded-2xl border border-gray-200 bg-gray-50 p-6 text-center">
                        <div class="mb-3 flex justify-center">
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-200">
                                <svg class="h-6 w-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                        </div>
                        <p class="text-sm font-semibold text-gray-700">Read Only</p>
                        <p class="mt-1 text-xs text-gray-400">
                            This document is assigned to another Committee user.
                        </p>
                    </div>
                <?php endif; ?>

            </div><!-- /sticky -->
        </div><!-- /right column -->
        <?php endif; ?>

    </div><!-- /grid -->

    <!-- ═══════════════════════════════════════════════════════════════════
         Process confirmation modal
         Rendered as a direct child of the top-level wrapper (outside every
         sticky / transformed / overflow ancestor) so that `position:fixed`
         covers the full viewport without clipping.
    ═══════════════════════════════════════════════════════════════════ -->
    <?php require __DIR__ . '/../../partials/accept-document-modal.php'; ?>

    <div id="confirmModal"
         class="fixed inset-0 z-[9999] hidden items-center justify-center"
         role="dialog"
         aria-modal="true"
         aria-labelledby="confirmModalTitle"
         aria-describedby="confirmModalBody">

        <!-- Full-viewport dimmed + blurred backdrop -->
        <div id="confirmModalBackdrop"
             class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity duration-200 opacity-0"></div>

        <!-- Dialog panel -->
        <div id="confirmModalPanel"
             class="relative z-10 w-full max-w-md mx-4 bg-white rounded-2xl shadow-2xl
                    border border-gray-100 transition-all duration-200 opacity-0"
             style="transform:scale(0.95)">
            <div class="p-6">
                <h3 id="confirmModalTitle"
                    class="text-base font-semibold text-gray-900 mb-2">Confirm Action</h3>
                <p id="confirmModalBody" class="text-sm text-gray-600"></p>
            </div>
            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100
                        bg-gray-50 rounded-b-2xl">
                <button type="button" id="confirmCancelBtn"
                        class="inline-flex items-center justify-center rounded-xl px-4 py-2
                               text-sm font-medium text-gray-700 bg-white border border-gray-200
                               hover:bg-gray-50 transition">
                    Cancel
                </button>
                <button type="button" id="confirmOkBtn"
                        class="inline-flex items-center justify-center rounded-xl px-4 py-2
                               text-sm font-medium text-white bg-primary hover:bg-blue-700 transition">
                    Confirm
                </button>
            </div>
        </div>
    </div>

</div><!-- /space-y-6 -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ── File upload preview ────────────────────────────────────────────────
    const extraInput = document.getElementById('extra_attachments');
    const extraList  = document.getElementById('extraFileList');

    if (extraInput && extraList) {
        const selected = new DataTransfer();

        extraInput.addEventListener('change', function () {
            Array.from(this.files).forEach(f => selected.items.add(f));
            this.files = selected.files;
            renderExtraList();
        });

        function renderExtraList() {
            extraList.innerHTML = '';
            Array.from(selected.files).forEach((f, i) => {
                const sz  = (f.size / 1024 / 1024).toFixed(2);
                const div = document.createElement('div');
                div.className = 'flex items-center justify-between rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs';
                div.innerHTML =
                    '<span class="truncate text-gray-700 max-w-[200px]">' + escapeHtml(f.name) + '</span>' +
                    '<span class="ml-2 shrink-0 text-gray-400">' + sz + ' MB</span>' +
                    '<button type="button" onclick="removeExtra(' + i + ')" class="ml-3 shrink-0 text-red-500 hover:text-red-700">✕</button>';
                extraList.appendChild(div);
            });
        }

        window.removeExtra = function (index) {
            const dt = new DataTransfer();
            Array.from(selected.files).forEach((f, i) => { if (i !== index) dt.items.add(f); });
            selected.items.clear();
            Array.from(dt.files).forEach(f => selected.items.add(f));
            extraInput.files = selected.files;
            renderExtraList();
        };
    }

    // ── Accept form: prevent double-submit ────────────────────────────────
    const acceptForm = document.getElementById('acceptForm');
    const acceptBtn  = document.getElementById('acceptBtn');
    if (acceptForm && acceptBtn) {
        acceptForm.addEventListener('submit', function (event) {
            if (acceptForm.dataset.confirmed !== 'true') {
                event.preventDefault();
                return;
            }
            acceptBtn.disabled = true;
            acceptBtn.innerHTML =
                '<svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">' +
                '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>' +
                '<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>' +
                '</svg><span class="ml-2">Accepting\u2026</span>';
        });
    }

    // ── Process form / confirmation modal ─────────────────────────────────
    const actionInput      = document.getElementById('actionInput');
    const remarksEl        = document.getElementById('remarks');
    const remarksHint      = document.getElementById('remarksRequiredHint');
    const remarksHelp      = document.getElementById('remarksHelp');
    const processForm      = document.getElementById('processForm');
    const confirmModal     = document.getElementById('confirmModal');
    const confirmBackdrop  = document.getElementById('confirmModalBackdrop');
    const confirmPanel     = document.getElementById('confirmModalPanel');
    const confirmBody      = document.getElementById('confirmModalBody');
    const confirmOkBtn     = document.getElementById('confirmOkBtn');
    const confirmCancelBtn = document.getElementById('confirmCancelBtn');

    if (!processForm) return;

    const actionLabels = {
        'noted': 'Mark this document as Noted? It will move to Committee Noted Documents.',
        'return_to_admin': 'Return this document to Admin? A reason is required.',
        'endorse': 'Proceed to Endorsement? This will mark the document as Referred. Remarks are required and this action cannot be undone.',
        'proceed_to_communications': 'Proceed to Communications? This will open the Communications workflow for this document and remove it from your Committee Inbox.',
        'proceed_to_cases': 'Proceed to Cases? This will docket the document and move it to the Committee Cases page, where you enter the case details. It is removed from your Committee Inbox.',
        'return_to_origin': 'Return this document to <?= htmlspecialchars($returnOriginLabel ?? 'its original office', ENT_QUOTES, 'UTF-8') ?>? A reason is required.',
    };

    // Actions that require remarks (enforced again server-side).
    const remarksRequiredActions = ['return_to_admin', 'endorse', 'return_to_origin'];

    let pendingAction = null;

    document.querySelectorAll('.action-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            pendingAction = this.dataset.action;

            // Client-side guard: these actions require remarks
            const requiresRemarks = remarksRequiredActions.indexOf(pendingAction) !== -1;
            if (requiresRemarks && remarksEl && remarksEl.value.trim() === '') {
                remarksEl.classList.add('border-red-400');
                if (remarksHelp) remarksHelp.classList.remove('hidden');
                if (remarksHint) remarksHint.classList.remove('hidden');
                remarksEl.focus();
                return;
            }

            confirmBody.textContent = actionLabels[pendingAction] || 'Proceed with this action?';
            openModal();
        });
    });

    if (remarksEl) {
        remarksEl.addEventListener('input', function () {
            this.classList.remove('border-red-400');
        });
    }

    let isSubmitting = false;
    if (confirmOkBtn) {
        confirmOkBtn.addEventListener('click', function () {
            if (!pendingAction || isSubmitting) return;

            if (pendingAction === 'return_to_admin' && remarksEl && remarksEl.value.trim() === '') {
                closeModal();
                remarksEl.classList.add('border-red-400');
                if (remarksHint) remarksHint.classList.remove('hidden');
                remarksEl.focus();
                return;
            }

            if (pendingAction === 'endorse' && remarksEl && remarksEl.value.trim() === '') {
                closeModal();
                remarksEl.classList.add('border-red-400');
                if (remarksHint) remarksHint.classList.remove('hidden');
                remarksEl.focus();
                return;
            }

            if (pendingAction === 'return_to_origin' && remarksEl && remarksEl.value.trim() === '') {
                closeModal();
                remarksEl.classList.add('border-red-400');
                if (remarksHint) remarksHint.classList.remove('hidden');
                remarksEl.focus();
                return;
            }

            isSubmitting = true;
            confirmOkBtn.disabled = true;
            confirmOkBtn.innerHTML =
                '<svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">' +
                '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>' +
                '<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>' +
                '</svg><span class="ml-2">Processing\u2026</span>';

            if (actionInput) actionInput.value = pendingAction;
            closeModal();
            processForm.submit();
        });
    }

    if (confirmCancelBtn) {
        confirmCancelBtn.addEventListener('click', closeModal);
    }

    // Backdrop click closes only when not yet submitting
    if (confirmBackdrop) {
        confirmBackdrop.addEventListener('click', function () {
            if (!isSubmitting) closeModal();
        });
    }

    // Escape key closes only when not yet submitting
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !confirmModal.classList.contains('hidden') && !isSubmitting) {
            closeModal();
        }
    });

    function openModal() {
        confirmModal.classList.remove('hidden');
        confirmModal.classList.add('flex');
        document.body.style.overflow = 'hidden';   // prevent background scroll
        requestAnimationFrame(function () {
            confirmBackdrop.style.opacity = '1';
            confirmPanel.style.opacity    = '1';
            confirmPanel.style.transform  = 'scale(1)';
            if (confirmCancelBtn) confirmCancelBtn.focus();
        });
    }

    function closeModal() {
        if (isSubmitting) return;
        confirmBackdrop.style.opacity = '0';
        confirmPanel.style.opacity    = '0';
        confirmPanel.style.transform  = 'scale(0.95)';
        setTimeout(function () {
            confirmModal.classList.add('hidden');
            confirmModal.classList.remove('flex');
            document.body.style.overflow = '';     // restore scroll
        }, 200);
    }

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        return String(text).replace(/[&<>"']/g, function (m) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[m];
        });
    }
});
</script>



<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
