import { Passkeys } from '@laravel/passkeys';
import './ui';

/**
 * Passkey buttons: sign in (login page), confirm the password (confirm page) and add a passkey (security page).
 * The routes are Fortify's passkey routes; the client sends the CSRF token itself.
 */
function showError(button, error) {
    const target = button.closest('[data-passkey-scope]')?.querySelector('[data-passkey-error]') ?? document.querySelector('[data-passkey-error]');
    if (target) {
        target.textContent = error?.message ?? 'That did not work. Try again.';
        target.classList.remove('hidden');
    }
}

function follow(response, fallback) {
    window.location.href = response?.redirect ?? fallback;
}

document.querySelectorAll('[data-passkey-login]').forEach((button) => {
    if (!Passkeys.isSupported()) {
        button.disabled = true;
        return;
    }
    button.addEventListener('click', async () => {
        try {
            const remember = () => document.querySelector('#remember')?.checked ?? false;
            follow(await Passkeys.verify({ remember }), '/dashboard');
        } catch (error) {
            showError(button, error);
        }
    });
});

document.querySelectorAll('[data-passkey-confirm]').forEach((button) => {
    if (!Passkeys.isSupported()) {
        button.disabled = true;
        return;
    }
    button.addEventListener('click', async () => {
        try {
            follow(await Passkeys.verify({ routes: { options: '/passkeys/confirm/options', submit: '/passkeys/confirm' } }), '/settings/security');
        } catch (error) {
            showError(button, error);
        }
    });
});

document.querySelectorAll('[data-passkey-register]').forEach((button) => {
    if (!Passkeys.isSupported()) {
        button.disabled = true;
        return;
    }
    button.addEventListener('click', async () => {
        const name = document.querySelector('[data-passkey-name]')?.value.trim() || 'Passkey';
        try {
            await Passkeys.register({ name });
            window.location.reload();
        } catch (error) {
            showError(button, error);
        }
    });
});
