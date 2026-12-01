<?php
$baseUrl = BASE_URL . '/public/portal/documents';
$filters = [
    'search' => $search,
    'type_name' => $typeName,
    'year' => $year,
    'committee' => $committee,
    'author' => $author,
    'term' => $term,
    'number' => $number,
    'subject' => $subject,
];
$filterQuery = array_filter($filters, static fn($value): bool => $value !== '' && $value !== null);
$categoryLinks = [
    ['label' => 'All documents', 'type' => '', 'count' => $categoryCounts['all']],
    ['label' => 'Provincial Ordinances', 'type' => 'Provincial Ordinance', 'count' => $categoryCounts['provincial-ordinance']],
    ['label' => 'Appropriation Ordinances', 'type' => 'Appropriation Ordinance', 'count' => $categoryCounts['appropriation']],
    ['label' => 'Provincial Resolutions', 'type' => 'Provincial Resolution', 'count' => $categoryCounts['provincial-resolution']],
    ['label' => 'City/Municipal Budgets', 'type' => 'City/Municipal Budget', 'count' => $categoryCounts['municipal-budget']],
    ['label' => 'Other Documents', 'type' => 'Other Legislative Document', 'count' => $categoryCounts['other']],
];
$subjects = [
    'Agriculture and Food Security',
    'Appropriations, Ways and Means',
    'Education, Culture and Sports',
    'Environment and Natural Resources',
    'Health and Sanitation',
    'Laws, Rules and Privileges',
    'Peace and Order',
    'Public Works and Infrastructure',
    'Tourism and Trade',
    'Women, Children and Family',
];
$firstResult = $totalRecords > 0 ? ($page - 1) * $perPage + 1 : 0;
$lastResult = min($page * $perPage, $totalRecords);
?>

<section class="portal-hero text-white py-8 sm:py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="mb-3">
            <ol class="flex flex-wrap items-center gap-2 text-sm text-blue-100">
                <li><a href="<?= BASE_URL ?>/public/portal" class="font-medium text-white hover:text-blue-100">Home</a></li>
                <li aria-hidden="true"><i class="fa-solid fa-chevron-right text-xs"></i></li>
                <li aria-current="page" class="text-white">Legislative Documents</li>
            </ol>
        </nav>
        <h1 class="font-serif text-3xl font-bold text-white sm:text-4xl"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="mt-2 max-w-3xl text-base leading-relaxed text-blue-100">
            <?php if ($category === 'ordinance'): ?>
                Browse provincial ordinances, including appropriation ordinances.
            <?php elseif ($category === 'resolution'): ?>
                Browse provincial resolutions and municipal budget approvals.
            <?php elseif (!empty($isMockData)): ?>
                Explore prototype sample legislative records for the Sangguniang Panlalawigan.
            <?php else: ?>
                Search the public library of approved and finalized legislative records of the Sangguniang Panlalawigan.
            <?php endif; ?>
        </p>
        <?php if (!empty($isMockData)): ?>
            <p class="mt-4 flex max-w-3xl gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-950">
                <i class="fa-solid fa-circle-info mt-0.5" aria-hidden="true"></i>
                <span>Showing clearly labeled prototype sample records because no public archived records are available in the connected database.</span>
            </p>
        <?php endif; ?>
    </div>
</section>

