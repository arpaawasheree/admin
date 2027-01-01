import { detectAudioFormat } from './detectFormat.js';
import { parseId3Tags } from './id3.js';
import { parseMp4Tags } from './mp4.js';
import { parseRiffTags } from './riff.js';
import { parseVorbisTags } from './vorbis.js';
import { cleanText } from './text.js';

export const METADATA_MAX_BYTES_DEFAULT = 25 * 1024 * 1024;
export const METADATA_MAX_COVER_BYTES_DEFAULT = 2 * 1024 * 1024;
export const METADATA_MAX_LYRICS_CHARS_DEFAULT = 100000;

function emptyResult(reason = '') {
    return {
        ok: false,
        reason,
        format: null,
        title: '',
        artist: '',
        album: '',
        lyrics: '',
        duration: null,
        cover: null,
    };
}

function normalizeCover(cover) {
    if (!cover || !cover.data || !cover.mime) return null;
    try {
        const blob = new Blob([cover.data], { type: cover.mime });
        const extension = cover.mime === 'image/png' ? 'png' : cover.mime === 'image/webp' ? 'webp' : 'jpg';
        return {
            blob,
            mime: cover.mime,
            name: `metadata-cover.${extension}`,
            size: blob.size,
        };
    } catch {
        return null;
    }
}

export function hasMetadata(result) {
    if (!result) return false;
    return Boolean(
        result.title
        || result.artist
        || result.album
        || result.lyrics
        || result.cover
        || (Number.isFinite(result.duration) && result.duration > 0),
    );
}

export async function parseAudioMetadata(file, options = {}) {
    if (!file || typeof file.arrayBuffer !== 'function') return emptyResult('invalid');

    const maxBytes = Number(options.maxBytes) > 0 ? Number(options.maxBytes) : METADATA_MAX_BYTES_DEFAULT;
    if (Number(file.size) > maxBytes) return emptyResult('too-large');

    const maxCoverBytes = Number(options.maxCoverBytes) > 0
        ? Number(options.maxCoverBytes)
        : METADATA_MAX_COVER_BYTES_DEFAULT;
    const maxLyricsChars = Number(options.maxLyricsChars) > 0
        ? Number(options.maxLyricsChars)
        : METADATA_MAX_LYRICS_CHARS_DEFAULT;

    let buffer;
    try {
        buffer = new Uint8Array(await file.arrayBuffer());
    } catch {
        return emptyResult('unreadable');
    }

    const format = detectAudioFormat(buffer, file.name || '');
    if (!format) return emptyResult('unsupported');

    let tags;
    try {
        const parseOptions = { maxCoverBytes };
        if (format === 'mp3') tags = parseId3Tags(buffer, parseOptions);
        else if (format === 'm4a') tags = parseMp4Tags(buffer, parseOptions);
        else if (format === 'ogg') tags = parseVorbisTags(buffer, parseOptions);
        else if (format === 'wav') tags = parseRiffTags(buffer, parseOptions);
        else tags = null;
    } catch {
        return { ...emptyResult('parse-error'), format };
    }

    if (!tags) return { ...emptyResult('unsupported'), format };

    const duration = Number.isFinite(tags.duration) && tags.duration > 0
        ? Math.round(tags.duration * 100) / 100
        : null;

    return {
        ok: true,
        reason: '',
        format,
        title: cleanText(tags.title, { maxLength: 160 }),
        artist: cleanText(tags.artist, { maxLength: 160 }),
        album: cleanText(tags.album, { maxLength: 160 }),
        lyrics: cleanText(tags.lyrics, { maxLength: maxLyricsChars, multiline: true }),
        duration,
        cover: normalizeCover(tags.cover),
    };
}
