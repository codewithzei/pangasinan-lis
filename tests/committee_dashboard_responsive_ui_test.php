<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/committee/dashboard.php');

$checks = [
    'dashboard heading handles narrow widths and long text' => str_contains($view, 'min-w-0 max-w-3xl')
        && str_contains($view, 'break-words text-2xl font-bold tracking-tight text-white'),
    'workload cards and chart panels stack responsively' => str_contains($view, 'grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4')
        && str_contains($view, 'grid grid-cols-1 gap-6 lg:grid-cols-3')
        && str_contains($view, 'grid grid-cols-1 gap-6 lg:grid-cols-5'),
    'recent inbox heading stacks its view-all link on narrow screens' => str_contains($view, 'flex flex-col gap-3 border-b border-gray-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6')
        && str_contains($view, 'inline-flex shrink-0 self-start items-center'),
    'tracking number and status stack on mobile but stay inline on larger screens' => str_contains($view, 'flex min-w-0 flex-col items-start gap-1 sm:flex-row sm:justify-between sm:gap-2')
        && str_contains($view, 'min-w-0 break-all text-xs font-medium text-gray-900')
        && str_contains($view, 'background-color: <?= htmlspecialchars($statusBadgeColor) ?>1a;')
        && str_contains($view, 'color: <?= htmlspecialchars($statusBadgeColor) ?>;')
        && str_contains($view, 'h-1.5 w-1.5 rounded-full" style="background-color: <?= htmlspecialchars($statusBadgeColor) ?>;')
        && str_contains($view, 'h-1 w-1 rounded-full <?= $isPending ? \'bg-amber-500\' : \'bg-blue-500\' ?>'),
    'recent inbox supports long tracking numbers and committee names' => str_contains($view, 'flex min-w-0 flex-col items-start gap-1 sm:flex-row sm:justify-between sm:gap-2')
        && str_contains($view, 'min-w-0 break-words text-[10px] text-gray-400'),
    'workbench descriptions can shrink and wrap' => substr_count($view, 'class="min-w-0 flex-1"') >= 5,
    'committee workbench height is independent of the adjacent inbox' => str_contains($view, 'class="self-start rounded-xl border border-gray-200 bg-white shadow-sm lg:col-span-2"'),
    'dashboard uses card/list layouts rather than horizontal-only tables' => str_contains($view, 'flex items-start gap-4 px-6 py-4 hover:bg-gray-50/60 transition')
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

fwrite(STDOUT, "Committee dashboard responsive UI: OK\n");
