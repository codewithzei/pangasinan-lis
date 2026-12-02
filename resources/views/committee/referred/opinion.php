<?php
/**
 * Committee — Submit Opinion for an Endorsement
 *
 * Variables supplied by CommitteeReferredController::opinionShow():
 *   $endorsement       array        The committee_cycle_endorsements row (with office + status join)
 *   $cycle             array        The committee_cycles row
 *   $document          array        The documents row (with status join)
 *   $office            array        opinion_offices row {id, name, abbreviation}
 *   $alreadySubmitted  bool         Whether a submission already exists for this endorsement
 *   $canIssueNextEndorsement bool    Whether the next endorsement can be issued
 *   $nextEndorsementExists bool     Whether the next numbered endorsement exists
 *   $submittedFiles    array        ['opinion' => [...], 'compliance' => [...]] previously submitted
 *   $submission        array|null   The saved submission, including its remarks
 *   $otherAttachments  array        Other files attached to the document
 *   $success           string|null
 *   $error             string|null
 *   $errors            array
 */

$endorsement      = $endorsement      ?? [];
$cycle            = $cycle            ?? [];
$document         = $document         ?? [];
$office           = $office           ?? [];
$alreadySubmitted = $alreadySubmitted ?? false;
$canIssueNextEndorsement = $canIssueNextEndorsement ?? false;
$nextEndorsementExists = $nextEndorsementExists ?? false;
$submittedFiles   = $submittedFiles   ?? ['opinion' => [], 'compliance' => []];
$submission       = $submission       ?? null;
$otherAttachments = $otherAttachments ?? [];
$issueHistory = $issueHistory ?? [];
$headerTitle = $headerTitle ?? 'Submit Opinion';

// Files selected on a failed submission — browsers cannot restore file inputs,
// so we surface the names so the user knows what to re-attach.
$oldData     = function_exists('old_get') ? old_get() : [];
$oldSelected = $oldData['selected_files'] ?? ['opinion' => [], 'compliance' => []];

$endorsementId     = (int) ($endorsement['id']                ?? 0);
$documentId        = (int) ($cycle['document_id']             ?? 0);
$endorsementNumber = (int) ($endorsement['endorsement_number'] ?? 1);
// Follow-up endorsements keep the same Opinion and Compliance requirements.
$isFollowUpReview  = $endorsementNumber > 1;
$nextEndorsementNumber = $endorsementNumber + 1;

// The opinion_statuses row is the source of truth for the workflow state.
$opinionStatusName = trim((string) ($endorsement['opinion_status_name'] ?? ''));

$officeName  = $office['name']         ?? ($endorsement['office_name'] ?? '—');
$officeAbbr  = $office['abbreviation'] ?? ($endorsement['office_abbr'] ?? '');
$officeLabel = $officeAbbr !== '' ? $officeAbbr : $officeName;

ob_start();
?>

