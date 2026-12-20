<?php
/**
 * Admin — Receive Document (direct intake)
 *
 * Reuses the same fields and client-side behaviour as
 * resources/views/receiving/receive-document/index.php.
 * Only the hero banner, form action URL, and cancel link differ.
 *
 * Variables supplied by AdminReceiveDocumentController::index():
 *   $trackingNumberPreview  string
 *   $sourceTypes            array
 *   $externalOffices        array
 *   $hospitals              array
 *   $spMembers              array
 *   $municities             array
 *   $success                string|null
 *   $error                  string|null
 *   $errors                 array
 */

$trackingNumberPreview   = $trackingNumberPreview   ?? '';
$documentTypes           = $documentTypes           ?? [];
$sourceTypes             = $sourceTypes             ?? [];
$externalOffices         = $externalOffices         ?? [];
$hospitals               = $hospitals               ?? [];
$spMembers               = $spMembers               ?? [];
$municities              = $municities              ?? [];
$routingOptions          = $routingOptions          ?? [];
$communicationCategories = $communicationCategories ?? [];
$headerTitle             = $headerTitle             ?? 'Receive Document';

ob_start();
?>

<div class="space-y-6">

    <!-- Page Header ---------------------------------------------------------->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-6 px-6 py-7 sm:px-8 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-3xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-blue-100">ADMIN / DIRECT INTAKE</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                    Receive Document
                </h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100">
                    Directly receive and encode an incoming document when Receiving staff are unavailable.
                    The same validation rules and document workflow apply.
                </p>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <!-- Form ----------------------------------------------------------------->
    <form method="POST" action="<?= BASE_URL ?>/admin/receive-document/submit"
          enctype="multipart/form-data" id="documentForm" novalidate>

        <div class="space-y-5">

            <!-- Tracking Number Preview ------------------------------------->
            <div class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Tracking Number</h2>
                <p class="mt-1 text-sm text-gray-500">Automatically generated tracking number for this document</p>
                <div class="mt-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-4">
                    <p class="text-xs font-medium text-blue-700 uppercase tracking-wide">Tracking Number</p>
                    <p class="mt-1 break-all text-2xl font-bold text-blue-900" id="trackingNumberPreview">
                        <?= htmlspecialchars($trackingNumberPreview) ?>
                    </p>
                </div>
            </section>

            <!-- Receipt Information ----------------------------------------->
            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Receipt Information</h2>
                <p class="mt-1 text-sm text-gray-500">Date and time the document was received</p>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="date_received" class="block text-sm font-medium text-gray-700">
                            Date Received <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="date_received" id="date_received" required
                               value="<?= old('date_received', date('Y-m-d')) ?>"
                               class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary">
                    </div>
                    <div>
                        <label for="time_received" class="block text-sm font-medium text-gray-700">
                            Time Received <span class="text-red-500">*</span>
                        </label>
                        <input type="time" name="time_received" id="time_received" required
                               value="<?= old('time_received', date('H:i')) ?>"
                               class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary">
                    </div>
                </div>
            </section>
            </div>

            <!-- Document Details -------------------------------------------->
            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Document Details</h2>
                <p class="mt-1 text-sm text-gray-500">Basic information about the document</p>

                <div class="mt-4 grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)]">
                    <div class="min-w-0">
                        <label for="subject_matter" class="block text-sm font-medium text-gray-700">
                            Subject Matter <span class="text-red-500">*</span>
                        </label>
                        <textarea name="subject_matter" id="subject_matter" rows="4" required
                                  class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary"
                                  placeholder="Describe the subject or purpose of this document"><?= htmlspecialchars(old('subject_matter') ?? '') ?></textarea>
                        <p class="mt-1 text-xs text-gray-500">Brief description or title of the document</p>
                    </div>

                    <div class="min-w-0">
                        <label for="document_type_id" class="block text-sm font-medium text-gray-700">
                            Document Type <span class="text-red-500">*</span>
                        </label>
                        <select name="document_type_id" id="document_type_id" required
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary">
                            <option value="">-- Select Document Type --</option>
                            <?php foreach ($documentTypes as $type): ?>
                                <option value="<?= (int) $type['id'] ?>"
                                        data-document-type-name="<?= htmlspecialchars((string) $type['name'], ENT_QUOTES, 'UTF-8') ?>"
                                        <?= old('document_type_id') == $type['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($type['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="document_type_id" id="resubmission_document_type_id" disabled>
                        <div id="otherDocumentTypeContainer" class="mt-2 hidden">
                            <label for="custom_document_type_name" class="block text-sm font-medium text-gray-700">
                                Specify document type <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="custom_document_type_name" id="custom_document_type_name"
                                   maxlength="50"
                                   value="<?= htmlspecialchars(old('custom_document_type_name') ?? '') ?>"
                                   class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary"
                                   placeholder="Enter document type">
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Select the type of document</p>
                    </div>
                </div>
            </section>

            <!-- Motion for Reconsideration — Reference Case ----------------->
            <?php
            // Expose the MFR type IDs already computed in the controller as a
            // comma-separated string used by the inline <script> below.
            $mfrTypeIdList = isset($mfrTypeIds) ? implode(',', array_map('intval', $mfrTypeIds)) : '';
            ?>
            <section id="mfrReferenceSection" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm hidden sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">
                    Reference Case
                    <span class="ml-2 inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Required for Motion for Reconsideration</span>
                </h2>
                <p class="mt-1 text-sm text-gray-600">
                    A Motion for Reconsideration must reference the original Complaint or Administrative Case
                    that has been finalized by Plenary. Search by tracking number, docket number, or subject matter.
                </p>

                <!-- Hidden field submitted with the form -->
                <input type="hidden" name="referenced_document_id" id="referenced_document_id"
                       value="<?= htmlspecialchars(old('referenced_document_id', '')) ?>">

                <div class="mt-4 space-y-3">

                    <!-- Search input -->
                    <div class="relative">
                        <label for="mfrCaseSearch" class="block text-sm font-medium text-gray-700">
                            Select or search original case <span class="text-red-500" id="mfrSearchRequired">*</span>
                        </label>
                        <div class="relative mt-1">
                            <input type="text" id="mfrCaseSearch" autocomplete="off"
                                   placeholder="Click to view finalized cases or search by tracking number, docket, or subject"
                                   class="block w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm focus:border-amber-500 focus:ring-1 focus:ring-amber-500"
                                   aria-label="Search reference case" aria-autocomplete="list" aria-controls="mfrDropdown">
                            <svg class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                            </svg>
                            <svg id="mfrSearchSpinner" class="absolute right-3 top-2.5 h-4 w-4 text-amber-500 animate-spin hidden" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                        <ul id="mfrDropdown"
                            class="absolute z-20 mt-1 hidden w-full overflow-auto rounded-xl border border-amber-200 bg-white shadow-lg max-h-72 text-sm"
                            role="listbox">
                        </ul>
                    </div>

                    <p class="text-xs text-gray-500">Only finalized Complaint and Administrative Case documents are listed.</p>

                    <!-- Preview of selected case -->
                    <div id="mfrCasePreview" class="hidden rounded-xl border border-amber-200 bg-white p-4 text-sm space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-gray-800" id="mfrPreviewTracking"></p>
                                <p class="text-gray-600 text-xs mt-0.5" id="mfrPreviewSubject"></p>
                            </div>
                            <button type="button" id="mfrClearBtn"
                                    class="flex-shrink-0 rounded-lg p-1 text-gray-400 hover:text-red-500 hover:bg-red-50 transition"
                                    title="Clear selection" aria-label="Clear selected case">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700" id="mfrPreviewType"></span>
                            <span class="inline-flex items-center rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-700" id="mfrPreviewStatus"></span>
                        </div>
                        <div id="mfrPreviewDocket" class="hidden text-xs text-gray-500">
                            Docket: <span class="font-medium text-gray-700" id="mfrPreviewDocketNum"></span>
                        </div>
                    </div>

                    <!-- No results notice -->
                    <div id="mfrNoResults" class="hidden rounded-lg border border-gray-200 bg-gray-50 p-3 text-center text-xs text-gray-500">
                    </div>

                </div>
            </section>

            <!-- Store MFR type IDs and AJAX URL for JS -->
            <script>
                window.__mfrTypeIds   = [<?= $mfrTypeIdList ?>];
                window.__mfrSearchUrl = '<?= BASE_URL ?>/admin/receive-document/get-eligible-cases';
                window.__resubmissionSearchUrl = '<?= BASE_URL ?>/admin/receive-document/get-resubmission-references';
            </script>

            <!-- Routing Option ---------------------------------------------->
            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Routing Option</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Select where this document should be forwarded (optional).
                    The <em>Noted</em> option is available for every document type.
                    A Communication Category is required only when the Document Type is <strong>Communication</strong>.
                </p>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="routing_option_id" class="block text-sm font-medium text-gray-700">
                            Routing Option
                        </label>
                        <select name="routing_option_id" id="routing_option_id"
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary">
                            <option value="">-- Select Routing Option --</option>
                            <?php foreach ($routingOptions as $opt): ?>
                                <?php $selected = (old('routing_option_id') == $opt['id']) ? 'selected' : ''; ?>
                                <option value="<?= (int) $opt['id'] ?>" <?= $selected ?>>
                                    <?= htmlspecialchars($opt['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Communication Category — visible only when Noted is selected
                         AND the document type is Communication -->
                    <div id="communicationCategoryWrapper" class="hidden">
                        <label for="communication_category_id" class="block text-sm font-medium text-gray-700">
                            Communication Category <span class="text-red-500">*</span>
                        </label>
                        <select name="communication_category_id" id="communication_category_id"
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary">
                            <option value="">-- Select Communication Category --</option>
                            <?php foreach ($communicationCategories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"
                                        <?= (old('communication_category_id') == $cat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </section>

            <!-- Resubmission Reference ------------------------------------->
            <section id="resubmissionSection" class="rounded-2xl border border-indigo-200 bg-indigo-50 p-5 shadow-sm hidden sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Resubmission</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Link this document to a prior document with Remanded, Deferred, or Withdrawn status.
                </p>

                <label class="mt-4 inline-flex items-center gap-3 text-sm font-medium text-gray-800">
                    <input type="checkbox" name="is_resubmission" id="is_resubmission" value="1"
                           <?= old('is_resubmission') === '1' ? 'checked' : '' ?>
                           class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    This document is a resubmission
                </label>

                <div id="resubmissionReferenceWrapper" class="mt-4 hidden">
                    <input type="hidden" name="resubmission_reference_id" id="resubmission_reference_id"
                           value="<?= htmlspecialchars(old('resubmission_reference_id', '')) ?>">

                    <label for="resubmissionSearch" class="block text-sm font-medium text-gray-700">
                        Previous document <span class="text-red-500">*</span>
                    </label>
                    <div class="relative mt-1">
                        <input type="text" id="resubmissionSearch" autocomplete="off"
                               placeholder="Search by tracking number, proposed number, document type, or title"
                               class="block w-full rounded-lg border border-gray-300 px-3 py-2 pr-9 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                               aria-label="Search resubmission reference" aria-autocomplete="list"
                               aria-controls="resubmissionDropdown">
                        <span id="resubmissionSpinner" class="absolute right-3 top-2.5 hidden text-xs text-indigo-600">Loading…</span>
                        <ul id="resubmissionDropdown"
                            class="absolute left-0 top-full z-20 hidden max-h-72 w-full overflow-auto rounded-xl border border-indigo-200 bg-white text-sm shadow-lg"
                            role="listbox"></ul>
                    </div>

                    <p class="mt-2 text-xs text-gray-500">
                        For Committee routing, the previous document's proposed number is adopted and the new document
                        enters the normal Committee Inbox workflow.
                    </p>
                    <div id="resubmissionPreview" class="mt-3 hidden rounded-lg border border-indigo-200 bg-white p-3 text-sm">
                        <p id="resubmissionPreviewTracking" class="font-semibold text-gray-800"></p>
                        <p id="resubmissionPreviewSubject" class="mt-1 text-gray-600"></p>
                        <p id="resubmissionPreviewMeta" class="mt-1 text-xs text-indigo-700"></p>
                    </div>
                    <div id="resubmissionNoResults" class="mt-2 hidden text-sm text-red-700" role="status"></div>
                </div>
            </section>

            <!-- Document Checklist ------------------------------------------>
            <section id="checklistSection" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm hidden sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Document Checklist</h2>
                <p class="mt-1 text-sm text-gray-500">Select all applicable checklist items for this document type</p>
                
                <div id="checklistLoading" class="mt-4 flex items-center justify-center py-8">
                    <svg class="animate-spin h-8 w-8 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span class="ml-3 text-sm text-gray-600">Loading checklist items...</span>
                </div>

                <div id="checklistItems" class="mt-4 hidden checklist-grid"></div>
                
                <style>
                    .checklist-grid {
                        display: grid;
                        grid-template-columns: repeat(2, 1fr);
                        gap: 8px 24px;
                    }
                    
                    @media (max-width: 768px) {
                        .checklist-grid {
                            grid-template-columns: 1fr;
                        }
                    }
                </style>

                <div id="checklistEmpty" class="mt-4 rounded-lg bg-gray-50 border border-gray-200 p-4 text-center hidden">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                    <p class="mt-2 text-sm font-medium text-gray-700">No checklist items available</p>
                    <p class="mt-1 text-xs text-gray-500">This document type does not have any associated checklist items.</p>
                </div>
            </section>

            <!-- Source Information ------------------------------------------>
            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Source Information</h2>
                <p class="mt-1 text-sm text-gray-500">Details about the document source</p>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div id="sourceTypeField" class="sm:col-span-2">
                        <label for="source_type_id" class="block text-sm font-medium text-gray-700">
                            Source Type <span class="text-red-500">*</span>
                        </label>
                        <select name="source_type_id" id="source_type_id" required
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary">
                            <option value="">-- Select Source Type --</option>
                            <?php foreach ($sourceTypes as $type): ?>
                                <option value="<?= (int) $type['id'] ?>"
                                        data-source-name="<?= htmlspecialchars($type['name']) ?>"
                                        <?= old('source_type_id') == $type['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($type['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Provincial Government Offices Fields -->
                    <div id="externalOfficeFields" class="hidden space-y-4">
                        <div>
                            <label for="external_office_id" class="block text-sm font-medium text-gray-700">
                                Provincial Government Offices <span class="text-red-500">*</span>
                            </label>
                            <select name="external_office_id" id="external_office_id"
                                    class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary">
                                <option value="">-- Select Provincial Government Offices --</option>
                                <?php foreach ($externalOffices as $office): ?>
                                    <option value="<?= (int) $office['id'] ?>"
                                            <?= old('external_office_id') == $office['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($office['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Hospital Fields -->
                    <div id="hospitalFields" class="hidden space-y-4">
                        <div>
                            <label for="hospital_id" class="block text-sm font-medium text-gray-700">
                                Hospital <span class="text-red-500">*</span>
                            </label>
                            <select name="hospital_id" id="hospital_id"
                                    class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary">
                                <option value="">-- Select Hospital --</option>
                                <?php foreach ($hospitals as $hospital): ?>
                                    <option value="<?= (int) $hospital['id'] ?>"
                                            <?= old('hospital_id') == $hospital['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($hospital['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- SP Member Fields -->
                    <div id="spMemberFields" class="hidden space-y-4">
                        <div>
                            <label for="sp_member_id" class="block text-sm font-medium text-gray-700">
                                SP Member <span class="text-red-500">*</span>
                            </label>
                            <select name="sp_member_id" id="sp_member_id"
                                    class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary">
                                <option value="">-- Select SP Member --</option>
                                <?php foreach ($spMembers as $member):
                                    $fullName = trim(implode(' ', array_filter([
                                        $member['first_name']  ?? '',
                                        $member['middle_name'] ?? '',
                                        $member['last_name']   ?? '',
                                        $member['suffix']      ?? '',
                                    ])));
                                ?>
                                    <option value="<?= (int) $member['sp_member_id'] ?>"
                                            <?= old('sp_member_id') == $member['sp_member_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($fullName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Agency Name Field -->
                    <div id="agencyNameField" class="hidden">
                        <label for="source_name_agency" class="block text-sm font-medium text-gray-700">
                            Agency Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="source_name" id="source_name_agency" disabled
                               value="<?= htmlspecialchars(old('source_name') ?? '') ?>"
                               class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary"
                               placeholder="Enter the agency name">
                    </div>

                    <!-- Client Name Field -->
                    <div id="clientNameField" class="hidden">
                        <label for="source_name_client" class="block text-sm font-medium text-gray-700">
                            Client Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="source_name" id="source_name_client" disabled
                               value="<?= htmlspecialchars(old('source_name') ?? '') ?>"
                               class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary"
                               placeholder="Enter the client's name">
                    </div>

                    <!-- Common Contact Fields -->
                    <div id="contactFields" class="hidden contents">
                        <div>
                            <label for="source_contact_number" class="block text-sm font-medium text-gray-700">
                                Contact Number
                            </label>
                            <input type="tel" name="source_contact_number" id="source_contact_number"
                                   inputmode="numeric" pattern="[0-9]{7,15}" maxlength="15"
                                   value="<?= htmlspecialchars(old('source_contact_number') ?? '') ?>"
                                   class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary"
                                   placeholder="7-15 digits">
                        </div>
                        <div>
                            <label for="source_address" class="block text-sm font-medium text-gray-700">Address</label>
                            <textarea name="source_address" id="source_address" rows="2"
                                      class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary"
                                      placeholder="Enter the source address"><?= htmlspecialchars(old('source_address') ?? '') ?></textarea>
                        </div>
                        <div>
                            <label for="source_liaison_name" class="block text-sm font-medium text-gray-700">
                                Liaison / Contact Person
                            </label>
                            <input type="text" name="source_liaison_name" id="source_liaison_name"
                                   value="<?= htmlspecialchars(old('source_liaison_name') ?? '') ?>"
                                   class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary"
                                   placeholder="Enter contact person name">
                        </div>
                    </div>

                    <!-- Municipality Field (for Client) -->
                    <div id="municipalityField" class="hidden">
                        <label for="municipality_id" class="block text-sm font-medium text-gray-700">
                            Municipality / City <span class="text-red-500">*</span>
                        </label>
                        <select name="municipality_id" id="municipality_id"
                                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary">
                            <option value="">-- Select Municipality/City --</option>
                            <?php foreach ($municities as $muni): ?>
                                <option value="<?= (int) $muni['id'] ?>"
                                        <?= old('municipality_id') == $muni['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($muni['name']) ?> <?= $muni['type'] === 'City' ? '(City)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div>
            </section>

            <!-- Attachments -------------------------------------------------->
            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Attachments <span class="text-red-500">*</span></h2>
                <p class="mt-1 text-sm text-gray-500">
                    Upload document files (PDF, DOC, DOCX, XLS, XLSX, images). Maximum 10 files, 25 MB each.
                </p>

                <div class="mt-4">
                    <div class="w-full min-w-0">
                        <label for="attachments" data-attachment-dropzone
                               class="flex min-h-36 w-full min-w-0 cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 px-3 py-5 text-center transition hover:border-primary hover:bg-blue-50/50 sm:min-h-40 sm:px-6">
                            <div class="flex w-full min-w-0 flex-col items-center justify-center gap-1">
                                <svg class="h-8 w-8 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                </svg>
                                <p class="break-words text-center text-sm leading-5 text-gray-600">
                                    <span class="font-semibold">Click to upload</span> or drag and drop
                                </p>
                                <p class="max-w-full break-words text-center text-xs leading-5 text-gray-500">PDF, DOC, DOCX, XLS, XLSX, JPG, PNG (MAX. 25 MB each)</p>
                            </div>
                            <input id="attachments" name="attachments[]" type="file" multiple
                                   accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.webp"
                                   class="hidden"/>
                        </label>
                    </div>
                    <div id="fileList" class="mt-4 space-y-2"></div>
                </div>
            </section>

            <!-- Remarks ----------------------------------------------------->
            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Remarks / Notes</h2>
                <p class="mt-1 text-sm text-gray-500">Optional notes or remarks about this document</p>

                <div class="mt-4">
                    <textarea name="remarks" id="remarks" rows="3"
                              class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary focus:ring-1 focus:ring-primary"
                              placeholder="Add any notes about this document"><?= htmlspecialchars(old('remarks') ?? '') ?></textarea>
                </div>
            </section>

            <!-- Submit -------------------------------------------------------->
            <section class="flex flex-col-reverse gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <p class="text-xs text-gray-500">Fields marked <span class="font-semibold text-red-500">*</span> are required.</p>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <a href="<?= BASE_URL ?>/admin/inbox"
                   class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-5 py-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus:outline-none">
                    Cancel
                </a>
                <button type="button" id="printTrackingSlip"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-primary px-5 py-3 text-sm font-medium text-primary transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/>
                    </svg>
                    Receipt / Print
                </button>
                <button type="submit" id="submitBtn"
                        class="inline-flex items-center justify-center rounded-xl bg-primary px-5 py-3 text-sm font-medium text-white transition hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                    <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Submit Document
                </button>
                </div>
            </section>

        </div>
    </form>

    <?php
    $receiptDefaultDestination = 'ADMIN';
    $receiptAutoCheckRouting = true;
    ?>
    <?php require __DIR__ . '/../../partials/tracking-slip.php'; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sourceTypeSelect = document.getElementById('source_type_id');
    const documentTypeSelect = document.getElementById('document_type_id');
    const attachmentsInput = document.getElementById('attachments');
    const fileList         = document.getElementById('fileList');
    const submitBtn        = document.getElementById('submitBtn');
    const form             = document.getElementById('documentForm');

    if (!sourceTypeSelect || !documentTypeSelect || !attachmentsInput || !fileList || !submitBtn || !form) return;

    const otherDocumentTypeContainer = document.getElementById('otherDocumentTypeContainer');
    const customDocumentTypeInput = document.getElementById('custom_document_type_name');

    function syncOtherDocumentTypeField() {
        const selectedOption = documentTypeSelect.options[documentTypeSelect.selectedIndex];
        const isOthers = selectedOption
            && (selectedOption.dataset.documentTypeName || '').trim().toLowerCase() === 'others';

        if (otherDocumentTypeContainer) {
            otherDocumentTypeContainer.classList.toggle('hidden', !isOthers);
        }
        if (customDocumentTypeInput) {
            customDocumentTypeInput.required = isOthers;
            if (!isOthers) customDocumentTypeInput.removeAttribute('aria-invalid');
        }
    }

    syncOtherDocumentTypeField();
    documentTypeSelect.addEventListener('change', syncOtherDocumentTypeField);

    const contactNumberInput = document.getElementById('source_contact_number');
    if (contactNumberInput) {
        contactNumberInput.addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').slice(0, 15);
        });
    }

    let receiveValidationFlashTimer;
    function showReceiveValidationFlash(messages) {
        const existingFlash = document.getElementById('receiveValidationFlash');
        if (existingFlash) existingFlash.remove();
        window.clearTimeout(receiveValidationFlashTimer);

        const flash = document.createElement('div');
        flash.id = 'receiveValidationFlash';
        flash.className = 'fixed top-24 right-6 z-50 max-w-sm rounded-xl border border-red-100 bg-red-50 px-4 py-3 shadow-lg';
        flash.setAttribute('role', 'alert');
        flash.setAttribute('aria-live', 'assertive');

        const heading = document.createElement('p');
        heading.className = 'text-sm font-semibold text-red-800';
        heading.textContent = 'Please review the following:';
        flash.appendChild(heading);

        const list = document.createElement('ul');
        list.className = 'mt-1 list-disc space-y-0.5 pl-4 text-xs text-red-700';
        (Array.isArray(messages) ? messages : [messages]).forEach(function(message) {
            const item = document.createElement('li');
            item.textContent = message;
            list.appendChild(item);
        });
        flash.appendChild(list);
        document.body.appendChild(flash);

        receiveValidationFlashTimer = window.setTimeout(function() {
            flash.style.transition = 'opacity 300ms, transform 300ms';
            flash.style.opacity = '0';
            flash.style.transform = 'translateX(20px)';
            window.setTimeout(function() { flash.remove(); }, 300);
        }, 4500);
    }

    // Document type change handler — Load checklists + MFR section
    documentTypeSelect.addEventListener('change', function() {
        const documentTypeId = this.value;
        const checklistSection = document.getElementById('checklistSection');
        const checklistLoading = document.getElementById('checklistLoading');
        const checklistItems = document.getElementById('checklistItems');
        const checklistEmpty = document.getElementById('checklistEmpty');

        if (!documentTypeId) {
            checklistSection.classList.add('hidden');
            hideMfrSection();
            syncCommCategory();
            return;
        }

        // Show / hide MFR reference section
        const mfrTypeIds = window.__mfrTypeIds || [];
        if (mfrTypeIds.includes(parseInt(documentTypeId, 10))) {
            showMfrSection();
        } else {
            hideMfrSection();
        }

        // Show loading state
        checklistSection.classList.remove('hidden');
        checklistLoading.classList.remove('hidden');
        checklistItems.classList.add('hidden');
        checklistEmpty.classList.add('hidden');
        checklistItems.innerHTML = '';

        // Sync Communication Category visibility whenever document type changes
        syncCommCategory();

        // Fetch checklists via AJAX
        fetch('<?= BASE_URL ?>/admin/receive-document/get-checklists?document_type_id=' + documentTypeId)
            .then(response => response.json())
            .then(data => {
                checklistLoading.classList.add('hidden');

                if (data.success && data.checklists && data.checklists.length > 0) {
                    // Display checklist items
                    checklistItems.classList.remove('hidden');
                    data.checklists.forEach(function(checklist) {
                        const checklistItem = document.createElement('div');
                        checklistItem.className = 'flex items-start space-x-3 p-3 rounded-lg border border-gray-200 hover:bg-gray-50 transition';
                        
                        const isRequired = checklist.is_required == 1;
                        const requiredBadge = isRequired ? '<span class="ml-2 inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800">Required</span>' : '';
                        
                        checklistItem.innerHTML = `
                            <div class="flex items-center h-5">
                                <input type="checkbox" 
                                       name="checklist_items[]" 
                                       value="${checklist.id}" 
                                       id="checklist_${checklist.id}"
                                       class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary checklist-item ${isRequired ? 'required-checklist' : ''}"
                                       ${isRequired ? 'data-required="true"' : ''}>
                            </div>
                            <div class="flex-1 min-w-0">
                                <label for="checklist_${checklist.id}" class="text-sm font-medium text-gray-900 cursor-pointer flex items-center">
                                    ${escapeHtml(checklist.name)}
                                    ${requiredBadge}
                                </label>
                                ${checklist.description ? `<p class="mt-1 text-xs text-gray-500">${escapeHtml(checklist.description)}</p>` : ''}
                                ${checklist.notes ? `<p class="mt-1 text-xs text-blue-600"><strong>Note:</strong> ${escapeHtml(checklist.notes)}</p>` : ''}
                            </div>
                        `;
                        checklistItems.appendChild(checklistItem);
                    });
                } else {
                    // Show empty state
                    checklistEmpty.classList.remove('hidden');
                }
            })
            .catch(error => {
                console.error('Error loading checklists:', error);
                checklistLoading.classList.add('hidden');
                checklistEmpty.classList.remove('hidden');
            });
    });

    // -------------------------------------------------------------------------
    // Routing Option + Communication Category logic
    // -------------------------------------------------------------------------

    const routingSelect    = document.getElementById('routing_option_id');
    const commCatWrapper   = document.getElementById('communicationCategoryWrapper');
    const commCatSelect    = document.getElementById('communication_category_id');

    /**
     * Show or hide the Communication Category dropdown.
     *
     * The Noted routing option is available for every document type. The
     * category dropdown is required only when Noted is selected AND the
     * chosen Document Type is Communication. Choosing any other combination
     * clears the category so a stray value is never submitted.
     */
    function syncCommCategory() {
        if (!routingSelect) return;

        const selectedOption  = documentTypeSelect.options[documentTypeSelect.selectedIndex];
        const docTypeName     = selectedOption ? selectedOption.text.trim() : '';
        const isCommunication = (docTypeName === 'Communication');
        const isNoted         = (parseInt(routingSelect.value) === 6);
        const showCategory    = isNoted && isCommunication;

        if (!commCatWrapper || !commCatSelect) return;

        if (showCategory) {
            commCatWrapper.classList.remove('hidden');
            commCatSelect.setAttribute('required', 'required');
        } else {
            commCatWrapper.classList.add('hidden');
            commCatSelect.removeAttribute('required');
            commCatSelect.value = '';
        }
    }

    if (routingSelect) {
        routingSelect.addEventListener('change', syncCommCategory);
    }

    // Initialise on page load (handles repopulation after a validation error)
    syncCommCategory();

    // Resubmission is available only for direct routing to SP Secretary,
    // Plenary, or Committee. The selected prior document is independently
    // verified again by the server before it is linked.
    const resubmissionSection = document.getElementById('resubmissionSection');
    const resubmissionToggle = document.getElementById('is_resubmission');
    const resubmissionWrapper = document.getElementById('resubmissionReferenceWrapper');
    const resubmissionId = document.getElementById('resubmission_reference_id');
    const resubmissionSearch = document.getElementById('resubmissionSearch');
    const resubmissionDropdown = document.getElementById('resubmissionDropdown');
    const resubmissionSpinner = document.getElementById('resubmissionSpinner');
    const resubmissionPreview = document.getElementById('resubmissionPreview');
    const resubmissionNoResults = document.getElementById('resubmissionNoResults');
    const resubmissionDocumentTypeInput = document.getElementById('resubmission_document_type_id');
    let resubmissionRequestId = 0;
    let resubmissionDebounce = null;

    function isResubmissionRouting() {
        return [3, 4, 5].includes(Number(routingSelect && routingSelect.value));
    }

    function unlockResubmissionDocumentType() {
        documentTypeSelect.disabled = false;
        resubmissionDocumentTypeInput.value = '';
        resubmissionDocumentTypeInput.disabled = true;
    }

    function clearResubmissionSelection() {
        if (resubmissionId) resubmissionId.value = '';
        if (resubmissionSearch) resubmissionSearch.value = '';
        unlockResubmissionDocumentType();
        if (resubmissionPreview) resubmissionPreview.classList.add('hidden');
        if (resubmissionDropdown) {
            resubmissionDropdown.classList.add('hidden');
            resubmissionDropdown.innerHTML = '';
        }
        if (resubmissionNoResults) resubmissionNoResults.classList.add('hidden');
    }

    function selectResubmissionDocument(item) {
        resubmissionId.value = item.id;
        resubmissionSearch.value = item.tracking_number || '';
        if (item.document_type_id) {
            const documentTypeId = String(item.document_type_id);
            if (documentTypeSelect.value !== documentTypeId) {
                documentTypeSelect.value = documentTypeId;
                documentTypeSelect.dispatchEvent(new Event('change'));
            }
            documentTypeSelect.disabled = true;
            resubmissionDocumentTypeInput.value = documentTypeId;
            resubmissionDocumentTypeInput.disabled = false;
        }
        resubmissionDropdown.classList.add('hidden');
        resubmissionDropdown.innerHTML = '';
        document.getElementById('resubmissionPreviewTracking').textContent =
            (item.tracking_number || '') + ' — ' + (item.status_name || '');
        document.getElementById('resubmissionPreviewSubject').textContent =
            item.subject_matter || '';
        document.getElementById('resubmissionPreviewMeta').textContent =
            (item.document_type_name || '') +
            (item.proposed_number ? ' · Proposed Number: ' + item.proposed_number : '');
        resubmissionPreview.classList.remove('hidden');
        resubmissionNoResults.classList.add('hidden');
    }

    function loadResubmissionReferences(search, documentId) {
        const requestId = ++resubmissionRequestId;
        const query = documentId
            ? '?id=' + encodeURIComponent(documentId)
            : '?q=' + encodeURIComponent(search || '');
        resubmissionSpinner.classList.remove('hidden');
        resubmissionNoResults.classList.add('hidden');
        resubmissionDropdown.classList.add('hidden');
        resubmissionDropdown.innerHTML = '';

        fetch(window.__resubmissionSearchUrl + query)
            .then(response => {
                if (!response.ok) throw new Error('Failed to fetch resubmission references');
                return response.json();
            })
            .then(data => {
                if (requestId !== resubmissionRequestId) return;
                resubmissionSpinner.classList.add('hidden');
                if (!data.success) throw new Error(data.error || 'Failed to fetch references');

                const documents = Array.isArray(data.documents) ? data.documents : [];
                if (documents.length === 0) {
                    resubmissionNoResults.textContent = documentId
                        ? 'The previously selected document is no longer eligible. Please choose another.'
                        : 'No Remanded, Deferred, or Withdrawn documents match your search.';
                    resubmissionNoResults.classList.remove('hidden');
                    return;
                }

                documents.forEach(item => {
                    const option = document.createElement('li');
                    option.setAttribute('role', 'option');
                    option.className = 'cursor-pointer border-b border-gray-100 px-4 py-3 last:border-0 hover:bg-indigo-50';
                    const title = document.createElement('p');
                    title.className = 'font-semibold text-gray-800';
                    title.textContent = (item.tracking_number || '') + ' · ' + (item.status_name || '');
                    const subject = document.createElement('p');
                    subject.className = 'mt-0.5 truncate text-xs text-gray-600';
                    subject.textContent = item.subject_matter || '';
                    const details = document.createElement('p');
                    details.className = 'mt-0.5 text-xs text-indigo-700';
                    details.textContent = (item.document_type_name || '') +
                        (item.proposed_number ? ' · Proposed Number: ' + item.proposed_number : '');
                    option.append(title, subject, details);
                    option.addEventListener('mousedown', event => {
                        event.preventDefault();
                        selectResubmissionDocument(item);
                    });
                    resubmissionDropdown.appendChild(option);
                });
                if (documentId) {
                    const selectedItem = documents.find(item => String(item.id) === String(documentId));
                    if (selectedItem) selectResubmissionDocument(selectedItem);
                }
                resubmissionDropdown.classList.remove('hidden');
            })
            .catch(error => {
                if (requestId !== resubmissionRequestId) return;
                resubmissionSpinner.classList.add('hidden');
                resubmissionNoResults.textContent = 'Unable to load reference documents. Please try again.';
                resubmissionNoResults.classList.remove('hidden');
                console.error(error);
            });
    }

    function syncResubmissionSection() {
        if (!isResubmissionRouting()) {
            resubmissionSection.classList.add('hidden');
            resubmissionToggle.checked = false;
            resubmissionWrapper.classList.add('hidden');
            clearResubmissionSelection();
            return;
        }

        resubmissionSection.classList.remove('hidden');
        if (resubmissionToggle.checked) {
            resubmissionWrapper.classList.remove('hidden');
        } else {
            resubmissionWrapper.classList.add('hidden');
            clearResubmissionSelection();
        }
    }

    if (routingSelect) routingSelect.addEventListener('change', syncResubmissionSection);
    resubmissionToggle.addEventListener('change', syncResubmissionSection);
    resubmissionSearch.addEventListener('focus', function () {
        if (!resubmissionId.value) loadResubmissionReferences(this.value.trim());
    });
    resubmissionSearch.addEventListener('input', function () {
        const query = this.value.trim();
        resubmissionId.value = '';
        unlockResubmissionDocumentType();
        resubmissionPreview.classList.add('hidden');
        clearTimeout(resubmissionDebounce);
        resubmissionDebounce = setTimeout(() => loadResubmissionReferences(query), 250);
    });
    resubmissionSearch.addEventListener('blur', function () {
        setTimeout(() => {
            resubmissionDropdown.classList.add('hidden');
            resubmissionDropdown.innerHTML = '';
        }, 200);
    });
    syncResubmissionSection();
    if (resubmissionToggle.checked && resubmissionId.value && isResubmissionRouting()) {
        loadResubmissionReferences('', resubmissionId.value);
    }

    // =========================================================================
    // Motion for Reconsideration — live search helpers
    // =========================================================================

    function showMfrSection() {
        const section = document.getElementById('mfrReferenceSection');
        if (!section) return;
        section.classList.remove('hidden');

        const oldVal = <?= json_encode(old('referenced_document_id', '')) ?>;
        if (oldVal) {
            fetch(window.__mfrSearchUrl + '?q=' + encodeURIComponent(oldVal))
                .then(r => r.json())
                .then(data => {
                    if (data.success && Array.isArray(data.cases)) {
                        const match = data.cases.find(c => String(c.id) === String(oldVal));
                        if (match) selectMfrCase(match);
                    }
                })
                .catch(() => {});
        }
    }

    function hideMfrSection() {
        const section = document.getElementById('mfrReferenceSection');
        if (!section) return;
        section.classList.add('hidden');
        clearMfrSelection();
    }

    function clearMfrSelection() {
        const hiddenInput = document.getElementById('referenced_document_id');
        const searchInput = document.getElementById('mfrCaseSearch');
        const preview     = document.getElementById('mfrCasePreview');
        const noResults   = document.getElementById('mfrNoResults');
        const dropdown    = document.getElementById('mfrDropdown');
        if (hiddenInput) { hiddenInput.value = ''; }
        if (searchInput) { searchInput.value = ''; }
        if (preview)     { preview.classList.add('hidden'); }
        if (noResults)   { noResults.classList.add('hidden'); }
        if (dropdown)    { dropdown.classList.add('hidden'); dropdown.innerHTML = ''; }
    }

    function selectMfrCase(c) {
        const hiddenInput = document.getElementById('referenced_document_id');
        const searchInput = document.getElementById('mfrCaseSearch');
        const preview     = document.getElementById('mfrCasePreview');
        const dropdown    = document.getElementById('mfrDropdown');

        if (hiddenInput) hiddenInput.value = c.id;
        if (searchInput) searchInput.value = c.tracking_number || '';
        if (dropdown)    { dropdown.classList.add('hidden'); dropdown.innerHTML = ''; }

        document.getElementById('mfrPreviewTracking').textContent = c.tracking_number    || '';
        document.getElementById('mfrPreviewSubject').textContent  = c.subject_matter     || '';
        document.getElementById('mfrPreviewType').textContent     = c.document_type_name || '';
        document.getElementById('mfrPreviewStatus').textContent   = c.status_name        || '';

        const docketEl  = document.getElementById('mfrPreviewDocket');
        const docketNum = document.getElementById('mfrPreviewDocketNum');
        if (c.docket_number) {
            docketNum.textContent = c.docket_number;
            docketEl.classList.remove('hidden');
        } else {
            docketEl.classList.add('hidden');
        }
        if (preview) preview.classList.remove('hidden');
    }

    (function initMfrSearch() {
        const searchInput = document.getElementById('mfrCaseSearch');
        const dropdown    = document.getElementById('mfrDropdown');
        const spinner     = document.getElementById('mfrSearchSpinner');
        const noResults   = document.getElementById('mfrNoResults');
        const clearBtn    = document.getElementById('mfrClearBtn');

        if (!searchInput || !dropdown) return;

        let _debounceTimer = null;
        let _requestId = 0;

        function loadMfrCases(q) {
            const requestId = ++_requestId;
            spinner.classList.remove('hidden');
            noResults.classList.add('hidden');
            dropdown.classList.add('hidden');
            dropdown.innerHTML = '';

            fetch(window.__mfrSearchUrl + '?q=' + encodeURIComponent(q))
                .then(response => {
                    if (!response.ok) throw new Error('Failed to fetch finalized cases');
                    return response.json();
                })
                .then(data => {
                    if (requestId !== _requestId) return;
                    spinner.classList.add('hidden');
                    if (!data.success) throw new Error(data.error || 'Failed to fetch finalized cases');

                    const cases = Array.isArray(data.cases) ? data.cases : [];
                    if (cases.length === 0) {
                        noResults.textContent = q
                            ? 'No finalized cases match your search. Try a different tracking number, docket, or subject.'
                            : 'No finalized cases are currently available.';
                        noResults.classList.remove('hidden');
                        return;
                    }

                    cases.forEach(c => {
                        const li = document.createElement('li');
                        li.setAttribute('role', 'option');
                        li.className = 'cursor-pointer px-4 py-3 hover:bg-amber-50 border-b border-gray-100 last:border-0';
                        const docketBit = c.docket_number
                            ? `<span class="ml-2 text-gray-400">DKT: ${escapeHtml(c.docket_number)}</span>` : '';
                        li.innerHTML = `
                            <p class="font-semibold text-gray-800 text-xs">${escapeHtml(c.tracking_number || '')}${docketBit}</p>
                            <p class="text-gray-500 text-xs mt-0.5 truncate">${escapeHtml((c.subject_matter || '').substring(0, 100))}</p>
                            <span class="inline-block mt-0.5 rounded-full bg-blue-50 px-2 py-0.5 text-xs text-blue-700">${escapeHtml(c.document_type_name || '')}</span>
                        `;
                        li.addEventListener('mousedown', function (e) {
                            e.preventDefault();
                            selectMfrCase(c);
                            noResults.classList.add('hidden');
                        });
                        dropdown.appendChild(li);
                    });
                    dropdown.classList.remove('hidden');
                })
                .catch(error => {
                    if (requestId !== _requestId) return;
                    spinner.classList.add('hidden');
                    noResults.textContent = 'Unable to load finalized cases. Please try again.';
                    noResults.classList.remove('hidden');
                    console.error(error);
                });
        }

        searchInput.addEventListener('focus', function () {
            if (!document.getElementById('referenced_document_id').value) {
                loadMfrCases(this.value.trim());
            }
        });

        searchInput.addEventListener('input', function () {
            const q = this.value.trim();
            clearTimeout(_debounceTimer);
            _requestId++;
            spinner.classList.add('hidden');
            document.getElementById('referenced_document_id').value = '';
            document.getElementById('mfrCasePreview').classList.add('hidden');
            noResults.classList.add('hidden');
            dropdown.classList.add('hidden');
            dropdown.innerHTML = '';

            _debounceTimer = setTimeout(() => {
                loadMfrCases(q);
            }, 280);
        });

        searchInput.addEventListener('blur', function () {
            setTimeout(() => {
                _requestId++;
                spinner.classList.add('hidden');
                dropdown.classList.add('hidden');
                dropdown.innerHTML = '';
            }, 200);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                clearMfrSelection();
                searchInput.focus();
            });
        }

        searchInput.addEventListener('keydown', function (e) {
            const items = dropdown.querySelectorAll('li');
            if (!items.length) return;
            const focused = dropdown.querySelector('li.bg-amber-100');
            let idx = -1;
            items.forEach((el, i) => { if (el === focused) idx = i; });

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (focused) focused.classList.remove('bg-amber-100');
                const next = items[idx + 1] || items[0];
                next.classList.add('bg-amber-100');
                next.scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (focused) focused.classList.remove('bg-amber-100');
                const prev = items[idx - 1] || items[items.length - 1];
                prev.classList.add('bg-amber-100');
                prev.scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter' && focused) {
                e.preventDefault();
                focused.dispatchEvent(new Event('mousedown'));
            } else if (e.key === 'Escape') {
                dropdown.classList.add('hidden');
                dropdown.innerHTML = '';
            }
        });
    })();

    // Trigger document type change on page load if old value exists (error repopulation)
    if (documentTypeSelect.value) {
        documentTypeSelect.dispatchEvent(new Event('change'));
    }

    // Source type change handler — identical behaviour to Receiving form
    sourceTypeSelect.addEventListener('change', function () {
        const sourceName = this.options[this.selectedIndex]?.getAttribute('data-source-name') ?? '';
        document.getElementById('sourceTypeField').classList.toggle('sm:col-span-2', !this.value);

        document.getElementById('externalOfficeFields').classList.add('hidden');
        document.getElementById('hospitalFields').classList.add('hidden');
        document.getElementById('spMemberFields').classList.add('hidden');
        document.getElementById('agencyNameField').classList.add('hidden');
        document.getElementById('clientNameField').classList.add('hidden');
        document.getElementById('municipalityField').classList.add('hidden');
        document.getElementById('contactFields').classList.add('hidden');

        const extOffice    = document.getElementById('external_office_id');
        const hospEl       = document.getElementById('hospital_id');
        const spEl         = document.getElementById('sp_member_id');
        const agencyEl     = document.getElementById('source_name_agency');
        const clientEl     = document.getElementById('source_name_client');
        const municipalityEl = document.getElementById('municipality_id');

        [extOffice, hospEl, spEl].forEach(el => { if (el) el.removeAttribute('required'); });
        if (municipalityEl) municipalityEl.removeAttribute('required');
        [agencyEl, clientEl].forEach(el => {
            if (el) { el.removeAttribute('required'); el.disabled = true; }
        });

        switch (sourceName) {
            case 'Provincial Government Offices':
                document.getElementById('externalOfficeFields').classList.remove('hidden');
                document.getElementById('contactFields').classList.remove('hidden');
                if (extOffice) extOffice.setAttribute('required', 'required');
                break;
            case 'Hospital':
                document.getElementById('hospitalFields').classList.remove('hidden');
                document.getElementById('contactFields').classList.remove('hidden');
                if (hospEl) hospEl.setAttribute('required', 'required');
                break;
            case 'SP Member':
                document.getElementById('spMemberFields').classList.remove('hidden');
                document.getElementById('contactFields').classList.remove('hidden');
                if (spEl) spEl.setAttribute('required', 'required');
                break;
            case 'Agency':
                document.getElementById('agencyNameField').classList.remove('hidden');
                document.getElementById('contactFields').classList.remove('hidden');
                if (agencyEl) { agencyEl.setAttribute('required', 'required'); agencyEl.disabled = false; }
                break;
            case 'Client':
                document.getElementById('clientNameField').classList.remove('hidden');
                document.getElementById('municipalityField').classList.remove('hidden');
                document.getElementById('contactFields').classList.remove('hidden');
                if (clientEl) { clientEl.setAttribute('required', 'required'); clientEl.disabled = false; }
                if (municipalityEl) municipalityEl.setAttribute('required', 'required');
                break;
        }
    });

    // File list with remove capability
    const selected = new DataTransfer();

    attachmentsInput.addEventListener('change', function () {
        Array.from(this.files).forEach(f => selected.items.add(f));
        this.files = selected.files;
        updateFileList();
    });

    function updateFileList() {
        fileList.innerHTML = '';
        if (selected.files.length === 0) return;
        Array.from(selected.files).forEach((file, index) => {
            const sz = (file.size / 1024 / 1024).toFixed(2);
            const item = document.createElement('div');
            item.className = 'flex min-w-0 items-center justify-between gap-3 p-3 border border-gray-200 rounded-lg bg-gray-50';
            item.innerHTML = `
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <svg class="h-8 w-8 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 truncate">${escapeHtml(file.name)}</p>
                        <p class="text-xs text-gray-500">${sz} MB</p>
                    </div>
                </div>
                <button type="button" onclick="removeFile(${index})"
                        class="ml-2 flex-shrink-0 p-1.5 text-red-600 hover:bg-red-50 rounded-lg transition">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            `;
            fileList.appendChild(item);
        });
    }

    window.removeFile = function (index) {
        const dt = new DataTransfer();
        Array.from(selected.files).forEach((f, i) => { if (i !== index) dt.items.add(f); });
        selected.items.clear();
        Array.from(dt.files).forEach(f => selected.items.add(f));
        attachmentsInput.files = selected.files;
        updateFileList();
    };

    // Submit button spinner with checklist validation
    form.addEventListener('submit', function (e) {
        if (resubmissionToggle.checked && isResubmissionRouting() && !resubmissionId.value) {
            e.preventDefault();
            showReceiveValidationFlash(['Select a previous document that needs resubmission.']);
            resubmissionSearch.focus();
            return false;
        }

        const invalidFields = Array.from(form.querySelectorAll(':invalid'));
        if (invalidFields.length > 0) {
            e.preventDefault();
            showReceiveValidationFlash(invalidFields.map(function(field) {
                const label = form.querySelector(`label[for="${field.id}"]`);
                const fieldName = label ? label.textContent.replace('*', '').trim() : field.name;
                if (field.id === 'source_contact_number' && field.validity.patternMismatch) {
                    return 'Contact number must contain 7 to 15 digits only.';
                }
                return fieldName + (field.validity.valueMissing ? ' is required.' : ' is invalid.');
            }));
            invalidFields[0].focus();
            return false;
        }

        if (attachmentsInput.files.length === 0) {
            e.preventDefault();
            showReceiveValidationFlash(['At least one attachment is required.']);
            return false;
        }

        // Validate required checklist items
        const requiredChecklists = document.querySelectorAll('.required-checklist');
        const uncheckedRequired = [];
        
        requiredChecklists.forEach(function(checkbox) {
            if (!checkbox.checked) {
                const label = document.querySelector(`label[for="${checkbox.id}"]`);
                const checklistName = label ? label.textContent.trim() : 'Unknown checklist';
                uncheckedRequired.push(checklistName);
            }
        });

        if (uncheckedRequired.length > 0) {
            e.preventDefault();
            showReceiveValidationFlash(
                uncheckedRequired.map(name => 'Required checklist item: ' + name)
            );
            return false;
        }

        // Validate MFR reference field when section is visible
        const mfrSection     = document.getElementById('mfrReferenceSection');
        const mfrHiddenInput = document.getElementById('referenced_document_id');
        if (mfrSection && !mfrSection.classList.contains('hidden')) {
            if (!mfrHiddenInput || !mfrHiddenInput.value) {
                e.preventDefault();
                const searchInput = document.getElementById('mfrCaseSearch');
                if (searchInput) {
                    searchInput.classList.add('border-red-400', 'ring-1', 'ring-red-400');
                    searchInput.focus();
                }
                showReceiveValidationFlash([
                    'Select the original Complaint or Administrative Case before submitting.'
                ]);
                return false;
            }
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = `
            <svg class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg"
                 fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
            </svg>
            Submitting…
        `;
    });

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        return String(text).replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[m]);
    }

    // Repopulate source type on page load after validation error
    if (sourceTypeSelect.value) {
        sourceTypeSelect.dispatchEvent(new Event('change'));
    }
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
