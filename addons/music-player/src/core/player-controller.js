import { createAudioEngine } from './audio-engine.js';

export const DEFAULT_CONFIG = {
    appearance: { theme: 'liquid-glass', tone: 'light' },
    features: { playlist: true, lyrics: true, progress: true, notifications: true, shuffle: true },
    behavior: {
        storageKey: 'smaga.music.player.v1',
        rememberVolume: true,
        rememberPosition: true,
        restorePaused: true,
    },
};

export function normalizeTrack(raw) {
    if (!raw || typeof raw !== 'object') return null;
    const id = raw.id != null ? String(raw.id) : '';
    const audioUrl = String(raw.audio_url ?? raw.audioUrl ?? '');
    if (!id || !audioUrl) return null;
    const title = String(raw.title ?? '').trim() || 'Tanpa judul';
    const artist = String(raw.artist ?? '').trim() || 'Tanpa artis';
    const album = raw.album ? String(raw.album).trim() : '';
    const lyrics = typeof raw.lyrics === 'string' ? raw.lyrics : '';
    const durationValue = Number(raw.duration);
    const duration = Number.isFinite(durationValue) && durationValue > 0 ? durationValue : 0;
    const coverUrl = raw.cover_url ?? raw.coverUrl ?? null;

    return {
        id,
        title,
        artist,
        album: album || null,
        lyrics: lyrics || '',
        duration,
        audioUrl,
        coverUrl: coverUrl ? String(coverUrl) : null,
    };
}

function mergeConfig(config = {}) {
    return {
        ...config,
        // Pastikan objek bertingkat tidak tertimpa mentah oleh spread di atas.
        appearance: { ...DEFAULT_CONFIG.appearance, ...(config.appearance || {}) },
        features: { ...DEFAULT_CONFIG.features, ...(config.features || {}) },
        behavior: { ...DEFAULT_CONFIG.behavior, ...(config.behavior || {}) },
    };
}

const clamp = (value, min, max) => Math.max(min, Math.min(max, value));

export class PlayerController {
    constructor({ source, storage, config = {} }) {
        this.source = source;
        this.storage = storage;
        this.config = mergeConfig(config);
        this.engine = null;
        this.listeners = new Set();
        this.noticeTimer = null;
        this.destroyed = false;
        this.history = [];
        this.state = {
            ready: false,
            loading: true,
            sourceError: '',
            tracks: [],
            currentIndex: -1,
            currentTrack: null,
            isPlaying: false,
            buffering: false,
            duration: 0,
            currentTime: 0,
            volume: 0.8,
            muted: false,
            shuffle: false,
            panelOpen: false,
            panelView: 'queue',
            error: '',
            notice: null,
            favorites: [],
            dockPos: null,
            panelPos: null,
            appearance: this.config.appearance,
        };
    }

    getState = () => this.state;

    subscribe = (listener) => {
        this.listeners.add(listener);
        return () => this.listeners.delete(listener);
    };

    setState = (patch) => {
        if (this.destroyed) return;
        this.state = { ...this.state, ...patch };
        for (const listener of this.listeners) listener();
    };

