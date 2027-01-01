import React, { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState, useSyncExternalStore } from 'react';
import { findActiveLyricIndex, formatTime, parseLrc } from '../core/lrc.js';
import { EQ_BANDS, EQ_PRESETS } from '../core/equalizer.js';
import { WAVEFORM_BARS, makeSyntheticBars, sampleAnalyserBars } from '../core/waveform.js';
import {
    clampFloatingPos,
    computeDockPosition,
    computeStackPosition,
    isCompactViewport,
    resolvePanelLayout,
} from '../core/layout.js';
import {
    animateAuxContent,
    animateDockContent,
    animateDockEnter,
    animateNoticeIn,
    animateNoticeOut,
    animatePanelClose,
    animatePanelContent,
    animatePanelOpen,
    revertAnimation,
} from './motion.js';
import {
    ChevronDownIcon, ChevronUpIcon, EqualizerIcon, GripIcon, HeartIcon, LyricsIcon, MinimizeIcon, MusicIcon, NextIcon,
    PauseIcon, PlayIcon, PrevIcon, QueueIcon, ShuffleIcon, WaveformIcon,
} from './icons.jsx';

const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
const DOCK_COLLAPSED_WIDTH = 108;
const DOCK_EXPANDED_MAX_WIDTH = 316;
const DOCK_HEIGHT = 64;
const DOCK_DRAG_THRESHOLD = 6;

function usePrefersReducedMotion() {
    const [reduced, setReduced] = useState(() => (
        typeof window !== 'undefined'
        && Boolean(window.matchMedia?.('(prefers-reduced-motion: reduce)').matches)
    ));

    useEffect(() => {
        if (typeof window === 'undefined' || !window.matchMedia) return undefined;
        const media = window.matchMedia('(prefers-reduced-motion: reduce)');
        const onChange = () => setReduced(Boolean(media.matches));
        onChange();
        media.addEventListener?.('change', onChange);
        return () => media.removeEventListener?.('change', onChange);
    }, []);

    return reduced;
}

// Posisi fixed mengikuti initial containing block. Di halaman dengan
// `scrollbar-gutter: stable` (beranda), clientWidth/innerWidth lebih lebar
// daripada area fixed; visualViewport.width/height yang akurat. Ambil nilai
// terkecil agar elemen tidak pernah keluar layar.
function readViewport() {
    const doc = typeof document !== 'undefined' ? document.documentElement : null;
    const vv = typeof window !== 'undefined' ? window.visualViewport : null;
    let width = doc?.clientWidth || (typeof window !== 'undefined' ? window.innerWidth : 1280);
    let height = doc?.clientHeight || (typeof window !== 'undefined' ? window.innerHeight : 800);
    if (vv) {
        if (Number.isFinite(vv.width) && vv.width > 0) width = Math.min(width, vv.width);
        if (Number.isFinite(vv.height) && vv.height > 0) height = Math.min(height, vv.height);
    }
    if (!(width > 0)) width = 1280;
    if (!(height > 0)) height = 800;
    return { width: Math.floor(width), height: Math.floor(height) };
}

function useViewport() {
    const [viewport, setViewport] = useState(readViewport);

    useEffect(() => {
        if (typeof window === 'undefined') return undefined;
        let frame = 0;
        const update = () => {
            frame = 0;
            setViewport((previous) => {
                const next = readViewport();
                if (previous.width === next.width && previous.height === next.height) return previous;
                return next;
            });
        };
        const schedule = () => {
            if (frame) return;
            frame = window.requestAnimationFrame(update);
        };
        update();
        window.addEventListener('resize', schedule, { passive: true });
        window.addEventListener('orientationchange', schedule);
        window.visualViewport?.addEventListener('resize', schedule, { passive: true });
        // Scrollbar yang muncul/hilang mengubah layout viewport tanpa event resize.
        let observer = null;
        if (typeof ResizeObserver !== 'undefined' && document.documentElement) {
            observer = new ResizeObserver(schedule);
            observer.observe(document.documentElement);
        }
        return () => {
            if (frame) window.cancelAnimationFrame(frame);
            window.removeEventListener('resize', schedule);
            window.removeEventListener('orientationchange', schedule);
            window.visualViewport?.removeEventListener('resize', schedule);
            observer?.disconnect();
        };
    }, []);

    return viewport;
}

