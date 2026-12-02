<?php

declare(strict_types=1);

$view = file_get_contents(__DIR__ . '/../resources/views/spsec/communications/show.php');
if ($view === false) {
    throw new RuntimeException('Could not read the SP Secretary communication detail view.');
}

$mainColumn = strpos($view, 'class="order-1 flex flex-col gap-6 lg:col-span-2"');
$documentInformation = strpos($view, '>Document Information</h2>');
$resubmissionLinks = strpos($view, "require __DIR__ . '/../../partials/resubmission-relationship.php';");
$sourceInformation = strpos($view, '>Source Information</h2>');
$sidebar = strpos($view, 'class="order-2 space-y-6"');
$checklist = strpos($view, '>Checklist</h2>');
$metadata = strpos($view, '>Metadata</h2>');

if ($mainColumn === false
    || $documentInformation === false
    || $resubmissionLinks === false
    || $sourceInformation === false
    || $sidebar === false
    || $checklist === false
    || $metadata === false
    || !($mainColumn < $documentInformation
        && $documentInformation < $resubmissionLinks
        && $resubmissionLinks < $sourceInformation
        && $sourceInformation < $sidebar
        && $sidebar < $checklist
        && $checklist < $metadata)
) {
    throw new RuntimeException('Document Information must lead, the checklist must precede Metadata, and the Metadata sidebar must follow the main content on responsive layouts.');
}

echo 'SP Secretary communication detail responsive order checks passed.' . PHP_EOL;
