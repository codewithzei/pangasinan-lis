<?php

$root = dirname(__DIR__);
$viewPath = $root . '/resources/views/plenary/first-reading/index.php';
$src = file_get_contents($viewPath);

$checks = [
    'active tab counter style' => "bg-primary/10 text-primary' : 'bg-gray-100 text-gray-600'",
    'centered minimum-width tab counters' => 'min-w-6 items-center justify-center',
    'formatted tab counts' => 'number_format($tabInfo[\'count\'])',
    'desktop proposed number fallback is not italic' => "'<span class=\"text-xs text-gray-400\">Not set</span>'",
    'desktop session type fallback is not italic' => '<span class="text-xs text-gray-400">Not set</span>',
    'mobile proposed number fallback' => '<span class="text-gray-400">Not set</span>',
    'mobile session type fallback' => '<span class="text-gray-400">Not set</span>',
    'unknown session label fallback' => "\$type ?: 'Not set'",
];

foreach ($checks as $label => $needle) {
    if (!str_contains($src, $needle)) {
        fwrite(STDOUT, "[FAIL] {$label}: missing '{$needle}'\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Plenary First Reading tab UI regression: OK\n");
