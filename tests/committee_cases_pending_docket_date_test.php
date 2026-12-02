<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/committee/cases/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Committee/CommitteeCasesController.php');

$checks = [
    'case list formats the docket date from date_assigned on desktop and mobile' =>
        substr_count($view, "strtotime(\$case['date_assigned'])") === 2,
    'pending case date is shown as Not set' =>
        substr_count($view, ": 'Not set'") === 2,
    'case list does not use record creation timestamp as docket date' =>
        !str_contains($view, "\$case['created_at']")
        && !str_contains($controller, 'cc.created_at,'),
    'date_assigned is included in the case list query' =>
        str_contains($controller, 'cc.date_assigned,'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
