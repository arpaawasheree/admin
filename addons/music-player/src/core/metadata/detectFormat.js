const EXTENSION_FORMATS = {
    mp3: 'mp3',
    m4a: 'm4a',
    mp4: 'm4a',
    ogg: 'ogg',
    oga: 'ogg',
    opus: 'ogg',
    wav: 'wav',
    wave: 'wav',
};

export function detectAudioFormat(bytes, name = '') {
    if (bytes && bytes.length >= 12) {
        if (bytes[0] === 0x49 && bytes[1] === 0x44 && bytes[2] === 0x33) return 'mp3';
        if (bytes[0] === 0xFF && (bytes[1] & 0xE0) === 0xE0) return 'mp3';
        if (bytes[4] === 0x66 && bytes[5] === 0x74 && bytes[6] === 0x79 && bytes[7] === 0x70) return 'm4a';
        if (bytes[0] === 0x4F && bytes[1] === 0x67 && bytes[2] === 0x67 && bytes[3] === 0x53) return 'ogg';
        if (bytes[0] === 0x52 && bytes[1] === 0x49 && bytes[2] === 0x46 && bytes[3] === 0x46
            && bytes[8] === 0x57 && bytes[9] === 0x41 && bytes[10] === 0x56 && bytes[11] === 0x45) {
            return 'wav';
        }
    }

    const extension = String(name || '').toLowerCase().split('.').pop();
    return EXTENSION_FORMATS[extension] || null;
}
