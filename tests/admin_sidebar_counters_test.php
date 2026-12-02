<?php

$sidebar = file_get_contents(__DIR__ . '/../resources/views/layouts/sidebar.php');
if ($sidebar === false) {
    fwrite(STDERR, "Could not read the Admin sidebar view." . PHP_EOL);
    exit(1);
}

$adminRoutedLink = '';
if (preg_match('~<a href="<\?= BASE_URL \?>/admin/routed".*?</a>~s', $sidebar, $matches)) {
    $adminRoutedLink = $matches[0];
}
$receivingRoutedLink = '';
if (preg_match('~<a href="<\?= BASE_URL \?>/receiving/routed-documents".*?</a>~s', $sidebar, $matches)) {
    $receivingRoutedLink = $matches[0];
}
$spsecRoutedLink = '';
if (preg_match('~<a href="<\?= BASE_URL \?>/spsec/routed".*?</a>~s', $sidebar, $matches)) {
    $spsecRoutedLink = $matches[0];
}
$adminFiledLink = '';
if (preg_match('~<a href="<\?= BASE_URL \?>/admin/filed".*?</a>~s', $sidebar, $matches)) {
    $adminFiledLink = $matches[0];
}
$counterClasses = 'class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"';

$checks = [
    'On Going count matches valid outbound routes and excludes completed or withdrawn documents' =>
        str_contains($sidebar, 'COUNT(DISTINCT dr.document_id) AS count')
        && str_contains($sidebar, "dr.routed_by = ?")
        && str_contains($sidebar, "dr.from_phase = 'ADMIN'")
        && str_contains($sidebar, "dr.to_phase IN ('SP_SECRETARY', 'PLENARY', 'COMMITTEE')")
        && str_contains($sidebar, "d.current_phase IN ('FINALIZED', 'FILED')")
        && str_contains($sidebar, "LIKE '%withdrawn%'"),
    'To Be Filed count matches finalized documents without a filing record' =>
        str_contains($sidebar, 'SELECT COUNT(*)')
        && str_contains($sidebar, "d.current_phase = 'FINALIZED'")
        && str_contains($sidebar, 'df.id IS NULL'),
    'Admin, Receiving, and SP Secretary routed links show uniform On Going counters' =>
        $adminRoutedLink !== ''
        && str_contains($adminRoutedLink, 'aria-label="On Going: <?= $adminOngoingCount ?>"')
        && $receivingRoutedLink !== ''
        && str_contains($receivingRoutedLink, 'aria-label="On Going: <?= $receivingOngoingCount ?>"')
        && $spsecRoutedLink !== ''
        && str_contains($spsecRoutedLink, 'aria-label="On Going: <?= $spsecOngoingCount ?>"')
        && str_contains($adminRoutedLink, $counterClasses)
        && str_contains($receivingRoutedLink, $counterClasses)
        && str_contains($spsecRoutedLink, $counterClasses)
        && str_contains($adminRoutedLink, '<?= $adminOngoingCount ?>')
        && str_contains($receivingRoutedLink, '<?= $receivingOngoingCount ?>')
        && str_contains($spsecRoutedLink, '<?= $spsecOngoingCount ?>')
        && str_contains($adminFiledLink, $counterClasses)
        && str_contains($sidebar, 'aria-label="To Be Filed: <?= $toBeFiledCount ?>"'),
    'SP Secretary routed count uses outbound SP Secretary routes and active statuses' =>
        str_contains($sidebar, "dr.from_phase = 'SP_SECRETARY'")
        && str_contains($sidebar, "dr.to_phase IN ('PLENARY', 'COMMITTEE')")
        && str_contains($sidebar, '$spsecOngoingCount = (int) $pdo->query('),
    'Receiving routed count excludes completed and withdrawn documents' =>
        str_contains($sidebar, '$receivingOngoingCount = (int) $pdo->query(')
        && str_contains($sidebar, "LOWER(COALESCE(ds.name, '')) LIKE '%finalized%'")
        && str_contains($sidebar, "LOWER(COALESCE(ds.name, '')) LIKE '%withdrawn%'"),
];

$failed = false;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed = $failed || !$passed;
}

exit($failed ? 1 : 0);
