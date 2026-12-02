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

function verifySpsecNotedDetail(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$routes = require __DIR__ . '/../routes/web.php';
$detailRoute = $routes['spsec/noted-documents/show'] ?? null;
verifySpsecNotedDetail(
    is_array($detailRoute)
        && ($detailRoute['controller'] ?? '') === 'Spsec/SpsecNotedDocumentsController'
        && ($detailRoute['action'] ?? '') === 'show'
        && in_array('AuthMiddleware', $detailRoute['middleware'] ?? [], true)
        && in_array('RoleMiddleware', $detailRoute['middleware'] ?? [], true),
    'SP Secretary noted details must use the authenticated dedicated route.'
);

$controller = file_get_contents(__DIR__ . '/../app/controllers/Spsec/SpsecNotedDocumentsController.php');
verifySpsecNotedDetail(
    $controller !== false
        && str_contains($controller, "BASE_URL . '/spsec/noted-documents/show?id='")
        && str_contains($controller, "resources/views/spsec/noted-documents/show.php")
        && str_contains($controller, "dr.from_phase = 'SP_SECRETARY'")
        && str_contains($controller, "dr.to_phase = 'SP_SECRETARY'")
        && str_contains($controller, 'FROM document_assignments da')
        && str_contains($controller, 'FROM document_checklist_items dci')
        && str_contains($controller, 'getDocumentEvents($documentId)'),
    'The SP Secretary noted list and detail must use the standalone noted-document view.'
);

$document = [
    'tracking_number' => 'TRK-2026-00069',
    'document_type_name' => 'Communication',
    'document_type_badge_color' => '#2563EB',
    'status' => 'Noted',
    'status_badge_color' => '#059669',
    'date_received' => '2026-11-23',
    'time_received' => '20:45:00',
    'current_phase' => 'SP_SECRETARY',
    'subject_matter' => '11/23 COMMUNICATION SP',
    'remarks' => 'Document note',
    'noted_at' => '2026-11-23 21:00:00',
    'noted_by_username' => 'spsecretary',
    'noted_remarks' => 'Marked as noted',
    'source_type' => 'SP Member',
    'source_name' => 'Member Office',
    'created_at' => '2026-11-23 20:40:00',
    'created_by_username' => 'receiving',
    'updated_at' => '2026-11-23 21:00:00',
    'updated_by_username' => 'spsecretary',
    'route_count' => 3,
    'is_public' => 0,
];
$assignments = [[
    'phase' => 'SP_SECRETARY',
    'decision' => 'NOTED',
    'role_name' => 'SP Secretary',
    'received_at' => '2026-11-23 20:45:00',
    'completed_at' => '2026-11-23 21:00:00',
    'accepted_by_username' => 'spsecretary',
]];
$documentEvents = [[
    'event_type' => 'DOCUMENT_NOTED',
    'event_label' => 'Marked as Noted',
    'phase' => 'SP_SECRETARY',
    'created_at' => '2026-11-23 21:00:00',
    'performed_by_name' => 'SP Secretary',
]];
$checklistItems = [[
    'is_completed' => 1,
    'completed_at' => '2026-11-23 21:00:00',
    'checklist_name' => 'Review completed',
    'checklist_description' => 'Verify the document details.',
    'completed_by_username' => 'spsecretary',
]];
$attachments = [[
    'stored_path' => 'uploads/documents/example.pdf',
    'file_name' => 'example.pdf',
    'file_size' => 1024,
    'phase' => 'SP_SECRETARY',
    'created_at' => '2026-11-23 20:45:00',
    'uploaded_by_username' => 'spsecretary',
]];
$backUrl = '/pangasinan-lis/spsec/noted-documents?tab=ordinances';
ob_start();
require __DIR__ . '/../resources/views/spsec/noted-documents/show.php';
$html = (string) ob_get_clean();
verifySpsecNotedDetail(
    str_contains($html, 'TRK-2026-00069')
        && str_contains($html, 'background-color: #2563EB1a; color: #2563EB;')
        && str_contains($html, 'rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-700')
        && preg_match('/<span class="mt-1 inline-flex items-center rounded-lg border border-gray-200 bg-gray-50[^"]*">\s*SP Secretary\s*<\/span>/', $html) === 1
        && str_contains($html, '<dd class="mt-1 whitespace-pre-wrap break-words text-sm leading-relaxed text-gray-800">11/23 COMMUNICATION SP</dd>')
        && str_contains($html, 'Date Noted')
        && str_contains($html, 'Marked as Noted By')
        && str_contains($html, 'Source Information')
        && str_contains($html, 'example.pdf')
        && str_contains($html, 'Action History')
        && str_contains($html, 'Assignment History')
        && str_contains($html, 'lg:grid-cols-3')
        && str_contains($html, '<aside class="min-w-0 space-y-6">')
        && str_contains($html, 'Checklist')
        && str_contains($html, 'Review completed')
        && str_contains($html, 'Metadata')
        && str_contains($html, 'Route Count')
        && str_contains($html, 'receiving')
        && str_contains($html, $backUrl)
        && !str_contains($html, '/spsec/inbox/show'),
    'The dedicated noted details view must render the document record and return to Noted Documents.'
);

$checklistItems = [];
ob_start();
require __DIR__ . '/../resources/views/spsec/noted-documents/show.php';
$emptyChecklistHtml = (string) ob_get_clean();
verifySpsecNotedDetail(
    str_contains($emptyChecklistHtml, 'No checklist items')
        && str_contains($emptyChecklistHtml, 'mx-auto h-10 w-10 text-gray-400')
        && !str_contains($emptyChecklistHtml, 'Review completed'),
    'An empty checklist must show its own illustrated empty state.'
);

echo 'SP Secretary noted document detail checks passed.' . PHP_EOL;
