<?php
/**
 * Committee — Share to Committee Report (dedicated page)
 *
 * Variables supplied by CommitteeHearingController::shareToReportShow():
 *   $selectedDocuments    array    Hearing documents and finalized case outcomes
 *                                  [{document_id, tracking_number, subject_matter,
 *                                    document_type_name, document_type_badge_color,
 *                                    status, status_badge_color,
 *                                    hearing_id, hearing_outcome, outcome_date,
 *                                    case_id, case_owner_id, is_case_outcome}]
 *   $validatedIds         array    int[] of document_id values (canonical)
 *   $documentCommittees   array    [ document_id => [ ['id'=>.., 'name'=>..], ... ] ]
 *                                  Per-document assignment from agenda_committees or
 *                                  document_committees, depending on source.
 *   $availableCommittees  array    [{id, name}] active committees
 *   $defaultCommIds       int[]    Committee IDs pre-selected on first page load
 *   $existingReports      array    [{id, report_number, report_type, created_at,
 *                                    committee_ids, committee_names, document_count}] eligible reports
 *   $oldMode              string   Repopulate: 'existing' | 'new'
 *   $oldExistingId        int      Repopulate: existing_report_id
 *   $oldReportNum         string   Repopulate: report_number
 *   $oldSummary           string   Repopulate: summary_of_findings
 *   $oldCommIds           int[]    Repopulate: committee_ids (or $defaultCommIds on first load)
 *   $oldExistingCommIds  int[]    Repopulate: selected existing-report committees
 *   $success              string|null
 *   $error                string|null
 *   $errors               array
 */

$selectedDocuments   = $selectedDocuments   ?? [];
$validatedIds        = $validatedIds        ?? [];
$documentCommittees  = $documentCommittees  ?? [];
$availableCommittees = $availableCommittees ?? [];
$defaultCommIds      = $defaultCommIds      ?? [];
$existingReports     = $existingReports     ?? [];
$oldMode             = $oldMode             ?? 'existing';
$oldExistingId       = $oldExistingId       ?? 0;
$oldReportNum        = $oldReportNum        ?? '';
$oldSummary          = $oldSummary          ?? '';
$oldCommIds          = $oldCommIds          ?? [];
$oldExistingCommIds  = $oldExistingCommIds  ?? [];
$reportYear          = $reportYear          ?? (int) date('Y');
$lastUsedReportNumber = $lastUsedReportNumber ?? '';

$oldReportSequence = $oldReportNum;
$reportNumberPattern = '/^CR-([A-Za-z0-9]{1,10})-' . preg_quote((string) $reportYear, '/') . '$/i';
if (preg_match($reportNumberPattern, $oldReportNum, $matches)) {
    $oldReportSequence = $matches[1];
}

// Identify documents that have no committee assigned through their workflow source.
$docsWithoutCommittee = [];
foreach ($selectedDocuments as $doc) {
    $docId = (int) $doc['document_id'];
    if (empty($documentCommittees[$docId])) {
        $docsWithoutCommittee[] = $doc;
    }
}

$docCount    = count($selectedDocuments);
$isExisting  = ($oldMode !== 'new');

$trackingNumbers = [];
foreach ($selectedDocuments as $doc) {
    $trackingNumber = trim((string) ($doc['tracking_number'] ?? ''));
    if ($trackingNumber !== '' && !in_array($trackingNumber, $trackingNumbers, true)) {
        $trackingNumbers[] = $trackingNumber;
    }
}

// Build the query-string to pass document IDs back to the GET page on nav
$docIdsQs = http_build_query(['document_ids' => $validatedIds]);

$headerTitle = $headerTitle ?? 'Reports';
ob_start();
?>

