<?php
/**
 * Read-only detail view for a Plenary petition.
 *
 * Variables supplied by PlenaryPetitionsController::show():
 *   $document, $firstReading, $plenaryDetails, $source, $authors, $coAuthors,
 *   $docCommittees, $attachments, $documentEvents, $assignments,
 *   $casesAdoption, $casesAdoptionFiles, $mfrLink, $relatedMotions,
 *   $resubmissionReference, $relatedResubmissions
 */

$document             = $document             ?? [];
$firstReading         = $firstReading         ?? [];
$plenaryDetails       = $plenaryDetails       ?? null;
$source               = $source               ?? [];
$authors              = $authors              ?? [];
$coAuthors            = $coAuthors            ?? [];
$docCommittees        = $docCommittees        ?? [];
$attachments          = $attachments          ?? [];
$documentEvents       = $documentEvents       ?? [];
$assignments          = $assignments          ?? [];
$casesAdoption        = $casesAdoption        ?? null;
$casesAdoptionFiles   = $casesAdoptionFiles   ?? [];
$mfrLink              = $mfrLink              ?? null;
$relatedMotions       = $relatedMotions       ?? [];
$resubmissionReference = $resubmissionReference ?? null;
$relatedResubmissions = $relatedResubmissions ?? [];

$statusColor = $document['status_badge_color'] ?? '#6B7280';
$sourceTypeName = trim((string) ($source['source_type_name'] ?? ''));
$formatPetitionDate = static function (?string $value, string $format = 'F j, Y'): string {
    if (empty($value) || str_starts_with($value, '0000')) {
        return '—';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date($format, $timestamp) : '—';
};

$headerTitle = $headerTitle ?? 'Document Details';
ob_start();
?>

<div class="detail-page flex flex-col gap-6">
    <?php if (!empty($success ?? null)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($error ?? null)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex items-center gap-3 px-5 py-6 sm:px-8 sm:py-7">
            <a href="<?= BASE_URL ?>/plenary/petitions"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
               aria-label="Back to Petitions">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100">Plenary · Petitions</p>
                <h1 class="mt-1 break-words text-2xl font-bold tracking-tight text-white sm:text-3xl"><?= htmlspecialchars($document['tracking_number'] ?? '') ?></h1>
                <p class="mt-2 max-w-4xl whitespace-pre-wrap break-words text-sm leading-6 text-blue-100"><?= htmlspecialchars($document['subject_matter'] ?? '') ?></p>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <?php
    $mfrDetailRoute = 'plenary/resubmissions';
    $resubmissionDetailRoute = 'plenary/resubmissions';
    $mfrRelationshipTopMargin = 'mt-0';
    $resubmissionTopMargin = 'mt-0';
    require __DIR__ . '/../../partials/resubmission-relationship.php';
    require __DIR__ . '/../../partials/mfr-relationship.php';
    ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-semibold text-gray-900">Document Details</h2>
        <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Tracking Number</dt>
                <dd class="mt-1 break-words text-sm font-medium text-gray-900"><?= htmlspecialchars($document['tracking_number'] ?? '—') ?></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Document Type</dt>
                <dd class="mt-1">
                    <?php if (!empty($document['document_type_name'])): ?>
                        <?php $typeColor = $document['document_type_badge_color'] ?? '#2563EB'; ?>
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                              style="background-color:<?= htmlspecialchars($typeColor) ?>1a;color:<?= htmlspecialchars($typeColor) ?>;">
                            <?= htmlspecialchars($document['document_type_name']) ?>
                        </span>
                    <?php else: ?>
                        <span class="text-sm italic text-gray-400">—</span>
                    <?php endif; ?>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Date &amp; Time Received</dt>
                <dd class="mt-1 text-sm text-gray-900">
                    <?= htmlspecialchars($formatPetitionDate($document['date_received'] ?? null)) ?>
                    · <?= htmlspecialchars($formatPetitionDate($document['time_received'] ?? null, 'g:i A')) ?>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Current Phase</dt>
                <dd class="mt-1">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                        <?= htmlspecialchars(ucwords(strtolower(str_replace('_', ' ', $document['current_phase'] ?? '—')))) ?>
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Current Status</dt>
                <dd class="mt-1">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                          style="background-color:<?= htmlspecialchars($statusColor) ?>14;color:<?= htmlspecialchars($statusColor) ?>;">
                        <span class="h-1.5 w-1.5 rounded-full" style="background-color:<?= htmlspecialchars($statusColor) ?>;"></span>
                        <?= htmlspecialchars($document['status'] ?? '—') ?>
                    </span>
                </dd>
            </div>
            <?php if (!empty($plenaryDetails['legislative_term_name'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Legislative Term</dt>
                    <dd class="mt-1 text-sm font-medium text-gray-900"><?= htmlspecialchars($plenaryDetails['legislative_term_name']) ?></dd>
                </div>
            <?php endif; ?>
            <?php if (!empty($plenaryDetails['proposed_number'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Proposed Number</dt>
                    <dd class="mt-1 font-mono text-sm text-gray-900"><?= htmlspecialchars($plenaryDetails['proposed_number']) ?></dd>
                </div>
            <?php endif; ?>
        </dl>
        <div class="mt-5 border-t border-gray-100 pt-4">
            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Subject Matter</dt>
            <dd class="mt-1 whitespace-pre-wrap break-words text-sm leading-6 text-gray-800"><?= htmlspecialchars($document['subject_matter'] ?? '') ?></dd>
        </div>
        <?php if (!empty($document['remarks'])): ?>
            <div class="mt-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Remarks</dt>
                <dd class="mt-1 whitespace-pre-wrap break-words text-sm italic text-gray-700">&ldquo;<?= htmlspecialchars($document['remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</dd>
            </div>
        <?php endif; ?>
    </section>

    <?php if (!empty(array_filter($source))): ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-base font-semibold text-gray-900">Source Information</h2>
            <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Source Type</dt>
                    <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($sourceTypeName ?: '—') ?></dd>
                </div>
                <?php if ($sourceTypeName === 'Provincial Government Offices' && !empty($source['external_office_name'])): ?>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Provincial Government Office</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['external_office_name']) ?></dd></div>
                <?php endif; ?>
                <?php if ($sourceTypeName === 'Hospital' && !empty($source['hospital_name'])): ?>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Hospital</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['hospital_name']) ?></dd></div>
                <?php endif; ?>
                <?php if ($sourceTypeName === 'Client' && !empty($source['municity_name'])): ?>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Municipality / City</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['municity_name']) ?></dd></div>
                <?php endif; ?>
                <?php if (in_array($sourceTypeName, ['SP Member', 'Agency', 'Client'], true) && !empty($source['source_name'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400"><?= $sourceTypeName === 'SP Member' ? 'SP Member' : ($sourceTypeName === 'Agency' ? 'Agency Name' : 'Client Name') ?></dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['source_name']) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if (!empty($source['source_contact_number'])): ?>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Contact Number</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['source_contact_number']) ?></dd></div>
                <?php endif; ?>
                <?php if (!empty($source['source_liaison_name'])): ?>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Liaison</dt><dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($source['source_liaison_name']) ?></dd></div>
                <?php endif; ?>
                <?php if (!empty($source['source_address'])): ?>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Address</dt><dd class="mt-1 whitespace-pre-wrap break-words text-sm text-gray-900"><?= htmlspecialchars($source['source_address']) ?></dd></div>
                <?php endif; ?>
            </dl>
        </section>
    <?php endif; ?>

    <section class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-base font-semibold text-gray-900">Authors &amp; Sponsors</h2>
            <p class="mt-0.5 text-xs text-gray-500">Authors and co-authors on this document</p>
            <?php if (empty($authors) && empty($coAuthors)): ?>
                <div class="mt-4 rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-6 text-center">
                    <p class="text-sm font-medium text-gray-600">No authors recorded</p>
                    <p class="mt-1 text-xs text-gray-400">Author details will appear here when available.</p>
                </div>
            <?php else: ?>
                <div class="mt-4 space-y-4">
                    <?php foreach ([[$authors, 'Authors / Sponsors', 'Author'], [$coAuthors, 'Co-authors / Co-sponsors', 'Co-Author']] as [$roleAuthors, $groupLabel, $roleLabel]): ?>
                        <?php if (!empty($roleAuthors)): ?>
                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-400"><?= htmlspecialchars($groupLabel) ?></p>
                                <ul class="space-y-2">
                                    <?php if (!empty($roleAuthors[0]['is_all_selected'])): ?>
                                        <li class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3 text-sm font-semibold text-gray-900">All <?= htmlspecialchars(strtolower($groupLabel)) ?></li>
                                    <?php else: ?>
                                        <?php foreach ($roleAuthors as $rank => $author): ?>
                                            <li class="flex items-start gap-3 rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                                                <span class="shrink-0 text-xs font-semibold text-gray-500"><?= $rank + 1 ?>.</span>
                                                <div class="min-w-0">
                                                    <p class="break-words text-sm font-semibold text-gray-900"><?= htmlspecialchars($author['full_name'] ?? '') ?></p>
                                                    <?php if (!empty($author['member_position'])): ?><p class="text-xs text-gray-500"><?= htmlspecialchars($author['member_position']) ?></p><?php endif; ?>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">Referred Committees</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Committees assigned to this document</p>
                </div>
                <?php if (!empty($docCommittees)): ?>
                    <span class="inline-flex shrink-0 items-center rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700"><?= count($docCommittees) ?> assigned</span>
                <?php endif; ?>
            </div>
            <?php if (empty($docCommittees)): ?>
                <div class="mt-4 rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-6 text-center">
                    <p class="text-sm font-medium text-gray-600">No committees involved</p>
                    <p class="mt-1 text-xs text-gray-400">Committee assignments will appear here when available.</p>
                </div>
            <?php else: ?>
                <ul class="mt-4 divide-y divide-gray-100">
                    <?php foreach ($docCommittees as $committee): ?>
                        <li class="py-3 first:pt-0 last:pb-0"><p class="break-words text-sm font-medium text-gray-900"><?= htmlspecialchars($committee['committee_name'] ?? '—') ?></p></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-semibold text-gray-900">Reading Details</h2>
        <div class="mt-4 rounded-xl border border-gray-100 bg-gray-50/60 p-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Plenary First Reading</p>
                    <p class="mt-1 text-sm font-medium text-gray-900">Noted</p>
                    <p class="mt-0.5 text-xs text-gray-500"><?= htmlspecialchars($formatPetitionDate($firstReading['reading_date'] ?? null)) ?></p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Noted
                </span>
            </div>
            <?php if (!empty($firstReading['performed_by_username'])): ?>
                <p class="mt-3 text-xs text-gray-500">Recorded by <?= htmlspecialchars($firstReading['performed_by_username']) ?></p>
            <?php endif; ?>
            <?php if (!empty($firstReading['remarks'])): ?>
                <p class="mt-3 whitespace-pre-wrap break-words border-t border-gray-200 pt-3 text-sm italic text-gray-700">&ldquo;<?= htmlspecialchars($firstReading['remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</p>
            <?php endif; ?>
        </div>

        <?php if ($casesAdoption): ?>
            <div class="mt-4 rounded-xl border border-gray-100 bg-gray-50/60 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Adopted Committee Report</p>
                <dl class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-gray-400">Resolution Number</dt>
                        <dd class="mt-1 break-words text-sm font-semibold text-primary"><?= htmlspecialchars($casesAdoption['resolution_number'] ?? '—') ?></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Adopted At</dt>
                        <dd class="mt-1 text-sm text-gray-700"><?= htmlspecialchars($formatPetitionDate($casesAdoption['adopted_at'] ?? null, 'M j, Y g:i A')) ?></dd>
                    </div>
                    <?php if (!empty($casesAdoption['adopted_by_username'])): ?>
                        <div><dt class="text-xs text-gray-400">Adopted By</dt><dd class="mt-1 break-words text-sm text-gray-700"><?= htmlspecialchars($casesAdoption['adopted_by_username']) ?></dd></div>
                    <?php endif; ?>
                </dl>
                <?php if (!empty($casesAdoption['remarks'])): ?>
                    <p class="mt-3 whitespace-pre-wrap break-words border-t border-gray-200 pt-3 text-sm italic text-gray-700">&ldquo;<?= htmlspecialchars($casesAdoption['remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</p>
                <?php endif; ?>
                <?php if (!empty($casesAdoptionFiles)): ?>
                    <div class="mt-4 border-t border-gray-200 pt-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Committee Report Attachments</p>
                        <ul class="mt-2 space-y-2">
                            <?php foreach ($casesAdoptionFiles as $file): ?>
                                <?php
                                $filePath = preg_replace('#^(?:public/)+#i', '', ltrim((string) ($file['file_path'] ?? ''), '/\\'));
                                $fileUrl = BASE_URL . '/public/' . $filePath;
                                ?>
                                <li class="flex flex-col gap-3 rounded-lg border border-gray-200 bg-white p-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0">
                                        <p class="break-words text-sm font-medium text-gray-800"><?= htmlspecialchars($file['original_filename'] ?? 'Committee report attachment') ?></p>
                                        <p class="mt-0.5 text-xs text-gray-500">
                                            <?= !empty($file['file_size']) ? htmlspecialchars(number_format((int) $file['file_size'] / 1024) . ' KB') : 'File' ?>
                                            <?php if (!empty($file['uploaded_at'])): ?> · Uploaded <?= htmlspecialchars($formatPetitionDate($file['uploaded_at'])) ?><?php endif; ?>
                                        </p>
                                    </div>
                                    <?php if (!empty($file['file_path'])): ?>
                                        <a href="<?= htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex shrink-0 justify-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50">View file</a>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-gray-900">Attachments</h2>
                <p class="mt-0.5 text-xs text-gray-500">Files associated with this document and its committee reports</p>
            </div>
            <span class="inline-flex shrink-0 items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600"><?= count($attachments) ?> file<?= count($attachments) !== 1 ? 's' : '' ?></span>
        </div>
        <?php if (empty($attachments)): ?>
            <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-8 text-center">
                <p class="text-sm font-medium text-gray-600">No attachments</p>
                <p class="mt-1 text-xs text-gray-400">Uploaded files will appear here.</p>
            </div>
        <?php else: ?>
            <ul class="space-y-2">
                <?php foreach ($attachments as $attachment): ?>
                    <?php
                    $attachmentPath = preg_replace('#^(?:public/)+#i', '', ltrim((string) ($attachment['stored_path'] ?? ''), '/\\'));
                    $attachmentUrl = BASE_URL . '/public/' . $attachmentPath;
                    $attachmentSize = (int) ($attachment['file_size'] ?? 0);
                    $attachmentSizeLabel = $attachmentSize >= 1048576
                        ? number_format($attachmentSize / 1048576, 1) . ' MB'
                        : number_format($attachmentSize / 1024) . ' KB';
                    ?>
                    <li class="flex flex-col gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-primary" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a2 2 0 01.707.293l5.414 5.414a2 2 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p class="break-words text-sm font-medium text-gray-800"><?= htmlspecialchars($attachment['file_name'] ?? 'Attachment', ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="mt-0.5 break-words text-xs text-gray-500">
                                    <?= htmlspecialchars($attachmentSizeLabel) ?>
                                    <?php if (!empty($attachment['phase'])): ?> · <?= htmlspecialchars(ucwords(strtolower(str_replace('_', ' ', $attachment['phase'])))) ?><?php endif; ?>
                                    <?php if (!empty($attachment['report_number'])): ?> · Report <?= htmlspecialchars($attachment['report_number']) ?><?php endif; ?>
                                    <?php if (!empty($attachment['created_at'])): ?> · <?= htmlspecialchars($formatPetitionDate($attachment['created_at'])) ?><?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <?php if (!empty($attachment['stored_path'])): ?>
                            <div class="flex shrink-0 items-center gap-2 sm:ml-3">
                                <a href="<?= htmlspecialchars($attachmentUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex justify-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">View</a>
                                <a href="<?= htmlspecialchars($attachmentUrl, ENT_QUOTES, 'UTF-8') ?>" download class="inline-flex justify-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-100">Download</a>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <?php require __DIR__ . '/../../partials/document-action-timeline.php'; ?>
    <?php require __DIR__ . '/../../partials/assignment-history.php'; ?>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
