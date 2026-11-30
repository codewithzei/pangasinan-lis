<?php
$caseStats = $caseStats ?? [];
$caseCards = [
    [
        'label' => 'Active Cases',
        'count' => (int) ($caseStats['active_cases'] ?? 0),
        'note' => 'Open committee workflow',
        'url' => BASE_URL . '/committee/cases',
        'style' => 'bg-blue-500',
    ],
    [
        'label' => 'Needs Details',
        'count' => (int) ($caseStats['details_pending'] ?? 0),
        'note' => 'Complete case information',
        'url' => BASE_URL . '/committee/cases?details_pending=1',
        'style' => 'bg-amber-500',
    ],
];
?>
<section>
    <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-primary">At a glance</p>
            <h2 class="mt-1 text-xl font-semibold text-gray-900">Case activity</h2>
        </div>
        <p class="text-xs text-gray-500">Active and incomplete case records</p>
    </div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2" aria-label="Case overview">
        <?php foreach ($caseCards as $card): ?>
            <a href="<?= htmlspecialchars($card['url']) ?>"
               class="group relative overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition
                      hover:border-gray-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-primary/30">
                <span class="absolute inset-x-0 top-0 h-1 <?= htmlspecialchars($card['style']) ?>"></span>
                <p class="text-sm text-gray-500"><?= htmlspecialchars($card['label']) ?></p>
                <p class="mt-2 text-3xl font-bold tabular-nums text-gray-900"><?= number_format($card['count']) ?></p>
                <p class="mt-3 text-[11px] text-gray-400"><?= htmlspecialchars($card['note']) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>