function useElementSize(ref, deps) {
    const [size, setSize] = useState({ width: 0, height: 0 });

    useLayoutEffect(() => {
        const element = ref.current;
        if (!element) {
            setSize((previous) => (
                previous.width === 0 && previous.height === 0 ? previous : { width: 0, height: 0 }
            ));
            return undefined;
        }
        const measure = () => {
            // Elemen yang sudah dilepas dari DOM (mis. dock disembunyikan saat panel compact terbuka)
            // jangan sampai menimpa ukuran terakhir dengan 0.
            if (!element.isConnected) return;
            const width = Math.round(element.offsetWidth);
            const height = Math.round(element.offsetHeight);
            setSize((previous) => (
                previous.width === width && previous.height === height ? previous : { width, height }
            ));
        };
        measure();
        let observer = null;
        if (typeof ResizeObserver === 'function') {
            observer = new ResizeObserver(measure);
            observer.observe(element);
        } else {
            window.addEventListener('resize', measure);
        }
        return () => {
            observer?.disconnect?.();
            window.removeEventListener('resize', measure);
        };
        // deps sengaja diteruskan agar pengukuran ulang terjadi saat elemen baru dipasang.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, deps);

    return size;
}

function EqBars({ playing }) {
    return (
        <span className={`smp-eq-bars${playing ? ' is-playing' : ''}`} aria-hidden="true">
            <i /><i /><i /><i />
        </span>
    );
}

function Cover({ track, className = '', fallbackUrl = '' }) {
    const primary = track?.coverUrl || '';
    const [primaryFailed, setPrimaryFailed] = useState(false);
    const [fallbackFailed, setFallbackFailed] = useState(false);
    const resetKey = `${track?.id || track?.title || ''}|${primary}|${fallbackUrl}`;

    useEffect(() => {
        setPrimaryFailed(false);
        setFallbackFailed(false);
    }, [resetKey]);

    const useFallback = !primary || primaryFailed;
    const source = useFallback ? (fallbackFailed ? '' : fallbackUrl) : primary;

    if (!source) {
        return (
            <span className={`smp-cover ${className} smp-cover-fallback`} aria-hidden="true">
                <MusicIcon size={22} />
            </span>
        );
    }

    return (
        <img
            className={`smp-cover ${className}${useFallback ? ' smp-cover-artwork' : ''}`}
            src={source}
            alt=""
            loading="eager"
            decoding="async"
            draggable="false"
            onError={() => {
                if (useFallback) setFallbackFailed(true);
                else setPrimaryFailed(true);
            }}
        />
    );
}

function WaveformProgress({
    currentTime,
    duration,
    onSeek,
    seed,
    bars = null,
    mode = 'static',
    analyser = null,
    playing = false,
    reduceMotion = false,
    barCount = WAVEFORM_BARS,
}) {
    const staticBars = useMemo(() => (
        Array.isArray(bars) && bars.length === barCount ? bars : makeSyntheticBars(seed, barCount)
    ), [bars, seed, barCount]);
    const [dynamicBars, setDynamicBars] = useState(null);
    const [visible, setVisible] = useState(() => (typeof document === 'undefined' ? true : !document.hidden));
    const [dragRatio, setDragRatio] = useState(null);
    const draggingRef = useRef(false);
    const disabled = !Number.isFinite(duration) || duration <= 0;
    const rawRatio = disabled ? 0 : clamp(currentTime / duration, 0, 1);
    const ratio = dragRatio ?? rawRatio;

    useEffect(() => {
        setDynamicBars(null);
    }, [seed, mode, barCount]);

    useEffect(() => {
        const onVisibility = () => setVisible(!document.hidden);
        document.addEventListener('visibilitychange', onVisibility);
        return () => document.removeEventListener('visibilitychange', onVisibility);
    }, []);

    useEffect(() => {
        if (mode !== 'dynamic' || !analyser || !playing || !visible) return undefined;
        let frame = 0;
        let last = 0;
        let stopped = false;
        const interval = reduceMotion ? 120 : 32;
        const buffer = new Uint8Array(analyser.frequencyBinCount || 256);

        const tick = (timestamp) => {
            if (stopped) return;
            frame = window.requestAnimationFrame(tick);
            if (timestamp - last < interval) return;
            last = timestamp;
            const sampled = sampleAnalyserBars(analyser, barCount, buffer);
            if (!sampled) return;
            setDynamicBars((previous) => sampled.map((value, index) => {
                const target = reduceMotion ? value * 0.65 : value;
                const smoothed = previous && previous[index] != null
                    ? Math.max(target, previous[index] * 0.72)
                    : target;
                return Math.round(clamp(smoothed, 0, 1) * 1000) / 1000;
            }));
        };

        frame = window.requestAnimationFrame(tick);
        return () => {
            stopped = true;
            window.cancelAnimationFrame(frame);
        };
    }, [mode, analyser, playing, visible, reduceMotion, seed, barCount]);

    const barsToShow = mode === 'dynamic' && analyser && dynamicBars ? dynamicBars : staticBars;

    const ratioAt = (event) => {
        const rect = event.currentTarget.getBoundingClientRect();
        return rect.width > 0 ? clamp((event.clientX - rect.left) / rect.width, 0, 1) : 0;
    };
    const finish = (event, commit) => {
        if (!draggingRef.current) return;
        draggingRef.current = false;
        try {
            event.currentTarget.releasePointerCapture?.(event.pointerId);
        } catch {
            // pointer capture mungkin sudah dilepas browser
        }
        if (commit && !disabled) onSeek(ratioAt(event) * duration);
        setDragRatio(null);
    };
    const handleKey = (event) => {
        if (disabled) return;
        const step = event.shiftKey ? 15 : 5;
        let target = null;
        if (event.key === 'ArrowRight' || event.key === 'ArrowUp') target = currentTime + step;
        else if (event.key === 'ArrowLeft' || event.key === 'ArrowDown') target = currentTime - step;
        else if (event.key === 'Home') target = 0;
        else if (event.key === 'End') target = duration;
        if (target !== null) {
            event.preventDefault();
            onSeek(clamp(target, 0, duration));
        }
    };

    return (
        <div
            className={`smp-waveform${disabled ? ' is-disabled' : ''}`}
            role="slider"
            tabIndex={disabled ? -1 : 0}
            aria-label="Posisi pemutaran"
            aria-valuemin={0}
            aria-valuemax={Math.round(duration || 0)}
            aria-valuenow={Math.round(currentTime || 0)}
            aria-valuetext={`${formatTime(currentTime)} dari ${formatTime(duration)}`}
            aria-disabled={disabled}
            onKeyDown={handleKey}
            onPointerDown={(event) => {
                if (disabled || event.button !== 0) return;
                event.currentTarget.setPointerCapture?.(event.pointerId);
                draggingRef.current = true;
                setDragRatio(ratioAt(event));
            }}
            onPointerMove={(event) => {
                if (draggingRef.current) setDragRatio(ratioAt(event));
            }}
            onPointerUp={(event) => finish(event, true)}
            onPointerCancel={(event) => finish(event, false)}
        >
            <span className="smp-wave-bars" aria-hidden="true">
                {barsToShow.map((height, index) => (
                    <i
                        key={index}
                        className={(index + 0.5) / barsToShow.length <= ratio ? 'is-active' : ''}
                        style={{ height: `${Math.round(clamp(height, 0.08, 1) * 100)}%` }}
                    />
                ))}
            </span>
            <span className="smp-wave-thumb" style={{ left: `${ratio * 100}%` }} aria-hidden="true" />
        </div>
    );
}

function Playlist({ controller, state, fallbackArtworkUrl }) {
    return (
        <div className="smp-playlist" role="list">
            {state.tracks.map((track, index) => {
                const active = state.currentTrack?.id === track.id;
                const playing = active && state.isPlaying;
                return (
                    <button
                        key={track.id}
                        type="button"
                        role="listitem"
                        className={`smp-track${active ? ' is-active' : ''}`}
                        aria-current={active ? 'true' : undefined}
                        onClick={() => controller.playIndex(index, { reason: 'user' })}
                    >
                        <span className="smp-track-num">
                            {playing ? <EqBars playing /> : String(index + 1).padStart(2, '0')}
                        </span>
                        <Cover track={track} className="smp-cover-sm" fallbackUrl={fallbackArtworkUrl} />
                        <span className="smp-track-meta">
                            <strong>{track.title}</strong>
                            <small>{track.artist}</small>
                        </span>
                        <span className="smp-track-time">{track.duration > 0 ? formatTime(track.duration) : '--:--'}</span>
                    </button>
                );
            })}
        </div>
    );
}

function Lyrics({ track, currentTime }) {
    const parsed = useMemo(() => parseLrc(track?.lyrics || ''), [track?.lyrics]);
    const activeIndex = findActiveLyricIndex(parsed.lines, currentTime);
    const listRef = useRef(null);

    useEffect(() => {
        const container = listRef.current;
        if (!container) return;
        const active = container.querySelector('.smp-lyric.is-active');
        if (!active) return;
        const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
        container.scrollTo({
            top: Math.max(0, active.offsetTop - container.clientHeight / 2 + active.clientHeight / 2),
            behavior: reduce ? 'auto' : 'smooth',
        });
    }, [activeIndex, track?.id]);

    if (parsed.lines.length === 0) {
        return <p className="smp-empty">Lirik belum tersedia untuk lagu ini.</p>;
    }

    return (
        <div className="smp-lyrics" ref={listRef} aria-label="Lirik lagu">
            {parsed.lines.map((line, index) => (
                <p
                    key={`${line.time ?? 'plain'}-${index}`}
                    className={`smp-lyric${index === activeIndex ? ' is-active' : ''}${line.time === null ? ' is-plain' : ''}`}
                >
                    {line.text || '♪'}
                </p>
            ))}
        </div>
    );
}

function formatDb(value) {
    const numeric = Number(value) || 0;
    const rounded = Math.round(numeric * 2) / 2;
    if (rounded === 0) return '0 dB';
    const text = Number.isInteger(rounded) ? String(rounded) : rounded.toFixed(1);
    return `${rounded > 0 ? '+' : ''}${text} dB`;
}

function EqualizerPanel({ controller, state }) {
    const bands = Array.isArray(state.eqBands) ? state.eqBands : [0, 0, 0, 0, 0];
    return (
        <div className="smp-eq-panel">
            <div className="smp-eq-head">
                <div>
                    <strong>Equalizer</strong>
                    <small>Mengubah warna suara di browser, file asli tidak berubah.</small>
                </div>
                <button
                    type="button"
                    role="switch"
                    aria-checked={state.eqEnabled}
                    aria-label="Aktifkan equalizer"
                    className={`smp-switch${state.eqEnabled ? ' is-on' : ''}`}
                    onClick={() => controller.setEqualizerEnabled(!state.eqEnabled)}
                >
                    <span className="smp-switch-dot" aria-hidden="true" />
                    <span>{state.eqEnabled ? 'Aktif' : 'Nonaktif'}</span>
                </button>
            </div>

            <div className="smp-eq-presets" role="group" aria-label="Preset equalizer">
                {EQ_PRESETS.map((preset) => (
                    <button
                        key={preset.id}
                        type="button"
                        className={state.eqPreset === preset.id ? 'is-active' : ''}
                        aria-pressed={state.eqPreset === preset.id}
                        onClick={() => controller.setEqualizerPreset(preset.id)}
                    >
                        {preset.label}
                    </button>
                ))}
            </div>

            <div className="smp-eq-bands">
                {EQ_BANDS.map((band, index) => (
                    <label key={band.id} className="smp-eq-row">
                        <span className="smp-eq-band-label">{band.label}</span>
                        <input
                            type="range"
                            min="-12"
                            max="12"
                            step="0.5"
                            value={Number(bands[index]) || 0}
                            onChange={(event) => controller.setEqualizerBand(index, Number(event.target.value))}
                            aria-label={`Gain ${band.label}`}
                        />
                        <span className="smp-eq-value">{formatDb(bands[index])}</span>
                    </label>
                ))}
            </div>

            <div className="smp-eq-actions">
                <button type="button" onClick={() => controller.resetEqualizer()}>Reset</button>
                <button type="button" onClick={() => controller.setEqualizerEnabled(false)} disabled={!state.eqEnabled}>
                    Matikan EQ
                </button>
            </div>
        </div>
    );
}

function PlaybackSettings({ controller, state }) {
    const autoExpand = state.autoExpandSeconds;
    const notice = state.noticeSeconds;
    return (
        <div className="smp-settings" aria-label="Pengaturan durasi pemutar">
            <div className="smp-settings-head">
                <strong>Durasi</strong>
                <small>Lama mini player melebar otomatis dan notifikasi lagu tampil.</small>
            </div>
            <label className="smp-setting-row">
                <span className="smp-setting-label">Auto-buka mini player</span>
                <input
                    type="range"
                    min="1"
                    max="15"
                    step="1"
                    value={autoExpand}
                    onChange={(event) => controller.setAutoExpandSeconds(Number(event.target.value))}
                    aria-label="Lama mini player melebar otomatis dalam detik"
                />
                <span className="smp-setting-value">{autoExpand} dtk</span>
            </label>
            <label className="smp-setting-row">
                <span className="smp-setting-label">Notifikasi lagu</span>
                <input
                    type="range"
                    min="1"
                    max="15"
                    step="1"
                    value={notice}
                    onChange={(event) => controller.setNoticeSeconds(Number(event.target.value))}
                    aria-label="Lama notifikasi pergantian lagu dalam detik"
                />
                <span className="smp-setting-value">{notice} dtk</span>
            </label>
        </div>
    );
}

/**
 * Latar blur cover aktif di dalam panel. Hanya CSS (tanpa pemrosesan gambar
 * server-side); dua layer dipakai agar pergantian cover bisa crossfade.
 */
function PanelAmbience({ track, fallbackUrl }) {
    const source = track?.coverUrl || fallbackUrl || '';
    const [layers, setLayers] = useState(() => ({ a: source, b: '', active: 'a' }));

    useEffect(() => {
        setLayers((previous) => {
            const current = previous.active === 'a' ? previous.a : previous.b;
            if (source === current) return previous;
            if (previous.active === 'a') return { a: current, b: source, active: 'b' };
            return { a: source, b: current, active: 'a' };
        });
    }, [source]);

    const renderLayer = (url, key) => (
        <div key={key} className={`smp-ambience-layer${layers.active === key ? ' is-active' : ''}`}>
            {url ? (
                <Cover
                    track={{ id: url, coverUrl: url }}
                    className="smp-ambience-img"
                    fallbackUrl={fallbackUrl}
                />
            ) : null}
        </div>
    );

    return (
        <div className="smp-panel-ambience" aria-hidden="true">
            {renderLayer(layers.a, 'a')}
            {renderLayer(layers.b, 'b')}
            <span className="smp-ambience-scrim" />
        </div>
    );
}

function TrackNotice({ notice, controller, fallbackUrl, reduceMotion }) {
    const [current, setCurrent] = useState(notice || null);
    const noticeRef = useRef(null);
    const exitAnimRef = useRef(null);
    const enterAnimRef = useRef(null);

    useEffect(() => {
        if (notice) {
            revertAnimation(exitAnimRef.current);
            exitAnimRef.current = null;
            setCurrent(notice);
            return undefined;
        }
        if (!current) return undefined;
        if (reduceMotion) {
            setCurrent(null);
            return undefined;
        }
        const element = noticeRef.current;
        if (!element) {
            setCurrent(null);
            return undefined;
        }
        const animation = animateNoticeOut(element, {
            reduce: false,
            onComplete: () => {
                exitAnimRef.current = null;
                setCurrent(null);
            },
        });
        exitAnimRef.current = animation;
        return () => {
            revertAnimation(animation);
            if (exitAnimRef.current === animation) exitAnimRef.current = null;
        };
        // `current` sengaja tidak memicu animasi keluar baru saat baru diisi.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [notice, reduceMotion]);

    useEffect(() => {
        if (!current || reduceMotion) return undefined;
        const animation = animateNoticeIn(noticeRef.current, { reduce: false });
        enterAnimRef.current = animation;
        return () => {
            revertAnimation(animation);
            if (enterAnimRef.current === animation) enterAnimRef.current = null;
        };
    }, [current, reduceMotion]);

    useEffect(() => () => {
        revertAnimation(exitAnimRef.current);
        revertAnimation(enterAnimRef.current);
    }, []);

    if (!current) return null;

    return (
        <div ref={noticeRef} className="smp-notice" role="status" aria-live="polite">
            <Cover
                track={{ id: current.id, coverUrl: current.coverUrl }}
                className="smp-cover-sm"
                fallbackUrl={fallbackUrl}
            />
            <span className="smp-notice-meta">
                <small>Sedang diputar.. ♪</small>
                <strong>{current.title}</strong>
                <span>oleh {current.artist}{current.album ? ` | ${current.album}` : ''}</span>
            </span>
            <button type="button" className="smp-icon-btn" onClick={controller.openPanel} aria-label="Buka panel pemutar">
                <MusicIcon size={18} />
            </button>
        </div>
    );
}

export function MusicPlayerApp({ controller }) {
    const state = useSyncExternalStore(controller.subscribe, controller.getState, controller.getState);
    const dockRef = useRef(null);
    const stackRef = useRef(null);
    const auxBodyRef = useRef(null);

    const [dockDrag, setDockDrag] = useState(null);
    const [dockDragging, setDockDragging] = useState(false);
    const [dockPinned, setDockPinned] = useState(false);
    const [dockHovered, setDockHovered] = useState(false);
    const [dockAuto, setDockAuto] = useState(false);
    const [panelDrag, setPanelDrag] = useState(null);
    const [panelRendered, setPanelRendered] = useState(false);
    const [panelClosing, setPanelClosing] = useState(false);
    const reduceMotion = usePrefersReducedMotion();
    const viewport = useViewport();

    const hasTracks = state.tracks.length > 0;
    const features = controller.config.features;
    const track = state.currentTrack || state.tracks[0] || null;
    const fallbackArtworkUrl = controller.config.appearance?.fallbackArtworkUrl || '';
    const dockTitle = track?.title || 'Music Player';
    const dockArtist = track
        ? `by : ${track.artist}${track.album ? ` | ${track.album}` : ''}`
        : 'Pilih lagu untuk memutar';
    const panelTitle = track?.title || 'Pilih lagu';
    const panelArtist = track?.artist || 'Music Player';
    const panelAlbum = track?.album ? ` | ${track.album}` : '';
    const compact = isCompactViewport(viewport.width);
    const layoutInfo = resolvePanelLayout(state.panelLayout, { viewportWidth: viewport.width, compact });
    const effectiveLayout = layoutInfo.layout;

    const canShowPlaylist = Boolean(features.playlist);
    const canShowLyrics = Boolean(features.lyrics);
    const canShowEqualizer = Boolean(features.equalizer);
    const views = [];
    if (canShowLyrics) views.push('lyrics');
    if (canShowPlaylist) views.push('queue');
    if (canShowEqualizer) views.push('equalizer');
    const fallbackView = canShowPlaylist ? 'queue' : (views[0] || '');
    const effectiveView = views.includes(state.panelView) ? state.panelView : fallbackView;
    const viewLabels = { lyrics: 'lirik', queue: 'daftar lagu', equalizer: 'equalizer' };

    const dockExpanded = dockPinned || dockHovered || dockAuto || dockDragging || Boolean(dockDrag);
    // Mini player disembunyikan selama panel terbuka maupun saat animasi menutup,
    // di semua ukuran layar, lalu muncul lagi setelah panel selesai ditutup.
    const hideDock = state.panelOpen || panelRendered;
    const dockSizeMeasured = useElementSize(dockRef, [state.ready, hasTracks, hideDock, dockExpanded]);
    const stackSizeMeasured = useElementSize(stackRef, [panelRendered]);
    const dockSize = {
        width: dockSizeMeasured.width || (dockExpanded
            ? Math.min(DOCK_EXPANDED_MAX_WIDTH, Math.max(DOCK_COLLAPSED_WIDTH, viewport.width - 16))
            : DOCK_COLLAPSED_WIDTH),
        height: dockSizeMeasured.height || DOCK_HEIGHT,
    };
    const stackSize = {
        width: stackSizeMeasured.width || (compact ? Math.max(1, viewport.width - 16) : 404),
        height: stackSizeMeasured.height || 480,
    };

    const dockPos = computeDockPosition({
        dockPos: dockDrag || state.dockPos,
        viewport,
        dockSize,
        compact,
    });
    const stackPos = computeStackPosition({
        panelPos: panelDrag || state.panelPos,
        viewport,
        stackSize,
        dockPos,
        dockSize,
        compact,
    });

    const geometryRef = useRef({ viewport, stackSize, dockSize });
    geometryRef.current = { viewport, stackSize, dockSize };
    const compactRef = useRef(compact);
    compactRef.current = compact;
    const dockPosRef = useRef(dockPos);
    dockPosRef.current = dockPos;
    const stackPosRef = useRef(stackPos);
    stackPosRef.current = stackPos;

    const closeAnimRef = useRef(null);
    const openAnimRef = useRef(null);
    const dockAnimRef = useRef(null);
    const dockContentAnimRef = useRef(null);
    const panelContentAnimRef = useRef(null);
    const auxAnimRef = useRef(null);
    const panelOpenAnimatedRef = useRef(false);
    const dockEnteredRef = useRef(false);
    const lastTrackIdRef = useRef(undefined);
    const panelContentOpenedRef = useRef(null);
    const dockPrevExpandedRef = useRef(false);
    const dockPrevTrackRef = useRef(undefined);
    const suppressDockClickRef = useRef(false);
    const autoExpandTimerRef = useRef(null);

    // Buka/tutup panel: tahan elemen tetap terpasang selama animasi keluar.
    useEffect(() => {
        if (!state.ready || !hasTracks) {
            if (panelRendered) {
                setPanelRendered(false);
                setPanelClosing(false);
            }
            return undefined;
        }
        if (state.panelOpen) {
            revertAnimation(closeAnimRef.current);
            closeAnimRef.current = null;
            setPanelClosing(false);
            setPanelRendered(true);
            return undefined;
        }
        panelOpenAnimatedRef.current = false;
        if (!panelRendered) return undefined;

        const finish = () => {
            setPanelRendered(false);
            setPanelClosing(false);
        };
        if (reduceMotion) {
            finish();
            return undefined;
        }
        setPanelClosing(true);
        const element = stackRef.current;
        if (!element) {
            finish();
            return undefined;
        }
        const animation = animatePanelClose(element, { reduce: false, onComplete: finish });
        closeAnimRef.current = animation;
        return () => {
            revertAnimation(animation);
            if (closeAnimRef.current === animation) closeAnimRef.current = null;
        };
    }, [state.panelOpen, state.ready, hasTracks, panelRendered, reduceMotion]);

    useEffect(() => {
        if (!panelRendered || !state.panelOpen || panelClosing) return undefined;
        if (panelOpenAnimatedRef.current) return undefined;
        panelOpenAnimatedRef.current = true;
        if (reduceMotion) return undefined;
        const animation = animatePanelOpen(stackRef.current, { reduce: false });
        openAnimRef.current = animation;
        return () => {
            revertAnimation(animation);
            if (openAnimRef.current === animation) openAnimRef.current = null;
        };
    }, [panelRendered, state.panelOpen, panelClosing, reduceMotion]);

    useEffect(() => {
        if (!state.ready || !hasTracks || dockEnteredRef.current) return;
        dockEnteredRef.current = true;
        if (reduceMotion) return;
        dockAnimRef.current = animateDockEnter(dockRef.current, { reduce: false });
    }, [state.ready, hasTracks, reduceMotion]);

    // Saat panel terbuka mini player disembunyikan; bersihkan status sementaranya.
    useEffect(() => {
        if (!hideDock) return;
        setDockAuto(false);
        setDockPinned(false);
        setDockHovered(false);
        setDockDragging(false);
        setDockDrag(null);
        if (autoExpandTimerRef.current) {
            window.clearTimeout(autoExpandTimerRef.current);
            autoExpandTimerRef.current = null;
        }
    }, [hideDock]);

    // Ganti lagu saat panel tertutup: mini player melebar otomatis sesuai durasi
    // yang diatur di menu Equalizer, lalu kembali ke pil kecil.
    useEffect(() => {
        const id = state.currentTrack?.id ?? null;
        if (lastTrackIdRef.current === undefined) {
            lastTrackIdRef.current = id;
            return;
        }
        if (id === lastTrackIdRef.current) return;
        lastTrackIdRef.current = id;
        if (!id || hideDock || state.panelOpen || reduceMotion) return;
        setDockAuto(true);
        if (autoExpandTimerRef.current) window.clearTimeout(autoExpandTimerRef.current);
        const seconds = Number(state.autoExpandSeconds) > 0 ? Number(state.autoExpandSeconds) : 3;
        autoExpandTimerRef.current = window.setTimeout(() => {
            autoExpandTimerRef.current = null;
            setDockAuto(false);
        }, Math.max(1000, Math.round(seconds * 1000)));
    }, [state.currentTrack?.id, state.autoExpandSeconds, state.panelOpen, hideDock, reduceMotion]);

    // Animasi isi panel: saat dibuka dan setiap ganti lagu. Judul/artis/album
    // berubah dari scramble ke teks asli, elemen lain masuk berurutan.
    useEffect(() => {
        if (!panelRendered || !state.panelOpen || panelClosing) {
            if (!state.panelOpen) panelContentOpenedRef.current = null;
            return undefined;
        }
        const id = state.currentTrack?.id ?? null;
        const firstOpen = !panelContentOpenedRef.current;
        if (!firstOpen && panelContentOpenedRef.current.trackId === id) return undefined;
        panelContentOpenedRef.current = { trackId: id };
        revertAnimation(panelContentAnimRef.current);
        const animation = animatePanelContent(stackRef.current, {
            reduce: reduceMotion,
            title: panelTitle,
            artist: panelArtist,
            album: panelAlbum,
        });
        panelContentAnimRef.current = animation;
        return () => {
            revertAnimation(animation);
            if (panelContentAnimRef.current === animation) panelContentAnimRef.current = null;
        };
    }, [
        panelRendered,
        state.panelOpen,
        panelClosing,
        state.currentTrack?.id,
        reduceMotion,
        panelTitle,
        panelArtist,
        panelAlbum,
    ]);

    // Animasi isi mini player saat melebar atau berganti lagu.
    useEffect(() => {
        if (hideDock) {
            dockPrevExpandedRef.current = false;
            dockPrevTrackRef.current = undefined;
            return undefined;
        }
        const element = dockRef.current;
        const trackId = state.currentTrack?.id ?? null;
        const trackChanged = dockPrevTrackRef.current !== undefined && dockPrevTrackRef.current !== trackId;
        const becameExpanded = dockExpanded && !dockPrevExpandedRef.current;
        dockPrevExpandedRef.current = dockExpanded;
        dockPrevTrackRef.current = trackId;
        if (!element || !dockExpanded || (!trackChanged && !becameExpanded)) return undefined;
        revertAnimation(dockContentAnimRef.current);
        const animation = animateDockContent(element, {
            reduce: reduceMotion,
            title: dockTitle,
            artist: dockArtist,
        });
        dockContentAnimRef.current = animation;
        return () => {
            revertAnimation(animation);
            if (dockContentAnimRef.current === animation) dockContentAnimRef.current = null;
        };
    }, [hideDock, dockExpanded, state.currentTrack?.id, reduceMotion, dockTitle, dockArtist]);

    // Transisi konten tab/layout panel.
    useEffect(() => {
        if (!panelRendered || !state.panelOpen || panelClosing || reduceMotion || views.length === 0) return undefined;
        const element = auxBodyRef.current;
        if (!element) return undefined;
        revertAnimation(auxAnimRef.current);
        const animation = animateAuxContent(element, {
            reduce: false,
            rows: effectiveView === 'queue',
        });
        auxAnimRef.current = animation;
        return () => {
            revertAnimation(animation);
            if (auxAnimRef.current === animation) auxAnimRef.current = null;
        };
        // views.length & effectiveView sudah mewakili perubahan tab yang relevan.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [effectiveView, effectiveLayout, panelRendered, state.panelOpen, panelClosing, reduceMotion, views.length]);

    useEffect(() => () => {
        if (autoExpandTimerRef.current) window.clearTimeout(autoExpandTimerRef.current);
        revertAnimation(closeAnimRef.current);
        revertAnimation(openAnimRef.current);
        revertAnimation(dockAnimRef.current);
        revertAnimation(dockContentAnimRef.current);
        revertAnimation(panelContentAnimRef.current);
        revertAnimation(auxAnimRef.current);
    }, []);

    useEffect(() => {
        if (!panelRendered || !state.panelOpen) return undefined;
        const onKey = (event) => {
            if (event.key === 'Escape') controller.closePanel();
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [panelRendered, state.panelOpen, controller]);

    // Mini player bergaya assistive-touch: bisa digeser di semua viewport,
    // posisi di-clamp ke layar, dan klik pendek tetap membuka panel.
    const startDockDrag = useCallback((event) => {
        if (event.button !== undefined && event.button !== 0) return;
        if (!dockRef.current) return;
        const startX = event.clientX;
        const startY = event.clientY;
        const startPos = dockPosRef.current;
        const pointerId = event.pointerId;
        let latest = null;
        let moved = false;

        const move = (moveEvent) => {
            if (pointerId !== undefined && moveEvent.pointerId !== pointerId) return;
            const dx = moveEvent.clientX - startX;
            const dy = moveEvent.clientY - startY;
            if (!moved && Math.hypot(dx, dy) < DOCK_DRAG_THRESHOLD) return;
            if (!moved) {
                moved = true;
                setDockDragging(true);
            }
            latest = clampFloatingPos(
                {
                    right: Math.round(startPos.right - dx),
                    bottom: Math.round(startPos.bottom - dy),
                },
                geometryRef.current.viewport,
                geometryRef.current.dockSize,
            );
            setDockDrag(latest);
        };
        const finish = (finishEvent) => {
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', finish);
            window.removeEventListener('pointercancel', finish);
            if (moved) {
                suppressDockClickRef.current = true;
                window.setTimeout(() => {
                    suppressDockClickRef.current = false;
                }, 0);
                if (latest && finishEvent?.type !== 'pointercancel') {
                    controller.setDockPosition(latest);
                }
            }
            setDockDragging(false);
            setDockDrag(null);
        };
        window.addEventListener('pointermove', move, { passive: true });
        window.addEventListener('pointerup', finish);
        window.addEventListener('pointercancel', finish);
    }, [controller]);

    const handleDockMainClick = useCallback(() => {
        if (suppressDockClickRef.current) {
            suppressDockClickRef.current = false;
            return;
        }
        controller.openPanel();
    }, [controller]);

    const handleDockToggle = useCallback(() => {
        if (dockPinned || dockAuto) {
            setDockPinned(false);
            setDockAuto(false);
            if (autoExpandTimerRef.current) {
                window.clearTimeout(autoExpandTimerRef.current);
                autoExpandTimerRef.current = null;
            }
            return;
        }
        setDockPinned(true);
    }, [dockPinned, dockAuto]);

    const handleDockPointerEnter = useCallback((event) => {
        if (event.pointerType === 'mouse') setDockHovered(true);
    }, []);

    const handleDockPointerLeave = useCallback((event) => {
        if (event.pointerType === 'mouse') setDockHovered(false);
    }, []);

    const startPanelDrag = useCallback((event) => {
        if (event.button !== undefined && event.button !== 0) return;
        if (compactRef.current || !stackRef.current) return;
        if (event.target.closest?.('button')) return;
        event.preventDefault();
        const startX = event.clientX;
        const startY = event.clientY;
        const startPos = stackPosRef.current;
        let latest = null;

        const move = (moveEvent) => {
            latest = {
                right: Math.round(startPos.right - (moveEvent.clientX - startX)),
                bottom: Math.round(startPos.bottom - (moveEvent.clientY - startY)),
            };
            setPanelDrag(latest);
        };
        const up = () => {
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', up);
            window.removeEventListener('pointercancel', up);
            if (latest) {
                controller.setPanelPosition(clampFloatingPos(
                    latest,
                    geometryRef.current.viewport,
                    geometryRef.current.stackSize,
                ));
            }
            setPanelDrag(null);
        };
        window.addEventListener('pointermove', move, { passive: true });
        window.addEventListener('pointerup', up);
        window.addEventListener('pointercancel', up);
    }, [controller]);

    if (!state.ready || !hasTracks) {
        return null;
    }

    const isFavorite = track ? state.favorites.includes(track.id) : false;
    const duration = state.duration || track?.duration || 0;
    const analyser = state.waveformMode === 'dynamic' ? controller.getAnalyser() : null;
    const toggleEqualizerView = () => {
        if (effectiveView === 'equalizer') {
            controller.setPanelView(fallbackView || 'queue');
        } else {
            controller.setPanelView('equalizer');
        }
    };
    const panelStyle = compact ? undefined : {
        '--smp-panel-right': `${stackPos.right}px`,
        '--smp-panel-bottom': `${stackPos.bottom}px`,
    };
    const dockStyle = {
        '--smp-dock-right': `${dockPos.right}px`,
        '--smp-dock-bottom': `${dockPos.bottom}px`,
    };

    return (
        <div className="smp-root" data-tone={state.appearance?.tone || 'light'} data-theme={state.appearance?.theme || 'ninja'}>
            {panelRendered && (
                <div
                    ref={stackRef}
                    className={`smp-stack${compact ? ' is-compact' : ''}${panelClosing ? ' is-closing' : ''}`}
                    data-layout={effectiveLayout}
                    role="dialog"
                    aria-modal="false"
                    aria-label="Panel pemutar musik"
                    style={panelStyle}
                >
                    <section className="smp-panel smp-panel-main" aria-label="Kontrol pemutaran">
                        <PanelAmbience track={track} fallbackUrl={fallbackArtworkUrl} />
                        <header className="smp-panel-head" onPointerDown={startPanelDrag}>
                            <span className="smp-grip" aria-hidden="true"><GripIcon size={16} /></span>
                            <span className="smp-kicker">Sedang diputar...</span>
                            <div className="smp-head-actions">
                                {views.length > 0 && (
                                    <div className="smp-layout-toggle" role="group" aria-label="Posisi panel daftar dan lirik">
                                        <button
                                            type="button"
                                            className={effectiveLayout === 'side' ? 'is-active' : ''}
                                            aria-pressed={effectiveLayout === 'side'}
                                            disabled={!layoutInfo.sideAvailable}
                                            title={layoutInfo.sideAvailable
                                                ? 'Tampilkan panel di samping'
                                                : 'Layar terlalu sempit untuk panel samping'}
                                            onClick={() => controller.setPanelLayout('side')}
                                        >
                                            Samping
                                        </button>
                                        <button
                                            type="button"
                                            className={effectiveLayout === 'bottom' ? 'is-active' : ''}
                                            aria-pressed={effectiveLayout === 'bottom'}
                                            onClick={() => controller.setPanelLayout('bottom')}
                                        >
                                            Bawah
                                        </button>
                                    </div>
                                )}
                                <button type="button" className="smp-close" onClick={controller.closePanel} aria-label="Kecilkan panel pemutar" title="Kecilkan panel">
                                    <MinimizeIcon size={15} />
                                    <span>Kecilkan</span>
                                </button>
                            </div>
                        </header>

                        <div className="smp-now">
                            <div className="smp-cover-stage" aria-hidden="true">
                                <Cover track={track} className="smp-cover-lg" fallbackUrl={fallbackArtworkUrl} />
                            </div>
                            <div className="smp-now-meta">
                                <h2 title={track?.title}>{panelTitle}</h2>
                                <p className="smp-now-artist">
                                    <span className="smp-now-artist-name">{panelArtist}</span>
                                    <span className="smp-now-album">{panelAlbum}</span>
                                </p>
                            </div>
                            <button
                                type="button"
                                className={`smp-icon-btn smp-favorite${isFavorite ? ' is-active' : ''}`}
                                onClick={() => controller.toggleFavorite(track?.id)}
                                aria-label={isFavorite ? 'Hapus dari favorit' : 'Simpan ke favorit'}
                                aria-pressed={isFavorite}
                                disabled={!track}
                            >
                                <HeartIcon size={18} filled={isFavorite} />
                            </button>
                        </div>

                        {features.progress && (
                            <div className="smp-progress-block">
                                <div className="smp-progress-line">
                                    <span className="smp-time">{formatTime(state.currentTime)}</span>
                                    <WaveformProgress
                                        currentTime={state.currentTime}
                                        duration={duration}
                                        onSeek={controller.seek}
                                        seed={track?.id}
                                        bars={state.waveformBars}
                                        mode={state.waveformMode}
                                        analyser={analyser}
                                        playing={state.isPlaying}
                                        reduceMotion={reduceMotion}
                                    />
                                    <span className="smp-time">{formatTime(duration)}</span>
                                </div>
                                {features.waveform && (
                                    <div className="smp-wave-mode" role="group" aria-label="Mode waveform">
                                        <button
                                            type="button"
                                            className={state.waveformMode === 'static' ? 'is-active' : ''}
                                            aria-pressed={state.waveformMode === 'static'}
                                            onClick={() => controller.setWaveformMode('static')}
                                        >
                                            Statis
                                        </button>
                                        <button
                                            type="button"
                                            className={state.waveformMode === 'dynamic' ? 'is-active' : ''}
                                            aria-pressed={state.waveformMode === 'dynamic'}
                                            onClick={() => controller.setWaveformMode('dynamic')}
                                        >
                                            Dinamis
                                        </button>
                                    </div>
                                )}
                            </div>
                        )}

                        <div className="smp-volume">
                            <button
                                type="button"
                                className="smp-icon-btn"
                                onClick={controller.toggleMute}
                                aria-label={state.muted ? 'Nyalakan suara' : 'Bisukan suara'}
                                aria-pressed={state.muted}
                            >
                                <span className={`smp-volume-icon${state.muted || state.volume === 0 ? ' is-muted' : ''}`}>
                                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                                        <path d="M4 9.5h3L11 6v12l-4-3.5H4Z" />
                                        {state.muted || state.volume === 0
                                            ? <path d="m15 9 5 6M20 9l-5 6" />
                                            : <path d="M14.5 9.2a4 4 0 0 1 0 5.6M17.2 6.8a7.5 7.5 0 0 1 0 10.4" />}
                                    </svg>
                                </span>
                            </button>
                            <input
                                type="range"
                                min="0"
                                max="1"
                                step="0.01"
                                value={state.muted ? 0 : state.volume}
                                onChange={(event) => controller.setVolume(Number(event.target.value))}
                                aria-label="Volume"
                            />
                            <span className="smp-volume-value">{Math.round((state.muted ? 0 : state.volume) * 100)}%</span>
                        </div>

                        <div className="smp-controls">
                            {features.shuffle ? (
                                <button
                                    type="button"
                                    className={`smp-ctrl smp-ctrl-side${state.shuffle ? ' is-active' : ''}`}
                                    onClick={controller.toggleShuffle}
                                    aria-label="Acak urutan lagu"
                                    aria-pressed={state.shuffle}
                                >
                                    <ShuffleIcon size={18} />
                                </button>
                            ) : <span className="smp-ctrl-spacer" />}
                            <button type="button" className="smp-ctrl" onClick={controller.previous} aria-label="Lagu sebelumnya" disabled={!track}>
                                <PrevIcon size={21} />
                            </button>
                            <button
                                type="button"
                                className={`smp-play-main${state.buffering ? ' is-loading' : ''}`}
                                onClick={controller.toggle}
                                aria-label={state.isPlaying ? 'Jeda' : 'Putar'}
                                disabled={!track}
                            >
                                {state.isPlaying ? <PauseIcon size={22} /> : <PlayIcon size={22} />}
                            </button>
                            <button type="button" className="smp-ctrl" onClick={() => controller.next(false)} aria-label="Lagu berikutnya" disabled={state.tracks.length < 2}>
                                <NextIcon size={21} />
                            </button>
                            {canShowEqualizer ? (
                                <button
                                    type="button"
                                    className={`smp-ctrl smp-ctrl-side${effectiveView === 'equalizer' && state.panelOpen ? ' is-active' : ''}`}
                                    onClick={toggleEqualizerView}
                                    aria-label="Tampilkan equalizer"
                                    aria-pressed={effectiveView === 'equalizer'}
                                >
                                    <EqualizerIcon size={18} />
                                </button>
                            ) : <span className="smp-ctrl-spacer" />}
                        </div>

                        {state.error && <div className="smp-error" role="alert">{state.error}</div>}
                        {state.audioNotice && <div className="smp-audio-notice" role="status">{state.audioNotice}</div>}

                        {views.length > 0 && (
                            <div className="smp-tabs" role="tablist" aria-label="Tampilan panel">
                                {views.map((view) => (
                                    <button
                                        key={view}
                                        type="button"
                                        role="tab"
                                        aria-selected={effectiveView === view}
                                        className={effectiveView === view ? 'is-active' : ''}
                                        onClick={() => controller.setPanelView(view)}
                                    >
                                        {view === 'lyrics' && <LyricsIcon size={15} />}
                                        {view === 'queue' && <QueueIcon size={15} />}
                                        {view === 'equalizer' && <EqualizerIcon size={15} />}
                                        <span>{viewLabels[view]}</span>
                                    </button>
                                ))}
                            </div>
                        )}
                        {views.length === 0 && <p className="smp-empty smp-empty-panel">Panel tambahan tidak diaktifkan.</p>}
                    </section>

                    {views.length > 0 && (
                        <section className="smp-panel smp-panel-aux" aria-label={`Panel ${viewLabels[effectiveView]}`}>
                            <PanelAmbience track={track} fallbackUrl={fallbackArtworkUrl} />
                            <header className="smp-aux-head">
                                <span className="smp-grip" aria-hidden="true"><GripIcon size={14} /></span>
                                <span className="smp-kicker smp-aux-kicker">{viewLabels[effectiveView]}</span>
                                {effectiveView === 'queue' && (
                                    <span className="smp-aux-count">{state.tracks.length} lagu</span>
                                )}
                            </header>
                            <div
                                ref={auxBodyRef}
                                className="smp-panel-body smp-aux-body"
                                role="tabpanel"
                                aria-label={`Isi panel ${viewLabels[effectiveView]}`}
                            >
                                {effectiveView === 'lyrics' && canShowLyrics && (
                                    <Lyrics track={track} currentTime={state.currentTime} />
                                )}
                                {effectiveView === 'queue' && canShowPlaylist && (
                                    <Playlist controller={controller} state={state} fallbackArtworkUrl={fallbackArtworkUrl} />
                                )}
                                {effectiveView === 'equalizer' && canShowEqualizer && (
                                    <>
                                        <PlaybackSettings controller={controller} state={state} />
                                        <EqualizerPanel controller={controller} state={state} />
                                    </>
                                )}
                            </div>
                        </section>
                    )}
                </div>
            )}

            {!hideDock && (
            <div
                ref={dockRef}
                className={`smp-dock${dockExpanded ? ' is-expanded' : ''}${dockPinned ? ' is-pinned' : ''}${dockDragging ? ' is-dragging' : ''}`}
                role="region"
                aria-label="Pemutar musik"
                style={dockStyle}
                onPointerEnter={handleDockPointerEnter}
                onPointerLeave={handleDockPointerLeave}
            >
                <span className="smp-dock-bg" aria-hidden="true">
                    <Cover track={track} className="smp-dock-bg-cover" fallbackUrl={fallbackArtworkUrl} />
                    <span className="smp-dock-bg-scrim" />
                </span>
                <button
                    type="button"
                    className="smp-dock-main"
                    onPointerDown={startDockDrag}
                    onClick={handleDockMainClick}
                    aria-label="Buka panel pemutar musik"
                    aria-expanded={state.panelOpen}
                    title={dockExpanded ? undefined : dockTitle}
                >
                    <span className="smp-dock-thumb" aria-hidden="true">
                        <Cover track={track} className="smp-cover-dock" fallbackUrl={fallbackArtworkUrl} />
                    </span>
                    <span className="smp-dock-text">
                        <span className="smp-dock-kicker">
                            <WaveformIcon size={12} />
                            NOW PLAYING ♪
                        </span>
                        <strong className="smp-dock-title">{dockTitle}</strong>
                        <small className="smp-dock-artist">{dockArtist}</small>
                    </span>
                </button>
                <div className="smp-dock-actions">
                    <button
                        type="button"
                        className="smp-dock-play"
                        onClick={controller.toggle}
                        aria-label={state.isPlaying ? 'Jeda' : 'Putar'}
                    >
                        {state.isPlaying ? <PauseIcon size={18} /> : <PlayIcon size={18} />}
                    </button>
                    <button
                        type="button"
                        className="smp-dock-toggle"
                        onClick={handleDockToggle}
                        aria-label={dockExpanded ? 'Ciutkan mini player' : 'Lebarkan mini player'}
                        aria-expanded={dockExpanded}
                        title={dockExpanded ? 'Ciutkan' : 'Lebarkan'}
                    >
                        {dockExpanded ? <ChevronDownIcon size={16} /> : <ChevronUpIcon size={16} />}
                    </button>
                </div>
            </div>
            )}

            <TrackNotice
                notice={state.notice}
                controller={controller}
                fallbackUrl={fallbackArtworkUrl}
                reduceMotion={reduceMotion}
            />
        </div>
    );
}
