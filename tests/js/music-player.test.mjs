import test from 'node:test';
import assert from 'node:assert/strict';

import {
    EQ_BANDS,
    EQ_PRESETS,
    bandsForPreset,
    clampEqGain,
    dbToGain,
    effectiveBands,
    effectivePreampDb,
    normalizeEqState,
    preampDbForBands,
    resetEqualizer,
    setBandGain,
    setPreset,
} from '../../addons/music-player/src/core/equalizer.js';
import {
    WAVEFORM_BARS,
    WAVEFORM_CACHE_VERSION,
    analyzeAudioAmplitude,
    computeAmplitudeBins,
    makeSyntheticBars,
    mapFrequencyBins,
    normalizeAmplitudeBins,
    pruneWaveformCache,
    readWaveformCache,
    sampleAnalyserBars,
    waveformCacheKey,
    waveformCachePrefix,
    writeWaveformCache,
} from '../../addons/music-player/src/core/waveform.js';
import { buildNowPlayingSnapshot } from '../../addons/music-player/src/core/presence.js';
import { createMediaSessionBridge, normalizePositionState } from '../../addons/music-player/src/core/media-session.js';
import { parseAudioMetadata } from '../../addons/music-player/src/core/metadata/index.js';
import { detectAudioFormat } from '../../addons/music-player/src/core/metadata/detectFormat.js';
import {
    DESKTOP_MIN_WIDTH,
    SIDE_LAYOUT_MIN_WIDTH,
    clampFloatingPos,
    computeDockPosition,
    computeStackPosition,
    defaultDockPos,
    isCompactViewport,
    normalizePanelLayout,
    resolvePanelLayout,
} from '../../addons/music-player/src/core/layout.js';
import {
    DEFAULT_PLAYER_SETTINGS,
    PLAYER_SETTING_LIMITS,
    clampSettingSeconds,
    normalizePlayerSettings,
} from '../../addons/music-player/src/core/settings.js';

/* ---------- Helper biner ---------- */

const bytes = (...values) => Uint8Array.from(values);
const ascii = (value) => Uint8Array.from(Buffer.from(value, 'latin1'));
const utf8 = (value) => new TextEncoder().encode(value);
const u32be = (value) => bytes(
    (value >>> 24) & 0xFF,
    (value >>> 16) & 0xFF,
    (value >>> 8) & 0xFF,
    value & 0xFF,
);
const u32le = (value) => bytes(
    value & 0xFF,
    (value >>> 8) & 0xFF,
    (value >>> 16) & 0xFF,
    (value >>> 24) & 0xFF,
);
const syncsafe = (value) => bytes(
    (value >>> 21) & 0x7F,
    (value >>> 14) & 0x7F,
    (value >>> 7) & 0x7F,
    value & 0x7F,
);

function concat(...parts) {
    const arrays = parts.flat().map((part) => (part instanceof Uint8Array ? part : new Uint8Array(part)));
    let length = 0;
    for (const part of arrays) length += part.length;
    const output = new Uint8Array(length);
    let offset = 0;
    for (const part of arrays) {
        output.set(part, offset);
        offset += part.length;
    }
    return output;
}

function fileOf(data, name = 'audio.bin') {
    const buffer = data instanceof Uint8Array ? data : new Uint8Array(data);
    return {
        name,
        size: buffer.byteLength,
        type: 'audio/mpeg',
        async arrayBuffer() {
            return buffer.buffer.slice(buffer.byteOffset, buffer.byteOffset + buffer.byteLength);
        },
    };
}

const PNG = bytes(0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A, 1, 2, 3, 4);
const JPEG = bytes(0xFF, 0xD8, 0xFF, 0xE0, 1, 2, 3, 4);

/* ---------- Metadata: MP3 ---------- */

function id3Frame(id, payload, { v4 = false } = {}) {
    return concat(
        ascii(id),
        v4 ? syncsafe(payload.length) : u32be(payload.length),
        bytes(0, 0),
        payload,
    );
}

function id3Tag(version, frames) {
    const body = concat(...frames);
    return concat(ascii('ID3'), bytes(version, 0, 0), syncsafe(body.length), body);
}

function textFramePayload(text, encoding = 3) {
    if (encoding === 0) return concat(bytes(0), ascii(text));
    if (encoding === 1) return concat(bytes(1), bytes(0xFF, 0xFE), Uint8Array.from(Buffer.from(text, 'utf16le')));
    return concat(bytes(encoding), utf8(text));
}

function apicPayload(image, mime = 'image/png') {
    return concat(bytes(3), ascii(mime), bytes(0), bytes(3), bytes(0), image);
}

function usltPayload(text) {
    return concat(bytes(3), ascii('eng'), bytes(0), utf8(text));
}

