<?php

require_once __DIR__ . '/../../config/database.php';

/**
 * AdminRoutedDocumentController
 *
 * Read-only tracking page that shows documents the currently-logged-in Admin
 * personally routed (document_routes.routed_by = auth_id()).
 *
 * This controller does NOT modify any document assignments, ownership,
 * routing records, or workflow state.
 */
class AdminRoutedDocumentController
{
    protected PDO $pdo;

    public function __construct()
    {
        $database = new Database();
        $this->pdo = $database->connect();
    }

    // -------------------------------------------------------------------------
    // INDEX  –  list of documents routed outward by the current Admin user
    //
    // A valid Admin outbound route satisfies ALL THREE conditions:
    //   dr.routed_by    = auth_id()
    //   dr.from_phase   = 'ADMIN'
    //   dr.to_phase  IN ('SP_SECRETARY', 'PLENARY', 'COMMITTEE')
    //
    // This intentionally excludes:
    //   - Routes from RECEIVING to ADMIN (inbound, not routed by Admin)
    //   - Documents merely assigned to or accepted by Admin (no route event)
    //   - Documents still in the Admin inbox (not yet forwarded)
    //   - Documents returned to Receiving (to_phase = 'RECEIVING')
    //   - Any route where to_phase = 'ADMIN' (inbound to Admin)
    //   - Routes performed by a different Admin user
    // -------------------------------------------------------------------------

