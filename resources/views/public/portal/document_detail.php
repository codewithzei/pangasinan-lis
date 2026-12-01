<?php
if (($document['record_source'] ?? '') !== 'workflow') {
    $publicTimeline = [
        [
            'title' => 'Document Approved',
            'date' => $document['date_approved'] ?? null,
        ],
        [
            'title' => 'Added to Public Records',
            'date' => $document['created_at'] ?? null,
        ],
    ];
    $publicTimeline = array_values(array_filter(
        $publicTimeline,
        static fn(array $item): bool => !empty($item['date'])
    ));
    usort(
        $publicTimeline,
        static fn(array $a, array $b): int => strtotime((string) $a['date']) <=> strtotime((string) $b['date'])
    );
}

$primaryAttachment = null;
foreach ($attachments as $attachment) {
    if (strtolower(pathinfo((string) $attachment['file_name'], PATHINFO_EXTENSION)) === 'pdf') {
        $primaryAttachment = $attachment;
        break;
    }
}
$downloadAttachment = $primaryAttachment ?? ($attachments[0] ?? null);
$downloadUrl = $downloadAttachment
    ? BASE_URL . '/public/portal/download-attachment?id=' . (int) $downloadAttachment['id']
        . (($document['record_source'] ?? '') === 'workflow' ? '&source=workflow' : '')
    : '';
$previewUrl = $primaryAttachment
    ? $downloadUrl . '&mode=inline'
    : '';
$downloadName = $downloadAttachment['file_name'] ?? '';
$isMockData = false;
$relatedDocuments = [];
require __DIR__ . '/document-viewer.php';
?>