test('parser metadata membaca ID3v2.3 lengkap termasuk lirik dan cover', async () => {
    const tag = id3Tag(3, [
        id3Frame('TIT2', textFramePayload('Lagu Uji')),
        id3Frame('TPE1', textFramePayload('Artis Uji')),
        id3Frame('TALB', textFramePayload('Album Uji')),
        id3Frame('TLEN', textFramePayload('180000')),
        id3Frame('USLT', usltPayload('[00:01.00] Baris pertama\n[00:05.50] Baris kedua')),
        id3Frame('APIC', apicPayload(PNG, 'image/png')),
    ]);
    const result = await parseAudioMetadata(fileOf(concat(tag, bytes(0xFF, 0xFB, 0x90, 0x00)), 'lagu.mp3'));

    assert.equal(result.ok, true);
    assert.equal(result.format, 'mp3');
    assert.equal(result.title, 'Lagu Uji');
    assert.equal(result.artist, 'Artis Uji');
    assert.equal(result.album, 'Album Uji');
    assert.equal(result.duration, 180);
    assert.match(result.lyrics, /Baris pertama/);
    assert.ok(result.cover);
    assert.equal(result.cover.mime, 'image/png');
    assert.equal(result.cover.name, 'metadata-cover.png');
    assert.equal(result.cover.size, PNG.length);
    assert.equal(result.cover.blob.type, 'image/png');
});

test('parser metadata membaca ID3v2.4 syncsafe dan UTF-16', async () => {
    const tag = id3Tag(4, [
        id3Frame('TIT2', textFramePayload('Judul UTF-16', 1), { v4: true }),
        id3Frame('TPE1', textFramePayload('Artis Latin', 0), { v4: true }),
    ]);
    const result = await parseAudioMetadata(fileOf(concat(tag, bytes(0xFF, 0xFB, 0x90, 0x00)), 'lagu.mp3'));

    assert.equal(result.ok, true);
    assert.equal(result.title, 'Judul UTF-16');
    assert.equal(result.artist, 'Artis Latin');
});

test('parser metadata memakai fallback ID3v1 dan menolak cover terlalu besar', async () => {
    const v1 = new Uint8Array(128);
    v1.set(ascii('TAG'), 0);
    const writeField = (offset, length, text) => {
        const raw = ascii(text);
        v1.set(raw.subarray(0, length), offset);
    };
    writeField(3, 30, 'Judul ID3v1');
    writeField(33, 30, 'Artis ID3v1');
    writeField(63, 30, 'Album ID3v1');

    const result = await parseAudioMetadata(fileOf(concat(bytes(0xFF, 0xFB, 0x90, 0x00), v1), 'lagu.mp3'));
    assert.equal(result.ok, true);
    assert.equal(result.title, 'Judul ID3v1');
    assert.equal(result.artist, 'Artis ID3v1');
    assert.equal(result.album, 'Album ID3v1');

    const withCover = id3Tag(3, [
        id3Frame('TIT2', textFramePayload('Dengan Cover')),
        id3Frame('APIC', apicPayload(PNG)),
    ]);
    const limited = await parseAudioMetadata(fileOf(withCover, 'cover.mp3'), { maxCoverBytes: 4 });
    assert.equal(limited.ok, true);
    assert.equal(limited.title, 'Dengan Cover');
    assert.equal(limited.cover, null);
});

/* ---------- Metadata: M4A / OGG / WAV ---------- */

function atom(type, ...payloads) {
    const body = concat(...payloads);
    return concat(u32be(8 + body.length), ascii(type), body);
}

function mp4Item(type, value, typeCode = 1) {
    return atom(type, atom('data', u32be(typeCode), u32be(0), value));
}

function buildM4a() {
    const ftyp = atom('ftyp', ascii('M4A '), u32be(0), ascii('isomM4A '));
    const mvhd = atom(
        'mvhd',
        concat(bytes(0, 0, 0, 0), u32be(0), u32be(0), u32be(1000), u32be(12500)),
    );
    const ilst = atom(
        'ilst',
        mp4Item('\u00A9nam', utf8('Lagu M4A')),
        mp4Item('\u00A9ART', utf8('Artis M4A')),
        mp4Item('\u00A9alb', utf8('Album M4A')),
        mp4Item('\u00A9lyr', utf8('Lirik M4A')),
        mp4Item('covr', PNG, 14),
    );
    const meta = atom('meta', bytes(0, 0, 0, 0), ilst);
    const moov = atom('moov', mvhd, atom('udta', meta));
    return concat(ftyp, moov);
}

function oggPage(packet) {
    const segments = [];
    let remaining = packet.length;
    while (remaining >= 255) {
        segments.push(255);
        remaining -= 255;
    }
    segments.push(remaining);
    const header = new Uint8Array(27 + segments.length);
    header.set(ascii('OggS'), 0);
    header[5] = 2;
    header[14] = 1;
    header[26] = segments.length;
    segments.forEach((length, index) => {
        header[27 + index] = length;
    });
    return concat(header, packet);
}

function vorbisComment(fields) {
    const vendor = utf8('smaga-test');
    const parts = [
        bytes(0x03),
        ascii('vorbis'),
        u32le(vendor.length),
        vendor,
        u32le(fields.length),
    ];
    for (const [key, value] of fields) {
        const item = utf8(`${key}=${value}`);
        parts.push(u32le(item.length), item);
    }
    return oggPage(concat(...parts));
}

