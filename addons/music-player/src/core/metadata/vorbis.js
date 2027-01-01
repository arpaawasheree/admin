import {
    cleanText,
    decodeText,
    normalizeCoverMime,
    sniffImageMime,
} from './text.js';

function readU32LE(bytes, offset) {
    return (bytes[offset] | (bytes[offset + 1] << 8) | (bytes[offset + 2] << 16) | (bytes[offset + 3] << 24)) >>> 0;
}

function readU32BE(bytes, offset) {
    return ((bytes[offset] << 24) | (bytes[offset + 1] << 16) | (bytes[offset + 2] << 8) | bytes[offset + 3]) >>> 0;
}

function decodeBase64(value) {
    const input = String(value || '').replace(/\s+/g, '');
    if (!input) return null;
    try {
        if (typeof atob === 'function') {
            const binary = atob(input);
            const output = new Uint8Array(binary.length);
            for (let i = 0; i < binary.length; i += 1) output[i] = binary.charCodeAt(i);
            return output;
        }
    } catch {
        // coba Buffer di lingkungan non-browser
    }
    try {
        if (typeof Buffer !== 'undefined') return new Uint8Array(Buffer.from(input, 'base64'));
    } catch {
        // abaikan
    }
    return null;
}

function collectOggPackets(bytes, limit = 12) {
    const packets = [];
    let offset = 0;
    let current = [];
    while (offset + 27 <= bytes.length && packets.length < limit) {
        if (!(bytes[offset] === 0x4F && bytes[offset + 1] === 0x67 && bytes[offset + 2] === 0x67 && bytes[offset + 3] === 0x53)) {
            break;
        }
        const segmentCount = bytes[offset + 26];
        const tableStart = offset + 27;
        const dataStart = tableStart + segmentCount;
        if (dataStart > bytes.length) break;
        let cursor = dataStart;
        for (let i = 0; i < segmentCount; i += 1) {
            const length = bytes[tableStart + i];
            if (cursor + length > bytes.length) return packets;
            if (length > 0) current.push(bytes.subarray(cursor, cursor + length));
            cursor += length;
            if (length < 255) {
                if (current.length > 0) {
                    let total = 0;
                    for (const part of current) total += part.length;
                    const packet = new Uint8Array(total);
                    let written = 0;
                    for (const part of current) {
                        packet.set(part, written);
                        written += part.length;
                    }
                    packets.push(packet);
                }
                current = [];
                if (packets.length >= limit) return packets;
            }
        }
        offset = cursor;
    }
    return packets;
}

function matchPrefix(bytes, prefix) {
    if (!bytes || bytes.length < prefix.length) return false;
    for (let i = 0; i < prefix.length; i += 1) {
        if (bytes[i] !== prefix[i]) return false;
    }
    return true;
}

function parsePictureBlock(pictureBytes, maxCoverBytes) {
    if (!pictureBytes || pictureBytes.length < 32) return null;
    let offset = 4; // picture type
    const mimeLength = readU32BE(pictureBytes, offset);
    offset += 4;
    if (offset + mimeLength > pictureBytes.length) return null;
    const mime = decodeText(pictureBytes.subarray(offset, offset + mimeLength), 'utf-8').trim();
    offset += mimeLength;

    if (offset + 4 > pictureBytes.length) return null;
    const descriptionLength = readU32BE(pictureBytes, offset);
    offset += 4 + descriptionLength;
    if (offset + 20 > pictureBytes.length) return null;

    offset += 16; // width, height, depth, colors
    const dataLength = readU32BE(pictureBytes, offset);
    offset += 4;
    if (dataLength <= 0 || dataLength > maxCoverBytes || offset + dataLength > pictureBytes.length) return null;

    const data = pictureBytes.subarray(offset, offset + dataLength);
    const sniffed = sniffImageMime(data);
    const normalized = normalizeCoverMime(mime) || sniffed;
    if (!sniffed || !normalized || normalized !== sniffed) return null;
    return { mime: normalized, data: new Uint8Array(data) };
}

function parseCommentPacket(packet, maxCoverBytes) {
    const vorbisPrefix = [0x03, 0x76, 0x6F, 0x72, 0x62, 0x69, 0x73];
    const opusPrefix = [0x4F, 0x70, 0x75, 0x73, 0x54, 0x61, 0x67, 0x73];
    let offset = 0;
    if (matchPrefix(packet, vorbisPrefix)) offset = vorbisPrefix.length;
    else if (matchPrefix(packet, opusPrefix)) offset = opusPrefix.length;
    else return null;

    if (offset + 4 > packet.length) return null;
    const vendorLength = readU32LE(packet, offset);
    offset += 4;
    if (offset + vendorLength > packet.length) return null;
    offset += vendorLength;
    if (offset + 4 > packet.length) return null;
    const count = readU32LE(packet, offset);
    offset += 4;

    const fields = {};
    for (let i = 0; i < count && i < 512; i += 1) {
        if (offset + 4 > packet.length) break;
        const length = readU32LE(packet, offset);
        offset += 4;
        if (offset + length > packet.length) break;
        const text = decodeText(packet.subarray(offset, offset + length), 'utf-8');
        offset += length;
        const separator = text.indexOf('=');
        if (separator <= 0) continue;
        const key = text.slice(0, separator).trim().toUpperCase();
        const value = text.slice(separator + 1);
        if (!fields[key]) fields[key] = value;
    }

    const result = {
        title: cleanText(fields.TITLE || '', { maxLength: 160 }),
        artist: cleanText(fields.ARTIST || '', { maxLength: 160 }),
        album: cleanText(fields.ALBUM || '', { maxLength: 160 }),
        lyrics: cleanText(fields.LYRICS || fields.UNSYNCEDLYRICS || '', { maxLength: 50000, multiline: true }),
        duration: null,
        cover: null,
    };

    const picture = fields.METADATA_BLOCK_PICTURE ? decodeBase64(fields.METADATA_BLOCK_PICTURE) : null;
    if (picture) result.cover = parsePictureBlock(picture, maxCoverBytes);

    if (!result.cover && fields.COVERART) {
        const data = decodeBase64(fields.COVERART);
        if (data && data.length > 0 && data.length <= maxCoverBytes) {
            const sniffed = sniffImageMime(data);
            const normalized = normalizeCoverMime(fields.COVERARTMIME) || sniffed;
            if (sniffed && normalized === sniffed) {
                result.cover = { mime: normalized, data };
            }
        }
    }

    return result;
}

export function parseVorbisTags(bytes, options = {}) {
    const empty = { title: '', artist: '', album: '', lyrics: '', duration: null, cover: null };
    if (!bytes || bytes.length < 32) return empty;
    const maxCoverBytes = Number(options.maxCoverBytes) > 0
        ? Number(options.maxCoverBytes)
        : 2 * 1024 * 1024;

    const packets = collectOggPackets(bytes, 10);
    for (const packet of packets) {
        const parsed = parseCommentPacket(packet, maxCoverBytes);
        if (parsed) return parsed;
    }
    return empty;
}
