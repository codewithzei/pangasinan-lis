<?php

$root = dirname(__DIR__);
$viewPath = $root . '/resources/views/committee/inbox/index.php';
$src = file_get_contents($viewPath);

$checks = [
    'responsive tabs' => 'flex-nowrap gap-6 overflow-x-auto',
    'accepted phase badge' => 'border border-gray-200 bg-gray-50 px-2.5 py-1',
    'desktop labeled action' => "<span><?= \$currentView === 'inbox' ? 'Process' : 'View' ?></span>",
    'mobile labeled action' => 'mt-4 flex justify-end border-t border-gray-100 pt-3',
    'merged acceptance column' => 'Accepted By / Decision',
    'merged inbox sender and received date column' => 'Sent By / Date Received',
];

foreach ($checks as $label => $needle) {
    if (!str_contains($src, $needle)) {
        fwrite(STDOUT, "[FAIL] {$label}: missing '{$needle}'\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Committee inbox list UI regression: OK\n");
