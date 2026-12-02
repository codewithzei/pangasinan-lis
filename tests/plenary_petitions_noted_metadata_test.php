<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/plenary/petitions/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryPetitionsController.php');
$listStart = strpos($controller, 'public function index(): void');
$listEnd = $listStart !== false
    ? strpos($controller, '// 2. Show — detail view', $listStart)
    : false;
$listAction = $listStart !== false && $listEnd !== false
    ? substr($controller, $listStart, $listEnd - $listStart)
    : '';
$tableStart = strpos($view, '<table class="w-full text-left text-sm">');
$tableEnd = $tableStart !== false ? strpos($view, '</table>', $tableStart) : false;
$table = $tableStart !== false && $tableEnd !== false
    ? substr($view, $tableStart, $tableEnd - $tableStart)
    : '';

$checks = [
    'desktop list replaces status with noted metadata' => str_contains($table, '>Date Noted</th>')
        && str_contains($table, '>Noted By</th>')
        && !str_contains($table, '>Current Status</th>'),
    'mobile list replaces status with noted metadata' => str_contains($view, '>Date Noted</dt>')
        && str_contains($view, '>Noted By</dt>')
        && !str_contains($view, '$row[\'status\']'),
    'date comes from the Plenary Noted action timestamp' => str_contains($listAction, 'pcfr.performed_at    AS noted_at')
        && str_contains($listAction, 'ORDER BY pcfr.performed_at DESC, d.id DESC'),
    'noted by comes from the action performer' => str_contains($listAction, 'ua.username          AS noted_by_username')
        && str_contains($listAction, 'AS noted_by_fullname')
        && str_contains($view, '$row[\'noted_by_username\']')
        && str_contains($view, '$row[\'noted_by_fullname\']'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Plenary petitions noted metadata regression: OK\n");
