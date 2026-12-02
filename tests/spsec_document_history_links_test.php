<?php

declare(strict_types=1);

if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/pangasinan-lis');
}

function verifySpsecHistory(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function renderSpsecHistoryPartial(string $partial, array $variables): string
{
    extract($variables, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../resources/views/partials/' . $partial . '.php';
    return (string) ob_get_clean();
}

function is_logged_in(): bool { return true; }
function auth_role(): string { return (string) ($GLOBALS['spsecHistoryTestRole'] ?? ''); }
function flash_set(string $key, string $value): void {}
function dashboard_route_for_role(string $role): string { return 'dashboard'; }
function redirect(string $route): void { throw new RuntimeException('redirect:' . $route); }

$sourceContext = 'spsec%2Frouted';
$resubmissionHtml = renderSpsecHistoryPartial('resubmission-relationship', [
    'resubmissionSharedDetailRoute' => 'spsec/document-history',
    'resubmissionDetailQuery' => '&source=' . $sourceContext,
    'resubmissionReference' => ['ref_id' => 77, 'ref_tracking_number' => 'TRK-2026-00066'],
    'relatedResubmissions' => [[
        'resubmitted_document_id' => 78,
        'resubmitted_tracking_number' => 'TRK-2026-00067',
    ]],
]);
verifySpsecHistory(
    str_contains($resubmissionHtml, '/spsec/document-history/show?id=77')
        && str_contains($resubmissionHtml, '&amp;source=' . $sourceContext)
        && str_contains($resubmissionHtml, '/spsec/document-history/show?id=78')
        && !str_contains($resubmissionHtml, '/plenary/resubmissions/show'),
    'SP Secretary resubmission links must use the SP Secretary history route and retain source context.'
);

$mfrHtml = renderSpsecHistoryPartial('mfr-relationship', [
    'mfrSharedDetailRoute' => 'spsec/document-history',
    'mfrDetailQuery' => '&source=' . $sourceContext,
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
verifySpsecHistory(
    str_contains($mfrHtml, '/spsec/document-history/show?id=88')
        && str_contains($mfrHtml, '&amp;source=' . $sourceContext)
        && str_contains($mfrHtml, '/spsec/document-history/show?id=89')
        && !str_contains($mfrHtml, '/plenary/resubmissions/show'),
    'SP Secretary Motion for Reconsideration links must use the SP Secretary history route.'
);

$routes = file_get_contents(__DIR__ . '/../routes/web.php');
verifySpsecHistory(
    $routes !== false
        && preg_match("/'spsec\\/document-history\\/show'\\s*=>\\s*\\[(.*?)\\],/s", $routes, $routeMatch) === 1
        && str_contains($routeMatch[1], "'action'     => 'resubmissionShow'")
        && str_contains($routeMatch[1], "'AuthMiddleware'")
        && str_contains($routeMatch[1], "'RoleMiddleware'"),
    'SP Secretary history route must remain authenticated and role-checked.'
);

require_once __DIR__ . '/../app/middleware/RoleMiddleware.php';
$GLOBALS['route'] = 'spsec/document-history/show';
$roleGate = new RoleMiddleware();
foreach (['SP Secretary', 'Super Admin'] as $role) {
    $GLOBALS['spsecHistoryTestRole'] = $role;
    $permitted = true;
    try {
        $roleGate->handle();
    } catch (RuntimeException $exception) {
        $permitted = false;
    }
    verifySpsecHistory($permitted, "{$role} must be able to access SP Secretary history.");
}
$GLOBALS['spsecHistoryTestRole'] = 'Admin';
$adminDenied = false;
try {
    $roleGate->handle();
} catch (RuntimeException $exception) {
    $adminDenied = $exception->getMessage() === 'redirect:dashboard';
}
verifySpsecHistory($adminDenied, 'Admin must not access the SP Secretary history route.');

$spsecViews = [
    'inbox/show.php',
    'routed/show.php',
    'communications/show.php',
    'comm-inbox/show.php',
    'comm-first-reading/show.php',
];
foreach ($spsecViews as $viewPath) {
    $view = file_get_contents(__DIR__ . '/../resources/views/spsec/' . $viewPath);
    verifySpsecHistory(
        $view !== false && str_contains($view, "\$resubmissionSharedDetailRoute = 'spsec/document-history';"),
        "SP Secretary resubmission links must use its history route in {$viewPath}."
    );
}

foreach (['inbox/show.php', 'routed/show.php'] as $viewPath) {
    $view = file_get_contents(__DIR__ . '/../resources/views/spsec/' . $viewPath);
    verifySpsecHistory(
        $view !== false && str_contains($view, "\$mfrSharedDetailRoute = 'spsec/document-history';"),
        "SP Secretary MFR links must use its history route in {$viewPath}."
    );
}

$historyController = file_get_contents(__DIR__ . '/../app/controllers/Plenary/PlenaryReadingController.php');
$sidebar = file_get_contents(__DIR__ . '/../resources/views/layouts/sidebar.php');
verifySpsecHistory(
    $historyController !== false
        && str_contains($historyController, "\$isSpsecHistoryView =")
        && str_contains($historyController, "\$documentHistoryBackRoute = \$spsecHistorySource;")
        && str_contains($sidebar, "\$currentRoute === 'spsec/document-history/show'")
        && str_contains($sidebar, "'spsec/routed' => 'spsec/routed'"),
    'SP Secretary history must retain its source for back navigation and sidebar highlighting.'
);

echo "SP Secretary document history link checks passed." . PHP_EOL;
