<?php

$root = dirname(__DIR__);
$view = (string) file_get_contents($root . '/resources/views/master/documents/edit.php');
$controller = (string) file_get_contents($root . '/app/controllers/Master/DocumentRegistryController.php');

$checks = [
    'legislative file forms accept file uploads and show linked attachment metadata' => str_contains($view, 'enctype="multipart/form-data"')
        && str_contains($controller, 'SELECT id, file_name AS name, stored_path, file_size, mime_type, attachment_type')
        && str_contains($view, 'data-existing-attachment-link')
        && str_contains($view, 'name="files[<?= $h($field) ?>]"'),
    'existing file can be removed and a replacement selected' => str_contains($view, 'data-remove-attachment')
        && str_contains($view, "attachmentId.value = '';")
        && str_contains($view, 'data-attachment-file')
        && str_contains($view, '<span data-file-action><?= $existingAttachment ? \'Replace file\' : \'Add file\' ?></span>')
        && str_contains($view, 'data-existing-attachment-link')
        && str_contains($view, 'bg-gray-50 p-3'),
    'existing file remains selected when no replacement is uploaded' => str_contains($view, 'value="<?= $h($value) ?>" data-attachment-id')
        && str_contains($view, 'Leave blank to keep the current file')
        && str_contains($controller, 'if ($uploadError === UPLOAD_ERR_NO_FILE)'),
    'compliance file is shown and required only for an unfavorable opinion' => str_contains($view, 'data-compliance-file-field')
        && str_contains($view, 'strtoupper((string)($record[\'opinion_type\'] ?? \'\')) === \'UNFAVORABLE\'')
        && str_contains($view, 'select.value === \'UNFAVORABLE\'')
        && str_contains($controller, 'An Unfavorable opinion must have a compliance file.')
        && str_contains($controller, 'A compliance file can only be uploaded for an Unfavorable opinion.'),
    'favorable opinions clear compliance links while retaining attachment records' => str_contains($controller, '$opinionType === \'FAVORABLE\'')
        && str_contains($controller, 'DELETE FROM committee_endorsement_submission_files')
        && str_contains($controller, '$newValues[\'compliance_submission_files\'] = [];')
        && !str_contains($controller, 'DELETE FROM document_attachments'),
    'replacement files are saved as document attachments and linked to the submission' => str_contains($controller, 'stageRelatedAttachment(')
        && str_contains($controller, 'INSERT INTO document_attachments')
        && str_contains($controller, 'UPDATE committee_endorsement_submission_files')
        && str_contains($controller, 'DELETE FROM committee_endorsement_submission_files'),
    'existing file references must belong to this document and match their attachment type' => str_contains($controller, 'SELECT attachment_type FROM document_attachments WHERE id = ? AND document_id = ? LIMIT 1')
        && str_contains($controller, '$expectedType = $fileFields[$field]'),
    'opinion file remains required unless a replacement upload is submitted' => str_contains($controller, '$column[\'Null\'] === \'YES\'')
        && str_contains($controller, 'elseif ($value === \'\' && isset($uploads[$field]))')
        && str_contains($view, 'data-required="<?= $requiresUpload ? \'1\' : \'0\' ?>"'),
    'legislative correction groups load expanded and form controls expose required fields' => str_contains($view, '<details open class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">')
        && str_contains($view, 'data-required="<?= $requiresUpload ? \'1\' : \'0\' ?>"')
        && str_contains($view, 'Only the corrected fields are saved and logged.'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Master document legislative file editing: OK\n");