function riffChunk(id, data) {
    return concat(ascii(id), u32le(data.length), data, data.length % 2 ? bytes(0) : new Uint8Array(0));
}

function buildWav() {
    const fmt = new Uint8Array(16);
    const view = new DataView(fmt.buffer);
    view.setUint16(0, 1, true);
    view.setUint16(2, 1, true);
    view.setUint32(4, 8000, true);
    view.setUint32(8, 8000, true);
    view.setUint16(12, 1, true);
    view.setUint16(14, 8, true);

    const info = riffChunk('LIST', concat(
        ascii('INFO'),
        riffChunk('INAM', concat(utf8('Lagu WAV'), bytes(0))),
        riffChunk('IART', concat(utf8('Artis WAV'), bytes(0))),
        riffChunk('IPRD', concat(utf8('Album WAV'), bytes(0))),
    ));
    const body = concat(
        ascii('WAVE'),
        info,
        riffChunk('fmt ', fmt),
        riffChunk('data', new Uint8Array(8000)),
    );
    return concat(ascii('RIFF'), u32le(body.length), body);
}

test('parser metadata membaca M4A, OGG Vorbis, dan WAV RIFF', async () => {
    const m4a = await parseAudioMetadata(fileOf(buildM4a(), 'lagu.m4a'));
    assert.equal(m4a.ok, true);
    assert.equal(m4a.format, 'm4a');
    assert.equal(m4a.title, 'Lagu M4A');
    assert.equal(m4a.artist, 'Artis M4A');
    assert.equal(m4a.album, 'Album M4A');
    assert.equal(m4a.lyrics, 'Lirik M4A');
    assert.equal(m4a.duration, 12.5);
    assert.equal(m4a.cover?.mime, 'image/png');

    const ogg = await parseAudioMetadata(fileOf(vorbisComment([
        ['TITLE', 'Lagu OGG'],
        ['ARTIST', 'Artis OGG'],
        ['ALBUM', 'Album OGG'],
        ['LYRICS', 'Lirik OGG'],
        ['COVERART', Buffer.from(PNG).toString('base64')],
        ['COVERARTMIME', 'image/png'],
    ]), 'lagu.ogg'));
    assert.equal(ogg.ok, true);
    assert.equal(ogg.format, 'ogg');
    assert.equal(ogg.title, 'Lagu OGG');
    assert.equal(ogg.artist, 'Artis OGG');
    assert.equal(ogg.album, 'Album OGG');
    assert.equal(ogg.lyrics, 'Lirik OGG');
    assert.equal(ogg.cover?.mime, 'image/png');

    const wav = await parseAudioMetadata(fileOf(buildWav(), 'lagu.wav'));
    assert.equal(wav.ok, true);
    assert.equal(wav.format, 'wav');
    assert.equal(wav.title, 'Lagu WAV');
    assert.equal(wav.artist, 'Artis WAV');
    assert.equal(wav.album, 'Album WAV');
    assert.equal(wav.duration, 1);
});

test('parser metadata aman untuk berkas rusak, kosong, atau tidak didukung', async () => {
    assert.equal(detectAudioFormat(bytes(0x49, 0x44, 0x33, 3, 0, 0, 0, 0, 0, 0, 0, 0), 'x.bin'), 'mp3');
    assert.equal(detectAudioFormat(bytes(1, 2, 3, 4, 5, 6, 7, 8), 'lagu.m4a'), 'm4a');
    assert.equal(detectAudioFormat(bytes(1, 2, 3, 4), 'lagu.flac'), null);

    const corrupt = concat(ascii('ID3'), bytes(3, 0, 0, 0x7F, 0x7F, 0x7F, 0x7F), bytes(0xFF, 0xFF));
    const corruptResult = await parseAudioMetadata(fileOf(corrupt, 'rusak.mp3'));
    assert.equal(corruptResult.ok, true);
    assert.equal(corruptResult.title, '');
    assert.equal(corruptResult.cover, null);

    const m4aCorrupt = await parseAudioMetadata(fileOf(concat(
        atom('ftyp', ascii('M4A ')),
        u32be(999999),
        ascii('moov'),
    ), 'rusak.m4a'));
    assert.equal(m4aCorrupt.ok, true);
    assert.equal(m4aCorrupt.title, '');

    const oggCorrupt = await parseAudioMetadata(fileOf(concat(ascii('OggS'), bytes(0, 0, 0, 0)), 'rusak.ogg'));
    assert.equal(oggCorrupt.ok, true);
    assert.equal(oggCorrupt.title, '');

    const wavCorrupt = await parseAudioMetadata(fileOf(concat(ascii('RIFF'), u32le(9999), ascii('WAVE')), 'rusak.wav'));
    assert.equal(wavCorrupt.ok, true);
    assert.equal(wavCorrupt.title, '');

    assert.equal((await parseAudioMetadata(null)).reason, 'invalid');
    assert.equal((await parseAudioMetadata({ name: 'x.mp3', size: 10, arrayBuffer: async () => { throw new Error('x'); } })).reason, 'unreadable');
    assert.equal((await parseAudioMetadata(fileOf(new Uint8Array(64), 'besar.mp3'), { maxBytes: 10 })).reason, 'too-large');
    assert.equal((await parseAudioMetadata(fileOf(bytes(1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13), 'lagu.flac'))).reason, 'unsupported');
});

