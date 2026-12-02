<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/DocumentService.php';

/**
 * PlenaryPetitionsController
 *
 * Handles the Plenary Petitions page — Complaints / Administrative Cases
 * documents that were marked "Noted" at Plenary First Reading.
 *
 * IMPORTANT: Only documents with status "Plenary Cases: Noted" appear here.
 * Documents that completed the Adopted Committee Report flow (status
 * "Plenary Cases: Finalized") appear in Finalized Documents → Petitions.
 *
 * ROUTE MAP
 * ─────────────────────────────────────────────────────────────────────────────
 *  GET  plenary/petitions        index()  — list of noted petitions
 *  GET  plenary/petitions/show   show()   — detail view
 *
 * AUTHORIZATION
 * ─────────────────────────────────────────────────────────────────────────────
 *  All routes: AuthMiddleware + RoleMiddleware (Plenary / Super Admin).
 */
class PlenaryPetitionsController
{
    protected PDO $pdo;

    private const PER_PAGE = 20;

    public function __construct()
    {
        $db        = new Database();
        $this->pdo = $db->connect();
    }

    // =========================================================================
    // 1. Index — list of noted petitions
    // =========================================================================

    public function index(): void
    {
        $userId = auth_id();
        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }

        $this->requirePlenaryAccess();

        $search = trim($_GET['search'] ?? '');
        $documentTypeId = max(0, (int) ($_GET['document_type_id'] ?? 0));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $notedStatusId = $this->getStatusId('Plenary Cases: Noted');

        $where  = ['d.current_status_id = ?'];
        $params = [$notedStatusId];

        if ($documentTypeId > 0) {
            $where[] = 'd.document_type_id = ?';
            $params[] = $documentTypeId;
        }

        if ($search !== '') {
            $where[]  = "(d.tracking_number LIKE ? OR d.subject_matter LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $whereClause = implode(' AND ', $where);
        $petitionTypeCondition = "(LOWER(dt.name) LIKE '%complaint%' OR LOWER(dt.name) LIKE '%administrative case%')";

        $countSql = "
            SELECT COUNT(DISTINCT d.id)
            FROM documents d
            INNER JOIN document_types dt ON dt.id = d.document_type_id
                AND dt.is_deleted = 0
                AND {$petitionTypeCondition}
            INNER JOIN plenary_cases_first_reading pcfr
                ON pcfr.document_id = d.id AND pcfr.decision = 'NOTED'
            WHERE {$whereClause}
        ";
        $cntStmt = $this->pdo->prepare($countSql);
        $cntStmt->execute($params);
        $total      = (int) $cntStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * self::PER_PAGE;

        $listSql = "
            SELECT
                d.id,
                d.tracking_number,
                d.subject_matter,
                d.date_received,
                dt.name              AS document_type_name,
                dt.badge_color       AS document_type_badge_color,
                pcfr.id              AS first_reading_id,
                pcfr.decision,
                pcfr.performed_at    AS noted_at,
                pcfr.remarks,
                ua.username          AS noted_by_username,
                CONCAT(COALESCE(ui.first_name, ''), ' ', COALESCE(ui.last_name, ''))
                                     AS noted_by_fullname
            FROM documents d
            INNER JOIN document_types dt ON dt.id = d.document_type_id
                AND dt.is_deleted = 0
                AND {$petitionTypeCondition}
            INNER JOIN plenary_cases_first_reading pcfr
                ON pcfr.document_id = d.id AND pcfr.decision = 'NOTED'
            LEFT JOIN user_accounts      ua ON ua.id  = pcfr.performed_by
            LEFT JOIN user_info          ui ON ui.user_account_id = ua.id
            WHERE {$whereClause}
            ORDER BY pcfr.performed_at DESC, d.id DESC
            LIMIT ? OFFSET ?
        ";
        $listStmt = $this->pdo->prepare($listSql);
        $listStmt->execute([...$params, self::PER_PAGE, $offset]);
        $petitions = $listStmt->fetchAll();

        $notedCountStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT d.id)
            FROM documents d
            INNER JOIN document_types dt ON dt.id = d.document_type_id
                AND dt.is_deleted = 0
                AND {$petitionTypeCondition}
            INNER JOIN plenary_cases_first_reading pcfr
                ON pcfr.document_id = d.id AND pcfr.decision = 'NOTED'
            WHERE d.current_status_id = ?
        ");
        $notedCountStmt->execute([$notedStatusId]);
        $tabCounts = ['noted' => (int) $notedCountStmt->fetchColumn()];

