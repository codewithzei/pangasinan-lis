<?php

$root = dirname(__DIR__);
$viewPath = $root . '/resources/views/committee/inbox/index.php';
$src = file_get_contents($viewPath);

$checks = [
    'responsive tabs' => 'flex-nowrap gap-6 overflow-x-auto',
    'active tab counter style' => 'bg-primary/10 text-primary',
    'separate accepted decision column' => '<th class="px-6 py-3 font-bold">Decision</th>',
    'separate accepted by column' => '<th class="px-6 py-3 font-bold">Accepted By</th>',
    'separate accepted at column' => '<th class="px-6 py-3 font-bold">Accepted At</th>',
    'desktop labeled action' => "<span><?= \$currentView === 'inbox' ? 'Process' : 'View' ?></span>",
    'mobile labeled action' => 'mt-4 flex justify-end border-t border-gray-100 pt-3',
    'separate inbox sender column' => '<th class="px-6 py-3 font-bold">Sent By</th>',
];

foreach ($checks as $label => $needle) {
    if (!str_contains($src, $needle)) {
        fwrite(STDOUT, "[FAIL] {$label}: missing '{$needle}'\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

if (str_contains($src, 'committeeInboxPhaseLabel') || str_contains($src, '<th class="px-6 py-3 font-bold">Phase</th>')) {
    fwrite(STDOUT, "[FAIL] accepted phase column should be removed\n");
    exit(1);
}
fwrite(STDOUT, "[PASS] accepted phase column removed\n");

fwrite(STDOUT, "Committee inbox list UI regression: OK\n");
