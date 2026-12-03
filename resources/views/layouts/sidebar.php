<?php
$user = auth();
$userName = $user['full_name'] ?? 'Guest';
$userRole = $user['role_name'] ?? '—';
$userRoleId = $user['role_id'] ?? null;
$initial = strtoupper(
    (mb_substr((string)($user['first_name'] ?? $userName), 0, 1) ?: 'U')
    . mb_substr((string)($user['last_name'] ?? ''), 0, 1)
);
$userProfileImageUrl = '';

$dashboardRoute = dashboard_route_for_role($userRole);
$isMaster = is_role('Super Admin');

$currentRoute = $GLOBALS['route'] ?? '';
if ($currentRoute === 'admin/inbox/show' && ($_GET['from'] ?? '') === 'noted') {
    $currentRoute = 'admin/noted-documents';
} elseif ($currentRoute === 'spsec/inbox/show' && ($_GET['from'] ?? '') === 'noted') {
    $currentRoute = 'spsec/noted-documents';
} elseif ($currentRoute === 'committee/hearing/document-history/show') {
    $currentRoute = 'committee/hearing';
} elseif ($currentRoute === 'admin/document-history/show') {
    $adminHistorySource = isset($_GET['source']) ? $_GET['source'] : 'admin/routed';
    if (!in_array($adminHistorySource, [
        'admin/inbox',
        'admin/routed',
        'admin/communications',
        'admin/filed',
    ], true)) {
        $adminHistorySource = 'admin/routed';
    }
    $currentRoute = $adminHistorySource;
} elseif ($currentRoute === 'spsec/document-history/show') {
    $spsecHistoryNavRoutes = ['spsec/routed' => 'spsec/routed'];
    $spsecHistorySource = (string) (isset($_GET['source']) ? $_GET['source'] : 'spsec/routed');
    if (!in_array($spsecHistorySource, [
        'spsec/inbox',
        'spsec/routed',
        'spsec/communications',
        'spsec/comm-inbox',
        'spsec/comm-first-reading',
    ], true)) {
        $spsecHistorySource = 'spsec/routed';
    }
    $currentRoute = $spsecHistorySource;
} elseif ($currentRoute === 'plenary/resubmissions/show') {
    if (($_GET['source'] ?? '') === 'committee/hearing') {
        $currentRoute = 'committee/hearing';
    } elseif (in_array($_GET['source'] ?? '', [
        'committee/inbox',
        'committee/communications',
        'committee/cases',
    ], true)) {
        $currentRoute = (string) $_GET['source'];
    } elseif (($_GET['source'] ?? '') === 'plenary/inbox'
        && (int) ($_GET['return_document_id'] ?? 0) > 0) {
        $currentRoute = 'plenary/inbox';
    } else {
        $currentRoute = 'plenary/status-list';
    }
} elseif (in_array($currentRoute, ['plenary/cases-first-reading/show', 'plenary/comm-first-reading/show'], true)) {
    $currentRoute = 'plenary/first-reading';
}

function isActiveNav(string $prefix, string $current): string
{
    return str_starts_with($current, $prefix)
        ? 'bg-blue-50 text-primary font-medium'
        : 'text-gray-600 hover:bg-gray-50 hover:text-primary';
}

$navBase = 'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-gray-600 transition';