        $documentTypes = $this->pdo->query("
            SELECT id, name
            FROM document_types dt
            WHERE dt.is_active = 1
              AND dt.is_deleted = 0
              AND {$petitionTypeCondition}
              AND EXISTS (
                  SELECT 1
                  FROM documents d
                  INNER JOIN plenary_cases_first_reading pcfr
                      ON pcfr.document_id = d.id AND pcfr.decision = 'NOTED'
                  WHERE d.document_type_id = dt.id
                    AND d.current_status_id = {$notedStatusId}
              )
            ORDER BY name ASC
        ")->fetchAll();

        $pageTitle = 'Plenary Petitions';
        $perPage = self::PER_PAGE;

        require __DIR__ . '/../../../resources/views/plenary/petitions/index.php';
    }

    // =========================================================================
    // 2. Show — detail view
    // =========================================================================

    public function show(): void
    {
        $userId     = auth_id();
        $documentId = (int) ($_GET['id'] ?? 0);

        if ($userId === null) { flash_set('error', 'You must be logged in.'); redirect('login'); }
        if ($documentId <= 0) { flash_set('error', 'Invalid document ID.'); redirect('plenary/petitions'); }

        $this->requirePlenaryAccess();

        // Fetch document
        $docStmt = $this->pdo->prepare("
            SELECT d.*,
                   dt.name        AS document_type_name,
                   dt.badge_color AS document_type_badge_color,
                   ds.name        AS status,
                   ds.badge_color AS status_badge_color
            FROM documents d
            LEFT JOIN document_types     dt ON dt.id = d.document_type_id AND dt.is_deleted = 0
            LEFT JOIN document_statuses  ds ON ds.id = d.current_status_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $docStmt->execute([$documentId]);
        $document = $docStmt->fetch();

        if (!$document) {
            flash_set('error', 'Petition document not found.');
            redirect('plenary/petitions');
        }

        // Must have a NOTED first-reading record
        $frStmt = $this->pdo->prepare("
            SELECT pcfr.*, ua.username AS performed_by_username
            FROM plenary_cases_first_reading pcfr
            LEFT JOIN user_accounts ua ON ua.id = pcfr.performed_by
            WHERE pcfr.document_id = ? AND pcfr.decision = 'NOTED'
            LIMIT 1
        ");
        $frStmt->execute([$documentId]);
        $firstReading = $frStmt->fetch();

        if (!$firstReading) {
            flash_set('error', 'No Plenary Noted record found for this petition.');
            redirect('plenary/petitions');
        }

        $plenaryDetailsStmt = $this->pdo->prepare("
            SELECT pdd.*, ds.name AS plenary_status_name,
                   ds.badge_color AS plenary_status_badge_color
            FROM plenary_document_details pdd
            LEFT JOIN document_statuses ds ON ds.id = pdd.status_id
            WHERE pdd.document_id = ?
            LIMIT 1
        ");
        $plenaryDetailsStmt->execute([$documentId]);
        $plenaryDetails = $plenaryDetailsStmt->fetch() ?: null;

        $sourceStmt = $this->pdo->prepare("
            SELECT st.name AS source_type_name,
                   eo.name AS external_office_name,
                   h.name AS hospital_name,
                   m.name AS municity_name,
                   d.source_name, d.source_contact_number,
                   d.source_address, d.source_liaison_name
            FROM documents d
            LEFT JOIN source_types st ON st.id = d.source_type_id
            LEFT JOIN provincial_government_offices eo ON eo.id = d.external_office_id
            LEFT JOIN hospitals h ON h.id = d.hospital_id
            LEFT JOIN municities m ON m.id = d.municipality_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $sourceStmt->execute([$documentId]);
        $source = $sourceStmt->fetch() ?: [];

        $authorsStmt = $this->pdo->prepare("
            SELECT da.*, sm.sp_member_id, sm.position AS member_position,
                   pdd.authors_all, pdd.co_authors_all,
                   CONCAT_WS(' ', NULLIF(sm.first_name, ''), NULLIF(sm.middle_name, ''),
                                  NULLIF(sm.last_name, ''), NULLIF(sm.suffix, '')) AS full_name
            FROM document_authors da
            INNER JOIN sp_members sm ON sm.sp_member_id = da.sp_member_id
            LEFT JOIN plenary_document_details pdd ON pdd.document_id = da.document_id
            WHERE da.document_id = ? AND da.author_role = ?
            ORDER BY da.sort_order ASC
        ");
        $authorsStmt->execute([$documentId, 'AUTHOR']);
        $authors = $authorsStmt->fetchAll();
        $authorsAll = !empty($authors[0]['authors_all']);
        foreach ($authors as &$author) {
            $author['is_all_selected'] = $authorsAll;
        }
        unset($author);

        $authorsStmt->execute([$documentId, 'CO_AUTHOR']);
        $coAuthors = $authorsStmt->fetchAll();
        $coAuthorsAll = !empty($coAuthors[0]['co_authors_all']);
        foreach ($coAuthors as &$coAuthor) {
            $coAuthor['is_all_selected'] = $coAuthorsAll;
        }
        unset($coAuthor);

        $committeesStmt = $this->pdo->prepare("
            SELECT dc.*, c.name AS committee_name
            FROM document_committees dc
            INNER JOIN committees c ON c.id = dc.committee_id
            WHERE dc.document_id = ?
            ORDER BY c.name ASC
        ");
        $committeesStmt->execute([$documentId]);
        $docCommittees = $committeesStmt->fetchAll();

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

        $attachmentsStmt = $this->pdo->prepare("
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
        $attachmentsStmt->execute([$documentId, $documentId]);
        $attachments = $attachmentsStmt->fetchAll();

        $adoptionStmt = $this->pdo->prepare("
            SELECT pca.*, ua.username AS adopted_by_username
            FROM plenary_cases_adoptions pca
            LEFT JOIN user_accounts ua ON ua.id = pca.adopted_by
            WHERE pca.document_id = ?
            LIMIT 1
        ");
        $adoptionStmt->execute([$documentId]);
        $casesAdoption = $adoptionStmt->fetch() ?: null;

        $adoptionFilesStmt = $this->pdo->prepare("
            SELECT *
            FROM plenary_cases_adoption_files
            WHERE document_id = ?
            ORDER BY uploaded_at ASC
        ");
        $adoptionFilesStmt->execute([$documentId]);
        $casesAdoptionFiles = $adoptionFilesStmt->fetchAll();

        $pageTitle = 'Petition — ' . htmlspecialchars($document['tracking_number'] ?? '');

        // ── Motion for Reconsideration data ───────────────────────────────────
        // Petitions are Complaint / Administrative Cases docs.
        // Load any MFRs that have been filed against this case.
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

        require __DIR__ . '/../../../resources/views/plenary/petitions/show.php';
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    private function requirePlenaryAccess(): void
    {
        $role = auth_role();
        if (!in_array($role, ['Plenary', 'Super Admin'], true)) {
            flash_set('error', 'Access denied.');
            redirect(dashboard_route_for_role($role));
        }
    }

    private function getStatusId(string $name): int
    {
        $row = $this->pdo->prepare(
            "SELECT id FROM document_statuses WHERE name = ? AND is_active = 1 AND is_deleted = 0 LIMIT 1"
        );
        $row->execute([$name]);
        $r = $row->fetch();
        return $r ? (int) $r['id'] : 0;
    }
}
