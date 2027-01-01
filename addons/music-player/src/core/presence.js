export const MUSIC_PRESENCE_EVENT = 'smaga:music-player-state';

function finiteNumber(value, fallback = 0) {
    const numeric = Number(value);
    return Number.isFinite(numeric) ? numeric : fallback;
}

export function buildNowPlayingSnapshot(state, area = 'public') {
    const track = state?.currentTrack || null;
    return {
        track: track
            ? {
                id: String(track.id ?? ''),
                title: String(track.title ?? ''),
                artist: String(track.artist ?? ''),
                album: track.album ? String(track.album) : null,
                coverUrl: track.coverUrl ? String(track.coverUrl) : null,
            }
            : null,
        isPlaying: Boolean(state?.isPlaying),
        currentTime: Math.max(0, finiteNumber(state?.currentTime, 0)),
        duration: Math.max(0, finiteNumber(state?.duration, 0)),
        area: area === 'dashboard' ? 'dashboard' : 'public',
    };
}