<div class="space-y-6">

    <!-- ── Page header ───────────────────────────────────────────────────── -->
    <section class="overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative px-6 py-7 sm:px-8">
            <div class="relative z-10">
                <p class="text-sm font-medium text-blue-100">COMMITTEE / HEARINGS / SHARE TO REPORT</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    Share to Committee Report
                </h1>
                <p class="mt-1 break-words font-mono text-sm text-blue-100">
                    <?= !empty($trackingNumbers)
                        ? htmlspecialchars(implode(' · ', array_slice($trackingNumbers, 0, 3)))
                        : 'No tracking number available' ?>
                    &nbsp;·&nbsp;
                    <?= (int) $docCount ?> document<?= $docCount !== 1 ? 's' : '' ?> selected
                </p>
            </div>
            <div class="pointer-events-none absolute -right-10 -top-20 h-56 w-56 rounded-full bg-white/10"></div>
        </div>
    </section>

    <!-- ── Breadcrumb ─────────────────────────────────────────────────────── -->
    <nav class="flex items-center gap-2 text-sm text-gray-500" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/committee/hearing"
           class="hover:text-primary transition">Committee Hearing</a>
        <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
          <a href="<?= BASE_URL ?>/committee/hearing?tab=all"
              class="hover:text-primary transition">All Hearings</a>
        <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
        <span class="font-medium text-gray-700">Share to Committee Report</span>
    </nav>

    <!-- ── Main layout ───────────────────────────────────────────────────── -->
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

        <!-- ── Left column: selected documents summary ───────────────────── -->
        <div class="xl:col-span-1 space-y-4">

            <!-- Document count badge -->
            <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">
                            Selected Documents
                        </p>
                        <p class="text-lg font-bold text-emerald-800">
                            <?= $docCount ?> document<?= $docCount !== 1 ? 's' : '' ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Document list -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                    Documents to Share
                </h2>

                <ul class="divide-y divide-gray-100 max-h-96 overflow-y-auto -mx-1" role="list">
                    <?php foreach ($selectedDocuments as $doc): ?>
                        <?php
                        $outcomeDate = !empty($doc['outcome_date'])
                            ? date('M j, Y', strtotime($doc['outcome_date']))
                            : null;
                        ?>
                        <li class="flex flex-col gap-1 px-1 py-3" role="listitem">

                            <!-- Tracking number + type badge -->
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="break-words font-sans text-sm font-bold text-gray-900">
                                    <?= htmlspecialchars($doc['tracking_number'] ?? '—') ?>
                                </span>
                                <?php if (!empty($doc['is_case_outcome'])): ?>
                                    <span class="inline-flex max-w-full items-center rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold leading-4 text-indigo-800">
                                        Case Outcome
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($doc['document_type_name'])): ?>
                                    <?php $documentTypeBadgeColor = $doc['document_type_badge_color'] ?? '#2563EB'; ?>
                                    <span class="inline-flex max-w-full items-center rounded-full px-2.5 py-1 text-xs font-semibold leading-4"
                                          style="background-color: <?= htmlspecialchars($documentTypeBadgeColor) ?>1a;
                                                 color: <?= htmlspecialchars($documentTypeBadgeColor) ?>;">
                                        <?= htmlspecialchars($doc['document_type_name']) ?>
                                    </span>
                                <?php endif; ?>
                                <!-- Current document status -->
                                <?php $statusBadgeColor = $doc['status_badge_color'] ?? '#6B7280'; ?>
                                <span class="inline-flex max-w-full items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold leading-4"
                                      style="background-color: <?= htmlspecialchars($statusBadgeColor) ?>1a;
                                             color: <?= htmlspecialchars($statusBadgeColor) ?>;">
                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full"
                                          style="background-color: <?= htmlspecialchars($statusBadgeColor) ?>;"></span>
                                    <?= htmlspecialchars($doc['status'] ?? 'Status unavailable') ?>
                                </span>
                            </div>

                            <!-- Subject matter -->
                            <p class="text-xs text-gray-700 line-clamp-2 leading-relaxed">
                                <?= htmlspecialchars($doc['subject_matter'] ?? '—') ?>
                            </p>

                            <!-- Outcome date -->
                            <?php if ($outcomeDate): ?>
                                <p class="text-xs text-gray-400">
                                    <?= !empty($doc['hearing_outcome']) ? htmlspecialchars(ucfirst(strtolower($doc['hearing_outcome']))) : 'Hearing pending' ?>
                                    <?= !empty($doc['is_case_outcome']) ? '· Finalized' : '' ?>
                                    · <?= htmlspecialchars($outcomeDate) ?>
                                </p>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Info notice -->
            <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                <div class="flex gap-2">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="text-xs text-amber-800 leading-relaxed">
                        Each document keeps its current status. You can group hearing documents and your
                        Finalized case outcomes in one shared Committee Report and return them to Plenary individually.
                    </p>
                </div>
            </div>

        </div><!-- /left column -->

        <!-- ── Right column: share form ──────────────────────────────────── -->
        <div class="xl:col-span-2">

            <form method="POST"
                  action="<?= BASE_URL ?>/committee/hearing/share-to-report"
                  id="shareToReportForm"
                enctype="multipart/form-data"
                  novalidate>

                <!-- Pass all document IDs as hidden fields -->
                <?php foreach ($validatedIds as $docId): ?>
                    <input type="hidden" name="document_ids[]" value="<?= (int) $docId ?>">
                <?php endforeach; ?>

                <div class="rounded-2xl border border-gray-200 bg-white p-6 space-y-6">

                    <div>
                        <h2 class="text-base font-semibold text-gray-900">
                            Share to Committee Report
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Add the selected documents to an existing report, or create a new one.
                            Fields marked <span class="text-red-500" aria-hidden="true">*</span> are required.
                        </p>
                    </div>

                    <!-- ── Mode toggle ──────────────────────────────────────── -->
                    <fieldset>
                        <legend class="block text-sm font-semibold text-gray-700 mb-3">
                            Share to which Committee Report?
                        </legend>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">

                            <!-- Existing report option -->
                            <label id="modeExistingLabel"
                                   class="flex cursor-pointer items-start gap-3 rounded-xl border-2 p-4
                                          transition hover:border-primary
                                          <?= $isExisting ? 'border-primary bg-blue-50 ring-2 ring-primary/25' : 'border-gray-200 bg-white' ?>">
                                <input type="radio" name="share_mode" value="existing"
                                       id="modeExisting"
                                       class="mt-0.5 h-4 w-4 text-primary focus:ring-primary"
                                       <?= $isExisting ? 'checked' : '' ?>>
                                <div>
                                    <p class="text-sm font-semibold text-gray-800">Existing Report</p>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        Add documents to a report that already exists.
                                    </p>
                                </div>
                            </label>

                            <!-- New report option -->
                            <label id="modeNewLabel"
                                   class="flex cursor-pointer items-start gap-3 rounded-xl border-2 p-4
                                          transition hover:border-primary
                                          <?= !$isExisting ? 'border-primary bg-blue-50 ring-2 ring-primary/25' : 'border-gray-200 bg-white' ?>">
                                <input type="radio" name="share_mode" value="new"
                                       id="modeNew"
                                       class="mt-0.5 h-4 w-4 text-primary focus:ring-primary"
                                       <?= !$isExisting ? 'checked' : '' ?>>
                                <div>
                                    <p class="text-sm font-semibold text-gray-800">New Report</p>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        Create a brand-new Committee Report.
                                    </p>
                                </div>
                            </label>

                        </div>
                    </fieldset>

                    <!-- ── Existing report panel ────────────────────────────── -->
                    <div id="existingReportPanel" class="<?= $isExisting ? '' : 'hidden' ?> space-y-2">
                        <label for="existing_report_id" class="block text-sm font-semibold text-gray-700">
                            Select Committee Report
                            <span class="text-red-500" aria-hidden="true">*</span>
                        </label>

                        <?php if (empty($existingReports)): ?>
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-700">
                                No existing Committee Reports are available yet.
                                Use the <strong>New Report</strong> option instead.
                            </div>
                        <?php else: ?>
                            <select name="existing_report_id" id="existing_report_id"
                                    data-document-committee-ids="<?= htmlspecialchars(json_encode(array_map('intval', $defaultCommIds)), ENT_QUOTES, 'UTF-8') ?>"
                                    class="block w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm
                                           focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                                    aria-required="true">
                                <option value="">— Choose a report —</option>
                                <?php foreach ($existingReports as $rpt): ?>
                                    <?php
                                    $isSelected  = ((int) $rpt['id'] === $oldExistingId);
                                    $typeLabel   = $rpt['report_type'] === 'JOINT_COMMITTEE_REPORT' ? 'Joint CR' : 'CR';
                                    $docCount    = (int) $rpt['document_count'];
                                    $docLabel    = $docCount > 0
                                        ? ' (' . $docCount . ' doc' . ($docCount !== 1 ? 's' : '') . ')'
                                        : '';
                                    ?>
                                    <option value="<?= (int) $rpt['id'] ?>"
                                            data-committee-ids="<?= htmlspecialchars(json_encode($rpt['committee_ids'] ?? []), ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $isSelected ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($typeLabel . ' #' . $rpt['report_number'] . $docLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div id="existingCommitteeHiddenFields">
                                <?php
                                $initialExistingCommitteeIds = array_values(array_unique(array_merge(
                                    array_map('intval', $oldExistingCommIds),
                                    array_map('intval', $defaultCommIds)
                                )));
                                foreach ($initialExistingCommitteeIds as $committeeId):
                                ?>
                                    <input type="hidden" name="existing_committee_ids[]" value="<?= (int) $committeeId ?>">
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- ── New report panel ─────────────────────────────────── -->
                    <div id="newReportPanel" class="<?= !$isExisting ? '' : 'hidden' ?> space-y-5">

                        <!-- Committee Referral -->
                        <div>
                            <p class="block text-sm font-semibold text-gray-700 mb-1">
                                Committee Referral
                                <span class="text-red-500" aria-hidden="true">*</span>
                            </p>
                            <p class="text-xs text-gray-400 mb-2">
                                All active committees are listed. Committees assigned to the selected documents
                                or agenda are pre-selected. Select at least one. Multiple committees produce a
                                <strong>Joint Committee Report</strong>.
                            </p>

                            <?php if (!empty($docsWithoutCommittee)): ?>
                                <!-- Warning: one or more documents have no committee on their agenda -->
                                <div class="mb-3 rounded-xl border border-amber-200 bg-amber-50 p-3 space-y-1"
                                     role="alert">
                                    <p class="text-xs font-semibold text-amber-800">
                                        The following document(s) have no committee assignment.
                                        They will not contribute committees to this report:
                                    </p>
                                    <ul class="list-disc pl-4 space-y-0.5">
                                        <?php foreach ($docsWithoutCommittee as $missingDoc): ?>
                                            <li class="text-xs text-amber-700">
                                                <span class="break-words font-sans font-semibold text-gray-900">
                                                    <?= htmlspecialchars($missingDoc['tracking_number'] ?? '—') ?>
                                                </span>
                                                <?php if (!empty($missingDoc['subject_matter'])): ?>
                                                    — <?= htmlspecialchars(mb_strimwidth($missingDoc['subject_matter'], 0, 80, '…')) ?>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <?php if (empty($availableCommittees)): ?>
                                <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-700">
                                    No committees are available. Contact an administrator to review committee setup.
                                </p>
                            <?php else: ?>
                                <div class="rounded-xl border border-gray-200 p-3 space-y-1.5 max-h-48 overflow-y-auto">
                                    <?php foreach ($availableCommittees as $comm): ?>
                                        <?php $isChecked = in_array((int) $comm['id'], $oldCommIds, true); ?>
                                        <label class="flex cursor-pointer flex-wrap items-start gap-2 rounded-lg px-2 py-1.5
                                                      hover:bg-gray-50 transition text-sm text-gray-700">
                                            <input type="checkbox"
                                                   name="committee_ids[]"
                                                   value="<?= (int) $comm['id'] ?>"
                                                   class="share-committee-cb mt-0.5 h-4 w-4 shrink-0 rounded border-gray-300
                                                          text-emerald-600 focus:ring-emerald-500"
                                                   <?= $isChecked ? 'checked' : '' ?>>
                                            <span class="min-w-0 whitespace-normal break-words">
                                                <?= htmlspecialchars($comm['name']) ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <!-- Live report-type indicator -->
                                <p id="reportTypeIndicator"
                                   class="mt-2 text-xs font-semibold text-emerald-700 hidden"
                                   aria-live="polite"></p>
                            <?php endif; ?>
                        </div>

                        <!-- Report Number -->
                        <div>
                            <label for="report_number" class="block text-sm font-semibold text-gray-700 mb-1">
                                Report Number
                                <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <div class="mt-1 flex items-center gap-2 font-sans text-sm">
                                <span class="shrink-0 text-gray-600">CR -</span>
                                <input type="text"
                                       name="report_number"
                                       id="report_number"
                                       value="<?= htmlspecialchars($oldReportSequence) ?>"
                                       class="min-w-0 flex-1 rounded-xl border border-gray-200 px-3 py-2 font-sans text-sm
                                              focus:border-primary focus:outline-none focus:ring-2
                                              focus:ring-primary/20"
                                       placeholder="e.g. 1a"
                                       maxlength="10"
                                       inputmode="text"
                                       pattern="[A-Za-z0-9]{1,10}"
                                       autocomplete="off"
                                       required
                                       aria-describedby="reportNumberError"
                                       data-validation-url="<?= htmlspecialchars(BASE_URL . '/committee/hearing/report-number-validation') ?>">
                                <span class="shrink-0 text-gray-600">- <?= htmlspecialchars((string) $reportYear) ?></span>
                            </div>
                            <p id="reportNumberError" class="mt-0.5 text-xs font-medium text-gray-500" aria-live="polite"></p>
                            <p id="reportNumberLastUsed" class="mt-0.5 text-xs text-gray-500" aria-live="polite">
                                Last used report number:
                                <span class="font-semibold text-gray-700"><?= $lastUsedReportNumber !== '' ? htmlspecialchars($lastUsedReportNumber) : 'None yet' ?></span>
                            </p>
                        </div>

                        <!-- Summary of Findings -->
                        <div>
                            <label for="summary_of_findings" class="block text-sm font-semibold text-gray-700 mb-1">
                                Summary of Findings
                                <span class="text-red-500" aria-hidden="true">*</span>
                            </label>
                            <textarea name="summary_of_findings"
                                      id="summary_of_findings"
                                      rows="6"
                                      class="block w-full rounded-xl border border-gray-200 px-3 py-2 text-sm
                                             text-gray-800 focus:border-emerald-500 focus:outline-none focus:ring-2
                                             focus:ring-emerald-500/20"
                                      placeholder="Summarize the committee's findings and recommendations…"
                                      maxlength="10000"><?= htmlspecialchars($oldSummary) ?></textarea>
                            <p class="mt-1 text-xs text-gray-400 text-right">
                                <span id="summaryCharCount"><?= mb_strlen($oldSummary) ?></span> / 10,000
                            </p>
                        </div>

                    </div><!-- /newReportPanel -->

                    <!-- ── Shared report attachments ───────────────────────── -->
                    <div class="space-y-2">
                        <label class="block text-sm font-semibold text-gray-700">
                            Committee Report Attachments
                            <span class="font-normal text-gray-400">(optional)</span>
                        </label>
                        <div id="sharedReportDropZone"
                             class="flex h-32 w-full cursor-pointer flex-col items-center justify-center rounded-xl border-2
                                    border-dashed border-gray-300 bg-gray-50 px-4 text-center transition hover:bg-gray-100"
                             role="button" tabindex="0" aria-label="Choose or drop report attachments">
                            <svg class="mb-2 h-8 w-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                      d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                            </svg>
                            <p class="mb-1 text-sm text-gray-600">
                                <span class="font-semibold">Click to upload</span> or drag and drop
                                <button type="button" id="sharedReportBrowseBtn" class="text-emerald-700 underline hover:text-emerald-900">
                                    Browse files
                                </button>
                            </p>
                            <p class="text-xs text-gray-500">
                                PDF, Word, Excel, images (MAX. 25 MB each)
                            </p>
                            <input type="file" name="attachments[]" id="sharedReportFileInput" multiple
                                   accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.webp" class="sr-only">
                        </div>
                        <div id="sharedReportFileErrors" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700" role="alert"></div>
                        <ul id="sharedReportFileList" class="space-y-2" aria-live="polite"></ul>
                        <p class="text-xs text-gray-400">
                            Uploaded files are stored as Committee Report attachments, separately from the selected documents.
                        </p>
                    </div>

                    <!-- ── Form actions ─────────────────────────────────────── -->
                    <div class="flex justify-end gap-3 border-t border-gray-100 pt-5">
                        <button type="submit"
                                id="submitShareBtn"
                                class="inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-2.5
                                       text-sm font-semibold text-white shadow-sm hover:bg-primary-dark transition
                                       focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2
                                       disabled:cursor-not-allowed disabled:opacity-50">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/>
                            </svg>
                            Share to Report
                        </button>

                    </div>
                </div><!-- /card -->

            </form>
        </div><!-- /right column -->

    </div><!-- /grid -->
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    /* ── DOM refs ─────────────────────────────────────────────────────────── */
    const modeExisting      = document.getElementById('modeExisting');
    const modeNew           = document.getElementById('modeNew');
    const modeExistingLabel = document.getElementById('modeExistingLabel');
    const modeNewLabel      = document.getElementById('modeNewLabel');
    const existingPanel     = document.getElementById('existingReportPanel');
    const newPanel          = document.getElementById('newReportPanel');
    const existingReportSelect = document.getElementById('existing_report_id');
    const existingCommitteeHiddenFields = document.getElementById('existingCommitteeHiddenFields');
    const typeIndicator     = document.getElementById('reportTypeIndicator');
    const summaryTextarea   = document.getElementById('summary_of_findings');
    const summaryCounter    = document.getElementById('summaryCharCount');
    const dropZone          = document.getElementById('sharedReportDropZone');
    const fileInput         = document.getElementById('sharedReportFileInput');
    const browseButton      = document.getElementById('sharedReportBrowseBtn');
    const fileList          = document.getElementById('sharedReportFileList');
    const fileErrors        = document.getElementById('sharedReportFileErrors');
    const submitBtn         = document.getElementById('submitShareBtn');
    const form              = document.getElementById('shareToReportForm');
    const reportNumberInput = document.getElementById('report_number');
    const reportNumberError = document.getElementById('reportNumberError');
    let reportNumberStatus = '';
    let reportNumberTimer = null;
    let reportNumberRequest = 0;

    /* ── Mode toggle ─────────────────────────────────────────────────────── */
    function syncMode() {
        const isExisting = modeExisting && modeExisting.checked;

        if (existingPanel) {
            existingPanel.classList.toggle('hidden', !isExisting);
        }
        if (newPanel) {
            newPanel.classList.toggle('hidden', isExisting);
        }

        // Style the option cards
        if (modeExistingLabel) {
            modeExistingLabel.classList.toggle('border-primary', isExisting);
            modeExistingLabel.classList.toggle('bg-blue-50',      isExisting);
            modeExistingLabel.classList.toggle('ring-2',          isExisting);
            modeExistingLabel.classList.toggle('ring-primary/25',  isExisting);
            modeExistingLabel.classList.toggle('border-gray-200',    !isExisting);
            modeExistingLabel.classList.toggle('bg-white',           !isExisting);
        }
        if (modeNewLabel) {
            modeNewLabel.classList.toggle('border-primary', !isExisting);
            modeNewLabel.classList.toggle('bg-blue-50',      !isExisting);
            modeNewLabel.classList.toggle('ring-2',          !isExisting);
            modeNewLabel.classList.toggle('ring-primary/25',  !isExisting);
            modeNewLabel.classList.toggle('border-gray-200',    isExisting);
            modeNewLabel.classList.toggle('bg-white',           isExisting);
        }
    }

    if (modeExisting) modeExisting.addEventListener('change', syncMode);
    if (modeNew)      modeNew.addEventListener('change', syncMode);
    syncMode(); // apply initial state

    if (existingReportSelect) {
        function syncExistingCommitteeIds() {
            if (!existingCommitteeHiddenFields) return;

            const selectedOption = this.options[this.selectedIndex];
            let committeeIds = [];
            const documentCommitteeIds = JSON.parse(this.dataset.documentCommitteeIds || '[]').map(Number);
            if (selectedOption && selectedOption.value) {
                try {
                    committeeIds = JSON.parse(selectedOption.getAttribute('data-committee-ids') || '[]')
                        .map(Number);
                } catch (error) {
                    console.error('Unable to load committees for the selected report.', error);
                }
            }
            committeeIds = Array.from(new Set(committeeIds.concat(documentCommitteeIds)));
            existingCommitteeHiddenFields.replaceChildren();
            committeeIds.forEach(function (committeeId) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'existing_committee_ids[]';
                input.value = String(committeeId);
                existingCommitteeHiddenFields.appendChild(input);
            });
        }

        existingReportSelect.addEventListener('change', syncExistingCommitteeIds);
        existingReportSelect.dispatchEvent(new Event('change'));
    }

    /* ── Committee checkboxes → live report-type indicator ───────────────── */
    function updateReportTypeIndicator() {
        if (!typeIndicator) return;
        const checked = document.querySelectorAll('.share-committee-cb:checked').length;
        if (checked === 0) {
            typeIndicator.textContent = '';
            typeIndicator.classList.add('hidden');
        } else if (checked === 1) {
            typeIndicator.textContent = '→ Committee Report';
            typeIndicator.classList.remove('hidden');
        } else {
            typeIndicator.textContent = '→ Joint Committee Report (' + checked + ' committees)';
            typeIndicator.classList.remove('hidden');
        }
    }

    document.querySelectorAll('.share-committee-cb').forEach(function (cb) {
        cb.addEventListener('change', updateReportTypeIndicator);
    });
    updateReportTypeIndicator(); // apply initial state (repopulated checkboxes)

    /* ── Summary character counter ───────────────────────────────────────── */
    if (summaryTextarea && summaryCounter) {
        summaryTextarea.addEventListener('input', function () {
            summaryCounter.textContent = this.value.length;
        });
    }

    function showReportNumberMessage(message, type) {
        if (!reportNumberError) return;
        reportNumberError.textContent = message;
        reportNumberError.classList.remove('text-gray-500', 'text-blue-700', 'text-green-700', 'text-red-600');
        reportNumberError.classList.add({
            checking: 'text-blue-700',
            available: 'text-green-700',
            invalid: 'text-red-600',
            error: 'text-red-600',
            empty: 'text-gray-500',
        }[type]);
    }

    function validateReportNumber() {
        if (!reportNumberInput) return;

        const sequence = reportNumberInput.value.trim();
        window.clearTimeout(reportNumberTimer);
        const requestId = ++reportNumberRequest;
        reportNumberInput.setCustomValidity('');

        if (sequence === '') {
            reportNumberStatus = 'empty';
            showReportNumberMessage('', 'empty');
            return;
        }

        if (!/^(?=.*\d)[A-Za-z0-9]{1,10}$/.test(sequence)
            || (/^\d+$/.test(sequence) && Number(sequence) < 1)) {
            const message = 'Use 1 to 10 letters and numbers, include at least one number, and enter a positive value if numeric-only.';
            reportNumberStatus = 'invalid';
            reportNumberInput.setCustomValidity(message);
            showReportNumberMessage(message, 'invalid');
            if (submitBtn) submitBtn.disabled = true;
            return;
        }

        reportNumberStatus = 'checking';
        reportNumberInput.setCustomValidity('Checking report number availability…');
        showReportNumberMessage('Checking report number availability…', 'checking');
        if (submitBtn) submitBtn.disabled = true;

        reportNumberTimer = window.setTimeout(async function () {
            const params = new URLSearchParams({ sequence: sequence });

            try {
                const response = await fetch(reportNumberInput.dataset.validationUrl + '?' + params.toString(), {
                    headers: { Accept: 'application/json' },
                });
                const result = await response.json();

                if (requestId !== reportNumberRequest) return;
                if (!response.ok) throw new Error(result.message || 'Report number validation failed.');

                reportNumberStatus = result.available ? 'available' : 'invalid';
                reportNumberInput.setCustomValidity(result.available ? '' : result.message);
                showReportNumberMessage(
                    result.message || (result.available ? 'Report number is available.' : 'Report number is already in use.'),
                    result.available ? 'available' : 'invalid'
                );
                if (submitBtn) submitBtn.disabled = !result.available;
            } catch {
                if (requestId !== reportNumberRequest) return;

                const message = 'Unable to verify report number availability. Please try again.';
                reportNumberStatus = 'error';
                reportNumberInput.setCustomValidity(message);
                showReportNumberMessage(message, 'error');
                if (submitBtn) submitBtn.disabled = false;
            }
        }, 250);
    }

    if (reportNumberInput) {
        reportNumberInput.addEventListener('input', validateReportNumber);
        if (reportNumberInput.value.trim()) validateReportNumber();
    }

    /* ── Drag-and-drop multi-file upload ────────────────────────────────── */
    const allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
    const maxFileSize = 25 * 1024 * 1024;
    const maxFiles = 10;
    const selectedFiles = [];

    function syncFileInput() {
        const transfer = new DataTransfer();
        selectedFiles.forEach(function (file) { transfer.items.add(file); });
        fileInput.files = transfer.files;
    }

    function renderFiles() {
        fileList.replaceChildren();
        selectedFiles.forEach(function (file, index) {
            const item = document.createElement('li');
            item.className = 'flex items-center justify-between gap-3 rounded-lg border border-gray-200 bg-white px-3 py-2';

            const filename = document.createElement('span');
            filename.className = 'min-w-0 truncate text-sm text-gray-700';
            filename.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'shrink-0 rounded px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50';
            removeButton.textContent = 'Remove';
            removeButton.setAttribute('aria-label', 'Remove ' + file.name);
            removeButton.addEventListener('click', function () {
                selectedFiles.splice(index, 1);
                syncFileInput();
                renderFiles();
            });

            item.append(filename, removeButton);
            fileList.appendChild(item);
        });
    }

    function addFiles(files) {
        const errors = [];
        Array.from(files).forEach(function (file) {
            const extension = file.name.split('.').pop().toLowerCase();
            if (!allowedExtensions.includes(extension)) {
                errors.push(file.name + ': unsupported file type.');
                return;
            }
            if (file.size > maxFileSize) {
                errors.push(file.name + ': exceeds the 25 MB file limit.');
                return;
            }
            const duplicate = selectedFiles.some(function (selected) {
                return selected.name === file.name && selected.size === file.size;
            });
            if (duplicate) return;
            if (selectedFiles.length >= maxFiles) {
                errors.push('Maximum ' + maxFiles + ' files allowed.');
                return;
            }
            selectedFiles.push(file);
        });

        fileErrors.replaceChildren();
        if (errors.length) {
            fileErrors.textContent = errors.join(' ');
            fileErrors.classList.remove('hidden');
        } else {
            fileErrors.classList.add('hidden');
        }
        syncFileInput();
        renderFiles();
    }

    if (dropZone && fileInput && fileList && fileErrors) {
        dropZone.addEventListener('click', function (event) {
            if (event.target.closest('button')) return;
            fileInput.click();
        });
        dropZone.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                fileInput.click();
            }
        });
        browseButton.addEventListener('click', function (event) {
            event.stopPropagation();
            fileInput.click();
        });
        fileInput.addEventListener('change', function () {
            addFiles(this.files);
        });
        ['dragover', 'dragenter'].forEach(function (eventName) {
            dropZone.addEventListener(eventName, function (event) {
                event.preventDefault();
                dropZone.classList.add('border-emerald-500', 'bg-emerald-50');
            });
        });
        ['dragleave', 'drop'].forEach(function (eventName) {
            dropZone.addEventListener(eventName, function () {
                dropZone.classList.remove('border-emerald-500', 'bg-emerald-50');
            });
        });
        dropZone.addEventListener('drop', function (event) {
            event.preventDefault();
            if (event.dataTransfer) addFiles(event.dataTransfer.files);
        });
    }

    /* ── Client-side validation before submit ────────────────────────────── */
    if (form) {
        form.addEventListener('submit', function (e) {
            const isExisting = modeExisting && modeExisting.checked;
            let valid = true;

            if (isExisting) {
                const select = document.getElementById('existing_report_id');
                if (select && !select.value) {
                    e.preventDefault();
                    select.focus();
                    select.classList.add('border-red-400', 'ring-2', 'ring-red-400/20');
                    valid = false;
                    // Show a small inline hint
                    let hint = document.getElementById('existingSelectHint');
                    if (!hint) {
                        hint = document.createElement('p');
                        hint.id        = 'existingSelectHint';
                        hint.className = 'mt-1 text-xs font-medium text-red-600';
                        hint.textContent = 'Please select a Committee Report.';
                        select.parentNode.appendChild(hint);
                    }
                }
            } else {
                // "New" mode — committee, report number, summary
                const checkedComms = document.querySelectorAll('.share-committee-cb:checked').length;
                const reportNum    = document.getElementById('report_number');
                const summary      = document.getElementById('summary_of_findings');
                const msgs         = [];

                if (checkedComms === 0) msgs.push('At least one committee must be selected.');
                if (reportNum && !reportNum.value.trim()) {
                    msgs.push('Report Number sequence is required.');
                    reportNumberStatus = 'empty';
                    reportNum.setCustomValidity('Report Number sequence is required.');
                    showReportNumberMessage('Report Number sequence is required.', 'invalid');
                } else if (reportNum && reportNumberStatus !== 'available') {
                    e.preventDefault();
                    if (reportNumberStatus === '' || reportNumberStatus === 'error') {
                        validateReportNumber();
                    }
                    valid = false;
                }
                if (summary && !summary.value.trim()) msgs.push('Summary of Findings is required.');

                if (msgs.length > 0) {
                    e.preventDefault();
                    valid = false;
                    // Show inline hints
                    msgs.forEach(function (msg) {
                        console.warn('[share-to-report] client validation:', msg);
                    });
                    if (checkedComms === 0) {
                        const commBox = document.querySelector('.share-committee-cb');
                        if (commBox) commBox.closest('.rounded-xl').classList.add('ring-2', 'ring-red-400/30');
                    }
                    if (reportNum && !reportNum.value.trim()) {
                        reportNum.classList.add('border-red-400');
                        reportNum.focus();
                    }
                    if (summary && !summary.value.trim()) {
                        summary.classList.add('border-red-400');
                    }
                }
            }

            if (valid && submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML =
                    '<svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24" aria-hidden="true">' +
                    '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>' +
                    '<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>' +
                    '</svg>' +
                    'Sharing…';
            }
        });
    }

    /* ── Clear validation highlights on user input ───────────────────────── */
    const existingSelect = document.getElementById('existing_report_id');
    if (existingSelect) {
        existingSelect.addEventListener('change', function () {
            this.classList.remove('border-red-400', 'ring-2', 'ring-red-400/20');
            const hint = document.getElementById('existingSelectHint');
            if (hint) hint.remove();
        });
    }

    const reportNumInput = document.getElementById('report_number');
    if (reportNumInput) {
        reportNumInput.addEventListener('input', function () {
            this.classList.remove('border-red-400');
        });
    }

    if (summaryTextarea) {
        summaryTextarea.addEventListener('input', function () {
            this.classList.remove('border-red-400');
        });
    }
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
