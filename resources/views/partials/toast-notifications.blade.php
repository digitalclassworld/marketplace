@once
<style>
    .dc-toast-container {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 10950;
        display: flex;
        flex-direction: column;
        gap: 10px;
        width: min(390px, calc(100vw - 24px));
        pointer-events: none;
    }
    .dc-toast {
        pointer-events: auto;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        background: #ffffff;
        color: #0f172a;
        border-radius: 14px;
        padding: 13px 14px 16px 14px;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #10b981;
        box-shadow: 0 16px 36px -8px rgba(15, 23, 42, 0.22), 0 4px 12px rgba(15, 23, 42, 0.08);
        animation: dcToastSlideIn 0.22s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        transition: opacity 0.25s ease, transform 0.25s ease;
    }
    .dc-toast.dc-toast-hiding {
        opacity: 0;
        transform: translateX(28px);
        pointer-events: none;
    }
    .dc-toast--success { border-left-color: #10b981; }
    .dc-toast--error   { border-left-color: #ef4444; }
    .dc-toast--warning { border-left-color: #f59e0b; }
    .dc-toast--info    { border-left-color: #0066ff; }
    .dc-toast-icon {
        width: 32px;
        height: 32px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.95rem;
        margin-top: 1px;
    }
    .dc-toast--success .dc-toast-icon { background: #ecfdf5; color: #059669; }
    .dc-toast--error .dc-toast-icon   { background: #fef2f2; color: #dc2626; }
    .dc-toast--warning .dc-toast-icon { background: #fffbeb; color: #d97706; }
    .dc-toast--info .dc-toast-icon    { background: #eff6ff; color: #2563eb; }
    .dc-toast-body { flex: 1; min-width: 0; }
    .dc-toast-title {
        font-size: 0.8rem;
        font-weight: 800;
        line-height: 1.25;
        margin-bottom: 2px;
        color: #0f172a;
    }
    .dc-toast-msg {
        font-size: 0.84rem;
        font-weight: 500;
        line-height: 1.4;
        color: #334155;
        word-break: break-word;
    }
    .dc-toast-close {
        background: transparent;
        border: 0;
        color: #94a3b8;
        width: 24px;
        height: 24px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        font-size: 0.85rem;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .dc-toast-close:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .dc-toast-progress {
        position: absolute;
        left: 0;
        bottom: 0;
        height: 3px;
        width: 100%;
        transform-origin: left center;
        animation: dcToastProgress 1.8s linear forwards;
    }
    .dc-toast--success .dc-toast-progress { background: #10b981; }
    .dc-toast--error .dc-toast-progress   { background: #ef4444; }
    .dc-toast--warning .dc-toast-progress { background: #f59e0b; }
    .dc-toast--info .dc-toast-progress    { background: #0066ff; }
    @keyframes dcToastSlideIn {
        from { opacity: 0; transform: translateX(28px) scale(0.98); }
        to   { opacity: 1; transform: translateX(0) scale(1); }
    }
    @keyframes dcToastProgress {
        from { transform: scaleX(1); }
        to   { transform: scaleX(0); }
    }
    @media (max-width: 576px) {
        .dc-toast-container {
            top: 12px;
            right: 12px;
            left: 12px;
            width: auto;
        }
    }
</style>

@php
    $dcFlashToasts = [];
    $dcFlashMap = [
        'success' => ['title' => 'Success', 'icon' => 'fa-solid fa-circle-check'],
        'error'   => ['title' => 'Error',   'icon' => 'fa-solid fa-circle-xmark'],
        'warning' => ['title' => 'Notice',  'icon' => 'fa-solid fa-triangle-exclamation'],
        'info'    => ['title' => 'Info',    'icon' => 'fa-solid fa-circle-info'],
    ];
    foreach ($dcFlashMap as $key => $meta) {
        $val = session($key);
        if (is_string($val) && trim($val) !== '') {
            $dcFlashToasts[] = [
                'type'    => $key,
                'title'   => $meta['title'],
                'icon'    => $meta['icon'],
                'message' => trim($val),
            ];
        }
    }
@endphp

<div id="dcGlobalToastContainer" class="dc-toast-container" aria-live="polite" aria-atomic="true">
    @foreach($dcFlashToasts as $toast)
        <div class="dc-toast dc-toast--{{ $toast['type'] }}" role="status" data-dc-toast="true" data-dc-toast-duration="1800">
            <span class="dc-toast-icon" aria-hidden="true">
                <i class="{{ $toast['icon'] }}"></i>
            </span>
            <div class="dc-toast-body">
                <div class="dc-toast-title">{{ $toast['title'] }}</div>
                <div class="dc-toast-msg">{{ $toast['message'] }}</div>
            </div>
            <button type="button" class="dc-toast-close" aria-label="Close notification" onclick="window.dismissDcToast(this.closest('.dc-toast'))">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <span class="dc-toast-progress" aria-hidden="true"></span>
        </div>
    @endforeach
</div>

<script>
(function () {
    if (window.__dcToastSystemReady) return;
    window.__dcToastSystemReady = true;

    const DEFAULT_DURATION = 1800;
    const META = {
        success: { title: 'Success', icon: 'fa-solid fa-circle-check' },
        error:   { title: 'Error',   icon: 'fa-solid fa-circle-xmark' },
        warning: { title: 'Notice',  icon: 'fa-solid fa-triangle-exclamation' },
        info:    { title: 'Info',    icon: 'fa-solid fa-circle-info' }
    };

    const activeTexts = new Set();

    function normalizeText(str) {
        return String(str || '').replace(/\s+/g, ' ').trim();
    }

    function scheduleAutoDismiss(toastEl, durationMs) {
        if (!toastEl || toastEl.dataset.dcScheduled === '1') return;
        toastEl.dataset.dcScheduled = '1';
        const ms = Number(durationMs || toastEl.getAttribute('data-dc-toast-duration') || DEFAULT_DURATION);
        const bar = toastEl.querySelector('.dc-toast-progress');
        if (bar) {
            bar.style.animationDuration = ms + 'ms';
        }
        window.setTimeout(function () {
            window.dismissDcToast(toastEl);
        }, ms);
    }

    window.dismissDcToast = function (toastEl) {
        if (!toastEl || toastEl.dataset.dcDismissed === '1') return;
        toastEl.dataset.dcDismissed = '1';
        const msgText = normalizeText(toastEl.querySelector('.dc-toast-msg')?.textContent || '');
        if (msgText) activeTexts.delete(msgText);
        toastEl.classList.add('dc-toast-hiding');
        window.setTimeout(function () {
            if (toastEl.parentNode) {
                toastEl.parentNode.removeChild(toastEl);
            }
        }, 260);
    };

    window.showDcToast = function (message, type, duration, title) {
        const cleanMsg = normalizeText(message);
        if (!cleanMsg) return null;

        const container = document.getElementById('dcGlobalToastContainer');
        if (!container) return null;

        if (activeTexts.has(cleanMsg)) {
            return null;
        }
        activeTexts.add(cleanMsg);

        const safeType = META[type] ? type : 'success';
        const info = META[safeType];
        const ms = Number(duration || DEFAULT_DURATION);

        const toast = document.createElement('div');
        toast.className = 'dc-toast dc-toast--' + safeType;
        toast.setAttribute('role', 'status');
        toast.setAttribute('data-dc-toast', 'true');
        toast.setAttribute('data-dc-toast-duration', String(ms));

        const iconWrap = document.createElement('span');
        iconWrap.className = 'dc-toast-icon';
        iconWrap.setAttribute('aria-hidden', 'true');
        iconWrap.innerHTML = '<i class="' + info.icon + '"></i>';

        const body = document.createElement('div');
        body.className = 'dc-toast-body';

        const titleEl = document.createElement('div');
        titleEl.className = 'dc-toast-title';
        titleEl.textContent = title || info.title;

        const msgEl = document.createElement('div');
        msgEl.className = 'dc-toast-msg';
        msgEl.textContent = cleanMsg;

        body.appendChild(titleEl);
        body.appendChild(msgEl);

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'dc-toast-close';
        closeBtn.setAttribute('aria-label', 'Close notification');
        closeBtn.innerHTML = '<i class="fa-solid fa-xmark"></i>';
        closeBtn.addEventListener('click', function () {
            window.dismissDcToast(toast);
        });

        const progress = document.createElement('span');
        progress.className = 'dc-toast-progress';
        progress.setAttribute('aria-hidden', 'true');
        progress.style.animationDuration = ms + 'ms';

        toast.appendChild(iconWrap);
        toast.appendChild(body);
        toast.appendChild(closeBtn);
        toast.appendChild(progress);
        container.appendChild(toast);

        scheduleAutoDismiss(toast, ms);
        return toast;
    };

    function detectAlertType(el) {
        if (el.classList.contains('alert-danger')) return 'error';
        if (el.classList.contains('alert-warning')) return 'warning';
        if (el.classList.contains('alert-info')) return 'info';
        return 'success';
    }

    function promoteDismissibleAlerts(root) {
        if (!root || !root.querySelectorAll) return;
        const alerts = root.querySelectorAll('.alert.alert-dismissible');
        alerts.forEach(function (alertEl) {
            if (alertEl.closest('#dcGlobalToastContainer') || alertEl.dataset.dcToastConverted === '1' || alertEl.dataset.dcToastSkip === 'true') {
                return;
            }
            if (alertEl.classList.contains('d-none')) {
                return;
            }
            const clone = alertEl.cloneNode(true);
            clone.querySelectorAll('.btn-close, button').forEach(function (b) { b.remove(); });
            const msg = normalizeText(clone.textContent || '');
            if (!msg) return;

            alertEl.dataset.dcToastConverted = '1';
            const type = detectAlertType(alertEl);
            window.showDcToast(msg, type, DEFAULT_DURATION);
            if (alertEl.parentNode) {
                alertEl.parentNode.removeChild(alertEl);
            }
        });
    }

    function initDcToasts() {
        document.querySelectorAll('#dcGlobalToastContainer .dc-toast').forEach(function (toastEl) {
            const msg = normalizeText(toastEl.querySelector('.dc-toast-msg')?.textContent || '');
            if (msg) activeTexts.add(msg);
            scheduleAutoDismiss(toastEl, toastEl.getAttribute('data-dc-toast-duration') || DEFAULT_DURATION);
        });

        promoteDismissibleAlerts(document);

        if (window.MutationObserver && document.body) {
            const observer = new MutationObserver(function (mutations) {
                mutations.forEach(function (m) {
                    m.addedNodes.forEach(function (node) {
                        if (node.nodeType !== 1) return;
                        if (node.matches && node.matches('.alert.alert-dismissible')) {
                            promoteDismissibleAlerts(node.parentNode || document);
                        } else if (node.querySelectorAll) {
                            promoteDismissibleAlerts(node);
                        }
                    });
                });
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDcToasts);
    } else {
        initDcToasts();
    }
})();
</script>
@endonce
