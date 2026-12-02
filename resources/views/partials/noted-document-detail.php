<?php
$notedDocumentOfficeLabel = $notedDocumentOfficeLabel ?? 'SP Secretary';
$document = $document ?? [];
$attachments = $attachments ?? [];
$assignments = $assignments ?? [];
$checklistItems = $checklistItems ?? [];
$backUrl = $backUrl ?? BASE_URL . '/spsec/noted-documents';
$phaseLabels = [
    'RECEIVING' => 'Receiving',
    'ADMIN' => 'Admin',
    'SP_SECRETARY' => 'SP Secretary',
    'PLENARY' => 'Plenary',
    'COMMITTEE' => 'Committee',
    'FINALIZED' => 'Finalized',
    'FILED' => 'Filed',
];
$statusColor = $document['status_badge_color'] ?? '#6B7280';
$documentTypeColor = $document['document_type_badge_color'] ?? '#2563EB';
$phaseLabel = $phaseLabels[$document['current_phase'] ?? ''] ?? ($document['current_phase'] ?? '—');
?>

<div class="detail-page space-y-6">
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-5 px-5 py-6 sm:flex-row sm:items-center sm:px-8 sm:py-7">
            <a href="<?= htmlspecialchars($backUrl) ?>"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
               aria-label="Back to Noted Documents">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100"><?= htmlspecialchars(strtoupper($notedDocumentOfficeLabel)) ?> · NOTED DOCUMENT</p>
                <h1 class="mt-1 break-words text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    <?= htmlspecialchars($document['tracking_number'] ?? 'Document Details') ?>
                </h1>
                <p class="mt-2 text-sm text-blue-100">Read-only record of a document marked as Noted.</p>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="flex min-w-0 flex-col gap-6 lg:col-span-2">

    <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
        <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Document Information</h2>
                <p class="mt-1 text-sm text-gray-500">Details captured in the document registry.</p>
            </div>
            <?php if (!empty($document['status'])): ?>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                      style="background-color: <?= htmlspecialchars($statusColor) ?>1a; color: <?= htmlspecialchars($statusColor) ?>;">
                    <span class="h-1.5 w-1.5 rounded-full" style="background-color: <?= htmlspecialchars($statusColor) ?>;"></span>
                    <?= htmlspecialchars($document['status']) ?>
                </span>
            <?php endif; ?>
        </div>

        <dl class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Tracking Number</dt>
                <dd class="mt-1 break-words text-sm font-medium text-gray-900"><?= htmlspecialchars($document['tracking_number'] ?? '—') ?></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Document Type</dt>
                <dd class="mt-1">
                    <span class="inline-flex max-w-full break-words rounded-full px-2.5 py-1 text-xs font-semibold"
                          style="background-color: <?= htmlspecialchars($documentTypeColor) ?>1a; color: <?= htmlspecialchars($documentTypeColor) ?>;">
                        <?= htmlspecialchars($document['document_type_name'] ?? '—') ?>
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Date &amp; Time Received</dt>
                <dd class="mt-1 text-sm text-gray-800">
                    <?= !empty($document['date_received']) ? htmlspecialchars(date('F j, Y', strtotime($document['date_received']))) : '—' ?>
                    <?php if (!empty($document['time_received'])): ?>
                        <span class="text-gray-500">at <?= htmlspecialchars(date('g:i A', strtotime($document['time_received']))) ?></span>
                    <?php endif; ?>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Current Phase</dt>
                <dd class="mt-1">
                    <span class="mt-1 inline-flex items-center rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-700">
                        <?= htmlspecialchars($phaseLabel) ?>
                    </span>
                </dd>
            </div>
            <?php if (!empty($document['communication_category_name'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Communication Category</dt>
                    <dd class="mt-1 text-sm text-gray-800"><?= htmlspecialchars($document['communication_category_name']) ?></dd>
                </div>
            <?php endif; ?>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Date Noted</dt>
                <dd class="mt-1 text-sm text-gray-800">
                    <?= !empty($document['noted_at']) ? htmlspecialchars(date('F j, Y g:i A', strtotime($document['noted_at']))) : '—' ?>
                </dd>
            </div>
            <?php if (!empty($document['noted_by_username'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Marked as Noted By</dt>
                    <dd class="mt-1 break-words text-sm text-gray-800"><?= htmlspecialchars($document['noted_by_username']) ?></dd>
                </div>
            <?php endif; ?>
        </dl>

        <div class="mt-5 border-t border-gray-100 pt-4">
            <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Subject Matter</dt>
            <dd class="mt-1 whitespace-pre-wrap break-words text-sm leading-relaxed text-gray-800"><?= escape_trimmed_text($document['subject_matter'] ?? '—') ?></dd>
        </div>

        <?php if (!empty($document['remarks'])): ?>
            <div class="mt-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Remarks / Notes</dt>
                <dd class="mt-1 whitespace-pre-wrap break-words text-sm italic text-gray-700">&ldquo;<?= escape_trimmed_text($document['remarks']) ?>&rdquo;</dd>
            </div>
        <?php endif; ?>
        <?php if (!empty($document['noted_remarks'])): ?>
            <div class="mt-4">
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Noted Remarks</dt>
                <dd class="mt-1 whitespace-pre-wrap break-words text-sm italic text-gray-700">&ldquo;<?= escape_trimmed_text($document['noted_remarks']) ?>&rdquo;</dd>
                <?php if (!empty($document['noted_by_username'])): ?>
                    <p class="mt-1 text-xs text-gray-500">From <?= htmlspecialchars($notedDocumentOfficeLabel) ?> · By <?= htmlspecialchars($document['noted_by_username']) ?></p>
                <?php else: ?>
                    <p class="mt-1 text-xs text-gray-500">From <?= htmlspecialchars($notedDocumentOfficeLabel) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
        <h2 class="text-lg font-semibold text-gray-900">Source Information</h2>
        <dl class="mt-5 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Source Type</dt>
                <dd class="mt-1 text-sm text-gray-800"><?= htmlspecialchars($document['source_type'] ?? '—') ?></dd>
            </div>
            <?php if (!empty($document['external_office_name'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Provincial Government Office</dt>
                    <dd class="mt-1 text-sm text-gray-800">
                        <?= htmlspecialchars($document['external_office_name']) ?>
                        <?php if (!empty($document['external_office_abbr'])): ?>
                            <span class="text-gray-500">(<?= htmlspecialchars($document['external_office_abbr']) ?>)</span>
                        <?php endif; ?>
                    </dd>
                </div>
            <?php endif; ?>
            <?php if (!empty($document['hospital_name'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Hospital</dt>
                    <dd class="mt-1 text-sm text-gray-800"><?= htmlspecialchars($document['hospital_name']) ?></dd>
                </div>
            <?php endif; ?>
            <?php if (!empty($document['municipality_name'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Municipality / City</dt>
                    <dd class="mt-1 text-sm text-gray-800">
                        <?= htmlspecialchars($document['municipality_name']) ?>
                        <?php if (($document['municipality_type'] ?? '') === 'City'): ?> <span class="text-gray-500">(City)</span><?php endif; ?>
                    </dd>
                </div>
            <?php endif; ?>
            <?php if (!empty($document['source_name'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Source Name</dt>
                    <dd class="mt-1 text-sm text-gray-800"><?= htmlspecialchars($document['source_name']) ?></dd>
                </div>
            <?php endif; ?>
            <?php if (!empty($document['source_contact_number'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Contact Number</dt>
                    <dd class="mt-1 text-sm text-gray-800"><?= htmlspecialchars($document['source_contact_number']) ?></dd>
                </div>
            <?php endif; ?>
            <?php if (!empty($document['source_liaison_name'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Liaison / Contact Person</dt>
                    <dd class="mt-1 text-sm text-gray-800"><?= htmlspecialchars($document['source_liaison_name']) ?></dd>
                </div>
            <?php endif; ?>
            <?php if (!empty($document['source_address'])): ?>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Address</dt>
                    <dd class="mt-1 whitespace-pre-wrap break-words text-sm text-gray-800"><?= escape_trimmed_text($document['source_address']) ?></dd>
                </div>
            <?php endif; ?>
        </dl>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-gray-900">Attachments</h2>
            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-600"><?= count($attachments) ?></span>
        </div>
        <?php if (!$attachments): ?>
            <p class="text-sm text-gray-500">No attachments for this document.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($attachments as $attachment): ?>
                    <?php
                    $attachmentUrl = BASE_URL . '/public/' . ltrim((string) ($attachment['stored_path'] ?? ''), '/');
                    $attachmentName = (string) ($attachment['file_name'] ?? 'Attachment');
                    ?>
                    <div class="flex flex-col gap-3 rounded-xl border border-gray-100 bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="break-words text-sm font-medium text-gray-800"><?= htmlspecialchars($attachmentName) ?></p>
                            <p class="mt-1 text-xs text-gray-500">
                                <?= htmlspecialchars(number_format(((int) ($attachment['file_size'] ?? 0)) / 1024, 1)) ?> KB
                                &middot; <?= htmlspecialchars($attachment['phase'] ?? '—') ?>
                                <?php if (!empty($attachment['uploaded_by_username'])): ?>
                                    &middot; <?= htmlspecialchars($attachment['uploaded_by_username']) ?>
                                <?php endif; ?>
                                <?php if (!empty($attachment['created_at'])): ?>
                                    &middot; <?= htmlspecialchars(date('M j, Y g:i A', strtotime($attachment['created_at']))) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="flex shrink-0">
                            <a href="<?= htmlspecialchars($attachmentUrl) ?>"
                               data-attachment-preview
                               data-preview-url="<?= htmlspecialchars($attachmentUrl) ?>"
                               data-preview-name="<?= htmlspecialchars($attachmentName) ?>"
                               data-download-url="<?= htmlspecialchars($attachmentUrl) ?>"
                               class="inline-flex justify-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50 hover:border-primary hover:text-primary">
                                Preview
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php
    $documentActionTimelineTitle = 'Action History';
    require __DIR__ . '/document-action-timeline.php';
    ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
        <h2 class="text-lg font-semibold text-gray-900">Assignment History</h2>
        <?php if (empty($assignments)): ?>
            <p class="mt-4 text-sm text-gray-500">No assignment records found.</p>
        <?php else: ?>
            <div class="mt-4 space-y-3 sm:hidden">
                <?php foreach ($assignments as $assignment): ?>
                    <?php
                    $decisionClass = match ($assignment['decision'] ?? '') {
                        'ACCEPTED' => 'border-blue-200 bg-blue-50 text-blue-700',
                        'COMPLETED', 'NOTED' => 'border-green-200 bg-green-50 text-green-700',
                        'DECLINED', 'REJECTED' => 'border-red-200 bg-red-50 text-red-700',
                        default => 'border-amber-200 bg-amber-50 text-amber-700',
                    };
                    ?>
                    <article class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                                    <?= htmlspecialchars($phaseLabels[$assignment['phase'] ?? ''] ?? ($assignment['phase'] ?? '—')) ?>
                                </p>
                                <p class="mt-1 break-words text-sm font-semibold text-gray-800">
                                    <?= htmlspecialchars($assignment['role_name'] ?? $assignment['assigned_to_username'] ?? '—') ?>
                                </p>
                            </div>
                            <span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-semibold <?= $decisionClass ?>">
                                <?= htmlspecialchars(ucfirst(strtolower($assignment['decision'] ?? '—'))) ?>
                            </span>
                        </div>
                        <dl class="mt-3 grid grid-cols-2 gap-3 text-xs">
                            <div>
                                <dt class="text-gray-400">Accepted By</dt>
                                <dd class="mt-0.5 break-words font-medium text-gray-700">
                                    <?= htmlspecialchars($assignment['accepted_by_username'] ?? '—') ?>
                                    <?php if (!empty(trim($assignment['accepted_by_fullname'] ?? ''))): ?>
                                        <span class="block font-normal text-gray-500"><?= htmlspecialchars(trim($assignment['accepted_by_fullname'])) ?></span>
                                    <?php endif; ?>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-gray-400">Received</dt>
                                <dd class="mt-0.5 text-gray-600">
                                    <?= !empty($assignment['received_at']) ? htmlspecialchars(date('M j, Y g:i A', strtotime($assignment['received_at']))) : '—' ?>
                                </dd>
                            </div>
                            <div class="col-span-2">
                                <dt class="text-gray-400">Completed</dt>
                                <dd class="mt-0.5 text-gray-600">
                                    <?= !empty($assignment['completed_at']) ? htmlspecialchars(date('M j, Y g:i A', strtotime($assignment['completed_at']))) : '—' ?>
                                </dd>
                            </div>
                        </dl>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="mt-4 hidden overflow-x-auto sm:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 font-bold">Role</th>
                            <th class="px-4 py-3 font-bold">Phase</th>
                            <th class="px-4 py-3 font-bold">Decision</th>
                            <th class="px-4 py-3 font-bold">Accepted By</th>
                            <th class="px-4 py-3 font-bold">Received</th>
                            <th class="px-4 py-3 font-bold">Completed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($assignments as $assignment): ?>
                            <?php
                            $decisionClass = match ($assignment['decision'] ?? '') {
                                'ACCEPTED' => 'border-blue-200 bg-blue-50 text-blue-700',
                                'COMPLETED', 'NOTED' => 'border-green-200 bg-green-50 text-green-700',
                                'DECLINED', 'REJECTED' => 'border-red-200 bg-red-50 text-red-700',
                                default => 'border-amber-200 bg-amber-50 text-amber-700',
                            };
                            ?>
                            <tr class="hover:bg-gray-50/50">
                                <td class="px-4 py-3 text-xs font-medium text-gray-700">
                                    <?= htmlspecialchars($assignment['role_name'] ?? $assignment['assigned_to_username'] ?? '—') ?>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    <?= htmlspecialchars($phaseLabels[$assignment['phase'] ?? ''] ?? ($assignment['phase'] ?? '—')) ?>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-xs font-semibold <?= $decisionClass ?>">
                                        <?= htmlspecialchars(ucfirst(strtolower($assignment['decision'] ?? '—'))) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-700">
                                    <?= htmlspecialchars($assignment['accepted_by_username'] ?? '—') ?>
                                    <?php if (!empty(trim($assignment['accepted_by_fullname'] ?? ''))): ?>
                                        <span class="block text-gray-500"><?= htmlspecialchars(trim($assignment['accepted_by_fullname'])) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-gray-500">
                                    <?= !empty($assignment['received_at']) ? htmlspecialchars(date('M j, Y g:i A', strtotime($assignment['received_at']))) : '—' ?>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-gray-500">
                                    <?= !empty($assignment['completed_at']) ? htmlspecialchars(date('M j, Y g:i A', strtotime($assignment['completed_at']))) : '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

        </div>

        <aside class="min-w-0 space-y-6">
    <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
        <h2 class="text-lg font-semibold text-gray-900">Checklist</h2>
        <?php if (empty($checklistItems)): ?>
            <div class="mt-4 py-6 text-center">
                <svg class="mx-auto h-10 w-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                <p class="mt-2 text-xs text-gray-500">No checklist items</p>
            </div>
        <?php else: ?>
            <div class="mt-4 space-y-2">
                <?php foreach ($checklistItems as $item): ?>
                    <div class="flex items-start gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3">
                        <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full <?= !empty($item['is_completed']) ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-500' ?>">
                            <?php if (!empty($item['is_completed'])): ?>
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                </svg>
                            <?php else: ?>
                                <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <circle cx="10" cy="10" r="4"/>
                                </svg>
                            <?php endif; ?>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($item['checklist_name'] ?? 'Checklist item') ?></p>
                            <?php if (!empty($item['checklist_description'])): ?>
                                <p class="mt-0.5 text-xs text-gray-500"><?= htmlspecialchars($item['checklist_description']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($item['is_completed']) && !empty($item['completed_at'])): ?>
                                <p class="mt-1 text-xs text-green-700">
                                    Completed <?= htmlspecialchars(date('M j, Y', strtotime($item['completed_at']))) ?>
                                    <?php if (!empty($item['completed_by_username'])): ?>
                                        by <?= htmlspecialchars($item['completed_by_username']) ?>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
        <h2 class="text-lg font-semibold text-gray-900">Metadata</h2>
        <div class="mt-4 space-y-3">
            <div>
                <dt class="text-xs font-medium text-gray-500">Created</dt>
                <dd class="mt-1 text-sm text-gray-900">
                    <?= !empty($document['created_at']) ? htmlspecialchars(date('F j, Y g:i A', strtotime($document['created_at']))) : '—' ?>
                    <?php if (!empty($document['created_by_username'])): ?>
                        <span class="block text-xs text-gray-500">by <?= htmlspecialchars($document['created_by_username']) ?></span>
                    <?php endif; ?>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500">Last Updated</dt>
                <dd class="mt-1 text-sm text-gray-900">
                    <?= !empty($document['updated_at']) ? htmlspecialchars(date('F j, Y g:i A', strtotime($document['updated_at']))) : '—' ?>
                    <?php if (!empty($document['updated_by_username'])): ?>
                        <span class="block text-xs text-gray-500">by <?= htmlspecialchars($document['updated_by_username']) ?></span>
                    <?php endif; ?>
                </dd>
            </div>
            <?php foreach (['finalized_at' => 'Finalized', 'filed_at' => 'Filed'] as $dateField => $label): ?>
                <?php if (!empty($document[$dateField])): ?>
                    <div>
                        <dt class="text-xs font-medium text-gray-500"><?= htmlspecialchars($label) ?></dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars(date('F j, Y g:i A', strtotime($document[$dateField]))) ?></dd>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <div>
                <dt class="text-xs font-medium text-gray-500">Public Access</dt>
                <dd class="mt-1 text-sm text-gray-900"><?= !empty($document['is_public']) ? 'Yes' : 'No' ?></dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500">Route Count</dt>
                <dd class="mt-1 text-xs font-semibold text-gray-900">
                    <?= (int) ($document['route_count'] ?? 0) ?> event<?= (int) ($document['route_count'] ?? 0) !== 1 ? 's' : '' ?>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500">Attachment Count</dt>
                <dd class="mt-1 text-xs font-semibold text-gray-900">
                    <?= count($attachments) ?> file<?= count($attachments) !== 1 ? 's' : '' ?>
                </dd>
            </div>
        </div>
    </section>
        </aside>
    </div>
</div>