    public function index(): void
    {
        $authUserId = auth_id();

        if (!$authUserId) {
            redirect('login');
        }

        // Pagination
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $offset  = ($page - 1) * $perPage;

        // Filters
        $search         = trim($_GET['search']   ?? '');
        $filterStatus   = trim($_GET['status']   ?? '');
        $filterDivision = trim($_GET['division'] ?? '');
        $filterTab      = trim($_GET['tab']      ?? 'ongoing');
        if (!in_array($filterTab, ['ongoing', 'completed', 'withdrawn'], true)) {
            $filterTab = 'ongoing';
        }

        // -----------------------------------------------------------------------
        // Strategy: one row per LATEST valid outbound route event by this Admin.
        // "Valid outbound" = routed_by = auth_id()
        //                  + from_phase = 'ADMIN'
        //                  + to_phase IN ('SP_SECRETARY', 'PLENARY', 'COMMITTEE')
        //
        // We pick MAX(dr.id) per document for the most-recent qualifying event,
        // then join documents for full detail columns.
        // -----------------------------------------------------------------------

        // Dynamic WHERE conditions applied on top of the outer join
        $filterConditions = [];
        $filterParams     = [];

        if ($search !== '') {
            $filterConditions[] = '(d.tracking_number LIKE ? OR d.subject_matter LIKE ?)';
            $filterParams[] = "%{$search}%";
            $filterParams[] = "%{$search}%";
        }

        if ($filterStatus !== '') {
            $filterConditions[] = 'ds.id = ?';
            $filterParams[] = $filterStatus;
        }

        if ($filterDivision !== '') {
            $filterConditions[] = 'd.current_phase = ?';
            $filterParams[] = $filterDivision;
        }

        $completedCondition = "(
            d.current_phase IN ('FINALIZED', 'FILED')
            OR LOWER(COALESCE(ds.name, '')) LIKE '%finalized%'
            OR LOWER(COALESCE(ds.name, '')) IN ('approved', 'second reading approved', 'filed')
        )";
        $withdrawnCondition = "LOWER(COALESCE(ds.name, '')) LIKE '%withdrawn%'";
        $baseFilterConditions = $filterConditions;
        $baseFilterParams = $filterParams;
        $baseExtraWhere = count($baseFilterConditions)
            ? 'AND ' . implode(' AND ', $baseFilterConditions)
            : '';
        $tabCountsStmt = $this->pdo->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN NOT ({$completedCondition}) AND NOT ({$withdrawnCondition}) THEN 1 ELSE 0 END), 0) AS ongoing,
                COALESCE(SUM(CASE WHEN ({$completedCondition}) AND NOT ({$withdrawnCondition}) THEN 1 ELSE 0 END), 0) AS completed,
                COALESCE(SUM(CASE WHEN {$withdrawnCondition} THEN 1 ELSE 0 END), 0) AS withdrawn
            FROM (
                SELECT dr.document_id
                FROM document_routes dr
                WHERE dr.routed_by  = ?
                  AND dr.from_phase = 'ADMIN'
                  AND dr.to_phase   IN ('SP_SECRETARY', 'PLENARY', 'COMMITTEE')
                GROUP BY dr.document_id
            ) sub
            INNER JOIN documents d ON d.id = sub.document_id
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            WHERE 1=1 {$baseExtraWhere}
        ");
        $tabCountsStmt->execute([$authUserId, ...$baseFilterParams]);
        $tabCounts = $tabCountsStmt->fetch();

        if ($filterTab === 'completed') {
            $filterConditions[] = "({$completedCondition}) AND NOT ({$withdrawnCondition})";
        } elseif ($filterTab === 'withdrawn') {
            $filterConditions[] = $withdrawnCondition;
        } else {
            $filterConditions[] = "NOT ({$completedCondition}) AND NOT ({$withdrawnCondition})";
        }

        $extraWhere = count($filterConditions)
            ? 'AND ' . implode(' AND ', $filterConditions)
            : '';

        // ------------------------------------------------------------------
        // Count query – pagination total
        // ------------------------------------------------------------------
        $countSql = "
            SELECT COUNT(*) AS total
            FROM (
                SELECT dr.document_id
                FROM document_routes dr
                WHERE dr.routed_by  = ?
                  AND dr.from_phase = 'ADMIN'
                  AND dr.to_phase   IN ('SP_SECRETARY', 'PLENARY', 'COMMITTEE')
                GROUP BY dr.document_id
            ) sub
            INNER JOIN documents         d  ON d.id  = sub.document_id
            LEFT  JOIN document_statuses ds ON ds.id = d.current_status_id
            WHERE 1=1 {$extraWhere}
        ";
        $countParams = [$authUserId, ...$filterParams];
        $countStmt   = $this->pdo->prepare($countSql);
        $countStmt->execute($countParams);
        $totalRows = (int)$countStmt->fetch()['total'];

        // ------------------------------------------------------------------
        // Main list query – latest valid outbound route columns per document
        // ------------------------------------------------------------------
        $sql = "
            SELECT
                d.id,
                EXISTS (
                    SELECT 1
                    FROM document_resubmission_links drl
                    WHERE drl.resubmitted_document_id = d.id
                ) AS is_resubmission,
                d.tracking_number,
                d.subject_matter,
                CASE WHEN LOWER(TRIM(dt.name)) = 'others' AND d.remarks LIKE 'Other document type: %'
                     THEN CONCAT('Others - ', TRIM(SUBSTRING(SUBSTRING_INDEX(d.remarks, '\\n', 1), 22)))
                     ELSE dt.name END AS document_type_name,
                dt.badge_color       AS document_type_badge_color,
                d.current_phase,
                d.date_received,
                d.time_received,
                ds.id                AS status_id,
                ds.name              AS status,
                ds.badge_color       AS status_badge_color,
                lr.id                AS route_id,
                lr.from_phase,
                lr.to_phase,
                lr.routed_by,
                lr.routed_to_role_id,
                lr.remarks           AS route_remarks,
                lr.created_at        AS routed_at,
                routed_to_role.name  AS routed_to_role_name
            FROM (
                SELECT
                    dr.document_id,
                    MAX(dr.id) AS latest_route_id
                FROM document_routes dr
                WHERE dr.routed_by  = ?
                  AND dr.from_phase = 'ADMIN'
                  AND dr.to_phase   IN ('SP_SECRETARY', 'PLENARY', 'COMMITTEE')
                GROUP BY dr.document_id
            ) sub
            INNER JOIN documents         d              ON d.id  = sub.document_id
            INNER JOIN document_routes   lr             ON lr.id = sub.latest_route_id
            LEFT  JOIN document_types    dt             ON dt.id = d.document_type_id
            LEFT  JOIN document_statuses ds             ON ds.id = d.current_status_id
            LEFT  JOIN roles             routed_to_role ON routed_to_role.id = lr.routed_to_role_id
            WHERE 1=1 {$extraWhere}
            ORDER BY lr.created_at DESC, lr.id DESC
            LIMIT ? OFFSET ?
        ";

        $stmtParams = [$authUserId, ...$filterParams, $perPage, $offset];
        $stmt       = $this->pdo->prepare($sql);
        $stmt->execute($stmtParams);
        $documents  = $stmt->fetchAll();

        $totalPages = (int)ceil($totalRows / $perPage);

        // Filter option lists
        $documentStatuses = $this->pdo->query("
            SELECT id, name
            FROM document_statuses
            WHERE is_active = 1 AND is_deleted = 0
            ORDER BY name ASC
        ")->fetchAll();

        $divisions = [
            'RECEIVING'    => 'Receiving',
            'ADMIN'        => 'Admin',
            'SP_SECRETARY' => 'SP Secretary',
            'PLENARY'      => 'Plenary',
            'COMMITTEE'    => 'Committee',
            'FINALIZED'    => 'Finalized',
            'FILED'        => 'Filed',
        ];

        // ------------------------------------------------------------------
        // Statistics – all scoped to valid Admin outbound routes only
        // ------------------------------------------------------------------

        // Documents Routed: distinct documents this Admin forwarded outward
        $totalRoutedByMeStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT document_id) AS cnt
            FROM document_routes
            WHERE routed_by  = ?
              AND from_phase = 'ADMIN'
              AND to_phase   IN ('SP_SECRETARY', 'PLENARY', 'COMMITTEE')
        ");
        $totalRoutedByMeStmt->execute([$authUserId]);
        $totalRoutedByMe = (int)($totalRoutedByMeStmt->fetch()['cnt'] ?? 0);

        // Still Active: those forwarded documents whose current phase is not
        // finalized or filed (checking phase, not status name, to avoid
        // dependence on status label wording)
        $activeStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT dr.document_id) AS cnt
            FROM document_routes dr
            INNER JOIN documents d ON d.id = dr.document_id
            WHERE dr.routed_by  = ?
              AND dr.from_phase = 'ADMIN'
              AND dr.to_phase   IN ('SP_SECRETARY', 'PLENARY', 'COMMITTEE')
              AND d.current_phase NOT IN ('FINALIZED', 'FILED')
        ");
        $activeStmt->execute([$authUserId]);
        $activeDocuments = (int)($activeStmt->fetch()['cnt'] ?? 0);

        // Total Route Events: count of individual valid outbound route records
        $routeEventStmt = $this->pdo->prepare("
            SELECT COUNT(*) AS cnt
            FROM document_routes
            WHERE routed_by  = ?
              AND from_phase = 'ADMIN'
              AND to_phase   IN ('SP_SECRETARY', 'PLENARY', 'COMMITTEE')
        ");
        $routeEventStmt->execute([$authUserId]);
        $totalRouteEvents = (int)($routeEventStmt->fetch()['cnt'] ?? 0);

        $pageTitle    = 'Routed Documents';
        $pageSubtitle = 'Documents you have personally routed through the system';

        require __DIR__ . '/../../../resources/views/admin/routed/index.php';
    }

    // -------------------------------------------------------------------------
    // SHOW  –  detail page for a single document
    // -------------------------------------------------------------------------

    public function show(): void
    {
        $authUserId = auth_id();

        if (!$authUserId) {
            redirect('login');
        }

        $documentId = (int)($_GET['id'] ?? 0);

        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('admin/routed');
        }

        // Authorization check: current Admin must have at least one valid
        // outbound route for this document (from_phase='ADMIN' and
        // to_phase IN ('SP_SECRETARY','PLENARY','COMMITTEE')).
        // Inbound routes (RECEIVING → ADMIN) must not grant access.
        $authCheckStmt = $this->pdo->prepare("
            SELECT COUNT(*) AS cnt
            FROM document_routes
            WHERE document_id = ?
              AND routed_by   = ?
              AND from_phase  = 'ADMIN'
              AND to_phase    IN ('SP_SECRETARY', 'PLENARY', 'COMMITTEE')
            LIMIT 1
        ");
        $authCheckStmt->execute([$documentId, $authUserId]);
        $isAuthorized = (int)($authCheckStmt->fetch()['cnt'] ?? 0) > 0;

        if (!$isAuthorized) {
            flash_set('error', 'You are not authorized to view this document.');
            redirect('admin/routed');
        }

        // Fetch full document details
        $sql = "
            SELECT
                d.*,
                CASE WHEN LOWER(TRIM(dt.name)) = 'others' AND d.remarks LIKE 'Other document type: %'
                     THEN CONCAT('Others - ', TRIM(SUBSTRING(SUBSTRING_INDEX(d.remarks, '\\n', 1), 22)))
                     ELSE dt.name END AS document_type_name,
                dt.badge_color       AS document_type_badge_color,
                ds.name              AS status,
                ds.badge_color       AS status_badge_color,
                st.name              AS source_type,
                eo.name              AS external_office_name,
                eo.abbreviation      AS external_office_abbr,
                h.name               AS hospital_name,
                m.name               AS municipality_name,
                m.type               AS municipality_type,
                creator.username     AS created_by_username,
                creator.email        AS created_by_email,
                updater.username     AS updated_by_username,
                updater.email        AS updated_by_email,
                owner.username       AS current_owner_username,
                owner.email          AS current_owner_email
            FROM documents d
            LEFT JOIN document_types     dt      ON dt.id  = d.document_type_id
            LEFT JOIN document_statuses  ds      ON ds.id  = d.current_status_id
            LEFT JOIN source_types       st      ON st.id  = d.source_type_id
            LEFT JOIN provincial_government_offices   eo      ON eo.id  = d.external_office_id
            LEFT JOIN hospitals          h       ON h.id   = d.hospital_id
            LEFT JOIN municities         m       ON m.id   = d.municipality_id
            LEFT JOIN user_accounts      creator ON creator.id = d.created_by
            LEFT JOIN user_accounts      updater ON updater.id = d.updated_by
            LEFT JOIN user_accounts      owner   ON owner.id   = d.current_owner_user_id
            WHERE d.id = ?
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$documentId]);
        $document = $stmt->fetch();

        if (!$document) {
            flash_set('error', 'Document not found.');
            redirect('admin/routed');
        }

        $authorsStmt = $this->pdo->prepare("
            SELECT
                da.sp_member_id,
                da.author_role,
                da.sort_order,
                pdd.authors_all,
                pdd.co_authors_all,
                sm.position AS member_position,
                TRIM(CONCAT_WS(' ',
                    sm.first_name,
                    COALESCE(NULLIF(TRIM(sm.middle_name), ''), NULL),
                    sm.last_name,
                    COALESCE(NULLIF(TRIM(sm.suffix), ''), NULL)
                )) AS full_name
            FROM document_authors da
            INNER JOIN sp_members sm ON sm.sp_member_id = da.sp_member_id
            LEFT JOIN plenary_document_details pdd ON pdd.document_id = da.document_id
            WHERE da.document_id = ?
            ORDER BY da.author_role ASC, da.sort_order ASC
        ");
        $authorsStmt->execute([$documentId]);
        $authors = $this->markAllSelectedAuthorGroups($authorsStmt->fetchAll());

        $committeesStmt = $this->pdo->prepare("
            SELECT dc.committee_id, c.name AS committee_name
            FROM document_committees dc
            LEFT JOIN committees c ON c.id = dc.committee_id
            WHERE dc.document_id = ?
            ORDER BY c.name ASC, dc.id ASC
        ");
        $committeesStmt->execute([$documentId]);
        $committees = $committeesStmt->fetchAll();

        // Read-only Plenary processing details.
        $plenaryDetailsStmt = $this->pdo->prepare("
            SELECT pdd.*, ds.name AS plenary_status_name, ds.badge_color AS plenary_status_badge_color
            FROM plenary_document_details pdd
            LEFT JOIN document_statuses ds ON ds.id = pdd.status_id
            WHERE pdd.document_id = ?
            LIMIT 1
        ");
        $plenaryDetailsStmt->execute([$documentId]);
        $plenaryDetails = $plenaryDetailsStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $plenaryReadingsStmt = $this->pdo->prepare("
            SELECT pr.reading_number, pr.action, pr.reading_date,
                   pr.remarks, pr.performed_at
            FROM plenary_readings pr
            WHERE pr.document_id = ?
            ORDER BY pr.reading_number ASC, pr.performed_at ASC, pr.id ASC
        ");
        $plenaryReadingsStmt->execute([$documentId]);
        $plenaryReadings = $plenaryReadingsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Read-only Committee workflow details.
        $committeeHearingsStmt = $this->pdo->prepare("
            SELECT ch.*, a.agenda_number, a.agenda_date, a.agenda_time, a.venue,
                   cb.username AS performed_by_username
            FROM committee_hearings ch
            LEFT JOIN agendas a ON a.id = ch.agenda_id
            LEFT JOIN user_accounts cb ON cb.id = ch.performed_by
            WHERE ch.document_id = ?
            ORDER BY ch.performed_at DESC, ch.id DESC
        ");
        $committeeHearingsStmt->execute([$documentId]);
        $committeeHearings = $committeeHearingsStmt->fetchAll(PDO::FETCH_ASSOC);

        $committeeCasesStmt = $this->pdo->prepare("
            SELECT cc.*,
                   cb.username AS assigned_by_username
            FROM committee_cases cc
            LEFT JOIN user_accounts cb ON cb.id = cc.assigned_by
            WHERE cc.document_id = ?
            LIMIT 1
        ");
        $committeeCasesStmt->execute([$documentId]);
        $committeeCase = $committeeCasesStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $committeeCommunicationsStmt = $this->pdo->prepare("
            SELECT cc.*, ch.outcome AS hearing_outcome,
                   ch.remarks AS hearing_remarks,
                   cr.report_number, cr.report_type
            FROM committee_communications cc
            LEFT JOIN committee_hearings ch ON ch.id = cc.hearing_id
            LEFT JOIN committee_reports cr ON cr.id = cc.report_id
            WHERE cc.document_id = ?
            LIMIT 1
        ");
        $committeeCommunicationsStmt->execute([$documentId]);
        $committeeCommunication = $committeeCommunicationsStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $committeeReportsStmt = $this->pdo->prepare("
            SELECT cr.report_type, cr.report_number, cr.summary_of_findings,
                   cr.created_at, cr.returned_to_plenary_at,
                   creator.username AS created_by_username
            FROM committee_report_documents crd
            INNER JOIN committee_reports cr ON cr.id = crd.committee_report_id
            LEFT JOIN user_accounts creator ON creator.id = cr.created_by
            WHERE crd.document_id = ?
            ORDER BY cr.created_at DESC, cr.id DESC
        ");
        $committeeReportsStmt->execute([$documentId]);
        $committeeReports = $committeeReportsStmt->fetchAll(PDO::FETCH_ASSOC);

        $committeeEndorsementsStmt = $this->pdo->prepare("
            SELECT e.id AS endorsement_id, e.endorsement_number, e.requested_at, e.submitted_at, e.remarks,
                   cy.cycle_number, oo.name AS office_name, os.name AS opinion_status,
                   es.id AS submission_id, es.opinion_type, es.submitted_at AS opinion_submitted_at,
                   es.remarks AS submission_remarks
            FROM committee_cycle_endorsements e
            INNER JOIN committee_cycles cy ON cy.id = e.cycle_id
            LEFT JOIN opinion_offices oo ON oo.id = e.opinion_office_id
            LEFT JOIN opinion_statuses os ON os.id = e.opinion_status_id
            LEFT JOIN committee_endorsement_submissions es ON es.endorsement_id = e.id
            WHERE cy.document_id = ?
            ORDER BY cy.cycle_number ASC, e.endorsement_number ASC, e.id ASC
        ");
        $committeeEndorsementsStmt->execute([$documentId]);
        $committeeEndorsements = $committeeEndorsementsStmt->fetchAll(PDO::FETCH_ASSOC);

        $committeeEndorsementFilesStmt = $this->pdo->prepare("
            SELECT e.id AS endorsement_id, 'OPINION' AS file_type,
                   da.id AS attachment_id, da.file_name, da.stored_path, da.file_size
            FROM committee_cycle_endorsements e
            INNER JOIN committee_cycles cy ON cy.id = e.cycle_id
            INNER JOIN committee_endorsement_submissions es ON es.endorsement_id = e.id
            INNER JOIN document_attachments da
                ON da.id = es.opinion_file_attachment_id AND da.document_id = cy.document_id
            WHERE cy.document_id = ?

            UNION

            SELECT e.id AS endorsement_id, 'COMPLIANCE' AS file_type,
                   da.id AS attachment_id, da.file_name, da.stored_path, da.file_size
            FROM committee_cycle_endorsements e
            INNER JOIN committee_cycles cy ON cy.id = e.cycle_id
            INNER JOIN committee_endorsement_submissions es ON es.endorsement_id = e.id
            INNER JOIN document_attachments da
                ON da.id = es.compliance_file_attachment_id AND da.document_id = cy.document_id
            WHERE cy.document_id = ?

            UNION

            SELECT e.id AS endorsement_id, cesf.file_type,
                   da.id AS attachment_id, da.file_name, da.stored_path, da.file_size
            FROM committee_cycle_endorsements e
            INNER JOIN committee_cycles cy ON cy.id = e.cycle_id
            INNER JOIN committee_endorsement_submissions es ON es.endorsement_id = e.id
            INNER JOIN committee_endorsement_submission_files cesf ON cesf.submission_id = es.id
            INNER JOIN document_attachments da
                ON da.id = cesf.attachment_id AND da.document_id = cy.document_id
            WHERE cy.document_id = ?

            ORDER BY endorsement_id, file_type, attachment_id
        ");
        $committeeEndorsementFilesStmt->execute([$documentId, $documentId, $documentId]);
        $committeeEndorsementFiles = [];
        foreach ($committeeEndorsementFilesStmt->fetchAll(PDO::FETCH_ASSOC) as $file) {
            $committeeEndorsementFiles[(int) $file['endorsement_id']][strtolower($file['file_type'])][] = $file;
        }

        $committeeCaseActionsStmt = $this->pdo->prepare("
            SELECT cca.action_type, cca.action_date, cca.description, cca.notes,
                   cca.created_at
            FROM committee_case_actions cca
            INNER JOIN committee_cases cc ON cc.id = cca.case_id
            WHERE cc.document_id = ?
            ORDER BY cca.action_date ASC, cca.id ASC
        ");
        $committeeCaseActionsStmt->execute([$documentId]);
        $committeeCaseActions = $committeeCaseActionsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Attachments
        $attachmentsStmt = $this->pdo->prepare("
            SELECT
                id,
                file_name,
                stored_path,
                mime_type,
                file_size,
                phase,
                attachment_type,
                created_at
            FROM document_attachments
            WHERE document_id = ?
            ORDER BY created_at ASC
        ");
        $attachmentsStmt->execute([$documentId]);
        $attachments = $attachmentsStmt->fetchAll();

        // Full routing history (all routes for this document, chronological)
        $routesStmt = $this->pdo->prepare("
            SELECT
                dr.id,
                dr.from_phase,
                dr.to_phase,
                dr.remarks,
                dr.created_at        AS routed_at,
                rb.username          AS routed_by_username,
                rr.name              AS routed_to_role_name,
                ro.name              AS routing_option_name
            FROM document_routes dr
            LEFT JOIN user_accounts rb ON rb.id = dr.routed_by
            LEFT JOIN roles         rr ON rr.id = dr.routed_to_role_id
            LEFT JOIN routing_options ro ON ro.id = dr.routing_option_id
            WHERE dr.document_id = ?
            ORDER BY dr.created_at ASC, dr.id ASC
        ");
        $routesStmt->execute([$documentId]);
        $routes = $routesStmt->fetchAll();

        $assignmentsStmt = $this->pdo->prepare("
            SELECT
                da.*,
                r.name AS role_name,
                assigned.username AS assigned_to_username,
                assigner.username AS assigned_by_username,
                accepted.username AS accepted_by_username,
                CONCAT(COALESCE(accepted_info.first_name, ''), ' ', COALESCE(accepted_info.last_name, '')) AS accepted_by_fullname
            FROM document_assignments da
            LEFT JOIN roles r ON r.id = da.assigned_to_role_id
            LEFT JOIN user_accounts assigned ON assigned.id = da.assigned_to_user_id
            LEFT JOIN user_accounts assigner ON assigner.id = da.assigned_by
            LEFT JOIN user_accounts accepted ON accepted.id = da.accepted_by
            LEFT JOIN user_info accepted_info ON accepted_info.user_account_id = accepted.id
            WHERE da.document_id = ?
            ORDER BY da.created_at ASC, da.id ASC
        ");
        $assignmentsStmt->execute([$documentId]);
        $assignments = $assignmentsStmt->fetchAll();

        // Checklist items
        $checklistStmt = $this->pdo->prepare("
            SELECT
                dci.id,
                dci.is_completed,
                dci.completed_at,
                c.name               AS checklist_name,
                c.description        AS checklist_description,
                cu.username          AS completed_by_username
            FROM document_checklist_items dci
            INNER JOIN checklists    c   ON c.id   = dci.checklist_id
            LEFT  JOIN user_accounts cu  ON cu.id  = dci.completed_by
            WHERE dci.document_id = ?
            ORDER BY c.name ASC
        ");
        $checklistStmt->execute([$documentId]);
        $checklistItems = $checklistStmt->fetchAll();

        $pageTitle    = 'Document Details';
        $pageSubtitle = $document['tracking_number'];

        // ── Motion for Reconsideration data ───────────────────────────────────
        require_once __DIR__ . '/../../services/DocumentService.php';
        $docService     = new DocumentService($this->pdo);
        $documentEvents = $docService->getDocumentEvents($documentId);
        $mfrLink        = null;
        $relatedMotions = [];
        $docTypeName    = $document['document_type_name'] ?? '';
        if ($docTypeName === DocumentService::mfrTypeName()) {
            $mfrLink = $docService->getMotionLink($documentId);
        } elseif (in_array($docTypeName, DocumentService::mfrEligibleReferenceTypeNames(), true)) {
            $relatedMotions = $docService->getRelatedMotions($documentId);
        }
        $resubmissionReference = $docService->getResubmissionReference($documentId);
        $relatedResubmissions = $docService->getRelatedResubmissions($documentId);

        require __DIR__ . '/../../../resources/views/admin/routed/show.php';
    }

    private function markAllSelectedAuthorGroups(array $authors): array
    {
        if ($authors === []) {
            return [];
        }

        $activeSpMemberIds = array_map(
            'intval',
            $this->pdo->query("
                SELECT sp_member_id
                FROM sp_members
                WHERE is_active = 1 AND is_deleted = 0
            ")->fetchAll(PDO::FETCH_COLUMN)
        );
        $selectedByRole = [];

        foreach ($authors as $author) {
            $selectedByRole[$author['author_role']][] = (int) $author['sp_member_id'];
        }

        foreach ($authors as &$author) {
            $allFlag = $author['author_role'] === 'AUTHOR' ? 'authors_all' : 'co_authors_all';
            $selectedMemberIds = $selectedByRole[$author['author_role']] ?? [];
            $author['is_all_selected'] = !empty($author[$allFlag])
                || (
                    !empty($activeSpMemberIds)
                    && array_diff($activeSpMemberIds, $selectedMemberIds) === []
                );
        }
        unset($author);

        return $authors;
    }

    // -------------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------------

    protected function formatPhaseName(string $phase): string
    {
        $phaseMap = [
            'RECEIVING'    => 'Receiving',
            'ADMIN'        => 'Admin',
            'SP_SECRETARY' => 'SP Secretary',
            'PLENARY'      => 'Plenary',
            'COMMITTEE'    => 'Committee',
            'FINALIZED'    => 'Finalized',
            'FILED'        => 'Filed',
        ];
        return $phaseMap[$phase] ?? $phase;
    }
}
