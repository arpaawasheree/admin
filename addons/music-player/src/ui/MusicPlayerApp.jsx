import React, { useCallback, useEffect, useMemo, useRef, useState, useSyncExternalStore } from 'react';
import { findActiveLyricIndex, formatTime, parseLrc } from '../core/lrc.js';
import {
    CloseIcon, GripIcon, HeartIcon, LyricsIcon, MinimizeIcon, MusicIcon, NextIcon,
    PauseIcon, PlayIcon, PrevIcon, QueueIcon, ShuffleIcon,
} from './icons.jsx';

const DESKTOP_MIN = 641;
const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
const isMobileViewport = () => typeof window !== 'undefined' && window.innerWidth < DESKTOP_MIN;

function Equalizer({ playing }) {
    return (
        <span className={`smp-eq-bars${playing ? ' is-playing' : ''}`} aria-hidden="true">
            <i /><i /><i /><i />
        </span>
    );
}

function Cover({ track, className }) {
    const [failed, setFailed] = useState(false);
    useEffect(() => setFailed(false), [track?.coverUrl]);

    if (!track?.coverUrl || failed) {
        return (
            <span className={`smp-cover ${className || ''} smp-cover-fallback`} aria-hidden="true">
                <MusicIcon size={22} />
            </span>
        );
    }
    return (
        <img
            className={`smp-cover ${className || ''}`}
            src={track.coverUrl}
            alt=""
            loading="lazy"
            draggable="false"
            onError={() => setFailed(true)}
        />
    );
}

function makeBars(seed) {
    let hash = 2166136261;
    const text = String(seed || 'smaga-music');
    for (let i = 0; i < text.length; i += 1) {
        hash ^= text.charCodeAt(i);
        hash = Math.imul(hash, 16777619);
    }
    return Array.from({ length: 60 }, () => {
        hash = (Math.imul(hash, 1664525) + 1013904223) >>> 0;
        return 0.2 + (((hash >>> 16) % 1000) / 1000) * 0.8;
    });
}

function WaveformProgress({ currentTime, duration, onSeek, seed }) {
    const bars = useMemo(() => makeBars(seed), [seed]);
    const [dragRatio, setDragRatio] = useState(null);
    const draggingRef = useRef(false);
    const disabled = !Number.isFinite(duration) || duration <= 0;
    const rawRatio = disabled ? 0 : clamp(currentTime / duration, 0, 1);
    const ratio = dragRatio ?? rawRatio;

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
                {bars.map((height, index) => (
                    <i
                        key={index}
                        className={(index + 0.5) / bars.length <= ratio ? 'is-active' : ''}
                        style={{ height: `${Math.round(height * 100)}%` }}
                    />
                ))}
            </span>
            <span className="smp-wave-thumb" style={{ left: `${ratio * 100}%` }} aria-hidden="true" />
        </div>
    );
}

