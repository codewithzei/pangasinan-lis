<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$communicationsAgenda = (string) file_get_contents($root . '/resources/views/committee/communications/agenda.php');
$referredAgenda = (string) file_get_contents($root . '/resources/views/committee/referred/agenda.php');

$checks = [
    'Communications agenda has select-all controls for both groups' =>
        substr_count($communicationsAgenda, 'id="selectAllCommittees"') === 1
        && substr_count($communicationsAgenda, 'id="selectAllChairpersons"') === 1
        && str_contains($communicationsAgenda, "setupSelectAll('selectAllCommittees', '.committee-checkbox')")
        && str_contains($communicationsAgenda, "setupSelectAll('selectAllChairpersons', 'input[name=\"chairperson_ids[]\"]')"),
    'Referred agenda has select-all controls for both groups' =>
        substr_count($referredAgenda, 'id="selectAllCommittees"') === 1
        && substr_count($referredAgenda, 'id="selectAllChairpersons"') === 1
        && str_contains($referredAgenda, "setupSelectAll('selectAllCommittees', '.committee-checkbox')")
        && str_contains($referredAgenda, "setupSelectAll('selectAllChairpersons', '.chairperson-checkbox')"),
    'Both forms keep master controls in sync and preserve locked selections' =>
        substr_count($communicationsAgenda, 'if (!item.disabled) item.checked = master.checked;') === 1
        && substr_count($referredAgenda, 'if (!item.disabled) item.checked = master.checked;') === 1
        && substr_count($communicationsAgenda, 'master.indeterminate = checkedCount > 0 && checkedCount < items.length;') === 1
        && substr_count($referredAgenda, 'master.indeterminate = checkedCount > 0 && checkedCount < items.length;') === 1,
    'Select-all controls only render when their selection groups are available' =>
        str_contains($communicationsAgenda, 'if (!empty($allCommittees))')
        && str_contains($communicationsAgenda, 'if (!empty($spMembers))')
        && str_contains($referredAgenda, 'if (!empty($allCommittees))')
        && str_contains($referredAgenda, 'if (!empty($spMembers))'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }

    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Committee agenda select-all controls: OK\n");
