<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/DocumentService.php';

/**
 * CommitteeInboxController
 *
 * Handles the Committee inbox: listing pending assignments, viewing document
 * detail, processing actions, and uploading additional attachments.
 *
 * OWNERSHIP MODEL (mirrors SpsecInboxController, migration 050):
 *   - A new document assignment arrives as PENDING with accepted_by = NULL
 *     and assigned_to_user_id = NULL.  All active Committee users see it in
 *     their inbox (role-level visibility).
 *   - When a user clicks Accept, the atomic UPDATE sets:
 *       decision            = 'ACCEPTED'
 *       accepted_at         = NOW()
 *       accepted_by         = <current user id>   (accountability)
 *       assigned_to_user_id = <current user id>   (ownership gate)
 *     The WHERE clause includes:
 *       AND accepted_by IS NULL
 *       AND (assigned_to_user_id IS NULL OR assigned_to_user_id = <current user id>)
 *     rowCount() = 0 means another user already claimed it — throw concurrency error.
 *   - After acceptance the document is visible ONLY to that user in the
 *     accepted view.  Other Committee users no longer see it in the inbox.
 *   - For return-to-admin the ownership is re-verified before any mutation so
 *     no other user can act on an already-claimed document.
 *
 * AUTHORIZATION:
 *   - RoleMiddleware restricts all committee/* routes to ['Super Admin', 'Committee'].
 *   - Within the controller, every action additionally re-checks document
 *     ownership against the committee_role_id and accepted_by columns so that
 *     a Committee user cannot view or modify documents owned by another user.
 */
class CommitteeInboxController
{
    protected PDO             $pdo;
    protected DocumentService $docService;

    /** Valid actions the POST handler will accept. */
    private const VALID_ACTIONS = [
        'accept',
        'noted',
        'return_to_admin',
        'endorse',
        'proceed_to_communications',
        'proceed_to_cases',
        'return_to_origin',
    ];

    /** Document type name that owns the Communications sub-workflow. */
    private const COMMUNICATION_TYPE = 'Communication';

    /**
     * Document type names that also follow the Communications sub-workflow.
     * Motion for Reconsideration documents follow the same Committee path as
     * Communications (proceed_to_communications, return_to_origin) while
     * retaining their linked finalized Complaint / Administrative Cases record.
     */
    private const COMMUNICATION_LIKE_TYPES = [
        'Communication',
        'Motion for Reconsideration',
    ];

    /**
     * Document type names that route through the Cases sub-workflow.
     * These types may never be endorsed (Proceed to Endorsement is hidden and
     * server-blocked for them); they can still be marked as Noted.
     */
    private const CASES_TYPES = ['Administrative Cases', 'Complaint'];

    /** Action keys that may only be used on Communication documents. */
    private const COMMUNICATION_ONLY_ACTIONS = [
        'proceed_to_communications',
        'return_to_origin',
    ];

    /**
     * The complete set of actions a Communication document may use.
     * Anything else (endorse / return_to_admin) is rejected server-side so the
     * UI restriction cannot be bypassed with a crafted POST.
     */
    private const COMMUNICATION_ALLOWED_ACTIONS = [
        'accept',
        'noted',
        'proceed_to_communications',
        'return_to_origin',
    ];

    /**
     * The complete set of actions an Administrative Cases / Complaint document
     * may use.  Endorsement (endorse) is explicitly excluded — these document
     * types are never endorsable.
     *
     * 'proceed_to_cases' dockets the document and hands it to the Committee
     * Cases workflow; 'noted' is a terminal outcome. The remaining case details
     * (nature of case, respondents, complainant) are entered from Committee Cases.
     */
    private const CASES_ALLOWED_ACTIONS = [
        'accept',
        'noted',
        'return_to_admin',
        'proceed_to_cases',
    ];

    /**
     * Phase → role name map used to resolve where a returned document goes.
     * A document can only be returned to a phase that has an inbox; the
     * terminal phases (FINALIZED / FILED) and an internal COMMITTEE handoff
     * are deliberately excluded so an undeterminable origin fails loudly
     * instead of silently falling back to Admin.
     */
    private const PHASE_ROLE_MAP = [
        'RECEIVING'    => 'Receiving Staff',
        'ADMIN'        => 'Admin',
        'SP_SECRETARY' => 'SP Secretary',
        'PLENARY'      => 'Plenary',
    ];

    /** Human-readable phase labels used in remarks / messages. */
    private const PHASE_LABELS = [
        'RECEIVING'    => 'Receiving',
        'ADMIN'        => 'Admin',
        'SP_SECRETARY' => 'SP Secretary',
        'PLENARY'      => 'Plenary',
        'COMMITTEE'    => 'Committee',
    ];

    /**
     * Origin phase → document status applied when a document is returned.
     * Only statuses that exist and that the receiving phase expects are used.
     */
    private const RETURN_STATUS_BY_PHASE = [
        'RECEIVING'    => 'Pending',
        'ADMIN'        => 'Pending',
        'SP_SECRETARY' => 'Pending',
        'PLENARY'      => 'Returned to Plenary',
    ];

    /** Origin phase → inbox URL used for return notifications. */
    private const PHASE_INBOX_URL = [
        'RECEIVING'    => '/receiving/inbox/show?id=',
        'ADMIN'        => '/admin/inbox/show?id=',
        'SP_SECRETARY' => '/spsec/inbox/show?id=',
        'PLENARY'      => '/plenary/inbox/show?id=',
    ];

    public function __construct()
    {
        $database         = new Database();
        $this->pdo        = $database->connect();
        $this->docService = new DocumentService();
    }

    // =========================================================================
    // 1. Inbox list
    // =========================================================================

    public function index(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }

        $committeeRoleId = $this->requireCommitteeRoleId();

        // Determine which view: inbox (pending) or accepted
        $view = trim($_GET['view'] ?? 'inbox');
        if (!in_array($view, ['inbox', 'accepted'], true)) {
            $view = 'inbox';
        }

        // Filters
        $search = trim($_GET['search'] ?? '');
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

        // Pagination
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;
        $offset  = ($page - 1) * $perPage;

        // ── Build WHERE clause based on view ──────────────────────────────────
        //
        // PENDING (inbox):
        //   Show unclaimed (assigned_to_user_id IS NULL) documents to every
        //   Committee user in the role, PLUS documents pre-assigned to the
        //   current user but not yet completed.
        //   Accepted documents (accepted_by IS NOT NULL) are excluded so that
        //   once one user claims the document it immediately disappears from
        //   every other user's inbox.
        //
        // ACCEPTED:
        //   Only show documents accepted by THIS user (accepted_by = userId)
        //   or explicitly assigned to this user (assigned_to_user_id = userId).
        //   Never expose another user's accepted work.
        // ─────────────────────────────────────────────────────────────────────

        $where  = ['da.assigned_to_role_id = ?', "da.phase = 'COMMITTEE'"];
        $params = [$committeeRoleId];

