<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/DocumentService.php';

/**
 * PlenaryReadingController
 *
 * Handles the full legislative reading lifecycle for documents that have been
 * saved with the "For Encoding" Plenary processing form:
 *
 *   First Reading  → Refer to Committee
 *                    OR Adopted under Suspended Rules → Second Reading queue
 *
 *   Committee Return → document appears in Second Reading (gated: only after
 *                      committee workflow returns it via RETURNED_TO_PLENARY)
 *
 *   Second Reading → Approved  → Finalized Documents
 *                  → Return/Refer to Committee (same gate applies on next return)
 *                  → Defer     → Second Reading Deferred (pending)
 *                  → Withdraw  → Withdrawn from Second Reading
 *
 *   Finalized Documents (Status List) → read-only list page
 *
 * ROUTES (from routes/web.php):
 *   GET  plenary/first-reading          firstReadingIndex()
 *   GET  plenary/first-reading/show     firstReadingShow()
 *   POST plenary/first-reading/store    firstReadingStore()
 *   GET  plenary/second-reading         secondReadingIndex()
 *   GET  plenary/second-reading/show    secondReadingShow()
 *   POST plenary/second-reading/store   secondReadingStore()
 *   GET  plenary/finalize/show          finalizeShow()   [redirect — finalized on 2nd reading]
 *   GET  plenary/status-list            statusList()
 *
 * AUTHORIZATION:
 *   RoleMiddleware restricts all plenary/* routes to ['Super Admin', 'Plenary'].
 *   Within each write action, ownership is verified against document_assignments:
 *     – First Reading write: the document must be ACCEPTED by this user.
 *     – Second Reading write: same.
 *   The reading pages themselves show the correct queue per status, so a user
 *   cannot skip steps by guessing a URL — the assignment + status guard prevents it.
 *
 * COMMITTEE GATE:
 *   A document referred to Committee at First Reading CANNOT enter the Second
 *   Reading queue until its `current_status_id` becomes the "Returned to Plenary"
 *   status (set by CommitteeReportsController::returnToPlenary()).  The Second
 *   Reading list query enforces this.  A direct POST to second-reading/store for
 *   a still-referred document is rejected server-side by verifying the status.
 *
 * DEFERRED DOCUMENTS:
 *   When a Second Reading is deferred, the document's status is set to
 *   "Second Reading Deferred" and its plenary_readings action is DEFERRED.
 *   An authorized Plenary user can call secondReadingReturnDeferred() via the
 *   POST endpoint plenary/second-reading/return-deferred to move it back to
 *   "Awaiting Second Reading" for re-processing.
 *   NOTE: There is no automated trigger — a Plenary user must explicitly mark
 *   the deferred document ready (see OPEN_QUESTION below).
 *
 * OPEN QUESTIONS (cannot be inferred from the codebase — must be answered by
 * the SP or system owner before these rules can be hardened):
 *
 *   1. Can committee selections be changed when a document is referred at
 *      First Reading vs. when it is referred again at Second Reading?
 *      CURRENT IMPLEMENTATION: allows changes at both steps.  The committees
 *      selected at First Reading are pre-populated but editable.
 *
 *   2. What constitutes "necessary updates" being complete for a deferred
 *      Second Reading document?  There is no automated check in the schema.
 *      CURRENT IMPLEMENTATION: an authorized Plenary user manually clicks
 *      "Return to Second Reading" from the deferred document's detail page,
 *      optionally uploading a compliance document.  The returning user is
 *      recorded in plenary_second_reading_details.returned_to_second_reading_by.
 *
 *   3. Proposed Number format — confirmed free-text (no authoritative format).
 *      The Resolution/Ordinance No. is also free-text (document_approvals.approved_number).
 *
 * FINALIZED DOCUMENTS PAGE:
 *   The existing Admin > Archived Records page is for manually entered archival
 *   records (independent of the live document workflow).  The Plenary
 *   "Finalized Documents" list (Status List page) shows documents whose
 *   current_status_id = "Second Reading Approved", joining document_approvals
 *   for the approved number and date, and document_authors for authorship.
 *   Approved documents are also written to document_approvals (not archived_records)
 *   because they are still live tracked documents, not manually archived ones.
 */
class PlenaryReadingController
{
    protected PDO             $pdo;
    protected DocumentService $docService;
    private bool $isResubmissionDetailView = false;

    private const MAX_RETRIES  = 3;
    private const RETRY_DELAY  = 100_000; // µs

    public function __construct()
    {
        $db               = new Database();
        $this->pdo        = $db->connect();
        $this->docService = new DocumentService();
    }

    // =========================================================================
    // FIRST READING — Queue list
    //
    // Delegates to commFirstReadingIndex which handles all tabs (All,
    // Provincial Ordinance, Provincial Resolution, Communications).
    // The old single-list approach is preserved inside commFirstReadingIndex.
    // =========================================================================

    public function firstReadingIndex(): void
    {
        $this->commFirstReadingIndex();
    }

    // =========================================================================
    // FIRST READING — Detail / form
    // Routes Communication documents to commFirstReadingShow automatically.
    // =========================================================================

    public function firstReadingShow(): void
    {
        $documentId = (int) ($_GET['id'] ?? 0);
        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('plenary/first-reading');
        }

        // Peek at the document type to decide which form to show
        $docRow = $this->pdo->prepare("
            SELECT dt.name AS document_type_name
            FROM documents d
            LEFT JOIN document_types dt ON dt.id = d.document_type_id
            WHERE d.id = ? LIMIT 1
        ");
        $docRow->execute([$documentId]);
        $peek = $docRow->fetch();

        $typeName = strtolower(trim($peek['document_type_name'] ?? ''));
        if (strpos($typeName, 'communication') !== false
            || strpos($typeName, 'motion for reconsideration') !== false) {
            redirect('plenary/comm-first-reading/show?id=' . $documentId);
        }
        if ($this->isCasesTypeName($typeName)) {
            redirect('plenary/cases-first-reading/show?id=' . $documentId);
        }

        $this->firstReadingShowLegislative();
    }

    /**
     * First Reading detail for non-Communication (legislative) documents.
     * This is the original firstReadingShow logic.
     */
    private function firstReadingShowLegislative(): void
    {
        $userId     = auth_id();
        $documentId = (int) ($_GET['id'] ?? 0);
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }
        if ($documentId <= 0) { flash_set('error', 'Invalid document ID.'); redirect('plenary/first-reading'); }

        $document        = $this->requireDocument($documentId);
        $plenaryDetails  = $this->fetchPlenaryDetails($documentId);
        $authors         = $this->fetchAuthors($documentId, 'AUTHOR');
        $coAuthors       = $this->fetchAuthors($documentId, 'CO_AUTHOR');
        $docCommittees   = $this->fetchDocumentCommittees($documentId);
        $committees      = $this->fetchCommittees($documentId);
        $events          = $this->fetchEvents($documentId);
        $assignments     = $this->fetchAllAssignments($documentId);
        $existingReading = $this->fetchReading($documentId, 1);
        $documentAttachments = $this->fetchDocumentAttachments($documentId);

        // Ownership: must be ACCEPTED by this user
        $canAct = $this->isOwnedByUser($documentId, $userId);

        // Guard: document must be "Awaiting First Reading" and no reading row yet
        $awaitingStatusId = $this->requireStatusId('Awaiting First Reading');
        if ((int) $document['current_status_id'] !== $awaitingStatusId || $existingReading) {
            flash_set('error', 'This document is not eligible for First Reading processing at this time.');
            redirect('plenary/first-reading');
        }

