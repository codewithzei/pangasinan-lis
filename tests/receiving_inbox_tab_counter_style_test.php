<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$viewPath = $root . '/resources/views/receiving/inbox/index.php';
$view = file_get_contents($viewPath);
if ($view === false) {
    fwrite(STDERR, "Unable to read the Receiving inbox view." . PHP_EOL);
    exit(1);
}

$checks = [
    'active counters use the subtle primary style' =>
        substr_count($view, 'bg-primary/10 text-primary') >= 2,
    'inactive counters use the neutral style' =>
        substr_count($view, 'bg-gray-100 text-gray-600') >= 2,
    'counters have centered minimum-width pills' =>
        substr_count($view, 'min-w-6 items-center justify-center rounded-full') >= 2,
    'returned count is formatted' =>
        str_contains($view, 'number_format($returnedCount)'),
    'accepted count is formatted' =>
        str_contains($view, 'number_format($acceptedCount)'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
