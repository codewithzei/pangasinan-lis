<?php

$root = dirname(__DIR__);
$viewPath = $root . '/resources/views/plenary/referred-to-committee/index.php';
$controllerPath = $root . '/app/controllers/Plenary/PlenaryReadingController.php';
$src = file_get_contents($viewPath);
$controllerSrc = file_get_contents($controllerPath);
$listMethodStart = strpos($controllerSrc, 'public function referredToCommitteeIndex(): void');
$listMethodEnd = $listMethodStart !== false
    ? strpos($controllerSrc, 'public function secondReadingIndex(): void', $listMethodStart)
    : false;
$listMethodSrc = $listMethodStart !== false && $listMethodEnd !== false
    ? substr($controllerSrc, $listMethodStart, $listMethodEnd - $listMethodStart)
    : '';

$checks = [
    'committee table column removed' => !str_contains($src, '<th class="w-[18%] px-4 py-3 font-medium">Committee(s)</th>'),
    'empty row spans remaining columns' => str_contains($src, '<td colspan="4" class="px-6 py-16 text-center">'),
    'desktop tracking number is plain text' => str_contains($src, '<span class="text-sm font-medium text-gray-900"><?= htmlspecialchars($row[\'tracking_number\']) ?></span>'),
    'mobile tracking number is plain text' => str_contains($src, '<span class="break-all text-sm font-semibold text-gray-900"><?= htmlspecialchars($row[\'tracking_number\']) ?></span>'),
    'committee information removed from mobile cards' => !str_contains($src, '>Committee(s)</p>'),
    'outcome badges use shared status palette and dots' => str_contains($src, 'bg-emerald-50 text-emerald-700')
        && str_contains($src, 'bg-amber-50 text-amber-700')
        && str_contains($src, 'h-1.5 w-1.5 shrink-0 rounded-full'),
    'document type badge style is consistent on desktop and mobile' => substr_count($src, 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium') === 2,
    'tab counters use active and inactive styles' => str_contains($src, "bg-primary/10 text-primary' : 'bg-gray-100 text-gray-600'"),
    'removed committee field is no longer queried for this list' => $listMethodSrc !== ''
        && !str_contains($listMethodSrc, 'AS committee_names'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

$trackingNumberLinks = [
    '<a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, \'UTF-8\') ?>" class="text-sm font-medium text-gray-900 hover:text-primary hover:underline"><?= htmlspecialchars($row[\'tracking_number\']) ?></a>',
    '<a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, \'UTF-8\') ?>" class="break-all text-sm font-semibold text-primary hover:underline"><?= htmlspecialchars($row[\'tracking_number\']) ?></a>',
];
foreach ($trackingNumberLinks as $link) {
    if (str_contains($src, $link)) {
        fwrite(STDOUT, "[FAIL] tracking number should not be a link\n");
        exit(1);
    }
}
fwrite(STDOUT, "[PASS] tracking number links removed\n");

fwrite(STDOUT, "Plenary referred-to-committee list UI regression: OK\n");
