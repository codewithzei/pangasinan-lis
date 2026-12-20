<?php

require_once __DIR__ . '/../config/database.php';

/**
 * DocumentService
 *
 * Centralises all shared document-receipt logic so that both the
 * Receiving workflow (RouteDocumentController) and the Admin direct-
 * receive workflow (AdminReceiveDocumentController) call the same
 * validated code path.
 *
 * Public surface deliberately kept narrow:
 *   - validateSubmission()           – field + DB validation
 *   - validateFileUploads()          – file-array validation
 *   - receiveDocument()              – full atomic transaction
 *   - processAdditionalAttachments() – attach extra files to an existing document
 */
class DocumentService
{
    protected PDO $pdo;
    private ?bool $hasPersistentResubmissionLineage = null;

    public static function customDocumentTypeNameFromRemarks(?string $remarks): string
    {
        $remarks = (string) $remarks;
        $prefix = 'Other document type: ';
        $firstLine = explode("\n", $remarks, 2)[0];

        return str_starts_with($firstLine, $prefix)
            ? trim(substr($firstLine, strlen($prefix)))
            : '';
    }

    public static function displayDocumentTypeName(string $documentTypeName, ?string $remarks): string
    {
        if (strcasecmp(trim($documentTypeName), 'Others') !== 0) {
            return $documentTypeName;
        }

        $customName = self::customDocumentTypeNameFromRemarks($remarks);
        return $customName !== ''
            ? 'Others - ' . $customName
            : $documentTypeName;
    }

    /**
     * @param PDO|null $pdo Connection owned by the caller. Pass it whenever the
     *                      caller also opens a transaction: writing through a
     *                      second, independently-created connection would place
     *                      these rows OUTSIDE that transaction, so a rollback
     *                      would leave orphans behind and the caller's own
     *                      connection could not read the rows back inside the
     *                      transaction's REPEATABLE READ snapshot.
     *                      When omitted the service opens its own connection.
     */
    public function __construct(?PDO $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
            return;
        }