/* ---------- Equalizer ---------- */

test('equalizer: band, preset, clamp, bypass, dan preamp', () => {
    assert.deepEqual(EQ_BANDS.map((band) => band.frequency), [60, 230, 910, 3600, 14000]);
    assert.deepEqual(EQ_PRESETS.map((preset) => preset.id), ['flat', 'bass', 'vocal', 'rock', 'pop', 'custom']);

    assert.deepEqual(bandsForPreset('flat'), [0, 0, 0, 0, 0]);
    assert.deepEqual(bandsForPreset('bass'), [6, 4, 1, 0, 0]);
    assert.deepEqual(bandsForPreset('vocal'), [-2, 0, 3, 4, 1]);
    assert.deepEqual(bandsForPreset('rock'), [4, 2, -1, 3, 4]);
    assert.deepEqual(bandsForPreset('pop'), [-1, 2, 4, 2, -1]);
    assert.deepEqual(bandsForPreset('custom'), [0, 0, 0, 0, 0]);

    assert.equal(clampEqGain(-99), -12);
    assert.equal(clampEqGain(99), 12);
    assert.equal(clampEqGain('3.3'), 3.5);
    assert.equal(clampEqGain('rusak'), 0);

    const initial = normalizeEqState({});
    assert.deepEqual(initial, { enabled: false, preset: 'flat', bands: [0, 0, 0, 0, 0] });
    assert.deepEqual(effectiveBands({ enabled: false, preset: 'bass', bands: [6, 4, 1, 0, 0] }), [0, 0, 0, 0, 0]);

    const bass = setPreset(initial, 'bass');
    assert.equal(bass.preset, 'bass');
    assert.deepEqual(bass.bands, [6, 4, 1, 0, 0]);

    const custom = setBandGain({ ...bass, enabled: true }, 2, 20);
    assert.equal(custom.preset, 'custom');
    assert.equal(custom.bands[2], 12);
    assert.deepEqual(effectiveBands(custom), [6, 4, 12, 0, 0]);

    const reset = resetEqualizer(custom);
    assert.equal(reset.preset, 'flat');
    assert.deepEqual(reset.bands, [0, 0, 0, 0, 0]);
    assert.equal(reset.enabled, true);

    assert.equal(preampDbForBands([0, 0, 0, 0, 0]), 0);
    assert.ok(preampDbForBands([6, 4, 1, 0, 0]) < 0);
    assert.equal(dbToGain(0), 1);
    assert.ok(dbToGain(-6) < 1);
    assert.equal(effectivePreampDb({ enabled: false, preset: 'bass', bands: [6, 4, 1, 0, 0] }), 0);
    assert.ok(effectivePreampDb({ enabled: true, preset: 'bass', bands: [6, 4, 1, 0, 0] }) < 0);
});

/* ---------- Waveform ---------- */

function createFakeStorage() {
    const map = new Map();
    return {
        get length() { return map.size; },
        key(index) { return Array.from(map.keys())[index] ?? null; },
        getItem(key) { return map.has(key) ? map.get(key) : null; },
        setItem(key, value) { map.set(key, String(value)); },
        removeItem(key) { map.delete(key); },
        _map: map,
    };
}

test('waveform: bar sintetis deterministik dan bins amplitudo', () => {
    const a = makeSyntheticBars('lagu-1');
    const b = makeSyntheticBars('lagu-1');
    const c = makeSyntheticBars('lagu-2');
    assert.equal(a.length, WAVEFORM_BARS);
    assert.deepEqual(a, b);
    assert.notDeepEqual(a, c);
    assert.ok(a.every((value) => value >= 0.2 && value <= 1));

    assert.deepEqual(normalizeAmplitudeBins([]), []);
    assert.deepEqual(normalizeAmplitudeBins([0, 0, 0], { floor: 0.1 }), [0.1, 0.1, 0.1]);
    const normalized = normalizeAmplitudeBins([0, 0.5, 1]);
    assert.equal(normalized[2], 1);
    assert.ok(normalized[0] >= 0.1 && normalized[1] > normalized[0] && normalized[1] < 1);

    const samples = new Float32Array(600);
    for (let i = 0; i < samples.length; i += 1) {
        samples[i] = i < 300 ? 0 : Math.sin(i / 5) * 0.8;
    }
    const bins = computeAmplitudeBins(samples, 60);
    assert.equal(bins.length, 60);
    assert.ok(bins.slice(0, 30).every((value) => value <= bins[30] + 0.01));
    assert.ok(bins.every((value) => value >= 0 && value <= 1));
});

