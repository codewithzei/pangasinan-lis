<?php

declare(strict_types=1);

$view = (string) file_get_contents(__DIR__ . '/../resources/views/plenary/inbox/show.php');

$checks = [
    'Committee picker exposes a select-all control with a committee-specific label' =>
        str_contains($view, 'data-list-key="committees"')
        && str_contains($view, 'class="ar-select-all')
        && str_contains($view, 'data-select-label="committees"')
        && str_contains($view, 'Select all committees'),
    'Select-all control toggles all selectable options and updates the picker' =>
        str_contains($view, "var selectAll = widget.querySelector('.ar-select-all');")
        && str_contains($view, 'var allIds = items.filter(function (item) {')
        && str_contains($view, 'allIds.forEach(function (id) { selected.add(id); });')
        && str_contains($view, 'renderChips();')
        && str_contains($view, "var itemLabel = selectAll.dataset.selectLabel || 'members';"),
    'Blocked select-all displays the existing error toast instead of a browser alert' =>
        str_contains($view, "showErrorToast('Remove the selections in the other role before selecting all members here.')")
        && !str_contains($view, 'window.alert(')
        && str_contains($view, 'border-red-100 bg-red-50')
        && str_contains($view, "toast.setAttribute('role', 'alert')"),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }

    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "Plenary inbox committee select-all control: OK\n");
