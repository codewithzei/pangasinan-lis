<!-- Hero Section -->
<section class="hero-gradient official-seal py-10 text-white sm:py-8">
    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl">
            <p class="mb-4 text-sm font-semibold text-blue-100 sm:text-base">
                Sangguniang Panlalawigan of Pangasinan
            </p>
            <h1 class="mb-5 max-w-3xl font-serif text-3xl font-bold leading-tight tracking-tight sm:text-4xl lg:text-5xl">
                Pangasinan Legislative<br class="hidden sm:block"> Information System
            </h1>
            <p class="mb-8 max-w-xl text-base leading-relaxed text-blue-100 sm:text-lg">
                Promoting transparency and accessibility through public access to legislative information.
            </p>
            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                <a href="<?= BASE_URL ?>/public/portal/documents"
                   class="portal-cta-primary inline-flex w-full items-center justify-center gap-2 rounded-lg px-5 py-3 font-semibold shadow-lg transition-all hover:shadow-xl sm:w-auto">
                    Explore Legislative Documents
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
                <a href="<?= BASE_URL ?>/public/portal/members"
                   class="portal-cta-outline inline-flex w-full items-center justify-center gap-2 rounded-lg border px-5 py-3 font-semibold transition-colors sm:w-auto">
                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                    Meet the SP Members
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Existing content continues... -->
<section class="relative z-10 -mt-8 bg-transparent pb-8 sm:-mt-10 sm:pb-10" aria-label="Quick access">
    <div class="mx-auto max-w-7xl px-4 pb-4 sm:px-6 lg:px-8">
        <h2 class="font-serif text-xl font-bold text-blue-950 sm:text-2xl">Quick access</h2>
    </div>
    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-4 px-4 sm:grid-cols-2 sm:px-6 xl:grid-cols-4 lg:px-8">
        <a href="<?= BASE_URL ?>/public/portal/documents"
           class="card-hover group flex min-h-36 flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-md">
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-sm font-medium text-slate-700">Total Approved Documents</h2>
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-700 text-white">
                    <i class="fa-solid fa-building-columns" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-3xl font-bold leading-none text-slate-950"><?= number_format((int) $stats['documents_count']) ?></p>
            <p class="mt-2 text-xs text-slate-500">Published since 2019</p>
        </a>

        <a href="<?= BASE_URL ?>/public/portal/documents?category=ordinance"
           class="card-hover group flex min-h-36 flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-md">
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-sm font-medium text-slate-700">Approved Ordinances</h2>
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                    <i class="fa-solid fa-gavel" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-3xl font-bold leading-none text-slate-950"><?= number_format((int) $stats['ordinances_count']) ?></p>
            <p class="mt-2 text-xs text-slate-500">Local laws enacted by the SP</p>
        </a>

        <a href="<?= BASE_URL ?>/public/portal/documents?category=resolution"
           class="card-hover group flex min-h-36 flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-md">
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-sm font-medium text-slate-700">Approved Resolutions</h2>
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                    <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-3xl font-bold leading-none text-slate-950"><?= number_format((int) $stats['resolutions_count']) ?></p>
            <p class="mt-2 text-xs text-slate-500">Formal positions and approvals</p>
        </a>

        <a href="<?= BASE_URL ?>/public/portal/documents"
           class="card-hover group flex min-h-36 flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-md">
            <div class="flex items-start justify-between gap-3">
                <h2 class="text-sm font-medium text-slate-700">Approved This Year</h2>
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                    <i class="fa-regular fa-calendar-days" aria-hidden="true"></i>
                </span>
            </div>
            <p class="mt-3 text-3xl font-bold leading-none text-slate-950"><?= number_format((int) ($stats['approved_this_year'] ?? 0)) ?></p>
            <p class="mt-2 text-xs text-slate-500"><?= !empty($isMockData) ? 'January 1 – March 18, 2026' : 'January 1 – ' . date('F j, Y') ?></p>
        </a>
    </div>
</section>

