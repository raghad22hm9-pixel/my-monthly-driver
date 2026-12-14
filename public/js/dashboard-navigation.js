// Student and driver navigation: preserve the shell and initialize the new content.
(() => {
    let pending;
    const dashboardLink = document.querySelector('.sidebar > .brand');
    const base = dashboardLink ? new URL(dashboardLink.href).pathname.replace(/\/$/, '') : '/student';
    const driver = base.endsWith('/driver');
    const admin = base.endsWith('/admin');
    const adminPages = new Set(['students', 'drivers', 'verification', 'subscriptions', 'ratings', 'emergency', 'reports']);
    const driverPages = new Set(['', 'profile', 'vehicle', 'verification', 'availability', 'schedule', 'requests', 'active', 'payments', 'messages', 'notifications', 'ratings', 'history', 'emergency']);
    const isDashboardUrl = url => {
        if (url.origin !== location.origin) return false;
        if (url.pathname === base) return true;
        if (!url.pathname.startsWith(`${base}/`)) return false;
        if (admin) {
            const path = url.pathname.slice(base.length + 1);
            return adminPages.has(path) || /^verification\/\d+$/.test(path);
        }
        return !driver || driverPages.has(url.pathname.slice(base.length + 1));
    };

    const navigate = async (url, push = true) => {
        pending?.abort();
        const request = new AbortController();
        pending = request;
        const main = document.querySelector('.dashboard-main');
        main.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: {'Accept': 'text/html', 'X-Dashboard-Navigation': '1'},
                signal: request.signal,
            });
            if (request.signal.aborted) return;
            const finalUrl = new URL(response.url);
            // Authentication redirects must leave the protected dashboard.
            if (!isDashboardUrl(finalUrl)) {
                location.assign(finalUrl.href);
                return;
            }
            if (!response.ok || !response.headers.get('content-type')?.includes('text/html')) {
                throw new Error('Navigation failed');
            }
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (request.signal.aborted) return;
            const content = page.querySelector('.dashboard-main');
            if (!content || !page.querySelector('.dashboard-shell')) throw new Error('Invalid dashboard');
            document.body.classList.toggle('vehicle-dashboard', page.body.classList.contains('vehicle-dashboard'));
            main.replaceChildren(...content.childNodes);
            document.title = page.title;
            const heading = document.querySelector('.topbar > div > strong');
            const nextHeading = page.querySelector('.topbar > div > strong');
            if (heading && nextHeading) heading.replaceChildren(...nextHeading.childNodes);
            const activeLinks = [...page.querySelectorAll('.sidebar-nav a.active:not([data-dashboard-placeholder])')].map(link => link.href);
            document.querySelectorAll('.sidebar-nav a').forEach(link => {
                link.classList.toggle('active', activeLinks.includes(link.href));
            });
            const csrf = page.querySelector('meta[name="csrf-token"]');
            if (csrf) document.querySelector('meta[name="csrf-token"]').content = csrf.content;
            if (push) history.pushState({}, '', finalUrl.href);
            document.querySelectorAll('[data-notification-dropdown], [data-account-dropdown]').forEach(panel => panel.hidden = true);
            document.querySelectorAll('[data-notification-toggle], [data-account-toggle]').forEach(button => button.setAttribute('aria-expanded', 'false'));
            document.body.classList.remove('sidebar-open');
            document.querySelector('[data-dashboard-menu]')?.classList.remove('open');
            document.querySelector('[data-dashboard-toggle]')?.setAttribute('aria-expanded', 'false');
            window.initializeApp();
            window.scrollTo(0, 0);
            main.setAttribute('tabindex', '-1');
            main.focus({preventScroll: true});
        } catch (error) {
            if (error.name === 'AbortError') return;
            const existing = main.querySelector('[data-navigation-error]');
            existing?.remove();
            const message = document.createElement('div');
            message.className = 'alert';
            message.dataset.navigationError = '';
            message.setAttribute('role', 'alert');
            message.textContent = document.documentElement.lang === 'ar'
                ? 'تعذر تحميل الصفحة. تحقق من الاتصال وحاول مرة أخرى.'
                : 'Could not load this page. Check your connection and try again.';
            main.prepend(message);
        } finally {
            if (pending === request) main.removeAttribute('aria-busy');
        }
    };

    window.navigateDashboard = navigate;
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!admin || !form.matches('form[data-admin-filters]') || form.method.toLowerCase() !== 'get') return;
        event.preventDefault();
        const url = new URL(form.action || location.href);
        url.search = '';
        for (const [key, value] of new FormData(form)) if (value !== '') url.searchParams.append(key, value);
        navigate(url.href);
    });
    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        const url = new URL(link.href, location.href);
        if (!isDashboardUrl(url) || !link.closest('.dashboard-shell')) return;
        if (url.hash) return;
        event.preventDefault();
        navigate(url.href);
    });
    window.addEventListener('popstate', () => {
        if (isDashboardUrl(new URL(location.href))) navigate(location.href, false);
    });
})();
