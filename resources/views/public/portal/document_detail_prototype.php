<?php $downloadUrl = BASE_URL . '/public/portal/sample-download?document=' . rawurlencode((string) $document['mock_id']); ?>

<section class="portal-hero text-white py-8 sm:py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="mb-3 text-sm text-blue-100">
            <a href="<?= BASE_URL ?>/public/portal" class="font-medium text-white hover:text-blue-100">Home</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <a href="<?= BASE_URL ?>/public/portal/documents" class="font-medium text-white hover:text-blue-100">Legislative Documents</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <span aria-current="page" class="text-white">Document details</span>
        </nav>
        <p class="text-sm font-semibold text-blue-100"><?= htmlspecialchars($document['document_type_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <h1 class="mt-2 max-w-4xl font-serif text-2xl font-bold leading-tight text-white sm:text-4xl"><?= htmlspecialchars($document['subject_matter'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="mt-3 text-sm text-blue-100"><?= htmlspecialchars($document['approved_no'], ENT_QUOTES, 'UTF-8') ?> <span class="mx-1">·</span> Approved <?= date('F j, Y', strtotime($document['date_approved'])) ?></p>
        <div class="mt-5 flex flex-wrap gap-3">
            <a href="<?= htmlspecialchars($downloadUrl, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-blue-950 hover:bg-blue-50">
                <i class="fa-solid fa-download" aria-hidden="true"></i>Download sample
            </a>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-lg border border-white/60 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/20">
                <i class="fa-solid fa-print" aria-hidden="true"></i>Print
            </button>
        </div>
    </div>
</section>

<section class="bg-slate-50 py-8 sm:py-10">
    <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_18rem] lg:px-8">
        <article class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-5 sm:p-7">
                <div class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-950">
                    <i class="fa-solid fa-triangle-exclamation mt-0.5" aria-hidden="true"></i>
                    <div>
                        <h2 class="font-semibold">Prototype sample record</h2>
                        <p class="mt-1 text-sm leading-relaxed">This entry and downloadable file are fictional interface-demo content. They are not an official ordinance, resolution, or government publication.</p>
                    </div>
                </div>
            </div>
            <dl class="grid gap-5 border-b border-slate-200 p-5 sm:grid-cols-2 sm:p-7">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Document number</dt>
                    <dd class="mt-1 font-semibold text-slate-900"><?= htmlspecialchars($document['approved_no'], ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Date approved</dt>
                    <dd class="mt-1 font-semibold text-slate-900"><?= date('F j, Y', strtotime($document['date_approved'])) ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Document type</dt>
                    <dd class="mt-1 font-semibold text-slate-900"><?= htmlspecialchars($document['document_type_name'], ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Subject</dt>
                    <dd class="mt-1 font-semibold text-slate-900"><?= htmlspecialchars($document['subject'] ?: 'Not specified', ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
            </dl>
            <div class="border-b border-slate-200 p-5 sm:p-7">
                <h2 class="font-serif text-xl font-bold text-blue-950">Description</h2>
                <p class="mt-3 leading-relaxed text-slate-700"><?= htmlspecialchars($document['description'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="grid gap-5 p-5 sm:grid-cols-2 sm:p-7">
                <div>
                    <h2 class="font-serif text-lg font-bold text-blue-950">Author and co-authors</h2>
                    <p class="mt-2 text-sm text-slate-700"><?= htmlspecialchars($document['author'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if (!empty($document['coauthors'])): ?>
                        <?php foreach ($document['coauthors'] as $coauthor): ?>
                            <p class="mt-1 text-sm text-slate-700"><?= htmlspecialchars($coauthor, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div>
                    <h2 class="font-serif text-lg font-bold text-blue-950">Committee</h2>
                    <p class="mt-2 text-sm text-slate-700"><?= htmlspecialchars($document['committee'] ?: 'Not specified', ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        </article>

        <aside class="space-y-5">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="font-serif text-lg font-bold text-blue-950">Document actions</h2>
                <a href="<?= htmlspecialchars($downloadUrl, ENT_QUOTES, 'UTF-8') ?>" class="mt-4 flex items-center gap-2 rounded-lg bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                    <i class="fa-regular fa-file-pdf" aria-hidden="true"></i>Download sample file
                </a>
                <button type="button" onclick="window.print()" class="mt-2 flex w-full items-center gap-2 rounded-lg border border-slate-300 px-4 py-2.5 text-left text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    <i class="fa-solid fa-print" aria-hidden="true"></i>Print details
                </button>
            </section>
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="font-serif text-lg font-bold text-blue-950">Related records</h2>
                <?php if ($relatedDocuments): ?>
                    <ul class="mt-3 space-y-3">
                        <?php foreach (array_slice($relatedDocuments, 0, 4) as $relatedDocument): ?>
                            <li>
                                <a href="<?= BASE_URL ?>/public/portal/documents/view?sample=<?= rawurlencode((string) $relatedDocument['mock_id']) ?>" class="text-sm font-semibold leading-relaxed text-blue-800 hover:text-blue-950">
                                    <?= htmlspecialchars($relatedDocument['subject_matter'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                                <p class="mt-1 text-xs text-slate-500"><?= htmlspecialchars($relatedDocument['approved_no'], ENT_QUOTES, 'UTF-8') ?></p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="mt-2 text-sm text-slate-600">No related sample records.</p>
                <?php endif; ?>
            </section>
        </aside>
    </div>
</section>
