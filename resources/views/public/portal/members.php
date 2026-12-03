<?php
$membersUrl = BASE_URL . '/public/portal/members';
$memberFilterParams = [];
if (($search ?? '') !== '') {
    $memberFilterParams['search'] = $search;
}
if (($position ?? '') !== '') {
    $memberFilterParams['position'] = $position;
}

$getMemberName = static function (array $member): string {
    if (isset($member['display_name'])) {
        return (string) $member['display_name'];
    }

    return trim(
        $member['first_name'] . ' ' .
        (!empty($member['middle_name']) ? $member['middle_name'] . ' ' : '') .
        $member['last_name'] .
        (!empty($member['suffix']) ? ' ' . $member['suffix'] : '')
    );
};
$getProfileUrl = static function (array $member) use ($membersUrl): string {
    return $membersUrl . '/profile?official=' . rawurlencode((string) $member['profile_slug']);
};
?>

<section class="portal-hero text-white">
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-8 sm:py-12">
        <nav class="mb-4 flex items-center gap-2 text-sm text-blue-200" aria-label="Breadcrumb">
            <a href="<?= BASE_URL ?>/public/portal" class="transition-colors hover:text-white">Home</a>
            <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
            <span class="font-medium text-white" aria-current="page">SP Members</span>
        </nav>
        <p class="mb-2 text-sm font-bold uppercase tracking-[0.16em] text-blue-200">Provincial Board</p>
        <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">Sangguniang Panlalawigan Members</h1>
        <p class="mt-3 max-w-3xl text-base leading-relaxed text-blue-100 sm:text-lg">
            Meet the members of the provincial legislature of Pangasinan.
        </p>
    </div>
</section>

