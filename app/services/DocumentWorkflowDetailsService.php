<?php

class DocumentWorkflowDetailsService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function fetch(int $documentId): array
    {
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
            SELECT pr.reading_number, pr.action, pr.reading_date, pr.remarks,
                   'Plenary Reading' AS remark_source,
                   COALESCE(
                       NULLIF(TRIM(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, ''))), ''),
                       ua.username
                   ) AS remark_author
            FROM plenary_readings pr
            LEFT JOIN user_accounts ua ON ua.id = pr.performed_by
            LEFT JOIN user_info ui ON ui.user_account_id = ua.id
            WHERE pr.document_id = ?

            UNION ALL

            SELECT 1 AS reading_number, pcfr.decision AS action, pcfr.reading_date, pcfr.remarks,
                   'Plenary Communication First Reading' AS remark_source,
                   COALESCE(
                       NULLIF(TRIM(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, ''))), ''),
                       ua.username
                   ) AS remark_author
            FROM plenary_comm_first_reading pcfr
            LEFT JOIN user_accounts ua ON ua.id = pcfr.performed_by
            LEFT JOIN user_info ui ON ui.user_account_id = ua.id
            WHERE pcfr.document_id = ?

            UNION ALL

            SELECT 1 AS reading_number, pcfr.decision AS action, pcfr.reading_date, pcfr.remarks,
                   'Plenary Cases First Reading' AS remark_source,
                   COALESCE(
                       NULLIF(TRIM(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, ''))), ''),
                       ua.username
                   ) AS remark_author
            FROM plenary_cases_first_reading pcfr
            LEFT JOIN user_accounts ua ON ua.id = pcfr.performed_by
            LEFT JOIN user_info ui ON ui.user_account_id = ua.id
            WHERE pcfr.document_id = ?

            ORDER BY reading_number ASC, reading_date ASC
        ");
        $plenaryReadingsStmt->execute([$documentId, $documentId, $documentId]);
        $plenaryReadings = $plenaryReadingsStmt->fetchAll(PDO::FETCH_ASSOC);

        $committeeHearingsStmt = $this->pdo->prepare("
            SELECT ch.*, a.agenda_number, a.agenda_date, a.agenda_time, a.venue,
                   COALESCE(
                       NULLIF(TRIM(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, ''))), ''),
                       ua.username
                   ) AS remark_author
            FROM committee_hearings ch
            LEFT JOIN agendas a ON a.id = ch.agenda_id
            LEFT JOIN user_accounts ua ON ua.id = ch.performed_by
            LEFT JOIN user_info ui ON ui.user_account_id = ua.id
            WHERE ch.document_id = ?
            ORDER BY ch.performed_at DESC, ch.id DESC
        ");
        $committeeHearingsStmt->execute([$documentId]);
        $committeeHearings = $committeeHearingsStmt->fetchAll(PDO::FETCH_ASSOC);

        $committeeCaseStmt = $this->pdo->prepare("
            SELECT cc.*, assigned.username AS assigned_by_username,
                   COALESCE(
                       NULLIF(TRIM(CONCAT_WS(' ', NULLIF(finalizer_info.first_name, ''), NULLIF(finalizer_info.last_name, ''))), ''),
                       finalizer.username
                   ) AS outcome_remark_author
            FROM committee_cases cc
            LEFT JOIN user_accounts assigned ON assigned.id = cc.assigned_by
            LEFT JOIN user_accounts finalizer ON finalizer.id = cc.finalized_by
            LEFT JOIN user_info finalizer_info ON finalizer_info.user_account_id = finalizer.id
            WHERE cc.document_id = ?
            LIMIT 1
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
                   es.opinion_type, es.remarks AS submission_remarks,
                   COALESCE(
                       NULLIF(TRIM(CONCAT_WS(' ', NULLIF(submitter_info.first_name, ''), NULLIF(submitter_info.last_name, ''))), ''),
                       submitter.username
                   ) AS submission_remark_author
            FROM committee_cycle_endorsements e
            INNER JOIN committee_cycles cy ON cy.id = e.cycle_id
            LEFT JOIN opinion_offices oo ON oo.id = e.opinion_office_id
            LEFT JOIN opinion_statuses os ON os.id = e.opinion_status_id
            LEFT JOIN committee_endorsement_submissions es ON es.endorsement_id = e.id
            LEFT JOIN user_accounts submitter ON submitter.id = es.submitted_by
            LEFT JOIN user_info submitter_info ON submitter_info.user_account_id = submitter.id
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
            SELECT cca.action_type, cca.action_date, cca.description, cca.notes, cca.id,
                   COALESCE(
                       NULLIF(TRIM(CONCAT_WS(' ', NULLIF(ui.first_name, ''), NULLIF(ui.last_name, ''))), ''),
                       ua.username
                   ) AS notes_author
            FROM committee_case_actions cca
            INNER JOIN committee_cases cc ON cc.id = cca.case_id
            LEFT JOIN user_accounts ua ON ua.id = cca.created_by
            LEFT JOIN user_info ui ON ui.user_account_id = ua.id
            WHERE cc.document_id = ?
            ORDER BY cca.action_date ASC, cca.id ASC
        ");
        $committeeCaseActionsStmt->execute([$documentId]);
        $committeeCaseActions = $committeeCaseActionsStmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'plenaryDetails' => $plenaryDetails,
            'plenaryReadings' => $plenaryReadings,
            'committeeHearings' => $committeeHearings,
            'committeeCase' => $committeeCase,
            'committeeCommunication' => $committeeCommunication,
            'committeeReports' => $committeeReports,
            'committeeEndorsements' => $committeeEndorsements,
            'committeeEndorsementFiles' => $committeeEndorsementFiles,
            'committeeCaseActions' => $committeeCaseActions,
        ];
    }
}
