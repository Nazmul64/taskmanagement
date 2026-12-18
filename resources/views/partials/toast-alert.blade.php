<style>
    #customToastOverlay {
        position: fixed;
        inset: 0;
        z-index: 99999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15, 23, 42, 0.32);
        backdrop-filter: blur(2px);
    }
    #customToastOverlay.open {
        display: flex;
    }
    #customToastContainer {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 12px;
        max-width: 420px;
        width: 100%;
    }
    .custom-toast {
        position: relative;
        overflow: hidden;
        width: 100%;
        background: #ffffff;
        border-radius: 18px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24), 0 4px 14px rgba(15, 23, 42, 0.08);
        border: 1px solid #e2e8f0;
        padding: 24px 22px 26px 22px;
        text-align: center;
        transform: scale(0.88);
        opacity: 0;
        transition: transform 0.26s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.22s ease;
    }
    .custom-toast.show {
        transform: scale(1);
        opacity: 1;
    }
    .custom-toast.hide {
        transform: scale(0.9);
        opacity: 0;
    }
    .custom-toast-close {
        position: absolute;
        top: 10px;
        right: 12px;
        width: 28px;
        height: 28px;
        border-radius: 9999px;
        border: none;
        background: #f1f5f9;
        color: #64748b;
        font-size: 18px;
        line-height: 1;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .custom-toast-close:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .custom-toast-icon {
        width: 54px;
        height: 54px;
        margin: 0 auto 12px auto;
        border-radius: 9999px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        font-weight: 800;
    }
    .custom-toast-success .custom-toast-icon { background: #ecfdf5; color: #059669; border: 2px solid #a7f3d0; }
    .custom-toast-error .custom-toast-icon { background: #fff1f2; color: #e11d48; border: 2px solid #fecdd3; }
    .custom-toast-warning .custom-toast-icon { background: #fffbeb; color: #d97706; border: 2px solid #fde68a; }
    .custom-toast-info .custom-toast-icon { background: #eef2ff; color: #4f46e5; border: 2px solid #c7d2fe; }

    .custom-toast-bar {
        position: absolute;
        left: 0;
        bottom: 0;
        height: 4px;
        width: 100%;
        transform-origin: left;
    }
    .custom-toast-success .custom-toast-bar { background: #10b981; }
    .custom-toast-error .custom-toast-bar { background: #f43f5e; }
    .custom-toast-warning .custom-toast-bar { background: #f59e0b; }
    .custom-toast-info .custom-toast-bar { background: #6366f1; }

    @keyframes toastProgress {
        from { transform: scaleX(1); }
        to { transform: scaleX(0); }
    }

    #customConfirmBackdrop {
        position: fixed;
        inset: 0;
        z-index: 99998;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(3px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    #customConfirmBackdrop.open {
        display: flex;
    }
</style>

<div id="customToastOverlay" aria-live="polite" aria-atomic="true">
    <div id="customToastContainer"></div>
</div>

<div id="customConfirmBackdrop" onclick="if(event.target === this) closeCustomConfirm()">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full p-6 space-y-4">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg font-extrabold shrink-0">?</div>
            <div class="min-w-0">
                <h3 id="customConfirmTitle" class="text-base font-bold text-slate-900">Confirm Action</h3>
                <p id="customConfirmMessage" class="text-sm text-slate-600 mt-1"></p>
            </div>
        </div>
        <div class="flex items-center justify-end gap-2.5 pt-2">
            <button type="button" onclick="closeCustomConfirm()" id="customConfirmCancelBtn"
                    class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition">
                Cancel
            </button>
            <button type="button" id="customConfirmOkBtn"
                    class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700 transition">
                Confirm
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        const icons = {
            success: '✓',
            error: '✕',
            warning: '!',
            info: 'i'
        };

        window.showToast = function (type, title, message, duration = 4200) {
            const overlay = document.getElementById('customToastOverlay');
            const container = document.getElementById('customToastContainer');
            if (!overlay || !container) return;

            // Replace any currently visible center toast cleanly
            container.innerHTML = '';
            overlay.classList.add('open');

            const safeType = icons[type] ? type : 'info';
            const toast = document.createElement('div');
            toast.className = `custom-toast custom-toast-${safeType}`;

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'custom-toast-close';
            closeBtn.innerHTML = '&times;';

            const iconEl = document.createElement('div');
            iconEl.className = 'custom-toast-icon';
            iconEl.textContent = icons[safeType];

            const titleEl = document.createElement('div');
            titleEl.className = 'text-base font-extrabold text-slate-900 leading-snug';
            titleEl.textContent = title || '';

            const msgEl = document.createElement('div');
            msgEl.className = 'text-sm text-slate-600 mt-1.5 leading-relaxed';
            msgEl.textContent = message || '';

            const barEl = document.createElement('div');
            barEl.className = 'custom-toast-bar';
            barEl.style.animation = `toastProgress ${duration}ms linear forwards`;

            toast.appendChild(closeBtn);
            toast.appendChild(iconEl);
            toast.appendChild(titleEl);
            if (message) toast.appendChild(msgEl);
            toast.appendChild(barEl);
            container.appendChild(toast);

            requestAnimationFrame(() => toast.classList.add('show'));

            let removed = false;
            function dismiss() {
                if (removed) return;
                removed = true;
                toast.classList.remove('show');
                toast.classList.add('hide');
                setTimeout(() => {
                    toast.remove();
                    if (container.children.length === 0) {
                        overlay.classList.remove('open');
                    }
                }, 240);
            }

            closeBtn.addEventListener('click', dismiss);
            overlay.onclick = function (e) {
                if (e.target === overlay) dismiss();
            };
            setTimeout(dismiss, duration);
        };

        let confirmCallback = null;
        window.showConfirmDialog = function ({ title, message, confirmText = 'Confirm', cancelText = 'Cancel', onConfirm }) {
            const backdrop = document.getElementById('customConfirmBackdrop');
            document.getElementById('customConfirmTitle').textContent = title || 'Confirm';
            document.getElementById('customConfirmMessage').textContent = message || '';
            document.getElementById('customConfirmOkBtn').textContent = confirmText;
            document.getElementById('customConfirmCancelBtn').textContent = cancelText;
            confirmCallback = onConfirm || null;
            backdrop.classList.add('open');
        };

        window.closeCustomConfirm = function () {
            document.getElementById('customConfirmBackdrop')?.classList.remove('open');
            confirmCallback = null;
        };

        document.getElementById('customConfirmOkBtn')?.addEventListener('click', function () {
            const cb = confirmCallback;
            window.closeCustomConfirm();
            if (typeof cb === 'function') cb();
        });

        document.addEventListener('DOMContentLoaded', function () {
            @if (session('success'))
                window.showToast('success', 'Success', @json(session('success')));
            @endif
            @if (session('error'))
                window.showToast('error', 'Error', @json(session('error')), 5000);
            @endif
        });
    })();
</script>
