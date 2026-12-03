<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$hearingIndex = file_get_contents($root . '/resources/views/committee/hearing/index.php');
$hearingController = file_get_contents($root . '/app/controllers/Committee/CommitteeHearingController.php');
$casesController = file_get_contents($root . '/app/controllers/Committee/CommitteeCasesController.php');

$checks = [
    'approved agenda-free hearings are included without a document-type restriction' =>
        str_contains($hearingController, 'private function countNoAgendaApprovedHearings()')
        && str_contains($hearingController, '$noAgendaApprovedOutcomeQuery = $outcome === \'APPROVED\'')
        && str_contains($hearingController, 'AND ch.agenda_id IS NULL')
        && !str_contains($hearingController, "dt.name = 'Motion for Reconsideration'\n              {\$searchWhere}"),
    'report creation is offered for every finalized unreported hearing or owned case' =>
        str_contains($hearingIndex, '$canCreateReport = !$hasReport')
        && str_contains($hearingIndex, '!$isScheduled && !$isReset && !empty($doc[\'hearing_id\'])')
        && str_contains($hearingIndex, '($isCaseOutcome && $isCaseOwner)')
        && substr_count($hearingIndex, 'if ($canCreateReport)') >= 2,
    'report form and save accept any recorded outcome except reset' =>
        substr_count($hearingController, "ch.outcome IS NOT NULL AND ch.outcome <> 'RESET'") === 2,
    'case reports accept finalized outcomes while keeping case ownership checks' =>
        substr_count($casesController, 'The case must be finalized before a Committee Report can be created.') === 2
        && str_contains($casesController, '$this->requireCaseOwnership($case, $userId)'),
    'unlinked report cells show a professional placeholder on desktop and mobile' =>
        substr_count($hearingIndex, 'Not set') >= 2,
    'hearing table tracking header is concise' =>
        str_contains($hearingIndex, '>Tracking Number</th>')
        && !str_contains($hearingIndex, '>Tracking Number / Proposed Number</th>'),
    'hearing table title shows the full active tab label' =>
        str_contains($hearingIndex, 'htmlspecialchars($tabConfig[$tab] ?? \'Hearings\')')
        && !str_contains($hearingIndex, '$tabConfig[$tab][0]'),
    'selected rows use blue highlighting' =>
        str_contains($hearingIndex, "'bg-blue-50', 'ring-1', 'ring-inset', 'ring-blue-300'")
        && !str_contains($hearingIndex, "'bg-emerald-50', 'ring-1', 'ring-inset', 'ring-emerald-300'"),
    'report creation accepts approved hearings without an agenda' =>
        str_contains($hearingController, 'if ($agendaId !== $linkedAgendaId)')
        && !str_contains($hearingController, "linkedAgendaId === 0 && \$hearing['document_type_name']"),
    'All Hearings prioritizes scheduled rows, then rows without reports' =>
        str_contains($hearingController, 'WHEN agenda_id IS NOT NULL AND hearing_outcome IS NULL THEN 0')
        && str_contains($hearingController, 'WHEN report_id IS NULL THEN 1')
        && str_contains($hearingController, 'ELSE 2'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
