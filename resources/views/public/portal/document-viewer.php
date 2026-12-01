<?php
$isMockData = (bool) ($isMockData ?? false);
$attachments = $attachments ?? [];
$authors = $authors ?? [];
$committees = $committees ?? [];
$relatedDocuments = $relatedDocuments ?? [];
$publicTimeline = $publicTimeline ?? [];
$previewUrl = (string) ($previewUrl ?? '');
$downloadUrl = (string) ($downloadUrl ?? '');
$downloadName = (string) ($downloadName ?? '');
$approvedNo = (string) ($document['approved_no'] ?? '');
$documentType = (string) ($document['document_type_name'] ?? 'Legislative Document');
$displayType = stripos($documentType, 'resolution') !== false
    ? 'Resolution'
    : (stripos($documentType, 'ordinance') !== false ? 'Ordinance' : $documentType);
$subjectMatter = (string) ($document['subject_matter'] ?? 'Legislative Document');
$description = trim((string) ($document['description'] ?? ''));
$approvedDate = !empty($document['date_approved']) ? date('F j, Y', strtotime((string) $document['date_approved'])) : 'Not available';
$displayStatus = (string) ($document['current_status'] ?? 'Approved');
$displayPhase = (string) ($document['current_phase'] ?? '');
$sessionName = trim((string) ($document['session_name'] ?? $document['session'] ?? ''));
$legislativeTerm = trim((string) ($document['legislative_term'] ?? ''));
$tags = $document['tags'] ?? '';

$authorNames = [];
if ($isMockData) {
    $authorNames = array_values(array_filter(array_merge(
        [(string) ($document['author'] ?? '')],
        is_array($document['coauthors'] ?? null) ? $document['coauthors'] : []
    ), static fn(string $name): bool => trim($name) !== ''));
} else {
    foreach ($authors as $author) {
        $middleInitial = !empty($author['middle_name']) ? mb_substr((string) $author['middle_name'], 0, 1) . '. ' : '';
        $fullName = trim(
            (string) ($author['first_name'] ?? '') . ' ' .
            $middleInitial .
            (string) ($author['last_name'] ?? '') .
            (!empty($author['suffix']) ? ' ' . (string) $author['suffix'] : '')
        );
        if ($fullName !== '') {
            $authorNames[] = $fullName;
        }
    }
}

$committeeNames = $isMockData
    ? array_values(array_filter([(string) ($document['committee'] ?? '')], static fn(string $name): bool => trim($name) !== ''))
    : array_values(array_filter(array_map(
        static fn(array $committee): string => (string) ($committee['name'] ?? ''),
        $committees
    )));
$documentTags = is_array($tags)
    ? $tags
    : array_filter(array_map('trim', explode(',', (string) $tags)));
$previewFileName = $downloadName !== ''
    ? basename($downloadName)
    : ($isMockData && !empty($document['attachment']) ? basename((string) $document['attachment']) : 'Document attachment');
$downloadLabel = strtolower(pathinfo($previewFileName, PATHINFO_EXTENSION)) === 'pdf' ? 'Download PDF' : 'Download file';
$downloadSizeLabel = '';
foreach ($attachments as $attachment) {
    if ((string) ($attachment['file_name'] ?? '') === $previewFileName && !empty($attachment['file_size'])) {
        $fileSize = (int) $attachment['file_size'];
        $downloadSizeLabel = $fileSize >= 1048576
            ? number_format($fileSize / 1048576, 1) . ' MB'
            : ($fileSize >= 1024 ? number_format($fileSize / 1024, 1) . ' KB' : $fileSize . ' bytes');
        break;
    }
}
if ($isMockData && $downloadSizeLabel === '') {
    $downloadSizeLabel = '1.2 MB';
}
?>

