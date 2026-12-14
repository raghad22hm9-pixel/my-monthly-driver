<style>html[data-language-pending] body { visibility: hidden !important; }</style>
<script>
    // Run before the body is parsed so the default language is never painted.
    (() => {
        const root = document.documentElement;
        let language = root.lang;
        try {
            const saved = localStorage.getItem('siteLanguage');
            if (saved === 'ar' || saved === 'en') language = saved;
        } catch (_) {
            // Storage can be unavailable in privacy-restricted browsers.
        }
        root.lang = language;
        root.dir = language === 'ar' ? 'rtl' : 'ltr';
        root.setAttribute('data-language-pending', '');
    })();
</script>
