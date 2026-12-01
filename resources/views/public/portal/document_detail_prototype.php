<?php
$downloadUrl = !empty($document['attachment'])
    ? BASE_URL . '/public/portal/sample-download?document=' . rawurlencode((string) $document['mock_id'])
    : '';
$previewUrl = $downloadUrl !== ''
    ? $downloadUrl . '&mode=inline'
    : '';
$downloadName = !empty($document['attachment']) ? basename((string) $document['attachment']) : '';
$isMockData = true;
$attachments = [];
$authors = [];
$committees = [];
$publicTimeline = [];
require __DIR__ . '/document-viewer.php';
?>
