<?php

declare(strict_types=1);

if (!defined('BASE_URL')) {
    define('BASE_URL', '/pangasinan-lis');
}

if (!function_exists('escape_trimmed_text')) {
    function escape_trimmed_text(mixed $value): string
    {
        return htmlspecialchars(trim((string) ($value ?? '')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

function verifyAdminNotedDetail(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$routes = require __DIR__ . '/../routes/web.php';
$detailRoute = $routes['admin/noted-documents/show'] ?? null;
verifyAdminNotedDetail(
    is_array($detailRoute)
        && ($detailRoute['controller'] ?? '') === 'Admin/AdminNotedDocumentsController'
        && ($detailRoute['action'] ?? '') === 'show'
        && in_array('AuthMiddleware', $detailRoute['middleware'] ?? [], true)
        && in_array('RoleMiddleware', $detailRoute['middleware'] ?? [], true),
    'Admin noted details must use the authenticated dedicated route.'
);

$controller = file_get_contents(__DIR__ . '/../app/controllers/Admin/AdminNotedDocumentsController.php');
verifyAdminNotedDetail(
    $controller !== false
        && str_contains($controller, "BASE_URL . '/admin/noted-documents/show?id='")
        && str_contains($controller, "resources/views/admin/noted-documents/show.php")
        && str_contains($controller, "dr.from_phase = 'ADMIN'")
        && str_contains($controller, "dr.to_phase = 'ADMIN'")
        && str_contains($controller, 'FROM document_assignments da')
        && str_contains($controller, 'FROM document_checklist_items dci')
        && str_contains($controller, 'getDocumentEvents($documentId)'),
    'Admin noted list and detail must use a standalone view backed by Admin Noted records.'
);

$document = [
    'tracking_number' => 'TRK-2026-00029',
    'document_type_name' => 'Provincial Resolution',
    'document_type_badge_color' => '#2563EB',
    'status' => 'Noted',
    'status_badge_color' => '#059669',
    'current_phase' => 'ADMIN',
    'subject_matter' => 'Admin noted detail test',
];
$attachments = [];
$assignments = [];
$checklistItems = [];
$documentEvents = [];
$backUrl = '/pangasinan-lis/admin/noted-documents?tab=resolutions&page=1';
ob_start();
require __DIR__ . '/../resources/views/admin/noted-documents/show.php';
$html = (string) ob_get_clean();
verifyAdminNotedDetail(
    str_contains($html, 'ADMIN · NOTED DOCUMENT')
        && str_contains($html, 'TRK-2026-00029')
        && str_contains($html, 'Document Information')
        && str_contains($html, 'Action History')
        && str_contains($html, 'Assignment History')
        && str_contains($html, 'Checklist')
        && str_contains($html, 'Metadata')
        && str_contains($html, htmlspecialchars($backUrl))
        && !str_contains($html, '/admin/inbox/show')
        && !str_contains($html, '/spsec/noted-documents/show'),
    'The Admin Noted detail must render its own read-only page and return to Admin Noted Documents.'
);

$attachments = [[
    'file_name' => 'sample.pdf',
    'stored_path' => 'uploads/documents/sample.pdf',
    'file_size' => 1024,
    'phase' => 'ADMIN',
    'created_at' => '2026-12-02 12:00:00',
]];
ob_start();
require __DIR__ . '/../resources/views/admin/noted-documents/show.php';
$attachmentHtml = (string) ob_get_clean();
verifyAdminNotedDetail(
    str_contains($attachmentHtml, 'data-attachment-preview')
        && str_contains($attachmentHtml, 'border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700')
        && preg_match('/>\s*Preview\s*<\/a>/', $attachmentHtml) === 1
        && preg_match('/<a\b[^>]*\sdownload(?:\s|>)/', $attachmentHtml) !== 1,
    'Admin Noted attachments must offer a neutral outlined Preview action without a separate Download button.'
);

echo 'Admin noted document detail checks passed.' . PHP_EOL;
