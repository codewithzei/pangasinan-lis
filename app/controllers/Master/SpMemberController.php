<?php

require_once __DIR__ . '/../../config/database.php';

class SpMemberController
{
    protected PDO $pdo;

    public function __construct()
    {
        $database = new Database();
        $this->pdo = $database->connect();
    }

    // -------------------------------------------------------------------------
    // index — paginated list with search + district filter
    // -------------------------------------------------------------------------
    public function index(): void
    {
        $search          = trim($_GET['search'] ?? '');
        $filterStatus    = $_GET['status'] ?? '';
        $filterDistrict  = (int)($_GET['district_id'] ?? 0);
        $filterPosition  = trim($_GET['position'] ?? '');
        $page            = max(1, (int)($_GET['page'] ?? 1));
        $perPage         = 10;

        $whereClauses = ['sm.is_deleted = 0'];
        $params       = [];

        if ($search !== '') {
            $whereClauses[] = '(sm.first_name LIKE ? OR sm.last_name LIKE ? OR sm.middle_name LIKE ? OR sm.position LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        if ($filterStatus !== '') {
            $whereClauses[] = 'sm.is_active = ?';
            $params[] = $filterStatus === 'active' ? 1 : 0;
        }

        if ($filterDistrict > 0) {
            $whereClauses[] = 'sm.district_id = ?';
            $params[] = $filterDistrict;
        }

        if ($filterPosition !== '') {
            $whereClauses[] = 'sm.position = ?';
            $params[] = $filterPosition;
        }

        $whereSql = implode(' AND ', $whereClauses);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM sp_members sm WHERE {$whereSql}");
        $countStmt->execute($params);
        $totalRows  = (int)$countStmt->fetchColumn();
        $totalPages = max(1, (int)ceil($totalRows / $perPage));
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * $perPage;

        $sql = "SELECT sm.*, d.name AS district_name
                FROM sp_members sm
                LEFT JOIN districts d ON sm.district_id = d.id
                WHERE {$whereSql}
                ORDER BY sm.sort_order ASC, sm.last_name ASC, sm.first_name ASC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $spMembers = $stmt->fetchAll();

        // Summary counts
        $totalSpMembers    = (int)$this->pdo->query("SELECT COUNT(*) FROM sp_members WHERE is_deleted = 0")->fetchColumn();
        $activeSpMembers   = (int)$this->pdo->query("SELECT COUNT(*) FROM sp_members WHERE is_deleted = 0 AND is_active = 1")->fetchColumn();
        $inactiveSpMembers = $totalSpMembers - $activeSpMembers;

        // District list for filter dropdown + create/edit modals
        $districts = $this->pdo->query(
            "SELECT id, name FROM districts WHERE is_deleted = 0 AND is_active = 1 ORDER BY sort_order ASC, name ASC"
        )->fetchAll();

        // Positions from the positions master table for the filter dropdown
        $positions = $this->pdo->query(
            "SELECT id, name FROM positions WHERE is_deleted = 0 AND is_active = 1 ORDER BY sort_order ASC, name ASC"
        )->fetchAll();

        $success = null;
        $error   = null;

        $pageTitle    = 'SP Members Management';
        $pageSubtitle = 'Manage Sangguniang Panlalawigan members and their district assignments';
        $accent       = 'primary';

        $viewDir = __DIR__ . '/../../../resources/views/master/sp-members';
        if (!is_dir($viewDir)) {
            mkdir($viewDir, 0777, true);
        }
        require $viewDir . '/index.php';
    }

