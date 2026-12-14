// A dashboard belongs to the identity/session that rendered it, not a later tab's account.
(() => {
    const config = document.querySelector('meta[name="app-session-context"]');
    if (!config) return;
    const context = config.content;
    const storageKey = `mmd-session:${new URL(config.dataset.statusUrl).pathname}`;
    try { localStorage.setItem(storageKey, context); } catch (_) { /* Storage may be disabled. */ }
    const originalFetch = window.fetch.bind(window);
    if (config.dataset.protected !== '1') {
        if (config.dataset.authEntry === '1') {
            let busy = false;
            const checkEntry = async () => {
                if (busy || document.hidden) return;
                busy = true;
                try {
                    const response = await originalFetch(config.dataset.statusUrl, {credentials: 'same-origin', cache: 'no-store', headers: {Accept: 'application/json'}});
                    if (response.ok && (await response.json()).authenticated) location.replace(config.dataset.changeUrl);
                } catch (_) { /* Keep the form usable when disconnected. */ } finally { busy = false; }
            };
            window.addEventListener('focus', checkEntry);
            window.addEventListener('pageshow', event => { if (event.persisted) checkEntry(); });
            document.addEventListener('visibilitychange', checkEntry);
            window.addEventListener('storage', event => { if (event.key === storageKey && event.newValue !== 'guest') checkEntry(); });
        }
        return;
    }
    let redirecting = false;
    let checking;
    let lastCheck = 0;
    const changed = () => {
        if (!redirecting) {
            redirecting = true;
            location.replace(config.dataset.changeUrl);
        }
    };
    window.fetch = async (input, options = {}) => {
        const url = new URL(input instanceof Request ? input.url : input, location.href);
        if (url.origin !== location.origin) return originalFetch(input, options);
        const headers = new Headers(options.headers || (input instanceof Request ? input.headers : undefined));
        headers.set('X-Page-Context', context);
        const response = await originalFetch(input, {...options, headers});
        const actual = response.headers.get('X-Session-Context');
        if ((response.status === 409 && !actual) || (actual && actual !== context)) {
            // Only our explicit conflict payload triggers the special redirect.
            let mismatch = actual && actual !== context;
            if (!mismatch && response.status === 409) {
                try { mismatch = (await response.clone().json()).session_changed === true; } catch (_) { /* Other conflict. */ }
            }
            if (mismatch) {
                changed();
                throw new DOMException('Account changed', 'AbortError');
            }
        }
        return response;
    };
    const check = () => {
        if (redirecting || document.hidden || checking || Date.now() - lastCheck < 750) return;
        lastCheck = Date.now();
        checking = originalFetch(config.dataset.statusUrl, {credentials: 'same-origin', cache: 'no-store', headers: {Accept: 'application/json'}})
            .then(response => response.ok ? response.json() : null)
            .then(state => { if (state && state.context !== context) changed(); })
            .catch(() => {}) // A temporary connection failure is not evidence of logout.
            .finally(() => { checking = null; });
    };
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() === 'get' || new URL(form.action, location.href).origin !== location.origin) return;
        if (redirecting) { event.preventDefault(); event.stopImmediatePropagation(); return; }
        let field = form.querySelector('[name="_page_context"]');
        if (!field) { field = document.createElement('input'); field.type = 'hidden'; field.name = '_page_context'; form.append(field); }
        field.value = context;
    }, true);
    window.addEventListener('focus', check);
    window.addEventListener('pageshow', check);
    document.addEventListener('visibilitychange', check);
    window.addEventListener('storage', event => { if (event.key === storageKey && event.newValue !== context) check(); });
    check();
})();
