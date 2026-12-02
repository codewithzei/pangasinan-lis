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
$sessionName = trim((string) ($document['session_name'] ?? $document['session'] ?? ''));
$legislativeTerm = trim((string) ($document['legislative_term'] ?? ''));

$authorNames = [];
$coauthorNames = [];
if ($isMockData) {
    $authorName = trim((string) ($document['author'] ?? ''));
    if ($authorName !== '') {
        $authorNames[] = $authorName;
    }
    $coauthorNames = array_values(array_filter(
        is_array($document['coauthors'] ?? null) ? $document['coauthors'] : [],
        static fn(string $name): bool => trim($name) !== ''
    ));
} else {
    foreach ($authors as $author) {
        $fullName = trim((string) ($author['custom_author_name'] ?? ''));
        $middleInitial = !empty($author['middle_name']) ? mb_substr((string) $author['middle_name'], 0, 1) . '. ' : '';
        if ($fullName === '') {
            $fullName = trim(
                (string) ($author['first_name'] ?? '') . ' ' .
                $middleInitial .
                (string) ($author['last_name'] ?? '') .
                (!empty($author['suffix']) ? ' ' . (string) $author['suffix'] : '')
            );
        }
        if ($fullName !== '') {
            if (($author['author_role'] ?? '') === 'CO_AUTHOR') {
                $coauthorNames[] = $fullName;
            } else {
                $authorNames[] = $fullName;
            }
        }
    }
}
if (empty($authorNames) && !empty($document['authors_all'])) {
    $authorNames[] = 'All SP Members';
}
if (empty($coauthorNames) && !empty($document['co_authors_all'])) {
    $coauthorNames[] = 'All SP Members';
}

$committeeNames = $isMockData
    ? array_values(array_filter([(string) ($document['committee'] ?? '')], static fn(string $name): bool => trim($name) !== ''))
    : array_values(array_filter(array_map(
        static fn(array $committee): string => (string) ($committee['name'] ?? ''),
        $committees
    )));
$previewFileName = $downloadName !== '' ? basename($downloadName) : 'No final scan attached';
$previewExtension = strtolower(pathinfo($previewFileName, PATHINFO_EXTENSION));
$isPdfPreview = $previewExtension === 'pdf';
$isDocxPreview = $previewExtension === 'docx';
$isImagePreview = in_array($previewExtension, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true);
$showPageZoomControls = $isPdfPreview || $isDocxPreview;
$pageControlType = $isDocxPreview ? 'docx' : 'pdf';
$downloadLabel = $previewExtension !== '' ? 'Download ' . strtoupper($previewExtension) : 'Download file';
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
?>

