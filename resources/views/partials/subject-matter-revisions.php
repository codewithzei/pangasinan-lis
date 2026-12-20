<?php

if (!isset($subjectMatterDocumentId)) {
    $subjectMatterDocumentId = (int)($document['id'] ?? $document['document_id'] ?? $case['document_id'] ?? 0);
}

$subjectMatterRevisions = [];
if ($subjectMatterDocumentId > 0) {
    require_once dirname(__DIR__, 3) . '/app/services/SubjectMatterRevisionService.php';
    $subjectMatterRevisions = (new SubjectMatterRevisionService())->revisions($subjectMatterDocumentId);
}

if ($subjectMatterRevisions === []) {
    return;
}
?>

<section class="col-span-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm"
         aria-labelledby="subject-matter-revisions-title">
    <div class="border-b border-gray-100 px-5 py-4 sm:px-6">
        <div class="min-w-0">
            <h2 id="subject-matter-revisions-title" class="text-base font-semibold text-gray-900">Subject Matter Revisions</h2>
            <p class="mt-0.5 text-xs text-gray-500">Accountability trail for subject matter changes</p>
        </div>
    </div>

    <div class="p-5 sm:p-6">
        <ol class="space-y-5">
            <?php foreach ($subjectMatterRevisions as $revision): ?>
                <?php
                $revisionSource = (string)$revision['source'];
                $isInitialComparison = str_contains($revisionSource, 'Initial-to-current');
                $changedAt = !empty($revision['changed_at'])
                    ? date('M j, Y - g:i A', strtotime((string)$revision['changed_at']))
                    : 'Date not recorded';
                ?>
                <li class="relative">
                    <div class="min-w-0 overflow-hidden rounded-xl border border-gray-200 bg-white">
                        <div class="flex flex-col gap-2 border-b border-gray-100 bg-gray-50/60 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="<?= $isInitialComparison ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-indigo-50 text-indigo-700 ring-indigo-200' ?> inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset">
                                    <?= htmlspecialchars($revisionSource) ?>
                                </span>
                                <span class="text-xs font-medium text-gray-700"><?= htmlspecialchars((string)$revision['changed_by']) ?></span>
                            </div>
                            <time class="text-xs text-gray-500"><?= $changedAt ?></time>
                        </div>
                        <div class="grid gap-px bg-gray-200 md:grid-cols-2">
                            <div class="bg-white p-4">
                                <div class="mb-2 flex items-center gap-2">
                                    <span class="h-2 w-2 rounded-full bg-rose-400"></span>
                                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-gray-500">Old subject matter</p>
                                </div>
                                <p class="whitespace-pre-wrap break-words text-sm leading-6 text-gray-800"><?= htmlspecialchars((string)$revision['old']) ?></p>
                            </div>
                            <div class="bg-white p-4">
                                <div class="mb-2 flex items-center gap-2">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-gray-500">New subject matter</p>
                                </div>
                                <p class="whitespace-pre-wrap break-words text-sm leading-6 text-gray-900"><?= htmlspecialchars((string)$revision['new']) ?></p>
                            </div>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