    init = async () => {
        const saved = this.storage?.read?.() || {};
        this.engine = createAudioEngine();
        this.bindEngine();

        const volume = this.config.behavior.rememberVolume && Number.isFinite(Number(saved.volume))
            ? clamp(Number(saved.volume), 0, 1)
            : this.state.volume;
        const muted = this.config.behavior.rememberVolume ? Boolean(saved.muted) : false;
        const shuffle = Boolean(saved.shuffle) && Boolean(this.config.features.shuffle);
        const favorites = Array.isArray(saved.favorites) ? saved.favorites.map(String).slice(0, 500) : [];

        this.engine.setVolume(volume);
        this.engine.setMuted(muted);
        this.setState({
            volume,
            muted,
            shuffle,
            favorites,
            dockPos: this.sanitizePos(saved.dockPos),
            panelPos: this.sanitizePos(saved.panelPos),
        });

        if (typeof window !== 'undefined') {
            this.onPageHide = () => this.persist();
            this.onVisibility = () => {
                if (document.visibilityState === 'hidden') this.persist();
            };
            window.addEventListener('pagehide', this.onPageHide);
            document.addEventListener('visibilitychange', this.onVisibility);
        }

        try {
            if (!this.source || typeof this.source.listTracks !== 'function') {
                throw new Error('Adapter sumber musik tidak tersedia.');
            }
            const rows = await this.source.listTracks();
            if (this.destroyed) return;
            const tracks = (Array.isArray(rows) ? rows : []).map(normalizeTrack).filter(Boolean);
            let currentIndex = -1;
            let startAt = 0;

            if (this.config.behavior.restorePaused && saved.lastTrackId) {
                const found = tracks.findIndex((track) => track.id === String(saved.lastTrackId));
                if (found >= 0) {
                    currentIndex = found;
                    startAt = this.config.behavior.rememberPosition && Number.isFinite(Number(saved.lastPosition))
                        ? Math.max(0, Number(saved.lastPosition))
                        : 0;
                }
            }

            const currentTrack = currentIndex >= 0 ? tracks[currentIndex] : null;
            this.setState({
                ready: true,
                loading: false,
                tracks,
                currentIndex,
                currentTrack,
                currentTime: startAt,
                duration: currentTrack?.duration || 0,
                sourceError: '',
            });

            if (currentTrack) {
                this.engine.load({ url: currentTrack.audioUrl, autoplay: false, startAt });
            }
        } catch (error) {
            if (this.destroyed) return;
            const message = error?.message || 'Daftar lagu gagal dimuat.';
            console.warn('[music-player]', message);
            this.setState({ ready: true, loading: false, sourceError: message });
        }
    };

    /**
     * Muat ulang daftar lagu dari adapter tanpa memutus lagu yang sedang berjalan.
     * `removedId` dipakai setelah admin menghapus lagu agar lagu aktif ikut dilepas.
     */
    reloadTracks = async ({ removedId = null } = {}) => {
        if (this.destroyed || !this.source || typeof this.source.listTracks !== 'function') return false;
        try {
            const rows = await this.source.listTracks();
            if (this.destroyed) return false;
            const fetched = (Array.isArray(rows) ? rows : []).map(normalizeTrack).filter(Boolean);
            const removed = removedId != null ? String(removedId) : null;
            const current = this.state.currentTrack;

            if (current && removed && current.id === removed) {
                this.engine?.stop?.();
                this.history = [];
                this.setState({
                    tracks: fetched.filter((track) => track.id !== removed),
                    currentIndex: -1,
                    currentTrack: null,
                    currentTime: 0,
                    duration: 0,
                    isPlaying: false,
                    buffering: false,
                    error: '',
                    sourceError: '',
                });
                this.persist();
                return true;
            }

            if (current) {
                const found = fetched.findIndex((track) => track.id === current.id);
                if (found >= 0) {
                    this.setState({
                        tracks: fetched,
                        currentIndex: found,
                        currentTrack: fetched[found],
                        sourceError: '',
                    });
                    return true;
                }
                // Lagu pratinjau dari admin yang tidak masuk katalog dashboard tetap dipertahankan.
                const merged = [...fetched, current];
                this.setState({
                    tracks: merged,
                    currentIndex: merged.length - 1,
                    sourceError: '',
                });
                return true;
            }

            this.setState({ tracks: fetched, sourceError: '' });
            return true;
        } catch (error) {
            if (!this.destroyed) console.warn('[music-player]', error?.message || 'Daftar lagu gagal dimuat ulang.');
            return false;
        }
    };

    bindEngine = () => {
        this.engine.on('timeupdate', ({ currentTime }) => {
            this.setState({ currentTime });
        });
        this.engine.on('durationchange', ({ duration }) => {
            if (duration > 0) this.setState({ duration });
        });
        this.engine.on('play', () => this.setState({ isPlaying: true, error: '' }));
        this.engine.on('playing', () => this.setState({ isPlaying: true, buffering: false, error: '' }));
        this.engine.on('waiting', () => this.setState({ buffering: true }));
        this.engine.on('canplay', () => this.setState({ buffering: false }));
        this.engine.on('pause', () => {
            this.setState({ isPlaying: false, buffering: false });
            this.persist();
        });
        this.engine.on('ended', () => this.handleEnded());
        this.engine.on('error', ({ message }) => this.setState({
            error: message,
            isPlaying: false,
            buffering: false,
        }));
        this.engine.on('playerror', ({ message }) => this.setState({
            error: message,
            isPlaying: false,
            buffering: false,
        }));
    };