<section class="border-b border-slate-200 bg-white">
    <div class="mx-auto max-w-6xl px-5 py-5 sm:px-8">
        <a href="<?= BASE_URL ?>/public/portal/documents" class="inline-flex items-center gap-2 text-sm font-medium text-blue-700 hover:text-blue-900">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Back to results
        </a>
        <h1 class="mt-5 max-w-5xl text-3xl font-bold leading-tight text-slate-950 sm:text-4xl">
            <?= htmlspecialchars($subjectMatter, ENT_QUOTES, 'UTF-8') ?>
        </h1>
        <p class="mt-3 text-sm text-slate-500">
            Approved <?= htmlspecialchars($approvedDate, ENT_QUOTES, 'UTF-8') ?>
            • <?= htmlspecialchars($sessionName !== '' ? $sessionName : 'Not available', ENT_QUOTES, 'UTF-8') ?>
            • <?= htmlspecialchars($legislativeTerm !== '' ? $legislativeTerm : 'Not available', ENT_QUOTES, 'UTF-8') ?>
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

            <section class="mt-5 overflow-hidden rounded-xl border border-blue-100 bg-white shadow-sm" aria-label="Document preview" data-document-preview-card>
                <div class="flex flex-col gap-3 border-b border-slate-200 px-3 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-4">
                    <div class="flex min-w-0 items-center gap-2 text-sm font-medium text-slate-800">
                        <i class="fa-regular <?= $isPdfPreview ? 'fa-file-pdf' : 'fa-file-lines' ?> shrink-0 text-blue-700" aria-hidden="true"></i>
                        <span class="truncate"><?= htmlspecialchars($previewFileName, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="flex min-w-0 flex-wrap items-center gap-1 sm:justify-end">
                        <?php if ($showPageZoomControls): ?>
                            <div class="flex items-center gap-1 overflow-x-auto" data-standalone-page-zoom-controls>
                                <button type="button" data-standalone-<?= $pageControlType ?>-previous aria-label="Previous page" title="Previous page" class="preview-tool-button" <?= $isDocxPreview ? 'disabled' : '' ?>>
                                    <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                                </button>
                                <span class="min-w-[3.5rem] text-center text-xs tabular-nums text-slate-700" data-standalone-<?= $pageControlType ?>-page>— / —</span>
                                <button type="button" data-standalone-<?= $pageControlType ?>-next aria-label="Next page" title="Next page" class="preview-tool-button" <?= $isDocxPreview ? 'disabled' : '' ?>>
                                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                                </button>
                                <span class="mx-1 h-5 border-l border-slate-200"></span>
                                <button type="button" data-standalone-<?= $pageControlType ?>-zoom-out aria-label="Zoom out" title="Zoom out" class="preview-tool-button" <?= $isDocxPreview ? 'disabled' : '' ?>>
                                    <i class="fa-solid fa-minus" aria-hidden="true"></i>
                                </button>
                                <span class="min-w-[3rem] text-center text-xs tabular-nums text-slate-700" data-standalone-<?= $pageControlType ?>-zoom>100%</span>
                                <button type="button" data-standalone-<?= $pageControlType ?>-zoom-in aria-label="Zoom in" title="Zoom in" class="preview-tool-button" <?= $isDocxPreview ? 'disabled' : '' ?>>
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                        <?php endif; ?>
                        <button type="button" data-standalone-document-fullscreen aria-label="Enter fullscreen" title="Enter fullscreen" class="preview-tool-button">
                            <i class="fa-solid fa-expand" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="min-h-[60vh] max-h-[75vh] overflow-auto bg-slate-200 p-3 sm:p-6" data-document-preview-viewer>
                    <?php if ($isPdfPreview && $previewUrl !== ''): ?>
                        <div data-pdf-document-viewer data-pdf-url="<?= htmlspecialchars($previewUrl, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-3 text-center text-sm text-slate-600" role="status" data-standalone-pdf-status>Preparing PDF preview…</div>
                        <div class="flex min-w-full flex-col items-center gap-4" data-standalone-pdf-pages></div>
                        </div>
                    <?php elseif ($isDocxPreview && $previewUrl !== ''): ?>
                        <div data-standalone-docx-viewer data-document-url="<?= htmlspecialchars($previewUrl, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="mb-3 text-center text-sm text-slate-600" role="status" data-standalone-docx-status>Preparing DOCX preview…</div>
                            <div class="mx-auto max-w-full" data-standalone-docx-content></div>
                        </div>
                    <?php elseif ($isImagePreview && $previewUrl !== ''): ?>
                        <div class="flex min-h-[50vh] flex-col items-center justify-center gap-3">
                            <p class="text-sm text-slate-600" role="status" data-standalone-image-status>Loading image preview…</p>
                            <img src="<?= htmlspecialchars($previewUrl, ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($previewFileName, ENT_QUOTES, 'UTF-8') ?>"
                                 class="max-h-[70vh] max-w-full object-contain shadow-lg"
                                 data-standalone-document-image>
                        </div>
                    <?php elseif ($downloadUrl !== ''): ?>
                        <div class="flex min-h-[50vh] flex-col items-center justify-center gap-3 text-center text-slate-600">
                            <i class="fa-regular fa-file-lines text-4xl text-blue-700" aria-hidden="true"></i>
                            <p class="text-sm font-medium"><?= htmlspecialchars(strtoupper($previewExtension) . ' file attached', ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="max-w-md text-sm">This file can be downloaded from Record Details and opened in a compatible application.</p>
                        </div>
                    <?php else: ?>
                        <div class="flex min-h-[50vh] flex-col items-center justify-center gap-2 text-center text-slate-600">
                            <i class="fa-regular fa-file-circle-question text-3xl text-slate-400" aria-hidden="true"></i>
                            <p class="text-sm font-medium" role="status">No final-scanned attachment is available for this record.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

        </div>

        <aside class="h-fit overflow-hidden rounded-xl border border-blue-100 bg-white shadow-sm" aria-labelledby="record-details-title">
            <div class="p-5">
                <h2 id="record-details-title" class="text-[11px] font-semibold uppercase tracking-[0.16em] text-blue-800">Record details</h2>
                <dl class="mt-4 space-y-3.5">
                    <div><dt class="text-xs text-slate-500">Document number</dt><dd class="mt-0.5 text-sm font-semibold text-slate-900"><?= htmlspecialchars($approvedNo, ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div><dt class="text-xs text-slate-500">Type</dt><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars($displayType, ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div><dt class="text-xs text-slate-500">Status</dt><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars($displayStatus, ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div><dt class="text-xs text-slate-500">Date approved</dt><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars($approvedDate, ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div><dt class="text-xs text-slate-500">Session</dt><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars($sessionName !== '' ? $sessionName : 'Not available', ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div><dt class="text-xs text-slate-500">Legislative term</dt><dd class="mt-0.5 text-sm text-slate-900"><?= htmlspecialchars($legislativeTerm !== '' ? $legislativeTerm : 'Not available', ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div>
                        <dt class="text-xs text-slate-500">Committee</dt>
                        <dd class="mt-0.5 text-sm text-slate-900">
                            <?php if ($committeeNames): ?>
                                <ul class="list-disc space-y-0.5 pl-5">
                                    <?php foreach ($committeeNames as $committeeName): ?>
                                        <li><?= htmlspecialchars($committeeName, ENT_QUOTES, 'UTF-8') ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                Not available
                            <?php endif; ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Author</dt>
                        <dd class="mt-0.5 text-sm text-slate-900">
                            <?php if ($authorNames): ?>
                                <ul class="list-disc space-y-0.5 pl-5">
                                    <?php foreach ($authorNames as $authorName): ?>
                                        <li><?= htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8') ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                Not available
                            <?php endif; ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Co-authors</dt>
                        <dd class="mt-0.5 text-sm text-slate-900">
                            <?php if ($coauthorNames): ?>
                                <ul class="list-disc space-y-0.5 pl-5">
                                    <?php foreach ($coauthorNames as $coauthorName): ?>
                                        <li><?= htmlspecialchars($coauthorName, ENT_QUOTES, 'UTF-8') ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                Not available
                            <?php endif; ?>
                        </dd>
                    </div>
                </dl>
            </div>
            <div class="border-t border-slate-100 p-4">
                <?php if ($downloadUrl !== ''): ?>
                    <a href="<?= htmlspecialchars($downloadUrl, ENT_QUOTES, 'UTF-8') ?>" class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-700 px-4 py-3 text-sm font-semibold text-white hover:bg-blue-800">
                        <i class="fa-solid fa-download" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($downloadLabel, ENT_QUOTES, 'UTF-8') ?><?= $downloadSizeLabel !== '' ? ' · ' . htmlspecialchars($downloadSizeLabel, ENT_QUOTES, 'UTF-8') : '' ?></span>
                    </a>
                <?php else: ?>
                    <button type="button" disabled class="flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-lg bg-blue-300 px-4 py-3 text-sm font-semibold text-white">
                        <i class="fa-solid fa-download" aria-hidden="true"></i><span>No attachment available</span>
                    </button>
                <?php endif; ?>
                <button type="button" data-copy-record-link class="mt-2 flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                    <i class="fa-solid fa-share-nodes" aria-hidden="true"></i><span aria-live="polite">Copy link to this record</span>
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

<style>
[data-standalone-docx-content] {
    width: 100%;
}

[data-standalone-docx-content] .docx-wrapper {
    margin: 0 auto;
    box-sizing: border-box;
}

[data-standalone-docx-content] .docx-wrapper > section.docx {
    margin: 0 auto 1rem !important;
    box-sizing: border-box !important;
    overflow: hidden !important;
    flex: none !important;
}

[data-standalone-docx-content] .docx-wrapper table,
[data-standalone-docx-content] .docx-wrapper img {
    max-width: 100% !important;
}

[data-standalone-docx-content] .docx-wrapper table {
    table-layout: fixed;
    min-width: 0 !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
    float: none !important;
    box-sizing: border-box !important;
}

[data-standalone-docx-content] .docx-wrapper section.docx > article {
    margin: 0;
}

[data-document-preview-viewer] {
    overscroll-behavior: contain;
    -webkit-overflow-scrolling: touch;
}

[data-document-preview-viewer] canvas {
    max-width: 100%;
}

@media (max-width: 640px) {
    [data-document-preview-card] [data-standalone-page-zoom-controls] {
        max-width: calc(100vw - 8rem);
    }
}

[data-document-preview-card]:fullscreen {
    display: flex;
    flex-direction: column;
    height: 100vh;
    max-height: 100vh;
    width: 100vw;
}

[data-document-preview-card]:fullscreen [data-document-preview-viewer] {
    flex: 1;
    min-height: 0;
    max-height: none;
}
</style>

<script>
(function () {
    var copyButton = document.querySelector('[data-copy-record-link]');
    if (!copyButton) return;
    var copyLabel = copyButton.querySelector('span');

    function fallbackCopy(text) {
        var input = document.createElement('textarea');
        input.value = text;
        input.setAttribute('readonly', '');
        input.style.position = 'fixed';
        input.style.left = '-9999px';
        document.body.appendChild(input);
        input.select();
        var copied = document.execCommand('copy');
        input.remove();
        return copied ? Promise.resolve() : Promise.reject(new Error('Copy command failed'));
    }

    copyButton.addEventListener('click', function () {
        copyLabel.textContent = 'Copying…';
        var copyPromise = navigator.clipboard && navigator.clipboard.writeText
            ? navigator.clipboard.writeText(window.location.href).catch(function () {
                return fallbackCopy(window.location.href);
            })
            : fallbackCopy(window.location.href);
        copyPromise.then(function () {
            copyLabel.textContent = 'Link copied!';
        }).catch(function () {
            copyLabel.textContent = 'Unable to copy link';
        });
    });
}());
</script>
