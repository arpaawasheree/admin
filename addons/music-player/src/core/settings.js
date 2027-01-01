/**
 * Pengaturan durasi yang dapat diubah dari menu Equalizer.
 * Nilai disimpan per area pemutar melalui PlayerController.persist().
 */
export const PLAYER_SETTING_LIMITS = {
    autoExpandSeconds: { min: 1, max: 15, step: 1, fallback: 3 },
    noticeSeconds: { min: 1, max: 15, step: 1, fallback: 4 },
};

export const DEFAULT_PLAYER_SETTINGS = {
    autoExpandSeconds: 3,
    noticeSeconds: 4,
};

export function clampSettingSeconds(key, value) {
    const limits = PLAYER_SETTING_LIMITS[key];
    if (!limits) return 0;
    if (value === null || value === undefined || value === '') return limits.fallback;
    const numeric = Number(value);
    if (!Number.isFinite(numeric)) return limits.fallback;
    const clamped = Math.max(limits.min, Math.min(limits.max, numeric));
    return Math.round(clamped / limits.step) * limits.step;
}

export function normalizePlayerSettings(input = {}) {
    const source = input && typeof input === 'object' ? input : {};
    return {
        autoExpandSeconds: clampSettingSeconds(
            'autoExpandSeconds',
            source.autoExpandSeconds ?? DEFAULT_PLAYER_SETTINGS.autoExpandSeconds,
        ),
        noticeSeconds: clampSettingSeconds(
            'noticeSeconds',
            source.noticeSeconds ?? DEFAULT_PLAYER_SETTINGS.noticeSeconds,
        ),
    };
}
