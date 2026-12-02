<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/committee/reports/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Committee/CommitteeReportsController.php');

$checks = [
    'pagination is shown without a multi-page condition' =>
        preg_match('/<\?php if \(\$totalPages > 1\): \?>\s*<nav[^>]*aria-label="Committee report pagination"/', $view) !== 1
        && str_contains($view, '<nav class="flex flex-col items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 sm:flex-row sm:px-6"')
        && str_contains($view, 'aria-label="Committee report pagination"'),
    'page links preserve active filters' =>
        str_contains($view, "array_merge(\$paginationQuery, ['page' => \$page - 1])")
        && str_contains($view, "array_merge(\$paginationQuery, ['page' => \$i])")
        && str_contains($view, "array_merge(\$paginationQuery, ['page' => \$page + 1])"),
    'report list remains server-side paginated' =>
        str_contains($controller, 'private const PER_PAGE = 20;')
        && str_contains($controller, 'LIMIT ? OFFSET ?')
        && str_contains($controller, 'max(1, (int) ceil($total / self::PER_PAGE))'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Committee reports pagination regression: OK\n");
