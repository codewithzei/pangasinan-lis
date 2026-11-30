<?php
$sessionBase = BASE_URL . '/public/portal/sessions';
$listUrl = $sessionBase . '?' . http_build_query(['filter' => $filter, 'view' => 'list']);
$calendarUrl = $sessionBase . '?' . http_build_query(['filter' => $filter, 'view' => 'calendar', 'month' => $month]);
?>

<section class="portal-hero text-white py-8 sm:py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="mb-3 text-sm text-blue-100">
            <a href="<?= BASE_URL ?>/public/portal" class="font-medium text-white hover:text-blue-100">Home</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <span aria-current="page" class="text-white">Sessions</span>
        </nav>
        <h1 class="font-serif text-3xl font-bold text-white sm:text-4xl">Sessions</h1>
        <p class="mt-2 max-w-3xl text-blue-100">View the schedule and sample public records of regular and special sessions.</p>
        <p class="mt-3 flex max-w-4xl gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-950">
            <i class="fa-solid fa-circle-info mt-0.5" aria-hidden="true"></i>
            Prototype schedule and files are sample data for interface demonstration only. Confirm current dates and official records with the Sangguniang Panlalawigan.
        </p>
    </div>
</section>

<section class="bg-slate-50 py-8 sm:py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="font-serif text-2xl font-bold text-blue-950">Session Schedule</h2>
                <nav aria-label="Filter sessions" class="mt-4 flex flex-wrap gap-2">
                    <?php foreach (['All', 'Regular', 'Special'] as $sessionFilter): ?>
                        <a href="<?= $sessionBase ?>?<?= http_build_query(['filter' => $sessionFilter, 'view' => $view, 'month' => $month]) ?>"
                           <?= $filter === $sessionFilter ? 'aria-current="page"' : '' ?>
                           class="rounded-full px-4 py-2 text-sm font-semibold <?= $filter === $sessionFilter ? 'bg-blue-900 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-blue-50' ?>">
                            <?= htmlspecialchars($sessionFilter, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <div class="inline-flex rounded-lg border border-slate-300 bg-white p-1" aria-label="Session view">
                <a href="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>" <?= $view === 'list' ? 'aria-current="page"' : '' ?>
                   class="rounded-md px-3 py-2 text-sm font-semibold <?= $view === 'list' ? 'bg-blue-900 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
                    <i class="fa-solid fa-list mr-1.5" aria-hidden="true"></i>List
                </a>
                <a href="<?= htmlspecialchars($calendarUrl, ENT_QUOTES, 'UTF-8') ?>" <?= $view === 'calendar' ? 'aria-current="page"' : '' ?>
                   class="rounded-md px-3 py-2 text-sm font-semibold <?= $view === 'calendar' ? 'bg-blue-900 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
                    <i class="fa-regular fa-calendar-days mr-1.5" aria-hidden="true"></i>Calendar
                </a>
            </div>
        </div>

        <?php if ($view === 'calendar'): ?>
            <section aria-label="Session calendar for <?= htmlspecialchars($monthDate->format('F Y'), ENT_QUOTES, 'UTF-8') ?>" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-4 sm:px-6">
                    <a href="<?= $sessionBase ?>?<?= http_build_query(['filter' => $filter, 'view' => 'calendar', 'month' => $previousMonth]) ?>"
                       aria-label="Previous month" class="rounded-lg border border-slate-300 px-3 py-2 text-slate-700 hover:bg-slate-50">
                        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                    </a>
                    <h3 class="font-serif text-xl font-bold text-blue-950"><?= htmlspecialchars($monthDate->format('F Y'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <a href="<?= $sessionBase ?>?<?= http_build_query(['filter' => $filter, 'view' => 'calendar', 'month' => $nextMonth]) ?>"
                       aria-label="Next month" class="rounded-lg border border-slate-300 px-3 py-2 text-slate-700 hover:bg-slate-50">
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-xs font-semibold uppercase tracking-wide text-slate-600">
                    <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday): ?>
                        <div class="px-1 py-3"><?= $weekday ?></div>
                    <?php endforeach; ?>
                </div>
                <div class="grid grid-cols-7">
                    <?php for ($blank = 1; $blank < $firstWeekday; $blank++): ?>
                        <div class="min-h-24 border-b border-r border-slate-100 bg-slate-50/60 p-2 sm:min-h-32"></div>
                    <?php endfor; ?>
                    <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
                        <?php
                        $dateKey = $monthDate->format('Y-m-') . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
                        $daySessions = array_values(array_filter(
                            $sessionsByDate[$dateKey] ?? [],
                            static fn(array $session): bool => $filter === 'All' || $session['kind'] === $filter
                        ));
                        ?>
                        <div class="min-h-24 border-b border-r border-slate-100 p-1.5 sm:min-h-32 sm:p-2">
                            <span class="text-xs font-semibold text-slate-600"><?= $day ?></span>
                            <div class="mt-1 space-y-1">
                                <?php foreach ($daySessions as $daySession): ?>
                                    <a href="<?= $sessionBase ?>#<?= rawurlencode((string) $daySession['id']) ?>"
                                       class="block rounded bg-blue-100 px-1.5 py-1 text-[10px] leading-tight text-blue-950 hover:bg-blue-200 sm:text-xs">
                                        <?= htmlspecialchars($daySession['kind'], ENT_QUOTES, 'UTF-8') ?>
                                        <span class="hidden sm:inline"> · <?= htmlspecialchars($daySession['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endfor; ?>
                    <?php
                    $usedCells = $firstWeekday - 1 + $daysInMonth;
                    $trailingCells = (7 - ($usedCells % 7)) % 7;
                    for ($blank = 0; $blank < $trailingCells; $blank++):
                    ?>
                        <div class="min-h-24 border-b border-r border-slate-100 bg-slate-50/60 p-2 sm:min-h-32"></div>
                    <?php endfor; ?>
                </div>
            </section>
            <p class="mt-3 text-xs text-slate-500">Select a session date to view its record and available sample materials.</p>
        <?php else: ?>
            <?php if (empty($sessions)): ?>
                <div class="rounded-xl border border-slate-200 bg-white p-10 text-center text-slate-600">No sessions are available for this filter.</div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($sessions as $session): ?>
                        <?php
                        $hasMaterials = !empty($session['agenda']) || !empty($session['minutes']) || !empty($session['journal']);
                        ?>
                        <article id="<?= htmlspecialchars($session['id'], ENT_QUOTES, 'UTF-8') ?>" class="scroll-mt-40 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-900"><?= htmlspecialchars($session['kind'], ENT_QUOTES, 'UTF-8') ?> Session</span>
                                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs text-slate-600"><?= !empty($session['minutes']) ? 'Session record available' : 'Schedule sample' ?></span>
                                    </div>
                                    <h3 class="mt-3 font-serif text-xl font-bold text-blue-950"><?= htmlspecialchars($session['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                    <dl class="mt-3 grid gap-2 text-sm text-slate-600 sm:grid-cols-2">
                                        <div><dt class="sr-only">Date and time</dt><dd><i class="fa-regular fa-calendar mr-2 text-blue-800" aria-hidden="true"></i><?= date('F j, Y', strtotime($session['date'])) ?> · <?= htmlspecialchars($session['time'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                                        <div><dt class="sr-only">Format</dt><dd><i class="fa-solid fa-users mr-2 text-blue-800" aria-hidden="true"></i><?= htmlspecialchars($session['mode'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                                        <div class="sm:col-span-2"><dt class="sr-only">Venue</dt><dd><i class="fa-solid fa-location-dot mr-2 text-blue-800" aria-hidden="true"></i><?= htmlspecialchars($session['venue'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                                    </dl>
                                    <?php if (!empty($session['agenda'])): ?>
                                        <details class="mt-4">
                                            <summary class="cursor-pointer text-sm font-semibold text-blue-800 hover:text-blue-950">View agenda</summary>
                                            <ol class="mt-2 list-inside list-decimal space-y-1 text-sm text-slate-600">
                                                <?php foreach ($session['agenda'] as $agendaItem): ?>
                                                    <li><?= htmlspecialchars($agendaItem, ENT_QUOTES, 'UTF-8') ?></li>
                                                <?php endforeach; ?>
                                            </ol>
                                        </details>
                                    <?php endif; ?>
                                </div>
                                <?php if ($hasMaterials): ?>
                                    <div class="flex flex-wrap gap-2 md:max-w-56 md:justify-end">
                                        <?php if (!empty($session['agenda'])): ?>
                                            <a href="<?= BASE_URL ?>/public/portal/session-download?session=<?= rawurlencode($session['id']) ?>&type=agenda" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                <i class="fa-regular fa-file-lines" aria-hidden="true"></i>Agenda
                                            </a>
                                        <?php endif; ?>
                                        <?php foreach (['minutes' => 'Minutes', 'journal' => 'Journal'] as $materialType => $materialLabel): ?>
                                            <?php if (!empty($session[$materialType])): ?>
                                                <a href="<?= BASE_URL ?>/public/portal/session-download?session=<?= rawurlencode($session['id']) ?>&type=<?= $materialType ?>" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                    <i class="fa-regular fa-file-pdf" aria-hidden="true"></i><?= $materialLabel ?>
                                                </a>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <p class="mt-4 text-xs leading-relaxed text-slate-500">Demo entries marked as samples are not official session schedules or records.</p>
        <?php endif; ?>
    </div>
</section>