    sanitizePos(pos) {
        if (!pos || typeof pos !== 'object') return null;
        const right = Number(pos.right);
        const bottom = Number(pos.bottom);
        if (!Number.isFinite(right) || !Number.isFinite(bottom)) return null;
        return { right: Math.max(0, Math.round(right)), bottom: Math.max(0, Math.round(bottom)) };
    }

    persist = () => {
        if (!this.storage || this.destroyed) return;
        const state = this.state;
        const payload = {
            shuffle: state.shuffle,
            favorites: state.favorites,
            dockPos: state.dockPos,
            panelPos: state.panelPos,
            lastTrackId: state.currentTrack?.id || null,
        };
        if (this.config.behavior.rememberVolume) {
            payload.volume = state.volume;
            payload.muted = state.muted;
        }
        if (this.config.behavior.rememberPosition) {
            const position = this.engine?.getCurrentTime?.() || state.currentTime || 0;
            payload.lastPosition = Number.isFinite(position) ? Math.max(0, position) : 0;
        }
        this.storage.write?.(payload);
    };

    toggle = () => {
        if (!this.state.currentTrack) {
            if (this.state.tracks.length > 0) this.playIndex(0, { reason: 'user' });
            return;
        }
        if (this.state.isPlaying) {
            this.engine.pause();
        } else {
            if (this.state.duration > 0 && this.state.currentTime >= this.state.duration - 0.05) {
                this.engine.seek(0);
                this.setState({ currentTime: 0 });
            }
            this.engine.play();
        }
    };

    playIndex = (index, { reason = 'user', startAt = 0 } = {}) => {
        const track = this.state.tracks[index];
        if (!track) return;

        const previous = this.state.currentTrack;
        if (previous && previous.id === track.id && startAt === 0) {
            if (reason === 'user' && this.state.panelView === 'queue' && this.state.currentIndex === index) {
                // Klik lagu yang sama saat sedang diputar tidak me-restart audio.
            }
            if (!this.state.isPlaying) this.engine.play();
            return;
        }

        if (this.state.shuffle && previous && reason === 'shuffle-next') {
            this.history.push(this.state.currentIndex);
            if (this.history.length > 50) this.history.shift();
        }

        this.setState({
            currentIndex: index,
            currentTrack: track,
            currentTime: startAt,
            duration: track.duration || 0,
            error: '',
            buffering: true,
        });
        this.engine.load({ url: track.audioUrl, autoplay: true, startAt });

        if (previous && previous.id !== track.id && ['user', 'auto', 'shuffle-next'].includes(reason)) {
            this.notifyTrackChange(track);
        }
    };

    notifyTrackChange = (track) => {
        if (!this.config.features.notifications || this.state.panelOpen) return;
        if (this.noticeTimer) clearTimeout(this.noticeTimer);
        this.setState({
            notice: {
                id: track.id,
                title: track.title,
                artist: track.artist,
                coverUrl: track.coverUrl,
            },
        });
        this.noticeTimer = setTimeout(() => {
            if (!this.destroyed) this.setState({ notice: null });
        }, 4200);
    };

    peekNextIndex = (auto = false) => {
        const { tracks, currentIndex, shuffle } = this.state;
        if (tracks.length === 0) return -1;
        if (shuffle && tracks.length > 1) {
            let candidate = currentIndex;
            for (let attempt = 0; attempt < 8 && candidate === currentIndex; attempt += 1) {
                candidate = Math.floor(Math.random() * tracks.length);
            }
            if (candidate === currentIndex) candidate = (currentIndex + 1) % tracks.length;
            return candidate;
        }
        const next = currentIndex + 1;
        if (next >= tracks.length) return auto ? -1 : 0;
        return next;
    };

    next = (auto = false) => {
        if (this.state.tracks.length === 0) return false;
        const index = this.peekNextIndex(auto);
        if (index < 0) return false;
        this.playIndex(index, { reason: auto ? 'auto' : (this.state.shuffle ? 'shuffle-next' : 'user') });
        return true;
    };

