/**
 * Perhitungan posisi mengambang Music Player.
 * Semua koordinat memakai jarak dari kanan/bawah viewport agar konsisten
 * dengan nilai yang disimpan di preferensi pengguna.
 */

export const DESKTOP_MIN_WIDTH = 641;
export const SIDE_LAYOUT_MIN_WIDTH = 900;
export const PANEL_MARGIN = 8;
export const PANEL_GAP = 10;

const finite = (value, fallback = 0) => (Number.isFinite(Number(value)) ? Number(value) : fallback);
const round = (value) => Math.round(value);
const clamp = (value, min, max) => Math.max(min, Math.min(max, value));

export function normalizePanelLayout(value) {
    return value === 'side' ? 'side' : 'bottom';
}

export function isCompactViewport(width) {
    return finite(width, 0) < DESKTOP_MIN_WIDTH;
}

/**
 * Menentukan layout efektif. Layout samping hanya dipakai saat layar cukup
 * lebar; di layar sempit panel otomatis kembali ke bawah agar tidak melebar
 * keluar viewport.
 */
export function resolvePanelLayout(requested, { viewportWidth = 0, compact = null } = {}) {
    const wanted = normalizePanelLayout(requested);
    const width = Math.max(0, finite(viewportWidth, 0));
    const small = compact === null ? isCompactViewport(width) : Boolean(compact);
    const sideAvailable = !small && width >= SIDE_LAYOUT_MIN_WIDTH;
    return {
        layout: wanted === 'side' && sideAvailable ? 'side' : 'bottom',
        sideAvailable,
        compact: small,
    };
}

/** Membatasi posisi elemen mengambang agar tetap berada di dalam viewport. */
export function clampFloatingPos(pos, viewport, size, margin = PANEL_MARGIN) {
    const safeMargin = Math.max(0, finite(margin, PANEL_MARGIN));
    const viewportWidth = Math.max(0, finite(viewport?.width, 0));
    const viewportHeight = Math.max(0, finite(viewport?.height, 0));
    const width = Math.max(0, finite(size?.width, 0));
    const height = Math.max(0, finite(size?.height, 0));
    const maxRight = Math.max(safeMargin, viewportWidth - width - safeMargin);
    const maxBottom = Math.max(safeMargin, viewportHeight - height - safeMargin);
    const right = clamp(finite(pos?.right, safeMargin), safeMargin, maxRight);
    const bottom = clamp(finite(pos?.bottom, safeMargin), safeMargin, maxBottom);
    return { right: round(right), bottom: round(bottom) };
}

export function defaultDockPos({ compact = false } = {}) {
    const offset = compact ? 12 : 18;
    return { right: offset, bottom: offset };
}

/**
 * Posisi mini player (assistive-touch): default pojok kanan bawah dan tetap
 * dibatasi ke viewport di semua ukuran layar, termasuk mobile.
 */
export function computeDockPosition({ dockPos, viewport, dockSize, compact = false, margin = PANEL_MARGIN }) {
    const fallback = defaultDockPos({ compact });
    return clampFloatingPos(dockPos || fallback, viewport, dockSize, margin);
}

/**
 * Posisi panel utama (stack panel). Jika belum ada posisi tersimpan, panel
 * diletakkan di atas dock dengan sisi kanan sejajar.
 */
export function computeStackPosition({
    panelPos,
    viewport,
    stackSize,
    dockPos,
    dockSize,
    compact = false,
    margin = PANEL_MARGIN,
    gap = PANEL_GAP,
}) {
    if (compact) {
        return clampFloatingPos(panelPos || { right: margin, bottom: margin }, viewport, stackSize, margin);
    }
    const dock = dockPos || defaultDockPos();
    const fallback = {
        right: finite(dock.right, 18),
        bottom: finite(dock.bottom, 18) + Math.max(0, finite(dockSize?.height, 0)) + gap,
    };
    return clampFloatingPos(panelPos || fallback, viewport, stackSize, margin);
}
