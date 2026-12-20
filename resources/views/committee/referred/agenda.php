<?php
/**
 * Committee — Schedule Agenda
 *
 * Variables supplied by CommitteeReferredController::agendaShow():
 *   $document              array   Full document row
 *   $cycle                 array   Latest completed committee cycle
 *   $resolution            array   committee_opinion_resolutions row
 *   $allCommittees         array   All active committees
 *   $assignedCommitteeIds  array   Committee IDs from document_committees (preselect)
 *   $spMembers             array   All active SP members
 *   $success               string|null
 *   $error                 string|null
 *   $errors                array
 */

$document             = $document             ?? [];
$cycle                = $cycle                ?? [];
$resolution           = $resolution           ?? [];
$allCommittees             = $allCommittees             ?? [];
$assignedCommitteeIds      = $assignedCommitteeIds      ?? [];
$preselectedChairpersonIds = $preselectedChairpersonIds ?? [];
$spMembers                 = $spMembers                 ?? [];

$documentId = (int) ($document['id'] ?? 0);
$cycleId    = (int) ($cycle['id']    ?? 0);
$isResetReschedule = $isResetReschedule ?? false;
$agendaSourceUrl = $isResetReschedule
    ? BASE_URL . '/committee/hearing?tab=reset'
    : BASE_URL . '/committee/referred?tab=ready_for_agenda';

// Old input helper for repopulation
$oldCommitteeIds   = old_get()['committee_ids']   ?? $assignedCommitteeIds;
$oldChairpersonIds = old_get()['chairperson_ids'] ?? $preselectedChairpersonIds;
$selectedCommitteeIds = array_fill_keys(array_map('intval', (array) $oldCommitteeIds), true);
$selectedChairpersonIds = array_fill_keys(array_map('intval', (array) $oldChairpersonIds), true);
usort($allCommittees, static function (array $a, array $b) use ($selectedCommitteeIds): int {
    $aSelected = isset($selectedCommitteeIds[(int) ($a['id'] ?? 0)]);
    $bSelected = isset($selectedCommitteeIds[(int) ($b['id'] ?? 0)]);
    return $aSelected === $bSelected ? 0 : ($aSelected ? -1 : 1);
});
usort($spMembers, static function (array $a, array $b) use ($selectedChairpersonIds): int {
    $aSelected = isset($selectedChairpersonIds[(int) ($a['sp_member_id'] ?? 0)]);
    $bSelected = isset($selectedChairpersonIds[(int) ($b['sp_member_id'] ?? 0)]);
    return $aSelected === $bSelected ? 0 : ($aSelected ? -1 : 1);
});
$headerTitle       = $headerTitle ?? 'Agenda';

ob_start();
?>

