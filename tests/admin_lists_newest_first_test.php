<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$sources = [
    'Admin inbox' => (string) file_get_contents($root . '/app/controllers/Admin/AdminInboxController.php'),
    'Admin dashboard' => (string) file_get_contents($root . '/app/controllers/Admin/AdminDashboardController.php'),
    'Admin routed documents' => (string) file_get_contents($root . '/app/controllers/Admin/AdminRoutedDocumentController.php'),
    'Admin communications' => (string) file_get_contents($root . '/app/controllers/Admin/AdminCommunicationsController.php'),
    'Admin noted documents' => (string) file_get_contents($root . '/app/controllers/Admin/AdminNotedDocumentsController.php'),
    'Admin filed documents' => (string) file_get_contents($root . '/app/controllers/Admin/AdminFiledDocumentsController.php'),
    'Admin archived records' => (string) file_get_contents($root . '/app/controllers/Admin/ArchivedRecordsController.php'),
];

$checks = [
    'inbox tabs sort by latest acceptance or arrival' =>
        str_contains($sources['Admin inbox'], 'ORDER BY COALESCE(da.accepted_at, da.received_at) DESC, da.id DESC'),
    'dashboard pending queue sorts newest arrivals first' =>
        str_contains($sources['Admin dashboard'], 'ORDER BY da.received_at DESC, da.id DESC'),
    'routed documents sort by latest route event' =>
        str_contains($sources['Admin routed documents'], 'ORDER BY lr.created_at DESC, lr.id DESC'),
    'communications sort by latest noted route' =>
        str_contains($sources['Admin communications'], 'ORDER BY nr.created_at DESC, nr.id DESC'),
    'noted documents sort by latest noted route' =>
        str_contains($sources['Admin noted documents'], 'ORDER BY nr.created_at DESC, nr.id DESC'),
    'to-be-filed queue sorts most recently finalized first' =>
        str_contains($sources['Admin filed documents'], 'ORDER BY d.finalized_at DESC, d.id DESC'),
    'filed documents sort by latest filing' =>
        str_contains($sources['Admin filed documents'], 'ORDER BY df.filed_at DESC, d.id DESC'),
    'archived records sort by latest record creation' =>
        str_contains($sources['Admin archived records'], 'ORDER BY ar.created_at DESC, ar.id DESC'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
