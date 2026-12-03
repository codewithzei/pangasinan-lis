<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$controller = file_get_contents($root . '/app/controllers/Plenary/PlenaryDashboardController.php');
$view = file_get_contents($root . '/resources/views/plenary/dashboard.php');

if ($controller === false || $view === false) {
    fwrite(STDERR, "Unable to read the Plenary dashboard source." . PHP_EOL);
    exit(1);
}

$checks = [
    'monthly data counts unique documents arriving in the Plenary phase' =>
        str_contains($controller, 'COUNT(DISTINCT da.document_id) AS document_count')
        && str_contains($controller, "da.phase = 'PLENARY'")
        && str_contains($controller, 'da.received_at'),
    'monthly query covers current month and five previous months' =>
        str_contains($controller, "INTERVAL 5 MONTH")
        && str_contains($controller, "INTERVAL 1 MONTH"),
    'trend contains six consecutive month buckets including empty months' =>
        str_contains($controller, 'for ($offset = 5; $offset >= 0; $offset--)')
        && str_contains($controller, '$monthlyCounts[$monthKey] ?? 0'),
    'dashboard renders accessible chart with an empty state' =>
        str_contains($view, 'Monthly document intake')
        && str_contains($view, 'role="img"')
        && str_contains($view, 'No monthly intake data available.'),
    'chart bars scale against the trend maximum and highlight current month' =>
        str_contains($view, '$count / $monthlyTrendMax')
        && str_contains($view, '$isCurrentMonth ? \'bg-primary\' : \'bg-blue-200\''),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
