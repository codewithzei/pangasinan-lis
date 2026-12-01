<?php
$searchTabs = ['All', 'Ordinances', 'Resolutions', 'SP Members', 'Committees', 'Sessions', 'Public Pages'];
$documentCount = count($searchResults['documents']);
$memberCount = count($searchResults['members']);
$committeeCount = count($searchResults['committees']);
$sessionCount = count($searchResults['sessions']);
$pageCount = count($searchResults['pages']);
$ordinanceCount = count(array_filter(
    $searchResults['documents'],
    static fn(array $document): bool => stripos((string) ($document['document_type_name'] ?? ''), 'ordinance') !== false
));
$resolutionCount = count(array_filter(
    $searchResults['documents'],
    static fn(array $document): bool => stripos((string) ($document['document_type_name'] ?? ''), 'resolution') !== false
        || ($document['document_type_name'] ?? '') === 'City/Municipal Budget'
));
$displayDocuments = $searchResults['documents'];
if ($selectedType === 'Ordinances') {
    $displayDocuments = array_values(array_filter(
        $displayDocuments,
        static fn(array $document): bool => stripos((string) ($document['document_type_name'] ?? ''), 'ordinance') !== false
    ));
} elseif ($selectedType === 'Resolutions') {
    $displayDocuments = array_values(array_filter(
        $displayDocuments,
        static fn(array $document): bool => stripos((string) ($document['document_type_name'] ?? ''), 'resolution') !== false
            || ($document['document_type_name'] ?? '') === 'City/Municipal Budget'
    ));
}
$tabCounts = [
    'All' => $documentCount + $memberCount + $committeeCount + $sessionCount + $pageCount,
    'Ordinances' => $ordinanceCount,
    'Resolutions' => $resolutionCount,
    'SP Members' => $memberCount,
    'Committees' => $committeeCount,
    'Sessions' => $sessionCount,
    'Public Pages' => $pageCount,
];
?>

