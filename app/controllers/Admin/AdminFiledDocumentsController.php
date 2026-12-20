<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/DocumentService.php';

/**
 * AdminFiledDocumentsController
 *
 * Manages the Admin → Filed Documents page.
 *
 * Actions
 * ───────
 *   index()       GET  admin/filed             – "To Be Filed" queue + Filed table
 *   file()        POST admin/filed/file        – File a finalized document
 *   updateFiling() POST admin/filed/edit       – Update filing metadata
 *   viewSource()  GET  admin/filed/source-show – View a finalized (not-yet-filed) document
 *   show()        GET  admin/filed/show        – View a completed filing detail
 *   download()    GET  admin/filed/download    – Stream an attachment (auth-guarded)
 *   downloadAll() GET  admin/filed/download-all – Stream or redirect for all attachments
 */
class AdminFiledDocumentsController
{
    protected PDO $pdo;
    private ?array $activeSpMemberIds = null;

    public function __construct()
    {
        $database  = new Database();
        $this->pdo = $database->connect();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────────────────────────────────────

    public function index(): void
    {
        $authUserId = auth_id();
        if (!$authUserId) {
            redirect('login');
        }

        // ── "To Be Filed" queue ───────────────────────────────────────────
        // Finalized documents that do not yet have a document_filings row.
        $toBeFiledStmt = $this->pdo->query("
            SELECT
                d.id,
                d.tracking_number,
                d.subject_matter,
                d.finalized_at,
                CASE WHEN LOWER(TRIM(dt.name)) = 'others' AND d.remarks LIKE 'Other document type: %'
                     THEN CONCAT('Others - ', TRIM(SUBSTRING(SUBSTRING_INDEX(d.remarks, '\\n', 1), 22)))
                     ELSE dt.name END AS document_type_name,
                dt.badge_color AS document_type_badge_color,
                da_appr.approved_number,
                da_appr.date_approved
            FROM documents d
            LEFT JOIN document_types     dt      ON dt.id      = d.document_type_id
            LEFT JOIN document_approvals da_appr ON da_appr.document_id = d.id
            LEFT JOIN document_filings   df      ON df.document_id = d.id
            WHERE d.current_phase = 'FINALIZED'
              AND df.id IS NULL
            ORDER BY d.finalized_at DESC, d.id DESC
        ");
        $toBeFiledDocs = $toBeFiledStmt->fetchAll();
        $toBeFiledCount = count($toBeFiledDocs);

        // ── Filed documents table ─────────────────────────────────────────
        $search      = trim($_GET['search']   ?? '');
        $filterType  = trim($_GET['type']     ?? '');
        $filterYear  = trim($_GET['year']     ?? '');
        $page        = max(1, (int)($_GET['page'] ?? 1));
        $perPage     = 20;
        $offset      = ($page - 1) * $perPage;

        $filterConditions = [];
        $filterParams     = [];

        if ($search !== '') {
            $filterConditions[] = "(d.tracking_number LIKE ? OR d.subject_matter LIKE ? OR da_appr.approved_number LIKE ?)";
            $filterParams[] = "%{$search}%";
            $filterParams[] = "%{$search}%";
            $filterParams[] = "%{$search}%";
        }

        if ($filterType !== '') {
            $filterConditions[] = 'dt.id = ?';
            $filterParams[] = $filterType;
        }

        if ($filterYear !== '') {
            $filterConditions[] = 'YEAR(da_appr.date_approved) = ?';
            $filterParams[] = $filterYear;
        }

        $extraWhere = count($filterConditions)
            ? 'AND ' . implode(' AND ', $filterConditions)
            : '';

        // Count query
        $countSql = "
            SELECT COUNT(*) AS total
            FROM documents d
            LEFT JOIN document_types     dt      ON dt.id      = d.document_type_id
            LEFT JOIN document_approvals da_appr ON da_appr.document_id = d.id
            INNER JOIN document_filings  df      ON df.document_id = d.id
            WHERE d.current_phase = 'FILED'
            {$extraWhere}
        ";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($filterParams);
        $totalRows  = (int) $countStmt->fetch()['total'];
        $totalPages = max(1, (int) ceil($totalRows / $perPage));

        // Main list query
        $listSql = "
            SELECT
                d.id,
                d.tracking_number,
                d.subject_matter,
                d.filed_at,
                d.finalized_at,
                CASE WHEN LOWER(TRIM(dt.name)) = 'others' AND d.remarks LIKE 'Other document type: %'
                     THEN CONCAT('Others - ', TRIM(SUBSTRING(SUBSTRING_INDEX(d.remarks, '\\n', 1), 22)))
                     ELSE dt.name END AS document_type_name,
                dt.badge_color     AS document_type_badge_color,
                da_appr.approved_number,
                da_appr.date_approved,
                df.id              AS filing_id,
                df.description     AS filing_description,
                df.tags            AS filing_tags_json,
                df.is_public       AS filing_is_public,
                df.filed_at        AS filing_filed_at,
                filer.username     AS filed_by_username
            FROM documents d
            LEFT JOIN document_types     dt      ON dt.id      = d.document_type_id
            LEFT JOIN document_approvals da_appr ON da_appr.document_id = d.id
            INNER JOIN document_filings  df      ON df.document_id = d.id
            LEFT JOIN user_accounts      filer   ON filer.id = df.filed_by
            WHERE d.current_phase = 'FILED'
            {$extraWhere}
            ORDER BY df.filed_at DESC, d.id DESC
            LIMIT ? OFFSET ?
        ";
        $listParams = array_merge($filterParams, [$perPage, $offset]);
        $listStmt   = $this->pdo->prepare($listSql);
        $listStmt->execute($listParams);
        $filedDocuments = $listStmt->fetchAll();

        // Decode tags JSON for each filed document
        foreach ($filedDocuments as &$fd) {
            $fd['tags'] = !empty($fd['filing_tags_json'])
                ? (json_decode($fd['filing_tags_json'], true) ?? [])
                : [];
        }
        unset($fd);

        // Filter options
        $documentTypes = $this->pdo->query("
            SELECT id, name FROM document_types
            WHERE is_active = 1 AND is_deleted = 0
            ORDER BY name ASC
        ")->fetchAll();

        $approvalYears = $this->pdo->query("
            SELECT DISTINCT YEAR(date_approved) AS yr
            FROM document_approvals
            WHERE date_approved IS NOT NULL
            ORDER BY yr DESC
        ")->fetchAll(PDO::FETCH_COLUMN);

        // Stats
        $totalFiledCount = (int) $this->pdo->query("
            SELECT COUNT(*) FROM documents WHERE current_phase = 'FILED'
        ")->fetchColumn();

        $publicCount = (int) $this->pdo->query("
            SELECT COUNT(*) FROM document_filings WHERE is_public = 1
        ")->fetchColumn();

        $pageTitle    = 'Filed Documents';
        $pageSubtitle = 'Manage finalized documents and the filing archive';

        ob_start();
        require __DIR__ . '/../../../resources/views/admin/filed-documents/index.php';
        $content = ob_get_clean();
        require __DIR__ . '/../../../resources/views/layouts/app.php';
    }

    // ─────────────────────────────────────────────────────────────────────────
    // FILE  –  process a filing submission
    // ─────────────────────────────────────────────────────────────────────────

    public function file(): void
    {
        $authUserId = auth_id();
        if (!$authUserId) {
            redirect('login');
        }

        $documentId = (int) ($_POST['document_id'] ?? 0);

        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('admin/filed');
        }

        // ── Verify document is finalized and not yet filed ────────────────
        $docStmt = $this->pdo->prepare("
            SELECT d.id, d.tracking_number, d.subject_matter, d.current_phase,
                   d.current_status_id,
                   df.id AS existing_filing_id
            FROM documents d
            LEFT JOIN document_filings df ON df.document_id = d.id
            WHERE d.id = ?
            LIMIT 1
        ");
        $docStmt->execute([$documentId]);
        $doc = $docStmt->fetch();

        if (!$doc) {
            flash_set('error', 'Document not found.');
            redirect('admin/filed');
        }

        if ($doc['existing_filing_id']) {
            flash_set('error', 'This document has already been filed.');
            redirect('admin/filed');
        }

        if ($doc['current_phase'] !== 'FINALIZED') {
            flash_set('error', 'Only finalized documents can be filed.');
            redirect('admin/filed');
        }

        // ── Server-side validation ────────────────────────────────────────
        $description = trim($_POST['description'] ?? '');
        $tagsRaw     = trim($_POST['tags']        ?? '');
        $isPublic    = isset($_POST['is_public']) ? 1 : 0;

        $errors = [];

        if (mb_strlen($description) > 5000) {
            $errors[] = 'Filing description must not exceed 5000 characters.';
        }

        if (!empty($errors)) {
            flash_set('errors', $errors);
            flash_set('filing_doc_id', $documentId);
            redirect('admin/filed');
        }

        // ── Parse tags ────────────────────────────────────────────────────
        $tags = [];
        if ($tagsRaw !== '') {
            $tags = array_values(array_filter(
                array_map('trim', explode(',', $tagsRaw)),
                fn($t) => $t !== ''
            ));
        }

        // ── Resolve "Filed" status ID ─────────────────────────────────────
        $filedStatus = $this->pdo->query("
            SELECT id FROM document_statuses
            WHERE name = 'Filed' AND is_active = 1 AND is_deleted = 0
            LIMIT 1
        ")->fetch();

        // Fallback: reuse current status if "Filed" status row doesn't exist
        $filedStatusId = $filedStatus ? (int) $filedStatus['id'] : (int) $doc['current_status_id'];

        // ── Atomic transaction ────────────────────────────────────────────
        $this->pdo->beginTransaction();

        try {
            // 1. Insert document_filings row
            $insertFiling = $this->pdo->prepare("
                INSERT INTO document_filings (document_id, description, tags, is_public, filed_by)
                VALUES (?, ?, ?, ?, ?)
            ");
            $insertFiling->execute([
                $documentId,
                $description ?: null,
                !empty($tags) ? json_encode($tags, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                $isPublic,
                $authUserId,
            ]);
            $filingId = (int) $this->pdo->lastInsertId();

            // 2. Update document phase → FILED
            $this->pdo->prepare("
                UPDATE documents
                SET current_phase     = 'FILED',
                    current_status_id = ?,
                    filed_at          = NOW(),
                    updated_by        = ?
                WHERE id = ?
            ")->execute([$filedStatusId, $authUserId, $documentId]);

            // 3. Document event
            $this->pdo->prepare("
                INSERT INTO document_events
                    (document_id, event_type, phase, performed_by, to_status_id, remarks, metadata)
                VALUES (?, 'DOCUMENT_FILED', 'FILED', ?, ?, ?, ?)
            ")->execute([
                $documentId,
                $authUserId,
                $filedStatusId,
                'Document filed by admin.',
                json_encode([
                    'filing_id'   => $filingId,
                    'is_public'   => $isPublic,
                    'tags'        => $tags,
                    'ip_address'  => client_ip(),
                    'user_agent'  => client_user_agent(),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);

            $this->pdo->commit();

        } catch (Throwable $e) {
            $this->pdo->rollBack();

            system_log('ERROR', 'AdminFiledDocumentsController: filing transaction failed', [
                'document_id' => $documentId,
                'error'       => $e->getMessage(),
                'user_id'     => $authUserId,
            ]);

            flash_set('errors', ['A system error occurred while filing the document. Please try again.']);
            flash_set('filing_doc_id', $documentId);
            redirect('admin/filed');
        }

        // ── Post-commit: audit log ────────────────────────────────────────
        audit_log('CREATE', 'DocumentFiling', (string) $filingId, null, [
            'document_id' => $documentId,
            'is_public'   => $isPublic,
            'tags'        => $tags,
        ], "Document #{$doc['tracking_number']} filed.");

        flash_set('success', "Document {$doc['tracking_number']} has been successfully filed.");
        redirect('admin/filed');
    }

    public function updateFiling(): void
    {
        $authUserId = auth_id();
        if (!$authUserId) {
            redirect('login');
        }

        $documentId = (int) ($_POST['document_id'] ?? 0);
        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('admin/filed');
        }

        $filingStmt = $this->pdo->prepare("
            SELECT d.id, d.tracking_number, df.id AS filing_id,
                   df.description, df.tags, df.is_public
            FROM documents d
            INNER JOIN document_filings df ON df.document_id = d.id
            WHERE d.id = ? AND d.current_phase = 'FILED'
            LIMIT 1
        ");
        $filingStmt->execute([$documentId]);
        $filing = $filingStmt->fetch();

        if (!$filing) {
            flash_set('error', 'Filed document not found.');
            redirect('admin/filed');
        }

        $descriptionInput = $_POST['description'] ?? '';
        $tagsInput = $_POST['tags'] ?? '';
        $description = trim(is_string($descriptionInput) ? $descriptionInput : '');
        $tagsRaw = trim(is_string($tagsInput) ? $tagsInput : '');
        $isPublic = isset($_POST['is_public']) ? 1 : 0;

        $errors = [];
        if (mb_strlen($description) > 5000) {
            $errors[] = 'Filing description must not exceed 5000 characters.';
        }

        if (!empty($errors)) {
            flash_set('filing_edit_errors', $errors);
            flash_set('filing_edit_form', [
                'id'          => $documentId,
                'description' => $description,
                'tags'        => $tagsRaw,
                'is_public'   => $isPublic,
            ]);
            redirect('admin/filed');
        }

        $tags = $tagsRaw !== ''
            ? array_values(array_filter(
                array_map('trim', explode(',', $tagsRaw)),
                fn($tag) => $tag !== ''
            ))
            : [];
        $tagsJson = !empty($tags)
            ? json_encode($tags, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : null;

        $this->pdo->prepare("
            UPDATE document_filings
            SET description = ?, tags = ?, is_public = ?
            WHERE id = ? AND document_id = ?
        ")->execute([
            $description ?: null,
            $tagsJson,
            $isPublic,
            $filing['filing_id'],
            $documentId,
        ]);

        $oldTags = !empty($filing['tags']) ? (json_decode($filing['tags'], true) ?? []) : [];
        audit_log('UPDATE', 'DocumentFiling', (string) $filing['filing_id'], [
            'description' => $filing['description'],
            'tags'        => $oldTags,
            'is_public'   => (int) $filing['is_public'],
        ], [
            'description' => $description,
            'tags'        => $tags,
            'is_public'   => $isPublic,
        ], "Updated filing for document #{$filing['tracking_number']}.", $authUserId);

        flash_set('success', "Filing for document {$filing['tracking_number']} has been updated.");
        redirect('admin/filed');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // VIEW SOURCE  –  read-only detail for a finalized but not-yet-filed doc
    // ─────────────────────────────────────────────────────────────────────────
    // These documents are in the "To Be Filed" queue.  They have
    // current_phase = 'FINALIZED' so the standard show() (which filters on
    // 'FILED') returns nothing.  This action accepts either phase so the
    // Admin can review the full document before deciding to file it.
    // ─────────────────────────────────────────────────────────────────────────

    public function viewSource(): void
    {
        $authUserId = auth_id();
        if (!$authUserId) {
            redirect('login');
        }

        $documentId = (int) ($_GET['id'] ?? 0);
        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('admin/filed');
        }

        // Fetch document — accepts FINALIZED or FILED (covers edge case where
        // another admin filed it between page load and this request)
        $docSql = "
            SELECT
                d.*,
                CASE WHEN LOWER(TRIM(dt.name)) = 'others' AND d.remarks LIKE 'Other document type: %'
                     THEN CONCAT('Others - ', TRIM(SUBSTRING(SUBSTRING_INDEX(d.remarks, '\\n', 1), 22)))
                     ELSE dt.name END AS document_type_name,
                dt.badge_color     AS document_type_badge_color,
                ds.name            AS status,
                ds.badge_color     AS status_badge_color,
                st.name            AS source_type,
                eo.name            AS external_office_name,
                eo.abbreviation    AS external_office_abbr,
                h.name             AS hospital_name,
                m.name             AS municipality_name,
                m.type             AS municipality_type,
                district.name      AS district_name,
                creator.username   AS created_by_username,
                creator.email      AS created_by_email,
                updater.username   AS updated_by_username,
                updater.email      AS updated_by_email,
                owner.username     AS current_owner_username,
                owner.email        AS current_owner_email,
                da_appr.approved_number,
                da_appr.date_approved
            FROM documents d
            LEFT JOIN document_types     dt      ON dt.id       = d.document_type_id
            LEFT JOIN document_statuses  ds      ON ds.id       = d.current_status_id
            LEFT JOIN source_types       st      ON st.id       = d.source_type_id
            LEFT JOIN provincial_government_offices   eo      ON eo.id       = d.external_office_id
            LEFT JOIN hospitals          h       ON h.id        = d.hospital_id
            LEFT JOIN municities         m       ON m.id        = d.municipality_id
            LEFT JOIN districts          district ON district.id = m.district_id
            LEFT JOIN user_accounts      creator ON creator.id  = d.created_by
            LEFT JOIN user_accounts      updater ON updater.id  = d.updated_by
            LEFT JOIN user_accounts      owner   ON owner.id    = d.current_owner_user_id
            LEFT JOIN document_approvals da_appr ON da_appr.document_id = d.id
            WHERE d.id = ?
              AND d.current_phase = 'FINALIZED'
            LIMIT 1
        ";
        $docStmt = $this->pdo->prepare($docSql);
        $docStmt->execute([$documentId]);
        $document = $docStmt->fetch();

        if (!$document) {
            flash_set('error', 'Document not found or not in a finalized state.');
            redirect('admin/filed');
        }

        // If it was filed in the meantime, redirect to the proper show page
        if ($document['current_phase'] === 'FILED') {
            redirect("admin/filed/show?id={$documentId}");
        }

        // Authors/sponsors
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
                    COALESCE(NULLIF(TRIM(sm.middle_name),''), NULL),
                    sm.last_name,
                    COALESCE(NULLIF(TRIM(sm.suffix),''), NULL)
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

        $plenaryReadingsStmt = $this->pdo->prepare("
            SELECT reading_number, action, reading_date, remarks, performed_at, id
            FROM plenary_readings
            WHERE document_id = ?
            ORDER BY reading_number ASC, performed_at ASC, id ASC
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

        // All attachments for this document
        $allAttachmentsStmt = $this->pdo->prepare("
            SELECT id, file_name, stored_path, mime_type, file_size,
                   phase, attachment_type, created_at
            FROM document_attachments
            WHERE document_id = ?
            ORDER BY created_at ASC
        ");
        $allAttachmentsStmt->execute([$documentId]);
        $allAttachments = $allAttachmentsStmt->fetchAll();

        $routesStmt = $this->pdo->prepare("
            SELECT
                dr.id,
                dr.from_phase,
                dr.to_phase,
                dr.remarks,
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

        $checklistStmt = $this->pdo->prepare("
            SELECT
                dci.id,
                dci.is_completed,
                dci.completed_at,
                c.name AS checklist_name,
                c.description AS checklist_description,
                cu.username AS completed_by_username
            FROM document_checklist_items dci
            INNER JOIN checklists c ON c.id = dci.checklist_id
            LEFT JOIN user_accounts cu ON cu.id = dci.completed_by
            WHERE dci.document_id = ?
            ORDER BY c.name ASC
        ");
        $checklistStmt->execute([$documentId]);
        $checklistItems = $checklistStmt->fetchAll();

        $docService = new DocumentService($this->pdo);
        $documentEvents = $docService->getDocumentEvents($documentId);
        $resubmissionReference = $docService->getResubmissionReference($documentId);
        $relatedResubmissions = $docService->getRelatedResubmissions($documentId);
        $resubmissionDetailRoute = 'admin/routed';
        $mfrLink = null;
        $relatedMotions = [];
        $documentTypeName = $document['document_type_name'] ?? '';
        if ($documentTypeName === DocumentService::mfrTypeName()) {
            $mfrLink = $docService->getMotionLink($documentId);
        } elseif (in_array($documentTypeName, DocumentService::mfrEligibleReferenceTypeNames(), true)) {
            $relatedMotions = $docService->getRelatedMotions($documentId);
        }
        $mfrDetailRoute = 'admin/routed';

        $pageTitle    = 'Finalized Document Details';
        $pageSubtitle = $document['tracking_number'];

        ob_start();
        require __DIR__ . '/../../../resources/views/admin/filed-documents/source-show.php';
        $content = ob_get_clean();
        require __DIR__ . '/../../../resources/views/layouts/app.php';
    }

    /**
     * Preview an attachment for a finalized document in the filing queue.
     */
    public function previewSourceAttachment(): void
    {
        $authUserId = auth_id();
        if (!$authUserId) {
            redirect('login');
        }

        if (!in_array(auth_role(), ['Admin', 'Super Admin'], true)) {
            http_response_code(403);
            exit('Access denied.');
        }

        $attachmentId = (int) ($_GET['attachment_id'] ?? 0);
        $documentId   = (int) ($_GET['document_id'] ?? 0);
        if ($attachmentId <= 0 || $documentId <= 0) {
            http_response_code(400);
            exit('Invalid request.');
        }

        $stmt = $this->pdo->prepare("
            SELECT da.file_name, da.stored_path, da.mime_type, da.file_size
            FROM document_attachments da
            INNER JOIN documents d ON d.id = da.document_id
            WHERE da.id = ?
              AND da.document_id = ?
              AND d.current_phase IN ('FINALIZED', 'FILED')
            LIMIT 1
        ");
        $stmt->execute([$attachmentId, $documentId]);
        $attachment = $stmt->fetch();
        if (!$attachment) {
            http_response_code(404);
            exit('Attachment not found.');
        }

        $relativePath = str_replace('\\', '/', (string) $attachment['stored_path']);
        $relativePath = ltrim($relativePath, '/');
        $filePath = PUBLIC_PATH . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $realPath = realpath($filePath);
        $realPublic = realpath(PUBLIC_PATH);
        $publicPrefix = $realPublic !== false
            ? rtrim($realPublic, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
            : '';

        if (
            $realPath === false
            || $publicPrefix === ''
            || strpos($realPath, $publicPrefix) !== 0
        ) {
            http_response_code(403);
            exit('Access denied.');
        }
        if (!is_file($realPath) || !is_readable($realPath)) {
            http_response_code(404);
            exit('File not found.');
        }

        $mode = (string) ($_GET['mode'] ?? '');
        $filename = basename((string) $attachment['file_name']);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $previewExtensions = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'docx'];
        if (in_array($mode, ['raw'], true) && !in_array($extension, $previewExtensions, true)) {
            http_response_code(415);
            exit('Inline preview is not available for this file type.');
        }
        $previewMimeTypes = [
            'pdf'  => 'application/pdf',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];
        $mimeType = $previewMimeTypes[$extension] ?? (string) $attachment['mime_type'];
        if (!preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9.+-]*\/[a-zA-Z0-9][a-zA-Z0-9.+-]*\z/', $mimeType)) {
            $mimeType = 'application/octet-stream';
        }

        if (in_array($mode, ['raw', 'download'], true)) {
            $safeFilename = str_replace(["\r", "\n", '"', '\\'], '_', $filename);
            $disposition = $mode === 'download' ? 'attachment' : 'inline';
            header('Content-Type: ' . $mimeType);
            header('Content-Disposition: ' . $disposition . '; filename="' . $safeFilename . '"');
            header('Content-Length: ' . filesize($realPath));
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            header('Cache-Control: private, no-store');
            readfile($realPath);
            exit;
        }

        $rawUrl = BASE_URL . '/admin/filed/source-attachment?attachment_id='
            . $attachmentId . '&document_id=' . $documentId . '&mode=raw';
        $downloadUrl = BASE_URL . '/admin/filed/source-attachment?attachment_id='
            . $attachmentId . '&document_id=' . $documentId . '&mode=download';
        $pageTitle = 'Attachment Preview';
        $pageSubtitle = $filename;
        $isDocx = $extension === 'docx';
        $isBrowserPreviewable = in_array($extension, ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp'], true);

        ob_start();
        require __DIR__ . '/../../../resources/views/admin/filed-documents/source-attachment-preview.php';
        $content = ob_get_clean();
        require __DIR__ . '/../../../resources/views/layouts/app.php';
    }

    // ─────────────────────────────────────────────────────────────────────────
    // SHOW  –  detail view for one filed document
    // ─────────────────────────────────────────────────────────────────────────

    public function show(): void
    {
        $authUserId = auth_id();
        if (!$authUserId) {
            redirect('login');
        }

        $documentId = (int) ($_GET['id'] ?? 0);
        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('admin/filed');
        }

        // Fetch full document + filing + approval data
        $docSql = "
            SELECT
                d.*,
                CASE WHEN LOWER(TRIM(dt.name)) = 'others' AND d.remarks LIKE 'Other document type: %'
                     THEN CONCAT('Others - ', TRIM(SUBSTRING(SUBSTRING_INDEX(d.remarks, '\\n', 1), 22)))
                     ELSE dt.name END AS document_type_name,
                dt.badge_color     AS document_type_badge_color,
                ds.name            AS status,
                ds.badge_color     AS status_badge_color,
                st.name            AS source_type,
                eo.name            AS external_office_name,
                eo.abbreviation    AS external_office_abbr,
                h.name             AS hospital_name,
                m.name             AS municipality_name,
                m.type             AS municipality_type,
                district.name      AS district_name,
                creator.username   AS created_by_username,
                creator.email      AS created_by_email,
                updater.username   AS updated_by_username,
                updater.email      AS updated_by_email,
                owner.username     AS current_owner_username,
                owner.email        AS current_owner_email,
                da_appr.approved_number,
                da_appr.date_approved,
                df.id              AS filing_id,
                df.description     AS filing_description,
                df.tags            AS filing_tags_json,
                df.is_public       AS filing_is_public,
                df.filed_at        AS filing_filed_at,
                filer.username     AS filed_by_username
            FROM documents d
            LEFT JOIN document_types     dt      ON dt.id       = d.document_type_id
            LEFT JOIN document_statuses  ds      ON ds.id       = d.current_status_id
            LEFT JOIN source_types       st      ON st.id       = d.source_type_id
            LEFT JOIN provincial_government_offices   eo      ON eo.id       = d.external_office_id
            LEFT JOIN hospitals          h       ON h.id        = d.hospital_id
            LEFT JOIN municities         m       ON m.id        = d.municipality_id
            LEFT JOIN districts          district ON district.id = m.district_id
            LEFT JOIN user_accounts      creator ON creator.id  = d.created_by
            LEFT JOIN user_accounts      updater ON updater.id  = d.updated_by
            LEFT JOIN user_accounts      owner   ON owner.id    = d.current_owner_user_id
            LEFT JOIN document_approvals da_appr ON da_appr.document_id = d.id
            LEFT JOIN document_filings   df      ON df.document_id      = d.id
            LEFT JOIN user_accounts      filer   ON filer.id    = df.filed_by
            WHERE d.id = ?
              AND d.current_phase = 'FILED'
            LIMIT 1
        ";
        $docStmt = $this->pdo->prepare($docSql);
        $docStmt->execute([$documentId]);
        $document = $docStmt->fetch();

        if (!$document) {
            flash_set('error', 'Filed document not found.');
            redirect('admin/filed');
        }

        // Tags
        $document['tags'] = !empty($document['filing_tags_json'])
            ? (json_decode($document['filing_tags_json'], true) ?? [])
            : [];

        // Authors/sponsors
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
                    COALESCE(NULLIF(TRIM(sm.middle_name),''), NULL),
                    sm.last_name,
                    COALESCE(NULLIF(TRIM(sm.suffix),''), NULL)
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

        $plenaryReadingsStmt = $this->pdo->prepare("
            SELECT reading_number, action, reading_date, remarks, performed_at, id
            FROM plenary_readings
            WHERE document_id = ?
            ORDER BY reading_number ASC, performed_at ASC, id ASC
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

        // Final scans are uploaded when Plenary approves the document at second reading.
        $finalScannedAttachmentsStmt = $this->pdo->prepare("
            SELECT
                psraf.id,
                psraf.original_filename AS file_name,
                psraf.file_path AS stored_path,
                psraf.mime_type,
                psraf.file_size,
                'PLENARY' AS phase,
                'APPROVAL_FILE' AS attachment_type,
                psraf.uploaded_at AS created_at
            FROM plenary_second_reading_approval_files psraf
            INNER JOIN plenary_readings pr
                ON pr.id = psraf.reading_id
               AND pr.document_id = psraf.document_id
               AND pr.reading_number = 2
               AND pr.action = 'APPROVED'
            WHERE psraf.document_id = ?
            ORDER BY psraf.uploaded_at ASC, psraf.id ASC
        ");
        $finalScannedAttachmentsStmt->execute([$documentId]);
        $finalScannedAttachments = $finalScannedAttachmentsStmt->fetchAll();

        // All document attachments (full history)
        $allAttachmentsStmt = $this->pdo->prepare("
            SELECT id, file_name, stored_path, mime_type, file_size,
                   phase, attachment_type, created_at
            FROM document_attachments
            WHERE document_id = ?
            ORDER BY created_at ASC
        ");
        $allAttachmentsStmt->execute([$documentId]);
        $allAttachments = $allAttachmentsStmt->fetchAll();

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

        $docService = new DocumentService($this->pdo);
        $documentEvents = $docService->getDocumentEvents($documentId);
        $resubmissionReference = $docService->getResubmissionReference($documentId);
        $relatedResubmissions = $docService->getRelatedResubmissions($documentId);
        $resubmissionDetailRoute = 'admin/routed';
        $mfrLink = null;
        $relatedMotions = [];
        $documentTypeName = $document['document_type_name'] ?? '';
        if ($documentTypeName === DocumentService::mfrTypeName()) {
            $mfrLink = $docService->getMotionLink($documentId);
        } elseif (in_array($documentTypeName, DocumentService::mfrEligibleReferenceTypeNames(), true)) {
            $relatedMotions = $docService->getRelatedMotions($documentId);
        }

        $pageTitle    = 'Filed Document Details';
        $pageSubtitle = $document['tracking_number'];

        ob_start();
        require __DIR__ . '/../../../resources/views/admin/filed-documents/show.php';
        $content = ob_get_clean();
        require __DIR__ . '/../../../resources/views/layouts/app.php';
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DOWNLOAD ALL  –  redirect to first attachment or list page
    // ─────────────────────────────────────────────────────────────────────────
    // When a filing has a single attachment, streams it directly.
    // When there are multiple attachments, redirects to the show page so the
    // user can choose which file to download — zip creation is not available
    // without a third-party library in this project.
    // ─────────────────────────────────────────────────────────────────────────

    public function downloadAll(): void
    {
        $authUserId = auth_id();
        if (!$authUserId) {
            redirect('login');
        }

        $documentId = (int) ($_GET['id'] ?? 0);
        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('admin/filed');
        }

        // Fetch the filing record
        $filingStmt = $this->pdo->prepare("
            SELECT df.id, df.is_public
            FROM document_filings df
            INNER JOIN documents d ON d.id = df.document_id
            WHERE df.document_id = ?
              AND d.current_phase = 'FILED'
            LIMIT 1
        ");
        $filingStmt->execute([$documentId]);
        $filing = $filingStmt->fetch();

        if (!$filing) {
            flash_set('error', 'Filed document not found.');
            redirect('admin/filed');
        }

        // Enforce visibility for non-public filings
        if (!$filing['is_public']) {
            $role = auth_role();
            if (!in_array($role, ['Super Admin', 'Admin'], true)) {
                flash_set('error', 'You do not have permission to download this document.');
                redirect('admin/filed');
            }
        }

        // Final scans are the approval files uploaded by Plenary at second reading.
        $attachStmt = $this->pdo->prepare("
            SELECT
                psraf.id,
                psraf.original_filename AS file_name,
                psraf.file_path AS stored_path,
                psraf.mime_type,
                psraf.file_size
            FROM plenary_second_reading_approval_files psraf
            INNER JOIN plenary_readings pr
                ON pr.id = psraf.reading_id
               AND pr.document_id = psraf.document_id
               AND pr.reading_number = 2
               AND pr.action = 'APPROVED'
            WHERE psraf.document_id = ?
            ORDER BY psraf.uploaded_at ASC, psraf.id ASC
        ");
        $attachStmt->execute([$documentId]);
        $attachments = $attachStmt->fetchAll();

        if (empty($attachments)) {
            flash_set('error', 'No Plenary approval attachments found for this document.');
            redirect("admin/filed/show?id={$documentId}");
        }

        // Single file: stream directly
        if (count($attachments) === 1) {
            $att      = $attachments[0];
            $relativePath = str_replace('\\', '/', (string) $att['stored_path']);
            $relativePath = ltrim($relativePath, '/');
            $relativePath = preg_replace('#^(?:public/)+#i', '', $relativePath);
            $filePath = PUBLIC_PATH . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            $realPath = realpath($filePath);
            $realPublic = realpath(PUBLIC_PATH);

            if ($realPath === false || !is_file($realPath) || !is_readable($realPath)) {
                system_log('ERROR', 'Plenary final approval attachment missing on disk', [
                    'attachment_id' => $att['id'],
                    'document_id' => $documentId,
                    'stored_path' => $att['stored_path'],
                ]);
                flash_set('error', 'The Plenary final approval file is missing from the server. Please restore or re-upload it.');
                redirect("admin/filed/show?id={$documentId}");
            }

            $publicPrefix = $realPublic !== false
                ? rtrim($realPublic, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
                : '';
            $pathIsInsidePublic = $realPublic !== false
                && $publicPrefix !== ''
                && (DIRECTORY_SEPARATOR === '\\'
                    ? strncasecmp($realPath, $publicPrefix, strlen($publicPrefix)) === 0
                    : strncmp($realPath, $publicPrefix, strlen($publicPrefix)) === 0);

            if (!$pathIsInsidePublic) {
                flash_set('error', 'File access denied.');
                redirect("admin/filed/show?id={$documentId}");
            }

            log_file_download($att['file_name'], 'PlenarySecondReadingApprovalFile', (string)$att['id'], $att['stored_path']);

            $safe = preg_replace('/[^a-zA-Z0-9._\-]/', '_', $att['file_name']);
            header('Content-Type: '        . $att['mime_type']);
            header('Content-Disposition: attachment; filename="' . $safe . '"');
            header('Content-Length: '      . $att['file_size']);
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: DENY');
            readfile($realPath);
            exit;
        }

        // Multiple files: redirect to show page so user can choose
        redirect("admin/filed/show?id={$documentId}");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DOWNLOAD  –  stream a filing attachment
    // ─────────────────────────────────────────────────────────────────────────

    public function download(): void
    {
        $authUserId = auth_id();

        $attachmentId = (int) ($_GET['attachment_id'] ?? 0);
        $documentId   = (int) ($_GET['document_id']   ?? 0);

        if ($attachmentId <= 0 || $documentId <= 0) {
            http_response_code(400);
            exit('Invalid request.');
        }

        // Fetch the attachment + filing visibility
        $stmt = $this->pdo->prepare("
            SELECT
                da.id,
                da.file_name,
                da.stored_path,
                da.mime_type,
                da.file_size,
                da.attachment_type,
                da.document_id,
                df.is_public AS filing_is_public
            FROM document_attachments da
            INNER JOIN documents       d  ON d.id  = da.document_id
            LEFT  JOIN document_filings df ON df.document_id = d.id
            WHERE da.id          = ?
              AND da.document_id = ?
              AND d.current_phase = 'FILED'
            LIMIT 1
        ");
        $stmt->execute([$attachmentId, $documentId]);
        $attachment = $stmt->fetch();

        if (!$attachment) {
            http_response_code(404);
            exit('Attachment not found.');
        }

        // Access control: private filings require authentication
        $isPublic = (bool) ($attachment['filing_is_public'] ?? false);

        if (!$isPublic && !$authUserId) {
            http_response_code(403);
            exit('This file is not publicly accessible.');
        }

        // Non-public: only authenticated admin/super-admin users
        if (!$isPublic && $authUserId) {
            $role = auth_role();
            if (!in_array($role, ['Super Admin', 'Admin'], true)) {
                http_response_code(403);
                exit('Access denied.');
            }
        }

        // Resolve file path
        $filePath = PUBLIC_PATH . '/' . $attachment['stored_path'];
        $realPath = realpath($filePath);
        $realPublic = realpath(PUBLIC_PATH);

        if ($realPath === false || $realPublic === false || strpos($realPath, $realPublic) !== 0) {
            http_response_code(403);
            system_log('WARNING', 'Potential directory traversal in filed-document download', [
                'attachment_id' => $attachmentId,
                'stored_path'   => $attachment['stored_path'],
                'ip_address'    => client_ip(),
            ]);
            exit('Access denied.');
        }

        if (!file_exists($filePath)) {
            http_response_code(404);
            system_log('ERROR', 'Filing attachment file missing on disk', [
                'attachment_id' => $attachmentId,
                'stored_path'   => $attachment['stored_path'],
            ]);
            exit('File not found.');
        }

        $inlinePreview = ($_GET['mode'] ?? '') === 'inline';
        $safeFilename = preg_replace('/[^a-zA-Z0-9._\-]/', '_', $attachment['file_name']);
        if ($inlinePreview) {
            $extension = strtolower(pathinfo($safeFilename, PATHINFO_EXTENSION));
            $previewMimeTypes = [
                'pdf'  => 'application/pdf',
                'png'  => 'image/png',
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'gif'  => 'image/gif',
                'webp' => 'image/webp',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ];
            if (!isset($previewMimeTypes[$extension])) {
                http_response_code(415);
                exit('Inline preview is not available for this file type.');
            }
            $mimeType = $previewMimeTypes[$extension];
        } else {
            log_file_download(
                $attachment['file_name'],
                'FilingAttachment',
                (string) $attachmentId,
                $attachment['stored_path']
            );
            $mimeType = $attachment['mime_type'];
        }

        header('Content-Type: '        . $mimeType);
        header('Content-Disposition: ' . ($inlinePreview ? 'inline' : 'attachment') . '; filename="' . $safeFilename . '"');
        header('Content-Length: '      . $attachment['file_size']);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: ' . ($inlinePreview ? 'SAMEORIGIN' : 'DENY'));
        readfile($filePath);
        exit;
    }

    private function markAllSelectedAuthorGroups(array $authors): array
    {
        if ($this->activeSpMemberIds === null) {
            $this->activeSpMemberIds = array_map(
                'intval',
                $this->pdo->query("
                SELECT sp_member_id
                FROM sp_members
                WHERE is_active = 1 AND is_deleted = 0
                ")->fetchAll(PDO::FETCH_COLUMN)
            );
        }

        $selectedByRole = [];

        foreach ($authors as $author) {
            $selectedByRole[$author['author_role']][] = (int) $author['sp_member_id'];
        }

        foreach ($authors as &$author) {
            $allFlag = $author['author_role'] === 'AUTHOR' ? 'authors_all' : 'co_authors_all';
            $selectedMemberIds = $selectedByRole[$author['author_role']] ?? [];
            $author['is_all_selected'] = !empty($author[$allFlag])
                || (
                    !empty($this->activeSpMemberIds)
                    && array_diff($this->activeSpMemberIds, $selectedMemberIds) === []
                );
        }
        unset($author);

        return $authors;
    }
}
