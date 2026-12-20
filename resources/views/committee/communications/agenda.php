<?php
/**
 * Committee Communications — Schedule Agenda
 *
 * Variables supplied by CommitteeCommunicationsController::agendaShow():
 *   $comm                  array   committee_communications row + document joins
 *   $allCommittees         array   [{id, name}] all active committees
 *   $assignedCommitteeIds  array   int[] pre-selected from document_committees
 *   $spMembers             array   all active SP members
 *   $success               string|null
 *   $error                 string|null
 *   $errors                array
 */

$comm                 = $comm                 ?? [];
$allCommittees        = $allCommittees        ?? [];
$assignedCommitteeIds = $assignedCommitteeIds ?? [];
$spMembers            = $spMembers            ?? [];

$commId     = (int)    ($comm['id']          ?? 0);
$documentId = (int)    ($comm['document_id'] ?? 0);

$oldCommitteeIds   = old_get()['committee_ids']   ?? $assignedCommitteeIds;
$oldChairpersonIds = old_get()['chairperson_ids'] ?? [];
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

function agendaOld(string $key, string $default = ''): string
{
    $old = old_get();
    return htmlspecialchars((string) ($old[$key] ?? $default));
}

$headerTitle = $headerTitle ?? 'Agenda';
ob_start();
?>

