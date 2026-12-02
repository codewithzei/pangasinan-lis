<?php
$document = $document ?? [];
$firstReading = $firstReading ?? [];
$attachments = $attachments ?? [];
$routes = $routes ?? [];
$assignments = $assignments ?? [];
$pageTitle = $pageTitle ?? 'Communication Details';
$pageSubtitle = $pageSubtitle ?? 'Plenary communication details and history';
$documentId = (int) ($document['id'] ?? 0);
$statusBadgeColor = !empty($document['status_badge_color']) ? $document['status_badge_color'] : '#6B7280';

if (!function_exists('plenaryCommFormatFileSize')) {
    function plenaryCommFormatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024) return number_format($bytes / 1024, 2) . ' KB';
        return $bytes . ' bytes';
    }
}

ob_start();
?>

<div class="detail-page space-y-6">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-5 px-5 py-6 sm:flex-row sm:items-center sm:px-8 sm:py-7">
            <a href="<?= BASE_URL ?>/plenary/communications"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
               aria-label="Back to Plenary Communications">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100">DOCUMENT DETAILS</p>
                <h1 class="mt-1 break-words text-2xl font-bold tracking-tight text-white sm:text-3xl"><?= htmlspecialchars($document['tracking_number'] ?? '') ?></h1>
                <p class="mt-1 break-words text-sm text-blue-100"><?= htmlspecialchars($pageSubtitle) ?></p>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <?php if (!empty($success)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="order-2 flex min-w-0 flex-col gap-6 lg:order-1 lg:col-span-2">
            <?php
            $resubmissionSharedDetailRoute = 'plenary/resubmissions';
            $resubmissionDetailQuery = '&source=plenary%2Fcommunications';
            require __DIR__ . '/../../partials/resubmission-relationship.php';
            ?>

            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-gray-900">Document Information</h2>
                <div class="mt-4 space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-medium text-gray-500">Tracking Number</p>
                            <p class="mt-1 text-sm font-semibold text-gray-900"><?= htmlspecialchars($document['tracking_number'] ?? '—') ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500">Date &amp; Time Received</p>
                            <p class="mt-1 text-sm text-gray-900">
                                <?= !empty($document['date_received']) ? htmlspecialchars(date('F j, Y', strtotime($document['date_received']))) : '—' ?>
                                at <?= !empty($document['time_received']) ? htmlspecialchars(date('g:i A', strtotime($document['time_received']))) : '—' ?>
                            </p>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-gray-500">Subject Matter</p>
                        <p class="mt-1 whitespace-pre-wrap text-sm leading-relaxed text-gray-900"><?= escape_trimmed_text($document['subject_matter'] ?? '—') ?></p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-medium text-gray-500">Document Type</p>
                            <span class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                  style="background-color: <?= htmlspecialchars($document['document_type_badge_color'] ?? '#2563EB') ?>1a; color: <?= htmlspecialchars($document['document_type_badge_color'] ?? '#2563EB') ?>;">
                                <?= htmlspecialchars($document['document_type_name'] ?? '—') ?>
                            </span>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500">Current Status</p>
                            <span class="mt-1 inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                  style="background-color: <?= htmlspecialchars($statusBadgeColor) ?>1a; color: <?= htmlspecialchars($statusBadgeColor) ?>;">
                                <span class="h-1.5 w-1.5 rounded-full" style="background-color: <?= htmlspecialchars($statusBadgeColor) ?>;"></span>
                                <?= htmlspecialchars($document['status'] ?? '—') ?>
                            </span>
                        </div>
                    </div>

                    <?php if (!empty($document['current_phase'])): ?>
                        <div>
                            <p class="text-xs font-medium text-gray-500">Current Phase</p>
                            <span class="mt-1 inline-flex items-center rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-700">
                                <?= htmlspecialchars(ucwords(strtolower(str_replace('_', ' ', $document['current_phase'])))) ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($firstReading['communication_category_name'])): ?>
                        <div>
                            <p class="text-xs font-medium text-gray-500">Communication Category</p>
                            <span class="mt-1 inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                                <?= htmlspecialchars($firstReading['communication_category_name']) ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($document['remarks'])): ?>
                        <div>
                            <p class="text-xs font-medium text-gray-500">Remarks / Notes</p>
                            <p class="mt-1 whitespace-pre-wrap text-sm italic leading-relaxed text-gray-900">&ldquo;<?= escape_trimmed_text($document['remarks']) ?>&rdquo;</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <?php if (!empty($firstReading)): ?>
                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-gray-900">Plenary First Reading</h2>
                    <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-gray-500">Decision</dt>
                            <dd class="mt-1 inline-flex rounded-full bg-cyan-50 px-2.5 py-1 text-xs font-semibold text-cyan-700">
                                <?= htmlspecialchars(ucwords(strtolower(str_replace('_', ' ', $firstReading['decision'] ?? '')))) ?>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-500">Reading Date</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                <?= !empty($firstReading['reading_date']) ? htmlspecialchars(date('F j, Y', strtotime($firstReading['reading_date']))) : '—' ?>
                            </dd>
                        </div>
                        <?php if (!empty($firstReading['performed_by_username'])): ?>
                            <div>
                                <dt class="text-xs font-medium text-gray-500">Recorded By</dt>
                                <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($firstReading['performed_by_username']) ?></dd>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($firstReading['remarks'])): ?>
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-medium text-gray-500">Remarks</dt>
                                <dd class="mt-1 whitespace-pre-wrap text-sm italic text-gray-900">&ldquo;<?= htmlspecialchars($firstReading['remarks'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</dd>
                            </div>
                        <?php endif; ?>
                    </dl>
                </section>
            <?php endif; ?>

            <?php require __DIR__ . '/../../partials/source-information.php'; ?>
            <?php require __DIR__ . '/../../partials/document-action-timeline.php'; ?>
            <?php require __DIR__ . '/../../partials/assignment-history.php'; ?>
        </div>

        <div class="order-1 min-w-0 space-y-6 lg:order-2">
            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-gray-900">Attachments</h2>
                    <span class="inline-flex shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600">
                        <?= count($attachments) ?> file<?= count($attachments) !== 1 ? 's' : '' ?>
                    </span>
                </div>
                <?php if ($attachments === []): ?>
                    <div class="mt-4 rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-8 text-center">
                        <p class="text-sm text-gray-500">No attachments found.</p>
                    </div>
                <?php else: ?>
                    <div class="mt-4 space-y-2">
                        <?php foreach ($attachments as $attachment): ?>
                            <?php
                            $attachmentPath = preg_replace('#^(?:public/)+#i', '', ltrim((string) ($attachment['stored_path'] ?? ''), '/\\')) ?? '';
                            $attachmentUrl = BASE_URL . '/public/' . $attachmentPath;
                            ?>
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3">
                                <div class="min-w-0">
                                    <p class="break-words text-sm font-medium text-gray-900"><?= htmlspecialchars($attachment['file_name'] ?? 'Attachment') ?></p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        <?= htmlspecialchars(plenaryCommFormatFileSize((int) ($attachment['file_size'] ?? 0))) ?>
                                        <?php if (!empty($attachment['phase'])): ?>
                                            &middot; <?= htmlspecialchars(ucwords(strtolower(str_replace('_', ' ', $attachment['phase'])))) ?>
                                        <?php endif; ?>
                                        <?php if (!empty($attachment['created_at'])): ?>
                                            &middot; <?= htmlspecialchars(date('M j, Y', strtotime($attachment['created_at']))) ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <a href="<?= htmlspecialchars($attachmentUrl, ENT_QUOTES, 'UTF-8') ?>"
                                   target="_blank" rel="noopener"
                                   class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary hover:bg-gray-50 hover:text-primary">
                                    Download
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-gray-900">Metadata</h2>
                <div class="mt-4 space-y-3">
                    <div>
                        <p class="text-xs font-medium text-gray-500">Created</p>
                        <p class="mt-1 text-xs text-gray-900">
                            <?= !empty($document['created_at']) ? htmlspecialchars(date('F j, Y g:i A', strtotime($document['created_at']))) : '—' ?>
                            <?php if (!empty($document['created_by_username'])): ?>
                                <span class="block">by <span class="font-medium"><?= htmlspecialchars($document['created_by_username']) ?></span></span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Last Updated</p>
                        <p class="mt-1 text-xs text-gray-900">
                            <?= !empty($document['updated_at']) ? htmlspecialchars(date('F j, Y g:i A', strtotime($document['updated_at']))) : '—' ?>
                            <?php if (!empty($document['updated_by_username'])): ?>
                                <span class="block">by <span class="font-medium"><?= htmlspecialchars($document['updated_by_username']) ?></span></span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php if (!empty($document['finalized_at'])): ?>
                        <div>
                            <p class="text-xs font-medium text-gray-500">Finalized</p>
                            <p class="mt-1 text-xs text-gray-900"><?= htmlspecialchars(date('F j, Y g:i A', strtotime($document['finalized_at']))) ?></p>
                        </div>
                    <?php endif; ?>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Route Count</p>
                        <p class="mt-1 text-xs font-semibold text-gray-900"><?= count($routes) ?> event<?= count($routes) !== 1 ? 's' : '' ?></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500">Attachment Count</p>
                        <p class="mt-1 text-xs font-semibold text-gray-900"><?= count($attachments) ?> file<?= count($attachments) !== 1 ? 's' : '' ?></p>
                    </div>
                </div>
            </section>

        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