test('waveform: mapping frekuensi logaritmik dan sampling analyser', () => {
    const lowPeak = new Uint8Array(256).fill(0);
    lowPeak[1] = 255;
    const highPeak = new Uint8Array(256).fill(0);
    highPeak[150] = 255;

    const lowBars = mapFrequencyBins(lowPeak, { sampleRate: 44100, fftSize: 512, barCount: 60 });
    const highBars = mapFrequencyBins(highPeak, { sampleRate: 44100, fftSize: 512, barCount: 60 });
    assert.equal(lowBars.length, 60);
    assert.equal(highBars.length, 60);
    assert.ok(lowBars.slice(0, 15).some((value) => value > 0.5));
    assert.ok(highBars.slice(40).some((value) => value > 0.5));

    const fakeAnalyser = {
        frequencyBinCount: 256,
        fftSize: 512,
        context: { sampleRate: 44100 },
        getByteFrequencyData(target) {
            target.fill(0);
            target[150] = 200;
        },
    };
    const sampled = sampleAnalyserBars(fakeAnalyser, 60);
    assert.equal(sampled.length, 60);
    assert.ok(Math.max(...sampled) > 0.5);
    assert.equal(sampleAnalyserBars(null), null);
});

test('waveform: cache per area, invalidasi updatedAt, prune, dan quota aman', () => {
    const storage = createFakeStorage();
    const bars = Array.from(
        { length: WAVEFORM_BARS },
        (_, index) => Math.round((index / WAVEFORM_BARS) * 1000) / 1000,
    );
    const track = { id: 'lagu-1', updatedAt: '2026-12-30 10:00:00' };

    assert.equal(waveformCacheKey(track, 'public'), `${waveformCachePrefix('public')}lagu-1.2026-12-30 10:00:00`);
    assert.notEqual(waveformCacheKey(track, 'public'), waveformCacheKey(track, 'dashboard'));

    assert.equal(readWaveformCache(track, 'public', storage), null);
    assert.equal(writeWaveformCache(track, 'public', bars, storage), true);
    assert.deepEqual(readWaveformCache(track, 'public', storage), bars);
    assert.equal(readWaveformCache(track, 'dashboard', storage), null);

    const updated = { ...track, updatedAt: '2026-12-31 10:00:00' };
    assert.equal(readWaveformCache(updated, 'public', storage), null);
    assert.equal(writeWaveformCache(updated, 'public', bars, storage), true);

    storage.setItem(waveformCacheKey({ id: 'rusak', updatedAt: '1' }, 'public'), JSON.stringify({
        v: WAVEFORM_CACHE_VERSION,
        savedAt: Date.now(),
        bars: [1, 2, 3],
    }));
    assert.equal(readWaveformCache({ id: 'rusak', updatedAt: '1' }, 'public', storage), null);
    storage.setItem(waveformCacheKey({ id: 'versi', updatedAt: '1' }, 'public'), JSON.stringify({
        v: WAVEFORM_CACHE_VERSION + 1,
        savedAt: Date.now(),
        bars,
    }));
    assert.equal(readWaveformCache({ id: 'versi', updatedAt: '1' }, 'public', storage), null);

    const pruneStorage = createFakeStorage();
    const prefix = waveformCachePrefix('public');
    for (let index = 0; index < 5; index += 1) {
        pruneStorage.setItem(`${prefix}track-${index}.1`, JSON.stringify({
            v: WAVEFORM_CACHE_VERSION,
            savedAt: 1000 + index,
            bars,
        }));
    }
    assert.equal(pruneWaveformCache(pruneStorage, 'public', 2), 3);
    assert.equal(pruneStorage.length, 2);
    assert.equal(pruneStorage.getItem(`${prefix}track-0.1`), null);
    assert.notEqual(pruneStorage.getItem(`${prefix}track-4.1`), null);

    const throwingStorage = {
        get length() { return 0; },
        key() { return null; },
        getItem() { return null; },
        removeItem() {},
        setItem() { throw new Error('QuotaExceededError'); },
    };
    assert.equal(writeWaveformCache(track, 'public', bars, throwingStorage), false);
});

test('waveform: analisis offline sukses, batas durasi, dan gagal dekode', async () => {
    const samples = new Float32Array(4000);
    for (let index = 0; index < samples.length; index += 1) {
        samples[index] = Math.sin(index / 12) * ((index % 2000) / 2000);
    }
    const fakeFetch = async () => ({ ok: true, arrayBuffer: async () => new ArrayBuffer(32) });
    class FakeOfflineContext {
        decodeAudioData(buffer, success) {
            success({
                duration: 2,
                numberOfChannels: 1,
                getChannelData: () => samples,
            });
        }
    }
    const bars = await analyzeAudioAmplitude('/musik/a.mp3', {
        fetchImpl: fakeFetch,
        contextFactory: FakeOfflineContext,
    });
    assert.equal(bars.length, 60);
    assert.ok(Math.max(...bars) > 0.5);

    const tooLong = await analyzeAudioAmplitude('/musik/panjang.mp3', {
        fetchImpl: fakeFetch,
        contextFactory: class {
            decodeAudioData(buffer, success) {
                success({ duration: 1000, numberOfChannels: 1, getChannelData: () => samples });
            }
        },
        maxDurationSeconds: 900,
    });
    assert.equal(tooLong, null);

    await assert.rejects(
        analyzeAudioAmplitude('/musik/gagal.mp3', {
            fetchImpl: fakeFetch,
            contextFactory: class {
                decodeAudioData(buffer, success, failure) {
                    failure(new Error('decode gagal'));
                }
            },
        }),
        /decode gagal/,
    );
    await assert.rejects(
        analyzeAudioAmplitude('/musik/404.mp3', {
            fetchImpl: async () => ({ ok: false, status: 404 }),
        }),
        /HTTP 404/,
    );
});

