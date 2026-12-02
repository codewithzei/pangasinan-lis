<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/plenary/second-reading/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryReadingController.php');
$listStart = strpos($controller, 'public function secondReadingIndex(): void');
$listEnd = $listStart !== false
    ? strpos($controller, 'public function secondReadingShow(): void', $listStart)
    : false;
$listAction = $listStart !== false && $listEnd !== false
    ? substr($controller, $listStart, $listEnd - $listStart)
    : '';
$tableStart = strpos($view, '<table class="w-full min-w-[900px]');
$tableEnd = $tableStart !== false ? strpos($view, '</table>', $tableStart) : false;
$table = $tableStart !== false && $tableEnd !== false
    ? substr($view, $tableStart, $tableEnd - $tableStart)
    : '';

$checks = [
    'table heading is Tracking Number' => str_contains($view, '<th class="px-4 py-3 font-bold">Tracking Number</th>')
        && !str_contains($view, 'Tracking Number / Proposed No.'),
    'Committee column removed from desktop and mobile layouts' => !str_contains($view, '<th class="px-5 py-3 font-bold">Committees</th>')
        && !str_contains($view, '>Committee(s)</p>'),
    'desktop empty-state colspan matches columns after committee removal' => str_contains($view, '$columnCount = 3 +'),
    'Committee list data is no longer queried' => $listAction !== ''
        && !str_contains($listAction, 'AS committee_names'),
    'proposed number remains displayed below tracking number' => str_contains($view, '$row[\'proposed_number\']'),
    'desktop columns use fixed filter-specific widths' => str_contains($view, 'min-w-[900px] table-fixed')
        && str_contains($view, "'approved' => ['20%', '38%', '16%', '14%', '12%']")
        && str_contains($view, "'deferred', 'withdrawn' => ['25%', '50%', '13%', '12%']")
        && str_contains($view, "default => ['28%', '60%', '12%']")
        && str_contains($view, '<colgroup>'),
    'desktop cell horizontal spacing is reduced' => $table !== ''
        && !str_contains($table, 'px-5 py-4')
        && !str_contains($table, 'px-5 py-3 font-bold'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Plenary Second Reading list UI regression: OK\n");
