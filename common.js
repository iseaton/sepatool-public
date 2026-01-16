function confirmNavigateWithMessage(url, message) {
    if (confirm(message)) {
        window.location.href = url;
    }
}

function selectAllCheckboxes() {
    const source = document.getElementsByName('select_all')[0];
    const checkboxes = document.getElementsByName('select_row[]');
    if (checkboxes.length > 250) {
        alert('You can only select up to 250 members.');
        source.checked = false;
    } else {
        for (const checkbox of checkboxes) {
            if (!checkbox.disabled) checkbox.checked = source.checked;
        }
    }
}

function doForSelected(task) {
    const checkboxes = document.getElementsByName('select_row[]');
    const selection = [];
    for (const checkbox of checkboxes) {
        if (!checkbox.disabled && checkbox.checked) {
            selection.push(checkbox.value)
        }
    }
    if (selection.length < 1) {
        alert('At least one member must be selected.');
    } else {
        if (task == 'make_debit') {
            window.location.href = 'make_debit_for_selected.php?ids='+selection;
        } else if (task == 'modify') {
            form = document.forms['modify_values'];
            status = form['new_status'].value;
            group = form['new_group'].value;
            charge = form['new_charge'].value;
            url = 'modify_selected.php?new_status='+status+'&new_group='+group+'&new_charge='+charge+'&ids='+selection;
            confirmNavigateWithMessage(url, 'Are you sure you want to modify these members?');
        } else if (task == 'delete') {
            confirmNavigateWithMessage('delete_selected.php?ids='+selection, 'Are you sure you want to delete these members?');
        }
    }
}
