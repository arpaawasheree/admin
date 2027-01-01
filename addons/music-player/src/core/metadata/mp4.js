import {
    cleanText,
    decodeLoose,
    normalizeCoverMime,
    sniffImageMime,
} from './text.js';

const CONTAINER_ATOMS = new Set(['moov', 'udta', 'meta', 'ilst', 'trak', 'mdia', 'minf', 'stbl']);

function readU32(bytes, offset) {
    return ((bytes[offset] << 24) | (bytes[offset + 1] << 16) | (bytes[offset + 2] << 8) | bytes[offset + 3]) >>> 0;
}

function readU64(bytes, offset) {
    const high = readU32(bytes, offset);
    const low = readU32(bytes, offset + 4);
    const value = high * 4294967296 + low;
    return Number.isSafeInteger(value) ? value : 0;
}

function readType(bytes, offset) {
    let type = '';
    for (let i = 0; i < 4; i += 1) type += String.fromCharCode(bytes[offset + i]);
    return type;
}

function* iterateAtoms(bytes, start, end) {
    let offset = start;
    while (offset + 8 <= end) {
        let size = readU32(bytes, offset);
        const type = readType(bytes, offset + 4);
        let header = 8;
        if (size === 1) {
            if (offset + 16 > end) return;
            size = readU64(bytes, offset + 8);
            header = 16;
        } else if (size === 0) {
            size = end - offset;
        }
        if (!Number.isFinite(size) || size < header || offset + size > end) return;
        yield { type, start: offset + header, end: offset + size, size, offset };
        offset += size;
    }
}

function findAtom(bytes, start, end, wanted, depth = 0) {
    if (depth > 8) return null;
    for (const atom of iterateAtoms(bytes, start, end)) {
        if (atom.type === wanted) return atom;
        if (CONTAINER_ATOMS.has(atom.type)) {
            let childStart = atom.start;
            let childEnd = atom.end;
            if (atom.type === 'meta') {
                if (atom.start + 4 > atom.end) continue;
                childStart += 4;
            }
            const found = findAtom(bytes, childStart, childEnd, wanted, depth + 1);
            if (found) return found;
        }
    }
    return null;
}

function parseMvhdDuration(bytes, moov) {
    if (!moov) return null;
    for (const atom of iterateAtoms(bytes, moov.start, moov.end)) {
        if (atom.type !== 'mvhd') continue;
        if (atom.end - atom.start < 20) return null;
        const version = bytes[atom.start];
        let timescale = 0;
        let duration = 0;
        if (version === 1) {
            if (atom.end - atom.start < 32) return null;
            timescale = readU32(bytes, atom.start + 20);
            duration = readU64(bytes, atom.start + 24);
        } else {
            timescale = readU32(bytes, atom.start + 12);
            duration = readU32(bytes, atom.start + 16);
        }
        if (!timescale || !duration) return null;
        const seconds = duration / timescale;
        if (!Number.isFinite(seconds) || seconds <= 0 || seconds > 86400) return null;
        return Math.round(seconds * 100) / 100;
    }
    return null;
}

function parseDataAtom(bytes, atom) {
    if (atom.end - atom.start < 8) return null;
    const typeCode = readU32(bytes, atom.start) & 0xFFFFFF;
    return {
        typeCode,
        data: bytes.subarray(atom.start + 8, atom.end),
    };
}

function readIlstValue(bytes, item) {
    for (const child of iterateAtoms(bytes, item.start, item.end)) {
        if (child.type === 'data') {
            const parsed = parseDataAtom(bytes, child);
            if (parsed && parsed.data.length > 0) return parsed;
        }
    }
    return null;
}

function validateCover(data, typeCode, maxCoverBytes) {
    if (!data || data.length === 0 || data.length > maxCoverBytes) return null;
    const sniffed = sniffImageMime(data);
    if (!sniffed) return null;
    let mime = '';
    if (typeCode === 13) mime = 'image/jpeg';
    else if (typeCode === 14) mime = 'image/png';
    else mime = sniffed;
    mime = normalizeCoverMime(mime) || sniffed;
    if (mime !== sniffed) return null;
    return { mime, data: new Uint8Array(data) };
}

export function parseMp4Tags(bytes, options = {}) {
    const result = { title: '', artist: '', album: '', lyrics: '', duration: null, cover: null };
    if (!bytes || bytes.length < 16) return result;
    const maxCoverBytes = Number(options.maxCoverBytes) > 0
        ? Number(options.maxCoverBytes)
        : 2 * 1024 * 1024;

    const moov = findAtom(bytes, 0, bytes.length, 'moov');
    if (!moov) return result;

    result.duration = parseMvhdDuration(bytes, moov);
    const ilst = findAtom(bytes, moov.start, moov.end, 'ilst');
    if (!ilst) return result;

    for (const item of iterateAtoms(bytes, ilst.start, ilst.end)) {
        const value = readIlstValue(bytes, item);
        if (!value) continue;
        const type = item.type;

        if (type === '\u00A9nam' && !result.title) {
            result.title = cleanText(decodeLoose(value.data), { maxLength: 160 });
        } else if ((type === '\u00A9ART' || type === 'aART') && !result.artist) {
            result.artist = cleanText(decodeLoose(value.data), { maxLength: 160 });
        } else if (type === '\u00A9alb' && !result.album) {
            result.album = cleanText(decodeLoose(value.data), { maxLength: 160 });
        } else if (type === '\u00A9lyr' && !result.lyrics) {
            result.lyrics = cleanText(decodeLoose(value.data), { maxLength: 50000, multiline: true });
        } else if (type === 'covr' && !result.cover) {
            const cover = validateCover(value.data, value.typeCode, maxCoverBytes);
            if (cover) result.cover = cover;
        }
    }

    return result;
}
