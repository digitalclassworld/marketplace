<script>
(function () {
    const STORAGE_KEY = 'dc_auto_search_focus';

    function buildTargetDescriptor(form, input) {
        const formAction = form.getAttribute('action') || window.location.pathname;
        let actionPath = window.location.pathname;
        try {
            actionPath = new URL(formAction, window.location.origin).pathname;
        } catch (e) {}

        return {
            path: window.location.pathname,
            actionPath: actionPath,
            formId: form.id || '',
            inputId: input.id || '',
            inputName: input.name || '',
            isHeader: !!input.closest('.admin-top-header, .dc-header'),
            selStart: typeof input.selectionStart === 'number' ? input.selectionStart : (input.value || '').length,
            selEnd: typeof input.selectionEnd === 'number' ? input.selectionEnd : (input.value || '').length,
            ts: Date.now()
        };
    }

    function restoreSearchFocus() {
        let raw = null;
        try {
            raw = sessionStorage.getItem(STORAGE_KEY);
            sessionStorage.removeItem(STORAGE_KEY);
        } catch (e) {
            return;
        }
        if (!raw) return;

        let saved = null;
        try {
            saved = JSON.parse(raw);
        } catch (e) {
            return;
        }
        if (!saved || (Date.now() - (saved.ts || 0)) > 10000) return;

        let target = null;
        if (saved.inputId) {
            target = document.getElementById(saved.inputId);
        }
        if (!target && saved.formId && saved.inputName) {
            target = document.querySelector(`#${CSS.escape(saved.formId)} input[name="${CSS.escape(saved.inputName)}"]`);
        }
        if (!target && saved.inputName) {
            const scopeSelector = saved.isHeader ? '.admin-top-header, .dc-header' : 'main, .admin-page-content, .dc-page-body';
            const scope = document.querySelector(scopeSelector) || document;
            target = scope.querySelector(`form[method="GET" i] input[name="${CSS.escape(saved.inputName)}"]`)
                || document.querySelector(`form[method="GET" i] input[name="${CSS.escape(saved.inputName)}"]`);
        }

        if (!target || target.offsetParent === null) return;

        try {
            target.focus({ preventScroll: true });
            const len = (target.value || '').length;
            const start = Math.min(saved.selStart ?? len, len);
            const end = Math.min(saved.selEnd ?? len, len);
            if (typeof target.setSelectionRange === 'function') {
                target.setSelectionRange(start, end);
            }
        } catch (e) {}
    }

    function submitAutoSearchForm(form, input) {
        if (!form) return;

        // Reset pagination back to page 1 cleanly
        const pageInput = form.querySelector('input[name="page"]');
        if (pageInput) {
            pageInput.value = '1';
        }

        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(buildTargetDescriptor(form, input)));
        } catch (e) {}

        if (input) {
            input.style.opacity = '0.7';
        }

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    }

    function initAutoSearch() {
        restoreSearchFocus();

        const getForms = document.querySelectorAll('form[method="get" i]');
        getForms.forEach(function (form) {
            // Do not hijack modal forms or tiny decorative preview mockups
            if (form.closest('.modal')) return;

            const searchInputs = form.querySelectorAll('input[name="search"], input[name="q"], input[data-auto-search="true"]');
            searchInputs.forEach(function (input) {
                if (input.dataset.autoSearchBound === '1') return;
                input.dataset.autoSearchBound = '1';

                let debounceTimer = null;
                let composing = false;
                const initialValue = (input.value || '').trim();

                input.addEventListener('compositionstart', function () {
                    composing = true;
                });

                input.addEventListener('compositionend', function () {
                    composing = false;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                });

                input.addEventListener('input', function () {
                    if (composing) return;
                    clearTimeout(debounceTimer);

                    const currentVal = (input.value || '').trim();
                    if (currentVal === initialValue) {
                        return;
                    }

                    // Clearing an active search resets immediately; typing debounces smoothly
                    const delay = currentVal === '' ? 120 : 420;
                    debounceTimer = setTimeout(function () {
                        submitAutoSearchForm(form, input);
                    }, delay);
                });

                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        clearTimeout(debounceTimer);
                        try {
                            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(buildTargetDescriptor(form, input)));
                        } catch (err) {}
                    }
                });
            });

            // Ensure GET filter dropdowns without inline onchange also auto-submit cleanly
            form.querySelectorAll('select').forEach(function (sel) {
                if (sel.getAttribute('onchange')) return;
                if (sel.dataset.autoFilterBound === '1') return;
                sel.dataset.autoFilterBound = '1';
                sel.addEventListener('change', function () {
                    const pageInput = form.querySelector('input[name="page"]');
                    if (pageInput) pageInput.value = '1';
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAutoSearch);
    } else {
        initAutoSearch();
    }
})();
</script>
