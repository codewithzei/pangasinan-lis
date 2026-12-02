<?php

declare(strict_types=1);

if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/pangasinan-lis');
}

function renderLinkedDocumentPartial(string $partial, array $variables): string
{
    extract($variables, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../resources/views/partials/' . $partial . '.php';
    return (string) ob_get_clean();
}

function verifyLinkedDocument(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool { return true; }
}
if (!function_exists('auth_role')) {
    function auth_role(): string { return (string) ($GLOBALS['linkedDocumentTestRole'] ?? ''); }
}
if (!function_exists('flash_set')) {
    function flash_set(string $key, string $value): void {}
}
if (!function_exists('dashboard_route_for_role')) {
    function dashboard_route_for_role(string $role): string { return 'dashboard'; }
}
if (!function_exists('redirect')) {
    function redirect(string $route): void { throw new RuntimeException('redirect:' . $route); }
}

$routes = file_get_contents(__DIR__ . '/../routes/web.php');
$roleMiddleware = file_get_contents(__DIR__ . '/../app/middleware/RoleMiddleware.php');
verifyLinkedDocument(
    $routes !== false
        && preg_match("/'plenary\\/resubmissions\\/show'\\s*=>\\s*\\[(.*?)\\],/s", $routes, $routeMatch) === 1
        && str_contains($routeMatch[1], "'AuthMiddleware'")
        && str_contains($routeMatch[1], "'RoleMiddleware'"),
    'The shared detail page must retain both authentication and role checks.'
);
verifyLinkedDocument(
    $roleMiddleware !== false
        && str_contains($roleMiddleware, "\$route === 'plenary/resubmissions/show'")
        && str_contains($roleMiddleware, "'Receiving Staff'")
        && str_contains($roleMiddleware, "'Admin'")
        && str_contains($roleMiddleware, "'SP Secretary'")
        && str_contains($roleMiddleware, "'Plenary'")
        && str_contains($roleMiddleware, "'Committee'"),
    'The shared detail route must allow each existing workflow role.'
);
require_once __DIR__ . '/../app/middleware/RoleMiddleware.php';
$GLOBALS['route'] = 'plenary/resubmissions/show';
$roleGate = new RoleMiddleware();
foreach (['Super Admin', 'Receiving Staff', 'Admin', 'SP Secretary', 'Plenary', 'Committee'] as $role) {
    $GLOBALS['linkedDocumentTestRole'] = $role;
    $permitted = true;
    try {
        $roleGate->handle();
    } catch (RuntimeException $exception) {
        $permitted = false;
    }
    verifyLinkedDocument($permitted, "The {$role} role must be allowed to view linked document history.");
}
$GLOBALS['linkedDocumentTestRole'] = 'Unknown role';
$unknownRoleDenied = false;
try {
    $roleGate->handle();
} catch (RuntimeException $exception) {
    $unknownRoleDenied = $exception->getMessage() === 'redirect:dashboard';
}
verifyLinkedDocument($unknownRoleDenied, 'Unknown roles must not access the shared detail route.');

$resubmissionHtml = renderLinkedDocumentPartial('resubmission-relationship', [
    'mfrDetailRoute' => 'committee/inbox',
    'resubmissionSharedDetailRoute' => 'committee/hearing/document-history',
    'resubmissionDetailQuery' => '&source=committee%2Fhearing',
    'resubmissionReference' => [
        'ref_id' => 77,
        'ref_tracking_number' => 'TRK-2026-00066',
        'ref_subject_matter' => 'Linked prior document',
    ],
    'relatedResubmissions' => [[
        'resubmitted_document_id' => 78,
        'resubmitted_tracking_number' => 'TRK-2026-00067',
        'resubmitted_subject_matter' => 'Resubmitted document',
    ]],
]);
verifyLinkedDocument(
    str_contains($resubmissionHtml, '/committee/hearing/document-history/show?id=77')
        && str_contains($resubmissionHtml, '&amp;source=committee%2Fhearing')
        && str_contains($resubmissionHtml, '/committee/hearing/document-history/show?id=78')
        && !str_contains($resubmissionHtml, '/committee/inbox/show'),
    'Resubmission links from Hearings must use the Committee history route and retain sidebar context.'
);

$sidebar = file_get_contents(__DIR__ . '/../resources/views/layouts/sidebar.php');
verifyLinkedDocument(
    $sidebar !== false
        && str_contains($sidebar, "\$_GET['source'] ?? ''")
        && str_contains($sidebar, "=== 'committee/hearing'")
        && str_contains($sidebar, "\$currentRoute = 'committee/hearing';")
        && str_contains($sidebar, "\$currentRoute = 'plenary/status-list';"),
    'The detail page sidebar must highlight its originating workflow section.'
);

$mfrHtml = renderLinkedDocumentPartial('mfr-relationship', [
    'mfrDetailRoute' => 'committee/inbox',
    'mfrLink' => [
        'ref_id' => 88,
        'ref_tracking_number' => 'TRK-CASE-88',
        'ref_document_type_name' => 'Administrative Cases',
        'ref_subject_matter' => 'Case subject',
    ],
    'relatedMotions' => [[
        'mfr_document_id' => 89,
        'mfr_tracking_number' => 'TRK-MFR-89',
    ]],
]);
verifyLinkedDocument(
    str_contains($mfrHtml, '/plenary/resubmissions/show?id=88')
        && str_contains($mfrHtml, '/plenary/resubmissions/show?id=89')
        && !str_contains($mfrHtml, '/committee/inbox/show'),
    'MFR links must open the shared read-only detail page.'
);

$readingController = file_get_contents(__DIR__ . '/../app/controllers/Plenary/PlenaryReadingController.php');
verifyLinkedDocument(
    $readingController !== false
        && str_contains($readingController, '$this->isResubmissionDetailView = true;')
        && str_contains($readingController, '$this->statusListShow();')
        && str_contains($readingController, "stripos(\$documentTypeName, 'motion for reconsideration') !== false"),
    'The shared detail page must render linked MFR documents through the history view.'
);

$committeeViews = [
    'inbox/show.php' => ['committee/inbox', '$documentId'],
    'communications/show.php' => ['committee/communications', '$commId'],
    'cases/show.php' => ['committee/cases', '$caseId'],
];
foreach ($committeeViews as $viewPath => [$source, $returnId]) {
    $view = file_get_contents(__DIR__ . '/../resources/views/committee/' . $viewPath);
    verifyLinkedDocument(
        $view !== false
            && str_contains($view, "\$resubmissionSharedDetailRoute = 'committee/hearing/document-history';")
            && str_contains($view, "'source' => '{$source}'")
            && str_contains($view, "'return_id' => {$returnId}"),
        "Resubmission links from committee/{$viewPath} must use Committee history and preserve their origin."
    );
}
verifyLinkedDocument(
    $readingController !== false
        && str_contains($readingController, "'committee/inbox' => [")
        && str_contains($readingController, "'committee/communications' => [")
        && str_contains($readingController, "'committee/cases' => [")
        && str_contains($readingController, "\$documentHistoryBackRoute = \$returnRoute;")
        && $sidebar !== false
        && str_contains($sidebar, "'committee/inbox',")
        && str_contains($sidebar, "'committee/communications',")
        && str_contains($sidebar, "'committee/cases',"),
    'Committee history links must return to the originating section and highlight its navigation.'
);

echo "Linked document viewing checks passed." . PHP_EOL;