        $pageTitle = 'First Reading — ' . htmlspecialchars($document['tracking_number']);
        $old     = old_get();
        $resubmissionReference = $this->docService->getResubmissionReference($documentId);
        $relatedResubmissions = $this->docService->getRelatedResubmissions($documentId);
        $resubmissionDetailRoute = 'plenary/inbox';
        require __DIR__ . '/../../../resources/views/plenary/first-reading/show.php';
    }

    // =========================================================================
    // FIRST READING — Process POST
    // =========================================================================

    public function firstReadingStore(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $documentId   = (int) ($_POST['document_id'] ?? 0);
        $action       = trim($_POST['first_reading_action'] ?? '');
        $readingDate  = trim($_POST['reading_date'] ?? '');
        $remarks      = trim($_POST['remarks'] ?? '');

        if ($documentId <= 0) { flash_set('error', 'Invalid document ID.'); redirect('plenary/first-reading'); }

        $validActions = ['REFERRED_TO_COMMITTEE', 'ADOPTED_SUSPENDED_RULES'];
        if (!in_array($action, $validActions, true)) {
            flash_set('error', 'Invalid First Reading action.');
            redirect('plenary/first-reading/show?id=' . $documentId);
        }

        // Date validation
        $errors = [];
        if ($readingDate === '' || !$this->isValidDate($readingDate)) {
            $errors[] = 'A valid Reading Date is required.';
        }
        if ($action === 'REFERRED_TO_COMMITTEE') {
            $committeeIds = array_filter(array_map('intval', (array) ($_POST['committee_ids'] ?? [])));
            if (empty($committeeIds)) {
                $errors[] = 'At least one Committee must be selected for referral.';
            }
        }
        if (!empty($errors)) {
            flash_set('errors', $errors);
            old_set($_POST);
            redirect('plenary/first-reading/show?id=' . $documentId);
        }

        $this->runTransaction(function () use ($documentId, $userId, $action, $readingDate, $remarks) {
            // ── Ownership + eligibility guard ──────────────────────────────
            $this->requireOwnedByUser($documentId, $userId);
            $document = $this->requireDocument($documentId);

            $awaitingStatusId = $this->requireStatusId('Awaiting First Reading');
            if ((int) $document['current_status_id'] !== $awaitingStatusId) {
                throw new RuntimeException('This document is not in "Awaiting First Reading" status.');
            }

            // ── Prevent duplicate reading row ──────────────────────────────
            $dup = $this->pdo->prepare(
                "SELECT id FROM plenary_readings WHERE document_id = ? AND reading_number = 1 LIMIT 1"
            );
            $dup->execute([$documentId]);
            if ($dup->fetch()) {
                throw new RuntimeException('First Reading has already been recorded for this document.');
            }

            // ── Insert plenary_readings row ────────────────────────────────
            $this->pdo->prepare("
                INSERT INTO plenary_readings
                    (document_id, reading_number, action, reading_date, remarks, performed_by)
                VALUES (?, 1, ?, ?, ?, ?)
            ")->execute([$documentId, $action, $readingDate, $remarks ?: null, $userId]);
            $readingId = (int) $this->pdo->lastInsertId();

            if ($action === 'REFERRED_TO_COMMITTEE') {
                $this->doReferToCommitteeFirstReading($documentId, $userId, $document);
            } else {
                // ADOPTED_SUSPENDED_RULES → straight to Second Reading
                $this->doAdoptedSuspendedRules($documentId, $userId, $document);
            }

            // ── Document event ─────────────────────────────────────────────
            $toStatusId = (int) $document['current_status_id']; // will be updated in sub-call
            // Re-fetch after update
            $newStatus = $this->pdo->prepare(
                "SELECT current_status_id FROM documents WHERE id = ? LIMIT 1"
            );
            $newStatus->execute([$documentId]);
            $toStatusId = (int) ($newStatus->fetchColumn() ?: $toStatusId);

            $this->insertEvent($documentId, 'PLENARY_FIRST_READING_COMPLETED', $userId, $toStatusId, $remarks, [
                'action'       => $action,
                'reading_date' => $readingDate,
                'reading_id'   => $readingId,
            ]);

            audit_log('UPDATE', 'Document', (string) $documentId, null, [
                'action'       => 'plenary_first_reading',
                'first_action' => $action,
                'reading_date' => $readingDate,
            ], "Plenary First Reading ({$action}) recorded for document ID {$documentId}");
        });

        flash_set('success', 'First Reading recorded successfully.');
        redirect('plenary/first-reading');
    }

    public function referredToCommitteeShow(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }

        $documentId = (int) ($_GET['id'] ?? 0);
        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('plenary/referred-to-committee');
        }

        $returnParams = [];
        $returnTab = trim((string) ($_GET['tab'] ?? ''));
        if (in_array($returnTab, ['in_committee', 'returned'], true)) {
            $returnParams['tab'] = $returnTab;
        }
        $returnSearch = trim((string) ($_GET['search'] ?? ''));
        if ($returnSearch !== '') {
            $returnParams['search'] = $returnSearch;
        }
        $returnDocumentType = (int) ($_GET['doc_type'] ?? 0);
        if ($returnDocumentType > 0) {
            $returnParams['doc_type'] = $returnDocumentType;
        }
        $returnPage = max(1, (int) ($_GET['page'] ?? 1));
        if ($returnPage > 1) {
            $returnParams['page'] = $returnPage;
        }
        $backUrl = BASE_URL . '/plenary/referred-to-committee'
            . ($returnParams !== [] ? '?' . http_build_query($returnParams) : '');

        $documentStmt = $this->pdo->prepare("
            SELECT d.id AS document_id, d.tracking_number, d.subject_matter,
                   d.date_received, d.time_received, d.current_phase, d.created_at,
                   d.updated_at, d.is_public, d.finalized_at, d.filed_at,
                   d.source_name, d.source_contact_number, d.source_address,
                   d.source_liaison_name, st.name AS source_type_name,
                   dt.name AS document_type_name, dt.badge_color AS document_type_badge_color,
                   ds.name AS document_status, ds.badge_color AS status_badge_color,
                   eo.name AS external_office_name, eo.abbreviation AS external_office_abbr,
                   h.name AS hospital_name, m.name AS municipality_name, m.type AS municipality_type,
                   creator.username AS created_by_username, updater.username AS updated_by_username,
                   owner.username AS current_owner_username
            FROM documents d
            LEFT JOIN document_types dt ON dt.id = d.document_type_id
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            LEFT JOIN source_types st ON st.id = d.source_type_id
            LEFT JOIN provincial_government_offices eo ON eo.id = d.external_office_id
            LEFT JOIN hospitals h ON h.id = d.hospital_id
            LEFT JOIN municities m ON m.id = d.municipality_id
            LEFT JOIN user_accounts creator ON creator.id = d.created_by
            LEFT JOIN user_accounts updater ON updater.id = d.updated_by
            LEFT JOIN user_accounts owner ON owner.id = d.current_owner_user_id
            WHERE d.id = ?
              AND (
                  EXISTS (SELECT 1 FROM plenary_readings pr
                          WHERE pr.document_id = d.id AND pr.reading_number = 1
                            AND pr.action = 'REFERRED_TO_COMMITTEE')
                  OR EXISTS (SELECT 1 FROM plenary_comm_first_reading pcfr
                             WHERE pcfr.document_id = d.id AND pcfr.decision = 'REFER_TO_COMMITTEE')
                  OR EXISTS (SELECT 1 FROM plenary_cases_first_reading pcfr
                             WHERE pcfr.document_id = d.id AND pcfr.decision = 'REFER_TO_COMMITTEE')
              )
            LIMIT 1
        ");
        $documentStmt->execute([$documentId]);
        $document = $documentStmt->fetch(PDO::FETCH_ASSOC);
        if (!$document) {
            flash_set('error', 'Referred document not found.');
            redirect('plenary/referred-to-committee');
        }

        $plenaryDetails = $this->fetchPlenaryDetails($documentId);

        $timeline = [];
        $eventStmt = $this->pdo->prepare("
            SELECT de.event_type, de.phase, de.remarks, de.metadata, de.created_at,
                   from_status.name AS from_status,
                   to_status.name AS to_status,
                   COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, '')), ''),
                            ua.username, '—') AS performed_by_name
            FROM document_events de
            LEFT JOIN document_statuses from_status ON from_status.id = de.from_status_id
            LEFT JOIN document_statuses to_status ON to_status.id = de.to_status_id
            LEFT JOIN user_accounts ua ON ua.id = de.performed_by
            LEFT JOIN user_info ui ON ui.user_account_id = de.performed_by
            WHERE de.document_id = ?
            ORDER BY de.created_at ASC, de.id ASC
        ");
        $eventStmt->execute([$documentId]);
        foreach ($eventStmt->fetchAll(PDO::FETCH_ASSOC) as $event) {
            $event['record_type'] = 'event';
            $event['title'] = ucwords(strtolower(str_replace('_', ' ', (string) $event['event_type'])));
            $metadata = json_decode((string) ($event['metadata'] ?? ''), true);
            $event['metadata'] = is_array($metadata) ? $metadata : [];
            $timeline[] = $event;
        }

        $readingStmt = $this->pdo->prepare("
            SELECT CONCAT('Plenary ', CASE reading_number WHEN 1 THEN 'First' WHEN 2 THEN 'Second'
                           ELSE CONCAT(reading_number, 'th') END, ' Reading — ',
                           REPLACE(action, '_', ' ')) AS title,
                   reading_date AS occurred_at, performed_at, remarks,
                   COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, '')), ''),
                            ua.username, '—') AS performed_by_name
            FROM plenary_readings pr
            LEFT JOIN user_accounts ua ON ua.id = pr.performed_by
            LEFT JOIN user_info ui ON ui.user_account_id = pr.performed_by
            WHERE pr.document_id = ?
            ORDER BY pr.reading_date ASC, pr.id ASC
        ");
        $readingStmt->execute([$documentId]);
        foreach ($readingStmt->fetchAll(PDO::FETCH_ASSOC) as $reading) {
            $timeline[] = [
                'record_type' => 'reading',
                'title' => ucwords(strtolower((string) $reading['title'])),
                'created_at' => $reading['occurred_at'] ?: $reading['performed_at'],
                'phase' => 'PLENARY',
                'performed_by_name' => $reading['performed_by_name'],
                'remarks' => $reading['remarks'],
                'from_status' => null,
                'to_status' => null,
                'metadata' => [],
            ];
        }

        foreach ([
            ['plenary_comm_first_reading', 'decision', 'reading_date', 'remarks', 'performed_by', 'Communication First Reading'],
            ['plenary_cases_first_reading', 'decision', 'reading_date', 'remarks', 'performed_by', 'Cases First Reading'],
        ] as [$table, $decisionColumn, $dateColumn, $remarksColumn, $userColumn, $label]) {
            $stmt = $this->pdo->prepare("
                SELECT {$decisionColumn} AS decision, {$dateColumn} AS occurred_at,
                       {$remarksColumn} AS remarks, performed_at,
                       COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, '')), ''),
                                ua.username, '—') AS performed_by_name
                FROM {$table} fr
                LEFT JOIN user_accounts ua ON ua.id = fr.{$userColumn}
                LEFT JOIN user_info ui ON ui.user_account_id = fr.{$userColumn}
                WHERE fr.document_id = ? AND fr.decision = 'REFER_TO_COMMITTEE'
                ORDER BY fr.id ASC
            ");
            $stmt->execute([$documentId]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $firstReading) {
                $timeline[] = [
                    'record_type' => 'reading',
                    'title' => $label . ' — ' . ucwords(strtolower(str_replace('_', ' ', (string) $firstReading['decision']))),
                    'created_at' => $firstReading['occurred_at'] ?: $firstReading['performed_at'],
                    'phase' => 'PLENARY',
                    'performed_by_name' => $firstReading['performed_by_name'],
                    'remarks' => $firstReading['remarks'],
                    'from_status' => null,
                    'to_status' => null,
                    'metadata' => [],
                ];
            }
        }

        $hearingStmt = $this->pdo->prepare("
            SELECT ch.outcome, ch.remarks, ch.performed_at,
                   ag.agenda_number, ag.agenda_date, ag.agenda_time, ag.venue,
                   COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, '')), ''),
                            ua.username, '—') AS performed_by_name,
                   (SELECT GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ', ')
                    FROM agenda_committees ac
                    INNER JOIN committees c ON c.id = ac.committee_id
                    WHERE ac.agenda_id = ag.id) AS committee_names
            FROM committee_hearings ch
            LEFT JOIN agendas ag ON ag.id = ch.agenda_id
            LEFT JOIN user_accounts ua ON ua.id = ch.performed_by
            LEFT JOIN user_info ui ON ui.user_account_id = ch.performed_by
            WHERE ch.document_id = ?
            ORDER BY ch.performed_at ASC, ch.id ASC
        ");
        $hearingStmt->execute([$documentId]);
        $hearings = $hearingStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($hearings as $hearing) {
            $metadata = [];
            if (!empty($hearing['agenda_date'])) {
                $metadata[] = 'Agenda: ' . date('M j, Y', strtotime($hearing['agenda_date']));
            }
            if (!empty($hearing['agenda_time'])) {
                $metadata[] = 'Time: ' . date('g:i A', strtotime($hearing['agenda_time']));
            }
            if (!empty($hearing['venue'])) {
                $metadata[] = 'Venue: ' . $hearing['venue'];
            }
            if (!empty($hearing['committee_names'])) {
                $metadata[] = 'Committee(s): ' . $hearing['committee_names'];
            }
            $timeline[] = [
                'record_type' => 'hearing',
                'title' => 'Committee Hearing — ' . ucwords(strtolower((string) $hearing['outcome'])),
                'created_at' => $hearing['performed_at'],
                'phase' => 'COMMITTEE',
                'performed_by_name' => $hearing['performed_by_name'],
                'remarks' => $hearing['remarks'],
                'from_status' => null,
                'to_status' => null,
                'metadata' => $metadata,
            ];
        }

        $reportStmt = $this->pdo->prepare("
            SELECT cr.id, cr.report_type, cr.report_number, cr.summary_of_findings,
                   cr.created_at, cr.returned_to_plenary_at,
                   COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(created_user.first_name, ''), NULLIF(created_user.last_name, '')), ''),
                            created_account.username, '—') AS created_by_name,
                   COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(returned_user.first_name, ''), NULLIF(returned_user.last_name, '')), ''),
                            returned_account.username, '—') AS returned_by_name,
                   (SELECT GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ', ')
                    FROM committee_report_committees crc
                    INNER JOIN committees c ON c.id = crc.committee_id
                    WHERE crc.committee_report_id = cr.id) AS committee_names
            FROM committee_report_documents crd
            INNER JOIN committee_reports cr ON cr.id = crd.committee_report_id
            LEFT JOIN user_accounts created_account ON created_account.id = cr.created_by
            LEFT JOIN user_info created_user ON created_user.user_account_id = cr.created_by
            LEFT JOIN user_accounts returned_account ON returned_account.id = cr.returned_to_plenary_by
            LEFT JOIN user_info returned_user ON returned_user.user_account_id = cr.returned_to_plenary_by
            WHERE crd.document_id = ?
            ORDER BY cr.created_at ASC, cr.id ASC
        ");
        $reportStmt->execute([$documentId]);
        $reports = $reportStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($reports as $report) {
            $reportLabel = ($report['report_type'] ?? '') === 'JOINT_COMMITTEE_REPORT'
                ? 'Joint Committee Report'
                : 'Committee Report';
            $timeline[] = [
                'record_type' => 'report',
                'title' => $reportLabel . ' prepared' . (!empty($report['report_number']) ? ' — #' . $report['report_number'] : ''),
                'created_at' => $report['created_at'],
                'phase' => 'COMMITTEE',
                'performed_by_name' => $report['created_by_name'],
                'remarks' => $report['summary_of_findings'],
                'from_status' => null,
                'to_status' => null,
                'metadata' => !empty($report['committee_names']) ? ['Committee(s): ' . $report['committee_names']] : [],
            ];
            if (!empty($report['returned_to_plenary_at'])) {
                $timeline[] = [
                    'record_type' => 'report',
                    'title' => $reportLabel . ' returned to Plenary',
                    'created_at' => $report['returned_to_plenary_at'],
                    'phase' => 'COMMITTEE',
                    'performed_by_name' => $report['returned_by_name'],
                    'remarks' => null,
                    'from_status' => null,
                    'to_status' => null,
                    'metadata' => !empty($report['report_number']) ? ['Report number: ' . $report['report_number']] : [],
                ];
            }
        }

        $caseStmt = $this->pdo->prepare("
            SELECT cc.*,
                   COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(assigned_user.first_name, ''), NULLIF(assigned_user.last_name, '')), ''),
                            assigned_account.username, '—') AS assigned_by_name,
                   COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(final_user.first_name, ''), NULLIF(final_user.last_name, '')), ''),
                            final_account.username, '—') AS finalized_by_name
            FROM committee_cases cc
            LEFT JOIN user_accounts assigned_account ON assigned_account.id = cc.assigned_by
            LEFT JOIN user_info assigned_user ON assigned_user.user_account_id = cc.assigned_by
            LEFT JOIN user_accounts final_account ON final_account.id = cc.finalized_by
            LEFT JOIN user_info final_user ON final_user.user_account_id = cc.finalized_by
            WHERE cc.document_id = ?
            ORDER BY cc.id DESC LIMIT 1
        ");
        $caseStmt->execute([$documentId]);
        $caseRecord = $caseStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $caseActions = [];
        $caseActionAttachments = [];
        if ($caseRecord) {
            $caseActionStmt = $this->pdo->prepare("
                SELECT cca.id, cca.action_type, cca.action_date, cca.description, cca.notes, cca.created_at,
                       COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, '')), ''),
                                ua.username, '—') AS created_by_name
                FROM committee_case_actions cca
                LEFT JOIN user_accounts ua ON ua.id = cca.created_by
                LEFT JOIN user_info ui ON ui.user_account_id = cca.created_by
                WHERE cca.case_id = ?
                ORDER BY cca.action_date ASC, cca.created_at ASC, cca.id ASC
            ");
            $caseActionStmt->execute([(int) $caseRecord['id']]);
            $caseActions = $caseActionStmt->fetchAll(PDO::FETCH_ASSOC);
            $caseActionAttachmentStmt = $this->pdo->prepare("
                SELECT action_id, file_name, stored_path, mime_type, file_size, created_at
                FROM committee_case_action_attachments
                WHERE action_id IN (
                    SELECT id FROM committee_case_actions WHERE case_id = ?
                )
                ORDER BY created_at ASC, id ASC
            ");
            $caseActionAttachmentStmt->execute([(int) $caseRecord['id']]);
            foreach ($caseActionAttachmentStmt->fetchAll(PDO::FETCH_ASSOC) as $attachment) {
                $caseActionAttachments[(int) $attachment['action_id']][] = $attachment;
            }
            foreach ($caseActions as $caseAction) {
                $actionDetails = [];
                if (!empty($caseAction['description'])) {
                    $actionDetails[] = $caseAction['description'];
                }
                if (!empty($caseAction['notes'])) {
                    $actionDetails[] = $caseAction['notes'];
                }
                $timeline[] = [
                    'record_type' => 'case_action',
                    'title' => 'Case Action — ' . $caseAction['action_type'],
                    'created_at' => $caseAction['action_date'] ?: $caseAction['created_at'],
                    'phase' => 'COMMITTEE',
                    'performed_by_name' => $caseAction['created_by_name'],
                    'remarks' => implode("\n\n", $actionDetails),
                    'from_status' => null,
                    'to_status' => null,
                    'metadata' => array_map(
                        static fn(array $file): string => 'Action attachment: ' . $file['file_name'],
                        $caseActionAttachments[(int) $caseAction['id']] ?? []
                    ),
                ];
            }
            if (!empty($caseRecord['finalized_at'])) {
                $timeline[] = [
                    'record_type' => 'case_outcome',
                    'title' => 'Case Final Outcome — ' . ucwords(strtolower((string) $caseRecord['final_outcome'])),
                    'created_at' => $caseRecord['finalized_at'],
                    'phase' => 'COMMITTEE',
                    'performed_by_name' => $caseRecord['finalized_by_name'],
                    'remarks' => $caseRecord['final_outcome_remarks'],
                    'from_status' => null,
                    'to_status' => null,
                    'metadata' => [],
                ];
            }
        }

        foreach ([
            ['plenary_committee_report_adoptions', 'decision', 'remarks', 'adopted_at', 'adopted_by', 'Committee Report adopted'],
            ['plenary_comm_adoptions', 'resolution_number', 'remarks', 'adopted_at', 'adopted_by', 'Communication finalized'],
            ['plenary_cases_adoptions', 'resolution_number', 'remarks', 'adopted_at', 'adopted_by', 'Cases Committee Report adopted'],
        ] as [$table, $valueColumn, $remarksColumn, $dateColumn, $userColumn, $label]) {
            $adoptionStmt = $this->pdo->prepare("
                SELECT adoption.{$valueColumn} AS adoption_value,
                       adoption.{$remarksColumn} AS remarks,
                       adoption.{$dateColumn} AS adopted_at,
                       COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, '')), ''),
                                ua.username, '—') AS adopted_by_name
                FROM {$table} adoption
                LEFT JOIN user_accounts ua ON ua.id = adoption.{$userColumn}
                LEFT JOIN user_info ui ON ui.user_account_id = adoption.{$userColumn}
                WHERE adoption.document_id = ?
            ");
            $adoptionStmt->execute([$documentId]);
            foreach ($adoptionStmt->fetchAll(PDO::FETCH_ASSOC) as $adoption) {
                $value = trim((string) ($adoption['adoption_value'] ?? ''));
                $timeline[] = [
                    'record_type' => 'adoption',
                    'title' => $label . ($value !== '' ? ' — ' . ucwords(strtolower(str_replace('_', ' ', $value))) : ''),
                    'created_at' => $adoption['adopted_at'],
                    'phase' => 'PLENARY',
                    'performed_by_name' => $adoption['adopted_by_name'],
                    'remarks' => $adoption['remarks'],
                    'from_status' => null,
                    'to_status' => null,
                    'metadata' => [],
                ];
            }
        }

        usort($timeline, static function (array $a, array $b): int {
            $aTime = strtotime((string) ($a['created_at'] ?? '')) ?: 0;
            $bTime = strtotime((string) ($b['created_at'] ?? '')) ?: 0;
            return $aTime <=> $bTime;
        });

        $committeeStmt = $this->pdo->prepare("
            SELECT c.name
            FROM document_committees dc
            INNER JOIN committees c ON c.id = dc.committee_id
            WHERE dc.document_id = ?
            ORDER BY c.name
        ");
        $committeeStmt->execute([$documentId]);
        $committees = $committeeStmt->fetchAll(PDO::FETCH_COLUMN);

        $authorStmt = $this->pdo->prepare("
            SELECT CONCAT_WS(' ', NULLIF(sm.first_name, ''), NULLIF(sm.middle_name, ''),
                                  NULLIF(sm.last_name, ''), NULLIF(sm.suffix, '')) AS full_name,
                   da.author_role
            FROM document_authors da
            INNER JOIN sp_members sm ON sm.sp_member_id = da.sp_member_id
            WHERE da.document_id = ?
            ORDER BY da.sort_order ASC, da.id ASC
        ");
        $authorStmt->execute([$documentId]);
        $authors = $authorStmt->fetchAll(PDO::FETCH_ASSOC);

        $documentAttachmentStmt = $this->pdo->prepare("
            SELECT file_name, stored_path, mime_type, file_size, phase, attachment_type, created_at
            FROM document_attachments
            WHERE document_id = ?
            ORDER BY created_at ASC, id ASC
        ");
        $documentAttachmentStmt->execute([$documentId]);
        $documentAttachments = $documentAttachmentStmt->fetchAll(PDO::FETCH_ASSOC);

        $adoptionFiles = [];
        foreach ([
            ['plenary_comm_resolution_files', 'original_filename', 'file_path', 'uploaded_at'],
            ['plenary_cases_adoption_files', 'original_filename', 'file_path', 'uploaded_at'],
        ] as [$table, $nameColumn, $pathColumn, $dateColumn]) {
            $fileStmt = $this->pdo->prepare("
                SELECT {$nameColumn} AS file_name, {$pathColumn} AS stored_path,
                       mime_type, file_size, {$dateColumn} AS created_at
                FROM {$table}
                WHERE document_id = ?
                ORDER BY {$dateColumn} ASC, id ASC
            ");
            $fileStmt->execute([$documentId]);
            foreach ($fileStmt->fetchAll(PDO::FETCH_ASSOC) as $file) {
                $adoptionFiles[] = $file;
            }
        }

        $secondReadingDetailsStmt = $this->pdo->prepare("
            SELECT approved_no, date_finalized, approved_subject_matter,
                   date_deferred, deferred_remarks, date_withdrawn, withdrawal_remark,
                   compliance_file_name, compliance_file_path, compliance_mime_type,
                   compliance_file_size, compliance_uploaded_at
            FROM plenary_second_reading_details
            WHERE document_id = ?
            ORDER BY id ASC
        ");
        $secondReadingDetailsStmt->execute([$documentId]);
        $secondReadingDetails = $secondReadingDetailsStmt->fetchAll(PDO::FETCH_ASSOC);

        $routes = [];
        $routesStmt = $this->pdo->prepare("
            SELECT dr.id, dr.from_phase, dr.to_phase, dr.remarks,
                   dr.created_at AS routed_at,
                   rb.username AS routed_by_username,
                   rr.name AS routed_to_role_name,
                   ro.name AS routing_option_name
            FROM document_routes dr
            LEFT JOIN user_accounts rb ON rb.id = dr.routed_by
            LEFT JOIN roles rr ON rr.id = dr.routed_to_role_id
            LEFT JOIN routing_options ro ON ro.id = dr.routing_option_id
            WHERE dr.document_id = ?
            ORDER BY dr.created_at ASC, dr.id ASC
        ");
        $routesStmt->execute([$documentId]);
        $routes = $routesStmt->fetchAll(PDO::FETCH_ASSOC);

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
        $assignments = $assignmentsStmt->fetchAll(PDO::FETCH_ASSOC);

        $checklistItems = [];
        $checklistStmt = $this->pdo->prepare("
            SELECT dci.id, dci.is_completed, dci.completed_at,
                   c.name AS checklist_name, c.description AS checklist_description,
                   cu.username AS completed_by_username
            FROM document_checklist_items dci
            INNER JOIN checklists c ON c.id = dci.checklist_id
            LEFT JOIN user_accounts cu ON cu.id = dci.completed_by
            WHERE dci.document_id = ?
            ORDER BY c.name ASC
        ");
        $checklistStmt->execute([$documentId]);
        $checklistItems = $checklistStmt->fetchAll(PDO::FETCH_ASSOC);

        $attachmentStmt = $this->pdo->prepare("
            SELECT cr.id AS report_id, cra.file_name, cra.stored_path, cra.mime_type,
                   cra.file_size, cra.created_at
            FROM committee_report_documents crd
            INNER JOIN committee_reports cr ON cr.id = crd.committee_report_id
            INNER JOIN committee_report_attachments cra ON cra.committee_report_id = cr.id
            WHERE crd.document_id = ?
            ORDER BY cra.created_at ASC, cra.id ASC
        ");
        $attachmentStmt->execute([$documentId]);
        $reportAttachments = $attachmentStmt->fetchAll(PDO::FETCH_ASSOC);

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

        $committeeHearings = $hearings;
        $committeeCase = $caseRecord;
        $committeeReports = $reports;
        $committeeCaseActions = $caseActions;

        $resubmissionReference = $this->docService->getResubmissionReference($documentId);
        $relatedResubmissions = $this->docService->getRelatedResubmissions($documentId);
        $resubmissionDetailRoute = 'plenary/inbox';
        $pageTitle = 'Legislative Document History — ' . $document['tracking_number'];
        require __DIR__ . '/../../../resources/views/plenary/referred-to-committee/show.php';
    }

    // =========================================================================
    // REFERRED TO COMMITTEE — tracking list (documents referred at First Reading)
    //
    // This is a read-only tracking view. It reuses the SAME shared document
    // status column (documents.current_status_id) every other division reads.
    // No Plenary-only status is introduced.
    //
    //   "In Committee" tab  = referred at First Reading AND still with the
    //                        committee (status is neither "Returned to Plenary"
    //                        nor "Awaiting Second Reading", and no Second Reading
    //                        row exists yet).
    //   "Returned" tab     = referred at First Reading AND the committee
    //                        workflow has set status = "Returned to Plenary"
    //                        (set by CommitteeReportsController::returnToPlenary)
    //                        and the document has NOT yet been advanced.
    //
    // Adoption decisions on the Returned tab either send approved documents to
    // Second Reading or archive disapproved reports on Plenary Reports.
    // =========================================================================

    public function referredToCommitteeIndex(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $tab    = trim($_GET['tab'] ?? 'in_committee');
        $validTabs = ['in_committee', 'returned', 'remanded', 'withdrawn', 'noted'];
        if (!in_array($tab, $validTabs, true)) {
            $tab = 'in_committee';
        }
        $search  = trim($_GET['search'] ?? '');
        $documentTypeId = max(0, (int) ($_GET['doc_type'] ?? 0));
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $documentTypesStmt = $this->pdo->query("
            SELECT id, name
            FROM document_types
            WHERE is_active = 1 AND is_deleted = 0
            ORDER BY name ASC
        ");
        $documentTypes = $documentTypesStmt->fetchAll(PDO::FETCH_ASSOC);

        // Shared statuses — resolved by name at runtime (never hardcoded).
        $returnedStatusId  = $this->requireStatusId('Returned to Plenary');
        $awaitingSecondId  = $this->requireStatusId('Awaiting Second Reading');
        $commReferredId    = $this->requireStatusId('Plenary Comm: Referred to Committee');
        $outcomeStatusIds = [
            'remanded'  => $this->requireStatusId('Remanded'),
            'withdrawn' => $this->requireStatusId('Withdrawn'),
            'noted'     => $this->requireStatusId('Noted'),
        ];

        // Base: referred at Legislative First Reading (plenary_readings) OR
        //       at Comm First Reading (plenary_comm_first_reading) OR
        //       at Cases / Petitions First Reading (plenary_cases_first_reading),
        //       AND not yet finalized via any adoption path, and no 2nd Reading row.
        $baseWhere = "
            (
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
        ";

        if ($tab === 'returned') {
            $tabWhere  = " AND d.current_status_id = ? ";
            $tabParams = [$returnedStatusId];
        } elseif (isset($outcomeStatusIds[$tab])) {
            $tabWhere  = " AND d.current_status_id = ? ";
            $tabParams = [$outcomeStatusIds[$tab]];
        } else {
            // Keep documents with a recorded committee disposition in their own tabs.
            $tabWhere  = " AND d.current_status_id NOT IN (?, ?, ?, ?, ?) ";
            $tabParams = [
                $returnedStatusId,
                $awaitingSecondId,
                $outcomeStatusIds['remanded'],
                $outcomeStatusIds['withdrawn'],
                $outcomeStatusIds['noted'],
            ];
        }

        $whereExtra  = '';
        $whereParams = [];
        if ($search !== '') {
            $whereExtra   = " AND (d.tracking_number LIKE ? OR d.subject_matter LIKE ?) ";
            $whereParams[] = "%{$search}%";
            $whereParams[] = "%{$search}%";
        }
        if ($documentTypeId > 0) {
            $whereExtra .= " AND d.document_type_id = ? ";
            $whereParams[] = $documentTypeId;
        }

        // ── Count for the active tab ─────────────────────────────────────────
        $countStmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM documents d
            WHERE {$baseWhere} {$tabWhere} {$whereExtra}
        ");
        $countStmt->execute([...$tabParams, ...$whereParams]);
        $total      = (int) $countStmt->fetchColumn();
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * $perPage;

        // ── List rows for the active tab ─────────────────────────────────────
        $listStmt = $this->pdo->prepare("
            SELECT
                d.id               AS document_id,
                d.tracking_number,
                d.subject_matter,
                d.date_received,
                d.current_phase,
                d.current_status_id,
                ds.name            AS status,
                CASE
                    WHEN LOWER(COALESCE(dt.name, '')) LIKE '%complaint%'
                      OR LOWER(COALESCE(dt.name, '')) LIKE '%administrative case%'
                    THEN (
                        SELECT cc.final_outcome
                        FROM committee_cases cc
                        WHERE cc.document_id = d.id
                        ORDER BY cc.id DESC
                        LIMIT 1
                    )
                    ELSE (
                        SELECT ch.outcome
                        FROM committee_hearings ch
                        WHERE ch.document_id = d.id
                        ORDER BY ch.id DESC
                        LIMIT 1
                    )
                END AS committee_hearing_outcome,
                dt.name            AS document_type_name,
                dt.badge_color     AS document_type_badge_color,
                pdd.proposed_number,
                pdd.target_first_reading_date,
                pdd.session_type,
                pr1.reading_date   AS referred_date,
                pr1.remarks        AS referral_remarks,
                (SELECT MAX(cr.returned_to_plenary_at)
                 FROM committee_report_documents crd
                 INNER JOIN committee_reports cr ON cr.id = crd.committee_report_id
                 WHERE crd.document_id = d.id
                   AND cr.returned_to_plenary_at IS NOT NULL) AS returned_at,
                (SELECT ab.username
                 FROM document_assignments da2
                 INNER JOIN user_accounts ab ON ab.id = da2.accepted_by
                 WHERE da2.document_id = d.id AND da2.phase = d.current_phase
                   AND da2.decision = 'ACCEPTED' AND da2.completed_at IS NULL
                 ORDER BY da2.id DESC LIMIT 1) AS accepted_by_username,
                (SELECT CONCAT_WS(' ', NULLIF(ui.first_name,''), NULLIF(ui.last_name,''))
                 FROM document_assignments da3
                 INNER JOIN user_info ui ON ui.user_account_id = da3.accepted_by
                 WHERE da3.document_id = d.id AND da3.phase = d.current_phase
                   AND da3.decision = 'ACCEPTED' AND da3.completed_at IS NULL
                 ORDER BY da3.id DESC LIMIT 1) AS accepted_by_name
            FROM documents d
            LEFT JOIN document_statuses        ds  ON ds.id  = d.current_status_id
            LEFT JOIN document_types           dt  ON dt.id  = d.document_type_id
            LEFT JOIN plenary_document_details pdd ON pdd.document_id = d.id
            LEFT JOIN plenary_readings         pr1 ON pr1.document_id = d.id AND pr1.reading_number = 1
            WHERE {$baseWhere} {$tabWhere} {$whereExtra}
            ORDER BY pr1.performed_at DESC, pr1.id DESC
            LIMIT ? OFFSET ?
        ");
        $listStmt->execute([...$tabParams, ...$whereParams, $perPage, $offset]);
        $documents = $listStmt->fetchAll();

        // ── Tab counts (ignoring search, for the nav badges) ─────────────────
        $countIn = $this->pdo->prepare("
            SELECT COUNT(*) FROM documents d
            WHERE {$baseWhere}
              AND d.current_status_id NOT IN (?, ?, ?, ?, ?)
        ");
        $countIn->execute([
            $returnedStatusId,
            $awaitingSecondId,
            $outcomeStatusIds['remanded'],
            $outcomeStatusIds['withdrawn'],
            $outcomeStatusIds['noted'],
        ]);
        $inCommitteeCount = (int) $countIn->fetchColumn();

        $countRet = $this->pdo->prepare("
            SELECT COUNT(*) FROM documents d
            WHERE {$baseWhere}
              AND d.current_status_id = ?
        ");
        $countRet->execute([$returnedStatusId]);
        $returnedCount = (int) $countRet->fetchColumn();

        $outcomeCounts = [];
        $countOutcome = $this->pdo->prepare("
            SELECT d.current_status_id, COUNT(*) AS total
            FROM documents d
            WHERE {$baseWhere}
              AND d.current_status_id IN (?, ?, ?)
            GROUP BY d.current_status_id
        ");
        $countOutcome->execute(array_values($outcomeStatusIds));
        foreach ($countOutcome->fetchAll(PDO::FETCH_ASSOC) as $outcomeCount) {
            $statusKey = array_search((int) $outcomeCount['current_status_id'], $outcomeStatusIds, true);
            if ($statusKey !== false) {
                $outcomeCounts[$statusKey] = (int) $outcomeCount['total'];
            }
        }
        foreach ($outcomeStatusIds as $outcomeTab => $_statusId) {
            $outcomeCounts[$outcomeTab] = $outcomeCounts[$outcomeTab] ?? 0;
        }

        // Per-row flag: the "Proceed to 2nd Reading" OR "Adopt Committee Report" button
        // is available only after the committee workflow has actually returned the document.
        // For Communication and Cases documents, use their document-specific
        // adoption forms; Cases outcomes are sourced from committee_cases.
        foreach ($documents as &$row) {
            $row['can_advance']   = ((int) $row['current_status_id'] === $returnedStatusId);
            $typeName = strtolower(trim($row['document_type_name'] ?? ''));
            $row['is_comm']   = strpos($typeName, 'communication') !== false
                             || strpos($typeName, 'motion for reconsideration') !== false;
            $row['is_mfr']    = strpos($typeName, 'motion for reconsideration') !== false;
            $row['is_cases']  = $this->isCasesTypeName($typeName);

            // Check if this comm was referred via plenary_comm_first_reading
            $row['is_plenary_comm_referred'] = false;
            if ($row['is_comm']) {
                $pcfrRow = $this->pdo->prepare("
                    SELECT id FROM plenary_comm_first_reading
                    WHERE document_id = ? AND decision = 'REFER_TO_COMMITTEE'
                    LIMIT 1
                ");
                $pcfrRow->execute([(int) $row['document_id']]);
                $row['is_plenary_comm_referred'] = (bool) $pcfrRow->fetch();
            }

            // Check if this cases doc was referred via plenary_cases_first_reading
            $row['is_plenary_cases_referred'] = false;
            if ($row['is_cases']) {
                $pcasesRow = $this->pdo->prepare("
                    SELECT id FROM plenary_cases_first_reading
                    WHERE document_id = ? AND decision = 'REFER_TO_COMMITTEE'
                    LIMIT 1
                ");
                $pcasesRow->execute([(int) $row['document_id']]);
                $row['is_plenary_cases_referred'] = (bool) $pcasesRow->fetch();
            }
        }
        unset($row);

        $pageTitle = 'Referred to Committee';
        require __DIR__ . '/../../../resources/views/plenary/referred-to-committee/index.php';
    }

    // =========================================================================
    // SECOND READING — Queue list
    // =========================================================================

    public function secondReadingIndex(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $filter  = trim($_GET['filter'] ?? 'pending');
        if (!in_array($filter, ['pending', 'deferred', 'withdrawn', 'approved'], true)) {
            $filter = 'pending';
        }
        $search  = trim($_GET['search'] ?? '');
        $documentTypeId = max(0, (int) ($_GET['doc_type'] ?? 0));
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $documentTypesStmt = $this->pdo->query("
            SELECT id, name
            FROM document_types
            WHERE is_active = 1 AND is_deleted = 0
            ORDER BY name ASC
        ");
        $documentTypes = $documentTypesStmt->fetchAll(PDO::FETCH_ASSOC);

        // Map filter to status name(s)
        $statusMap = [
            'pending'   => ['Awaiting Second Reading'],
            'deferred'  => ['Second Reading Deferred'],
            'withdrawn' => ['Withdrawn from Second Reading'],
            'approved'  => ['Second Reading Approved'],
        ];
        $statusNames = $statusMap[$filter];

        // Fetch the IDs dynamically
        $placeholders = implode(',', array_fill(0, count($statusNames), '?'));
        $statusRows   = $this->pdo->prepare("
            SELECT id, name FROM document_statuses
            WHERE name IN ({$placeholders}) AND is_active = 1 AND is_deleted = 0
        ");
        $statusRows->execute($statusNames);
        $statusIds = array_column($statusRows->fetchAll(), 'id');

        if (empty($statusIds)) {
            $documents = [];
            $total = 0;
            $totalPages = 1;
        } else {
            $idPlaceholders = implode(',', array_fill(0, count($statusIds), '?'));
            $whereParams = $statusIds;
            $whereExtra  = '';
            if ($search !== '') {
                $whereExtra   = " AND (d.tracking_number LIKE ? OR d.subject_matter LIKE ?)";
                $whereParams[] = "%{$search}%";
                $whereParams[] = "%{$search}%";
            }
            if ($documentTypeId > 0) {
                $whereExtra .= " AND d.document_type_id = ?";
                $whereParams[] = $documentTypeId;
            }

            $countStmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM documents d
                WHERE d.current_status_id IN ({$idPlaceholders}) {$whereExtra}
            ");
            $countStmt->execute($whereParams);
            $total      = (int) $countStmt->fetchColumn();
            $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
            $page       = min($page, $totalPages);
            $offset     = ($page - 1) * $perPage;

            $listStmt = $this->pdo->prepare("
                SELECT
                    d.id               AS document_id,
                    d.tracking_number,
                    d.subject_matter,
                    d.date_received,
                    d.current_phase,
                    ds.name            AS status,
                    ds.badge_color     AS status_badge_color,
                    dt.name            AS document_type_name,
                    dt.badge_color     AS document_type_badge_color,
                    pdd.proposed_number,
                    pdd.session_type,
                    -- Latest second reading row (for deferred/withdrawn info)
                    pr2.action         AS second_reading_action,
                    pr2.reading_date   AS second_reading_date,
                    -- Approval info
                    psrd.approved_no,
                    psrd.date_finalized,
                    psrd.date_deferred,
                    psrd.date_withdrawn,
                    -- Accepted-by info
                    da_a.accepted_by,
                    ab.username        AS accepted_by_username,
                    CONCAT_WS(' ', NULLIF(aui.first_name,''), NULLIF(aui.last_name,''))
                                       AS accepted_by_name
                FROM documents d
                LEFT JOIN document_statuses        ds  ON ds.id  = d.current_status_id
                LEFT JOIN document_types           dt  ON dt.id  = d.document_type_id
                LEFT JOIN plenary_document_details pdd ON pdd.document_id = d.id
                LEFT JOIN plenary_readings         pr2 ON pr2.document_id = d.id AND pr2.reading_number = 2
                LEFT JOIN plenary_second_reading_details psrd ON psrd.reading_id = pr2.id
                LEFT JOIN (
                    SELECT document_id, accepted_by
                    FROM document_assignments
                    WHERE phase = 'PLENARY' AND decision = 'ACCEPTED' AND completed_at IS NULL
                    ORDER BY id DESC LIMIT 1
                ) da_a ON da_a.document_id = d.id
                LEFT JOIN user_accounts ab  ON ab.id  = da_a.accepted_by
                LEFT JOIN user_info     aui ON aui.user_account_id = da_a.accepted_by
                WHERE d.current_status_id IN ({$idPlaceholders}) {$whereExtra}
                ORDER BY d.created_at DESC, d.id DESC
                LIMIT ? OFFSET ?
            ");
            $listStmt->execute([...$whereParams, $perPage, $offset]);
            $documents = $listStmt->fetchAll();
        }

        // Tab counts
        $tabCounts = $this->fetchSecondReadingTabCounts();

        $pageTitle = 'Second Reading';
        $currentFilter = $filter;
        require __DIR__ . '/../../../resources/views/plenary/second-reading/index.php';
    }

    // =========================================================================
    // SECOND READING — Detail / form
    // =========================================================================

    public function secondReadingShow(): void
    {
        $userId     = auth_id();
        $documentId = (int) ($_GET['id'] ?? 0);
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }
        if ($documentId <= 0) { flash_set('error', 'Invalid document ID.'); redirect('plenary/second-reading'); }

        $document       = $this->requireDocument($documentId);
        $plenaryDetails = $this->fetchPlenaryDetails($documentId);
        $authors        = $this->fetchAuthors($documentId, 'AUTHOR');
        $coAuthors      = $this->fetchAuthors($documentId, 'CO_AUTHOR');
        $docCommittees  = $this->fetchDocumentCommittees($documentId);
        $committees     = $this->fetchCommittees($documentId);
        $events         = $this->fetchEvents($documentId);
        $firstReading   = $this->fetchReading($documentId, 1);
        $secondReading  = $this->fetchReading($documentId, 2);
        $assignments    = $this->fetchAllAssignments($documentId);
        $documentAttachments = $this->fetchDocumentAttachments($documentId);
        $secondReadingDetails = $secondReading
            ? $this->fetchSecondReadingDetails((int) $secondReading['id'])
            : null;

        $plenaryReadingsStmt = $this->pdo->prepare("
            SELECT reading_number, action, reading_date, remarks
            FROM plenary_readings
            WHERE document_id = ?
            ORDER BY reading_number ASC, reading_date ASC, id ASC
        ");
        $plenaryReadingsStmt->execute([$documentId]);
        $plenaryReadings = $plenaryReadingsStmt->fetchAll(PDO::FETCH_ASSOC);

        $committeeHearingsStmt = $this->pdo->prepare("
            SELECT ch.*, a.agenda_number, a.agenda_date, a.agenda_time, a.venue
            FROM committee_hearings ch
            LEFT JOIN agendas a ON a.id = ch.agenda_id
            WHERE ch.document_id = ?
            ORDER BY ch.performed_at DESC, ch.id DESC
        ");
        $committeeHearingsStmt->execute([$documentId]);
        $committeeHearings = $committeeHearingsStmt->fetchAll(PDO::FETCH_ASSOC);
        $committeeCase = $this->fetchCommitteeCaseForDocument($documentId);
        $committeeCaseActions = $committeeCase
            ? $this->fetchCaseProceedingsForDocument((int) $committeeCase['id'])
            : [];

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

        $canAct = $this->isOwnedByUser($documentId, $userId);

        // Eligible status: Awaiting Second Reading OR Second Reading Deferred
        $eligibleStatuses = ['Awaiting Second Reading', 'Second Reading Deferred'];
        $eligibleIds = array_map(
            fn($n) => $this->requireStatusId($n),
            $eligibleStatuses
        );
        $inEligibleStatus = in_array((int) $document['current_status_id'], $eligibleIds, true);

        // Deferred details
        $isDeferred = (int) $document['current_status_id'] === $this->requireStatusId('Second Reading Deferred');

        $pageTitle = 'Second Reading — ' . htmlspecialchars($document['tracking_number']);
        $old     = old_get();
        $resubmissionReference = $this->docService->getResubmissionReference($documentId);
        $relatedResubmissions = $this->docService->getRelatedResubmissions($documentId);
        $resubmissionDetailRoute = 'plenary/inbox';
        require __DIR__ . '/../../../resources/views/plenary/second-reading/show.php';
    }

    public function validateSecondReadingNumber(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $userId = auth_id();
        if ($userId === null) {
            http_response_code(401);
            echo json_encode(['available' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $documentIdParam = $_GET['document_id'] ?? null;
        $documentId = is_scalar($documentIdParam)
            ? (int) filter_var($documentIdParam, FILTER_VALIDATE_INT)
            : 0;
        $numberParam = $_GET['number'] ?? null;
        $number = is_string($numberParam) ? trim($numberParam) : '';
        if ($documentId <= 0 || $number === '' || mb_strlen($number) > 100) {
            http_response_code(400);
            echo json_encode([
                'available' => false,
                'message' => 'Enter a Resolution/Ordinance Number up to 100 characters.',
            ]);
            return;
        }

        if (!$this->isOwnedByUser($documentId, $userId)) {
            http_response_code(403);
            echo json_encode([
                'available' => false,
                'message' => 'You do not have access to process this document.',
            ]);
            return;
        }

        $document = $this->requireDocument($documentId);
        $eligibleStatusIds = [
            $this->requireStatusId('Awaiting Second Reading'),
            $this->requireStatusId('Second Reading Deferred'),
        ];
        if (!in_array((int) $document['current_status_id'], $eligibleStatusIds, true)) {
            http_response_code(409);
            echo json_encode([
                'available' => false,
                'message' => 'This document is not eligible for Second Reading processing.',
            ]);
            return;
        }

        $finalDecision = $this->pdo->prepare("
            SELECT id FROM plenary_readings
            WHERE document_id = ? AND reading_number = 2 AND action IN ('APPROVED', 'WITHDRAWN')
            LIMIT 1
        ");
        $finalDecision->execute([$documentId]);
        if ($finalDecision->fetch()) {
            http_response_code(409);
            echo json_encode([
                'available' => false,
                'message' => 'A final Second Reading decision has already been recorded.',
            ]);
            return;
        }

        $available = !$this->hasConflictingCommFirstReadingNumber(
            $documentId,
            'resolution_number',
            $number
        );
        echo json_encode([
            'available' => $available,
            'number' => $number,
            'message' => $available
                ? "{$number} is available."
                : "{$number} is already used by an unrelated document.",
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    // =========================================================================
    // SECOND READING — Process POST
    // =========================================================================

    public function secondReadingStore(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $documentId = (int) ($_POST['document_id'] ?? 0);
        $action     = trim($_POST['second_reading_action'] ?? '');

        if ($documentId <= 0) { flash_set('error', 'Invalid document ID.'); redirect('plenary/second-reading'); }

        $validActions = ['APPROVED', 'REFERRED_TO_COMMITTEE_SECOND', 'DEFERRED', 'WITHDRAWN'];
        if (!in_array($action, $validActions, true)) {
            flash_set('error', 'Invalid Second Reading action.');
            redirect('plenary/second-reading/show?id=' . $documentId);
        }

        // Validate action-specific fields before opening transaction
        $errors = $this->validateSecondReadingPost($action);
        if (!empty($errors)) {
            flash_set('errors', $errors);
            old_set($_POST);
            redirect('plenary/second-reading/show?id=' . $documentId);
        }
        if ($action === 'APPROVED' && $this->isOwnedByUser($documentId, $userId)) {
            $approvedNo = trim($_POST['approved_no'] ?? '');
            if ($this->hasConflictingCommFirstReadingNumber(
                $documentId,
                'resolution_number',
                $approvedNo
            )) {
                flash_set('errors', [
                    "Resolution/Ordinance No. \"{$approvedNo}\" is already used by an unrelated document.",
                ]);
                old_set($_POST);
                redirect('plenary/second-reading/show?id=' . $documentId);
            }
        }

        // Stage compliance file BEFORE transaction (file I/O outside DB locks)
        $stagedCompliance = null;
        if ($action === 'DEFERRED' && !empty($_FILES['compliance_file']['name'])) {
            $fileErrors = $this->validateSingleFile($_FILES['compliance_file']);
            if (!empty($fileErrors)) {
                flash_set('errors', $fileErrors);
                redirect('plenary/second-reading/show?id=' . $documentId);
            }
            $stagedCompliance = $this->stageSingleFile($_FILES['compliance_file'], $documentId);
        }

        $stagedApprovalFiles = [];
        if ($action === 'APPROVED') {
            try {
                $stagedApprovalFiles = $this->stageMultipleFiles(
                    $_FILES['approval_files'],
                    $documentId,
                    'second_reading_'
                );
            } catch (Throwable $e) {
                system_log('ERROR', 'Plenary second-reading approval file staging failed', [
                    'document_id' => $documentId,
                    'error' => $e->getMessage(),
                ]);
                flash_set('error', 'Failed to process approval attachments: ' . $e->getMessage());
                redirect('plenary/second-reading/show?id=' . $documentId);
            }
        }

        $this->runTransaction(function () use (
            $documentId, $userId, $action, $stagedCompliance, $stagedApprovalFiles
        ) {
            $this->requireOwnedByUser($documentId, $userId);
            $document = $this->requireDocument($documentId);

            // Status gate
            $awaiting  = $this->requireStatusId('Awaiting Second Reading');
            $deferred  = $this->requireStatusId('Second Reading Deferred');
            $curStatus = (int) $document['current_status_id'];

            if ($action === 'DEFERRED' && $curStatus === $deferred) {
                // Re-processing a previously deferred doc is allowed
            } elseif (!in_array($curStatus, [$awaiting, $deferred], true)) {
                throw new RuntimeException(
                    'This document is not eligible for Second Reading processing at this time.'
                );
            }

            // Prevent duplicate APPROVED or WITHDRAWN
            $existingApproved = $this->pdo->prepare("
                SELECT id FROM plenary_readings
                WHERE document_id = ? AND reading_number = 2 AND action IN ('APPROVED','WITHDRAWN')
                LIMIT 1
            ");
            $existingApproved->execute([$documentId]);
            if ($existingApproved->fetch() && in_array($action, ['APPROVED', 'WITHDRAWN'], true)) {
                throw new RuntimeException('A final Second Reading decision has already been recorded.');
            }

            $readingDate = trim($_POST['reading_date'] ?? '');
            $remarks     = trim($_POST['remarks']      ?? '');

            // Insert plenary_readings row
            $this->pdo->prepare("
                INSERT INTO plenary_readings
                    (document_id, reading_number, action, reading_date, remarks, performed_by)
                VALUES (?, 2, ?, ?, ?, ?)
            ")->execute([$documentId, $action, $readingDate, $remarks ?: null, $userId]);
            $readingId = (int) $this->pdo->lastInsertId();

            switch ($action) {
                case 'APPROVED':
                    $this->doSecondReadingApproved(
                        $documentId,
                        $userId,
                        $document,
                        $readingId,
                        $stagedApprovalFiles
                    );
                    break;
                case 'REFERRED_TO_COMMITTEE_SECOND':
                    $this->doReferToCommitteeSecondReading($documentId, $userId, $document);
                    break;
                case 'DEFERRED':
                    $this->doSecondReadingDeferred($documentId, $userId, $readingId, $stagedCompliance);
                    break;
                case 'WITHDRAWN':
                    $this->doSecondReadingWithdrawn($documentId, $userId, $document, $readingId);
                    break;
            }

            // Re-fetch final status
            $newStatusId = (int) $this->pdo->query(
                "SELECT current_status_id FROM documents WHERE id = {$documentId} LIMIT 1"
            )->fetchColumn();

            $eventMap = [
                'APPROVED'                       => 'PLENARY_SECOND_READING_APPROVED',
                'REFERRED_TO_COMMITTEE_SECOND'   => 'PLENARY_SECOND_READING_REFERRED_TO_COMMITTEE',
                'DEFERRED'                       => 'PLENARY_SECOND_READING_DEFERRED',
                'WITHDRAWN'                      => 'PLENARY_SECOND_READING_WITHDRAWN',
            ];
            $this->insertEvent($documentId, $eventMap[$action], $userId, $newStatusId, $remarks, [
                'action'       => $action,
                'reading_date' => $readingDate,
                'reading_id'   => $readingId,
            ]);

            audit_log('UPDATE', 'Document', (string) $documentId, null, [
                'action'       => 'plenary_second_reading',
                'sr_action'    => $action,
                'reading_date' => $readingDate,
            ], "Plenary Second Reading ({$action}) recorded for document ID {$documentId}");
        }, function () use ($stagedApprovalFiles): void {
            foreach ($stagedApprovalFiles as $file) {
                if (is_file($file['abs_path'])) {
                    unlink($file['abs_path']);
                }
            }
        });

        $labels = [
            'APPROVED'                     => 'Document approved on Second Reading and finalized.',
            'REFERRED_TO_COMMITTEE_SECOND' => 'Document referred to Committee from Second Reading.',
            'DEFERRED'                     => 'Second Reading deferred.',
            'WITHDRAWN'                    => 'Document withdrawn from Second Reading.',
        ];
        flash_set('success', $labels[$action] ?? 'Second Reading action recorded.');
        redirect('plenary/second-reading');
    }

    // =========================================================================
    // SECOND READING — Return deferred document back to queue
    // =========================================================================

    public function secondReadingReturnDeferred(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $documentId = (int) ($_POST['document_id'] ?? 0);
        if ($documentId <= 0) { flash_set('error', 'Invalid document ID.'); redirect('plenary/second-reading'); }

        // Stage compliance file if provided
        $stagedCompliance = null;
        if (!empty($_FILES['compliance_file']['name'])) {
            $fileErrors = $this->validateSingleFile($_FILES['compliance_file']);
            if (!empty($fileErrors)) {
                flash_set('errors', $fileErrors);
                redirect('plenary/second-reading/show?id=' . $documentId);
            }
            $stagedCompliance = $this->stageSingleFile($_FILES['compliance_file'], $documentId);
        }

        $this->runTransaction(function () use ($documentId, $userId, $stagedCompliance) {
            $document = $this->requireDocument($documentId);
            $deferredStatusId = $this->requireStatusId('Second Reading Deferred');

            if ((int) $document['current_status_id'] !== $deferredStatusId) {
                throw new RuntimeException('Only deferred documents can be returned to Second Reading.');
            }

            // Require ownership (any active Plenary ACCEPTED assignment)
            $this->requireOwnedByUser($documentId, $userId);

            $awaitingStatusId = $this->requireStatusId('Awaiting Second Reading');

            // Update document status
            $this->pdo->prepare("
                UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?
            ")->execute([$awaitingStatusId, $userId, $documentId]);

            // Update the plenary_second_reading_details row for the last deferred reading
            $latestDeferred = $this->pdo->prepare("
                SELECT psrd.id
                FROM plenary_second_reading_details psrd
                INNER JOIN plenary_readings pr ON pr.id = psrd.reading_id
                WHERE psrd.document_id = ? AND pr.action = 'DEFERRED'
                ORDER BY psrd.id DESC
                LIMIT 1
            ");
            $latestDeferred->execute([$documentId]);
            $psrdRow = $latestDeferred->fetch();

            if ($psrdRow) {
                // Update returned_to_second_reading fields
                $update = "UPDATE plenary_second_reading_details
                           SET returned_to_second_reading_by = ?,
                               returned_to_second_reading_at = NOW()";
                $updateParams = [$userId];

                if ($stagedCompliance !== null) {
                    $update .= ", compliance_file_name = ?,
                                  compliance_file_path = ?,
                                  compliance_mime_type = ?,
                                  compliance_file_size = ?,
                                  compliance_uploaded_by = ?,
                                  compliance_uploaded_at = NOW()";
                    $updateParams[] = $stagedCompliance['original_name'];
                    $updateParams[] = $stagedCompliance['relative_path'];
                    $updateParams[] = $stagedCompliance['mime_type'];
                    $updateParams[] = $stagedCompliance['file_size'];
                    $updateParams[] = $userId;
                }

                $update .= " WHERE id = ?";
                $updateParams[] = (int) $psrdRow['id'];
                $this->pdo->prepare($update)->execute($updateParams);
            }

            $this->insertEvent($documentId, 'PLENARY_FIRST_READING_COMPLETED', $userId, $awaitingStatusId,
                'Deferred document returned to Second Reading queue.', [
                'action' => 'RETURN_FROM_DEFERRED',
            ]);
        });

        flash_set('success', 'Document returned to Second Reading queue.');
        redirect('plenary/second-reading/show?id=' . $documentId);
    }

    // =========================================================================
    // STATUS LIST (Finalized Documents)
    // =========================================================================

    public function statusList(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $tab    = trim($_GET['tab'] ?? 'legislative');
        if (!in_array($tab, ['legislative', 'communications', 'petitions'], true)) { $tab = 'legislative'; }

        $search  = trim($_GET['search'] ?? '');
        $documentTypeId = max(0, (int) ($_GET['document_type_id'] ?? 0));
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $approvedStatusId   = $this->requireStatusId('Second Reading Approved');
        $commFinalStatusId  = $this->requireStatusId('Plenary Comm: Finalized');
        $documentTypesStmt = $this->pdo->query("
            SELECT id, name
            FROM document_types
            WHERE is_active = 1
              AND is_deleted = 0
              AND LOWER(name) NOT LIKE '%case%'
              AND LOWER(name) NOT LIKE '%complaint%'
              AND LOWER(name) NOT LIKE '%petition%'
            ORDER BY name ASC
        ");
        $legislativeDocumentTypes = $documentTypesStmt->fetchAll(PDO::FETCH_ASSOC);
        $allowedDocumentTypeIds = array_map(
            static fn (array $type): int => (int) $type['id'],
            $legislativeDocumentTypes
        );
        if (!in_array($documentTypeId, $allowedDocumentTypeIds, true)) {
            $documentTypeId = 0;
        }

        $documents              = [];
        $communicationDocuments = [];
        $petitionsDocuments     = [];

        if ($tab === 'communications') {
            // ── Communications tab ────────────────────────────────────────
            $whereParams = [$commFinalStatusId];
            $whereExtra  = '';
            if ($search !== '') {
                $whereExtra    = " AND (d.tracking_number LIKE ? OR d.subject_matter LIKE ?
                                        OR pcfr.approved_subject_matter LIKE ?
                                        OR pca.approved_subject_matter LIKE ?
                                        OR pcfr.resolution_number LIKE ? OR pca.resolution_number LIKE ?)";
                $whereParams[] = "%{$search}%";
                $whereParams[] = "%{$search}%";
                $whereParams[] = "%{$search}%";
                $whereParams[] = "%{$search}%";
                $whereParams[] = "%{$search}%";
                $whereParams[] = "%{$search}%";
            }

            $countStmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM documents d
                LEFT JOIN plenary_comm_first_reading pcfr ON pcfr.document_id = d.id
                LEFT JOIN plenary_comm_adoptions pca      ON pca.document_id  = d.id
                WHERE d.current_status_id = ? {$whereExtra}
            ");
            $countStmt->execute($whereParams);
            $total      = (int) $countStmt->fetchColumn();
            $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
            $page       = min($page, $totalPages);
            $offset     = ($page - 1) * $perPage;

            $listStmt = $this->pdo->prepare("
                SELECT
                    d.id               AS document_id,
                    d.tracking_number,
                    d.subject_matter,
                    d.date_received,
                    d.finalized_at,
                    ds.name            AS status,
                    ds.badge_color     AS status_badge_color,
                    dt.name            AS document_type_name,
                    dt.badge_color     AS document_type_badge_color,
                    -- Plenary Comm First Reading
                    pcfr.id            AS first_reading_id,
                    pcfr.decision      AS fr_decision,
                    pcfr.reading_date  AS fr_reading_date,
                    pcfr.resolution_number AS fr_resolution_number,
                    pcfr.final_output_type AS fr_final_output_type,
                    pcfr.approved_subject_matter AS fr_approved_subject_matter,
                    pcfr.proposed_number   AS fr_proposed_number,
                    pcfr.finalized_at  AS fr_finalized_at,
                    cc.name            AS communication_category_name,
                    -- Adoption (committee report path)
                    pca.id             AS adoption_id,
                    pca.resolution_number AS adoption_resolution_number,
                    pca.final_output_type AS adoption_final_output_type,
                    pca.approved_subject_matter AS adoption_approved_subject_matter,
                    pca.proposed_number   AS adoption_proposed_number,
                    pca.adopted_at
                FROM documents d
                LEFT JOIN document_statuses           ds   ON ds.id  = d.current_status_id
                LEFT JOIN document_types              dt   ON dt.id  = d.document_type_id
                LEFT JOIN plenary_comm_first_reading  pcfr ON pcfr.document_id = d.id
                LEFT JOIN plenary_comm_adoptions      pca  ON pca.document_id  = d.id
                LEFT JOIN communication_categories    cc   ON cc.id  = pcfr.communication_category_id
                WHERE d.current_status_id = ? {$whereExtra}
                ORDER BY d.finalized_at DESC, d.id DESC
                LIMIT ? OFFSET ?
            ");
            $listStmt->execute([...$whereParams, $perPage, $offset]);
            $communicationDocuments = $listStmt->fetchAll();

            // For each comm doc, fetch its resolution files
            foreach ($communicationDocuments as &$row) {
                $resStmt = $this->pdo->prepare("
                    SELECT * FROM plenary_comm_resolution_files
                    WHERE document_id = ?
                    ORDER BY uploaded_at ASC
                ");
                $resStmt->execute([(int) $row['document_id']]);
                $row['resolution_files'] = $resStmt->fetchAll();
            }
            unset($row);

            $documents = [];
        } elseif ($tab === 'petitions') {
            // ── Petitions tab (Complaints / Administrative Cases) ─────────────
            // Only show petitions that completed the Adopted Committee Report flow.
            // Noted petitions go to the standalone Petitions page (plenary/petitions).
            try {
                $finalizedId = $this->requireStatusId('Plenary Cases: Finalized');
            } catch (RuntimeException $e) {
                $finalizedId = -1;
            }

            $petWhere  = "d.current_status_id = ?";
            $petParams = [$finalizedId];
            if ($search !== '') {
                $petWhere   .= " AND (
                    d.tracking_number LIKE ?
                    OR d.subject_matter LIKE ?
                    OR EXISTS (
                        SELECT 1
                        FROM plenary_cases_adoptions pca_search
                        WHERE pca_search.document_id = d.id
                          AND pca_search.approved_subject_matter LIKE ?
                    )
                )";
                $petParams[] = "%{$search}%";
                $petParams[] = "%{$search}%";
                $petParams[] = "%{$search}%";
            }

            $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM documents d WHERE {$petWhere}");
            $countStmt->execute($petParams);
            $total      = (int) $countStmt->fetchColumn();
            $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
            $page       = min($page, $totalPages);
            $offset     = ($page - 1) * $perPage;

            $listStmt = $this->pdo->prepare("
                SELECT
                    d.id               AS document_id,
                    d.tracking_number,
                    d.subject_matter,
                    d.date_received,
                    d.finalized_at,
                    ds.name            AS status,
                    ds.badge_color     AS status_badge_color,
                    dt.name            AS document_type_name,
                    dt.badge_color     AS document_type_badge_color,
                    pcfr.decision      AS fr_decision,
                    pcfr.reading_date  AS fr_reading_date,
                    -- Adoption (committee report path)
                    pca.id             AS adoption_id,
                    pca.resolution_number AS adoption_resolution_number,
                    pca.final_output_type AS adoption_final_output_type,
                    pca.approved_subject_matter AS adoption_approved_subject_matter,
                    pca.proposed_number   AS adoption_proposed_number,
                    pca.adopted_at
                FROM documents d
                LEFT JOIN document_statuses             ds   ON ds.id  = d.current_status_id
                LEFT JOIN document_types                dt   ON dt.id  = d.document_type_id
                LEFT JOIN plenary_cases_first_reading   pcfr ON pcfr.document_id = d.id
                LEFT JOIN plenary_cases_adoptions       pca  ON pca.document_id  = d.id
                WHERE {$petWhere}
                ORDER BY d.finalized_at DESC, d.id DESC
                LIMIT ? OFFSET ?
            ");
            $listStmt->execute([...$petParams, $perPage, $offset]);
            $petitionsDocuments     = $listStmt->fetchAll();
            $documents              = [];
            $communicationDocuments = [];
        } else {
            // ── Legislative tab ───────────────────────────────────────────
            $whereParams = [$approvedStatusId];
            $whereExtra = " AND (
                dt.name IS NULL
                OR (
                    LOWER(dt.name) NOT LIKE '%case%'
                    AND LOWER(dt.name) NOT LIKE '%complaint%'
                    AND LOWER(dt.name) NOT LIKE '%petition%'
                )
            )";
            if ($documentTypeId > 0) {
                $whereExtra .= ' AND dt.id = ?';
                $whereParams[] = $documentTypeId;
            }
            if ($search !== '') {
                $whereExtra .= " AND (
                    d.tracking_number LIKE ?
                    OR d.subject_matter LIKE ?
                    OR psrd.approved_subject_matter LIKE ?
                    OR dt.name LIKE ?
                    OR psrd.approved_no LIKE ?
                    OR pdd.proposed_number LIKE ?
                )";
                $whereParams[] = "%{$search}%";
                $whereParams[] = "%{$search}%";
                $whereParams[] = "%{$search}%";
                $whereParams[] = "%{$search}%";
                $whereParams[] = "%{$search}%";
                $whereParams[] = "%{$search}%";
            }

            $countStmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM documents d
                LEFT JOIN plenary_readings pr ON pr.document_id = d.id AND pr.reading_number = 2 AND pr.action = 'APPROVED'
                LEFT JOIN plenary_second_reading_details psrd ON psrd.reading_id = pr.id
                LEFT JOIN plenary_document_details pdd ON pdd.document_id = d.id
                LEFT JOIN document_types dt ON dt.id = d.document_type_id
                WHERE d.current_status_id = ? {$whereExtra}
            ");
            $countStmt->execute($whereParams);
            $total      = (int) $countStmt->fetchColumn();
            $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
            $page       = min($page, $totalPages);
            $offset     = ($page - 1) * $perPage;

            $listStmt = $this->pdo->prepare("
                SELECT
                    d.id               AS document_id,
                    d.tracking_number,
                    d.subject_matter,
                    d.date_received,
                    d.finalized_at,
                    ds.name            AS status,
                    ds.badge_color     AS status_badge_color,
                    dt.name            AS document_type_name,
                    dt.badge_color     AS document_type_badge_color,
                    pdd.proposed_number,
                    pdd.session_type,
                    psrd.approved_no,
                    psrd.date_finalized,
                    psrd.approved_subject_matter,
                    pr1.reading_date   AS first_reading_date,
                    pr1.action         AS first_reading_action,
                    pr2.reading_date   AS second_reading_date,
                    (SELECT GROUP_CONCAT(
                        CONCAT_WS(' ', NULLIF(sm_author.first_name, ''), NULLIF(sm_author.last_name, ''))
                        ORDER BY da_author.sort_order SEPARATOR ', ')
                     FROM document_authors da_author
                     LEFT JOIN sp_members sm_author ON sm_author.sp_member_id = da_author.sp_member_id
                     WHERE da_author.document_id = d.id
                       AND da_author.author_role = 'AUTHOR') AS author_names,
                    (SELECT GROUP_CONCAT(
                        CONCAT_WS(' ', NULLIF(sm_coauthor.first_name, ''), NULLIF(sm_coauthor.last_name, ''))
                        ORDER BY da_coauthor.sort_order SEPARATOR ', ')
                     FROM document_authors da_coauthor
                     LEFT JOIN sp_members sm_coauthor ON sm_coauthor.sp_member_id = da_coauthor.sp_member_id
                     WHERE da_coauthor.document_id = d.id
                       AND da_coauthor.author_role = 'CO_AUTHOR') AS coauthor_names
                FROM documents d
                LEFT JOIN document_statuses            ds  ON ds.id  = d.current_status_id
                LEFT JOIN document_types               dt  ON dt.id  = d.document_type_id
                LEFT JOIN plenary_document_details     pdd ON pdd.document_id = d.id
                LEFT JOIN plenary_readings             pr1 ON pr1.document_id = d.id AND pr1.reading_number = 1
                LEFT JOIN plenary_readings             pr2 ON pr2.document_id = d.id AND pr2.reading_number = 2 AND pr2.action = 'APPROVED'
                LEFT JOIN plenary_second_reading_details psrd ON psrd.reading_id = pr2.id
                WHERE d.current_status_id = ? {$whereExtra}
                GROUP BY
                    d.id, d.tracking_number, d.subject_matter, d.date_received, d.finalized_at,
                    ds.name, ds.badge_color, dt.name, dt.badge_color,
                    pdd.proposed_number, pdd.session_type,
                    psrd.approved_no, psrd.date_finalized, psrd.approved_subject_matter,
                    pr1.reading_date, pr1.action, pr2.reading_date
                ORDER BY d.finalized_at DESC, d.id DESC
                LIMIT ? OFFSET ?
            ");
            $listStmt->execute([...$whereParams, $perPage, $offset]);
            $documents = $listStmt->fetchAll();
            $communicationDocuments = [];
        }

        // Tab counts (ignoring search)
        $legislativeCount = (int) $this->pdo->query("
            SELECT COUNT(*) FROM documents d
            INNER JOIN document_statuses ds ON ds.id = d.current_status_id
            WHERE ds.name = 'Second Reading Approved' AND ds.is_active = 1 AND ds.is_deleted = 0
        ")->fetchColumn();
        $commFinalCount = (int) $this->pdo->query("
            SELECT COUNT(*) FROM documents d
            INNER JOIN document_statuses ds ON ds.id = d.current_status_id
            WHERE ds.name = 'Plenary Comm: Finalized' AND ds.is_active = 1 AND ds.is_deleted = 0
        ")->fetchColumn();

        $tabCounts = [
            'legislative'    => $legislativeCount,
            'communications' => $commFinalCount,
            'petitions'      => $this->fetchPetitionsFinalizedCount(),
        ];

        $pageTitle = 'Finalized Documents';
        require __DIR__ . '/../../../resources/views/plenary/status-list/index.php';
    }

    /**
     * Read-only detail view for a finalized document or a linked resubmission.
     *
     * Shows the document's full history from submission through finalization:
     * details, status/phase changes, decisions, involved offices/committees and
     * attachments. Non-finalized documents are accepted only through the
     * resubmission detail route and only when linked to a resubmission lineage.
     */
    public function statusListShow(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $documentId = (int) ($_GET['id'] ?? 0);
        if ($documentId <= 0) { flash_set('error', 'Invalid document ID.'); redirect('plenary/status-list'); }

        $document = $this->requireDocument($documentId);
        $isResubmissionDetailView = $this->isResubmissionDetailView;
        $resubmissionReference = $this->docService->getResubmissionReference($documentId);
        $relatedResubmissions = $this->docService->getRelatedResubmissions($documentId);
        $statusListTypeName = strtolower(trim($document['document_type_name'] ?? ''));
        $mfrLink = null;
        $relatedMotions = [];
        if (strpos($statusListTypeName, 'motion for reconsideration') !== false) {
            $mfrLink = $this->docService->getMotionLink($documentId);
        } elseif ($this->isCasesTypeName($statusListTypeName)) {
            $relatedMotions = $this->docService->getRelatedMotions($documentId);
        }

        $approvedStatusId  = $this->requireStatusId('Second Reading Approved');
        $commFinalStatusId = $this->requireStatusId('Plenary Comm: Finalized');
        try {
            $casesFinalStatusId = $this->requireStatusId('Plenary Cases: Finalized');
        } catch (RuntimeException $e) {
            $casesFinalStatusId = -1;
        }

        $isLegislative   = (int) $document['current_status_id'] === $approvedStatusId;
        $isFinalizedDocument = $isLegislative;
        $documentTypeName = (string) ($document['document_type_name'] ?? '');
        $isCommunication = (int) $document['current_status_id'] === $commFinalStatusId
            || ($isResubmissionDetailView
                && (stripos($documentTypeName, 'communication') !== false
                    || stripos($documentTypeName, 'motion for reconsideration') !== false));
        $isPetition = (int) $document['current_status_id'] === $casesFinalStatusId
            || ($isResubmissionDetailView && $this->isCasesTypeName($documentTypeName));
        $isFinalizedDocument = $isFinalizedDocument
            || (int) $document['current_status_id'] === $commFinalStatusId
            || (int) $document['current_status_id'] === $casesFinalStatusId;

        if ($isResubmissionDetailView
            && empty($resubmissionReference)
            && empty($relatedResubmissions)
            && empty($mfrLink)
            && empty($relatedMotions)
        ) {
            flash_set('error', 'That document is not linked through a resubmission or Motion for Reconsideration.');
            redirect('plenary/status-list');
        }

        if (!$isFinalizedDocument && !$isResubmissionDetailView) {
            flash_set('error', 'That document is not a finalized document.');
            redirect('plenary/status-list');
        }

        if ($isCommunication) {
            $backTab = 'communications';
        } elseif ($isPetition) {
            $backTab = 'petitions';
        } else {
            $backTab = 'legislative';
        }

        if ($isResubmissionDetailView && ($_GET['source'] ?? '') === 'committee/hearing') {
            $returnTab = trim((string) ($_GET['return_tab'] ?? 'all'));
            $validReturnTabs = ['all', 'scheduled', 'approved', 'deferred', 'remanded', 'withdrawn', 'noted', 'reset'];
            if (!in_array($returnTab, $validReturnTabs, true)) {
                $returnTab = 'all';
            }

            $returnQuery = [];
            if ($returnTab !== 'all') {
                $returnQuery['tab'] = $returnTab;
            }
            $returnSearch = trim((string) ($_GET['return_search'] ?? ''));
            if ($returnSearch !== '') {
                $returnQuery['search'] = $returnSearch;
            }
            $returnDocumentTypeId = max(0, (int) ($_GET['return_document_type_id'] ?? 0));
            if ($returnDocumentTypeId > 0) {
                $returnQuery['document_type_id'] = $returnDocumentTypeId;
            }
            $returnPage = max(1, (int) ($_GET['return_page'] ?? 1));
            if ($returnPage > 1) {
                $returnQuery['page'] = $returnPage;
            }

            $documentHistoryBackRoute = 'committee/hearing'
                . ($returnQuery ? '?' . http_build_query($returnQuery) : '');
            $documentHistoryBackLabel = 'Back to Committee Hearings';
            $resubmissionSharedDetailRoute = 'committee/hearing/document-history';

            $detailContext = ['source' => 'committee/hearing'];
            if ($returnTab !== 'all') {
                $detailContext['return_tab'] = $returnTab;
            }
            if ($returnSearch !== '') {
                $detailContext['return_search'] = $returnSearch;
            }
            if ($returnDocumentTypeId > 0) {
                $detailContext['return_document_type_id'] = $returnDocumentTypeId;
            }
            if ($returnPage > 1) {
                $detailContext['return_page'] = $returnPage;
            }
            $resubmissionDetailQuery = '&' . http_build_query($detailContext);
        }

        $committeeHistorySource = (string) ($_GET['source'] ?? '');
        $committeeHistorySources = [
            'committee/inbox' => [
                'route' => 'committee/inbox/show',
                'label' => 'Back to Committee Inbox',
            ],
            'committee/communications' => [
                'route' => 'committee/communications/show',
                'label' => 'Back to Committee Communications',
            ],
            'committee/cases' => [
                'route' => 'committee/cases/show',
                'label' => 'Back to Committee Cases',
            ],
        ];
        if ($isResubmissionDetailView && isset($committeeHistorySources[$committeeHistorySource])) {
            $returnId = max(0, (int) ($_GET['return_id'] ?? 0));
            $returnRoute = $committeeHistorySources[$committeeHistorySource]['route'];
            if ($returnId > 0) {
                $returnRoute .= '?id=' . $returnId;
            }

            $documentHistoryBackRoute = $returnRoute;
            $documentHistoryBackLabel = $committeeHistorySources[$committeeHistorySource]['label'];
            $resubmissionSharedDetailRoute = 'committee/hearing/document-history';
            $resubmissionDetailQuery = '&' . http_build_query([
                'source' => $committeeHistorySource,
                'return_id' => $returnId,
            ]);
        }

        $isPlenaryInboxHistoryView = $isResubmissionDetailView
            && ($_GET['source'] ?? '') === 'plenary/inbox';
        if ($isPlenaryInboxHistoryView) {
            $returnDocumentId = max(0, (int) ($_GET['return_document_id'] ?? 0));
            if ($returnDocumentId > 0) {
                $documentHistoryBackRoute = 'plenary/inbox/show?id=' . $returnDocumentId;
                $documentHistoryBackLabel = 'Back to Plenary Inbox';
                $resubmissionDetailQuery = '&' . http_build_query([
                    'source' => 'plenary/inbox',
                    'return_document_id' => $returnDocumentId,
                ]);
            }
        }

        $isAdminHistoryView = $isResubmissionDetailView
            && str_starts_with((string) ($_GET['source'] ?? ''), 'admin/');
        if ($isAdminHistoryView) {
            $adminHistorySource = (string) ($_GET['source'] ?? 'admin/routed');
            if (!in_array($adminHistorySource, [
                'admin/inbox',
                'admin/routed',
                'admin/communications',
                'admin/filed',
            ], true)) {
                $adminHistorySource = 'admin/routed';
            }
            $documentHistoryBackRoute = $adminHistorySource;
            $documentHistoryBackLabel = 'Back to Admin Documents';
            $resubmissionSharedDetailRoute = 'admin/document-history';
            $mfrSharedDetailRoute = 'admin/document-history';
            $resubmissionDetailQuery = '&source=' . urlencode($adminHistorySource);
            $mfrDetailQuery = '&source=' . urlencode($adminHistorySource);
        }

        $isSpsecHistoryView = $isResubmissionDetailView
            && str_starts_with((string) ($_GET['source'] ?? ''), 'spsec/');
        if ($isSpsecHistoryView) {
            $spsecHistorySource = (string) ($_GET['source'] ?? 'spsec/routed');
            if (!in_array($spsecHistorySource, [
                'spsec/inbox',
                'spsec/routed',
                'spsec/communications',
                'spsec/comm-inbox',
                'spsec/comm-first-reading',
            ], true)) {
                $spsecHistorySource = 'spsec/routed';
            }
            $documentHistoryBackRoute = $spsecHistorySource;
            $documentHistoryBackLabel = 'Back to SP Secretary Documents';
            $resubmissionSharedDetailRoute = 'spsec/document-history';
            $mfrSharedDetailRoute = 'spsec/document-history';
            $resubmissionDetailQuery = '&source=' . urlencode($spsecHistorySource);
            $mfrDetailQuery = '&source=' . urlencode($spsecHistorySource);
        }

        $plenaryDetails = $this->fetchPlenaryDetails($documentId);
        $source         = $this->fetchDocumentSource($documentId);
        $authors        = $this->fetchAuthors($documentId, 'AUTHOR');
        $coAuthors      = $this->fetchAuthors($documentId, 'CO_AUTHOR');
        $docCommittees  = $this->fetchDocumentCommittees($documentId);
        $events         = $this->fetchEventsChronological($documentId);
        $assignments    = $this->fetchAllAssignments($documentId);
        $attachments    = $this->fetchAttachments($documentId);

        // Legislative readings — only relevant for legislative tab
        $firstReading  = (!$isPetition && !$isCommunication) ? $this->fetchReading($documentId, 1) : null;
        $secondReading = (!$isPetition && !$isCommunication) ? $this->fetchReading($documentId, 2) : null;
        $secondReadingDetails = $secondReading
            ? $this->fetchSecondReadingDetails((int) $secondReading['id'])
            : null;
        $plenaryReadings = array_values(array_filter([$firstReading, $secondReading]));

        // Communications data
        $commFirstReading = $isCommunication ? $this->fetchCommFirstReading($documentId) : null;
        $commAdoption     = $isCommunication ? $this->fetchCommAdoption($documentId) : null;
        $resolutionFiles  = $isCommunication ? $this->fetchPlenaryCommResFiles($documentId) : [];

        // Petitions data — plenary_cases_first_reading + plenary_cases_adoptions + files
        $casesFirstReading  = $isPetition ? $this->fetchCasesFirstReading($documentId)  : null;
        $casesAdoption      = $isPetition ? $this->fetchCasesAdoption($documentId)       : null;
        $casesAdoptionFiles = $isPetition ? $this->fetchCasesAdoptionFiles($documentId)  : [];

        // Committee case record linked to this petition by document_id.
        // Carries docket number, date assigned, nature of case, complainant,
        // municipality/city, respondents, final outcome and remarks.
        // Gracefully returns null when no case record exists (e.g. "Noted" path).
        $committeeCase = $this->fetchCommitteeCaseForDocument($documentId);
        $committeeCaseProceedings = $committeeCase
            ? $this->fetchCaseProceedingsForDocument((int) $committeeCase['id'])
            : [];
        $committeeCaseActions = $committeeCaseProceedings;

        $committeeHearingsStmt = $this->pdo->prepare("
            SELECT ch.*, a.agenda_number, a.agenda_date, a.agenda_time, a.venue
            FROM committee_hearings ch
            LEFT JOIN agendas a ON a.id = ch.agenda_id
            WHERE ch.document_id = ?
            ORDER BY ch.performed_at DESC, ch.id DESC
        ");
        $committeeHearingsStmt->execute([$documentId]);
        $committeeHearings = $committeeHearingsStmt->fetchAll(PDO::FETCH_ASSOC);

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

        $pageTitle = ($isResubmissionDetailView ? 'Document History — ' : 'Finalized Document — ')
            . $document['tracking_number'];

        // ── Motion for Reconsideration data ───────────────────────────────────
        // Finalized petitions (Complaint / Administrative Cases) may have MFRs
        // filed against them.  Communications may themselves be MFRs.
        $resubmissionDetailRoute = 'plenary/resubmissions';
        $resubmissionSharedDetailRoute = $resubmissionSharedDetailRoute ?? 'plenary/resubmissions';

        require __DIR__ . '/../../../resources/views/plenary/status-list/show.php';
    }

    /**
     * Read-only detail page for documents in a resubmission lineage.
     */
    public function resubmissionShow(): void
    {
        $this->isResubmissionDetailView = true;
        $this->statusListShow();
    }

    // =========================================================================
    // finalizeShow / finalizeStore — redirect stubs (finalization happens
    // through secondReadingStore action=APPROVED)
    // =========================================================================

    public function finalizeShow(): void
    {
        $documentId = (int) ($_GET['id'] ?? 0);
        if ($documentId > 0) {
            redirect('plenary/second-reading/show?id=' . $documentId);
        }
        redirect('plenary/second-reading');
    }

    public function finalizeStore(): void
    {
        redirect('plenary/second-reading');
    }

    // =========================================================================
    // Private — First Reading sub-actions
    // =========================================================================

    private function doReferToCommitteeFirstReading(int $documentId, int $userId, array $document): void
    {
        $committeeIds = array_filter(array_map('intval', (array) ($_POST['committee_ids'] ?? [])));

        // Validate committees
        if (!empty($committeeIds)) {
            $pl = implode(',', array_fill(0, count($committeeIds), '?'));
            $valid = $this->pdo->prepare(
                "SELECT c.id FROM committees c
                 WHERE c.id IN ({$pl})
                   AND (
                        (c.is_active = 1 AND c.is_deleted = 0)
                        OR EXISTS (
                            SELECT 1 FROM document_committees dc
                            WHERE dc.document_id = ?
                              AND dc.committee_id = c.id
                        )
                   )"
            );
            $valid->execute([...array_values($committeeIds), $documentId]);
            if (count($valid->fetchAll()) !== count($committeeIds)) {
                throw new RuntimeException('One or more selected committees are invalid.');
            }

            // Replace document_committees
            $this->pdo->prepare("DELETE FROM document_committees WHERE document_id = ?")
                      ->execute([$documentId]);
            $ins = $this->pdo->prepare(
                "INSERT INTO document_committees (document_id, committee_id, assigned_by) VALUES (?,?,?)"
            );
            foreach (array_values($committeeIds) as $cid) {
                $ins->execute([$documentId, $cid, $userId]);
            }
        }

        // Get Committee role
        $committeeRole = $this->pdo->query(
            "SELECT id FROM roles WHERE name = 'Committee' AND is_active=1 AND is_deleted=0 LIMIT 1"
        )->fetch();
        if (!$committeeRole) {
            throw new RuntimeException('Committee role not found. Please configure roles.');
        }
        $committeeRoleId = (int) $committeeRole['id'];

        // Resolve "Referred" status (used by committee workflow)
        $referredStatus = $this->pdo->query(
            "SELECT id FROM document_statuses WHERE name = 'Referred' AND is_active=1 AND is_deleted=0 LIMIT 1"
        )->fetch();
        // Fallback to any status with "Referred" in name
        if (!$referredStatus) {
            $referredStatus = $this->pdo->query(
                "SELECT id FROM document_statuses WHERE name LIKE '%Refer%' AND is_active=1 AND is_deleted=0 ORDER BY id ASC LIMIT 1"
            )->fetch();
        }
        if (!$referredStatus) {
            throw new RuntimeException('"Referred" document status not found. Please run pending migrations.');
        }
        $referredStatusId = (int) $referredStatus['id'];

        // Update document: phase = COMMITTEE, status = Referred
        $this->pdo->prepare("
            UPDATE documents
            SET current_phase     = 'COMMITTEE',
                current_status_id = ?,
                updated_by        = ?
            WHERE id = ?
        ")->execute([$referredStatusId, $userId, $documentId]);

        // New PENDING Committee assignment
        $this->pdo->prepare("
            INSERT INTO document_assignments
                (document_id, assigned_to_role_id, phase, assigned_by, decision, received_at)
            VALUES (?, ?, 'COMMITTEE', ?, 'PENDING', NOW())
        ")->execute([$documentId, $committeeRoleId, $userId]);

        // Route record
        $this->pdo->prepare("
            INSERT INTO document_routes (document_id, from_phase, to_phase, routed_by, routed_to_role_id, remarks)
            VALUES (?, 'PLENARY', 'COMMITTEE', ?, ?, ?)
        ")->execute([$documentId, $userId, $committeeRoleId,
            trim($_POST['remarks'] ?? '') ?: 'Referred to Committee after First Reading.']);

        $this->insertEvent($documentId, 'PLENARY_REFERRED_TO_COMMITTEE', $userId, $referredStatusId,
            trim($_POST['remarks'] ?? '') ?: null, [
            'committee_ids' => $committeeIds,
            'source'        => 'first_reading',
        ]);
    }

    private function doAdoptedSuspendedRules(int $documentId, int $userId, array $document): void
    {
        $awaitingSecondId = $this->requireStatusId('Awaiting Second Reading');

        $this->pdo->prepare("
            UPDATE documents
            SET current_status_id = ?,
                updated_by        = ?
            WHERE id = ?
        ")->execute([$awaitingSecondId, $userId, $documentId]);
    }

    // =========================================================================
    // Private — Second Reading sub-actions
    // =========================================================================

    private function doSecondReadingApproved(
        int $documentId,
        int $userId,
        array $document,
        int $readingId,
        array $stagedFiles
    ): void
    {
        $approvedNo      = trim($_POST['approved_no']             ?? '');
        $dateFinalized   = trim($_POST['date_finalized']          ?? '');
        $approvedSubject = trim($_POST['approved_subject_matter'] ?? '');

        if ($approvedNo === '') {
            throw new InvalidArgumentException('Resolution/Ordinance No. is required for Second Reading approval.');
        }
        if ($dateFinalized === '' || !$this->isValidDate($dateFinalized)) {
            throw new InvalidArgumentException('A valid Date Approved is required.');
        }
        if ($approvedSubject === '') {
            // Fall back to original subject_matter
            $approvedSubject = $document['subject_matter'];
        }

        if ($this->hasConflictingCommFirstReadingNumber(
            $documentId,
            'resolution_number',
            $approvedNo
        )) {
            throw new RuntimeException(
                "Resolution/Ordinance No. \"{$approvedNo}\" is already used by an unrelated document."
            );
        }

        $approvedStatusId = $this->requireStatusId('Second Reading Approved');

        // Update document
        $this->pdo->prepare("
            UPDATE documents
            SET current_status_id = ?,
                current_phase     = 'FINALIZED',
                finalized_at      = NOW(),
                updated_by        = ?
            WHERE id = ?
        ")->execute([$approvedStatusId, $userId, $documentId]);

        // Insert/update plenary_second_reading_details
        $this->pdo->prepare("
            INSERT INTO plenary_second_reading_details
                (reading_id, document_id, approved_no, date_finalized, approved_subject_matter, created_by, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                approved_no             = VALUES(approved_no),
                date_finalized          = VALUES(date_finalized),
                approved_subject_matter = VALUES(approved_subject_matter),
                updated_by              = VALUES(updated_by)
        ")->execute([$readingId, $documentId, $approvedNo, $dateFinalized, $approvedSubject, $userId, $userId]);

        // Upsert document_approvals (existing table from migration 043)
        $this->pdo->prepare("
            INSERT INTO document_approvals (document_id, approved_number, date_approved, approved_by)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                approved_number = VALUES(approved_number),
                date_approved   = VALUES(date_approved),
                approved_by     = VALUES(approved_by)
        ")->execute([$documentId, $approvedNo, $dateFinalized, $userId]);

        $this->insertSecondReadingApprovalFiles($stagedFiles, $documentId, $readingId, $userId);

        $this->insertEvent($documentId, 'PLENARY_FINALIZED', $userId, $approvedStatusId, null, [
            'approved_no'      => $approvedNo,
            'date_finalized'   => $dateFinalized,
        ]);
    }

    private function doReferToCommitteeSecondReading(int $documentId, int $userId, array $document): void
    {
        $committeeIds = array_filter(array_map('intval', (array) ($_POST['committee_ids'] ?? [])));
        if (empty($committeeIds)) {
            throw new InvalidArgumentException('At least one Committee must be selected for referral.');
        }

        $pl = implode(',', array_fill(0, count($committeeIds), '?'));
        $valid = $this->pdo->prepare(
            "SELECT c.id FROM committees c
             WHERE c.id IN ({$pl})
               AND (
                    (c.is_active = 1 AND c.is_deleted = 0)
                    OR EXISTS (
                        SELECT 1 FROM document_committees dc
                        WHERE dc.document_id = ?
                          AND dc.committee_id = c.id
                    )
               )"
        );
        $valid->execute([...array_values($committeeIds), $documentId]);
        if (count($valid->fetchAll()) !== count($committeeIds)) {
            throw new RuntimeException('One or more selected committees are invalid.');
        }

        // Update document_committees
        $this->pdo->prepare("DELETE FROM document_committees WHERE document_id = ?")
                  ->execute([$documentId]);
        $ins = $this->pdo->prepare(
            "INSERT INTO document_committees (document_id, committee_id, assigned_by) VALUES (?,?,?)"
        );
        foreach (array_values($committeeIds) as $cid) {
            $ins->execute([$documentId, $cid, $userId]);
        }

        $committeeRole = $this->pdo->query(
            "SELECT id FROM roles WHERE name = 'Committee' AND is_active=1 AND is_deleted=0 LIMIT 1"
        )->fetch();
        if (!$committeeRole) {
            throw new RuntimeException('Committee role not found.');
        }
        $committeeRoleId = (int) $committeeRole['id'];

        $referredStatus = $this->pdo->query(
            "SELECT id FROM document_statuses WHERE name = 'Referred' AND is_active=1 AND is_deleted=0 LIMIT 1"
        )->fetch();
        if (!$referredStatus) {
            throw new RuntimeException('"Referred" document status not found.');
        }

        $this->pdo->prepare("
            UPDATE documents
            SET current_phase     = 'COMMITTEE',
                current_status_id = ?,
                updated_by        = ?
            WHERE id = ?
        ")->execute([(int) $referredStatus['id'], $userId, $documentId]);

        $this->pdo->prepare("
            INSERT INTO document_assignments
                (document_id, assigned_to_role_id, phase, assigned_by, decision, received_at)
            VALUES (?, ?, 'COMMITTEE', ?, 'PENDING', NOW())
        ")->execute([$documentId, $committeeRoleId, $userId]);

        $this->pdo->prepare("
            INSERT INTO document_routes (document_id, from_phase, to_phase, routed_by, routed_to_role_id, remarks)
            VALUES (?, 'PLENARY', 'COMMITTEE', ?, ?, ?)
        ")->execute([$documentId, $userId, $committeeRoleId,
            trim($_POST['remarks'] ?? '') ?: 'Referred to Committee from Second Reading.']);
    }

    private function doSecondReadingDeferred(int $documentId, int $userId, int $readingId, ?array $staged): void
    {
        $dateDeferred = trim($_POST['date_deferred'] ?? '');
        $remarks      = trim($_POST['remarks']       ?? '');

        if ($dateDeferred === '' || !$this->isValidDate($dateDeferred)) {
            throw new InvalidArgumentException('A valid Date Deferred is required.');
        }

        $deferredStatusId = $this->requireStatusId('Second Reading Deferred');

        $this->pdo->prepare("
            UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?
        ")->execute([$deferredStatusId, $userId, $documentId]);

        $this->pdo->prepare("
            INSERT INTO plenary_second_reading_details
                (reading_id, document_id, date_deferred, deferred_remarks, created_by, updated_by)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                date_deferred    = VALUES(date_deferred),
                deferred_remarks = VALUES(deferred_remarks),
                updated_by       = VALUES(updated_by)
        ")->execute([$readingId, $documentId, $dateDeferred, $remarks ?: null, $userId, $userId]);

        // Attach compliance file if provided
        if ($staged !== null) {
            $this->pdo->prepare("
                UPDATE plenary_second_reading_details
                SET compliance_file_name    = ?,
                    compliance_file_path    = ?,
                    compliance_mime_type    = ?,
                    compliance_file_size    = ?,
                    compliance_uploaded_by  = ?,
                    compliance_uploaded_at  = NOW()
                WHERE reading_id = ?
            ")->execute([
                $staged['original_name'],
                $staged['relative_path'],
                $staged['mime_type'],
                $staged['file_size'],
                $userId,
                $readingId,
            ]);
        }
    }

    private function doSecondReadingWithdrawn(int $documentId, int $userId, array $document, int $readingId): void
    {
        $dateWithdrawn = trim($_POST['date_withdrawn'] ?? '');
        $remark        = trim($_POST['remarks']        ?? '');

        if ($dateWithdrawn === '' || !$this->isValidDate($dateWithdrawn)) {
            throw new InvalidArgumentException('A valid Date Withdrawn is required.');
        }
        if ($remark === '') {
            throw new InvalidArgumentException('A remark is required when withdrawing a document.');
        }

        $withdrawnStatusId = $this->requireStatusId('Withdrawn from Second Reading');

        $this->pdo->prepare("
            UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?
        ")->execute([$withdrawnStatusId, $userId, $documentId]);

        $this->pdo->prepare("
            INSERT INTO plenary_second_reading_details
                (reading_id, document_id, date_withdrawn, withdrawal_remark, created_by, updated_by)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                date_withdrawn  = VALUES(date_withdrawn),
                withdrawal_remark = VALUES(withdrawal_remark),
                updated_by      = VALUES(updated_by)
        ")->execute([$readingId, $documentId, $dateWithdrawn, $remark, $userId, $userId]);
    }

    // =========================================================================
    // Private — Committee return gate
    // =========================================================================

    /**
     * Compatibility endpoint for older forms; a proceed action is an Approved
     * Committee Report adoption and must pass the same validation and recording.
     */
    public function advanceFromCommittee(): void
    {
        $_POST['decision'] = 'APPROVED';
        $this->adoptCommitteeReportStore();
    }

    public function adoptCommitteeReportStore(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }

        $documentId = (int) ($_POST['document_id'] ?? 0);
        $decision = strtoupper(trim($_POST['decision'] ?? ''));
        $remarks = trim($_POST['remarks'] ?? '');
        if ($documentId <= 0 || !in_array($decision, ['APPROVED', 'DISAPPROVED'], true)) {
            flash_set('error', 'Invalid Committee Report adoption request.');
            redirect('plenary/referred-to-committee?tab=returned');
        }

        try {
            $this->pdo->beginTransaction();

            $document = $this->requireDocument($documentId);
            $this->requireOwnedByUser($documentId, $userId);
            $returnedStatusId = $this->requireStatusId('Returned to Plenary');
            if ((int) $document['current_status_id'] !== $returnedStatusId) {
                throw new RuntimeException('This document has not been returned from Committee yet.');
            }
            $isCommDocument = $this->isCommDocument($document);
            $isCasesDocument = $this->isCasesDocument($document);
            if ($decision === 'APPROVED' && ($isCommDocument || $isCasesDocument)) {
                throw new RuntimeException('Use the document-specific adoption form for Communications, MFRs, Complaints, and Administrative Cases.');
            }

            if ($isCommDocument) {
                $referralStmt = $this->pdo->prepare("
                    SELECT id FROM plenary_comm_first_reading
                    WHERE document_id = ? AND decision = 'REFER_TO_COMMITTEE'
                    LIMIT 1
                ");
            } elseif ($isCasesDocument) {
                $referralStmt = $this->pdo->prepare("
                    SELECT id FROM plenary_cases_first_reading
                    WHERE document_id = ? AND decision = 'REFER_TO_COMMITTEE'
                    LIMIT 1
                ");
            } else {
                $referralStmt = $this->pdo->prepare("
                    SELECT id
                    FROM plenary_readings
                    WHERE document_id = ? AND reading_number = 1
                      AND action = 'REFERRED_TO_COMMITTEE'
                    LIMIT 1
                ");
            }
            $referralStmt->execute([$documentId]);
            if (!$referralStmt->fetch()) {
                throw new RuntimeException('No First Reading Committee referral was found for this document.');
            }

            $secondReadingStmt = $this->pdo->prepare("
                SELECT id FROM plenary_readings
                WHERE document_id = ? AND reading_number = 2
                LIMIT 1
            ");
            $secondReadingStmt->execute([$documentId]);
            if ($secondReadingStmt->fetch()) {
                throw new RuntimeException('This document has already entered Second Reading.');
            }

            $committeeReportId = $this->findReturnedCommitteeReportId($documentId);
            $duplicateStmt = $this->pdo->prepare("
                SELECT id FROM plenary_committee_report_adoptions
                WHERE document_id = ?
                LIMIT 1
            ");
            $duplicateStmt->execute([$documentId]);
            if ($duplicateStmt->fetch()) {
                throw new RuntimeException('A Committee Report has already been adopted for this document.');
            }

            $targetStatusId = $decision === 'APPROVED'
                ? $this->requireStatusId('Awaiting Second Reading')
                : $this->requireStatusId('Plenary: Committee Report Adopted');

            $this->pdo->prepare("
                INSERT INTO plenary_committee_report_adoptions
                    (document_id, committee_report_id, decision, remarks, adopted_by)
                VALUES (?, ?, ?, ?, ?)
            ")->execute([
                $documentId,
                $committeeReportId,
                $decision,
                $remarks !== '' ? $remarks : null,
                $userId,
            ]);

            $isDisapproved = $decision === 'DISAPPROVED';
            $this->pdo->prepare("
                UPDATE documents
                SET current_status_id = ?,
                    current_phase = 'PLENARY',
                    finalized_at = NULL,
                    updated_by = ?
                WHERE id = ?
            ")->execute([
                $targetStatusId,
                $userId,
                $documentId,
            ]);
            $this->pdo->prepare("
                UPDATE plenary_document_details
                SET status_id = ?, updated_by = ?
                WHERE document_id = ?
            ")->execute([$targetStatusId, $userId, $documentId]);

            $eventType = $isDisapproved
                ? 'PLENARY_COMMITTEE_REPORT_DISAPPROVED'
                : 'PLENARY_COMMITTEE_REPORT_APPROVED';
            $this->insertEvent(
                $documentId,
                $eventType,
                $userId,
                $targetStatusId,
                $remarks !== '' ? $remarks : null,
                [
                    'action' => $isDisapproved ? 'ADOPTED_WITHOUT_SECOND_READING' : 'ADOPTED_AND_PROCEED_TO_SECOND_READING',
                    'decision' => $decision,
                    'committee_report_id' => $committeeReportId,
                ]
            );
            audit_log('UPDATE', 'Document', (string) $documentId, null, [
                'action' => 'plenary_committee_report_adopted',
                'decision' => $decision,
                'committee_report_id' => $committeeReportId,
            ], "Plenary adopted Committee Report #{$committeeReportId} for document ID {$documentId} with decision {$decision}.");

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            system_log('ERROR', 'Plenary Committee Report adoption failed', [
                'document_id' => $documentId,
                'decision' => $decision,
                'error' => $e->getMessage(),
            ]);
            flash_set('error', $e instanceof RuntimeException
                ? $e->getMessage()
                : 'A database error occurred while adopting the Committee Report.');
            redirect('plenary/referred-to-committee?tab=returned');
        }

        if ($decision === 'APPROVED') {
            flash_set('success', 'Committee Report adopted. Document moved to Second Reading.');
            redirect('plenary/second-reading');
        }

        flash_set('success', 'Committee Report adopted and saved to Plenary Reports. Document will not proceed to Second Reading.');
        redirect('plenary/reports');
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    private function findReturnedCommitteeReportId(int $documentId): int
    {
        $eventStmt = $this->pdo->prepare("
            SELECT metadata
            FROM document_events
            WHERE document_id = ? AND event_type = 'RETURNED_TO_PLENARY'
            ORDER BY id DESC
            LIMIT 1
        ");
        $eventStmt->execute([$documentId]);
        $metadata = json_decode((string) $eventStmt->fetchColumn(), true);
        $reportId = (int) ($metadata['report_id'] ?? 0);
        if ($reportId <= 0) {
            throw new RuntimeException('The Committee return record does not identify a Committee Report.');
        }

        $membershipStmt = $this->pdo->prepare("
            SELECT 1
            FROM committee_report_documents
            WHERE committee_report_id = ? AND document_id = ?
            LIMIT 1
        ");
        $membershipStmt->execute([$reportId, $documentId]);
        if (!$membershipStmt->fetchColumn()) {
            throw new RuntimeException('The returned Committee Report is not linked to this document.');
        }

        return $reportId;
    }

    private function recordAdoptedCommitteeReport(int $documentId, string $decision, int $userId, ?string $remarks): int
    {
        $reportId = $this->findReturnedCommitteeReportId($documentId);
        $this->pdo->prepare("
            INSERT INTO plenary_committee_report_adoptions
                (document_id, committee_report_id, decision, remarks, adopted_by)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([$documentId, $reportId, $decision, $remarks, $userId]);

        return $reportId;
    }

    private function requireDocument(int $documentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT d.*,
                   ds.name        AS status_name,
                   ds.badge_color AS status_badge_color,
                   dt.name        AS document_type_name,
                   dt.badge_color AS document_type_badge_color,
                   st.name        AS source_type_name
            FROM documents d
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            LEFT JOIN document_types    dt ON dt.id = d.document_type_id
            LEFT JOIN source_types      st ON st.id = d.source_type_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $stmt->execute([$documentId]);
        $doc = $stmt->fetch();
        if (!$doc) {
            throw new RuntimeException('Document not found.');
        }
        return $doc;
    }

    private function requireStatusId(string $name): int
    {
        $row = $this->pdo->prepare(
            "SELECT id FROM document_statuses WHERE name = ? AND is_active=1 AND is_deleted=0 LIMIT 1"
        );
        $row->execute([$name]);
        $r = $row->fetch();
        if (!$r) {
            throw new RuntimeException("Document status '{$name}' not found. Please run pending migrations.");
        }
        return (int) $r['id'];
    }

    private function isOwnedByUser(int $documentId, int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT id FROM document_assignments
            WHERE document_id         = ?
              AND phase               = 'PLENARY'
              AND decision            = 'ACCEPTED'
              AND completed_at        IS NULL
              AND (accepted_by = ? OR assigned_to_user_id = ?)
            LIMIT 1
        ");
        $stmt->execute([$documentId, $userId, $userId]);
        return (bool) $stmt->fetch();
    }

    private function requireOwnedByUser(int $documentId, int $userId): void
    {
        if (!$this->isOwnedByUser($documentId, $userId)) {
            throw new RuntimeException(
                'You do not have ownership of this document. Only the Plenary user who accepted it may perform this action.'
            );
        }
    }

    private function fetchDocumentAttachments(int $documentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, file_name, stored_path, mime_type, file_size,
                   phase, attachment_type, created_at
            FROM document_attachments
            WHERE document_id = ?
            ORDER BY created_at ASC, id ASC
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function fetchPlenaryDetails(int $documentId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT pdd.*, ds.name AS plenary_status_name, ds.badge_color AS plenary_status_badge_color
            FROM plenary_document_details pdd
            LEFT JOIN document_statuses ds ON ds.id = pdd.status_id
            WHERE pdd.document_id = ?
            LIMIT 1
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetch() ?: null;
    }

    private function fetchAuthors(int $documentId, string $role): array
    {
        $stmt = $this->pdo->prepare("
            SELECT da.*, sm.sp_member_id, sm.position AS member_position,
                   pdd.authors_all, pdd.co_authors_all,
                   CONCAT_WS(' ', NULLIF(sm.first_name,''), NULLIF(sm.middle_name,''),
                                  NULLIF(sm.last_name,''), NULLIF(sm.suffix,'')) AS full_name
            FROM document_authors da
            INNER JOIN sp_members sm ON sm.sp_member_id = da.sp_member_id
            LEFT JOIN plenary_document_details pdd ON pdd.document_id = da.document_id
            WHERE da.document_id = ? AND da.author_role = ?
            ORDER BY da.sort_order ASC
        ");
        $stmt->execute([$documentId, $role]);
        $authors = $stmt->fetchAll();
        $allFlag = $role === 'AUTHOR' ? 'authors_all' : 'co_authors_all';
        $isAllSelected = !empty($authors[0][$allFlag]);
        foreach ($authors as &$author) {
            $author['is_all_selected'] = $isAllSelected;
        }
        unset($author);

        return $authors;
    }

    private function fetchDocumentCommittees(int $documentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT dc.*, c.name AS committee_name
            FROM document_committees dc
            INNER JOIN committees c ON c.id = dc.committee_id
            WHERE dc.document_id = ?
            ORDER BY c.name ASC
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetchAll();
    }

    private function fetchCommittees(int $documentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT c.id, c.name, c.is_active, c.is_deleted
            FROM committees c
            WHERE (c.is_active = 1 AND c.is_deleted = 0)
               OR EXISTS (
                    SELECT 1
                    FROM document_committees dc
                    WHERE dc.document_id = ?
                      AND dc.committee_id = c.id
               )
            ORDER BY c.name ASC
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetchAll();
    }

    private function fetchEvents(int $documentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT de.*, ua.username AS performed_by_username, ds.name AS to_status_name
            FROM document_events de
            LEFT JOIN user_accounts ua ON ua.id = de.performed_by
            LEFT JOIN document_statuses ds ON ds.id = de.to_status_id
            WHERE de.document_id = ?
            ORDER BY de.created_at DESC
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Fetch document events oldest-first (chronological history).
     */
    private function fetchEventsChronological(int $documentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT de.*,
                   COALESCE(
                       NULLIF(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, '')), ''),
                       ua.username
                   ) AS performed_by_username,
                   ds.name AS to_status_name
            FROM document_events de
            LEFT JOIN user_accounts ua ON ua.id = de.performed_by
            LEFT JOIN user_info ui ON ui.user_account_id = de.performed_by
            LEFT JOIN document_statuses ds ON ds.id = de.to_status_id
            WHERE de.document_id = ?
            ORDER BY de.created_at ASC, de.id ASC
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Fetch all attachments for a document.
     */
    private function fetchAttachments(int $documentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM (
                SELECT da.id, da.file_name, da.stored_path, da.mime_type, da.file_size,
                       da.phase, da.attachment_type, da.created_at,
                       ua.username AS uploaded_by_username,
                       NULL AS report_number
                FROM document_attachments da
                LEFT JOIN user_accounts ua ON ua.id = da.uploaded_by
                WHERE da.document_id = ?

                UNION ALL

                SELECT cra.id, cra.file_name, cra.stored_path, cra.mime_type, cra.file_size,
                       'COMMITTEE' AS phase, 'COMMITTEE_REPORT' AS attachment_type, cra.created_at,
                       ua.username AS uploaded_by_username,
                       cr.report_number
                FROM committee_report_attachments cra
                INNER JOIN committee_reports cr ON cr.id = cra.committee_report_id
                INNER JOIN committee_report_documents crd
                    ON crd.committee_report_id = cr.id AND crd.document_id = ?
                LEFT JOIN user_accounts ua ON ua.id = cra.uploaded_by
            ) attachment_rows
            ORDER BY created_at ASC, id ASC
        ");
        $stmt->execute([$documentId, $documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Fetch every assignment row for a document, oldest-first.
     */
    private function fetchAllAssignments(int $documentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT da.*,
                   assigned.username AS assigned_to_username,
                   assigner.username AS assigned_by_username,
                   accepted.username AS accepted_by_username,
                   CONCAT(COALESCE(accepted_info.first_name, ''), ' ', COALESCE(accepted_info.last_name, '')) AS accepted_by_fullname,
                   r.name AS role_name
            FROM document_assignments da
            LEFT JOIN roles r ON r.id = da.assigned_to_role_id
            LEFT JOIN user_accounts assigned ON assigned.id = da.assigned_to_user_id
            LEFT JOIN user_accounts assigner ON assigner.id = da.assigned_by
            LEFT JOIN user_accounts accepted ON accepted.id = da.accepted_by
            LEFT JOIN user_info accepted_info ON accepted_info.user_account_id = accepted.id
            WHERE da.document_id = ?
            ORDER BY da.created_at ASC, da.id ASC
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Fetch source information (with resolved lookup names) for a document.
     */
    private function fetchDocumentSource(int $documentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT st.name AS source_type_name,
                   eo.name AS external_office_name,
                   h.name  AS hospital_name,
                   m.name  AS municity_name,
                   d.source_name, d.source_contact_number,
                   d.source_address, d.source_liaison_name
            FROM documents d
            LEFT JOIN source_types     st ON st.id = d.source_type_id
            LEFT JOIN provincial_government_offices eo ON eo.id = d.external_office_id
            LEFT JOIN hospitals        h  ON h.id  = d.hospital_id
            LEFT JOIN municities       m  ON m.id  = d.municipality_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetch() ?: [];
    }

    private function fetchReading(int $documentId, int $readingNumber): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT pr.*,
                   ua.username AS performed_by_username,
                   CONCAT_WS(' ', NULLIF(ui.first_name,''), NULLIF(ui.last_name,'')) AS performed_by_name
            FROM plenary_readings pr
            LEFT JOIN user_accounts ua ON ua.id = pr.performed_by
            LEFT JOIN user_info     ui ON ui.user_account_id = pr.performed_by
            WHERE pr.document_id = ? AND pr.reading_number = ?
            ORDER BY pr.id DESC
            LIMIT 1
        ");
        $stmt->execute([$documentId, $readingNumber]);
        return $stmt->fetch() ?: null;
    }

    private function fetchSecondReadingDetails(int $readingId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM plenary_second_reading_details WHERE reading_id = ? LIMIT 1"
        );
        $stmt->execute([$readingId]);
        $details = $stmt->fetch() ?: null;
        if ($details !== null) {
            $details['approval_files'] = $this->fetchSecondReadingApprovalFiles($readingId);
        }
        return $details;
    }

    private function fetchSecondReadingApprovalFiles(int $readingId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT original_filename, file_path, mime_type, file_size, uploaded_at
            FROM plenary_second_reading_approval_files
            WHERE reading_id = ?
            ORDER BY uploaded_at ASC, id ASC
        ");
        $stmt->execute([$readingId]);
        return $stmt->fetchAll();
    }

    private function insertSecondReadingApprovalFiles(
        array $stagedFiles,
        int $documentId,
        int $readingId,
        int $userId
    ): void {
        $stmt = $this->pdo->prepare("
            INSERT INTO plenary_second_reading_approval_files
                (document_id, reading_id, original_filename, stored_filename,
                 file_path, mime_type, file_size, uploaded_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($stagedFiles as $file) {
            $stmt->execute([
                $documentId,
                $readingId,
                $file['original_name'],
                $file['stored_filename'],
                $file['relative_path'],
                $file['mime_type'],
                $file['file_size'],
                $userId,
            ]);
        }
    }

    private function fetchSecondReadingTabCounts(): array
    {
        $counts = ['pending' => 0, 'deferred' => 0, 'withdrawn' => 0, 'approved' => 0];
        $map = [
            'pending'   => 'Awaiting Second Reading',
            'deferred'  => 'Second Reading Deferred',
            'withdrawn' => 'Withdrawn from Second Reading',
            'approved'  => 'Second Reading Approved',
        ];
        foreach ($map as $key => $name) {
            $row = $this->pdo->prepare("
                SELECT COUNT(*) FROM documents d
                INNER JOIN document_statuses ds ON ds.id = d.current_status_id
                WHERE ds.name = ? AND ds.is_active = 1 AND ds.is_deleted = 0
            ");
            $row->execute([$name]);
            $counts[$key] = (int) $row->fetchColumn();
        }
        return $counts;
    }

    private function insertEvent(int $documentId, string $eventType, int $userId, int $statusId, ?string $remarks, array $meta = []): void
    {
        $meta['ip_address'] = client_ip();
        $meta['user_agent'] = client_user_agent();

        $this->pdo->prepare("
            INSERT INTO document_events
                (document_id, event_type, phase, performed_by, to_status_id, remarks, metadata)
            VALUES (?, ?, 'PLENARY', ?, ?, ?, ?)
        ")->execute([
            $documentId,
            $eventType,
            $userId,
            $statusId,
            $remarks,
            json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        return checkdate(
            (int) substr($date, 5, 2),
            (int) substr($date, 8, 2),
            (int) substr($date, 0, 4)
        );
    }

    private function validateSecondReadingPost(string $action): array
    {
        $errors = [];
        $readingDate = trim($_POST['reading_date'] ?? '');

        if ($readingDate === '' || !$this->isValidDate($readingDate)) {
            $errors[] = 'A valid Reading Date is required.';
        }

        switch ($action) {
            case 'APPROVED':
                $approvedNo = trim($_POST['approved_no'] ?? '');
                if ($approvedNo === '') {
                    $errors[] = 'Resolution/Ordinance No. is required.';
                } elseif (mb_strlen($approvedNo) > 100) {
                    $errors[] = 'Resolution/Ordinance No. must not exceed 100 characters.';
                }
                $df = trim($_POST['date_finalized'] ?? '');
                if ($df === '' || !$this->isValidDate($df)) {
                    $errors[] = 'A valid Date Approved is required.';
                }
                $approvalFiles = $_FILES['approval_files'] ?? ['name' => ['']];
                $hasApprovalFiles = !empty(array_filter($approvalFiles['name'] ?? [], fn($name) => $name !== ''));
                if (!$hasApprovalFiles) {
                    $errors[] = 'At least one approval attachment is required.';
                } else {
                    $errors = array_merge($errors, $this->validateMultipleFiles($approvalFiles));
                }
                break;
            case 'REFERRED_TO_COMMITTEE_SECOND':
                $cids = array_filter(array_map('intval', (array) ($_POST['committee_ids'] ?? [])));
                if (empty($cids)) {
                    $errors[] = 'At least one Committee must be selected.';
                }
                break;
            case 'DEFERRED':
                $dd = trim($_POST['date_deferred'] ?? '');
                if ($dd === '' || !$this->isValidDate($dd)) {
                    $errors[] = 'A valid Date Deferred is required.';
                }
                break;
            case 'WITHDRAWN':
                $dw = trim($_POST['date_withdrawn'] ?? '');
                if ($dw === '' || !$this->isValidDate($dw)) {
                    $errors[] = 'A valid Date Withdrawn is required.';
                }
                if (trim($_POST['remarks'] ?? '') === '') {
                    $errors[] = 'A remark is required when withdrawing.';
                }
                break;
        }

        return $errors;
    }

    private function validateSingleFile(array $file): array
    {
        $errors = [];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload error.';
            return $errors;
        }
        $maxSize = 25 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            $errors[] = 'File exceeds the maximum size of 25 MB.';
        }
        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            $errors[] = 'Invalid file type. Allowed: ' . implode(', ', $allowed) . '.';
        }
        return $errors;
    }

    private function stageSingleFile(array $file, int $documentId): array
    {
        $uploadDir = __DIR__ . '/../../../public/uploads/documents/' . $documentId . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $ext         = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $storedName  = 'compliance_' . $documentId . '_' . uniqid('', true) . '.' . $ext;
        $absPath     = $uploadDir . $storedName;
        $relPath     = 'uploads/documents/' . $documentId . '/' . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $absPath)) {
            throw new RuntimeException('Failed to upload compliance file.');
        }

        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $absPath);
        finfo_close($finfo);

        return [
            'abs_path'      => $absPath,
            'relative_path' => $relPath,
            'original_name' => basename($file['name']),
            'mime_type'     => $mimeType,
            'file_size'     => (int) filesize($absPath),
        ];
    }

    /**
     * Run a callable inside a PDO transaction with retry on deadlock/lock timeout.
     */
    private function runTransaction(callable $fn, ?callable $onFailure = null): void
    {
        $lastException = null;
        for ($attempt = 1; $attempt <= self::MAX_RETRIES; $attempt++) {
            try {
                $this->pdo->beginTransaction();
                $fn();
                $this->pdo->commit();
                return;
            } catch (InvalidArgumentException | RuntimeException $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                $lastException = $e;
                break; // business rule error — no retry
            } catch (PDOException $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                $errorCode = (int) ($e->errorInfo[1] ?? 0);
                if (in_array($errorCode, [1205, 1213], true) && $attempt < self::MAX_RETRIES) {
                    usleep(self::RETRY_DELAY);
                    continue;
                }
                $lastException = $e;
                break;
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                $lastException = $e;
                break;
            }
        }

        if ($lastException !== null) {
            if ($onFailure !== null) {
                $onFailure();
            }
            system_log('ERROR', 'PlenaryReadingController transaction failed', [
                'error' => $lastException->getMessage(),
            ]);
            flash_set('error', $lastException->getMessage());
            // Re-read document_id from POST to redirect back
            $documentId = (int) ($_POST['document_id'] ?? 0);
            if ($documentId > 0) {
                redirect('plenary/first-reading/show?id=' . $documentId);
            }
            redirect('plenary/first-reading');
        }
    }

    // =========================================================================
    // COMMUNICATION FIRST READING — Queue list
    //
    // Communication documents go through a SEPARATE Plenary First Reading flow:
    //   Plenary Inbox (save_processing) → "Plenary Comm: Awaiting First Reading"
    //   → commFirstReadingIndex (queue)
    //   → commFirstReadingShow  (detail + decision form)
    //   → commFirstReadingStore (process: NOTED / APPROVED / REFER_TO_COMMITTEE)
    //
    // The status "Plenary Comm: Awaiting First Reading" is seeded by migration 075.
    // =========================================================================

    public function commFirstReadingIndex(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $tab = trim((string) ($_GET['tab'] ?? 'all'));
        if ($tab === 'petitions') {
            $tab = 'cases';
        }
        $validTabs = [
            'all',
            'ordinance',
            'resolution',
            'municipal_ordinances',
            'municipal_resolutions',
            'cases',
            'others',
            'communication',
        ];
        if (!in_array($tab, $validTabs, true)) { $tab = 'all'; }

        $search  = trim($_GET['search'] ?? '');
        $sessionType = trim((string) ($_GET['session_type'] ?? ''));
        $validSessionTypes = ['REGULAR', 'REGULAR_ONLINE', 'SPECIAL', 'SPECIAL_ONLINE'];
        if (!in_array($sessionType, $validSessionTypes, true)) {
            $sessionType = '';
        }
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        // The queue status used for both legislative and communication documents
        $awaitingStatusId = $this->requireStatusId('Awaiting First Reading');

        // Build the type filter condition for the active tab.
        // "Communication" tab: document_type name LIKE '%Communication%'
        // "Ordinance" tab: Provincial Tax Ordinance, Provincial Ordinance,
        //                  Provincial Appropriation Ordinance for Supplemental Budget,
        //                  Provincial Appropriation Ordinance for Annual Budget
        // "Resolution" tab: Provincial Resolution
        // "All": no type filter (all eligible docs)
        [$typeWhere, $typeParams] = $this->buildFirstReadingTabCondition($tab);

        $baseWhere = "
            d.current_status_id = ?
            AND NOT EXISTS (
                SELECT 1 FROM plenary_readings pr
                WHERE pr.document_id = d.id AND pr.reading_number = 1
            )
            AND NOT EXISTS (
                SELECT 1 FROM plenary_comm_first_reading pcfr
                WHERE pcfr.document_id = d.id
            )
            AND NOT EXISTS (
                SELECT 1 FROM plenary_cases_first_reading pcfr2
                WHERE pcfr2.document_id = d.id
            )
        ";
        $baseParams = [$awaitingStatusId];

        $searchWhere  = '';
        $searchParams = [];
        if ($search !== '') {
            $searchWhere    = " AND (d.tracking_number LIKE ? OR d.subject_matter LIKE ?)";
            $searchParams[] = "%{$search}%";
            $searchParams[] = "%{$search}%";
        }

        $sessionTypeWhere = '';
        $sessionTypeParams = [];
        if ($sessionType !== '') {
            $sessionTypeWhere = "
                AND EXISTS (
                    SELECT 1
                    FROM plenary_document_details pdd_filter
                    WHERE pdd_filter.document_id = d.id
                      AND pdd_filter.session_type = ?
                )
            ";
            $sessionTypeParams[] = $sessionType;
        }

        $whereParams = [...$baseParams, ...$typeParams, ...$sessionTypeParams, ...$searchParams];
        $whereSql    = $baseWhere . $typeWhere . $sessionTypeWhere . $searchWhere;

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(*) AS cnt
            FROM documents d
            LEFT JOIN document_types dt ON dt.id = d.document_type_id AND dt.is_deleted = 0
            WHERE {$whereSql}
        ");
        $countStmt->execute($whereParams);
        $total      = (int) $countStmt->fetchColumn();
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * $perPage;

        $listStmt = $this->pdo->prepare("
            SELECT
                d.id               AS document_id,
                d.tracking_number,
                d.subject_matter,
                d.date_received,
                d.current_phase,
                ds.name            AS status,
                ds.badge_color     AS status_badge_color,
                dt.name            AS document_type_name,
                dt.badge_color     AS document_type_badge_color,
                pdd.proposed_number,
                pdd.target_first_reading_date,
                pdd.session_type
            FROM documents d
            LEFT JOIN document_statuses        ds  ON ds.id  = d.current_status_id
            LEFT JOIN document_types           dt  ON dt.id  = d.document_type_id AND dt.is_deleted = 0
            LEFT JOIN plenary_document_details pdd ON pdd.document_id = d.id
            WHERE {$whereSql}
            ORDER BY d.created_at DESC, d.id DESC
            LIMIT ? OFFSET ?
        ");
        $listStmt->execute([...$whereParams, $perPage, $offset]);
        $documents = $listStmt->fetchAll();

        // Tab counts — no search filter applied
        $tabCounts = $this->fetchFirstReadingTabCounts($awaitingStatusId);

        // Count for petitions referred (in committee, awaiting return)
        $referredPetitionsCount = $this->fetchReferredPetitionsCount();

        $pageTitle = 'First Reading';
        require __DIR__ . '/../../../resources/views/plenary/first-reading/index.php';
    }

    // =========================================================================
    // COMMUNICATION FIRST READING — Detail / form
    // =========================================================================

    public function commFirstReadingShow(): void
    {
        $userId     = auth_id();
        $documentId = (int) ($_GET['id'] ?? 0);
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }
        if ($documentId <= 0) { flash_set('error', 'Invalid document ID.'); redirect('plenary/first-reading'); }

        $document = $this->requireDocument($documentId);

        // Must be a Communication or Motion for Reconsideration document type
        if (!$this->isCommDocument($document)) {
            flash_set('error', 'This document is not a Communication type. Use the standard First Reading page.');
            redirect('plenary/first-reading/show?id=' . $documentId);
        }

        $plenaryDetails = $this->fetchPlenaryDetails($documentId);
        $committees     = $this->fetchCommittees($documentId);
        $docCommittees  = $this->fetchDocumentCommittees($documentId);
        $events         = $this->fetchEvents($documentId);
        $assignments    = $this->fetchAllAssignments($documentId);
        $documentAttachments = $this->fetchDocumentAttachments($documentId);

        $existingReading = $this->fetchCommFirstReading($documentId);

        $canAct = $this->isOwnedByUser($documentId, $userId);

        // Guard: must be "Awaiting First Reading" and no comm FR row yet
        $awaitingStatusId = $this->requireStatusId('Awaiting First Reading');
        if ((int) $document['current_status_id'] !== $awaitingStatusId || $existingReading) {
            flash_set('error', 'This communication is not eligible for First Reading processing at this time.');
            redirect('plenary/first-reading');
        }

        // ── Motion for Reconsideration: load the linked finalized case ────────
        // Also load related Motions when the document is a Case type.
        $mfrLink        = null;
        $relatedMotions = [];
        $typeName = strtolower(trim($document['document_type_name'] ?? ''));
        if (strpos($typeName, 'motion for reconsideration') !== false) {
            $mfrLink = $this->docService->getMotionLink($documentId);
        } elseif ($this->isCasesTypeName($typeName)) {
            $relatedMotions = $this->docService->getRelatedMotions($documentId);
        }
        $resubmissionReference = $this->docService->getResubmissionReference($documentId);
        $relatedResubmissions = $this->docService->getRelatedResubmissions($documentId);
        $resubmissionDetailRoute = 'plenary/inbox';
        $mfrDetailRoute = 'plenary/inbox';

        $pageTitle = 'Communication First Reading — ' . htmlspecialchars($document['tracking_number']);
        $old     = old_get();
        require __DIR__ . '/../../../resources/views/plenary/comm-first-reading/show.php';
    }

    public function validateCommFirstReadingNumber(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $userId = auth_id();
        if ($userId === null) {
            http_response_code(401);
            echo json_encode(['available' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $documentIdParam = $_GET['document_id'] ?? null;
        $documentId = is_scalar($documentIdParam)
            ? (int) filter_var($documentIdParam, FILTER_VALIDATE_INT)
            : 0;
        $fieldParam = $_GET['field'] ?? null;
        $field = is_string($fieldParam) ? $fieldParam : '';
        if ($documentId <= 0 || !in_array($field, ['resolution_number', 'proposed_number'], true)) {
            http_response_code(400);
            echo json_encode(['available' => false, 'message' => 'Invalid number validation request.']);
            return;
        }

        if (!$this->isOwnedByUser($documentId, $userId)) {
            http_response_code(403);
            echo json_encode(['available' => false, 'message' => 'You do not have access to process this document.']);
            return;
        }

        if ($field === 'resolution_number') {
            $numberParam = $_GET['number'] ?? null;
            $number = is_string($numberParam) ? trim($numberParam) : '';
            if ($number === '' || mb_strlen($number) > 100) {
                http_response_code(400);
                echo json_encode(['available' => false, 'message' => 'Enter a Resolution/Ordinance Number up to 100 characters.']);
                return;
            }
        } else {
            $sequenceParam = $_GET['sequence'] ?? null;
            $sequence = is_string($sequenceParam) ? trim($sequenceParam) : '';
            $outputTypeParam = $_GET['final_output_type'] ?? null;
            $finalOutputType = is_string($outputTypeParam)
                ? strtoupper(trim($outputTypeParam))
                : '';
            if ($sequence === '' || mb_strlen($sequence) > 90
                || !in_array($finalOutputType, ['RESOLUTION', 'ORDINANCE'], true)) {
                http_response_code(400);
                echo json_encode(['available' => false, 'message' => 'Enter a Proposed Number sequence up to 90 characters and select a final output type.']);
                return;
            }
            $number = $this->buildCommFirstReadingProposedNumber($sequence, $finalOutputType);
        }

        $available = !$this->hasConflictingCommFirstReadingNumber($documentId, $field, $number);
        echo json_encode([
            'available' => $available,
            'number' => $number,
            'message' => $available
                ? "{$number} is available."
                : "{$number} is already used by an unrelated document.",
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function validateCommitteeAdoptionNumber(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $userId = auth_id();
        if ($userId === null) {
            http_response_code(401);
            echo json_encode(['available' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $documentIdParam = $_GET['document_id'] ?? null;
        $documentId = is_scalar($documentIdParam)
            ? (int) filter_var($documentIdParam, FILTER_VALIDATE_INT)
            : 0;
        $fieldParam = $_GET['field'] ?? null;
        $field = is_string($fieldParam) ? $fieldParam : '';
        $adoptionTypeParam = $_GET['adoption_type'] ?? null;
        $adoptionType = is_string($adoptionTypeParam) ? $adoptionTypeParam : '';
        if ($documentId <= 0
            || !in_array($field, ['resolution_number', 'proposed_number'], true)
            || !in_array($adoptionType, ['comm', 'cases'], true)) {
            http_response_code(400);
            echo json_encode(['available' => false, 'message' => 'Invalid adoption number validation request.']);
            return;
        }

        if (!$this->isOwnedByUser($documentId, $userId)) {
            http_response_code(403);
            echo json_encode(['available' => false, 'message' => 'You do not have access to process this document.']);
            return;
        }

        $document = $this->requireDocument($documentId);
        $isValidDocumentType = $adoptionType === 'cases'
            ? $this->isCasesDocument($document)
            : $this->isCommDocument($document);
        if (!$isValidDocumentType) {
            http_response_code(400);
            echo json_encode(['available' => false, 'message' => 'This adoption form does not match the document type.']);
            return;
        }

        $returnedStatusId = $this->requireStatusId('Returned to Plenary');
        if ((int) $document['current_status_id'] !== $returnedStatusId) {
            http_response_code(409);
            echo json_encode(['available' => false, 'message' => 'This document is not ready for committee report adoption.']);
            return;
        }

        $referralTable = $adoptionType === 'cases'
            ? 'plenary_cases_first_reading'
            : 'plenary_comm_first_reading';
        $adoptionTable = $adoptionType === 'cases'
            ? 'plenary_cases_adoptions'
            : 'plenary_comm_adoptions';
        $referralStmt = $this->pdo->prepare("
            SELECT id FROM {$referralTable}
            WHERE document_id = ? AND decision = 'REFER_TO_COMMITTEE'
            LIMIT 1
        ");
        $referralStmt->execute([$documentId]);
        $adoptionStmt = $this->pdo->prepare("
            SELECT id FROM {$adoptionTable}
            WHERE document_id = ?
            LIMIT 1
        ");
        $adoptionStmt->execute([$documentId]);
        if (!$referralStmt->fetch() || $adoptionStmt->fetch()) {
            http_response_code(409);
            echo json_encode(['available' => false, 'message' => 'This document is not eligible for committee report adoption.']);
            return;
        }

        if ($field === 'resolution_number') {
            $numberParam = $_GET['number'] ?? null;
            $number = is_string($numberParam) ? trim($numberParam) : '';
            if ($number === '' || mb_strlen($number) > 100) {
                http_response_code(400);
                echo json_encode(['available' => false, 'message' => 'Enter a Resolution/Ordinance Number up to 100 characters.']);
                return;
            }
        } else {
            $sequenceParam = $_GET['sequence'] ?? null;
            $sequence = is_string($sequenceParam) ? trim($sequenceParam) : '';
            $outputTypeParam = $_GET['final_output_type'] ?? null;
            $finalOutputType = is_string($outputTypeParam)
                ? strtoupper(trim($outputTypeParam))
                : '';
            if ($sequence === '' || mb_strlen($sequence) > 90
                || !in_array($finalOutputType, ['RESOLUTION', 'ORDINANCE'], true)) {
                http_response_code(400);
                echo json_encode(['available' => false, 'message' => 'Enter a Proposed Number sequence up to 90 characters and select a final output type.']);
                return;
            }
            $number = $this->buildCommFirstReadingProposedNumber($sequence, $finalOutputType);
        }

        $available = !$this->hasConflictingCommFirstReadingNumber($documentId, $field, $number);
        echo json_encode([
            'available' => $available,
            'number' => $number,
            'message' => $available
                ? "{$number} is available."
                : "{$number} is already used by an unrelated document.",
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    // =========================================================================
    // COMMUNICATION FIRST READING — Process POST
    // =========================================================================

    public function commFirstReadingStore(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $documentId  = (int) ($_POST['document_id'] ?? 0);
        $decision    = trim($_POST['comm_fr_decision'] ?? '');
        $readingDate = trim($_POST['reading_date'] ?? '');
        $remarks     = trim($_POST['remarks']      ?? '');

        if ($documentId <= 0) { flash_set('error', 'Invalid document ID.'); redirect('plenary/first-reading'); }

        $validDecisions = ['REFER_TO_COMMITTEE', 'APPROVED', 'NOTED'];
        if (!in_array($decision, $validDecisions, true)) {
            flash_set('error', 'Invalid First Reading decision for Communication.');
            redirect('plenary/comm-first-reading/show?id=' . $documentId);
        }

        // ── Pre-transaction validation ─────────────────────────────────────────
        $errors = [];
        if ($readingDate === '' || !$this->isValidDate($readingDate)) {
            $errors[] = 'A valid Reading Date is required.';
        }

        $approvedSubjectMatter = '';
        $resolutionNumber = '';
        $proposedNumber = '';
        $proposedNumberSequence = '';
        $finalOutputType = '';
        switch ($decision) {
            case 'APPROVED':
                $approvedSubjectMatter = trim($_POST['approved_subject_matter'] ?? '');
                if ($approvedSubjectMatter === '') {
                    $errors[] = 'Subject Matter is required for Approved for Resolution decision.';
                } elseif (mb_strlen($approvedSubjectMatter) > 5000) {
                    $errors[] = 'Subject Matter must not exceed 5,000 characters.';
                }
                $resolutionNumber = trim($_POST['resolution_number'] ?? '');
                if ($resolutionNumber === '') {
                    $errors[] = 'Resolution/Ordinance No. is required for Approved for Resolution decision.';
                } elseif (mb_strlen($resolutionNumber) > 100) {
                    $errors[] = 'Resolution/Ordinance No. must not exceed 100 characters.';
                }
                $finalOutputType = strtoupper(trim($_POST['final_output_type'] ?? ''));
                if (!in_array($finalOutputType, ['RESOLUTION', 'ORDINANCE'], true)) {
                    $errors[] = 'Select whether the finalized output is a Resolution or Ordinance.';
                }
                $proposedNumberSequence = trim($_POST['proposed_number_sequence'] ?? '');
                if ($proposedNumberSequence !== '') {
                    if (mb_strlen($proposedNumberSequence) > 90) {
                        $errors[] = 'Proposed Number sequence must not exceed 90 characters.';
                    } elseif (in_array($finalOutputType, ['RESOLUTION', 'ORDINANCE'], true)) {
                        $proposedNumber = $this->buildCommFirstReadingProposedNumber(
                            $proposedNumberSequence,
                            $finalOutputType
                        );
                    }
                }
                if ($resolutionNumber !== ''
                    && $this->hasConflictingCommFirstReadingNumber($documentId, 'resolution_number', $resolutionNumber)) {
                    $errors[] = "Resolution/Ordinance No. \"{$resolutionNumber}\" is already used by an unrelated document.";
                }
                if ($proposedNumber !== ''
                    && $this->hasConflictingCommFirstReadingNumber($documentId, 'proposed_number', $proposedNumber)) {
                    $errors[] = "Proposed Number \"{$proposedNumber}\" is already used by an unrelated document.";
                }
                // Validate resolution files are present
                $resFiles = $_FILES['resolution_files'] ?? ['name' => ['']];
                $hasFiles = false;
                if (!empty($resFiles['name']) && is_array($resFiles['name'])) {
                    foreach ($resFiles['name'] as $fn) {
                        if ($fn !== '') { $hasFiles = true; break; }
                    }
                }
                if (!$hasFiles) {
                    $errors[] = 'At least one finalized output file is required for an Approved decision.';
                }
                if ($hasFiles) {
                    $fileErrors = $this->validateMultipleFiles($resFiles);
                    $errors = array_merge($errors, $fileErrors);
                }
                break;

            case 'REFER_TO_COMMITTEE':
                $committeeIds = array_filter(array_map('intval', (array) ($_POST['committee_ids'] ?? [])));
                if (empty($committeeIds)) {
                    $errors[] = 'At least one Committee must be selected for referral.';
                }
                break;
        }

        if (!empty($errors)) {
            flash_set('errors', $errors);
            old_set($_POST);
            redirect('plenary/comm-first-reading/show?id=' . $documentId);
        }

        // ── Stage files BEFORE transaction ─────────────────────────────────────
        $stagedResFiles = [];
        if ($decision === 'APPROVED') {
            $resFiles = $_FILES['resolution_files'];
            try {
                $stagedResFiles = $this->stageMultipleFiles($resFiles, $documentId);
            } catch (Throwable $stageErr) {
                system_log('ERROR', 'Plenary Comm FR file staging failed', [
                    'error'       => $stageErr->getMessage(),
                    'document_id' => $documentId,
                ]);
                flash_set('error', 'Failed to stage resolution files: ' . $stageErr->getMessage());
                redirect('plenary/comm-first-reading/show?id=' . $documentId);
            }
        }

        // ── Transaction ────────────────────────────────────────────────────────
        $this->runCommTransaction(function () use (
            $documentId, $userId, $decision, $readingDate, $remarks, $stagedResFiles,
            $approvedSubjectMatter, $resolutionNumber, $proposedNumber, $finalOutputType
        ) {
            $this->requireOwnedByUser($documentId, $userId);
            $document = $this->requireDocument($documentId);

            // Must be Communication
            if (!$this->isCommDocument($document)) {
                throw new RuntimeException('This document is not a Communication type.');
            }

            $awaitingStatusId = $this->requireStatusId('Awaiting First Reading');
            if ((int) $document['current_status_id'] !== $awaitingStatusId) {
                throw new RuntimeException(
                    'This document is not in "Awaiting First Reading" status.'
                );
            }

            // Duplicate prevention
            $dup = $this->pdo->prepare(
                "SELECT id FROM plenary_comm_first_reading WHERE document_id = ? LIMIT 1"
            );
            $dup->execute([$documentId]);
            if ($dup->fetch()) {
                throw new RuntimeException(
                    'A Plenary First Reading has already been recorded for this Communication.'
                );
            }

            // Resolve decision-specific fields inside the transaction
            switch ($decision) {
                case 'NOTED':
                    $this->doCommFrNoted($documentId, $userId, $readingDate, $remarks);
                    break;

                case 'APPROVED':
                    $this->doCommFrApproved(
                        $documentId, $userId, $readingDate, $remarks,
                        $resolutionNumber, $proposedNumber, $approvedSubjectMatter,
                        $finalOutputType, $stagedResFiles
                    );
                    break;

                case 'REFER_TO_COMMITTEE':
                    $committeeIds = array_filter(
                        array_map('intval', (array) ($_POST['committee_ids'] ?? []))
                    );
                    $this->doCommFrReferToCommittee($documentId, $userId, $document, $readingDate, $remarks, $committeeIds);
                    break;
            }
        }, $documentId, 'plenary/comm-first-reading/show');

        $labels = [
            'NOTED'              => 'Communication noted. It will appear on the Plenary Communications page.',
            'APPROVED'           => 'Communication approved for resolution. It has been finalized.',
            'REFER_TO_COMMITTEE' => 'Communication referred to Committee.',
        ];
        flash_set('success', $labels[$decision] ?? 'Communication First Reading recorded.');
        redirect('plenary/first-reading');
    }

    // =========================================================================
    // COMMUNICATION FIRST READING — Sub-actions
    // =========================================================================

    /**
     * NOTED decision: update status to "Plenary Comm: Noted",
     * insert plenary_comm_first_reading record.
     */
    private function doCommFrNoted(
        int $documentId, int $userId, string $readingDate, string $remarks
    ): void {
        $notedStatusId = $this->requireStatusId('Plenary Comm: Noted');

        // Insert first reading record
        $this->pdo->prepare("
            INSERT INTO plenary_comm_first_reading
                (document_id, decision, reading_date, remarks, performed_by, finalized_at, finalized_by)
            VALUES (?, 'NOTED', ?, ?, ?, NOW(), ?)
        ")->execute([
            $documentId, $readingDate, $remarks ?: null, $userId, $userId,
        ]);

        // Update document status
        $this->pdo->prepare("
            UPDATE documents SET current_status_id = ?, updated_by = ? WHERE id = ?
        ")->execute([$notedStatusId, $userId, $documentId]);

        // Update plenary_document_details status as well (migration 070 sync pattern)
        $this->pdo->prepare("
            UPDATE plenary_document_details SET status_id = ?, updated_by = ?
            WHERE document_id = ?
        ")->execute([$notedStatusId, $userId, $documentId]);

        $this->insertEvent(
            $documentId, 'PLENARY_COMM_FIRST_READING_NOTED',
            $userId, $notedStatusId, $remarks, [
            'decision'    => 'NOTED',
            'reading_date' => $readingDate,
        ]);

        audit_log('UPDATE', 'Document', (string) $documentId, null, [
            'action'        => 'plenary_comm_fr_noted',
            'decision'      => 'NOTED',
            'reading_date'  => $readingDate,
        ], "Plenary Comm First Reading (NOTED) recorded for document ID {$documentId}");
    }

    /**
     * APPROVED decision: finalize the communication directly.
     * Requires resolution_number; proposed_number is optional.
     * Multiple finalized-output files are required.
     */
    private function doCommFrApproved(
        int $documentId, int $userId, string $readingDate, string $remarks,
        string $resolutionNumber, string $proposedNumber, string $approvedSubjectMatter,
        string $finalOutputType, array $stagedFiles
    ): void {
        $finalizedStatusId = $this->requireStatusId('Plenary Comm: Finalized');

        // Insert first reading record
        $this->pdo->prepare("
            INSERT INTO plenary_comm_first_reading
                (document_id, decision, reading_date, remarks, proposed_number, resolution_number, final_output_type,
                 approved_subject_matter,
                 performed_by, finalized_at, finalized_by)
            VALUES (?, 'APPROVED', ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
        ")->execute([
            $documentId, $readingDate, $remarks ?: null,
            $proposedNumber ?: null, $resolutionNumber, $finalOutputType, $approvedSubjectMatter,
            $userId, $userId,
        ]);
        $firstReadingId = (int) $this->pdo->lastInsertId();

        // Update document: finalized
        $this->pdo->prepare("
            UPDATE documents
            SET current_status_id = ?,
                current_phase     = 'FINALIZED',
                finalized_at      = NOW(),
                updated_by        = ?
            WHERE id = ?
        ")->execute([$finalizedStatusId, $userId, $documentId]);

        // Sync plenary_document_details status
        $this->pdo->prepare("
            UPDATE plenary_document_details SET status_id = ?, updated_by = ?
            WHERE document_id = ?
        ")->execute([$finalizedStatusId, $userId, $documentId]);

        // Persist resolution files
        $this->insertCommResolutionFiles($stagedFiles, $documentId, $firstReadingId, null, $userId);

        $this->insertEvent(
            $documentId, 'PLENARY_COMM_FIRST_READING_APPROVED',
            $userId, $finalizedStatusId, $remarks, [
            'decision'          => 'APPROVED',
            'resolution_number' => $resolutionNumber,
            'final_output_type' => $finalOutputType,
            'proposed_number'   => $proposedNumber,
            'approved_subject_matter' => $approvedSubjectMatter,
            'reading_date'      => $readingDate,
            'file_count'        => count($stagedFiles),
        ]);

        $this->insertEvent(
            $documentId, 'PLENARY_COMM_FINALIZED',
            $userId, $finalizedStatusId, null, [
            'method' => 'fr_approved',
        ]);

        audit_log('UPDATE', 'Document', (string) $documentId, null, [
            'action'            => 'plenary_comm_fr_approved',
            'decision'          => 'APPROVED',
            'resolution_number' => $resolutionNumber,
            'final_output_type' => $finalOutputType,
            'approved_subject_matter' => $approvedSubjectMatter,
            'reading_date'      => $readingDate,
        ], "Plenary Comm First Reading (APPROVED) recorded for document ID {$documentId}");
    }

    /**
     * REFER_TO_COMMITTEE decision: hand off to the existing Committee workflow.
     * Uses the same doReferToCommitteeFirstReading helper but sets the status to
     * "Plenary Comm: Referred to Committee" instead of the generic "Referred".
     */
    private function doCommFrReferToCommittee(
        int $documentId, int $userId, array $document,
        string $readingDate, string $remarks, array $committeeIds
    ): void {
        // Validate committees
        if (!empty($committeeIds)) {
            $pl = implode(',', array_fill(0, count($committeeIds), '?'));
            $valid = $this->pdo->prepare(
                "SELECT c.id FROM committees c
                 WHERE c.id IN ({$pl})
                   AND (
                        (c.is_active = 1 AND c.is_deleted = 0)
                        OR EXISTS (
                            SELECT 1 FROM document_committees dc
                            WHERE dc.document_id = ?
                              AND dc.committee_id = c.id
                        )
                   )"
            );
            $valid->execute([...array_values($committeeIds), $documentId]);
            if (count($valid->fetchAll()) !== count($committeeIds)) {
                throw new RuntimeException('One or more selected committees are invalid.');
            }
        }

        // Insert plenary_comm_first_reading record
        $this->pdo->prepare("
            INSERT INTO plenary_comm_first_reading
                (document_id, decision, reading_date, remarks, performed_by)
            VALUES (?, 'REFER_TO_COMMITTEE', ?, ?, ?)
        ")->execute([$documentId, $readingDate, $remarks ?: null, $userId]);

        // Replace document_committees
        $this->pdo->prepare("DELETE FROM document_committees WHERE document_id = ?")
                  ->execute([$documentId]);
        $ins = $this->pdo->prepare(
            "INSERT INTO document_committees (document_id, committee_id, assigned_by) VALUES (?,?,?)"
        );
        foreach (array_values($committeeIds) as $cid) {
            $ins->execute([$documentId, $cid, $userId]);
        }

        // Get Committee role
        $committeeRole = $this->pdo->query(
            "SELECT id FROM roles WHERE name = 'Committee' AND is_active=1 AND is_deleted=0 LIMIT 1"
        )->fetch();
        if (!$committeeRole) {
            throw new RuntimeException('Committee role not found. Please configure roles.');
        }
        $committeeRoleId = (int) $committeeRole['id'];

        // Use the Comm-specific "Referred" status
        $referredStatusId = $this->requireStatusId('Plenary Comm: Referred to Committee');

        // Update document: phase = COMMITTEE, status = Plenary Comm: Referred to Committee
        $this->pdo->prepare("
            UPDATE documents
            SET current_phase     = 'COMMITTEE',
                current_status_id = ?,
                updated_by        = ?
            WHERE id = ?
        ")->execute([$referredStatusId, $userId, $documentId]);

        // Sync plenary_document_details status
        $this->pdo->prepare("
            UPDATE plenary_document_details SET status_id = ?, updated_by = ?
            WHERE document_id = ?
        ")->execute([$referredStatusId, $userId, $documentId]);

        // New PENDING Committee assignment
        $this->pdo->prepare("
            INSERT INTO document_assignments
                (document_id, assigned_to_role_id, phase, assigned_by, decision, received_at)
            VALUES (?, ?, 'COMMITTEE', ?, 'PENDING', NOW())
        ")->execute([$documentId, $committeeRoleId, $userId]);

        // Route record
        $this->pdo->prepare("
            INSERT INTO document_routes
                (document_id, from_phase, to_phase, routed_by, routed_to_role_id, remarks)
            VALUES (?, 'PLENARY', 'COMMITTEE', ?, ?, ?)
        ")->execute([
            $documentId, $userId, $committeeRoleId,
            $remarks ?: 'Communication referred to Committee after Plenary First Reading.',
        ]);

        $this->insertEvent(
            $documentId, 'PLENARY_COMM_FIRST_READING_REFERRED',
            $userId, $referredStatusId, $remarks, [
            'decision'      => 'REFER_TO_COMMITTEE',
            'committee_ids' => $committeeIds,
            'reading_date'  => $readingDate,
        ]);

        audit_log('UPDATE', 'Document', (string) $documentId, null, [
            'action'        => 'plenary_comm_fr_referred',
            'decision'      => 'REFER_TO_COMMITTEE',
            'committee_ids' => implode(',', $committeeIds),
            'reading_date'  => $readingDate,
        ], "Plenary Comm First Reading (REFER_TO_COMMITTEE) recorded for document ID {$documentId}");
    }

    // =========================================================================
    // APPROVE COMMITTEE REPORT — for returned Communications
    //
    // Approved reports finalize the Communication and show it in Finalized
    // Documents > Communications. Disapproved reports use the shared
    // adoptCommitteeReportStore() copy-only flow.
    //
    // POST plenary/referred-to-committee/adopt-comm
    // =========================================================================

    public function adoptCommStore(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $documentId      = (int) ($_POST['document_id'] ?? 0);
        $resolutionNumber = trim($_POST['resolution_number'] ?? '');
        $finalOutputType = strtoupper(trim($_POST['final_output_type'] ?? ''));
        $approvedSubjectMatter = trim($_POST['approved_subject_matter'] ?? '');
        $proposedNumberSequence = trim($_POST['proposed_number_sequence'] ?? '');
        $proposedNumber = '';
        $remarks         = trim($_POST['remarks']           ?? '');

        if ($documentId <= 0) { flash_set('error', 'Invalid document ID.'); redirect('plenary/referred-to-committee'); }

        // Pre-transaction validation
        $errors = [];
        if ($resolutionNumber === '') {
            $errors[] = 'Resolution/Ordinance No. is required.';
        } elseif (mb_strlen($resolutionNumber) > 100) {
            $errors[] = 'Resolution/Ordinance No. must not exceed 100 characters.';
        }
        if (!in_array($finalOutputType, ['RESOLUTION', 'ORDINANCE'], true)) {
            $errors[] = 'Select whether the finalized output is a Resolution or Ordinance.';
        } elseif ($proposedNumberSequence !== '') {
            if (mb_strlen($proposedNumberSequence) > 90) {
                $errors[] = 'Proposed Number sequence must not exceed 90 characters.';
            } else {
                $proposedNumber = $this->buildCommFirstReadingProposedNumber(
                    $proposedNumberSequence,
                    $finalOutputType
                );
            }
        }
        if ($approvedSubjectMatter === '') {
            $errors[] = 'Subject Matter is required for committee report approval.';
        } elseif (mb_strlen($approvedSubjectMatter) > 5000) {
            $errors[] = 'Subject Matter must not exceed 5,000 characters.';
        }
        if ($errors === [] && $this->isOwnedByUser($documentId, $userId)) {
            if ($this->hasConflictingCommFirstReadingNumber($documentId, 'resolution_number', $resolutionNumber)) {
                $errors[] = "Resolution/Ordinance No. \"{$resolutionNumber}\" is already used by an unrelated document.";
            }
            if ($proposedNumber !== ''
                && $this->hasConflictingCommFirstReadingNumber($documentId, 'proposed_number', $proposedNumber)) {
                $errors[] = "Proposed Number \"{$proposedNumber}\" is already used by an unrelated document.";
            }
        }
        // Validate resolution files
        $resFiles  = $_FILES['resolution_files'] ?? ['name' => ['']];
        $hasFiles  = false;
        if (!empty($resFiles['name']) && is_array($resFiles['name'])) {
            foreach ($resFiles['name'] as $fn) {
                if ($fn !== '') { $hasFiles = true; break; }
            }
        }
        if (!$hasFiles) {
            $errors[] = 'At least one finalized output attachment is required.';
        } else {
            $fileErrors = $this->validateMultipleFiles($resFiles);
            $errors = array_merge($errors, $fileErrors);
        }

        if (!empty($errors)) {
            flash_set('errors', $errors);
            old_set($_POST);
            redirect('plenary/referred-to-committee?tab=returned');
        }

        // Stage files before transaction
        $stagedResFiles = [];
        try {
            $stagedResFiles = $this->stageMultipleFiles($resFiles, $documentId, 'comm_adopt_');
        } catch (Throwable $stageErr) {
            system_log('ERROR', 'Plenary Comm adoption file staging failed', [
                'error'       => $stageErr->getMessage(),
                'document_id' => $documentId,
            ]);
            flash_set('error', 'Failed to stage resolution files: ' . $stageErr->getMessage());
            redirect('plenary/referred-to-committee?tab=returned');
        }

        $this->runCommTransaction(function () use (
            $documentId, $userId, $resolutionNumber, $finalOutputType, $approvedSubjectMatter,
            $proposedNumber, $remarks, $stagedResFiles
        ) {
            $this->requireOwnedByUser($documentId, $userId);
            $document = $this->requireDocument($documentId);

            $typeName = strtolower(trim((string) ($document['document_type_name'] ?? $document['type_name'] ?? '')));
            $isMfr = strpos($typeName, 'motion for reconsideration') !== false;

            // Must be a Communication
            if (!$this->isCommDocument($document)) {
                throw new RuntimeException('This action is only available for Communication documents.');
            }

            // Must be "Returned to Plenary"
            $returnedStatusId = $this->requireStatusId('Returned to Plenary');
            if ((int) $document['current_status_id'] !== $returnedStatusId) {
                throw new RuntimeException(
                    'This document has not been returned from Committee yet.'
                );
            }

            // Must have a REFER_TO_COMMITTEE plenary_comm_first_reading row
            $frRow = $this->pdo->prepare("
                SELECT id FROM plenary_comm_first_reading
                WHERE document_id = ? AND decision = 'REFER_TO_COMMITTEE'
                LIMIT 1
            ");
            $frRow->execute([$documentId]);
            $firstReadingRow = $frRow->fetch();
            if (!$firstReadingRow) {
                throw new RuntimeException(
                    'No Plenary Committee referral record found for this Communication.'
                );
            }
            $firstReadingId = (int) $firstReadingRow['id'];

            // Duplicate adoption prevention
            $dupAdopt = $this->pdo->prepare(
                "SELECT id FROM plenary_comm_adoptions WHERE document_id = ? LIMIT 1"
            );
            $dupAdopt->execute([$documentId]);
            if ($dupAdopt->fetch()) {
                throw new RuntimeException(
                    'This Communication has already been adopted.'
                );
            }
            if ($this->hasConflictingCommFirstReadingNumber($documentId, 'resolution_number', $resolutionNumber)) {
                throw new RuntimeException("Resolution/Ordinance No. \"{$resolutionNumber}\" is already used by an unrelated document.");
            }
            if ($proposedNumber !== ''
                && $this->hasConflictingCommFirstReadingNumber($documentId, 'proposed_number', $proposedNumber)) {
                throw new RuntimeException("Proposed Number \"{$proposedNumber}\" is already used by an unrelated document.");
            }

            $committeeReportId = $this->recordAdoptedCommitteeReport(
                $documentId,
                'ADOPTED',
                $userId,
                $remarks !== '' ? $remarks : null
            );
            $finalizedStatusId = $this->requireStatusId('Plenary Comm: Finalized');

            // Insert adoption record
            $this->pdo->prepare("
                INSERT INTO plenary_comm_adoptions
                    (document_id, first_reading_id, resolution_number, final_output_type, approved_subject_matter,
                     proposed_number, adopted_by, remarks)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $documentId, $firstReadingId,
                $resolutionNumber, $finalOutputType, $approvedSubjectMatter, $proposedNumber ?: null,
                $userId, $remarks ?: null,
            ]);
            $adoptionId = (int) $this->pdo->lastInsertId();

            // Update plenary_comm_first_reading: mark finalized
            $this->pdo->prepare("
                UPDATE plenary_comm_first_reading
                SET finalized_at = NOW(), finalized_by = ?
                WHERE id = ?
            ")->execute([$userId, $firstReadingId]);

            // Finalize the document
            $this->pdo->prepare("
                UPDATE documents
                SET current_status_id = ?,
                    current_phase     = 'FINALIZED',
                    finalized_at      = NOW(),
                    updated_by        = ?
                WHERE id = ?
            ")->execute([$finalizedStatusId, $userId, $documentId]);

            // Sync plenary_document_details
            $this->pdo->prepare("
                UPDATE plenary_document_details SET status_id = ?, updated_by = ?
                WHERE document_id = ?
            ")->execute([$finalizedStatusId, $userId, $documentId]);

            if ($isMfr) {
                $mfrStatus = strtoupper(trim($_POST['mfr_status'] ?? ''));
                if (!in_array($mfrStatus, ['GRANTED', 'DENIED'], true)) {
                    throw new RuntimeException('Select Granted or Denied as the Motion for Reconsideration status.');
                }
                $mfrUpdate = $this->pdo->prepare("
                    UPDATE motion_reconsideration_links
                    SET outcome = ?, outcome_remarks = ?, outcome_at = NOW(), outcome_by = ?, updated_at = NOW()
                    WHERE mfr_document_id = ?
                ");
                $mfrUpdate->execute([
                    $mfrStatus,
                    $remarks !== '' ? $remarks : null,
                    $userId,
                    $documentId,
                ]);
                if ($mfrUpdate->rowCount() < 1) {
                    throw new RuntimeException('This Motion for Reconsideration could not be linked to an outcome.');
                }
            }

            // Persist resolution files
            if (!empty($stagedResFiles)) {
                $this->insertCommResolutionFiles($stagedResFiles, $documentId, null, $adoptionId, $userId);
            }

            $this->insertEvent(
                $documentId, 'PLENARY_COMM_ADOPTED',
                $userId, $finalizedStatusId, $remarks, [
                'resolution_number' => $resolutionNumber,
                'final_output_type' => $finalOutputType,
                'approved_subject_matter' => $approvedSubjectMatter,
                'proposed_number'   => $proposedNumber,
                'adoption_id'       => $adoptionId,
                'committee_report_id' => $committeeReportId,
                'file_count'        => count($stagedResFiles),
                'mfr_status'        => isset($isMfr) && $isMfr ? strtoupper(trim($_POST['mfr_status'] ?? '')) : null,
            ]);

            $this->insertEvent(
                $documentId, 'PLENARY_COMM_FINALIZED',
                $userId, $finalizedStatusId, null, [
                'method' => 'adopted_committee_report',
            ]);

            audit_log('UPDATE', 'Document', (string) $documentId, null, [
                'action'            => 'plenary_comm_adopted',
                'resolution_number' => $resolutionNumber,
                'final_output_type' => $finalOutputType,
                'approved_subject_matter' => $approvedSubjectMatter,
                'adoption_id'       => $adoptionId,
            ], "Plenary Communication adopted (committee report) for document ID {$documentId}");
        }, $documentId, 'plenary/referred-to-committee');

        flash_set('success', 'Communication adopted and finalized. The Committee Report copy is available in Plenary Reports.');
        redirect('plenary/reports');
    }

    // =========================================================================
    // OVERRIDE: firstReadingIndex — replaced by commFirstReadingIndex for the
    // unified tab approach.  The old method is kept as a redirect.
    // The route plenary/first-reading now maps to commFirstReadingIndex.
    // =========================================================================

    // =========================================================================
    // Private helpers — Communication workflow
    // =========================================================================

    /**
     * Returns true if the document is a Communication type.
     */
    private function isCommDocument(array $document): bool
    {
        $typeName = strtolower(trim($document['document_type_name'] ?? ''));
        return strpos($typeName, 'communication') !== false
            || strpos($typeName, 'motion for reconsideration') !== false;
    }

    private function buildCommFirstReadingProposedNumber(string $sequence, string $finalOutputType): string
    {
        $prefix = $finalOutputType === 'ORDINANCE' ? 'PPO' : 'PPR';
        return sprintf('%s-%s-%04d', $prefix, trim($sequence), (int) date('Y'));
    }

    private function hasConflictingCommFirstReadingNumber(int $documentId, string $field, string $number): bool
    {
        $sources = match ($field) {
            'resolution_number' => [
                'SELECT document_id, CAST(resolution_number AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number FROM plenary_comm_first_reading',
                'SELECT document_id, CAST(resolution_number AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number FROM plenary_comm_adoptions',
                'SELECT document_id, CAST(resolution_number AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number FROM plenary_cases_adoptions',
                'SELECT document_id, CAST(resolution_number AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number FROM comm_first_reading',
                'SELECT document_id, CAST(approved_number AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number FROM document_approvals',
                'SELECT document_id, CAST(approved_no AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number FROM plenary_second_reading_details',
                'SELECT 0 AS document_id, CAST(approved_no AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number FROM archived_records',
                'SELECT crd.document_id, CAST(cr.comm_resolution_number AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number
                 FROM committee_reports cr
                 INNER JOIN committee_report_documents crd ON crd.committee_report_id = cr.id',
            ],
            'proposed_number' => [
                'SELECT document_id, CAST(proposed_number AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number FROM plenary_document_details',
                'SELECT document_id, CAST(proposed_number AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number FROM plenary_comm_first_reading',
                'SELECT document_id, CAST(proposed_number AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number FROM plenary_comm_adoptions',
                'SELECT document_id, CAST(proposed_number AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number FROM plenary_cases_adoptions',
                'SELECT document_id, CAST(proposed_number AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number FROM comm_first_reading',
                'SELECT crd.document_id, CAST(cr.comm_proposed_number AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS entered_number
                 FROM committee_reports cr
                 INNER JOIN committee_report_documents crd ON crd.committee_report_id = cr.id',
            ],
            default => throw new InvalidArgumentException('Unsupported communication first-reading number field.'),
        };

        $lineageDocumentIds = $this->docService->getResubmissionLineageDocumentIds($documentId);
        if (empty($lineageDocumentIds)) {
            $lineageDocumentIds = [$documentId];
        }
        $lineagePlaceholders = implode(',', array_fill(0, count($lineageDocumentIds), '?'));

        $stmt = $this->pdo->prepare("
            SELECT 1
            FROM (" . implode(' UNION ALL ', $sources) . ") existing_numbers
            WHERE existing_numbers.entered_number IS NOT NULL
              AND LOWER(TRIM(existing_numbers.entered_number)) = LOWER(TRIM(?))
              AND existing_numbers.document_id NOT IN ({$lineagePlaceholders})
            LIMIT 1
        ");
        $stmt->execute([$number, ...$lineageDocumentIds]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Fetch a plenary_comm_first_reading row for a document.
     */
    private function fetchCommFirstReading(int $documentId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT pcfr.*,
                   cc.name AS communication_category_name,
                   ua.username AS performed_by_username
            FROM plenary_comm_first_reading pcfr
            LEFT JOIN communication_categories cc ON cc.id = pcfr.communication_category_id
            LEFT JOIN user_accounts ua ON ua.id = pcfr.performed_by
            WHERE pcfr.document_id = ?
            LIMIT 1
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Fetch a plenary_comm_adoptions row for a document.
     */
    private function fetchCommAdoption(int $documentId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT pca.*, ua.username AS adopted_by_username
            FROM plenary_comm_adoptions pca
            LEFT JOIN user_accounts ua ON ua.id = pca.adopted_by
            WHERE pca.document_id = ?
            LIMIT 1
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Fetch plenary_comm_resolution_files for a first_reading_id or adoption_id.
     */
    private function fetchPlenaryCommResFiles(int $documentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM plenary_comm_resolution_files
            WHERE document_id = ?
            ORDER BY uploaded_at ASC
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Build the tab WHERE condition and parameters for the First Reading list.
     * Returns [whereClause, params].
     */
    private function buildFirstReadingTabCondition(string $tab): array
    {
        if ($tab === 'all') {
            return ['', []];
        }

        if ($tab === 'petitions') {
            $tab = 'cases';
        }

        return [
            ' AND (' . $this->firstReadingCategoryExpression() . ') = ?',
            [$tab],
        ];
    }

    /**
     * Keep First Reading's document groups aligned with Admin Noted Documents.
     */
    private function firstReadingCategoryExpression(): string
    {
        return "
            CASE
                WHEN LOWER(dt.name) LIKE '%communication%'
                  OR LOWER(dt.name) LIKE '%motion for reconsideration%' THEN 'communication'
                WHEN LOWER(dt.name) LIKE 'provincial%ordinance%' THEN 'ordinance'
                WHEN LOWER(dt.name) LIKE 'provincial%resolution%' THEN 'resolution'
                WHEN LOWER(dt.name) LIKE 'municipal%ordinance%'
                  OR LOWER(dt.name) LIKE 'city%ordinance%' THEN 'municipal_ordinances'
                WHEN LOWER(dt.name) LIKE 'municipal%resolution%'
                  OR LOWER(dt.name) LIKE 'city%resolution%' THEN 'municipal_resolutions'
                WHEN LOWER(dt.name) LIKE '%complaint%'
                  OR LOWER(dt.name) LIKE '%case%' THEN 'cases'
                ELSE 'others'
            END
        ";
    }

    /**
     * Return tab counts for the First Reading index.
     * Counts use the same document groups as the Admin Noted Documents page.
     */
    private function fetchFirstReadingTabCounts(int $awaitingStatusId): array
    {
        $baseWhere = "
            d.current_status_id = ?
            AND NOT EXISTS (
                SELECT 1 FROM plenary_readings pr
                WHERE pr.document_id = d.id AND pr.reading_number = 1
            )
            AND NOT EXISTS (
                SELECT 1 FROM plenary_comm_first_reading pcfr
                WHERE pcfr.document_id = d.id
            )
            AND NOT EXISTS (
                SELECT 1 FROM plenary_cases_first_reading pcfr2
                WHERE pcfr2.document_id = d.id
            )
        ";

        $counts = [
            'all' => 0,
            'ordinance' => 0,
            'resolution' => 0,
            'municipal_ordinances' => 0,
            'municipal_resolutions' => 0,
            'cases' => 0,
            'others' => 0,
            'communication' => 0,
        ];
        $categoryExpression = $this->firstReadingCategoryExpression();
        $stmt = $this->pdo->prepare("
            SELECT ({$categoryExpression}) AS category, COUNT(*) AS total
            FROM documents d
            LEFT JOIN document_types dt ON dt.id = d.document_type_id AND dt.is_deleted = 0
            WHERE {$baseWhere}
            GROUP BY category
        ");
        $stmt->execute([$awaitingStatusId]);
        foreach ($stmt->fetchAll() as $row) {
            $category = $row['category'];
            if (isset($counts[$category])) {
                $counts[$category] = (int) $row['total'];
            }
        }
        $counts['all'] = array_sum($counts);

        return $counts;
    }

    /**
     * Validate multiple uploaded files (HTML file input multiple).
     * Returns array of error strings (empty = valid).
     */
    private function validateMultipleFiles(array $files): array
    {
        $errors   = [];
        $maxSize  = 25 * 1024 * 1024; // 25 MB
        $allowed  = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
        $execExts = ['php', 'phtml', 'phar', 'sh', 'bash', 'exe', 'bat', 'cmd', 'com',
                     'vbs', 'js', 'jar', 'pl', 'py', 'rb', 'cgi', 'asp', 'aspx'];

        if (!isset($files['name']) || !is_array($files['name'])) {
            return [];
        }

        $count = count($files['name']);
        if ($count > 10) {
            $errors[] = 'Maximum 10 files allowed per upload.';
            return $errors;
        }

        for ($i = 0; $i < $count; $i++) {
            $name  = $files['name'][$i]   ?? '';
            $err   = $files['error'][$i]  ?? UPLOAD_ERR_NO_FILE;
            $size  = $files['size'][$i]   ?? 0;
            $tmp   = $files['tmp_name'][$i] ?? '';

            if ($err === UPLOAD_ERR_NO_FILE || $name === '') { continue; }

            if ($err !== UPLOAD_ERR_OK) {
                $errors[] = "File \"{$name}\": upload error (code {$err}).";
                continue;
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            // Reject executable extensions
            if (in_array($ext, $execExts, true)) {
                $errors[] = "File \"{$name}\": executable file types are not allowed.";
                continue;
            }

            if (!in_array($ext, $allowed, true)) {
                $errors[] = "File \"{$name}\": type not allowed. Allowed: " . implode(', ', $allowed) . '.';
                continue;
            }

            if ($size > $maxSize) {
                $errors[] = "File \"{$name}\": exceeds the 25 MB size limit.";
                continue;
            }

            // MIME check
            if ($tmp && is_file($tmp)) {
                $finfo    = finfo_open(FILEINFO_MIME_TYPE);
                $mime     = finfo_file($finfo, $tmp);
                finfo_close($finfo);

                $allowedMimes = [
                    'application/pdf', 'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'image/jpeg', 'image/png', 'image/gif', 'image/webp',
                    'application/octet-stream', // fallback for some doc types
                ];
                if (!in_array($mime, $allowedMimes, true) && !str_starts_with($mime, 'image/')) {
                    $errors[] = "File \"{$name}\": MIME type \"{$mime}\" is not permitted.";
                }
            }
        }

        return $errors;
    }

    /**
     * Stage multiple uploaded files to disk.
     * Returns array of staged file data arrays.
     */
    private function stageMultipleFiles(array $files, int $documentId, string $filenamePrefix = 'comm_res_'): array
    {
        $staged   = [];
        $uploadDir = __DIR__ . '/../../../public/uploads/documents/' . $documentId . '/';

        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                throw new RuntimeException('Failed to create upload directory for document ' . $documentId);
            }
        }

        $count = count($files['name'] ?? []);
        for ($i = 0; $i < $count; $i++) {
            $name = $files['name'][$i]    ?? '';
            $err  = $files['error'][$i]   ?? UPLOAD_ERR_NO_FILE;
            $tmp  = $files['tmp_name'][$i] ?? '';
            $size = $files['size'][$i]    ?? 0;

            if ($err === UPLOAD_ERR_NO_FILE || $name === '') { continue; }
            if ($err !== UPLOAD_ERR_OK) {
                throw new RuntimeException("File upload error for \"{$name}\" (code {$err}).");
            }

            $ext        = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $storedName = $filenamePrefix . $documentId . '_' . uniqid('', true) . '.' . $ext;
            $absPath    = $uploadDir . $storedName;
            $relPath    = 'uploads/documents/' . $documentId . '/' . $storedName;

            if (!move_uploaded_file($tmp, $absPath)) {
                throw new RuntimeException("Failed to move uploaded file \"{$name}\".");
            }

            $finfo    = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $absPath);
            finfo_close($finfo);

            $staged[] = [
                'abs_path'       => $absPath,
                'relative_path'  => $relPath,
                'original_name'  => basename($name),
                'stored_filename' => $storedName,
                'mime_type'      => $mimeType,
                'file_size'      => (int) filesize($absPath),
            ];
        }

        return $staged;
    }

    /**
     * Validate uploaded files for the Cases Adopted Committee Report modal.
     *
     * Mirrors validateMultipleFiles() exactly; kept separate so future
     * Cases-specific rules can diverge from the Communications path.
     *
     * @param  array $files  The $_FILES['adoption_files'] super-global sub-array.
     * @return string[]      Validation error messages (empty = valid).
     */
    private function validateCasesAdoptionFiles(array $files): array
    {
        $errors   = [];
        $maxSize  = 25 * 1024 * 1024; // 25 MB
        $allowed  = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
        $execExts = ['php', 'phtml', 'phar', 'sh', 'bash', 'exe', 'bat', 'cmd', 'com',
                     'vbs', 'js', 'jar', 'pl', 'py', 'rb', 'cgi', 'asp', 'aspx'];

        if (!isset($files['name']) || !is_array($files['name'])) {
            return $errors;
        }

        $count = count($files['name']);
        if ($count > 10) {
            $errors[] = 'Maximum 10 attachment files allowed per submission.';
            return $errors;
        }

        for ($i = 0; $i < $count; $i++) {
            $name = $files['name'][$i]    ?? '';
            $err  = $files['error'][$i]   ?? UPLOAD_ERR_NO_FILE;
            $size = $files['size'][$i]    ?? 0;
            $tmp  = $files['tmp_name'][$i] ?? '';

            if ($err === UPLOAD_ERR_NO_FILE || $name === '') { continue; }

            if ($err !== UPLOAD_ERR_OK) {
                $errors[] = "File \"{$name}\": upload error (code {$err}).";
                continue;
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if (in_array($ext, $execExts, true)) {
                $errors[] = "File \"{$name}\": executable file types are not allowed.";
                continue;
            }

            if (!in_array($ext, $allowed, true)) {
                $errors[] = "File \"{$name}\": type not allowed. Allowed: " . implode(', ', $allowed) . '.';
                continue;
            }

            if ($size > $maxSize) {
                $errors[] = "File \"{$name}\": exceeds the 25 MB size limit.";
                continue;
            }

            // MIME type check
            if ($tmp && is_file($tmp)) {
                $finfo    = finfo_open(FILEINFO_MIME_TYPE);
                $mime     = finfo_file($finfo, $tmp);
                finfo_close($finfo);

                $allowedMimes = [
                    'application/pdf', 'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'image/jpeg', 'image/png', 'image/gif', 'image/webp',
                    'application/octet-stream',
                ];
                if (!in_array($mime, $allowedMimes, true) && !str_starts_with($mime, 'image/')) {
                    $errors[] = "File \"{$name}\": MIME type \"{$mime}\" is not permitted.";
                }
            }
        }

        return $errors;
    }

    /**
     * Stage multiple uploaded adoption files to disk for Cases documents.
     *
     * Mirrors stageMultipleFiles() but uses the prefix "cases_adopt_" so
     * stored filenames are distinguishable from Communications files.
     *
     * @param  array $files       $_FILES['adoption_files'] sub-array.
     * @param  int   $documentId  Parent document ID (used for directory + name).
     * @return array[]            Each element: abs_path, relative_path,
     *                            original_name, stored_filename, mime_type,
     *                            file_size.
     * @throws RuntimeException   On directory creation or move failure.
     */
    private function stageCasesAdoptionFiles(array $files, int $documentId): array
    {
        $staged    = [];
        $uploadDir = __DIR__ . '/../../../public/uploads/documents/' . $documentId . '/';

        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                throw new RuntimeException(
                    'Failed to create upload directory for document ' . $documentId
                );
            }
        }

        $count = count($files['name'] ?? []);
        for ($i = 0; $i < $count; $i++) {
            $name = $files['name'][$i]    ?? '';
            $err  = $files['error'][$i]   ?? UPLOAD_ERR_NO_FILE;
            $tmp  = $files['tmp_name'][$i] ?? '';
            $size = $files['size'][$i]    ?? 0;

            if ($err === UPLOAD_ERR_NO_FILE || $name === '') { continue; }
            if ($err !== UPLOAD_ERR_OK) {
                throw new RuntimeException(
                    "File upload error for \"{$name}\" (code {$err})."
                );
            }

            $ext         = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $storedName  = 'cases_adopt_' . $documentId . '_' . uniqid('', true) . '.' . $ext;
            $absPath     = $uploadDir . $storedName;
            $relPath     = 'uploads/documents/' . $documentId . '/' . $storedName;

            if (!move_uploaded_file($tmp, $absPath)) {
                throw new RuntimeException("Failed to move uploaded file \"{$name}\".");
            }

            $finfo    = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $absPath);
            finfo_close($finfo);

            $staged[] = [
                'abs_path'        => $absPath,
                'relative_path'   => $relPath,
                'original_name'   => basename($name),
                'stored_filename' => $storedName,
                'mime_type'       => $mimeType,
                'file_size'       => (int) filesize($absPath),
            ];
        }

        return $staged;
    }

    /**
     * Persist attachment metadata into plenary_cases_adoption_files.
     *
     * @param  array[]   $stagedFiles    Output of stageCasesAdoptionFiles().
     * @param  int       $documentId
     * @param  int       $adoptionId     Required — the plenary_cases_adoptions.id.
     * @param  int|null  $firstReadingId Optional convenience FK.
     * @param  int       $userId         Uploader.
     */
    private function insertCasesAdoptionFiles(
        array $stagedFiles,
        int $documentId,
        int $adoptionId,
        ?int $firstReadingId,
        int $userId
    ): void {
        $ins = $this->pdo->prepare("
            INSERT INTO plenary_cases_adoption_files
                (document_id, adoption_id, first_reading_id, original_filename,
                 stored_filename, file_path, mime_type, file_size, uploaded_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($stagedFiles as $f) {
            $ins->execute([
                $documentId,
                $adoptionId,
                $firstReadingId,
                $f['original_name'],
                $f['stored_filename'],
                $f['relative_path'],
                $f['mime_type'],
                $f['file_size'],
                $userId,
            ]);
        }
    }

    /**
     * Fetch the committee_cases row linked to a document by document_id.
     *
     * Returns the case record with the assigned_by username joined in.
     * Returns null when no case record exists (e.g. petitions that were only
     * "Noted" at Plenary First Reading without going through the Committee
     * Cases workflow).
     */
    private function fetchCommitteeCaseForDocument(int $documentId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                cc.*,
                ua_assigned.username   AS assigned_by_username,
                ua_finalized.username  AS finalized_by_username
            FROM committee_cases cc
            LEFT JOIN user_accounts ua_assigned  ON ua_assigned.id  = cc.assigned_by
            LEFT JOIN user_accounts ua_finalized ON ua_finalized.id = cc.finalized_by
            WHERE cc.document_id = ?
            LIMIT 1
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Fetch timeline proceedings (committee_case_actions) for a case,
     * ordered chronologically. Includes per-action attachment counts.
     *
     * @param int $caseId  The committee_cases.id value.
     * @return array<int, array<string, mixed>>
     */
    private function fetchCaseProceedingsForDocument(int $caseId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                cca.*,
                ua.username AS created_by_username,
                (
                    SELECT COUNT(*)
                    FROM committee_case_action_attachments ccaa
                    WHERE ccaa.action_id = cca.id
                ) AS attachment_count
            FROM committee_case_actions cca
            LEFT JOIN user_accounts ua ON ua.id = cca.created_by
            WHERE cca.case_id = ?
            ORDER BY cca.action_date ASC, cca.created_at ASC
        ");
        $stmt->execute([$caseId]);
        return $stmt->fetchAll();
    }

    /**
     * Fetch all plenary_cases_adoption_files rows for a given document.
     * Used when displaying the detail/audit view for a finalized Cases document.
     */
    private function fetchCasesAdoptionFiles(int $documentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM plenary_cases_adoption_files
            WHERE document_id = ?
            ORDER BY uploaded_at ASC
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Insert rows into plenary_comm_resolution_files for staged files.
     * $firstReadingId and $adoptionId are mutually optional.
     */
    private function insertCommResolutionFiles(
        array $stagedFiles,
        int $documentId,
        ?int $firstReadingId,
        ?int $adoptionId,
        int $userId
    ): void {
        $ins = $this->pdo->prepare("
            INSERT INTO plenary_comm_resolution_files
                (document_id, first_reading_id, adoption_id, original_filename,
                 stored_filename, file_path, mime_type, file_size, uploaded_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($stagedFiles as $f) {
            $ins->execute([
                $documentId,
                $firstReadingId,
                $adoptionId,
                $f['original_name'],
                $f['stored_filename'],
                $f['relative_path'],
                $f['mime_type'],
                $f['file_size'],
                $userId,
            ]);
        }
    }

    /**
     * runTransaction variant that redirects to the comm-first-reading page on
     * business errors, since we cannot use the generic plenary/first-reading
     * redirect for Communication-specific errors.
     */
    private function runCommTransaction(callable $fn, int $documentId, string $errorRedirectPath): void
    {
        $lastException = null;
        for ($attempt = 1; $attempt <= self::MAX_RETRIES; $attempt++) {
            try {
                $this->pdo->beginTransaction();
                $fn();
                $this->pdo->commit();
                return;
            } catch (InvalidArgumentException | RuntimeException $e) {
                if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
                $lastException = $e;
                break;
            } catch (PDOException $e) {
                if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
                $errorCode = (int) ($e->errorInfo[1] ?? 0);
                if (in_array($errorCode, [1205, 1213], true) && $attempt < self::MAX_RETRIES) {
                    usleep(self::RETRY_DELAY);
                    continue;
                }
                $lastException = $e;
                break;
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
                $lastException = $e;
                break;
            }
        }

        if ($lastException !== null) {
            system_log('ERROR', 'PlenaryReadingController comm transaction failed', [
                'error' => $lastException->getMessage(),
            ]);
            flash_set('error', $lastException->getMessage());
            if ($documentId > 0) {
                redirect($errorRedirectPath . '?id=' . $documentId);
            }
            redirect($errorRedirectPath);
        }
    }


    // =========================================================================
    // CASES FIRST READING — Detail / form
    //
    // Handles Complaint and Administrative Cases documents at Plenary First
    // Reading.  Decisions: REFER_TO_COMMITTEE or NOTED.
    //
    // GET  plenary/cases-first-reading/show?id={document_id}
    // =========================================================================

    public function casesFirstReadingShow(): void
    {
        $userId     = auth_id();
        $documentId = (int) ($_GET['id'] ?? 0);
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }
        if ($documentId <= 0) { flash_set('error', 'Invalid document ID.'); redirect('plenary/first-reading'); }

        $document = $this->requireDocument($documentId);

        // Must be a Complaint / Administrative Cases document type
        if (!$this->isCasesDocument($document)) {
            flash_set('error', 'This document type does not use the Petitions First Reading form.');
            redirect('plenary/first-reading/show?id=' . $documentId);
        }

        $plenaryDetails  = $this->fetchPlenaryDetails($documentId);
        $committees      = $this->fetchCommittees($documentId);
        $docCommittees   = $this->fetchDocumentCommittees($documentId);
        $events          = $this->fetchEvents($documentId);
        $assignments     = $this->fetchAllAssignments($documentId);
        $documentAttachments = $this->fetchDocumentAttachments($documentId);
        $existingReading = $this->fetchCasesFirstReading($documentId);

        $canAct = $this->isOwnedByUser($documentId, $userId);

        // Guard: must be "Awaiting First Reading" and no cases FR row yet
        $awaitingStatusId = $this->requireStatusId('Awaiting First Reading');
        if ((int) $document['current_status_id'] !== $awaitingStatusId || $existingReading) {
            flash_set('error', 'This document is not eligible for Petitions First Reading processing at this time.');
            redirect('plenary/first-reading');
        }

        // ── Motion for Reconsideration data ───────────────────────────────────
        // Cases First Reading operates on Complaint / Administrative Cases docs.
        // Load any MFRs that have been filed against this case.
        $mfrLink        = null;
        $relatedMotions = [];
        $typeName       = strtolower(trim($document['document_type_name'] ?? ''));
        if (strpos($typeName, 'motion for reconsideration') !== false) {
            $mfrLink = $this->docService->getMotionLink($documentId);
        } elseif ($this->isCasesTypeName($typeName)) {
            $relatedMotions = $this->docService->getRelatedMotions($documentId);
        }
        $resubmissionReference = $this->docService->getResubmissionReference($documentId);
        $relatedResubmissions = $this->docService->getRelatedResubmissions($documentId);
        $resubmissionDetailRoute = 'plenary/inbox';
        $mfrDetailRoute = 'plenary/inbox';

        $pageTitle = 'Petitions First Reading — ' . htmlspecialchars($document['tracking_number']);
        $old     = old_get();
        require __DIR__ . '/../../../resources/views/plenary/cases-first-reading/show.php';
    }

    // =========================================================================
    // CASES FIRST READING — Process POST
    //
    // POST plenary/cases-first-reading/store
    // =========================================================================

    public function casesFirstReadingStore(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $documentId  = (int) ($_POST['document_id'] ?? 0);
        $decision    = trim($_POST['cases_fr_decision'] ?? '');
        $readingDate = trim($_POST['reading_date']     ?? '');
        $remarks     = trim($_POST['remarks']          ?? '');

        if ($documentId <= 0) { flash_set('error', 'Invalid document ID.'); redirect('plenary/first-reading'); }

        $validDecisions = ['REFER_TO_COMMITTEE', 'NOTED'];
        if (!in_array($decision, $validDecisions, true)) {
            flash_set('error', 'Invalid First Reading decision for Petitions.');
            redirect('plenary/cases-first-reading/show?id=' . $documentId);
        }

        // ── Pre-transaction validation ─────────────────────────────────────────
        $errors = [];
        if ($readingDate === '' || !$this->isValidDate($readingDate)) {
            $errors[] = 'A valid Reading Date is required.';
        }

        if ($decision === 'REFER_TO_COMMITTEE') {
            $committeeIds = array_filter(array_map('intval', (array) ($_POST['committee_ids'] ?? [])));
            if (empty($committeeIds)) {
                $errors[] = 'At least one Committee must be selected for referral.';
            }
        }

        if (!empty($errors)) {
            flash_set('errors', $errors);
            old_set($_POST);
            redirect('plenary/cases-first-reading/show?id=' . $documentId);
        }

        // ── Transaction ────────────────────────────────────────────────────────
        $this->runCommTransaction(function () use (
            $documentId, $userId, $decision, $readingDate, $remarks
        ) {
            $this->requireOwnedByUser($documentId, $userId);
            $document = $this->requireDocument($documentId);

            // Must be a Complaints / Administrative Cases type
            if (!$this->isCasesDocument($document)) {
                throw new RuntimeException('This document is not a Complaint or Administrative Cases type.');
            }

            $awaitingStatusId = $this->requireStatusId('Awaiting First Reading');
            if ((int) $document['current_status_id'] !== $awaitingStatusId) {
                throw new RuntimeException(
                    'This document is not in "Awaiting First Reading" status.'
                );
            }

            // Duplicate prevention
            $dup = $this->pdo->prepare(
                "SELECT id FROM plenary_cases_first_reading WHERE document_id = ? LIMIT 1"
            );
            $dup->execute([$documentId]);
            if ($dup->fetch()) {
                throw new RuntimeException(
                    'A Plenary First Reading has already been recorded for this document.'
                );
            }

            switch ($decision) {
                case 'NOTED':
                    $this->doCasesFrNoted($documentId, $userId, $readingDate, $remarks);
                    break;

                case 'REFER_TO_COMMITTEE':
                    $committeeIds = array_filter(
                        array_map('intval', (array) ($_POST['committee_ids'] ?? []))
                    );
                    $this->doCasesFrReferToCommittee(
                        $documentId, $userId, $document, $readingDate, $remarks, $committeeIds
                    );
                    break;
            }
        }, $documentId, 'plenary/cases-first-reading/show');

        $labels = [
            'NOTED'              => 'Document noted. It will appear on the Petitions page.',
            'REFER_TO_COMMITTEE' => 'Document referred to Committee.',
        ];
        flash_set('success', $labels[$decision] ?? 'Petitions First Reading recorded.');
        redirect('plenary/first-reading');
    }

    // =========================================================================
    // CASES ADOPT COMMITTEE REPORT
    //
    // For approved reports, Plenary finalizes a returned Complaints /
    // Administrative Cases document, capturing Resolution/Ordinance No.,
    // optional Proposed Number, and mandatory attachment files (stored in
    // plenary_cases_adoption_files). Disapproved reports use the shared
    // adoptCommitteeReportStore() copy-only flow.
    //
    // POST plenary/cases-first-reading/adopt-report   (multipart/form-data)
    // =========================================================================

    public function adoptCasesReportStore(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $documentId       = (int) ($_POST['document_id']    ?? 0);
        $resolutionNumber = trim($_POST['resolution_number'] ?? '');
        $finalOutputType  = strtoupper(trim($_POST['final_output_type'] ?? ''));
        $approvedSubjectMatter = trim($_POST['approved_subject_matter'] ?? '');
        $proposedNumberSequence = trim($_POST['proposed_number_sequence'] ?? '');
        $proposedNumber = '';
        $remarks          = trim($_POST['remarks']           ?? '');

        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('plenary/referred-to-committee');
        }

        // ── Pre-transaction validation ─────────────────────────────────────────
        $errors = [];

        if ($resolutionNumber === '') {
            $errors[] = 'Resolution/Ordinance No. is required.';
        } elseif (mb_strlen($resolutionNumber) > 100) {
            $errors[] = 'Resolution/Ordinance No. must not exceed 100 characters.';
        }
        if (!in_array($finalOutputType, ['RESOLUTION', 'ORDINANCE'], true)) {
            $errors[] = 'Select whether the finalized output is a Resolution or Ordinance.';
        } elseif ($proposedNumberSequence !== '') {
            if (mb_strlen($proposedNumberSequence) > 90) {
                $errors[] = 'Proposed Number sequence must not exceed 90 characters.';
            } else {
                $proposedNumber = $this->buildCommFirstReadingProposedNumber(
                    $proposedNumberSequence,
                    $finalOutputType
                );
            }
        }
        if ($approvedSubjectMatter === '') {
            $errors[] = 'Subject Matter is required for committee report approval.';
        } elseif (mb_strlen($approvedSubjectMatter) > 5000) {
            $errors[] = 'Subject Matter must not exceed 5,000 characters.';
        }
        if ($errors === [] && $this->isOwnedByUser($documentId, $userId)) {
            if ($this->hasConflictingCommFirstReadingNumber($documentId, 'resolution_number', $resolutionNumber)) {
                $errors[] = "Resolution/Ordinance No. \"{$resolutionNumber}\" is already used by an unrelated document.";
            }
            if ($proposedNumber !== ''
                && $this->hasConflictingCommFirstReadingNumber($documentId, 'proposed_number', $proposedNumber)) {
                $errors[] = "Proposed Number \"{$proposedNumber}\" is already used by an unrelated document.";
            }
        }

        // Attachment validation — at least one approval file is required.
        $uploadedFiles = $_FILES['adoption_files'] ?? null;
        $hasFiles      = $uploadedFiles !== null
            && isset($uploadedFiles['name'])
            && is_array($uploadedFiles['name'])
            && count(array_filter($uploadedFiles['name'], fn($n) => $n !== '')) > 0;

        if (!$hasFiles) {
            $errors[] = 'At least one committee report attachment is required.';
        } else {
            $fileErrors = $this->validateCasesAdoptionFiles($uploadedFiles);
            foreach ($fileErrors as $fe) {
                $errors[] = $fe;
            }
        }

        if (!empty($errors)) {
            flash_set('errors', $errors);
            old_set($_POST);
            redirect('plenary/referred-to-committee?tab=returned');
        }

        // Stage files to disk before the transaction so a move_uploaded_file()
        // failure does not leave a half-committed DB state.
        $stagedFiles = [];
        try {
            $stagedFiles = $this->stageCasesAdoptionFiles($uploadedFiles, $documentId);
        } catch (RuntimeException $e) {
            flash_set('error', 'File upload failed: ' . $e->getMessage());
            redirect('plenary/referred-to-committee?tab=returned');
        }

        $this->runCommTransaction(function () use (
            $documentId, $userId, $resolutionNumber, $finalOutputType, $approvedSubjectMatter,
            $proposedNumber, $remarks, $stagedFiles
        ) {
            $this->requireOwnedByUser($documentId, $userId);
            $document = $this->requireDocument($documentId);

            // Must be a Complaints / Administrative Cases type
            if (!$this->isCasesDocument($document)) {
                throw new RuntimeException('This action is only available for Complaint/Administrative Cases documents.');
            }

            // Must be "Returned to Plenary"
            $returnedStatusId = $this->requireStatusId('Returned to Plenary');
            if ((int) $document['current_status_id'] !== $returnedStatusId) {
                throw new RuntimeException(
                    'This document has not been returned from Committee yet.'
                );
            }

            // Must have a REFER_TO_COMMITTEE plenary_cases_first_reading row
            $frRow = $this->pdo->prepare("
                SELECT id FROM plenary_cases_first_reading
                WHERE document_id = ? AND decision = 'REFER_TO_COMMITTEE'
                LIMIT 1
            ");
            $frRow->execute([$documentId]);
            $firstReadingRow = $frRow->fetch();
            if (!$firstReadingRow) {
                throw new RuntimeException(
                    'No Plenary Committee referral record found for this Petitions document.'
                );
            }
            $firstReadingId = (int) $firstReadingRow['id'];

            // Duplicate adoption prevention
            $dupAdopt = $this->pdo->prepare(
                "SELECT id FROM plenary_cases_adoptions WHERE document_id = ? LIMIT 1"
            );
            $dupAdopt->execute([$documentId]);
            if ($dupAdopt->fetch()) {
                throw new RuntimeException('This document has already been adopted.');
            }
            if ($this->hasConflictingCommFirstReadingNumber($documentId, 'resolution_number', $resolutionNumber)) {
                throw new RuntimeException("Resolution/Ordinance No. \"{$resolutionNumber}\" is already used by an unrelated document.");
            }
            if ($proposedNumber !== ''
                && $this->hasConflictingCommFirstReadingNumber($documentId, 'proposed_number', $proposedNumber)) {
                throw new RuntimeException("Proposed Number \"{$proposedNumber}\" is already used by an unrelated document.");
            }

            $committeeReportId = $this->recordAdoptedCommitteeReport(
                $documentId,
                'ADOPTED',
                $userId,
                $remarks !== '' ? $remarks : null
            );
            $finalizedStatusId = $this->requireStatusId('Plenary Cases: Finalized');

            // Insert adoption record
            $this->pdo->prepare("
                INSERT INTO plenary_cases_adoptions
                    (document_id, first_reading_id, resolution_number, final_output_type, approved_subject_matter,
                     proposed_number, adopted_by, remarks)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $documentId,
                $firstReadingId,
                $resolutionNumber,
                $finalOutputType,
                $approvedSubjectMatter,
                $proposedNumber ?: null,
                $userId,
                $remarks ?: null,
            ]);
            $adoptionId = (int) $this->pdo->lastInsertId();

            // Persist attachment records
            $this->insertCasesAdoptionFiles(
                $stagedFiles, $documentId, $adoptionId, $firstReadingId, $userId
            );

            // Finalize the document
            $this->pdo->prepare("
                UPDATE documents
                SET current_status_id = ?,
                    current_phase     = 'FINALIZED',
                    finalized_at      = NOW(),
                    updated_by        = ?
                WHERE id = ?
            ")->execute([$finalizedStatusId, $userId, $documentId]);

            // Sync plenary_document_details
            $this->pdo->prepare("
                UPDATE plenary_document_details SET status_id = ?, updated_by = ?
                WHERE document_id = ?
            ")->execute([$finalizedStatusId, $userId, $documentId]);

            $this->insertEvent(
                $documentId, 'PLENARY_CASES_ADOPTED',
                $userId, $finalizedStatusId, $remarks, [
                'resolution_number' => $resolutionNumber,
                'final_output_type' => $finalOutputType,
                'approved_subject_matter' => $approvedSubjectMatter,
                'proposed_number'   => $proposedNumber,
                'adoption_id'       => $adoptionId,
                'committee_report_id' => $committeeReportId,
                'file_count'        => count($stagedFiles),
            ]);

            $this->insertEvent(
                $documentId, 'PLENARY_CASES_FINALIZED',
                $userId, $finalizedStatusId, null, [
                'method' => 'adopted_committee_report',
            ]);

            audit_log('UPDATE', 'Document', (string) $documentId, null, [
                'action'            => 'plenary_cases_adopted',
                'resolution_number' => $resolutionNumber,
                'final_output_type' => $finalOutputType,
                'approved_subject_matter' => $approvedSubjectMatter,
                'adoption_id'       => $adoptionId,
                'file_count'        => count($stagedFiles),
            ], "Plenary Cases document adopted (committee report) for document ID {$documentId}");
        }, $documentId, 'plenary/referred-to-committee');

        flash_set('success', 'Committee report adopted and finalized. The report copy is available in Plenary Reports.');
        redirect('plenary/reports');
    }

    // =========================================================================
    // Private — Cases First Reading sub-actions
    // =========================================================================

    /**
     * NOTED decision: set status to "Plenary Cases: Noted" and move the
     * document to the Petitions page. The document is NOT finalized here —
     * only petitions that complete the Adopted Committee Report flow are
     * marked FINALIZED and appear in Finalized Documents → Petitions.
     */
    private function doCasesFrNoted(
        int $documentId, int $userId, string $readingDate, string $remarks
    ): void {
        $notedStatusId = $this->requireStatusId('Plenary Cases: Noted');

        // Insert first reading record
        $this->pdo->prepare("
            INSERT INTO plenary_cases_first_reading
                (document_id, decision, reading_date, remarks, performed_by)
            VALUES (?, 'NOTED', ?, ?, ?)
        ")->execute([$documentId, $readingDate, $remarks ?: null, $userId]);

        // Update document: mark as noted (phase stays PLENARY; not finalized)
        $this->pdo->prepare("
            UPDATE documents
            SET current_status_id = ?,
                updated_by        = ?
            WHERE id = ?
        ")->execute([$notedStatusId, $userId, $documentId]);

        // Sync plenary_document_details
        $this->pdo->prepare("
            UPDATE plenary_document_details SET status_id = ?, updated_by = ?
            WHERE document_id = ?
        ")->execute([$notedStatusId, $userId, $documentId]);

        $this->insertEvent(
            $documentId, 'PLENARY_CASES_FIRST_READING_NOTED',
            $userId, $notedStatusId, $remarks, [
            'decision'     => 'NOTED',
            'reading_date' => $readingDate,
        ]);

        audit_log('UPDATE', 'Document', (string) $documentId, null, [
            'action'       => 'plenary_cases_fr_noted',
            'decision'     => 'NOTED',
            'reading_date' => $readingDate,
        ], "Plenary Cases First Reading (NOTED) recorded for document ID {$documentId}");
    }

    /**
     * REFER_TO_COMMITTEE decision: hand off to Committee workflow.
     * Uses the Cases-specific "Plenary Cases: Referred to Committee" status.
     */
    private function doCasesFrReferToCommittee(
        int $documentId, int $userId, array $document,
        string $readingDate, string $remarks, array $committeeIds
    ): void {
        if (!empty($committeeIds)) {
            $pl = implode(',', array_fill(0, count($committeeIds), '?'));
            $valid = $this->pdo->prepare(
                "SELECT c.id FROM committees c
                 WHERE c.id IN ({$pl})
                   AND (
                        (c.is_active = 1 AND c.is_deleted = 0)
                        OR EXISTS (
                            SELECT 1 FROM document_committees dc
                            WHERE dc.document_id = ?
                              AND dc.committee_id = c.id
                        )
                   )"
            );
            $valid->execute([...array_values($committeeIds), $documentId]);
            if (count($valid->fetchAll()) !== count($committeeIds)) {
                throw new RuntimeException('One or more selected committees are invalid.');
            }
        }

        // Insert plenary_cases_first_reading record
        $this->pdo->prepare("
            INSERT INTO plenary_cases_first_reading
                (document_id, decision, reading_date, remarks, performed_by)
            VALUES (?, 'REFER_TO_COMMITTEE', ?, ?, ?)
        ")->execute([$documentId, $readingDate, $remarks ?: null, $userId]);

        // Replace document_committees
        $this->pdo->prepare("DELETE FROM document_committees WHERE document_id = ?")
                  ->execute([$documentId]);
        $ins = $this->pdo->prepare(
            "INSERT INTO document_committees (document_id, committee_id, assigned_by) VALUES (?,?,?)"
        );
        foreach (array_values($committeeIds) as $cid) {
            $ins->execute([$documentId, $cid, $userId]);
        }

        // Get Committee role
        $committeeRole = $this->pdo->query(
            "SELECT id FROM roles WHERE name = 'Committee' AND is_active=1 AND is_deleted=0 LIMIT 1"
        )->fetch();
        if (!$committeeRole) {
            throw new RuntimeException('Committee role not found. Please configure roles.');
        }
        $committeeRoleId = (int) $committeeRole['id'];

        // Use the Cases-specific "Referred" status
        $referredStatusId = $this->requireStatusId('Plenary Cases: Referred to Committee');

        // Update document: phase = COMMITTEE, status = Plenary Cases: Referred to Committee
        $this->pdo->prepare("
            UPDATE documents
            SET current_phase     = 'COMMITTEE',
                current_status_id = ?,
                updated_by        = ?
            WHERE id = ?
        ")->execute([$referredStatusId, $userId, $documentId]);

        // Sync plenary_document_details
        $this->pdo->prepare("
            UPDATE plenary_document_details SET status_id = ?, updated_by = ?
            WHERE document_id = ?
        ")->execute([$referredStatusId, $userId, $documentId]);

        // New PENDING Committee assignment
        $this->pdo->prepare("
            INSERT INTO document_assignments
                (document_id, assigned_to_role_id, phase, assigned_by, decision, received_at)
            VALUES (?, ?, 'COMMITTEE', ?, 'PENDING', NOW())
        ")->execute([$documentId, $committeeRoleId, $userId]);

        // Route record
        $this->pdo->prepare("
            INSERT INTO document_routes
                (document_id, from_phase, to_phase, routed_by, routed_to_role_id, remarks)
            VALUES (?, 'PLENARY', 'COMMITTEE', ?, ?, ?)
        ")->execute([
            $documentId, $userId, $committeeRoleId,
            $remarks ?: 'Petitions document referred to Committee at Plenary First Reading.',
        ]);

        $this->insertEvent(
            $documentId, 'PLENARY_CASES_FIRST_READING_REFERRED',
            $userId, $referredStatusId, $remarks, [
            'decision'      => 'REFER_TO_COMMITTEE',
            'committee_ids' => $committeeIds,
            'reading_date'  => $readingDate,
        ]);

        audit_log('UPDATE', 'Document', (string) $documentId, null, [
            'action'        => 'plenary_cases_fr_referred',
            'decision'      => 'REFER_TO_COMMITTEE',
            'committee_ids' => implode(',', $committeeIds),
            'reading_date'  => $readingDate,
        ], "Plenary Cases First Reading (REFER_TO_COMMITTEE) recorded for document ID {$documentId}");
    }

    // =========================================================================
    // Private helpers — Cases workflow
    // =========================================================================

    /**
     * Returns true if the document type is a Complaint or Administrative Cases.
     */
    private function isCasesDocument(array $document): bool
    {
        return $this->isCasesTypeName(strtolower(trim($document['document_type_name'] ?? '')));
    }

    /**
     * Returns true if a document type name (lowercased) matches Complaints / Admin Cases.
     */
    private function isCasesTypeName(string $typeName): bool
    {
        return strpos($typeName, 'administrative case') !== false
            || strpos($typeName, 'complaint') !== false;
    }

    /**
     * Fetch a plenary_cases_first_reading row for a document.
     */
    private function fetchCasesFirstReading(int $documentId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT pcfr.*, ua.username AS performed_by_username
            FROM plenary_cases_first_reading pcfr
            LEFT JOIN user_accounts ua ON ua.id = pcfr.performed_by
            WHERE pcfr.document_id = ?
            LIMIT 1
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Fetch a plenary_cases_adoptions row for a document.
     */
    private function fetchCasesAdoption(int $documentId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT pca.*, ua.username AS adopted_by_username
            FROM plenary_cases_adoptions pca
            LEFT JOIN user_accounts ua ON ua.id = pca.adopted_by
            WHERE pca.document_id = ?
            LIMIT 1
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Count Petitions documents referred to Committee at Plenary FR
     * that have not yet been finalized (no adoption row).
     */
    private function fetchReferredPetitionsCount(): int
    {
        $returnedStatusId = $this->requireStatusId('Returned to Plenary');
        $referredStatusId = $this->requireStatusId('Plenary Cases: Referred to Committee');

        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM documents d
            INNER JOIN plenary_cases_first_reading pcfr
                ON pcfr.document_id = d.id AND pcfr.decision = 'REFER_TO_COMMITTEE'
            LEFT JOIN plenary_cases_adoptions pca ON pca.document_id = d.id
            WHERE pca.id IS NULL
              AND d.current_status_id IN (?, ?)
        ");
        $stmt->execute([$referredStatusId, $returnedStatusId]);
        return (int) $stmt->fetchColumn();
    }

    // =========================================================================
    // STATUS LIST — add Petitions tab support
    // =========================================================================

    /**
     * Get the count of finalized Petitions (Adopted Committee Report only) documents.
     * Noted petitions are shown on the standalone Petitions page, not here.
     */
    private function fetchPetitionsFinalizedCount(): int
    {
        try {
            $finalizedId = $this->requireStatusId('Plenary Cases: Finalized');
        } catch (RuntimeException $e) {
            return 0;
        }
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM documents d
            WHERE d.current_status_id = ?
        ");
        $stmt->execute([$finalizedId]);
        return (int) $stmt->fetchColumn();
    }
}
