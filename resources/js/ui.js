/**
 * The few behaviours of the relay's pages (no inline script: the CSP allows only this bundle).
 * - data-menu-toggle: opens and closes the sidebar on tablets and phones (data-open on [data-menu]).
 * - data-dialog-open="id" / data-dialog-close / data-dialog-open-on-load: native <dialog>s; a click on the backdrop closes.
 * - data-copy="text": copies text and says so on the button for a moment.
 * - data-confirm-input="value" + data-confirm-button: the button is enabled once the input holds exactly the value.
 */
document.querySelectorAll('[data-menu-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const menu = button.closest('[data-menu]');
        const open = !menu.hasAttribute('data-open');
        menu.toggleAttribute('data-open', open);
        button.setAttribute('aria-expanded', String(open));
    });
});

document.querySelectorAll('[data-dialog-open]').forEach((button) => {
    button.addEventListener('click', () => document.getElementById(button.dataset.dialogOpen)?.showModal());
});
document.querySelectorAll('dialog').forEach((dialog) => {
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
    dialog.querySelectorAll('[data-dialog-close]').forEach((button) => button.addEventListener('click', () => dialog.close()));
    if (dialog.hasAttribute('data-dialog-open-on-load')) {
        dialog.showModal();
    }
});

document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        const label = button.querySelector('[data-copy-label]');
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            if (label) {
                label.textContent = 'Copied';
                setTimeout(() => (label.textContent = 'Copy'), 2000);
            }
        } catch {
            if (label) {
                label.textContent = 'Select and copy';
            }
        }
    });
});

document.querySelectorAll('[data-confirm-input]').forEach((input) => {
    const button = input.form?.querySelector('[data-confirm-button]');
    if (!button) {
        return;
    }
    const update = () => (button.disabled = input.value !== input.dataset.confirmInput);
    input.addEventListener('input', update);
    update();
});
