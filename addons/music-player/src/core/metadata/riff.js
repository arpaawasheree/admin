import { parseId3Tags } from './id3.js';
import { cleanText, decodeLoose } from './text.js';

function readU32LE(bytes, offset) {
    return (bytes[offset] | (bytes[offset + 1] << 8) | (bytes[offset + 2] << 16) | (bytes[offset + 3] << 24)) >>> 0;
}

function ascii(bytes, offset, length = 4) {
    let out = '';
    for (let i = 0; i < length; i += 1) out += String.fromCharCode(bytes[offset + i] || 0);
    return out;
}

function cleanRiffText(bytes) {
    let end = bytes.length;
    while (end > 0 && bytes[end - 1] === 0) end -= 1;
    return cleanText(decodeLoose(bytes.subarray(0, end)), { maxLength: 160 });
}

function parseInfoList(bytes, start, end) {
    const result = { title: '', artist: '', album: '' };
    let offset = start + 4; // skip 'INFO'
    while (offset + 8 <= end) {
        const id = ascii(bytes, offset, 4);
        const size = readU32LE(bytes, offset + 4);
        const dataStart = offset + 8;
        if (!Number.isFinite(size) || dataStart + size > end) break;
        const data = bytes.subarray(dataStart, dataStart + size);
        if (id === 'INAM' && !result.title) result.title = cleanRiffText(data);
        else if (id === 'IART' && !result.artist) result.artist = cleanRiffText(data);
        else if (id === 'IPRD' && !result.album) result.album = cleanRiffText(data);
        offset = dataStart + size + (size % 2);
    }
    return result;
}

export function parseRiffTags(bytes, options = {}) {
    const result = { title: '', artist: '', album: '', lyrics: '', duration: null, cover: null };
    if (!bytes || bytes.length < 12) return result;
    if (ascii(bytes, 0, 4) !== 'RIFF' || ascii(bytes, 8, 4) !== 'WAVE') return result;

    let byteRate = 0;
    let dataSize = 0;
    let offset = 12;

    while (offset + 8 <= bytes.length) {
        const id = ascii(bytes, offset, 4);
        const size = readU32LE(bytes, offset + 4);
        const dataStart = offset + 8;
        if (dataStart + size > bytes.length) break;
        const data = bytes.subarray(dataStart, dataStart + size);

        if (id === 'LIST' && size >= 4 && ascii(bytes, dataStart, 4) === 'INFO') {
            const info = parseInfoList(bytes, dataStart, dataStart + size);
            if (!result.title) result.title = info.title;
            if (!result.artist) result.artist = info.artist;
            if (!result.album) result.album = info.album;
        } else if (id === 'id3 ' || id === 'ID3 ') {
            const tags = parseId3Tags(data, options);
            if (!result.title) result.title = tags.title;
            if (!result.artist) result.artist = tags.artist;
            if (!result.album) result.album = tags.album;
            if (!result.lyrics) result.lyrics = tags.lyrics;
            if (!result.cover && tags.cover) result.cover = tags.cover;
            if (result.duration == null && tags.duration != null) result.duration = tags.duration;
        } else if (id === 'fmt ' && size >= 16) {
            byteRate = readU32LE(data, 8);
        } else if (id === 'data') {
            dataSize = size;
        }

        offset = dataStart + size + (size % 2);
    }

    if (byteRate > 0 && dataSize > 0) {
        const seconds = dataSize / byteRate;
        if (Number.isFinite(seconds) && seconds > 0 && seconds <= 86400) {
            result.duration = Math.round(seconds * 100) / 100;
        }
    }

    return result;
}
