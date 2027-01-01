export const WAVEFORM_BARS = 60;
export const WAVEFORM_CACHE_VERSION = 1;
export const WAVEFORM_MAX_CACHE_ENTRIES = 200;
export const WAVEFORM_MAX_DURATION_SECONDS = 900;

const clamp = (value, min, max) => Math.max(min, Math.min(max, value));

export function makeSyntheticBars(seed, count = WAVEFORM_BARS) {
    let hash = 2166136261;
    const text = String(seed || 'smaga-music');
    for (let i = 0; i < text.length; i += 1) {
        hash ^= text.charCodeAt(i);
        hash = Math.imul(hash, 16777619);
    }
    return Array.from({ length: count }, () => {
        hash = (Math.imul(hash, 1664525) + 1013904223) >>> 0;
        return 0.2 + (((hash >>> 16) % 1000) / 1000) * 0.8;
    });
}

export function normalizeAmplitudeBins(values, { floor = 0.1, gamma = 0.65 } = {}) {
    if (!values || values.length === 0) return [];
    let max = 0;
    for (let i = 0; i < values.length; i += 1) {
        const value = Math.abs(Number(values[i]) || 0);
        if (value > max) max = value;
    }
    if (max <= 0) return Array.from(values, () => floor);
    return Array.from(values, (raw) => {
        const value = clamp(Math.abs(Number(raw) || 0) / max, 0, 1);
        const normalized = floor + (1 - floor) * (value ** gamma);
        return Math.round(clamp(normalized, 0, 1) * 1000) / 1000;
    });
}

export function computeAmplitudeBins(channelData, count = WAVEFORM_BARS) {
    if (!channelData || channelData.length === 0 || count <= 0) return Array(Math.max(0, count)).fill(0);
    const length = channelData.length;
    const raw = new Array(count);

    for (let bin = 0; bin < count; bin += 1) {
        const start = Math.floor((bin * length) / count);
        const end = Math.max(start + 1, Math.floor(((bin + 1) * length) / count));
        let sumSquares = 0;
        let peak = 0;
        let samples = 0;
        for (let index = start; index < Math.min(end, length); index += 1) {
            const value = Math.abs(Number(channelData[index]) || 0);
            sumSquares += value * value;
            if (value > peak) peak = value;
            samples += 1;
        }
        const rms = samples > 0 ? Math.sqrt(sumSquares / samples) : 0;
        raw[bin] = rms * 0.7 + peak * 0.3;
    }

    return normalizeAmplitudeBins(raw);
}

export function mapFrequencyBins(frequencyData, {
    sampleRate = 44100,
    fftSize = 1024,
    barCount = WAVEFORM_BARS,
    minHz = 40,
    maxHz = 14000,
} = {}) {
    if (!frequencyData || frequencyData.length === 0 || barCount <= 0) return Array(Math.max(0, barCount)).fill(0);
    const rate = Number(sampleRate) > 0 ? Number(sampleRate) : 44100;
    const size = Number(fftSize) > 0 ? Number(fftSize) : frequencyData.length * 2;
    const binWidth = rate / size;
    const upperHz = Math.min(Number(maxHz) > 0 ? Number(maxHz) : 14000, rate / 2);
    const lowerHz = Math.max(1, Number(minHz) > 0 ? Number(minHz) : 40);
    const logMin = Math.log(lowerHz);
    const logMax = Math.log(Math.max(lowerHz + 1, upperHz));
    const lastIndex = frequencyData.length - 1;

    return Array.from({ length: barCount }, (_, bar) => {
        const frequencyLow = Math.exp(logMin + ((logMax - logMin) * bar) / barCount);
        const frequencyHigh = Math.exp(logMin + ((logMax - logMin) * (bar + 1)) / barCount);
        let start = Math.floor(frequencyLow / binWidth);
        let end = Math.ceil(frequencyHigh / binWidth);
        start = clamp(start, 0, lastIndex);
        end = clamp(Math.max(start + 1, end), 1, frequencyData.length);
        let peak = 0;
        for (let index = start; index < end; index += 1) {
            if (frequencyData[index] > peak) peak = frequencyData[index];
        }
        return Math.round(clamp(peak / 255, 0, 1) * 1000) / 1000;
    });
}

export function sampleAnalyserBars(analyser, barCount = WAVEFORM_BARS, buffer = null) {
    if (!analyser || typeof analyser.getByteFrequencyData !== 'function') return null;
    let data = buffer;
    if (!data || data.length !== analyser.frequencyBinCount) {
        data = new Uint8Array(analyser.frequencyBinCount);
    }
    analyser.getByteFrequencyData(data);
    return mapFrequencyBins(data, {
        sampleRate: analyser.context?.sampleRate || 44100,
        fftSize: analyser.fftSize || data.length * 2,
        barCount,
    });
}

function resolveLocalStorage(storage) {
    if (storage) return storage;
    try {
        return typeof window !== 'undefined' ? window.localStorage : (typeof globalThis !== 'undefined' ? globalThis.localStorage : null);
    } catch {
        return null;
    }
}

export function waveformCachePrefix(area = 'public') {
    return `smaga.music.waveform.v${WAVEFORM_CACHE_VERSION}.${area || 'public'}.`;
}

export function waveformCacheKey(track, area = 'public') {
    const id = track?.id != null ? String(track.id) : 'unknown';
    const stamp = track?.updatedAt || track?.updated_at || '0';
    return `${waveformCachePrefix(area)}${id}.${stamp}`;
}

