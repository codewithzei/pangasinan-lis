<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$sources = [
    'Plenary inbox' => (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryInboxController.php'),
    'Plenary dashboard' => (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryDashboardController.php'),
    'Plenary reading queues' => (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryReadingController.php'),
    'Plenary reports' => (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryReportsController.php'),
    'Plenary communications' => (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryCommController.php'),
    'Plenary petitions' => (string) file_get_contents($root . '/app/controllers/Plenary/PlenaryPetitionsController.php'),
];

$checks = [
    'inbox tabs sort by latest acceptance or arrival' =>
        str_contains($sources['Plenary inbox'], 'ORDER BY COALESCE(da.accepted_at, da.received_at) DESC, da.id DESC'),
    'dashboard pending queue sorts newest assignment first' =>
        str_contains($sources['Plenary dashboard'], 'ORDER BY da.id DESC'),
    'First Reading queue sorts by newest document creation' =>
        str_contains($sources['Plenary reading queues'], 'ORDER BY d.created_at DESC, d.id DESC')
        && !str_contains($sources['Plenary reading queues'], 'ORDER BY pdd.target_first_reading_date ASC, d.id ASC'),
    'referred-to-committee queue sorts by latest referral action' =>
        str_contains($sources['Plenary reading queues'], 'ORDER BY pr1.performed_at DESC, pr1.id DESC'),
    'Second Reading queue sorts by newest document creation' =>
        !str_contains($sources['Plenary reading queues'], 'ORDER BY d.id ASC'),
    'finalized legislative list sorts by actual finalization timestamp' =>
        str_contains($sources['Plenary reading queues'], 'ORDER BY d.finalized_at DESC, d.id DESC'),
    'Plenary Reports sorts by latest adoption' =>
        str_contains($sources['Plenary reports'], 'ORDER BY latest_adopted_at DESC, cr.id DESC'),
    'communications list sorts by latest noted action' =>
        str_contains($sources['Plenary communications'], 'ORDER BY pcfr.performed_at DESC, d.id DESC'),
    'petitions list sorts by latest noted action' =>
        str_contains($sources['Plenary petitions'], 'ORDER BY pcfr.performed_at DESC, d.id DESC'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
