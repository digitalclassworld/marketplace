<style>
    .table-responsive .dropdown-menu,
    table .dropdown-menu {
        z-index: 2055 !important;
    }
</style>
<script>
(function () {
    let activeAbortController = null;
    let activeNavigationTimer = null;

    function applyFixedDropdownStrategy(root) {
        (root || document).querySelectorAll('.table-responsive [data-bs-toggle="dropdown"], table [data-bs-toggle="dropdown"]').forEach(function (btn) {
            if (!btn.hasAttribute('data-bs-popper-config')) {
                btn.setAttribute('data-bs-popper-config', '{"strategy":"fixed"}');
            }
            if (window.bootstrap && bootstrap.Dropdown) {
                const inst = bootstrap.Dropdown.getInstance(btn);
                if (inst) {
                    inst.dispose();
                }
            }
        });
    }
    window.dcFixTableDropdowns = applyFixedDropdownStrategy;

    function resolveTargetUrl(form) {
        const rawAction = form.getAttribute('action') || window.location.href;
        const url = new URL(rawAction, window.location.origin);
        const formData = new FormData(form);
        url.search = '';
        for (const [key, val] of formData.entries()) {
            if (key === 'page') continue;
            const str = String(val ?? '');
            url.searchParams.append(key, str);
        }
        return url;
    }

    function syncTwinInputs(sourceInput, value) {
        const name = sourceInput.getAttribute('name');
        if (!name) return;
        document.querySelectorAll('form[method="get" i] input[name="search"], form[method="get" i] input[name="q"]').forEach(function (other) {
            if (other === sourceInput || document.activeElement === other) return;
            const otherForm = other.closest('form');
            const srcForm = sourceInput.closest('form');
            if (!otherForm || !srcForm) return;
            try {
                const otherPath = new URL(otherForm.getAttribute('action') || window.location.href, window.location.origin).pathname;
                const srcPath = new URL(srcForm.getAttribute('action') || window.location.href, window.location.origin).pathname;
                if (otherPath === srcPath) {
                    other.value = value;
                }
            } catch (e) {}
        });
    }

    function swapLiveDomFromHtml(html, activeForm) {
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');

        // 1. Sync any [data-live-sync] status bars / tab counts
        document.querySelectorAll('[data-live-sync]').forEach(function (el) {
            const key = el.getAttribute('data-live-sync');
            if (!key) return;
            const nextEl = doc.querySelector(`[data-live-sync="${CSS.escape(key)}"]`);
            if (nextEl && !el.contains(activeForm)) {
                el.innerHTML = nextEl.innerHTML;
            }
        });

        // 2. Explicit #liveSearchResults container (Users, Sellers, etc.)
        const currentRoot = document.getElementById('liveSearchResults');
        const nextRoot = doc.getElementById('liveSearchResults');
        if (currentRoot && nextRoot && !currentRoot.contains(activeForm)) {
            currentRoot.innerHTML = nextRoot.innerHTML;
            if (typeof window.dcOnLiveSearchUpdated === 'function') {
                window.dcOnLiveSearchUpdated();
            }
            return true;
        }

        // 3. Generic zero-reload swap on any Admin/Seller page
        const currentMain = document.querySelector('main.admin-page-content, main.dc-page-body, main');
        const nextMain = doc.querySelector('main.admin-page-content, main.dc-page-body, main');
        if (!currentMain || !nextMain) {
            return false;
        }

        // Case A: Triggered from top header search (form sits outside <main>)
        if (!currentMain.contains(activeForm)) {
            const innerForm = currentMain.querySelector('form[method="get" i]');
            if (!innerForm) {
                currentMain.innerHTML = nextMain.innerHTML;
                if (typeof window.dcOnLiveSearchUpdated === 'function') {
                    window.dcOnLiveSearchUpdated();
                }
                return true;
            }
            return swapSiblingsAfterForm(innerForm, currentMain, nextMain);
        }

        // Case B: Triggered from page search form inside <main>
        return swapSiblingsAfterForm(activeForm, currentMain, nextMain);
    }

    function swapSiblingsAfterForm(formInCurrentMain, currentMain, nextMain) {
        const formAction = formInCurrentMain.getAttribute('action') || '';
        const docRoot = nextMain.ownerDocument;
        const nextForm = (formInCurrentMain.id && docRoot.getElementById(formInCurrentMain.id))
            || nextMain.querySelector(`form[method="get" i][action="${CSS.escape(formAction)}"]`)
            || nextMain.querySelector('form[method="get" i]');

        if (!nextForm) return false;

        let curHost = formInCurrentMain;
        let nextHost = nextForm;

        while (
            curHost.parentElement &&
            curHost.parentElement !== currentMain &&
            !curHost.parentElement.classList.contains('container-fluid') &&
            nextHost.parentElement &&
            nextHost.parentElement !== nextMain
        ) {
            const curParent = curHost.parentElement;
            const nextParent = nextHost.parentElement;
            const hasResultSiblings = Array.from(curParent.children).some(function (child) {
                return child !== curHost && (
                    child.classList.contains('table-responsive') ||
                    child.classList.contains('card') ||
                    child.classList.contains('card-footer') ||
                    child.classList.contains('row') ||
                    child.querySelector('table')
                );
            });
            if (hasResultSiblings) {
                replaceFollowingSiblings(curHost, nextHost);
                if (curParent.parentElement && curParent !== currentMain) {
                    replaceFollowingSiblings(curParent, nextParent);
                }
                if (typeof window.dcOnLiveSearchUpdated === 'function') {
                    window.dcOnLiveSearchUpdated();
                }
                return true;
            }
            curHost = curParent;
            nextHost = nextParent;
        }

        replaceFollowingSiblings(curHost, nextHost);
        if (typeof window.dcOnLiveSearchUpdated === 'function') {
            window.dcOnLiveSearchUpdated();
        }
        return true;
    }

    function replaceFollowingSiblings(curRef, nextRef) {
        const curParent = curRef.parentElement;
        const nextParent = nextRef.parentElement;
        if (!curParent || !nextParent) return;

        while (curRef.nextSibling) {
            curParent.removeChild(curRef.nextSibling);
        }

        let cursor = nextRef.nextSibling;
        while (cursor) {
            curParent.appendChild(cursor.cloneNode(true));
            cursor = cursor.nextSibling;
        }
    }

    async function executeLiveSearch(form, input) {
        const url = resolveTargetUrl(form);
        const targetHref = url.toString();

        // If header search targets a different route (e.g. from Dashboard), navigate cleanly
        if (url.pathname !== window.location.pathname) {
            window.location.href = targetHref;
            return;
        }

        if (activeAbortController) {
            activeAbortController.abort();
        }
        activeAbortController = new AbortController();

        const containerHint = document.getElementById('liveSearchResults') || document.querySelector('main.admin-page-content, main.dc-page-body, main');
        if (containerHint) {
            containerHint.style.transition = 'opacity 0.12s ease';
            containerHint.style.opacity = '0.65';
        }

        try {
            const res = await fetch(targetHref, {
                method: 'GET',
                credentials: 'same-origin',
                signal: activeAbortController.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-DC-Live-Search': '1',
                    'Accept': 'text/html'
                }
            });

            if (res.redirected) {
                window.location.href = res.url;
                return;
            }
            if (!res.ok) {
                window.location.href = targetHref;
                return;
            }

            const html = await res.text();
            const latestVal = input ? input.value : null;
            const swapped = swapLiveDomFromHtml(html, form);
            if (!swapped) {
                window.location.href = targetHref;
                return;
            }

            applyFixedDropdownStrategy(document);

            if (input && latestVal !== null) {
                syncTwinInputs(input, latestVal);
            }

            try {
                window.history.replaceState({}, '', targetHref);
            } catch (e) {}
        } catch (err) {
            if (err && err.name === 'AbortError') {
                return;
            }
            window.location.href = targetHref;
        } finally {
            const restored = document.getElementById('liveSearchResults') || document.querySelector('main.admin-page-content, main.dc-page-body, main');
            if (restored) {
                restored.style.opacity = '1';
            }
        }
    }

    function initAutoSearch() {
        applyFixedDropdownStrategy(document);
        const getForms = document.querySelectorAll('form[method="get" i]');
        getForms.forEach(function (form) {
            if (form.closest('.modal')) return;

            const searchInputs = form.querySelectorAll('input[name="search"], input[name="q"], input[data-auto-search="true"]');
            searchInputs.forEach(function (input) {
                if (input.dataset.autoSearchBound === '1') return;
                input.dataset.autoSearchBound = '1';

                input.setAttribute('autocomplete', 'off');
                input.setAttribute('autocorrect', 'off');
                input.setAttribute('spellcheck', 'false');

                let debounceTimer = null;
                let composing = false;
                let lastSubmittedVal = (input.value || '').trim();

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
                    clearTimeout(activeNavigationTimer);

                    const currentVal = (input.value || '').trim();
                    if (currentVal === lastSubmittedVal) {
                        return;
                    }

                    const formAction = form.getAttribute('action') || window.location.href;
                    let samePage = true;
                    try {
                        samePage = new URL(formAction, window.location.origin).pathname === window.location.pathname;
                    } catch (e) {}

                    if (samePage) {
                        const delay = currentVal === '' ? 120 : 350;
                        debounceTimer = setTimeout(function () {
                            lastSubmittedVal = (input.value || '').trim();
                            executeLiveSearch(form, input);
                        }, delay);
                    } else {
                        activeNavigationTimer = setTimeout(function () {
                            if ((input.value || '').trim() !== '') {
                                lastSubmittedVal = (input.value || '').trim();
                                executeLiveSearch(form, input);
                            }
                        }, 900);
                    }
                });

                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        clearTimeout(debounceTimer);
                        clearTimeout(activeNavigationTimer);
                        lastSubmittedVal = (input.value || '').trim();
                        executeLiveSearch(form, input);
                    }
                });
            });

            if (searchInputs.length > 0 && form.dataset.autoSubmitBound !== '1') {
                form.dataset.autoSubmitBound = '1';
                form.addEventListener('submit', function (e) {
                    const formAction = form.getAttribute('action') || window.location.href;
                    let samePage = false;
                    try {
                        samePage = new URL(formAction, window.location.origin).pathname === window.location.pathname;
                    } catch (err) {}
                    if (samePage) {
                        e.preventDefault();
                        executeLiveSearch(form, searchInputs[0]);
                    }
                });
            }

            form.querySelectorAll('select').forEach(function (sel) {
                if (sel.getAttribute('onchange')) return;
                if (sel.dataset.autoFilterBound === '1') return;
                sel.dataset.autoFilterBound = '1';
                sel.addEventListener('change', function () {
                    executeLiveSearch(form, null);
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