<section class="portal-hero text-white py-8 sm:py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="mb-3 text-sm text-blue-100">
            <a href="<?= BASE_URL ?>/public/portal" class="font-medium text-white hover:text-blue-100">Home</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <span aria-current="page" class="text-white">Search</span>
        </nav>
        <h1 class="font-serif text-3xl font-bold text-white sm:text-4xl">Search PLIS</h1>
        <form method="GET" action="<?= BASE_URL ?>/public/portal/search" class="mt-5 flex flex-col gap-3 sm:flex-row">
            <label class="relative block min-w-0 flex-1">
                <span class="sr-only">Search all public information</span>
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                <input type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="Search all public information"
                       class="w-full rounded-lg border border-slate-300 py-3 pl-11 pr-4 text-slate-800 focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
            </label>
            <?php if ($selectedType !== 'All'): ?>
                <input type="hidden" name="type" value="<?= htmlspecialchars($selectedType, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <button type="submit" class="rounded-lg bg-blue-900 px-6 py-3 font-semibold text-white hover:bg-blue-800">Search</button>
        </form>
        <?php if (!empty($isMockData)): ?>
            <p class="mt-3 max-w-3xl rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-950">
                Sample legislative documents and session data are shown for interface demonstration only; they are not official records or current schedules.
            </p>
        <?php endif; ?>

        <nav aria-label="Search result types" class="mt-6 flex gap-2 overflow-x-auto border-b border-white/30">
            <?php foreach ($searchTabs as $tab): ?>
                <a href="<?= BASE_URL ?>/public/portal/search?<?= http_build_query(['q' => $query, 'type' => $tab]) ?>"
                   <?= $selectedType === $tab ? 'aria-current="page"' : '' ?>
                   class="shrink-0 border-b-2 px-3 py-3 text-sm font-semibold <?= $selectedType === $tab ? 'border-white text-white' : 'border-transparent text-blue-100 hover:text-white' ?>">
                    <?= htmlspecialchars($tab, ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($query !== ''): ?>
                        <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-blue-950"><?= (int) $tabCounts[$tab] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</section>

<section class="bg-slate-50 py-8 sm:py-10">
    <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
        <?php if ($query === ''): ?>
            <div class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center">
                <i class="fa-solid fa-magnifying-glass mb-4 text-3xl text-blue-800" aria-hidden="true"></i>
                <h2 class="font-serif text-xl font-bold text-blue-950">Search public information</h2>
                <p class="mt-2 text-sm text-slate-600">Search documents, members, committees, sessions, and public information pages.</p>
            </div>
        <?php else: ?>
            <p class="text-sm text-slate-600">
                Results for <strong class="text-slate-900">“<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>”</strong>
            </p>

            <?php if (in_array($selectedType, ['All', 'Ordinances', 'Resolutions'], true)): ?>
                <section aria-labelledby="search-documents-heading">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h2 id="search-documents-heading" class="font-serif text-xl font-bold text-blue-950">Legislative Documents</h2>
                        <a href="<?= BASE_URL ?>/public/portal/documents?search=<?= rawurlencode($query) ?>" class="text-sm font-semibold text-blue-800 hover:text-blue-950">View all documents</a>
                    </div>
                    <?php if ($displayDocuments): ?>
                        <div class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                            <?php foreach ($displayDocuments as $document): ?>
                                <?php
                                $mockId = $document['mock_id'] ?? '';
                                $documentUrl = $mockId !== ''
                                    ? BASE_URL . '/public/portal/documents/view?sample=' . rawurlencode((string) $mockId)
                                    : BASE_URL . '/public/portal/documents/view?id=' . (int) $document['id'];
                                ?>
                                <article class="p-5">
                                    <a href="<?= htmlspecialchars($documentUrl, ENT_QUOTES, 'UTF-8') ?>" class="font-semibold leading-relaxed text-blue-950 hover:text-blue-700">
                                        <?= htmlspecialchars((string) $document['subject_matter'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                    <p class="mt-1 text-sm text-slate-600">
                                        <?= htmlspecialchars((string) $document['document_type_name'], ENT_QUOTES, 'UTF-8') ?>
                                        · <?= htmlspecialchars((string) $document['approved_no'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($document['date_approved'])): ?>
                                            · <?= date('M j, Y', strtotime((string) $document['date_approved'])) ?>
                                        <?php endif; ?>
                                    </p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">No matching legislative documents.</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if (in_array($selectedType, ['All', 'SP Members'], true)): ?>
                <section aria-labelledby="search-members-heading">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h2 id="search-members-heading" class="font-serif text-xl font-bold text-blue-950">SP Members</h2>
                        <a href="<?= BASE_URL ?>/public/portal/members?search=<?= rawurlencode($query) ?>" class="text-sm font-semibold text-blue-800 hover:text-blue-950">View all members</a>
                    </div>
                    <?php if ($searchResults['members']): ?>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <?php foreach ($searchResults['members'] as $member): ?>
                                <?php $fullName = trim(implode(' ', array_filter([$member['first_name'], !empty($member['middle_name']) ? mb_substr($member['middle_name'], 0, 1) . '.' : '', $member['last_name'], $member['suffix'] ?? '']))); ?>
                                <a href="<?= BASE_URL ?>/public/portal/members/profile?id=<?= (int) $member['sp_member_id'] ?>"
                                   class="rounded-xl border border-slate-200 bg-white p-5 hover:border-blue-300 hover:shadow-sm">
                                    <span class="font-semibold text-blue-950">Hon. <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="mt-1 block text-sm text-slate-600"><?= htmlspecialchars((string) $member['position'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if (!empty($member['district_name'])): ?>
                                        <span class="mt-2 block text-xs text-slate-500"><?= htmlspecialchars((string) $member['district_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">No matching current SP members.</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if (in_array($selectedType, ['All', 'Committees'], true)): ?>
                <section aria-labelledby="search-committees-heading">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h2 id="search-committees-heading" class="font-serif text-xl font-bold text-blue-950">Committees</h2>
                        <a href="<?= BASE_URL ?>/public/portal/committees" class="text-sm font-semibold text-blue-800 hover:text-blue-950">View all committees</a>
                    </div>
                    <?php if ($searchResults['committees']): ?>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <?php foreach ($searchResults['committees'] as $committee): ?>
                                <a href="<?= BASE_URL ?>/public/portal/committees"
                                   class="rounded-xl border border-slate-200 bg-white p-5 hover:border-blue-300 hover:shadow-sm">
                                    <span class="font-semibold text-blue-950"><?= htmlspecialchars($committee['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="mt-2 block text-sm leading-relaxed text-slate-600"><?= htmlspecialchars((string) ($committee['description'] ?? 'No description available.'), ENT_QUOTES, 'UTF-8') ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">No matching committees.</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if (in_array($selectedType, ['All', 'Sessions'], true)): ?>
                <section aria-labelledby="search-sessions-heading">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h2 id="search-sessions-heading" class="font-serif text-xl font-bold text-blue-950">Sessions</h2>
                        <a href="<?= BASE_URL ?>/public/portal/sessions" class="text-sm font-semibold text-blue-800 hover:text-blue-950">View session schedule</a>
                    </div>
                    <p class="mb-3 text-xs text-slate-500">Prototype session entries are sample data and are not current official schedules.</p>
                    <?php if ($searchResults['sessions']): ?>
                        <div class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                            <?php foreach ($searchResults['sessions'] as $session): ?>
                                <article class="p-5">
                                    <a href="<?= BASE_URL ?>/public/portal/sessions#<?= rawurlencode((string) $session['id']) ?>" class="font-semibold text-blue-950 hover:text-blue-700"><?= htmlspecialchars($session['title'], ENT_QUOTES, 'UTF-8') ?></a>
                                    <p class="mt-1 text-sm text-slate-600"><?= date('M j, Y', strtotime($session['date'])) ?> · <?= htmlspecialchars($session['kind'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($session['venue'], ENT_QUOTES, 'UTF-8') ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">No matching session records.</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if (in_array($selectedType, ['All', 'Public Pages'], true)): ?>
                <section aria-labelledby="search-pages-heading">
                    <h2 id="search-pages-heading" class="mb-3 font-serif text-xl font-bold text-blue-950">Public Pages</h2>
                    <?php if ($searchResults['pages']): ?>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <?php foreach ($searchResults['pages'] as $publicPage): ?>
                                <a href="<?= htmlspecialchars($publicPage['url'], ENT_QUOTES, 'UTF-8') ?>"
                                   class="rounded-xl border border-slate-200 bg-white p-5 hover:border-blue-300 hover:shadow-sm">
                                    <span class="font-semibold text-blue-950"><?= htmlspecialchars($publicPage['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="mt-2 block text-sm leading-relaxed text-slate-600"><?= htmlspecialchars($publicPage['description'], ENT_QUOTES, 'UTF-8') ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">No matching public pages.</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
