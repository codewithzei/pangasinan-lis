<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/committee/referred/index.php');
$pagination = (string) file_get_contents($root . '/resources/views/committee/referred/_pagination.php');

$checks = [
    'blue workflow banner' => str_contains($view, 'bg-gradient-to-br from-primary'),
    'endorse action exists on desktop and mobile cards' => substr_count($view, '/committee/referred/endorse?id=') >= 2,
    'workflow summary cards' => str_contains($view, 'At a glance')
        && str_contains($view, "'Ready for Agenda', \$readyForAgendaCount"),
    'all workflow tabs use responsive table cards' => substr_count($view, '<table class="referred-table') === 4
        && substr_count($view, 'data-label="Tracking #"') === 4,
    'tracking cell header is concise and still includes proposed number and cycle' => substr_count($view, '>Tracking #</th>') === 4
        && substr_count($view, '>Tracking #</p>') === 1
        && substr_count($view, "if (!empty(\$doc['proposed_number']))") >= 4
        && substr_count($view, 'Cycle #') >= 4
        && !str_contains($view, 'Proposed #')
        && substr_count((string) file_get_contents($root . '/app/controllers/Committee/CommitteeReferredController.php'), 'pdd.proposed_number') >= 4,
    'tracking number is rendered as plain text in every tab' => substr_count($view, '<?= htmlspecialchars($doc[\'tracking_number\']) ?>') >= 4,
    'subject matter and document type are combined in detail tabs' => substr_count($view, '>Subject Matter / Document Type</th>') === 2
        && substr_count($view, 'data-label="Subject Matter / Document Type"') === 2,
    'full subject matter wraps without truncation in every tab' => substr_count($view, 'whitespace-normal break-words') >= 4
        && substr_count($view, '<?= htmlspecialchars($doc[\'subject_matter\'] ?? \'—\') ?>') >= 4,
    'subject matter column has a desktop width cap' => str_contains($view, '.referred-table {')
        && str_contains($view, 'width: 28%;'),
    'referred table omits remarks and shows its incoming referrer' => !str_contains($view, '>Remarks</th>')
        && !str_contains($view, 'data-label="Remarks"')
        && str_contains($view, '>Referred By</th>')
        && str_contains((string) file_get_contents($root . '/app/controllers/Committee/CommitteeReferredController.php'), 'rb.id  = referral.routed_by'),
    'referred table uses only Date Referred' => substr_count($view, '>Date Referred</th>') === 1
        && substr_count($view, 'data-label="Date Referred"') === 1
        && !str_contains($view, '>Date Referred / Referred By</th>')
        && !str_contains($view, 'data-label="Date Referred / Referred By"')
        && !str_contains($view, '>Date Referred / Referred By</th>'),
    'mobile tables stack into cards without horizontal table layout' => substr_count($view, 'divide-y divide-gray-100 2xl:hidden') === 4
        && str_contains($view, '@media (max-width: 1279px)')
        && str_contains($view, 'grid-template-columns: minmax(7rem, 34%) minmax(0, 1fr)')
        && str_contains($view, '.referred-table td > span.inline-flex')
        && str_contains($view, 'justify-self: start;')
        && str_contains($view, 'width: fit-content;')
        && str_contains($view, '.referred-table thead'),
    'mobile filters use a bottom sheet' => str_contains($view, 'id="referred-filter-sheet"')
        && str_contains($view, 'data-referred-filter-open')
        && substr_count($view, 'type="button" data-referred-filter-open') === 4
        && substr_count($view, 'aria-label="Open filters"') === 4
        && substr_count($view, 'aria-label="Filter by document type"') === 4
        && substr_count($view, 'name="search" value="<?= htmlspecialchars($search) ?>"') === 4
        && str_contains($view, 'Apply Filters'),
    'status pills include soft backgrounds and dots' => substr_count($view, 'h-1.5 w-1.5 rounded-full') >= 4
        && str_contains($view, 'background-color:<?= $stColor ?>1a; color:<?= $stColor ?>;'),
    'for opinion offices show one initially and can be toggled' =>
        str_contains($view, 'data-office-section')
        && substr_count($view, 'officeIndex >= 1') >= 2
        && str_contains($view, 'data-office-toggle')
        && str_contains($view, "toggle.textContent = expanded"),
    'pagination preserves filters and wraps responsively' => str_contains($pagination, 'referredQueryWith')
        && str_contains($pagination, 'flex-wrap items-center justify-center')
        && str_contains($pagination, 'Showing page')
        && !str_contains($pagination, 'if ($totalPages > 1)'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Committee referred UI regression: OK\n");
