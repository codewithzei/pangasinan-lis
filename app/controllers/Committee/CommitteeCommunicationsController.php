<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/DocumentService.php';
require_once __DIR__ . '/../../services/DocumentWorkflowDetailsService.php';

/**
 * CommitteeCommunicationsController
 *
 * Handles the Communications sub-workflow for documents whose document type
 * is "Communication".
 *
 * ROUTE MAP
 * ─────────────────────────────────────────────────────────────────────────────
 *  GET  committee/communications/create?document_id={id}  create()       — form
 *  POST committee/communications/create                   store()        — persist
 *  GET  committee/communications/show?id={comm_id}        show()         — detail
 *  GET  committee/communications/agenda?id={comm_id}      agendaShow()   — agenda form
 *  POST committee/communications/agenda                   agendaStore()  — save agenda
 *  GET  committee/communications/hearing?id={comm_id}     hearingShow()  — hearing form
 *  POST committee/communications/hearing                  hearingStore() — save hearing
 *  GET  committee/communications/report?id={comm_id}      reportShow()   — report form
 *  POST committee/communications/report                   reportStore()  — save report
 *
 * AUTHORIZATION
 * ─────────────────────────────────────────────────────────────────────────────
 *  • All routes: AuthMiddleware + RoleMiddleware (Committee / Super Admin).
 *  • create() / store(): The user must have an ACCEPTED Committee assignment
 *    for the document. Checked via requireEligibleOwnedDocument().
 *  • All subsequent steps: verified via requireCommOwnership() — only the user
 *    who created the communication record (assigned_by) may progress it.
 *  • Server-side re-checks on every write. Client input never trusted.
 *
 * ELIGIBLE DOCUMENT TYPE
 * ─────────────────────────────────────────────────────────────────────────────
 *  Documents with document_types.name = 'Communication' or
 *  'Motion for Reconsideration' are eligible for this workflow.
 *  Motion for Reconsideration skips agenda scheduling and hearings and proceeds
 *  directly to the Committee Report while retaining its mandatory case link.
 *
 * WORKFLOW STEPS
 * ─────────────────────────────────────────────────────────────────────────────
 *  1. Create communication record   → status: "Communication In Progress"
 *  2. Schedule agenda (Communication only)
 *  3. Record hearing outcome (Communication only)
 *  4. Create committee report       → directly for Motion for Reconsideration;
 *                                     from Committee Hearings for Communication
 *  5. Return to Plenary             → handled by CommitteeReportsController
 *
 * DUPLICATE PREVENTION
 * ─────────────────────────────────────────────────────────────────────────────
 *  committee_communications.document_id has a UNIQUE constraint (migration 061)
 *  so the database will reject a second INSERT. The controller also checks in
 *  create() / store() so the user gets a friendly redirect rather than a DB error.
 */
class CommitteeCommunicationsController
{
    protected PDO             $pdo;
    protected DocumentService $docService;

    /** Document type names eligible for this (Communications) workflow. */
    private const ELIGIBLE_TYPE = 'Communication';

    /**
     * Document type names that follow the Communications workflow.
     * Motion for Reconsideration documents follow the same workflow as
     * Communications while retaining their linked finalized case record.
     */
    private const ELIGIBLE_TYPES = ['Communication', 'Motion for Reconsideration'];

    public function __construct()
    {
        $database         = new Database();
        $this->pdo        = $database->connect();
        $this->docService = new DocumentService();
    }

    // =========================================================================
    // 0. Index — listing page  GET committee/communications
    // =========================================================================

