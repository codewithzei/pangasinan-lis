<?php

require_once __DIR__ . '/../../config/database.php';

class PublicPortalController
{
    private PDO $pdo;
    private ?array $portalMockData = null;

    public function __construct()
    {
        $db = new Database();
        $this->pdo = $db->connect();
    }

    private function mockPortalData(): array
    {
        if ($this->portalMockData === null) {
            $this->portalMockData = require __DIR__ . '/../../data/public_portal_mock_data.php';
        }

        return $this->portalMockData;
    }

    private function publicRecordsSql(): string
    {
        return "
            SELECT ar.id, 'archive' AS record_source,
                ar.approved_no COLLATE utf8mb4_unicode_ci AS approved_no, ar.date_approved,
                ar.subject_matter COLLATE utf8mb4_unicode_ci AS subject_matter,
                ar.description COLLATE utf8mb4_unicode_ci AS description,
                ar.tags COLLATE utf8mb4_unicode_ci AS tags, ar.document_type_id,
                COALESCE(dt.name, ar.custom_document_type_name) COLLATE utf8mb4_unicode_ci AS document_type_name,
                dt.badge_color AS document_type_color
            FROM archived_records ar
            LEFT JOIN document_types dt
                ON ar.document_type_id = dt.id
               AND dt.is_active = 1
               AND dt.is_deleted = 0
            WHERE ar.is_active = 1
              AND ar.is_deleted = 0
              AND ar.is_public = 1
              AND (ar.document_type_id IS NULL OR dt.id IS NOT NULL)
            UNION ALL
            SELECT d.id, 'workflow' AS record_source,
                COALESCE(NULLIF(da.approved_number, ''), d.tracking_number) COLLATE utf8mb4_unicode_ci AS approved_no,
                COALESCE(da.date_approved, DATE(df.filed_at)) AS date_approved,
                d.subject_matter COLLATE utf8mb4_unicode_ci AS subject_matter,
                df.description COLLATE utf8mb4_unicode_ci AS description,
                CAST(df.tags AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS tags,
                d.document_type_id, COALESCE(dt.name, 'Other Legislative Document') COLLATE utf8mb4_unicode_ci AS document_type_name,
                dt.badge_color AS document_type_color
            FROM documents d
            INNER JOIN document_filings df ON df.document_id = d.id
            LEFT JOIN document_approvals da ON da.document_id = d.id
            LEFT JOIN document_types dt
                ON d.document_type_id = dt.id
               AND dt.is_active = 1
               AND dt.is_deleted = 0
            WHERE d.current_phase = 'FILED'
              AND df.is_public = 1
              AND da.approved_number IS NOT NULL
              AND NULLIF(TRIM(da.approved_number), '') IS NOT NULL
              AND da.date_approved IS NOT NULL
              AND (
                  LOWER(COALESCE(dt.name, '')) LIKE '%ordinance%'
                  OR LOWER(COALESCE(dt.name, '')) LIKE '%resolution%'
              )
              AND (d.document_type_id IS NULL OR dt.id IS NOT NULL)
        ";
    }

    private function countPublicDocumentsByType(string $typeName): int
    {
        $publicRecordsSql = $this->publicRecordsSql();
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM ({$publicRecordsSql}) public_records
            WHERE public_records.document_type_name = ?
        ");
        $stmt->execute([$typeName]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Portal home/landing page
     */
    public function index(): void
    {
        $pageTitle = 'Legislative Portal';

        $publicRecordsSql = $this->publicRecordsSql();
        $publicCountStmt = $this->pdo->query("SELECT COUNT(*) FROM ({$publicRecordsSql}) public_records");
        $publicRecordCount = (int) $publicCountStmt->fetchColumn();

        $latestDocumentsStmt = $this->pdo->query("
            SELECT public_records.*
            FROM ({$publicRecordsSql}) public_records
            ORDER BY public_records.date_approved DESC, public_records.id DESC
            LIMIT 5
        ");
        $latestDocuments = $latestDocumentsStmt->fetchAll(PDO::FETCH_ASSOC);

        $statsStmt = $this->pdo->query("
            SELECT
                COUNT(*) AS documents_count,
                SUM(CASE
                    WHEN LOWER(public_records.document_type_name) COLLATE utf8mb4_general_ci LIKE '%provincial%ordinance%'
                    THEN 1 ELSE 0
                END) AS ordinances_count,
                SUM(CASE
                    WHEN LOWER(public_records.document_type_name) COLLATE utf8mb4_general_ci LIKE '%provincial%resolution%'
                    THEN 1 ELSE 0
                END) AS resolutions_count,
                SUM(CASE
                    WHEN public_records.date_approved >= MAKEDATE(YEAR(CURDATE()), 1)
                     AND public_records.date_approved < DATE_ADD(MAKEDATE(YEAR(CURDATE()), 1), INTERVAL 1 YEAR)
                    THEN 1 ELSE 0
                END) AS approved_this_year
            FROM ({$publicRecordsSql}) public_records
        ");
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
        $stats['documents_count'] = (int) ($stats['documents_count'] ?? 0);
        $stats['ordinances_count'] = (int) ($stats['ordinances_count'] ?? 0);
        $stats['resolutions_count'] = (int) ($stats['resolutions_count'] ?? 0);
        $stats['approved_this_year'] = (int) ($stats['approved_this_year'] ?? 0);
        $stats['sessions_count'] = 2;

        $demoData = $this->mockPortalData();
        $isMockData = $publicRecordCount === 0;
        $nextSession = $demoData['sessions'][0] ?? null;
        if ($isMockData) {
            $latestDocuments = $demoData['documents'];
            usort(
                $latestDocuments,
                static fn(array $a, array $b): int => strcmp($b['date_approved'], $a['date_approved'])
            );
            $latestDocuments = array_slice($latestDocuments, 0, 5);

            $stats['documents_count'] = 1248;
            $stats['ordinances_count'] = 486;
            $stats['resolutions_count'] = 762;
            $stats['approved_this_year'] = 94;
            $stats['sessions_count'] = 2;
        }
        
        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/index.php';
        $content = ob_get_clean();
        
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    /**
     * SP Members directory
     */
    public function members(): void
    {
        $pageTitle = 'SP Members';
        
        // Sanitize and validate input parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $search = mb_substr($search, 0, 100); // Limit search length
        
        $districtFilter = isset($_GET['district']) ? trim((string) $_GET['district']) : '';
        if (strtolower($districtFilter) === 'ex-officio') {
            $districtId = 'ex-officio';
        } elseif (strtolower($districtFilter) === 'sectoral') {
            $districtId = 'sectoral';
        } else {
            $districtId = $districtFilter !== '' ? filter_var($districtFilter, FILTER_VALIDATE_INT) : '';
            $districtId = ($districtId !== false && $districtId > 0) ? $districtId : '';
        }
        
        $position = isset($_GET['position']) ? trim($_GET['position']) : '';
        $position = mb_substr($position, 0, 150); // Match position field length
        
        $districtsStmt = $this->pdo->query("
            SELECT id, name, district_number
            FROM districts
            WHERE is_active = 1 AND is_deleted = 0
            ORDER BY sort_order ASC, district_number ASC, name ASC
        ");
        $districts = $districtsStmt->fetchAll(PDO::FETCH_ASSOC);

        $whereClauses = [
            'sp.is_active = 1',
            'sp.is_deleted = 0',
            'sp.profile_slug IS NOT NULL',
            "LOWER(sp.position) NOT LIKE '%vice governor%'",
            "EXISTS (
                SELECT 1
                FROM term_legislators active_tl
                INNER JOIN terms active_t
                    ON active_t.id = active_tl.term_id
                WHERE active_tl.sp_member_id = sp.sp_member_id
                  AND active_t.is_active = 1
                  AND active_t.is_deleted = 0
            )",
        ];
        $params = [];
        if ($districtId === 'ex-officio') {
            $whereClauses[] = 'sp.membership_type = ?';
            $params[] = 'ex_officio';
        } elseif ($districtId === 'sectoral') {
            $whereClauses[] = 'sp.membership_type = ?';
            $params[] = 'sectoral';
        } elseif (is_numeric($districtId)) {
            $whereClauses[] = 'sp.district_id = ?';
            $params[] = (int) $districtId;
        }
        if ($search !== '') {
            $whereClauses[] = "CONCAT_WS(' ', sp.first_name, sp.middle_name, sp.last_name, sp.suffix, sp.position, d.name, sp.representation) LIKE ?";
            $params[] = '%' . $search . '%';
        }
        if ($position !== '') {
            $whereClauses[] = 'sp.position LIKE ?';
            $params[] = '%' . $position . '%';
        }

        $memberStmt = $this->pdo->prepare("
            SELECT sp.sp_member_id, sp.first_name, sp.middle_name, sp.last_name, sp.suffix,
                   sp.photo_path AS image_path, sp.profile_slug, sp.position, sp.membership_type, sp.representation,
                   sp.biography,
                   sp.district_id, d.name AS district_name
            FROM sp_members sp
            LEFT JOIN districts d ON d.id = sp.district_id
            WHERE " . implode(' AND ', $whereClauses) . "
            ORDER BY d.district_number ASC, sp.sort_order ASC, sp.last_name ASC, sp.first_name ASC
        ");
        $memberStmt->execute($params);
        $members = $memberStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($members as &$member) {
            $biography = json_decode((string) ($member['biography'] ?? '[]'), true);
            $member['biography'] = is_array($biography) ? $biography : [];
        }
        unset($member);
        $boardMembers = array_values(array_filter(
            $members,
            static fn(array $member): bool => $member['membership_type'] === 'board'
        ));
        $exOfficioMembers = array_values(array_filter(
            $members,
            static fn(array $member): bool => $member['membership_type'] === 'ex_officio'
        ));
        $sectoralRepresentatives = array_values(array_filter(
            $members,
            static fn(array $member): bool => $member['membership_type'] === 'sectoral'
        ));
        $secretariatMembers = array_values(array_filter(
            $members,
            static fn(array $member): bool => $member['membership_type'] === 'secretariat'
        ));
        $otherMembers = array_values(array_filter(
            $members,
            static fn(array $member): bool => $member['membership_type'] === 'na'
        ));

        $viceGovernorStmt = $this->pdo->query("
            SELECT
                sp.sp_member_id,
                sp.first_name,
                sp.middle_name,
                sp.last_name,
                sp.suffix,
                sp.photo_path,
                sp.position,
                sp.profile_slug,
                sp.biography,
                sp.sort_order,
                d.name AS district_name,
                d.id AS district_id
            FROM sp_members sp
            LEFT JOIN districts d ON sp.district_id = d.id
            WHERE sp.is_active = 1
              AND sp.is_deleted = 0
              AND LOWER(sp.position) LIKE '%vice governor%'
              AND EXISTS (
                  SELECT 1
                  FROM term_legislators active_tl
                  INNER JOIN terms active_t
                      ON active_t.id = active_tl.term_id
                  WHERE active_tl.sp_member_id = sp.sp_member_id
                    AND active_t.is_active = 1
                    AND active_t.is_deleted = 0
              )
            ORDER BY sp.sort_order ASC, sp.last_name ASC
            LIMIT 1
        ");
        $viceGovernor = $viceGovernorStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($viceGovernor !== null) {
            $biography = json_decode((string) ($viceGovernor['biography'] ?? '[]'), true);
            $viceGovernor['biography'] = is_array($biography) ? $biography : [];
        }
        
        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/members.php';
        $content = ob_get_clean();
        
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    /**
     * Legislative documents/records listing
     */
    public function documents(): void
    {
        $pageTitle = 'Legislative Documents';
        
        // Sanitize and validate input parameters
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $search = mb_substr($search, 0, 200); // Limit search length

        $category = isset($_GET['category']) ? strtolower(trim((string) $_GET['category'])) : '';
        $category = in_array($category, ['ordinance', 'resolution'], true) ? $category : '';
        if ($category === 'ordinance') {
            $pageTitle = 'Provincial Ordinances';
        } elseif ($category === 'resolution') {
            $pageTitle = 'Provincial Resolutions';
        }

        $typeName = isset($_GET['type_name']) ? trim((string) $_GET['type_name']) : '';
        $number = isset($_GET['number']) ? trim((string) $_GET['number']) : '';
        $subject = isset($_GET['subject']) ? trim((string) $_GET['subject']) : '';
        $number = mb_substr($number, 0, 100);
        $subject = mb_substr($subject, 0, 150);
        
        $typeId = isset($_GET['type']) ? filter_var($_GET['type'], FILTER_VALIDATE_INT) : '';
        $typeId = ($typeId !== false && $typeId > 0) ? $typeId : '';
        
        $year = isset($_GET['year']) ? filter_var($_GET['year'], FILTER_VALIDATE_INT) : '';
        // Validate year range (must be between 1900 and current year + 1)
        $currentYear = (int)date('Y');
        $year = ($year !== false && $year >= 1900 && $year <= $currentYear + 1) ? $year : '';

        $committee = isset($_GET['committee']) ? trim((string) $_GET['committee']) : '';
        $committee = mb_substr($committee, 0, 200);

        $author = isset($_GET['author']) ? filter_var($_GET['author'], FILTER_VALIDATE_INT) : '';
        $author = ($author !== false && $author > 0) ? (int) $author : '';

        $term = isset($_GET['term']) ? filter_var($_GET['term'], FILTER_VALIDATE_INT) : '';
        $term = ($term !== false && $term > 0) ? (int) $term : '';
        
        // Validate and sanitize pagination
        $page = isset($_GET['page']) ? filter_var($_GET['page'], FILTER_VALIDATE_INT) : 1;
        $page = ($page !== false && $page > 0) ? $page : 1;
        $page = min($page, 10000); // Prevent extremely large page numbers
        $requestedPage = $page;
        
        $perPage = 8;
        $offset = ($page - 1) * $perPage;

        $publicRecordsSql = $this->publicRecordsSql();
        $publicCountStmt = $this->pdo->query("SELECT COUNT(*) FROM ({$publicRecordsSql}) public_records");
        $publicRecordCount = (int) $publicCountStmt->fetchColumn();
        $hasPublicRecords = $publicRecordCount > 0;

        $sql = "SELECT public_records.* FROM ({$publicRecordsSql}) public_records WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND (public_records.approved_no LIKE ? OR public_records.subject_matter LIKE ?
                OR public_records.description LIKE ? OR public_records.tags LIKE ?)";
            $searchParam = "%{$search}%";
            array_push($params, $searchParam, $searchParam, $searchParam, $searchParam);
        }

        if ($category !== '') {
            $categoryPattern = $category === 'ordinance' ? '%ordinance%' : '%resolution%';
            $sql .= " AND LOWER(public_records.document_type_name) COLLATE utf8mb4_general_ci LIKE ?";
            $params[] = $categoryPattern;
        }

        if ($typeName !== '') {
            if (strcasecmp($typeName, 'Ordinances') === 0) {
                $sql .= " AND LOWER(public_records.document_type_name) COLLATE utf8mb4_general_ci LIKE '%ordinance%'";
            } elseif (strcasecmp($typeName, 'Resolutions') === 0) {
                $sql .= " AND LOWER(public_records.document_type_name) COLLATE utf8mb4_general_ci LIKE '%resolution%'";
            } else {
                $sql .= " AND LOWER(public_records.document_type_name) COLLATE utf8mb4_general_ci = LOWER(?)";
                $params[] = $typeName;
            }
        }

        if ($number !== '') {
            $sql .= " AND public_records.approved_no LIKE ?";
            $params[] = '%' . $number . '%';
        }

        if ($subject !== '') {
            $sql .= " AND (public_records.tags LIKE ? OR public_records.description LIKE ? OR public_records.subject_matter LIKE ?)";
            $subjectParam = '%' . $subject . '%';
            array_push($params, $subjectParam, $subjectParam, $subjectParam);
        }

        if ($typeId !== '' && is_numeric($typeId)) {
            $sql .= " AND public_records.document_type_id = ?";
            $params[] = (int) $typeId;
        }

        if ($year !== '' && is_numeric($year)) {
            $sql .= " AND YEAR(public_records.date_approved) = ?";
            $params[] = (int) $year;
        }

        if ($committee !== '') {
            $sql .= " AND (
                (
                    public_records.record_source = 'workflow'
                    AND EXISTS (
                        SELECT 1
                        FROM document_committees dc
                        INNER JOIN committees c ON c.id = dc.committee_id
                        WHERE dc.document_id = public_records.id
                          AND CAST(TRIM(c.name) AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci
                              = CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci
                    )
                )
                OR (
                    public_records.record_source = 'archive'
                    AND EXISTS (
                        SELECT 1
                        FROM archived_records_committees arc
                        LEFT JOIN committees c ON c.id = arc.committee_id
                        WHERE arc.archived_record_id = public_records.id
                          AND CASE
                              WHEN CHAR_LENGTH(TRIM(arc.custom_committee_name)) > 0
                                  THEN CAST(TRIM(arc.custom_committee_name) AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci
                              ELSE CAST(TRIM(c.name) AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci
                          END = CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci
                    )
                )
            )";
            $params[] = $committee;
            $params[] = $committee;
        }

        if ($author !== '') {
            $sql .= " AND (
                (
                    public_records.record_source = 'workflow'
                    AND EXISTS (
                        SELECT 1
                        FROM document_authors da
                        WHERE da.document_id = public_records.id
                          AND da.sp_member_id = ?
                          AND da.author_role = 'AUTHOR'
                    )
                )
                OR (
                    public_records.record_source = 'archive'
                    AND EXISTS (
                        SELECT 1
                        FROM archived_records_authors ara
                        WHERE ara.archived_record_id = public_records.id
                          AND ara.sp_member_id = ?
                          AND ara.author_role = 'AUTHOR'
                    )
                )
            )";
            $params[] = $author;
            $params[] = $author;
        }

        if ($term !== '') {
            $sql .= " AND (
                (
                    public_records.record_source = 'workflow'
                    AND EXISTS (
                        SELECT 1
                        FROM documents document_term
                        LEFT JOIN plenary_document_details pdd
                            ON pdd.document_id = document_term.id
                        INNER JOIN terms selected_term
                            ON selected_term.id = ?
                           AND selected_term.is_deleted = 0
                           AND (
                                document_term.legislative_term_id = selected_term.id
                                OR (
                                    document_term.legislative_term_id IS NULL
                                    AND pdd.legislative_term_id = selected_term.id
                                )
                                OR (
                                    document_term.legislative_term_id IS NULL
                                    AND pdd.legislative_term_id IS NULL
                                    AND pdd.legislative_term_name = selected_term.name
                                )
                           )
                        WHERE document_term.id = public_records.id
                    )
                )
                OR (
                    public_records.record_source = 'archive'
                    AND EXISTS (
                        SELECT 1
                        FROM archived_records ar
                        INNER JOIN terms selected_term
                            ON selected_term.id = ?
                           AND selected_term.is_deleted = 0
                        WHERE ar.id = public_records.id
                          AND public_records.date_approved
                              BETWEEN selected_term.start_date AND selected_term.end_date
                    )
                )
            )";
            $params[] = $term;
            $params[] = $term;
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM ({$sql}) filtered_records");
        $countStmt->execute($params);
        $totalRecords = (int) $countStmt->fetchColumn();
        $totalPages = (int) ceil($totalRecords / $perPage);
        $page = $totalPages > 0 ? min($requestedPage, $totalPages) : 1;
        $offset = ($page - 1) * $perPage;

        $sql .= " ORDER BY public_records.date_approved DESC, public_records.id DESC LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $typesStmt = $this->pdo->query("SELECT DISTINCT document_type_name FROM ({$publicRecordsSql}) public_records ORDER BY document_type_name ASC");
        $documentTypes = $typesStmt->fetchAll(PDO::FETCH_COLUMN);
        $yearsStmt = $this->pdo->query("SELECT DISTINCT YEAR(date_approved) AS year FROM ({$publicRecordsSql}) public_records ORDER BY year DESC");
        $years = $yearsStmt->fetchAll(PDO::FETCH_COLUMN);
        $committeesStmt = $this->pdo->query("
            SELECT committee_name
            FROM (
                SELECT DISTINCT
                    CAST(TRIM(c.name) AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci AS committee_name
                FROM document_committees dc
                INNER JOIN committees c ON c.id = dc.committee_id
                WHERE CHAR_LENGTH(TRIM(c.name)) > 0
                UNION
                SELECT DISTINCT
                    CASE
                        WHEN CHAR_LENGTH(TRIM(arc.custom_committee_name)) > 0
                            THEN CAST(TRIM(arc.custom_committee_name) AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci
                        ELSE CAST(TRIM(c.name) AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci
                    END AS committee_name
                FROM archived_records_committees arc
                LEFT JOIN committees c ON c.id = arc.committee_id
                WHERE CHAR_LENGTH(TRIM(COALESCE(arc.custom_committee_name, c.name, ''))) > 0
            ) committee_referrals
            ORDER BY committee_name ASC
        ");
        $committees = $committeesStmt->fetchAll(PDO::FETCH_COLUMN);
        $authorsStmt = $this->pdo->query("
            SELECT sp_member_id, first_name, middle_name, last_name, suffix
            FROM sp_members
            WHERE is_deleted = 0
            ORDER BY last_name ASC, first_name ASC, middle_name ASC, suffix ASC, sp_member_id ASC
        ");
        $authors = $authorsStmt->fetchAll(PDO::FETCH_ASSOC);
        $authorNamesById = [];
        foreach ($authors as &$authorOption) {
            $nameParts = array_filter([
                trim((string) $authorOption['first_name']),
                trim((string) ($authorOption['middle_name'] ?? '')),
                trim((string) $authorOption['last_name']),
                trim((string) ($authorOption['suffix'] ?? '')),
            ], static fn(string $part): bool => $part !== '');
            $authorOption['full_name'] = implode(' ', $nameParts);
            $authorNamesById[(int) $authorOption['sp_member_id']] = $authorOption['full_name'];
        }
        unset($authorOption);
        $termsStmt = $this->pdo->query("
            SELECT id, name, start_date, end_date
            FROM terms
            WHERE is_deleted = 0
            ORDER BY start_date DESC, id DESC
        ");
        $terms = $termsStmt->fetchAll(PDO::FETCH_ASSOC);
        $termsById = [];
        foreach ($terms as $termOption) {
            $termsById[(int) $termOption['id']] = $termOption;
        }

        if (!$hasPublicRecords) {
            $mockDocuments = $this->mockPortalData()['documents'];
            $filteredDocuments = array_values(array_filter(
                $mockDocuments,
                static function (array $document) use ($search, $category, $typeName, $year, $number, $subject, $committee, $author, $authorNamesById, $term, $termsById): bool {
                    $haystack = implode(' ', [
                        $document['approved_no'],
                        $document['subject_matter'],
                        $document['description'],
                        $document['subject'],
                        $document['author'],
                    ]);
                    if ($search !== '' && stripos($haystack, $search) === false) {
                        return false;
                    }
                    if ($category === 'ordinance' && stripos($document['document_type_name'], 'ordinance') === false) {
                        return false;
                    }
                    if ($category === 'resolution' && stripos($document['document_type_name'], 'resolution') === false
                        && $document['document_type_name'] !== 'City/Municipal Budget') {
                        return false;
                    }
                    if ($typeName !== '' && strcasecmp($document['document_type_name'], $typeName) !== 0) {
                        if (strcasecmp($typeName, 'Ordinances') === 0
                            && stripos($document['document_type_name'], 'ordinance') === false) {
                            return false;
                        }
                        if (strcasecmp($typeName, 'Resolutions') === 0
                            && stripos($document['document_type_name'], 'resolution') === false) {
                            return false;
                        }
                        if (strcasecmp($typeName, 'Ordinances') !== 0
                            && strcasecmp($typeName, 'Resolutions') !== 0) {
                            return false;
                        }
                    }
                    if ($year !== '' && (int) date('Y', strtotime($document['date_approved'])) !== (int) $year) {
                        return false;
                    }
                    if ($number !== '' && stripos($document['approved_no'], $number) === false) {
                        return false;
                    }
                    if ($subject !== '' && stripos($document['subject'], $subject) === false) {
                        return false;
                    }
                    if ($committee !== '' && strcasecmp(trim((string) ($document['committee'] ?? '')), $committee) !== 0) {
                        return false;
                    }
                    if ($author !== '' && strcasecmp(trim((string) ($document['author'] ?? '')), $authorNamesById[$author] ?? '') !== 0) {
                        return false;
                    }
                    if ($term !== '') {
                        $termOption = $termsById[$term] ?? null;
                        $documentDate = substr((string) $document['date_approved'], 0, 10);
                        if ($termOption === null
                            || $documentDate < $termOption['start_date']
                            || $documentDate > $termOption['end_date']) {
                            return false;
                        }
                    }
                    return true;
                }
            ));

            usort(
                $filteredDocuments,
                static fn(array $a, array $b): int => strcmp($b['date_approved'], $a['date_approved'])
            );
            $totalRecords = count($filteredDocuments);
            $totalPages = (int) ceil($totalRecords / $perPage);
            $page = $totalPages > 0 ? min($requestedPage, $totalPages) : 1;
            $offset = ($page - 1) * $perPage;
            $documents = array_slice($filteredDocuments, $offset, $perPage);
            foreach ($documents as &$document) {
                $document['document_type_color'] = 'blue';
                $document['tags'] = $document['subject'];
            }
            unset($document);

            $documentTypes = array_values(array_unique(array_column($mockDocuments, 'document_type_name')));
            $years = array_values(array_unique(array_map(
                static fn(array $document): string => date('Y', strtotime($document['date_approved'])),
                $mockDocuments
            )));
            rsort($years);
            $categoryCounts = [
                'all' => count($mockDocuments),
                'provincial-ordinance' => count(array_filter($mockDocuments, static fn(array $document): bool => $document['document_type_name'] === 'Provincial Ordinance')),
                'appropriation' => count(array_filter($mockDocuments, static fn(array $document): bool => $document['document_type_name'] === 'Appropriation Ordinance')),
                'provincial-resolution' => count(array_filter($mockDocuments, static fn(array $document): bool => $document['document_type_name'] === 'Provincial Resolution')),
                'municipal-budget' => count(array_filter($mockDocuments, static fn(array $document): bool => $document['document_type_name'] === 'City/Municipal Budget')),
                'other' => count(array_filter($mockDocuments, static fn(array $document): bool => $document['document_type_name'] === 'Other Legislative Document')),
            ];
        } else {
            $categoryCounts = ['all' => $publicRecordCount];
            $categoryCounts['provincial-ordinance'] = $this->countPublicDocumentsByType('Provincial Ordinance');
            $categoryCounts['appropriation'] = $this->countPublicDocumentsByType('Appropriation Ordinance');
            $categoryCounts['provincial-resolution'] = $this->countPublicDocumentsByType('Provincial Resolution');
            $categoryCounts['municipal-budget'] = $this->countPublicDocumentsByType('City/Municipal Budget');
            $categoryCounts['other'] = $this->countPublicDocumentsByType('Other Legislative Document');
            $documentTypes = array_column($documentTypes, 'name');
        }

        $isMockData = !$hasPublicRecords;
        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/documents_prototype.php';
        $content = ob_get_clean();
        
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    public function search(): void
    {
        $pageTitle = 'Search PLIS';
        $query = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 150));
        $selectedType = (string) ($_GET['type'] ?? 'All');
        $searchTypes = ['All', 'Ordinances', 'Resolutions', 'SP Members', 'Committees', 'Sessions', 'Public Pages'];
        if (!in_array($selectedType, $searchTypes, true)) {
            $selectedType = 'All';
        }
        $publicCount = (int) $this->pdo->query("
            SELECT COUNT(*)
            FROM archived_records ar
            LEFT JOIN document_types dt
                ON ar.document_type_id = dt.id
               AND dt.is_active = 1
               AND dt.is_deleted = 0
            WHERE ar.is_active = 1
              AND ar.is_deleted = 0
              AND ar.is_public = 1
              AND (ar.document_type_id IS NULL OR dt.id IS NOT NULL)
        ")->fetchColumn();
        $isMockData = $publicCount === 0;

        $publicPages = [
            [
                'title' => 'Home',
                'url' => BASE_URL . '/public/portal',
                'description' => 'Public portal for Pangasinan legislative records, SP members, recent updates, and session information.',
                'search_text' => 'home portal Pangasinan public information latest updates ordinances resolutions provincial board sessions',
            ],
            [
                'title' => 'About PLIS',
                'url' => BASE_URL . '/public/portal/about',
                'description' => 'Learn about the Sangguniang Panlalawigan, its legislative authority, budget approval, and oversight functions.',
                'search_text' => 'about PLIS Sangguniang Panlalawigan provincial legislature legislative authority ordinances resolutions budget approval oversight functions',
            ],
            [
                'title' => 'Contact Us',
                'url' => BASE_URL . '/public/portal/contact',
                'description' => 'Find the Provincial Capitol address in Lingayen, office hours, telephone number, email, and contact form.',
                'search_text' => 'contact address Provincial Capitol Lingayen Pangasinan office hours telephone phone email feedback inquiry',
            ],
            [
                'title' => 'Privacy Policy',
                'url' => BASE_URL . '/public/portal/privacy',
                'description' => 'Information about personal data, public records, confidential records, and data protection.',
                'search_text' => 'privacy policy personal data confidential records public information data protection privacy',
            ],
            [
                'title' => 'Terms of Use',
                'url' => BASE_URL . '/public/portal/terms',
                'description' => 'Conditions for accessing and using the Pangasinan Legislative Information System.',
                'search_text' => 'terms of use conditions access using system portal public records',
            ],
            [
                'title' => 'Accessibility Statement',
                'url' => BASE_URL . '/public/portal/accessibility',
                'description' => 'Accessibility information, inclusive digital services, and keyboard navigation.',
                'search_text' => 'accessibility WCAG keyboard navigation inclusive digital services persons with disabilities',
            ],
            [
                'title' => 'Disclaimer',
                'url' => BASE_URL . '/public/portal/disclaimer',
                'description' => 'Important information about sample data, public records, and use of this portal.',
                'search_text' => 'disclaimer sample demo data prototype official public records portal limitations',
            ],
        ];

        $searchResults = [
            'documents' => [],
            'members' => [],
            'committees' => [],
            'sessions' => [],
            'pages' => [],
        ];
        if ($query !== '') {
            $likeQuery = '%' . $query . '%';
            if ($publicCount > 0) {
                $documentStmt = $this->pdo->prepare("
                    SELECT ar.id, ar.approved_no, ar.subject_matter,
                           COALESCE(dt.name, ar.custom_document_type_name) AS document_type_name,
                           ar.date_approved
                    FROM archived_records ar
                    LEFT JOIN document_types dt
                        ON ar.document_type_id = dt.id
                       AND dt.is_active = 1
                       AND dt.is_deleted = 0
                    WHERE ar.is_active = 1
                      AND ar.is_deleted = 0
                      AND ar.is_public = 1
                      AND (ar.document_type_id IS NULL OR dt.id IS NOT NULL)
                      AND (
                          LOWER(COALESCE(dt.name, ar.custom_document_type_name, '')) LIKE '%ordinance%' 
                          OR LOWER(COALESCE(dt.name, ar.custom_document_type_name, '')) LIKE '%resolution%'
                      )
                      AND (
                          ar.approved_no LIKE ?
                          OR ar.subject_matter LIKE ?
                          OR ar.description LIKE ?
                          OR ar.tags LIKE ?
                          OR COALESCE(dt.name, ar.custom_document_type_name) LIKE ?
                      )
                    ORDER BY ar.date_approved DESC, ar.id DESC
                    LIMIT 8
                ");
                $documentStmt->execute([$likeQuery, $likeQuery, $likeQuery, $likeQuery, $likeQuery]);
                $searchResults['documents'] = $documentStmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $searchResults['documents'] = array_values(array_filter(
                    $this->mockPortalData()['documents'],
                    static fn(array $document): bool => stripos(implode(' ', [
                        $document['document_type_name'] ?? '',
                        $document['approved_no'],
                        $document['subject_matter'],
                        $document['description'],
                        $document['subject'],
                    ]), $query) !== false
                ));
            }

            $memberStmt = $this->pdo->prepare("
                SELECT sp.sp_member_id, sp.first_name, sp.middle_name, sp.last_name, sp.suffix,
                       sp.position, d.name AS district_name
                FROM sp_members sp
                LEFT JOIN districts d ON d.id = sp.district_id
                WHERE sp.is_active = 1
                  AND sp.is_deleted = 0
                  AND EXISTS (
                      SELECT 1
                      FROM term_legislators tl
                      INNER JOIN terms t ON t.id = tl.term_id
                      WHERE tl.sp_member_id = sp.sp_member_id
                        AND t.is_active = 1
                        AND t.is_deleted = 0
                  )
                  AND CONCAT_WS(' ', sp.first_name, sp.middle_name, sp.last_name, sp.suffix, sp.position, d.name) LIKE ?
                ORDER BY sp.sort_order ASC, sp.last_name ASC
                LIMIT 8
            ");
            $memberStmt->execute([$likeQuery]);
            $searchResults['members'] = $memberStmt->fetchAll(PDO::FETCH_ASSOC);

            $committeeStmt = $this->pdo->prepare("
                SELECT id, name, description
                FROM committees
                WHERE is_active = 1
                  AND is_deleted = 0
                  AND (name LIKE ? OR description LIKE ?)
                ORDER BY sort_order ASC, name ASC
            ");
            $committeeStmt->execute([$likeQuery, $likeQuery]);
            $searchResults['committees'] = $committeeStmt->fetchAll(PDO::FETCH_ASSOC);

            $searchResults['sessions'] = array_values(array_filter(
                $this->mockPortalData()['sessions'],
                static fn(array $session): bool => stripos(implode(' ', [
                    $session['title'],
                    $session['kind'],
                    $session['venue'],
                    implode(' ', $session['agenda']),
                ]), $query) !== false
            ));

            $searchResults['pages'] = array_values(array_filter(
                $publicPages,
                static fn(array $publicPage): bool => stripos(
                    $publicPage['title'] . ' ' . $publicPage['description'] . ' ' . $publicPage['search_text'],
                    $query
                ) !== false
            ));
        }

        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/search.php';
        $content = ob_get_clean();
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    public function sessions(): void
    {
        $pageTitle = 'Sessions';
        $mockSessions = $this->mockPortalData()['sessions'];
        $filter = (string) ($_GET['filter'] ?? 'All');
        if (!in_array($filter, ['All', 'Regular', 'Special'], true)) {
            $filter = 'All';
        }
        $view = (string) ($_GET['view'] ?? 'list');
        if (!in_array($view, ['list', 'calendar'], true)) {
            $view = 'list';
        }
        $month = (string) ($_GET['month'] ?? '2024-12');
        if (!preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', $month)) {
            $month = '2024-12';
        }
        $monthDate = DateTimeImmutable::createFromFormat('!Y-m', $month);
        if (!$monthDate || $monthDate->format('Y-m') !== $month) {
            $month = '2024-12';
            $monthDate = DateTimeImmutable::createFromFormat('!Y-m', $month);
        }

        $sessions = array_values(array_filter(
            $mockSessions,
            static fn(array $session): bool => $filter === 'All' || $session['kind'] === $filter
        ));
        usort($sessions, static fn(array $a, array $b): int => strcmp($b['date'], $a['date']));
        $sessionsByDate = [];
        foreach ($mockSessions as $session) {
            $sessionsByDate[$session['date']][] = $session;
        }
        $previousMonth = $monthDate->modify('-1 month')->format('Y-m');
        $nextMonth = $monthDate->modify('+1 month')->format('Y-m');
        $daysInMonth = (int) $monthDate->format('t');
        $firstWeekday = (int) $monthDate->format('N');

        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/sessions.php';
        $content = ob_get_clean();
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    public function memberProfile(): void
    {
        $officialSlug = trim((string) ($_GET['official'] ?? ''));
        if ($officialSlug !== '') {
            $officialStmt = $this->pdo->prepare("
                SELECT sp.sp_member_id, sp.first_name, sp.middle_name, sp.last_name, sp.suffix,
                       sp.photo_path AS image_path, sp.profile_slug, sp.membership_type, sp.representation, sp.position,
                       sp.biography, sp.education, sp.experience, sp.committees,
                       d.name AS district_name
                FROM sp_members sp
                LEFT JOIN districts d ON d.id = sp.district_id
                WHERE sp.profile_slug = ?
                  AND sp.is_active = 1
                  AND sp.is_deleted = 0
                  AND EXISTS (
                      SELECT 1
                      FROM term_legislators active_tl
                      INNER JOIN terms active_t
                          ON active_t.id = active_tl.term_id
                      WHERE active_tl.sp_member_id = sp.sp_member_id
                        AND active_t.is_active = 1
                        AND active_t.is_deleted = 0
                  )
                LIMIT 1
            ");
            $officialStmt->execute([$officialSlug]);
            $officialMember = $officialStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            if ($officialMember === null) {
                http_response_code(404);
                die('Member not found.');
            }

            $officialMember['display_name'] = trim(implode(' ', array_filter([
                $officialMember['first_name'],
                $officialMember['middle_name'],
                $officialMember['last_name'],
                $officialMember['suffix'],
            ])));
            foreach (['biography', 'education', 'experience', 'committees'] as $field) {
                $decoded = json_decode((string) ($officialMember[$field] ?? '[]'), true);
                $officialMember[$field] = is_array($decoded) ? $decoded : [];
            }

            $profileTitle = ($officialMember['membership_type'] ?? '') === 'secretariat'
                ? $officialMember['position']
                : 'Board Member';
            $pageTitle = $profileTitle . ': ' . $officialMember['display_name'];
            ob_start();
            require __DIR__ . '/../../../resources/views/public/portal/board_member_profile.php';
            $content = ob_get_clean();
            require __DIR__ . '/../../../resources/views/layouts/public.php';
            return;
        }

        $memberId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($memberId === false || $memberId === null || $memberId <= 0) {
            http_response_code(404);
            die('Member not found.');
        }

        $memberStmt = $this->pdo->prepare("
            SELECT sp.sp_member_id, sp.first_name, sp.middle_name, sp.last_name, sp.suffix,
                   sp.photo_path, sp.position, d.id AS district_id, d.name AS district_name
            FROM sp_members sp
            LEFT JOIN districts d ON d.id = sp.district_id
            WHERE sp.sp_member_id = ?
              AND sp.is_active = 1
              AND sp.is_deleted = 0
              AND EXISTS (
                  SELECT 1
                  FROM term_legislators tl
                  INNER JOIN terms t ON t.id = tl.term_id
                  WHERE tl.sp_member_id = sp.sp_member_id
                    AND t.is_active = 1
                    AND t.is_deleted = 0
              )
        ");
        $memberStmt->execute([$memberId]);
        $member = $memberStmt->fetch(PDO::FETCH_ASSOC);
        if (!$member) {
            http_response_code(404);
            die('Member not found.');
        }

        $recordsStmt = $this->pdo->prepare("
            SELECT ar.id, ar.approved_no, ar.subject_matter, ar.date_approved,
                   COALESCE(dt.name, ar.custom_document_type_name) AS document_type_name
            FROM archived_records_authors ara
            INNER JOIN archived_records ar ON ar.id = ara.archived_record_id
            LEFT JOIN document_types dt
                ON ar.document_type_id = dt.id
               AND dt.is_active = 1
               AND dt.is_deleted = 0
            WHERE ara.sp_member_id = ?
              AND ar.is_active = 1
              AND ar.is_deleted = 0
              AND ar.is_public = 1
              AND (ar.document_type_id IS NULL OR dt.id IS NOT NULL)
            ORDER BY ar.date_approved DESC, ar.id DESC
            LIMIT 30
        ");
        $recordsStmt->execute([$memberId]);
        $authoredRecords = $recordsStmt->fetchAll(PDO::FETCH_ASSOC);
        $selectedTab = (string) ($_GET['tab'] ?? 'profile');
        if (!in_array($selectedTab, ['profile', 'committees', 'measures'], true)) {
            $selectedTab = 'profile';
        }
        $memberFullName = trim(implode(' ', array_filter([
            $member['first_name'],
            !empty($member['middle_name']) ? mb_substr($member['middle_name'], 0, 1) . '.' : '',
            $member['last_name'],
            $member['suffix'] ?? '',
        ])));
        $pageTitle = 'SP Member: ' . $memberFullName;

        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/member_profile.php';
        $content = ob_get_clean();
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    public function sampleDownload(): void
    {
        $documentId = (string) ($_GET['document'] ?? '');
        $document = null;
        foreach ($this->mockPortalData()['documents'] as $candidate) {
            if (hash_equals((string) $candidate['mock_id'], $documentId)) {
                $document = $candidate;
                break;
            }
        }
        if (!$document || empty($document['attachment'])) {
            http_response_code(404);
            die('Sample document not found.');
        }

        $lines = [
            'DEMONSTRATION DATA - NOT AN OFFICIAL GOVERNMENT RECORD',
            '',
            $document['document_type_name'] . ' ' . $document['approved_no'],
            $document['subject_matter'],
            '',
            'Date approved: ' . date('F j, Y', strtotime($document['date_approved'])),
            'Subject: ' . ($document['subject'] ?: 'Not specified'),
            'Author: ' . $document['author'],
            'Committee: ' . ($document['committee'] ?: 'Not specified'),
            '',
            'This file is generated sample content for the portal prototype.',
            'It is not an enacted ordinance, approved resolution, or official publication.',
            '',
            'Summary:',
            $document['description'],
        ];
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '-', basename($document['attachment']));
        $this->sendSamplePdf($filename, $lines);
    }

    public function downloadSessionMaterial(): void
    {
        $sessionId = (string) ($_GET['session'] ?? '');
        $materialType = (string) ($_GET['type'] ?? '');
        if (!in_array($materialType, ['agenda', 'minutes', 'journal'], true)) {
            http_response_code(404);
            die('Session material not found.');
        }

        $session = null;
        foreach ($this->mockPortalData()['sessions'] as $candidate) {
            if (hash_equals((string) $candidate['id'], $sessionId)) {
                $session = $candidate;
                break;
            }
        }
        $available = match ($materialType) {
            'agenda' => $session !== null && !empty($session['agenda']),
            'minutes' => $session !== null && !empty($session['minutes']),
            'journal' => $session !== null && !empty($session['journal']),
            default => false,
        };
        if (!$available) {
            http_response_code(404);
            die('Session material is not available.');
        }

        $lines = [
            'DEMONSTRATION DATA - NOT AN OFFICIAL SESSION RECORD',
            '',
            $session['title'],
            ucfirst($materialType) . ' - ' . date('F j, Y', strtotime($session['date'])),
            'Venue: ' . $session['venue'],
            '',
        ];
        if ($materialType === 'agenda') {
            foreach ($session['agenda'] as $index => $item) {
                $lines[] = $index + 1 . '. ' . $item;
            }
        } else {
            $lines[] = 'Sample placeholder only; no official ' . $materialType . ' has been published here.';
        }
        $lines[] = '';
        $lines[] = 'This generated sample is for interface demonstration only.';

        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '-', $session['id'] . '-' . $materialType . '-sample.pdf');
        $this->sendSamplePdf($filename, $lines);
    }

    private function sendSamplePdf(string $filename, array $lines): void
    {
        $textLines = [];
        foreach ($lines as $line) {
            $asciiLine = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $line);
            foreach (explode("\n", wordwrap($asciiLine === false ? '' : $asciiLine, 82, "\n", true)) as $wrappedLine) {
                $textLines[] = $wrappedLine;
            }
        }

        $commands = "BT\n/F1 10 Tf\n50 760 Td\n14 TL\n";
        foreach (array_slice($textLines, 0, 48) as $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $commands .= '(' . $escaped . ") Tj\nT*\n";
        }
        $commands .= "ET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length ' . strlen($commands) . " >>\nstream\n" . $commands . "\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $index + 1 . " 0 obj\n" . $object . "\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . count($objects) + 1 . "\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size " . count($objects) + 1 . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

        header('Content-Type: application/pdf');
        $inlinePreview = ($_GET['mode'] ?? '') === 'inline';
        header('Content-Disposition: ' . ($inlinePreview ? 'inline' : 'attachment') . '; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
        exit;
    }

    /**
     * Document detail view
     */
    public function documentDetail(): void
    {
        $sampleId = (string) ($_GET['sample'] ?? '');
        if ($sampleId !== '') {
            foreach ($this->mockPortalData()['documents'] as $document) {
                if (hash_equals((string) $document['mock_id'], $sampleId)) {
                    $pageTitle = $document['subject_matter'];
                    $isMockData = true;
                    $relatedDocuments = array_values(array_filter(
                        $this->mockPortalData()['documents'],
                        static fn(array $candidate): bool => $candidate['mock_id'] !== $sampleId
                            && $candidate['subject'] !== ''
                            && $candidate['subject'] === $document['subject']
                    ));
                    ob_start();
                    require __DIR__ . '/../../../resources/views/public/portal/document_detail_prototype.php';
                    $content = ob_get_clean();
                    require __DIR__ . '/../../../resources/views/layouts/public.php';
                    return;
                }
            }
            http_response_code(404);
            die('Sample document not found.');
        }

        // Validate ID parameter
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;
        
        if ($id === false || $id === null || $id <= 0) {
            http_response_code(404);
            die('Invalid document ID.');
        }
        
        $isWorkflowDocument = ($_GET['source'] ?? '') === 'workflow';
        if ($isWorkflowDocument) {
            $stmt = $this->pdo->prepare("
                SELECT d.id, 'workflow' AS record_source,
                       COALESCE(NULLIF(da.approved_number, ''), d.tracking_number) AS approved_no,
                       COALESCE(da.date_approved, DATE(df.filed_at)) AS date_approved,
                       d.subject_matter, df.description, CAST(df.tags AS CHAR) AS tags,
                       df.filed_at AS created_at,
                       COALESCE(dt.name, 'Other Legislative Document') AS document_type_name,
                       dt.badge_color AS document_type_color, d.id AS workflow_document_id,
                       d.current_phase, d.finalized_at, ds.name AS current_status,
                       CASE pdd.session_type
                           WHEN 'REGULAR' THEN 'Regular Session'
                           WHEN 'REGULAR_ONLINE' THEN 'Regular Online Session'
                           WHEN 'SPECIAL' THEN 'Special Session'
                           WHEN 'SPECIAL_ONLINE' THEN 'Special Online Session'
                           ELSE NULL
                       END AS session_name,
                       COALESCE(t_document.name, NULLIF(TRIM(pdd.legislative_term_name), ''), t.name) AS legislative_term,
                       pdd.authors_all, pdd.co_authors_all
                FROM documents d
                INNER JOIN document_filings df ON df.document_id = d.id
                LEFT JOIN document_approvals da ON da.document_id = d.id
                LEFT JOIN plenary_document_details pdd ON pdd.document_id = d.id
                LEFT JOIN terms t ON t.id = pdd.legislative_term_id AND t.is_deleted = 0
                LEFT JOIN terms t_document ON t_document.id = d.legislative_term_id AND t_document.is_deleted = 0
                LEFT JOIN document_types dt
                    ON d.document_type_id = dt.id
                   AND dt.is_active = 1
                   AND dt.is_deleted = 0
                LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
                WHERE d.id = ?
                  AND d.current_phase = 'FILED'
                  AND df.is_public = 1
                  AND da.approved_number IS NOT NULL
                  AND NULLIF(TRIM(da.approved_number), '') IS NOT NULL
                  AND da.date_approved IS NOT NULL
                  AND (
                      LOWER(COALESCE(dt.name, '')) LIKE '%ordinance%' 
                      OR LOWER(COALESCE(dt.name, '')) LIKE '%resolution%'
                  )
                  AND (d.document_type_id IS NULL OR dt.id IS NOT NULL)
                LIMIT 1
            ");
            $stmt->execute([$id]);
            $document = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $stmt = $this->pdo->prepare("
                SELECT ar.id, 'archive' AS record_source, ar.approved_no,
                       ar.date_approved, ar.subject_matter, ar.description,
                       ar.tags, ar.created_at,
                       COALESCE(dt.name, ar.custom_document_type_name) AS document_type_name,
                       dt.badge_color AS document_type_color,
                       ar.authors_all, ar.co_authors_all,
                       (
                           SELECT t.name
                           FROM terms t
                           WHERE ar.date_approved BETWEEN t.start_date AND t.end_date
                             AND t.is_deleted = 0
                           ORDER BY t.start_date DESC, t.id DESC
                           LIMIT 1
                       ) AS legislative_term
                FROM archived_records ar
                LEFT JOIN document_types dt
                    ON ar.document_type_id = dt.id
                   AND dt.is_active = 1
                   AND dt.is_deleted = 0
                WHERE ar.id = ?
                  AND ar.is_active = 1
                  AND ar.is_deleted = 0
                  AND ar.is_public = 1
                  AND (ar.document_type_id IS NULL OR dt.id IS NOT NULL)
            ");
            $stmt->execute([$id]);
            $document = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        if (!$document) {
            http_response_code(404);
            die('Document not found.');
        }
        
        if ($isWorkflowDocument) {
            $attachmentsStmt = $this->pdo->prepare("
                SELECT psraf.id, psraf.original_filename AS file_name,
                       psraf.file_path, psraf.file_size, psraf.mime_type,
                       psraf.uploaded_at
                FROM plenary_second_reading_approval_files psraf
                INNER JOIN plenary_readings pr
                    ON pr.id = psraf.reading_id
                   AND pr.document_id = psraf.document_id
                   AND pr.reading_number = 2
                   AND pr.action = 'APPROVED'
                INNER JOIN documents d
                    ON d.id = psraf.document_id
                   AND d.current_phase = 'FILED'
                INNER JOIN document_filings df ON df.document_id = d.id
                WHERE psraf.document_id = ?
                  AND df.is_public = 1
                ORDER BY psraf.uploaded_at ASC, psraf.id ASC
            ");
            $attachmentsStmt->execute([$id]);
            $attachments = $attachmentsStmt->fetchAll(PDO::FETCH_ASSOC);
            $authorsStmt = $this->pdo->prepare("
                SELECT da.author_role, sm.first_name, sm.middle_name, sm.last_name, sm.suffix
                FROM document_authors da
                INNER JOIN sp_members sm ON sm.sp_member_id = da.sp_member_id
                WHERE da.document_id = ?
                ORDER BY CASE da.author_role WHEN 'AUTHOR' THEN 0 ELSE 1 END,
                         da.sort_order ASC, sm.last_name ASC
            ");
            $authorsStmt->execute([$id]);
            $authors = $authorsStmt->fetchAll(PDO::FETCH_ASSOC);

            $committeesStmt = $this->pdo->prepare("
                SELECT c.name
                FROM document_committees dc
                INNER JOIN committees c ON c.id = dc.committee_id
                WHERE dc.document_id = ?
                ORDER BY c.name ASC, dc.id ASC
            ");
            $committeesStmt->execute([$id]);
            $committees = $committeesStmt->fetchAll(PDO::FETCH_ASSOC);

            $timelineStmt = $this->pdo->prepare("
                SELECT de.event_type, de.phase, de.created_at,
                       from_status.name AS from_status_name,
                       to_status.name AS to_status_name
                FROM document_events de
                LEFT JOIN document_statuses from_status ON from_status.id = de.from_status_id
                LEFT JOIN document_statuses to_status ON to_status.id = de.to_status_id
                WHERE de.document_id = ?
                ORDER BY de.created_at ASC, de.id ASC
            ");
            $timelineStmt->execute([$id]);
            $publicTimeline = array_map(static function (array $event): array {
                return [
                    'title' => ucwords(strtolower(str_replace('_', ' ', (string) $event['event_type']))),
                    'phase' => ucwords(strtolower(str_replace('_', ' ', (string) $event['phase']))),
                    'date' => $event['created_at'],
                    'from_status_name' => $event['from_status_name'],
                    'to_status_name' => $event['to_status_name'],
                ];
            }, $timelineStmt->fetchAll(PDO::FETCH_ASSOC));

            if (!empty($document['finalized_at'])) {
                $publicTimeline[] = ['title' => 'Document Finalized', 'phase' => 'Finalized', 'date' => $document['finalized_at']];
            }
            $publicTimeline[] = ['title' => 'Published for Public Viewing', 'phase' => 'Filed', 'date' => $document['created_at']];
            usort($publicTimeline, static fn(array $a, array $b): int => strtotime((string) $a['date']) <=> strtotime((string) $b['date']));
        } else {
            $publicTimeline = [];
            $authors = [];
            $committees = [];
        }

        if (!$isWorkflowDocument) {
        // Get authors - only public member info
        $authorsStmt = $this->pdo->prepare("
            SELECT 
                ara.author_role,
                ara.custom_author_name,
                sp.first_name,
                sp.middle_name,
                sp.last_name,
                sp.suffix,
                sp.position
            FROM archived_records_authors ara
            LEFT JOIN sp_members sp ON ara.sp_member_id = sp.sp_member_id
            WHERE ara.archived_record_id = ?
            ORDER BY CASE ara.author_role WHEN 'AUTHOR' THEN 0 ELSE 1 END,
                     ara.sort_order ASC, ara.id ASC
        ");
        $authorsStmt->execute([$id]);
        $authors = $authorsStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get committees recorded for the public archive record.
        $committeesStmt = $this->pdo->prepare("
            SELECT 
                COALESCE(NULLIF(TRIM(arc.custom_committee_name), ''), c.name) AS name,
                c.description
            FROM archived_records_committees arc
            LEFT JOIN committees c ON arc.committee_id = c.id
            WHERE arc.archived_record_id = ?
              AND (NULLIF(TRIM(arc.custom_committee_name), '') IS NOT NULL OR c.id IS NOT NULL)
            ORDER BY arc.sort_order ASC, arc.id ASC
        ");
        $committeesStmt->execute([$id]);
        $committees = $committeesStmt->fetchAll();
        
        // Attachments are available only when their parent record is publicly listed.
        $attachmentsStmt = $this->pdo->prepare("
            SELECT 
                ara.id,
                ara.file_name,
                ara.file_size,
                ara.mime_type,
                ara.uploaded_at
            FROM archived_records_attachments ara
            INNER JOIN archived_records ar ON ar.id = ara.archived_record_id
            LEFT JOIN document_types dt
                ON ar.document_type_id = dt.id
               AND dt.is_active = 1
               AND dt.is_deleted = 0
            WHERE ara.archived_record_id = ?
              AND ar.is_active = 1
              AND ar.is_deleted = 0
              AND ar.is_public = 1
              AND (ar.document_type_id IS NULL OR dt.id IS NOT NULL)
            ORDER BY ara.uploaded_at ASC
        ");
        $attachmentsStmt->execute([$id]);
        $attachments = $attachmentsStmt->fetchAll();
        }
        
        $pageTitle = $document['subject_matter'];
        
        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/document_detail.php';
        $content = ob_get_clean();
        
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    /**
     * Committees listing
     */
    public function committees(): void
    {
        $pageTitle = 'Committees';
        
        // Get all active, non-deleted committees
        $stmt = $this->pdo->query("
            SELECT 
                id,
                name,
                description,
                sort_order
            FROM committees
            WHERE is_active = 1 AND is_deleted = 0
            ORDER BY sort_order ASC, name ASC
        ");
        $committees = $stmt->fetchAll();
        
        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/committees.php';
        $content = ob_get_clean();
        
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    /**
     * Download attachment (with security check)
     */
    public function downloadAttachment(): void
    {
        // Validate ID parameter
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;
        
        if ($id === false || $id === null || $id <= 0) {
            http_response_code(404);
            die('Invalid attachment ID.');
        }
        
        $isWorkflowAttachment = ($_GET['source'] ?? '') === 'workflow';
        $isFinalScannedAttachment = ($_GET['source'] ?? '') === 'workflow-final';
        if ($isFinalScannedAttachment) {
            $stmt = $this->pdo->prepare("
                SELECT psraf.original_filename AS file_name, psraf.file_path,
                       psraf.mime_type, psraf.file_size,
                       psraf.document_id AS archived_record_id
                FROM plenary_second_reading_approval_files psraf
                INNER JOIN plenary_readings pr
                    ON pr.id = psraf.reading_id
                   AND pr.document_id = psraf.document_id
                   AND pr.reading_number = 2
                   AND pr.action = 'APPROVED'
                INNER JOIN documents d
                    ON d.id = psraf.document_id
                   AND d.current_phase = 'FILED'
                INNER JOIN document_filings df ON df.document_id = d.id
                LEFT JOIN document_approvals da ON da.document_id = d.id
                LEFT JOIN document_types dt
                    ON d.document_type_id = dt.id
                   AND dt.is_active = 1
                   AND dt.is_deleted = 0
                WHERE psraf.id = ?
                  AND df.is_public = 1
                  AND da.approved_number IS NOT NULL
                  AND NULLIF(TRIM(da.approved_number), '') IS NOT NULL
                  AND da.date_approved IS NOT NULL
                  AND (
                      LOWER(COALESCE(dt.name, '')) LIKE '%ordinance%'
                      OR LOWER(COALESCE(dt.name, '')) LIKE '%resolution%'
                  )
                  AND (d.document_type_id IS NULL OR dt.id IS NOT NULL)
            ");
        } elseif ($isWorkflowAttachment) {
            $stmt = $this->pdo->prepare("
                SELECT da.file_name, da.stored_path AS file_path, da.mime_type,
                       da.file_size, df.document_id AS archived_record_id
                FROM document_filing_attachments dfa
                INNER JOIN document_attachments da ON da.id = dfa.attachment_id
                INNER JOIN document_filings df ON df.id = dfa.filing_id
                INNER JOIN documents d ON d.id = df.document_id
                LEFT JOIN document_types dt
                    ON d.document_type_id = dt.id
                   AND dt.is_active = 1
                   AND dt.is_deleted = 0
                WHERE da.id = ?
                  AND da.phase = 'FILED'
                  AND d.current_phase = 'FILED'
                  AND df.is_public = 1
                  AND (d.document_type_id IS NULL OR dt.id IS NOT NULL)
            ");
        } else {
            $stmt = $this->pdo->prepare("
                SELECT ara.file_name, ara.file_path, ara.mime_type,
                       ara.file_size, ara.archived_record_id
                FROM archived_records_attachments ara
                INNER JOIN archived_records ar ON ar.id = ara.archived_record_id
                LEFT JOIN document_types dt
                    ON ar.document_type_id = dt.id
                   AND dt.is_active = 1
                   AND dt.is_deleted = 0
                WHERE ara.id = ?
                  AND ar.is_active = 1
                  AND ar.is_deleted = 0
                  AND ar.is_public = 1
                  AND (ar.document_type_id IS NULL OR dt.id IS NOT NULL)
            ");
        }
        $stmt->execute([$id]);
        $attachment = $stmt->fetch();
        
        if (!$attachment) {
            http_response_code(404);
            die('Attachment not found.');
        }
        
        // Validate file path to prevent directory traversal
        $isPublicAttachment = $isWorkflowAttachment || $isFinalScannedAttachment;
        $downloadRoot = $isPublicAttachment ? PUBLIC_PATH : STORAGE_PATH;
        $relativePath = str_replace('\\', '/', (string) $attachment['file_path']);
        if ($isFinalScannedAttachment) {
            $relativePath = preg_replace('#^(?:public/)+#i', '', ltrim($relativePath, '/'));
        }
        $relativePath = str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $filePath = $downloadRoot . DIRECTORY_SEPARATOR . ltrim($relativePath, DIRECTORY_SEPARATOR);
        $realPath = realpath($filePath);
        $storagePath = realpath($downloadRoot);
        
        if ($realPath === false) {
            http_response_code(404);
            system_log('ERROR', 'Attachment file not found on disk', [
                'attachment_id' => $id,
                'file_path' => $attachment['file_path']
            ]);
            die('File not found.');
        }

        if (
            $storagePath === false
            || !str_starts_with($realPath, $storagePath . DIRECTORY_SEPARATOR)
        ) {
            http_response_code(403);
            system_log('WARNING', 'Potential directory traversal attempt in public download', [
                'attachment_id' => $id,
                'file_path' => $attachment['file_path'],
                'ip_address' => client_ip()
            ]);
            die('Access denied.');
        }
        
        if (!is_file($realPath) || !is_readable($realPath)) {
            http_response_code(404);
            system_log('ERROR', 'Attachment file not found on disk', [
                'attachment_id' => $id,
                'file_path' => $attachment['file_path']
            ]);
            die('File not found.');
        }
        
        // Sanitize filename for Content-Disposition header
        $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $attachment['file_name']);
        
        // Inline mode is used only by the attachment preview; downloads remain the default.
        $inlinePreview = ($_GET['mode'] ?? '') === 'inline';
        if (!$inlinePreview) {
            log_file_download(
                $attachment['file_name'],
                $isFinalScannedAttachment
                    ? 'PublicWorkflowFinalScan'
                    : ($isWorkflowAttachment ? 'PublicWorkflowAttachment' : 'ArchivedRecordAttachment'),
                (string)$id,
                $attachment['file_path']
            );
        }
        $extension = strtolower(pathinfo((string) $attachment['file_name'], PATHINFO_EXTENSION));
        $inlineMimeTypes = [
            'pdf'  => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
        ];
        if ($inlinePreview && !isset($inlineMimeTypes[$extension])) {
            http_response_code(415);
            die('Inline preview is not available for this file type.');
        }
        $disposition = $inlinePreview ? 'inline' : 'attachment';
        $safeMimeType = $inlinePreview
            ? $inlineMimeTypes[$extension]
            : (preg_match(
                '/\A[a-zA-Z0-9][a-zA-Z0-9.+-]*\/[a-zA-Z0-9][a-zA-Z0-9.+-]*\z/',
                (string) $attachment['mime_type']
            ) ? $attachment['mime_type'] : 'application/octet-stream');

        // Send file with security headers
        header('Content-Type: ' . $safeMimeType);
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeFilename . '"');
        header('Content-Length: ' . $attachment['file_size']);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: ' . ($inlinePreview ? 'SAMEORIGIN' : 'DENY'));
        readfile($filePath);
        exit;
    }

    /**
     * About page
     */
    public function about(): void
    {
        $pageTitle = 'About PLIS';
        
        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/about.php';
        $content = ob_get_clean();
        
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    /**
     * Contact page
     */
    public function contact(): void
    {
        $pageTitle = 'Contact Us';
        
        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/contact.php';
        $content = ob_get_clean();
        
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    /**
     * Privacy Policy page
     */
    public function privacy(): void
    {
        $pageTitle = 'Privacy Policy';
        
        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/privacy.php';
        $content = ob_get_clean();
        
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    /**
     * Terms of Use page
     */
    public function terms(): void
    {
        $pageTitle = 'Terms of Use';
        
        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/terms.php';
        $content = ob_get_clean();
        
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    /**
     * Accessibility Statement page
     */
    public function accessibility(): void
    {
        $pageTitle = 'Accessibility Statement';
        
        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/accessibility.php';
        $content = ob_get_clean();
        
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

    /**
     * Disclaimer page
     */
    public function disclaimer(): void
    {
        $pageTitle = 'Disclaimer';
        
        ob_start();
        require __DIR__ . '/../../../resources/views/public/portal/disclaimer.php';
        $content = ob_get_clean();
        
        require __DIR__ . '/../../../resources/views/layouts/public.php';
    }

}
