<?php

declare(strict_types=1);

if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/pangasinan-lis');
}

function verifyAdminHistory(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function renderAdminHistoryPartial(string $partial, array $variables): string
{
    extract($variables, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../resources/views/partials/' . $partial . '.php';
    return (string) ob_get_clean();
}

function is_logged_in(): bool { return true; }
function auth_role(): string { return (string) ($GLOBALS['adminHistoryTestRole'] ?? ''); }
function flash_set(string $key, string $value): void {}
function dashboard_route_for_role(string $role): string { return 'dashboard'; }
function redirect(string $route): void { throw new RuntimeException('redirect:' . $route); }

$resubmissionHtml = renderAdminHistoryPartial('resubmission-relationship', [
    'resubmissionSharedDetailRoute' => 'admin/document-history',
    'resubmissionDetailQuery' => '&source=admin%2Ffiled',
    'resubmissionReference' => ['ref_id' => 77, 'ref_tracking_number' => 'TRK-2026-00066'],
    'relatedResubmissions' => [[
        'resubmitted_document_id' => 78,
        'resubmitted_tracking_number' => 'TRK-2026-00067',
    ]],
]);
verifyAdminHistory(
    str_contains($resubmissionHtml, '/admin/document-history/show?id=77')
        && str_contains($resubmissionHtml, '&amp;source=admin%2Ffiled')
        && str_contains($resubmissionHtml, '/admin/document-history/show?id=78')
        && !str_contains($resubmissionHtml, '/plenary/resubmissions/show'),
    'Admin resubmission links must open the Admin history viewer.'
);

$mfrHtml = renderAdminHistoryPartial('mfr-relationship', [
    'mfrSharedDetailRoute' => 'admin/document-history',
    'mfrDetailQuery' => '&source=admin%2Ffiled',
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
verifyAdminHistory(
    str_contains($mfrHtml, '/admin/document-history/show?id=88')
        && str_contains($mfrHtml, '&amp;source=admin%2Ffiled')
        && str_contains($mfrHtml, '/admin/document-history/show?id=89')
        && !str_contains($mfrHtml, '/plenary/resubmissions/show'),
    'Admin Motion for Reconsideration links must open the Admin history viewer.'
);

$routes = file_get_contents(__DIR__ . '/../routes/web.php');
verifyAdminHistory(
    $routes !== false
        && preg_match("/'admin\\/document-history\\/show'\\s*=>\\s*\\[(.*?)\\],/s", $routes, $routeMatch) === 1
        && str_contains($routeMatch[1], "'action'     => 'resubmissionShow'")
        && str_contains($routeMatch[1], "'AuthMiddleware'")
        && str_contains($routeMatch[1], "'RoleMiddleware'"),
    'Admin history viewing route must remain authenticated and role-checked.'
);

require_once __DIR__ . '/../app/middleware/RoleMiddleware.php';
$GLOBALS['route'] = 'admin/document-history/show';
$roleGate = new RoleMiddleware();
foreach (['Admin', 'Super Admin'] as $role) {
    $GLOBALS['adminHistoryTestRole'] = $role;
    $permitted = true;
    try {
        $roleGate->handle();
    } catch (RuntimeException $exception) {
        $permitted = false;
    }
    verifyAdminHistory($permitted, "{$role} must be able to access Admin history.");
}
$GLOBALS['adminHistoryTestRole'] = 'Receiving Staff';
$receivingStaffDenied = false;
try {
    $roleGate->handle();
} catch (RuntimeException $exception) {
    $receivingStaffDenied = $exception->getMessage() === 'redirect:dashboard';
}
verifyAdminHistory($receivingStaffDenied, 'Non-Admin roles must not access the Admin history route.');

$adminViews = [
    'inbox/show.php' => 'admin%2Finbox',
    'routed/show.php' => 'admin%2Frouted',
    'communications/show.php' => 'admin%2Fcommunications',
    'filed-documents/show.php' => 'admin%2Ffiled',
    'filed-documents/source-show.php' => 'admin%2Ffiled',
];
foreach ($adminViews as $viewPath => $sourceContext) {
    $view = file_get_contents(__DIR__ . '/../resources/views/admin/' . $viewPath);
    verifyAdminHistory(
        $view !== false
            && str_contains($view, "\$resubmissionSharedDetailRoute = 'admin/document-history';")
            && str_contains($view, "\$resubmissionDetailQuery = '&source={$sourceContext}';"),
        "Resubmission links must use Admin history in {$viewPath}."
    );
}

foreach ([
    'inbox/show.php' => 'admin%2Finbox',
    'routed/show.php' => 'admin%2Frouted',
    'filed-documents/show.php' => 'admin%2Ffiled',
    'filed-documents/source-show.php' => 'admin%2Ffiled',
] as $viewPath => $sourceContext) {
    $view = file_get_contents(__DIR__ . '/../resources/views/admin/' . $viewPath);
    verifyAdminHistory(
        $view !== false
            && str_contains($view, "\$mfrSharedDetailRoute = 'admin/document-history';")
            && str_contains($view, "\$mfrDetailQuery = '&source={$sourceContext}';"),
        "Motion links must use Admin history in {$viewPath}."
    );
}

$historyController = file_get_contents(__DIR__ . '/../app/controllers/Plenary/PlenaryReadingController.php');
$sidebar = file_get_contents(__DIR__ . '/../resources/views/layouts/sidebar.php');
verifyAdminHistory(
    $historyController !== false
        && str_contains($historyController, "\$isAdminHistoryView =")
        && str_contains($historyController, "\$documentHistoryBackRoute = \$adminHistorySource;")
        && str_contains($historyController, "\$mfrSharedDetailRoute = 'admin/document-history';")
        && $sidebar !== false
        && str_contains($sidebar, "\$currentRoute === 'admin/document-history/show'")
        && str_contains($sidebar, "\$_GET['source'] : 'admin/routed';"),
    'Admin history must keep its originating Admin navigation and return destination.'
);

echo "Admin document history link checks passed." . PHP_EOL;
