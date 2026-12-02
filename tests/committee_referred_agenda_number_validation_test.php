<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/controllers/Committee/CommitteeReferredController.php';

$pdo = (new Database())->connect();
$passed = 0;
$failed = 0;

$check = static function (string $label, bool $condition) use (&$passed, &$failed): void {
    if ($condition) {
        echo "[PASS] {$label}" . PHP_EOL;
        $passed++;
    } else {
        echo "[FAIL] {$label}" . PHP_EOL;
        $failed++;
    }
};

$controllerReflection = new ReflectionClass(CommitteeReferredController::class);
$controller = $controllerReflection->newInstanceWithoutConstructor();
$pdoProperty = $controllerReflection->getProperty('pdo');
$pdoProperty->setValue($controller, $pdo);

$formatNumber = $controllerReflection->getMethod('formatAgendaNumber');
$check(
    'Agenda sequences are stored as AG-001-YYYY',
    $formatNumber->invoke($controller, '1') === 'AG-001-' . date('Y')
);
$check(
    'Agenda sequences are zero-padded to at least three digits',
    $formatNumber->invoke($controller, '42') === 'AG-042-' . date('Y')
);
$check(
    'Alphanumeric agenda sequences are preserved',
    $formatNumber->invoke($controller, '12a') === 'AG-12a-' . date('Y')
);

$agendaView = file_get_contents(__DIR__ . '/../resources/views/committee/referred/agenda.php');
$routes = file_get_contents(__DIR__ . '/../routes/web.php');
$check(
    'The sequence field uses the live validation endpoint and sans-serif wrapper font',
    str_contains($agendaView, "name=\"agenda_sequence\"")
        && str_contains($agendaView, '/committee/referred/agenda/validate-number')
        && str_contains($agendaView, 'pattern="[A-Za-z0-9]{1,10}"')
        && str_contains($agendaView, 'class="flex items-center gap-2 font-sans text-sm"')
);
$check(
    'The live validation endpoint is registered',
    str_contains($routes, "'committee/referred/agenda/validate-number'")
        && str_contains($routes, "'action'     => 'validateAgendaNumber'")
);

$agendaNumberUsed = $controllerReflection->getMethod('agendaNumberUsedByAnotherDocument');
$agenda = $pdo->query("
    SELECT agenda_number, MIN(document_id) AS document_id
    FROM agendas
    WHERE agenda_number IS NOT NULL AND agenda_number <> ''
    GROUP BY agenda_number
    HAVING COUNT(DISTINCT document_id) = 1
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

if ($agenda) {
    $documentId = (int) $agenda['document_id'];
    $agendaNumber = (string) $agenda['agenda_number'];
    $otherDocumentId = $documentId === 1 ? 2 : 1;
    $check(
        'The current document may retain its agenda number during rescheduling',
        $agendaNumberUsed->invoke($controller, $agendaNumber, $documentId) === false
    );
    $check(
        'The same agenda number is rejected for another document',
        $agendaNumberUsed->invoke($controller, $agendaNumber, $otherDocumentId) === true
    );
} else {
    echo "[SKIP] Database has no saved agenda number to check for duplicates." . PHP_EOL;
}

$total = $passed + $failed;
echo "Results: {$passed}/{$total} passed";
if ($failed > 0) {
    echo " ({$failed} FAILED)";
}
echo PHP_EOL;
exit($failed > 0 ? 1 : 0);
