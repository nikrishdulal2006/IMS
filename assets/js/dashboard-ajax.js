'use strict';

(function () {
    const main = document.querySelector('main[data-view]');
    if (!main || !window.fetch || !window.AbortController || typeof initializeToastMessages !== 'function') return;

    const filters = 'form.search-form, form.dashboard-filter';
    const hasFilters = main.querySelector(filters + ', .pagination');
    if (!hasFilters && !main.querySelector('form[data-ajax]')) return;

    const status = document.createElement('div');
    status.className = 'sr-only';
    status.setAttribute('role', 'status');
    document.body.append(status);

    let pending = null;
    let debounce;
    let editingSearch = false;

    function cancelSearch() {
        clearTimeout(debounce);
        if (pending) {
            pending.abort();
            pending = null;
            main.removeAttribute('aria-busy');
            status.className = 'sr-only';
            status.textContent = '';
        }
    }

    function filterUrl(form) {
        const url = new URL(form.action);
        url.search = new URLSearchParams(new FormData(form));
        return url;
    }

    // Keep the theme and menu controls mounted. Use PHP's markup for counts,
    // dates, active navigation, validation messages and the filtered rows.
    function render(page, next, typing) {
        const active = document.activeElement;
        const focusId = main.contains(active) ? active.id : '';
        const topbar = main.querySelector('.topbar');
        const nextTopbar = next.querySelector('.topbar');
        const toolbar = typing && main.querySelector(':scope > .toolbar');
        const nextToolbar = typing && next.querySelector(':scope > .toolbar');
        if (!nextTopbar || (typing && (!toolbar || !nextToolbar))) throw new Error('Incomplete dashboard');

        document.title = page.title;
        for (const selector of ['#primary-navigation', '.page-heading-copy', '.notification-button']) {
            const current = document.querySelector(selector);
            const replacement = page.querySelector(selector);
            if (current && replacement && !current.isEqualNode(replacement)) current.replaceWith(replacement);
        }

        const period = main.querySelector('#overview-period');
        if (period) period.value = next.querySelector('#overview-period').value;

        // Keep the actual input (including its selection and mobile keyboard)
        // while the user types. Only the Clear link changes inside this form.
        if (typing) {
            const search = toolbar.querySelector('.search-form');
            const clear = nextToolbar.querySelector('.search-form a');
            search.querySelector('a')?.remove();
            if (clear) search.append(clear);
        }
        for (const child of [...main.children]) {
            if (child !== topbar && child !== toolbar) child.remove();
        }
        let before = toolbar || null;
        for (const child of [...next.children]) {
            if (child === nextToolbar) before = null;
            else if (child !== nextTopbar) main.insertBefore(child, before);
        }

        initializePrintActions();
        initializeToastMessages();
        if (focusId && !active.isConnected) document.getElementById(focusId)?.focus({ preventScroll: true });
        const result = main.querySelector('.table-result-count, .overview-date-range');
        status.className = 'sr-only';
        status.textContent = main.querySelector('.msg') ? '' : (result?.textContent.trim() || 'Updated.');
    }

    async function refresh(url, mode, body = null) {
        cancelSearch();
        const controller = new AbortController();
        pending = controller;
        const timeout = setTimeout(() => controller.abort(), 20000);
        const showProgress = setTimeout(() => {
            if (pending === controller) status.className = 'msg toast-message request-status';
        }, 350);
        main.setAttribute('aria-busy', 'true');
        status.className = 'sr-only';
        status.textContent = body ? 'Saving…' : 'Updating results…';
        if (body) {
            main.querySelectorAll('form button[type="submit"], .stock-adjust-form input[type="number"]')
                .forEach(control => control.disabled = true);
        }

        try {
            const response = await fetch(url, {
                method: body ? 'POST' : 'GET',
                body,
                mode: 'same-origin',
                cache: 'no-store',
                signal: controller.signal
            });
            if (controller !== pending) return;
            if (response.redirected) {
                location.replace(response.url);
                return;
            }
            if (!response.ok) throw new Error('Request failed');
            const html = await response.text();
            if (controller !== pending) return;
            const page = new DOMParser().parseFromString(html, 'text/html');
            const next = page.querySelector('main[data-view]');
            if (!next) throw new Error('Missing dashboard');
            if (next.dataset.view !== main.dataset.view) {
                // For example, staff may now be required to change their password.
                location.replace(url);
                return;
            }

            render(page, next, mode === 'typing');
            if (mode === 'page') {
                const results = main.querySelector('.table-result-count, .table-wrap');
                results?.scrollIntoView({ block: 'start' });
            }
            if (!body && mode !== 'history' && url.href !== location.href) {
                if (mode === 'typing' && editingSearch) history.replaceState(null, '', url);
                else history.pushState(null, '', url);
            }
            editingSearch = mode === 'typing';
        } catch (error) {
            if (controller !== pending) return;
            // A failed POST may already have committed. Never replay it.
            status.className = 'msg msg-error toast-message request-status';
            status.textContent = body
                ? 'Could not confirm the update. Refresh before trying again.'
                : 'Could not update results. Check your connection.';
            const retry = document.createElement('a');
            retry.href = url.href;
            retry.textContent = body ? 'Refresh' : 'Retry';
            status.append(retry);
        } finally {
            clearTimeout(showProgress);
            clearTimeout(timeout);
            if (controller === pending) {
                pending = null;
                main.removeAttribute('aria-busy');
            }
        }
    }

    // The existing confirmation listener gets the first chance to cancel stock out.
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || !main.contains(form)) return;
        if (form.matches(filters)) {
            event.preventDefault();
            refresh(filterUrl(form), 'filter');
        } else if (form.matches('form[data-ajax]')) {
            event.preventDefault();
            if (pending) return;
            const body = new FormData(form);
            if (event.submitter?.name) body.append(event.submitter.name, event.submitter.value);
            // A hidden input named "action" shadows the form.action property.
            const url = new URL(form.getAttribute('action') || location.href, document.baseURI);
            refresh(url, 'save', body);
        }
    });

    if (!hasFilters) return;

    main.addEventListener('input', event => {
        const input = event.target;
        if (!input.matches('.search-form input, .search-form select, .dashboard-filter select')) return;
        cancelSearch();
        if (input.type === 'search' && !event.isComposing) {
            debounce = setTimeout(() => refresh(filterUrl(input.form), 'typing'), 300);
        }
    });

    main.addEventListener('change', event => {
        const select = event.target;
        if (select.matches('.dashboard-filter select, .search-form[role="search"] select')) {
            refresh(filterUrl(select.form), 'filter');
        }
    });

    main.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey
            || event.shiftKey || event.altKey) return;
        const link = event.target.closest('.pagination a, .search-form a, .empty-state a');
        if (!link || link.target || link.hasAttribute('download')) return;
        const url = new URL(link.href);
        if (url.origin !== location.origin || url.searchParams.get('view') !== main.dataset.view) return;
        event.preventDefault();
        refresh(url, link.closest('.pagination') ? 'page' : 'filter');
    });

    window.addEventListener('popstate', () => refresh(new URL(location.href), 'history'));
})();
