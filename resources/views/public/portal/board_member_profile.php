<?php
$photoUrl = BASE_URL . '/public/' . $officialMember['image_path'];
$displayName = (string) $officialMember['display_name'];
$honorific = ($officialMember['membership_type'] ?? '') === 'secretariat' ? 'Atty.' : 'Hon.';
$initials = mb_strtoupper(mb_substr((string) $officialMember['first_name'], 0, 1) . mb_substr((string) $officialMember['last_name'], 0, 1));
?>

<section class="portal-hero py-8 text-white sm:py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="mb-5 text-sm text-blue-100">
            <a href="<?= BASE_URL ?>/public/portal" class="font-medium text-white hover:text-blue-100">Home</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <a href="<?= BASE_URL ?>/public/portal/members" class="font-medium text-white hover:text-blue-100">SP Members</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <span aria-current="page" class="text-white"><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></span>
        </nav>
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
            <?php if (!empty($officialMember['image_path'])): ?>
                <img
                    src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>"
                    alt="Portrait of <?= htmlspecialchars($honorific . ' ' . $displayName, ENT_QUOTES, 'UTF-8') ?>"
                    class="h-96 w-full max-w-xs shrink-0 rounded-2xl border-4 border-white/30 bg-slate-100 object-contain shadow-lg"
                />
            <?php else: ?>
                <div class="flex h-96 w-full max-w-xs shrink-0 items-center justify-center rounded-2xl border-4 border-white/30 bg-slate-100 text-5xl font-bold text-slate-400 shadow-lg">
                    <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-blue-100">Sangguniang Panlalawigan</p>
                <h1 class="mt-1 font-serif text-3xl font-bold text-white sm:text-4xl"><?= htmlspecialchars($honorific . ' ' . $displayName, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="mt-2 text-blue-100"><?= htmlspecialchars((string) $officialMember['position'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php if (!empty($officialMember['district_name'])): ?>
                    <p class="mt-1 text-blue-100"><?= htmlspecialchars($officialMember['district_name'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php elseif (!empty($officialMember['representation'])): ?>
                    <p class="mt-1 text-blue-100"><?= htmlspecialchars($officialMember['representation'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="bg-slate-50 py-8 sm:py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="font-serif text-xl font-bold text-blue-950">Personal Information</h2>
            <dl class="mt-6 grid gap-5 border-t border-slate-100 pt-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Full name</dt>
                    <dd class="mt-1 font-semibold text-slate-900"><?= htmlspecialchars($honorific . ' ' . $displayName, ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Position</dt>
                    <dd class="mt-1 font-semibold text-slate-900"><?= htmlspecialchars((string) $officialMember['position'], ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <?php if (!empty($officialMember['district_name'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">District</dt>
                        <dd class="mt-1 font-semibold text-slate-900"><?= htmlspecialchars($officialMember['district_name'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                <?php elseif (!empty($officialMember['representation'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Representation</dt>
                        <dd class="mt-1 font-semibold text-slate-900"><?= htmlspecialchars($officialMember['representation'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </article>
        <?php if (!empty($officialMember['biography'])): ?>
            <article class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="font-serif text-xl font-bold text-blue-950">Profile</h2>
                <?php foreach ($officialMember['biography'] as $paragraph): ?>
                    <p class="mt-3 leading-relaxed text-slate-700"><?= htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </article>
        <?php endif; ?>
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <?php if (!empty($officialMember['education'])): ?>
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="font-serif text-xl font-bold text-blue-950">Education</h2>
                    <ul class="mt-4 list-outside list-disc space-y-2 pl-5 text-slate-700">
                        <?php foreach ($officialMember['education'] as $item): ?>
                            <li><?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            <?php endif; ?>
            <?php if (!empty($officialMember['experience'])): ?>
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="font-serif text-xl font-bold text-blue-950">Public Service and Experience</h2>
                    <?php foreach ($officialMember['experience'] as $category => $items): ?>
                        <h3 class="mt-4 text-sm font-bold text-blue-900"><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></h3>
                        <ul class="mt-2 list-outside list-disc space-y-2 pl-5 text-base text-slate-700">
                            <?php foreach ($items as $item): ?>
                                <li><?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endforeach; ?>
                </article>
            <?php endif; ?>
            <?php if (!empty($officialMember['committees'])): ?>
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                    <h2 class="font-serif text-xl font-bold text-blue-950">Committee Assignments</h2>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        <?php foreach ($officialMember['committees'] as $role => $committees): ?>
                            <div>
                                <h3 class="text-sm font-bold text-blue-900"><?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?></h3>
                                <ul class="mt-2 list-outside list-disc space-y-2 pl-5 text-base text-slate-700">
                                    <?php foreach ($committees as $committee): ?>
                                        <li><?= htmlspecialchars($committee, ENT_QUOTES, 'UTF-8') ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endif; ?>
        </div>
        <a href="<?= BASE_URL ?>/public/portal/members" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-blue-800 hover:text-blue-950">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Back to SP Members
        </a>
    </div>
</section>
