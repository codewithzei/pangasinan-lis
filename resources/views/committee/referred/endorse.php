<?php
/**
 * Committee — Endorse Referred Document to Opinion Offices
 *
 * Variables supplied by CommitteeReferredController::endorseShow():
 *   $document       array        Full document row
 *   $cycle          array        Latest completed committee cycle
 *   $opinionOffices array        Active, non-deleted opinion offices
 *   $success        string|null
 *   $error          string|null
 *   $errors         array
 */

$document       = $document       ?? [];
$cycle          = $cycle          ?? [];
$opinionOffices = $opinionOffices ?? [];
$headerTitle    = $headerTitle    ?? 'Endorse Document';

$documentId = (int) ($document['id'] ?? 0);
$cycleId    = (int) ($cycle['id']    ?? 0);

ob_start();
?>

<div class="space-y-6">

    <!-- Page header, matching the Committee document detail header -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-4 px-5 py-6 sm:flex-row sm:items-center sm:px-8 sm:py-7">
            <a href="<?= BASE_URL ?>/committee/referred"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white
                      transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
               aria-label="Back to Referred Documents">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100">Committee · Endorse to Opinion Offices</p>
                <h1 class="mt-1 break-words text-xl font-bold tracking-tight text-white sm:text-2xl">
                    <?= htmlspecialchars($document['tracking_number'] ?? 'Document Details') ?>
                </h1>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <div class="space-y-6">

        <!-- Endorsement form is placed first, before document details -->
        <div>
            <form method="POST" action="<?= BASE_URL ?>/committee/referred/endorse"
                  id="endorseForm" novalidate>
                <input type="hidden" name="document_id" value="<?= $documentId ?>">
                <input type="hidden" name="cycle_id"    value="<?= $cycleId ?>">

                <div class="rounded-2xl border border-gray-200 bg-white p-6 space-y-6">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">Select Opinion Offices</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Check each office that should receive this document for review.
                            Hover over an abbreviation to see the full office name.
                        </p>
                    </div>

                    <?php if (empty($opinionOffices)): ?>
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                            No active opinion offices found. Please configure opinion offices in the master settings first.
                        </div>
                    <?php else: ?>
                        <!-- Office checklist -->
                        <div id="officeChecklistError" class="hidden rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                            Please select at least one opinion office.
                        </div>

                        <fieldset>
                            <legend class="sr-only">Opinion Offices</legend>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                                <?php foreach ($opinionOffices as $office): ?>
                                    <?php
                                    $abbr     = trim($office['abbreviation'] ?? '');
                                    $fullName = htmlspecialchars($office['name']);
                                    $label    = $abbr !== '' ? htmlspecialchars($abbr) : $fullName;
                                    $oldIds   = (array) (old_get()['office_ids'] ?? []);
                                    $checked  = in_array((string) $office['id'], $oldIds, true) ? 'checked' : '';
                                    $isOthers = strcasecmp(trim((string) ($office['name'] ?? '')), 'Others') === 0;
                                    ?>
                                    <label title="<?= $fullName ?>"
                                           class="office-label flex cursor-pointer items-center gap-2 rounded-xl border
                                                  border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700
                                                  transition hover:border-indigo-400 hover:bg-indigo-50
                                                  has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50
                                                  has-[:checked]:text-indigo-800">
                                        <input type="checkbox" name="office_ids[]"
                                               value="<?= (int) $office['id'] ?>"
                                               <?= $checked ?>
                                               <?= $isOthers ? 'data-others-checkbox="true"' : '' ?>
                                               class="h-4 w-4 rounded border-gray-300 text-indigo-600
                                                      focus:ring-indigo-500 office-checkbox">
                                        <span class="truncate"><?= $label ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>

                        <!-- Custom opinion offices -->
                        <div id="otherOfficesPanel" class="hidden rounded-xl border border-indigo-100 bg-indigo-50/40 p-4">
                            <div class="mb-3 flex items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-800">Other Opinion Offices</h3>
                                    <p class="mt-0.5 text-xs text-gray-500">Add one or more custom office names.</p>
                                </div>
                                <button type="button" id="addOtherOfficeBtn"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">
                                    <span aria-hidden="true">+</span> Add another
                                </button>
                            </div>
                            <div id="otherOfficesList" class="space-y-2">
                                <?php
                                $oldOtherNames = array_values(array_filter(array_map(
                                    static fn ($name): string => trim((string) $name),
                                    (array) (old_get()['other_office_names'] ?? [])
                                )));
                                if ($oldOtherNames === []) {
                                    $oldOtherNames = [''];
                                }
                                ?>
                                <?php foreach ($oldOtherNames as $oldOtherName): ?>
                                    <div class="other-office-row flex gap-2">
                                        <input type="text" name="other_office_names[]"
                                               maxlength="255"
                                               value="<?= htmlspecialchars($oldOtherName, ENT_QUOTES, 'UTF-8') ?>"
                                               class="block min-w-0 flex-1 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                               placeholder="e.g. Provincial Budget Office">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <p id="otherOfficesError" class="mt-2 hidden text-xs font-medium text-red-600">
                                Please enter at least one other opinion office name.
                            </p>
                        </div>

                        <!-- Select all / clear controls -->
                        <div class="flex gap-3 text-xs">
                            <button type="button" id="selectAllBtn"
                                    class="font-medium text-indigo-600 hover:text-indigo-800 transition">
                                Select all
                            </button>
                            <span class="text-gray-300">|</span>
                            <button type="button" id="clearAllBtn"
                                    class="font-medium text-gray-500 hover:text-gray-700 transition">
                                Clear all
                            </button>
                            <span id="selectedCount" class="ml-auto text-gray-400">0 selected</span>
                        </div>
                    <?php endif; ?>

                    <!-- Remarks -->
                    <div>
                        <label for="remarks"
                               class="block text-sm font-semibold text-gray-700 mb-1">
                            Remarks
                            <span class="font-normal text-gray-400">(optional)</span>
                        </label>
                        <textarea name="remarks" id="remarks" rows="3"
                                  class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm
                                         text-gray-800 focus:border-indigo-500 focus:outline-none focus:ring-2
                                         focus:ring-indigo-500/20"
                                  placeholder="Optional endorsement remarks…"><?= old('remarks') ?></textarea>
                    </div>

                    <!-- Action row -->
                    <div class="flex justify-end gap-3 border-t border-gray-100 pt-5">
                        <?php if (!empty($opinionOffices)): ?>
                            <button type="submit" id="endorseBtn"
                                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5
                                           text-sm font-semibold text-white hover:bg-indigo-700 transition
                                           disabled:opacity-60 disabled:cursor-not-allowed">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806
                                             3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806
                                             3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946
                                             3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946
                                             3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806
                                             3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806
                                             3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946
                                             3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946
                                             3.42 3.42 0 013.138-3.138z"/>
                                </svg>
                                Endorse to Selected Offices
                            </button>
                        <?php endif; ?>
                    </div>

                </div><!-- /card -->
            </form>
        </div>

        <!-- Full document details, matching the Committee Inbox detail layout -->
        <?php $documentTypeName = $document['document_type_name'] ?? '—'; ?>
        <section aria-label="<?= htmlspecialchars($documentTypeName) ?> document details">
            <?php
            $document['status'] = $document['status'] ?? '—';
            $document['source_type'] = $document['source_type'] ?? '—';
            $pageSubtitle = $document['tracking_number'] ?? 'Document Details';
            $detailBackUrl = BASE_URL . '/committee/referred';
            $detailBackLabel = 'Back to Referred Documents';
            $showMfrRelationship = false;
            $renderAsPartial = true;
            $showAssignmentDetails = true;
            require __DIR__ . '/document-show.php';
            ?>
        </section>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkboxes  = document.querySelectorAll('.office-checkbox');
    const selectAll   = document.getElementById('selectAllBtn');
    const clearAll    = document.getElementById('clearAllBtn');
    const countBadge  = document.getElementById('selectedCount');
    const errBox      = document.getElementById('officeChecklistError');
    const othersPanel = document.getElementById('otherOfficesPanel');
    const othersList  = document.getElementById('otherOfficesList');
    const addOthers   = document.getElementById('addOtherOfficeBtn');
    const othersError = document.getElementById('otherOfficesError');
    const form        = document.getElementById('endorseForm');
    const endorseBtn  = document.getElementById('endorseBtn');

    function updateCount() {
        const n = document.querySelectorAll('.office-checkbox:checked').length;
        if (countBadge) countBadge.textContent = n + ' selected';
        if (errBox && n > 0) errBox.classList.add('hidden');

        const othersChecked = document.querySelector('.office-checkbox[data-others-checkbox="true"]:checked');
        if (othersPanel) {
            othersPanel.classList.toggle('hidden', !othersChecked);
        }
        if (othersChecked && othersError) othersError.classList.add('hidden');
    }

    checkboxes.forEach(cb => cb.addEventListener('change', updateCount));
    updateCount();

    if (selectAll) {
        selectAll.addEventListener('click', function () {
            checkboxes.forEach(cb => { cb.checked = true; });
            updateCount();
        });
    }
    if (clearAll) {
        clearAll.addEventListener('click', function () {
            checkboxes.forEach(cb => { cb.checked = false; });
            updateCount();
        });
    }

    if (addOthers && othersList) {
        addOthers.addEventListener('click', function () {
            const row = document.createElement('div');
            row.className = 'other-office-row flex gap-2';
            row.innerHTML = '<input type="text" name="other_office_names[]" maxlength="255" class="block min-w-0 flex-1 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-800 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" placeholder="e.g. Provincial Budget Office"><button type="button" class="remove-other-office shrink-0 rounded-lg border border-gray-200 px-2.5 text-sm text-gray-500 hover:bg-white hover:text-red-600" aria-label="Remove opinion office">×</button>';
            othersList.appendChild(row);
            row.querySelector('input').focus();
        });

        othersList.addEventListener('click', function (event) {
            const removeButton = event.target.closest('.remove-other-office');
            if (removeButton) {
                removeButton.closest('.other-office-row').remove();
            }
        });
    }

    if (form && endorseBtn) {
        form.addEventListener('submit', function (e) {
            const checked = document.querySelectorAll('.office-checkbox:checked').length;
            if (checked === 0) {
                e.preventDefault();
                if (errBox) errBox.classList.remove('hidden');
                errBox && errBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                return;
            }

            const othersChecked = document.querySelector('.office-checkbox[data-others-checkbox="true"]:checked');
            if (othersChecked) {
                const names = Array.from(document.querySelectorAll('input[name="other_office_names[]"]'))
                    .map(input => input.value.trim())
                    .filter(Boolean);
                if (names.length === 0) {
                    e.preventDefault();
                    if (othersError) othersError.classList.remove('hidden');
                    othersError && othersError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    return;
                }
            }

            endorseBtn.disabled = true;
            endorseBtn.innerHTML =
                '<svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">' +
                '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>' +
                '<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>' +
                '</svg><span class="ml-2">Endorsing…</span>';
        });
    }
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