    // -------------------------------------------------------------------------
    // store — create a new SP member
    // -------------------------------------------------------------------------
    public function store(): void
    {
        $userId = auth_id();

        $data = [
            'first_name'  => trim($_POST['first_name'] ?? ''),
            'middle_name' => trim($_POST['middle_name'] ?? '') ?: null,
            'last_name'   => trim($_POST['last_name'] ?? ''),
            'suffix'      => trim($_POST['suffix'] ?? '') ?: null,
            'position'    => trim($_POST['position'] ?? ''),
            'membership_type' => trim($_POST['membership_type'] ?? '') ?: 'na',
            'district_id' => ($_POST['district_id'] ?? '') !== '' ? (int)$_POST['district_id'] : null,
            'sort_order'  => (int)($_POST['sort_order'] ?? 0),
            'is_active'   => isset($_POST['is_active']) ? 1 : 0,
        ];

        $profileErrors = [];
        $data = array_merge($data, $this->profileDataFromRequest($data, $profileErrors));
        $errors = array_merge($this->validateSpMember($data), $profileErrors);

        if (!empty($errors)) {
            flash_set('error', implode('<br>', $errors));
            old_set($_POST);
            redirect('master/sp-members');
        }

        $photoPath = null;
        if (!empty($_FILES['photo']['name'])) {
            $uploadResult = $this->handlePhotoUpload($_FILES['photo']);
            if ($uploadResult['error']) {
                flash_set('error', $uploadResult['error']);
                old_set($_POST);
                redirect('master/sp-members');
            }
            $photoPath = $uploadResult['path'];
        }

        $memberCreated = false;
        $activeTermId = null;
        try {
            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare(
                "INSERT INTO sp_members
                    (first_name, middle_name, last_name, suffix, photo_path, profile_slug,
                     representation, biography, education, experience, committees, position, membership_type,
                     district_id, sort_order, is_active, created_by, updated_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $data['first_name'],
                $data['middle_name'],
                $data['last_name'],
                $data['suffix'],
                $photoPath,
                $data['profile_slug'],
                $data['representation'],
                $this->encodeProfileField($data['biography']),
                $this->encodeProfileField($data['education']),
                $this->encodeProfileField($data['experience']),
                $this->encodeProfileField($data['committees']),
                $data['position'],
                $data['membership_type'],
                $data['district_id'],
                $data['sort_order'],
                $data['is_active'],
                $userId,
                $userId,
            ]);
            $newId    = (int)$this->pdo->lastInsertId();
            $fullName = $this->buildFullName($data);

            if ($data['is_active']) {
                $activeTermId = $this->pdo->query(
                    "SELECT id
                     FROM terms
                     WHERE is_active = 1 AND is_deleted = 0
                     ORDER BY start_date DESC, id DESC
                     LIMIT 1"
                )->fetchColumn();

                if ($activeTermId !== false) {
                    $assignStmt = $this->pdo->prepare(
                        "INSERT IGNORE INTO term_legislators
                            (term_id, sp_member_id, date_assigned, created_by, updated_by)
                         VALUES (?, ?, NOW(), ?, ?)"
                    );
                    $assignStmt->execute([$activeTermId, $newId, $userId, $userId]);
                } else {
                    $activeTermId = null;
                }
            }

            $this->pdo->commit();
            $memberCreated = true;

            audit_log('CREATE', 'SpMember', (string)$newId, null, $data, "Created SP member: {$fullName}");
            system_log('INFO', "SP member created: {$fullName} (ID: {$newId})");
            if ($data['is_active'] && $activeTermId === null) {
                flash_set('error', "SP member \"{$fullName}\" was created, but is not in the public roster because no active legislative term is set.");
            } else {
                flash_set('success', "SP member \"{$fullName}\" created successfully.");
            }
        } catch (\Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if (!$memberCreated) {
                $this->removePhotoFile($photoPath);
            }
            system_log('ERROR', 'SP member create failed', ['error' => $e->getMessage(), 'data' => $data]);
            flash_set('error', 'Failed to create SP member: ' . $e->getMessage());
            old_set($_POST);
        }

        redirect('master/sp-members');
    }

    // -------------------------------------------------------------------------
    // edit — fetch a single record as JSON (used by AJAX modal)
    // -------------------------------------------------------------------------
    public function edit(): void
    {
        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid SP member ID.']);
            exit;
        }

