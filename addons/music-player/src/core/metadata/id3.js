import {
    cleanText,
    decodeId3Text,
    decodeText,
    normalizeCoverMime,
    readEncodedTerminated,
    sniffImageMime,
} from './text.js';

const MAX_COVER_BYTES_DEFAULT = 2 * 1024 * 1024;

function ascii(bytes, start = 0, length = bytes.length) {
    let out = '';
    const end = Math.min(bytes.length, start + length);
    for (let i = start; i < end; i += 1) out += String.fromCharCode(bytes[i]);
    return out;
}

function readU32BE(bytes, offset) {
    return ((bytes[offset] << 24) | (bytes[offset + 1] << 16) | (bytes[offset + 2] << 8) | bytes[offset + 3]) >>> 0;
}

function readSyncSafe(bytes, offset) {
    return ((bytes[offset] & 0x7F) << 21)
        | ((bytes[offset + 1] & 0x7F) << 14)
        | ((bytes[offset + 2] & 0x7F) << 7)
        | (bytes[offset + 3] & 0x7F);
}

function deUnsync(bytes) {
    const output = new Uint8Array(bytes.length);
    let written = 0;
    for (let i = 0; i < bytes.length; i += 1) {
        output[written++] = bytes[i];
        if (bytes[i] === 0xFF && bytes[i + 1] === 0x00) i += 1;
    }
    return output.subarray(0, written);
}

function parseTextFrame(payload) {
    if (!payload || payload.length < 1) return '';
    const encoding = payload[0];
    const raw = decodeId3Text(payload.subarray(1), encoding);
    const first = raw.split('\u0000').map((part) => part.trim()).find(Boolean) || '';
    return first;
}

function parseLyricsFrame(payload) {
    if (!payload || payload.length < 5) return '';
    const encoding = payload[0];
    const descriptor = readEncodedTerminated(payload, 4, encoding);
    const raw = decodeId3Text(payload.subarray(descriptor.next), encoding);
    return cleanText(raw, { maxLength: 50000, multiline: true });
}

function parsePictureFrame(payload, version, maxCoverBytes) {
    if (!payload || payload.length < 6) return null;
    const encoding = payload[0];
    let pos = 1;
    let mime = '';

    if (version === 2) {
        const format = ascii(payload, pos, 3).toUpperCase();
        pos += 3;
        if (format === 'JPG') mime = 'image/jpeg';
        else if (format === 'PNG') mime = 'image/png';
        else if (format === 'WEBP') mime = 'image/webp';
        else return null;
    } else {
        let end = pos;
        while (end < payload.length && payload[end] !== 0) end += 1;
        if (end >= payload.length) return null;
        mime = ascii(payload, pos, end - pos);
        pos = end + 1;
    }

    if (pos >= payload.length) return null;
    pos += 1; // picture type

    const description = readEncodedTerminated(payload, pos, encoding);
    pos = description.next;
    if (pos >= payload.length) return null;

    const data = payload.subarray(pos);
    if (data.length === 0 || data.length > maxCoverBytes) return null;

    const sniffed = sniffImageMime(data);
    const normalized = normalizeCoverMime(mime) || sniffed;
    if (!normalized || !sniffed) return null;
    if (normalized === 'image/webp' && sniffed !== 'image/webp') return null;
    if (normalized === 'image/jpeg' && sniffed !== 'image/jpeg') return null;
    if (normalized === 'image/png' && sniffed !== 'image/png') return null;

    return {
        mime: normalized,
        data: new Uint8Array(data),
    };
}

