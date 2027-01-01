import { createAudioGraph } from './audio-graph.js';
import { normalizeEqState } from './equalizer.js';

/**
 * Audio Engine: satu HTMLAudioElement per instance player.
 * Tidak bergantung pada React, Blade, atau struktur halaman host.
 */
export function createAudioEngine() {
    let audio = null;
    let graph = null;
    let currentEqualizer = normalizeEqState({});
    const handlers = new Map();

    const emit = (type, detail = {}) => {
        const set = handlers.get(type);
        if (!set) return;
        for (const fn of set) {
            try {
                fn(detail);
            } catch (error) {
                console.error('[music-player] handler error', error);
            }
        }
    };

    function ensureAudio() {
        if (audio) return audio;

        audio = new Audio();
        audio.preload = 'metadata';

        const bind = (event) => {
            audio.addEventListener(event, () => {
                switch (event) {
                    case 'timeupdate':
                        emit('timeupdate', { currentTime: audio.currentTime || 0 });
                        break;
                    case 'loadedmetadata':
                    case 'durationchange':
                        emit('durationchange', { duration: Number.isFinite(audio.duration) ? audio.duration : 0 });
                        break;
                    case 'play':
                        emit('play');
                        break;
                    case 'playing':
                        emit('playing');
                        break;
                    case 'pause':
                        emit('pause');
                        break;
                    case 'waiting':
                        emit('waiting');
                        break;
                    case 'canplay':
                        emit('canplay');
                        break;
                    case 'ended':
                        emit('ended');
                        break;
                    case 'error':
                        emit('error', { message: describeMediaError(audio.error) });
                        break;
                    default:
                        break;
                }
            });
        };

        ['timeupdate', 'loadedmetadata', 'durationchange', 'play', 'playing', 'pause', 'waiting', 'canplay', 'ended', 'error'].forEach(bind);
        return audio;
    }

    function describeMediaError(error) {
        if (!error) return 'Audio gagal dimuat.';
        switch (error.code) {
            case 1:
                return 'Pemuatan audio dibatalkan.';
            case 2:
                return 'Jaringan bermasalah saat memuat audio.';
            case 3:
                return 'Audio tidak dapat didekode oleh browser ini.';
            case 4:
                return 'Sumber audio tidak ditemukan atau formatnya tidak didukung.';
            default:
                return 'Audio gagal dimuat.';
        }
    }

    function load({ url, autoplay = false, startAt = 0 }) {
        if (!url) {
            emit('error', { message: 'Lagu tidak memiliki URL audio.' });
            return;
        }
        const el = ensureAudio();
        el.pause();
        el.src = url;
        el.load();
        emit('loadstart');

        const applyStart = () => {
            if (startAt > 0 && Number.isFinite(el.duration) && startAt < el.duration) {
                try {
                    el.currentTime = startAt;
                } catch {
                    // Metadata belum siap; browser akan mulai dari 0.
                }
            }
            if (autoplay) {
                play();
            }
        };
        el.addEventListener('loadedmetadata', applyStart, { once: true });
    }

    async function play() {
        const el = ensureAudio();
        if (!el.src) {
            emit('playerror', { code: 'no-source', message: 'Belum ada lagu yang dimuat.' });
            return false;
        }
        try {
            await el.play();
            return true;
        } catch (error) {
            const blocked = error && (error.name === 'NotAllowedError' || error.name === 'AbortError');
            emit('playerror', {
                code: blocked ? 'blocked' : 'failed',
                message: blocked
                    ? 'Browser menahan pemutaran. Tekan tombol putar sekali lagi.'
                    : 'Audio tidak dapat diputar.',
            });
            return false;
        }
    }

    function pause() {
        if (audio) audio.pause();
    }

    function stop() {
        if (!audio) return;
        audio.pause();
        audio.removeAttribute('src');
        try {
            audio.load();
        } catch {
            // abaikan
        }
    }

    function seek(seconds) {
        if (!audio) return;
        const duration = Number.isFinite(audio.duration) ? audio.duration : 0;
        const target = Math.max(0, Math.min(duration || 0, Number(seconds) || 0));
        try {
            audio.currentTime = target;
        } catch {
            // Abaikan seek sebelum metadata tersedia.
        }
    }

    function setVolume(value) {
        const el = ensureAudio();
        const volume = Math.max(0, Math.min(1, Number(value) || 0));
        el.volume = volume;
        return volume;
    }

    function setMuted(muted) {
        const el = ensureAudio();
        el.muted = Boolean(muted);
    }

    function getCurrentTime() {
        return audio ? audio.currentTime || 0 : 0;
    }

    function getDuration() {
        return audio && Number.isFinite(audio.duration) ? audio.duration : 0;
    }

    function ensureGraph() {
        const el = ensureAudio();
        if (!graph) {
            graph = createAudioGraph(el, {
                onError: (stage, error) => {
                    console.warn(`[music-player] Web Audio (${stage}) gagal:`, error?.message || error);
                },
            });
        }
        return graph;
    }

    async function prepareGraph() {
        const instance = ensureGraph();
        if (!instance) return false;
        if (!instance.ensure()) return false;
        instance.setEqualizer(currentEqualizer);
        await instance.resume();
        return instance.isReady();
    }

    function setEqualizer(state) {
        currentEqualizer = normalizeEqState(state);
        if (graph?.isReady()) graph.setEqualizer(currentEqualizer);
    }

    function getAnalyser() {
        return graph?.getAnalyser?.() || null;
    }

    function on(type, handler) {
        if (!handlers.has(type)) handlers.set(type, new Set());
        handlers.get(type).add(handler);
        return () => handlers.get(type)?.delete(handler);
    }

    function destroy() {
        if (audio) {
            audio.pause();
            audio.removeAttribute('src');
            try {
                audio.load();
            } catch {
                // abaikan
            }
            audio = null;
        }
        graph?.destroy?.();
        graph = null;
        handlers.clear();
    }

    return {
        load,
        play,
        pause,
        stop,
        seek,
        setVolume,
        setMuted,
        getCurrentTime,
        getDuration,
        prepareGraph,
        setEqualizer,
        getAnalyser,
        on,
        destroy,
    };
}
