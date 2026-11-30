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

    private function countPublicDocumentsByType(string $typeName): int
    {
        $stmt = $this->pdo->prepare("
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
              AND COALESCE(dt.name, ar.custom_document_type_name, '') = ?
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

        $latestDocumentsStmt = $this->pdo->query("
            SELECT
                ar.id,
                ar.approved_no,
                ar.date_approved,
                ar.subject_matter,
                ar.description,
                COALESCE(dt.name, ar.custom_document_type_name) AS document_type_name,
                dt.badge_color AS document_type_color,
                latest_attachment.id AS attachment_id,
                latest_attachment.file_name AS attachment_file_name
            FROM archived_records ar
            LEFT JOIN document_types dt
                ON ar.document_type_id = dt.id
               AND dt.is_active = 1
               AND dt.is_deleted = 0
            LEFT JOIN archived_records_attachments latest_attachment
                ON latest_attachment.id = (
                    SELECT attachment.id
                    FROM archived_records_attachments attachment
                    WHERE attachment.archived_record_id = ar.id
                    ORDER BY attachment.uploaded_at DESC, attachment.id DESC
                    LIMIT 1
                )
            WHERE ar.is_active = 1
              AND ar.is_deleted = 0
              AND ar.is_public = 1
              AND (ar.document_type_id IS NULL OR dt.id IS NOT NULL)
            ORDER BY ar.date_approved DESC, ar.id DESC
            LIMIT 5
        ");
        $latestDocuments = $latestDocumentsStmt->fetchAll(PDO::FETCH_ASSOC);

        $statsStmt = $this->pdo->query("
            SELECT
                COUNT(*) AS documents_count,
                SUM(CASE
                    WHEN LOWER(COALESCE(dt.name, ar.custom_document_type_name, '')) COLLATE utf8mb4_general_ci LIKE '%provincial%ordinance%'
                    THEN 1 ELSE 0
                END) AS ordinances_count,
                SUM(CASE
                    WHEN LOWER(COALESCE(dt.name, ar.custom_document_type_name, '')) COLLATE utf8mb4_general_ci LIKE '%provincial%resolution%'
                    THEN 1 ELSE 0
                END) AS resolutions_count
            FROM archived_records ar
            LEFT JOIN document_types dt
                ON ar.document_type_id = dt.id
               AND dt.is_active = 1
               AND dt.is_deleted = 0
            WHERE ar.is_active = 1
              AND ar.is_deleted = 0
              AND ar.is_public = 1
              AND (ar.document_type_id IS NULL OR dt.id IS NOT NULL)
        ");
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
        $stats['documents_count'] = (int) ($stats['documents_count'] ?? 0);
        $stats['ordinances_count'] = (int) ($stats['ordinances_count'] ?? 0);
        $stats['resolutions_count'] = (int) ($stats['resolutions_count'] ?? 0);
        $stats['sessions_count'] = 2;

        $demoData = $this->mockPortalData();
        $isMockData = $stats['documents_count'] === 0;
        $nextSession = $demoData['sessions'][0] ?? null;
        if ($isMockData) {
            $latestDocuments = array_slice($demoData['documents'], 0, 5);
            foreach ($latestDocuments as &$document) {
                $document['attachment_file_name'] = $document['attachment'];
                $document['document_type_color'] = 'blue';
            }
            unset($document);

            $stats['documents_count'] = count($demoData['documents']);
            $stats['ordinances_count'] = count(array_filter(
                $demoData['documents'],
                static fn(array $document): bool => in_array(
                    $document['document_type_name'],
                    ['Provincial Ordinance', 'Appropriation Ordinance'],
                    true
                )
            ));
            $stats['resolutions_count'] = count(array_filter(
                $demoData['documents'],
                static fn(array $document): bool => in_array(
                    $document['document_type_name'],
                    ['Provincial Resolution', 'City/Municipal Budget'],
                    true
                )
            ));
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
        } else {
            $districtId = $districtFilter !== '' ? filter_var($districtFilter, FILTER_VALIDATE_INT) : '';
            $districtId = ($districtId !== false && $districtId > 0) ? $districtId : '';
        }
        
        $position = isset($_GET['position']) ? trim($_GET['position']) : '';
        $position = mb_substr($position, 0, 150); // Match position field length
        
        // Show only active members assigned to the currently active legislative term.
        $sql = "SELECT 
                    sp.sp_member_id,
                    sp.first_name,
                    sp.middle_name,
                    sp.last_name,
                    sp.suffix,
                    sp.photo_path,
                    sp.position,
                    sp.sort_order,
                    d.name AS district_name,
                    d.id AS district_id
                FROM sp_members sp
                LEFT JOIN districts d ON sp.district_id = d.id
                WHERE sp.is_active = 1 
                  AND sp.is_deleted = 0
                  AND EXISTS (
                      SELECT 1
                      FROM term_legislators tl
                      INNER JOIN terms t ON t.id = tl.term_id
                      WHERE tl.sp_member_id = sp.sp_member_id
                        AND t.is_active = 1
                        AND t.is_deleted = 0
                  )";
        
        $params = [];
        
        // Apply search filter
        if (!empty($search)) {
            $sql .= " AND (
                sp.first_name LIKE ? OR 
                sp.middle_name LIKE ? OR 
                sp.last_name LIKE ? OR
                sp.position LIKE ?
            )";
            $searchParam = "%{$search}%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
        }
        
        // Apply district filter
        if ($districtId === 'ex-officio') {
            $sql .= " AND (
                sp.district_id IS NULL OR
                d.id IS NULL OR
                LOWER(sp.position) LIKE '%ex-officio%' OR
                LOWER(sp.position) LIKE '%ex officio%'
            )";
        } elseif (!empty($districtId) && is_numeric($districtId)) {
            $sql .= " AND sp.district_id = ?";
            $params[] = (int)$districtId;
        }
        
        // Apply position filter
        if (!empty($position)) {
            $sql .= " AND sp.position LIKE ?";
            $params[] = "%{$position}%";
        }
        
        $sql .= " ORDER BY d.id ASC, sp.sort_order ASC, sp.last_name ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $members = $stmt->fetchAll();

        $viceGovernorStmt = $this->pdo->query("
            SELECT
                sp.sp_member_id,
                sp.first_name,
                sp.middle_name,
                sp.last_name,
                sp.suffix,
                sp.photo_path,
                sp.position,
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
                  FROM term_legislators tl
                  INNER JOIN terms t ON t.id = tl.term_id
                  WHERE tl.sp_member_id = sp.sp_member_id
                    AND t.is_active = 1
                    AND t.is_deleted = 0
              )
            ORDER BY sp.sort_order ASC, sp.last_name ASC
            LIMIT 1
        ");
        $viceGovernor = $viceGovernorStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $regularMembers = [];
        $exOfficioMembers = [];
        foreach ($members as $member) {
            $positionLabel = strtolower((string) ($member['position'] ?? ''));
            if (strpos($positionLabel, 'vice governor') !== false) {
                continue;
            }
            $isExOfficio = empty($member['district_id'])
                || empty($member['district_name'])
                || strpos($positionLabel, 'ex-officio') !== false
                || strpos($positionLabel, 'ex officio') !== false;
            if ($isExOfficio) {
                $exOfficioMembers[] = $member;
            } else {
                $regularMembers[] = $member;
            }
        }
        
        // Get all active districts for the district filters.
        $districtsStmt = $this->pdo->query("
            SELECT DISTINCT d.id, d.name
            FROM districts d
            INNER JOIN sp_members sp ON sp.district_id = d.id
            WHERE d.is_active = 1 AND d.is_deleted = 0
              AND sp.is_active = 1 AND sp.is_deleted = 0
              AND EXISTS (
                  SELECT 1
                  FROM term_legislators tl
                  INNER JOIN terms t ON t.id = tl.term_id
                  WHERE tl.sp_member_id = sp.sp_member_id
                    AND t.is_active = 1 AND t.is_deleted = 0
              )
            ORDER BY d.name ASC
        ");
        $districts = $districtsStmt->fetchAll();
        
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
        
        // Validate and sanitize pagination
        $page = isset($_GET['page']) ? filter_var($_GET['page'], FILTER_VALIDATE_INT) : 1;
        $page = ($page !== false && $page > 0) ? $page : 1;
        $page = min($page, 10000); // Prevent extremely large page numbers
        $requestedPage = $page;
        
        $perPage = 8;
        $offset = ($page - 1) * $perPage;

        $publicCountStmt = $this->pdo->query("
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
        ");
        $publicRecordCount = (int) $publicCountStmt->fetchColumn();
        $hasPublicRecords = $publicRecordCount > 0;
        
        // Only active, non-deleted archived records are available in the public portal.
        $sql = "SELECT 
                    ar.id,
                    ar.approved_no,
                    ar.date_approved,
                    ar.subject_matter,
                    ar.description,
                    ar.tags,
                    COALESCE(dt.name, ar.custom_document_type_name) AS document_type_name,
                    dt.badge_color AS document_type_color,
                    latest_attachment.id AS attachment_id
                FROM archived_records ar
                LEFT JOIN document_types dt
                    ON ar.document_type_id = dt.id
                   AND dt.is_active = 1
                   AND dt.is_deleted = 0
                LEFT JOIN archived_records_attachments latest_attachment
                    ON latest_attachment.id = (
                        SELECT attachment.id
                        FROM archived_records_attachments attachment
                        WHERE attachment.archived_record_id = ar.id
                        ORDER BY attachment.uploaded_at DESC, attachment.id DESC
                        LIMIT 1
                    )
                WHERE ar.is_active = 1
                  AND ar.is_deleted = 0
                  AND ar.is_public = 1
                  AND (ar.document_type_id IS NULL OR dt.id IS NOT NULL)";
        
        $params = [];
        
        // Apply search filter
        if (!empty($search)) {
            $sql .= " AND (
                ar.approved_no LIKE ? OR
                ar.subject_matter LIKE ? OR
                ar.description LIKE ? OR
                ar.tags LIKE ?
            )";
            $searchParam = "%{$search}%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
        }

        if ($category !== '') {
            $categoryPattern = $category === 'ordinance'
                ? '%ordinance%'
                : '%resolution%';
            $sql .= " AND LOWER(COALESCE(dt.name, ar.custom_document_type_name, '')) COLLATE utf8mb4_general_ci LIKE ?";
            $params[] = $categoryPattern;
        }

        if ($typeName !== '') {
            $sql .= " AND LOWER(COALESCE(dt.name, ar.custom_document_type_name, '')) COLLATE utf8mb4_general_ci = LOWER(?)";
            $params[] = $typeName;
        }

        if ($number !== '') {
            $sql .= " AND ar.approved_no LIKE ?";
            $params[] = '%' . $number . '%';
        }

        if ($subject !== '') {
            $sql .= " AND (ar.tags LIKE ? OR ar.description LIKE ? OR ar.subject_matter LIKE ?)";
            $subjectParam = '%' . $subject . '%';
            $params[] = $subjectParam;
            $params[] = $subjectParam;
            $params[] = $subjectParam;
        }
        
        // Apply document type filter
        if (!empty($typeId) && is_numeric($typeId)) {
            $sql .= " AND ar.document_type_id = ?";
            $params[] = (int)$typeId;
        }
        
        // Apply year filter
        if (!empty($year) && is_numeric($year)) {
            $sql .= " AND YEAR(ar.date_approved) = ?";
            $params[] = (int)$year;
        }
        
        // Get total count for pagination
        $countSql = "SELECT COUNT(*) " . substr($sql, strpos($sql, 'FROM'));
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $totalRecords = (int)$countStmt->fetchColumn();
        $totalPages = (int) ceil($totalRecords / $perPage);
        $page = $totalPages > 0 ? min($requestedPage, $totalPages) : 1;
        $offset = ($page - 1) * $perPage;
        
        // Add ordering and pagination
        $sql .= " ORDER BY ar.date_approved DESC LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $documents = $stmt->fetchAll();
        
        // Get document types for filter
        $typesStmt = $this->pdo->query("
            SELECT id, name 
            FROM document_types 
            WHERE is_active = 1 AND is_deleted = 0 
              AND id IN (
                  SELECT DISTINCT document_type_id
                  FROM archived_records
                  WHERE is_active = 1 AND is_deleted = 0 AND is_public = 1
                    AND document_type_id IS NOT NULL
              )
            ORDER BY name ASC
        ");
        $documentTypes = $typesStmt->fetchAll();
        
        // Get available years
        $yearsStmt = $this->pdo->query("
            SELECT DISTINCT YEAR(ar.date_approved) AS year
            FROM archived_records ar
            LEFT JOIN document_types dt
                ON ar.document_type_id = dt.id
               AND dt.is_active = 1
               AND dt.is_deleted = 0
            WHERE ar.is_active = 1
              AND ar.is_deleted = 0
              AND ar.is_public = 1
              AND (ar.document_type_id IS NULL OR dt.id IS NOT NULL)
            ORDER BY year DESC
        ");
        $years = $yearsStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!$hasPublicRecords) {
            $mockDocuments = $this->mockPortalData()['documents'];
            $filteredDocuments = array_values(array_filter(
                $mockDocuments,
                static function (array $document) use ($search, $category, $typeName, $year, $number, $subject): bool {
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
                        return false;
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
        header('Content-Disposition: attachment; filename="' . $filename . '"');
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
        
        // Get document details - ONLY from archived_records (public data)
        $stmt = $this->pdo->prepare("
            SELECT 
                ar.id,
                ar.approved_no,
                ar.date_approved,
                ar.subject_matter,
                ar.description,
                ar.tags,
                ar.created_at,
                COALESCE(dt.name, ar.custom_document_type_name) AS document_type_name,
                dt.badge_color AS document_type_color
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
        $document = $stmt->fetch();
        
        if (!$document) {
            http_response_code(404);
            die('Document not found.');
        }
        
        // Get authors - only public member info
        $authorsStmt = $this->pdo->prepare("
            SELECT 
                sp.first_name,
                sp.middle_name,
                sp.last_name,
                sp.suffix,
                sp.position
            FROM archived_records_authors ara
            INNER JOIN sp_members sp ON ara.sp_member_id = sp.sp_member_id
            WHERE ara.archived_record_id = ?
            ORDER BY ara.sort_order ASC
        ");
        $authorsStmt->execute([$id]);
        $authors = $authorsStmt->fetchAll();
        
        // Get committees - only active committees
        $committeesStmt = $this->pdo->prepare("
            SELECT 
                c.name,
                c.description
            FROM archived_records_committees arc
            INNER JOIN committees c ON arc.committee_id = c.id
            WHERE arc.archived_record_id = ?
              AND c.is_active = 1 
              AND c.is_deleted = 0
            ORDER BY arc.sort_order ASC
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
        
        // Get attachment details - ONLY from archived_records_attachments (public files)
        $stmt = $this->pdo->prepare("
            SELECT 
                ara.file_name,
                ara.file_path,
                ara.mime_type,
                ara.file_size,
                ara.archived_record_id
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
        $stmt->execute([$id]);
        $attachment = $stmt->fetch();
        
        if (!$attachment) {
            http_response_code(404);
            die('Attachment not found.');
        }
        
        // Validate file path to prevent directory traversal
        $filePath = STORAGE_PATH . '/' . $attachment['file_path'];
        $realPath = realpath($filePath);
        $storagePath = realpath(STORAGE_PATH);
        
        // Ensure the file is within the storage directory
        if (
            $realPath === false
            || $storagePath === false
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
        
        if (!file_exists($filePath)) {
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
                'ArchivedRecordAttachment',
                (string)$id,
                $attachment['file_path']
            );
        }
        $extension = strtolower(pathinfo((string) $attachment['file_name'], PATHINFO_EXTENSION));
        $inlineMimeTypes = [
            'pdf'  => 'application/pdf',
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
