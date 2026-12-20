<?php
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
$workflowFormatBytes = static function (int $bytes): string {
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return number_format($bytes / 1024, 2) . ' KB';
    return $bytes . ' bytes';
};
$workflowRenderRemark = static function (string $text, string $source, ?string $author = null): void {
    echo '<p class="mt-2 whitespace-pre-wrap text-sm italic text-gray-700">&ldquo;'
        . htmlspecialchars($text, ENT_QUOTES, 'UTF-8')
        . '&rdquo;</p>';
    echo '<p class="mt-1 text-xs text-gray-500">From ' . htmlspecialchars($source, ENT_QUOTES, 'UTF-8');
    if ($author !== null && trim($author) !== '') {
        echo ' · By ' . htmlspecialchars($author, ENT_QUOTES, 'UTF-8');
    }
    echo '</p>';
};
$workflowIsAutomaticMfrHearingRemark = static function (string $text): bool {
    $normalized = strtolower(trim(preg_replace('/\s+/', ' ', $text) ?? ''));
    return str_contains($normalized, 'motion for reconsideration')
        && str_contains($normalized, 'automatically approved')
        && str_contains($normalized, 'no agenda')
        && str_contains($normalized, 'hearing required');
};
?>

            <?php if (!empty($plenaryDetails) || !empty($plenaryReadings)): ?>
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
                            <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($plenaryDetails['proposed_number'] ?? '—') ?></dd>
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
                <?php endif; ?>

                <?php if (!empty($plenaryReadings)): ?>
                    <div class="<?= !empty($plenaryDetails) ? 'mt-5 border-t border-gray-200 pt-4' : '' ?>">
                        <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-400">Reading Records</p>
                        <div class="space-y-2">
                            <?php foreach ($plenaryReadings as $reading): ?>
                                <?php $readingAction = $reading['action'] ?? ''; ?>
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
                                        <?php $workflowRenderRemark((string) $reading['remarks'], $reading['remark_source'] ?? 'Plenary Reading', $reading['remark_author'] ?? null); ?>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>
            <?php require __DIR__ . '/subject-matter-revisions.php'; ?>

            <?php if (!empty($committeeHearings) || !empty($committeeCase) || !empty($committeeCommunication) || !empty($committeeReports) || !empty($committeeEndorsements) || !empty($committeeCaseActions)): ?>
            <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">Committee Details</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Hearings, reports, cases, opinions, and communication records.</p>
                </div>

                <div class="space-y-4">
                    <?php if (!empty($committeeHearings)): ?>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Committee Hearings</p>
                            <div class="mt-3 space-y-3">
                                <?php foreach ($committeeHearings as $hearing): ?>
                                    <?php
                                    $hearingOutcome = strtoupper((string) ($hearing['outcome'] ?? ''));
                                    $hearingOutcomeLabel = [
                                        'COMPLETED_TERMINATED' => 'Completed/Terminated',
                                        'REFERRED_TO_COMMITTEE' => 'Referred to Committee',
                                        'REFERRED_TO_COMMITTEE_SECOND' => 'Referred to Committee',
                                        'ADOPTED_SUSPENDED_RULES' => 'Adopted under Suspended Rules',
                                    ][$hearingOutcome] ?? ucfirst(strtolower(str_replace('_', ' ', $hearingOutcome !== '' ? $hearingOutcome : 'Recorded')));
                                    ?>
                                    <div class="border-l-2 border-gray-300 pl-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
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
                                        <?php if (!empty($hearing['remarks']) && !$workflowIsAutomaticMfrHearingRemark((string) $hearing['remarks'])): ?>
                                            <?php $workflowRenderRemark((string) $hearing['remarks'], 'Committee · Hearing', $hearing['remark_author'] ?? null); ?>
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
                                    <div class="sm:col-span-2"><dt class="text-xs text-gray-500">Outcome Remarks</dt><dd><?php $workflowRenderRemark((string) $committeeCase['final_outcome_remarks'], 'Committee · Case Outcome', $committeeCase['outcome_remark_author'] ?? null); ?></dd></div>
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
                                        <?php if (!empty($endorsement['submission_remarks'])): ?><?php $workflowRenderRemark((string) $endorsement['submission_remarks'], 'Opinion Office · ' . ($endorsement['office_name'] ?? 'Opinion Office'), $endorsement['submission_remark_author'] ?? null); ?><?php endif; ?>
                                        <?php if (!empty($endorsement['remarks'])): ?><?php $workflowRenderRemark((string) $endorsement['remarks'], 'Committee · Endorsement'); ?><?php endif; ?>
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
                                                        $storedPath = preg_replace('#^(?:public/)+#i', '', ltrim((string) $file['stored_path'], '/\\')) ?? '';
                                                        $fileUrl = BASE_URL . '/public/' . $storedPath;
                                                        ?>
                                                        <div class="flex flex-col gap-2 rounded-lg border border-gray-200 bg-white p-3 sm:flex-row sm:items-center sm:justify-between">
                                                            <div class="min-w-0">
                                                                <p class="break-words text-sm font-medium text-gray-900"><?= htmlspecialchars($file['file_name']) ?></p>
                                                                <p class="mt-0.5 text-xs text-gray-500"><?= htmlspecialchars($workflowFormatBytes((int) $file['file_size'])) ?></p>
                                                            </div>
                                                            <div class="flex shrink-0 gap-2">
                                                                <a href="<?= htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-primary-hover">Preview</a>
                                                                <a href="<?= htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8') ?>" download class="inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50">Download</a>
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
                                        <?php if (!empty($action['notes'])): ?><?php $workflowRenderRemark((string) $action['notes'], 'Committee · Case Action', $action['notes_author'] ?? null); ?><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
            <?php endif; ?>