function parseId3v2(bytes, maxCoverBytes) {
    const result = { title: '', artist: '', album: '', lyrics: '', duration: null, cover: null };
    if (!bytes || bytes.length < 10) return result;
    if (bytes[0] !== 0x49 || bytes[1] !== 0x44 || bytes[2] !== 0x33) return result;

    const version = bytes[3];
    const flags = bytes[5];
    if (version < 2 || version > 4) return result;

    const declaredSize = readSyncSafe(bytes, 6);
    const tagEnd = Math.min(bytes.length, 10 + declaredSize);
    let body = bytes.subarray(10, tagEnd);
    if (flags & 0x80) body = deUnsync(body);

    let offset = 0;
    if (flags & 0x40) {
        if (body.length < 4) return result;
        offset = version === 4 ? readSyncSafe(body, 0) : 4 + readU32BE(body, 0);
        if (!Number.isFinite(offset) || offset < 0 || offset > body.length) offset = 0;
    }

    const headerSize = version === 2 ? 6 : 10;
    while (offset + headerSize <= body.length) {
        const idLength = version === 2 ? 3 : 4;
        const id = ascii(body, offset, idLength);
        if (!/^[A-Z0-9]{3,4}$/.test(id)) break;

        let size;
        if (version === 2) {
            size = (body[offset + 3] << 16) | (body[offset + 4] << 8) | body[offset + 5];
        } else if (version === 4) {
            size = readSyncSafe(body, offset + 4);
        } else {
            size = readU32BE(body, offset + 4);
        }
        offset += headerSize;
        if (size <= 0 || offset + size > body.length) break;

        let payload = body.subarray(offset, offset + size);
        offset += size;

        if (version >= 3) {
            const formatFlags = body[offset - size - 1];
            if (version === 3) {
                if (formatFlags & 0xC0) continue; // compressed / encrypted
                if (formatFlags & 0x20) payload = payload.subarray(1); // grouping
            } else {
                if (formatFlags & 0x0C) continue; // compressed / encrypted
                if (formatFlags & 0x40) payload = payload.subarray(1); // grouping
                if (formatFlags & 0x01) payload = payload.subarray(4); // data length indicator
                if (formatFlags & 0x02) payload = deUnsync(payload);
            }
        }

        switch (id) {
            case 'TIT2':
            case 'TT2':
                if (!result.title) result.title = cleanText(parseTextFrame(payload), { maxLength: 160 });
                break;
            case 'TPE1':
            case 'TP1':
                if (!result.artist) result.artist = cleanText(parseTextFrame(payload), { maxLength: 160 });
                break;
            case 'TALB':
            case 'TAL':
                if (!result.album) result.album = cleanText(parseTextFrame(payload), { maxLength: 160 });
                break;
            case 'USLT':
            case 'ULT':
                if (!result.lyrics) result.lyrics = parseLyricsFrame(payload);
                break;
            case 'TLEN':
            case 'TLE': {
                const raw = parseTextFrame(payload).replace(/[^\d]/g, '');
                const ms = Number(raw);
                if (Number.isFinite(ms) && ms > 0 && result.duration == null) {
                    const seconds = ms / 1000;
                    if (seconds > 0 && seconds <= 86400) result.duration = Math.round(seconds * 100) / 100;
                }
                break;
            }
            case 'APIC':
            case 'PIC':
                if (!result.cover) {
                    const cover = parsePictureFrame(payload, version === 2 ? 2 : 3, maxCoverBytes);
                    if (cover) result.cover = cover;
                }
                break;
            default:
                break;
        }
    }

    return result;
}

function parseId3v1(bytes) {
    const result = { title: '', artist: '', album: '' };
    if (!bytes || bytes.length < 128) return result;
    const start = bytes.length - 128;
    if (bytes[start] !== 0x54 || bytes[start + 1] !== 0x41 || bytes[start + 2] !== 0x47) return result;

    const readField = (from, length) => {
        const slice = bytes.subarray(start + from, start + from + length);
        let end = slice.length;
        while (end > 0 && (slice[end - 1] === 0 || slice[end - 1] === 0x20)) end -= 1;
        return cleanText(decodeText(slice.subarray(0, end), 'windows-1252'), { maxLength: 160 });
    };

    result.title = readField(3, 30);
    result.artist = readField(33, 30);
    result.album = readField(63, 30);
    return result;
}

export function parseId3Tags(bytes, options = {}) {
    const maxCoverBytes = Number(options.maxCoverBytes) > 0
        ? Number(options.maxCoverBytes)
        : MAX_COVER_BYTES_DEFAULT;
    const result = parseId3v2(bytes, maxCoverBytes);
    const fallback = parseId3v1(bytes);

    if (!result.title) result.title = fallback.title;
    if (!result.artist) result.artist = fallback.artist;
    if (!result.album) result.album = fallback.album;

    return result;
}

export { parseId3v2, parseId3v1 };
