<?php

$root = dirname(__DIR__);
$viewPath = $root . '/resources/views/plenary/inbox/index.php';
$src = file_get_contents($viewPath);

$checks = [
    'active tab counter style' => 'bg-primary/10 text-primary',
    'inactive tab counter style' => 'bg-gray-100 text-gray-600',
    'centered minimum-width counters' => 'min-w-6 items-center justify-center',
    'pending count formatting' => 'number_format($pendingCount)',
    'accepted count formatting' => 'number_format($acceptedCount)',
    'outcome count formatting' => 'number_format($outcomeCount)',
];

foreach ($checks as $label => $needle) {
    if (!str_contains($src, $needle)) {
        fwrite(STDOUT, "[FAIL] {$label}: missing '{$needle}'\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Plenary inbox tab counter style regression: OK\n");