<main class="bg-slate-50">
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-8 sm:py-10">
        <?php if (!empty($viceGovernor)): ?>
            <?php $viceGovernorName = $getMemberName($viceGovernor); ?>
            <section aria-labelledby="vice-governor-heading" class="mb-10">
                <h2 id="vice-governor-heading" class="mb-4 text-xl font-bold text-blue-900 sm:text-2xl">
                    Vice Governor &amp; Presiding Officer
                </h2>
                <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="grid md:grid-cols-[320px_minmax(0,1fr)]">
                        <div class="relative flex h-96 items-center justify-center bg-slate-100">
                            <?php if (!empty($viceGovernor['photo_path'])): ?>
                                <?php
                                $photoPath = str_replace('\\', '/', trim((string) $viceGovernor['photo_path']));
                                $photoPath = preg_replace('#^(?:public/)+#i', '', ltrim($photoPath, '/'));
                                $photoUrl = BASE_URL . '/public/' . $photoPath;
                                ?>
                                <img
                                    src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($viceGovernorName, ENT_QUOTES, 'UTF-8') ?>"
                                    class="absolute inset-0 h-full w-full object-cover object-top"
                                />
                            <?php else: ?>
                                <i class="fa-solid fa-user text-7xl text-blue-200" aria-hidden="true"></i>
                            <?php endif; ?>
                            <?php if (!empty($viceGovernor['photo_path'])): ?>
                                <span class="absolute bottom-3 left-3 rounded bg-white/90 px-2.5 py-1 text-xs font-medium text-slate-600">
                                    Official photo
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="flex flex-col justify-center p-6 sm:p-8">
                            <p class="text-sm font-bold uppercase tracking-[0.12em] text-blue-700">
                                <?= htmlspecialchars($viceGovernor['position'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <h3 class="mt-2 text-2xl font-bold leading-tight text-blue-950 sm:text-3xl">
                                Hon. <?= htmlspecialchars($viceGovernorName, ENT_QUOTES, 'UTF-8') ?>
                            </h3>
                            <?php if (!empty($viceGovernor['district_name'])): ?>
                                <p class="mt-2 text-sm font-medium text-slate-600">
                                    <?= htmlspecialchars($viceGovernor['district_name'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($viceGovernor['biography'][0])): ?>
                                <p class="mt-4 max-w-2xl leading-relaxed text-slate-600">
                                    <?= htmlspecialchars((string) $viceGovernor['biography'][0], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            <?php else: ?>
                                <p class="mt-4 max-w-2xl leading-relaxed text-slate-600">
                                    Presides over sessions of the Sangguniang Panlalawigan.
                                </p>
                            <?php endif; ?>
                            <a
                                href="<?= htmlspecialchars($getProfileUrl($viceGovernor), ENT_QUOTES, 'UTF-8') ?>"
                                class="mt-5 inline-flex w-fit items-center gap-2 rounded-lg bg-blue-900 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-950">
                                View Profile <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </article>
            </section>
        <?php endif; ?>

        <?php if (!empty($secretariatMembers)): ?>
            <section aria-labelledby="secretariat-heading" class="mb-10">
                <h2 id="secretariat-heading" class="mb-4 text-xl font-bold text-blue-900 sm:text-2xl">
                    Sangguniang Panlalawigan Secretariat
                </h2>
                <div class="space-y-5">
                    <?php foreach ($secretariatMembers as $member): ?>
                        <?php
                        $fullName = $getMemberName($member);
                        $photoUrl = '';
                        if (!empty($member['image_path'])) {
                            $photoPath = str_replace('\\', '/', trim((string) $member['image_path']));
                            $photoPath = preg_replace('#^(?:public/)+#i', '', ltrim($photoPath, '/'));
                            $photoUrl = BASE_URL . '/public/' . $photoPath;
                        }
                        ?>
                        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                            <div class="grid md:grid-cols-[320px_minmax(0,1fr)]">
                                <div class="relative flex h-96 items-center justify-center bg-slate-100">
                                    <?php if ($photoUrl !== ''): ?>
                                        <img
                                            src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>"
                                            alt="Portrait of Atty. <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>"
                                            class="absolute inset-0 h-full w-full object-cover object-top"
                                            loading="lazy"
                                            decoding="async"
                                        />
                                    <?php else: ?>
                                        <div class="text-slate-400">
                                            <i class="fa-solid fa-user text-7xl" aria-hidden="true"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex flex-col justify-center p-6 sm:p-8">
                                    <p class="text-sm font-bold uppercase tracking-[0.12em] text-blue-700">
                                        <?= htmlspecialchars($member['position'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <h3 class="mt-2 text-2xl font-bold leading-tight text-blue-950 sm:text-3xl">
                                        Atty. <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>
                                    </h3>
                                    <?php if (!empty($member['biography'][0])): ?>
                                        <p class="mt-3 max-w-2xl leading-relaxed text-slate-600">
                                            <?= htmlspecialchars((string) $member['biography'][0], ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                    <?php endif; ?>
                                    <a
                                        href="<?= htmlspecialchars($getProfileUrl($member), ENT_QUOTES, 'UTF-8') ?>"
                                        class="mt-5 inline-flex w-fit items-center gap-2 rounded-lg bg-blue-900 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-950">
                                        View Profile <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section id="regular-members" class="scroll-mt-32" aria-labelledby="regular-members-heading">
            <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <h2 id="regular-members-heading" class="text-xl font-bold text-blue-900 sm:text-2xl">
                    Board Members
                </h2>
                <form method="GET" action="<?= htmlspecialchars($membersUrl, ENT_QUOTES, 'UTF-8') ?>" class="w-full sm:max-w-sm">
                    <?php if (!empty($districtId) && $districtId !== 'ex-officio'): ?>
                        <input type="hidden" name="district" value="<?= (int) $districtId ?>" />
                    <?php endif; ?>
                    <?php if (($position ?? '') !== ''): ?>
                        <input type="hidden" name="position" value="<?= htmlspecialchars($position, ENT_QUOTES, 'UTF-8') ?>" />
                    <?php endif; ?>
                    <label class="sr-only" for="member-search">Search members by name</label>
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                        <input
                            id="member-search"
                            type="search"
                            name="search"
                            value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Search by name..."
                            class="w-full rounded-full border border-slate-300 bg-white py-3 pl-11 pr-4 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-700 focus:ring-2 focus:ring-blue-100"
                        />
                    </div>
                    <button type="submit" class="sr-only">Search</button>
                </form>
            </div>

            <nav class="mb-7 flex flex-nowrap gap-2 overflow-x-auto pb-2 sm:flex-wrap sm:overflow-visible" aria-label="Filter members by district">
                <?php
                $allDistrictUrl = $membersUrl;
                if (!empty($memberFilterParams)) {
                    $allDistrictUrl .= '?' . http_build_query($memberFilterParams);
                }
                ?>
                <a
                    href="<?= htmlspecialchars($allDistrictUrl . '#regular-members', ENT_QUOTES, 'UTF-8') ?>"
                    class="inline-flex shrink-0 items-center rounded-full px-4 py-2 text-sm font-semibold transition-colors <?= empty($districtId) ? 'bg-blue-900 text-white' : 'bg-white text-blue-950 ring-1 ring-slate-200 hover:bg-blue-50' ?>"
                    <?= empty($districtId) ? 'aria-current="page"' : '' ?>>
                    All Districts
                </a>
                <?php foreach ($districts as $district): ?>
                    <?php
                    $districtParams = $memberFilterParams;
                    $districtParams['district'] = $district['id'];
                    $districtUrl = $membersUrl . '?' . http_build_query($districtParams) . '#regular-members';
                    $isSelectedDistrict = (string) ($districtId ?? '') === (string) $district['id'];
                    ?>
                    <a
                        href="<?= htmlspecialchars($districtUrl, ENT_QUOTES, 'UTF-8') ?>"
                        class="inline-flex shrink-0 items-center rounded-full px-4 py-2 text-sm font-semibold transition-colors <?= $isSelectedDistrict ? 'bg-blue-900 text-white' : 'bg-white text-blue-950 ring-1 ring-slate-200 hover:bg-blue-50' ?>"
                        <?= $isSelectedDistrict ? 'aria-current="page"' : '' ?>>
                        <?= htmlspecialchars($district['name'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if (empty($boardMembers)): ?>
                <div class="rounded-2xl border border-slate-200 bg-white px-6 py-12 text-center">
                    <i class="fa-solid fa-user-slash text-3xl text-blue-200" aria-hidden="true"></i>
                    <h3 class="mt-4 text-lg font-semibold text-blue-950">No members found</h3>
                    <p class="mt-2 text-sm text-slate-600">Try another name or select a different district.</p>
                    <?php if (!empty($search) || !empty($districtId)): ?>
                        <a href="<?= htmlspecialchars($membersUrl, ENT_QUOTES, 'UTF-8') ?>" class="mt-4 inline-flex font-semibold text-blue-800 hover:text-blue-950">
                            Clear filters
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <?php foreach ($boardMembers as $member): ?>
                        <?php
                        $fullName = $getMemberName($member);
                        $photoUrl = BASE_URL . '/public/' . $member['image_path'];
                        ?>
                        <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-shadow hover:shadow-md">
                            <div class="w-full shrink-0 bg-slate-100">
                                <img
                                    src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="Portrait of Hon. <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>"
                                    class="w-full object-contain"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </div>
                            <div class="flex flex-1 flex-col justify-end p-4">
                                <h3 class="text-base font-bold leading-snug text-blue-900">
                                    Hon. <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>
                                </h3>
                                <p class="mt-2 text-sm text-slate-700">
                                    <?= htmlspecialchars($member['position'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <p class="mt-1 text-sm font-medium text-slate-600">
                                    <?= htmlspecialchars($member['district_name'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <a
                                    href="<?= htmlspecialchars($getProfileUrl($member), ENT_QUOTES, 'UTF-8') ?>"
                                    class="mt-4 inline-flex w-fit items-center gap-2 rounded-lg bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-950">
                                    View Profile <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if (!empty($exOfficioMembers)): ?>
            <section id="ex-officio-members" class="mt-10 scroll-mt-32" aria-labelledby="ex-officio-heading">
                <h2 id="ex-officio-heading" class="mb-5 text-xl font-bold text-blue-900 sm:text-2xl">
                    Ex-Officio Members
                </h2>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <?php foreach ($exOfficioMembers as $member): ?>
                        <?php
                        $fullName = $getMemberName($member);
                        $photoUrl = BASE_URL . '/public/' . $member['image_path'];
                        ?>
                        <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-shadow hover:shadow-md">
                            <div class="w-full shrink-0 bg-slate-100">
                                <img
                                    src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="Portrait of Hon. <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>"
                                    class="w-full object-contain"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </div>
                            <div class="flex flex-1 flex-col justify-end p-4">
                                <h3 class="text-base font-bold leading-snug text-blue-900">
                                    Hon. <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>
                                </h3>
                                <p class="mt-2 text-sm text-slate-700">
                                    <?= htmlspecialchars($member['position'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <p class="mt-1 text-sm font-medium text-slate-600">
                                    <?= htmlspecialchars($member['representation'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <a
                                    href="<?= htmlspecialchars($getProfileUrl($member), ENT_QUOTES, 'UTF-8') ?>"
                                    class="mt-4 inline-flex w-fit items-center gap-2 rounded-lg bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-950">
                                    View Profile <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($sectoralRepresentatives)): ?>
            <section id="sectoral-representatives" class="mt-10 scroll-mt-32" aria-labelledby="sectoral-representatives-heading">
                <h2 id="sectoral-representatives-heading" class="mb-5 text-xl font-bold text-blue-900 sm:text-2xl">
                    Sectoral Representatives
                </h2>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <?php foreach ($sectoralRepresentatives as $member): ?>
                        <?php
                        $fullName = $getMemberName($member);
                        $photoUrl = BASE_URL . '/public/' . $member['image_path'];
                        ?>
                        <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-shadow hover:shadow-md">
                            <div class="w-full shrink-0 bg-slate-100">
                                <img
                                    src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="Portrait of Hon. <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>"
                                    class="w-full object-contain"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </div>
                            <div class="flex flex-1 flex-col justify-end p-4">
                                <h3 class="text-base font-bold leading-snug text-blue-900">
                                    Hon. <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>
                                </h3>
                                <p class="mt-2 text-sm text-slate-700">
                                    <?= htmlspecialchars($member['position'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <?php if (!empty($member['representation'])): ?>
                                    <p class="mt-1 text-sm font-medium text-slate-600">
                                        <?= htmlspecialchars($member['representation'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                <?php endif; ?>
                                <a
                                    href="<?= htmlspecialchars($getProfileUrl($member), ENT_QUOTES, 'UTF-8') ?>"
                                    class="mt-4 inline-flex w-fit items-center gap-2 rounded-lg bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-950">
                                    View Profile <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($otherMembers)): ?>
            <section id="other-members" class="mt-10 scroll-mt-32" aria-labelledby="other-members-heading">
                <h2 id="other-members-heading" class="mb-5 text-xl font-bold text-blue-900 sm:text-2xl">
                    Other Members
                </h2>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <?php foreach ($otherMembers as $member): ?>
                        <?php $fullName = $getMemberName($member); ?>
                        <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-shadow hover:shadow-md">
                            <div class="w-full shrink-0 bg-slate-100">
                                <?php if (!empty($member['image_path'])): ?>
                                    <img
                                        src="<?= htmlspecialchars(BASE_URL . '/public/' . $member['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="Portrait of <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>"
                                        class="w-full object-contain"
                                        loading="lazy"
                                        decoding="async"
                                    />
                                <?php else: ?>
                                    <div class="flex h-96 items-center justify-center text-slate-400">
                                        <i class="fa-solid fa-user text-7xl" aria-hidden="true"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="flex flex-1 flex-col justify-end p-4">
                                <h3 class="text-base font-bold leading-snug text-blue-900">
                                    <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>
                                </h3>
                                <p class="mt-2 text-sm text-slate-700">
                                    <?= htmlspecialchars($member['position'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <a
                                    href="<?= htmlspecialchars($getProfileUrl($member), ENT_QUOTES, 'UTF-8') ?>"
                                    class="mt-4 inline-flex w-fit items-center gap-2 rounded-lg bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-950">
                                    View Profile <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>