// Get inbox count for current user's role
$inboxCount = 0;
$adminOngoingCount = 0;
$spsecOngoingCount = 0;
$receivingOngoingCount = 0;
$toBeFiledCount = 0;
$plenaryFirstReadingCount = 0;
$plenaryReturnedCount = 0;
$plenarySecondReadingCount = 0;
$committeeReferredCount = 0;
$committeeHearingsCount = 0;
$committeeReportsCount = 0;
$committeeCasesCount = 0;
$committeeCommunicationsCount = 0;
if ($userRoleId !== null) {
    try {
        $database = new Database();
        $pdo = $database->connect();
        try {
            $profilePhotoStmt = $pdo->prepare(
                "SELECT profile_path FROM user_info WHERE user_account_id = ? LIMIT 1"
            );
            $profilePhotoStmt->execute([auth_id()]);
            $profilePhotoPath = trim((string)$profilePhotoStmt->fetchColumn());
            if ($profilePhotoPath !== '') {
                $userProfileImageUrl = BASE_URL . '/public/' . ltrim($profilePhotoPath, '/');
            }
        } catch (Throwable $e) {
            error_log('Failed to load sidebar profile photo: ' . $e->getMessage());
        }

        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT da.document_id) as count
            FROM document_assignments da
            WHERE da.assigned_to_role_id = ?
            AND da.decision = 'PENDING'
            AND da.completed_at IS NULL
        ");
        $stmt->execute([$userRoleId]);
        $result = $stmt->fetch();
        $inboxCount = (int)($result['count'] ?? 0);

        if (is_role('Admin')) {
            $routedCountStmt = $pdo->prepare("
                SELECT COUNT(DISTINCT dr.document_id) AS count
                FROM document_routes dr
                INNER JOIN documents d ON d.id = dr.document_id
                LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
                WHERE dr.routed_by = ?
                  AND dr.from_phase = 'ADMIN'
                  AND dr.to_phase IN ('SP_SECRETARY', 'PLENARY', 'COMMITTEE')
                  AND NOT (
                      d.current_phase IN ('FINALIZED', 'FILED')
                      OR LOWER(COALESCE(ds.name, '')) LIKE '%finalized%'
                      OR LOWER(COALESCE(ds.name, '')) IN ('approved', 'second reading approved', 'filed')
                  )
                  AND NOT (LOWER(COALESCE(ds.name, '')) LIKE '%withdrawn%')
            ");
            $routedCountStmt->execute([auth_id()]);
            $adminOngoingCount = (int) $routedCountStmt->fetchColumn();

            $toBeFiledCount = (int) $pdo->query("
                SELECT COUNT(*)
                FROM documents d
                LEFT JOIN document_filings df ON df.document_id = d.id
                WHERE d.current_phase = 'FINALIZED'
                  AND df.id IS NULL
            ")->fetchColumn();
        }

        if (is_role('SP Secretary')) {
            $spsecOngoingCount = (int) $pdo->query("
                SELECT COUNT(*)
                FROM (
                    SELECT dr.document_id
                    FROM document_routes dr
                    WHERE dr.from_phase = 'SP_SECRETARY'
                      AND dr.to_phase IN ('PLENARY', 'COMMITTEE')
                    GROUP BY dr.document_id
                ) sub
                INNER JOIN documents d ON d.id = sub.document_id
                LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
                WHERE NOT (
                    d.current_phase IN ('FINALIZED', 'FILED')
                    OR LOWER(COALESCE(ds.name, '')) LIKE '%finalized%'
                    OR LOWER(COALESCE(ds.name, '')) IN ('approved', 'second reading approved', 'filed')
                )
                  AND NOT (LOWER(COALESCE(ds.name, '')) LIKE '%withdrawn%')
            ")->fetchColumn();
        }

        if (is_role('Receiving Staff')) {
            $receivingOngoingCount = (int) $pdo->query("
                SELECT COUNT(*)
                FROM documents d
                LEFT JOIN document_statuses ds ON d.current_status_id = ds.id
                WHERE NOT (
                    d.current_phase IN ('FINALIZED', 'FILED')
                    OR LOWER(COALESCE(ds.name, '')) LIKE '%finalized%'
                    OR LOWER(COALESCE(ds.name, '')) IN ('approved', 'second reading approved', 'filed')
                )
                  AND NOT (LOWER(COALESCE(ds.name, '')) LIKE '%withdrawn%')
            ")->fetchColumn();
        }

        if (is_role('Plenary')) {
            $plenaryFirstReadingCount = (int) $pdo->query("
                SELECT COUNT(*)
                FROM documents d
                INNER JOIN document_statuses ds ON ds.id = d.current_status_id
                WHERE ds.name = 'Awaiting First Reading'
                  AND ds.is_active = 1
                  AND ds.is_deleted = 0
                  AND NOT EXISTS (
                      SELECT 1 FROM plenary_readings pr
                      WHERE pr.document_id = d.id AND pr.reading_number = 1
                  )
                  AND NOT EXISTS (
                      SELECT 1 FROM plenary_comm_first_reading pcfr
                      WHERE pcfr.document_id = d.id
                  )
                  AND NOT EXISTS (
                      SELECT 1 FROM plenary_cases_first_reading pcfr_cases
                      WHERE pcfr_cases.document_id = d.id
                  )
            ")->fetchColumn();

            $plenaryReturnedCount = (int) $pdo->query("
                SELECT COUNT(*)
                FROM documents d
                INNER JOIN document_statuses ds ON ds.id = d.current_status_id
                WHERE ds.name = 'Returned to Plenary'
                  AND ds.is_active = 1
                  AND ds.is_deleted = 0
                  AND (
                      EXISTS (
                          SELECT 1 FROM plenary_readings pr
                          WHERE pr.document_id = d.id AND pr.reading_number = 1
                            AND pr.action = 'REFERRED_TO_COMMITTEE'
                      )
                      OR EXISTS (
                          SELECT 1 FROM plenary_comm_first_reading pcfr
                          WHERE pcfr.document_id = d.id AND pcfr.decision = 'REFER_TO_COMMITTEE'
                      )
                      OR EXISTS (
                          SELECT 1 FROM plenary_cases_first_reading pcfr_cases
                          WHERE pcfr_cases.document_id = d.id AND pcfr_cases.decision = 'REFER_TO_COMMITTEE'
                      )
                  )
                  AND NOT EXISTS (
                      SELECT 1 FROM plenary_readings pr2
                      WHERE pr2.document_id = d.id AND pr2.reading_number = 2
                  )
                  AND NOT EXISTS (
                      SELECT 1 FROM plenary_comm_adoptions pca
                      WHERE pca.document_id = d.id
                  )
                  AND NOT EXISTS (
                      SELECT 1 FROM plenary_cases_adoptions pca_cases
                      WHERE pca_cases.document_id = d.id
                  )
                  AND NOT EXISTS (
                      SELECT 1 FROM plenary_committee_report_adoptions pcra
                      WHERE pcra.document_id = d.id
                  )
            ")->fetchColumn();

            $plenarySecondReadingCount = (int) $pdo->query("
                SELECT COUNT(*)
                FROM documents d
                INNER JOIN document_statuses ds ON ds.id = d.current_status_id
                WHERE ds.name = 'Awaiting Second Reading'
                  AND ds.is_active = 1
                  AND ds.is_deleted = 0
            ")->fetchColumn();
        }

        if (is_role('Committee')) {
            $committeeReferredCount = (int) $pdo->query("
                SELECT
                    (
                        SELECT COUNT(DISTINCT d.id)
                        FROM documents d
                        INNER JOIN (
                            SELECT document_id, MAX(id) AS max_cycle_id
                            FROM committee_cycles
                            WHERE completed_at IS NOT NULL
                            GROUP BY document_id
                        ) latest_cycle ON latest_cycle.document_id = d.id
                        INNER JOIN committee_cycles cycle ON cycle.id = latest_cycle.max_cycle_id
                        LEFT JOIN committee_cycle_endorsements endorsement
                            ON endorsement.cycle_id = cycle.id
                        LEFT JOIN committee_opinion_resolutions resolution
                            ON resolution.cycle_id = cycle.id
                        WHERE endorsement.id IS NULL AND resolution.id IS NULL
                    )
                    +
                    (
                        SELECT COUNT(DISTINCT d.id)
                        FROM documents d
                        INNER JOIN (
                            SELECT document_id, MAX(id) AS max_cycle_id
                            FROM committee_cycles
                            WHERE completed_at IS NOT NULL
                            GROUP BY document_id
                        ) latest_cycle ON latest_cycle.document_id = d.id
                        INNER JOIN committee_cycles cycle ON cycle.id = latest_cycle.max_cycle_id
                        INNER JOIN committee_cycle_endorsements endorsement
                            ON endorsement.cycle_id = cycle.id
                        LEFT JOIN committee_opinion_resolutions resolution
                            ON resolution.cycle_id = cycle.id
                        WHERE resolution.id IS NULL
                    )
                    +
                    (
                        SELECT COUNT(DISTINCT d.id)
                        FROM documents d
                        INNER JOIN (
                            SELECT document_id, MAX(id) AS max_cycle_id
                            FROM committee_cycles
                            WHERE completed_at IS NOT NULL
                            GROUP BY document_id
                        ) latest_cycle ON latest_cycle.document_id = d.id
                        INNER JOIN committee_cycles cycle ON cycle.id = latest_cycle.max_cycle_id
                        INNER JOIN committee_opinion_resolutions resolution
                            ON resolution.cycle_id = cycle.id
                           AND resolution.resolution = 'PROCEED_TO_AGENDA'
                        LEFT JOIN agendas agenda ON agenda.cycle_id = cycle.id
                        WHERE agenda.id IS NULL
                    )
            ")->fetchColumn();

            $committeeHearingsCount = (int) $pdo->query("
                SELECT COUNT(DISTINCT hearing_queue.document_id)
                FROM (
                    SELECT d.id AS document_id
                    FROM documents d
                    INNER JOIN agendas agenda
                        ON agenda.document_id = d.id
                       AND agenda.id = (
                           SELECT MAX(latest_agenda.id)
                           FROM agendas latest_agenda
                           WHERE latest_agenda.document_id = d.id
                       )
                    INNER JOIN document_statuses ds
                        ON ds.id = d.current_status_id
                       AND ds.name = 'On Going'
                       AND ds.is_active = 1
                       AND ds.is_deleted = 0
                    LEFT JOIN committee_hearings hearing ON hearing.agenda_id = agenda.id
                    WHERE hearing.id IS NULL

                    UNION

                    SELECT d.id AS document_id
                    FROM documents d
                    INNER JOIN agendas agenda
                        ON agenda.document_id = d.id
                       AND agenda.id = (
                           SELECT MAX(latest_agenda.id)
                           FROM agendas latest_agenda
                           WHERE latest_agenda.document_id = d.id
                       )
                    INNER JOIN committee_hearings hearing
                        ON hearing.document_id = d.id
                       AND hearing.agenda_id = agenda.id
                       AND hearing.id = (
                           SELECT MAX(latest_hearing.id)
                           FROM committee_hearings latest_hearing
                           WHERE latest_hearing.agenda_id = agenda.id
                       )
                       AND hearing.outcome IS NOT NULL
                       AND hearing.outcome <> 'RESET'
                    WHERE NOT EXISTS (
                        SELECT 1 FROM committee_report_documents report_document
                        WHERE report_document.document_id = d.id
                    )
                      AND NOT EXISTS (
                          SELECT 1 FROM committee_cases case_record
                          WHERE case_record.document_id = d.id
                            AND case_record.final_outcome IS NOT NULL
                      )

                    UNION

                    SELECT d.id AS document_id
                    FROM documents d
                    INNER JOIN committee_hearings hearing
                        ON hearing.document_id = d.id
                       AND hearing.id = (
                           SELECT MAX(latest_hearing.id)
                           FROM committee_hearings latest_hearing
                           WHERE latest_hearing.document_id = d.id
                       )
                       AND hearing.agenda_id IS NULL
                       AND hearing.outcome = 'APPROVED'
                    WHERE NOT EXISTS (
                        SELECT 1 FROM committee_report_documents report_document
                        WHERE report_document.document_id = d.id
                    )
                      AND NOT EXISTS (
                          SELECT 1 FROM committee_cases case_record
                          WHERE case_record.document_id = d.id
                            AND case_record.final_outcome IS NOT NULL
                      )
                ) hearing_queue
            ")->fetchColumn();

            $committeeReportsCount = (int) $pdo->query("
                SELECT COUNT(*)
                FROM committee_reports report
                WHERE EXISTS (
                    SELECT 1
                    FROM committee_report_documents report_document
                    INNER JOIN documents d ON d.id = report_document.document_id
                    LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
                    WHERE report_document.committee_report_id = report.id
                      AND COALESCE(ds.name, '') <> 'Returned to Plenary'
                      AND NOT EXISTS (
                          SELECT 1 FROM document_events de
                          WHERE de.document_id = d.id
                            AND de.event_type = 'RETURNED_TO_PLENARY'
                      )
                )
            ")->fetchColumn();

            $committeeCasesStmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM committee_cases
                WHERE assigned_by = ?
                  AND final_outcome IS NULL
            ");
            $committeeCasesStmt->execute([auth_id()]);
            $committeeCasesCount = (int) $committeeCasesStmt->fetchColumn();

            $committeeCommunicationsStmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM committee_communications cc
                INNER JOIN documents d ON d.id = cc.document_id
                LEFT JOIN document_types dt ON dt.id = d.document_type_id
                WHERE cc.assigned_by = ?
                  AND cc.agenda_id IS NULL
                  AND cc.hearing_id IS NULL
                  AND LOWER(COALESCE(dt.name, '')) NOT LIKE '%motion for reconsideration%'
                  AND NOT EXISTS (
                      SELECT 1 FROM committee_hearings hearing
                      WHERE hearing.document_id = cc.document_id
                  )
            ");
            $committeeCommunicationsStmt->execute([auth_id()]);
            $committeeCommunicationsCount = (int) $committeeCommunicationsStmt->fetchColumn();
        }
    } catch (Throwable $e) {
        error_log('Failed to load sidebar document counters: ' . $e->getMessage());
    }
}
?>

<aside
    id="sidebar"
    class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-gray-200 bg-white
           -translate-x-full lg:translate-x-0 transition-transform duration-300"
>

    <div class="flex h-20 shrink-0 items-center border-b border-gray-200 px-6">
        <div class="flex items-center gap-3">
            <div class="mx-auto flex h-12 w-12 items-center justify-center overflow-hidden">
                <img 
                    src="/Pangasinan-lis/public/assets/images/branding/logo.png" 
                    alt="Pangasinan LIS Logo" 
                    class="h-full w-full object-contain p-1"
                />
            </div>
            <div>
                <h1 class="text-sm font-bold text-gray-900">Pangasinan <span class="text-blue-900">Legis+</span></h1>
                <p class="text-[11px] text-gray-500">Legislative Information System</p>
            </div>
        </div>
    </div>

    <div class="flex-1 overflow-y-auto px-4 py-5">

        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Main</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/<?= $dashboardRoute ?>" class="<?= $navBase ?> <?= isActiveNav($dashboardRoute, $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M3 13h8V3H3v10zm10 8h8V11h-8v10zM3 21h8v-6H3v6zm10-18v6h8V3h-8z"/>
                    </svg>
                    Dashboard
                </a>
                <a href="<?= BASE_URL ?>/profile" class="<?= $navBase ?> <?= isActiveNav('profile', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    My Profile
                </a>
            </nav>
        </div>

        <?php if (is_role('Receiving Staff')): ?>
        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Document Processing</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/receiving/receive-document" class="<?= $navBase ?> <?= isActiveNav('receiving/receive-document', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 5v14m-7-7h14"/>
                    </svg>
                    Receive Documents
                </a>
                <a href="<?= BASE_URL ?>/receiving/inbox" class="<?= $navBase ?> <?= isActiveNav('receiving/inbox', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                    </svg>
                    Inbox
                    <?php if ($inboxCount > 0): ?>
                        <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"><?= $inboxCount ?></span>
                    <?php endif; ?>
                </a>
            </nav>
        </div>

        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Document Management</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/receiving/routed-documents" class="<?= $navBase ?> <?= isActiveNav('receiving/routed', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    Routed Documents
                    <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                          aria-label="On Going: <?= $receivingOngoingCount ?>"><?= $receivingOngoingCount ?></span>
                </a>
            </nav>
        </div>

        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Audit</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/receiving/logs" class="<?= $navBase ?> <?= isActiveNav('receiving/logs', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Logs &amp; History
                </a>
            </nav>
        </div>
        <?php endif; ?>

        <?php if (is_role('Admin')): ?>
        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Document Processing</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/admin/inbox" class="<?= $navBase ?> <?= isActiveNav('admin/inbox', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                    </svg>
                    Inbox
                    <?php if ($inboxCount > 0): ?>
                        <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"><?= $inboxCount ?></span>
                    <?php endif; ?>
                </a>
            </nav>
        </div>

        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Document Intake</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/admin/receive-document" class="<?= $navBase ?> <?= isActiveNav('admin/receive-document', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 4v16m8-8H4"/>
                    </svg>
                    Receive Document
                </a>
            </nav>
        </div>

        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Document Management</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/admin/routed" class="<?= $navBase ?> <?= isActiveNav('admin/routed', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    Routed Documents
                    <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                          aria-label="On Going: <?= $adminOngoingCount ?>"><?= $adminOngoingCount ?></span>
                </a>
                <a href="<?= BASE_URL ?>/admin/communications" class="<?= $navBase ?> <?= isActiveNav('admin/communications', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                    Communications
                </a>
                <a href="<?= BASE_URL ?>/admin/noted-documents" class="<?= $navBase ?> <?= isActiveNav('admin/noted-documents', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5h6m-6 4h6m-6 4h6m-6 4h4"/>
                    </svg>
                    Noted Documents
                </a>
                <a href="<?= BASE_URL ?>/admin/filed" class="<?= $navBase ?> <?= isActiveNav('admin/filed', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M5 19a2 2 0 01-2-2V7a2 2 0 012-2h4l2 2h4a2 2 0 012 2v1M5 19h14a2 2 0 002-2v-5a2 2 0 00-2-2H9a2 2 0 00-2 2v5a2 2 0 01-2 2z"/>
                    </svg>
                    Filed Documents
                    <?php if ($toBeFiledCount > 0): ?>
                        <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                              aria-label="To Be Filed: <?= $toBeFiledCount ?>"><?= $toBeFiledCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>/admin/archived-records" class="<?= $navBase ?> <?= isActiveNav('admin/archived-records', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                    </svg>
                    Archived Records
                </a>
            </nav>
        </div>

        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Audit</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/admin/logs" class="<?= $navBase ?> <?= isActiveNav('admin/logs', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Logs &amp; History
                </a>
            </nav>
        </div>

        <!-- <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">System Archive</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/admin/archive" class="<?= $navBase ?> <?= isActiveNav('admin/archive', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                    </svg>
                    Archive
                </a>
            </nav>
        </div> -->
        <?php endif; ?>

        <?php if (is_role('SP Secretary')): ?>
        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Legislative Workflow</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/spsec/inbox" class="<?= $navBase ?> <?= isActiveNav('spsec/inbox', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                    </svg>
                    Inbox
                    <?php if ($inboxCount > 0): ?>
                        <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"><?= $inboxCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>/spsec/routed" class="<?= $navBase ?> <?= isActiveNav('spsec/routed', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    Routed Documents
                    <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                          aria-label="On Going: <?= $spsecOngoingCount ?>"><?= $spsecOngoingCount ?></span>
                </a>
                <a href="<?= BASE_URL ?>/spsec/communications" class="<?= $navBase ?> <?= isActiveNav('spsec/communications', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                    Communications
                </a>
                <a href="<?= BASE_URL ?>/spsec/noted-documents" class="<?= $navBase ?> <?= isActiveNav('spsec/noted-documents', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5h6m-6 4h6m-6 4h6m-6 4h4"/>
                    </svg>
                    Noted Documents
                </a>
            </nav>
        </div>
        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Audit</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/spsec/logs" class="<?= $navBase ?> <?= isActiveNav('spsec/logs', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Logs &amp; History
                </a>
            </nav>
        </div>
        <?php endif; ?>

        <?php if (is_role('Plenary')): ?>
        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Legislative Workflow</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/plenary/inbox" class="<?= $navBase ?> <?= isActiveNav('plenary/inbox', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                    </svg>
                    Inbox
                    <?php if ($inboxCount > 0): ?>
                        <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"><?= $inboxCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>/plenary/first-reading" class="<?= $navBase ?> <?= isActiveNav('plenary/first-reading', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M7 7h10M7 12h10m-3 5H7"/>
                    </svg>
                    First Reading
                    <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                          aria-label="Awaiting First Reading: <?= $plenaryFirstReadingCount ?>"><?= $plenaryFirstReadingCount ?></span>
                </a>
                <a href="<?= BASE_URL ?>/plenary/referred-to-committee" class="<?= $navBase ?> <?= isActiveNav('plenary/referred-to-committee', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    Referred to Committee
                    <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                          aria-label="Returned: <?= $plenaryReturnedCount ?>"><?= $plenaryReturnedCount ?></span>
                </a>
                <a href="<?= BASE_URL ?>/plenary/second-reading" class="<?= $navBase ?> <?= isActiveNav('plenary/second-reading', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    Second Reading
                    <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                          aria-label="Awaiting Second Reading: <?= $plenarySecondReadingCount ?>"><?= $plenarySecondReadingCount ?></span>
                </a>
                <a href="<?= BASE_URL ?>/plenary/reports" class="<?= $navBase ?> <?= isActiveNav('plenary/reports', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2zm7 0v5h5M9 13h6m-6 4h6"/>
                    </svg>
                    Plenary Reports
                </a>
                <a href="<?= BASE_URL ?>/plenary/status-list" class="<?= $navBase ?> <?= isActiveNav('plenary/status-list', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Finalized Documents
                </a>
                <a href="<?= BASE_URL ?>/plenary/communications" class="<?= $navBase ?> <?= isActiveNav('plenary/communications', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                    Communications
                </a>
                <a href="<?= BASE_URL ?>/plenary/petitions" class="<?= $navBase ?> <?= isActiveNav('plenary/petitions', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    Petitions
                </a>
            </nav>
        </div>
        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Audit</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/plenary/logs" class="<?= $navBase ?> <?= isActiveNav('plenary/logs', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Logs &amp; History
                </a>
            </nav>
        </div>
        <?php endif; ?>

        <?php if (is_role('Committee')): ?>
        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Legislative Workflow</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/committee/inbox" class="<?= $navBase ?> <?= isActiveNav('committee/inbox', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                    </svg>
                    Inbox
                    <?php if ($inboxCount > 0): ?>
                        <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"><?= $inboxCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>/committee/noted-documents" class="<?= $navBase ?> <?= isActiveNav('committee/noted-documents', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5h6m-6 4h6m-6 4h6m-6 4h4"/>
                    </svg>
                    Noted Documents
                </a>
                <a href="<?= BASE_URL ?>/committee/referred" class="<?= $navBase ?> <?= isActiveNav('committee/referred', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    Referred Documents
                    <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                          aria-label="Referred, For Opinion, or Ready for Agenda: <?= $committeeReferredCount ?>"><?= $committeeReferredCount ?></span>
                </a>
                <a href="<?= BASE_URL ?>/committee/hearing" class="<?= $navBase ?> <?= isActiveNav('committee/hearing', $currentRoute) ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m14 13-8.381 8.38a1 1 0 0 1-3.001-3l8.384-8.381"/>
                        <path d="m16 16 6-6"/>
                        <path d="m21.5 10.5-8-8"/>
                        <path d="m8 8 6-6"/>
                        <path d="m8.5 7.5 8 8"/>
                    </svg>
                    Hearings
                    <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                          aria-label="Scheduled or Awaiting Report: <?= $committeeHearingsCount ?>"><?= $committeeHearingsCount ?></span>
                </a>
                <a href="<?= BASE_URL ?>/committee/reports" class="<?= $navBase ?> <?= isActiveNav('committee/reports', $currentRoute) ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"/>
                        <path d="M14 2v5a1 1 0 0 0 1 1h5"/>
                        <path d="M10 9H8"/>
                        <path d="M16 13H8"/>
                        <path d="M16 17H8"/>
                    </svg>
                    Reports
                    <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                          aria-label="Reports Ready to Return to Plenary: <?= $committeeReportsCount ?>"><?= $committeeReportsCount ?></span>
                </a>
                <a href="<?= BASE_URL ?>/committee/cases" class="<?= $navBase ?> <?= isActiveNav('committee/cases', $currentRoute) ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3v18"/>
                        <path d="M3 7h1a17 17 0 0 0 8-2 17 17 0 0 0 8 2h1"/>
                        <path d="M7 21h10"/>
                        <path d="m5 8 3 8a5 5 0 0 1-6 0z"/>
                        <path d="m19 8-3 8a5 5 0 0 0 6 0z"/>
                    </svg>
                    Cases
                    <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                          aria-label="Pending Case Details or Outcome: <?= $committeeCasesCount ?>"><?= $committeeCasesCount ?></span>
                </a>
                <a href="<?= BASE_URL ?>/committee/communications" class="<?= $navBase ?> <?= isActiveNav('committee/communications', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                    Communications
                    <span class="ml-auto rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700"
                          aria-label="Pending or Waiting for Agenda: <?= $committeeCommunicationsCount ?>"><?= $committeeCommunicationsCount ?></span>
                </a>
            </nav>
        </div>
        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Audit</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/committee/logs" class="<?= $navBase ?> <?= isActiveNav('committee/logs', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Logs &amp; History
                </a>
            </nav>
        </div>
        <?php endif; ?>

        <?php if ($isMaster): ?>
        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Legislative Management</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/master/legislative-terms" class="<?= $navBase ?> <?= isActiveNav('master/legislative-terms', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    Legislative Terms
                </a>
                <a href="<?= BASE_URL ?>/master/sp-members" class="<?= $navBase ?> <?= isActiveNav('master/sp-members', $currentRoute) ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users-icon lucide-users"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/></svg>
                    SP Members
                </a>
                <a href="<?= BASE_URL ?>/master/committees" class="<?= $navBase ?> <?= isActiveNav('master/committees', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    Committees
                </a>
                <a href="<?= BASE_URL ?>/master/positions" class="<?= $navBase ?> <?= isActiveNav('master/positions', $currentRoute) ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-shield-icon lucide-user-shield"><path d="M10 15H6a4 4 0 0 0-4 4v2"/><path d="M22 17.5c0 2.499-1.75 3.749-3.83 4.474a.5.5 0 0 1-.335-.005c-2.085-.72-3.835-1.97-3.835-4.47V14a.5.5 0 0 1 .5-.499c1 0 2.25-.6 3.12-1.36a.6.6 0 0 1 .76-.001c.875.765 2.12 1.36 3.12 1.36a.5.5 0 0 1 .5.5z"/><circle cx="9" cy="7" r="4"/></svg>
                    Positions
                </a>
            </nav>
        </div>

        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">User &amp; Access Management</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/master/users" class="<?= $navBase ?> <?= isActiveNav('master/users', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    User Accounts
                </a>
                <a href="<?= BASE_URL ?>/master/user-roles" class="<?= $navBase ?> <?= isActiveNav('master/user-roles', $currentRoute) ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-icon lucide-user"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    User Roles
                </a>
            </nav>
        </div>

        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Location Management</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/master/municipalities" class="<?= $navBase ?> <?= isActiveNav('master/municipalities', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    Municipalities
                </a>
                <a href="<?= BASE_URL ?>/master/districts" class="<?= $navBase ?> <?= isActiveNav('master/districts', $currentRoute) ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-icon lucide-map"><path d="M14.106 5.553a2 2 0 0 0 1.788 0l3.659-1.83A1 1 0 0 1 21 4.619v12.764a1 1 0 0 1-.553.894l-4.553 2.277a2 2 0 0 1-1.788 0l-4.212-2.106a2 2 0 0 0-1.788 0l-3.659 1.83A1 1 0 0 1 3 19.381V6.618a1 1 0 0 1 .553-.894l4.553-2.277a2 2 0 0 1 1.788 0z"/><path d="M15 5.764v15"/><path d="M9 3.236v15"/></svg>
                    Districts
                </a>
            </nav>
        </div>

        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Document Management</p>
            <nav class="space-y-1">
                <!-- <a href="<?= BASE_URL ?>/master/documents" class="<?= $navBase ?> <?= isActiveNav('master/documents', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M4 5a2 2 0 012-2h8l6 6v10a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm10-2v6h6M8 13h8m-8 4h8"/>
                    </svg>
                    Document Registry
                </a> -->
                <a href="<?= BASE_URL ?>/master/document-types" class="<?= $navBase ?> <?= isActiveNav('master/document-types', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Document Types
                </a>
                <a href="<?= BASE_URL ?>/master/document-statuses" class="<?= $navBase ?> <?= isActiveNav('master/document-statuses', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Document Statuses
                </a>
                <a href="<?= BASE_URL ?>/master/checklists" class="<?= $navBase ?> <?= isActiveNav('master/checklists', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    Checklists
                </a>
            </nav>
        </div>

        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Routing &amp; Communication</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/master/routing-options" class="<?= $navBase ?> <?= isActiveNav('master/routing-options', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    Routing Options
                </a>
                <a href="<?= BASE_URL ?>/master/communication-categories" class="<?= $navBase ?> <?= isActiveNav('master/communication-categories', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                    Communication Categories
                </a>
                <a href="<?= BASE_URL ?>/master/opinion-offices" class="<?= $navBase ?> <?= isActiveNav('master/opinion-offices', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    Offices for Opinion
                </a>
                <a href="<?= BASE_URL ?>/master/opinion-statuses" class="<?= $navBase ?> <?= isActiveNav('master/opinion-statuses', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Status for Opinion
                </a>
            </nav>
        </div>

        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">External References</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/master/external-offices" class="<?= $navBase ?> <?= isActiveNav('master/external-offices', $currentRoute) ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-building-icon lucide-building"><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M12 6h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M16 6h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/><path d="M8 6h.01"/><path d="M9 22v-3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3"/><rect x="4" y="2" width="16" height="20" rx="2"/></svg>
                    Provincial Government Offices
                </a>
                <a href="<?= BASE_URL ?>/master/hospitals" class="<?= $navBase ?> <?= isActiveNav('master/hospitals', $currentRoute) ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-hospital-icon lucide-hospital"><path d="M12 7v4"/><path d="M14 21v-3a2 2 0 0 0-4 0v3"/><path d="M14 9h-4"/><path d="M18 11h2a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-9a2 2 0 0 1 2-2h2"/><path d="M18 21V5a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16"/></svg>
                    Hospitals
                </a>
                <a href="<?= BASE_URL ?>/master/source-types" class="<?= $navBase ?> <?= isActiveNav('master/source-types', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                    </svg>
                    Source Types
                </a>
            </nav>
        </div>

        <!-- <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">System Management</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/master/settings" class="<?= $navBase ?> <?= isActiveNav('master/settings', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    System Settings
                </a>
                <a href="<?= BASE_URL ?>/master/backup-restore" class="<?= $navBase ?> <?= isActiveNav('master/backup-restore', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    Data Backup &amp; Restore
                </a>
            </nav>
        </div> -->

        <div class="mb-7">
            <p class="mb-3 px-3 text-[10px] font-semibold uppercase tracking-wider text-gray-400">Audit &amp; Monitoring</p>
            <nav class="space-y-1">
                <a href="<?= BASE_URL ?>/master/system-logs" class="<?= $navBase ?> <?= isActiveNav('master/system-logs', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    System Logs
                </a>
                <a href="<?= BASE_URL ?>/master/audit-logs" class="<?= $navBase ?> <?= isActiveNav('master/audit-logs', $currentRoute) ?>">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Audit Logs
                </a>
            </nav>
        </div>
        <?php endif; ?>

    </div>

    <div class="shrink-0 border-t border-gray-200 p-4">
        <div class="flex items-center gap-3">
            <div class="relative flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-blue-100">
                <span class="font-semibold text-primary"><?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?></span>
                <?php if ($userProfileImageUrl !== ''): ?>
                    <img src="<?= htmlspecialchars($userProfileImageUrl, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>"
                        class="absolute inset-0 h-full w-full object-cover"
                        onerror="this.remove()">
                <?php endif; ?>
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-gray-800"><?= htmlspecialchars($userName) ?></p>
                <p class="text-xs text-gray-500"><?= htmlspecialchars($userRole) ?></p>
            </div>
            <form id="logoutForm" method="POST" action="<?= BASE_URL ?>/logout" class="m-0 hidden"></form>
            <button
                type="button"
                id="logoutBtn"
                class="rounded-lg p-2 text-gray-400 hover:bg-red-50 hover:text-red-600"
                title="Sign out"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                          d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
            </button>
        </div>
    </div>

</aside>