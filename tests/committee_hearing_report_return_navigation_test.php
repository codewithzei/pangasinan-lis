<?php

declare(strict_types=1);

$root = dirname(__DIR__);

if (!defined('BASE_URL')) {
    define('BASE_URL', '/pangasinan-lis');
}

require_once $root . '/app/controllers/Committee/CommitteeHearingController.php';

$controller = (new ReflectionClass(CommitteeHearingController::class))->newInstanceWithoutConstructor();

$invokePrivate = static function (string $methodName, array $arguments) use ($controller) {
    $method = new ReflectionMethod(CommitteeHearingController::class, $methodName);
    $method->setAccessible(true);
    return $method->invokeArgs($controller, $arguments);
};

$source = [
    'return_tab' => 'approved',
    'return_search' => 'draft bill',
    'return_document_type_id' => '3',
    'return_page' => '4',
];

$reportFormUrl = $invokePrivate('committeeReportFormUrl', [33, 17, $source]);
$reportFormParams = [];
parse_str((string) parse_url($reportFormUrl, PHP_URL_QUERY), $reportFormParams);

$returnParams = $invokePrivate('hearingReturnParams', [$source]);
$hearingListUrl = $invokePrivate('committeeHearingListUrl', [$returnParams]);
$hearingListParams = [];
parse_str((string) parse_url($hearingListUrl, PHP_URL_QUERY), $hearingListParams);

$reportView = file_get_contents($root . '/resources/views/committee/hearing/report.php');
$hearingIndex = file_get_contents($root . '/resources/views/committee/hearing/index.php');
$hearingShow = file_get_contents($root . '/resources/views/committee/hearing/show.php');
$hearingController = file_get_contents($root . '/app/controllers/Committee/CommitteeHearingController.php');

$checks = [
    'report form URL keeps document and hearing IDs' =>
        ($reportFormParams['document_id'] ?? null) === '33'
        && ($reportFormParams['hearing_id'] ?? null) === '17',
    'report form URL carries list filters and page' =>
        ($reportFormParams['return_tab'] ?? null) === 'approved'
        && ($reportFormParams['return_search'] ?? null) === 'draft bill'
        && ($reportFormParams['return_document_type_id'] ?? null) === '3'
        && ($reportFormParams['return_page'] ?? null) === '4',
    'back URL returns to the filtered hearing list' =>
        parse_url($hearingListUrl, PHP_URL_PATH) === '/pangasinan-lis/committee/hearing'
        && ($hearingListParams['tab'] ?? null) === 'approved'
        && ($hearingListParams['search'] ?? null) === 'draft bill'
        && ($hearingListParams['document_type_id'] ?? null) === '3'
        && ($hearingListParams['page'] ?? null) === '4',
    'report form and both create-report entry points preserve return context' =>
        str_contains($reportView, 'name="return_tab"')
        && str_contains($reportView, '$reportBackUrl')
        && str_contains($hearingIndex, 'hearingReportUrl(')
        && str_contains($hearingShow, '$createReportParams'),
    'agenda-free recorded hearings can create reports regardless of document type' =>
        substr_count($hearingIndex, "hearingReportUrl((int) \$doc['document_id'], (int) \$doc['hearing_id']") === 4
        && str_contains($hearingController, 'LEFT JOIN agendas ag ON ag.id = ch.agenda_id')
        && str_contains($hearingController, "ch.agenda_id IS NULL")
        && str_contains($hearingController, "ch.outcome IS NOT NULL AND ch.outcome <> 'RESET'")
        && !str_contains($hearingController, "dt.name = 'Motion for Reconsideration'\n                                AND ch.agenda_id IS NULL")
        && str_contains($hearingController, '$agendaId ?: null'),
];

$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $failed += $passed ? 0 : 1;
}

echo count($checks) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