/* ---------- Layout responsif Music Player ---------- */

test('layout: normalisasi layout panel dan ambang viewport', () => {
    assert.equal(normalizePanelLayout('side'), 'side');
    assert.equal(normalizePanelLayout('bottom'), 'bottom');
    assert.equal(normalizePanelLayout('apa-saja'), 'bottom');
    assert.equal(normalizePanelLayout(undefined), 'bottom');

    assert.equal(isCompactViewport(DESKTOP_MIN_WIDTH - 1), true);
    assert.equal(isCompactViewport(DESKTOP_MIN_WIDTH), false);

    const compact = resolvePanelLayout('side', { viewportWidth: 390 });
    assert.deepEqual(compact, { layout: 'bottom', sideAvailable: false, compact: true });

    const narrowDesktop = resolvePanelLayout('side', { viewportWidth: SIDE_LAYOUT_MIN_WIDTH - 1 });
    assert.equal(narrowDesktop.layout, 'bottom');
    assert.equal(narrowDesktop.sideAvailable, false);

    const wide = resolvePanelLayout('side', { viewportWidth: 1366 });
    assert.deepEqual(wide, { layout: 'side', sideAvailable: true, compact: false });
    assert.equal(resolvePanelLayout('bottom', { viewportWidth: 1366 }).layout, 'bottom');
});

test('layout: clamp posisi dock/panel tetap di dalam viewport', () => {
    const viewport = { width: 1280, height: 720 };
    const size = { width: 400, height: 260 };

    assert.deepEqual(clampFloatingPos({ right: 20, bottom: 30 }, viewport, size), { right: 20, bottom: 30 });
    assert.deepEqual(clampFloatingPos({ right: -50, bottom: -10 }, viewport, size), { right: 8, bottom: 8 });
    assert.deepEqual(clampFloatingPos({ right: 4000, bottom: 4000 }, viewport, size), { right: 872, bottom: 452 });

    // Elemen lebih besar dari viewport tetap ditahan di margin minimum.
    assert.deepEqual(
        clampFloatingPos({ right: 999, bottom: 999 }, { width: 300, height: 200 }, size, 12),
        { right: 12, bottom: 12 },
    );

    assert.deepEqual(defaultDockPos({ compact: false }), { right: 18, bottom: 18 });
    assert.deepEqual(defaultDockPos({ compact: true }), { right: 12, bottom: 12 });

    const dock = { width: 280, height: 58 };
    assert.deepEqual(
        computeDockPosition({ dockPos: { right: 4000, bottom: 700 }, viewport, dockSize: dock }),
        { right: 992, bottom: 654 },
    );
    // Mobile pun memakai posisi tersimpan yang di-clamp (bukan selalu menempel).
    assert.deepEqual(
        computeDockPosition({ dockPos: { right: 900, bottom: 700 }, viewport, dockSize: dock, compact: true }),
        { right: 900, bottom: 654 },
    );
    assert.deepEqual(
        computeDockPosition({
            dockPos: null,
            viewport: { width: 390, height: 844 },
            dockSize: { width: 108, height: 64 },
            compact: true,
        }),
        { right: 12, bottom: 12 },
    );
    assert.deepEqual(
        computeDockPosition({
            dockPos: { right: -20, bottom: 9999 },
            viewport: { width: 390, height: 844 },
            dockSize: { width: 108, height: 64 },
            compact: true,
        }),
        { right: 8, bottom: 772 },
    );
});

test('settings: durasi auto-expand dan notifikasi dibatasi 1-15 detik bulat', () => {
    assert.deepEqual(DEFAULT_PLAYER_SETTINGS, { autoExpandSeconds: 3, noticeSeconds: 4 });
    assert.equal(PLAYER_SETTING_LIMITS.autoExpandSeconds.fallback, 3);
    assert.equal(PLAYER_SETTING_LIMITS.noticeSeconds.fallback, 4);

    assert.equal(clampSettingSeconds('autoExpandSeconds', 3), 3);
    assert.equal(clampSettingSeconds('autoExpandSeconds', 0), 1);
    assert.equal(clampSettingSeconds('autoExpandSeconds', -5), 1);
    assert.equal(clampSettingSeconds('autoExpandSeconds', 99), 15);
    assert.equal(clampSettingSeconds('autoExpandSeconds', 4.6), 5);
    assert.equal(clampSettingSeconds('autoExpandSeconds', '7'), 7);
    assert.equal(clampSettingSeconds('autoExpandSeconds', 'rusak'), 3);
    assert.equal(clampSettingSeconds('noticeSeconds', null), 4);
    assert.equal(clampSettingSeconds('noticeSeconds', 9.2), 9);
    assert.equal(clampSettingSeconds('tidak-ada', 5), 0);

    assert.deepEqual(normalizePlayerSettings(), { autoExpandSeconds: 3, noticeSeconds: 4 });
    assert.deepEqual(
        normalizePlayerSettings({ autoExpandSeconds: 30, noticeSeconds: 0 }),
        { autoExpandSeconds: 15, noticeSeconds: 1 },
    );
    assert.deepEqual(
        normalizePlayerSettings({ autoExpandSeconds: '2', noticeSeconds: '11' }),
        { autoExpandSeconds: 2, noticeSeconds: 11 },
    );
    assert.deepEqual(normalizePlayerSettings(null), DEFAULT_PLAYER_SETTINGS);
});

