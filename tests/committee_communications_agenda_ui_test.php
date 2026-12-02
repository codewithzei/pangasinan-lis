<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$communicationsAgenda = (string) file_get_contents($root . '/resources/views/committee/communications/agenda.php');
$referredAgenda = (string) file_get_contents($root . '/resources/views/committee/referred/agenda.php');
$communicationsController = (string) file_get_contents($root . '/app/controllers/Committee/CommitteeCommunicationsController.php');

$checks = [
    'Communications agenda uses the Referred page header and process-summary styling' =>
        str_contains($communicationsAgenda, 'bg-gradient-to-br from-primary via-primary to-indigo-700')
        && str_contains($communicationsAgenda, 'bg-emerald-50')
        && str_contains($referredAgenda, 'bg-gradient-to-br from-primary via-primary to-indigo-700')
        && str_contains($referredAgenda, 'bg-emerald-50'),
    'Communications agenda is full width without the old three-column context panel' =>
        str_contains($communicationsAgenda, '<div class="space-y-6">')
        && !str_contains($communicationsAgenda, 'xl:grid-cols-3')
        && !str_contains($communicationsAgenda, 'After scheduling'),
    'Committee and chairperson selections use blue highlights' =>
        substr_count($communicationsAgenda, 'has-[:checked]:bg-blue-50') === 2
        && substr_count($communicationsAgenda, 'has-[:checked]:border-blue-400') === 2
        && substr_count($communicationsAgenda, 'text-blue-600 focus:ring-blue-500') === 4,
    'Assigned committees remain checked, disabled, and included in submitted values' =>
        str_contains($communicationsAgenda, '$checked   = $isLocked || in_array(')
        && str_contains($communicationsAgenda, 'name="committee_ids[]" value="<?= $cId ?>"')
        && str_contains($communicationsAgenda, '<?= $isLocked ? \'disabled\' : \'name="committee_ids[]"\' ?>')
        && str_contains($communicationsController, '$committeeIds    = array_values(array_unique(array_filter(array_merge(')
        && str_contains($communicationsController, '$assignedCommitteeIds')
        && str_contains($communicationsController, 'array_column($assignedCommitteesStmt->fetchAll(PDO::FETCH_ASSOC), \'committee_id\')'),
    'Communication agenda fields and live agenda-number validation remain intact' =>
        str_contains($communicationsAgenda, 'name="comm_id"')
        && str_contains($communicationsAgenda, 'name="agenda_sequence"')
        && str_contains($communicationsAgenda, '/committee/communications/agenda/validate-number')
        && str_contains($communicationsAgenda, "comm_id: form.querySelector('input[name=\"comm_id\"]').value"),
    'Communication-specific required agenda fields and optional chairpersons are preserved' =>
        preg_match('/name="agenda_type"(?:(?!<\/div>).)*?required/s', $communicationsAgenda) === 1
        && preg_match('/name="venue"(?:(?!<\/div>).)*?required/s', $communicationsAgenda) === 1
        && str_contains($communicationsAgenda, 'Optional. Select the presiding SP members.'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }

    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Committee Communications agenda UI: OK\n");
