<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/DocumentService.php';

/**
 * Lists documents marked as Noted by Admin, grouped by provincial document type.
 */
class AdminNotedDocumentsController
{
    private PDO $pdo;

    public function __construct()
    {
        $database  = new Database();
        $this->pdo = $database->connect();
    }

    public function index(): void
    {
        if (auth_id() === null) {
            redirect('login');
        }

        if (!is_role('Admin') && !is_role('Super Admin')) {
            flash_set('error', 'You do not have permission to access that page.');
            redirect('dashboard');
        }

        $tabs = [
            'ordinances'           => 'Provincial Ordinances',
            'resolutions'          => 'Provincial Resolutions',
            'municipal_ordinances' => 'Municipal/City Ordinances',
            'municipal_resolutions'=> 'Municipal/City Resolutions',
            'cases'                => 'Cases',
            'others'               => 'Others',
        ];
        $tab = trim((string) ($_GET['tab'] ?? 'ordinances'));
        if (!isset($tabs[$tab])) {
            $tab = 'ordinances';
        }

        $page       = max(1, (int) ($_GET['page'] ?? 1));
        $perPage    = 20;
        $offset     = ($page - 1) * $perPage;
        $search     = trim((string) ($_GET['search'] ?? ''));
        $filterStatus = trim((string) ($_GET['status'] ?? ''));

        $categoryExpression = "
            CASE
                WHEN LOWER(dt.name) LIKE '%communication%' THEN NULL
                WHEN LOWER(dt.name) LIKE 'provincial%ordinance%' THEN 'ordinances'
                WHEN LOWER(dt.name) LIKE 'provincial%resolution%' THEN 'resolutions'
                WHEN LOWER(dt.name) LIKE 'municipal%ordinance%'
                  OR LOWER(dt.name) LIKE 'city%ordinance%' THEN 'municipal_ordinances'
                WHEN LOWER(dt.name) LIKE 'municipal%resolution%'
                  OR LOWER(dt.name) LIKE 'city%resolution%' THEN 'municipal_resolutions'
                WHEN LOWER(dt.name) LIKE '%complaint%'
                  OR LOWER(dt.name) LIKE '%case%' THEN 'cases'
                ELSE 'others'
            END
        ";

        $notedRoutes = "
            INNER JOIN (
                SELECT dr.document_id, MAX(dr.id) AS latest_route_id
                FROM document_routes dr
                INNER JOIN routing_options ro
                    ON ro.id = dr.routing_option_id
                   AND ro.name = 'Noted'
                   AND ro.is_deleted = 0
                WHERE dr.from_phase = 'ADMIN'
                  AND dr.to_phase = 'ADMIN'
                GROUP BY dr.document_id
            ) latest_nr ON latest_nr.document_id = d.id
            INNER JOIN document_routes nr ON nr.id = latest_nr.latest_route_id
        ";

        $where = ["({$categoryExpression}) = ?"];
        $params = [$tab];
        if ($search !== '') {
            $where[] = '(d.tracking_number LIKE ? OR d.subject_matter LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        if ($filterStatus !== '' && ctype_digit($filterStatus)) {
            $where[] = 'ds.id = ?';
            $params[] = (int) $filterStatus;
        } else {
            $filterStatus = '';
        }
        $whereSql = implode(' AND ', $where);

        $countStmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT d.id)
            FROM documents d
            INNER JOIN document_types dt ON dt.id = d.document_type_id
                                        AND dt.is_deleted = 0
            {$notedRoutes}
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            WHERE {$whereSql}
        ");
        $countStmt->execute($params);
        $totalRows = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        $listStmt = $this->pdo->prepare("
            SELECT
                d.id,
                d.tracking_number,
                d.subject_matter,
                d.date_received,
                CASE WHEN LOWER(TRIM(dt.name)) = 'others' AND d.remarks LIKE 'Other document type: %'
                     THEN CONCAT('Others - ', TRIM(SUBSTRING(SUBSTRING_INDEX(d.remarks, '\\n', 1), 22)))
                     ELSE dt.name END AS document_type_name,
                dt.badge_color AS document_type_badge_color,
                ds.name AS status,
                ds.badge_color AS status_badge_color,
                nr.created_at AS noted_at,
                noted_by.username AS noted_by_username,
                CONCAT(COALESCE(noted_by_info.first_name, ''), ' ', COALESCE(noted_by_info.last_name, '')) AS noted_by_fullname
            FROM documents d
            INNER JOIN document_types dt ON dt.id = d.document_type_id
                                        AND dt.is_deleted = 0
            {$notedRoutes}
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            LEFT JOIN user_accounts noted_by ON noted_by.id = nr.routed_by
            LEFT JOIN user_info noted_by_info ON noted_by_info.user_account_id = noted_by.id
            WHERE {$whereSql}
            ORDER BY nr.created_at DESC, nr.id DESC
            LIMIT ? OFFSET ?
        ");
        $listStmt->execute([...$params, $perPage, $offset]);
        $documents = $listStmt->fetchAll();

        $countsStmt = $this->pdo->query("
            SELECT ({$categoryExpression}) AS category, COUNT(DISTINCT d.id) AS total
            FROM documents d
            INNER JOIN document_types dt ON dt.id = d.document_type_id
                                        AND dt.is_deleted = 0
            {$notedRoutes}
            GROUP BY category
        ");
        $tabCounts = array_fill_keys(array_keys($tabs), 0);
        foreach ($countsStmt->fetchAll() as $row) {
            if (isset($tabCounts[$row['category']])) {
                $tabCounts[$row['category']] = (int) $row['total'];
            }
        }

        $documentStatuses = $this->pdo->query("
            SELECT id, name
            FROM document_statuses
            WHERE is_active = 1 AND is_deleted = 0
            ORDER BY name ASC
        ")->fetchAll();

        $totalNoted = array_sum($tabCounts);
        $pageTitle = 'Noted Documents';
        $pageSubtitle = 'Copies of documents marked as Noted by Admin, organized by document type.';
        $notedBaseUrl = BASE_URL . '/admin/noted-documents';
        $documentViewUrl = BASE_URL . '/admin/noted-documents/show?id=';
        $showStatusFilter = true;
        $showAdminNotedColumns = true;

        ob_start();
        require __DIR__ . '/../../../resources/views/admin/noted-documents/index.php';
        $content = ob_get_clean();
        require __DIR__ . '/../../../resources/views/layouts/app.php';
    }

    public function show(): void
    {
        if (auth_id() === null) {
            redirect('login');
        }

        if (!is_role('Admin') && !is_role('Super Admin')) {
            flash_set('error', 'You do not have permission to access that page.');
            redirect('dashboard');
        }

        $documentId = (int) ($_GET['id'] ?? 0);
        if ($documentId <= 0) {
            flash_set('error', 'Invalid document ID.');
            redirect('admin/noted-documents');
        }

        $documentStmt = $this->pdo->prepare("
            SELECT
                d.*,
                CASE WHEN LOWER(TRIM(dt.name)) = 'others' AND d.remarks LIKE 'Other document type: %'
                     THEN CONCAT('Others - ', TRIM(SUBSTRING(SUBSTRING_INDEX(d.remarks, '\\n', 1), 22)))
                     ELSE dt.name END AS document_type_name,
                dt.badge_color AS document_type_badge_color,
                ds.name AS status,
                ds.badge_color AS status_badge_color,
                st.name AS source_type,
                eo.name AS external_office_name,
                eo.abbreviation AS external_office_abbr,
                h.name AS hospital_name,
                m.name AS municipality_name,
                m.type AS municipality_type,
                cc.name AS communication_category_name,
                nr.created_at AS noted_at,
                nr.remarks AS noted_remarks,
                noted_by.username AS noted_by_username,
                creator.username AS created_by_username,
                updater.username AS updated_by_username,
                (
                    SELECT COUNT(*)
                    FROM document_routes all_routes
                    WHERE all_routes.document_id = d.id
                ) AS route_count
            FROM documents d
            INNER JOIN document_types dt ON dt.id = d.document_type_id
                                        AND dt.is_deleted = 0
            INNER JOIN (
                SELECT dr.document_id, MAX(dr.id) AS latest_route_id
                FROM document_routes dr
                INNER JOIN routing_options ro ON ro.id = dr.routing_option_id
                                             AND ro.name = 'Noted'
                                             AND ro.is_deleted = 0
                WHERE dr.from_phase = 'ADMIN'
                  AND dr.to_phase = 'ADMIN'
                GROUP BY dr.document_id
            ) latest_noted ON latest_noted.document_id = d.id
            INNER JOIN document_routes nr ON nr.id = latest_noted.latest_route_id
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            LEFT JOIN source_types st ON st.id = d.source_type_id
            LEFT JOIN provincial_government_offices eo ON eo.id = d.external_office_id
            LEFT JOIN hospitals h ON h.id = d.hospital_id
            LEFT JOIN municities m ON m.id = d.municipality_id
            LEFT JOIN communication_categories cc ON cc.id = d.communication_category_id
            LEFT JOIN user_accounts noted_by ON noted_by.id = nr.routed_by
            LEFT JOIN user_accounts creator ON creator.id = d.created_by
            LEFT JOIN user_accounts updater ON updater.id = d.updated_by
            WHERE d.id = ?
            LIMIT 1
        ");
        $documentStmt->execute([$documentId]);
        $document = $documentStmt->fetch();

        if (!$document) {
            flash_set('error', 'Noted document not found.');
            redirect('admin/noted-documents');
        }

        $attachmentStmt = $this->pdo->prepare("
            SELECT da.*, ua.username AS uploaded_by_username
            FROM document_attachments da
            LEFT JOIN user_accounts ua ON ua.id = da.uploaded_by
            WHERE da.document_id = ?
            ORDER BY da.created_at ASC, da.id ASC
        ");
        $attachmentStmt->execute([$documentId]);
        $attachments = $attachmentStmt->fetchAll();

        $assignmentStmt = $this->pdo->prepare("
            SELECT
                da.*,
                r.name AS role_name,
                assigned_to.username AS assigned_to_username,
                assigned_by.username AS assigned_by_username,
                accepted_by.username AS accepted_by_username,
                CONCAT(COALESCE(accepted_info.first_name, ''), ' ', COALESCE(accepted_info.last_name, '')) AS accepted_by_fullname
            FROM document_assignments da
            LEFT JOIN roles r ON r.id = da.assigned_to_role_id
            LEFT JOIN user_accounts assigned_to ON assigned_to.id = da.assigned_to_user_id
            LEFT JOIN user_accounts assigned_by ON assigned_by.id = da.assigned_by
            LEFT JOIN user_accounts accepted_by ON accepted_by.id = da.accepted_by
            LEFT JOIN user_info accepted_info ON accepted_info.user_account_id = accepted_by.id
            WHERE da.document_id = ?
            ORDER BY da.created_at ASC, da.id ASC
        ");
        $assignmentStmt->execute([$documentId]);
        $assignments = $assignmentStmt->fetchAll();

        $checklistStmt = $this->pdo->prepare("
            SELECT
                dci.id,
                dci.is_completed,
                dci.completed_at,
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
        $checklistItems = $checklistStmt->fetchAll();

        $documentEvents = (new DocumentService($this->pdo))->getDocumentEvents($documentId);

        $validTabs = [
            'ordinances',
            'resolutions',
            'municipal_ordinances',
            'municipal_resolutions',
            'cases',
            'others',
        ];
        $tab = (string) ($_GET['tab'] ?? 'ordinances');
        if (!in_array($tab, $validTabs, true)) {
            $tab = 'ordinances';
        }
        $returnQuery = [
            'tab' => $tab,
            'page' => max(1, (int) ($_GET['page'] ?? 1)),
        ];
        $search = trim((string) ($_GET['search'] ?? ''));
        if ($search !== '') {
            $returnQuery['search'] = $search;
        }
        $status = trim((string) ($_GET['status'] ?? ''));
        if ($status !== '' && ctype_digit($status)) {
            $returnQuery['status'] = $status;
        }
        $backUrl = BASE_URL . '/admin/noted-documents?' . http_build_query($returnQuery);

        $pageTitle = 'Document Details — ' . $document['tracking_number'];
        ob_start();
        require __DIR__ . '/../../../resources/views/admin/noted-documents/show.php';
        $content = ob_get_clean();
        require __DIR__ . '/../../../resources/views/layouts/app.php';
    }
}
