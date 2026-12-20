<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../services/DocumentService.php';

/**
 * RouteDocumentController
 *
 * Handles the Receiving workflow:
 *   GET  receiving/receive-document          → index()
 *   POST receiving/receive-document/submit   → submit()
 *   GET  receiving/receive-document/get-checklists → getChecklistsByDocumentType()
 *
 * All document-persistence logic is delegated to DocumentService so that
 * no transaction, file-upload, or validation code is duplicated here.
 * This eliminates the MySQL lock-wait timeout (error 1205) that occurred
 * when the old processFileUploads() called log_file_upload() — which
 * writes through a second PDO connection — while the main document
 * transaction was still open.
 */
class RouteDocumentController
{
    protected DocumentService $docService;

    public function __construct()
    {
        $this->docService = new DocumentService();
    }

    // =========================================================================
    // GET  receiving/receive-document
    // =========================================================================

    public function index(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in.');
            redirect('login');
        }

        $currentYear           = (int) date('Y');
        $trackingNumberPreview = $this->docService->getTrackingNumberPreview($currentYear);

        $documentTypes   = $this->docService->getDocumentTypes();
        $sourceTypes     = $this->docService->getSourceTypes();
        $externalOffices = $this->docService->getExternalOffices();
        $hospitals       = $this->docService->getHospitals();
        $spMembers       = $this->docService->getSpMembers();
        $municities      = $this->docService->getMunicities();

        // Determine which document type IDs trigger the MFR reference field.
        $mfrTypeNames = [];
        foreach ($documentTypes as $dt) {
            if ($dt['name'] === DocumentService::mfrTypeName()) {
                $mfrTypeNames[] = (int) $dt['id'];
            }
        }

        $pageTitle    = 'Receive Document';
        $pageSubtitle = 'Receive and route incoming documents to Admin';

