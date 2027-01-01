export const MEDIA_SESSION_ACTIONS = [
    'play',
    'pause',
    'previoustrack',
    'nexttrack',
    'seekto',
    'seekbackward',
    'seekforward',
    'stop',
];

export function normalizePositionState({ duration, position, playbackRate = 1 } = {}) {
    const total = Number(duration);
    if (!Number.isFinite(total) || total <= 0) return null;
    const rate = Number(playbackRate);
    const current = Number(position);
    return {
        duration: total,
        position: Math.max(0, Math.min(total, Number.isFinite(current) ? current : 0)),
        playbackRate: Number.isFinite(rate) && rate > 0 ? rate : 1,
    };
}

function resolveAbsolute(url, doc) {
    const raw = String(url || '');
    if (!raw) return '';
    try {
        const base = doc?.baseURI || (typeof globalThis !== 'undefined' ? globalThis.location?.href : undefined);
        return base ? new URL(raw, base).href : raw;
    } catch {
        return raw;
    }
}

function isSafeImageType(type) {
    const value = String(type || '').toLowerCase();
    return value.startsWith('image/') && !value.includes('svg');
}

export function createMediaSessionBridge({
    area = 'public',
    fallbackArtworkUrl = '',
    actions = {},
    navigatorRef = null,
    documentRef = null,
    fetchImpl = null,
    urlApi = null,
} = {}) {
    const nav = navigatorRef || (typeof navigator !== 'undefined' ? navigator : null);
    const doc = documentRef || (typeof document !== 'undefined' ? document : null);
    const session = nav && nav.mediaSession ? nav.mediaSession : null;
    const supported = Boolean(session && typeof session.setActionHandler === 'function');
    const MetadataCtor = typeof globalThis !== 'undefined' ? globalThis.MediaMetadata : null;
    const metadataSupported = supported && typeof MetadataCtor === 'function';
    const urls = urlApi || (typeof URL !== 'undefined' ? URL : null);
    const fetcher = fetchImpl || (typeof fetch === 'function' ? fetch.bind(globalThis) : null);

    let artworkObjectUrl = '';
    let artworkToken = 0;
    let metadataKey = '';
    let destroyed = false;

    const handlers = {
        play: () => actions.play?.(),
        pause: () => actions.pause?.(),
        previoustrack: () => actions.previous?.(),
        nexttrack: () => actions.next?.(),
        seekto: (details) => {
            const time = Number(details?.seekTime);
            if (Number.isFinite(time)) actions.seek?.(time);
        },
        seekbackward: (details) => {
            const offset = Math.abs(Number(details?.seekOffset)) || 10;
            actions.seekBy?.(-offset);
        },
        seekforward: (details) => {
            const offset = Math.abs(Number(details?.seekOffset)) || 10;
            actions.seekBy?.(offset);
        },
        stop: () => actions.stop?.(),
    };

    if (supported) {
        for (const [name, handler] of Object.entries(handlers)) {
            try {
                session.setActionHandler(name, handler);
            } catch {
                // Sebagian browser tidak mendukung semua action.
            }
        }
    }

    function revokeObjectUrl() {
        if (!artworkObjectUrl) return;
        try {
            urls?.revokeObjectURL?.(artworkObjectUrl);
        } catch {
            // abaikan
        }
        artworkObjectUrl = '';
    }

    function fallbackArtwork() {
        if (!fallbackArtworkUrl) return [];
        return [{ src: resolveAbsolute(fallbackArtworkUrl, doc), sizes: '512x512', type: 'image/png' }];
    }

    function publicArtwork(track) {
        const artwork = [];
        if (track.coverUrl) {
            artwork.push({
                src: resolveAbsolute(track.coverUrl, doc),
                sizes: '512x512',
            });
        }
        artwork.push(...fallbackArtwork());
        return artwork;
    }

    function setMetadata(track, artwork) {
        if (!metadataSupported || destroyed) return;
        try {
            session.metadata = new MetadataCtor({
                title: track?.title || 'Tanpa judul',
                artist: track?.artist || 'Tanpa artis',
                album: track?.album || '',
                artwork: Array.isArray(artwork) ? artwork : [],
            });
        } catch {
            // Metadata yang tidak valid tidak boleh menghentikan pemutaran.
        }
    }

    function clearMetadata() {
        artworkToken += 1;
        metadataKey = '';
        revokeObjectUrl();
        if (!metadataSupported) return;
        try {
            session.metadata = null;
        } catch {
            // abaikan
        }
    }

    async function loadDashboardArtwork(track, token, key) {
        let artwork = [];
        if (track.coverUrl && fetcher) {
            try {
                const response = await fetcher(track.coverUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                });
                if (response?.ok) {
                    const blob = await response.blob();
                    const type = String(blob?.type || '').toLowerCase();
                    if (isSafeImageType(type) && typeof urls?.createObjectURL === 'function') {
                        const objectUrl = urls.createObjectURL(blob);
                        if (destroyed || token !== artworkToken) {
                            try {
                                urls.revokeObjectURL?.(objectUrl);
                            } catch {
                                // abaikan
                            }
                            return;
                        }
                        revokeObjectUrl();
                        artworkObjectUrl = objectUrl;
                        artwork = [{ src: objectUrl, sizes: '512x512', type }];
                    }
                }
            } catch {
                // Jatuh ke artwork fallback di bawah.
            }
        }
        artwork.push(...fallbackArtwork());
        if (!destroyed && token === artworkToken && metadataKey === key) {
            setMetadata(track, artwork);
        }
    }

    function applyMetadata(track) {
        if (!metadataSupported) return;
        if (!track) {
            clearMetadata();
            return;
        }
        const key = `${track.id}|${track.title}|${track.artist}|${track.album || ''}|${track.coverUrl || ''}`;
        if (key === metadataKey) return;
        metadataKey = key;
        const token = ++artworkToken;
        revokeObjectUrl();

        if (area === 'dashboard') {
            setMetadata(track, fallbackArtwork());
            loadDashboardArtwork(track, token, key);
            return;
        }

        setMetadata(track, publicArtwork(track));
    }

    function setPlaybackState(state) {
        if (!supported) return;
        try {
            session.playbackState = state;
        } catch {
            // abaikan
        }
    }

    function setPositionState(snapshot) {
        if (!supported || typeof session.setPositionState !== 'function') return;
        const position = normalizePositionState({
            duration: snapshot?.duration,
            position: snapshot?.currentTime,
            playbackRate: 1,
        });
        if (!position) return;
        try {
            session.setPositionState(position);
        } catch {
            // Browser menolak posisi yang belum valid (mis. metadata belum siap).
        }
    }

    function update(snapshot) {
        if (!supported || destroyed) return;
        if (!snapshot || !snapshot.track) {
            clearMetadata();
            setPlaybackState('none');
            return;
        }
        applyMetadata(snapshot.track);
        setPlaybackState(snapshot.isPlaying ? 'playing' : 'paused');
        setPositionState(snapshot);
    }

    function destroy() {
        if (destroyed) return;
        destroyed = true;
        artworkToken += 1;
        revokeObjectUrl();
        if (!supported) return;
        for (const name of MEDIA_SESSION_ACTIONS) {
            try {
                session.setActionHandler(name, null);
            } catch {
                // abaikan
            }
        }
        try {
            session.metadata = null;
        } catch {
            // abaikan
        }
        setPlaybackState('none');
        try {
            session.setPositionState?.();
        } catch {
            // abaikan
        }
    }

    return {
        supported,
        update,
        destroy,
    };
}
