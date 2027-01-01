export const EQ_MIN_GAIN = -12;
export const EQ_MAX_GAIN = 12;
export const EQ_CUSTOM_PRESET = 'custom';

export const EQ_BANDS = [
    { id: 'low', frequency: 60, type: 'lowshelf', label: '60 Hz' },
    { id: 'lowmid', frequency: 230, type: 'peaking', label: '230 Hz', q: 1.0 },
    { id: 'mid', frequency: 910, type: 'peaking', label: '910 Hz', q: 1.0 },
    { id: 'highmid', frequency: 3600, type: 'peaking', label: '3.6 kHz', q: 1.0 },
    { id: 'high', frequency: 14000, type: 'highshelf', label: '14 kHz' },
];

export const EQ_PRESETS = [
    { id: 'flat', label: 'Flat', gains: [0, 0, 0, 0, 0] },
    { id: 'bass', label: 'Bass Boost', gains: [6, 4, 1, 0, 0] },
    { id: 'vocal', label: 'Vokal', gains: [-2, 0, 3, 4, 1] },
    { id: 'rock', label: 'Rock', gains: [4, 2, -1, 3, 4] },
    { id: 'pop', label: 'Pop', gains: [-1, 2, 4, 2, -1] },
    { id: EQ_CUSTOM_PRESET, label: 'Custom', gains: null },
];

export const EQ_PRESET_MAP = Object.fromEntries(EQ_PRESETS.map((preset) => [preset.id, preset]));

export function clampEqGain(value) {
    const numeric = Number(value);
    if (!Number.isFinite(numeric)) return 0;
    const clamped = Math.max(EQ_MIN_GAIN, Math.min(EQ_MAX_GAIN, numeric));
    return Math.round(clamped * 2) / 2;
}

export function bandsForPreset(presetId) {
    const preset = EQ_PRESET_MAP[presetId];
    if (!preset || !Array.isArray(preset.gains)) return [0, 0, 0, 0, 0];
    return preset.gains.map(clampEqGain);
}

export function normalizeEqBands(input) {
    const source = Array.isArray(input) ? input : [];
    return EQ_BANDS.map((_, index) => clampEqGain(source[index]));
}

function sameBands(a, b) {
    return a.length === b.length && a.every((value, index) => Math.abs(value - b[index]) < 0.001);
}

export function normalizeEqState(input = {}) {
    const source = input && typeof input === 'object' ? input : {};
    let preset = Object.prototype.hasOwnProperty.call(EQ_PRESET_MAP, source.preset)
        ? source.preset
        : (Array.isArray(source.bands) ? EQ_CUSTOM_PRESET : 'flat');
    let bands = Array.isArray(source.bands)
        ? normalizeEqBands(source.bands)
        : bandsForPreset(preset === EQ_CUSTOM_PRESET ? 'flat' : preset);

    if (preset !== EQ_CUSTOM_PRESET && !sameBands(bands, bandsForPreset(preset))) {
        preset = EQ_CUSTOM_PRESET;
    }

    return {
        enabled: Boolean(source.enabled),
        preset,
        bands,
    };
}

export function setPreset(state, presetId) {
    const current = normalizeEqState(state);
    if (!Object.prototype.hasOwnProperty.call(EQ_PRESET_MAP, presetId)) return current;
    if (presetId === EQ_CUSTOM_PRESET) {
        return { ...current, preset: EQ_CUSTOM_PRESET };
    }
    return {
        ...current,
        preset: presetId,
        bands: bandsForPreset(presetId),
    };
}

export function setBandGain(state, index, value) {
    const current = normalizeEqState(state);
    if (!Number.isInteger(index) || index < 0 || index >= EQ_BANDS.length) return current;
    const bands = current.bands.slice();
    bands[index] = clampEqGain(value);
    return {
        ...current,
        preset: EQ_CUSTOM_PRESET,
        bands,
    };
}

export function resetEqualizer(state) {
    const current = normalizeEqState(state);
    return {
        ...current,
        preset: 'flat',
        bands: [0, 0, 0, 0, 0],
    };
}

export function preampDbForBands(bands) {
    const gains = normalizeEqBands(bands);
    const maxBoost = Math.max(0, ...gains);
    if (maxBoost <= 0) return 0;
    return -Math.min(9, Math.round(maxBoost * 0.6 * 10) / 10);
}

export function dbToGain(db) {
    const numeric = Number(db);
    if (!Number.isFinite(numeric)) return 1;
    return 10 ** (numeric / 20);
}

export function effectiveBands(eqState) {
    const normalized = normalizeEqState(eqState);
    return normalized.enabled ? normalized.bands : [0, 0, 0, 0, 0];
}

export function effectivePreampDb(eqState) {
    const normalized = normalizeEqState(eqState);
    return normalized.enabled ? preampDbForBands(normalized.bands) : 0;
}