    public function index(): void
    {
        $userId = $this->requireAuth();

        // Filters
        $search = trim($_GET['search'] ?? '');
        $tab = (string) ($_GET['tab'] ?? 'active');
        if (!in_array($tab, ['active', 'completed_terminated'], true)) {
            $tab = 'active';
        }

        $status = max(0, (int) ($_GET['status'] ?? 0));
        $tabCondition = $tab === 'completed_terminated'
            ? "ch.outcome = 'COMPLETED_TERMINATED'"
            : 'ch.outcome IS NULL';

        $statusOptionsStmt = $this->pdo->prepare("
            SELECT DISTINCT ds.id, ds.name
            FROM committee_communications cc
            INNER JOIN documents d ON cc.document_id = d.id
            LEFT JOIN committee_hearings ch
                ON ch.id = COALESCE(
                    cc.hearing_id,
                    (SELECT MAX(ch2.id)
                     FROM committee_hearings ch2
                     WHERE ch2.document_id = cc.document_id)
                )
            INNER JOIN document_statuses ds ON d.current_status_id = ds.id
            WHERE cc.assigned_by = ?
              AND {$tabCondition}
            ORDER BY ds.name
        ");
        $statusOptionsStmt->execute([$userId]);
        $statusOptions = array_map(
            static fn(array $option): array => [
                'id' => (int) $option['id'],
                'name' => (string) $option['name'],
            ],
            $statusOptionsStmt->fetchAll(PDO::FETCH_ASSOC)
        );
        if (!in_array($status, array_column($statusOptions, 'id'), true)) {
            $status = 0;
        }

        // Pagination
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;
        $offset  = ($page - 1) * $perPage;

        // Only show communications created by the current user.
        $where  = ['cc.assigned_by = ?'];
        $params = [$userId];

        // Recorded hearing outcomes continue in Hearings, except for
        // Completed/Terminated records which remain available in their tab.
        $where[] = $tabCondition;

        if ($search !== '') {
            $where[]  = '(d.tracking_number LIKE ? OR cc.subject LIKE ? OR cc.sender_details LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        if ($status > 0) {
            $where[] = 'd.current_status_id = ?';
            $params[] = $status;
        }

        $whereClause = implode(' AND ', $where);

        // Total count for pagination
        $countStmt = $this->pdo->prepare("
            SELECT COUNT(*) AS total
            FROM committee_communications cc
            INNER JOIN documents d ON cc.document_id = d.id
            LEFT JOIN committee_hearings ch
                ON ch.id = COALESCE(
                    cc.hearing_id,
                    (SELECT MAX(ch2.id)
                     FROM committee_hearings ch2
                     WHERE ch2.document_id = cc.document_id)
                )
            WHERE {$whereClause}
        ");
        $countStmt->execute($params);
        $total      = (int) $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        $totalPages = max(1, (int) ceil($total / $perPage));

        // Fetch page — include workflow progress indicators
        $listStmt = $this->pdo->prepare("
            SELECT
                cc.id,
                cc.document_id,
                cc.date_logged,
                cc.subject,
                cc.agenda_id,
                COALESCE(cc.hearing_id, ch.id) AS hearing_id,
                ch.outcome AS hearing_outcome,
                cc.report_id,
                cc.created_at,
                d.tracking_number,
                d.subject_matter,
                dt.name           AS document_type_name,
                dt.badge_color    AS document_type_badge_color,
                ds.name           AS status,
                ds.badge_color    AS status_badge_color
            FROM committee_communications cc
            INNER JOIN documents         d  ON cc.document_id        = d.id
            LEFT JOIN committee_hearings ch
                ON ch.id = COALESCE(
                    cc.hearing_id,
                    (SELECT MAX(ch2.id)
                     FROM committee_hearings ch2
                     WHERE ch2.document_id = cc.document_id)
                )
            LEFT  JOIN document_types    dt ON d.document_type_id    = dt.id
            LEFT  JOIN document_statuses ds ON d.current_status_id   = ds.id
            WHERE {$whereClause}
            ORDER BY cc.created_at DESC, cc.id DESC
            LIMIT ? OFFSET ?
        ");
        $listStmt->execute([...$params, $perPage, $offset]);
        $communications = $listStmt->fetchAll(PDO::FETCH_ASSOC);

        $tabCountsStmt = $this->pdo->prepare("
            SELECT
                SUM(CASE WHEN ch.outcome IS NULL THEN 1 ELSE 0 END) AS active_count,
                SUM(CASE WHEN ch.outcome = 'COMPLETED_TERMINATED' THEN 1 ELSE 0 END) AS completed_terminated_count
            FROM committee_communications cc
            INNER JOIN documents d ON cc.document_id = d.id
            LEFT JOIN committee_hearings ch
                ON ch.id = COALESCE(
                    cc.hearing_id,
                    (SELECT MAX(ch2.id)
                     FROM committee_hearings ch2
                     WHERE ch2.document_id = cc.document_id)
                )
            WHERE cc.assigned_by = ?
              AND (? = '' OR d.tracking_number LIKE ? OR cc.subject LIKE ? OR cc.sender_details LIKE ?)
        ");
        $searchLike = $search !== '' ? "%{$search}%" : '';
        $tabCountsStmt->execute([$userId, $search, $searchLike, $searchLike, $searchLike]);
        $tabCounts = $tabCountsStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $tabCounts = [
            'active' => (int) ($tabCounts['active_count'] ?? 0),
            'completed_terminated' => (int) ($tabCounts['completed_terminated_count'] ?? 0),
        ];

        // Summary stat — total communications created by this user
        $statsStmt = $this->pdo->prepare("
            SELECT COUNT(*) AS total_communications
            FROM committee_communications
            WHERE assigned_by = ?
        ");
        $statsStmt->execute([$userId]);
        $totalCommunications = (int) $statsStmt->fetch(PDO::FETCH_ASSOC)['total_communications'];

        $pageTitle = 'Committee Communications';
        require __DIR__ . '/../../../resources/views/committee/communications/index.php';
    }

    // =========================================================================
    // 1. Create — show form  GET committee/communications/create?document_id={id}
    // =========================================================================

    public function create(): void
    {
        $userId     = $this->requireAuth();
        $documentId = (int) ($_GET['document_id'] ?? 0);

        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('committee/inbox');
        }

        [$document, $assignment] = $this->requireEligibleOwnedDocument($documentId, $userId);

        // Guard: communication must not exist yet.
        if ($this->commExistsForDocument($documentId)) {
            $existing = $this->getCommByDocumentId($documentId);
            flash_set('error', 'A Communication record already exists for this document.');
            redirect($this->isMotionForReconsideration($document)
                ? 'committee/hearing?tab=approved'
                : 'committee/communications/show?id=' . (int) $existing['id']);
        }

        $old     = old_get();

        $pageTitle = 'Log Communication — ' . htmlspecialchars($document['tracking_number']);
        require __DIR__ . '/../../../resources/views/committee/communications/create.php';
    }

    // =========================================================================
    // 2. Store — persist new record  POST committee/communications/create
    // =========================================================================

    public function store(): void
    {
        $userId     = $this->requireAuth();
        $documentId = (int) ($_POST['document_id'] ?? 0);

        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('committee/inbox');
        }

        [$document, $assignment] = $this->requireEligibleOwnedDocument($documentId, $userId);

        // Guard: duplicate.
        if ($this->commExistsForDocument($documentId)) {
            $existing = $this->getCommByDocumentId($documentId);
            flash_set('error', 'A Communication record already exists for this document.');
            redirect('committee/communications/show?id=' . (int) $existing['id']);
        }

        // ── Collect + validate inputs ─────────────────────────────────────────
        $dateLogged    = trim($_POST['date_logged']    ?? '');
        $subject       = trim($_POST['subject']        ?? '');
        $senderDetails = trim($_POST['sender_details'] ?? '');
        $notes         = trim($_POST['notes']          ?? '');

        $errors = [];

        if ($dateLogged === '') {
            $errors[] = 'Date logged is required.';
        } elseif (!$this->isValidDate($dateLogged)) {
            $errors[] = 'Date logged is not a valid date.';
        }

        if ($subject === '') {
            $errors[] = 'Subject / summary is required.';
        } elseif (mb_strlen($subject) > 500) {
            $errors[] = 'Subject must not exceed 500 characters.';
        }

        if ($senderDetails === '') {
            $errors[] = 'Sender / originating party details are required.';
        } elseif (mb_strlen($senderDetails) > 5000) {
            $errors[] = 'Sender details must not exceed 5,000 characters.';
        }

        if (mb_strlen($notes) > 10000) {
            $errors[] = 'Notes must not exceed 10,000 characters.';
        }

        if (!empty($errors)) {
            old_set($_POST);
            flash_set('errors', $errors);
            flash_set('error', 'Please correct the errors below.');
            redirect('committee/communications/create?document_id=' . $documentId);
        }

        $isMotionForReconsideration = $this->isMotionForReconsideration($document);

        // ── Resolve required status ───────────────────────────────────────────
        try {
            $targetStatus = $this->requireDocumentStatus(
                $isMotionForReconsideration ? 'Hearing Completed' : 'Communication In Progress'
            );
        } catch (RuntimeException $e) {
            flash_set('error', $e->getMessage());
            redirect('committee/communications/create?document_id=' . $documentId);
        }

        $commId = null;

        try {
            $this->pdo->beginTransaction();

            // 1. Insert the communication record.
            $this->pdo->prepare("
                INSERT INTO committee_communications (
                    document_id,
                    date_logged,
                    subject,
                    sender_details,
                    notes,
                    assigned_by
                ) VALUES (?, ?, ?, ?, ?, ?)
            ")->execute([
                $documentId,
                $dateLogged,
                $subject,
                $senderDetails,
                $notes !== '' ? $notes : null,
                $userId,
            ]);
            $commId = (int) $this->pdo->lastInsertId();

            // 2. Update document status for the appropriate workflow.
            $this->pdo->prepare(
                "UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?"
            )->execute([$targetStatus['id'], $userId, $documentId]);

            // 3. Workflow event.
            $currentStatusId = (int) ($document['current_status_id'] ?? 0);
            $this->pdo->prepare("
                INSERT INTO document_events (
                    document_id, event_type, phase, performed_by,
                    from_status_id, to_status_id, remarks, metadata
                ) VALUES (?, 'COMMITTEE_COMMUNICATION_CREATED', 'COMMITTEE', ?, ?, ?, ?, ?)
            ")->execute([
                $documentId,
                $userId,
                $currentStatusId ?: null,
                $targetStatus['id'],
                "Communication record opened: {$subject}",
                json_encode([
                    'comm_id'     => $commId,
                    'date_logged' => $dateLogged,
                    'subject'     => mb_substr($subject, 0, 200),
                    'ip_address'  => client_ip(),
                    'user_agent'  => client_user_agent(),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);

            if ($isMotionForReconsideration) {
                $this->pdo->prepare("
                    INSERT INTO committee_hearings
                        (document_id, agenda_id, outcome, remarks, performed_by, performed_at, created_at)
                    VALUES (?, NULL, 'APPROVED', ?, ?, NOW(), NOW())
                ")->execute([
                    $documentId,
                    'Automatically approved for Motion for Reconsideration; no agenda or hearing required.',
                    $userId,
                ]);
                $hearingId = (int) $this->pdo->lastInsertId();
                $this->pdo->prepare(
                    "UPDATE committee_communications SET hearing_id = ?, updated_at = NOW() WHERE id = ?"
                )->execute([$hearingId, $commId]);

                $this->pdo->prepare("
                    INSERT INTO document_events (
                        document_id, event_type, phase, performed_by,
                        from_status_id, to_status_id, remarks, metadata
                    ) VALUES (?, 'HEARING_COMPLETED', 'COMMITTEE', ?, ?, ?, ?, ?)
                ")->execute([
                    $documentId,
                    $userId,
                    $currentStatusId ?: null,
                    $targetStatus['id'],
                    'Motion for Reconsideration automatically approved; no agenda or hearing required.',
                    json_encode([
                        'hearing_id'            => $hearingId,
                        'outcome'               => 'APPROVED',
                        'auto_approved'         => true,
                        'reason'                => 'MOTION_FOR_RECONSIDERATION',
                        'performed_by'          => $userId,
                        'ip_address'            => client_ip(),
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
            }

            $this->pdo->commit();

        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();

            if (($e->errorInfo[1] ?? null) === 1062) {
                // Duplicate document_id — race condition.
                $existing = $this->getCommByDocumentId($documentId);
                flash_set('error', 'A Communication record was just created by a concurrent request.');
                redirect($isMotionForReconsideration
                    ? 'committee/hearing?tab=approved'
                    : 'committee/communications/show?id=' . (int) ($existing['id'] ?? 0));
            }
            system_log('ERROR', 'CommitteeCommunicationsController::store PDO exception', [
                'document_id' => $documentId,
                'user_id'     => $userId,
                'error'       => $e->getMessage(),
            ]);
            flash_set('error', 'Database error while creating Communication record: ' . $e->getMessage());
            redirect('committee/communications/create?document_id=' . $documentId);

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            system_log('ERROR', 'CommitteeCommunicationsController::store exception', [
                'document_id' => $documentId,
                'user_id'     => $userId,
                'error'       => $e->getMessage(),
            ]);
            flash_set('error', 'Failed to create Communication record: ' . $e->getMessage());
            redirect('committee/communications/create?document_id=' . $documentId);
        }

        // ── Post-commit: audit log ────────────────────────────────────────────
        $uStmt = $this->pdo->prepare("SELECT username FROM user_accounts WHERE id = ? LIMIT 1");
        $uStmt->execute([$userId]);
        $username = (string) ($uStmt->fetchColumn() ?: '');

        audit_log('CREATE', 'CommitteeCommunication', (string) $commId, null, [
            'comm_id'       => $commId,
            'document_id'   => $documentId,
            'date_logged'   => $dateLogged,
            'subject'       => mb_substr($subject, 0, 200),
            'created_by'    => $userId,
            'created_by_username' => $username,
        ], "Communication record #{$commId} created for document ID {$documentId} (user: {$username})");

        old_clear();
        if ($isMotionForReconsideration) {
            flash_set(
                'success',
                'Motion for Reconsideration approved. You can now share it to a Committee Report from Approved Hearings.'
            );
            redirect('committee/hearing?tab=approved');
        }

        flash_set('success', 'Communication record created. You may now schedule it for a hearing agenda.');
        redirect('committee/communications/show?id=' . $commId);
    }

    // =========================================================================
    // 3. Show — detail page  GET committee/communications/show?id={comm_id}
    // =========================================================================

    public function show(): void
    {
        $userId = $this->requireAuth();
        $commId = (int) ($_GET['id'] ?? 0);

        if ($commId <= 0) {
            flash_set('error', 'Invalid communication ID.');
            redirect('committee/inbox');
        }

        $comm = $this->loadCommWithDocument($commId);
        if (!$comm) {
            flash_set('error', 'Communication record not found.');
            redirect('committee/inbox');
        }
        $this->requireCommOwnership($comm, $userId);

        $documentId = (int) $comm['document_id'];
        $this->ensureMfrAutoApprovedHearing($comm, $userId);

        // Attachments for the source document
        $attStmt = $this->pdo->prepare("
            SELECT da.*, ua.username AS uploaded_by_username
            FROM document_attachments da
            LEFT JOIN user_accounts ua ON ua.id = da.uploaded_by
            WHERE da.document_id = ?
            ORDER BY da.created_at ASC
        ");
        $attStmt->execute([$documentId]);
        $attachments = $attStmt->fetchAll();

        // Workflow events
        $evtStmt = $this->pdo->prepare("
            SELECT de.*,
                   COALESCE(
                       NULLIF(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, '')), ''),
                       ua.username
                   ) AS performed_by_name,
                   fs.name AS from_status_name, ts.name AS to_status_name
            FROM document_events de
            LEFT JOIN user_accounts     ua ON ua.id = de.performed_by
            LEFT JOIN user_info         ui ON ui.user_account_id = de.performed_by
            LEFT JOIN document_statuses fs ON fs.id = de.from_status_id
            LEFT JOIN document_statuses ts ON ts.id = de.to_status_id
            WHERE de.document_id = ?
            ORDER BY de.created_at ASC, de.id ASC
        ");
        $evtStmt->execute([$documentId]);
        $events = $evtStmt->fetchAll();

        // Assignment history for the communication's source document
        $assignmentStmt = $this->pdo->prepare("
            SELECT
                da.*,
                r.name              AS role_name,
                ua.username         AS assigned_to_username,
                ab.username         AS assigned_by_username,
                accepted_user.username AS accepted_by_username,
                CONCAT(
                    COALESCE(accepted_info.first_name, ''),
                    ' ',
                    COALESCE(accepted_info.last_name, '')
                ) AS accepted_by_name
            FROM document_assignments da
            LEFT JOIN roles          r             ON da.assigned_to_role_id = r.id
            LEFT JOIN user_accounts  ua            ON da.assigned_to_user_id = ua.id
            LEFT JOIN user_accounts  ab            ON da.assigned_by         = ab.id
            LEFT JOIN user_accounts  accepted_user ON da.accepted_by         = accepted_user.id
            LEFT JOIN user_info      accepted_info ON accepted_user.id       = accepted_info.user_account_id
            WHERE da.document_id = ?
            ORDER BY da.created_at ASC
        ");
        $assignmentStmt->execute([$documentId]);
        $allAssignments = $assignmentStmt->fetchAll();

        // Linked agenda (if any)
        $linkedAgenda = null;
        if (!empty($comm['agenda_id'])) {
            $agStmt = $this->pdo->prepare("
                SELECT ag.*
                FROM agendas ag
                WHERE ag.id = ?
                LIMIT 1
            ");
            $agStmt->execute([(int) $comm['agenda_id']]);
            $linkedAgenda = $agStmt->fetch() ?: null;

            if ($linkedAgenda) {
                $agendaCommitteeStmt = $this->pdo->prepare("
                    SELECT DISTINCT c.name
                    FROM agenda_committees ac
                    INNER JOIN committees c ON c.id = ac.committee_id
                    WHERE ac.agenda_id = ?
                    ORDER BY c.name
                ");
                $agendaCommitteeStmt->execute([(int) $comm['agenda_id']]);
                $linkedAgenda['committees'] = $agendaCommitteeStmt->fetchAll(PDO::FETCH_COLUMN);
            }
        }

        // Linked hearing (if any)
        $linkedHearing = null;
        if (!empty($comm['hearing_id'])) {
            $hStmt = $this->pdo->prepare("
                SELECT ch.*, ua.username AS performed_by_username
                FROM committee_hearings ch
                LEFT JOIN user_accounts ua ON ua.id = ch.performed_by
                WHERE ch.id = ?
                LIMIT 1
            ");
            $hStmt->execute([(int) $comm['hearing_id']]);
            $linkedHearing = $hStmt->fetch() ?: null;
        }

        // Linked report (if any)
        $linkedReport = null;
        if (!empty($comm['report_id'])) {
            $rStmt = $this->pdo->prepare("
                SELECT id, report_number, report_type, returned_to_plenary_at
                FROM committee_reports
                WHERE id = ?
                LIMIT 1
            ");
            $rStmt->execute([(int) $comm['report_id']]);
            $linkedReport = $rStmt->fetch() ?: null;
        }

        // ── Motion for Reconsideration: load the linked finalized case ────────
        // If this communication record belongs to an MFR document, surface the
        // linked Complaint / Administrative Cases document so the committee user
        // always has the original case in view.  Also load any related Motions
        // when the current document is itself a Case (not typical for the
        // Communications workflow, but handled for completeness).
        $mfrLink        = null;
        $relatedMotions = [];
        $docTypeName    = $comm['document_type_name'] ?? '';
        if ($docTypeName === DocumentService::mfrTypeName()) {
            $mfrLink = $this->docService->getMotionLink($documentId);
        } elseif (in_array($docTypeName, DocumentService::mfrEligibleReferenceTypeNames(), true)) {
            $relatedMotions = $this->docService->getRelatedMotions($documentId);
        }
        $resubmissionReference = $this->docService->getResubmissionReference($documentId);
        $relatedResubmissions = $this->docService->getRelatedResubmissions($documentId);
        $workflowDetails = (new DocumentWorkflowDetailsService($this->pdo))->fetch($documentId);
        $plenaryDetails = $workflowDetails['plenaryDetails'];
        $plenaryReadings = $workflowDetails['plenaryReadings'];
        $committeeHearings = $workflowDetails['committeeHearings'];
        $committeeCase = $workflowDetails['committeeCase'];
        $committeeCommunication = $workflowDetails['committeeCommunication'];
        $committeeReports = $workflowDetails['committeeReports'];
        $committeeEndorsements = $workflowDetails['committeeEndorsements'];
        $committeeEndorsementFiles = $workflowDetails['committeeEndorsementFiles'];
        $committeeCaseActions = $workflowDetails['committeeCaseActions'];

        $pageTitle = 'Communication — ' . htmlspecialchars($comm['tracking_number'] ?? '');
        require __DIR__ . '/../../../resources/views/committee/communications/show.php';
    }

    // =========================================================================
    // 4. Agenda Show  GET committee/communications/agenda?id={comm_id}
    // =========================================================================

    public function agendaShow(): void
    {
        $userId = $this->requireAuth();
        $commId = (int) ($_GET['id'] ?? 0);

        if ($commId <= 0) {
            flash_set('error', 'Invalid communication ID.');
            redirect('committee/inbox');
        }

        $comm = $this->loadCommWithDocument($commId);
        if (!$comm) {
            flash_set('error', 'Communication record not found.');
            redirect('committee/inbox');
        }
        $this->requireCommOwnership($comm, $userId);
        $this->rejectMfrAgendaHearing($comm, $commId);

        // Guard: agenda already scheduled
        if (!empty($comm['agenda_id'])) {
            flash_set('error', 'An agenda has already been scheduled for this communication.');
            redirect('committee/communications/show?id=' . $commId);
        }

        $documentId = (int) $comm['document_id'];

        // Include previously assigned committees even if they are no longer active.
        $committeeStmt = $this->pdo->prepare("
            SELECT c.id, c.name
            FROM committees c
            WHERE (c.is_active = 1 AND c.is_deleted = 0)
               OR EXISTS (
                    SELECT 1 FROM document_committees dc
                    WHERE dc.document_id = ? AND dc.committee_id = c.id
               )
            ORDER BY c.name ASC
        ");
        $committeeStmt->execute([$documentId]);
        $allCommittees = $committeeStmt->fetchAll(PDO::FETCH_ASSOC);

        // Pre-select committees already linked to the document
        $acStmt = $this->pdo->prepare(
            "SELECT committee_id FROM document_committees WHERE document_id = ?"
        );
        $acStmt->execute([$documentId]);
        $assignedCommitteeIds = array_column($acStmt->fetchAll(PDO::FETCH_ASSOC), 'committee_id');

        // Chairperson options are limited to members of the active legislative term.
        $spMembers = $this->docService->getSpMembers();

        $pageTitle = 'Schedule Agenda — Communication';
        require __DIR__ . '/../../../resources/views/committee/communications/agenda.php';
    }

    public function validateAgendaNumber(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $userId = auth_id();
        if ($userId === null) {
            http_response_code(401);
            echo json_encode(['available' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $commIdParam = $_GET['comm_id'] ?? null;
        $commId = is_scalar($commIdParam)
            ? (int) filter_var($commIdParam, FILTER_VALIDATE_INT)
            : 0;
        $sequenceParam = $_GET['sequence'] ?? null;
        $sequence = is_string($sequenceParam) ? trim($sequenceParam) : '';
        if ($commId <= 0 || !preg_match('/^[A-Za-z0-9]{1,10}$/D', $sequence)) {
            http_response_code(400);
            echo json_encode([
                'available' => false,
                'message' => 'Enter an agenda sequence containing 1 to 10 letters or digits.',
            ]);
            return;
        }

        $comm = $this->loadCommWithDocument($commId);
        if (!$comm) {
            http_response_code(404);
            echo json_encode(['available' => false, 'message' => 'Communication record not found.']);
            return;
        }
        if ((int) ($comm['assigned_by'] ?? 0) !== $userId) {
            http_response_code(403);
            echo json_encode([
                'available' => false,
                'message' => 'You do not have ownership of this Communication record.',
            ]);
            return;
        }
        if ($this->isMotionForReconsideration($comm)) {
            http_response_code(409);
            echo json_encode([
                'available' => false,
                'message' => 'Motion for Reconsideration records do not use agenda scheduling.',
            ]);
            return;
        }
        if (!empty($comm['agenda_id'])) {
            http_response_code(409);
            echo json_encode([
                'available' => false,
                'message' => 'An agenda has already been scheduled for this communication.',
            ]);
            return;
        }

        $agendaNumber = $this->formatAgendaNumber($sequence);
        $available = !$this->isAgendaNumberTaken($agendaNumber);
        echo json_encode([
            'available' => $available,
            'number' => $agendaNumber,
            'message' => $available
                ? "{$agendaNumber} is available."
                : "{$agendaNumber} is already in use.",
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    // =========================================================================
    // 5. Agenda Store  POST committee/communications/agenda
    // =========================================================================

    public function agendaStore(): void
    {
        $userId = $this->requireAuth();
        $commId = (int) ($_POST['comm_id'] ?? 0);

        if ($commId <= 0) {
            flash_set('error', 'Invalid communication ID.');
            redirect('committee/inbox');
        }

        $comm = $this->loadCommWithDocument($commId);
        if (!$comm) {
            flash_set('error', 'Communication record not found.');
            redirect('committee/inbox');
        }
        $this->requireCommOwnership($comm, $userId);
        $this->rejectMfrAgendaHearing($comm, $commId);

        // Guard: already scheduled
        if (!empty($comm['agenda_id'])) {
            flash_set('error', 'An agenda has already been scheduled for this communication.');
            redirect('committee/communications/show?id=' . $commId);
        }

        $documentId = (int) $comm['document_id'];

        // ── Collect inputs ────────────────────────────────────────────────────
        $assignedCommitteesStmt = $this->pdo->prepare(
            'SELECT committee_id FROM document_committees WHERE document_id = ?'
        );
        $assignedCommitteesStmt->execute([$documentId]);
        $assignedCommitteeIds = array_map(
            'intval',
            array_column($assignedCommitteesStmt->fetchAll(PDO::FETCH_ASSOC), 'committee_id')
        );

        $agendaSequence  = trim($_POST['agenda_sequence']  ?? '');
        $agendaNumber    = preg_match('/^[A-Za-z0-9]{1,10}$/D', $agendaSequence)
            ? $this->formatAgendaNumber($agendaSequence)
            : '';
        $agendaType      = trim($_POST['agenda_type']      ?? '');
        $agendaDate      = trim($_POST['agenda_date']      ?? '');
        $agendaTime      = trim($_POST['agenda_time']      ?? '');
        $venue           = trim($_POST['venue']            ?? '');
        $committeeIds    = array_values(array_unique(array_filter(array_merge(
            array_map('intval', (array) ($_POST['committee_ids'] ?? [])),
            $assignedCommitteeIds
        ))));
        $chairpersonIds  = array_filter(array_map('intval', (array) ($_POST['chairperson_ids'] ?? [])));
        $remarksAgenda   = trim($_POST['remarks']          ?? '');

        // ── Validation ────────────────────────────────────────────────────────
        $errors = [];

        if ($agendaSequence === '') {
            $errors[] = 'Agenda number sequence is required.';
        } elseif (!preg_match('/^[A-Za-z0-9]{1,10}$/D', $agendaSequence)) {
            $errors[] = 'Agenda number sequence must contain 1 to 10 letters or digits.';
        } elseif ($this->isAgendaNumberTaken($agendaNumber)) {
            $errors[] = "Agenda Number \"{$agendaNumber}\" is already in use.";
        }

        if ($agendaType === '') {
            $errors[] = 'Agenda type is required.';
        } elseif (mb_strlen($agendaType) > 100) {
            $errors[] = 'Agenda type must not exceed 100 characters.';
        }

        if ($agendaDate === '') {
            $errors[] = 'Agenda date is required.';
        } elseif (!$this->isValidDate($agendaDate)) {
            $errors[] = 'Agenda date is not a valid date.';
        }

        if ($agendaTime === '') {
            $errors[] = 'Agenda time is required.';
        }

        if ($venue === '') {
            $errors[] = 'Venue is required.';
        } elseif (mb_strlen($venue) > 255) {
            $errors[] = 'Venue must not exceed 255 characters.';
        }

        if (empty($committeeIds)) {
            $errors[] = 'At least one committee must be selected.';
        }

        if (!empty($errors)) {
            old_set($_POST);
            flash_set('errors', $errors);
            flash_set('error', 'Please correct the errors below.');
            redirect('committee/communications/agenda?id=' . $commId);
        }

        // ── Validate committee IDs ────────────────────────────────────────────
        $cPh  = implode(',', array_fill(0, count($committeeIds), '?'));
        $cChk = $this->pdo->prepare(
            "SELECT c.id FROM committees c
             WHERE c.id IN ({$cPh})
               AND (
                    (c.is_active = 1 AND c.is_deleted = 0)
                    OR EXISTS (
                        SELECT 1 FROM document_committees dc
                        WHERE dc.document_id = ?
                          AND dc.committee_id = c.id
                    )
               )"
        );
        $cChk->execute([...$committeeIds, $documentId]);
        $validCIds = array_column($cChk->fetchAll(PDO::FETCH_ASSOC), 'id');

        if (count($validCIds) !== count($committeeIds)) {
            flash_set('error', 'One or more selected committees are invalid.');
            redirect('committee/communications/agenda?id=' . $commId);
        }

        // ── Validate chairperson IDs (optional) ───────────────────────────────
        $validChairIds = [];
        if (!empty($chairpersonIds)) {
            $spPh  = implode(',', array_fill(0, count($chairpersonIds), '?'));
            $spChk = $this->pdo->prepare(
                "SELECT sm.sp_member_id
                 FROM sp_members sm
                 WHERE sm.sp_member_id IN ({$spPh})
                   AND sm.is_active = 1 AND sm.is_deleted = 0
                   AND EXISTS (
                       SELECT 1
                       FROM term_legislators tl
                       INNER JOIN terms t ON t.id = tl.term_id
                       WHERE tl.sp_member_id = sm.sp_member_id
                         AND t.is_active = 1 AND t.is_deleted = 0
                   )"
            );
            $spChk->execute($chairpersonIds);
            $validChairIds = array_column($spChk->fetchAll(PDO::FETCH_ASSOC), 'sp_member_id');
        }

        // ── Resolve status ────────────────────────────────────────────────────
        try {
            $onGoingStatus = $this->requireDocumentStatus('On Going');
        } catch (RuntimeException $e) {
            flash_set('error', $e->getMessage());
            redirect('committee/communications/agenda?id=' . $commId);
        }

        $agendaId = null;

        try {
            $this->pdo->beginTransaction();

            // Serialize agenda submissions for this Communication and guard
            // against a second request racing past the pre-transaction check.
            $commLockStmt = $this->pdo->prepare(
                'SELECT agenda_id FROM committee_communications WHERE id = ? FOR UPDATE'
            );
            $commLockStmt->execute([$commId]);
            $lockedComm = $commLockStmt->fetch(PDO::FETCH_ASSOC);
            if (!$lockedComm) {
                throw new RuntimeException('Communication record not found.');
            }
            if (!empty($lockedComm['agenda_id'])) {
                throw new RuntimeException('An agenda has already been scheduled for this communication.');
            }
            if ($this->isAgendaNumberTaken($agendaNumber)) {
                throw new RuntimeException("Agenda Number \"{$agendaNumber}\" is already in use.");
            }

            // 1. Username
            $uStmt = $this->pdo->prepare("SELECT username FROM user_accounts WHERE id = ? LIMIT 1");
            $uStmt->execute([$userId]);
            $username = (string) ($uStmt->fetchColumn() ?: '');

            // 2. Create a committee cycle for the Communication agenda.
            // Communications enter this sub-workflow without passing through
            // the endorsement cycle that normally creates committee_cycles.
            $cycleNumberStmt = $this->pdo->prepare("
                SELECT COALESCE(MAX(cycle_number), 0) + 1
                FROM committee_cycles
                WHERE document_id = ?
                FOR UPDATE
            ");
            $cycleNumberStmt->execute([$documentId]);
            $cycleNumber = (int) $cycleNumberStmt->fetchColumn();

            $this->pdo->prepare("
                INSERT INTO committee_cycles (
                    document_id, cycle_number, referred_by, accepted_by,
                    accepted_at, decision, remarks, started_at
                ) VALUES (?, ?, ?, ?, NOW(), 'ACCEPTED', ?, NOW())
            ")->execute([
                $documentId,
                $cycleNumber,
                $userId,
                $userId,
                'Communication workflow agenda cycle.',
            ]);
            $cycleId = (int) $this->pdo->lastInsertId();

            $insCycleCommittee = $this->pdo->prepare(
                'INSERT IGNORE INTO committee_cycle_committees (cycle_id, committee_id) VALUES (?, ?)'
            );
            foreach ($validCIds as $cId) {
                $insCycleCommittee->execute([$cycleId, $cId]);
            }

            // 3. Insert agenda with its required cycle reference.
            $this->pdo->prepare("
                INSERT INTO agendas (
                    document_id, cycle_id, agenda_number, agenda_type,
                    agenda_date, agenda_time, venue,
                    created_by, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ")->execute([
                $documentId,
                $cycleId,
                $agendaNumber,
                $agendaType,
                $agendaDate,
                $agendaTime,
                $venue,
                $userId,
            ]);
            $agendaId = (int) $this->pdo->lastInsertId();

            // 4. Link committees to agenda
            $insAC = $this->pdo->prepare(
                "INSERT IGNORE INTO agenda_committees (agenda_id, committee_id) VALUES (?, ?)"
            );
            foreach ($validCIds as $cId) {
                $insAC->execute([$agendaId, $cId]);
            }

            // 5. Link chairpersons to agenda (optional)
            if (!empty($validChairIds)) {
                $insAP = $this->pdo->prepare(
                    "INSERT IGNORE INTO agenda_chairpersons (agenda_id, sp_member_id) VALUES (?, ?)"
                );
                foreach ($validChairIds as $spId) {
                    $insAP->execute([$agendaId, $spId]);
                }
            }

            // 6. Update committee_communications.agenda_id
            $this->pdo->prepare(
                "UPDATE committee_communications SET agenda_id = ?, updated_at = NOW() WHERE id = ?"
            )->execute([$agendaId, $commId]);

            // 7. Update document status → "On Going"
            $this->pdo->prepare(
                "UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?"
            )->execute([$onGoingStatus['id'], $userId, $documentId]);

            // 8. Workflow event
            $prevStatusId = (int) ($comm['current_status_id'] ?? 0);
            $this->pdo->prepare("
                INSERT INTO document_events (
                    document_id, event_type, phase, performed_by,
                    from_status_id, to_status_id, remarks, metadata
                ) VALUES (?, 'COMMITTEE_COMMUNICATION_AGENDA_SCHEDULED', 'COMMITTEE', ?, ?, ?, ?, ?)
            ")->execute([
                $documentId,
                $userId,
                $prevStatusId ?: null,
                $onGoingStatus['id'],
                "Agenda {$agendaNumber} scheduled for {$agendaDate}." . ($remarksAgenda ? " {$remarksAgenda}" : ''),
                json_encode([
                    'comm_id'      => $commId,
                    'cycle_id'     => $cycleId,
                    'agenda_id'    => $agendaId,
                    'agenda_number'=> $agendaNumber,
                    'agenda_type'  => $agendaType,
                    'agenda_date'  => $agendaDate,
                    'venue'        => $venue,
                    'committee_ids'=> $validCIds,
                    'ip_address'   => client_ip(),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);

            // 9. Route record
            $committeeRoleId = $this->requireCommitteeRoleId();
            $this->pdo->prepare("
                INSERT INTO document_routes
                    (document_id, from_phase, to_phase, routed_by, routed_to_role_id, remarks)
                VALUES (?, 'COMMITTEE', 'COMMITTEE', ?, ?, ?)
            ")->execute([
                $documentId,
                $userId,
                $committeeRoleId,
                "Agenda {$agendaNumber} scheduled (Communication workflow).",
            ]);

            $this->pdo->commit();

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            system_log('ERROR', 'CommitteeCommunicationsController::agendaStore exception', [
                'comm_id'     => $commId,
                'document_id' => $documentId,
                'error'       => $e->getMessage(),
            ]);
            flash_set('error', 'Database error while scheduling agenda: ' . $e->getMessage());
            redirect('committee/communications/agenda?id=' . $commId);
        }

        audit_log('CREATE', 'Agenda', (string) $agendaId, null, [
            'comm_id'       => $commId,
            'agenda_id'     => $agendaId,
            'agenda_number' => $agendaNumber,
            'document_id'   => $documentId,
            'created_by'    => $userId,
        ], "Agenda #{$agendaNumber} scheduled for Communication #{$commId} (document ID {$documentId})");

        old_clear();
        flash_set('success', "Agenda {$agendaNumber} scheduled successfully. The hearing can now be recorded.");
        redirect('committee/communications/show?id=' . $commId);
    }

    // =========================================================================
    // 6. Hearing Show  GET committee/communications/hearing?id={comm_id}
    // =========================================================================

    public function hearingShow(): void
    {
        $userId = $this->requireAuth();
        $commId = (int) ($_GET['id'] ?? 0);

        if ($commId <= 0) {
            flash_set('error', 'Invalid communication ID.');
            redirect('committee/inbox');
        }

        $comm = $this->loadCommWithDocument($commId);
        if (!$comm) {
            flash_set('error', 'Communication record not found.');
            redirect('committee/inbox');
        }
        $this->requireCommOwnership($comm, $userId);
        $this->rejectMfrAgendaHearing($comm, $commId);

        // Must have an agenda scheduled first
        if (empty($comm['agenda_id'])) {
            flash_set('error', 'You must schedule an agenda before recording a hearing outcome.');
            redirect('committee/communications/show?id=' . $commId);
        }

        // Must not already have a hearing recorded
        if (!empty($comm['hearing_id'])) {
            flash_set('error', 'A hearing outcome has already been recorded for this communication.');
            redirect('committee/communications/show?id=' . $commId);
        }

        // Load agenda
        $agStmt = $this->pdo->prepare("
            SELECT ag.*
            FROM agendas ag
            WHERE ag.id = ?
            LIMIT 1
        ");
        $agStmt->execute([(int) $comm['agenda_id']]);
        $agenda = $agStmt->fetch() ?: [];

        if ($agenda) {
            $agendaCommitteeStmt = $this->pdo->prepare("
                SELECT DISTINCT c.name
                FROM agenda_committees ac
                INNER JOIN committees c ON c.id = ac.committee_id
                WHERE ac.agenda_id = ?
                ORDER BY c.name
            ");
            $agendaCommitteeStmt->execute([(int) $comm['agenda_id']]);
            $agenda['committees'] = $agendaCommitteeStmt->fetchAll(PDO::FETCH_COLUMN);
        }

        $pageTitle = 'Record Hearing — Communication';
        require __DIR__ . '/../../../resources/views/committee/communications/hearing.php';
    }

    // =========================================================================
    // 7. Hearing Store  POST committee/communications/hearing
    // =========================================================================

    public function hearingStore(): void
    {
        $userId = $this->requireAuth();
        $commId = (int) ($_POST['comm_id'] ?? 0);

        if ($commId <= 0) {
            flash_set('error', 'Invalid communication ID.');
            redirect('committee/inbox');
        }

        $comm = $this->loadCommWithDocument($commId);
        if (!$comm) {
            flash_set('error', 'Communication record not found.');
            redirect('committee/inbox');
        }
        $this->requireCommOwnership($comm, $userId);
        $this->rejectMfrAgendaHearing($comm, $commId);

        if (empty($comm['agenda_id'])) {
            flash_set('error', 'No agenda scheduled for this communication.');
            redirect('committee/communications/show?id=' . $commId);
        }

        if (!empty($comm['hearing_id'])) {
            flash_set('error', 'A hearing outcome has already been recorded.');
            redirect('committee/communications/show?id=' . $commId);
        }

        $agendaId   = (int) $comm['agenda_id'];
        $documentId = (int) $comm['document_id'];

        $outcome = trim($_POST['outcome'] ?? '');
        $remarks = trim($_POST['remarks'] ?? '');

        $validOutcomes = ['APPROVED', 'DEFERRED', 'REMANDED', 'WITHDRAWN', 'COMPLETED_TERMINATED'];
        if (!in_array($outcome, $validOutcomes, true)) {
            flash_set('error', 'Please select a valid hearing outcome.');
            redirect('committee/communications/hearing?id=' . $commId);
        }

        // ── Status map ────────────────────────────────────────────────────────
        $statusMap = [
            'APPROVED'  => 'Hearing Completed',
            'DEFERRED'  => 'Deferred',
            'REMANDED'  => 'Remanded',
            'WITHDRAWN' => 'Withdrawn',
            'COMPLETED_TERMINATED' => 'Completed/Terminated',
        ];

        try {
            $targetStatus = $this->requireDocumentStatus($statusMap[$outcome]);
        } catch (RuntimeException $e) {
            flash_set('error', $e->getMessage());
            redirect('committee/communications/hearing?id=' . $commId);
        }

        $hearingId = null;

        try {
            $this->pdo->beginTransaction();

            // 1. Username
            $uStmt = $this->pdo->prepare("SELECT username FROM user_accounts WHERE id = ? LIMIT 1");
            $uStmt->execute([$userId]);
            $username = (string) ($uStmt->fetchColumn() ?: '');

            // 2. Insert committee_hearings row (reuse existing table)
            $this->pdo->prepare("
                INSERT INTO committee_hearings
                    (document_id, agenda_id, outcome, remarks, performed_by, performed_at, created_at)
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())
            ")->execute([$documentId, $agendaId, $outcome, $remarks ?: null, $userId]);
            $hearingId = (int) $this->pdo->lastInsertId();

            // 3. Update committee_communications.hearing_id
            $this->pdo->prepare(
                "UPDATE committee_communications SET hearing_id = ?, updated_at = NOW() WHERE id = ?"
            )->execute([$hearingId, $commId]);

            // 4. Update document status
            $prevStatusId = (int) ($comm['current_status_id'] ?? 0);
            $this->pdo->prepare(
                "UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?"
            )->execute([$targetStatus['id'], $userId, $documentId]);

            // 5. Workflow event
            $this->pdo->prepare("
                INSERT INTO document_events (
                    document_id, event_type, phase, performed_by,
                    from_status_id, to_status_id, remarks, metadata
                ) VALUES (?, 'COMMITTEE_COMMUNICATION_HEARING_RECORDED', 'COMMITTEE', ?, ?, ?, ?, ?)
            ")->execute([
                $documentId,
                $userId,
                $prevStatusId ?: null,
                $targetStatus['id'],
                "Communication hearing outcome: {$outcome}." . ($remarks ? " {$remarks}" : ''),
                json_encode([
                    'comm_id'               => $commId,
                    'hearing_id'            => $hearingId,
                    'agenda_id'             => $agendaId,
                    'outcome'               => $outcome,
                    'performed_by'          => $userId,
                    'performed_by_username' => $username,
                    'ip_address'            => client_ip(),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);

            // 6. Route record
            $committeeRoleId = $this->requireCommitteeRoleId();
            $this->pdo->prepare("
                INSERT INTO document_routes
                    (document_id, from_phase, to_phase, routed_by, routed_to_role_id, remarks)
                VALUES (?, 'COMMITTEE', 'COMMITTEE', ?, ?, ?)
            ")->execute([
                $documentId,
                $userId,
                $committeeRoleId,
                "Communication hearing outcome: {$outcome}" . ($remarks ? " — {$remarks}" : ''),
            ]);

            $this->pdo->commit();

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            system_log('ERROR', 'CommitteeCommunicationsController::hearingStore exception', [
                'comm_id'     => $commId,
                'document_id' => $documentId,
                'error'       => $e->getMessage(),
            ]);
            flash_set('error', 'Database error while recording hearing: ' . $e->getMessage());
            redirect('committee/communications/hearing?id=' . $commId);
        }

        audit_log('CREATE', 'CommitteeHearing', (string) $hearingId, null, [
            'comm_id'     => $commId,
            'hearing_id'  => $hearingId,
            'document_id' => $documentId,
            'outcome'     => $outcome,
            'performed_by'=> $userId,
        ], "Communication hearing outcome '{$outcome}' recorded for comm #{$commId} (document ID {$documentId})");

        old_clear();

        if ($outcome === 'APPROVED') {
            flash_set('success', 'Hearing outcome: Approved. Continue to the Hearings page to create the Committee Report.');
            redirect('committee/hearing?tab=approved');
        }

        if ($outcome === 'COMPLETED_TERMINATED') {
            flash_set('success', 'Completed/Terminated recorded. No further committee action or report is required.');
            redirect('committee/communications?tab=completed_terminated');
        }

        flash_set('success', "Hearing outcome recorded: {$outcome}.");
        $hearingTab = [
            'DEFERRED' => 'deferred',
            'REMANDED' => 'remanded',
            'WITHDRAWN' => 'withdrawn',
        ][$outcome] ?? 'all';
        redirect('committee/hearing?tab=' . $hearingTab);
    }

    // =========================================================================
    // 8. Report Show  GET committee/communications/report?id={comm_id}
    // =========================================================================

    public function reportShow(): void
    {
        $userId = $this->requireAuth();
        $commId = (int) ($_GET['id'] ?? 0);

        if ($commId <= 0) {
            flash_set('error', 'Invalid communication ID.');
            redirect('committee/inbox');
        }

        $comm = $this->loadCommWithDocument($commId);
        if (!$comm) {
            flash_set('error', 'Communication record not found.');
            redirect('committee/inbox');
        }
        $this->requireCommOwnership($comm, $userId);
        $this->rejectMfrAgendaHearing($comm, $commId);

        $isMotionForReconsideration = $this->isMotionForReconsideration($comm);

        if (!$isMotionForReconsideration && empty($comm['hearing_id'])) {
            flash_set('error', 'A hearing must be recorded before creating a Committee Report.');
            redirect('committee/communications/show?id=' . $commId);
        }

        $hearing = [];
        if (!$isMotionForReconsideration) {
            // Regular Communications require an approved hearing first.
            $hearingStmt = $this->pdo->prepare(
                "SELECT * FROM committee_hearings WHERE id = ? LIMIT 1"
            );
            $hearingStmt->execute([(int) $comm['hearing_id']]);
            $hearing = $hearingStmt->fetch() ?: [];

            if (($hearing['outcome'] ?? null) !== 'APPROVED') {
                flash_set('error', 'Only Approved hearings can produce a Committee Report.');
                redirect('committee/communications/show?id=' . $commId);
            }
        }

        // Guard: report already created
        if (!empty($comm['report_id'])) {
            flash_set('error', 'A Committee Report has already been created for this communication.');
            redirect('committee/reports/show?id=' . (int) $comm['report_id']);
        }

        $documentId = (int) $comm['document_id'];

        if ($isMotionForReconsideration) {
            // MFR reports use committees assigned to the document, not an agenda.
            $agendaCommitteeStmt = $this->pdo->prepare("
                SELECT c.id, c.name
                FROM committees c
                WHERE (c.is_active = 1 AND c.is_deleted = 0)
                   OR EXISTS (
                        SELECT 1 FROM document_committees dc
                        WHERE dc.document_id = ? AND dc.committee_id = c.id
                   )
                ORDER BY c.name ASC
            ");
            $agendaCommitteeStmt->execute([$documentId]);
        } else {
            // Include committees already on the agenda even if they are no longer active.
            $agendaCommitteeStmt = $this->pdo->prepare("
                SELECT c.id, c.name
                FROM committees c
                WHERE (c.is_active = 1 AND c.is_deleted = 0)
                   OR EXISTS (
                        SELECT 1 FROM agenda_committees ac
                        WHERE ac.agenda_id = ? AND ac.committee_id = c.id
                   )
                ORDER BY c.name ASC
            ");
            $agendaCommitteeStmt->execute([(int) $comm['agenda_id']]);
        }
        $agendaCommittees = $agendaCommitteeStmt->fetchAll(PDO::FETCH_ASSOC);

        // Pre-select the committees already assigned to the document or agenda.
        $acStmt = $isMotionForReconsideration
            ? $this->pdo->prepare("SELECT committee_id FROM document_committees WHERE document_id = ?")
            : $this->pdo->prepare("SELECT committee_id FROM agenda_committees WHERE agenda_id = ?");
        $acStmt->execute([
            $isMotionForReconsideration ? $documentId : (int) $comm['agenda_id']
        ]);
        $agendaCommitteeIds = array_column($acStmt->fetchAll(PDO::FETCH_ASSOC), 'committee_id');

        $old     = old_get();

        // On validation failure repopulate from old input; otherwise use agenda defaults.
        // $reportType is auto-derived by the view JS and re-verified server-side in reportStore().
        $effectiveCommitteeIds = isset($old['committee_ids'])
            ? array_map('intval', (array) $old['committee_ids'])
            : $agendaCommitteeIds;

        $reportType = count($effectiveCommitteeIds) > 1
            ? 'JOINT_COMMITTEE_REPORT'
            : 'COMMITTEE_REPORT';

        $pageTitle = 'Create Committee Report — Communication';
        require __DIR__ . '/../../../resources/views/committee/communications/report.php';
    }

    // =========================================================================
    // 9. Report Store  POST committee/communications/report
    // =========================================================================

    public function reportStore(): void
    {
        $userId = $this->requireAuth();
        $commId = (int) ($_POST['comm_id'] ?? 0);

        if ($commId <= 0) {
            flash_set('error', 'Invalid communication ID.');
            redirect('committee/inbox');
        }

        $comm = $this->loadCommWithDocument($commId);
        if (!$comm) {
            flash_set('error', 'Communication record not found.');
            redirect('committee/inbox');
        }
        $this->requireCommOwnership($comm, $userId);
        $this->rejectMfrAgendaHearing($comm, $commId);

        $isMotionForReconsideration = $this->isMotionForReconsideration($comm);

        if (!$isMotionForReconsideration && empty($comm['hearing_id'])) {
            flash_set('error', 'No hearing record found for this communication.');
            redirect('committee/communications/show?id=' . $commId);
        }

        if (!empty($comm['report_id'])) {
            flash_set('error', 'A Committee Report has already been created for this communication.');
            redirect('committee/reports/show?id=' . (int) $comm['report_id']);
        }

        $documentId = (int) $comm['document_id'];
        $hearingId  = $isMotionForReconsideration ? null : (int) $comm['hearing_id'];
        $agendaId   = $isMotionForReconsideration ? null : (int) $comm['agenda_id'];

        if (!$isMotionForReconsideration) {
            // Verify that the Communication hearing is still APPROVED.
            $hearingStmt = $this->pdo->prepare(
                "SELECT outcome FROM committee_hearings WHERE id = ? AND document_id = ? LIMIT 1"
            );
            $hearingStmt->execute([$hearingId, $documentId]);
            $hearingRow = $hearingStmt->fetch();

            if (!$hearingRow || $hearingRow['outcome'] !== 'APPROVED') {
                flash_set('error', 'Only Approved hearings can produce a Committee Report.');
                redirect('committee/communications/show?id=' . $commId);
            }
        }

        // ── Collect inputs ────────────────────────────────────────────────────
        $reportNumber      = trim($_POST['report_number']       ?? '');
        $summaryOfFindings = trim($_POST['summary_of_findings'] ?? '');
        $committeeIds      = array_filter(array_map('intval', (array) ($_POST['committee_ids'] ?? [])));

        // ── Validation ────────────────────────────────────────────────────────
        $errors = [];

        if ($reportNumber === '') {
            $errors[] = 'Committee Report Number is required.';
        } elseif (mb_strlen($reportNumber) > 50) {
            $errors[] = 'Committee Report Number must not exceed 50 characters.';
        } else {
            $dupNum = $this->pdo->prepare(
                "SELECT id FROM committee_reports WHERE report_number = ? LIMIT 1"
            );
            $dupNum->execute([$reportNumber]);
            if ($dupNum->fetch()) {
                $errors[] = "Report Number \"{$reportNumber}\" already exists. Please use a unique number.";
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

        // File uploads (optional)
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
                'report_number'       => $reportNumber,
                'summary_of_findings' => $summaryOfFindings,
                'committee_ids'       => $_POST['committee_ids'] ?? [],
            ]);
            redirect('committee/communications/report?id=' . $commId);
        }

        // ── Validate committee IDs ────────────────────────────────────────────
        $cPh  = implode(',', array_fill(0, count($committeeIds), '?'));
        $committeeMembershipCheck = $isMotionForReconsideration
            ? "EXISTS (
                    SELECT 1 FROM document_committees dc
                    WHERE dc.document_id = ?
                      AND dc.committee_id = c.id
               )"
            : "EXISTS (
                    SELECT 1 FROM agenda_committees ac
                    WHERE ac.agenda_id = ?
                      AND ac.committee_id = c.id
               )";
        $committeeSourceId = $isMotionForReconsideration ? $documentId : $agendaId;
        $cChk = $this->pdo->prepare(
            "SELECT c.id FROM committees c
             WHERE c.id IN ({$cPh})
               AND (
                    (c.is_active = 1 AND c.is_deleted = 0)
                    OR {$committeeMembershipCheck}
               )"
        );
        $cChk->execute([...$committeeIds, $committeeSourceId]);
        $validCIds = array_column($cChk->fetchAll(PDO::FETCH_ASSOC), 'id');

        if (count($validCIds) !== count($committeeIds)) {
            flash_set('error', 'One or more selected committees are invalid.');
            redirect('committee/communications/report?id=' . $commId);
        }

        $reportType = count($validCIds) > 1 ? 'JOINT_COMMITTEE_REPORT' : 'COMMITTEE_REPORT';

        // ── Stage files BEFORE transaction ────────────────────────────────────
        if ($hasFiles) {
            try {
                $stagedFiles = $this->docService->stageFileUploads($uploadedFiles, $documentId);
            } catch (Throwable $e) {
                flash_set('error', 'File upload failed: ' . $e->getMessage());
                redirect('committee/communications/report?id=' . $commId);
            }
        }

        // ── Status ────────────────────────────────────────────────────────────
        try {
            $reportStatus = $this->requireDocumentStatus('Committee Report Created');
            $sourceStatusId = $isMotionForReconsideration
                ? ((int) ($comm['current_status_id'] ?? 0) ?: null)
                : (int) $this->requireDocumentStatus('Hearing Completed')['id'];
        } catch (RuntimeException $e) {
            flash_set('error', $e->getMessage());
            redirect('committee/communications/report?id=' . $commId);
        }

        $reportId        = null;
        $pendingFileLogs = [];

        try {
            $this->pdo->beginTransaction();

            // 1. Username
            $uStmt = $this->pdo->prepare("SELECT username FROM user_accounts WHERE id = ? LIMIT 1");
            $uStmt->execute([$userId]);
            $username = (string) ($uStmt->fetchColumn() ?: '');

            // 2. Insert committee_reports (reuse existing table)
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

            // 5. Attachments (optional)
            if (!empty($stagedFiles)) {
                $pendingFileLogs = $this->docService->insertStagedAttachments(
                    $stagedFiles,
                    $documentId,
                    $userId,
                    'COMMITTEE',
                    'COMMITTEE_REPORT'
                );
            }

            // 6. Update committee_communications.report_id
            $this->pdo->prepare(
                "UPDATE committee_communications SET report_id = ?, updated_at = NOW() WHERE id = ?"
            )->execute([$reportId, $commId]);

            // 7. Update document status → "Committee Report Created"
            $this->pdo->prepare(
                "UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?"
            )->execute([$reportStatus['id'], $userId, $documentId]);

            // 8. Workflow event
            $this->pdo->prepare("
                INSERT INTO document_events (
                    document_id, event_type, phase, performed_by,
                    from_status_id, to_status_id, remarks, metadata
                ) VALUES (?, 'COMMITTEE_COMMUNICATION_REPORT_CREATED', 'COMMITTEE', ?, ?, ?, ?, ?)
            ")->execute([
                $documentId,
                $userId,
                $sourceStatusId,
                $reportStatus['id'],
                "Committee Report #{$reportNumber} created (Communication workflow).",
                json_encode([
                    'comm_id'             => $commId,
                    'report_id'           => $reportId,
                    'report_type'         => $reportType,
                    'report_number'       => $reportNumber,
                    'hearing_id'          => $hearingId,
                    'agenda_id'           => $agendaId,
                    'committee_ids'       => $validCIds,
                    'created_by'          => $userId,
                    'created_by_username' => $username,
                    'ip_address'          => client_ip(),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);

            // 9. Route record
            $committeeRoleId = $this->requireCommitteeRoleId();
            $this->pdo->prepare("
                INSERT INTO document_routes
                    (document_id, from_phase, to_phase, routed_by, routed_to_role_id, remarks)
                VALUES (?, 'COMMITTEE', 'COMMITTEE', ?, ?, ?)
            ")->execute([
                $documentId,
                $userId,
                $committeeRoleId,
                "Committee Report #{$reportNumber} created (Communication workflow, {$reportType}).",
            ]);

            $this->pdo->commit();

            if (!empty($pendingFileLogs)) {
                $this->docService->flushFileUploadLogs($pendingFileLogs);
            }

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            foreach ($stagedFiles as $s) {
                if (file_exists($s['abs_path'])) @unlink($s['abs_path']);
            }
            system_log('ERROR', 'CommitteeCommunicationsController::reportStore exception', [
                'comm_id'     => $commId,
                'document_id' => $documentId,
                'error'       => $e->getMessage(),
            ]);
            flash_set('error', 'Database error while creating the Committee Report. Please try again.');
            redirect('committee/communications/report?id=' . $commId);
        }

        old_clear();
        audit_log('CREATE', 'CommitteeReport', (string) $reportId, null, [
            'comm_id'       => $commId,
            'report_id'     => $reportId,
            'report_type'   => $reportType,
            'report_number' => $reportNumber,
            'document_id'   => $documentId,
            'committee_ids' => $validCIds,
            'created_by'    => $userId,
        ], "Committee Report #{$reportNumber} ({$reportType}) created for Communication #{$commId} by {$username}");

        flash_set('success', "Committee Report #{$reportNumber} created successfully. You may now return it to Plenary from the Reports page.");
        redirect('committee/reports/show?id=' . $reportId);
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    private function formatAgendaNumber(string $sequence): string
    {
        $formattedSequence = ctype_digit($sequence)
            ? str_pad($sequence, 3, '0', STR_PAD_LEFT)
            : $sequence;

        return sprintf(
            'AG-%s-%04d',
            $formattedSequence,
            (int) date('Y')
        );
    }

    private function isAgendaNumberTaken(string $agendaNumber): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM agendas WHERE agenda_number = ? LIMIT 1'
        );
        $stmt->execute([$agendaNumber]);
        return (bool) $stmt->fetchColumn();
    }

    /** Require a logged-in user; redirect to login on failure. */
    private function requireAuth(): int
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }
        return $userId;
    }

    /** Require and return the Committee role ID; redirect if not found. */
    private function requireCommitteeRoleId(): int
    {
        $stmt = $this->pdo->query(
            "SELECT id FROM roles WHERE name = 'Committee' AND is_active = 1 AND is_deleted = 0 LIMIT 1"
        );
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            flash_set('error', 'Committee role not found. Please contact your administrator.');
            redirect('dashboard');
        }
        return (int) $row['id'];
    }

    /**
     * Verify the document exists, is of type "Communication", and this user
     * holds an ACCEPTED Committee assignment for it.
     *
     * @return array{0: array, 1: array}  [$document, $assignment]
     */
    private function requireEligibleOwnedDocument(int $documentId, int $userId): array
    {
        $committeeRoleId = $this->requireCommitteeRoleId();

        $docStmt = $this->pdo->prepare("
            SELECT
                d.*,
                dt.name        AS document_type_name,
                dt.badge_color AS document_type_badge_color,
                ds.name        AS status,
                ds.badge_color AS status_badge_color,
                st.name        AS source_type,
                eo.name        AS external_office_name,
                eo.abbreviation AS external_office_abbr,
                h.name         AS hospital_name,
                m.name         AS municipality_name
            FROM documents d
            LEFT JOIN document_types    dt ON dt.id = d.document_type_id
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            LEFT JOIN source_types      st ON st.id = d.source_type_id
            LEFT JOIN provincial_government_offices  eo ON eo.id = d.external_office_id
            LEFT JOIN hospitals          h ON  h.id = d.hospital_id
            LEFT JOIN municities         m ON  m.id = d.municipality_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $docStmt->execute([$documentId]);
        $document = $docStmt->fetch();

        if (!$document) {
            flash_set('error', 'Document not found.');
            redirect('committee/inbox');
        }

        if (!in_array($document['document_type_name'], self::ELIGIBLE_TYPES, true)) {
            flash_set('error', 'This document type is not eligible for the Communications workflow.');
            redirect('committee/inbox/show?id=' . $documentId);
        }

        // Verify the user holds the ACCEPTED assignment.
        $assignStmt = $this->pdo->prepare("
            SELECT *
            FROM document_assignments
            WHERE document_id         = ?
              AND assigned_to_role_id = ?
              AND phase               = 'COMMITTEE'
              AND decision            = 'ACCEPTED'
              AND completed_at        IS NULL
              AND (accepted_by = ? OR assigned_to_user_id = ?)
            LIMIT 1
        ");
        $assignStmt->execute([$documentId, $committeeRoleId, $userId, $userId]);
        $assignment = $assignStmt->fetch();

        if (!$assignment) {
            flash_set('error', 'You do not have an active accepted assignment for this document.');
            redirect('committee/inbox/show?id=' . $documentId);
        }

        return [$document, $assignment];
    }

    /** Require that the current user is the one who created the comm record. */
    private function requireCommOwnership(array $comm, int $userId): void
    {
        if ((int) ($comm['assigned_by'] ?? 0) !== $userId) {
            flash_set('error', 'You do not have ownership of this Communication record.');
            redirect('committee/inbox');
        }
    }

    private function isMotionForReconsideration(array $document): bool
    {
        return ($document['document_type_name'] ?? null) === DocumentService::mfrTypeName();
    }

    private function rejectMfrAgendaHearing(array $comm, int $commId): void
    {
        if ($this->isMotionForReconsideration($comm)) {
            flash_set(
                'error',
                'Motion for Reconsideration is automatically approved and must be shared to a Committee Report from Approved Hearings.'
            );
            redirect('committee/hearing?tab=approved');
        }
    }

    /** Backfill the synthetic approved-hearing record for an older MFR communication. */
    private function ensureMfrAutoApprovedHearing(array &$comm, int $userId): void
    {
        if (($comm['document_type_name'] ?? null) !== DocumentService::mfrTypeName()) {
            return;
        }

        $documentId = (int) ($comm['document_id'] ?? 0);
        if ($documentId <= 0) return;

        $hearingStmt = $this->pdo->prepare("
            SELECT id
            FROM committee_hearings
            WHERE document_id = ?
              AND agenda_id IS NULL
              AND outcome = 'APPROVED'
            ORDER BY id DESC
            LIMIT 1
        ");
        $hearingStmt->execute([$documentId]);
        $hearingId = (int) ($hearingStmt->fetchColumn() ?: 0);

        if ($hearingId <= 0) {
            try {
                $this->pdo->beginTransaction();

                $hearingStmt = $this->pdo->prepare("
                    INSERT INTO committee_hearings
                        (document_id, agenda_id, outcome, remarks, performed_by, performed_at, created_at)
                    VALUES (?, NULL, 'APPROVED', ?, ?, NOW(), NOW())
                ");
                $hearingStmt->execute([
                    $documentId,
                    'Automatically approved for Motion for Reconsideration; no agenda or hearing required.',
                    $userId,
                ]);
                $hearingId = (int) $this->pdo->lastInsertId();

                $commStatus = $this->requireDocumentStatus('Hearing Completed');
                $currentStatusId = (int) ($comm['current_status_id'] ?? 0);

                $this->pdo->prepare(
                    "UPDATE committee_communications SET hearing_id = ?, updated_at = NOW() WHERE id = ?"
                )->execute([$hearingId, (int) $comm['id']]);

                $this->pdo->prepare(
                    "UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?"
                )->execute([$commStatus['id'], $userId, $documentId]);

                $eventStmt = $this->pdo->prepare("
                    SELECT 1 FROM document_events
                    WHERE document_id = ?
                      AND event_type = 'HEARING_COMPLETED'
                      AND remarks = 'Motion for Reconsideration automatically approved; no agenda or hearing required.'
                    LIMIT 1
                ");
                $eventStmt->execute([$documentId]);
                if (!$eventStmt->fetchColumn()) {
                    $this->pdo->prepare("
                        INSERT INTO document_events (
                            document_id, event_type, phase, performed_by,
                            from_status_id, to_status_id, remarks, metadata
                        ) VALUES (?, 'HEARING_COMPLETED', 'COMMITTEE', ?, ?, ?, ?, ?)
                    ")->execute([
                        $documentId,
                        $userId,
                        $currentStatusId ?: null,
                        $commStatus['id'],
                        'Motion for Reconsideration automatically approved; no agenda or hearing required.',
                        json_encode([
                            'hearing_id' => $hearingId,
                            'outcome' => 'APPROVED',
                            'auto_approved' => true,
                            'reason' => 'MOTION_FOR_RECONSIDERATION',
                            'performed_by' => $userId,
                            'backfilled' => true,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ]);
                }

                $this->pdo->commit();
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) $this->pdo->rollBack();
                throw $e;
            }
        } elseif (empty($comm['hearing_id'])) {
            $this->pdo->prepare(
                "UPDATE committee_communications SET hearing_id = ?, updated_at = NOW() WHERE id = ?"
            )->execute([$hearingId, (int) $comm['id']]);
        }

        $comm['hearing_id'] = $hearingId;
    }

    /** Load a communication record with all document and status joins. */
    private function loadCommWithDocument(int $commId): array|false
    {
        $stmt = $this->pdo->prepare("
            SELECT
                cc.*,
                d.tracking_number,
                d.subject_matter,
                d.current_status_id,
                d.date_received,
                d.time_received,
                d.source_name,
                d.source_contact_number,
                d.source_address,
                d.source_liaison_name,
                dt.name        AS document_type_name,
                dt.badge_color AS document_type_badge_color,
                ds.name        AS status,
                ds.badge_color AS status_badge_color,
                st.name        AS source_type,
                eo.name        AS external_office_name,
                eo.abbreviation AS external_office_abbr,
                h.name         AS hospital_name,
                m.name         AS municipality_name
            FROM committee_communications cc
            INNER JOIN documents           d  ON d.id  = cc.document_id
            LEFT  JOIN document_types     dt  ON dt.id = d.document_type_id
            LEFT  JOIN document_statuses  ds  ON ds.id = d.current_status_id
            LEFT  JOIN source_types       st  ON st.id = d.source_type_id
            LEFT  JOIN provincial_government_offices   eo  ON eo.id = d.external_office_id
            LEFT  JOIN hospitals           h  ON  h.id = d.hospital_id
            LEFT  JOIN municities          m  ON  m.id = d.municipality_id
            WHERE cc.id = ?
            LIMIT 1
        ");
        $stmt->execute([$commId]);
        return $stmt->fetch() ?: false;
    }

    /** Returns true if a communication record already exists for the document. */
    private function commExistsForDocument(int $documentId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT id FROM committee_communications WHERE document_id = ? LIMIT 1"
        );
        $stmt->execute([$documentId]);
        return (bool) $stmt->fetch();
    }

    /** Returns the existing communication row (id + basic fields) for a document. */
    private function getCommByDocumentId(int $documentId): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, subject FROM committee_communications WHERE document_id = ? LIMIT 1"
        );
        $stmt->execute([$documentId]);
        return $stmt->fetch() ?: false;
    }

    /** Resolve a document_status row by name; throws RuntimeException if missing. */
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
                "Please run the latest migrations to seed it."
            );
        }
        return $row;
    }

    /** Validate a date string in Y-m-d format. */
    private function isValidDate(string $value): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }
}