<div class="space-y-6">

    <!-- Page header, consistent with Committee document detail pages -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-4 px-5 py-6 sm:flex-row sm:items-center sm:px-8 sm:py-7">
            <a href="<?= htmlspecialchars($agendaSourceUrl) ?>"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white
                      transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
               aria-label="Back">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100">
                    <?= $isResetReschedule ? 'Committee · Reschedule Agenda' : 'Committee · Schedule Agenda' ?>
                </p>
                <h1 class="mt-1 break-words text-xl font-bold tracking-tight text-white sm:text-2xl">
                    <?= htmlspecialchars($document['tracking_number'] ?? ($isResetReschedule ? 'Reschedule Agenda' : 'Schedule Agenda')) ?>
                </h1>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <!-- Committee process information is placed first -->
    <section class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-600">Committee Process</p>
                <h2 class="mt-1 break-words text-lg font-bold text-emerald-900">Proceed to Agenda</h2>
                <p class="mt-1 text-xs text-emerald-700">Committee resolution approved for scheduling.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <span class="inline-flex rounded-full bg-white px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                    Cycle #<?= (int) ($cycle['cycle_number'] ?? 0) ?>
                </span>
                <?php if (!empty($resolution['resolved_at'])): ?>
                    <span class="inline-flex rounded-full bg-white px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                        Resolved <?= htmlspecialchars(date('M j, Y', strtotime($resolution['resolved_at']))) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Agenda form (full width, above complete document details) -->
    <div class="w-full">
            <form method="POST" action="<?= BASE_URL ?>/committee/referred/agenda"
                  id="agendaForm" novalidate>
                <input type="hidden" name="document_id" value="<?= $documentId ?>">
                <input type="hidden" name="cycle_id"    value="<?= $cycleId ?>">

                <div class="rounded-2xl border border-gray-200 bg-white p-6 space-y-6">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">Agenda Details</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Fields marked <span class="text-red-500">*</span> are required.
                        </p>
                    </div>

                    <!-- Agenda Number + Type -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="agendaNumber" class="block text-sm font-semibold text-gray-700 mb-1">
                                Agenda Number <span class="text-red-500">*</span>
                            </label>
                            <div class="flex items-center gap-2 font-sans text-sm">
                                <span class="shrink-0 text-gray-600">AG -</span>
                                <input type="text" name="agenda_sequence" id="agendaNumber"
                                       value="<?= old('agenda_sequence') ?>"
                                       maxlength="10" inputmode="text" pattern="[A-Za-z0-9]{1,10}"
                                       required autocomplete="off"
                                       data-validation-url="<?= htmlspecialchars(BASE_URL . '/committee/referred/agenda/validate-number', ENT_QUOTES, 'UTF-8') ?>"
                                       class="min-w-0 flex-1 rounded-xl border border-gray-300 px-3 py-2
                                              font-sans text-sm focus:border-emerald-500 focus:outline-none
                                              focus:ring-2 focus:ring-emerald-500/20"
                                       placeholder="e.g. 001">
                                <span class="shrink-0 text-gray-600">- <?= (int) date('Y') ?></span>
                            </div>
                            <p id="agendaNumberError" class="mt-1 hidden text-xs font-medium text-red-600">
                                Agenda number sequence must contain 1 to 10 letters or digits.
                            </p>
                            <p id="agendaNumberStatus" class="mt-1 text-xs" role="status" aria-live="polite"></p>
                            <p class="mt-1.5 text-xs text-gray-400">
                                Enter the sequence only (up to 10 letters or digits). <span class="font-mono">AG</span> and the current year are added automatically.
                            </p>
                        </div>
                        <div>
                            <label for="agendaType" class="block text-sm font-semibold text-gray-700 mb-1">
                                Agenda Type
                                <span class="font-normal text-gray-400">(optional)</span>
                            </label>
                            <input type="text" name="agenda_type" id="agendaType"
                                   value="<?= old('agenda_type') ?>"
                                   class="block w-full rounded-xl border border-gray-200 px-3 py-2 text-sm
                                          focus:border-emerald-500 focus:outline-none focus:ring-2
                                          focus:ring-emerald-500/20"
                                   placeholder="e.g. Public Hearing">
                        </div>
                    </div>

                    <!-- Date + Time -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="agendaDate" class="block text-sm font-semibold text-gray-700 mb-1">
                                Date <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="agenda_date" id="agendaDate"
                                   value="<?= old('agenda_date') ?>"
                                   class="block w-full rounded-xl border border-gray-200 px-3 py-2 text-sm
                                          focus:border-emerald-500 focus:outline-none focus:ring-2
                                          focus:ring-emerald-500/20" required>
                            <p id="dateError" class="mt-1 hidden text-xs font-medium text-red-600">Date is required.</p>
                        </div>
                        <div>
                            <label for="agendaTime" class="block text-sm font-semibold text-gray-700 mb-1">
                                Time <span class="text-red-500">*</span>
                            </label>
                            <input type="time" name="agenda_time" id="agendaTime"
                                   value="<?= old('agenda_time') ?>"
                                   class="block w-full rounded-xl border border-gray-200 px-3 py-2 text-sm
                                          focus:border-emerald-500 focus:outline-none focus:ring-2
                                          focus:ring-emerald-500/20" required>
                            <p id="timeError" class="mt-1 hidden text-xs font-medium text-red-600">Time is required.</p>
                        </div>
                    </div>

                    <!-- Venue -->
                    <div>
                        <label for="agendaVenue" class="block text-sm font-semibold text-gray-700 mb-1">
                            Venue
                            <span class="font-normal text-gray-400">(optional)</span>
                        </label>
                        <input type="text" name="venue" id="agendaVenue"
                               value="<?= old('venue') ?>"
                               class="block w-full rounded-xl border border-gray-200 px-3 py-2 text-sm
                                      focus:border-emerald-500 focus:outline-none focus:ring-2
                                      focus:ring-emerald-500/20"
                               placeholder="e.g. Session Hall, SP Building">
                    </div>

                    <!-- Committees multiselect -->
                    <div>
                        <div class="mb-2 flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="block text-sm font-semibold text-gray-700 mb-1">
                                    Committee(s) <span class="text-red-500">*</span>
                                </p>
                                <p class="text-xs text-gray-400">
                                    The committee assigned by Plenary is pre-selected and cannot be removed. You may add additional committees.
                                </p>
                            </div>
                            <?php if (!empty($allCommittees)): ?>
                                <label for="selectAllCommittees" class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-emerald-700">
                                    <input type="checkbox" id="selectAllCommittees"
                                           class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                    Select all
                                </label>
                            <?php endif; ?>
                        </div>
                        <p id="committeeError" class="mb-2 hidden text-xs font-medium text-red-600">
                            At least one committee must be selected.
                        </p>
                        <?php if (empty($allCommittees)): ?>
                            <p class="text-sm text-amber-700 bg-amber-50 rounded-xl p-3">No active committees found.</p>
                        <?php else: ?>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 max-h-48 overflow-y-auto
                                        rounded-xl border border-gray-200 p-3">
                                <?php foreach ($allCommittees as $comm): ?>
                                    <?php
                                    $committeeId = (int) $comm['id'];
                                    $isPreselected = in_array($committeeId, array_map('intval', $oldCommitteeIds), true);
                                    $isLocked = in_array($committeeId, array_map('intval', $assignedCommitteeIds), true);
                                    ?>
                                    <label class="flex <?= $isLocked ? 'cursor-not-allowed' : 'cursor-pointer' ?> items-center gap-2 rounded-lg px-2 py-1.5
                                                  hover:bg-gray-50 transition text-sm text-gray-700 committee-label">
                                        <?php if ($isLocked): ?>
                                            <input type="hidden" name="committee_ids[]" value="<?= $committeeId ?>">
                                        <?php endif; ?>
                                        <input type="checkbox"
                                               value="<?= $committeeId ?>"
                                               <?= $isPreselected ? 'checked' : '' ?>
                                               <?= $isLocked ? 'disabled' : 'name="committee_ids[]"' ?>
                                               class="h-4 w-4 rounded border-gray-300 text-emerald-600
                                                      focus:ring-emerald-500 committee-checkbox">
                                        <?= htmlspecialchars($comm['name']) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Chairpersons multiselect -->
                    <div>
                        <div class="mb-2 flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="block text-sm font-semibold text-gray-700 mb-1">
                                    Chairperson(s) <span class="text-red-500">*</span>
                                </p>
                                <p class="text-xs text-gray-400">
                                    Document authors are pre-selected and cannot be removed. You may add additional chairpersons.
                                </p>
                            </div>
                            <?php if (!empty($spMembers)): ?>
                                <label for="selectAllChairpersons" class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-emerald-700">
                                    <input type="checkbox" id="selectAllChairpersons"
                                           class="h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                    Select all
                                </label>
                            <?php endif; ?>
                        </div>
                        <p id="chairpersonError" class="mb-2 hidden text-xs font-medium text-red-600">
                            At least one chairperson must be selected.
                        </p>
                        <?php if (empty($spMembers)): ?>
                            <p class="text-sm text-amber-700 bg-amber-50 rounded-xl p-3">No active SP members found.</p>
                        <?php else: ?>
                            <!-- Search filter -->
                            <div class="relative mb-2">
                                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input type="text" id="spSearch" placeholder="Filter SP members…"
                                       class="block w-full rounded-xl border border-gray-200 py-2 pl-9 pr-3 text-sm
                                              focus:border-emerald-500 focus:outline-none focus:ring-2
                                              focus:ring-emerald-500/20">
                            </div>
                            <div id="spMemberList"
                                 class="grid grid-cols-1 gap-1 sm:grid-cols-2 max-h-52 overflow-y-auto
                                        rounded-xl border border-gray-200 p-3">
                                <?php foreach ($spMembers as $sp): ?>
                                    <?php
                                    $spId         = (int) $sp['sp_member_id'];
                                    $fullName     = trim(implode(' ', array_filter([
                                        $sp['first_name'], $sp['middle_name'], $sp['last_name'], $sp['suffix']
                                    ])));
                                    $isPreselected = in_array($spId, array_map('intval', $oldChairpersonIds), true);
                                    $isLocked = in_array($spId, array_map('intval', $preselectedChairpersonIds), true);
                                    ?>
                                    <label class="sp-member-label flex <?= $isLocked ? 'cursor-not-allowed' : 'cursor-pointer' ?> items-center gap-2 rounded-lg
                                                  px-2 py-1.5 hover:bg-gray-50 transition text-sm text-gray-700">
                                        <?php if ($isLocked): ?>
                                            <input type="hidden" name="chairperson_ids[]" value="<?= $spId ?>">
                                        <?php endif; ?>
                                        <input type="checkbox"
                                               value="<?= $spId ?>"
                                               <?= $isPreselected ? 'checked' : '' ?>
                                               <?= $isLocked ? 'disabled' : 'name="chairperson_ids[]"' ?>
                                               class="h-4 w-4 rounded border-gray-300 text-emerald-600
                                                      focus:ring-emerald-500 chairperson-checkbox">
                                        <span class="sp-name truncate"><?= htmlspecialchars($fullName) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Remarks / Notes -->
                    <div>
                        <label for="agendaRemarks" class="block text-sm font-semibold text-gray-700 mb-1">
                            Remarks / Notes
                            <span class="font-normal text-gray-400">(optional)</span>
                        </label>
                        <textarea name="remarks" id="agendaRemarks" rows="3"
                                  class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm
                                         text-gray-800 focus:border-emerald-500 focus:outline-none focus:ring-2
                                         focus:ring-emerald-500/20"
                                  placeholder="Optional agenda notes or instructions…"><?= old('remarks') ?></textarea>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-5">
                        <button type="submit" id="saveAgendaBtn"
                                class="inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-2.5
                                       text-sm font-semibold text-white hover:bg-indigo-700 transition">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            Save Agenda
                        </button>
                    </div>

                </div>
            </form>
    </div>

    <!-- Complete document details, always after the committee process and agenda form -->
    <div class="w-full space-y-4">
        <?php
        $pageSubtitle = $document['tracking_number'] ?? 'Document Details';
        $detailBackUrl = $agendaSourceUrl;
        $detailBackLabel = $isResetReschedule ? 'Back to Reset' : 'Back to Ready for Agenda';
        $showMfrRelationship = false;
        $renderAsPartial = true;
        require __DIR__ . '/document-show.php';
        ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form           = document.getElementById('agendaForm');
    const saveBtn        = document.getElementById('saveAgendaBtn');
    const agendaNumberInput = document.getElementById('agendaNumber');
    const agendaNumberErr   = document.getElementById('agendaNumberError');
    const agendaNumberStatus = document.getElementById('agendaNumberStatus');
    const dateInput      = document.getElementById('agendaDate');
    const timeInput      = document.getElementById('agendaTime');
    const dateErr        = document.getElementById('dateError');
    const timeErr        = document.getElementById('timeError');
    const committeeErr   = document.getElementById('committeeError');
    const chairpersonErr = document.getElementById('chairpersonError');
    const spSearch       = document.getElementById('spSearch');
    const spList         = document.getElementById('spMemberList');
    let numberValidationSequence = 0;
    let numberValidationTimer = null;
    if (!form) return;

    function setupSelectAll(masterId, itemSelector) {
        const master = document.getElementById(masterId);
        const items = Array.from(form.querySelectorAll(itemSelector));
        if (!master || items.length === 0) return;

        function updateMaster() {
            const checkedCount = items.filter(function (item) { return item.checked; }).length;
            master.checked = checkedCount === items.length;
            master.indeterminate = checkedCount > 0 && checkedCount < items.length;
        }

        master.addEventListener('change', function () {
            items.forEach(function (item) {
                if (!item.disabled) item.checked = master.checked;
            });
            updateMaster();
        });
        items.forEach(function (item) {
            item.addEventListener('change', updateMaster);
        });
        updateMaster();
    }

    setupSelectAll('selectAllCommittees', '.committee-checkbox');
    setupSelectAll('selectAllChairpersons', '.chairperson-checkbox');

    function showAgendaNumberStatus(message, available) {
        agendaNumberStatus.className = 'mt-1 text-xs ' + (available ? 'text-green-700' : 'text-red-600');
        agendaNumberStatus.textContent = message;
    }

    async function validateAgendaNumber() {
        const requestSequence = ++numberValidationSequence;
        const sequence = agendaNumberInput.value.trim();
        if (!/^[A-Za-z0-9]{1,10}$/.test(sequence)) {
            agendaNumberInput.setCustomValidity('Enter an agenda sequence containing 1 to 10 letters or digits.');
            showAgendaNumberStatus('Enter an agenda sequence containing 1 to 10 letters or digits.', false);
            return false;
        }

        agendaNumberInput.setCustomValidity('');
        agendaNumberStatus.className = 'mt-1 text-xs text-gray-500';
        agendaNumberStatus.textContent = 'Checking agenda number...';

        const params = new URLSearchParams({
            document_id: form.querySelector('input[name="document_id"]').value,
            cycle_id: form.querySelector('input[name="cycle_id"]').value,
            sequence: sequence
        });
        let response;
        let result;
        try {
            response = await fetch(agendaNumberInput.dataset.validationUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            result = await response.json();
        } catch (error) {
            if (requestSequence !== numberValidationSequence) return false;
            throw error;
        }

        if (requestSequence !== numberValidationSequence) return false;
        const available = response.ok && result.available === true;
        const message = result.message || 'Unable to verify this agenda number.';
        agendaNumberInput.setCustomValidity(available ? '' : message);
        showAgendaNumberStatus(message, available);
        return available;
    }

    // SP member live filter
    if (spSearch && spList) {
        spSearch.addEventListener('input', function () {
            const q = this.value.toLowerCase();
            spList.querySelectorAll('.sp-member-label').forEach(function (lbl) {
                const name = (lbl.querySelector('.sp-name') || {}).textContent || '';
                lbl.style.display = name.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }

    // Form validation
    if (form && saveBtn) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            let valid = true;

            if (!agendaNumberInput || !/^[A-Za-z0-9]{1,10}$/.test(agendaNumberInput.value.trim())) {
                valid = false;
                if (agendaNumberErr) agendaNumberErr.classList.remove('hidden');
            }

            if (!dateInput || !dateInput.value) {
                valid = false;
                if (dateErr) dateErr.classList.remove('hidden');
            }
            if (!timeInput || !timeInput.value) {
                valid = false;
                if (timeErr) timeErr.classList.remove('hidden');
            }
            const checkedCommittees  = document.querySelectorAll('.committee-checkbox:checked').length;
            const checkedChairpersons= document.querySelectorAll('.chairperson-checkbox:checked').length;

            if (checkedCommittees === 0) {
                valid = false;
                if (committeeErr) committeeErr.classList.remove('hidden');
            }
            if (checkedChairpersons === 0) {
                valid = false;
                if (chairpersonErr) chairpersonErr.classList.remove('hidden');
            }

            if (valid) {
                window.clearTimeout(numberValidationTimer);
                validateAgendaNumber().then(function (available) {
                    if (!available) return;
                    saveBtn.disabled = true;
                    saveBtn.innerHTML =
                        '<svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">' +
                        '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>' +
                        '<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>' +
                        '</svg><span class="ml-2">Saving…</span>';
                    form.submit();
                }).catch(function () {
                    agendaNumberInput.setCustomValidity('Unable to verify this agenda number. Please try again.');
                    showAgendaNumberStatus(agendaNumberInput.validationMessage, false);
                });
            }
        });
    }

    // Clear error on interaction
    if (agendaNumberInput && agendaNumberErr) {
        agendaNumberInput.addEventListener('input', function () {
            numberValidationSequence++;
            agendaNumberInput.setCustomValidity('');
            agendaNumberErr.classList.add('hidden');
            agendaNumberStatus.textContent = '';
            window.clearTimeout(numberValidationTimer);

            const sequence = agendaNumberInput.value.trim();
            if (!sequence) return;
            if (!/^[A-Za-z0-9]{1,10}$/.test(sequence)) {
                agendaNumberErr.classList.remove('hidden');
                return;
            }
            numberValidationTimer = window.setTimeout(function () {
                validateAgendaNumber().catch(function () {
                    agendaNumberInput.setCustomValidity('Unable to verify this agenda number. Please try again.');
                    showAgendaNumberStatus(agendaNumberInput.validationMessage, false);
                });
            }, 350);
        });
    }
    if (dateInput && dateErr)  dateInput.addEventListener('change', () => dateErr.classList.add('hidden'));
    if (timeInput && timeErr)  timeInput.addEventListener('change', () => timeErr.classList.add('hidden'));

    document.querySelectorAll('.committee-checkbox').forEach(cb =>
        cb.addEventListener('change', () => committeeErr && committeeErr.classList.add('hidden'))
    );
    document.querySelectorAll('.chairperson-checkbox').forEach(cb =>
        cb.addEventListener('change', () => chairpersonErr && chairpersonErr.classList.add('hidden'))
    );
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
