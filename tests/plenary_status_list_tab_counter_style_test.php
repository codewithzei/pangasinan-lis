<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$view = file_get_contents($root . '/resources/views/plenary/status-list/index.php');
if ($view === false) {
    fwrite(STDERR, "Unable to read the finalized-documents view." . PHP_EOL);
    exit(1);
}

$checks = [
    'tab links align counters with their labels' =>
        str_contains($view, 'inline-flex shrink-0 items-center gap-2 whitespace-nowrap border-b-2'),
    'active counters use the subtle primary style' =>
        str_contains($view, 'bg-primary/10 text-primary'),
    'inactive counters use the neutral style' =>
        str_contains($view, 'bg-gray-100 text-gray-600'),
    'counters have a consistent minimum width and centered numbers' =>
        str_contains($view, 'min-w-6 items-center justify-center rounded-full'),
    'counter numbers remain formatted' =>
        str_contains($view, 'number_format($tabInfo[\'count\'])'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
