

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

if (document.body.classList.contains('admin-app')) {
    const confirmed = new WeakSet();
    const dialog = document.querySelector('#admin-confirm');
    let pendingForm = null;
    let pendingSubmitter = null;
    let syncing = false;
    let dirty = false;
    const syncLabel = document.querySelector('[data-sync-label]');
    const mobileNav = window.matchMedia('(max-width: 1023px)');
    const sidebar = document.querySelector('#admin-sidebar');
    const setMenu = (open) => {
        const active = mobileNav.matches && open;
        document.body.classList.toggle('menu-open', active);
        document.querySelector('[data-menu-toggle]')?.setAttribute('aria-expanded', String(active));
        if (!active && sidebar.contains(document.activeElement)) document.querySelector('[data-menu-toggle]')?.focus();
        sidebar.inert = mobileNav.matches && !active;
        if (active) sidebar.querySelector('[data-close-menu]')?.focus();
    };
    setMenu(false);
    mobileNav.addEventListener('change', () => setMenu(false));
    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-menu-toggle]')) setMenu(!document.body.classList.contains('menu-open'));
        if (event.target.closest('[data-close-menu]')) setMenu(false);
        if (event.target.closest('[data-refresh-admin]')) refresh(true);
    });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setMenu(false); });
    document.addEventListener('input', (event) => {
        if (event.target.closest('[data-admin-content] form')) {
            dirty = true;
            syncLabel.textContent = 'Updates paused while editing';
        }
    });
    document.addEventListener('change', (event) => {
        if (event.target.closest('[data-admin-content] form')) dirty = true;
    });
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (form.dataset.confirm && !confirmed.has(form)) {
            event.preventDefault();
            pendingForm = form;
            pendingSubmitter = event.submitter;
            dialog.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
            dialog.showModal();
            return;
        }
        confirmed.delete(form);
        if (form.method.toLowerCase() === 'post' && form !== dialog.querySelector('form')) {
            form.setAttribute('aria-busy', 'true');
            for (const button of form.querySelectorAll('button[type="submit"],button:not([type])')) {
                button.disabled = true;
                button.dataset.originalText = button.textContent;
                button.textContent = 'Saving…';
            }
        }
    });
    dialog.addEventListener('close', () => {
        if (dialog.returnValue === 'confirm' && pendingForm) {
            confirmed.add(pendingForm);
            pendingForm.requestSubmit(pendingSubmitter || undefined);
        }
        pendingForm = null;
        pendingSubmitter = null;
        dialog.returnValue = '';
    });
    async function refresh(manual = false) {
        if (syncing || document.hidden || dialog.open) return;
        if (dirty || document.activeElement?.closest('[data-admin-content] form')) {
            syncLabel.textContent = 'Updates paused while editing';
            return;
        }
        syncing = true;
        if (manual) syncLabel.textContent = 'Refreshing…';
        try {
            const response = await fetch(window.location.href, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (response.redirected || response.status === 401 || response.status === 403) {
                syncLabel.textContent = 'Session changed · reload to sign in';
                return;
            }
            if (!response.ok) throw new Error('Unavailable');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const content = page.querySelector('[data-admin-content]');
            if (!content) throw new Error('Unexpected response');
            // Recheck after the request: a form may have been edited in flight.
            if (dirty || dialog.open || document.activeElement?.closest('[data-admin-content] form')) return;
            for (const flash of content.querySelectorAll('.admin-flash.success')) flash.remove();
            document.querySelector('[data-admin-content]').replaceWith(content);
            for (const badge of document.querySelectorAll('[data-admin-attention]')) {
                const replacement = [...page.querySelectorAll('[data-admin-attention]')].find((node) => node.dataset.adminAttention === badge.dataset.adminAttention);
                if (replacement) { badge.textContent = replacement.textContent; badge.hidden = replacement.hidden; }
            }
            syncLabel.textContent = `Updated ${content.dataset.syncedAt}`;
        } catch (_) {
            syncLabel.textContent = 'Could not refresh · retry ↻';
        } finally { syncing = false; }
    }
    // Forms and action pages keep drafts intact; monitoring pages refresh from the shared database.
    window.setInterval(() => refresh(), 15000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    window.addEventListener('pageshow', () => {
        for (const button of document.querySelectorAll('button[data-original-text]')) {
            button.disabled = false;
            button.textContent = button.dataset.originalText;
        }
        for (const form of document.querySelectorAll('form[aria-busy]')) form.removeAttribute('aria-busy');
    });
}

document.addEventListener('change', (event) => {
    if (!event.target.matches('[data-campus-location]')) return;
    const option = event.target.selectedOptions[0];
    const form = event.target.form;
    if (!form || !option.dataset.lat) return;
    for (const [field, key] of [['pickup_name','name'],['pickup_lat','lat'],['pickup_lng','lng']]) {
        form.elements[field].value = option.dataset[key];
        form.elements[field].dispatchEvent(new Event('input', { bubbles: true }));
    }
});
