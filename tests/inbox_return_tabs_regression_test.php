<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$sources = [
    'admin controller' => file_get_contents($root . '/app/controllers/Admin/AdminInboxController.php'),
    'admin view' => file_get_contents($root . '/resources/views/admin/inbox/index.php'),
    'receiving controller' => file_get_contents($root . '/app/controllers/Receiving/ReceivingInboxController.php'),
    'receiving view' => file_get_contents($root . '/resources/views/receiving/inbox/index.php'),
    'secretary controller' => file_get_contents($root . '/app/controllers/Spsec/SpsecInboxController.php'),
    'secretary view' => file_get_contents($root . '/resources/views/spsec/inbox/show.php'),
    'committee controller' => file_get_contents($root . '/app/controllers/Committee/CommitteeInboxController.php'),
    'committee view' => file_get_contents($root . '/resources/views/committee/inbox/show.php'),
    'plenary controller' => file_get_contents($root . '/app/controllers/Plenary/PlenaryInboxController.php'),
    'plenary view' => file_get_contents($root . '/resources/views/plenary/inbox/show.php'),
];

foreach ($sources as $label => $source) {
    if ($source === false) {
        fwrite(STDERR, "Unable to read {$label} source." . PHP_EOL);
        exit(1);
    }
}

$checks = [
    'Admin supports a distinct returned view' =>
        str_contains($sources['admin controller'], "['inbox', 'returned', 'accepted']")
        && str_contains($sources['admin view'], 'view=returned'),
    'Admin returned rows are separated using the latest inbound return route' =>
        str_contains($sources['admin controller'], '$where[] = $returnedRouteCondition;')
        && str_contains($sources['admin controller'], "'SP_SECRETARY', 'PLENARY', 'COMMITTEE'"),
    'Receiving needs editing contains only active accepted returns' =>
        str_contains($sources['receiving controller'], '$where[] = "da.decision = \'ACCEPTED\'";')
        && str_contains($sources['receiving controller'], '$where[] = \'da.completed_at IS NULL\';')
        && str_contains($sources['receiving view'], 'Needs Editing'),
    'SP Secretary return action resolves the original office' =>
        str_contains($sources['secretary controller'], "'return_to_origin'")
        && str_contains($sources['secretary controller'], 'resolveDestination($documentId, \'SP_SECRETARY\')')
        && str_contains($sources['secretary view'], 'data-action="return_to_origin"'),
    'Committee return is available for regular documents' =>
        str_contains($sources['committee controller'], "'return_to_origin',")
        && str_contains($sources['committee view'], 'data-action="return_to_origin"'),
    'Plenary has a reasoned return-to-origin action' =>
        str_contains($sources['plenary controller'], 'resolveDestination($documentId, \'PLENARY\')')
        && str_contains($sources['plenary view'], 'name="action" value="return_to_origin"')
        && str_contains($sources['plenary view'], 'name="remarks" rows="3" required'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
