<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$sources = [
    'Committee inbox' => (string) file_get_contents($root . '/app/controllers/Committee/CommitteeInboxController.php'),
    'Committee dashboard' => (string) file_get_contents($root . '/resources/views/committee/dashboard.php'),
    'Committee cases' => (string) file_get_contents($root . '/app/controllers/Committee/CommitteeCasesController.php'),
    'Committee communications' => (string) file_get_contents($root . '/app/controllers/Committee/CommitteeCommunicationsController.php'),
    'Committee noted documents' => (string) file_get_contents($root . '/app/controllers/Committee/CommitteeNotedDocumentsController.php'),
    'Committee reports' => (string) file_get_contents($root . '/app/controllers/Committee/CommitteeReportsController.php'),
    'Committee referred documents' => (string) file_get_contents($root . '/app/controllers/Committee/CommitteeReferredController.php'),
    'Committee hearings' => (string) file_get_contents($root . '/app/controllers/Committee/CommitteeHearingController.php'),
];

$checks = [
    'inbox tabs sort by latest acceptance or arrival' =>
        str_contains($sources['Committee inbox'], 'ORDER BY COALESCE(da.accepted_at, da.received_at) DESC, da.id DESC'),
    'dashboard queue sorts by latest acceptance or arrival' =>
        str_contains($sources['Committee dashboard'], 'ORDER BY COALESCE(da.accepted_at, da.received_at) DESC, da.id DESC'),
    'cases sort by newest case creation' =>
        str_contains($sources['Committee cases'], 'ORDER BY cc.created_at DESC, cc.id DESC'),
    'communications sort by newest communication creation' =>
        str_contains($sources['Committee communications'], 'ORDER BY cc.created_at DESC, cc.id DESC'),
    'noted documents sort by latest noted action' =>
        str_contains($sources['Committee noted documents'], 'ORDER BY nr.created_at DESC, nr.id DESC'),
    'reports sort by latest document added or report created' =>
        str_contains($sources['Committee reports'], 'ORDER BY latest_document_added_at DESC, cr.created_at DESC, cr.id DESC'),
    'referred tab sorts by latest referral event' =>
        str_contains($sources['Committee referred documents'], 'ORDER BY de.created_at DESC, d.id DESC'),
    'for-opinion tab sorts by latest completed committee cycle' =>
        str_contains($sources['Committee referred documents'], 'ORDER BY cc.completed_at DESC, cc.id DESC'),
    'ready and withdrawn tabs sort by latest resolution' =>
        substr_count($sources['Committee referred documents'], 'ORDER BY cor.resolved_at DESC, d.id DESC') === 2,
    'scheduled hearings sort by newest agenda creation' =>
        str_contains($sources['Committee hearings'], 'ORDER BY ag.created_at DESC, ag.id DESC'),
    'hearing outcomes sort by latest outcome date' =>
        str_contains($sources['Committee hearings'], 'ORDER BY outcome_date DESC, report_id DESC, document_id DESC'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