<div class="space-y-6">

    <!-- Page header, consistent with Committee agenda pages -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary via-primary to-indigo-700 shadow-md">
        <div class="relative z-10 flex flex-col gap-4 px-5 py-6 sm:flex-row sm:items-center sm:px-8 sm:py-7">
            <a href="<?= BASE_URL ?>/committee/communications/show?id=<?= $commId ?>"
               class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white
                      transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
               aria-label="Back">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-blue-100">
                    Committee · Schedule Agenda
                </p>
                <h1 class="mt-1 break-words text-xl font-bold tracking-tight text-white sm:text-2xl">
                    <?= htmlspecialchars($comm['tracking_number'] ?? 'Schedule Agenda') ?>
                </h1>
            </div>
        </div>
        <div class="pointer-events-none absolute -right-10 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 right-32 h-72 w-72 rounded-full bg-white/5"></div>
    </section>

    <!-- Committee process information -->
    <section class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-600">Committee Process</p>
                <h2 class="mt-1 break-words text-lg font-bold text-emerald-900">Proceed to Agenda</h2>
                <p class="mt-1 text-xs text-emerald-700">
                    Set the hearing agenda details and participating committees for this communication.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <span class="inline-flex max-w-full rounded-full bg-white px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                    Communication
                </span>
                <?php if (!empty($comm['subject'])): ?>
                    <span class="inline-flex max-w-full rounded-full bg-white px-3 py-1 text-xs font-medium text-emerald-700 ring-1 ring-emerald-200">
                        <?= htmlspecialchars(mb_strimwidth($comm['subject'], 0, 80, '…')) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Agenda form (full width, consistent with Referred agenda) -->
    <form method="POST" action="<?= BASE_URL ?>/committee/communications/agenda"
          id="agendaForm" novalidate>
        <input type="hidden" name="comm_id" value="<?= $commId ?>">

        <div class="rounded-2xl border border-gray-200 bg-white p-6 space-y-6">

                <!-- Agenda details card -------------------------------------->
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">Agenda Details</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Fields marked <span class="text-red-500">*</span> are required.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                        <!-- Agenda Number ----------------------------------->
                        <div>
                            <label for="agenda_number"
                                   class="block text-sm font-semibold text-gray-700 mb-1">
                                Agenda Number <span class="text-red-500">*</span>
                            </label>
                            <div class="flex items-center gap-2 font-sans text-sm">
                                <span class="shrink-0 text-gray-600">AG -</span>
                                <input type="text"
                                       id="agenda_number"
                                       name="agenda_sequence"
                                       value="<?= agendaOld('agenda_sequence') ?>"
                                       maxlength="10"
                                       inputmode="text"
                                       pattern="[A-Za-z0-9]{1,10}"
                                       autocomplete="off"
                                       required
                                       data-validation-url="<?= htmlspecialchars(BASE_URL . '/committee/communications/agenda/validate-number', ENT_QUOTES, 'UTF-8') ?>"
                                       aria-describedby="agendaNumberStatus agendaNumberHelp"
                                       placeholder="001"
                                       class="min-w-0 flex-1 rounded-xl border border-gray-300 px-3 py-2
                                              font-sans text-sm focus:border-emerald-500 focus:outline-none
                                              focus:ring-2 focus:ring-emerald-500/20">
                                <span class="shrink-0 text-gray-600">- <?= (int) date('Y') ?></span>
                            </div>
                            <p id="agendaNumberStatus" class="mt-1 text-xs" role="status" aria-live="polite"></p>
                            <p id="agendaNumberHelp" class="mt-1.5 text-xs text-gray-400">
                                Enter the sequence only (up to 10 letters or digits). The <span class="font-mono">AG</span> prefix and current year are added automatically.
                            </p>
                        </div>

                        <!-- Agenda Type -------------------------------------->
                        <div>
                            <label for="agenda_type"
                                   class="block text-sm font-semibold text-gray-700 mb-1">
                                Agenda Type <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   id="agenda_type"
                                   name="agenda_type"
                                   value="<?= agendaOld('agenda_type') ?>"
                                   maxlength="100"
                                   required
                                   placeholder="e.g. Regular, Special, Public Hearing"
                                   class="block w-full rounded-xl border border-gray-300 px-3 py-2 text-sm
                                          focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        </div>

                        <!-- Date -------------------------------------------->
                        <div>
                            <label for="agenda_date"
                                   class="block text-sm font-semibold text-gray-700 mb-1">
                                Date <span class="text-red-500">*</span>
                            </label>
                            <input type="date"
                                   id="agenda_date"
                                   name="agenda_date"
                                   value="<?= agendaOld('agenda_date') ?>"
                                   required
                                   class="block w-full rounded-xl border border-gray-200 px-3 py-2 text-sm
                                          focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        </div>

                        <!-- Time -------------------------------------------->
                        <div>
                            <label for="agenda_time"
                                   class="block text-sm font-semibold text-gray-700 mb-1">
                                Time <span class="text-red-500">*</span>
                            </label>
                            <input type="time"
                                   id="agenda_time"
                                   name="agenda_time"
                                   value="<?= agendaOld('agenda_time') ?>"
                                   required
                                   class="block w-full rounded-xl border border-gray-200 px-3 py-2 text-sm
                                          focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        </div>

                        <!-- Venue ------------------------------------------->
                        <div class="sm:col-span-2">
                            <label for="venue"
                                   class="block text-sm font-semibold text-gray-700 mb-1">
                                Venue <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   id="venue"
                                   name="venue"
                                   value="<?= agendaOld('venue') ?>"
                                   maxlength="255"
                                   required
                                   placeholder="e.g. Committee Room 1, SP Building"
                                   class="block w-full rounded-xl border border-gray-200 px-3 py-2 text-sm
                                          focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        </div>

                        <!-- Remarks (optional) ------------------------------>
                        <div class="sm:col-span-2">
                            <label for="remarks"
                                   class="block text-sm font-semibold text-gray-700 mb-1">
                                Remarks
                                <span class="ml-1 font-normal text-gray-400 normal-case tracking-normal">(optional)</span>
                            </label>
                            <textarea id="remarks"
                                      name="remarks"
                                      rows="3"
                                      maxlength="1000"
                                      placeholder="Any additional notes about this agenda…"
                                      class="block w-full rounded-xl border border-gray-200 px-3 py-2 text-sm
                                             focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"><?= agendaOld('remarks') ?></textarea>
                        </div>

                    </div>

                <!-- Committees card ----------------------------------------->
                <section class="border-t border-gray-100 pt-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900">Committee(s)</h2>
                            <p class="mt-1 text-xs text-gray-400">Select at least one committee.</p>
                        </div>
                        <?php if (!empty($allCommittees)): ?>
                            <label for="selectAllCommittees" class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-blue-700">
                                <input type="checkbox" id="selectAllCommittees"
                                       class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                Select all
                            </label>
                        <?php endif; ?>
                    </div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <?php foreach ($allCommittees as $committee): ?>
                            <?php
                            $cId       = (int) $committee['id'];
                            $isLocked  = in_array($cId, array_map('intval', (array) $assignedCommitteeIds), true);
                            $checked   = $isLocked || in_array($cId, array_map('intval', (array) $oldCommitteeIds), true);
                            ?>
                            <label class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50
                                      <?= $isLocked ? 'cursor-not-allowed opacity-75' : 'cursor-pointer' ?>
                                      p-3 transition
                                      <?= $isLocked ? '' : 'hover:bg-blue-50 hover:border-blue-300' ?>
                                      has-[:checked]:bg-blue-50 has-[:checked]:border-blue-400">
                                <?php if ($isLocked): ?>
                                    <input type="hidden" name="committee_ids[]" value="<?= $cId ?>">
                                <?php endif; ?>
                                <input type="checkbox"
                                       value="<?= $cId ?>"
                                       <?= $checked ? 'checked' : '' ?>
                                       <?= $isLocked ? 'disabled' : 'name="committee_ids[]"' ?>
                                       class="committee-checkbox h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm font-medium text-gray-800">
                                    <?= htmlspecialchars($committee['name']) ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                        <?php if (empty($allCommittees)): ?>
                            <p class="col-span-2 text-sm text-gray-400">No active committees found.</p>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Chairpersons card (optional) ---------------------------->
                <?php if (!empty($spMembers)): ?>
                    <section class="border-t border-gray-100 pt-5">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-semibold text-gray-900">Chairpersons</h2>
                                <p class="mt-1 text-xs text-gray-400">Optional. Select the presiding SP members.</p>
                            </div>
                            <label for="selectAllChairpersons" class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-blue-700">
                                <input type="checkbox" id="selectAllChairpersons"
                                       class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                Select all
                            </label>
                        </div>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <?php foreach ($spMembers as $sp): ?>
                                <?php
                                $spId    = (int) $sp['sp_member_id'];
                                $checked = in_array($spId, array_map('intval', (array) $oldChairpersonIds), true);
                                $fullName = trim(
                                    ($sp['last_name'] ?? '') . ', ' .
                                    ($sp['first_name'] ?? '') .
                                    (!empty($sp['middle_name']) ? ' ' . $sp['middle_name'] : '') .
                                    (!empty($sp['suffix']) ? ', ' . $sp['suffix'] : '')
                                );
                                ?>
                                <label class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50
                                              p-3 cursor-pointer hover:bg-blue-50 hover:border-blue-300 transition
                                              has-[:checked]:bg-blue-50 has-[:checked]:border-blue-400">
                                    <input type="checkbox"
                                           name="chairperson_ids[]"
                                           value="<?= $spId ?>"
                                           <?= $checked ? 'checked' : '' ?>
                                           class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="text-sm font-medium text-gray-800">
                                        <?= htmlspecialchars($fullName) ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- Submit --------------------------------------------------->
                <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-5">
                    <a href="<?= BASE_URL ?>/committee/communications/show?id=<?= $commId ?>"
                       class="inline-flex items-center justify-center rounded-xl border border-gray-200
                              bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </a>
                    <button type="submit" id="submitBtn"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary
                                   px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0
                                     00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        Schedule Agenda
                    </button>
                </div>

        </div>

    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('agendaForm');
    const submitBtn = document.getElementById('submitBtn');
    const sequenceInput = document.getElementById('agenda_number');
    const status = document.getElementById('agendaNumberStatus');
    if (!form || !submitBtn || !sequenceInput || !status) return;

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
    setupSelectAll('selectAllChairpersons', 'input[name="chairperson_ids[]"]');

    let validationSequence = 0;
    let validationTimer = null;

    function showStatus(message, isAvailable) {
        status.className = 'mt-1 text-xs ' + (isAvailable ? 'text-green-700' : 'text-red-600');
        status.textContent = message;
    }

    async function validateAgendaNumber() {
        const requestSequence = ++validationSequence;
        const sequence = sequenceInput.value.trim();
        if (!/^[A-Za-z0-9]{1,10}$/.test(sequence)) {
            sequenceInput.setCustomValidity('Enter an agenda sequence containing 1 to 10 letters or digits.');
            showStatus('Enter an agenda sequence containing 1 to 10 letters or digits.', false);
            return false;
        }

        sequenceInput.setCustomValidity('');
        status.className = 'mt-1 text-xs text-gray-500';
        status.textContent = 'Checking agenda number...';

        const params = new URLSearchParams({
            comm_id: form.querySelector('input[name="comm_id"]').value,
            sequence: sequence
        });
        let response;
        let result;
        try {
            response = await fetch(sequenceInput.dataset.validationUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            result = await response.json();
        } catch (error) {
            if (requestSequence !== validationSequence) return false;
            throw error;
        }

        if (requestSequence !== validationSequence) return false;
        const available = response.ok && result.available === true;
        const message = result.message || 'Unable to verify this agenda number.';
        sequenceInput.setCustomValidity(available ? '' : message);
        showStatus(message, available);
        return available;
    }

    sequenceInput.addEventListener('input', function () {
        validationSequence++;
        sequenceInput.setCustomValidity('');
        status.textContent = '';
        window.clearTimeout(validationTimer);
        const sequence = sequenceInput.value.trim();
        if (!sequence) return;
        if (!/^[A-Za-z0-9]{1,10}$/.test(sequence)) {
            const message = 'Enter an agenda sequence containing 1 to 10 letters or digits.';
            sequenceInput.setCustomValidity(message);
            showStatus(message, false);
            return;
        }
        validationTimer = window.setTimeout(function () {
            validateAgendaNumber().catch(function () {
                sequenceInput.setCustomValidity('Unable to verify this agenda number. Please try again.');
                showStatus(sequenceInput.validationMessage, false);
            });
        }, 350);
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        window.clearTimeout(validationTimer);
        validateAgendaNumber().then(function (available) {
            if (!available || !form.checkValidity()) {
                form.reportValidity();
                sequenceInput.focus();
                return;
            }
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>Scheduling\u2026</span>';
            form.submit();
        }).catch(function () {
            sequenceInput.setCustomValidity('Unable to verify this agenda number. Please try again.');
            showStatus(sequenceInput.validationMessage, false);
            form.reportValidity();
        });
    });
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/app.php';
