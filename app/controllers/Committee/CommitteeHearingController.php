<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/DocumentService.php';

/**
 * CommitteeHearingController
 *
 * Manages scheduled committee hearings and approved agenda-free MFR records.
 *
 * ROUTE MAP
 * ─────────────────────────────────────────────────────────────────────────────
 *  GET  committee/hearing                  index()            — tabbed hearing list
 *  GET  committee/hearing/show             show()             — detail + outcome form
 *  POST committee/hearing/store            store()            — save hearing outcome
 *  GET  committee/hearing/report           reportShow()       — committee report form
 *  POST committee/hearing/report           reportStore()      — save committee report
 *  GET  committee/hearing/report/show      reportDetail()     — view a saved report
 *  GET  committee/hearing/reports-json     reportsJson()      — JSON list for share page
 *  GET  committee/hearing/share-to-report  shareToReportShow()— share-to-report page
 *  POST committee/hearing/share-to-report  shareToReport()    — bulk share to report
 *
 * INDEX TABS
 *   ?tab=all        All hearings visible to this committee user (default)
 *   ?tab=scheduled  Documents with status "On Going" (awaiting outcome)
 *   ?tab=approved   Documents whose hearing outcome is APPROVED
 *   ?tab=deferred   Documents whose hearing outcome is DEFERRED
 *   ?tab=remanded   Documents whose hearing outcome is REMANDED
 *   ?tab=withdrawn  Documents whose hearing outcome is WITHDRAWN
 *   ?tab=noted      Documents finalized as NOTED from the Cases workflow
 *   ?tab=reset      Documents returned to Ready for Agenda for rescheduling
 *
 * AUTHORIZATION
 *   RoleMiddleware already restricts every committee/* route to
 *   ['Super Admin', 'Committee'].  Each action additionally re-checks
 *   auth_id() so an expired session is never processed.
 *
 * TRANSACTION PATTERN
 *   - File staging before beginTransaction() (filesystem I/O outside lock window).
 *   - All DB mutations inside a single transaction.
 *   - audit_log() / system_log() called AFTER commit() (separate connection).
 *   - On Throwable: staged files are deleted, transaction rolled back.
 *
 * HEARING OUTCOMES
 *   APPROVED   → status: "Hearing Completed" → redirect to committee report form
 *   DEFERRED   → status: "Deferred"          → redirect to hearing list (deferred tab)
 *   REMANDED   → status: "Remanded"          → redirect to hearing list (remanded tab)
 *   WITHDRAWN  → status: "Withdrawn"         → redirect to hearing list (withdrawn tab)
 *   RESET      → status: "Ready for Agenda"  → allow a new agenda in the same cycle
 *
 * COMMITTEE REPORT
 *   - report_type auto-derived: 1 committee = COMMITTEE_REPORT, 2+ = JOINT_COMMITTEE_REPORT
 *   - report_number must be unique (UNIQUE index added in migration 055).
 *   - Attachments: drag-and-drop, multiple files, stored via DocumentService.
 *   - After saving: document status → "Committee Report Created".
 */
class CommitteeHearingController
{
    protected PDO             $pdo;
    protected DocumentService $docService;

    // Valid tab keys → display labels
    private const TABS = [
        'all'       => 'All Hearings',
        'scheduled' => 'Scheduled',
        'approved'  => 'Approved',
        'deferred'  => 'Deferred',
        'remanded'  => 'Remanded',
        'withdrawn' => 'Withdrawn',
        'noted'     => 'Noted',
        'reset'     => 'Reset',
    ];

    public function __construct()
    {
        $database         = new Database();
        $this->pdo        = $database->connect();
        $this->docService = new DocumentService();
    }

    private function hearingReturnParams(array $source): array
    {
        $tab = (string) ($source['return_tab'] ?? 'all');
        if (!isset(self::TABS[$tab])) {
            $tab = 'all';
        }

        $params = [];
        if ($tab !== 'all') {
            $params['tab'] = $tab;
        }

        $search = trim((string) ($source['return_search'] ?? ''));
        if ($search !== '') {
            $params['search'] = $search;
        }

        $documentTypeId = max(0, (int) ($source['return_document_type_id'] ?? 0));
        if ($documentTypeId > 0) {
            $params['document_type_id'] = $documentTypeId;
        }

        $page = max(1, (int) ($source['return_page'] ?? 1));
        if ($page > 1) {
            $params['page'] = $page;
        }

        return $params;
    }

    private function committeeReportFormUrl(int $documentId, int $hearingId, array $source): string
    {
        $returnParams = $this->hearingReturnParams($source);

        return 'committee/hearing/report?' . http_build_query([
            'document_id'               => $documentId,
            'hearing_id'                => $hearingId,
            'return_tab'                => $returnParams['tab'] ?? 'all',
            'return_search'             => $returnParams['search'] ?? '',
            'return_document_type_id'   => $returnParams['document_type_id'] ?? 0,
            'return_page'               => $returnParams['page'] ?? 1,
        ]);
    }

    private function committeeHearingListUrl(array $returnParams): string
    {
        return BASE_URL . '/committee/hearing'
            . ($returnParams ? '?' . http_build_query($returnParams) : '');
    }

    // =========================================================================
    // 1. Index — tabbed hearing list
    // =========================================================================

    public function index(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }

        $tab     = $_GET['tab']    ?? 'all';
        $search  = trim($_GET['search'] ?? '');
        $documentTypes = $this->pdo->query("
            SELECT id, name
            FROM document_types
            WHERE is_active = 1 AND is_deleted = 0
            ORDER BY sort_order ASC, name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
        $documentTypeId = isset($_GET['document_type_id'])
            && is_scalar($_GET['document_type_id'])
            && ctype_digit((string) $_GET['document_type_id'])
            ? (int) $_GET['document_type_id']
            : 0;
        if ($documentTypeId > 0 && !in_array($documentTypeId, array_column($documentTypes, 'id'), false)) {
            $documentTypeId = 0;
        }
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;
        $offset  = ($page - 1) * $perPage;

        if (!array_key_exists($tab, self::TABS)) {
            $tab = 'all';
        }

        // ── Status IDs ────────────────────────────────────────────────────────
        $onGoingId             = $this->resolveStatusId('On Going');
        $hearingCompletedId    = $this->resolveStatusId('Hearing Completed');
        $deferredId            = $this->resolveStatusId('Deferred');
        $remandedId            = $this->resolveStatusId('Remanded');
        $withdrawnId           = $this->resolveStatusId('Withdrawn');
        $committeeReportCreatedId = $this->resolveStatusId('Committee Report Created');

        // ── Tab counters ─────────────────────────────────────────────────────
        $counts = $this->countTabs(
            $onGoingId,
            $hearingCompletedId,
            $committeeReportCreatedId,
            $deferredId,
            $remandedId,
            $withdrawnId
        );

        // ── Search clause ─────────────────────────────────────────────────────
        [$searchWhere, $searchParams] = $this->buildSearchClause($search, $documentTypeId);

        // ── Main query ────────────────────────────────────────────────────────
        [$documents, $total] = $this->queryTab(
            $tab,
            $onGoingId,
            $hearingCompletedId,
            $committeeReportCreatedId,
            $deferredId,
            $remandedId,
            $withdrawnId,
            $searchWhere,
            $searchParams,
            $perPage,
            $offset
        );

        if ($documents !== []) {
            $documentIds = array_values(array_unique(array_map(
                static fn (array $document): int => (int) $document['document_id'],
                $documents
            )));
            $placeholders = implode(',', array_fill(0, count($documentIds), '?'));
            $proposedNumberStmt = $this->pdo->prepare("
                SELECT document_id, proposed_number
                FROM plenary_document_details
                WHERE document_id IN ({$placeholders})
            ");
            $proposedNumberStmt->execute($documentIds);
            $proposedNumbers = [];
            foreach ($proposedNumberStmt->fetchAll(PDO::FETCH_ASSOC) as $detail) {
                $proposedNumbers[(int) $detail['document_id']] = $detail['proposed_number'];
            }
            foreach ($documents as &$document) {
                $document['proposed_number'] = $proposedNumbers[(int) $document['document_id']] ?? null;
            }
            unset($document);
        }

        $totalPages = max(1, (int) ceil($total / $perPage));

        $pageTitle = 'Committee Hearings';
        require __DIR__ . '/../../../resources/views/committee/hearing/index.php';
    }

    // =========================================================================
    // 2. Show — document detail + hearing outcome form
    // =========================================================================

    public function show(): void
    {
        $userId     = auth_id();
        $documentId = (int) ($_GET['id'] ?? 0);

        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }
        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('committee/hearing');
        }

