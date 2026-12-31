import React from 'react';
import { createRoot } from 'react-dom/client';
import stylesText from './styles.css?inline';
import { PlayerController } from './core/player-controller.js';
import { MusicPlayerApp } from './ui/MusicPlayerApp.jsx';

let activeInstance = null;

/**
 * Memasang Music Player ke satu elemen target. Satu dokumen hanya memiliki
 * satu instance aktif (DocumentHost): mount kedua pada target berbeda akan
 * menggantikan instance sebelumnya agar tidak ada dua audio yang berjalan.
 *
 * @param {object} options
 * @param {Element} options.target Elemen mounting dari host.
 * @param {object} [options.config] Konfigurasi tampilan, fitur, dan perilaku.
 * @param {{ listTracks: () => Promise<object[]> }} options.source Adapter data.
 * @param {{ read: () => object, write: (value: object) => void }} [options.storage]
 */
export function mountMusicPlayer({ target, config = {}, source, storage } = {}) {
    const mountTarget = target || (typeof document !== 'undefined' ? document.querySelector('#smaga-music-player-root') : null);
    if (!mountTarget || typeof mountTarget.attachShadow !== 'function') {
        throw new Error('Music Player membutuhkan elemen mounting yang valid.');
    }

    // Instance lama (mis. sisa hot reload) dilepas lebih dulu.
    if (mountTarget.__smagaMusicPlayerControl) {
        return mountTarget.__smagaMusicPlayerControl;
    }
    if (activeInstance && activeInstance.target !== mountTarget) {
        activeInstance.destroy();
    }

    const controller = new PlayerController({ source, storage, config });
    const shadow = mountTarget.shadowRoot || mountTarget.attachShadow({ mode: 'open' });
    shadow.replaceChildren();

    const style = document.createElement('style');
    style.textContent = stylesText;
    shadow.appendChild(style);
    const container = document.createElement('div');
    shadow.appendChild(container);

    const reactRoot = createRoot(container);
    reactRoot.render(<MusicPlayerApp controller={controller} />);
    controller.init();

    const getState = () => controller.getState();

    const api = {
        target: mountTarget,
        version: '1.0.0',
        getState,
        subscribe: controller.subscribe,
        play: () => controller.toggle(),
        playTrack: (index) => controller.playIndex(index, { reason: 'user' }),
        pause: () => {
            if (controller.getState().isPlaying) controller.toggle();
        },
        next: () => controller.next(false),
        previous: () => controller.previous(),
        seek: (seconds) => controller.seek(seconds),
        setVolume: (value) => controller.setVolume(value),
        preview: (track) => controller.previewTrack(track),
        refresh: (options) => controller.reloadTracks(options),
        open: () => controller.openPanel(),
        close: () => controller.closePanel(),
        toggle: () => controller.togglePanel(),
        setAppearance: (patch) => controller.setAppearance(patch),
        destroy: () => {
            if (activeInstance === api) activeInstance = null;
            try {
                reactRoot.unmount();
            } catch {
                // React root mungkin sudah dilepas oleh HMR.
            }
            controller.destroy();
            delete mountTarget.__smagaMusicPlayerControl;
        },
    };

    activeInstance = api;
    mountTarget.__smagaMusicPlayerControl = api;
    return api;
}

export { PlayerController } from './core/player-controller.js';
export { parseLrc, findActiveLyricIndex, formatTime } from './core/lrc.js';
export { createAudioEngine } from './core/audio-engine.js';
export { createMemoryStorage, createBrowserStorage } from './core/storage.js';
export { DEFAULT_CONFIG } from './core/player-controller.js';
