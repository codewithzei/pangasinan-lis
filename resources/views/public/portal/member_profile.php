<?php
$profileBase = BASE_URL . '/public/portal/members/profile?id=' . (int) $member['sp_member_id'];
$photoPath = str_replace('\\', '/', trim((string) ($member['photo_path'] ?? '')));
$photoPath = preg_replace('#^(?:public/)+#i', '', ltrim($photoPath, '/'));
$photoUrl = BASE_URL . '/public/' . $photoPath;
$initials = mb_strtoupper(mb_substr((string) $member['first_name'], 0, 1) . mb_substr((string) $member['last_name'], 0, 1));
$showPublicContact = stripos((string) $member['position'], 'vice governor') === false;
$tabs = [
    'profile' => 'Profile',
    'committees' => 'Committee Assignments',
    'measures' => 'Measures Authored',
];
?>

<section class="portal-hero text-white py-8 sm:py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="mb-5 text-sm text-blue-100">
            <a href="<?= BASE_URL ?>/public/portal" class="font-medium text-white hover:text-blue-100">Home</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <a href="<?= BASE_URL ?>/public/portal/members" class="font-medium text-white hover:text-blue-100">SP Members</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <span aria-current="page" class="text-white"><?= htmlspecialchars($memberFullName, ENT_QUOTES, 'UTF-8') ?></span>
        </nav>
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
            <?php if (!empty($member['photo_path'])): ?>
                <img src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Portrait of Hon. <?= htmlspecialchars($memberFullName, ENT_QUOTES, 'UTF-8') ?>" class="h-96 w-full max-w-xs shrink-0 rounded-2xl border-4 border-white/30 bg-slate-100 object-contain shadow-lg" onerror="this.onerror=null;this.style.display='none';this.nextElementSibling.style.display='flex';">
                <div class="hidden h-96 w-full max-w-xs shrink-0 items-center justify-center rounded-2xl bg-blue-900 text-5xl font-bold text-white shadow-lg"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></div>
            <?php else: ?>
                <div class="flex h-96 w-full max-w-xs shrink-0 items-center justify-center rounded-2xl bg-blue-900 text-5xl font-bold text-white shadow-lg"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-blue-100">Sangguniang Panlalawigan Member</p>
                <h1 class="mt-1 font-serif text-3xl font-bold text-white sm:text-4xl">Hon. <?= htmlspecialchars($memberFullName, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="mt-2 text-blue-100"><?= htmlspecialchars((string) $member['position'], ENT_QUOTES, 'UTF-8') ?><?= !empty($member['district_name']) ? ' · ' . htmlspecialchars((string) $member['district_name'], ENT_QUOTES, 'UTF-8') : '' ?></p>
            </div>
        </div>
    </div>
</section>

<section class="bg-slate-50 py-8 sm:py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav aria-label="Member information tabs" class="flex gap-2 overflow-x-auto border-b border-slate-200">
            <?php foreach ($tabs as $tabKey => $tabLabel): ?>
                <a href="<?= htmlspecialchars($profileBase . '&tab=' . rawurlencode($tabKey), ENT_QUOTES, 'UTF-8') ?>"
                   <?= $selectedTab === $tabKey ? 'aria-current="page"' : '' ?>
                   class="shrink-0 border-b-2 px-4 py-3 text-sm font-semibold <?= $selectedTab === $tabKey ? 'border-blue-900 text-blue-950' : 'border-transparent text-slate-600 hover:text-blue-900' ?>">
                    <?= htmlspecialchars($tabLabel, ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($tabKey === 'measures'): ?><span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs"><?= count($authoredRecords) ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($selectedTab === 'profile'): ?>
            <div class="mt-6 <?= $showPublicContact ? 'grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]' : '' ?>">
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="font-serif text-xl font-bold text-blue-950">Member profile</h2>
                    <p class="mt-3 leading-relaxed text-slate-700">This public profile displays the active member information available in the Pangasinan Legislative Information System.</p>
                    <dl class="mt-6 grid gap-5 border-t border-slate-100 pt-5 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Position</dt>
                            <dd class="mt-1 font-semibold text-slate-900"><?= htmlspecialchars((string) $member['position'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">District</dt>
                            <dd class="mt-1 font-semibold text-slate-900"><?= htmlspecialchars((string) ($member['district_name'] ?: 'Ex-Officio / not assigned'), ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                    </dl>
                </article>
                <?php if ($showPublicContact): ?>
                    <aside class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h2 class="font-serif text-lg font-bold text-blue-950">Public contact</h2>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">For inquiries, please contact the Sangguniang Panlalawigan office.</p>
                        <a href="<?= BASE_URL ?>/public/portal/contact" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-blue-800 hover:text-blue-950">
                            Contact the office <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </aside>
                <?php endif; ?>
            </div>
        <?php elseif ($selectedTab === 'committees'): ?>
            <div class="mt-6 rounded-xl border border-slate-200 bg-white p-8 text-center">
                <i class="fa-solid fa-sitemap mb-3 text-2xl text-slate-400" aria-hidden="true"></i>
                <h2 class="font-serif text-xl font-bold text-blue-950">Committee assignments</h2>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-slate-600">Committee assignment records are not available in the public data currently connected to this portal.</p>
            </div>
        <?php else: ?>
            <?php if ($authoredRecords): ?>
                <div class="mt-6 divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
                    <?php foreach ($authoredRecords as $record): ?>
                        <article class="p-5">
                            <a href="<?= BASE_URL ?>/public/portal/documents/view?id=<?= (int) $record['id'] ?>" class="font-semibold leading-relaxed text-blue-950 hover:text-blue-700"><?= htmlspecialchars($record['subject_matter'], ENT_QUOTES, 'UTF-8') ?></a>
                            <p class="mt-1 text-sm text-slate-600"><?= htmlspecialchars((string) $record['document_type_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $record['approved_no'], ENT_QUOTES, 'UTF-8') ?> · <?= date('M j, Y', strtotime((string) $record['date_approved'])) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="mt-6 rounded-xl border border-slate-200 bg-white p-8 text-center">
                    <i class="fa-regular fa-file-lines mb-3 text-2xl text-slate-400" aria-hidden="true"></i>
                    <h2 class="font-serif text-xl font-bold text-blue-950">Measures authored</h2>
                    <p class="mt-2 text-sm text-slate-600">No publicly listed authored measures are available for this member.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/public/portal/members" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-blue-800 hover:text-blue-950">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Back to SP Members
        </a>
    </div>
</section>