    previous = () => {
        const { tracks, currentIndex, shuffle, currentTime } = this.state;
        if (tracks.length === 0) return;
        if (currentTime > 3) {
            this.seek(0);
            return;
        }
        if (shuffle) {
            const last = this.history.pop();
            if (Number.isInteger(last) && tracks[last]) {
                this.playIndex(last, { reason: 'shuffle-back' });
                return;
            }
            if (tracks.length > 1) {
                let candidate = currentIndex;
                while (candidate === currentIndex) candidate = Math.floor(Math.random() * tracks.length);
                this.playIndex(candidate, { reason: 'shuffle-back' });
                return;
            }
        }
        this.playIndex((currentIndex - 1 + tracks.length) % tracks.length, { reason: 'shuffle-back' });
    };

    handleEnded = () => {
        const started = this.next(true);
        if (!started) {
            this.setState({ isPlaying: false, buffering: false, currentTime: this.state.duration });
            this.persist();
        }
    };

    seek = (seconds) => {
        const duration = this.state.duration;
        const target = duration > 0 ? clamp(Number(seconds) || 0, 0, duration) : 0;
        this.engine.seek(target);
        this.setState({ currentTime: target });
    };

    seekBy = (delta) => {
        this.seek((this.state.currentTime || 0) + delta);
    };

    setVolume = (value) => {
        const volume = clamp(Number(value) || 0, 0, 1);
        this.engine?.setVolume(volume);
        const muted = volume > 0 ? false : this.state.muted;
        if (muted !== this.state.muted) this.engine?.setMuted(muted);
        this.setState({ volume, muted });
        this.persist();
    };

    toggleMute = () => {
        const muted = !this.state.muted;
        this.engine?.setMuted(muted);
        this.setState({ muted });
        this.persist();
    };

    toggleShuffle = () => {
        if (!this.config.features.shuffle) return;
        const shuffle = !this.state.shuffle;
        this.history = [];
        this.setState({ shuffle });
        this.persist();
    };

    toggleFavorite = (trackId) => {
        const id = String(trackId || this.state.currentTrack?.id || '');
        if (!id) return;
        const favorites = this.state.favorites.includes(id)
            ? this.state.favorites.filter((item) => item !== id)
            : [...this.state.favorites, id];
        this.setState({ favorites });
        this.persist();
    };

    openPanel = () => {
        this.setState({ panelOpen: true, notice: null });
    };

    closePanel = () => {
        this.setState({ panelOpen: false });
    };

    togglePanel = () => {
        if (this.state.panelOpen) this.closePanel();
        else this.openPanel();
    };

    setPanelView = (view) => {
        if (view === 'lyrics' && !this.config.features.lyrics) return;
        if (view === 'queue' && !this.config.features.playlist) return;
        this.setState({ panelView: view });
    };

    setDockPosition = (pos) => {
        const next = this.sanitizePos(pos);
        if (!next) return;
        this.setState({ dockPos: next });
        this.persist();
    };

    setPanelPosition = (pos) => {
        const next = this.sanitizePos(pos);
        if (!next) return;
        this.setState({ panelPos: next });
        this.persist();
    };

    setAppearance = (patch = {}) => {
        const appearance = { ...this.state.appearance, ...patch };
        this.config.appearance = appearance;
        this.setState({ appearance });
    };

    previewTrack = (raw) => {
        const track = normalizeTrack(raw);
        if (!track) return false;
        const existing = this.state.tracks.findIndex((item) => item.id === track.id);
        if (existing >= 0) {
            this.playIndex(existing, { reason: 'preview' });
            return true;
        }
        const tracks = [...this.state.tracks, track];
        this.setState({ tracks });
        this.playIndex(tracks.length - 1, { reason: 'preview' });
        return true;
    };

    destroy = () => {
        if (this.destroyed) return;
        this.persist();
        this.destroyed = true;
        if (this.noticeTimer) clearTimeout(this.noticeTimer);
        if (this.onPageHide) window.removeEventListener('pagehide', this.onPageHide);
        if (this.onVisibility) document.removeEventListener('visibilitychange', this.onVisibility);
        this.engine?.destroy();
        this.listeners.clear();
    };
}