<div class="space-y-6">

    <!-- Page header, consistent with Committee document detail pages -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-4 px-5 py-6 sm:flex-row sm:items-center sm:px-8 sm:py-7">
            <a href="<?= BASE_URL ?>/committee/referred?tab=for_opinion"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white
                      transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
               aria-label="Back to For Opinion">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100">Committee · Submit Opinion</p>
                <h1 class="mt-1 break-words text-xl font-bold tracking-tight text-white sm:text-2xl">
                    <?= htmlspecialchars($document['tracking_number'] ?? 'Document Details') ?>
                </h1>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <!-- Opinion office information is placed first -->
    <section class="rounded-2xl border border-violet-100 bg-violet-50 p-5 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-violet-500">Opinion Office</p>
                <h2 class="mt-1 break-words text-lg font-bold text-violet-900"><?= htmlspecialchars($officeName) ?></h2>
                <?php if ($officeAbbr !== ''): ?>
                    <p class="mt-1 text-xs text-violet-700">Abbreviation: <?= htmlspecialchars($officeAbbr) ?></p>
                <?php endif; ?>
            </div>
            <div class="flex flex-wrap gap-2">
                <span class="inline-flex rounded-full bg-white px-3 py-1 text-xs font-semibold text-violet-700 ring-1 ring-violet-200">
                    Endorsement #<?= $endorsementNumber ?>
                </span>
                <?php if ($opinionStatusName !== ''): ?>
                    <span class="inline-flex rounded-full bg-white px-3 py-1 text-xs font-semibold text-violet-700 ring-1 ring-violet-200">
                        <?= htmlspecialchars($opinionStatusName) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <?php if (trim((string) ($endorsement['remarks'] ?? '')) !== ''): ?>
            <div class="mt-4 border-t border-violet-200 pt-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-violet-500">Endorsement Remarks</p>
                <p class="mt-1 whitespace-pre-line text-sm italic leading-relaxed text-violet-900">&ldquo;<?= htmlspecialchars($endorsement['remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</p>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($alreadySubmitted): ?>
        <section class="grid grid-cols-1 gap-4">
            <div class="w-full rounded-2xl border border-amber-200 bg-amber-50 p-5">
                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-amber-900">Opinion already submitted</p>
                        <p class="mt-1 text-xs leading-5 text-amber-800">
                            <?php if ($opinionStatusName !== ''): ?>
                                Current status: <strong><?= htmlspecialchars($opinionStatusName) ?></strong>. 
                            <?php endif; ?>
                            A submission has already been recorded for this endorsement.
                            <?php if ($canIssueNextEndorsement): ?>
                                You may issue endorsement #<?= $nextEndorsementNumber ?> below.
                            <?php elseif ($nextEndorsementExists): ?>
                                Endorsement #<?= $nextEndorsementNumber ?> has already been issued and is awaiting an opinion.
                            <?php elseif (($submission['opinion_type'] ?? '') === 'FAVORABLE'): ?>
                                This office's opinion is Favorable; no further endorsement is needed.
                            <?php else: ?>
                                The next endorsement cannot be issued from this submission.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>

            <?php if ($canIssueNextEndorsement): ?>
                <div class="w-full rounded-2xl border border-indigo-200 bg-white p-5">
                    <div class="mb-3">
                        <p class="text-sm font-semibold text-gray-900">Issue Endorsement #<?= $nextEndorsementNumber ?></p>
                        <p class="mt-1 text-xs leading-5 text-gray-500">
                            The opinion was Unfavorable. Continue this office's review with endorsement #<?= $nextEndorsementNumber ?>.
                        </p>
                    </div>
                    <form method="POST" action="<?= BASE_URL ?>/committee/referred/second-endorse" id="secondEndorseForm">
                        <input type="hidden" name="endorsement_id" value="<?= $endorsementId ?>">
                        <label for="sec_remarks" class="block text-xs font-semibold text-gray-700 mb-1">
                            Remarks <span class="font-normal text-gray-400">(optional)</span>
                        </label>
                        <textarea name="remarks" id="sec_remarks" rows="2"
                                  class="block w-full rounded-xl border border-gray-200 px-3 py-2 text-sm
                                         focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                  placeholder="Optional remarks…"></textarea>
                        <button type="submit"
                                class="mt-3 w-full inline-flex items-center justify-center gap-2 rounded-xl
                                       bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white
                                       hover:bg-indigo-700 transition">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5-5 5M6 12h12"/>
                            </svg>
                            Issue Endorsement #<?= $nextEndorsementNumber ?>
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <div class="flex flex-col gap-6">

        <!-- Opinion Submission (full width) -->
        <div class="w-full">
            <?php if ($alreadySubmitted): ?>
                <?php
                $subOpinion    = $submittedFiles['opinion']    ?? [];
                $subCompliance = $submittedFiles['compliance'] ?? [];
                $outcomeName = strtoupper((string) ($submission['opinion_type'] ?? ''));
                $recordedTheme = match ($outcomeName) {
                    'FAVORABLE' => [
                        'container' => 'border-emerald-100 bg-emerald-50/60',
                        'icon' => 'bg-emerald-600 text-white',
                        'title' => 'text-emerald-900',
                        'caption' => 'text-emerald-700',
                    ],
                    'UNFAVORABLE' => [
                        'container' => 'border-red-100 bg-red-50/60',
                        'icon' => 'bg-red-600 text-white',
                        'title' => 'text-red-900',
                        'caption' => 'text-red-700',
                    ],
                    default => [
                        'container' => 'border-gray-200 bg-gray-50',
                        'icon' => 'bg-gray-600 text-white',
                        'title' => 'text-gray-900',
                        'caption' => 'text-gray-600',
                    ],
                };
                ?>
                <div class="rounded-2xl border border-gray-200 bg-white p-6">
                    <div class="border-b border-gray-100 pb-4">
                        <h2 class="text-lg font-semibold text-gray-900">Opinion Submission</h2>
                        <p class="mt-1 text-sm text-gray-500">Recorded opinion outcome, remarks, and submitted files.</p>
                    </div>
                    <div class="mt-5 rounded-xl border p-4 <?= $recordedTheme['container'] ?>">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl <?= $recordedTheme['icon'] ?>">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold <?= $recordedTheme['title'] ?>">Opinion already recorded</p>
                                    <p class="mt-0.5 text-xs <?= $recordedTheme['caption'] ?>">Submitted files remain available for preview.</p>
                                </div>
                            </div>
                            <?php if ($submission): ?>
                                <?php
                                $recordedOutcome = ucfirst(strtolower((string) $submission['opinion_type']));
                                $recordedOutcomeClass = match ($outcomeName) {
                                    'FAVORABLE' => 'bg-emerald-100 text-emerald-800 ring-emerald-200',
                                    'UNFAVORABLE' => 'bg-red-100 text-red-800 ring-red-200',
                                    default => 'bg-gray-100 text-gray-700 ring-gray-200',
                                };
                                ?>
                                <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset <?= $recordedOutcomeClass ?>">
                                        <?= htmlspecialchars($recordedOutcome) ?>
                                    </span>
                                    <?php if (!empty($submission['submitted_at'])): ?>
                                        <span class="text-xs text-gray-500"><?= htmlspecialchars(date('M j, Y g:i A', strtotime($submission['submitted_at']))) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (trim((string) ($submission['remarks'] ?? '')) !== ''): ?>
                        <div class="mt-4 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3">
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-blue-700">
                                Opinion Remarks
                            </h3>
                            <p class="mt-1 whitespace-pre-line text-sm italic text-blue-900">
                                &ldquo;<?= htmlspecialchars($submission['remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;
                            </p>
                        </div>
                    <?php endif; ?>

                    <!-- Submitted Opinion files -->
                    <div class="mt-5">
                        <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-400">
                            Opinion Documents (<?= count($subOpinion) ?>)
                        </h3>
                        <?php if (empty($subOpinion)): ?>
                            <p class="text-xs text-gray-400">No opinion files recorded.</p>
                        <?php else: ?>
                            <div class="grid gap-2">
                                <?php foreach ($subOpinion as $f): ?>
                                    <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-200
                                                bg-gray-50 px-3 py-2.5">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                </svg>
                                            </span>
                                            <div class="min-w-0">
                                                <p class="break-words text-sm font-medium text-gray-800" title="<?= htmlspecialchars($f['file_name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($f['file_name']) ?></p>
                                                <p class="mt-0.5 text-xs text-gray-500"><?= htmlspecialchars(number_format(((int) $f['file_size']) / 1024, 1)) ?> KB</p>
                                            </div>
                                        </div>
                                        <a href="<?= BASE_URL ?>/public/<?= htmlspecialchars(ltrim($f['stored_path'], '/')) ?>"
                                           data-attachment-preview
                                           data-preview-url="<?= BASE_URL ?>/public/<?= htmlspecialchars(ltrim($f['stored_path'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                                           data-preview-name="<?= htmlspecialchars($f['file_name'], ENT_QUOTES, 'UTF-8') ?>"
                                           target="_blank"
                                           class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-1.5
                                                  text-xs font-medium text-gray-600 hover:bg-gray-50 transition">
                                            Preview
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Submitted Compliance files -->
                    <div class="mt-5">
                        <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-400">
                            Compliance Documents (<?= count($subCompliance) ?>)
                        </h3>
                        <?php if (empty($subCompliance)): ?>
                            <p class="text-xs text-gray-400">No compliance files recorded.</p>
                        <?php else: ?>
                            <div class="grid gap-2">
                                <?php foreach ($subCompliance as $f): ?>
                                    <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-200
                                                bg-gray-50 px-3 py-2.5">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                </svg>
                                            </span>
                                            <div class="min-w-0">
                                                <p class="break-words text-sm font-medium text-gray-800" title="<?= htmlspecialchars($f['file_name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($f['file_name']) ?></p>
                                                <p class="mt-0.5 text-xs text-gray-500"><?= htmlspecialchars(number_format(((int) $f['file_size']) / 1024, 1)) ?> KB</p>
                                            </div>
                                        </div>
                                        <a href="<?= BASE_URL ?>/public/<?= htmlspecialchars(ltrim($f['stored_path'], '/')) ?>"
                                           data-attachment-preview
                                           data-preview-url="<?= BASE_URL ?>/public/<?= htmlspecialchars(ltrim($f['stored_path'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                                           data-preview-name="<?= htmlspecialchars($f['file_name'], ENT_QUOTES, 'UTF-8') ?>"
                                           target="_blank"
                                           class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-1.5
                                                  text-xs font-medium text-gray-600 hover:bg-gray-50 transition">
                                            Preview
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Other document attachments -->
                    <div class="mt-5">
                        <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-400">
                            Other Attachments (<?= count($otherAttachments) ?>)
                        </h3>
                        <?php if (empty($otherAttachments)): ?>
                            <p class="text-xs text-gray-400">No other document attachments recorded.</p>
                        <?php else: ?>
                            <div class="grid gap-2">
                                <?php foreach ($otherAttachments as $f): ?>
                                    <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-200
                                                bg-gray-50 px-3 py-2.5">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                </svg>
                                            </span>
                                            <div class="min-w-0">
                                                <p class="break-words text-sm font-medium text-gray-800" title="<?= htmlspecialchars($f['file_name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($f['file_name']) ?></p>
                                                <p class="mt-0.5 text-xs text-gray-500"><?= htmlspecialchars((string) ($f['attachment_type'] ?? 'Attachment')) ?> &middot; <?= htmlspecialchars(number_format(((int) $f['file_size']) / 1024, 1)) ?> KB</p>
                                            </div>
                                        </div>
                                        <a href="<?= BASE_URL ?>/public/<?= htmlspecialchars(ltrim($f['stored_path'], '/')) ?>"
                                           data-attachment-preview
                                           data-preview-url="<?= BASE_URL ?>/public/<?= htmlspecialchars(ltrim($f['stored_path'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                                           data-preview-name="<?= htmlspecialchars($f['file_name'], ENT_QUOTES, 'UTF-8') ?>"
                                           target="_blank" rel="noopener noreferrer"
                                           class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-1.5
                                                  text-xs font-medium text-gray-600 hover:bg-gray-50 transition">
                                            Preview
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            <?php else: ?>
                <form method="POST" action="<?= BASE_URL ?>/committee/referred/opinion"
                      enctype="multipart/form-data" id="opinionForm" novalidate>
                    <input type="hidden" name="endorsement_id" value="<?= $endorsementId ?>">

                    <div class="rounded-2xl border border-gray-200 bg-white p-6 space-y-6">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">Opinion Submission</h2>
                            <p class="mt-1 text-sm text-gray-500">
                                Provide the opinion type, upload the required file(s), and add optional remarks.
                            </p>
                        </div>

                        <?php if ($isFollowUpReview): ?>
                            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                                <p class="text-xs font-medium text-amber-800">
                                    This is endorsement #<?= $endorsementNumber ?> for this office.
                                    A <strong>Favorable</strong> opinion completes the review. An
                                    <strong>Unfavorable</strong> opinion with <strong>Compliance</strong>
                                    documents may be followed by another numbered endorsement.
                                </p>
                            </div>
                        <?php endif; ?>

                        <!-- Opinion type -->
                        <div>
                            <p class="block text-sm font-semibold text-gray-700 mb-3">
                                Opinion Type <span class="text-red-500">*</span>
                            </p>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <?php
                                $oldType = old('opinion_type');
                                ?>
                                <label class="opinion-type-label flex-1 flex cursor-pointer items-center gap-3
                                              rounded-xl border border-gray-200 p-4 transition
                                              hover:border-green-400 hover:bg-green-50
                                              has-[:checked]:border-green-500 has-[:checked]:bg-green-50">
                                    <input type="radio" name="opinion_type" value="FAVORABLE"
                                           class="h-4 w-4 text-green-600 focus:ring-green-500 opinion-radio"
                                           <?= $oldType === 'FAVORABLE' ? 'checked' : '' ?>>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-800">Favorable</p>
                                        <p class="text-xs text-gray-500">No compliance file required.</p>
                                    </div>
                                </label>
                                <label class="opinion-type-label flex-1 flex cursor-pointer items-center gap-3
                                              rounded-xl border border-gray-200 p-4 transition
                                              hover:border-red-400 hover:bg-red-50
                                              has-[:checked]:border-red-500 has-[:checked]:bg-red-50">
                                    <input type="radio" name="opinion_type" value="UNFAVORABLE"
                                           class="h-4 w-4 text-red-600 focus:ring-red-500 opinion-radio"
                                           <?= $oldType === 'UNFAVORABLE' ? 'checked' : '' ?>>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-800">Unfavorable</p>
                                        <p class="text-xs text-gray-500">
                                            <?= $isFollowUpReview
                                                ? 'Compliance file required; another endorsement may follow if still Unfavorable.'
                                                : 'Compliance file required.' ?>
                                        </p>
                                    </div>
                                </label>
                            </div>
                            <p id="opinionTypeError" class="mt-1.5 hidden text-xs font-medium text-red-600">
                                Please select an opinion type.
                            </p>
                        </div>

                        <!-- Opinion documents (multiple) -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">
                                Opinion Documents <span class="text-red-500">*</span>
                            </label>
                            <p class="text-xs text-gray-400 mb-2">
                                Upload one or more signed opinion documents (PDF, DOC, DOCX, XLS, XLSX, JPG, PNG —
                                max 25 MB each, up to 10 files).
                            </p>
                            <div id="opinionDropzone"
                                 role="button" aria-label="Choose or drop opinion documents" tabindex="0"
                                 class="flex h-32 w-full cursor-pointer flex-col items-center justify-center rounded-xl
                                        border-2 border-dashed border-gray-300 bg-gray-50 px-4 text-center transition hover:bg-gray-100">
                                <input type="file" id="opinionFiles" name="opinion_files[]" multiple
                                       accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.webp" class="hidden">
                                <div class="flex flex-col items-center justify-center py-3">
                                    <svg class="mb-2 h-8 w-8 text-gray-400" fill="none" stroke="currentColor"
                                         viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9
                                                 M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                    </svg>
                                    <p class="mb-1 text-sm text-gray-600">
                                        <span class="font-semibold text-gray-700">Click to upload</span>
                                        or drag and drop
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        PDF, Word, Excel, images (MAX. 25 MB each)
                                    </p>
                                </div>
                            </div>
                            <ul id="opinionFileList" class="mt-3 space-y-2" aria-live="polite"></ul>
                            <?php if (!empty($oldSelected['opinion'])): ?>
                                <div class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2">
                                    <p class="text-[11px] font-medium text-amber-700">
                                        Previously selected — please re-attach:
                                        <?= htmlspecialchars(implode(', ', array_column($oldSelected['opinion'], 'name'))) ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                            <p id="opinionFileError" class="mt-1.5 hidden text-xs font-medium text-red-600">
                                At least one opinion file is required.
                            </p>
                        </div>

                        <!-- Compliance documents (multiple) — shown only for an Unfavorable opinion -->
                        <div id="complianceSection" class="hidden">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">
                                Compliance Documents <span class="text-red-500">*</span>
                            </label>
                            <p class="text-xs text-gray-400 mb-2">
                                Upload one or more compliance documents (PDF, DOC, DOCX, XLS, XLSX, JPG, PNG —
                                max 25 MB each, up to 10 files). Required for an Unfavorable opinion.
                            </p>
                            <div id="complianceDropzone"
                                 role="button" aria-label="Choose or drop compliance documents" tabindex="0"
                                 class="flex h-32 w-full cursor-pointer flex-col items-center justify-center rounded-xl
                                        border-2 border-dashed border-gray-300 bg-gray-50 px-4 text-center transition hover:bg-gray-100">
                                <input type="file" id="complianceFiles" name="compliance_files[]" multiple
                                       accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.webp" class="hidden">
                                <div class="flex flex-col items-center justify-center py-3">
                                    <svg class="mb-2 h-8 w-8 text-gray-400" fill="none" stroke="currentColor"
                                         viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9
                                                 M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                    </svg>
                                    <p class="mb-1 text-sm text-gray-600">
                                        <span class="font-semibold text-gray-700">Click to upload</span>
                                        or drag and drop
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        PDF, Word, Excel, images (MAX. 25 MB each)
                                    </p>
                                </div>
                            </div>
                            <ul id="complianceFileList" class="mt-3 space-y-2" aria-live="polite"></ul>
                            <?php if (!empty($oldSelected['compliance'])): ?>
                                <div class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2">
                                    <p class="text-[11px] font-medium text-amber-700">
                                        Previously selected — please re-attach:
                                        <?= htmlspecialchars(implode(', ', array_column($oldSelected['compliance'], 'name'))) ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                            <p id="complianceFileError" class="mt-1.5 hidden text-xs font-medium text-red-600">
                                At least one compliance file is required for an Unfavorable opinion.
                            </p>
                        </div>

                        <!-- Remarks -->
                        <div>
                            <label for="opinionRemarks" class="block text-sm font-semibold text-gray-700 mb-1">
                                Remarks <span class="font-normal text-gray-400">(optional)</span>
                            </label>
                            <textarea name="remarks" id="opinionRemarks" rows="3"
                                      class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm
                                             text-gray-800 focus:border-violet-500 focus:outline-none focus:ring-2
                                             focus:ring-violet-500/20"
                                      placeholder="Optional remarks about this opinion…"><?= old('remarks') ?></textarea>
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-5">
                            <button type="submit" id="submitOpinionBtn"
                                    class="inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-2.5
                                                                               text-sm font-semibold text-white hover:bg-indigo-700 transition">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                </svg>
                                Submit Opinion
                            </button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>

    <?php
    $submittedIssueHistory = array_values(array_filter($issueHistory, static fn(array $issue): bool =>
        !empty($issue['opinion_type'])
        || !empty($issue['submission_remarks'])
        || !empty($issue['files']['opinion'])
        || !empty($issue['files']['compliance'])
    ));
    ?>
    <?php if ($submittedIssueHistory !== []): ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3 border-b border-gray-100 pb-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-gray-400">Previous Opinions</p>
                    <h2 class="mt-1 text-lg font-semibold text-gray-900">Opinion Issue History</h2>
                </div>
                <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">
                    <?= count($submittedIssueHistory) ?> record<?= count($submittedIssueHistory) !== 1 ? 's' : '' ?>
                </span>
            </div>
            <div class="mt-4 grid gap-3">
                <?php foreach ($submittedIssueHistory as $historyIssue): ?>
                    <?php
                    $historyNumber = (int) ($historyIssue['endorsement_number'] ?? 1);
                    $historyType = strtoupper((string) ($historyIssue['opinion_type'] ?? ''));
                    $historyStatus = trim((string) ($historyIssue['status_name'] ?? '')) ?: 'Pending';
                    $historyBadgeClass = $historyType === 'FAVORABLE'
                        ? 'bg-emerald-100 text-emerald-800 ring-emerald-200'
                        : ($historyType === 'UNFAVORABLE'
                            ? 'bg-red-100 text-red-800 ring-red-200'
                            : 'bg-gray-100 text-gray-700 ring-gray-200');
                    $historyFiles = $historyIssue['files'] ?? ['opinion' => [], 'compliance' => []];
                    ?>
                    <?php
                    $historyTheme = $historyType === 'FAVORABLE'
                        ? ['container' => 'border-emerald-100 bg-emerald-50/60', 'icon' => 'bg-emerald-600 text-white', 'title' => 'text-emerald-900', 'caption' => 'text-emerald-700']
                        : ($historyType === 'UNFAVORABLE'
                            ? ['container' => 'border-red-100 bg-red-50/60', 'icon' => 'bg-red-600 text-white', 'title' => 'text-red-900', 'caption' => 'text-red-700']
                            : ['container' => 'border-gray-200 bg-gray-50', 'icon' => 'bg-gray-600 text-white', 'title' => 'text-gray-900', 'caption' => 'text-gray-600']);
                    ?>
                    <article class="rounded-xl border border-gray-200 bg-white p-4 sm:p-5">
                        <div class="flex items-center justify-between gap-3 border-b border-gray-100 pb-3">
                            <h3 class="text-sm font-semibold text-gray-900">Issue #<?= $historyNumber ?></h3>
                            <span class="text-xs text-gray-400">Opinion Submission</span>
                        </div>

                        <div class="mt-4 rounded-xl border p-4 <?= $historyTheme['container'] ?>">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl <?= $historyTheme['icon'] ?>">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold <?= $historyTheme['title'] ?>">Opinion already recorded</p>
                                        <p class="mt-0.5 text-xs <?= $historyTheme['caption'] ?>">Submitted files remain available for preview.</p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $historyBadgeClass ?>">
                                        <?= htmlspecialchars($historyType !== '' ? ucfirst(strtolower($historyType)) : $historyStatus) ?>
                                    </span>
                                    <?php if (!empty($historyIssue['submitted_at'])): ?>
                                        <span class="text-xs text-gray-500"><?= htmlspecialchars(date('M j, Y g:i A', strtotime($historyIssue['submitted_at']))) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($historyIssue['submission_remarks']) || !empty($historyIssue['endorsement_remarks'])): ?>
                            <div class="mt-3 grid gap-2 md:grid-cols-2">
                                <?php if (!empty($historyIssue['submission_remarks'])): ?>
                                    <div class="rounded-lg border border-blue-100 bg-white p-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-blue-700">Opinion remarks</p>
                                        <p class="mt-1 whitespace-pre-line text-sm italic leading-5 text-gray-700">&ldquo;<?= htmlspecialchars($historyIssue['submission_remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</p>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($historyIssue['endorsement_remarks'])): ?>
                                    <div class="rounded-lg border border-violet-100 bg-white p-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-violet-700">Issue remarks</p>
                                        <p class="mt-1 whitespace-pre-line text-sm italic leading-5 text-gray-700">&ldquo;<?= htmlspecialchars($historyIssue['endorsement_remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php foreach ([
                            'Opinion Documents' => $historyFiles['opinion'] ?? [],
                            'Compliance Documents' => $historyFiles['compliance'] ?? [],
                        ] as $historyFileLabel => $historyFileList): ?>
                            <?php if (!empty($historyFileList)): ?>
                                <div class="mt-5">
                                    <h4 class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-400">
                                        <?= htmlspecialchars($historyFileLabel) ?> (<?= count($historyFileList) ?>)
                                    </h4>
                                    <div class="grid gap-2">
                                        <?php foreach ($historyFileList as $historyFile): ?>
                                            <?php
                                            $historyFileName = (string) ($historyFile['file_name'] ?? 'Attachment');
                                            $historyFileUrl = BASE_URL . '/public/' . ltrim((string) ($historyFile['stored_path'] ?? ''), '/');
                                            ?>
                                            <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5">
                                                <div class="flex min-w-0 items-center gap-3">
                                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                    </span>
                                                    <div class="min-w-0">
                                                        <p class="break-words text-sm font-medium text-gray-800" title="<?= htmlspecialchars($historyFileName, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($historyFileName) ?></p>
                                                        <p class="mt-0.5 text-xs text-gray-500"><?= htmlspecialchars(number_format(((int) ($historyFile['file_size'] ?? 0)) / 1024, 1)) ?> KB</p>
                                                    </div>
                                                </div>
                                                <a href="<?= htmlspecialchars($historyFileUrl, ENT_QUOTES, 'UTF-8') ?>" data-attachment-preview data-preview-url="<?= htmlspecialchars($historyFileUrl, ENT_QUOTES, 'UTF-8') ?>" data-preview-name="<?= htmlspecialchars($historyFileName, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:border-primary hover:text-primary">Preview</a>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>


        <!-- Complete document details for the submission decision -->
        <div class="w-full space-y-4">
            <?php
            $pageSubtitle = $document['tracking_number'] ?? 'Document Details';
            $detailBackUrl = BASE_URL . '/committee/referred?tab=for_opinion';
            $detailBackLabel = 'Back to For Opinion';
            $showMfrRelationship = false;
            $renderAsPartial = true;
            require __DIR__ . '/document-show.php';
            ?>


        </div>


    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form      = document.getElementById('opinionForm');
    const submitBtn = document.getElementById('submitOpinionBtn');
    const typeErr   = document.getElementById('opinionTypeError');

    // Nothing to wire up when the endorsement was already submitted.
    if (!form) return;

    const ALLOWED_EXT = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
    const MAX_BYTES   = 25 * 1024 * 1024; // 25 MB — mirrors DocumentService::validateFileUploads()
    const MAX_FILES   = 10;

    function fileExt(name) {
        const parts = String(name || '').split('.');
        return parts.length > 1 ? parts.pop().toLowerCase() : '';
    }

    function formatSize(bytes) {
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
        if (bytes >= 1024)    return (bytes / 1024).toFixed(1) + ' KB';
        return bytes + ' B';
    }

    /**
     * Wires a dropzone + its file input into a multi-file picker that keeps the
     * input's FileList in sync with the selected files (so removal actually
     * drops the file from the request payload).
     */
    function createPicker(opts) {
        const dropzone = document.getElementById(opts.dropzoneId);
        const input    = document.getElementById(opts.inputId);
        const list     = document.getElementById(opts.listId);
        const errorEl  = document.getElementById(opts.errorId);
        const selected = [];

        function render() {
            list.innerHTML = '';
            selected.forEach(function (file, index) {
                const li = document.createElement('li');
                li.className = 'flex items-center justify-between gap-3 rounded-xl border border-gray-200 ' +
                               'bg-gray-50 px-3 py-2.5';

                const left = document.createElement('div');
                left.className = 'flex min-w-0 items-center gap-2';

                const badge = document.createElement('span');
                const ext = fileExt(file.name).toLowerCase();
                const badgeTheme = ['pdf'].includes(ext)
                    ? 'bg-red-50 text-red-600'
                    : ['doc', 'docx'].includes(ext)
                        ? 'bg-blue-50 text-blue-600'
                        : ['xls', 'xlsx'].includes(ext)
                            ? 'bg-emerald-50 text-emerald-600'
                            : ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)
                                ? 'bg-violet-50 text-violet-600'
                                : 'bg-indigo-50 text-indigo-600';
                badge.className = 'flex h-10 w-10 flex-none items-center justify-center rounded-lg ' + badgeTheme;
                badge.innerHTML = '<svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>';

                const meta = document.createElement('div');
                meta.className = 'min-w-0';

                const nameEl = document.createElement('p');
                nameEl.className = 'truncate text-xs font-medium text-gray-700';
                nameEl.textContent = file.name;
                nameEl.title = file.name;

                const sizeEl = document.createElement('p');
                sizeEl.className = 'text-[11px] text-gray-400';
                sizeEl.textContent = formatSize(file.size) + ' · ' + fileExt(file.name).toUpperCase();

                meta.appendChild(nameEl);
                meta.appendChild(sizeEl);
                left.appendChild(badge);
                left.appendChild(meta);

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'flex-none rounded-lg px-2.5 py-1.5 text-xs font-medium text-gray-500 ' +
                                      'transition hover:bg-red-50 hover:text-red-600 focus:outline-none ' +
                                      'focus:ring-2 focus:ring-red-500';
                removeBtn.setAttribute('aria-label', 'Remove ' + file.name);
                removeBtn.textContent = 'Remove';
                removeBtn.addEventListener('click', function () {
                    selected.splice(index, 1);
                    sync();
                });

                li.appendChild(left);
                li.appendChild(removeBtn);
                list.appendChild(li);
            });

            list.classList.toggle('hidden', selected.length === 0);
        }

        function sync() {
            const dt = new DataTransfer();
            selected.forEach(function (file) { dt.items.add(file); });
            input.files = dt.files;
            render();
        }

        function setError(message) {
            if (!errorEl) return;
            if (message) {
                errorEl.textContent = message;
                errorEl.classList.remove('hidden');
            } else {
                errorEl.classList.add('hidden');
            }
        }

        function addFiles(incoming) {
            let message = '';
            Array.prototype.forEach.call(incoming, function (file) {
                if (filesLength() >= MAX_FILES) {
                    message = 'You can attach at most ' + MAX_FILES + ' files.';
                    return;
                }
                if (ALLOWED_EXT.indexOf(fileExt(file.name)) === -1) {
                    message = '\u201C' + file.name + '\u201D is not an allowed file type.';
                    return;
                }
                if (file.size > MAX_BYTES) {
                    message = '\u201C' + file.name + '\u201D exceeds the 25 MB size limit.';
                    return;
                }
                const duplicate = selected.some(function (f) {
                    return f.name === file.name && f.size === file.size;
                });
                if (duplicate) return;
                selected.push(file);
            });
            setError(message);
            sync();
        }

        function filesLength() {
            return selected.length;
        }

        input.addEventListener('change', function () {
            // Copy first — resetting the input clears its FileList.
            const picked = Array.prototype.slice.call(input.files);
            // Reset so the same file can be re-picked after removal.
            input.value = '';
            addFiles(picked);
        });

        dropzone.addEventListener('click', function (e) {
            if (e.target !== input) input.click();
        });
        dropzone.addEventListener('keydown', function (e) {
            if (e.target === dropzone && (e.key === 'Enter' || e.key === ' ')) {
                e.preventDefault();
                input.click();
            }
        });
        function setDragging(active) {
            dropzone.classList.toggle('border-primary', active);
            dropzone.classList.toggle('bg-blue-50', active);
        }

        ['dragenter', 'dragover'].forEach(function (evt) {
            dropzone.addEventListener(evt, function (e) {
                e.preventDefault();
                e.stopPropagation();
                if (e.dataTransfer) e.dataTransfer.dropEffect = 'copy';
                setDragging(true);
            });
        });

        dropzone.addEventListener('dragleave', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (!e.relatedTarget || !dropzone.contains(e.relatedTarget)) {
                setDragging(false);
            }
        });

        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            e.stopPropagation();
            setDragging(false);
            const dropped = e.dataTransfer ? e.dataTransfer.files : null;
            if (dropped && dropped.length) {
                addFiles(dropped);
            }
        });

        return {
            count: function () { return selected.length; },
            setError: setError,
            clearError: function () { setError(''); }
        };
    }

    const opinionPicker = createPicker({
        dropzoneId: 'opinionDropzone',
        inputId:    'opinionFiles',
        listId:     'opinionFileList',
        errorId:    'opinionFileError'
    });

    const compliancePicker = createPicker({
        dropzoneId: 'complianceDropzone',
        inputId:    'complianceFiles',
        listId:     'complianceFileList',
        errorId:    'complianceFileError'
    });

    // --- Opinion type → compliance requirement -----------------------------
    // The Compliance upload area is offered for every Unfavorable outcome.
    // For any other outcome it is hidden and disabled, so a hidden selection
    // can never be posted (the server rejects it anyway).
    const complianceSection = document.getElementById('complianceSection');
    const complianceInput   = document.getElementById('complianceFiles');

    function selectedType() {
        const checked = document.querySelector('.opinion-radio:checked');
        return checked ? checked.value : null;
    }

    function complianceOffered() {
        return selectedType() === 'UNFAVORABLE';
    }

    function toggleCompliance() {
        const offered = complianceOffered();

        if (complianceSection) complianceSection.classList.toggle('hidden', !offered);
        if (complianceInput)   complianceInput.disabled = !offered;

        if (!offered) compliancePicker.clearError();
    }

    document.querySelectorAll('.opinion-radio').forEach(function (radio) {
        radio.addEventListener('change', function () {
            toggleCompliance();
            if (typeErr) typeErr.classList.add('hidden');
        });
    });

    toggleCompliance(); // apply on load for old() repopulation

    // --- Client-side pre-flight (server re-validates every file) ------------
    form.addEventListener('submit', function (e) {
        let valid = true;

        if (!selectedType()) {
            valid = false;
            if (typeErr) typeErr.classList.remove('hidden');
        }

        if (opinionPicker.count() === 0) {
            valid = false;
            opinionPicker.setError('At least one opinion file is required.');
        }

        if (complianceOffered() && compliancePicker.count() === 0) {
            valid = false;
            compliancePicker.setError('At least one compliance file is required for an Unfavorable opinion.');
        }

        if (!valid) {
            e.preventDefault();
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML =
            '<svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">' +
            '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>' +
            '<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>' +
            '</svg><span class="ml-2">Submitting…</span>';
    });
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
