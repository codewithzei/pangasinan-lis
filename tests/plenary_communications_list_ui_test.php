<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/plenary/communications/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryCommController.php');
$tableStart = strpos($view, '<table class="w-full text-left text-sm">');
$tableEnd = $tableStart !== false ? strpos($view, '</table>', $tableStart) : false;
$table = $tableStart !== false && $tableEnd !== false
    ? substr($view, $tableStart, $tableEnd - $tableStart)
    : '';

$checks = [
    'desktop table combines subject and document type' => str_contains($table, 'Subject Matter / Document Type')
        && str_contains($table, '$row[\'subject_matter\']')
        && str_contains($table, '$row[\'document_type_name\']'),
    'communication category is not shown in desktop or mobile lists' => !str_contains($table, 'Communication Category')
        && !str_contains($view, '>Category</dt>')
        && !str_contains($view, '$row[\'communication_category_name\']'),
    'empty-state colspan matches the five remaining columns' => str_contains($table, '<td colspan="5"'),
    'date noted and noted by replace current status' => str_contains($table, '>Date Noted</th>')
        && str_contains($table, '>Noted By</th>')
        && !str_contains($table, '>Current Status</th>'),
    'date noted uses the Plenary Noted action timestamp' => str_contains($controller, 'pcfr.performed_at    AS noted_at')
        && str_contains($controller, 'ORDER BY pcfr.performed_at DESC, d.id DESC')
        && str_contains($view, '$row[\'noted_at\']'),
    'noted by uses the Plenary performer account and name' => str_contains($controller, 'noted_by.username   AS noted_by_username')
        && str_contains($controller, 'AS noted_by_fullname')
        && str_contains($view, '$row[\'noted_by_username\']')
        && str_contains($view, '$row[\'noted_by_fullname\']'),
    'desktop action matches the Admin communications view action' => str_contains($table, '<span>View</span>')
        && str_contains($table, 'rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700'),
    'category filter remains available' => str_contains($view, 'name="category"')
        && str_contains($view, 'All categories'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Plenary communications list UI regression: OK\n");
