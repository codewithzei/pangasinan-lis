<?php
$baseUrl = BASE_URL . '/public/portal/documents';
$filters = [
    'search' => $search,
    'type_name' => $typeName,
    'year' => $year,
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
    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-6 px-4 sm:px-6 lg:grid-cols-[15rem_minmax(0,1fr)] lg:px-8">
        <aside class="h-fit rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="document-categories">
            <h2 id="document-categories" class="font-serif text-lg font-bold text-blue-950">Categories</h2>
            <ul class="mt-4 space-y-1">
                <?php foreach ($categoryLinks as $categoryLink): ?>
                    <?php
                    $isSelected = $categoryLink['type'] === ''
                        ? $typeName === '' && $category === ''
                        : strcasecmp($typeName, $categoryLink['type']) === 0;
                    $categoryQuery = $filterQuery;
                    unset($categoryQuery['type_name']);
                    if ($categoryLink['type'] !== '') {
                        $categoryQuery['type_name'] = $categoryLink['type'];
                    }
                    ?>
                    <li>
                        <a href="<?= htmlspecialchars($baseUrl . ($categoryQuery ? '?' . http_build_query($categoryQuery) : ''), ENT_QUOTES, 'UTF-8') ?>"
                           class="flex items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm <?= $isSelected ? 'bg-blue-50 font-semibold text-blue-900' : 'text-slate-700 hover:bg-slate-50' ?>">
                            <span><?= htmlspecialchars($categoryLink['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600"><?= (int) $categoryLink['count'] ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="mt-5 flex gap-2 border-t border-slate-100 pt-4 text-xs leading-relaxed text-slate-500">
                <i class="fa-solid fa-circle-info mt-0.5 text-blue-700" aria-hidden="true"></i>
                <span><?= !empty($isMockData)
                    ? 'Sample entries are for interface demonstration only and are not official records.'
                    : 'Only approved, finalized and publicly authorized documents appear in this library.' ?></span>
            </p>
        </aside>

        <div class="min-w-0">
            <form method="GET" action="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <?php if ($category !== ''): ?>
                    <input type="hidden" name="category" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-[minmax(0,1fr)_auto]">
                    <label class="relative block">
                        <span class="sr-only">Search by title or subject</span>
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                        <input type="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="Search by title, subject or keyword"
                               class="w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-3 text-sm text-slate-800 focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                    </label>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                        Search
                    </button>
                </div>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <label class="text-xs font-medium text-slate-600">
                        <span class="mb-1 block">Document type</span>
                        <select name="type_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                            <option value="">All types</option>
                            <?php foreach ($documentTypes as $documentType): ?>
                                <option value="<?= htmlspecialchars((string) $documentType, ENT_QUOTES, 'UTF-8') ?>" <?= strcasecmp($typeName, (string) $documentType) === 0 ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $documentType, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="text-xs font-medium text-slate-600">
                        <span class="mb-1 block">Year</span>
                        <select name="year" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                            <option value="">All years</option>
                            <?php foreach ($years as $availableYear): ?>
                                <option value="<?= htmlspecialchars((string) $availableYear, ENT_QUOTES, 'UTF-8') ?>" <?= (string) $year === (string) $availableYear ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $availableYear, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="text-xs font-medium text-slate-600">
                        <span class="mb-1 block">Document number</span>
                        <input type="search" name="number" value="<?= htmlspecialchars($number, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 2024-018"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                    </label>
                    <label class="text-xs font-medium text-slate-600">
                        <span class="mb-1 block">Subject</span>
                        <select name="subject" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                            <option value="">All subjects</option>
                            <?php foreach ($subjects as $availableSubject): ?>
                                <option value="<?= htmlspecialchars($availableSubject, ENT_QUOTES, 'UTF-8') ?>" <?= $subject === $availableSubject ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($availableSubject, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <?php if ($filterQuery): ?>
                    <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" class="mt-4 inline-flex text-sm font-semibold text-blue-800 hover:text-blue-950">Clear filters</a>
                <?php endif; ?>
            </form>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-2 text-sm text-slate-600">
                <p>Showing <strong class="text-slate-900"><?= $firstResult ?>–<?= $lastResult ?></strong> of <strong class="text-slate-900"><?= (int) $totalRecords ?></strong> documents</p>
                <?php if ($totalPages > 1): ?>
                    <p>Page <strong><?= (int) $page ?></strong> of <strong><?= (int) $totalPages ?></strong></p>
                <?php endif; ?>
            </div>

            <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Document No.</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Document Title / Subject</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Document Type</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Date Approved</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <?php if (empty($documents)): ?>
                                <tr>
                                    <td colspan="5" class="px-4 py-12 text-center text-slate-600">
                                        <i class="fa-regular fa-folder-open mb-3 block text-2xl text-slate-400" aria-hidden="true"></i>
                                        No documents match these filters.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($documents as $document): ?>
                                <?php
                                $mockId = $document['mock_id'] ?? '';
                                $detailUrl = $mockId !== ''
                                    ? BASE_URL . '/public/portal/documents/view?sample=' . rawurlencode((string) $mockId)
                                    : BASE_URL . '/public/portal/documents/view?id=' . (int) $document['id'];
                                $documentType = (string) ($document['document_type_name'] ?? 'Other Legislative Document');
                                ?>
                                <tr class="align-top text-slate-700 hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-4 py-4 font-semibold text-blue-900"><?= htmlspecialchars((string) $document['approved_no'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-4 py-4">
                                        <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="font-semibold leading-snug text-slate-900 hover:text-blue-800">
                                            <?= htmlspecialchars((string) $document['subject_matter'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <?php $documentSubject = $document['subject'] ?? $document['tags'] ?? ''; ?>
                                        <?php if ($documentSubject !== ''): ?>
                                            <p class="mt-1 text-xs text-slate-500"><?= htmlspecialchars((string) $documentSubject, ENT_QUOTES, 'UTF-8') ?></p>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-800"><?= htmlspecialchars($documentType, ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4"><?= date('M j, Y', strtotime((string) $document['date_approved'])) ?></td>
                                    <td class="whitespace-nowrap px-4 py-4">
                                        <div class="flex items-center gap-2">
                                            <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                                <i class="fa-regular fa-eye" aria-hidden="true"></i>View
                                            </a>
                                            <?php if ($mockId !== ''): ?>
                                                <?php if (!empty($document['attachment'])): ?>
                                                    <a href="<?= BASE_URL ?>/public/portal/sample-download?document=<?= rawurlencode((string) $mockId) ?>" class="inline-flex items-center gap-1.5 rounded-md bg-blue-900 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-800">
                                                        <i class="fa-regular fa-file-pdf" aria-hidden="true"></i>PDF
                                                    </a>
                                                <?php else: ?>
                                                    <span title="No public attachment for this record" class="text-xs text-slate-400">PDF not yet available</span>
                                                <?php endif; ?>
                                            <?php elseif (!empty($document['attachment_id'])): ?>
                                                <a href="<?= BASE_URL ?>/public/portal/download-attachment?id=<?= (int) $document['attachment_id'] ?>" class="inline-flex items-center gap-1.5 rounded-md bg-blue-900 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-800">
                                                    <i class="fa-regular fa-file-pdf" aria-hidden="true"></i>PDF
                                                </a>
                                            <?php else: ?>
                                                <span title="No public attachment for this record" class="text-xs text-slate-400">PDF not yet available</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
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
    </div>
</section>
