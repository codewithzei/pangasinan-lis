<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/committee/communications/index.php');
$controller = (string) file_get_contents($root . '/app/controllers/Committee/CommitteeCommunicationsController.php');

$checks = [
    'sender column is removed from the desktop table' =>
        !str_contains($view, '<th class="px-6 py-3 font-medium">Sender</th>')
        && !str_contains($view, '<!-- Sender -->'),
    'sender details are removed from mobile communication cards' =>
        !str_contains($view, '<dt class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Sender</dt>')
        && !str_contains($view, '$comm[\'sender_details\']'),
    'empty-state colspan matches the six remaining columns' =>
        str_contains($view, '<td colspan="6" class="px-6 py-16 text-center">'),
    'list query no longer fetches the unused sender details field' =>
        !str_contains($controller, 'cc.sender_details,'),
    'desktop and mobile status badges share the same dot treatment' =>
        substr_count($view, 'inline-flex max-w-full items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold') === 2
        && substr_count($view, 'h-1.5 w-1.5 shrink-0 rounded-full') === 2,
    'status badge fallback matches the Communication In Progress color' =>
        substr_count($view, '$sBadge     = $comm[\'status_badge_color\'] ?? \'#0D9488\';') === 2,
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
