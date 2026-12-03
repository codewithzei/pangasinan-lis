<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$sources = [
    'Receiving dashboard' => (string) file_get_contents($root . '/app/controllers/Receiving/ReceivingDashboardController.php'),
    'Receiving inbox' => (string) file_get_contents($root . '/app/controllers/Receiving/ReceivingInboxController.php'),
    'Routed documents' => (string) file_get_contents($root . '/app/controllers/Receiving/RoutedDocumentController.php'),
    'Receiving activity log' => (string) file_get_contents($root . '/app/controllers/UserHistoryController.php'),
];

$checks = [
    'dashboard recent list uses newest document creation timestamp' =>
        str_contains($sources['Receiving dashboard'], 'ORDER BY d.created_at DESC, d.id DESC'),
    'returned inbox sorts newest receiving assignment first' =>
        str_contains($sources['Receiving inbox'], 'ORDER BY da.received_at DESC, d.date_received DESC, d.id DESC'),
    'accepted inbox sorts newest acceptance first' =>
        str_contains($sources['Receiving inbox'], 'ORDER BY da.accepted_at DESC, d.date_received DESC, d.id DESC'),
    'routed documents sort newest-created document first' =>
        str_contains($sources['Routed documents'], 'ORDER BY d.created_at DESC, d.id DESC')
        && str_contains($sources['Routed documents'], 'd.created_at,'),
    'activity log sorts newest event first' =>
        str_contains($sources['Receiving activity log'], 'ORDER BY al.created_at DESC, al.id DESC'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
