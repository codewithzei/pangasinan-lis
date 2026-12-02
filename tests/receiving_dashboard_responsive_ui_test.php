<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/receiving/dashboard.php');

$checks = [
    'dashboard heading handles narrow widths and long text' => str_contains($view, 'min-w-0 max-w-3xl')
        && str_contains($view, 'break-words text-2xl font-bold tracking-tight text-white'),
    'overview cards and chart panels stack responsively' => str_contains($view, 'grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4')
        && str_contains($view, 'grid grid-cols-1 gap-5 xl:grid-cols-5')
        && str_contains($view, 'min-w-0')
        && str_contains($view, 'shrink-0 rounded-full bg-blue-50'),
    'workbench links can shrink and wrap their descriptions' => substr_count($view, '<span class="min-w-0">') >= 3,
    'recent document phase remains visible on small screens' => str_contains($view, 'min-w-0 flex-1')
        && str_contains($view, 'flex flex-wrap items-center gap-2 text-[11px] text-gray-400')
        && str_contains($view, 'text-[10px] font-medium text-primary sm:hidden'),
    'recent document list does not depend on horizontal scrolling or a table' => str_contains($view, 'flex items-center gap-4 px-5 py-4 transition hover:bg-gray-50 sm:px-6')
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

fwrite(STDOUT, "Receiving dashboard responsive UI: OK\n");
