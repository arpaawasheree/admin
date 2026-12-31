import { mountMusicPlayer, createBrowserStorage } from './index.jsx';
import { createHttpSource, resolveHostTone } from '../../../resources/js/music-player/source.js';

function boot() {
    const root = document.getElementById('smaga-music-player-root');
    const configElement = document.getElementById('smaga-music-player-config');
    if (!root || !configElement) return;

    let config;
    try {
        config = JSON.parse(configElement.textContent || '{}');
    } catch (error) {
        console.warn('[music-player] Konfigurasi host tidak valid.', error);
        return;
    }

    let source;
    try {
        source = createHttpSource(config.source?.listUrl);
    } catch (error) {
        console.warn('[music-player]', error);
        return;
    }

    const tone = resolveHostTone(config.appearance?.tone);
    const player = mountMusicPlayer({
        target: root,
        config: {
            ...config,
            appearance: { ...(config.appearance || {}), tone },
        },
        source,
        storage: createBrowserStorage(config.behavior?.storageKey),
    });

    window.SmagaMusicPlayer = player;

    // Tema admin bisa berubah tanpa reload; host memberi tahu addon lewat API publik.
    let observer = null;
    if (config.appearance?.tone === 'auto') {
        observer = new MutationObserver(() => {
            player.setAppearance({ tone: resolveHostTone('auto') });
        });
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    }

    const cleanup = () => {
        observer?.disconnect();
        player.destroy();
        if (window.SmagaMusicPlayer === player) delete window.SmagaMusicPlayer;
    };
    window.addEventListener('pagehide', (event) => {
        if (!event.persisted) cleanup();
    });
    document.dispatchEvent(new CustomEvent('smaga:music-player-ready', { detail: player }));

    if (import.meta.hot) {
        import.meta.hot.dispose(cleanup);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
