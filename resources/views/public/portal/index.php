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

<section class="relative z-10 -mt-8 bg-transparent pb-8 sm:-mt-10 sm:pb-10" aria-label="Quick access">
    <div class="mx-auto max-w-7xl px-4 pb-4 sm:px-6 lg:px-8">
        <h2 class="font-serif text-xl font-bold text-blue-950 sm:text-2xl">Quick access</h2>
    </div>
    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-4 px-4 sm:grid-cols-2 sm:px-6 xl:grid-cols-4 lg:px-8">
        <a href="<?= BASE_URL ?>/public/portal/documents?category=ordinance"
           class="card-hover group rounded-xl border border-slate-200 bg-white p-5 shadow-md">
            <div class="mb-4 inline-flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100 text-blue-800">
                <i class="fa-solid fa-gavel" aria-hidden="true"></i>
            </div>
            <h2 class="mb-2 text-base font-semibold text-blue-950">Provincial Ordinances</h2>
            <p class="mb-4 text-sm leading-relaxed text-slate-600">Browse approved provincial ordinances.</p>
            <div class="flex items-center justify-between text-sm font-medium text-slate-600">
                <span><?= $stats['ordinances_count'] ?> <?= !empty($isMockData) ? 'sample records' : 'published' ?></span>
                <i class="fa-solid fa-arrow-right text-blue-800 transition-transform group-hover:translate-x-1" aria-hidden="true"></i>
            </div>
        </a>

        <a href="<?= BASE_URL ?>/public/portal/documents?category=resolution"
           class="card-hover group rounded-xl border border-slate-200 bg-white p-5 shadow-md">
            <div class="mb-4 inline-flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100 text-blue-800">
                <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
            </div>
            <h2 class="mb-2 text-base font-semibold text-blue-950">Provincial Resolutions</h2>
            <p class="mb-4 text-sm leading-relaxed text-slate-600">View approved provincial resolutions.</p>
            <div class="flex items-center justify-between text-sm font-medium text-slate-600">
                <span><?= $stats['resolutions_count'] ?> <?= !empty($isMockData) ? 'sample records' : 'published' ?></span>
                <i class="fa-solid fa-arrow-right text-blue-800 transition-transform group-hover:translate-x-1" aria-hidden="true"></i>
            </div>
        </a>

        <a href="<?= BASE_URL ?>/public/portal/documents"
           class="card-hover group rounded-xl border border-slate-200 bg-white p-5 shadow-md">
            <div class="mb-4 inline-flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100 text-blue-800">
                <i class="fa-solid fa-folder-open" aria-hidden="true"></i>
            </div>
            <h2 class="mb-2 text-base font-semibold text-blue-950">Legislative Documents</h2>
            <p class="mb-4 text-sm leading-relaxed text-slate-600">Explore all available legislative records.</p>
            <div class="flex items-center justify-between text-sm font-medium text-slate-600">
                <span><?= $stats['documents_count'] ?> <?= !empty($isMockData) ? 'sample records' : 'records' ?></span>
                <i class="fa-solid fa-arrow-right text-blue-800 transition-transform group-hover:translate-x-1" aria-hidden="true"></i>
            </div>
        </a>

        <a href="<?= BASE_URL ?>/public/portal/sessions"
           class="card-hover group rounded-xl border border-slate-200 bg-white p-5 shadow-md">
            <div class="mb-4 inline-flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100 text-blue-800">
                <i class="fa-regular fa-calendar-days" aria-hidden="true"></i>
            </div>
            <h2 class="mb-2 text-base font-semibold text-blue-950">Session Information</h2>
            <p class="mb-4 text-sm leading-relaxed text-slate-600">View public session schedules and records.</p>
            <div class="flex items-center justify-between text-sm font-medium text-slate-600">
                <span><?= (int) ($stats['sessions_count'] ?? 0) ?> sample entries</span>
                <i class="fa-solid fa-arrow-right text-blue-800 transition-transform group-hover:translate-x-1" aria-hidden="true"></i>
            </div>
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
        <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-[minmax(0,1fr)_15rem]">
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
                    <?php
                    $badgeClasses = [
                        'blue' => 'bg-blue-100 text-blue-800',
                        'green' => 'bg-green-100 text-green-800',
                        'yellow' => 'bg-yellow-100 text-yellow-800',
                        'red' => 'bg-red-100 text-red-800',
                        'purple' => 'bg-purple-100 text-purple-800',
                        'pink' => 'bg-pink-100 text-pink-800',
                        'indigo' => 'bg-indigo-100 text-indigo-800',
                        'gray' => 'bg-gray-100 text-gray-700',
                    ];
                    ?>
                    <div class="divide-y divide-slate-200">
                        <?php foreach ($latestDocuments as $document): ?>
                            <?php
                            $badgeColor = $document['document_type_color'] ?? 'gray';
                            $badgeClass = $badgeClasses[$badgeColor] ?? $badgeClasses['gray'];
                            $description = trim(strip_tags((string) ($document['description'] ?? '')));
                            $descriptionPreview = mb_substr($description, 0, 220);
                            $attachmentExtension = strtolower(pathinfo((string) ($document['attachment_file_name'] ?? ''), PATHINFO_EXTENSION));
                            $detailUrl = !empty($document['mock_id'])
                                ? BASE_URL . '/public/portal/documents/view?sample=' . rawurlencode((string) $document['mock_id'])
                                : BASE_URL . '/public/portal/documents/view?id=' . (int) $document['id'];
                            ?>
                            <article class="py-5 first:pt-1 last:pb-1">
                                <div class="mb-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                                    <span class="rounded-full px-2 py-1 font-semibold <?= $badgeClass ?>">
                                        <?= htmlspecialchars((string) ($document['document_type_name'] ?? 'Legislative record'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="font-semibold text-slate-700">
                                        <?= htmlspecialchars((string) $document['approved_no'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="text-slate-500">
                                        Approved <?= date('F j, Y', strtotime((string) $document['date_approved'])) ?>
                                    </span>
                                </div>
                                <h3 class="mb-2 text-base font-bold leading-snug text-slate-900">
                                    <?= htmlspecialchars((string) $document['subject_matter'], ENT_QUOTES, 'UTF-8') ?>
                                </h3>
                                <?php if ($description !== ''): ?>
                                    <p class="mb-3 text-sm leading-relaxed text-slate-600">
                                        <?= htmlspecialchars($descriptionPreview, ENT_QUOTES, 'UTF-8') ?><?= mb_strlen($description) > 220 ? '…' : '' ?>
                                    </p>
                                <?php endif; ?>
                                <div class="flex flex-wrap gap-2">
                                    <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>"
                                       class="inline-flex items-center gap-2 rounded-md bg-blue-900 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                                        View Details
                                    </a>
                                    <?php if (!empty($document['attachment_id'])): ?>
                                        <a href="<?= BASE_URL ?>/public/portal/download-attachment?id=<?= (int) $document['attachment_id'] ?>"
                                           class="inline-flex items-center gap-2 rounded-md border border-slate-200 px-3 py-2 text-xs font-semibold text-blue-900 hover:bg-blue-50">
                                            <i class="fa-solid fa-download" aria-hidden="true"></i>
                                            <?= $attachmentExtension === 'pdf' ? 'Download PDF' : 'Download File' ?>
                                        </a>
                                    <?php elseif (!empty($document['mock_id']) && !empty($document['attachment_file_name'])): ?>
                                        <a href="<?= BASE_URL ?>/public/portal/sample-download?document=<?= rawurlencode((string) $document['mock_id']) ?>"
                                           class="inline-flex items-center gap-2 rounded-md border border-slate-200 px-3 py-2 text-xs font-semibold text-blue-900 hover:bg-blue-50">
                                            <i class="fa-solid fa-download" aria-hidden="true"></i>
                                            Download PDF
                                        </a>
                                    <?php endif; ?>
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

            <aside id="session-information" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="font-serif text-xl font-bold text-blue-950">Next session <span class="text-sm font-normal text-slate-500">(sample)</span></h2>
                <?php if (!empty($nextSession)): ?>
                    <p class="mt-3 text-sm font-semibold text-blue-800"><?= htmlspecialchars($nextSession['title'], ENT_QUOTES, 'UTF-8') ?></p>
                    <dl class="mt-4 space-y-3 text-sm text-slate-600">
                        <div class="flex items-start gap-2">
                            <dt class="sr-only">Date and time</dt>
                            <dd><i class="fa-regular fa-calendar mr-2 text-blue-800" aria-hidden="true"></i><?= date('F j, Y', strtotime((string) $nextSession['date'])) ?> · <?= htmlspecialchars($nextSession['time'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div class="flex items-start gap-2">
                            <dt class="sr-only">Location</dt>
                            <dd><i class="fa-solid fa-location-dot mr-2 text-blue-800" aria-hidden="true"></i><?= htmlspecialchars($nextSession['venue'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div class="flex items-start gap-2">
                            <dt class="sr-only">Type and format</dt>
                            <dd><i class="fa-solid fa-users mr-2 text-blue-800" aria-hidden="true"></i><?= htmlspecialchars($nextSession['kind'], ENT_QUOTES, 'UTF-8') ?> Session · <?= htmlspecialchars($nextSession['mode'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                    </dl>
                <?php else: ?>
                    <p class="mt-3 text-sm text-slate-600">Public session details are not currently available in this portal.</p>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/public/portal/sessions"
                   class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-md bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                    View session schedule
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
                <p class="mt-4 text-xs leading-relaxed text-slate-500">Sample schedule for interface demonstration. Confirm current public session details with the Sangguniang Panlalawigan.</p>
            </aside>
        </div>
    </div>
</section>