        // Load document
        $docStmt = $this->pdo->prepare("
            SELECT
                d.*,
                dt.name         AS document_type_name,
                dt.badge_color  AS document_type_badge_color,
                ds.name         AS status,
                ds.badge_color  AS status_badge_color,
                st.name         AS source_type,
                eo.name         AS external_office_name,
                eo.abbreviation AS external_office_abbr,
                h.name          AS hospital_name,
                mu.name         AS municipality_name,
                mu.type         AS municipality_type,
                cc.name         AS communication_category_name,
                creator.username AS created_by_username,
                updater.username AS updated_by_username,
                owner.username AS current_owner_username
            FROM documents d
            LEFT JOIN document_types    dt ON dt.id = d.document_type_id
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            LEFT JOIN source_types      st ON st.id = d.source_type_id
            LEFT JOIN provincial_government_offices  eo ON eo.id = d.external_office_id
            LEFT JOIN hospitals          h ON  h.id = d.hospital_id
            LEFT JOIN municities        mu ON mu.id = d.municipality_id
            LEFT JOIN communication_categories cc ON cc.id = d.communication_category_id
            LEFT JOIN user_accounts creator ON creator.id = d.created_by
            LEFT JOIN user_accounts updater ON updater.id = d.updated_by
            LEFT JOIN user_accounts owner ON owner.id = d.current_owner_user_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $docStmt->execute([$documentId]);
        $document = $docStmt->fetch();

        if (!$document) {
            flash_set('error', 'Document not found.');
            redirect('committee/hearing');
        }

        // Must be in an actionable hearing status
        $onGoingId = $this->resolveStatusId('On Going');
        $isOnGoing = ((int) $document['current_status_id'] === $onGoingId);

        // Latest agenda for this document
        $agendaStmt = $this->pdo->prepare("
            SELECT ag.*
            FROM agendas ag
            WHERE ag.document_id = ?
            ORDER BY ag.id DESC
            LIMIT 1
        ");
        $agendaStmt->execute([$documentId]);
        $agenda = $agendaStmt->fetch();

        if (!$agenda) {
            flash_set('error', 'No agenda found for this document.');
            redirect('committee/hearing');
        }

        // Committees for this agenda
        $commStmt = $this->pdo->prepare("
            SELECT c.id, c.name
            FROM agenda_committees ac
            INNER JOIN committees c ON c.id = ac.committee_id
            WHERE ac.agenda_id = ?
            ORDER BY c.name ASC
        ");
        $commStmt->execute([$agenda['id']]);
        $agendaCommittees = $commStmt->fetchAll();

        // Chairpersons for this agenda
        $chairStmt = $this->pdo->prepare("
            SELECT sp.sp_member_id, sp.first_name, sp.last_name, sp.middle_name, sp.suffix
            FROM agenda_chairpersons ap
            INNER JOIN sp_members sp ON sp.sp_member_id = ap.sp_member_id
            WHERE ap.agenda_id = ?
            ORDER BY sp.last_name ASC, sp.first_name ASC
        ");
        $chairStmt->execute([$agenda['id']]);
        $agendaChairpersons = $chairStmt->fetchAll();

        // Attachments
        $attStmt = $this->pdo->prepare("
            SELECT da.*, ua.username AS uploaded_by_username
            FROM document_attachments da
            LEFT JOIN user_accounts ua ON ua.id = da.uploaded_by
            WHERE da.document_id = ?
            ORDER BY da.created_at ASC
        ");
        $attStmt->execute([$documentId]);
        $attachments = $attStmt->fetchAll();

        $plenaryDetailsStmt = $this->pdo->prepare("
            SELECT pdd.*, ds.name AS plenary_status_name,
                   ds.badge_color AS plenary_status_badge_color
            FROM plenary_document_details pdd
            LEFT JOIN document_statuses ds ON ds.id = pdd.status_id
            WHERE pdd.document_id = ?
            LIMIT 1
        ");
        $plenaryDetailsStmt->execute([$documentId]);
        $plenaryDetails = $plenaryDetailsStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $plenaryAuthorsStmt = $this->pdo->prepare("
            SELECT da.author_role,
                   CONCAT_WS(' ', NULLIF(sm.first_name, ''), NULLIF(sm.middle_name, ''),
                                  NULLIF(sm.last_name, ''), NULLIF(sm.suffix, '')) AS full_name
            FROM document_authors da
            INNER JOIN sp_members sm ON sm.sp_member_id = da.sp_member_id
            WHERE da.document_id = ?
            ORDER BY da.author_role ASC, da.sort_order ASC, da.id ASC
        ");
        $plenaryAuthorsStmt->execute([$documentId]);
        $plenaryAuthors = $plenaryAuthorsStmt->fetchAll(PDO::FETCH_ASSOC);

        $plenaryFirstReadingStmt = $this->pdo->prepare("
            SELECT action AS decision, reading_date, remarks, performed_at, 'Legislative' AS reading_type
            FROM plenary_readings
            WHERE document_id = ? AND reading_number = 1
            UNION ALL
            SELECT decision, reading_date, remarks, performed_at, 'Communication' AS reading_type
            FROM plenary_comm_first_reading
            WHERE document_id = ?
            UNION ALL
            SELECT decision, reading_date, remarks, performed_at, 'Petitions / Cases' AS reading_type
            FROM plenary_cases_first_reading
            WHERE document_id = ?
            ORDER BY reading_date DESC, performed_at DESC
            LIMIT 1
        ");
        $plenaryFirstReadingStmt->execute([$documentId, $documentId, $documentId]);
        $plenaryFirstReading = $plenaryFirstReadingStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $plenaryReadings = $plenaryFirstReading ? [[
            'reading_number' => 1,
            'action' => $plenaryFirstReading['decision'] ?? '',
            'reading_date' => $plenaryFirstReading['reading_date'] ?? null,
            'remarks' => $plenaryFirstReading['remarks'] ?? null,
        ]] : [];

        $committeeHearingsStmt = $this->pdo->prepare("
            SELECT ch.*, a.agenda_number, a.agenda_date, a.agenda_time, a.venue
            FROM committee_hearings ch
            LEFT JOIN agendas a ON a.id = ch.agenda_id
            WHERE ch.document_id = ?
            ORDER BY ch.performed_at DESC, ch.id DESC
        ");
        $committeeHearingsStmt->execute([$documentId]);
        $committeeHearings = $committeeHearingsStmt->fetchAll(PDO::FETCH_ASSOC);

        $committeeCaseStmt = $this->pdo->prepare("
            SELECT * FROM committee_cases WHERE document_id = ? LIMIT 1
        ");
        $committeeCaseStmt->execute([$documentId]);
        $committeeCase = $committeeCaseStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $committeeCommunicationStmt = $this->pdo->prepare("
            SELECT cc.*, ch.outcome AS hearing_outcome,
                   ch.remarks AS hearing_remarks,
                   cr.report_number, cr.report_type
            FROM committee_communications cc
            LEFT JOIN committee_hearings ch ON ch.id = cc.hearing_id
            LEFT JOIN committee_reports cr ON cr.id = cc.report_id
            WHERE cc.document_id = ?
            LIMIT 1
        ");
        $committeeCommunicationStmt->execute([$documentId]);
        $committeeCommunication = $committeeCommunicationStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $committeeReportsStmt = $this->pdo->prepare("
            SELECT cr.report_type, cr.report_number, cr.summary_of_findings,
                   cr.created_at, cr.returned_to_plenary_at
            FROM committee_report_documents crd
            INNER JOIN committee_reports cr ON cr.id = crd.committee_report_id
            WHERE crd.document_id = ?
            ORDER BY cr.created_at DESC, cr.id DESC
        ");
        $committeeReportsStmt->execute([$documentId]);
        $committeeReports = $committeeReportsStmt->fetchAll(PDO::FETCH_ASSOC);

        $committeeEndorsementsStmt = $this->pdo->prepare("
            SELECT e.id AS endorsement_id, e.endorsement_number, e.remarks,
                   cy.cycle_number, COALESCE(e.custom_office_name, oo.name) AS office_name,
                   os.name AS opinion_status, es.id AS submission_id,
                   es.opinion_type, es.remarks AS submission_remarks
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
            SELECT cca.action_type, cca.action_date, cca.description, cca.notes, cca.id
            FROM committee_case_actions cca
            INNER JOIN committee_cases cc ON cc.id = cca.case_id
            WHERE cc.document_id = ?
            ORDER BY cca.action_date ASC, cca.id ASC
        ");
        $committeeCaseActionsStmt->execute([$documentId]);
        $committeeCaseActions = $committeeCaseActionsStmt->fetchAll(PDO::FETCH_ASSOC);

        $routesStmt = $this->pdo->prepare("
            SELECT dr.id, dr.from_phase, dr.to_phase, dr.remarks,
                   dr.created_at AS routed_at,
                   routed_by.username AS routed_by_username,
                   routed_to_role.name AS routed_to_role_name,
                   ro.name AS routing_option_name
            FROM document_routes dr
            LEFT JOIN user_accounts routed_by ON routed_by.id = dr.routed_by
            LEFT JOIN roles routed_to_role ON routed_to_role.id = dr.routed_to_role_id
            LEFT JOIN routing_options ro ON ro.id = dr.routing_option_id
            WHERE dr.document_id = ?
            ORDER BY dr.created_at ASC, dr.id ASC
        ");
        $routesStmt->execute([$documentId]);
        $routes = $routesStmt->fetchAll(PDO::FETCH_ASSOC);

        $checklistStmt = $this->pdo->prepare("
            SELECT dci.id, dci.is_completed, dci.completed_at,
                   c.name AS checklist_name,
                   c.description AS checklist_description,
                   completed_by.username AS completed_by_username
            FROM document_checklist_items dci
            INNER JOIN checklists c ON c.id = dci.checklist_id
            LEFT JOIN user_accounts completed_by ON completed_by.id = dci.completed_by
            WHERE dci.document_id = ?
            ORDER BY c.name ASC
        ");
        $checklistStmt->execute([$documentId]);
        $checklistItems = $checklistStmt->fetchAll(PDO::FETCH_ASSOC);

        $assignmentStmt = $this->pdo->prepare("
            SELECT
                da.*,
                r.name AS role_name,
                assigned_user.username AS assigned_to_username,
                assigned_by.username AS assigned_by_username,
                accepted_user.username AS accepted_by_username,
                CONCAT(
                    COALESCE(accepted_info.first_name, ''),
                    ' ',
                    COALESCE(accepted_info.last_name, '')
                ) AS accepted_by_name
            FROM document_assignments da
            LEFT JOIN roles r ON da.assigned_to_role_id = r.id
            LEFT JOIN user_accounts assigned_user ON da.assigned_to_user_id = assigned_user.id
            LEFT JOIN user_accounts assigned_by ON da.assigned_by = assigned_by.id
            LEFT JOIN user_accounts accepted_user ON da.accepted_by = accepted_user.id
            LEFT JOIN user_info accepted_info ON accepted_user.id = accepted_info.user_account_id
            WHERE da.document_id = ?
            ORDER BY da.created_at ASC, da.id ASC
        ");
        $assignmentStmt->execute([$documentId]);
        $assignments = $assignmentStmt->fetchAll(PDO::FETCH_ASSOC);

        // Keep the hearing page's existing event fields and load the shared
        // routed-document timeline separately for the full details partial.
        $evtStmt = $this->pdo->prepare("
            SELECT de.*, ua.username AS performed_by_username,
                   fs.name AS from_status_name, ts.name AS to_status_name
            FROM document_events de
            LEFT JOIN user_accounts ua ON ua.id = de.performed_by
            LEFT JOIN document_statuses fs ON fs.id = de.from_status_id
            LEFT JOIN document_statuses ts ON ts.id = de.to_status_id
            WHERE de.document_id = ?
            ORDER BY de.created_at ASC
        ");
        $evtStmt->execute([$documentId]);
        $events = $evtStmt->fetchAll();
        $documentEvents = $this->docService->getDocumentEvents($documentId);
        $resubmissionReference = $this->docService->getResubmissionReference($documentId);
        $relatedResubmissions = $this->docService->getRelatedResubmissions($documentId);
        $resubmissionDetailRoute = 'committee/inbox';

        // Existing hearing record (prevents re-submit if already recorded)
        $hearingStmt = $this->pdo->prepare("
            SELECT ch.*, ua.username AS performed_by_username
            FROM committee_hearings ch
            LEFT JOIN user_accounts ua ON ua.id = ch.performed_by
            WHERE ch.document_id = ? AND ch.agenda_id = ?
            ORDER BY ch.id DESC
            LIMIT 1
        ");
        $hearingStmt->execute([$documentId, $agenda['id']]);
        $existingHearing = $hearingStmt->fetch();

        // Existing committee report for APPROVED hearings
        $existingReport = null;
        if ($existingHearing && $existingHearing['outcome'] === 'APPROVED') {
            $rptStmt = $this->pdo->prepare(
                "SELECT id, report_number, report_type FROM committee_reports WHERE hearing_id = ? LIMIT 1"
            );
            $rptStmt->execute([$existingHearing['id']]);
            $existingReport = $rptStmt->fetch() ?: null;
        }

        $pageTitle = 'Committee Hearing — ' . htmlspecialchars($document['tracking_number']);
        $pageSubtitle = $document['tracking_number'];
        $returnParams = $this->hearingReturnParams($_GET);
        $returnTab = $returnParams['tab'] ?? 'all';
        $returnSearch = $returnParams['search'] ?? '';
        $returnDocumentTypeId = $returnParams['document_type_id'] ?? 0;
        $returnPage = $returnParams['page'] ?? 1;
        $detailBackUrl = BASE_URL . '/committee/hearing'
            . ($returnParams ? '?' . http_build_query($returnParams) : '');
        $detailBackLabel = $returnTab === 'scheduled'
            ? 'Back to Scheduled Hearings'
            : 'Back to Hearings';
        $showMfrRelationship = false;
        $hideLegacyPlenaryDetails = true;
        $renderAsPartial = true;
        require __DIR__ . '/../../../resources/views/committee/hearing/show.php';
    }

    // =========================================================================
    // 3. Store — save hearing outcome
    // =========================================================================

    public function store(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }

        $documentId = (int) ($_POST['document_id'] ?? 0);
        $agendaId   = (int) ($_POST['agenda_id']   ?? 0);
        $outcome    = trim($_POST['outcome']        ?? '');
        $remarks    = trim($_POST['remarks']        ?? '');
        $returnParams = $this->hearingReturnParams($_POST);
        $returnShowParams = [
            'id' => $documentId,
            'return_tab' => $returnParams['tab'] ?? 'all',
            'return_search' => $returnParams['search'] ?? '',
            'return_document_type_id' => $returnParams['document_type_id'] ?? 0,
            'return_page' => $returnParams['page'] ?? 1,
        ];
        $returnShowUrl = 'committee/hearing/show?' . http_build_query($returnShowParams);

        if ($documentId <= 0 || $agendaId <= 0) {
            flash_set('error', 'Invalid request.');
            redirect('committee/hearing');
        }

        // ── Validate outcome ──────────────────────────────────────────────────
        $validOutcomes = ['APPROVED', 'DEFERRED', 'REMANDED', 'WITHDRAWN', 'RESET'];
        if (!in_array($outcome, $validOutcomes, true)) {
            flash_set('errors', ['Please select a valid hearing outcome.']);
            flash_set('error', 'Please select a hearing outcome before submitting.');
            redirect($returnShowUrl);
        }

        // ── Verify document is still "On Going" ───────────────────────────────
        $onGoingId = $this->resolveStatusId('On Going');

        $docStmt = $this->pdo->prepare(
            "SELECT id, current_status_id, tracking_number FROM documents WHERE id = ? LIMIT 1"
        );
        $docStmt->execute([$documentId]);
        $document = $docStmt->fetch();

        if (!$document) {
            flash_set('error', 'Document not found.');
            redirect('committee/hearing');
        }
        if ((int) $document['current_status_id'] !== $onGoingId) {
            flash_set('error', 'This document is no longer in the On Going stage and cannot be processed again.');
            redirect('committee/hearing');
        }

        // ── Guard: no duplicate hearing record for same document+agenda ───────
        $dupStmt = $this->pdo->prepare(
            "SELECT id FROM committee_hearings WHERE document_id = ? AND agenda_id = ? LIMIT 1"
        );
        $dupStmt->execute([$documentId, $agendaId]);
        if ($dupStmt->fetch()) {
            flash_set('error', 'A hearing outcome has already been recorded for this agenda.');
            redirect($returnShowUrl);
        }

        // ── Determine target document status ──────────────────────────────────
        $statusMap = [
            'APPROVED'  => 'Hearing Completed',
            'DEFERRED'  => 'Deferred',
            'REMANDED'  => 'Remanded',
            'WITHDRAWN' => 'Withdrawn',
            'RESET'     => 'Ready for Agenda',
        ];
        $targetStatusName = $statusMap[$outcome];
        $targetStatus     = $this->requireDocumentStatus($targetStatusName);

        // ── Determine event_type ──────────────────────────────────────────────
        $eventTypeMap = [
            'APPROVED'  => 'HEARING_COMPLETED',
            'DEFERRED'  => 'HEARING_DEFERRED',
            'REMANDED'  => 'HEARING_REMANDED',
            'WITHDRAWN' => 'HEARING_WITHDRAWN',
            'RESET'     => 'HEARING_AGENDA_RESET',
        ];
        $eventType = $eventTypeMap[$outcome];

        // ── Transaction ───────────────────────────────────────────────────────
        $auditData = null;
        $hearingId = null;

        try {
            $this->pdo->beginTransaction();

            // 1. Username for metadata
            $uStmt = $this->pdo->prepare("SELECT username FROM user_accounts WHERE id = ? LIMIT 1");
            $uStmt->execute([$userId]);
            $username = (string) ($uStmt->fetchColumn() ?: '');

            // 2. Insert committee_hearings row
            $this->pdo->prepare("
                INSERT INTO committee_hearings
                    (document_id, agenda_id, outcome, remarks, performed_by, performed_at, created_at)
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())
            ")->execute([$documentId, $agendaId, $outcome, $remarks ?: null, $userId]);
            $hearingId = (int) $this->pdo->lastInsertId();

            // 3. Update document status
            $this->pdo->prepare(
                "UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?"
            )->execute([$targetStatus['id'], $userId, $documentId]);

            // 4. Workflow event
            $this->pdo->prepare("
                INSERT INTO document_events
                    (document_id, event_type, phase, performed_by,
                     from_status_id, to_status_id, remarks, metadata)
                VALUES (?, ?, 'COMMITTEE', ?, ?, ?, ?, ?)
            ")->execute([
                $documentId,
                $eventType,
                $userId,
                $document['current_status_id'],
                $targetStatus['id'],
                $remarks ?: "Hearing outcome: {$outcome}.",
                json_encode([
                    'hearing_id'            => $hearingId,
                    'agenda_id'             => $agendaId,
                    'outcome'               => $outcome,
                    'performed_by'          => $userId,
                    'performed_by_username' => $username,
                    'ip_address'            => client_ip(),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);

            // 5. Route record
            $committeeRoleId = $this->requireCommitteeRoleId();
            $this->pdo->prepare("
                INSERT INTO document_routes
                    (document_id, from_phase, to_phase, routed_by, routed_to_role_id, remarks)
                VALUES (?, 'COMMITTEE', 'COMMITTEE', ?, ?, ?)
            ")->execute([
                $documentId,
                $userId,
                $committeeRoleId,
                "Hearing outcome: {$outcome}" . ($remarks ? " — {$remarks}" : ''),
            ]);

            $this->pdo->commit();

            $auditData = [
                'action'        => 'committee_hearing_outcome',
                'hearing_id'    => $hearingId,
                'document_id'   => $documentId,
                'agenda_id'     => $agendaId,
                'outcome'       => $outcome,
                'new_status'    => $targetStatusName,
                'new_status_id' => $targetStatus['id'],
                'performed_by'  => $userId,
            ];
            audit_log('UPDATE', 'Document', (string) $documentId, null, $auditData,
                "Hearing outcome '{$outcome}' recorded for document ID {$documentId} by {$username}");
            system_log('INFO', 'Committee hearing outcome saved', $auditData);

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            system_log('ERROR', 'CommitteeHearingController::store exception', [
                'error'       => $e->getMessage(),
                'document_id' => $documentId,
                'outcome'     => $outcome,
            ]);
            flash_set('error', 'A database error occurred while saving the hearing outcome. Please try again.');
            redirect($returnShowUrl);
        }

        old_clear();

        // APPROVED → go directly to committee report form
        if ($outcome === 'APPROVED') {
            flash_set('success', 'Hearing outcome recorded: Approved. Please complete the Committee Report.');
            redirect($this->committeeReportFormUrl($documentId, $hearingId, $_POST));
        }

        // Tab map for redirect
        $tabMap = [
            'DEFERRED'  => 'deferred',
            'REMANDED'  => 'remanded',
            'WITHDRAWN' => 'withdrawn',
            'RESET'     => 'reset',
        ];
        $redirectTab = $tabMap[$outcome] ?? 'all';

        flash_set('success', "Hearing outcome recorded: {$outcome}.");
        redirect('committee/hearing?tab=' . $redirectTab);
    }

    // =========================================================================
    // 4. Report Show — committee report form
    // =========================================================================

    public function reportShow(): void
    {
        $userId     = auth_id();
        $documentId = (int) ($_GET['document_id'] ?? 0);
        $hearingId  = (int) ($_GET['hearing_id']  ?? 0);

        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }
        if ($documentId <= 0 || $hearingId <= 0) {
            flash_set('error', 'Invalid request.');
            redirect('committee/hearing');
        }

        // A report may be created for any recorded outcome except a reset hearing.
        $hearingStmt = $this->pdo->prepare("
            SELECT ch.*, ag.id AS agenda_id, ag.agenda_date, ag.agenda_time, ag.venue
            FROM committee_hearings ch
            LEFT JOIN agendas ag ON ag.id = ch.agenda_id
            WHERE ch.id = ? AND ch.document_id = ?
              AND ch.outcome IS NOT NULL AND ch.outcome <> 'RESET'
            LIMIT 1
        ");
        $hearingStmt->execute([$hearingId, $documentId]);
        $hearing = $hearingStmt->fetch();

        if (!$hearing) {
            flash_set('error', 'Hearing record not found or is not eligible for a Committee Report.');
            redirect('committee/hearing');
        }

        // Guard: no existing report for this hearing
        $existingReport = $this->pdo->prepare(
            "SELECT id FROM committee_reports WHERE hearing_id = ? LIMIT 1"
        );
        $existingReport->execute([$hearingId]);
        if ($existingReport->fetch()) {
            flash_set('error', 'A Committee Report has already been created for this hearing.');
            redirect('committee/hearing?tab=approved');
        }

        // Load document
        $docStmt = $this->pdo->prepare("
            SELECT d.*,
                   dt.name AS document_type_name,
                   dt.badge_color AS document_type_badge_color,
                   ds.name AS status,
                   ds.badge_color AS status_badge_color
            FROM documents d
            LEFT JOIN document_types    dt ON dt.id = d.document_type_id
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $docStmt->execute([$documentId]);
        $document = $docStmt->fetch();

        if (!$document) {
            flash_set('error', 'Document not found.');
            redirect('committee/hearing');
        }
        // Show every active committee, plus any existing assignment that is now inactive.
        $commStmt = $this->pdo->prepare("
            SELECT c.id, c.name
            FROM committees c
            WHERE (c.is_active = 1 AND c.is_deleted = 0)
               OR EXISTS (
                    SELECT 1 FROM agenda_committees ac
                    WHERE ac.agenda_id = ? AND ac.committee_id = c.id
               )
               OR EXISTS (
                    SELECT 1 FROM document_committees dc
                    WHERE dc.document_id = ? AND dc.committee_id = c.id
               )
            ORDER BY c.name ASC
        ");
        $commStmt->execute([$hearing['agenda_id'], $documentId]);
        $agendaCommittees = $commStmt->fetchAll(PDO::FETCH_ASSOC);

        // Pre-select committees assigned to the agenda and/or document.
        $selectedStmt = $this->pdo->prepare("
            SELECT committee_id
            FROM agenda_committees
            WHERE agenda_id = ?
            UNION
            SELECT committee_id
            FROM document_committees
            WHERE document_id = ?
        ");
        $selectedStmt->execute([$hearing['agenda_id'], $documentId]);
        $agendaCommitteeIds = array_values(array_unique(array_map(
            'intval',
            array_column($selectedStmt->fetchAll(PDO::FETCH_ASSOC), 'committee_id')
        )));

        $old = old_get();
        $effectiveCommitteeIds = isset($old['committee_ids'])
            ? array_values(array_unique(array_map('intval', (array) $old['committee_ids'])))
            : $agendaCommitteeIds;

        // Report type is auto-derived from the effective selected committee count.
        $reportType = count($effectiveCommitteeIds) > 1
            ? 'JOINT_COMMITTEE_REPORT'
            : 'COMMITTEE_REPORT';

        $reportYear = (int) date('Y');
        $lastUsedReportSequence = $this->lastUsedCommitteeReportSequence($reportYear);
        $lastUsedReportNumber = $lastUsedReportSequence !== ''
            ? $this->buildCommitteeReportNumber($lastUsedReportSequence, $reportYear)
            : '';
        $reportReturnParams = $this->hearingReturnParams($_GET);
        $reportBackUrl = $this->committeeHearingListUrl($reportReturnParams);
        $reportReturnTab = $reportReturnParams['tab'] ?? 'all';
        $reportReturnSearch = $reportReturnParams['search'] ?? '';
        $reportReturnDocumentTypeId = $reportReturnParams['document_type_id'] ?? 0;
        $reportReturnPage = $reportReturnParams['page'] ?? 1;
        $pageTitle = 'Create Committee Report';
        require __DIR__ . '/../../../resources/views/committee/hearing/report.php';
    }

    // =========================================================================
    // 5. Report Store — save committee report + attachments
    // =========================================================================

    public function validateReportNumber(): void
    {
        $userId = auth_id();
        header('Content-Type: application/json; charset=utf-8');

        if ($userId === null) {
            http_response_code(401);
            echo json_encode(['available' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $sequence = trim((string) ($_GET['sequence'] ?? ''));
        if (!preg_match('/^(?=.*[0-9])[A-Za-z0-9]{1,10}$/', $sequence)
            || (ctype_digit($sequence) && (int) $sequence < 1)
        ) {
            http_response_code(400);
            echo json_encode([
                'available' => false,
                'message' => 'Use 1 to 10 letters and numbers, include at least one number, and enter a positive value if numeric-only.',
            ]);
            return;
        }

        $reportNumber = $this->buildCommitteeReportNumber($sequence, (int) date('Y'));
        $duplicateStmt = $this->pdo->prepare(
            "SELECT id FROM committee_reports WHERE report_number = ? LIMIT 1"
        );
        $duplicateStmt->execute([$reportNumber]);
        $available = !$duplicateStmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'available' => $available,
            'report_number' => $reportNumber,
            'message' => $available
                ? "Report number {$reportNumber} is available."
                : "Report number \"{$reportNumber}\" is already in use.",
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function reportStore(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }

        $documentId        = (int) ($_POST['document_id']       ?? 0);
        $hearingId         = (int) ($_POST['hearing_id']        ?? 0);
        $agendaId          = (int) ($_POST['agenda_id']         ?? 0);
        $reportSequence    = trim((string) ($_POST['report_number'] ?? ''));
        $reportNumber      = $this->buildCommitteeReportNumber($reportSequence, (int) date('Y'));
        $summaryOfFindings = trim($_POST['summary_of_findings'] ?? '');
        $committeeIds      = array_values(array_unique(array_filter(
            array_map('intval', (array) ($_POST['committee_ids'] ?? []))
        )));
        $reportFormUrl = $this->committeeReportFormUrl($documentId, $hearingId, $_POST);

        if ($documentId <= 0 || $hearingId <= 0 || $agendaId < 0) {
            flash_set('error', 'Invalid request.');
            redirect('committee/hearing');
        }

        // ── Validation ────────────────────────────────────────────────────────
        $errors = [];

        if ($reportSequence === '') {
            $errors[] = 'Committee Report Number sequence is required.';
        } elseif (!preg_match('/^(?=.*[0-9])[A-Za-z0-9]{1,10}$/', $reportSequence)
            || (ctype_digit($reportSequence) && (int) $reportSequence < 1)
        ) {
            $errors[] = 'Use 1 to 10 letters and numbers, include at least one number, and enter a positive value if numeric-only.';
        } else {
            $dupNum = $this->pdo->prepare(
                "SELECT id FROM committee_reports WHERE report_number = ? LIMIT 1"
            );
            $dupNum->execute([$reportNumber]);
            if ($dupNum->fetch()) {
                $errors[] = "Committee Report Number \"{$reportNumber}\" already exists. Please use a unique number.";
            }
        }

        if ($summaryOfFindings === '') {
            $errors[] = 'Summary of Findings is required.';
        } elseif (mb_strlen($summaryOfFindings) > 10000) {
            $errors[] = 'Summary of Findings must not exceed 10,000 characters.';
        }

        if (empty($committeeIds)) {
            $errors[] = 'At least one committee in charge must be selected.';
        }

        // Validate file uploads (optional)
        $uploadedFiles = $_FILES['attachments'] ?? [];
        $hasFiles      = !empty($uploadedFiles['name'][0]);
        $stagedFiles   = [];

        if ($hasFiles) {
            $fileErrors = $this->docService->validateFileUploads($uploadedFiles, false);
            if (!empty($fileErrors)) {
                $errors = array_merge($errors, $fileErrors);
            }
        }

        if (!empty($errors)) {
            flash_set('errors', $errors);
            flash_set('error', 'Please correct the errors below.');
            old_set([
                'report_number'       => $reportSequence,
                'summary_of_findings' => $summaryOfFindings,
                'committee_ids'       => $_POST['committee_ids'] ?? [],
            ]);
            redirect($reportFormUrl);
        }

        // ── Guard: verify eligible hearing + no existing report ───────────────
        $hearingStmt = $this->pdo->prepare("
            SELECT ch.*, ag.id AS linked_agenda_id, d.current_status_id
            FROM committee_hearings ch
            LEFT JOIN agendas ag ON ag.id = ch.agenda_id
            INNER JOIN documents d ON d.id = ch.document_id
            WHERE ch.id = ? AND ch.document_id = ?
              AND ch.outcome IS NOT NULL AND ch.outcome <> 'RESET'
            LIMIT 1
        ");
        $hearingStmt->execute([$hearingId, $documentId]);
        $hearing = $hearingStmt->fetch();

        if (!$hearing) {
            flash_set('error', 'Hearing record not found or is not eligible for a Committee Report.');
            redirect('committee/hearing');
        }
        $linkedAgendaId = (int) ($hearing['linked_agenda_id'] ?? 0);
        if ($agendaId !== $linkedAgendaId) {
            flash_set('error', 'Invalid request.');
            redirect('committee/hearing');
        }
        $agendaId = $linkedAgendaId;

        $dupReport = $this->pdo->prepare(
            "SELECT id FROM committee_reports WHERE hearing_id = ? LIMIT 1"
        );
        $dupReport->execute([$hearingId]);
        if ($dupReport->fetch()) {
            flash_set('error', 'A Committee Report has already been created for this hearing.');
            redirect('committee/hearing?tab=approved');
        }

        // ── Validate committee IDs ────────────────────────────────────────────
        $cPh  = implode(',', array_fill(0, count($committeeIds), '?'));
        $cChk = $this->pdo->prepare(
            "SELECT c.id FROM committees c
             WHERE c.id IN ({$cPh})
               AND (
                    (c.is_active = 1 AND c.is_deleted = 0)
                    OR EXISTS (
                        SELECT 1 FROM agenda_committees ac
                        WHERE ac.agenda_id = ?
                          AND ac.committee_id = c.id
                    )
                    OR EXISTS (
                        SELECT 1 FROM document_committees dc
                        WHERE dc.document_id = ?
                          AND dc.committee_id = c.id
                    )
               )"
        );
        $cChk->execute([...$committeeIds, $agendaId, $documentId]);
        $validCIds = array_column($cChk->fetchAll(), 'id');
        if (count($validCIds) !== count($committeeIds)) {
            flash_set('error', 'One or more selected committees are invalid.');
            redirect($reportFormUrl);
        }

        // ── Derive report type ────────────────────────────────────────────────
        $reportType = count($validCIds) > 1
            ? 'JOINT_COMMITTEE_REPORT'
            : 'COMMITTEE_REPORT';

        // ── Stage files BEFORE transaction ────────────────────────────────────
        if ($hasFiles) {
            try {
                $stagedFiles = $this->docService->stageFileUploads($uploadedFiles, $documentId);
            } catch (Throwable $e) {
                flash_set('error', 'File upload failed: ' . $e->getMessage());
                redirect($reportFormUrl);
            }
        }

        // ── Look up "Committee Report Created" status ─────────────────────────
        $reportStatus = $this->requireDocumentStatus('Committee Report Created');

        // ── Transaction ───────────────────────────────────────────────────────
        $pendingFileLogs = [];
        $reportId        = null;

        try {
            $this->pdo->beginTransaction();

            // 1. Username
            $uStmt = $this->pdo->prepare("SELECT username FROM user_accounts WHERE id = ? LIMIT 1");
            $uStmt->execute([$userId]);
            $username = (string) ($uStmt->fetchColumn() ?: '');

            // 2. Insert committee_reports
            $this->pdo->prepare("
                INSERT INTO committee_reports
                    (report_type, report_number, summary_of_findings,
                     agenda_id, hearing_id, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ")->execute([
                $reportType,
                $reportNumber,
                $summaryOfFindings,
                $agendaId ?: null,
                $hearingId,
                $userId,
            ]);
            $reportId = (int) $this->pdo->lastInsertId();

            // 3. Link document
            $this->pdo->prepare("
                INSERT IGNORE INTO committee_report_documents (committee_report_id, document_id)
                VALUES (?, ?)
            ")->execute([$reportId, $documentId]);

            // 4. Link committees
            $insRc = $this->pdo->prepare("
                INSERT IGNORE INTO committee_report_committees (committee_report_id, committee_id)
                VALUES (?, ?)
            ");
            foreach ($validCIds as $cId) {
                $insRc->execute([$reportId, $cId]);
            }

            // 5. Attachments
            if (!empty($stagedFiles)) {
                $pendingFileLogs = $this->docService->insertStagedAttachments(
                    $stagedFiles,
                    $documentId,
                    $userId,
                    'COMMITTEE',
                    'COMMITTEE_REPORT'
                );
            }

            // 6. Update document status → "Committee Report Created"
            $this->pdo->prepare(
                "UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?"
            )->execute([$reportStatus['id'], $userId, $documentId]);

            // 7. Workflow event records the document's actual prior status.
            $this->pdo->prepare("
                INSERT INTO document_events
                    (document_id, event_type, phase, performed_by,
                     from_status_id, to_status_id, remarks, metadata)
                VALUES (?, 'COMMITTEE_REPORT_CREATED', 'COMMITTEE', ?, ?, ?, ?, ?)
            ")->execute([
                $documentId,
                $userId,
                $hearing['current_status_id'],
                $reportStatus['id'],
                "Committee Report #{$reportNumber} created.",
                json_encode([
                    'report_id'             => $reportId,
                    'report_type'           => $reportType,
                    'report_number'         => $reportNumber,
                    'hearing_id'            => $hearingId,
                    'agenda_id'             => $agendaId,
                    'committee_ids'         => $validCIds,
                    'created_by'            => $userId,
                    'created_by_username'   => $username,
                    'ip_address'            => client_ip(),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);

            // 8. Route record
            $committeeRoleId = $this->requireCommitteeRoleId();
            $this->pdo->prepare("
                INSERT INTO document_routes
                    (document_id, from_phase, to_phase, routed_by, routed_to_role_id, remarks)
                VALUES (?, 'COMMITTEE', 'COMMITTEE', ?, ?, ?)
            ")->execute([
                $documentId,
                $userId,
                $committeeRoleId,
                "Committee Report #{$reportNumber} created ({$reportType}).",
            ]);

            $this->pdo->commit();

            if (!empty($pendingFileLogs)) {
                $this->docService->flushFileUploadLogs($pendingFileLogs);
            }

            $auditData = [
                'action'        => 'committee_report_created',
                'report_id'     => $reportId,
                'report_type'   => $reportType,
                'report_number' => $reportNumber,
                'document_id'   => $documentId,
                'hearing_id'    => $hearingId,
                'agenda_id'     => $agendaId,
                'committee_ids' => $validCIds,
                'created_by'    => $userId,
            ];
            audit_log('CREATE', 'CommitteeReport', (string) $reportId, null, $auditData,
                "Committee Report #{$reportNumber} ({$reportType}) created for document ID {$documentId} by {$username}");
            system_log('INFO', 'Committee report created', $auditData);

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            foreach ($stagedFiles as $s) {
                if (file_exists($s['abs_path'])) {
                    @unlink($s['abs_path']);
                }
            }
            system_log('ERROR', 'CommitteeHearingController::reportStore exception', [
                'error'       => $e->getMessage(),
                'document_id' => $documentId,
                'hearing_id'  => $hearingId,
            ]);
            flash_set('error', 'A database error occurred while saving the Committee Report. Please try again.');
            redirect($reportFormUrl);
        }

        old_clear();
        flash_set('success', "Committee Report #{$reportNumber} created successfully.");
        redirect('committee/reports');
    }

    // =========================================================================
    // 6. Report Detail — view a saved committee report
    // =========================================================================

    public function reportDetail(): void
    {
        $userId   = auth_id();
        $reportId = (int) ($_GET['id'] ?? 0);

        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }
        if ($reportId <= 0) {
            flash_set('error', 'Invalid report ID.');
            redirect('committee/hearing');
        }

        // Load report
        $rptStmt = $this->pdo->prepare("
            SELECT cr.*,
                   ua.username AS created_by_username,
                   CONCAT(COALESCE(ui.first_name,''), ' ', COALESCE(ui.last_name,''))
                               AS created_by_name
            FROM committee_reports cr
            LEFT JOIN user_accounts ua ON ua.id = cr.created_by
            LEFT JOIN user_info     ui ON ui.user_account_id = ua.id
            WHERE cr.id = ?
            LIMIT 1
        ");
        $rptStmt->execute([$reportId]);
        $report = $rptStmt->fetch();

        if (!$report) {
            flash_set('error', 'Committee Report not found.');
            redirect('committee/hearing');
        }

        // Documents linked to this report
        $docsStmt = $this->pdo->prepare("
            SELECT d.id, d.tracking_number, d.subject_matter,
                   dt.name AS document_type_name, dt.badge_color AS document_type_badge_color,
                   ds.name AS status, ds.badge_color AS status_badge_color
            FROM committee_report_documents crd
            INNER JOIN documents          d  ON  d.id = crd.document_id
            LEFT  JOIN document_types    dt  ON dt.id = d.document_type_id
            LEFT  JOIN document_statuses ds  ON ds.id = d.current_status_id
            WHERE crd.committee_report_id = ?
            ORDER BY d.tracking_number ASC
        ");
        $docsStmt->execute([$reportId]);
        $reportDocuments = $docsStmt->fetchAll();

        // Committees linked to this report
        $commStmt = $this->pdo->prepare("
            SELECT c.id, c.name
            FROM committee_report_committees crc
            INNER JOIN committees c ON c.id = crc.committee_id
            WHERE crc.committee_report_id = ?
            ORDER BY c.name ASC
        ");
        $commStmt->execute([$reportId]);
        $reportCommittees = $commStmt->fetchAll();

        // Attachments (COMMITTEE_REPORT type)
        $attachments = [];
        if (!empty($reportDocuments)) {
            $primaryDocId = (int) $reportDocuments[0]['id'];
            $attStmt = $this->pdo->prepare("
                SELECT da.*, ua.username AS uploaded_by_username
                FROM document_attachments da
                LEFT JOIN user_accounts ua ON ua.id = da.uploaded_by
                WHERE da.document_id = ?
                  AND da.attachment_type = 'COMMITTEE_REPORT'
                ORDER BY da.created_at ASC
            ");
            $attStmt->execute([$primaryDocId]);
            $attachments = $attStmt->fetchAll();
        }

        // Agenda and hearing
        $agenda  = null;
        $hearing = null;

        if (!empty($report['agenda_id'])) {
            $agStmt = $this->pdo->prepare("
                SELECT ag.*, GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ') AS committee_names
                FROM agendas ag
                LEFT JOIN agenda_committees ac ON ac.agenda_id = ag.id
                LEFT JOIN committees         c ON c.id = ac.committee_id
                WHERE ag.id = ?
                GROUP BY ag.id
                LIMIT 1
            ");
            $agStmt->execute([$report['agenda_id']]);
            $agenda = $agStmt->fetch();
        }

        if (!empty($report['hearing_id'])) {
            $hStmt = $this->pdo->prepare("
                SELECT ch.*, ua.username AS performed_by_username,
                       CONCAT(COALESCE(ui.first_name,''),' ',COALESCE(ui.last_name,'')) AS performed_by_name
                FROM committee_hearings ch
                LEFT JOIN user_accounts ua ON ua.id = ch.performed_by
                LEFT JOIN user_info     ui ON ui.user_account_id = ua.id
                WHERE ch.id = ?
                LIMIT 1
            ");
            $hStmt->execute([$report['hearing_id']]);
            $hearing = $hStmt->fetch();
        }

        $pageTitle = 'Committee Report #' . htmlspecialchars($report['report_number'] ?? $reportId);
        require __DIR__ . '/../../../resources/views/committee/hearing/report-show.php';
    }

    // =========================================================================
    // Private — tab queries
    // =========================================================================

    /**
     * Build the WHERE + params for a full-text search across tracking_number
     * and subject_matter.
     *
     * @return array{0: string, 1: array}
     */
    private function buildSearchClause(string $search, int $documentTypeId): array
    {
        $conditions = [];
        $params = [];

        if ($search !== '') {
            $conditions[] = '(d.tracking_number LIKE ? OR d.subject_matter LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        if ($documentTypeId > 0) {
            $conditions[] = 'd.document_type_id = ?';
            $params[] = $documentTypeId;
        }

        return $conditions === []
            ? ['', []]
            : [' AND ' . implode(' AND ', $conditions), $params];
    }

    /**
     * Fetch per-tab counts for the counter badges.
     * Each count is an integer; missing status IDs produce 0.
     *
     * @return array{all:int, scheduled:int, approved:int, deferred:int, remanded:int, withdrawn:int, reset:int}
     */
    private function countTabs(
        int $onGoingId,
        int $hearingCompletedId,
        int $committeeReportCreatedId,
        int $deferredId,
        int $remandedId,
        int $withdrawnId
    ): array {
        // Prefer a finalized Cases outcome over an agenda row for the same document.
        $allStmt = $this->pdo->query("
            SELECT COUNT(*) FROM (
                SELECT d.id
                FROM documents d
                INNER JOIN agendas ag ON ag.document_id = d.id
                WHERE NOT EXISTS (
                    SELECT 1 FROM committee_cases cc
                    WHERE cc.document_id = d.id AND cc.final_outcome IS NOT NULL
                )
                GROUP BY d.id

                UNION

                SELECT cc.document_id
                FROM committee_cases cc
                WHERE cc.final_outcome IS NOT NULL

                UNION

                SELECT d.id
                FROM documents d
                INNER JOIN committee_hearings ch
                    ON ch.document_id = d.id
                   AND ch.id = (
                       SELECT MAX(ch2.id)
                       FROM committee_hearings ch2
                       WHERE ch2.document_id = d.id
                   )
                   AND ch.agenda_id IS NULL
                   AND ch.outcome = 'APPROVED'
                WHERE NOT EXISTS (
                      SELECT 1 FROM committee_cases cc
                      WHERE cc.document_id = d.id AND cc.final_outcome IS NOT NULL
                  )
            ) hearing_documents
        ");
        $all = (int) $allStmt->fetchColumn();

        // "scheduled" = On Going with a latest agenda that has no hearing yet
        $schStmt = $this->pdo->prepare(
            "SELECT COUNT(DISTINCT d.id) FROM documents d
              INNER JOIN agendas ag ON ag.document_id = d.id
                AND ag.id = (SELECT MAX(ag2.id) FROM agendas ag2 WHERE ag2.document_id = d.id)
              LEFT JOIN committee_hearings ch ON ch.agenda_id = ag.id
             WHERE d.current_status_id = ? AND ch.id IS NULL"
        );
        $schStmt->execute([$onGoingId]);
        $scheduled = (int) $schStmt->fetchColumn();

        // Outcome counts represent the latest scheduled agenda, not old cycles.
        $appStmt = $this->countLatestAgendaOutcome('APPROVED');
        $approved = (int) $appStmt->fetchColumn()
            + $this->countFinalCaseDocuments('APPROVED')
            + $this->countNoAgendaApprovedHearings();

        // "deferred" = outcome DEFERRED
        $defStmt = $this->countLatestAgendaOutcome('DEFERRED');
        $deferred = (int) $defStmt->fetchColumn() + $this->countFinalCaseDocuments('DEFERRED');

        // "remanded" = outcome REMANDED
        $remStmt = $this->countLatestAgendaOutcome('REMANDED');
        $remanded = (int) $remStmt->fetchColumn();

        // "withdrawn" = outcome WITHDRAWN
        $witStmt = $this->countLatestAgendaOutcome('WITHDRAWN');
        $withdrawn = (int) $witStmt->fetchColumn() + $this->countFinalCaseDocuments('WITHDRAWN');

        $noted = $this->countFinalCaseDocuments('NOTED');

        $resetStmt = $this->countLatestAgendaOutcome('RESET', true);
        $reset = (int) $resetStmt->fetchColumn();

        return compact('all', 'scheduled', 'approved', 'deferred', 'remanded', 'withdrawn', 'noted', 'reset');
    }

    private function countFinalCaseDocuments(?string $outcome = null): int
    {
        $outcomeFilter = $outcome === null ? '' : 'AND cc.final_outcome = ?';
        $stmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT cc.document_id)
            FROM committee_cases cc
            WHERE cc.final_outcome IS NOT NULL
              {$outcomeFilter}
        ");
        $stmt->execute($outcome === null ? [] : [$outcome]);
        return (int) $stmt->fetchColumn();
    }

    private function countNoAgendaApprovedHearings(): int
    {
        $stmt = $this->pdo->query("
            SELECT COUNT(DISTINCT d.id)
            FROM documents d
            INNER JOIN committee_hearings ch
                ON ch.document_id = d.id
               AND ch.id = (SELECT MAX(ch2.id) FROM committee_hearings ch2 WHERE ch2.document_id = d.id)
               AND ch.agenda_id IS NULL
               AND ch.outcome = 'APPROVED'
            WHERE NOT EXISTS (
                  SELECT 1 FROM committee_cases cc
                  WHERE cc.document_id = d.id AND cc.final_outcome IS NOT NULL
              )
        ");
        return (int) $stmt->fetchColumn();
    }

    private function countLatestAgendaOutcome(string $outcome, bool $requireReadyStatus = false): PDOStatement
    {
        $readyStatusFilter = $requireReadyStatus
            ? "AND ds.name = 'Ready for Agenda'"
            : '';
        $noAgendaExclusion = $outcome === 'APPROVED' ? "
            AND NOT EXISTS (
                SELECT 1
                FROM committee_hearings approved_without_agenda
                WHERE approved_without_agenda.document_id = d.id
                  AND approved_without_agenda.id = (
                      SELECT MAX(ch2.id)
                      FROM committee_hearings ch2
                      WHERE ch2.document_id = d.id
                  )
                  AND approved_without_agenda.agenda_id IS NULL
                  AND approved_without_agenda.outcome = 'APPROVED'
            )
        " : '';
        $stmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT d.id)
            FROM documents d
            INNER JOIN agendas ag
                ON ag.document_id = d.id
                AND ag.id = (SELECT MAX(ag2.id) FROM agendas ag2 WHERE ag2.document_id = d.id)
            INNER JOIN committee_hearings ch
                ON ch.document_id = d.id
                AND ch.agenda_id = ag.id
                AND ch.id = (SELECT MAX(ch2.id) FROM committee_hearings ch2 WHERE ch2.agenda_id = ag.id)
                AND ch.outcome = ?
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            WHERE 1=1 {$readyStatusFilter} {$noAgendaExclusion}
              AND NOT EXISTS (
                  SELECT 1 FROM committee_cases cc
                  WHERE cc.document_id = d.id AND cc.final_outcome IS NOT NULL
              )
        ");
        $stmt->execute([$outcome]);
        return $stmt;
    }

    /**
     * Execute the appropriate query for the selected tab.
     *
     * @return array{0: array, 1: int}  [$rows, $total]
     */
    private function queryTab(
        string $tab,
        int $onGoingId,
        int $hearingCompletedId,
        int $committeeReportCreatedId,
        int $deferredId,
        int $remandedId,
        int $withdrawnId,
        string $searchWhere,
        array  $searchParams,
        int    $perPage,
        int    $offset
    ): array {
        return match ($tab) {
            'scheduled' => $this->queryScheduledTab(
                $onGoingId, $searchWhere, $searchParams, $perPage, $offset
            ),
            'approved'  => $this->queryOutcomeTab(
                'APPROVED', $searchWhere, $searchParams, $perPage, $offset
            ),
            'deferred'  => $this->queryOutcomeTab(
                'DEFERRED', $searchWhere, $searchParams, $perPage, $offset
            ),
            'remanded'  => $this->queryOutcomeTab(
                'REMANDED', $searchWhere, $searchParams, $perPage, $offset
            ),
            'withdrawn' => $this->queryOutcomeTab(
                'WITHDRAWN', $searchWhere, $searchParams, $perPage, $offset
            ),
            'noted' => $this->queryOutcomeTab(
                'NOTED', $searchWhere, $searchParams, $perPage, $offset
            ),
            'reset' => $this->queryOutcomeTab(
                'RESET', $searchWhere, $searchParams, $perPage, $offset, true
            ),
            default     => $this->queryAllTab(
                $searchWhere, $searchParams, $perPage, $offset
            ),
        };
    }

    /**
     * "All" tab: agenda hearings, agenda-free approved hearings, and finalized case outcomes.
     * A finalized Cases record takes precedence when a document also has an agenda.
     */
    private function queryAllTab(
        string $searchWhere, array $searchParams, int $perPage, int $offset
    ): array {
        $countStmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM (
                SELECT d.id
                FROM documents d
                INNER JOIN agendas ag ON ag.document_id = d.id
                WHERE 1=1
                  AND NOT EXISTS (
                      SELECT 1 FROM committee_cases cc
                      WHERE cc.document_id = d.id AND cc.final_outcome IS NOT NULL
                  )
                  {$searchWhere}
                GROUP BY d.id

                UNION

                SELECT d.id
                FROM documents d
                INNER JOIN committee_cases cc ON cc.document_id = d.id
                WHERE cc.final_outcome IS NOT NULL
                  {$searchWhere}
                GROUP BY d.id

                UNION

                SELECT d.id
                FROM documents d
                INNER JOIN committee_hearings ch
                    ON ch.document_id = d.id
                   AND ch.id = (
                       SELECT MAX(ch2.id)
                       FROM committee_hearings ch2
                       WHERE ch2.document_id = d.id
                   )
                   AND ch.agenda_id IS NULL
                   AND ch.outcome = 'APPROVED'
                WHERE 1=1
                  {$searchWhere}
                  AND NOT EXISTS (
                      SELECT 1 FROM committee_cases cc
                      WHERE cc.document_id = d.id AND cc.final_outcome IS NOT NULL
                  )
            ) hearing_documents
        ");
        $countStmt->execute([...$searchParams, ...$searchParams, ...$searchParams]);
        $total = (int) $countStmt->fetchColumn();

        $listStmt = $this->pdo->prepare("
            SELECT * FROM (
                SELECT
                    d.id                            AS document_id,
                    d.tracking_number,
                    d.subject_matter,
                    dt.name                         AS document_type_name,
                    dt.badge_color                  AS document_type_badge_color,
                    ds.name                         AS status,
                    ds.badge_color                  AS status_badge_color,
                    ag.id                           AS agenda_id,
                    ag.agenda_date,
                    ag.agenda_time,
                    ag.venue,
                    GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ')
                                                    AS committee_names,
                    ch.id                           AS hearing_id,
                    ch.outcome                      AS hearing_outcome,
                    ch.performed_at                 AS outcome_date,
                    ua_ch.username                  AS outcome_by,
                    cr.id                           AS report_id,
                    cr.report_number,
                    cr.report_type,
                    NULL                            AS case_id,
                    NULL                            AS case_owner_id,
                    0                               AS is_case_outcome
                FROM documents d
                INNER JOIN agendas ag
                    ON ag.document_id = d.id
                    AND ag.id = (SELECT MAX(a2.id) FROM agendas a2 WHERE a2.document_id = d.id)
                LEFT  JOIN agenda_committees ac   ON ac.agenda_id   = ag.id
                LEFT  JOIN committees         c   ON  c.id          = ac.committee_id
                LEFT  JOIN document_types    dt   ON dt.id          = d.document_type_id
                LEFT  JOIN document_statuses ds   ON ds.id          = d.current_status_id
                LEFT  JOIN committee_hearings ch  ON ch.document_id = d.id
                    AND ch.agenda_id = ag.id
                    AND ch.id = (SELECT MAX(ch2.id) FROM committee_hearings ch2 WHERE ch2.agenda_id = ag.id)
                LEFT  JOIN user_accounts ua_ch    ON ua_ch.id       = ch.performed_by
                LEFT  JOIN committee_report_documents crd ON crd.document_id = d.id
                LEFT  JOIN committee_reports cr ON cr.id = crd.committee_report_id
                WHERE 1=1
                  AND NOT EXISTS (
                      SELECT 1 FROM committee_cases cc
                      WHERE cc.document_id = d.id AND cc.final_outcome IS NOT NULL
                  )
                  AND NOT EXISTS (
                      SELECT 1
                      FROM committee_hearings auto_approved
                      WHERE auto_approved.document_id = d.id
                        AND auto_approved.id = (
                            SELECT MAX(ch2.id)
                            FROM committee_hearings ch2
                            WHERE ch2.document_id = d.id
                        )
                        AND auto_approved.agenda_id IS NULL
                        AND auto_approved.outcome = 'APPROVED'
                  )
                  {$searchWhere}
                GROUP BY
                    d.id, d.tracking_number, d.subject_matter,
                    dt.name, dt.badge_color, ds.name, ds.badge_color,
                    ag.id, ag.agenda_date, ag.agenda_time, ag.venue,
                    ch.id, ch.outcome, ch.performed_at, ua_ch.username,
                    cr.id, cr.report_number, cr.report_type

                UNION ALL

                SELECT
                    d.id                            AS document_id,
                    d.tracking_number,
                    d.subject_matter,
                    dt.name                         AS document_type_name,
                    dt.badge_color                  AS document_type_badge_color,
                    ds.name                         AS status,
                    ds.badge_color                  AS status_badge_color,
                    NULL                            AS agenda_id,
                    NULL                            AS agenda_date,
                    NULL                            AS agenda_time,
                    NULL                            AS venue,
                    CONVERT('' USING utf8mb4) COLLATE utf8mb4_0900_ai_ci
                                                    AS committee_names,
                    NULL                            AS hearing_id,
                    cc.final_outcome COLLATE utf8mb4_0900_ai_ci
                                                    AS hearing_outcome,
                    cc.finalized_at                 AS outcome_date,
                    ua_cc.username                  AS outcome_by,
                    cr.id                           AS report_id,
                    cr.report_number,
                    cr.report_type,
                    cc.id                           AS case_id,
                    cc.assigned_by                  AS case_owner_id,
                    1                               AS is_case_outcome
                FROM documents d
                INNER JOIN committee_cases cc ON cc.document_id = d.id
                LEFT JOIN document_types dt ON dt.id = d.document_type_id
                LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
                LEFT JOIN user_accounts ua_cc ON ua_cc.id = cc.finalized_by
                LEFT JOIN committee_report_documents crd ON crd.document_id = d.id
                LEFT JOIN committee_reports cr ON cr.id = crd.committee_report_id
                WHERE cc.final_outcome IS NOT NULL
                  {$searchWhere}

                UNION ALL

                SELECT
                    d.id                            AS document_id,
                    d.tracking_number,
                    d.subject_matter,
                    dt.name                         AS document_type_name,
                    dt.badge_color                  AS document_type_badge_color,
                    ds.name                         AS status,
                    ds.badge_color                  AS status_badge_color,
                    NULL                            AS agenda_id,
                    NULL                            AS agenda_date,
                    NULL                            AS agenda_time,
                    NULL                            AS venue,
                    GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ')
                                                    AS committee_names,
                    ch.id                           AS hearing_id,
                    ch.outcome                      AS hearing_outcome,
                    ch.performed_at                 AS outcome_date,
                    ua_ch.username                  AS outcome_by,
                    cr.id                           AS report_id,
                    cr.report_number,
                    cr.report_type,
                    NULL                            AS case_id,
                    NULL                            AS case_owner_id,
                    0                               AS is_case_outcome
                FROM documents d
                INNER JOIN document_types dt ON dt.id = d.document_type_id
                INNER JOIN committee_hearings ch
                    ON ch.document_id = d.id
                   AND ch.id = (
                       SELECT MAX(ch2.id)
                       FROM committee_hearings ch2
                       WHERE ch2.document_id = d.id
                   )
                   AND ch.agenda_id IS NULL
                   AND ch.outcome = 'APPROVED'
                LEFT JOIN document_committees dc ON dc.document_id = d.id
                LEFT JOIN committees c ON c.id = dc.committee_id
                LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
                LEFT JOIN user_accounts ua_ch ON ua_ch.id = ch.performed_by
                LEFT JOIN committee_report_documents crd ON crd.document_id = d.id
                LEFT JOIN committee_reports cr ON cr.id = crd.committee_report_id
                WHERE 1=1
                  {$searchWhere}
                  AND NOT EXISTS (
                      SELECT 1 FROM committee_cases cc
                      WHERE cc.document_id = d.id AND cc.final_outcome IS NOT NULL
                  )
                GROUP BY
                    d.id, d.tracking_number, d.subject_matter,
                    dt.name, dt.badge_color, ds.name, ds.badge_color,
                    ch.id, ch.outcome, ch.performed_at, ua_ch.username,
                    cr.id, cr.report_number, cr.report_type
            ) hearing_rows
            ORDER BY
                CASE WHEN report_id IS NULL THEN 0 ELSE 1 END,
                CASE WHEN hearing_outcome IS NULL THEN 0 ELSE 1 END,
                COALESCE(outcome_date, agenda_date) DESC,
                document_id DESC
            LIMIT ? OFFSET ?
        ");
        $listParams = [
            ...$searchParams,
            ...$searchParams,
            ...$searchParams,
            $perPage,
            $offset,
        ];
        foreach ($listParams as $index => $param) {
            $listStmt->bindValue(
                $index + 1,
                $param,
                is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
        $listStmt->execute();
        return [$listStmt->fetchAll(), $total];
    }

    /**
     * "Scheduled" tab: documents On Going with an agenda but no hearing outcome yet.
     */
    private function queryScheduledTab(
        int $onGoingId, string $searchWhere, array $searchParams, int $perPage, int $offset
    ): array {
        $countStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT d.id)
            FROM documents d
            INNER JOIN agendas ag ON ag.document_id = d.id
                AND ag.id = (SELECT MAX(a2.id) FROM agendas a2 WHERE a2.document_id = d.id)
            LEFT JOIN committee_hearings ch ON ch.agenda_id = ag.id
            WHERE d.current_status_id = ? AND ch.id IS NULL
            {$searchWhere}
        ");
        $countStmt->execute([$onGoingId, ...$searchParams]);
        $total = (int) $countStmt->fetchColumn();

        $listStmt = $this->pdo->prepare("
            SELECT
                d.id                            AS document_id,
                d.tracking_number,
                d.subject_matter,
                dt.name                         AS document_type_name,
                dt.badge_color                  AS document_type_badge_color,
                ds.name                         AS status,
                ds.badge_color                  AS status_badge_color,
                ag.id                           AS agenda_id,
                ag.agenda_date,
                ag.agenda_time,
                ag.venue,
                GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ')
                                                AS committee_names,
                NULL                            AS hearing_outcome,
                NULL                            AS outcome_date,
                NULL                            AS outcome_by,
                cr.id                           AS report_id,
                cr.report_number,
                cr.report_type
            FROM documents d
            INNER JOIN agendas ag
                ON ag.document_id = d.id
                AND ag.id = (SELECT MAX(a2.id) FROM agendas a2 WHERE a2.document_id = d.id)
            LEFT  JOIN agenda_committees ac ON ac.agenda_id = ag.id
            LEFT  JOIN committees         c ON  c.id        = ac.committee_id
            LEFT  JOIN document_types    dt ON dt.id        = d.document_type_id
            LEFT  JOIN document_statuses ds ON ds.id        = d.current_status_id
            LEFT  JOIN committee_hearings ch ON ch.agenda_id = ag.id
            LEFT  JOIN committee_report_documents crd ON crd.document_id = d.id
            LEFT  JOIN committee_reports cr ON cr.id = crd.committee_report_id
            WHERE d.current_status_id = ? AND ch.id IS NULL
            {$searchWhere}
            GROUP BY
                d.id, d.tracking_number, d.subject_matter,
                dt.name, dt.badge_color, ds.name, ds.badge_color,
                ag.id, ag.agenda_date, ag.agenda_time, ag.venue,
                cr.id, cr.report_number, cr.report_type
            ORDER BY
                CASE WHEN cr.id IS NULL THEN 0 ELSE 1 END,
                ag.agenda_date ASC,
                ag.agenda_time ASC,
                d.id ASC
            LIMIT ? OFFSET ?
        ");
        $listStmt->execute([$onGoingId, ...$searchParams, $perPage, $offset]);
        return [$listStmt->fetchAll(), $total];
    }

    /**
     * Outcome tabs combine the latest agenda hearing outcome with finalized
     * Cases records, preferring the Cases record if both workflows exist.
     */
    private function queryOutcomeTab(
        string $outcome,
        string $searchWhere,
        array $searchParams,
        int $perPage,
        int $offset,
        bool $requireReadyStatus = false
    ): array {
        $readyStatusFilter = $requireReadyStatus
            ? "AND ds.name = 'Ready for Agenda'"
            : '';
        $noAgendaExclusion = $outcome === 'APPROVED' ? "
            AND NOT EXISTS (
                SELECT 1
                FROM committee_hearings approved_without_agenda
                WHERE approved_without_agenda.document_id = d.id
                  AND approved_without_agenda.id = (
                      SELECT MAX(ch2.id)
                      FROM committee_hearings ch2
                      WHERE ch2.document_id = d.id
                  )
                  AND approved_without_agenda.agenda_id IS NULL
                  AND approved_without_agenda.outcome = 'APPROVED'
            )
        " : '';
        $countStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT d.id)
            FROM documents d
            INNER JOIN agendas ag
                ON ag.document_id = d.id
                AND ag.id = (SELECT MAX(ag2.id) FROM agendas ag2 WHERE ag2.document_id = d.id)
            INNER JOIN committee_hearings ch
                ON ch.document_id = d.id
                AND ch.agenda_id = ag.id
                AND ch.outcome    = ?
                AND ch.id = (SELECT MAX(ch2.id) FROM committee_hearings ch2 WHERE ch2.agenda_id = ag.id)
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            WHERE 1=1 {$readyStatusFilter} {$searchWhere} {$noAgendaExclusion}
              AND NOT EXISTS (
                  SELECT 1 FROM committee_cases cc
                  WHERE cc.document_id = d.id AND cc.final_outcome IS NOT NULL
              )
        ");
        $countStmt->execute([$outcome, ...$searchParams]);
        $total = (int) $countStmt->fetchColumn();

        if ($outcome === 'APPROVED') {
            $noAgendaCountStmt = $this->pdo->prepare("
                SELECT COUNT(DISTINCT d.id)
                FROM documents d
                INNER JOIN committee_hearings ch
                    ON ch.document_id = d.id
                   AND ch.id = (SELECT MAX(ch2.id) FROM committee_hearings ch2 WHERE ch2.document_id = d.id)
                   AND ch.agenda_id IS NULL
                   AND ch.outcome = 'APPROVED'
                WHERE 1=1
                  {$searchWhere}
                  AND NOT EXISTS (
                      SELECT 1 FROM committee_cases cc
                      WHERE cc.document_id = d.id AND cc.final_outcome IS NOT NULL
                  )
            ");
            $noAgendaCountStmt->execute($searchParams);
            $total += (int) $noAgendaCountStmt->fetchColumn();
        }

        if (!$requireReadyStatus) {
            $caseCountStmt = $this->pdo->prepare("
                SELECT COUNT(DISTINCT cc.document_id)
                FROM committee_cases cc
                INNER JOIN documents d ON d.id = cc.document_id
                WHERE cc.final_outcome = ?
                  {$searchWhere}
            ");
            $caseCountStmt->execute([$outcome, ...$searchParams]);
            $total += (int) $caseCountStmt->fetchColumn();
        }

        $caseOutcomeQuery = $requireReadyStatus ? '' : "
            UNION ALL

            SELECT
                d.id                            AS document_id,
                d.tracking_number,
                d.subject_matter,
                dt.name                         AS document_type_name,
                dt.badge_color                  AS document_type_badge_color,
                ds.name                         AS status,
                ds.badge_color                  AS status_badge_color,
                NULL                            AS agenda_id,
                NULL                            AS agenda_date,
                NULL                            AS agenda_time,
                NULL                            AS venue,
                CONVERT('' USING utf8mb4) COLLATE utf8mb4_0900_ai_ci
                                                AS committee_names,
                NULL                            AS hearing_id,
                cc.final_outcome COLLATE utf8mb4_0900_ai_ci
                                                AS hearing_outcome,
                cc.finalized_at                 AS outcome_date,
                ua_cc.username                  AS outcome_by,
                cr.id                           AS report_id,
                cr.report_number,
                cr.report_type,
                cc.id                           AS case_id,
                cc.assigned_by                  AS case_owner_id,
                1                               AS is_case_outcome
            FROM documents d
            INNER JOIN committee_cases cc ON cc.document_id = d.id
            LEFT JOIN document_types dt ON dt.id = d.document_type_id
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            LEFT JOIN user_accounts ua_cc ON ua_cc.id = cc.finalized_by
            LEFT JOIN committee_report_documents crd ON crd.document_id = d.id
            LEFT JOIN committee_reports cr ON cr.id = crd.committee_report_id
            WHERE cc.final_outcome = ?
              {$searchWhere}
        ";

        $noAgendaApprovedOutcomeQuery = $outcome === 'APPROVED' ? "
            UNION ALL

            SELECT
                d.id                            AS document_id,
                d.tracking_number,
                d.subject_matter,
                dt.name                         AS document_type_name,
                dt.badge_color                  AS document_type_badge_color,
                ds.name                         AS status,
                ds.badge_color                  AS status_badge_color,
                NULL                            AS agenda_id,
                NULL                            AS agenda_date,
                NULL                            AS agenda_time,
                NULL                            AS venue,
                GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ')
                                                AS committee_names,
                ch.id                           AS hearing_id,
                ch.outcome                      AS hearing_outcome,
                ch.performed_at                 AS outcome_date,
                ua_ch.username                  AS outcome_by,
                cr.id                           AS report_id,
                cr.report_number,
                cr.report_type,
                NULL                            AS case_id,
                NULL                            AS case_owner_id,
                0                               AS is_case_outcome
            FROM documents d
            INNER JOIN document_types dt ON dt.id = d.document_type_id
            INNER JOIN committee_hearings ch
                ON ch.document_id = d.id
               AND ch.id = (SELECT MAX(ch2.id) FROM committee_hearings ch2 WHERE ch2.document_id = d.id)
               AND ch.agenda_id IS NULL
               AND ch.outcome = 'APPROVED'
            LEFT JOIN document_committees dc ON dc.document_id = d.id
            LEFT JOIN committees c ON c.id = dc.committee_id
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            LEFT JOIN user_accounts ua_ch ON ua_ch.id = ch.performed_by
            LEFT JOIN committee_report_documents crd ON crd.document_id = d.id
            LEFT JOIN committee_reports cr ON cr.id = crd.committee_report_id
            WHERE 1=1
              {$searchWhere}
              AND NOT EXISTS (
                  SELECT 1 FROM committee_cases cc
                  WHERE cc.document_id = d.id AND cc.final_outcome IS NOT NULL
              )
            GROUP BY
                d.id, d.tracking_number, d.subject_matter,
                dt.name, dt.badge_color, ds.name, ds.badge_color,
                ch.id, ch.outcome, ch.performed_at, ua_ch.username,
                cr.id, cr.report_number, cr.report_type
        " : '';

        $listStmt = $this->pdo->prepare("
            SELECT
                d.id                            AS document_id,
                d.tracking_number,
                d.subject_matter,
                dt.name                         AS document_type_name,
                dt.badge_color                  AS document_type_badge_color,
                ds.name                         AS status,
                ds.badge_color                  AS status_badge_color,
                ag.id                           AS agenda_id,
                ag.agenda_date,
                ag.agenda_time,
                ag.venue,
                GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ')
                                                AS committee_names,
                ch.id                           AS hearing_id,
                ch.outcome                      AS hearing_outcome,
                ch.performed_at                 AS outcome_date,
                ua_ch.username                  AS outcome_by,
                cr.id                           AS report_id,
                cr.report_number,
                cr.report_type,
                NULL                            AS case_id,
                NULL                            AS case_owner_id,
                0                               AS is_case_outcome
            FROM documents d
            INNER JOIN agendas ag
                ON ag.document_id = d.id
                AND ag.id = (SELECT MAX(ag2.id) FROM agendas ag2 WHERE ag2.document_id = d.id)
            INNER JOIN committee_hearings ch
                ON ch.document_id = d.id
                AND ch.agenda_id = ag.id
                AND ch.outcome    = ?
                AND ch.id = (SELECT MAX(ch2.id) FROM committee_hearings ch2 WHERE ch2.agenda_id = ag.id)
            LEFT  JOIN agenda_committees ac   ON ac.agenda_id  = ag.id
            LEFT  JOIN committees         c   ON  c.id         = ac.committee_id
            LEFT  JOIN document_types    dt   ON dt.id         = d.document_type_id
            LEFT  JOIN document_statuses ds   ON ds.id         = d.current_status_id
            LEFT  JOIN user_accounts ua_ch    ON ua_ch.id      = ch.performed_by
            LEFT  JOIN committee_report_documents crd ON crd.document_id = d.id
            LEFT  JOIN committee_reports cr ON cr.id = crd.committee_report_id
            WHERE 1=1 {$readyStatusFilter} {$searchWhere} {$noAgendaExclusion}
              AND NOT EXISTS (
                  SELECT 1 FROM committee_cases cc
                  WHERE cc.document_id = d.id AND cc.final_outcome IS NOT NULL
              )
            GROUP BY
                d.id, d.tracking_number, d.subject_matter,
                dt.name, dt.badge_color, ds.name, ds.badge_color,
                ag.id, ag.agenda_date, ag.agenda_time, ag.venue,
                ch.id, ch.outcome, ch.performed_at, ua_ch.username,
                cr.id, cr.report_number, cr.report_type
            {$caseOutcomeQuery}
            {$noAgendaApprovedOutcomeQuery}
            ORDER BY report_id ASC, outcome_date DESC, document_id DESC
            LIMIT ? OFFSET ?
        ");
        $caseOutcomeParams = $requireReadyStatus ? [] : [$outcome, ...$searchParams];
        $noAgendaOutcomeParams = $outcome === 'APPROVED' ? $searchParams : [];
        $listParams = [
            $outcome, ...$searchParams,
            ...$caseOutcomeParams,
            ...$noAgendaOutcomeParams,
            $perPage, $offset,
        ];
        foreach ($listParams as $index => $param) {
            $listStmt->bindValue(
                $index + 1,
                $param,
                is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
        $listStmt->execute();
        return [$listStmt->fetchAll(), $total];
    }

    // =========================================================================
    // 7. reportsJson — JSON list of existing committee reports (for share modal)
    // =========================================================================
    // 7. reportsJson — JSON list of existing committee reports (for share modal)
    //
    // Returns a lightweight list used to populate the "Existing Report" dropdown.
    // Each report row includes:
    //   id, report_number, report_type, committee_names, document_count,
    //   created_at (ISO), returned_to_plenary_at (ISO|null)
    //
    // Every shared report remains available; transmission progress is tracked
    // per document and does not close the parent container.
    // =========================================================================

    public function reportsJson(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        // Fetch all shared reports, newest first, including partially or fully
        // transmitted parents so related documents can remain together.
        $stmt = $this->pdo->query("
            SELECT
                cr.id,
                cr.report_number,
                cr.report_type,
                cr.created_at,
                cr.returned_to_plenary_at,
                GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ') AS committee_names,
                COUNT(DISTINCT crd.document_id)                              AS document_count
            FROM committee_reports cr
            LEFT JOIN committee_report_committees crc ON crc.committee_report_id = cr.id
            LEFT JOIN committees                    c ON c.id = crc.committee_id
            LEFT JOIN committee_report_documents  crd ON crd.committee_report_id = cr.id
            GROUP BY
                cr.id, cr.report_number, cr.report_type,
                cr.created_at, cr.returned_to_plenary_at
            ORDER BY cr.created_at DESC
            LIMIT 200
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Normalise numeric field
        $reports = array_map(function (array $r): array {
            $r['document_count'] = (int) $r['document_count'];
            return $r;
        }, $rows);

        header('Content-Type: application/json');
        echo json_encode(['reports' => $reports], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // =========================================================================
    // 8. shareToReportShow — dedicated GET page for shared-report documents
    //
    // Reads document_ids[] from the query-string (passed by the All Hearings
    // page via a GET form/link).  Loads the document rows, all active committees,
    // and the eligible existing reports, then renders the share-to-report view.
    //
    // On validation failure in shareToReport() the POST handler stores the inputs
    // via old_set() and redirects here so the form is repopulated.
    // =========================================================================

    public function shareToReportShow(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }

        // ── Collect & sanitise document IDs (GET param) ───────────────────────
        $documentIds = array_values(array_unique(array_filter(
            array_map('intval', (array) ($_GET['document_ids'] ?? []))
        )));

        if (empty($documentIds)) {
            flash_set('error', 'No documents selected. Select at least one hearing document or finalized case to share.');
            redirect('committee/hearing?tab=all');
        }

        if (count($documentIds) > 50) {
            flash_set('error', 'You may share at most 50 documents at a time.');
            redirect('committee/hearing?tab=all');
        }

        // ── Load selected hearing documents and finalized case outcomes ───────
        $ph = implode(',', array_fill(0, count($documentIds), '?'));
        $docStmt = $this->pdo->prepare("
            SELECT d.id              AS document_id,
                   d.tracking_number,
                   d.subject_matter,
                   dt.name          AS document_type_name,
                   dt.badge_color   AS document_type_badge_color,
                   ds.name          AS status,
                   ds.badge_color   AS status_badge_color,
                   ch.id            AS hearing_id,
                   CASE
                       WHEN cc.final_outcome IS NOT NULL THEN cc.final_outcome
                       ELSE ch.outcome
                   END              AS hearing_outcome,
                   CASE
                       WHEN cc.final_outcome IS NOT NULL THEN cc.finalized_at
                       ELSE ch.performed_at
                   END              AS outcome_date,
                   cc.id            AS case_id,
                   cc.assigned_by   AS case_owner_id,
                   CASE WHEN cc.final_outcome IS NOT NULL THEN 1 ELSE 0 END AS is_case_outcome
            FROM documents d
            LEFT JOIN agendas ag
                ON ag.document_id = d.id
               AND ag.id = (SELECT MAX(ag2.id) FROM agendas ag2 WHERE ag2.document_id = d.id)
            LEFT JOIN committee_hearings ch
                ON ch.document_id = d.id
               AND ch.id = (SELECT MAX(ch2.id) FROM committee_hearings ch2 WHERE ch2.document_id = d.id)
            LEFT JOIN committee_cases cc
                ON cc.document_id = d.id
               AND cc.id = (SELECT MAX(cc2.id) FROM committee_cases cc2 WHERE cc2.document_id = d.id)
            LEFT JOIN document_types dt ON dt.id = d.document_type_id
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            WHERE d.id IN ({$ph})
              AND (
                    (cc.final_outcome IS NOT NULL AND cc.assigned_by = ?)
                    OR (
                        cc.final_outcome IS NULL
                        AND (
                            (
                                ag.id IS NOT NULL
                                AND ch.outcome IS NOT NULL
                                AND ch.outcome <> 'RESET'
                            )
                            OR (
                                ch.agenda_id IS NULL
                                AND ch.outcome = 'APPROVED'
                            )
                        )
                    )
              )
            ORDER BY d.tracking_number ASC
        ");
        $docStmt->execute([...$documentIds, $userId]);
        $selectedDocuments = $docStmt->fetchAll(PDO::FETCH_ASSOC);

        // Reject the whole request if any selected item is stale, ineligible, or
        // belongs to another case owner.
        if (count($selectedDocuments) !== count($documentIds)) {
            flash_set('error', 'One or more selected items are no longer eligible for a Committee Report. Only hearings with a recorded outcome and finalized cases assigned to you can be shared.');
            redirect('committee/hearing?tab=all');
        }

        // Build a canonical list of validated IDs (only those that passed the query)
        $validatedIds = array_column($selectedDocuments, 'document_id');

        // ── Build per-document committee mapping ──────────────────────────────
        // Hearing documents use agenda_committees; cases and agenda-free
        // hearings use document_committees.
        //
        // We do a single query for all validated document IDs to avoid N+1 queries.
        // The result is keyed by document_id so the view can warn when a document
        // has no committee assigned.
        $documentCommittees = [];   // [ document_id => [ ['id'=>..,'name'=>..], ... ] ]
        foreach ($validatedIds as $vid) {
            $documentCommittees[$vid] = [];
        }

        if (!empty($validatedIds)) {
            $dcPh   = implode(',', array_fill(0, count($validatedIds), '?'));
            $dcStmt = $this->pdo->prepare("
                SELECT
                    d.id             AS document_id,
                    c.id             AS committee_id,
                    c.name           AS committee_name,
                    c.sort_order     AS committee_sort_order
                FROM documents d
                LEFT JOIN agendas ag
                    ON ag.document_id = d.id
                   AND ag.id = (SELECT MAX(ag2.id) FROM agendas ag2 WHERE ag2.document_id = d.id)
                LEFT JOIN committee_cases cc
                    ON cc.document_id = d.id
                   AND cc.id = (SELECT MAX(cc2.id) FROM committee_cases cc2 WHERE cc2.document_id = d.id)
                LEFT JOIN document_types dt ON dt.id = d.document_type_id
                LEFT JOIN committee_hearings ch
                    ON ch.document_id = d.id
                   AND ch.id = (SELECT MAX(ch2.id) FROM committee_hearings ch2 WHERE ch2.document_id = d.id)
                LEFT JOIN agenda_committees ac
                    ON ac.agenda_id = ag.id
                   AND cc.final_outcome IS NULL
                   AND (ch.id IS NULL OR ch.agenda_id IS NOT NULL)
                LEFT JOIN document_committees dc
                    ON dc.document_id = d.id
                   AND (
                       cc.final_outcome IS NOT NULL
                       OR ch.agenda_id IS NULL
                   )
                INNER JOIN committees c
                    ON c.id = COALESCE(ac.committee_id, dc.committee_id)
                   AND c.is_active = 1
                   AND c.is_deleted = 0
                WHERE d.id IN ({$dcPh})
                ORDER BY c.sort_order ASC, c.name ASC
            ");
            $dcStmt->execute($validatedIds);

            foreach ($dcStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $docId = (int) $row['document_id'];
                $documentCommittees[$docId][] = [
                    'id'   => (int) $row['committee_id'],
                    'name' => $row['committee_name'],
                ];
            }
        }

        // ── Load all committees for the report selection UI ──────────────────
        // The selected documents' assignments determine which checkboxes start
        // checked, but users may add any assignable committee to a new report.
        $committeeStmt = $this->pdo->query("
            SELECT id, name
            FROM committees
            WHERE is_active = 1
              AND is_deleted = 0
            ORDER BY sort_order ASC, name ASC
        ");
        $availableCommittees = $committeeStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($availableCommittees as &$committee) {
            $committee['id'] = (int) $committee['id'];
        }
        unset($committee);

        // Default pre-selected IDs = every committee found across all documents
        $defaultCommIds = array_keys(array_reduce(
            $documentCommittees,
            function (array $carry, array $committees): array {
                foreach ($committees as $c) {
                    $carry[$c['id']] = true;
                }
                return $carry;
            },
            []
        ));

        // ── Load existing shared reports regardless of transmission progress ──
        $rptStmt = $this->pdo->query("
            SELECT
                cr.id,
                cr.report_number,
                cr.report_type,
                cr.created_at,
                GROUP_CONCAT(DISTINCT report_committees.committee_id ORDER BY report_committees.committee_id) AS committee_ids,
                GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ') AS committee_names,
                COUNT(DISTINCT crd.document_id)                              AS document_count
            FROM committee_reports cr
            LEFT JOIN (
                SELECT committee_report_id, committee_id
                FROM committee_report_committees
                UNION
                SELECT report.id AS committee_report_id, agenda_committee.committee_id
                FROM committee_reports report
                INNER JOIN agenda_committees agenda_committee
                    ON agenda_committee.agenda_id = report.agenda_id
                UNION
                SELECT report_document.committee_report_id, document_committee.committee_id
                FROM committee_report_documents report_document
                INNER JOIN document_committees document_committee
                    ON document_committee.document_id = report_document.document_id
            ) report_committees ON report_committees.committee_report_id = cr.id
            LEFT JOIN committees c
                ON c.id = report_committees.committee_id
               AND c.is_active = 1
               AND c.is_deleted = 0
            LEFT JOIN committee_report_documents  crd ON crd.committee_report_id = cr.id
            GROUP BY cr.id, cr.report_number, cr.report_type, cr.created_at
            ORDER BY cr.created_at DESC
            LIMIT 200
        ");
        $existingReports = $rptStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($existingReports as &$r) {
            $r['document_count'] = (int) $r['document_count'];
            $r['committee_ids'] = !empty($r['committee_ids'])
                ? array_map('intval', explode(',', $r['committee_ids']))
                : [];
        }
        unset($r);

        // ── Repopulate from old input (after validation failure in shareToReport) ─
        $old           = old_get();
        $oldMode       = $old['share_mode']           ?? 'existing';
        $oldExistingId = (int) ($old['existing_report_id'] ?? 0);
        $oldReportNum  = $old['report_number']         ?? '';
        $oldSummary    = $old['summary_of_findings']   ?? '';

        $selectedExistingCommitteeIds = [];
        foreach ($existingReports as $existingReport) {
            if ((int) $existingReport['id'] === $oldExistingId) {
                $selectedExistingCommitteeIds = $existingReport['committee_ids'];
                break;
            }
        }
        $activeCommitteeIds = array_column($availableCommittees, 'id');
        $selectedExistingCommitteeIds = array_values(array_intersect(
            $selectedExistingCommitteeIds,
            $activeCommitteeIds
        ));

        $reportYear = (int) date('Y');
        $lastUsedReportSequence = $this->lastUsedCommitteeReportSequence($reportYear);
        $lastUsedReportNumber = $lastUsedReportSequence !== ''
            ? $this->buildCommitteeReportNumber($lastUsedReportSequence, $reportYear)
            : '';

        // $oldCommIds: on repopulation use the user's previous selection;
        // on first load fall back to $defaultCommIds (pre-selected from agendas).
        $oldCommIds = isset($old['committee_ids']) && ($old['share_mode'] ?? '') === 'new'
            ? array_map('intval', (array) $old['committee_ids'])
            : $defaultCommIds;
        $oldExistingCommIds = isset($old['committee_ids']) && ($old['share_mode'] ?? '') === 'existing'
            ? array_map('intval', (array) $old['committee_ids'])
            : array_values(array_unique(array_merge(
                $selectedExistingCommitteeIds,
                array_map('intval', $defaultCommIds)
            )));

        $pageTitle = 'Share to Committee Report';
        require __DIR__ . '/../../../resources/views/committee/hearing/share-to-report.php';
    }

    // =========================================================================
    // 9. shareToReport — group hearing documents of any status under one report
    //
    // BUSINESS RULES (enforced server-side regardless of client state):
    //   1. Every submitted document_id must be a hearing document or a
    //      finalized case owned by the current user.
    //   2. Every submitted document_id must have NO existing committee_report_documents row.
    //      If even ONE document is already assigned to any report the ENTIRE request is
    //      rejected — no partial saves, full rollback.
    //   3. The target report (existing or new) must be valid.
    //   4. Duplicate prevention is enforced at both the application layer (pre-check) and
    //      the database layer (UNIQUE KEY on committee_report_documents).
    // =========================================================================

    public function shareToReport(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }

        // ── Raw inputs ────────────────────────────────────────────────────────
        $documentIds       = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['document_ids']      ?? [])))));
        $mode              = trim($_POST['share_mode']           ?? '');   // 'existing' | 'new'
        $existingRptId     = (int) ($_POST['existing_report_id'] ?? 0);
        $reportSequence    = trim((string) ($_POST['report_number'] ?? ''));
        $reportNumber      = $mode === 'new'
            ? $this->buildCommitteeReportNumber($reportSequence, (int) date('Y'))
            : '';
        $summaryOfFindings = trim($_POST['summary_of_findings']  ?? '');
        $committeeInputKey = $mode === 'existing' ? 'existing_committee_ids' : 'committee_ids';
        $committeeIds      = array_values(array_unique(array_filter(
            array_map('intval', (array) ($_POST[$committeeInputKey] ?? []))
        )));
        $uploadedFiles     = $_FILES['attachments'] ?? [];
        $hasFiles          = !empty($uploadedFiles['name'][0]);
        $uploadService     = new DocumentService($this->pdo);

        $redirectBack = 'committee/hearing?tab=all';

        // ── Validate: at least one document ───────────────────────────────────
        if (empty($documentIds)) {
            flash_set('error', 'Please select at least one hearing document or finalized case to share.');
            redirect($redirectBack);
        }

        if (count($documentIds) > 50) {
            flash_set('error', 'You may share at most 50 documents at a time.');
            redirect($redirectBack);
        }

        if (!in_array($mode, ['existing', 'new'], true)) {
            flash_set('error', 'Invalid share mode.');
            redirect($redirectBack);
        }

        // Build a redirect-back-to-share URL that includes the document IDs.
        // Used for validation failures where we want to repopulate the form.
        $sharePageUrl = 'committee/hearing/share-to-report?' . http_build_query(
            ['document_ids' => $documentIds]
        );

        // ── Validate mode-specific fields ─────────────────────────────────────
        $errors = [];

        if ($mode === 'existing') {
            if ($existingRptId <= 0) {
                $errors[] = 'Please select an existing Committee Report.';
            }
            if (empty($committeeIds)) {
                $errors[] = 'Select at least one committee for this report.';
            }
        } else {
            if ($reportSequence === '') {
                $errors[] = 'Report Number is required.';
            } elseif (!preg_match('/^(?=.*[0-9])[A-Za-z0-9]{1,10}$/', $reportSequence)
                || (ctype_digit($reportSequence) && (int) $reportSequence < 1)
            ) {
                $errors[] = 'Use 1 to 10 letters and numbers, include at least one number, and enter a positive value if numeric-only.';
            } else {
                $dupStmt = $this->pdo->prepare(
                    "SELECT id FROM committee_reports WHERE report_number = ? LIMIT 1"
                );
                $dupStmt->execute([$reportNumber]);
                if ($dupStmt->fetch()) {
                    $errors[] = "Report Number \"{$reportNumber}\" already exists. Please use a unique number.";
                }
            }

            if ($summaryOfFindings === '') {
                $errors[] = 'Summary of Findings is required.';
            } elseif (mb_strlen($summaryOfFindings) > 10000) {
                $errors[] = 'Summary of Findings must not exceed 10,000 characters.';
            }

            if (empty($committeeIds)) {
                $errors[] = 'At least one committee must be selected.';
            }
        }

        if ($hasFiles) {
            $errors = array_merge($errors, $uploadService->validateFileUploads($uploadedFiles, false));
        }

        if (!empty($errors)) {
            old_set([
                'share_mode'           => $mode,
                'existing_report_id'   => (string) $existingRptId,
                'report_number'        => $reportNumber,
                'summary_of_findings'  => $summaryOfFindings,
                'committee_ids'        => $committeeIds,
            ]);
            flash_set('errors', $errors);
            flash_set('error', 'Please correct the errors below.');
            redirect($sharePageUrl);
        }

        // ── STEP 1: Verify every item is eligible for a Committee Report ─────
        $ph = implode(',', array_fill(0, count($documentIds), '?'));
        $docCheckStmt = $this->pdo->prepare("
            SELECT d.id              AS document_id,
                   d.tracking_number,
                   d.subject_matter,
                   ch.id             AS hearing_id,
                   ch.outcome,
                   ag.id             AS agenda_id,
                   cc.id             AS case_id,
                   cc.assigned_by    AS case_owner_id,
                   cc.final_outcome  AS case_outcome,
                   CASE WHEN cc.final_outcome IS NOT NULL THEN 1 ELSE 0 END AS is_case_outcome
            FROM documents d
            LEFT JOIN agendas ag
                ON ag.document_id = d.id
               AND ag.id = (SELECT MAX(ag2.id) FROM agendas ag2 WHERE ag2.document_id = d.id)
            LEFT JOIN committee_hearings ch
                ON ch.document_id = d.id
               AND ch.id = (SELECT MAX(ch2.id) FROM committee_hearings ch2 WHERE ch2.document_id = d.id)
            LEFT JOIN committee_cases cc
                ON cc.document_id = d.id
               AND cc.id = (SELECT MAX(cc2.id) FROM committee_cases cc2 WHERE cc2.document_id = d.id)
            WHERE d.id IN ({$ph})
              AND (
                    (cc.final_outcome IS NOT NULL AND cc.assigned_by = ?)
                    OR (
                        cc.final_outcome IS NULL
                        AND (
                            (
                                ag.id IS NOT NULL
                                AND ch.outcome IS NOT NULL
                                AND ch.outcome <> 'RESET'
                            )
                            OR (
                                ch.agenda_id IS NULL
                                AND ch.outcome = 'APPROVED'
                            )
                        )
                    )
              )
        ");
        $docCheckStmt->execute([...$documentIds, $userId]);
        $validDocs = $docCheckStmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($validDocs) !== count($documentIds)) {
            flash_set('error',
                'One or more selected items are no longer eligible. Only hearings with a recorded outcome and finalized cases assigned to you can be added to a Committee Report.'
            );
            redirect($redirectBack);
        }

        $validDocsById = [];
        foreach ($validDocs as $validDoc) {
            $validDocsById[(int) $validDoc['document_id']] = $validDoc;
        }
        $validDocs = array_values(array_filter(array_map(
            static fn(int $documentId): ?array => $validDocsById[$documentId] ?? null,
            $documentIds
        )));

        // ── STEP 2: Reject any document that already has a Committee Report ───
        // This is the stale-data guard: the page may have been loaded before another
        // user assigned one of these documents. We check committee_report_documents
        // directly (not just cr.hearing_id) to catch all assignment paths.
        $alreadyAssignedStmt = $this->pdo->prepare("
            SELECT crd.document_id,
                   cr.report_number
            FROM committee_report_documents crd
            INNER JOIN committee_reports cr ON cr.id = crd.committee_report_id
            WHERE crd.document_id IN ({$ph})
            LIMIT 10
        ");
        $alreadyAssignedStmt->execute($documentIds);
        $alreadyAssigned = $alreadyAssignedStmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($alreadyAssigned)) {
            // Build a readable list for the error message (max 3 shown)
            $offenders = [];
            foreach ($alreadyAssigned as $row) {
                $trackingNumber = '';
                foreach ($validDocs as $vd) {
                    if ((int) $vd['document_id'] === (int) $row['document_id']) {
                        $trackingNumber = $vd['tracking_number'];
                        break;
                    }
                }
                // Fall back to document_id if not found in validDocs
                if ($trackingNumber === '') {
                    $offenders[] = "Document ID {$row['document_id']} (Report #{$row['report_number']})";
                } else {
                    $offenders[] = "{$trackingNumber} (Report #{$row['report_number']})";
                }
            }

            $listed = implode('; ', array_slice($offenders, 0, 3));
            $extra  = count($offenders) > 3 ? ' and ' . (count($offenders) - 3) . ' more' : '';

            flash_set('error',
                'Cannot share: one or more selected documents are already assigned to a Committee Report. ' .
                'No records were saved. Please refresh the page and try again. ' .
                'Affected: ' . $listed . $extra . '.'
            );
            flash_set('errors', $offenders);
            redirect($redirectBack);
        }

        // ── Resolve shared dependencies ───────────────────────────────────────
        $uStmt = $this->pdo->prepare("SELECT username FROM user_accounts WHERE id = ? LIMIT 1");
        $uStmt->execute([$userId]);
        $username = (string) ($uStmt->fetchColumn() ?: '');

        try {
            $committeeRoleId = $this->requireCommitteeRoleId();
        } catch (RuntimeException $e) {
            flash_set('error', 'Committee role not found. Please contact your administrator.');
            redirect($redirectBack);
            return;
        }

        // ── Branch: existing report ───────────────────────────────────────────
        if ($mode === 'existing') {
            $rptStmt = $this->pdo->prepare(
                "SELECT id, report_number, report_type FROM committee_reports WHERE id = ? LIMIT 1"
            );
            $rptStmt->execute([$existingRptId]);
            $existingReport = $rptStmt->fetch();

            if (!$existingReport) {
                flash_set('error', 'The selected Committee Report was not found. Please select a different report.');
                old_set([
                    'share_mode'           => $mode,
                    'existing_report_id'   => (string) $existingRptId,
                    'report_number'        => $reportNumber,
                    'summary_of_findings'  => $summaryOfFindings,
                    'committee_ids'        => $committeeIds,
                ]);
                redirect($sharePageUrl);
            }

            $reportId     = (int) $existingReport['id'];
            $reportNumber = $existingReport['report_number'] ?? ('RPT-' . $reportId);
            $reportType   = count($committeeIds) > 1
                ? 'JOINT_COMMITTEE_REPORT'
                : 'COMMITTEE_REPORT';

            // Additional guard: none of the submitted docs should already be in THIS report either
            $dupInReportStmt = $this->pdo->prepare("
                SELECT crd.document_id
                FROM committee_report_documents crd
                WHERE crd.committee_report_id = ?
                  AND crd.document_id IN ({$ph})
                LIMIT 5
            ");
            $dupInReportStmt->execute([$reportId, ...$documentIds]);
            $dupsInReport = $dupInReportStmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($dupsInReport)) {
                $dupIds = array_column($dupsInReport, 'document_id');
                $dupTracking = array_filter(array_map(function ($vd) use ($dupIds) {
                    return in_array((int) $vd['document_id'], array_map('intval', $dupIds), true)
                        ? $vd['tracking_number']
                        : null;
                }, $validDocs));
                old_set([
                    'share_mode'           => $mode,
                    'existing_report_id'   => (string) $existingRptId,
                    'report_number'        => $reportNumber,
                    'summary_of_findings'  => $summaryOfFindings,
                    'committee_ids'        => $committeeIds,
                ]);
                flash_set('error',
                    'One or more selected documents are already linked to Committee Report #' . $reportNumber . ': ' .
                    implode(', ', $dupTracking) . '. No records were saved.'
                );
                redirect($sharePageUrl);
            }

            // ── Transaction ───────────────────────────────────────────────────
            $sharedDocIds = [];
            $stagedFiles = [];
            $pendingFileLogs = [];

            if ($hasFiles) {
                try {
                    $stagedFiles = $uploadService->stageCommitteeReportFileUploads($uploadedFiles);
                } catch (Throwable $e) {
                    flash_set('error', 'File upload failed: ' . $e->getMessage());
                    redirect($sharePageUrl);
                }
            }

            try {
                $this->pdo->beginTransaction();

                // Re-check inside the transaction (prevents TOCTOU race condition)
                $racecheckStmt = $this->pdo->prepare("
                    SELECT crd.document_id, cr.report_number
                    FROM committee_report_documents crd
                    INNER JOIN committee_reports cr ON cr.id = crd.committee_report_id
                    WHERE crd.document_id IN ({$ph})
                    LIMIT 5
                ");
                $racecheckStmt->execute($documentIds);
                $raceConflicts = $racecheckStmt->fetchAll(PDO::FETCH_ASSOC);

                if (!empty($raceConflicts)) {
                    $this->pdo->rollBack();
                    foreach ($stagedFiles as $stagedFile) {
                        if (file_exists($stagedFile['abs_path'])) {
                            @unlink($stagedFile['abs_path']);
                        }
                    }
                    $conflictDetails = implode('; ', array_map(
                        fn($r) => "Document #{$r['document_id']} → Report #{$r['report_number']}",
                        $raceConflicts
                    ));
                    flash_set('error',
                        'The page data is out of date: one or more documents were assigned to a Committee Report ' .
                        'by another user between your page load and submission. No records were saved. ' .
                        'Please refresh All Hearings and try again. Conflicts: ' . $conflictDetails
                    );
                    redirect($redirectBack);
                }

                $this->pdo->prepare(
                    "DELETE FROM committee_report_committees WHERE committee_report_id = ?"
                )->execute([$reportId]);

                $insertReportCommittee = $this->pdo->prepare("
                    INSERT INTO committee_report_committees (committee_report_id, committee_id)
                    VALUES (?, ?)
                ");
                foreach ($committeeIds as $committeeId) {
                    $insertReportCommittee->execute([$reportId, $committeeId]);
                }

                $this->pdo->prepare(
                    "UPDATE committee_reports SET report_type = ? WHERE id = ?"
                )->execute([$reportType, $reportId]);

                $insDoc = $this->pdo->prepare("
                    INSERT INTO committee_report_documents (committee_report_id, document_id)
                    VALUES (?, ?)
                ");
                $insEvent = $this->pdo->prepare("
                    INSERT INTO document_events
                        (document_id, event_type, phase, performed_by,
                         from_status_id, to_status_id, remarks, metadata)
                    VALUES (?, 'COMMITTEE_REPORT_CREATED', 'COMMITTEE', ?, ?, ?, ?, ?)
                ");
                $insRoute = $this->pdo->prepare("
                    INSERT INTO document_routes
                        (document_id, from_phase, to_phase, routed_by, routed_to_role_id, remarks)
                    VALUES (?, 'COMMITTEE', 'COMMITTEE', ?, ?, ?)
                ");
                $curStatusStmt = $this->pdo->prepare(
                    "SELECT current_status_id FROM documents WHERE id = ?"
                );

                foreach ($validDocs as $vDoc) {
                    $docId = (int) $vDoc['document_id'];

                    // Hard INSERT (no IGNORE) — if DB constraint fires it means a race occurred
                    $insDoc->execute([$reportId, $docId]);

                    $curStatusStmt->execute([$docId]);
                    $currentStatusId = $curStatusStmt->fetchColumn();

                    $insEvent->execute([
                        $docId,
                        $userId,
                        $currentStatusId ?: null,
                        $currentStatusId ?: null,
                        "Added to Committee Report #{$reportNumber}; document status unchanged.",
                        json_encode([
                            'report_id'          => $reportId,
                            'report_type'        => $reportType,
                            'report_number'      => $reportNumber,
                            'document_id'        => $docId,
                            'shared_by'          => $userId,
                            'shared_by_username' => $username,
                            'ip_address'         => client_ip(),
                            'bulk'               => true,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ]);

                    $insRoute->execute([
                        $docId, $userId, $committeeRoleId,
                        "Shared to Committee Report #{$reportNumber} (bulk).",
                    ]);

                    $sharedDocIds[] = $docId;
                }

                if (!empty($stagedFiles)) {
                    $pendingFileLogs = $uploadService->insertStagedCommitteeReportAttachments(
                        $stagedFiles,
                        $reportId,
                        $userId,
                    );
                }

                $this->pdo->commit();

            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                foreach ($stagedFiles as $stagedFile) {
                    if (file_exists($stagedFile['abs_path'])) {
                        @unlink($stagedFile['abs_path']);
                    }
                }
                system_log('ERROR', 'CommitteeHearingController::shareToReport (existing) exception', [
                    'error'     => $e->getMessage(),
                    'report_id' => $reportId,
                ]);
                // Check if this was a duplicate-key violation (SQLSTATE 23000)
                if ($e instanceof \PDOException && str_starts_with($e->getCode(), '23')) {
                    flash_set('error',
                        'One or more documents could not be saved because they are already assigned to a ' .
                        'Committee Report. No records were saved. Please refresh All Hearings and try again.'
                    );
                } else {
                    flash_set('error', 'A database error occurred while sharing documents. Please try again.');
                }
                redirect($redirectBack);
            }

            if (!empty($pendingFileLogs)) {
                $uploadService->flushCommitteeReportFileUploadLogs($pendingFileLogs);
            }

            // ── Post-commit audit ─────────────────────────────────────────────
            $docCount = count($sharedDocIds);
            audit_log(
                'UPDATE',
                'CommitteeReport',
                (string) $reportId,
                null,
                [
                    'action'        => 'bulk_share_documents',
                    'report_id'     => $reportId,
                    'report_number' => $reportNumber,
                    'report_type'   => $reportType,
                    'committee_ids' => $committeeIds,
                    'document_ids'  => $sharedDocIds,
                    'shared_by'     => $userId,
                ],
                "{$docCount} document(s) bulk-shared to Committee Report #{$reportNumber} by {$username}"
            );
            system_log('INFO', 'Bulk share to existing committee report', [
                'report_id'    => $reportId,
                'report_number'=> $reportNumber,
                'report_type'  => $reportType,
                'committee_ids'=> $committeeIds,
                'shared_count' => $docCount,
                'shared_by'    => $userId,
            ]);

            $msg = $docCount === 1
                ? "1 document shared to Committee Report #{$reportNumber} successfully."
                : "{$docCount} documents shared to Committee Report #{$reportNumber} successfully.";
            flash_set('success', $msg);
            redirect('committee/reports');
        }

        // ── Branch: new report ────────────────────────────────────────────────

        // Validate committee IDs against active committees and committees
        // assigned to any selected hearing agenda or case document.
        $cPh = implode(',', array_fill(0, count($committeeIds), '?'));
        $docPh = implode(',', array_fill(0, count($documentIds), '?'));
        $cChk = $this->pdo->prepare("
            SELECT c.id
            FROM committees c
            WHERE c.id IN ({$cPh})
              AND (
                    (c.is_active = 1 AND c.is_deleted = 0)
                    OR EXISTS (
                        SELECT 1
                        FROM agenda_committees ac
                        INNER JOIN agendas ag ON ag.id = ac.agenda_id
                        WHERE ac.committee_id = c.id
                          AND ag.document_id IN ({$docPh})
                    )
                    OR EXISTS (
                        SELECT 1 FROM document_committees dc
                        WHERE dc.committee_id = c.id
                          AND dc.document_id IN ({$docPh})
                    )
              )
        ");
        $cChk->execute([...$committeeIds, ...$documentIds, ...$documentIds]);
        $validCIds = array_column($cChk->fetchAll(), 'id');

        if (count($validCIds) !== count($committeeIds)) {
            old_set([
                'share_mode'           => $mode,
                'existing_report_id'   => (string) $existingRptId,
                'report_number'        => $reportNumber,
                'summary_of_findings'  => $summaryOfFindings,
                'committee_ids'        => $committeeIds,
            ]);
            flash_set('error', 'One or more selected committees are invalid. Please reselect and try again.');
            redirect($sharePageUrl);
        }

        $reportType = count($validCIds) > 1 ? 'JOINT_COMMITTEE_REPORT' : 'COMMITTEE_REPORT';

        // Prefer an agenda-backed document for legacy report references; case-only
        // reports intentionally leave agenda_id and hearing_id NULL.
        $primaryDoc = $validDocs[0];
        foreach ($validDocs as $validDoc) {
            if (!empty($validDoc['agenda_id'])) {
                $primaryDoc = $validDoc;
                break;
            }
        }
        $primaryAgenda  = !empty($primaryDoc['agenda_id']) ? (int) $primaryDoc['agenda_id'] : null;
        $primaryHearing = !empty($primaryDoc['hearing_id']) ? (int) $primaryDoc['hearing_id'] : null;

        $reportId     = null;
        $linkedDocIds = [];
        $stagedFiles = [];
        $pendingFileLogs = [];

        if ($hasFiles) {
            try {
                $stagedFiles = $uploadService->stageCommitteeReportFileUploads($uploadedFiles);
            } catch (Throwable $e) {
                flash_set('error', 'File upload failed: ' . $e->getMessage());
                redirect($sharePageUrl);
            }
        }

        try {
            $this->pdo->beginTransaction();

            // Re-check inside the transaction (TOCTOU guard)
            $racecheckStmt2 = $this->pdo->prepare("
                SELECT crd.document_id, cr.report_number
                FROM committee_report_documents crd
                INNER JOIN committee_reports cr ON cr.id = crd.committee_report_id
                WHERE crd.document_id IN ({$ph})
                LIMIT 5
            ");
            $racecheckStmt2->execute($documentIds);
            $raceConflicts2 = $racecheckStmt2->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($raceConflicts2)) {
                $this->pdo->rollBack();
                foreach ($stagedFiles as $stagedFile) {
                    if (file_exists($stagedFile['abs_path'])) {
                        @unlink($stagedFile['abs_path']);
                    }
                }
                $conflictDetails2 = implode('; ', array_map(
                    fn($r) => "Document #{$r['document_id']} → Report #{$r['report_number']}",
                    $raceConflicts2
                ));
                flash_set('error',
                    'The page data is out of date: one or more documents were assigned to a Committee Report ' .
                    'by another user between your page load and submission. No records were saved. ' .
                    'Please refresh All Hearings and try again. Conflicts: ' . $conflictDetails2
                );
                redirect($redirectBack);
            }

            // 1. Create the report
            $this->pdo->prepare("
                INSERT INTO committee_reports
                    (report_type, report_number, summary_of_findings,
                     agenda_id, hearing_id, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ")->execute([
                $reportType,
                $reportNumber,
                $summaryOfFindings,
                $primaryAgenda,
                $primaryHearing,
                $userId,
            ]);
            $reportId = (int) $this->pdo->lastInsertId();

            // 2. Link committees
            $insRc = $this->pdo->prepare("
                INSERT IGNORE INTO committee_report_committees (committee_report_id, committee_id)
                VALUES (?, ?)
            ");
            foreach ($validCIds as $cId) {
                $insRc->execute([$reportId, $cId]);
            }

            // 3. Link each document + write events + update statuses (hard INSERT, no IGNORE)
            $insDoc = $this->pdo->prepare("
                INSERT INTO committee_report_documents (committee_report_id, document_id)
                VALUES (?, ?)
            ");
            $insEvent = $this->pdo->prepare("
                INSERT INTO document_events
                    (document_id, event_type, phase, performed_by,
                     from_status_id, to_status_id, remarks, metadata)
                VALUES (?, 'COMMITTEE_REPORT_CREATED', 'COMMITTEE', ?, ?, ?, ?, ?)
            ");
            $insRoute = $this->pdo->prepare("
                INSERT INTO document_routes
                    (document_id, from_phase, to_phase, routed_by, routed_to_role_id, remarks)
                VALUES (?, 'COMMITTEE', 'COMMITTEE', ?, ?, ?)
            ");
            $curStatusStmt = $this->pdo->prepare(
                "SELECT current_status_id FROM documents WHERE id = ?"
            );

            foreach ($validDocs as $vDoc) {
                $docId = (int) $vDoc['document_id'];

                $insDoc->execute([$reportId, $docId]);

                $curStatusStmt->execute([$docId]);
                $currentStatusId = $curStatusStmt->fetchColumn();

                $insEvent->execute([
                    $docId,
                    $userId,
                    $currentStatusId ?: null,
                    $currentStatusId ?: null,
                    "Added to Committee Report #{$reportNumber}; document status unchanged.",
                    json_encode([
                        'report_id'          => $reportId,
                        'report_type'        => $reportType,
                        'report_number'      => $reportNumber,
                        'committee_ids'      => $validCIds,
                        'document_id'        => $docId,
                        'created_by'         => $userId,
                        'created_by_username'=> $username,
                        'ip_address'         => client_ip(),
                        'bulk'               => true,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);

                $insRoute->execute([
                    $docId, $userId, $committeeRoleId,
                    "Committee Report #{$reportNumber} created ({$reportType}, bulk).",
                ]);

                $linkedDocIds[] = $docId;
            }

            if (!empty($stagedFiles)) {
                $pendingFileLogs = $uploadService->insertStagedCommitteeReportAttachments(
                    $stagedFiles,
                    $reportId,
                    $userId,
                );
            }

            $this->pdo->commit();

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            foreach ($stagedFiles as $stagedFile) {
                if (file_exists($stagedFile['abs_path'])) {
                    @unlink($stagedFile['abs_path']);
                }
            }
            system_log('ERROR', 'CommitteeHearingController::shareToReport (new) exception', [
                'error'      => $e->getMessage(),
                'report_num' => $reportNumber,
            ]);
            // Duplicate-key violation = race condition
            if ($e instanceof \PDOException && str_starts_with($e->getCode(), '23')) {
                flash_set('error',
                    'One or more documents could not be saved because they are already assigned to a ' .
                    'Committee Report. No records were saved. Please refresh All Hearings and try again.'
                );
            } else {
                flash_set('error',
                    'A database error occurred while creating the Committee Report. Please try again.'
                );
            }
            redirect($redirectBack);
        }

        if (!empty($pendingFileLogs)) {
            $uploadService->flushCommitteeReportFileUploadLogs($pendingFileLogs);
        }

        // ── Post-commit audit ─────────────────────────────────────────────────
        $docCount = count($linkedDocIds);
        audit_log(
            'CREATE',
            'CommitteeReport',
            (string) $reportId,
            null,
            [
                'action'        => 'bulk_create_report',
                'report_id'     => $reportId,
                'report_type'   => $reportType,
                'report_number' => $reportNumber,
                'document_ids'  => $linkedDocIds,
                'committee_ids' => $validCIds,
                'created_by'    => $userId,
            ],
            "Committee Report #{$reportNumber} ({$reportType}) created for {$docCount} document(s) by {$username}"
        );
        system_log('INFO', 'Bulk committee report created', [
            'report_id'    => $reportId,
            'report_number'=> $reportNumber,
            'doc_count'    => $docCount,
            'created_by'   => $userId,
        ]);

        $msg = $docCount === 1
            ? "Committee Report #{$reportNumber} created and 1 document shared successfully."
            : "Committee Report #{$reportNumber} created and {$docCount} documents shared successfully.";
        flash_set('success', $msg);
        redirect('committee/reports');
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    private function buildCommitteeReportNumber(string $sequence, int $year): string
    {
        return 'CR-' . $sequence . '-' . $year;
    }

    private function lastUsedCommitteeReportSequence(int $year): string
    {
        $stmt = $this->pdo->prepare("
            SELECT report_number
            FROM committee_reports
            WHERE report_number LIKE ?
        ");
        $stmt->execute(['CR-%-' . $year]);
        $lastSequence = '';
        $pattern = '/^CR-([A-Za-z0-9]{1,10})-' . preg_quote((string) $year, '/') . '$/i';

        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $reportNumber) {
            if (preg_match($pattern, (string) $reportNumber, $matches)
                && ($lastSequence === '' || strnatcasecmp($matches[1], $lastSequence) > 0)
            ) {
                $lastSequence = $matches[1];
            }
        }

        return $lastSequence;
    }

    /**
     * Resolve a document_status row by name.
     * Throws RuntimeException if not found (signals missing migration/seed).
     */
    private function requireDocumentStatus(string $name): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, name, badge_color
            FROM document_statuses
            WHERE name = ? AND is_active = 1 AND is_deleted = 0
            LIMIT 1
        ");
        $stmt->execute([$name]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException(
                "Document status '{$name}' not found. Run migration 055 to seed it."
            );
        }
        return $row;
    }

    /**
     * Return only the ID of a status (non-throwing; returns 0 on miss).
     * Used for WHERE clauses only — never for FK inserts.
     */
    private function resolveStatusId(string $name): int
    {
        try {
            return (int) $this->requireDocumentStatus($name)['id'];
        } catch (RuntimeException $e) {
            system_log('ERROR', "resolveStatusId failed for '{$name}'", ['error' => $e->getMessage()]);
            return 0;
        }
    }

    /**
     * Resolve the Committee role ID.
     * Throws RuntimeException if the role row is missing.
     */
    private function requireCommitteeRoleId(): int
    {
        $stmt = $this->pdo->query(
            "SELECT id FROM roles WHERE name = 'Committee' AND is_active = 1 AND is_deleted = 0 LIMIT 1"
        );
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Committee role not found.');
        }
        return (int) $row['id'];
    }
}
