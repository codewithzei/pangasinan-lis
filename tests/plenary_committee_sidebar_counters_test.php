<?php

$sidebar = file_get_contents(__DIR__ . '/../resources/views/layouts/sidebar.php');
if ($sidebar === false) {
    fwrite(STDERR, "Could not read the sidebar view." . PHP_EOL);
    exit(1);
}

$links = [];
foreach ([
    'plenary/first-reading' => '$plenaryFirstReadingCount',
    'plenary/referred-to-committee' => '$plenaryReturnedCount',
    'plenary/second-reading' => '$plenarySecondReadingCount',
    'committee/referred' => '$committeeReferredCount',
    'committee/hearing' => '$committeeHearingsCount',
    'committee/reports' => '$committeeReportsCount',
    'committee/cases' => '$committeeCasesCount',
    'committee/communications' => '$committeeCommunicationsCount',
] as $route => $countVariable) {
    $link = '';
    if (preg_match('~<a href="<\?= BASE_URL \?>/' . preg_quote($route, '~') . '".*?</a>~s', $sidebar, $matches)) {
        $link = $matches[0];
    }
    $links[$route] = $link !== ''
        && str_contains($link, '<?= ' . $countVariable . ' ?>')
        && str_contains($link, 'bg-blue-100')
        && str_contains($link, 'text-blue-700');
}

$checks = [
    'Plenary links show uniform counters' =>
        $links['plenary/first-reading']
        && $links['plenary/referred-to-committee']
        && $links['plenary/second-reading'],
    'First Reading counts only Awaiting First Reading documents not already processed' =>
        str_contains($sidebar, "ds.name = 'Awaiting First Reading'")
        && str_contains($sidebar, 'FROM plenary_readings pr')
        && str_contains($sidebar, 'FROM plenary_comm_first_reading pcfr')
        && str_contains($sidebar, 'FROM plenary_cases_first_reading pcfr_cases'),
    'Referred to Committee count matches returned unadopted first-reading referrals' =>
        str_contains($sidebar, "ds.name = 'Returned to Plenary'")
        && str_contains($sidebar, "pr.action = 'REFERRED_TO_COMMITTEE'")
        && str_contains($sidebar, "pcfr.decision = 'REFER_TO_COMMITTEE'")
        && str_contains($sidebar, 'FROM plenary_committee_report_adoptions pcra'),
    'Second Reading count matches Awaiting Second Reading status' =>
        str_contains($sidebar, '$plenarySecondReadingCount = (int) $pdo->query(')
        && str_contains($sidebar, "ds.name = 'Awaiting Second Reading'"),
    'Committee links show uniform counters' =>
        $links['committee/referred']
        && $links['committee/hearing']
        && $links['committee/reports']
        && $links['committee/cases']
        && $links['committee/communications'],
    'Referred Documents aggregate referred, for-opinion, and ready-for-agenda queues' =>
        str_contains($sidebar, 'committee_cycle_endorsements endorsement')
        && str_contains($sidebar, 'committee_opinion_resolutions resolution')
        && str_contains($sidebar, "resolution.resolution = 'PROCEED_TO_AGENDA'")
        && str_contains($sidebar, 'LEFT JOIN agendas agenda ON agenda.cycle_id = cycle.id'),
    'Hearings count scheduled documents and unreported hearing outcomes' =>
        str_contains($sidebar, 'UNION')
        && str_contains($sidebar, "ds.name = 'On Going'")
        && str_contains($sidebar, "hearing.outcome <> 'RESET'")
        && str_contains($sidebar, 'FROM committee_report_documents report_document'),
    'Reports count reports containing documents not yet returned to Plenary' =>
        str_contains($sidebar, 'FROM committee_reports report')
        && str_contains($sidebar, "de.event_type = 'RETURNED_TO_PLENARY'")
        && str_contains($sidebar, "COALESCE(ds.name, '') <> 'Returned to Plenary'"),
    'Cases count unresolved cases owned by the current Committee user' =>
        str_contains($sidebar, "WHERE assigned_by = ?")
        && str_contains($sidebar, 'AND final_outcome IS NULL')
        && str_contains($sidebar, '$committeeCasesStmt->execute([auth_id()])'),
    'Communications count records waiting for an agenda and owned by the current user' =>
        str_contains($sidebar, 'cc.agenda_id IS NULL')
        && str_contains($sidebar, 'cc.hearing_id IS NULL')
        && str_contains($sidebar, "NOT LIKE '%motion for reconsideration%'")
        && str_contains($sidebar, '$committeeCommunicationsStmt->execute([auth_id()])'),
];

$failed = false;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed = $failed || !$passed;
}

exit($failed ? 1 : 0);