test('layout: panel default di atas dock dan ikut menyesuaikan saat resize', () => {
    const dockSize = { width: 280, height: 58 };
    const stackSize = { width: 404, height: 480 };
    const viewport = { width: 1280, height: 800 };

    const initial = computeStackPosition({
        panelPos: null,
        viewport,
        stackSize,
        dockPos: { right: 18, bottom: 18 },
        dockSize,
    });
    assert.deepEqual(initial, { right: 18, bottom: 86 });

    // Resize kecil: posisi tersimpan di kanan bawah ditarik agar tidak keluar layar.
    const resized = computeStackPosition({
        panelPos: { right: 860, bottom: 700 },
        viewport: { width: 1024, height: 600 },
        stackSize,
        dockPos: { right: 18, bottom: 18 },
        dockSize,
    });
    assert.deepEqual(resized, { right: 612, bottom: 112 });

    // Mobile: CSS menempelkan panel, posisi tetap dibatasi margin.
    const mobile = computeStackPosition({
        panelPos: { right: 999, bottom: 999 },
        viewport: { width: 390, height: 844 },
        stackSize: { width: 374, height: 600 },
        dockPos: { right: 12, bottom: 12 },
        dockSize,
        compact: true,
    });
    assert.deepEqual(mobile, { right: 8, bottom: 236 });

    // Posisi negatif (keluar kiri/bawah) ditarik ke margin minimum.
    const pulled = computeStackPosition({
        panelPos: { right: -40, bottom: -80 },
        viewport: { width: 390, height: 844 },
        stackSize: { width: 374, height: 600 },
        dockPos: { right: 12, bottom: 12 },
        dockSize,
        compact: true,
    });
    assert.deepEqual(pulled, { right: 8, bottom: 8 });
});

/* ---------- Presence & Media Session ---------- */

test('presence: snapshot now playing konsisten', () => {
    const snapshot = buildNowPlayingSnapshot({
        currentTrack: {
            id: 7,
            title: 'Lagu',
            artist: 'Artis',
            album: 'Album',
            coverUrl: '/cover.jpg',
        },
        isPlaying: true,
        currentTime: 12.5,
        duration: 180,
    }, 'dashboard');

    assert.deepEqual(snapshot, {
        track: {
            id: '7',
            title: 'Lagu',
            artist: 'Artis',
            album: 'Album',
            coverUrl: '/cover.jpg',
        },
        isPlaying: true,
        currentTime: 12.5,
        duration: 180,
        area: 'dashboard',
    });

    const empty = buildNowPlayingSnapshot({ isPlaying: false, currentTime: -5, duration: 'rusak' }, 'lain');
    assert.equal(empty.track, null);
    assert.equal(empty.currentTime, 0);
    assert.equal(empty.duration, 0);
    assert.equal(empty.area, 'public');
});