        $stmt = $this->pdo->prepare(
            "SELECT sm.*, d.name AS district_name
             FROM sp_members sm
             LEFT JOIN districts d ON sm.district_id = d.id
             WHERE sm.sp_member_id = ? AND sm.is_deleted = 0
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $spMember = $stmt->fetch();

        if (!$spMember) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'SP member not found.']);
            exit;
        }

        foreach (['biography', 'education', 'experience', 'committees'] as $field) {
            $decoded = json_decode((string) ($spMember[$field] ?? '[]'), true);
            $spMember[$field] = is_array($decoded) ? $decoded : [];
        }

        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'data' => $spMember]);
        exit;
    }

    // -------------------------------------------------------------------------
    // update — edit an existing SP member
    // -------------------------------------------------------------------------
    public function update(): void
    {
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            flash_set('error', 'Invalid SP member ID.');
            redirect('master/sp-members');
        }

        $userId = auth_id();

        $data = [
            'first_name'  => trim($_POST['first_name'] ?? ''),
            'middle_name' => trim($_POST['middle_name'] ?? '') ?: null,
            'last_name'   => trim($_POST['last_name'] ?? ''),
            'suffix'      => trim($_POST['suffix'] ?? '') ?: null,
            'position'    => trim($_POST['position'] ?? ''),
            'membership_type' => trim($_POST['membership_type'] ?? '') ?: 'na',
            'district_id' => ($_POST['district_id'] ?? '') !== '' ? (int)$_POST['district_id'] : null,
            'sort_order'  => (int)($_POST['sort_order'] ?? 0),
            'is_active'   => isset($_POST['is_active']) ? 1 : 0,
        ];

        $profileErrors = [];
        $data = array_merge($data, $this->profileDataFromRequest($data, $profileErrors));
        $errors = array_merge($this->validateSpMember($data, $id), $profileErrors);
        if (!empty($errors)) {
            flash_set('error', implode('<br>', $errors));
            redirect('master/sp-members');
        }

        $uploadedPhotoPath = null;
        $recordUpdated = false;
        try {
            $oldStmt = $this->pdo->prepare(
                "SELECT * FROM sp_members WHERE sp_member_id = ? AND is_deleted = 0 LIMIT 1"
            );
            $oldStmt->execute([$id]);
            $oldRecord = $oldStmt->fetch();

            if (!$oldRecord) {
                flash_set('error', 'SP member not found.');
                redirect('master/sp-members');
            }

            $photoPath = $oldRecord['photo_path'] ?: null;
            if (($_POST['remove_photo'] ?? '0') === '1') {
                $photoPath = null;
            }
            if (!empty($_FILES['photo']['name'])) {
                $uploadResult = $this->handlePhotoUpload($_FILES['photo']);
                if ($uploadResult['error']) {
                    flash_set('error', $uploadResult['error']);
                    redirect('master/sp-members');
                }
                $uploadedPhotoPath = $uploadResult['path'];
                $photoPath = $uploadedPhotoPath;
            }

            $stmt = $this->pdo->prepare(
                "UPDATE sp_members
                 SET first_name = ?, middle_name = ?, last_name = ?, suffix = ?,
                     photo_path = ?, profile_slug = ?, representation = ?,
                     biography = ?, education = ?, experience = ?, committees = ?,
                     position = ?, membership_type = ?, district_id = ?, sort_order = ?, is_active = ?, updated_by = ?
                 WHERE sp_member_id = ? AND is_deleted = 0"
            );
            $stmt->execute([
                $data['first_name'],
                $data['middle_name'],
                $data['last_name'],
                $data['suffix'],
                $photoPath,
                $data['profile_slug'],
                $data['representation'],
                $this->encodeProfileField($data['biography']),
                $this->encodeProfileField($data['education']),
                $this->encodeProfileField($data['experience']),
                $this->encodeProfileField($data['committees']),
                $data['position'],
                $data['membership_type'],
                $data['district_id'],
                $data['sort_order'],
                $data['is_active'],
                $userId,
                $id,
            ]);
            $recordUpdated = true;

            $fullName = $this->buildFullName($data);
            $updatedData = $data;
            $updatedData['photo_path'] = $photoPath;
            audit_log('UPDATE', 'SpMember', (string)$id, $oldRecord, $updatedData, "Updated SP member: {$fullName}");
            system_log('INFO', "SP member updated: {$fullName} (ID: {$id})");
            flash_set('success', "SP member \"{$fullName}\" updated successfully.");

            if ($oldRecord['photo_path'] !== $photoPath) {
                $this->removePhotoFile($oldRecord['photo_path']);
            }
        } catch (\Exception $e) {
            if (!$recordUpdated) {
                $this->removePhotoFile($uploadedPhotoPath);
            }
            system_log('ERROR', 'SP member update failed', ['error' => $e->getMessage(), 'sp_member_id' => $id, 'data' => $data]);
            flash_set('error', 'Failed to update SP member: ' . $e->getMessage());
        }

        redirect('master/sp-members');
    }

    // -------------------------------------------------------------------------
    // destroy — soft delete (returns JSON for AJAX)
    // -------------------------------------------------------------------------
    public function destroy(): void
    {
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid SP member ID.']);
            exit;
        }

        $userId = auth_id();

        $stmt = $this->pdo->prepare(
            "SELECT sp_member_id, first_name, middle_name, last_name, suffix
             FROM sp_members WHERE sp_member_id = ? AND is_deleted = 0 LIMIT 1"
        );
        $stmt->execute([$id]);
        $spMember = $stmt->fetch();

        if (!$spMember) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'SP member not found.']);
            exit;
        }

        $oldStmt = $this->pdo->prepare("SELECT * FROM sp_members WHERE sp_member_id = ? AND is_deleted = 0 LIMIT 1");
        $oldStmt->execute([$id]);
        $oldRecord = $oldStmt->fetch();

        $stmt   = $this->pdo->prepare(
            "UPDATE sp_members SET is_deleted = 1, deleted_at = NOW(), deleted_by = ?, updated_by = ? WHERE sp_member_id = ?"
        );
        $result = $stmt->execute([$userId, $userId, $id]);

        $fullName = $this->buildFullName($spMember);

        header('Content-Type: application/json');
        if ($result) {
            audit_log('DELETE', 'SpMember', (string)$id, $oldRecord ?: null, null, "Soft-deleted SP member: {$fullName}");
            system_log('INFO', "SP member deleted (soft): {$fullName} (ID: {$id})");
            echo json_encode(['success' => true, 'message' => "SP member \"{$fullName}\" deleted successfully."]);
        } else {
            system_log('WARNING', "Failed to delete SP member (ID: {$id})");
            echo json_encode(['success' => false, 'message' => 'Failed to delete SP member.']);
        }
        exit;
    }

    // -------------------------------------------------------------------------
    // toggleStatus — flip is_active (returns JSON for AJAX)
    // -------------------------------------------------------------------------
    public function toggleStatus(): void
    {
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid SP member ID.']);
            exit;
        }

        $userId = auth_id();

        $stmt = $this->pdo->prepare(
            "SELECT sp_member_id, first_name, middle_name, last_name, suffix, is_active
             FROM sp_members WHERE sp_member_id = ? AND is_deleted = 0 LIMIT 1"
        );
        $stmt->execute([$id]);
        $spMember = $stmt->fetch();

        if (!$spMember) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'SP member not found.']);
            exit;
        }

        $newActive      = $spMember['is_active'] ? 0 : 1;
        $oldStatusLabel = $spMember['is_active'] ? 'Active' : 'Inactive';
        $newStatusLabel = $newActive ? 'Active' : 'Inactive';
        $action         = $newActive ? 'activated' : 'deactivated';

        $stmt   = $this->pdo->prepare(
            "UPDATE sp_members SET is_active = ?, updated_by = ? WHERE sp_member_id = ?"
        );
        $result = $stmt->execute([$newActive, $userId, $id]);

        $fullName = $this->buildFullName($spMember);

        header('Content-Type: application/json');
        if ($result) {
            audit_log(
                'UPDATE', 'SpMember', (string)$id,
                ['is_active' => $oldStatusLabel],
                ['is_active' => $newStatusLabel],
                "SP member \"{$fullName}\" {$action}"
            );
            system_log('INFO', "SP member status {$action}: {$fullName} (ID: {$id})");
            echo json_encode(['success' => true, 'message' => "SP member \"{$fullName}\" has been {$action}."]);
        } else {
            system_log('WARNING', "Failed to toggle SP member status (ID: {$id})");
            echo json_encode(['success' => false, 'message' => 'Failed to update status.']);
        }
        exit;
    }

    // -------------------------------------------------------------------------
    // handlePhotoUpload — validates and moves uploaded photo, returns path or error
    // -------------------------------------------------------------------------
    protected function handlePhotoUpload(array $file): array
    {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $maxSize      = 2 * 1024 * 1024; // 2 MB

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['path' => null, 'error' => 'Photo upload failed (error code: ' . $file['error'] . ').'];
        }

        if ($file['size'] > $maxSize) {
            return ['path' => null, 'error' => 'Photo must not exceed 2 MB.'];
        }

        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, $allowedTypes, true)) {
            return ['path' => null, 'error' => 'Only JPG, PNG, WebP, or GIF images are allowed.'];
        }

        $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'spmember_' . uniqid('', true) . '.' . strtolower($ext);
        $uploadDir = __DIR__ . '/../../../public/uploads/sp-members/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $dest = $uploadDir . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['path' => null, 'error' => 'Failed to save uploaded photo.'];
        }

        return ['path' => 'uploads/sp-members/' . $filename, 'error' => null];
    }

    protected function removePhotoFile(?string $photoPath): void
    {
        $prefix = 'uploads/sp-members/';
        $normalizedPath = str_replace('\\', '/', trim((string)$photoPath));
        if ($normalizedPath === '' || !str_starts_with($normalizedPath, $prefix)) {
            return;
        }

        $filename = substr($normalizedPath, strlen($prefix));
        if ($filename === '' || basename($filename) !== $filename) {
            return;
        }

        $uploadDirectory = realpath(__DIR__ . '/../../../public/uploads/sp-members');
        $filePath = $uploadDirectory !== false
            ? realpath($uploadDirectory . DIRECTORY_SEPARATOR . $filename)
            : false;
        if ($uploadDirectory === false || $filePath === false
            || !str_starts_with($filePath, $uploadDirectory . DIRECTORY_SEPARATOR)) {
            return;
        }

        if (!unlink($filePath)) {
            system_log('WARNING', 'Failed to remove SP member photo', ['photo_path' => $normalizedPath]);
        }
    }

    // -------------------------------------------------------------------------
    // validateSpMember — shared validation for store and update
    // -------------------------------------------------------------------------
    protected function validateSpMember(array $data, int $memberId = 0): array
    {
        $errors = [];

        if ($data['first_name'] === '') {
            $errors[] = 'First name is required.';
        } elseif (mb_strlen($data['first_name']) > 100) {
            $errors[] = 'First name must not exceed 100 characters.';
        }

        if ($data['last_name'] === '') {
            $errors[] = 'Last name is required.';
        } elseif (mb_strlen($data['last_name']) > 100) {
            $errors[] = 'Last name must not exceed 100 characters.';
        }

        if ($data['middle_name'] !== null && mb_strlen($data['middle_name']) > 100) {
            $errors[] = 'Middle name must not exceed 100 characters.';
        }

        if ($data['suffix'] !== null && mb_strlen($data['suffix']) > 20) {
            $errors[] = 'Suffix must not exceed 20 characters.';
        }

        if ($data['position'] === '') {
            $errors[] = 'Position is required.';
        } elseif (mb_strlen($data['position']) > 150) {
            $errors[] = 'Position must not exceed 150 characters.';
        }

        if (!in_array($data['membership_type'], ['na', 'board', 'ex_officio', 'sectoral', 'secretariat'], true)) {
            $errors[] = 'Invalid SP member type selected.';
        }

        if ($data['district_id'] !== null && $data['district_id'] <= 0) {
            $errors[] = 'Invalid district selected.';
        }

        if ($data['sort_order'] < 0) {
            $errors[] = 'Sort order must be a non-negative integer.';
        }

        if ($data['profile_slug'] === '') {
            $errors[] = 'Profile URL slug is required.';
        } elseif (mb_strlen($data['profile_slug']) > 191) {
            $errors[] = 'Profile URL slug must not exceed 191 characters.';
        } elseif (!preg_match('/\A[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*\z/u', $data['profile_slug'])) {
            $errors[] = 'Profile URL slug may contain letters, numbers, and single hyphens only.';
        } else {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*)
                FROM sp_members
                WHERE profile_slug = ?
                  AND sp_member_id <> ?
                  AND is_deleted = 0
            ");
            $stmt->execute([$data['profile_slug'], $memberId]);
            if ((int) $stmt->fetchColumn() > 0) {
                $errors[] = 'That profile URL slug is already in use.';
            }
        }

        if ($data['representation'] !== null && mb_strlen($data['representation']) > 255) {
            $errors[] = 'Representation must not exceed 255 characters.';
        }

        return $errors;
    }

    private function profileDataFromRequest(array $identity, array &$errors): array
    {
        $profileSlug = $this->postText('profile_slug');
        if ($profileSlug === '') {
            $profileSlug = $this->generateProfileSlug($identity);
        }

        $biography = $this->postText('biography');
        $paragraphs = $biography === ''
            ? []
            : (preg_split('/\R\s*\R/u', $biography) ?: []);
        $paragraphs = array_values(array_filter(
            array_map('trim', $paragraphs),
            static fn(string $paragraph): bool => $paragraph !== ''
        ));

        return [
            'profile_slug' => $profileSlug,
            'representation' => $this->postText('representation') ?: null,
            'biography' => $paragraphs,
            'education' => $this->parseProfileLines($this->postText('education')),
            'experience' => $this->parseGroupedProfileLines(
                $this->postText('experience'),
                'Public service and experience',
                $errors
            ),
            'committees' => $this->parseGroupedProfileLines(
                $this->postText('committees'),
                'Committee assignments',
                $errors
            ),
        ];
    }

    private function postText(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function parseProfileLines(string $value): array
    {
        $lines = preg_split('/\R/u', $value) ?: [];

        return array_values(array_filter(
            array_map('trim', $lines),
            static fn(string $line): bool => $line !== ''
        ));
    }

    private function parseGroupedProfileLines(string $value, string $label, array &$errors): array
    {
        $groups = [];
        $lines = preg_split('/\R/u', $value) ?: [];
        foreach ($lines as $index => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = explode('|', $line, 2);
            $category = trim($parts[0]);
            $item = trim($parts[1] ?? '');
            if ($category === '' || $item === '') {
                $lineNumber = $index + 1;
                $errors[] = "{$label}, line {$lineNumber}, must use the format Category | item.";
                continue;
            }

            $groups[$category][] = $item;
        }

        return $groups;
    }

    private function generateProfileSlug(array $identity): string
    {
        $slug = mb_strtolower($this->buildFullName($identity), 'UTF-8');
        $slug = preg_replace('/[^\p{L}\p{N}]+/u', '-', $slug);

        return trim((string) $slug, '-');
    }

    private function encodeProfileField(array $value): ?string
    {
        if ($value === []) {
            return null;
        }

        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            throw new RuntimeException('Failed to encode SP member profile data: ' . json_last_error_msg());
        }

        return $encoded;
    }

    // -------------------------------------------------------------------------
    // buildFullName — helper to compose display name from name parts
    // -------------------------------------------------------------------------
    protected function buildFullName(array $data): string
    {
        $parts = array_filter([
            $data['first_name']  ?? null,
            $data['middle_name'] ?? null,
            $data['last_name']   ?? null,
            $data['suffix']      ?? null,
        ]);
        return implode(' ', $parts);
    }
}
