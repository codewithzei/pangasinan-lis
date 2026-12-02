<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/admin/dashboard.php');

$checks = [
    'dashboard heading handles narrow widths and long text' => str_contains($view, 'min-w-0 max-w-3xl')
        && str_contains($view, 'break-words text-2xl font-bold tracking-tight text-white'),
    'current term title and metric grid adapt to mobile widths' => str_contains($view, 'flex min-w-0 items-start gap-4')
        && str_contains($view, 'mt-1 break-words text-xl font-semibold text-gray-900')
        && str_contains($view, 'grid w-full min-w-0 grid-cols-3 gap-2 sm:w-auto sm:min-w-72 sm:gap-5'),
    'pending queue header stacks actions on narrow screens' => str_contains($view, 'flex flex-col gap-3 border-b border-gray-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between')
        && str_contains($view, 'shrink-0 self-start rounded-lg bg-primary')
        && str_contains($view, 'flex flex-wrap items-center gap-2'),
    'dashboard uses stacked content panels instead of horizontal-only tables' => str_contains($view, 'grid grid-cols-1 gap-5 xl:grid-cols-2')
        && str_contains($view, 'grid grid-cols-1 gap-6 xl:grid-cols-5')
        && !str_contains($view, '<table')
        && !str_contains($view, 'overflow-x-auto'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Admin dashboard responsive UI: OK\n");
