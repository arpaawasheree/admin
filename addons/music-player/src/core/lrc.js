/**
 * Parser LRC mandiri untuk Music Player.
 * Menangani timestamp standar, beberapa timestamp dalam satu baris,
 * metadata [ti:], [ar:], [offset:], baris tanpa timestamp, dan input rusak.
 */

const META_RE = /^\[(ti|ar|al|by|offset|length|re|ve|au|la):([^\]]*)\]$/i;
const TIME_TAG_RE = /\[(\d{1,3}):(\d{1,2})(?:[.:](\d{1,3}))?\]/g;

function fractionToSeconds(fraction) {
    if (!fraction) return 0;
    if (fraction.length === 1) return Number(fraction) / 10;
    if (fraction.length === 2) return Number(fraction) / 100;
    return Number(fraction) / 1000;
}

export function parseLrc(input) {
    const result = { lines: [], meta: {}, offset: 0 };
    if (typeof input !== 'string' || input.trim() === '') {
        return result;
    }

    const rawLines = input.replace(/\r\n?/g, '\n').split('\n');
    let offset = 0;
    const timed = [];
    const untimed = [];

    for (const rawLine of rawLines) {
        const trimmed = rawLine.trim();
        if (!trimmed) continue;

        const metaMatch = trimmed.match(META_RE);
        if (metaMatch) {
            const key = metaMatch[1].toLowerCase();
            const value = metaMatch[2].trim();
            if (key === 'offset') {
                const parsed = Number(value);
                if (Number.isFinite(parsed)) offset = parsed;
            } else {
                result.meta[key] = value;
            }
            continue;
        }

        const stamps = [];
        TIME_TAG_RE.lastIndex = 0;
        let match;
        while ((match = TIME_TAG_RE.exec(trimmed)) !== null) {
            const minutes = Number(match[1]);
            const seconds = Number(match[2]);
            if (!Number.isFinite(minutes) || !Number.isFinite(seconds) || seconds >= 60) continue;
            stamps.push(minutes * 60 + seconds + fractionToSeconds(match[3] || ''));
        }

        TIME_TAG_RE.lastIndex = 0;
        const text = trimmed.replace(TIME_TAG_RE, '').replace(/\[[a-z]+:[^\]]*\]/gi, '').trim();

        if (stamps.length === 0) {
            if (text !== '') untimed.push({ time: null, text });
            continue;
        }

        for (const stamp of stamps) {
            timed.push({ time: Math.max(0, stamp - offset / 1000), text });
        }
    }

    timed.sort((a, b) => a.time - b.time);
    result.offset = offset;
    result.lines = timed.concat(untimed);
    return result;
}

export function findActiveLyricIndex(lines, currentTime) {
    if (!Array.isArray(lines) || lines.length === 0 || !Number.isFinite(currentTime)) {
        return -1;
    }

    let activeIndex = -1;
    for (let i = 0; i < lines.length; i += 1) {
        const line = lines[i];
        if (line.time === null || line.time === undefined) continue;
        if (line.time <= currentTime + 0.05) {
            activeIndex = i;
        } else {
            break;
        }
    }
    return activeIndex;
}

export function formatTime(seconds) {
    if (!Number.isFinite(seconds) || seconds < 0) return '0:00';
    const total = Math.floor(seconds);
    const minutes = Math.floor(total / 60);
    const secs = total % 60;
    return `${minutes}:${String(secs).padStart(2, '0')}`;
}
