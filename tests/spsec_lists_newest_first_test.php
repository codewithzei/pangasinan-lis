<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$sources = [
    'SP Secretary inbox' => (string) file_get_contents($root . '/app/controllers/Spsec/SpsecInboxController.php'),
    'SP Secretary dashboard' => (string) file_get_contents($root . '/app/controllers/Spsec/SpsecDashboardController.php'),
    'SP Secretary routed documents' => (string) file_get_contents($root . '/app/controllers/Spsec/SpsecRoutedDocumentController.php'),
    'SP Secretary communications' => (string) file_get_contents($root . '/app/controllers/Spsec/SpsecCommunicationsController.php'),
    'SP Secretary noted documents' => (string) file_get_contents($root . '/app/controllers/Spsec/SpsecNotedDocumentsController.php'),
];

$checks = [
    'inbox tabs sort by latest acceptance or arrival' =>
        str_contains($sources['SP Secretary inbox'], 'ORDER BY COALESCE(da.accepted_at, da.received_at) DESC, da.id DESC'),
    'dashboard pending queue sorts newest arrivals first' =>
        str_contains($sources['SP Secretary dashboard'], 'ORDER BY da.received_at DESC, da.id DESC'),
    'routed documents sort by latest route event' =>
        str_contains($sources['SP Secretary routed documents'], 'ORDER BY lr.created_at DESC, lr.id DESC'),
    'communications sort by latest noted route' =>
        str_contains($sources['SP Secretary communications'], 'ORDER BY nr.created_at DESC, nr.id DESC'),
    'noted documents sort by latest noted route' =>
        str_contains($sources['SP Secretary noted documents'], 'ORDER BY nr.created_at DESC, nr.id DESC'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
