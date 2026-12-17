// The table's row checkboxes belong to the batch form via HTML's form attribute.
function setupSelection(form) {
    const choices = [...form.elements].filter(field => field.name === 'ids[]');
    const selectPage = form.querySelector('[data-select-page]');
    const count = form.querySelector('[data-selection-count]');
    const submit = form.querySelector('[data-confirm-trigger]');
    const signup = form.querySelector('.bulk-signup');

    function sync() {
        const selected = choices.filter(field => field.checked).length;
        count.textContent = selected + ' selected';
        selectPage.disabled = choices.length === 0;
        selectPage.checked = selected > 0 && selected === choices.length;
        selectPage.indeterminate = selected > 0 && selected < choices.length;
        submit.disabled = selected === 0;
        if (signup) signup.hidden = selected === 0;
    }

    selectPage.addEventListener('change', () => {
        choices.forEach(field => { field.checked = selectPage.checked; });
        sync();
    });
    choices.forEach(field => field.addEventListener('change', sync));
    window.addEventListener('pageshow', sync);
    sync();
}

export function setupStaffActions() {
    const dialog = document.getElementById('staff-confirmation');
    if (!dialog) return;

    const bulk = document.getElementById('bulk-removal');
    const cancel = dialog.querySelector('[data-confirm-cancel]');
    const accept = dialog.querySelector('[data-confirm-accept]');
    const selection = dialog.querySelector('[data-confirm-selection]');
    const list = dialog.querySelector('[data-confirm-list]');
    let pending = null;
    let approved = null;

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!form.hasAttribute('data-confirm-title') || approved === form) return;
        event.preventDefault();
        if (dialog.open) return;

        const choices = [...form.elements].filter(field => field.name === 'ids[]' && field.checked);
        if (form === bulk && !choices.length) return;

        let message = form.dataset.confirmMessage;
        if (form.elements.remove_signup) {
            message += form.elements.remove_signup.checked
                ? ' Signup permission will also be removed for the deleted accounts.'
                : ' Any whitelist entries linked to deleted accounts will be available for signup again.';
        }
        dialog.querySelector('#confirmation-title').textContent = form.dataset.confirmTitle;
        dialog.querySelector('#confirmation-message').textContent = message;
        selection.hidden = !choices.length;
        dialog.querySelector('[data-confirm-count]').textContent = choices.length + ' selected';
        list.replaceChildren(...choices.map(field => {
            const item = document.createElement('li');
            item.textContent = field.dataset.selectionLabel;
            return item;
        }));
        accept.textContent = form.dataset.confirmAction;
        accept.classList.toggle('confirm-destructive', form.hasAttribute('data-destructive'));
        pending = { form, submitter: event.submitter };
        dialog.showModal();
        cancel.focus();
    });

    cancel.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        if (!dialog.open) pending = null;
    });
    accept.addEventListener('click', () => {
        if (!dialog.open || !pending) return;
        const { form, submitter } = pending;
        pending = null;
        dialog.close();
        approved = form;
        try {
            form.requestSubmit(submitter ?? undefined);
        } finally {
            approved = null;
        }
    });

    document.querySelectorAll('form[data-confirm-title] [data-confirm-trigger]').forEach(button => {
        if (button.form !== bulk) button.disabled = false;
    });
    if (bulk) setupSelection(bulk);
}
