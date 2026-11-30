const recentToasts = new Map<string, number>();
let lastToastTimestamp = 0;
let lastToastType = '';

export function showToast(
    message: string,
    type: 'success' | 'error' | 'warning' | 'info' = 'success',
    position: 'top' | 'bottom' = 'bottom',
) {
    if (!message || typeof message !== 'string') return;

    const trimmedMsg = message.trim();
    if (!trimmedMsg) return;

    let normalized = trimmedMsg.toLowerCase().replace(/[^a-z0-9]/g, '');

    // Canonical keys for common overlapping actions between backend flash and frontend callbacks
    if (normalized.includes('hapus') && (normalized.includes('keranjang') || normalized.includes('produk') || normalized.includes('item'))) {
        normalized = 'cart_action_deleted';
    } else if (normalized.includes('tambah') && (normalized.includes('keranjang') || normalized.includes('produk') || normalized.includes('item'))) {
        normalized = 'cart_action_added';
    } else if (normalized.includes('simpan') || normalized.includes('perbarui') || normalized.includes('update')) {
        normalized = `save_action_${type}`;
    }

    const now = Date.now();

    // Prevent rapid double triggers of identical type within 700ms (e.g. Inertia onSuccess + session flash)
    if (type === lastToastType && now - lastToastTimestamp < 700) {
        return;
    }

    const lastTime = recentToasts.get(normalized);
    if (lastTime && now - lastTime < 2500) {
        // Skip duplicate / overlapping toasts triggered within 2.5 seconds
        return;
    }

    recentToasts.set(normalized, now);
    lastToastTimestamp = now;
    lastToastType = type;

    // Clean up old entries
    if (recentToasts.size > 100) {
        for (const [key, val] of recentToasts.entries()) {
            if (now - val > 5000) {
                recentToasts.delete(key);
            }
        }
    }

    // Dismiss any active toast in ALL containers to ensure strictly ONE toast on screen at any time
    if (typeof document !== 'undefined') {
        const existingToasts = document.querySelectorAll('.app-toast-item');
        existingToasts.forEach((el) => el.remove());
    }

    const containerId = `toast-container-${position}`;
    let container = document.getElementById(containerId);

    // Create container if it doesn't exist
    if (!container) {
        container = document.createElement('div');
        container.id = containerId;
        container.className =
            position === 'top'
                ? 'fixed top-4 left-1/2 -translate-x-1/2 md:left-auto md:right-4 md:translate-x-0 z-[9999] flex flex-col gap-3 items-center md:items-end pointer-events-none'
                : 'fixed bottom-4 left-1/2 -translate-x-1/2 md:left-auto md:right-4 md:translate-x-0 z-[9999] flex flex-col gap-3 items-center md:items-end pointer-events-none';
        document.body.appendChild(container);
    }

    // Clear anything left in this container
    while (container.firstChild) {
        container.removeChild(container.firstChild);
    }

    const toast = document.createElement('div');
    toast.className = 'app-toast-item';
    const icon =
        type === 'success'
            ? 'ti-circle-check-filled text-emerald-500'
            : type === 'warning'
            ? 'ti-alert-triangle-filled text-amber-500'
            : type === 'info'
            ? 'ti-info-circle-filled text-blue-500'
            : 'ti-circle-x-filled text-rose-500';

    const initTransform =
        position === 'top' ? '-translate-y-4' : 'translate-y-4';
    const endTransform =
        position === 'top' ? '-translate-y-2' : 'translate-y-2';

    toast.className = `app-toast-item pointer-events-auto flex items-center gap-3 bg-white border border-slate-200 shadow-xl px-4 py-3 rounded-2xl min-w-[260px] max-w-sm transition-all duration-300 ${initTransform} opacity-0`;
    toast.innerHTML = `
        <i class="ti ${icon} text-xl shrink-0"></i>
        <p class="text-xs font-bold text-slate-800 flex-grow">${trimmedMsg}</p>
        <button class="text-slate-400 hover:text-slate-600 transition shrink-0 cursor-pointer p-1" onclick="this.parentElement.remove()" aria-label="Tutup"><i class="ti ti-x text-sm"></i></button>
    `;

    // If top position, prepend to make newer toasts appear on top
    if (position === 'top') {
        container.insertBefore(toast, container.firstChild);
    } else {
        container.appendChild(toast);
    }

    // Animate in
    setTimeout(() => toast.classList.remove(initTransform, 'opacity-0'), 50);

    // Animate out and remove
    setTimeout(() => {
        toast.classList.add(endTransform, 'opacity-0');
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}