        if ($view === 'inbox') {
            $where[] = "da.decision = 'PENDING'";
            $where[] = 'da.completed_at IS NULL';
            $where[] = '(da.assigned_to_user_id IS NULL OR da.assigned_to_user_id = ?)';
            $where[] = 'da.accepted_by IS NULL';
            $params[] = $userId;
        } elseif ($view === 'accepted') {
            $where[] = "da.decision = 'ACCEPTED'";
            $where[] = 'da.completed_at IS NULL';
            $where[] = '(da.accepted_by = ? OR da.assigned_to_user_id = ?)';
            $params[] = $userId;
            $params[] = $userId;
            // Exclude documents that have already been processed into their
            // respective workflow (Cases or Communications/MFR).
            $where[] = "(
                (SELECT dt_inner.name FROM document_types dt_inner WHERE dt_inner.id = d.document_type_id LIMIT 1)
                    NOT IN ('Complaint', 'Administrative Cases', 'Communication', 'Motion for Reconsideration')
                OR (
                    (SELECT dt_inner.name FROM document_types dt_inner WHERE dt_inner.id = d.document_type_id LIMIT 1)
                        IN ('Complaint', 'Administrative Cases')
                    AND NOT EXISTS (
                        SELECT 1 FROM committee_cases cc
                        WHERE cc.document_id = da.document_id
                    )
                )
                OR (
                    (SELECT dt_inner.name FROM document_types dt_inner WHERE dt_inner.id = d.document_type_id LIMIT 1)
                        IN ('Communication', 'Motion for Reconsideration')
                    AND NOT EXISTS (
                        SELECT 1 FROM committee_communications ccomm
                        WHERE ccomm.document_id = da.document_id
                    )
                )
            )";
        }

        if ($search !== '') {
            $where[]  = '(d.tracking_number LIKE ? OR d.subject_matter LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        if ($documentTypeId > 0) {
            $where[]  = 'd.document_type_id = ?';
            $params[] = $documentTypeId;
        }

        $whereClause = implode(' AND ', $where);

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT da.document_id) AS total
            FROM document_assignments da
            INNER JOIN documents d ON da.document_id = d.id
            WHERE {$whereClause}
        ");
        $countStmt->execute($params);
        $total      = (int) $countStmt->fetch()['total'];
        $totalPages = max(1, (int) ceil($total / $perPage));

        $listStmt = $this->pdo->prepare("
            SELECT
                da.id                        AS assignment_id,
                da.received_at,
                da.accepted_at,
                da.decision,
                da.accepted_by,
                da.assigned_to_user_id,
                COALESCE(
                    NULLIF(TRIM(CONCAT_WS(' ', sender_info.first_name, sender_info.last_name)), ''),
                    sender_user.username,
                    '—'
                )                            AS sent_by_display,
                d.id                         AS document_id,
                d.tracking_number,
                d.subject_matter,
                d.document_type_id,
                dt.name                      AS document_type_name,
                dt.badge_color               AS document_type_badge_color,
                d.current_phase,
                d.date_received,
                d.time_received,
                ds.name                      AS status,
                ds.badge_color               AS status_badge_color,
                st.name                      AS source_type,
                COALESCE(eo.name, h.name, m.name, d.source_name, '—') AS source_display,
                accepted_user.username       AS accepted_by_username,
                CONCAT(
                    COALESCE(accepted_info.first_name, ''),
                    ' ',
                    COALESCE(accepted_info.last_name, '')
                )                            AS accepted_by_name
            FROM document_assignments da
            INNER JOIN documents         d             ON da.document_id           = d.id
            LEFT  JOIN document_statuses ds            ON d.current_status_id      = ds.id
            LEFT  JOIN document_types    dt            ON d.document_type_id       = dt.id
            LEFT  JOIN source_types      st            ON d.source_type_id         = st.id
            LEFT  JOIN provincial_government_offices  eo            ON d.external_office_id     = eo.id
            LEFT  JOIN hospitals          h            ON d.hospital_id            = h.id
            LEFT  JOIN municities         m            ON d.municipality_id        = m.id
            LEFT  JOIN user_accounts      sender_user  ON da.assigned_by            = sender_user.id
            LEFT  JOIN user_info          sender_info  ON sender_user.id            = sender_info.user_account_id
            LEFT  JOIN user_accounts     accepted_user ON da.accepted_by            = accepted_user.id
            LEFT  JOIN user_info         accepted_info ON accepted_user.id         = accepted_info.user_account_id
            WHERE {$whereClause}
            GROUP BY
                da.id, da.received_at, da.accepted_at, da.decision,
                da.accepted_by, da.assigned_to_user_id,
                sender_user.username, sender_info.first_name, sender_info.last_name,
                d.id, d.tracking_number, d.subject_matter, d.document_type_id,
                dt.name, dt.badge_color, d.current_phase, d.date_received, d.time_received,
                ds.name, ds.badge_color, st.name, eo.name, h.name, m.name, d.source_name,
                accepted_user.username, accepted_info.first_name, accepted_info.last_name
            ORDER BY da.received_at ASC, d.date_received ASC, d.id ASC
            LIMIT ? OFFSET ?
        ");
        $listStmt->execute([...$params, $perPage, $offset]);
        $assignments = $listStmt->fetchAll();

        // ── Statistics cards (user-scoped) ────────────────────────────────────
        // The accepted_count mirrors the Accepted tab filter exactly:
        //   - decision = ACCEPTED, completed_at IS NULL, owned by this user
        //   - Complaints / Administrative Cases with an existing committee_cases
        //     record are excluded (already processed into Cases workflow).
        //   - Communications with an existing committee_communications record
        //     are excluded (already processed into Communications workflow).
        $statsStmt = $this->pdo->prepare("
            SELECT
                COUNT(DISTINCT CASE
                    WHEN da.decision      = 'PENDING'
                     AND da.completed_at IS NULL
                     AND da.accepted_by  IS NULL
                     AND (da.assigned_to_user_id IS NULL OR da.assigned_to_user_id = ?)
                    THEN da.document_id
                END) AS pending_count,
                COUNT(DISTINCT CASE
                    WHEN da.decision     = 'ACCEPTED'
                     AND da.completed_at IS NULL
                     AND (da.accepted_by = ? OR da.assigned_to_user_id = ?)
                     AND (
                         (SELECT dt_s.name FROM document_types dt_s WHERE dt_s.id = d.document_type_id LIMIT 1)
                             NOT IN ('Complaint', 'Administrative Cases', 'Communication')
                         OR (
                             (SELECT dt_s.name FROM document_types dt_s WHERE dt_s.id = d.document_type_id LIMIT 1)
                                 IN ('Complaint', 'Administrative Cases')
                             AND NOT EXISTS (
                                 SELECT 1 FROM committee_cases cc
                                 WHERE cc.document_id = da.document_id
                             )
                         )
                         OR (
                             (SELECT dt_s.name FROM document_types dt_s WHERE dt_s.id = d.document_type_id LIMIT 1)
                                 = 'Communication'
                             AND NOT EXISTS (
                                 SELECT 1 FROM committee_communications ccomm
                                 WHERE ccomm.document_id = da.document_id
                             )
                         )
                     )
                    THEN da.document_id
                END) AS accepted_count,
                COUNT(DISTINCT da.document_id) AS total_count
            FROM document_assignments da
            INNER JOIN documents d ON da.document_id = d.id
            WHERE da.assigned_to_role_id = ?
              AND da.phase               = 'COMMITTEE'
        ");
        $statsStmt->execute([$userId, $userId, $userId, $committeeRoleId]);
        $stats = $statsStmt->fetch();

        $pendingCount  = (int) ($stats['pending_count']  ?? 0);
        $acceptedCount = (int) ($stats['accepted_count'] ?? 0);
        $totalCount    = (int) ($stats['total_count']    ?? 0);

        $pageTitle   = 'Committee Inbox';
        $currentView = $view;
        require __DIR__ . '/../../../resources/views/committee/inbox/index.php';
    }

    // =========================================================================
    // 2. Document detail / processing page
    // =========================================================================

    public function show(): void
    {
        $this->renderShow(false);
    }

    public function showNoted(): void
    {
        $this->renderShow(true);
    }

    private function renderShow(bool $fromNotedDocuments): void
    {
        $userId     = auth_id();
        $documentId = (int) ($_GET['id'] ?? 0);
        $detailReturnUrl = $fromNotedDocuments ? 'committee/noted-documents' : 'committee/inbox';

        if ($fromNotedDocuments) {
            $tab = trim((string) ($_GET['tab'] ?? 'ordinances'));
            $validTabs = [
                'ordinances',
                'resolutions',
                'municipal_ordinances',
                'municipal_resolutions',
                'cases',
                'communications',
                'others',
            ];
            if (!in_array($tab, $validTabs, true)) {
                $tab = 'ordinances';
            }

            $returnQuery = [
                'tab' => $tab,
                'page' => max(1, (int) ($_GET['page'] ?? 1)),
            ];
            $search = trim((string) ($_GET['search'] ?? ''));
            $status = trim((string) ($_GET['status'] ?? ''));
            if ($search !== '') {
                $returnQuery['search'] = $search;
            }
            if (ctype_digit($status) && $status !== '') {
                $returnQuery['status'] = $status;
            }
            $committeeShowBackUrl = BASE_URL . '/committee/noted-documents?' . http_build_query($returnQuery);
        } else {
            $committeeShowBackUrl = BASE_URL . '/committee/inbox';
        }

        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }
        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect($detailReturnUrl);
        }

        $committeeRoleId = $this->requireCommitteeRoleId();

        // Fetch document with joins
        $docStmt = $this->pdo->prepare("
            SELECT
                d.*,
                dt.name            AS document_type_name,
                dt.badge_color     AS document_type_badge_color,
                ds.name            AS status,
                ds.badge_color     AS status_badge_color,
                st.name            AS source_type,
                eo.name            AS external_office_name,
                eo.abbreviation    AS external_office_abbr,
                h.name             AS hospital_name,
                m.name             AS municipality_name,
                m.type             AS municipality_type,
                cc.name            AS communication_category_name,
                creator.username   AS created_by_username,
                updater.username   AS updated_by_username,
                owner.username     AS current_owner_username
            FROM documents d
            LEFT  JOIN document_types    dt ON d.document_type_id    = dt.id
            LEFT  JOIN document_statuses ds ON d.current_status_id   = ds.id
            LEFT  JOIN source_types      st ON d.source_type_id      = st.id
            LEFT  JOIN provincial_government_offices  eo ON d.external_office_id  = eo.id
            LEFT  JOIN hospitals          h ON d.hospital_id          = h.id
            LEFT  JOIN municities         m ON d.municipality_id      = m.id
            LEFT  JOIN communication_categories cc ON d.communication_category_id = cc.id
            LEFT  JOIN user_accounts   creator ON d.created_by       = creator.id
            LEFT  JOIN user_accounts   updater ON d.updated_by       = updater.id
            LEFT  JOIN user_accounts     owner ON d.current_owner_user_id = owner.id
            WHERE d.id = ?
            LIMIT 1
        ");
        $docStmt->execute([$documentId]);
        $document = $docStmt->fetch();

        if (!$document) {
            flash_set('error', 'Document not found.');
            redirect($detailReturnUrl);
        }

        if ($fromNotedDocuments) {
            $notedStmt = $this->pdo->prepare("
                SELECT 1
                FROM document_routes dr
                INNER JOIN routing_options ro
                    ON ro.id = dr.routing_option_id
                   AND ro.name = 'Noted'
                   AND ro.is_deleted = 0
                WHERE dr.document_id = ?
                  AND dr.from_phase = 'COMMITTEE'
                  AND dr.to_phase = 'COMMITTEE'
                LIMIT 1
            ");
            $notedStmt->execute([$documentId]);
            if (!$notedStmt->fetchColumn()) {
                flash_set('error', 'This document is not available in Committee Noted Documents.');
                redirect('committee/noted-documents');
            }
        }

        // ── Find the current Committee assignment for this document ────────────
        $assignStmt = $this->pdo->prepare("
            SELECT *
            FROM document_assignments
            WHERE document_id         = ?
              AND assigned_to_role_id = ?
              AND phase               = 'COMMITTEE'
              AND completed_at        IS NULL
              AND (
                  -- PENDING and unclaimed (or pre-assigned to me)
                  (decision = 'PENDING'
                   AND accepted_by IS NULL
                   AND (assigned_to_user_id IS NULL OR assigned_to_user_id = ?))
                  OR
                  -- ACCEPTED and owned by me
                  (decision = 'ACCEPTED'
                   AND (accepted_by = ? OR assigned_to_user_id = ?))
              )
            ORDER BY id ASC
            LIMIT 1
        ");
        $assignStmt->execute([$documentId, $committeeRoleId, $userId, $userId, $userId]);
        $activeAssignment = $assignStmt->fetch();

        // ── Access control for ACCEPTED documents ──────────────────────────────
        // If the document is ACCEPTED by a different user, deny access entirely.
        if (!$fromNotedDocuments && $activeAssignment === false) {
            $otherOwnerStmt = $this->pdo->prepare("
                SELECT id FROM document_assignments
                WHERE document_id         = ?
                  AND assigned_to_role_id = ?
                  AND phase               = 'COMMITTEE'
                  AND decision            = 'ACCEPTED'
                  AND completed_at        IS NULL
                  AND accepted_by         IS NOT NULL
                  AND accepted_by        != ?
                LIMIT 1
            ");
            $otherOwnerStmt->execute([$documentId, $committeeRoleId, $userId]);
            if ($otherOwnerStmt->fetch()) {
                flash_set('error', 'This document is assigned to another Committee user.');
                redirect($detailReturnUrl);
            }
        }

        // All assignments for history panel
        $allAssignStmt = $this->pdo->prepare("
            SELECT
                da.*,
                r.name              AS role_name,
                ua.username         AS assigned_to_username,
                ab.username         AS assigned_by_username,
                accepted_user.username
                                    AS accepted_by_username,
                CONCAT(
                    COALESCE(accepted_info.first_name, ''),
                    ' ',
                    COALESCE(accepted_info.last_name, '')
                )                   AS accepted_by_name
            FROM document_assignments da
            LEFT JOIN roles          r             ON da.assigned_to_role_id = r.id
            LEFT JOIN user_accounts  ua            ON da.assigned_to_user_id = ua.id
            LEFT JOIN user_accounts  ab            ON da.assigned_by         = ab.id
            LEFT JOIN user_accounts  accepted_user ON da.accepted_by         = accepted_user.id
            LEFT JOIN user_info      accepted_info ON accepted_user.id       = accepted_info.user_account_id
            WHERE da.document_id = ?
            ORDER BY da.created_at ASC
        ");
        $allAssignStmt->execute([$documentId]);
        $allAssignments = $allAssignStmt->fetchAll();

        // Named committee assignments for this document
        $committeeAssignStmt = $this->pdo->prepare("
            SELECT dc.*, c.name AS committee_name, c.description AS committee_description,
                   ab.username AS assigned_by_username
            FROM document_committees dc
            INNER JOIN committees    c  ON dc.committee_id = c.id
            LEFT  JOIN user_accounts ab ON dc.assigned_by  = ab.id
            WHERE dc.document_id = ?
            ORDER BY c.name ASC
        ");
        $committeeAssignStmt->execute([$documentId]);
        $committeeAssignments = $committeeAssignStmt->fetchAll();

        // Plenary processing details and First Reading referral record.
        $plenaryDetailsStmt = $this->pdo->prepare("
            SELECT proposed_number, legislative_term_name, target_first_reading_date, session_type,
                   additional_details, authors_all, co_authors_all
            FROM plenary_document_details
            WHERE document_id = ?
            LIMIT 1
        ");
        $plenaryDetailsStmt->execute([$documentId]);
        $plenaryDetails = $plenaryDetailsStmt->fetch() ?: [];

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
        $plenaryAuthors = $plenaryAuthorsStmt->fetchAll();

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
        $plenaryFirstReading = $plenaryFirstReadingStmt->fetch() ?: null;

        // Attachments
        $attStmt = $this->pdo->prepare("
            SELECT da.*, ua.username AS uploaded_by_username
            FROM document_attachments da
            LEFT JOIN user_accounts ua ON da.uploaded_by = ua.id
            WHERE da.document_id = ?
            ORDER BY da.created_at ASC
        ");
        $attStmt->execute([$documentId]);
        $attachments = $attStmt->fetchAll();

        // Route history
        $routeStmt = $this->pdo->prepare("
            SELECT
                dr.*,
                rb.username   AS routed_by_username,
                rr.name       AS routed_to_role_name,
                ro.name       AS routing_option_name
            FROM document_routes dr
            LEFT JOIN user_accounts  rb ON dr.routed_by          = rb.id
            LEFT JOIN roles          rr ON dr.routed_to_role_id  = rr.id
            LEFT JOIN routing_options ro ON dr.routing_option_id = ro.id
            WHERE dr.document_id = ?
            ORDER BY dr.created_at ASC
        ");
        $routeStmt->execute([$documentId]);
        $routes = $routeStmt->fetchAll();

        // Workflow events
        $eventStmt = $this->pdo->prepare("
            SELECT de.*, ua.username AS performed_by_username
            FROM document_events de
            LEFT JOIN user_accounts ua ON de.performed_by = ua.id
            WHERE de.document_id = ?
            ORDER BY de.created_at DESC, de.id DESC
        ");
        $eventStmt->execute([$documentId]);
        $events = $eventStmt->fetchAll();

        // Revision history
        $revStmt = $this->pdo->prepare("
            SELECT dr.*, ua.username AS changed_by_username
            FROM document_revisions dr
            LEFT JOIN user_accounts ua ON dr.changed_by = ua.id
            WHERE dr.document_id = ?
            ORDER BY dr.revision_number ASC
        ");
        $revStmt->execute([$documentId]);
        $revisions = $revStmt->fetchAll();

        // ── Derive explicit state variables for the view ──────────────────────
        $assignmentDecision = $activeAssignment !== false
            ? ($activeAssignment['decision'] ?? null)
            : null;

        $isPendingAssignment = $assignmentDecision === 'PENDING'
            && empty($activeAssignment['accepted_by'])
            && (
                empty($activeAssignment['assigned_to_user_id'])
                || (int) $activeAssignment['assigned_to_user_id'] === $userId
            );

        $isOwnedAcceptedAssignment = $assignmentDecision === 'ACCEPTED'
            && (
                (int) ($activeAssignment['accepted_by']          ?? 0) === $userId
                || (int) ($activeAssignment['assigned_to_user_id'] ?? 0) === $userId
            );

        $canAccept  = $isPendingAssignment;
        $canProcess = $isOwnedAcceptedAssignment;

        // ── Committee Cases: check eligibility + existence for the button ─────
        // Eligible document types for the Cases workflow.
        $caseEligibleTypes = ['Administrative Cases', 'Complaint'];
        $isCaseEligibleType = in_array(
            $document['document_type_name'] ?? '',
            $caseEligibleTypes,
            true
        );

        // Check if a case record already exists for this document.
        $existingCase = null;
        if ($isCaseEligibleType) {
            $existingCaseStmt = $this->pdo->prepare(
                "SELECT id, docket_number FROM committee_cases WHERE document_id = ? LIMIT 1"
            );
            $existingCaseStmt->execute([$documentId]);
            $existingCase = $existingCaseStmt->fetch() ?: null;
        }

        // Show the "Proceed to Cases" button only when:
        //  1. Document type is eligible.
        //  2. This user owns the accepted assignment.
        //  3. No case record exists yet.
        $showProceedToCases = $isCaseEligibleType
            && $isOwnedAcceptedAssignment
            && $existingCase === null;

        // ── Committee Communications: check eligibility + existence ───────────
        // Eligible document types for the Communications workflow.
        $isCommEligibleType = in_array(
            $document['document_type_name'] ?? '',
            self::COMMUNICATION_LIKE_TYPES,
            true
        );

        // Check if a communication record already exists for this document.
        $existingComm = null;
        if ($isCommEligibleType) {
            $existingCommStmt = $this->pdo->prepare(
                "SELECT id, subject FROM committee_communications WHERE document_id = ? LIMIT 1"
            );
            $existingCommStmt->execute([$documentId]);
            $existingComm = $existingCommStmt->fetch() ?: null;
        }

        // Show "Proceed to Communications" button only when:
        //  1. Document type is "Communication".
        //  2. This user owns the accepted assignment.
        //  3. No communication record exists yet.
        $showProceedToComms = $isCommEligibleType
            && $isOwnedAcceptedAssignment
            && $existingComm === null;

        // ── Resolve return destination for Communication documents ─────────────
        // The return button must display exactly where the document will go.
        // We resolve the origin eagerly here so the view can render a specific
        // label (e.g. "Return to Plenary") and include the sender's name.
        //
        // These variables are only meaningful when $isCommEligibleType is true.
        // For non-Communication documents the return always goes to Admin and
        // the existing "Return to Admin" button label is already correct.
        //
        // $returnOriginLabel  — human-readable destination label, or null on failure.
        // $returnOriginPhase  — raw phase constant, or null on failure.
        // $returnOriginSenderName — attributable sender full name/username, or null.
        // $returnOriginError  — error message string, or null when resolvable.
        $returnOriginLabel      = null;
        $returnOriginPhase      = null;
        $returnOriginSenderName = null;
        $returnOriginError      = null;

        if ($isCommEligibleType) {
            try {
                [$resolvedPhase, $resolvedUserId] = $this->resolveOrigin($documentId);

                $returnOriginPhase = $resolvedPhase;
                $returnOriginLabel = self::PHASE_LABELS[$resolvedPhase] ?? $resolvedPhase;

                // Attempt to attribute the specific sender by name.
                if ($resolvedUserId > 0) {
                    $senderStmt = $this->pdo->prepare("
                        SELECT
                            ua.username,
                            TRIM(CONCAT(
                                COALESCE(ui.first_name, ''), ' ',
                                COALESCE(ui.last_name,  '')
                            )) AS full_name
                        FROM user_accounts ua
                        LEFT JOIN user_info ui ON ui.user_account_id = ua.id
                        WHERE ua.id        = ?
                          AND ua.status    = 'active'
                          AND ua.is_deleted = 0
                        LIMIT 1
                    ");
                    $senderStmt->execute([$resolvedUserId]);
                    $sender = $senderStmt->fetch();

                    if ($sender) {
                        $fullName = trim((string) ($sender['full_name'] ?? ''));
                        $returnOriginSenderName = ($fullName !== '')
                            ? $fullName
                            : (string) $sender['username'];
                    }
                }
            } catch (RuntimeException $originEx) {
                // Origin undeterminable — disable the return action in the view
                // and surface a clear explanation so the user understands why.
                $returnOriginError = $originEx->getMessage();
            }
        }

        // ── Motion for Reconsideration: load the linked finalized case ────────
        // Show the linked Complaint / Administrative Cases document on the
        // detail page so the committee user has full context.
        $mfrLink        = null;
        $relatedMotions = [];
        $docTypeName    = $document['document_type_name'] ?? '';
        if ($docTypeName === DocumentService::mfrTypeName()) {
            $mfrLink = $this->docService->getMotionLink($documentId);
        } elseif (in_array($docTypeName, DocumentService::mfrEligibleReferenceTypeNames(), true)) {
            $relatedMotions = $this->docService->getRelatedMotions($documentId);
        }
        $resubmissionReference = $this->docService->getResubmissionReference($documentId);
        $relatedResubmissions = $this->docService->getRelatedResubmissions($documentId);

        $pageTitle = 'Document Details — ' . htmlspecialchars($document['tracking_number']);
        require __DIR__ . '/../../../resources/views/committee/inbox/show.php';
    }

    // =========================================================================
    // 3. Process action (Accept / Return to Admin)
    // =========================================================================

    public function process(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }

        $documentId = (int) ($_POST['document_id'] ?? 0);
        $action     = trim($_POST['action']      ?? '');
        $remarks    = trim($_POST['remarks']     ?? '');

        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('committee/inbox');
        }

        if (!in_array($action, self::VALID_ACTIONS, true)) {
            flash_set('error', 'Invalid action specified.');
            redirect('committee/inbox/show?id=' . $documentId);
        }

        $committeeRoleId = $this->requireCommitteeRoleId();

        // ── Server-side action restrictions by document type ──────────────────
        // The view only renders the permitted buttons, but a crafted POST must
        // be rejected here as well so the restriction can never be bypassed.
        $typeStmt = $this->pdo->prepare("
            SELECT dt.name
            FROM documents d
            LEFT JOIN document_types dt ON dt.id = d.document_type_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $typeStmt->execute([$documentId]);
        $documentTypeName = (string) ($typeStmt->fetchColumn() ?: '');
        $isCommunication  = in_array($documentTypeName, self::COMMUNICATION_LIKE_TYPES, true);
        $isCasesType      = in_array($documentTypeName, self::CASES_TYPES, true);

        if ($isCommunication && !in_array($action, self::COMMUNICATION_ALLOWED_ACTIONS, true)) {
            flash_set(
                'error',
                'Communication documents can only proceed to Communications, be returned, or be marked as Noted.'
            );
            redirect('committee/inbox/show?id=' . $documentId);
        }

        if (!$isCommunication && in_array($action, self::COMMUNICATION_ONLY_ACTIONS, true)) {
            flash_set('error', 'This action is only available for Communication documents.');
            redirect('committee/inbox/show?id=' . $documentId);
        }

        // Administrative Cases and Complaint documents cannot be endorsed.
        // They proceed to the Cases workflow via a direct link, and may only
        // be returned to Admin from this inbox.
        if ($isCasesType && !in_array($action, self::CASES_ALLOWED_ACTIONS, true)) {
            flash_set(
                'error',
                'Administrative Cases and Complaint documents cannot be endorsed. Use the Cases workflow instead.'
            );
            redirect('committee/inbox/show?id=' . $documentId);
        }

        // Execute with retry for transient database errors
        $maxRetries = 3;
        $retryDelay = 100000; // 100 ms in microseconds
        $lastException = null;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            $storedFilePaths  = [];
            $notificationData = null;
            $endorseAuditData = null;
            $commData         = null;
            $caseData         = null;

            try {
                $this->pdo->beginTransaction();

                // ── Resolve assignment based on action ─────────────────────────
                if ($action === 'accept') {
                    $assignStmt = $this->pdo->prepare("
                        SELECT *
                        FROM document_assignments
                        WHERE document_id         = ?
                          AND assigned_to_role_id = ?
                          AND decision            = 'PENDING'
                          AND completed_at        IS NULL
                          AND accepted_by         IS NULL
                          AND (assigned_to_user_id IS NULL OR assigned_to_user_id = ?)
                        ORDER BY id ASC
                        LIMIT 1
                    ");
                    $assignStmt->execute([$documentId, $committeeRoleId, $userId]);
                } else {
                    // All non-accept actions require ownership
                    $assignStmt = $this->pdo->prepare("
                        SELECT *
                        FROM document_assignments
                        WHERE document_id         = ?
                          AND assigned_to_role_id = ?
                          AND decision            = 'ACCEPTED'
                          AND completed_at        IS NULL
                          AND (accepted_by = ? OR assigned_to_user_id = ?)
                        ORDER BY id ASC
                        LIMIT 1
                    ");
                    $assignStmt->execute([$documentId, $committeeRoleId, $userId, $userId]);
                }

                $assignment = $assignStmt->fetch();

                if (!$assignment) {
                    $this->pdo->rollBack();
                    if ($action === 'accept') {
                        flash_set('error', 'No pending Committee assignment found for this document. It may have already been accepted by another user.');
                    } else {
                        flash_set('error', 'You do not have ownership of this document or it has already been processed. Only the Committee user who accepted the document may perform this action.');
                    }
                    redirect('committee/inbox/show?id=' . $documentId);
                }

                $assignmentId = (int) $assignment['id'];

                $docStmt = $this->pdo->prepare("SELECT * FROM documents WHERE id = ? LIMIT 1");
                $docStmt->execute([$documentId]);
                $document = $docStmt->fetch();

                if (!$document) {
                    $this->pdo->rollBack();
                    flash_set('error', 'Document not found.');
                    redirect('committee/inbox');
                }

                $currentStatusId = (int) $document['current_status_id'];

                // ── Dispatch action ───────────────────────────────────────────
                switch ($action) {
                    case 'accept':
                        $this->doAccept($documentId, $assignmentId, $userId, $committeeRoleId, $currentStatusId, $remarks);
                        break;

                    case 'noted':
                        $this->doNoted($documentId, $assignmentId, $committeeRoleId, $userId, $currentStatusId, $remarks);
                        break;

                    case 'return_to_admin':
                        $notificationData = $this->doReturnToAdmin($documentId, $assignmentId, $assignment, $document, $userId, $currentStatusId, $remarks);
                        break;

                    case 'endorse':
                        $endorseAuditData = $this->doEndorseReferred($documentId, $assignmentId, $assignment, $document, $userId, $currentStatusId, $remarks);
                        break;

                    case 'proceed_to_communications':
                        $commData = $this->doProceedToCommunications($documentId, $assignmentId, $assignment, $document, $userId, $currentStatusId, $remarks);
                        break;

                    case 'proceed_to_cases':
                        $caseData = $this->doProceedToCases($documentId, $assignmentId, $assignment, $document, $userId, $currentStatusId, $remarks);
                        break;

                    case 'return_to_origin':
                        $notificationData = $this->doReturnToOrigin($documentId, $assignmentId, $assignment, $document, $userId, $currentStatusId, $remarks);
                        break;
                }

                // ── Commit ────────────────────────────────────────────────────
                // audit_log() / system_log() calls MUST come AFTER commit —
                // they use a separate static PDO connection and must not run
                // while the main transaction is open.
                $this->pdo->commit();

                // ── Post-commit: audit log ────────────────────────────────────
                if ($action === 'accept') {
                    $uStmt = $this->pdo->prepare("SELECT username FROM user_accounts WHERE id = ? LIMIT 1");
                    $uStmt->execute([$userId]);
                    $acceptingUsername = (string) ($uStmt->fetchColumn() ?: '');

                    audit_log('UPDATE', 'Document', (string) $documentId, null, [
                        'action'               => 'committee_accepted',
                        'assignment_id'        => $assignmentId,
                        'document_id'          => $documentId,
                        'accepted_by'          => $userId,
                        'accepted_by_username' => $acceptingUsername,
                        'accepted_at'          => date('Y-m-d H:i:s'),
                    ], "Committee accepted document ID {$documentId} (user: {$acceptingUsername})");

                } elseif ($action === 'noted') {
                    audit_log('UPDATE', 'Document', (string) $documentId, null, [
                        'action'        => 'committee_noted',
                        'assignment_id' => $assignmentId,
                        'document_id'   => $documentId,
                        'noted_by'      => $userId,
                        'noted_at'      => date('Y-m-d H:i:s'),
                        'remarks'       => $remarks,
                    ], "Committee marked document ID {$documentId} as Noted");

                } elseif ($notificationData !== null && isset($notificationData['auditData'])) {
                    audit_log(
                        'UPDATE',
                        'Document',
                        (string) $notificationData['documentId'],
                        null,
                        $notificationData['auditData'],
                        $notificationData['auditDescription'] ?? null
                    );
                } elseif ($action === 'endorse' && isset($endorseAuditData)) {
                    audit_log(
                        'UPDATE',
                        'Document',
                        (string) $documentId,
                        null,
                        $endorseAuditData['auditData'],
                        $endorseAuditData['auditDescription'] ?? null
                    );
                } elseif ($action === 'proceed_to_communications' && isset($commData)) {
                    audit_log(
                        'CREATE',
                        'CommitteeCommunication',
                        (string) $commData['commId'],
                        null,
                        $commData['auditData'],
                        $commData['auditDescription'] ?? null
                    );
                } elseif ($action === 'proceed_to_cases' && isset($caseData)) {
                    audit_log(
                        'CREATE',
                        'CommitteeCase',
                        (string) $caseData['caseId'],
                        null,
                        $caseData['auditData'],
                        $caseData['auditDescription'] ?? null
                    );
                }

                // ── Post-commit: notifications ────────────────────────────────
                if ($notificationData !== null) {
                    try {
                        if (isset($notificationData['adminRoleId'])) {
                            // Returned to Admin — notify Admin role users
                            if ($notificationData['createdBy'] > 0) {
                                $this->docService->notifyUser(
                                    $notificationData['createdBy'],
                                    $notificationData['documentId'],
                                    $notificationData['userId'],
                                    'DOCUMENT_RETURNED',
                                    "Document Returned: {$notificationData['trackingNumber']}",
                                    "Committee has returned document {$notificationData['trackingNumber']} to Admin. Reason: {$notificationData['remarks']}",
                                    BASE_URL . "/admin/inbox/show?id={$notificationData['documentId']}"
                                );
                            }
                            $this->docService->notifyRoleUsers(
                                $notificationData['adminRoleId'],
                                $notificationData['documentId'],
                                $notificationData['userId'],
                                'DOCUMENT_RETURNED',
                                "Document Returned to Admin: {$notificationData['trackingNumber']}",
                                "Committee has returned document {$notificationData['trackingNumber']} to Admin. Reason: {$notificationData['remarks']}",
                                BASE_URL . "/admin/inbox/show?id={$notificationData['documentId']}"
                            );
                        } elseif (isset($notificationData['originRoleId'])) {
                            // Returned to the actual origin (Plenary / SP Secretary /
                            // Admin / Receiving) — notify that office, and the
                            // specific user who sent it in when known.
                            $originUrl = BASE_URL . $notificationData['inboxUrl'] . $notificationData['documentId'];
                            $originMsg = "Committee has returned document {$notificationData['trackingNumber']} "
                                       . "to {$notificationData['originLabel']}. Reason: {$notificationData['remarks']}";

                            if ((int) $notificationData['originUserId'] > 0) {
                                $this->docService->notifyUser(
                                    (int) $notificationData['originUserId'],
                                    $notificationData['documentId'],
                                    $notificationData['userId'],
                                    'DOCUMENT_RETURNED',
                                    "Document Returned: {$notificationData['trackingNumber']}",
                                    $originMsg,
                                    $originUrl
                                );
                            }

                            $this->docService->notifyRoleUsers(
                                (int) $notificationData['originRoleId'],
                                $notificationData['documentId'],
                                $notificationData['userId'],
                                'DOCUMENT_RETURNED',
                                "Document Returned to {$notificationData['originLabel']}: {$notificationData['trackingNumber']}",
                                $originMsg,
                                $originUrl
                            );
                        }
                    } catch (Throwable $notifyError) {
                        system_log('WARNING', 'Notification delivery failed after successful Committee document processing', [
                            'error'       => $notifyError->getMessage(),
                            'document_id' => $documentId,
                            'action'      => $action,
                            'user_id'     => $userId,
                        ]);
                    }
                }

                // ── Success ───────────────────────────────────────────────────
                $actionLabel = $this->actionLabel($action);
                flash_set('success', "Document processed successfully: {$actionLabel}.");
                old_clear();
                if ($action === 'endorse') {
                    redirect('committee/referred');
                }
                if ($action === 'proceed_to_communications' && !empty($commData['commId'])) {
                    redirect('committee/communications/show?id=' . (int) $commData['commId']);
                }
                // Proceed to Cases lands on the Case Details page so the user can
                // enter the docket number, nature of case, and respondents straight away.
                if ($action === 'proceed_to_cases' && !empty($caseData['caseId'])) {
                    flash_set('success', 'Document moved to Committee Cases. Please enter the docket number and case details to continue.');
                    redirect('committee/cases/show?id=' . (int) $caseData['caseId']);
                }
                if ($action === 'noted') {
                    redirect('committee/noted-documents');
                }
                redirect('committee/inbox');

            } catch (RuntimeException $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                foreach ($storedFilePaths as $p) {
                    if (file_exists($p)) @unlink($p);
                }
                system_log('WARNING', 'Committee process action: runtime error', [
                    'error'       => $e->getMessage(),
                    'document_id' => $documentId,
                    'action'      => $action,
                    'user_id'     => $userId,
                ]);
                flash_set('error', $e->getMessage());
                redirect('committee/inbox/show?id=' . $documentId);

            } catch (InvalidArgumentException $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                foreach ($storedFilePaths as $p) {
                    if (file_exists($p)) @unlink($p);
                }
                flash_set('error', $e->getMessage());
                redirect('committee/inbox/show?id=' . $documentId);

            } catch (PDOException $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                foreach ($storedFilePaths as $p) {
                    if (file_exists($p)) @unlink($p);
                }

                $lastException = $e;
                $errorCode     = $e->getCode();
                $errorInfo     = $e->errorInfo[1] ?? null;

                $isTransient = (
                    $errorInfo === 1205 ||  // Lock wait timeout
                    $errorInfo === 1213 ||  // Deadlock
                    $errorCode === '40001'  // Serialization failure
                );

                if ($isTransient && $attempt < $maxRetries) {
                    system_log('WARNING', 'Transient database error in Committee process, retrying', [
                        'attempt'     => $attempt,
                        'error_code'  => $errorCode,
                        'error_info'  => $errorInfo,
                        'document_id' => $documentId,
                        'action'      => $action,
                    ]);
                    usleep($retryDelay * $attempt);
                    continue;
                }
                break;

            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                foreach ($storedFilePaths as $p) {
                    if (file_exists($p)) @unlink($p);
                }
                $lastException = $e;
                break;
            }
        }

        // All retries failed
        if ($lastException !== null) {
            $message = $lastException->getMessage();
            system_log('ERROR', 'Committee process action failed', [
                'error'       => $message,
                'document_id' => $documentId,
                'action'      => $action,
                'user_id'     => $userId,
                'attempts'    => $attempt,
                'trace'       => $lastException->getTraceAsString(),
            ]);
            flash_set('error', 'Action failed: ' . $message);
            redirect('committee/inbox/show?id=' . $documentId);
        }
    }

    // =========================================================================
    // 4. Upload additional attachments
    // =========================================================================

    public function upload(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }

        $documentId = (int) ($_POST['document_id'] ?? 0);
        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('committee/inbox');
        }

        $committeeRoleId = $this->requireCommitteeRoleId();

        // Verify document has an active Committee assignment owned by this user
        $checkStmt = $this->pdo->prepare("
            SELECT da.id
            FROM document_assignments da
            WHERE da.document_id         = ?
              AND da.assigned_to_role_id = ?
              AND da.completed_at        IS NULL
              AND (
                  (da.decision = 'PENDING'
                   AND da.accepted_by IS NULL
                   AND (da.assigned_to_user_id IS NULL OR da.assigned_to_user_id = ?))
                  OR
                  (da.decision = 'ACCEPTED'
                   AND (da.accepted_by = ? OR da.assigned_to_user_id = ?))
              )
            LIMIT 1
        ");
        $checkStmt->execute([$documentId, $committeeRoleId, $userId, $userId, $userId]);
        if (!$checkStmt->fetch()) {
            flash_set('error', 'No active Committee assignment found for this document, or you do not have ownership.');
            redirect('committee/inbox/show?id=' . $documentId);
        }

        $files = $_FILES['attachments'] ?? [];

        if (empty($files['name'][0])) {
            flash_set('error', 'No files were selected for upload.');
            redirect('committee/inbox/show?id=' . $documentId);
        }

        $validationErrors = $this->docService->validateFileUploads($files);
        if (!empty($validationErrors)) {
            flash_set('errors', $validationErrors);
            redirect('committee/inbox/show?id=' . $documentId);
        }

        try {
            $storedPaths = $this->docService->processAdditionalAttachments(
                $files,
                $documentId,
                $userId,
                'COMMITTEE'
            );

            $fileCount = count($storedPaths);
            flash_set('success', "{$fileCount} file(s) uploaded successfully.");

            audit_log('CREATE', 'Document', (string) $documentId, null, [
                'action'      => 'committee_attachment_upload',
                'document_id' => $documentId,
                'file_count'  => $fileCount,
            ], "Committee user uploaded {$fileCount} attachment(s) to document ID {$documentId}");

        } catch (Throwable $e) {
            system_log('ERROR', 'Committee attachment upload failed', [
                'error'       => $e->getMessage(),
                'document_id' => $documentId,
                'user_id'     => $userId,
            ]);
            flash_set('error', 'File upload failed: ' . $e->getMessage());
        }

        redirect('committee/inbox/show?id=' . $documentId);
    }

    // =========================================================================
    // Private action implementations
    // =========================================================================

    /**
     * Atomically claim a PENDING assignment for the current user.
     *
     * Uses a WHERE clause that checks accepted_by IS NULL so that only one
     * concurrent user can succeed — all others get rowCount() = 0 and receive
     * a concurrency error.
     *
     * NOTE: audit_log() is deliberately omitted here — runs inside an open
     * transaction. process() writes the audit entry after commit.
     */
    private function doAccept(
        int    $documentId,
        int    $assignmentId,
        int    $userId,
        int    $committeeRoleId,
        int    $currentStatusId,
        string $remarks
    ): void {
        $stmt = $this->pdo->prepare("
            UPDATE document_assignments
            SET decision            = 'ACCEPTED',
                accepted_at         = NOW(),
                accepted_by         = ?,
                assigned_to_user_id = ?,
                remarks             = ?
            WHERE id                  = ?
              AND assigned_to_role_id = ?
              AND decision            = 'PENDING'
              AND completed_at        IS NULL
              AND accepted_by         IS NULL
              AND (assigned_to_user_id IS NULL OR assigned_to_user_id = ?)
        ");
        $stmt->execute([
            $userId,
            $userId,
            $remarks ?: null,
            $assignmentId,
            $committeeRoleId,
            $userId,
        ]);

        if ($stmt->rowCount() === 0) {
            throw new RuntimeException(
                'This document was already accepted by another Committee user. Please refresh the inbox.'
            );
        }

        $uStmt = $this->pdo->prepare("SELECT username FROM user_accounts WHERE id = ? LIMIT 1");
        $uStmt->execute([$userId]);
        $username = (string) ($uStmt->fetchColumn() ?: '');

        $this->pdo->prepare("
            INSERT INTO document_events (
                document_id, event_type, phase, performed_by,
                to_status_id, remarks, metadata
            ) VALUES (?, 'COMMITTEE_ACCEPTED', 'COMMITTEE', ?, ?, ?, ?)
        ")->execute([
            $documentId,
            $userId,
            $currentStatusId,
            $remarks ?: 'Document accepted by Committee.',
            json_encode([
                'accepted_by'          => $userId,
                'accepted_by_username' => $username,
                'ip_address'           => client_ip(),
                'user_agent'           => client_user_agent(),
            ]),
        ]);
    }

    /**
     * Mark an accepted Committee assignment as Noted and keep it in the
     * Committee's Noted Documents list.
     */
    private function doNoted(
        int    $documentId,
        int    $assignmentId,
        int    $committeeRoleId,
        int    $userId,
        int    $currentStatusId,
        string $remarks
    ): void {
        $statusStmt = $this->pdo->query(
            "SELECT id FROM document_statuses
             WHERE name = 'Noted' AND is_active = 1 AND is_deleted = 0
             LIMIT 1"
        );
        $notedStatusId = $statusStmt->fetchColumn();
        if ($notedStatusId === false) {
            throw new RuntimeException('The Noted document status is unavailable. Please contact the system administrator.');
        }
        $notedStatusId = (int) $notedStatusId;

        $routeStmt = $this->pdo->query(
            "SELECT id FROM routing_options
             WHERE name = 'Noted' AND is_active = 1 AND is_deleted = 0
             LIMIT 1"
        );
        $notedRouteId = $routeStmt->fetchColumn();
        if ($notedRouteId === false) {
            throw new RuntimeException('The Noted routing option is unavailable. Please contact the system administrator.');
        }

        $assignmentStmt = $this->pdo->prepare("
            UPDATE document_assignments
            SET decision     = 'NOTED',
                completed_at = NOW(),
                remarks      = ?
            WHERE id                  = ?
              AND assigned_to_role_id = ?
              AND phase               = 'COMMITTEE'
              AND decision            = 'ACCEPTED'
              AND completed_at        IS NULL
              AND (accepted_by = ? OR assigned_to_user_id = ?)
        ");
        $assignmentStmt->execute([
            $remarks !== '' ? $remarks : null,
            $assignmentId,
            $committeeRoleId,
            $userId,
            $userId,
        ]);
        if ($assignmentStmt->rowCount() === 0) {
            throw new RuntimeException(
                'This assignment has already been processed or you no longer own it. Please refresh the page.'
            );
        }

        $this->pdo->prepare("
            UPDATE documents
            SET current_phase         = 'COMMITTEE',
                current_status_id     = ?,
                current_owner_user_id = NULL,
                updated_by            = ?
            WHERE id = ?
        ")->execute([$notedStatusId, $userId, $documentId]);

        $note = $remarks !== '' ? $remarks : 'Document marked as Noted by Committee.';
        $this->pdo->prepare("
            INSERT INTO document_routes (
                document_id, from_phase, to_phase, routing_option_id,
                routed_by, routed_to_role_id, remarks
            ) VALUES (?, 'COMMITTEE', 'COMMITTEE', ?, ?, ?, ?)
        ")->execute([
            $documentId,
            (int) $notedRouteId,
            $userId,
            $committeeRoleId,
            $note,
        ]);

        $this->pdo->prepare("
            INSERT INTO document_events (
                document_id, event_type, phase, performed_by,
                from_status_id, to_status_id, remarks, metadata
            ) VALUES (?, 'DOCUMENT_NOTED', 'COMMITTEE', ?, ?, ?, ?, ?)
        ")->execute([
            $documentId,
            $userId,
            $currentStatusId,
            $notedStatusId,
            $note,
            json_encode([
                'assignment_id' => $assignmentId,
                'ip_address'    => client_ip(),
            ]),
        ]);
    }

    /**
     * Return the document to Admin with a required reason.
     *
     * Only the user who accepted the document may return it.
     * Ownership is verified in process() before dispatching here.
     *
     * Creates a fresh pending Admin assignment with:
     *   phase                = 'ADMIN'
     *   accepted_by          = NULL
     *   assigned_to_user_id  = NULL
     *
     * Preserves accepted_by and accepted_at in the completed Committee row
     * so the history retains who originally accepted the document.
     *
     * @return array Notification data sent after commit.
     */
    private function doReturnToAdmin(
        int    $documentId,
        int    $assignmentId,
        array  $assignment,
        array  $document,
        int    $userId,
        int    $currentStatusId,
        string $remarks
    ): array {
        if ($remarks === '') {
            throw new InvalidArgumentException('A reason is required when returning to Admin.');
        }

        // 1. Snapshot revision before return
        $revNum = $this->docService->nextRevisionNumber($documentId);
        $this->pdo->prepare("
            INSERT INTO document_revisions (
                document_id, revision_number, changed_by, phase,
                subject_matter, document_type_id, date_received, time_received,
                source_type_id, source_snapshot, remarks, change_reason
            ) VALUES (?, ?, ?, 'COMMITTEE', ?, ?, ?, ?, ?, ?, ?, 'Document returned to Admin by Committee — snapshot before return')
        ")->execute([
            $documentId,
            $revNum,
            $userId,
            $document['subject_matter'],
            $document['document_type_id'],
            $document['date_received'],
            $document['time_received'],
            $document['source_type_id'],
            json_encode([
                'external_office_id'    => $document['external_office_id'],
                'hospital_id'           => $document['hospital_id'],
                'municipality_id'       => $document['municipality_id'],
                'source_name'           => $document['source_name'],
                'source_contact_number' => $document['source_contact_number'],
                'source_address'        => $document['source_address'],
                'source_liaison_name'   => $document['source_liaison_name'],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $document['remarks'],
            'Document returned to Admin by Committee — snapshot before return',
        ]);

        // 2. Mark Committee assignment DECLINED — accepted_by / accepted_at
        //    are preserved (NOT cleared) so history retains who had the document.
        $stmt = $this->pdo->prepare("
            UPDATE document_assignments
            SET decision       = 'DECLINED',
                declined_at    = NOW(),
                completed_at   = NOW(),
                decline_reason = ?,
                remarks        = ?
            WHERE id           = ?
              AND decision     = 'ACCEPTED'
              AND completed_at IS NULL
              AND (accepted_by = ? OR assigned_to_user_id = ?)
        ");
        $stmt->execute([$remarks, $remarks, $assignmentId, $userId, $userId]);

        if ($stmt->rowCount() === 0) {
            throw new RuntimeException(
                'This assignment has already been processed or you no longer own it. Please refresh the page.'
            );
        }

        // 3. Resolve Admin role
        $adminRole = $this->pdo->query(
            "SELECT id FROM roles WHERE name = 'Admin' AND is_active = 1 AND is_deleted = 0 LIMIT 1"
        )->fetch();
        if (!$adminRole) {
            throw new RuntimeException('Admin role not found.');
        }
        $adminRoleId = (int) $adminRole['id'];

        // 4. New PENDING assignment for Admin — fresh slate, no previous owner
        $this->pdo->prepare("
            INSERT INTO document_assignments (
                document_id, assigned_to_role_id, phase,
                assigned_by, decision, received_at,
                accepted_by, assigned_to_user_id
            ) VALUES (?, ?, 'ADMIN', ?, 'PENDING', NOW(), NULL, NULL)
        ")->execute([$documentId, $adminRoleId, $userId]);

        // 5. Restore document phase / owner
        $this->pdo->prepare("
            UPDATE documents
            SET current_phase         = 'ADMIN',
                current_owner_user_id = NULL,
                updated_by            = ?
            WHERE id = ?
        ")->execute([$userId, $documentId]);

        // 6. Route record for the return
        $this->pdo->prepare("
            INSERT INTO document_routes (
                document_id, from_phase, to_phase,
                routed_by, routed_to_role_id, remarks
            ) VALUES (?, 'COMMITTEE', 'ADMIN', ?, ?, ?)
        ")->execute([
            $documentId,
            $userId,
            $adminRoleId,
            'Returned by Committee to Admin: ' . $remarks,
        ]);

        // 7. COMMITTEE_RETURNED_TO_ADMIN event (requires migration 051)
        $this->pdo->prepare("
            INSERT INTO document_events (
                document_id, event_type, phase, performed_by,
                to_status_id, remarks, metadata
            ) VALUES (?, 'COMMITTEE_RETURNED_TO_ADMIN', 'ADMIN', ?, ?, ?, ?)
        ")->execute([
            $documentId,
            $userId,
            $currentStatusId,
            'Document returned to Admin for re-routing.',
            json_encode([
                'return_reason' => $remarks,
                'ip_address'    => client_ip(),
            ]),
        ]);

        // audit_log() deliberately omitted (open transaction) — process() writes after commit.

        $createdBy = (int) $document['created_by'];
        return [
            'createdBy'        => $createdBy,
            'adminRoleId'      => $adminRoleId,
            'documentId'       => $documentId,
            'userId'           => $userId,
            'trackingNumber'   => $document['tracking_number'],
            'remarks'          => $remarks,
            'auditData'        => [
                'action'        => 'committee_returned_to_admin',
                'assignment_id' => $assignmentId,
                'document_id'   => $documentId,
                'accepted_by'   => $assignment['accepted_by'],
                'returned_by'   => $userId,
                'return_reason' => mb_substr($remarks, 0, 200),
            ],
            'auditDescription' => "Committee returned document ID {$documentId} to Admin",
        ];
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /**
     * Proceed to Endorsement — marks the document as REFERRED.
     *
     * Only the user who accepted the assignment may call this action.
     * Ownership is re-verified inside process() before dispatch here.
     *
     * What this does inside the transaction:
     *   1. Guard against duplicate endorsement (committee_cycles with
     *      completed_at IS NOT NULL already exists for this document).
     *   2. Complete the current ACCEPTED Committee assignment
     *      (decision = COMPLETED, completed_at = NOW()).
     *   3. Update the document's current_status_id to 'Referred'.
     *      The current_phase stays 'COMMITTEE' — the document remains in the
     *      Committee phase but its status now reflects the endorsed state.
     *   4. Create (or complete) a committee_cycles row to record the cycle.
     *   5. Insert a COMMITTEE_ENDORSED_REFERRED document_event.
     *   6. Insert a document_routes record (COMMITTEE → COMMITTEE, same phase)
     *      for the audit trail.
     *
     * Returns an array of audit data written after commit by process().
     *
     * NOTE: audit_log() is deliberately omitted here — runs inside an open
     * transaction. process() writes the audit entry after commit.
     *
     * FUTURE PHASE HOOK: After this action succeeds the document will appear
     * in the Referred Documents list. Phase 2 will allow the Committee user
     * to endorse the referred document to one or more Opinion Offices.
     */
    private function doEndorseReferred(
        int    $documentId,
        int    $assignmentId,
        array  $assignment,
        array  $document,
        int    $userId,
        int    $currentStatusId,
        string $remarks
    ): array {
        if ($remarks === '') {
            throw new InvalidArgumentException('Remarks are required when proceeding to endorsement.');
        }

        $referredStatusId = (int) $this->requireDocumentStatus('Referred')['id'];

        // 1. Guard: reject if a completed endorsement cycle already exists
        $dupStmt = $this->pdo->prepare("
            SELECT id FROM committee_cycles
            WHERE document_id   = ?
              AND completed_at  IS NOT NULL
            LIMIT 1
        ");
        $dupStmt->execute([$documentId]);
        if ($dupStmt->fetch()) {
            throw new RuntimeException(
                'This document has already been endorsed (Referred). Duplicate endorsement is not allowed.'
            );
        }

        // 2. Complete the ACCEPTED assignment (owned by this user)
        $completeStmt = $this->pdo->prepare("
            UPDATE document_assignments
            SET decision     = 'COMPLETED',
                completed_at = NOW(),
                remarks      = ?
            WHERE id           = ?
              AND decision     = 'ACCEPTED'
              AND completed_at IS NULL
              AND (accepted_by = ? OR assigned_to_user_id = ?)
        ");
        $completeStmt->execute([$remarks, $assignmentId, $userId, $userId]);

        if ($completeStmt->rowCount() === 0) {
            throw new RuntimeException(
                'This assignment could not be completed. It may have been modified by another process. Please refresh the page.'
            );
        }

        // 3. Update document status to Referred
        $this->pdo->prepare("
            UPDATE documents
            SET current_status_id = ?,
                updated_by        = ?
            WHERE id = ?
        ")->execute([$referredStatusId, $userId, $documentId]);

        // 4. Create the committee_cycles row
        //    cycle_number = MAX(cycle_number) + 1 for this document (or 1 if none)
        $cycleNumStmt = $this->pdo->prepare("
            SELECT COALESCE(MAX(cycle_number), 0) + 1 AS next_num
            FROM committee_cycles
            WHERE document_id = ?
        ");
        $cycleNumStmt->execute([$documentId]);
        $cycleNumber = (int) $cycleNumStmt->fetchColumn();

        $this->pdo->prepare("
            INSERT INTO committee_cycles (
                document_id, cycle_number,
                referred_by, accepted_by,
                decision, remarks,
                started_at, completed_at
            ) VALUES (?, ?, ?, ?, 'ACCEPTED', ?, NOW(), NOW())
        ")->execute([
            $documentId,
            $cycleNumber,
            $userId,   // referred_by — user who performed the endorsement
            $userId,   // accepted_by — same user (they accepted the assignment)
            $remarks,
        ]);

        // 5. COMMITTEE_ENDORSED_REFERRED workflow event
        $uStmt = $this->pdo->prepare("SELECT username FROM user_accounts WHERE id = ? LIMIT 1");
        $uStmt->execute([$userId]);
        $username = (string) ($uStmt->fetchColumn() ?: '');

        $this->pdo->prepare("
            INSERT INTO document_events (
                document_id, event_type, phase, performed_by,
                from_status_id, to_status_id, remarks, metadata
            ) VALUES (?, 'COMMITTEE_ENDORSED_REFERRED', 'COMMITTEE', ?, ?, ?, ?, ?)
        ")->execute([
            $documentId,
            $userId,
            $currentStatusId,
            $referredStatusId,
            $remarks,
            json_encode([
                'cycle_number'         => $cycleNumber,
                'endorsed_by'          => $userId,
                'endorsed_by_username' => $username,
                'assignment_id'        => $assignmentId,
                'ip_address'           => client_ip(),
                'user_agent'           => client_user_agent(),
                // FUTURE PHASE: opinion_office_ids will be populated here
                'for_opinion_offices'  => [],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        // 6. Route record — same phase transition (COMMITTEE → COMMITTEE)
        //    Represents the internal workflow step from inbox to referred.
        $committeeRoleId = (int) ($assignment['assigned_to_role_id'] ?? 0);
        $this->pdo->prepare("
            INSERT INTO document_routes (
                document_id, from_phase, to_phase,
                routed_by, routed_to_role_id, remarks
            ) VALUES (?, 'COMMITTEE', 'COMMITTEE', ?, ?, ?)
        ")->execute([
            $documentId,
            $userId,
            $committeeRoleId ?: null,
            'Endorsed as Referred by Committee: ' . $remarks,
        ]);

        // audit_log() deliberately omitted (open transaction) — process() writes after commit.

        return [
            'auditData' => [
                'action'         => 'committee_endorsed_referred',
                'assignment_id'  => $assignmentId,
                'document_id'    => $documentId,
                'cycle_number'   => $cycleNumber,
                'endorsed_by'    => $userId,
                'endorsed_by_username' => $username,
                'remarks'        => mb_substr($remarks, 0, 200),
                'status_changed_to' => "Referred (id={$referredStatusId})",
            ],
            'auditDescription' => "Committee endorsed document ID {$documentId} as Referred (cycle {$cycleNumber}, user: {$username})",
        ];
    }

    // =========================================================================
    // Communication workflow actions
    // =========================================================================

    /**
     * Proceed to Communications — hand a Communication document over to the
     * EXISTING Committee Communications workflow.
     *
     * This deliberately reuses committee_communications (and the exact status /
     * event written by CommitteeCommunicationsController::store()) instead of
     * opening a parallel workflow. The document is then completed out of the
     * Committee Inbox while remaining in the COMMITTEE phase, exactly like the
     * rest of the Communications workflow.
     *
     * Atomicity / duplicate protection:
     *   • Runs inside the caller's transaction — assignment, document status,
     *     route entry, workflow event and communication record all commit or
     *     roll back together.
     *   • committee_communications.document_id is UNIQUE (migration 061).
     *   • A pre-check rejects the action when a record already exists, and the
     *     assignment UPDATE is guarded by decision = 'ACCEPTED' AND
     *     completed_at IS NULL, so a duplicated (double) submission fails
     *     loudly instead of creating a second record.
     *
     * NOTE: audit_log() is deliberately omitted here — runs inside an open
     * transaction. process() writes the audit entry after commit.
     *
     * @return array{commId:int, auditData:array, auditDescription:string}
     */
    private function doProceedToCommunications(
        int    $documentId,
        int    $assignmentId,
        array  $assignment,
        array  $document,
        int    $userId,
        int    $currentStatusId,
        string $remarks
    ): array {
        // 1. Duplicate guard — never create a second communication record.
        $dupStmt = $this->pdo->prepare(
            "SELECT id FROM committee_communications WHERE document_id = ? LIMIT 1"
        );
        $dupStmt->execute([$documentId]);
        if ($dupStmt->fetch()) {
            throw new RuntimeException(
                'A Communication record already exists for this document. Open it from the Committee Communications page instead.'
            );
        }

        // 2. Resolve the status the Communications workflow starts with.
        $inProgressStatus = $this->requireDocumentStatus('Communication In Progress');
        $commStatusId     = (int) $inProgressStatus['id'];

        // 3. Derive the communication details from the source document.
        $subject = trim((string) ($document['subject_matter'] ?? ''));
        if ($subject === '') {
            $subject = 'Communication — ' . (string) ($document['tracking_number'] ?? '');
        }
        $subject = mb_substr($subject, 0, 500);

        $senderDetails = $this->buildSenderDetails($document);

        // 4. Create the communication record (same table/columns as store()).
        $this->pdo->prepare("
            INSERT INTO committee_communications (
                document_id, date_logged, subject, sender_details, notes, assigned_by
            ) VALUES (?, CURDATE(), ?, ?, ?, ?)
        ")->execute([
            $documentId,
            $subject,
            $senderDetails,
            $remarks !== '' ? $remarks : null,
            $userId,
        ]);
        $commId = (int) $this->pdo->lastInsertId();

        // 5. Document status → "Communication In Progress". The phase stays
        //    COMMITTEE so the Communications workflow continues normally.
        $this->pdo->prepare(
            "UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?"
        )->execute([$commStatusId, $userId, $documentId]);

        // 6. Complete the Committee inbox assignment → removes it from the inbox.
        $completeStmt = $this->pdo->prepare("
            UPDATE document_assignments
            SET decision     = 'COMPLETED',
                completed_at = NOW(),
                remarks      = ?
            WHERE id           = ?
              AND decision     = 'ACCEPTED'
              AND completed_at IS NULL
              AND (accepted_by = ? OR assigned_to_user_id = ?)
        ");
        $completeStmt->execute([
            $remarks !== '' ? $remarks : 'Proceeded to Communications workflow.',
            $assignmentId,
            $userId,
            $userId,
        ]);

        if ($completeStmt->rowCount() === 0) {
            throw new RuntimeException(
                'This assignment has already been processed or you no longer own it. Please refresh the page.'
            );
        }

        // 7. Route record — the hand-off from the inbox to the Communications
        //    workflow is recorded (same phase, as the other Comm steps do).
        $committeeRoleId = (int) ($assignment['assigned_to_role_id'] ?? 0);
        $this->pdo->prepare("
            INSERT INTO document_routes (
                document_id, from_phase, to_phase,
                routed_by, routed_to_role_id, remarks
            ) VALUES (?, 'COMMITTEE', 'COMMITTEE', ?, ?, ?)
        ")->execute([
            $documentId,
            $userId,
            $committeeRoleId ?: null,
            'Proceeded to Committee Communications workflow.',
        ]);

        // 8. Workflow event — identical to the one store() writes.
        $uStmt = $this->pdo->prepare("SELECT username FROM user_accounts WHERE id = ? LIMIT 1");
        $uStmt->execute([$userId]);
        $username = (string) ($uStmt->fetchColumn() ?: '');

        $this->pdo->prepare("
            INSERT INTO document_events (
                document_id, event_type, phase, performed_by,
                from_status_id, to_status_id, remarks, metadata
            ) VALUES (?, 'COMMITTEE_COMMUNICATION_CREATED', 'COMMITTEE', ?, ?, ?, ?, ?)
        ")->execute([
            $documentId,
            $userId,
            $currentStatusId ?: null,
            $commStatusId,
            "Communication record opened: {$subject}",
            json_encode([
                'comm_id'       => $commId,
                'date_logged'   => date('Y-m-d'),
                'subject'       => mb_substr($subject, 0, 200),
                'source'        => 'committee_inbox',
                'assignment_id' => $assignmentId,
                'ip_address'    => client_ip(),
                'user_agent'    => client_user_agent(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        // audit_log() deliberately omitted (open transaction) — process() writes after commit.

        return [
            'commId'     => $commId,
            'auditData'  => [
                'action'                => 'committee_proceeded_to_communications',
                'comm_id'              => $commId,
                'document_id'          => $documentId,
                'assignment_id'        => $assignmentId,
                'proceeded_by'         => $userId,
                'proceeded_by_username'=> $username,
                'status_changed_to'    => 'Communication In Progress (id=' . $commStatusId . ')',
            ],
            'auditDescription' => "Committee opened Communication #{$commId} for document ID {$documentId} (user: {$username})",
        ];
    }

    /**
     * Proceed to Cases — docket a Complaint / Administrative Cases document and
     * hand it to the Committee Cases workflow.
     *
    * The case record is created with a NULL docket_number, blank nature_of_case,
     * and blank respondents. The committee user fills in all case details (including
     * the docket number) from the Committee Cases show page (Case Details Required
     * section) before they can add proceedings or set a final outcome.
     *
     * Steps (all inside the caller's transaction):
     *   1. Type guard — only Complaint / Administrative Cases documents.
     *   2. Duplicate guard — one case record per document.
    *   3. Insert the committee_cases row (all details blank; docket_number = NULL).
     *   4. Document status → "Case Docketed" (falls back to the current status
     *      when that status has not been seeded).
     *   5. Complete the Committee assignment → removes it from the Inbox.
     *   6. Record the COMMITTEE → COMMITTEE route and the workflow event.
     *
     * NOTE: audit_log() is deliberately omitted here — runs inside an open
     * transaction. process() writes the audit entry after commit.
     *
     * @return array{caseId:int, docketNumber:string, auditData:array, auditDescription:string}
     */
    private function doProceedToCases(
        int    $documentId,
        int    $assignmentId,
        array  $assignment,
        array  $document,
        int    $userId,
        int    $currentStatusId,
        string $remarks
    ): array {
        // 1. Type guard — never docket a non-cases document through this path.
        $typeStmt = $this->pdo->prepare("
            SELECT dt.name
            FROM documents d
            LEFT JOIN document_types dt ON dt.id = d.document_type_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $typeStmt->execute([$documentId]);
        $documentTypeName = (string) ($typeStmt->fetchColumn() ?: '');

        if (!in_array($documentTypeName, self::CASES_TYPES, true)) {
            throw new RuntimeException(
                'Only Complaint and Administrative Cases documents may proceed to the Cases workflow.'
            );
        }

        // 2. Duplicate guard — never create a second case record.
        $dupStmt = $this->pdo->prepare(
            "SELECT id FROM committee_cases WHERE document_id = ? LIMIT 1"
        );
        $dupStmt->execute([$documentId]);
        if ($dupStmt->fetch()) {
            throw new RuntimeException(
                'A case record already exists for this document. Open it from the Committee Cases page instead.'
            );
        }

        // 3. Create the case record with a NULL docket_number placeholder.
        //    The committee user will supply the actual docket number from the
        //    Case Details Required section of the Committee Cases show page
        //    (CommitteeCasesController::detailsStore()).  Nature of case /
        //    complainant / respondents are also left blank on purpose.
        $this->pdo->prepare("
            INSERT INTO committee_cases (
                document_id, docket_year, docket_sequence, docket_number,
                date_assigned, nature_of_case, complainant_details,
                complainant_municipality, respondents, assigned_by
            ) VALUES (?, NULL, NULL, NULL, NULL, '', '', NULL, '', ?)
        ")->execute([
            $documentId,
            $userId,
        ]);

        $caseId = (int) $this->pdo->lastInsertId();

        // Docket number is blank; the user will fill it in from the Cases page.
        $docketNumber = '';

        // 5. Document status → "Case Docketed". If that status has not been
        //    seeded the current status is kept — the Committee Inbox still
        //    excludes the document because a committee_cases row now exists.
        $docketedStatusStmt = $this->pdo->prepare("
            SELECT id FROM document_statuses
            WHERE name = 'Case Docketed' AND is_active = 1 AND is_deleted = 0
            LIMIT 1
        ");
        $docketedStatusStmt->execute();
        $docketedStatusId = (int) $docketedStatusStmt->fetchColumn();

        $caseStatusId = $docketedStatusId > 0 ? $docketedStatusId : $currentStatusId;

        if ($caseStatusId > 0) {
            $this->pdo->prepare(
                "UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?"
            )->execute([$caseStatusId, $userId, $documentId]);
        }

        // 6. Complete the Committee inbox assignment → removes it from the inbox.
        $completeStmt = $this->pdo->prepare("
            UPDATE document_assignments
            SET decision     = 'COMPLETED',
                completed_at = NOW(),
                remarks      = ?
            WHERE id           = ?
              AND decision     = 'ACCEPTED'
              AND completed_at IS NULL
              AND (accepted_by = ? OR assigned_to_user_id = ?)
        ");
        $completeStmt->execute([
            $remarks !== '' ? $remarks : 'Proceeded to Committee Cases workflow.',
            $assignmentId,
            $userId,
            $userId,
        ]);

        if ($completeStmt->rowCount() === 0) {
            throw new RuntimeException(
                'This assignment has already been processed or you no longer own it. Please refresh the page.'
            );
        }

        // 7. Route record — the hand-off from the inbox to the Cases workflow.
        $committeeRoleId = (int) ($assignment['assigned_to_role_id'] ?? 0);
        $this->pdo->prepare("
            INSERT INTO document_routes (
                document_id, from_phase, to_phase,
                routed_by, routed_to_role_id, remarks
            ) VALUES (?, 'COMMITTEE', 'COMMITTEE', ?, ?, ?)
        ")->execute([
            $documentId,
            $userId,
            $committeeRoleId ?: null,
            'Proceeded to Committee Cases workflow.',
        ]);

        // 8. Workflow event — same event type the Cases docketing writes, so the
        //    document timeline stays consistent with cases created before this
        //    change. The docket_number is NULL at this point; it will be filled
        //    in by the committee user from the Case Details Required section.
        $uStmt = $this->pdo->prepare("SELECT username FROM user_accounts WHERE id = ? LIMIT 1");
        $uStmt->execute([$userId]);
        $username = (string) ($uStmt->fetchColumn() ?: '');

        $this->pdo->prepare("
            INSERT INTO document_events (
                document_id, event_type, phase, performed_by,
                from_status_id, to_status_id, remarks, metadata
            ) VALUES (?, 'COMMITTEE_CASE_CREATED', 'COMMITTEE', ?, ?, ?, ?, ?)
        ")->execute([
            $documentId,
            $userId,
            $currentStatusId ?: null,
            $caseStatusId ?: null,
            'Proceeded to Committee Cases. Docket number to be assigned.',
            json_encode([
                'case_id'       => $caseId,
                'docket_number' => $docketNumber,
                'source'        => 'committee_inbox',
                'assignment_id' => $assignmentId,
                'ip_address'    => client_ip(),
                'user_agent'    => client_user_agent(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        // audit_log() deliberately omitted (open transaction) — process() writes after commit.

        return [
            'caseId'       => $caseId,
            'docketNumber' => '',   // blank — user enters docket number from the Cases page
            'auditData'    => [
                'action'                => 'committee_proceeded_to_cases',
                'case_id'               => $caseId,
                'document_id'           => $documentId,
                'assignment_id'         => $assignmentId,
                'docket_number'         => '',   // to be filled in by the user
                'proceeded_by'          => $userId,
                'proceeded_by_username' => $username,
                'status_changed_to'     => 'Case Docketed (id=' . $caseStatusId . ')',
            ],
            'auditDescription' => "Committee proceeded to cases for document ID {$documentId} (user: {$username}). Docket number to be assigned.",
        ];
    }

    /**
     * Return a Communication document to its ACTUAL origin.
     *
     * Unlike doReturnToAdmin() — which always targets Admin — the destination
     * here is resolved from the document's own inbound routing history
     * (see resolveOrigin()). Admin is used ONLY when Admin really was the
     * sender; otherwise the action fails with a clear error instead of
     * silently mis-routing the document.
     *
     * What this does inside the transaction:
     *   1. Snapshot the document revision.
     *   2. Mark the Committee assignment DECLINED / completed (preserving
     *      accepted_by / accepted_at for history).
     *   3. Insert a fresh PENDING assignment for the origin role (+ user when
     *      the origin can be attributed to an active account).
     *   4. Restore documents.current_phase / current_status_id to the origin.
     *   5. Insert a document_routes record COMMITTEE → origin.
     *   6. Insert a COMMITTEE_RETURNED_TO_ORIGIN document_event.
     *
     * NOTE: audit_log() is deliberately omitted here — runs inside an open
     * transaction. process() writes the audit entry after commit.
     *
     * @return array Notification data sent after commit.
     */
    private function doReturnToOrigin(
        int    $documentId,
        int    $assignmentId,
        array  $assignment,
        array  $document,
        int    $userId,
        int    $currentStatusId,
        string $remarks
    ): array {
        if ($remarks === '') {
            throw new InvalidArgumentException('A reason is required when returning this document.');
        }

        // 1. Resolve the genuine origin — never assume Admin.
        [$originPhase, $originUserId] = $this->resolveOrigin($documentId);

        $originRoleName = self::PHASE_ROLE_MAP[$originPhase];
        $originLabel    = self::PHASE_LABELS[$originPhase] ?? $originPhase;

        $roleStmt = $this->pdo->prepare(
            "SELECT id FROM roles WHERE name = ? AND is_active = 1 AND is_deleted = 0 LIMIT 1"
        );
        $roleStmt->execute([$originRoleName]);
        $originRoleId = (int) ($roleStmt->fetchColumn() ?: 0);

        if ($originRoleId <= 0) {
            throw new RuntimeException(
                "The {$originLabel} role could not be resolved. Unable to return this document."
            );
        }

        // 2. Snapshot the revision before the return.
        $revNum    = $this->docService->nextRevisionNumber($documentId);
        $changeWhy = 'Document returned to ' . $originLabel . ' by Committee — snapshot before return';

        $this->pdo->prepare("
            INSERT INTO document_revisions (
                document_id, revision_number, changed_by, phase,
                subject_matter, document_type_id, date_received, time_received,
                source_type_id, source_snapshot, remarks, change_reason
            ) VALUES (?, ?, ?, 'COMMITTEE', ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $documentId,
            $revNum,
            $userId,
            $document['subject_matter'],
            $document['document_type_id'],
            $document['date_received'],
            $document['time_received'],
            $document['source_type_id'],
            json_encode([
                'external_office_id'    => $document['external_office_id'],
                'hospital_id'           => $document['hospital_id'],
                'municipality_id'       => $document['municipality_id'],
                'source_name'           => $document['source_name'],
                'source_contact_number' => $document['source_contact_number'],
                'source_address'        => $document['source_address'],
                'source_liaison_name'   => $document['source_liaison_name'],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $document['remarks'],
            $changeWhy,
        ]);

        // 3. Decline the Committee assignment — accepted_by / accepted_at are
        //    preserved (NOT cleared) so history retains who had the document.
        $declineStmt = $this->pdo->prepare("
            UPDATE document_assignments
            SET decision       = 'DECLINED',
                declined_at    = NOW(),
                completed_at   = NOW(),
                decline_reason = ?,
                remarks        = ?
            WHERE id           = ?
              AND decision     = 'ACCEPTED'
              AND completed_at IS NULL
              AND (accepted_by = ? OR assigned_to_user_id = ?)
        ");
        $declineStmt->execute([$remarks, $remarks, $assignmentId, $userId, $userId]);

        if ($declineStmt->rowCount() === 0) {
            throw new RuntimeException(
                'This assignment has already been processed or you no longer own it. Please refresh the page.'
            );
        }

        // 4. Fresh PENDING assignment in the origin phase.
        $this->pdo->prepare("
            INSERT INTO document_assignments (
                document_id, assigned_to_role_id, phase,
                assigned_by, decision, received_at,
                accepted_by, assigned_to_user_id
            ) VALUES (?, ?, ?, ?, 'PENDING', NOW(), NULL, ?)
        ")->execute([
            $documentId,
            $originRoleId,
            $originPhase,
            $userId,
            $originUserId > 0 ? $originUserId : null,
        ]);

        // 5. Move the document back to the origin phase / status.
        $returnStatusName = self::RETURN_STATUS_BY_PHASE[$originPhase] ?? 'Pending';
        $returnStatus     = $this->requireDocumentStatus($returnStatusName);

        $this->pdo->prepare("
            UPDATE documents
            SET current_phase         = ?,
                current_status_id     = ?,
                current_owner_user_id = NULL,
                updated_by            = ?
            WHERE id = ?
        ")->execute([$originPhase, (int) $returnStatus['id'], $userId, $documentId]);

        // 6. Route record for the return.
        $this->pdo->prepare("
            INSERT INTO document_routes (
                document_id, from_phase, to_phase, routed_by,
                routed_to_role_id, routed_to_user_id, remarks
            ) VALUES (?, 'COMMITTEE', ?, ?, ?, ?, ?)
        ")->execute([
            $documentId,
            $originPhase,
            $userId,
            $originRoleId,
            $originUserId > 0 ? $originUserId : null,
            'Returned by Committee to ' . $originLabel . ': ' . $remarks,
        ]);

        // 7. COMMITTEE_RETURNED_TO_ORIGIN event (requires migration 076).
        $this->pdo->prepare("
            INSERT INTO document_events (
                document_id, event_type, phase, performed_by,
                to_status_id, remarks, metadata
            ) VALUES (?, 'COMMITTEE_RETURNED_TO_ORIGIN', ?, ?, ?, ?, ?)
        ")->execute([
            $documentId,
            $originPhase,
            $userId,
            (int) $returnStatus['id'],
            'Document returned to ' . $originLabel . ' for re-routing.',
            json_encode([
                'return_reason'  => $remarks,
                'origin_phase'   => $originPhase,
                'origin_role_id' => $originRoleId,
                'origin_user_id' => $originUserId > 0 ? $originUserId : null,
                'assignment_id'  => $assignmentId,
                'ip_address'     => client_ip(),
            ]),
        ]);

        // audit_log() deliberately omitted (open transaction) — process() writes after commit.

        return [
            'createdBy'      => (int) $document['created_by'],
            'originRoleId'   => $originRoleId,
            'originUserId'   => $originUserId,
            'originPhase'    => $originPhase,
            'originLabel'    => $originLabel,
            'inboxUrl'       => self::PHASE_INBOX_URL[$originPhase] ?? '/committee/inbox/show?id=',
            'documentId'     => $documentId,
            'userId'         => $userId,
            'trackingNumber' => $document['tracking_number'],
            'remarks'        => $remarks,
            'auditData'      => [
                'action'         => 'committee_returned_to_origin',
                'assignment_id'  => $assignmentId,
                'document_id'    => $documentId,
                'origin_phase'   => $originPhase,
                'origin_role_id' => $originRoleId,
                'origin_user_id' => $originUserId > 0 ? $originUserId : null,
                'accepted_by'    => $assignment['accepted_by'],
                'returned_by'    => $userId,
                'return_reason'  => mb_substr($remarks, 0, 200),
            ],
            'auditDescription' => "Committee returned document ID {$documentId} to {$originLabel}",
        ];
    }

    /**
     * Determine the genuine origin of a document sitting in the Committee inbox.
     *
     * Resolution order:
     *   1. The latest inbound document_routes row that brought the document
     *      INTO Committee from another phase — its from_phase is the origin.
     *   2. The last document_assignments row whose phase is not COMMITTEE —
     *      its phase is the origin.
     *
     * A user is only attributed when the origin resolves to a real, still-active
     * account; otherwise the return is role-level. When the origin cannot be
     * determined a RuntimeException is thrown — the document is NEVER silently
     * returned to Admin unless Admin really was the sender.
     *
     * @return array{0:string,1:int}  [originPhase, originUserId (0 = role-level)]
     */
    private function resolveOrigin(int $documentId): array
    {
        $phase  = null;
        $userId = 0;

        // 1. Latest inbound route that brought the document into Committee.
        $routeStmt = $this->pdo->prepare("
            SELECT from_phase, routed_by
            FROM document_routes
            WHERE document_id = ?
              AND to_phase    = 'COMMITTEE'
              AND from_phase <> 'COMMITTEE'
            ORDER BY created_at DESC, id DESC
            LIMIT 1
        ");
        $routeStmt->execute([$documentId]);
        $route = $routeStmt->fetch();

        if ($route && isset(self::PHASE_ROLE_MAP[$route['from_phase']])) {
            $phase  = (string) $route['from_phase'];
            $userId = (int) ($route['routed_by'] ?? 0);
        } else {
            // 2. Fall back to the last non-Committee assignment phase.
            $assignStmt = $this->pdo->prepare("
                SELECT phase, accepted_by, assigned_to_user_id
                FROM document_assignments
                WHERE document_id = ?
                  AND phase      <> 'COMMITTEE'
                ORDER BY created_at DESC, id DESC
                LIMIT 1
            ");
            $assignStmt->execute([$documentId]);
            $prev = $assignStmt->fetch();

            if ($prev && isset(self::PHASE_ROLE_MAP[$prev['phase']])) {
                $phase  = (string) $prev['phase'];
                $userId = (int) ($prev['assigned_to_user_id'] ?: ($prev['accepted_by'] ?: 0));
            }
        }

        if ($phase === null) {
            throw new RuntimeException(
                'The originating office for this document could not be determined from its routing history, '
                . 'so it cannot be returned. Please coordinate with the System Administrator.'
            );
        }

        // Only attribute the return to a user who can actually receive it.
        if ($userId > 0) {
            $userStmt = $this->pdo->prepare(
                "SELECT id FROM user_accounts
                 WHERE id = ? AND status = 'active' AND is_deleted = 0
                 LIMIT 1"
            );
            $userStmt->execute([$userId]);
            if (!$userStmt->fetch()) {
                $userId = 0;
            }
        }

        return [$phase, $userId];
    }

    /** Build the sender details shown on the Communication record. */
    private function buildSenderDetails(array $document): string
    {
        $parts = [];
        foreach (['source_name', 'source_liaison_name', 'source_contact_number', 'source_address'] as $key) {
            $value = trim((string) ($document[$key] ?? ''));
            if ($value !== '') {
                $parts[] = $value;
            }
        }

        $details = implode(' — ', $parts);
        if ($details === '') {
            $details = 'Origin details not recorded on the source document.';
        }

        return mb_substr($details, 0, 5000);
    }

    /** Resolve a document_statuses row by name; throws RuntimeException if missing. */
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
                "Required document status \"{$name}\" not found. " .
                'Please run the latest migrations to seed it.'
            );
        }

        return $row;
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /** Require and return the Committee role ID; redirect if not found. */
    private function requireCommitteeRoleId(): int
    {
        $stmt = $this->pdo->query(
            "SELECT id FROM roles WHERE name = 'Committee' AND is_active = 1 AND is_deleted = 0 LIMIT 1"
        );
        $row = $stmt->fetch();
        if (!$row) {
            flash_set('error', 'Committee role not found. Please contact the system administrator.');
            redirect('dashboard');
        }
        return (int) $row['id'];
    }

    /** Human-readable label for an action key. */
    private function actionLabel(string $action): string
    {
        return match ($action) {
            'accept'                    => 'Accepted',
            'noted'                     => 'Marked as Noted',
            'return_to_admin'           => 'Returned to Admin',
            'endorse'                   => 'Proceeded to Endorsement (Referred)',
            'proceed_to_communications' => 'Proceeded to Communications',
            'proceed_to_cases'          => 'Proceeded to Cases',
            'return_to_origin'          => 'Returned to originating office',
            default                     => $action,
        };
    }
}