        $viewDir = __DIR__ . '/../../../resources/views/receiving/receive-document';
        if (!is_dir($viewDir)) {
            mkdir($viewDir, 0777, true);
        }
        require $viewDir . '/index.php';
    }

    // =========================================================================
    // POST  receiving/receive-document/submit
    // =========================================================================

    public function submit(): void
    {
        $userId = auth_id();
        if ($userId === null) {
            flash_set('error', 'You must be logged in to submit documents.');
            redirect('receiving/receive-document');
        }

        // ------------------------------------------------------------------
        // 1. Collect and sanitise POST fields
        // ------------------------------------------------------------------
        $data = [
            'date_received'         => trim($_POST['date_received']         ?? ''),
            'time_received'         => trim($_POST['time_received']         ?? ''),
            'subject_matter'        => trim($_POST['subject_matter']        ?? ''),
            'document_type_id'      => (int) ($_POST['document_type_id']   ?? 0),
            'custom_document_type_name' => trim($_POST['custom_document_type_name'] ?? ''),
            'source_type_id'        => (int) ($_POST['source_type_id']     ?? 0),
            'remarks'               => trim($_POST['remarks']               ?? ''),
            'external_office_id'    => !empty($_POST['external_office_id'])  ? (int) $_POST['external_office_id']  : null,
            'hospital_id'           => !empty($_POST['hospital_id'])          ? (int) $_POST['hospital_id']          : null,
            'municipality_id'       => !empty($_POST['municipality_id'])      ? (int) $_POST['municipality_id']      : null,
            'sp_member_id'          => !empty($_POST['sp_member_id'])         ? (int) $_POST['sp_member_id']         : null,
            'source_name'           => trim($_POST['source_name']             ?? ''),
            'source_contact_number' => trim($_POST['source_contact_number']   ?? ''),
            'source_address'        => trim($_POST['source_address']          ?? ''),
            'source_liaison_name'   => trim($_POST['source_liaison_name']     ?? ''),
            // Motion for Reconsideration: reference to the original case.
            'referenced_document_id' => !empty($_POST['referenced_document_id'])
                ? (int) $_POST['referenced_document_id']
                : 0,
            'is_resubmission' => ($_POST['is_resubmission'] ?? '') === '1',
            'resubmission_reference_id' => !empty($_POST['resubmission_reference_id'])
                ? (int) $_POST['resubmission_reference_id']
                : 0,
        ];

        // Include checklist items inside $data so DocumentService can persist them.
        if (!empty($_POST['checklist_items']) && is_array($_POST['checklist_items'])) {
            $data['checklist_items'] = array_map('intval', $_POST['checklist_items']);
        }

        // ------------------------------------------------------------------
        // 2. Preserve form values for error repopulation before any redirect
        // ------------------------------------------------------------------
        old_set($_POST);

        $referenceResult = null;
        if ($data['is_resubmission'] && $data['resubmission_reference_id'] > 0) {
            $referenceResult = $this->docService->validateResubmissionReference(
                $data['resubmission_reference_id']
            );
            if ($referenceResult['valid']) {
                $data['document_type_id'] = (int) $referenceResult['document']['document_type_id'];
            }
        }

        // ------------------------------------------------------------------
        // 3. Validate fields
        // ------------------------------------------------------------------
        $errors = $this->docService->validateSubmission($data);
        if ($data['is_resubmission']) {
            if ($data['resubmission_reference_id'] <= 0) {
                $errors[] = 'Select a previous document that needs resubmission.';
            } elseif ($referenceResult === null || !$referenceResult['valid']) {
                $errors[] = $referenceResult['error'] ?? 'The selected resubmission reference is not eligible.';
            }
        } else {
            $data['resubmission_reference_id'] = 0;
        }

        // ------------------------------------------------------------------
        // 4. Validate file uploads (at least one required)
        // ------------------------------------------------------------------
        $uploadedFiles = $_FILES['attachments'] ?? [];
        $fileErrors    = $this->docService->validateFileUploads($uploadedFiles, true);
        $errors        = array_merge($errors, $fileErrors);

        if (!empty($errors)) {
            flash_set('errors', $errors);
            redirect('receiving/receive-document');
        }

        // ------------------------------------------------------------------
        // 5. Delegate the full atomic transaction to DocumentService
        //
        //    DocumentService::receiveDocument() owns:
        //      - tracking number generation (row-locked)
        //      - document + revision insert
        //      - file staging (filesystem) + attachment rows (DB)
        //      - checklist item persistence
        //      - RECEIVING→ADMIN route record
        //      - Admin inbox assignment
        //      - DOCUMENT_RECEIVED / ROUTED_TO_ADMIN workflow events
        //      - commit
        //      - post-commit: file-upload log flush (separate PDO connection,
        //        must never run inside the main transaction)
        //      - post-commit: Admin user notifications
        //      - post-commit: audit_log + system_log
        //      - rollback + staged-file cleanup on any failure
        // ------------------------------------------------------------------
        try {
            $result = $this->docService->receiveDocument(
                $data,
                $uploadedFiles,
                $userId,
                'ADMIN'
            );

            old_clear();
            flash_set(
                'success',
                "Document {$result['tracking_number']} successfully received and routed to Admin."
            );
            redirect('receiving/receive-document');

        } catch (Throwable $e) {
            system_log('ERROR', 'Document submission failed', [
                'error'      => $e->getMessage(),
                'error_code' => $e->getCode(),
                'user_id'    => $userId,
                'trace'      => $e->getTraceAsString(),
            ]);

            // Provide more specific error message based on the exception
            $errorMessage = 'Failed to submit document. Please try again.';
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $errorMessage = 'Failed to submit document due to a tracking number conflict. Please try again.';
            } elseif (strpos($e->getMessage(), 'constraint') !== false) {
                $errorMessage = 'Failed to submit document due to a data validation error. Please check your inputs and try again.';
            } elseif (strpos($e->getMessage(), 'move_uploaded_file') !== false) {
                $errorMessage = 'Failed to upload file. Please check file permissions and try again.';
            }

            flash_set('error', $errorMessage);
            redirect('receiving/receive-document');
        }
    }

    // =========================================================================
    // GET  receiving/receive-document/get-checklists  (AJAX)
    // =========================================================================

    public function getChecklistsByDocumentType(): void
    {
        header('Content-Type: application/json');

        if (empty($_GET['document_type_id'])) {
            echo json_encode(['success' => false, 'checklists' => []]);
            exit;
        }

        $documentTypeId = (int) $_GET['document_type_id'];

        try {
            $checklists = $this->docService->getChecklistsByDocumentType($documentTypeId);
            echo json_encode(['success' => true, 'checklists' => $checklists]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'checklists' => [], 'error' => 'Failed to fetch checklists']);
        }
        exit;
    }

    // =========================================================================
    // GET  receiving/receive-document/get-eligible-cases  (AJAX)
    // Returns Complaint / Administrative Cases documents finalized by Plenary,
    // eligible for referencing by a Motion for Reconsideration.
    // =========================================================================

    public function getEligibleCasesForMotion(): void
    {
        header('Content-Type: application/json');

        $userId = auth_id();
        if ($userId === null) {
            echo json_encode(['success' => false, 'cases' => [], 'error' => 'Unauthorized']);
            exit;
        }

        try {
            $search = trim((string) ($_GET['q'] ?? ''));
            $cases  = $this->docService->getEligibleCasesForMotion($search);
            echo json_encode(['success' => true, 'cases' => $cases]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'cases' => [], 'error' => 'Failed to fetch eligible cases']);
        }
        exit;
    }

    // =========================================================================
    // GET  receiving/receive-document/get-resubmission-references  (AJAX)
    // =========================================================================

    public function getResubmissionReferences(): void
    {
        header('Content-Type: application/json');

        if (auth_id() === null) {
            echo json_encode(['success' => false, 'documents' => [], 'error' => 'Unauthorized']);
            exit;
        }

        try {
            $search = trim((string) ($_GET['q'] ?? ''));
            $documentId = isset($_GET['id']) ? (int) $_GET['id'] : null;
            $documents = $this->docService->getEligibleResubmissionDocuments($search, $documentId);
            echo json_encode(['success' => true, 'documents' => $documents]);
        } catch (Throwable $e) {
            system_log('ERROR', 'Failed to fetch resubmission reference documents', [
                'error' => $e->getMessage(),
                'user_id' => auth_id(),
            ]);
            echo json_encode(['success' => false, 'documents' => [], 'error' => 'Failed to fetch reference documents']);
        }
        exit;
    }
}