        $database = new Database();
        $this->pdo = $database->connect();
    }

    /**
     * Return the chronological action history for a document.
     */
    public function getDocumentEvents(int $documentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT de.*,
                   COALESCE(
                       NULLIF(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, '')), ''),
                       ua.username
                   ) AS performed_by_name,
                   fs.name AS from_status_name,
                   ts.name AS to_status_name
            FROM document_events de
            LEFT JOIN user_accounts ua ON ua.id = de.performed_by
            LEFT JOIN user_info ui ON ui.user_account_id = de.performed_by
            LEFT JOIN document_statuses fs ON fs.id = de.from_status_id
            LEFT JOIN document_statuses ts ON ts.id = de.to_status_id
            WHERE de.document_id = ?
            ORDER BY de.created_at ASC, de.id ASC
        ");
        $stmt->execute([$documentId]);

        return $stmt->fetchAll();
    }

    // -------------------------------------------------------------------------
    // Validation helpers
    // -------------------------------------------------------------------------

    private function getActiveLegislativeTerm(): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, name
               FROM terms
              WHERE is_active = 1
                AND is_deleted = 0
              ORDER BY id DESC
              LIMIT 1"
        );
        $stmt->execute();

        $term = $stmt->fetch(PDO::FETCH_ASSOC);
        return $term ?: null;
    }

    /**
     * Validate the fields common to every receive-document submission.
     *
     * @param  array $data  Sanitised POST fields.
     * @return string[]     Array of human-readable error messages (empty = valid).
     */
    public function validateSubmission(array $data): array
    {
        $errors = [];

        if (!$this->getActiveLegislativeTerm()) {
            $errors[] = 'An active legislative term is required before receiving documents.';
        }

        if ($data['date_received'] === '') {
            $errors[] = 'Date received is required.';
        } elseif (!$this->isValidDate($data['date_received'])) {
            $errors[] = 'Invalid date format for date received.';
        }

        if ($data['time_received'] === '') {
            $errors[] = 'Time received is required.';
        } elseif (!$this->isValidTime($data['time_received'])) {
            $errors[] = 'Invalid time format for time received.';
        }

        if ($data['subject_matter'] === '') {
            $errors[] = 'Subject matter is required.';
        } elseif (mb_strlen($data['subject_matter']) > 5000) {
            $errors[] = 'Subject matter must not exceed 5000 characters.';
        }

        if ($data['document_type_id'] <= 0) {
            $errors[] = 'Document type is required.';
        } else {
            $stmt = $this->pdo->prepare(
                "SELECT id, name FROM document_types
                  WHERE id = ? AND is_active = 1 AND is_deleted = 0 LIMIT 1"
            );
            $stmt->execute([$data['document_type_id']]);
            $documentType = $stmt->fetch();
            if (!$documentType) {
                $errors[] = 'Invalid or inactive document type selected.';
            } else {
                if (strcasecmp(trim((string) $documentType['name']), 'Others') === 0) {
                    $customDocumentTypeName = trim((string) ($data['custom_document_type_name'] ?? ''));
                    if ($customDocumentTypeName === '') {
                        $errors[] = 'Specify document type is required when Others is selected.';
                    } elseif (mb_strlen($customDocumentTypeName) > 50) {
                        $errors[] = 'Specified document type must not exceed 50 characters.';
                    }
                }
                $errors = array_merge(
                    $errors,
                    $this->validateRequiredChecklistItems(
                        (int) $data['document_type_id'],
                        $data['checklist_items'] ?? []
                    )
                );
            }
        }

        if ($data['source_type_id'] <= 0) {
            $errors[] = 'Source type is required.';
        } else {
            $stmt = $this->pdo->prepare(
                "SELECT id, name FROM source_types
                  WHERE id = ? AND is_active = 1 AND is_deleted = 0 LIMIT 1"
            );
            $stmt->execute([$data['source_type_id']]);
            $sourceType = $stmt->fetch();
            if (!$sourceType) {
                $errors[] = 'Invalid or inactive source type selected.';
            } else {
                $errors = array_merge(
                    $errors,
                    $this->validateSourceFields($sourceType['name'], $data)
                );
            }
        }

        // Motion for Reconsideration requires a reference to a finalized case.
        if ($data['document_type_id'] > 0) {
            $docTypeStmt = $this->pdo->prepare(
                "SELECT name FROM document_types WHERE id = ? AND is_active = 1 AND is_deleted = 0 LIMIT 1"
            );
            $docTypeStmt->execute([$data['document_type_id']]);
            $docTypeName = (string) ($docTypeStmt->fetchColumn() ?: '');

            if ($docTypeName === self::mfrTypeName()) {
                $refId     = (int) ($data['referenced_document_id'] ?? 0);
                $refResult = $this->validateMotionReference($refId);
                if (!$refResult['valid']) {
                    $errors[] = $refResult['error'];
                }
            }
        }

        return $errors;
    }

    /**
     * Ensure every required checklist item for the selected document type was submitted.
     *
     * @param int   $documentTypeId
     * @param mixed $submittedItems
     * @return string[]
     */
    private function validateRequiredChecklistItems(int $documentTypeId, $submittedItems): array
    {
        $selectedIds = [];
        if (is_array($submittedItems)) {
            foreach ($submittedItems as $itemId) {
                if (is_scalar($itemId) && (int) $itemId > 0) {
                    $selectedIds[(int) $itemId] = true;
                }
            }
        }

        $stmt = $this->pdo->prepare("
            SELECT c.id, c.name
            FROM checklists c
            INNER JOIN checklist_document_types cdt ON c.id = cdt.checklist_id
            WHERE cdt.document_type_id = ?
              AND cdt.is_required = 1
              AND c.is_active = 1
              AND c.is_deleted = 0
        ");
        $stmt->execute([$documentTypeId]);

        $errors = [];
        foreach ($stmt->fetchAll() as $checklist) {
            if (!isset($selectedIds[(int) $checklist['id']])) {
                $errors[] = sprintf('Checklist item "%s" is required.', $checklist['name']);
            }
        }

        return $errors;
    }

    /**
     * Validate source-type-specific fields.
     */
    public function validateSourceFields(string $sourceTypeName, array $data): array
    {
        $errors = [];
        $contactNumber = trim((string) ($data['source_contact_number'] ?? ''));

        if ($contactNumber !== '' && !preg_match('/^\d{7,15}$/', $contactNumber)) {
            $errors[] = 'Contact number must contain 7 to 15 digits only.';
        }

        switch ($sourceTypeName) {
            case 'Provincial Government Offices':
                if (empty($data['external_office_id'])) {
                    $errors[] = 'External office is required for this source type.';
                } else {
                    $stmt = $this->pdo->prepare(
                        "SELECT id FROM provincial_government_offices
                          WHERE id = ? AND is_active = 1 AND is_deleted = 0 LIMIT 1"
                    );
                    $stmt->execute([$data['external_office_id']]);
                    if (!$stmt->fetch()) {
                        $errors[] = 'Invalid provincial government office selected.';
                    }
                }
                break;

            case 'Hospital':
                if (empty($data['hospital_id'])) {
                    $errors[] = 'Hospital is required for this source type.';
                } else {
                    $stmt = $this->pdo->prepare(
                        "SELECT id FROM hospitals
                          WHERE id = ? AND is_active = 1 AND is_deleted = 0 LIMIT 1"
                    );
                    $stmt->execute([$data['hospital_id']]);
                    if (!$stmt->fetch()) {
                        $errors[] = 'Invalid hospital selected.';
                    }
                }
                break;

            case 'Agency':
                if (empty($data['source_name'])) {
                    $errors[] = 'Agency name is required for this source type.';
                }
                break;

            case 'SP Member':
                if (empty($data['sp_member_id'])) {
                    $errors[] = 'SP Member is required for this source type.';
                } else {
                    $stmt = $this->pdo->prepare(
                        "SELECT sp_member_id FROM sp_members
                          WHERE sp_member_id = ? AND is_active = 1 AND is_deleted = 0
                            AND EXISTS (
                                SELECT 1
                                FROM term_legislators tl
                                INNER JOIN terms t ON t.id = tl.term_id
                                WHERE tl.sp_member_id = sp_members.sp_member_id
                                  AND t.is_active = 1
                                  AND t.is_deleted = 0
                            )
                          LIMIT 1"
                    );
                    $stmt->execute([$data['sp_member_id']]);
                    if (!$stmt->fetch()) {
                        $errors[] = 'Select an active SP Member assigned to the active legislative term.';
                    }
                }
                break;

            case 'Client':
                if (empty($data['source_name'])) {
                    $errors[] = 'Client name is required for this source type.';
                }
                if (empty($data['municipality_id'])) {
                    $errors[] = 'Municipality / City is required for this source type.';
                } else {
                    $stmt = $this->pdo->prepare(
                        "SELECT id FROM municities
                          WHERE id = ? AND is_active = 1 AND is_deleted = 0 LIMIT 1"
                    );
                    $stmt->execute([$data['municipality_id']]);
                    if (!$stmt->fetch()) {
                        $errors[] = 'Invalid municipality selected.';
                    }
                }
                break;
        }

        return $errors;
    }

    /**
     * Validate a PHP file-upload array.
     *
     * @param  array $files          $_FILES['attachments']
     * @param  bool  $requireAtLeastOne  Set false when additional-upload is optional.
     * @return string[]
     */
    public function validateFileUploads(array $files, bool $requireAtLeastOne = true): array
    {
        $errors = [];

        $allowedMimeTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
        ];
        $allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
        $maxFileSize       = 25 * 1024 * 1024; // 25 MB

        if ($requireAtLeastOne && empty($files['name'][0])) {
            $errors[] = 'At least one attachment is required.';
            return $errors;
        }

        if (empty($files['name'][0])) {
            return $errors; // nothing submitted, caller decides if that's ok
        }

        $fileCount = count($files['name']);
        if ($fileCount > 10) {
            $errors[] = 'Maximum 10 files can be uploaded at once.';
        }

        for ($i = 0; $i < $fileCount; $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                $errors[] = "Upload error for file: {$files['name'][$i]}";
                continue;
            }

            if ($files['size'][$i] > $maxFileSize) {
                $errors[] = "File \"{$files['name'][$i]}\" exceeds the maximum size of 25 MB.";
            }

            $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExtensions, true)) {
                $errors[] = "File \"{$files['name'][$i]}\" has an invalid extension. "
                          . 'Allowed: ' . implode(', ', $allowedExtensions) . '.';
            }

            $finfo    = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $files['tmp_name'][$i]);
            finfo_close($finfo);

            if (!in_array($mimeType, $allowedMimeTypes, true)) {
                $errors[] = "File \"{$files['name'][$i]}\" has an unrecognised MIME type ({$mimeType}).";
            }
        }

        return $errors;
    }

    // -------------------------------------------------------------------------
    // Receive document (full transaction)
    // -------------------------------------------------------------------------

    /**
     * Receive and persist a new document in one atomic transaction.
     *
     * Accepts pre-sanitised field data and a PHP file-upload array.
     * Returns the new document's ID and tracking number on success.
     *
     * @param  array  $data          Sanitised POST fields (same keys as validateSubmission).
     * @param  array  $uploadedFiles $_FILES['attachments']
     * @param  int    $userId        Authenticated user performing the action.
     * @param  string $initialPhase  'ADMIN' for Receiving → Admin, 'RECEIVING' is reserved.
     * @return array{document_id: int, tracking_number: string}
     * @throws Throwable             On any DB or filesystem failure (caller must catch).
     */
    public function receiveDocument(
        array  $data,
        array  $uploadedFiles,
        int    $userId,
        string $initialPhase = 'ADMIN',
        int    $routingOptionId = 0,
        int    $communicationCategoryId = 0
    ): array {
        $this->pdo->beginTransaction();
        $storedFilePaths = [];
        $pendingFileLogs = [];

        try {
            $activeTerm = $this->getActiveLegislativeTerm();
            if (!$activeTerm) {
                throw new RuntimeException(
                    'An active legislative term is required before receiving documents.'
                );
            }
            $activeTermId = (int) $activeTerm['id'];

            $selectedTypeStmt = $this->pdo->prepare(
                'SELECT name FROM document_types WHERE id = ? AND is_active = 1 AND is_deleted = 0 LIMIT 1'
            );
            $selectedTypeStmt->execute([(int) $data['document_type_id']]);
            $selectedType = $selectedTypeStmt->fetch();
            if ($selectedType && strcasecmp(trim((string) $selectedType['name']), 'Others') === 0) {
                $customDocumentTypeName = trim((string) ($data['custom_document_type_name'] ?? ''));
                if ($customDocumentTypeName === '') {
                    throw new RuntimeException('Specify document type is required when Others is selected.');
                }
                $remarks = trim((string) ($data['remarks'] ?? ''));
                $data['remarks'] = 'Other document type: ' . $customDocumentTypeName
                    . ($remarks !== '' ? "\n" . $remarks : '');
            }

            $currentYear = (int) date('Y');
            $isResubmission = !empty($data['is_resubmission']);
            $resubmissionReference = null;

            if ($isResubmission) {
                $referenceId = (int) ($data['resubmission_reference_id'] ?? 0);
                $resubmissionReference = $this->findEligibleResubmissionDocument($referenceId, true);
                if ($resubmissionReference === null) {
                    throw new RuntimeException(
                        'The selected resubmission reference is no longer eligible. Please select another document.'
                    );
                }
                if ((int) $resubmissionReference['document_type_id'] !== (int) $data['document_type_id']) {
                    throw new RuntimeException(
                        'A resubmission must use the same document type as the latest submission in its lineage.'
                    );
                }
            }

            // 1. Tracking number (row-locked for safety)
            $trackingInfo    = $this->generateTrackingNumber($currentYear);
            $trackingNumber  = $trackingInfo['tracking_number'];
            $trackingSeq     = $trackingInfo['tracking_sequence'];

            // 2. Determine initial status and phase based on routing
            $isNoted = ($routingOptionId === 6);
            $notedStatusId = null;
            $spsecRoleId = null;

            if ($isNoted) {
                $notedStatus = $this->pdo->query(
                    "SELECT id FROM document_statuses
                      WHERE name = 'Noted' AND is_active = 1 AND is_deleted = 0 LIMIT 1"
                )->fetch();
                if (!$notedStatus) {
                    throw new RuntimeException(
                        "Document status 'Noted' not found. Please configure document statuses."
                    );
                }
                $notedStatusId = (int) $notedStatus['id'];

                $spsecRole = $this->pdo->query(
                    "SELECT id FROM roles
                      WHERE name = 'SP Secretary' AND is_active = 1 AND is_deleted = 0 LIMIT 1"
                )->fetch();
                if (!$spsecRole) {
                    throw new RuntimeException(
                        "SP Secretary role not found. Please configure roles."
                    );
                }
                $spsecRoleId = (int) $spsecRole['id'];
            } else {
                $initialStatus = $this->pdo->query(
                    "SELECT id FROM document_statuses
                      WHERE name = 'Pending' AND is_active = 1 AND is_deleted = 0 LIMIT 1"
                )->fetch();
                if (!$initialStatus) {
                    throw new RuntimeException(
                        "Initial document status 'Pending' not found. Please configure document statuses."
                    );
                }
            }

            $statusId = $isNoted ? $notedStatusId : (int) $initialStatus['id'];
            $docPhase = $isNoted ? 'ADMIN' : $initialPhase;

            // 3. Admin role (always needed for the RECEIVING → ADMIN route)
            $adminRole = $this->pdo->query(
                "SELECT id FROM roles
                  WHERE name = 'Admin' AND is_active = 1 AND is_deleted = 0 LIMIT 1"
            )->fetch();
            if (!$adminRole) {
                throw new RuntimeException(
                    "Admin role not found. Please configure roles."
                );
            }
            $adminRoleId = (int) $adminRole['id'];

            // 4. Resolve source name for SP Member
            $sourceName = $data['source_name'];
            if (!empty($data['sp_member_id'])) {
                $spStmt = $this->pdo->prepare(
                    "SELECT first_name, middle_name, last_name, suffix
                       FROM sp_members
                      WHERE sp_member_id = ? AND is_active = 1 AND is_deleted = 0
                        AND EXISTS (
                            SELECT 1
                            FROM term_legislators tl
                            INNER JOIN terms t ON t.id = tl.term_id
                            WHERE tl.sp_member_id = sp_members.sp_member_id
                              AND t.is_active = 1
                              AND t.is_deleted = 0
                        )
                      LIMIT 1"
                );
                $spStmt->execute([$data['sp_member_id']]);
                $spMember = $spStmt->fetch();
                if ($spMember) {
                    $sourceName = trim(implode(' ', array_filter([
                        $spMember['first_name'],
                        $spMember['middle_name'],
                        $spMember['last_name'],
                        $spMember['suffix'],
                    ])));
                }
            }

            // 5. Resolve the document type name. The Noted action is available
            //    for every document type, but only Communication documents
            //    require (and persist) a communication category. Every other
            //    type must not carry one — enforced here, not only in the UI.
            $docTypeCheck = $this->pdo->prepare(
                "SELECT name FROM document_types WHERE id = ? AND is_active = 1 AND is_deleted = 0 LIMIT 1"
            );
            $docTypeCheck->execute([$data['document_type_id']]);
            $docTypeName        = (string) ($docTypeCheck->fetchColumn() ?: '');
            $isCommunicationDoc = stripos($docTypeName, 'communication') !== false;

            if ($isNoted) {
                if ($isCommunicationDoc) {
                    if ($communicationCategoryId <= 0) {
                        throw new RuntimeException(
                            "A communication category is required when marking a Communication document as Noted."
                        );
                    }
                } else {
                    // Non-Communication documents do not accept a communication category.
                    $communicationCategoryId = 0;
                }
            }

            // 6. Insert document
            $insertDoc = $this->pdo->prepare("
                INSERT INTO documents (
                    tracking_year, tracking_sequence, tracking_number,
                    date_received, time_received, subject_matter, document_type_id,
                    source_type_id,
                    external_office_id, hospital_id, municipality_id,
                    source_name, source_contact_number, source_address, source_liaison_name,
                    current_status_id, current_owner_user_id, current_phase,
                    remarks, legislative_term_id, created_by, updated_by
                ) VALUES (
                    ?, ?, ?,
                    ?, ?, ?, ?,
                    ?,
                    ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?,
                    ?, ?, ?, ?
                )
            ");
            $insertDoc->execute([
                $currentYear,
                $trackingSeq,
                $trackingNumber,
                $data['date_received'],
                $data['time_received'],
                $data['subject_matter'],
                $data['document_type_id'],
                $data['source_type_id'],
                $data['external_office_id']   ?: null,
                $data['hospital_id']          ?: null,
                $data['municipality_id']      ?: null,
                $sourceName                   ?: null,
                $data['source_contact_number'] ?: null,
                $data['source_address']        ?: null,
                $data['source_liaison_name']   ?: null,
                $statusId,
                null,           // current_owner_user_id — not assigned at intake
                $docPhase,
                $data['remarks']              ?: null,
                $activeTermId,
                $userId,
                $userId,
            ]);
            $documentId = (int) $this->pdo->lastInsertId();

            // 6. Initial revision (revision 1)
            $sourceSnapshot = [
                'external_office_id'     => $data['external_office_id']    ?: null,
                'hospital_id'            => $data['hospital_id']           ?: null,
                'municipality_id'        => $data['municipality_id']       ?: null,
                'sp_member_id'           => $data['sp_member_id']          ?: null,
                'source_name'            => $sourceName,
                'source_contact_number'  => $data['source_contact_number'] ?: null,
                'source_address'         => $data['source_address']        ?: null,
                'source_liaison_name'    => $data['source_liaison_name']   ?: null,
            ];
            $insertRev = $this->pdo->prepare("
                INSERT INTO document_revisions (
                    document_id, revision_number, changed_by, phase,
                    subject_matter, document_type_id, date_received, time_received,
                    source_type_id, source_snapshot,
                    remarks, change_reason
                ) VALUES (?, 1, ?, 'RECEIVING', ?, ?, ?, ?, ?, ?, ?, 'Initial document receipt')
            ");
            $insertRev->execute([
                $documentId,
                $userId,
                $data['subject_matter'],
                $data['document_type_id'],
                $data['date_received'],
                $data['time_received'],
                $data['source_type_id'],
                json_encode($sourceSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $data['remarks'] ?: null,
            ]);

            // 7. File uploads (DB rows only — no logging inside transaction)
            if (!empty($uploadedFiles['name'][0])) {
                $storedFilePaths = $this->processFileUploads(
                    $uploadedFiles,
                    $documentId,
                    $userId,
                    'RECEIVING',
                    'RECEIVING_FILE'
                );
            }
            // Capture pending file-log entries BEFORE commit so we can flush
            // them after the transaction closes (flushFileUploadLogs is called
            // below, outside the try/catch transaction block).
            $pendingFileLogs = $this->takePendingFileLogs();

            // 7b. Motion for Reconsideration — persist the case link.
            //     The referenced_document_id was already validated in
            //     validateSubmission(); we re-fetch the document type name here
            //     inside the transaction to ensure consistency.
            $mfrReferencedDocumentId = (int) ($data['referenced_document_id'] ?? 0);
            if ($mfrReferencedDocumentId > 0 && $docTypeName === self::mfrTypeName()) {
                $this->linkMotionToCase($documentId, $mfrReferencedDocumentId, $userId);

                // Workflow event: MFR_LINKED
                $this->pdo->prepare("
                    INSERT INTO document_events (
                        document_id, event_type, phase, performed_by,
                        remarks, metadata
                    ) VALUES (?, 'MFR_LINKED', 'RECEIVING', ?, ?, ?)
                ")->execute([
                    $documentId,
                    $userId,
                    "Motion for Reconsideration linked to document ID {$mfrReferencedDocumentId}.",
                    json_encode([
                        'referenced_document_id' => $mfrReferencedDocumentId,
                        'ip_address'             => client_ip(),
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
            }

            // 7c. Persist the resubmission reference at intake. Routing is
            //     selected later by Admin; Committee routing inherits the
            //     prior proposed number in the Admin routing workflow.
            if ($isResubmission && $resubmissionReference !== null) {
                $this->linkResubmissionDocument(
                    $documentId,
                    (int) $resubmissionReference['id'],
                    $routingOptionId > 0 ? $routingOptionId : null,
                    $userId
                );

                if ($routingOptionId === 5) {
                    $this->pdo->prepare("
                        INSERT INTO plenary_document_details
                            (document_id, proposed_number, status_id, created_by, updated_by)
                        VALUES (?, ?, ?, ?, ?)
                    ")->execute([
                        $documentId,
                        $resubmissionReference['proposed_number'] ?: null,
                        $statusId,
                        $userId,
                        $userId,
                    ]);
                }
                $this->copySharedResubmissionLegislativeDetails(
                    $documentId,
                    (int) $resubmissionReference['id'],
                    $userId
                );
            }

            // 8. Determine if a non-Noted forward routing option was selected.
            //    Routing options: 3=SP Secretary, 4=Plenary, 5=Committee, 6=Noted.
            //    When Admin selects one of 3–5 during direct intake the document
            //    is already routed out — it must NOT sit in the Admin Inbox.
            $forwardRouteMap = [
                3 => ['phase' => 'SP_SECRETARY', 'role' => 'SP Secretary', 'event' => 'ROUTED_TO_SP_SECRETARY'],
                4 => ['phase' => 'PLENARY',      'role' => 'Plenary',      'event' => 'ROUTED_TO_PLENARY'],
                5 => ['phase' => 'COMMITTEE',    'role' => 'Committee',    'event' => 'ROUTED_TO_COMMITTEE'],
            ];
            $isForwardRouted = isset($forwardRouteMap[$routingOptionId]);

            // Resolve target role/phase when a forward routing option is chosen.
            $targetRoleId    = null;
            $targetPhase     = null;
            $forwardEventType = null;
            if ($isForwardRouted) {
                $map          = $forwardRouteMap[$routingOptionId];
                $targetPhase  = $map['phase'];
                $forwardEventType = $map['event'];

                $targetRoleRow = $this->pdo->prepare(
                    "SELECT id FROM roles
                      WHERE name = ? AND is_active = 1 AND is_deleted = 0 LIMIT 1"
                );
                $targetRoleRow->execute([$map['role']]);
                $targetRoleResult = $targetRoleRow->fetch();
                if (!$targetRoleResult) {
                    throw new RuntimeException("Target role '{$map['role']}' not found.");
                }
                $targetRoleId = (int) $targetRoleResult['id'];
            }

            // 8a. Route record: RECEIVING → ADMIN (always created)
            $insertRoute = $this->pdo->prepare("
                INSERT INTO document_routes (
                    document_id, from_phase, to_phase, routing_option_id,
                    routed_by, routed_to_role_id, remarks
                ) VALUES (?, 'RECEIVING', 'ADMIN', ?, ?, ?, ?)
            ");
            $insertRoute->execute([
                $documentId,
                $routingOptionId > 0 ? $routingOptionId : null,
                $userId,
                $adminRoleId,
                $data['remarks'] ?: null,
            ]);

            // 8b. When a forward routing option (SP Secretary / Plenary /
            //     Committee) is selected, immediately create the ADMIN → target
            //     route so the document appears in Admin Routed Documents and
            //     in the target role's inbox — NOT in the Admin Inbox.
            if ($isForwardRouted) {
                // Routing only creates a pending assignment. Plenary processing
                // status is selected later, after the document is opened there.
                $this->pdo->prepare("
                    UPDATE documents
                    SET current_phase         = ?,
                        current_status_id     = ?,
                        current_owner_user_id = NULL,
                        updated_by            = ?
                    WHERE id = ?
                ")->execute([$targetPhase, $statusId, $userId, $documentId]);

                // Route record: ADMIN → target phase
                $this->pdo->prepare("
                    INSERT INTO document_routes (
                        document_id, from_phase, to_phase, routing_option_id,
                        routed_by, routed_to_role_id, remarks
                    ) VALUES (?, 'ADMIN', ?, ?, ?, ?, ?)
                ")->execute([
                    $documentId,
                    $targetPhase,
                    $routingOptionId,
                    $userId,
                    $targetRoleId,
                    $data['remarks'] ?: null,
                ]);

                // Assignment for the target role (PENDING, unclaimed)
                $this->pdo->prepare("
                    INSERT INTO document_assignments (
                        document_id, assigned_to_role_id, phase,
                        assigned_by, decision, received_at,
                        accepted_by, assigned_to_user_id
                    ) VALUES (?, ?, ?, ?, 'PENDING', NOW(), NULL, NULL)
                ")->execute([$documentId, $targetRoleId, $targetPhase, $userId]);

            } elseif (!$isNoted) {
                // 9. No routing option selected — document stays in Admin Inbox
                //    as PENDING for the Admin role to process later.
                $insertAssign = $this->pdo->prepare("
                    INSERT INTO document_assignments (
                        document_id, assigned_to_role_id, phase,
                        assigned_by, decision, received_at,
                        accepted_by, assigned_to_user_id
                    ) VALUES (?, ?, 'ADMIN', ?, 'PENDING', NOW(), NULL, NULL)
                ");
                $insertAssign->execute([$documentId, $adminRoleId, $userId]);
            }

            // 10. Save checklist items (if any were selected)
            if (!empty($data['checklist_items']) && is_array($data['checklist_items'])) {
                $this->saveDocumentChecklistItems($documentId, $data['checklist_items'], $userId);
            }

            // Prepare the event INSERT statement and base metadata now,
            // before any code path that needs to insert a document_event row.
            $insertEvent = $this->pdo->prepare("
                INSERT INTO document_events (
                    document_id, event_type, phase, performed_by,
                    to_status_id, remarks, metadata
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $baseMetadata = [
                'ip_address' => client_ip(),
                'user_agent' => client_user_agent(),
            ];

            if ($isResubmission && $resubmissionReference !== null) {
                $insertEvent->execute([
                    $documentId,
                    'RESUBMISSION_LINKED',
                    'RECEIVING',
                    $userId,
                    $statusId,
                    "Resubmission linked to {$resubmissionReference['tracking_number']}: "
                        . $resubmissionReference['subject_matter'],
                    json_encode(
                        array_merge($baseMetadata, [
                            'referenced_document_id' => (int) $resubmissionReference['id'],
                            'original_document_id' => (int) $resubmissionReference['original_document_id'],
                            'version_number' => (int) $resubmissionReference['version_number'] + 1,
                            'routing_option_id' => $routingOptionId > 0 ? $routingOptionId : null,
                            'adopted_proposed_number' => $routingOptionId === 5
                                ? ($resubmissionReference['proposed_number'] ?: null)
                                : null,
                        ]),
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    ),
                ]);
            }

            // 10b. Noted routing: add ADMIN→ADMIN route, assignment, and event.
            //      Available for every document type. Communication documents
            //      persist their category; all other types persist NULL.
            if ($isNoted) {
                $notedCategoryName = $isCommunicationDoc
                    ? $this->getCommunicationCategoryName($communicationCategoryId)
                    : null;

                // Update document: current_phase=ADMIN, current_status_id=Noted
                $updateDoc = $this->pdo->prepare("
                    UPDATE documents
                    SET communication_category_id = ?,
                        current_phase             = 'ADMIN',
                        current_status_id         = ?,
                        updated_by                = ?
                    WHERE id = ?
                ");
                $updateDoc->execute([
                    $isCommunicationDoc ? $communicationCategoryId : null,
                    $notedStatusId,
                    $userId,
                    $documentId,
                ]);

                // Route record: ADMIN → ADMIN with Noted
                // This is the pattern AdminCommunicationsController queries for.
                $insertRoute2 = $this->pdo->prepare("
                    INSERT INTO document_routes (
                        document_id, from_phase, to_phase, routing_option_id,
                        routed_by, routed_to_role_id, remarks
                    ) VALUES (?, 'ADMIN', 'ADMIN', ?, ?, ?, ?)
                ");
                $insertRoute2->execute([
                    $documentId,
                    $routingOptionId,
                    $userId,
                    $adminRoleId,
                    $notedCategoryName !== null
                        ? 'Marked as Noted — Communication category: ' . $notedCategoryName
                        : 'Marked as Noted.',
                ]);

                // Assignment for Admin role — decision=NOTED
                $insertAssign2 = $this->pdo->prepare("
                    INSERT INTO document_assignments (
                        document_id, assigned_to_role_id, phase,
                        assigned_by, decision, received_at,
                        accepted_by, assigned_to_user_id
                    ) VALUES (?, ?, 'ADMIN', ?, 'NOTED', NOW(), NULL, NULL)
                ");
                $insertAssign2->execute([$documentId, $adminRoleId, $userId]);

                // Workflow event: DOCUMENT_NOTED — the single event for the
                // Noted action (the routing branch below skips Noted to avoid
                // emitting a duplicate DOCUMENT_NOTED row).
                $insertEvent->execute([
                    $documentId,
                    'DOCUMENT_NOTED',
                    'ADMIN',
                    $userId,
                    $notedStatusId,
                    $notedCategoryName !== null
                        ? 'Document marked as Noted (Communication category) by Admin during receipt'
                        : 'Document marked as Noted by Admin during receipt',
                    json_encode(
                        array_merge(
                            $baseMetadata,
                            $notedCategoryName !== null
                                ? ['communication_category_id' => $communicationCategoryId]
                                : []
                        ),
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    ),
                ]);
            }

            // Event: DOCUMENT_RECEIVED (always recorded)
            $insertEvent->execute([
                $documentId,
                'DOCUMENT_RECEIVED',
                'RECEIVING',
                $userId,
                $statusId,
                'Document received and logged',
                json_encode(
                    array_merge($baseMetadata, ['tracking_number' => $trackingNumber]),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ),
            ]);

            // Route event: ROUTED_TO_SP_SECRETARY / ROUTED_TO_PLENARY /
            //             ROUTED_TO_COMMITTEE / ROUTED_TO_ADMIN.
            //             Noted documents already recorded DOCUMENT_NOTED in
            //             step 10b, so they are excluded here to avoid a
            //             duplicate workflow event.
            if ($isForwardRouted) {
                $insertEvent->execute([
                    $documentId,
                    $forwardEventType,
                    'ADMIN',
                    $userId,
                    $statusId,
                    "Document routed directly to {$forwardRouteMap[$routingOptionId]['role']} at intake",
                    json_encode(
                        array_merge($baseMetadata, ['routed_to_role_id' => $targetRoleId]),
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    ),
                ]);
            } elseif (!$isNoted) {
                $insertEvent->execute([
                    $documentId,
                    'ROUTED_TO_ADMIN',
                    'ADMIN',
                    $userId,
                    $statusId,
                    'Document routed to Admin for processing',
                    json_encode(
                        array_merge($baseMetadata, ['routed_to_role_id' => $adminRoleId]),
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    ),
                ]);
            }

            // ----------------------------------------------------------------
            // COMMIT — all document rows are now durable.
            // Notifications, file-upload logs, and audit entries are written
            // AFTER this point so they never run inside an open transaction
            // and cannot trigger lock-wait contention on a second connection.
            // ----------------------------------------------------------------
            $this->pdo->commit();

            // Post-commit: flush deferred file-upload logs (uses _log_pdo —
            // a separate connection — so it must never run inside the main tx).
            $this->flushFileUploadLogs($pendingFileLogs);

            // Post-commit: notify appropriate users.
            try {
                if ($isNoted) {
                    // Communication documents land in Admin Communications;
                    // every other Noted document is terminal and points to the
                    // document detail page instead.
                    $this->notifyRoleUsers(
                        $adminRoleId,
                        $documentId,
                        $userId,
                        'DOCUMENT_ASSIGNED',
                        $isCommunicationDoc
                            ? "New Communication Document: {$trackingNumber}"
                            : "Document Noted: {$trackingNumber}",
                        $isCommunicationDoc
                            ? "A communication document ({$trackingNumber}) has been received and marked as Noted. It is now available in Admin Communications."
                            : "Document ({$trackingNumber}) has been received and marked as Noted.",
                        $isCommunicationDoc
                            ? BASE_URL . "/admin/communications"
                            : BASE_URL . "/admin/inbox/show?id={$documentId}"
                    );
                } elseif ($isForwardRouted) {
                    $this->notifyRoleUsers(
                        $targetRoleId,
                        $documentId,
                        $userId,
                        'DOCUMENT_ASSIGNED',
                        "New Document Assigned: {$trackingNumber}",
                        "Document {$trackingNumber} has been received and routed directly to your inbox.",
                        BASE_URL . "/" . strtolower(str_replace('_', '/', $targetPhase)) . "/inbox/show?id={$documentId}"
                    );
                } else {
                    $this->notifyRoleUsers(
                        $adminRoleId,
                        $documentId,
                        $userId,
                        'DOCUMENT_ASSIGNED',
                        "New Document Assigned: {$trackingNumber}",
                        "A new document ({$trackingNumber}) has been received and assigned to Admin for routing.",
                        BASE_URL . "/admin/inbox/show?id={$documentId}"
                    );
                }
            } catch (Throwable $notifyEx) {
                system_log('WARNING', "Notification failed after document commit: {$notifyEx->getMessage()}", [
                    'document_id'    => $documentId,
                    'tracking_number' => $trackingNumber,
                    'error_code'     => $notifyEx->getCode(),
                    'user_id'        => $userId,
                ]);
            }

            // Post-commit audit logs (safe: no open transaction).
            audit_log('CREATE', 'Document', (string) $documentId, null, [
                'tracking_number'  => $trackingNumber,
                'source_type_id'   => $data['source_type_id'],
                'document_type_id' => $data['document_type_id'],
                'subject_matter'   => mb_substr($data['subject_matter'], 0, 100),
                'routing_option'   => $isNoted ? 'Noted' : null,
            ], "Document received: {$trackingNumber}" . ($isNoted ? ' [Noted]' : ''));

            $notedDestination = $isCommunicationDoc ? 'Admin Communications' : 'Admin (Noted)';
            system_log('INFO', "Document received and routed to " . ($isNoted ? $notedDestination : 'Admin') . ": {$trackingNumber}", [
                'document_id'    => $documentId,
                'tracking_number' => $trackingNumber,
                'user_id'        => $userId,
                'routing_option' => $isNoted ? 'Noted' : null,
            ]);

            return [
                'document_id'     => $documentId,
                'tracking_number' => $trackingNumber,
            ];

        } catch (Throwable $e) {
            // Guard: only roll back if a transaction is still open.
            // If commit() already succeeded and a post-commit step threw,
            // there is nothing to roll back — calling rollBack() on a closed
            // transaction would itself throw, masking the real error.
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            // Delete any files staged to disk so no orphans are left behind.
            foreach ($storedFilePaths as $path) {
                if (file_exists($path)) {
                    @unlink($path);
                }
            }

            // Remove the upload directory if it is now empty (was created by
            // stageFileUploads but the transaction was rolled back before the
            // document row was committed, leaving an orphan directory).
            if (!empty($storedFilePaths)) {
                $uploadDir = dirname(reset($storedFilePaths));
                if (is_dir($uploadDir) && count(scandir($uploadDir)) === 2) { // only . and ..
                    @rmdir($uploadDir);
                }
            }

            throw $e;
        }
    }

    // -------------------------------------------------------------------------
    // Additional attachments for an existing document
    // -------------------------------------------------------------------------

    /**
     * Validate and attach additional files to an already-existing document.
     *
     * Must be called inside an active transaction managed by the caller.
     * After the transaction commits, the caller must retrieve pending file-upload
     * log entries with $this->docService->takePendingFileLogs() and pass them
     * to $this->docService->flushFileUploadLogs() to avoid writing to
     * audit_logs/system_logs while the transaction is still open.
     *
     * @param  array  $files      $_FILES['attachments']
     * @param  int    $documentId
     * @param  int    $userId
     * @param  string $phase      Current workflow phase.
     * @return string[]           Absolute stored file paths (for rollback cleanup).
     * @throws RuntimeException   On filesystem failure.
     */
    public function processAdditionalAttachments(
        array  $files,
        int    $documentId,
        int    $userId,
        string $phase = 'ADMIN'
    ): array {
        // Derive a phase-specific attachment_type so files are traceable by origin.
        // Each type must exist in the document_attachments.attachment_type ENUM.
        $attachmentType = match ($phase) {
            'SP_SECRETARY' => 'SPSEC_FILE',
            'COMMITTEE'    => 'COMMITTEE_FILE',
            default        => 'ADMIN_FILE',
        };
        return $this->processFileUploads($files, $documentId, $userId, $phase, $attachmentType);
    }

    // -------------------------------------------------------------------------
    // Lookup helpers (called by controllers to populate form dropdowns)
    // -------------------------------------------------------------------------

    public function getDocumentTypes(): array
    {
        return $this->pdo->query(
            "SELECT id, name, description, badge_color FROM document_types
              WHERE is_active = 1 AND is_deleted = 0 ORDER BY sort_order ASC, name ASC"
        )->fetchAll();
    }

    public function getSourceTypes(): array
    {
        return $this->pdo->query(
            "SELECT id, name FROM source_types
              WHERE is_active = 1 AND is_deleted = 0 ORDER BY sort_order ASC, name ASC"
        )->fetchAll();
    }

    public function getExternalOffices(): array
    {
        return $this->pdo->query(
            "SELECT id, name, abbreviation FROM provincial_government_offices
              WHERE is_active = 1 AND is_deleted = 0 ORDER BY name ASC"
        )->fetchAll();
    }

    public function getHospitals(): array
    {
        return $this->pdo->query(
            "SELECT id, name FROM hospitals
              WHERE is_active = 1 AND is_deleted = 0 ORDER BY name ASC"
        )->fetchAll();
    }

    public function getSpMembers(): array
    {
        return $this->pdo->query(
            "SELECT sm.sp_member_id, sm.first_name, sm.middle_name, sm.last_name,
                    sm.suffix, sm.position, sm.district_id
               FROM sp_members sm
              WHERE sm.is_active = 1 AND sm.is_deleted = 0
                AND EXISTS (
                    SELECT 1
                    FROM term_legislators tl
                    INNER JOIN terms t ON t.id = tl.term_id
                    WHERE tl.sp_member_id = sm.sp_member_id
                      AND t.is_active = 1
                      AND t.is_deleted = 0
                )
              ORDER BY sm.last_name ASC, sm.first_name ASC"
        )->fetchAll();
    }

    public function getMunicities(): array
    {
        return $this->pdo->query(
            "SELECT id, name, type FROM municities
              WHERE is_active = 1 AND is_deleted = 0 ORDER BY name ASC"
        )->fetchAll();
    }

    public function getCommunicationCategories(): array
    {
        return $this->pdo->query(
            "SELECT id, name FROM communication_categories
              WHERE is_active = 1 AND is_deleted = 0 ORDER BY sort_order ASC, name ASC"
        )->fetchAll();
    }

    /**
     * Return the routing options available for an Admin routing decision.
     *
     * Excludes Receiving Staff (id=1) and Admin (id=2) because the Admin
     * is the receiving point; those roles are not valid forward targets.
     * Returns: SP Secretary (3), Plenary (4), Committee (5), Noted (6).
     *
     * @return array  Each row: id, name, description
     */
    public function getRoutingOptions(): array
    {
        return $this->pdo->query(
            "SELECT id, name, description FROM routing_options
              WHERE id IN (3,4,5,6) AND is_active = 1 AND is_deleted = 0
              ORDER BY sort_order ASC, name ASC"
        )->fetchAll();
    }

    /**
     * Get all checklist items associated with a specific document type.
     *
     * @param  int $documentTypeId
     * @return array  Array of checklist items with their properties
     */
    public function getChecklistsByDocumentType(int $documentTypeId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT 
                c.id,
                c.name,
                c.description,
                cdt.is_required,
                cdt.sort_order,
                cdt.notes
            FROM checklists c
            INNER JOIN checklist_document_types cdt ON c.id = cdt.checklist_id
            WHERE cdt.document_type_id = ?
              AND c.is_active = 1
              AND c.is_deleted = 0
            ORDER BY cdt.sort_order ASC, c.sort_order ASC, c.name ASC
        ");
        $stmt->execute([$documentTypeId]);
        return $stmt->fetchAll();
    }

    /**
     * Save document checklist items.
     * Must be called inside an active transaction.
     *
     * @param  int   $documentId
     * @param  array $checklistItemIds  Array of checklist IDs that were selected
     * @param  int   $userId            User who is completing the checklist
     * @return void
     */
    public function saveDocumentChecklistItems(int $documentId, array $checklistItemIds, int $userId): void
    {
        if (empty($checklistItemIds)) {
            return;
        }

        $insert = $this->pdo->prepare("
            INSERT INTO document_checklist_items (
                document_id, checklist_id, is_completed, completed_by, completed_at
            ) VALUES (?, ?, 1, ?, NOW())
        ");

        foreach ($checklistItemIds as $checklistId) {
            $checklistId = (int) $checklistId;
            if ($checklistId > 0) {
                $insert->execute([$documentId, $checklistId, $userId]);
            }
        }
    }

    public function getTrackingNumberPreview(int $year): string
    {
        $stmt = $this->pdo->prepare(
            "SELECT last_sequence FROM document_tracking_sequences WHERE tracking_year = ?"
        );
        $stmt->execute([$year]);
        $row = $stmt->fetch();
        $next = $row ? ((int) $row['last_sequence']) + 1 : 1;
        return sprintf('TRK-%d-%05d', $year, $next);
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * Generate the next tracking number, row-locked to prevent duplicates.
     * Must be called inside an active transaction.
     */
    public function generateTrackingNumber(int $year): array
    {
        $this->pdo->exec(
            "INSERT INTO document_tracking_sequences (tracking_year, last_sequence)
             VALUES ({$year}, 0)
             ON DUPLICATE KEY UPDATE last_sequence = last_sequence"
        );

        $stmt = $this->pdo->prepare(
            "SELECT last_sequence FROM document_tracking_sequences
              WHERE tracking_year = ? FOR UPDATE"
        );
        $stmt->execute([$year]);
        $row = $stmt->fetch();

        $trackingSeqLast = (int) $row['last_sequence'];

        // Also check the actual max sequence from documents table to handle
        // any sync issues between the tables (e.g., manual insertions)
        $stmt2 = $this->pdo->prepare(
            "SELECT COALESCE(MAX(tracking_sequence), 0) as max_seq
               FROM documents
              WHERE tracking_year = ?"
        );
        $stmt2->execute([$year]);
        $maxRow = $stmt2->fetch();
        $docMaxSeq = (int) ($maxRow['max_seq'] ?? 0);

        // Use the higher of the two values to prevent duplicates
        $next = max($trackingSeqLast, $docMaxSeq) + 1;

        $upd = $this->pdo->prepare(
            "UPDATE document_tracking_sequences SET last_sequence = ? WHERE tracking_year = ?"
        );
        $upd->execute([$next, $year]);

        return [
            'tracking_year'     => $year,
            'tracking_sequence' => $next,
            'tracking_number'   => sprintf('TRK-%d-%05d', $year, $next),
        ];
    }

    /**
     * Move uploaded files to disk and insert document_attachments rows.
     *
     * stageFileUploads() runs BEFORE any transaction (filesystem I/O).
     * insertStagedAttachments() runs INSIDE an active transaction (DB only).
     *
     * Returns absolute stored paths for rollback cleanup.  Pending file-upload
     * log entries are discarded here; callers that need them should call
     * stageFileUploads() + insertStagedAttachments() directly and pass the
     * returned pending-log array to flushFileUploadLogs() after commit.
     *
     * @return string[]  Absolute stored paths (for rollback cleanup).
     */
    public function processFileUploads(
        array  $files,
        int    $documentId,
        int    $userId,
        string $phase,
        string $attachmentType
    ): array {
        $staged = $this->stageFileUploads($files, $documentId);
        // insertStagedAttachments now returns pending log entries.
        // Callers of processFileUploads are responsible for calling
        // flushFileUploadLogs() after their transaction commits.
        // We store them on the instance so the caller can retrieve them.
        $this->_pendingFileLogs = $this->insertStagedAttachments($staged, $documentId, $userId, $phase, $attachmentType);
        return array_column($staged, 'abs_path');
    }

    /**
     * Pending file-upload log entries queued by the last processFileUploads()
     * call.  Retrieve with takePendingFileLogs() after commit.
     */
    private array $_pendingFileLogs = [];

    /**
     * Return and clear any file-upload log entries queued by processFileUploads().
     * Call this after the transaction commits, then pass result to flushFileUploadLogs().
     *
     * @return array[]
     */
    public function takePendingFileLogs(): array
    {
        $logs = $this->_pendingFileLogs;
        $this->_pendingFileLogs = [];
        return $logs;
    }

    /**
     * STAGE ONLY — move uploaded files to disk without touching the database.
     *
     * Call this BEFORE opening a transaction to keep filesystem I/O outside
     * the lock window.  If the subsequent DB transaction fails, delete every
     * path returned in the 'abs_path' column.
     *
     * @param  array $_FILES-style upload array (name, tmp_name, error, size, …).
     * @param  int   $documentId  Used for the destination directory name.
     * @return array[] Each element: [
     *     'abs_path'      => string,  // absolute filesystem path
     *     'relative_path' => string,  // web-root-relative path for DB storage
     *     'original_name' => string,
     *     'mime_type'     => string,
     *     'file_size'     => int,
     * ]
     * @throws RuntimeException On mkdir or move failure.
     */
    public function stageFileUploads(array $files, int $documentId): array
    {
        $uploadDir = __DIR__ . '/../../public/uploads/documents/' . $documentId . '/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
            throw new RuntimeException('Failed to create upload directory.');
        }

        $staged    = [];
        $fileCount = count($files['name']);

        for ($i = 0; $i < $fileCount; $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }

            $originalName = basename($files['name'][$i]);
            $ext          = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $storedName   = 'doc_' . $documentId . '_' . uniqid('', true) . '.' . $ext;
            $absPath      = $uploadDir . $storedName;
            $relativePath = 'uploads/documents/' . $documentId . '/' . $storedName;

            if (!move_uploaded_file($files['tmp_name'][$i], $absPath)) {
                // Clean up any files already moved in this batch before throwing.
                foreach ($staged as $s) {
                    if (file_exists($s['abs_path'])) {
                        @unlink($s['abs_path']);
                    }
                }
                throw new RuntimeException("Failed to move uploaded file: {$originalName}");
            }

            $finfo    = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $absPath);
            finfo_close($finfo);

            $staged[] = [
                'abs_path'      => $absPath,
                'relative_path' => $relativePath,
                'original_name' => $originalName,
                'mime_type'     => $mimeType,
                'file_size'     => (int) filesize($absPath),
            ];
        }

        return $staged;
    }

    /**
     * Stage files under the shared Committee Report upload directory.
     * These files belong to a report container, not to an individual document.
     */
    public function stageCommitteeReportFileUploads(array $files): array
    {
        $uploadDir = __DIR__ . '/../../public/uploads/committee-reports/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
            throw new RuntimeException('Failed to create Committee Report upload directory.');
        }

        $staged = [];
        $fileCount = count($files['name'] ?? []);
        for ($i = 0; $i < $fileCount; $i++) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }

            $originalName = basename($files['name'][$i]);
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $storedName = 'committee_report_' . uniqid('', true) . '.' . $extension;
            $absolutePath = $uploadDir . $storedName;
            $relativePath = 'uploads/committee-reports/' . $storedName;

            if (!move_uploaded_file($files['tmp_name'][$i], $absolutePath)) {
                foreach ($staged as $stagedFile) {
                    if (file_exists($stagedFile['abs_path'])) {
                        @unlink($stagedFile['abs_path']);
                    }
                }
                throw new RuntimeException("Failed to move uploaded file: {$originalName}");
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $absolutePath);
            finfo_close($finfo);

            $staged[] = [
                'abs_path' => $absolutePath,
                'relative_path' => $relativePath,
                'original_name' => $originalName,
                'mime_type' => $mimeType,
                'file_size' => (int) filesize($absolutePath),
            ];
        }

        return $staged;
    }

    /** Insert staged files as attachments owned by the shared report. */
    public function insertStagedCommitteeReportAttachments(array $staged, int $reportId, int $userId): array
    {
        if ($staged === []) {
            return [];
        }

        $insert = $this->pdo->prepare("
            INSERT INTO committee_report_attachments
                (committee_report_id, uploaded_by, file_name, stored_path, mime_type, file_size)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $pendingLogs = [];

        foreach ($staged as $file) {
            $insert->execute([
                $reportId,
                $userId,
                $file['original_name'],
                $file['relative_path'],
                $file['mime_type'],
                $file['file_size'],
            ]);
            $pendingLogs[] = [
                'report_id' => $reportId,
                'file_name' => $file['original_name'],
                'file_size' => $file['file_size'],
                'mime_type' => $file['mime_type'],
                'relative_path' => $file['relative_path'],
            ];
        }

        return $pendingLogs;
    }

    /** Flush report attachment audit logs after the owning transaction commits. */
    public function flushCommitteeReportFileUploadLogs(array $pendingLogs): void
    {
        foreach ($pendingLogs as $entry) {
            log_file_upload(
                $entry['file_name'],
                $entry['file_size'],
                $entry['mime_type'],
                'CommitteeReport',
                (string) $entry['report_id'],
                $entry['relative_path']
            );
        }
    }

    /**
     * DB ONLY — insert document_attachments rows for files already on disk.
     *
     * Must be called inside an active transaction.
     * Does NOT touch the filesystem and does NOT write to audit_logs or
     * system_logs.  Logging uses a separate PDO connection (_log_pdo) which,
     * when called while the main transaction holds row-locks on documents /
     * document_assignments / document_attachments, creates a second open
     * connection that competes for those same locks — causing SQLSTATE HY000
     * error 1205 (lock wait timeout) on concurrent requests.
     *
     * Callers MUST call flushFileUploadLogs() with the returned array after
     * the main transaction has been committed.
     *
     * @param  array[] $staged      Output of stageFileUploads().
     * @param  int     $documentId
     * @param  int     $userId
     * @param  string  $phase
     * @param  string  $attachmentType
     * @return array[] Collected file-upload log entries; pass to
     *                 flushFileUploadLogs() after commit. Each entry also
     *                 carries the new document_attachments.id under
     *                 'attachment_id' so callers can link the rows without
     *                 re-reading them.
     */
    public function insertStagedAttachments(
        array  $staged,
        int    $documentId,
        int    $userId,
        string $phase,
        string $attachmentType
    ): array {
        if (empty($staged)) {
            return [];
        }

        $insert = $this->pdo->prepare("
            INSERT INTO document_attachments (
                document_id, uploaded_by, phase, file_name, stored_path,
                mime_type, file_size, attachment_type
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        // Collect log data in memory; do NOT call log_file_upload() here.
        // Writing to audit_logs/system_logs via the _log_pdo() second
        // connection while the main transaction is open causes lock contention.
        $pendingLogs = [];

        foreach ($staged as $s) {
            $insert->execute([
                $documentId,
                $userId,
                $phase,
                $s['original_name'],
                $s['relative_path'],
                $s['mime_type'],
                $s['file_size'],
                $attachmentType,
            ]);

            $pendingLogs[] = [
                'attachment_id' => (int) $this->pdo->lastInsertId(),
                'file_name'    => $s['original_name'],
                'file_size'    => $s['file_size'],
                'mime_type'    => $s['mime_type'],
                'relative_path'=> $s['relative_path'],
                'document_id'  => $documentId,
            ];
        }

        return $pendingLogs;
    }

    /**
     * Write file-upload audit/system log entries that were deferred until
     * after the main workflow transaction committed.
     *
     * Call this immediately after $pdo->commit() — never while a transaction
     * is still open.
     *
     * @param  array[] $pendingLogs  Return value of insertStagedAttachments().
     */
    public function flushFileUploadLogs(array $pendingLogs): void
    {
        foreach ($pendingLogs as $entry) {
            log_file_upload(
                $entry['file_name'],
                $entry['file_size'],
                $entry['mime_type'],
                'Document',
                (string) $entry['document_id'],
                $entry['relative_path']
            );
        }
    }

    /**
     * Send a notification to every active user in a given role.
     */
    public function notifyRoleUsers(
        int    $roleId,
        int    $documentId,
        int    $senderUserId,
        string $type,
        string $title,
        string $message,
        string $actionUrl
    ): void {
        $stmt = $this->pdo->prepare(
            "SELECT id FROM user_accounts WHERE role_id = ? AND status = 'active'"
        );
        $stmt->execute([$roleId]);
        $users = $stmt->fetchAll();

        if (empty($users)) {
            return;
        }

        $ins = $this->pdo->prepare("
            INSERT INTO notifications (
                document_id, recipient_user_id, sender_user_id, type,
                title, message, action_url, is_read
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 0)
        ");
        foreach ($users as $u) {
            $ins->execute([
                $documentId,
                $u['id'],
                $senderUserId,
                $type,
                $title,
                $message,
                $actionUrl,
            ]);
        }
    }

    /**
     * Send a notification to a specific user.
     */
    public function notifyUser(
        int    $recipientUserId,
        int    $documentId,
        int    $senderUserId,
        string $type,
        string $title,
        string $message,
        string $actionUrl
    ): void {
        $ins = $this->pdo->prepare("
            INSERT INTO notifications (
                document_id, recipient_user_id, sender_user_id, type,
                title, message, action_url, is_read
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 0)
        ");
        $ins->execute([
            $documentId,
            $recipientUserId,
            $senderUserId,
            $type,
            $title,
            $message,
            $actionUrl,
        ]);
    }

    /**
     * Get the next revision number for a document (MAX + 1).
     */
    public function nextRevisionNumber(int $documentId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(MAX(revision_number), 0) + 1 AS next_rev
               FROM document_revisions WHERE document_id = ?"
        );
        $stmt->execute([$documentId]);
        return (int) $stmt->fetch()['next_rev'];
    }

    // -------------------------------------------------------------------------
    /**
     * Get the name of a communication category by ID.
     */
    private function getCommunicationCategoryName(int $categoryId): string
    {
        $stmt = $this->pdo->prepare(
            "SELECT name FROM communication_categories
              WHERE id = ? AND is_active = 1 AND is_deleted = 0 LIMIT 1"
        );
        $stmt->execute([$categoryId]);
        $row = $stmt->fetch();
        return $row ? $row['name'] : '—';
    }

    // Small format / validation helpers
    // -------------------------------------------------------------------------

    public function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    public function isValidTime(string $time): bool
    {
        $t = DateTime::createFromFormat('H:i', $time);
        return $t && $t->format('H:i') === $time;
    }

    // =========================================================================
    // Motion for Reconsideration helpers
    // =========================================================================

    /**
     * Return the document_types.name string for "Motion for Reconsideration".
     * Centralised so only this constant needs to change if the name ever does.
     */
    public static function mfrTypeName(): string
    {
        return 'Motion for Reconsideration';
    }

    /**
     * Return the document type names that may be referenced by an MFR.
     *
     * @return string[]
     */
    public static function mfrEligibleReferenceTypeNames(): array
    {
        return ['Administrative Cases', 'Complaint'];
    }

    /**
     * Return the finalized statuses whose documents are eligible to be
     * referenced by a Motion for Reconsideration.
     *
     * Eligible = Complaint or Administrative Cases documents that have been
     * finalized by Plenary, either by status or workflow phase. The phase may
     * later change to FILED while the Plenary-finalized status is retained.
     *
     * @return array  Array of document rows with id, tracking_number,
     *                subject_matter, document_type_name, docket_number,
     *                committee_case_id, status, finalized_at
     */
    public function getEligibleCasesForMotion(string $search = ''): array
    {
        $eligibleTypeNames = self::mfrEligibleReferenceTypeNames();
        $ph = implode(',', array_fill(0, count($eligibleTypeNames), '?'));

        $search = trim($search);
        $params = $eligibleTypeNames;

        $searchClause = '';
        if ($search !== '') {
            $like = '%' . $search . '%';
            $searchClause = "
              AND (
                  d.tracking_number LIKE ?
                  OR d.subject_matter LIKE ?
                  OR cc.docket_number LIKE ?
              )";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $stmt = $this->pdo->prepare("
            SELECT
                d.id,
                d.tracking_number,
                d.subject_matter,
                dt.name             AS document_type_name,
                ds.name             AS status_name,
                d.finalized_at,
                cc.id               AS committee_case_id,
                cc.docket_number,
                cc.nature_of_case,
                cc.complainant_details,
                cc.respondents,
                cc.date_assigned
            FROM documents d
            INNER JOIN document_types    dt ON dt.id = d.document_type_id
                                           AND dt.is_deleted = 0
            INNER JOIN document_statuses ds ON ds.id = d.current_status_id
            LEFT  JOIN committee_cases   cc ON cc.document_id = d.id
            WHERE dt.name IN ({$ph})
              AND (
                  ds.name = 'Plenary Cases: Finalized'
                  OR d.current_phase = 'FINALIZED'
              )
              {$searchClause}
            ORDER BY d.tracking_number ASC
            LIMIT 50
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Return documents whose latest recorded Committee outcome is Remanded,
     * Deferred, or Withdrawn, regardless of later workflow status changes.
     */
    public function getEligibleResubmissionDocuments(string $search = '', ?int $documentId = null): array
    {
        $statusNames = ['Remanded', 'Deferred', 'Withdrawn'];
        $params = $statusNames;
        $filters = [];

        if ($documentId !== null && $documentId > 0) {
            $filters[] = 'd.id = ?';
            $params[] = $documentId;
        } elseif (trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $filters[] = '(
                d.tracking_number LIKE ?
                OR d.subject_matter LIKE ?
                OR dt.name LIKE ?
                OR pdd.proposed_number LIKE ?
            )';
            array_push($params, $like, $like, $like, $like);
        }

        $stmt = $this->pdo->prepare("
            SELECT
                d.id,
                d.document_type_id,
                d.tracking_number,
                d.subject_matter,
                d.remarks,
                dt.name AS document_type_name,
                outcome_status.name AS status_name,
                pdd.proposed_number
            FROM documents d
            INNER JOIN document_types dt ON dt.id = d.document_type_id
                                         AND dt.is_deleted = 0
            " . $this->resubmissionOutcomeJoinSql() . "
            LEFT JOIN plenary_document_details pdd ON pdd.document_id = d.id
            WHERE outcome_status.name IN (?, ?, ?)
              AND outcome_status.is_active = 1
              AND outcome_status.is_deleted = 0
              AND NOT EXISTS (
                  SELECT 1
                  FROM document_resubmission_links newer
                  WHERE newer.referenced_document_id = d.id
              )
              " . (!empty($filters) ? 'AND ' . implode(' AND ', $filters) : '') . "
            ORDER BY d.tracking_number DESC
            LIMIT 50
        ");
        $stmt->execute($params);
        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($documents as &$document) {
            $document['document_type_name'] = self::displayDocumentTypeName(
                (string) ($document['document_type_name'] ?? ''),
                $document['remarks'] ?? null
            );
        }
        unset($document);
        return $documents;
    }

    /**
     * Return the complete ordered lineage, including its original submission.
     */
    public function getResubmissionLineage(int $documentId): array
    {
        $history = $this->getRelatedResubmissions($documentId);
        return array_map(static function (array $row) use ($documentId): array {
            return [
                'document_id' => (int) $row['resubmitted_document_id'],
                'tracking_number' => $row['resubmitted_tracking_number'],
                'subject_matter' => $row['resubmitted_subject_matter'],
                'date_received' => $row['resubmitted_date_received'],
                'document_type_name' => $row['resubmitted_document_type_name'],
                'status_name' => $row['resubmitted_status'],
                'status_badge_color' => $row['resubmitted_status_badge_color'],
                'version_number' => $row['version_number'],
                'referenced_document_id' => $row['referenced_document_id'],
                'linked_at' => $row['linked_at'],
                'proposed_number' => $row['resubmitted_proposed_number'],
                'is_current' => (int) $row['resubmitted_document_id'] === $documentId,
            ];
        }, $history);
    }

    /**
     * Return the latest shared legislative fields recorded for a lineage.
     */
    public function getSharedResubmissionLegislativeDetails(int $documentId): ?array
    {
        $documentIds = array_reverse($this->getResubmissionLineageDocumentIds($documentId));
        if (empty($documentIds)) {
            return null;
        }

        $placeholders = implode(',', array_fill(0, count($documentIds), '?'));
        $stmt = $this->pdo->prepare("
            SELECT
                pdd.proposed_number,
                pdd.target_first_reading_date,
                pdd.session_type,
                pdd.additional_details,
                pdd.authors_all,
                pdd.co_authors_all
            FROM plenary_document_details pdd
            WHERE pdd.document_id IN ({$placeholders})
            ORDER BY FIELD(pdd.document_id, " . implode(',', array_map('intval', $documentIds)) . ")
            LIMIT 1
        ");
        $stmt->execute($documentIds);
        $details = $stmt->fetch(PDO::FETCH_ASSOC);
        return $details ?: null;
    }

    /**
     * Synchronize shared Plenary fields and assignments across a lineage.
     * Submission-specific status, remarks, attachments, and routes are untouched.
     */
    public function synchronizeResubmissionLegislativeDetails(
        int $documentId,
        array $details,
        array $authorIds,
        array $coAuthorIds,
        array $committeeIds,
        int $userId
    ): void {
        $documentIds = $this->getResubmissionLineageDocumentIds($documentId);
        if (empty($documentIds)) {
            throw new RuntimeException('Unable to resolve the document lineage for shared legislative data.');
        }

        if (count($documentIds) === 1) {
            return;
        }

        $updateDetails = $this->pdo->prepare("
            UPDATE plenary_document_details
            SET proposed_number = ?,
                target_first_reading_date = ?,
                session_type = ?,
                additional_details = ?,
                authors_all = ?,
                co_authors_all = ?,
                updated_by = ?
            WHERE document_id = ?
        ");
        foreach ($documentIds as $lineageDocumentId) {
            $updateDetails->execute([
                $details['proposed_number'] ?: null,
                $details['target_first_reading_date'] ?: null,
                $details['session_type'] ?: null,
                $details['additional_details'] ?: null,
                (int) ($details['authors_all'] ?? 0),
                (int) ($details['co_authors_all'] ?? 0),
                $userId,
                $lineageDocumentId,
            ]);

            if ($lineageDocumentId !== $documentId) {
                $this->pdo->prepare("DELETE FROM document_authors WHERE document_id = ?")
                    ->execute([$lineageDocumentId]);
                $this->pdo->prepare("DELETE FROM document_committees WHERE document_id = ?")
                    ->execute([$lineageDocumentId]);
            }

            $insertAuthor = $this->pdo->prepare("
                INSERT IGNORE INTO document_authors
                    (document_id, sp_member_id, author_role, sort_order)
                SELECT ?, sp_member_id, author_role, sort_order
                FROM document_authors
                WHERE document_id = ?
                ORDER BY author_role, sort_order
            ");
            if ($lineageDocumentId !== $documentId) {
                $insertAuthor->execute([$lineageDocumentId, $documentId]);
            }

            $insertCommittee = $this->pdo->prepare("
                INSERT IGNORE INTO document_committees (document_id, committee_id, assigned_by)
                SELECT ?, committee_id, assigned_by
                FROM document_committees
                WHERE document_id = ?
            ");
            if ($lineageDocumentId !== $documentId) {
                $insertCommittee->execute([$lineageDocumentId, $documentId]);
            }
        }
    }

    /**
     * Validate that the latest recorded Committee outcome is eligible for resubmission.
     *
     * @return array{valid:bool,error:string,document:array|null}
     */
    public function validateResubmissionReference(int $referencedDocumentId): array
    {
        if ($referencedDocumentId <= 0) {
            return [
                'valid' => false,
                'error' => 'Select a previous document that needs resubmission.',
                'document' => null,
            ];
        }

        $document = $this->findEligibleResubmissionDocument($referencedDocumentId);
        if ($document === null) {
            return [
                'valid' => false,
                'error' => 'The selected document has no latest Committee outcome of Remanded, Deferred, or Withdrawn.',
                'document' => null,
            ];
        }

        return ['valid' => true, 'error' => '', 'document' => $document];
    }

    /**
     * Persist the one-to-one relationship from a new resubmission to its prior document.
     */
    public function linkResubmissionDocument(
        int $resubmittedDocumentId,
        int $referencedDocumentId,
        ?int $routingOptionId,
        int $userId
    ): void {
        if ($resubmittedDocumentId <= 0 || $referencedDocumentId <= 0
            || $resubmittedDocumentId === $referencedDocumentId) {
            throw new InvalidArgumentException('A resubmission must reference a different, existing document.');
        }

        if ($this->supportsPersistentResubmissionLineage()) {
            $lineageDocumentIds = $this->getResubmissionLineageDocumentIds($referencedDocumentId);
            $originalDocumentId = $lineageDocumentIds[0] ?? $referencedDocumentId;
            $versionNumber = count($lineageDocumentIds) + 1;

            $stmt = $this->pdo->prepare("
                INSERT INTO document_resubmission_links
                    (resubmitted_document_id, referenced_document_id, original_document_id,
                     version_number, routing_option_id, linked_by)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $resubmittedDocumentId,
                $referencedDocumentId,
                $originalDocumentId,
                $versionNumber,
                $routingOptionId,
                $userId,
            ]);
            return;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO document_resubmission_links
                (resubmitted_document_id, referenced_document_id, routing_option_id, linked_by)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$resubmittedDocumentId, $referencedDocumentId, $routingOptionId, $userId]);
    }

    private function supportsPersistentResubmissionLineage(): bool
    {
        if ($this->hasPersistentResubmissionLineage !== null) {
            return $this->hasPersistentResubmissionLineage;
        }

        $columns = $this->pdo->query("
            SHOW COLUMNS FROM document_resubmission_links
        ")->fetchAll(PDO::FETCH_COLUMN);
        $this->hasPersistentResubmissionLineage =
            in_array('original_document_id', $columns, true)
            && in_array('version_number', $columns, true);

        return $this->hasPersistentResubmissionLineage;
    }

    /**
     * Copy shared legislative fields without changing the prior submission's
     * workflow status, remarks, attachments, or route history.
     */
    private function copySharedResubmissionLegislativeDetails(
        int $newDocumentId,
        int $referencedDocumentId,
        int $userId
    ): void {
        $lineageDocumentIds = $this->getResubmissionLineageDocumentIds($referencedDocumentId);
        $originalDocumentId = $lineageDocumentIds[0] ?? $referencedDocumentId;
        $stmt = $this->pdo->prepare("
            SELECT
                COALESCE(parent_pdd.proposed_number, root_pdd.proposed_number) AS proposed_number,
                COALESCE(parent_pdd.target_first_reading_date, root_pdd.target_first_reading_date)
                    AS target_first_reading_date,
                COALESCE(parent_pdd.session_type, root_pdd.session_type) AS session_type,
                COALESCE(parent_pdd.additional_details, root_pdd.additional_details) AS additional_details,
                COALESCE(parent_pdd.authors_all, root_pdd.authors_all, 0) AS authors_all,
                COALESCE(parent_pdd.co_authors_all, root_pdd.co_authors_all, 0) AS co_authors_all
            FROM documents ref
            LEFT JOIN plenary_document_details parent_pdd ON parent_pdd.document_id = ref.id
            LEFT JOIN plenary_document_details root_pdd
                ON root_pdd.document_id = ?
            WHERE ref.id = ?
            LIMIT 1
        ");
        $stmt->execute([$originalDocumentId, $referencedDocumentId]);
        $details = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($details && $details['proposed_number'] !== null) {
            $this->pdo->prepare("
                UPDATE plenary_document_details
                SET proposed_number = ?
                WHERE document_id = ?
            ")->execute([$details['proposed_number'], $newDocumentId]);
        }

        if ($details) {
            $this->pdo->prepare("
                UPDATE plenary_document_details
                SET target_first_reading_date = ?,
                    session_type = ?,
                    additional_details = ?,
                    authors_all = ?,
                    co_authors_all = ?,
                    updated_by = ?
                WHERE document_id = ?
            ")->execute([
                $details['target_first_reading_date'],
                $details['session_type'],
                $details['additional_details'],
                $details['authors_all'],
                $details['co_authors_all'],
                $userId,
                $newDocumentId,
            ]);
        }

        $copyAuthors = $this->pdo->prepare("
            INSERT IGNORE INTO document_authors
                (document_id, sp_member_id, author_role, sort_order)
            SELECT ?, sp_member_id, author_role, sort_order
            FROM document_authors
            WHERE document_id = ?
            ORDER BY author_role, sort_order
        ");
        $copyAuthors->execute([$newDocumentId, $referencedDocumentId]);

        $copyCommittees = $this->pdo->prepare("
            INSERT IGNORE INTO document_committees (document_id, committee_id, assigned_by)
            SELECT ?, committee_id, assigned_by
            FROM document_committees
            WHERE document_id = ?
        ");
        $copyCommittees->execute([$newDocumentId, $referencedDocumentId]);
    }

    /**
     * Inherit shared legislative data once a Plenary details row is created.
     */
    public function inheritResubmissionLegislativeDetails(int $documentId, int $userId): void
    {
        $stmt = $this->pdo->prepare("
            SELECT referenced_document_id
            FROM document_resubmission_links
            WHERE resubmitted_document_id = ?
            LIMIT 1
        ");
        $stmt->execute([$documentId]);
        $referencedDocumentId = (int) $stmt->fetchColumn();
        if ($referencedDocumentId > 0) {
            $this->copySharedResubmissionLegislativeDetails(
                $documentId,
                $referencedDocumentId,
                $userId
            );
        }
    }

    /**
     * Fetch an eligible previous document, optionally locking it for the receipt transaction.
     */
    private function findEligibleResubmissionDocument(int $documentId, bool $forUpdate = false): ?array
    {
        if ($documentId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare("
            SELECT
                d.id,
                d.document_type_id,
                d.tracking_number,
                d.subject_matter,
                dt.name AS document_type_name,
                outcome_status.name AS status_name,
                pdd.proposed_number
            FROM documents d
            INNER JOIN document_types dt ON dt.id = d.document_type_id
                                         AND dt.is_deleted = 0
            " . $this->resubmissionOutcomeJoinSql() . "
            LEFT JOIN plenary_document_details pdd ON pdd.document_id = d.id
            WHERE d.id = ?
              AND NOT EXISTS (
                  SELECT 1
                  FROM document_resubmission_links newer
                  WHERE newer.referenced_document_id = d.id
              )
              AND outcome_status.name IN ('Remanded', 'Deferred', 'Withdrawn')
              AND outcome_status.is_active = 1
              AND outcome_status.is_deleted = 0
            LIMIT 1" . ($forUpdate ? ' FOR UPDATE' : '')
        );
        $stmt->execute([$documentId]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($document) {
            $lineageIds = $this->getResubmissionLineageDocumentIds($documentId);
            $document['original_document_id'] = $lineageIds[0] ?? $documentId;
            $document['version_number'] = count($lineageIds);
        }
        return $document ?: null;
    }

    /**
     * Join the latest Committee hearing/case outcome status recorded in the
     * workflow event history. Later non-hearing status changes must not erase
     * the outcome that determines resubmission eligibility.
     */
    private function resubmissionOutcomeJoinSql(): string
    {
        return "
            INNER JOIN (
                SELECT outcome_event.document_id, outcome_event.to_status_id
                FROM document_events outcome_event
                INNER JOIN (
                    SELECT document_id, MAX(id) AS latest_event_id
                    FROM document_events
                    WHERE phase = 'COMMITTEE'
                      AND event_type IN (
                          'HEARING_COMPLETED',
                          'HEARING_DEFERRED',
                          'HEARING_REMANDED',
                          'HEARING_WITHDRAWN',
                          'HEARING_AGENDA_RESET',
                          'COMMITTEE_CASE_APPROVED',
                          'COMMITTEE_CASE_NOTED'
                      )
                    GROUP BY document_id
                ) latest_outcome
                    ON latest_outcome.latest_event_id = outcome_event.id
            ) committee_outcome ON committee_outcome.document_id = d.id
            INNER JOIN document_statuses outcome_status
                ON outcome_status.id = committee_outcome.to_status_id
        ";
    }

    /**
     * Server-side validation for the Motion for Reconsideration reference.
     *
     * Checks:
     *   1. The referenced_document_id is a positive integer.
     *   2. The referenced document exists.
     *   3. The referenced document's type is Complaint or Administrative Cases.
     *   4. The referenced document is finalized by Plenary, based on its
     *      status or phase (the phase may later change to FILED).
     *
     * @param  int   $referencedDocumentId
     * @return array{valid: bool, error: string, document: array|null}
     */
    public function validateMotionReference(int $referencedDocumentId): array
    {
        if ($referencedDocumentId <= 0) {
            return [
                'valid'    => false,
                'error'    => 'A reference to the original Complaint or Administrative Case is required.',
                'document' => null,
            ];
        }

        $eligibleTypeNames = self::mfrEligibleReferenceTypeNames();
        $ph = implode(',', array_fill(0, count($eligibleTypeNames), '?'));

        $stmt = $this->pdo->prepare("
            SELECT
                d.id,
                d.tracking_number,
                d.subject_matter,
                d.current_phase,
                ds.name AS status_name,
                dt.name AS document_type_name
            FROM documents d
            INNER JOIN document_types dt ON dt.id = d.document_type_id AND dt.is_deleted = 0
            INNER JOIN document_statuses ds ON ds.id = d.current_status_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $stmt->execute([$referencedDocumentId]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$doc) {
            return [
                'valid'    => false,
                'error'    => 'The selected reference document does not exist.',
                'document' => null,
            ];
        }

        if (!in_array($doc['document_type_name'], $eligibleTypeNames, true)) {
            return [
                'valid'    => false,
                'error'    => 'The selected reference document must be a Complaint or Administrative Case.',
                'document' => $doc,
            ];
        }

        if ($doc['current_phase'] !== 'FINALIZED'
            && $doc['status_name'] !== 'Plenary Cases: Finalized') {
            return [
                'valid'    => false,
                'error'    => 'The selected reference document has not been finalized by Plenary. Only finalized cases may be referenced.',
                'document' => $doc,
            ];
        }

        return [
            'valid'    => true,
            'error'    => '',
            'document' => $doc,
        ];
    }

    /**
     * Persist the motion_reconsideration_links row.
     * Must be called inside an active transaction.
     *
     * @param  int $mfrDocumentId        The newly-created MFR document ID.
     * @param  int $referencedDocumentId The finalized case being challenged.
     * @param  int $linkedBy             User ID of the receiving staff.
     * @return int                       The new link row ID.
     */
    public function linkMotionToCase(
        int $mfrDocumentId,
        int $referencedDocumentId,
        int $linkedBy
    ): int {
        $stmt = $this->pdo->prepare("
            INSERT INTO motion_reconsideration_links
                (mfr_document_id, referenced_document_id, linked_by, linked_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$mfrDocumentId, $referencedDocumentId, $linkedBy]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Retrieve the motion_reconsideration_links row for a given MFR document.
     *
     * @param  int        $mfrDocumentId
     * @return array|null
     */
    public function getMotionLink(int $mfrDocumentId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                mrl.*,
                d.id               AS ref_id,
                d.tracking_number  AS ref_tracking_number,
                d.subject_matter   AS ref_subject_matter,
                d.current_phase    AS ref_phase,
                d.finalized_at     AS ref_finalized_at,
                dt.name            AS ref_document_type_name,
                dt.badge_color     AS ref_document_type_badge_color,
                ds.name            AS ref_status,
                ds.badge_color     AS ref_status_badge_color,
                cc.id              AS ref_case_id,
                cc.docket_number   AS ref_docket_number,
                cc.docket_number   AS ref_case_number,
                cc.nature_of_case  AS ref_nature_of_case,
                cc.complainant_details AS ref_complainant_details,
                cc.respondents     AS ref_respondents,
                cc.date_assigned   AS ref_date_assigned,
                pcfr.decision      AS ref_pcfr_decision,
                pcfr.reading_date  AS ref_pcfr_reading_date,
                pca.id             AS ref_adoption_id,
                pca.resolution_number AS ref_resolution_number,
                pca.proposed_number   AS ref_proposed_number,
                pca.adopted_at        AS ref_adopted_at
            FROM motion_reconsideration_links mrl
            INNER JOIN documents        d    ON d.id    = mrl.referenced_document_id
            LEFT  JOIN document_types   dt   ON dt.id   = d.document_type_id
            LEFT  JOIN document_statuses ds  ON ds.id   = d.current_status_id
            LEFT  JOIN committee_cases  cc   ON cc.document_id = d.id
            LEFT  JOIN plenary_cases_first_reading pcfr ON pcfr.document_id = d.id
            LEFT  JOIN plenary_cases_adoptions     pca  ON pca.document_id  = d.id
            WHERE mrl.mfr_document_id = ?
            LIMIT 1
        ");
        $stmt->execute([$mfrDocumentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Retrieve all Motion for Reconsideration links for a given original case
     * document, including basic info about each MFR document.
     *
     * @param  int   $referencedDocumentId  The original case document ID.
     * @return array
     */
    public function getRelatedMotions(int $referencedDocumentId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                mrl.id              AS link_id,
                mrl.linked_at,
                mrl.mfr_document_id,
                d.tracking_number   AS mfr_tracking_number,
                d.subject_matter    AS mfr_subject_matter,
                d.date_received     AS mfr_date_received,
                d.current_phase     AS mfr_phase,
                dt.name             AS mfr_document_type_name,
                dt.badge_color      AS mfr_document_type_badge_color,
                ds.name             AS mfr_status,
                ds.badge_color      AS mfr_status_badge_color,
                mrl.outcome         AS mfr_outcome,
                mrl.outcome_remarks AS mfr_outcome_remarks,
                mrl.outcome_at      AS mfr_outcome_at,
                lb.username         AS linked_by_username
            FROM motion_reconsideration_links mrl
            INNER JOIN documents        d    ON d.id   = mrl.mfr_document_id
            LEFT  JOIN document_types   dt   ON dt.id  = d.document_type_id
            LEFT  JOIN document_statuses ds  ON ds.id  = d.current_status_id
            LEFT  JOIN user_accounts    lb   ON lb.id  = mrl.linked_by
            WHERE mrl.referenced_document_id = ?
            ORDER BY mrl.linked_at DESC, mrl.id DESC
        ");
        $stmt->execute([$referencedDocumentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retrieve the prior document linked to a resubmitted document.
     */
    public function getResubmissionReference(int $resubmittedDocumentId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                drl.*,
                ref.id              AS ref_id,
                ref.tracking_number AS ref_tracking_number,
                ref.subject_matter  AS ref_subject_matter,
                ref.date_received   AS ref_date_received,
                refpdd.proposed_number AS ref_proposed_number,
                dt.name             AS ref_document_type_name,
                dt.badge_color      AS ref_document_type_badge_color,
                ds.name             AS ref_status,
                ds.badge_color      AS ref_status_badge_color,
                ro.name             AS routing_option_name
            FROM document_resubmission_links drl
            INNER JOIN documents ref ON ref.id = drl.referenced_document_id
            LEFT JOIN document_types dt ON dt.id = ref.document_type_id
            LEFT JOIN document_statuses ds ON ds.id = ref.current_status_id
            LEFT JOIN plenary_document_details refpdd ON refpdd.document_id = ref.id
            LEFT JOIN routing_options ro ON ro.id = drl.routing_option_id
            WHERE drl.resubmitted_document_id = ?
            LIMIT 1
        ");
        $stmt->execute([$resubmittedDocumentId]);
        $reference = $stmt->fetch(PDO::FETCH_ASSOC);

        return $reference ?: null;
    }

    /**
     * Resolve all document IDs in the same resubmission chain using the
     * original parent reference, which is present before lineage migrations.
     *
     * @return int[] Original submission first, followed by its resubmissions.
     */
    public function getResubmissionLineageDocumentIds(int $documentId): array
    {
        if ($documentId <= 0) {
            return [];
        }

        $parentStmt = $this->pdo->prepare("
            SELECT referenced_document_id
            FROM document_resubmission_links
            WHERE resubmitted_document_id = ?
            LIMIT 1
        ");
        $originalDocumentId = $documentId;
        $visited = [];
        while (true) {
            if (isset($visited[$originalDocumentId])) {
                throw new RuntimeException('A cycle was found in document resubmission links.');
            }
            $visited[$originalDocumentId] = true;
            $parentStmt->execute([$originalDocumentId]);
            $parentId = (int) $parentStmt->fetchColumn();
            if ($parentId <= 0) {
                break;
            }
            $originalDocumentId = $parentId;
        }

        $links = $this->pdo->query("
            SELECT resubmitted_document_id, referenced_document_id
            FROM document_resubmission_links
            ORDER BY linked_at ASC, id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
        $childrenByParent = [];
        foreach ($links as $link) {
            $childrenByParent[(int) $link['referenced_document_id']][] =
                (int) $link['resubmitted_document_id'];
        }

        $documentIds = [$originalDocumentId];
        $seen = [$originalDocumentId => true];
        for ($index = 0; $index < count($documentIds); $index++) {
            $parentId = $documentIds[$index];
            foreach ($childrenByParent[$parentId] ?? [] as $childId) {
                if (isset($seen[$childId])) {
                    throw new RuntimeException('A cycle or duplicate branch was found in document resubmission links.');
                }
                $seen[$childId] = true;
                $documentIds[] = $childId;
            }
        }

        return $documentIds;
    }

    /**
     * Retrieve the complete submission history for a document's lineage.
     */
    public function getRelatedResubmissions(int $documentId): array
    {
        $lineageDocumentIds = $this->getResubmissionLineageDocumentIds($documentId);
        if (count($lineageDocumentIds) <= 1) {
            return [];
        }
        $originalDocumentId = $lineageDocumentIds[0];

        $lineageStmt = $this->pdo->prepare("
            SELECT
                drl.id AS link_id,
                drl.resubmitted_document_id,
                drl.referenced_document_id,
                drl.linked_at,
                d.tracking_number AS resubmitted_tracking_number,
                d.subject_matter AS resubmitted_subject_matter,
                d.date_received AS resubmitted_date_received,
                dt.name AS resubmitted_document_type_name,
                ds.name AS resubmitted_status,
                ds.badge_color AS resubmitted_status_badge_color,
                pdd.proposed_number AS resubmitted_proposed_number
            FROM document_resubmission_links drl
            INNER JOIN documents d ON d.id = drl.resubmitted_document_id
            LEFT JOIN document_types dt ON dt.id = d.document_type_id
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            LEFT JOIN plenary_document_details pdd ON pdd.document_id = d.id
            ORDER BY drl.linked_at ASC, drl.id ASC
        ");
        $lineageStmt->execute();
        $childrenByParent = [];
        foreach ($lineageStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $childrenByParent[(int) $row['referenced_document_id']][] = $row;
        }

        $rootStmt = $this->pdo->prepare("
            SELECT
                d.id AS resubmitted_document_id,
                d.tracking_number AS resubmitted_tracking_number,
                d.subject_matter AS resubmitted_subject_matter,
                d.date_received AS resubmitted_date_received,
                dt.name AS resubmitted_document_type_name,
                ds.name AS resubmitted_status,
                ds.badge_color AS resubmitted_status_badge_color,
                pdd.proposed_number AS resubmitted_proposed_number
            FROM documents d
            LEFT JOIN document_types dt ON dt.id = d.document_type_id
            LEFT JOIN document_statuses ds ON ds.id = d.current_status_id
            LEFT JOIN plenary_document_details pdd ON pdd.document_id = d.id
            WHERE d.id = ?
            LIMIT 1
        ");
        $rootStmt->execute([$originalDocumentId]);
        $root = $rootStmt->fetch(PDO::FETCH_ASSOC);
        if (!$root || empty($childrenByParent[$originalDocumentId])) {
            return [];
        }

        $history = [];
        $pending = [$originalDocumentId];
        $seenDocuments = [];
        $nextVersion = 2;
        while ($pending !== []) {
            $parentId = array_shift($pending);
            foreach ($childrenByParent[$parentId] ?? [] as $child) {
                $childId = (int) $child['resubmitted_document_id'];
                if (isset($seenDocuments[$childId])) {
                    throw new RuntimeException('A cycle or duplicate branch was found in document resubmission links.');
                }
                $seenDocuments[$childId] = true;
                $child['version_number'] = $nextVersion++;
                $child['is_current'] = $childId === $documentId;
                if (empty($child['resubmitted_proposed_number'])) {
                    $child['resubmitted_proposed_number'] = $root['resubmitted_proposed_number'];
                }
                $history[] = $child;
                $pending[] = $childId;
            }
        }

        $root['link_id'] = null;
        $root['linked_at'] = null;
        $root['referenced_document_id'] = null;
        $root['version_number'] = 1;
        $root['is_current'] = $originalDocumentId === $documentId;
        array_unshift($history, $root);

        return $history;
    }
}
