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

$primaryAttachment = $attachments[0] ?? null;
$primaryExtension = strtolower(pathinfo((string) ($primaryAttachment['file_name'] ?? ''), PATHINFO_EXTENSION));
$downloadUrl = $primaryAttachment
    ? BASE_URL . '/public/portal/download-attachment?id=' . (int) $primaryAttachment['id']
        . (($document['record_source'] ?? '') === 'workflow' ? '&source=workflow-final' : '')
    : '';
$previewUrl = $primaryAttachment && in_array($primaryExtension, ['pdf', 'docx', 'png', 'jpg', 'jpeg', 'gif', 'webp'], true)
    ? $downloadUrl . '&mode=inline'
    : '';
$downloadName = $primaryAttachment['file_name'] ?? '';
$isMockData = false;
$relatedDocuments = [];
require __DIR__ . '/document-viewer.php';
?>