function Playlist({ controller, state }) {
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
                            {playing ? <Equalizer playing /> : String(index + 1).padStart(2, '0')}
                        </span>
                        <Cover track={track} className="smp-cover-sm" />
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

export function MusicPlayerApp({ controller }) {
    const state = useSyncExternalStore(controller.subscribe, controller.getState, controller.getState);
    const dockRef = useRef(null);
    const panelRef = useRef(null);
    const [dockDrag, setDockDrag] = useState(null);
    const [panelDrag, setPanelDrag] = useState(null);

    useEffect(() => {
        if (!state.panelOpen) return undefined;
        const onKey = (event) => {
            if (event.key === 'Escape') controller.closePanel();
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [state.panelOpen, controller]);

    const startDockDrag = useCallback((event) => {
        if (event.button !== undefined && event.button !== 0) return;
        if (isMobileViewport() || !dockRef.current) return;
        event.preventDefault();
        const rect = dockRef.current.getBoundingClientRect();
        const startX = event.clientX;
        const startY = event.clientY;
        const startRight = window.innerWidth - rect.right;
        const startBottom = window.innerHeight - rect.bottom;
        let latest = null;

        const move = (moveEvent) => {
            const right = clamp(startRight - (moveEvent.clientX - startX), 8, Math.max(8, window.innerWidth - rect.width - 8));
            const bottom = clamp(startBottom - (moveEvent.clientY - startY), 8, Math.max(8, window.innerHeight - rect.height - 8));
            latest = { right: Math.round(right), bottom: Math.round(bottom) };
            setDockDrag(latest);
        };
        const up = () => {
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', up);
            window.removeEventListener('pointercancel', up);
            if (latest) controller.setDockPosition(latest);
            setDockDrag(null);
        };
        window.addEventListener('pointermove', move, { passive: true });
        window.addEventListener('pointerup', up);
        window.addEventListener('pointercancel', up);
    }, [controller]);

    const startPanelDrag = useCallback((event) => {
        if (event.button !== undefined && event.button !== 0) return;
        if (isMobileViewport() || !panelRef.current) return;
        if (event.target.closest?.('button')) return;
        event.preventDefault();
        const rect = panelRef.current.getBoundingClientRect();
        const startX = event.clientX;
        const startY = event.clientY;
        const startRight = window.innerWidth - rect.right;
        const startBottom = window.innerHeight - rect.bottom;
        let latest = null;

        const move = (moveEvent) => {
            const right = clamp(startRight - (moveEvent.clientX - startX), 8, Math.max(8, window.innerWidth - rect.width - 8));
            const bottom = clamp(startBottom - (moveEvent.clientY - startY), 8, Math.max(8, window.innerHeight - rect.height - 8));
            latest = { right: Math.round(right), bottom: Math.round(bottom) };
            setPanelDrag(latest);
        };
        const up = () => {
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', up);
            window.removeEventListener('pointercancel', up);
            if (latest) controller.setPanelPosition(latest);
            setPanelDrag(null);
        };
        window.addEventListener('pointermove', move, { passive: true });
        window.addEventListener('pointerup', up);
        window.addEventListener('pointercancel', up);
    }, [controller]);

    if (!state.ready || state.tracks.length === 0) {
        return null;
    }

    const features = controller.config.features;
    const track = state.currentTrack || state.tracks[0];
    const isFavorite = track ? state.favorites.includes(track.id) : false;
    const dockPos = dockDrag || state.dockPos || { right: 18, bottom: 18 };
    const defaultPanel = {
        right: clamp(dockPos.right, 8, Math.max(8, (typeof window !== 'undefined' ? window.innerWidth : 1200) - 398 - 8)),
        bottom: clamp(dockPos.bottom + 66, 8, Math.max(8, (typeof window !== 'undefined' ? window.innerHeight : 800) - 300)),
    };
    const panelPos = panelDrag || state.panelPos || defaultPanel;
    const canShowPlaylist = Boolean(features.playlist);
    const canShowLyrics = Boolean(features.lyrics);
    const showTabs = canShowPlaylist && canShowLyrics;
    const effectiveView = state.panelView === 'lyrics' && canShowLyrics ? 'lyrics' : 'queue';
    const tone = ['light', 'dark'].includes(state.appearance?.tone) ? state.appearance.tone : 'light';

    return (
        <div className="smp-root" data-tone={tone} data-theme={state.appearance?.theme || 'liquid-glass'}>
            {state.panelOpen && (
                <section
                    ref={panelRef}
                    className="smp-panel"
                    role="dialog"
                    aria-modal="false"
                    aria-label="Panel pemutar musik"
                    style={{ '--smp-panel-right': `${panelPos.right}px`, '--smp-panel-bottom': `${panelPos.bottom}px` }}
                >
                    <header className="smp-panel-head" onPointerDown={startPanelDrag}>
                        <span className="smp-grip" aria-hidden="true"><GripIcon size={18} /></span>
                        <span className="smp-kicker">Sedang diputar</span>
                        <button type="button" className="smp-icon-btn smp-close" onClick={controller.closePanel} aria-label="Tutup panel pemutar">
                            <CloseIcon size={18} />
                        </button>
                    </header>

                    <div className="smp-now">
                        <Cover track={track} className="smp-cover-lg" />
                        <div className="smp-now-meta">
                            <h2 title={track?.title}>{track?.title || 'Pilih lagu'}</h2>
                            <p>{track?.artist || 'Music Player'}{track?.album ? ` · ${track.album}` : ''}</p>
                        </div>
                        <button
                            type="button"
                            className={`smp-icon-btn smp-favorite${isFavorite ? ' is-active' : ''}`}
                            onClick={() => controller.toggleFavorite(track?.id)}
                            aria-label={isFavorite ? 'Hapus dari favorit' : 'Simpan ke favorit'}
                            aria-pressed={isFavorite}
                            disabled={!track}
                        >
                            <HeartIcon size={19} filled={isFavorite} />
                        </button>
                    </div>

                    {features.progress && (
                        <div className="smp-progress-block">
                            <WaveformProgress
                                currentTime={state.currentTime}
                                duration={state.duration || track?.duration || 0}
                                onSeek={controller.seek}
                                seed={track?.id}
                            />
                            <div className="smp-times">
                                <span>{formatTime(state.currentTime)}</span>
                                <span>{formatTime(state.duration || track?.duration || 0)}</span>
                            </div>
                        </div>
                    )}

                    <div className="smp-controls">
                        {features.shuffle && (
                            <button
                                type="button"
                                className={`smp-ctrl smp-ctrl-side${state.shuffle ? ' is-active' : ''}`}
                                onClick={controller.toggleShuffle}
                                aria-label="Acak urutan lagu"
                                aria-pressed={state.shuffle}
                            >
                                <ShuffleIcon size={19} />
                            </button>
                        )}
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
                            {state.isPlaying ? <PauseIcon size={24} /> : <PlayIcon size={24} />}
                        </button>
                        <button type="button" className="smp-ctrl" onClick={() => controller.next(false)} aria-label="Lagu berikutnya" disabled={state.tracks.length < 2}>
                            <NextIcon size={21} />
                        </button>
                        {canShowLyrics && (
                            <button
                                type="button"
                                className={`smp-ctrl smp-ctrl-side${effectiveView === 'lyrics' && state.panelOpen ? ' is-active' : ''}`}
                                onClick={() => controller.setPanelView(effectiveView === 'lyrics' ? 'queue' : 'lyrics')}
                                aria-label="Tampilkan lirik"
                                aria-pressed={effectiveView === 'lyrics'}
                            >
                                <LyricsIcon size={19} />
                            </button>
                        )}
                    </div>

                    <div className="smp-volume">
                        <button
                            type="button"
                            className="smp-icon-btn"
                            onClick={controller.toggleMute}
                            aria-label={state.muted ? 'Nyalakan suara' : 'Bisukan suara'}
                            aria-pressed={state.muted}
                        >
                            <span className={`smp-volume-icon${state.muted || state.volume === 0 ? ' is-muted' : ''}`}>
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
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

                    {state.error && <div className="smp-error" role="alert">{state.error}</div>}

                    {showTabs && (
                        <div className="smp-tabs" role="tablist" aria-label="Tampilan panel">
                            <button
                                type="button"
                                role="tab"
                                aria-selected={effectiveView === 'queue'}
                                className={effectiveView === 'queue' ? 'is-active' : ''}
                                onClick={() => controller.setPanelView('queue')}
                            >
                                <QueueIcon size={16} /> Antrean
                            </button>
                            <button
                                type="button"
                                role="tab"
                                aria-selected={effectiveView === 'lyrics'}
                                className={effectiveView === 'lyrics' ? 'is-active' : ''}
                                onClick={() => controller.setPanelView('lyrics')}
                            >
                                <LyricsIcon size={16} /> Lirik
                            </button>
                        </div>
                    )}

                    <div className="smp-panel-body" role="tabpanel">
                        {effectiveView === 'lyrics' && canShowLyrics
                            ? <Lyrics track={track} currentTime={state.currentTime} />
                            : canShowPlaylist
                                ? <Playlist controller={controller} state={state} />
                                : <p className="smp-empty">Playlist tidak diaktifkan.</p>}
                    </div>
                </section>
            )}

            <div
                ref={dockRef}
                className="smp-dock"
                role="region"
                aria-label="Pemutar musik"
                style={{ '--smp-dock-right': `${dockPos.right}px`, '--smp-dock-bottom': `${dockPos.bottom}px` }}
            >
                <button type="button" className="smp-dock-grip" onPointerDown={startDockDrag} aria-label="Geser tombol pemutar" title="Geser">
                    <GripIcon size={18} />
                </button>
                <button
                    type="button"
                    className="smp-dock-main"
                    onClick={controller.openPanel}
                    aria-label="Buka panel pemutar musik"
                    aria-expanded={state.panelOpen}
                >
                    <Equalizer playing={state.isPlaying} />
                    <span className="smp-dock-meta">
                        <strong>{track?.title || 'Music Player'}</strong>
                        <small>{track?.artist || 'Pilih lagu untuk memutar'}</small>
                    </span>
                </button>
                <button
                    type="button"
                    className="smp-dock-play"
                    onClick={controller.toggle}
                    aria-label={state.isPlaying ? 'Jeda' : 'Putar'}
                >
                    {state.isPlaying ? <PauseIcon size={20} /> : <PlayIcon size={20} />}
                </button>
                <button
                    type="button"
                    className="smp-dock-toggle"
                    onClick={controller.togglePanel}
                    aria-label={state.panelOpen ? 'Tutup panel pemutar' : 'Buka panel pemutar musik'}
                >
                    {state.panelOpen ? <MinimizeIcon size={18} /> : <MusicIcon size={18} />}
                </button>
            </div>

            {state.notice && (
                <div className="smp-notice" role="status" aria-live="polite">
                    <Cover track={{ coverUrl: state.notice.coverUrl }} className="smp-cover-sm" />
                    <span className="smp-notice-meta">
                        <small>Now playing</small>
                        <strong>{state.notice.title}</strong>
                        <span>{state.notice.artist}</span>
                    </span>
                    <button type="button" className="smp-icon-btn" onClick={controller.openPanel} aria-label="Buka panel pemutar">
                        <MusicIcon size={18} />
                    </button>
                </div>
            )}
        </div>
    );
}