export function readWaveformCache(track, area = 'public', storage = null, barCount = WAVEFORM_BARS) {
    const store = resolveLocalStorage(storage);
    if (!store || typeof store.getItem !== 'function' || !track?.id) return null;
    try {
        const raw = store.getItem(waveformCacheKey(track, area));
        if (!raw) return null;
        const parsed = JSON.parse(raw);
        if (!parsed || parsed.v !== WAVEFORM_CACHE_VERSION) return null;
        if (!Array.isArray(parsed.bars) || parsed.bars.length !== barCount) return null;
        if (!parsed.bars.every((value) => Number.isFinite(value) && value >= 0 && value <= 1)) return null;
        return parsed.bars.map((value) => Math.round(value * 1000) / 1000);
    } catch {
        return null;
    }
}

function listStorageKeys(store) {
    const keys = [];
    try {
        if (typeof store.length === 'number' && typeof store.key === 'function') {
            for (let i = 0; i < store.length; i += 1) {
                const key = store.key(i);
                if (typeof key === 'string') keys.push(key);
            }
            return keys;
        }
        if (typeof store.keys === 'function') return Array.from(store.keys());
        return Object.keys(store);
    } catch {
        return [];
    }
}

export function pruneWaveformCache(storage, area = 'public', maxEntries = WAVEFORM_MAX_CACHE_ENTRIES) {
    const store = resolveLocalStorage(storage);
    if (!store || typeof store.removeItem !== 'function') return 0;
    const prefix = waveformCachePrefix(area);
    const entries = [];
    for (const key of listStorageKeys(store)) {
        if (typeof key !== 'string' || !key.startsWith(prefix)) continue;
        let savedAt = 0;
        try {
            const parsed = JSON.parse(store.getItem(key) || 'null');
            savedAt = Number(parsed?.savedAt) || 0;
        } catch {
            savedAt = 0;
        }
        entries.push({ key, savedAt });
    }
    if (entries.length <= maxEntries) return 0;
    entries.sort((a, b) => a.savedAt - b.savedAt);
    const removeCount = entries.length - maxEntries;
    let removed = 0;
    for (let i = 0; i < removeCount; i += 1) {
        try {
            store.removeItem(entries[i].key);
            removed += 1;
        } catch {
            break;
        }
    }
    return removed;
}

export function writeWaveformCache(
    track,
    area = 'public',
    bars = [],
    storage = null,
    maxEntries = WAVEFORM_MAX_CACHE_ENTRIES,
) {
    const store = resolveLocalStorage(storage);
    if (!store || typeof store.setItem !== 'function' || !track?.id) return false;
    if (!Array.isArray(bars) || bars.length !== WAVEFORM_BARS) return false;
    if (!bars.every((value) => Number.isFinite(value))) return false;

    const key = waveformCacheKey(track, area);
    const payload = JSON.stringify({
        v: WAVEFORM_CACHE_VERSION,
        savedAt: Date.now(),
        bars: bars.map((value) => Math.round(clamp(value, 0, 1) * 1000) / 1000),
    });

    try {
        store.setItem(key, payload);
        pruneWaveformCache(store, area, maxEntries);
        return true;
    } catch {
        try {
            pruneWaveformCache(store, area, Math.max(0, Math.floor(maxEntries / 2)));
            store.setItem(key, payload);
            return true;
        } catch {
            return false;
        }
    }
}

export async function analyzeAudioAmplitude(url, {
    signal = null,
    barCount = WAVEFORM_BARS,
    maxDurationSeconds = WAVEFORM_MAX_DURATION_SECONDS,
    fetchImpl = null,
    contextFactory = null,
    sampleRate = 11025,
} = {}) {
    if (!url) throw new Error('URL audio kosong.');
    const fetcher = fetchImpl || (typeof fetch === 'function' ? fetch.bind(globalThis) : null);
    if (!fetcher) throw new Error('Fetch tidak tersedia.');

    const response = await fetcher(url, {
        method: 'GET',
        credentials: 'same-origin',
        signal: signal || undefined,
        headers: { Accept: 'audio/*' },
    });
    if (!response || !response.ok) {
        throw new Error(`Audio gagal diambil (HTTP ${response?.status || 0}).`);
    }

    const buffer = await response.arrayBuffer();
    if (signal?.aborted) return null;

    const OfflineCtor = contextFactory
        || (typeof window !== 'undefined' ? (window.OfflineAudioContext || window.webkitOfflineAudioContext) : null)
        || (typeof globalThis !== 'undefined' ? globalThis.OfflineAudioContext : null);
    if (typeof OfflineCtor !== 'function') {
        throw new Error('OfflineAudioContext tidak tersedia.');
    }

    const context = new OfflineCtor(1, 1, sampleRate);
    const decoded = await new Promise((resolve, reject) => {
        let settled = false;
        const finish = (fn, value) => {
            if (settled) return;
            settled = true;
            fn(value);
        };
        try {
            const maybePromise = context.decodeAudioData(buffer, (value) => finish(resolve, value), (error) => finish(reject, error));
            if (maybePromise && typeof maybePromise.then === 'function') {
                maybePromise.then((value) => finish(resolve, value)).catch((error) => finish(reject, error));
            }
        } catch (error) {
            finish(reject, error);
        }
    });

    if (!decoded || !Number.isFinite(decoded.duration) || decoded.duration <= 0) {
        throw new Error('Audio tidak dapat didekode.');
    }
    if (decoded.duration > maxDurationSeconds) return null;
    if (typeof decoded.getChannelData !== 'function' || decoded.numberOfChannels < 1) return null;
    return computeAmplitudeBins(decoded.getChannelData(0), barCount);
}