test('media session: metadata, posisi, action handler, artwork blob, dan destroy', async () => {
    assert.equal(normalizePositionState({ duration: 0, position: 5 }), null);
    assert.deepEqual(
        normalizePositionState({ duration: 100, position: 150, playbackRate: 2 }),
        { duration: 100, position: 100, playbackRate: 2 },
    );

    const originalMetadata = globalThis.MediaMetadata;
    globalThis.MediaMetadata = class MediaMetadata {
        constructor(init) {
            Object.assign(this, init);
        }
    };

    try {
        const handlers = {};
        const positions = [];
        const session = {
            metadata: null,
            playbackState: 'none',
            setActionHandler(name, handler) {
                handlers[name] = handler;
            },
            setPositionState(state) {
                positions.push(state);
            },
        };
        const calls = [];
        let objectUrlCounter = 0;
        const revoked = [];
        const urlApi = {
            createObjectURL() {
                objectUrlCounter += 1;
                return `blob:test/${objectUrlCounter}`;
            },
            revokeObjectURL(url) {
                revoked.push(url);
            },
        };
        const actions = {
            play: () => calls.push('play'),
            pause: () => calls.push('pause'),
            previous: () => calls.push('previous'),
            next: () => calls.push('next'),
            seek: (time) => calls.push(['seek', time]),
            seekBy: (delta) => calls.push(['seekBy', delta]),
            stop: () => calls.push('stop'),
        };
        const bridge = createMediaSessionBridge({
            area: 'public',
            fallbackArtworkUrl: '/images/logo.png',
            actions,
            navigatorRef: { mediaSession: session },
            documentRef: { baseURI: 'https://example.test/' },
            urlApi,
            fetchImpl: async () => ({ ok: true, blob: async () => ({ type: 'image/jpeg' }) }),
        });

        assert.equal(bridge.supported, true);
        bridge.update({
            track: {
                id: '1',
                title: 'Lagu Publik',
                artist: 'Artis',
                album: 'Album',
                coverUrl: '/musik/cover.jpg',
            },
            isPlaying: true,
            currentTime: 5,
            duration: 100,
        });
        assert.equal(session.metadata.title, 'Lagu Publik');
        assert.equal(session.metadata.artist, 'Artis');
        assert.equal(session.metadata.album, 'Album');
        assert.equal(session.metadata.artwork[0].src, 'https://example.test/musik/cover.jpg');
        assert.equal(session.metadata.artwork[1].src, 'https://example.test/images/logo.png');
        assert.equal(session.playbackState, 'playing');
        assert.deepEqual(positions.at(-1), { duration: 100, position: 5, playbackRate: 1 });

        handlers.play();
        handlers.pause();
        handlers.previoustrack();
        handlers.nexttrack();
        handlers.seekto({ seekTime: 12.5 });
        handlers.seekforward({ seekOffset: 5 });
        handlers.seekbackward({});
        handlers.stop();
        assert.deepEqual(calls, [
            'play',
            'pause',
            'previous',
            'next',
            ['seek', 12.5],
            ['seekBy', 5],
            ['seekBy', -10],
            'stop',
        ]);

        bridge.update({
            track: { id: '2', title: 'Tanpa Cover', artist: 'Artis', album: '', coverUrl: null },
            isPlaying: false,
            currentTime: 0,
            duration: 0,
        });
        assert.equal(session.playbackState, 'paused');
        assert.equal(session.metadata.title, 'Tanpa Cover');
        assert.equal(session.metadata.artwork.length, 1);

        bridge.destroy();
        assert.equal(session.metadata, null);
        assert.equal(session.playbackState, 'none');
        assert.ok(Object.values(handlers).every((handler) => handler === null));
        bridge.update({ track: null, isPlaying: false, currentTime: 0, duration: 0 });
        assert.equal(session.metadata, null);
    } finally {
        globalThis.MediaMetadata = originalMetadata;
    }

    // Area dashboard: cover diambil lewat fetch dan blob URL di-revoke saat ganti lagu/destroy.
    globalThis.MediaMetadata = class MediaMetadata {
        constructor(init) {
            Object.assign(this, init);
        }
    };
    try {
        const handlers = {};
        const session = {
            metadata: null,
            playbackState: 'none',
            setActionHandler(name, handler) { handlers[name] = handler; },
            setPositionState() {},
        };
        const revoked = [];
        let counter = 0;
        const bridge = createMediaSessionBridge({
            area: 'dashboard',
            fallbackArtworkUrl: '/images/logo.png',
            actions: {},
            navigatorRef: { mediaSession: session },
            documentRef: { baseURI: 'https://example.test/' },
            urlApi: {
                createObjectURL() {
                    counter += 1;
                    return `blob:dashboard/${counter}`;
                },
                revokeObjectURL(url) {
                    revoked.push(url);
                },
            },
            fetchImpl: async () => ({ ok: true, blob: async () => ({ type: 'image/png' }) }),
        });

        bridge.update({
            track: { id: '7', title: 'Lagu Dashboard', artist: 'Artis', album: '', coverUrl: '/dashboard/music/7/cover' },
            isPlaying: true,
            currentTime: 0,
            duration: 60,
        });
        await new Promise((resolve) => setTimeout(resolve, 0));
        assert.equal(counter, 1);
        assert.ok(session.metadata.artwork.some((art) => art.src === 'blob:dashboard/1'));

        bridge.update({
            track: { id: '8', title: 'Lagu Lain', artist: 'Artis', album: '', coverUrl: '/dashboard/music/8/cover' },
            isPlaying: true,
            currentTime: 0,
            duration: 60,
        });
        await new Promise((resolve) => setTimeout(resolve, 0));
        assert.ok(revoked.includes('blob:dashboard/1'));
        assert.ok(session.metadata.artwork.some((art) => art.src === 'blob:dashboard/2'));

        bridge.destroy();
        assert.ok(revoked.includes('blob:dashboard/2'));
    } finally {
        globalThis.MediaMetadata = originalMetadata;
    }

    const unsupported = createMediaSessionBridge({
        navigatorRef: {},
        documentRef: { baseURI: 'https://example.test/' },
    });
    assert.equal(unsupported.supported, false);
    assert.doesNotThrow(() => unsupported.update({ track: null }));
    assert.doesNotThrow(() => unsupported.destroy());
});
