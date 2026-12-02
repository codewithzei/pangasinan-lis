<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/committee/reports/index.php');
$tableStart = strpos($view, '<table class="w-full min-w-[920px]');
$tableEnd = $tableStart === false ? false : strpos($view, '</table>', $tableStart);

if ($tableStart === false || $tableEnd === false) {
    fwrite(STDOUT, "[FAIL] Committee reports table is present\n");
    exit(1);
}

$table = substr($view, $tableStart, $tableEnd - $tableStart);
$checks = [
    'primary desktop table values use the standard 14px text size' =>
        str_contains($table, 'text-sm font-bold text-gray-900')
        && str_contains($table, 'text-sm font-semibold text-gray-900')
        && str_contains($table, 'text-sm font-medium text-gray-700'),
    'created date remains secondary metadata at 12px' =>
        str_contains($table, 'block text-xs text-gray-400'),
    'report type and status badges retain the standard compact size' =>
        substr_count($table, 'text-xs font-') >= 3,
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
