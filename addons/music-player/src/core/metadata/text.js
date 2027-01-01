const CONTROL_CHARS = /[\u0000-\u0008\u000B\u000C\u000E-\u001F\u007F]/g;
const LINE_SPLIT = /\r\n?/g;

export function decodeText(bytes, encoding = 'utf-8') {
    if (!bytes || bytes.length === 0) return '';
    try {
        return new TextDecoder(encoding, { fatal: false }).decode(bytes);
    } catch {
        try {
            return new TextDecoder('utf-8', { fatal: false }).decode(bytes);
        } catch {
            return '';
        }
    }
}

export function decodeLoose(bytes) {
    if (!bytes || bytes.length === 0) return '';
    const utf8 = decodeText(bytes, 'utf-8');
    if (!utf8.includes('\uFFFD')) return utf8;
    return decodeText(bytes, 'windows-1252');
}

export function cleanText(value, { maxLength = 160, multiline = false } = {}) {
    if (value == null) return '';
    let text = String(value).replace(/\u0000/g, '');
    if (multiline) {
        text = text.replace(LINE_SPLIT, '\n').replace(CONTROL_CHARS, '');
        text = text.replace(/\n{3,}/g, '\n\n').trim();
    } else {
        text = text.replace(/\s+/g, ' ').trim();
    }
    if (maxLength > 0 && text.length > maxLength) {
        text = text.slice(0, maxLength).trim();
    }
    return text;
}

export function decodeId3Text(bytes, encodingByte) {
    if (!bytes || bytes.length === 0) return '';
    const encoding = Number(encodingByte) || 0;

    if (encoding === 0) {
        return decodeText(bytes, 'windows-1252');
    }
    if (encoding === 3) {
        return decodeText(bytes, 'utf-8');
    }
    if (encoding === 1) {
        if (bytes.length >= 2 && bytes[0] === 0xFE && bytes[1] === 0xFF) {
            return decodeText(bytes.subarray(2), 'utf-16be');
        }
        if (bytes.length >= 2 && bytes[0] === 0xFF && bytes[1] === 0xFE) {
            return decodeText(bytes.subarray(2), 'utf-16le');
        }
        return decodeText(bytes, 'utf-16le');
    }
    if (encoding === 2) {
        return decodeText(bytes, 'utf-16be');
    }
    return decodeText(bytes, 'utf-8');
}

export function readEncodedTerminated(bytes, start, encodingByte) {
    const encoding = Number(encodingByte) || 0;
    const twoByte = encoding === 1 || encoding === 2;
    let index = start;

    if (twoByte) {
        if (index % 2 !== 0) index += 1;
        while (index + 1 < bytes.length) {
            if (bytes[index] === 0 && bytes[index + 1] === 0) {
                return {
                    bytes: bytes.subarray(start, index),
                    next: index + 2,
                };
            }
            index += 2;
        }
        return { bytes: bytes.subarray(start), next: bytes.length };
    }

    while (index < bytes.length) {
        if (bytes[index] === 0) {
            return {
                bytes: bytes.subarray(start, index),
                next: index + 1,
            };
        }
        index += 1;
    }
    return { bytes: bytes.subarray(start), next: bytes.length };
}

export function sniffImageMime(bytes) {
    if (!bytes || bytes.length < 4) return '';
    if (bytes[0] === 0xFF && bytes[1] === 0xD8 && bytes[2] === 0xFF) return 'image/jpeg';
    if (bytes[0] === 0x89 && bytes[1] === 0x50 && bytes[2] === 0x4E && bytes[3] === 0x47) return 'image/png';
    if (bytes.length >= 12
        && bytes[0] === 0x52 && bytes[1] === 0x49 && bytes[2] === 0x46 && bytes[3] === 0x46
        && bytes[8] === 0x57 && bytes[9] === 0x45 && bytes[10] === 0x42 && bytes[11] === 0x50) {
        return 'image/webp';
    }
    return '';
}

export function normalizeCoverMime(mime) {
    const value = String(mime || '').trim().toLowerCase();
    if (value === 'image/jpg' || value === 'image/pjpeg') return 'image/jpeg';
    if (value === 'image/jpeg' || value === 'image/png' || value === 'image/webp') return value;
    return '';
}

export function makeValidationError(code, message) {
    const error = new Error(message);
    error.code = code;
    return error;
}