<section class="bg-slate-50 py-8 sm:py-10">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="mb-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">Records</p>
                <h2 class="mt-1 text-2xl font-bold text-slate-900">Approved Ordinances and Resolutions</h2>
            </div>

            <form method="GET" action="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-col gap-4 border-b border-slate-200 pb-4 lg:flex-row lg:items-end lg:justify-between">
                    <fieldset class="min-w-0">
                        <legend class="mb-2 text-xs font-medium text-slate-600">Document Type</legend>
                        <div class="inline-flex flex-wrap rounded-lg border border-slate-200 bg-slate-50 p-1">
                            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" class="rounded-md px-4 py-2 text-sm font-semibold <?= $category === '' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-blue-700' ?>">All</a>
                            <a href="<?= htmlspecialchars($baseUrl . '?category=ordinance', ENT_QUOTES, 'UTF-8') ?>" class="rounded-md px-4 py-2 text-sm font-semibold <?= $category === 'ordinance' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-blue-700' ?>">Ordinance</a>
                            <a href="<?= htmlspecialchars($baseUrl . '?category=resolution', ENT_QUOTES, 'UTF-8') ?>" class="rounded-md px-4 py-2 text-sm font-semibold <?= $category === 'resolution' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-blue-700' ?>">Resolution</a>
                        </div>
                    </fieldset>

                    <div class="flex flex-wrap items-end gap-3">
                        <label class="text-xs font-medium text-slate-600">
                            <span class="mb-1 block">Sort By</span>
                            <select name="sort" class="min-w-28 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                                <option value="newest" <?= ($sort ?? 'newest') === 'newest' ? 'selected' : '' ?>>Newest</option>
                                <option value="oldest" <?= ($sort ?? 'newest') === 'oldest' ? 'selected' : '' ?>>Oldest</option>
                            </select>
                        </label>
                        <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                            <i class="fa-solid fa-arrow-rotate-left" aria-hidden="true"></i>Reset Filters
                        </a>
                    </div>
                </div>

                <?php if ($category !== ''): ?>
                    <input type="hidden" name="category" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <label class="text-xs font-medium text-slate-600">
                        <span class="mb-1 block">Legislative Term</span>
                        <select name="term" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                            <option value="">All terms</option>
                            <?php foreach ($terms as $termOption): ?>
                                <option value="<?= (int) $termOption['id'] ?>" <?= (string) $term === (string) $termOption['id'] ? 'selected' : '' ?>><?= htmlspecialchars($termOption['name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="text-xs font-medium text-slate-600">
                        <span class="mb-1 block">Year</span>
                        <select name="year" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                            <option value="">All years</option>
                            <?php foreach ($years as $availableYear): ?>
                                <option value="<?= htmlspecialchars((string) $availableYear, ENT_QUOTES, 'UTF-8') ?>" <?= (string) $year === (string) $availableYear ? 'selected' : '' ?>><?= htmlspecialchars((string) $availableYear, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="text-xs font-medium text-slate-600">
                        <span class="mb-1 block">Committee</span>
                        <select name="committee" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                            <option value="">All committees</option>
                            <?php foreach ($committees as $committeeOption): ?>
                                <option value="<?= htmlspecialchars($committeeOption, ENT_QUOTES, 'UTF-8') ?>" <?= ($committee ?? '') === $committeeOption ? 'selected' : '' ?>><?= htmlspecialchars($committeeOption, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="text-xs font-medium text-slate-600">
                        <span class="mb-1 block">Author (SP Member)</span>
                        <select name="author" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                            <option value="">All members</option>
                            <?php foreach ($authors as $authorOption): ?>
                                <option value="<?= (int) $authorOption['sp_member_id'] ?>" <?= (string) $author === (string) $authorOption['sp_member_id'] ? 'selected' : '' ?>><?= htmlspecialchars($authorOption['full_name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>

                <div class="mt-4 flex justify-end">
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-900 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-900 sm:w-auto">
                        <i class="fa-solid fa-filter" aria-hidden="true"></i>
                        Apply Filters
                    </button>
                </div>
            </form>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-2 text-sm text-slate-600">
                <p>Showing <strong class="text-slate-900"><?= $firstResult ?>–<?= $lastResult ?></strong> of <strong class="text-slate-900"><?= (int) $totalRecords ?></strong> approved documents</p>
                <?php if ($totalPages > 1): ?>
                    <p>Page <strong><?= (int) $page ?></strong> of <strong><?= (int) $totalPages ?></strong></p>
                <?php endif; ?>
            </div>

            <div class="mt-3 overflow-hidden rounded-xl border border-blue-100 bg-white shadow-sm">
                <?php if (empty($documents)): ?>
                    <div class="px-5 py-16 text-center text-sm text-slate-600">
                        <i class="fa-regular fa-folder-open mb-3 block text-2xl text-slate-400" aria-hidden="true"></i>
                        No documents match these filters.
                    </div>
                <?php else: ?>
                    <?php foreach ($documents as $document): ?>
                        <?php
                        $mockId = $document['mock_id'] ?? '';
                        $detailUrl = $mockId !== ''
                            ? BASE_URL . '/public/portal/documents/view?sample=' . rawurlencode((string) $mockId)
                            : BASE_URL . '/public/portal/documents/view?id=' . (int) $document['id']
                                . (($document['record_source'] ?? '') === 'workflow' ? '&source=workflow' : '');
                        $documentType = (string) ($document['document_type_name'] ?? 'Other Legislative Document');
                        $typeLabel = stripos($documentType, 'resolution') !== false ? 'Resolution' : 'Ordinance';
                        $sessionLabel = (string) ($document['session_name'] ?? $document['session'] ?? '');
                        $termLabel = (string) ($document['legislative_term'] ?? '');
                        $authorLabel = trim((string) ($document['author'] ?? ''));
                        $coauthorLabel = trim(implode(', ', $document['coauthors'] ?? []));
                        $committeeLabel = trim((string) ($document['committee'] ?? ''));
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
                                <h2 class="mt-2 text-base font-bold leading-snug text-slate-900">
                                    <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-blue-800">
                                        <?= htmlspecialchars((string) $document['subject_matter'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </h2>
                                <?php $documentDescription = trim((string) ($document['description'] ?? '')); ?>
                                <?php if ($documentDescription !== ''): ?>
                                    <p class="mt-1 line-clamp-2 text-sm leading-relaxed text-slate-600"><?= htmlspecialchars($documentDescription, ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                                <div class="mt-3 grid gap-x-6 gap-y-2 text-xs text-slate-600 sm:grid-cols-2">
                                    <?php if ($authorLabel !== '' || $coauthorLabel !== ''): ?>
                                        <p class="flex min-w-0 items-start gap-2">
                                            <i class="fa-solid fa-users mt-0.5 shrink-0 text-slate-400" aria-hidden="true"></i>
                                            <span class="min-w-0"><?= htmlspecialchars($authorLabel . ($coauthorLabel !== '' ? ' · with ' . $coauthorLabel : ''), ENT_QUOTES, 'UTF-8') ?></span>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($committeeLabel !== ''): ?>
                                        <p class="flex min-w-0 items-start gap-2">
                                            <i class="fa-solid fa-landmark mt-0.5 shrink-0 text-slate-400" aria-hidden="true"></i>
                                            <span class="min-w-0"><?= htmlspecialchars($committeeLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($termLabel !== '' || $sessionLabel !== ''): ?>
                                        <p class="flex min-w-0 items-start gap-2 sm:col-span-2">
                                            <i class="fa-regular fa-calendar-days mt-0.5 shrink-0 text-slate-400" aria-hidden="true"></i>
                                            <span><?= htmlspecialchars(trim($termLabel . ($termLabel !== '' && $sessionLabel !== '' ? ' · ' : '') . $sessionLabel), ENT_QUOTES, 'UTF-8') ?></span>
                                        </p>
                                    <?php endif; ?>
                                </div>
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
                <?php endif; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <?php
                $pageQuery = $filterQuery;
                if ($category !== '') {
                    $pageQuery['category'] = $category;
                }
                ?>
                <nav aria-label="Pagination" class="mt-5 flex items-center justify-center gap-2">
                    <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                        <?php $pageQuery['page'] = $pageNumber; ?>
                        <a href="<?= htmlspecialchars($baseUrl . '?' . http_build_query($pageQuery), ENT_QUOTES, 'UTF-8') ?>"
                           <?= $pageNumber === (int) $page ? 'aria-current="page"' : '' ?>
                           class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border px-3 text-sm font-semibold <?= $pageNumber === (int) $page ? 'border-blue-900 bg-blue-900 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' ?>">
                            <?= $pageNumber ?>
                        </a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
    </div>
</section>
