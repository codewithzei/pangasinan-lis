<?php

declare(strict_types=1);

$view = file_get_contents(__DIR__ . '/../resources/views/admin/inbox/show.php');
if ($view === false) {
    throw new RuntimeException('Could not read the Admin Inbox detail view.');
}

$documentInformationPosition = strpos($view, '>Document Information</h2>');
$sourceInformationPosition = strpos($view, '>Source Information</h2>');
$requiredFields = [
    'Tracking Number',
    'Document Type',
    'Date &amp; Time Received',
    'Current Phase',
    'Current Status',
    'Subject Matter',
];

if ($documentInformationPosition === false
    || $sourceInformationPosition === false
    || $documentInformationPosition >= $sourceInformationPosition
) {
    throw new RuntimeException('Document Information must appear before Source Information.');
}

foreach ($requiredFields as $field) {
    if (!str_contains($view, $field)) {
        throw new RuntimeException("Admin Inbox detail is missing the {$field} field.");
    }
}

echo 'Admin Inbox document information checks passed.' . PHP_EOL;