<section class="bg-gray-50 py-12 sm:py-16">
    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-6 px-4 sm:px-6 md:grid-cols-2 lg:px-8">
        <div>
            <h2 class="mb-3 font-serif text-2xl font-bold text-blue-950 sm:text-3xl">About PLIS</h2>
            <a href="<?= BASE_URL ?>/public/portal/about"
               class="inline-flex items-center gap-2 text-sm font-semibold text-blue-800 hover:text-blue-950">
                Learn more about the system
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
        <div class="space-y-4 leading-relaxed text-slate-600">
            <p>
                The Pangasinan Legislative Information System is the digital platform of the Sangguniang Panlalawigan of Pangasinan for public access to its legislative records.
                Here, citizens can read and download approved provincial ordinances, resolutions, appropriation measures, and other publicly releasable documents.
            </p>
            <p>
                You can also learn about the members of the Sangguniang Panlalawigan, the committees they serve on, the measures they have authored, and the schedule and published records of regular and special sessions.
            </p>
        </div>
    </div>
</section>

<section id="latest-updates" class="bg-white py-12 sm:py-16">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 items-start">
            <div>
                <div class="mb-5 flex flex-wrap items-end justify-between gap-4 border-b border-slate-200 pb-4">
                    <div>
                        <h2 class="font-serif text-2xl font-bold text-blue-950 sm:text-3xl">Latest Legislative Updates</h2>
                        <p class="mt-1 text-sm text-slate-500"><?= !empty($isMockData) ? 'Sample legislative documents for the prototype' : 'Recently approved and published documents' ?></p>
                        <?php if (!empty($isMockData)): ?>
                            <p class="mt-3 max-w-2xl rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-950">
                                Prototype sample records and session details only. These are not official government publications or current schedules.
                            </p>
                        <?php endif; ?>
                    </div>
                    <a href="<?= BASE_URL ?>/public/portal/documents"
                       class="inline-flex items-center gap-2 text-sm font-semibold text-blue-800 hover:text-blue-950">
                        View all documents
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                <?php if (!empty($latestDocuments)): ?>
                    <div class="overflow-hidden rounded-xl border border-blue-100 bg-white shadow-sm">
                        <?php foreach ($latestDocuments as $document): ?>
                            <?php
                            $description = trim(strip_tags((string) ($document['description'] ?? '')));
                            $descriptionPreview = mb_substr($description, 0, 220);
                            $documentType = (string) ($document['document_type_name'] ?? 'Legislative record');
                            $typeLabel = stripos($documentType, 'resolution') !== false ? 'Resolution' : 'Ordinance';
                            $detailUrl = !empty($document['mock_id'])
                                ? BASE_URL . '/public/portal/documents/view?sample=' . rawurlencode((string) $document['mock_id'])
                                : BASE_URL . '/public/portal/documents/view?id=' . (int) $document['id']
                                    . (($document['record_source'] ?? '') === 'workflow' ? '&source=workflow' : '');
                            ?>
                            <article class="grid gap-4 border-b border-blue-100 px-5 py-5 last:border-b-0 sm:px-6 lg:grid-cols-[minmax(0,1fr)_8.5rem] lg:gap-6">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-semibold text-blue-700"><?= htmlspecialchars((string) $document['approved_no'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="rounded-full bg-blue-700 px-2.5 py-1 font-semibold text-white"><?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="inline-flex items-center gap-1 rounded-full border border-blue-200 px-2.5 py-1 font-medium text-blue-700">
                                            <i class="fa-regular fa-circle-check" aria-hidden="true"></i>Approved
                                        </span>
                                    </div>
                                    <h3 class="mt-2 text-base font-bold leading-snug text-slate-900">
                                        <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-blue-800">
                                            <?= htmlspecialchars((string) $document['subject_matter'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </h3>
                                    <?php if ($description !== ''): ?>
                                        <p class="mt-1 line-clamp-2 text-sm leading-relaxed text-slate-600">
                                            <?= htmlspecialchars($descriptionPreview, ENT_QUOTES, 'UTF-8') ?><?= mb_strlen($description) > 220 ? '…' : '' ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="flex items-center justify-between gap-4 lg:flex-col lg:items-end lg:justify-start">
                                    <p class="text-left lg:text-right">
                                        <span class="block text-xs text-slate-500">Date approved</span>
                                        <time class="text-sm font-semibold text-slate-800" datetime="<?= htmlspecialchars((string) $document['date_approved'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= date('M j, Y', strtotime((string) $document['date_approved'])) ?>
                                        </time>
                                    </p>
                                    <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>"
                                       class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 transition hover:bg-blue-50">
                                        View Details <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-5">
                        <p class="text-sm text-slate-600">No public legislative updates are currently available.</p>
                        <a href="<?= BASE_URL ?>/public/portal/documents"
                           class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-blue-800 hover:text-blue-950">
                            Browse public records
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