<section class="border-b border-slate-200 bg-white">
    <div class="mx-auto max-w-6xl px-5 py-5 sm:px-8">
        <a href="<?= BASE_URL ?>/public/portal/documents" class="inline-flex items-center gap-2 text-sm font-medium text-blue-700 hover:text-blue-900">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Back to results
        </a>
        <div class="mt-5 flex flex-wrap items-center gap-2 text-xs">
            <span class="font-semibold text-blue-700"><?= htmlspecialchars($approvedNo, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="rounded-full bg-blue-700 px-2.5 py-1 font-semibold text-white"><?= htmlspecialchars($displayType, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="inline-flex items-center gap-1 rounded-full border border-blue-200 px-2.5 py-1 font-medium text-blue-700">
                <i class="fa-regular fa-circle-check" aria-hidden="true"></i><?= htmlspecialchars($displayStatus, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <h1 class="mt-3 max-w-5xl text-2xl font-bold leading-tight text-slate-950 sm:text-3xl">
            <?= htmlspecialchars($subjectMatter, ENT_QUOTES, 'UTF-8') ?>
        </h1>
        <p class="mt-3 text-sm text-slate-500">
            Approved <?= htmlspecialchars($approvedDate, ENT_QUOTES, 'UTF-8') ?>
            <?php if ($sessionName !== ''): ?> · <?= htmlspecialchars($sessionName, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
            <?php if ($legislativeTerm !== ''): ?> · <?= htmlspecialchars($legislativeTerm, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
        </p>
    </div>
</section>

<main class="min-h-[70vh] bg-slate-50">
    <div class="mx-auto grid max-w-6xl grid-cols-1 gap-6 px-5 py-6 sm:px-8 lg:grid-cols-[minmax(0,1fr)_19rem]">
        <div class="min-w-0">
            <?php if ($isMockData): ?>
                <div class="mb-4 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs leading-relaxed text-amber-950">
                    <i class="fa-solid fa-circle-info mt-0.5" aria-hidden="true"></i>
                    <p>Prototype sample record. This entry and file are for interface demonstration only, not an official publication.</p>
                </div>
            <?php endif; ?>

            <section aria-labelledby="document-summary-title">
                <h2 id="document-summary-title" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-blue-800">Summary</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-700">
                    <?= $description !== '' ? nl2br(htmlspecialchars($description, ENT_QUOTES, 'UTF-8')) : htmlspecialchars($subjectMatter, ENT_QUOTES, 'UTF-8') ?>
                </p>
            </section>

            <section class="mt-5 overflow-hidden rounded-xl border border-blue-100 bg-white shadow-sm" aria-label="Document preview">
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-slate-200 px-3 py-2 sm:px-4">
                    <div class="flex min-w-0 items-center gap-2 text-sm font-medium text-slate-800">
                        <i class="fa-regular fa-file-pdf shrink-0 text-blue-700" aria-hidden="true"></i>
                        <span class="truncate"><?= htmlspecialchars($previewFileName, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <?php if ($previewUrl !== ''): ?>
                        <div class="flex shrink-0 items-center gap-1">
                            <div class="flex items-center gap-1 overflow-x-auto" data-standalone-pdf-controls>
                                <button type="button" data-standalone-pdf-previous aria-label="Previous page" title="Previous page" class="preview-tool-button">
                                    <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                                </button>
                                <span class="min-w-[3.5rem] text-center text-xs tabular-nums text-slate-700" data-standalone-pdf-page>— / —</span>
                                <button type="button" data-standalone-pdf-next aria-label="Next page" title="Next page" class="preview-tool-button">
                                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                                </button>
                                <span class="mx-1 h-5 border-l border-slate-200"></span>
                                <button type="button" data-standalone-pdf-zoom-out aria-label="Zoom out" title="Zoom out" class="preview-tool-button">
                                    <i class="fa-solid fa-minus" aria-hidden="true"></i>
                                </button>
                                <span class="min-w-[3rem] text-center text-xs tabular-nums text-slate-700" data-standalone-pdf-zoom>100%</span>
                                <button type="button" data-standalone-pdf-zoom-in aria-label="Zoom in" title="Zoom in" class="preview-tool-button">
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                            <?php if ($downloadUrl !== ''): ?>
                                <a href="<?= htmlspecialchars($downloadUrl, ENT_QUOTES, 'UTF-8') ?>" class="ml-1 inline-flex shrink-0 items-center gap-2 rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                                    <i class="fa-solid fa-download" aria-hidden="true"></i><?= htmlspecialchars($downloadLabel, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="min-h-[60vh] overflow-auto bg-slate-200 p-3 sm:p-6" data-pdf-document-viewer data-pdf-url="<?= htmlspecialchars($previewUrl, ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($previewUrl !== ''): ?>
                        <div class="mb-3 text-center text-sm text-slate-600" role="status" data-standalone-pdf-status>Preparing PDF preview…</div>
                        <div class="flex min-w-full justify-center">
                            <canvas class="h-fit max-w-none bg-white shadow-lg" data-standalone-pdf-canvas></canvas>
                        </div>
                    <?php else: ?>
                        <div class="flex min-h-[50vh] flex-col items-center justify-center gap-2 text-center text-slate-600">
                            <i class="fa-regular fa-file-circle-question text-3xl text-slate-400" aria-hidden="true"></i>
                            <p class="text-sm font-medium">No PDF preview is available for this record.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <?php if (!empty($attachments) && !$isMockData): ?>
                <section class="mt-5" aria-labelledby="other-attachments-title">
                    <h2 id="other-attachments-title" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-blue-800">Attachments</h2>
                    <ul class="mt-2 space-y-2">
                        <?php foreach ($attachments as $attachment): ?>
                            <?php $attachmentUrl = BASE_URL . '/public/portal/download-attachment?id=' . (int) $attachment['id']
                                . (($document['record_source'] ?? '') === 'workflow' ? '&source=workflow' : ''); ?>
                            <li>
                                <a href="<?= htmlspecialchars($attachmentUrl, ENT_QUOTES, 'UTF-8') ?>"
                                   data-attachment-preview
                                   data-preview-url="<?= htmlspecialchars($attachmentUrl . '&mode=inline', ENT_QUOTES, 'UTF-8') ?>"
                                   data-preview-name="<?= htmlspecialchars((string) $attachment['file_name'], ENT_QUOTES, 'UTF-8') ?>"
                                   class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 hover:border-blue-200 hover:text-blue-800">
                                    <i class="fa-regular fa-file-lines text-blue-700" aria-hidden="true"></i>
                                    <span class="min-w-0 flex-1 truncate"><?= htmlspecialchars((string) $attachment['file_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="shrink-0 text-xs text-slate-500">Preview</span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
        </div>

        <aside class="h-fit overflow-hidden rounded-xl border border-blue-100 bg-white shadow-sm" aria-labelledby="record-details-title">
            <div class="p-5">
                <h2 id="record-details-title" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-blue-800">Record details</h2>
                <dl class="mt-4 space-y-3.5">
                    <div><dt class="text-xs text-slate-500">Document number</dt><dd class="mt-0.5 text-sm font-semibold text-slate-900"><?= htmlspecialchars($approvedNo, ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div><dt class="text-xs text-slate-500">Type</dt><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars($displayType, ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div><dt class="text-xs text-slate-500">Status</dt><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars($displayStatus, ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <?php if ($displayPhase !== ''): ?><div><dt class="text-xs text-slate-500">Current phase</dt><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars(ucwords(strtolower(str_replace('_', ' ', $displayPhase))), ENT_QUOTES, 'UTF-8') ?></dd></div><?php endif; ?>
                    <div><dt class="text-xs text-slate-500">Date approved</dt><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars($approvedDate, ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <?php if ($sessionName !== ''): ?><div><dt class="text-xs text-slate-500">Session</dt><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars($sessionName, ENT_QUOTES, 'UTF-8') ?></dd></div><?php endif; ?>
                    <?php if ($legislativeTerm !== ''): ?><div><dt class="text-xs text-slate-500">Legislative term</dt><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars($legislativeTerm, ENT_QUOTES, 'UTF-8') ?></dd></div><?php endif; ?>
                    <?php foreach ($committeeNames as $committeeName): ?><div><dt class="text-xs text-slate-500">Committee</dt><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars($committeeName, ENT_QUOTES, 'UTF-8') ?></dd></div><?php endforeach; ?>
                    <?php if (!empty($authorNames)): ?>
                        <div><dt class="text-xs text-slate-500"><?= $isMockData ? 'Author and co-authors' : 'Authors' ?></dt>
                            <?php foreach ($authorNames as $authorName): ?><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars((string) $authorName, ENT_QUOTES, 'UTF-8') ?></dd><?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($documentTags)): ?><div><dt class="text-xs text-slate-500">Tags</dt><dd class="mt-1 flex flex-wrap gap-1.5"><?php foreach ($documentTags as $tag): ?><span class="rounded-full bg-blue-50 px-2 py-1 text-xs text-blue-800"><?= htmlspecialchars((string) $tag, ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?></dd></div><?php endif; ?>
                </dl>
            </div>
            <div class="border-t border-slate-100 p-4">
                <?php if ($downloadUrl !== ''): ?>
                    <a href="<?= htmlspecialchars($downloadUrl, ENT_QUOTES, 'UTF-8') ?>" class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-800">
                        <i class="fa-solid fa-download" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($downloadLabel, ENT_QUOTES, 'UTF-8') ?><?= $downloadSizeLabel !== '' ? ' · ' . htmlspecialchars($downloadSizeLabel, ENT_QUOTES, 'UTF-8') : '' ?></span>
                    </a>
                <?php endif; ?>
                <button type="button" data-copy-record-link class="mt-2 flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                    <i class="fa-solid fa-share-nodes" aria-hidden="true"></i><span>Copy link to this record</span>
                </button>
            </div>
        </aside>
    </div>

    <?php if (!empty($relatedDocuments)): ?>
        <section class="mx-auto max-w-6xl px-5 pb-8 sm:px-8" aria-labelledby="related-records-title">
            <h2 id="related-records-title" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-blue-800">Related records</h2>
            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2">
                <?php foreach (array_slice($relatedDocuments, 0, 4) as $relatedDocument): ?>
                    <a href="<?= BASE_URL ?>/public/portal/documents/view?sample=<?= rawurlencode((string) $relatedDocument['mock_id']) ?>" class="text-sm font-medium text-blue-700 hover:text-blue-900">
                        <?= htmlspecialchars((string) $relatedDocument['subject_matter'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<script>
(function () {
    var copyButton = document.querySelector('[data-copy-record-link]');
    if (!copyButton) return;
    copyButton.addEventListener('click', function () {
        navigator.clipboard.writeText(window.location.href).then(function () {
            copyButton.querySelector('span').textContent = 'Link copied';
        });
    });
}());
</script>
