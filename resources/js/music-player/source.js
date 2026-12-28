/**
 * Adapter host untuk backend Administrator SMAGA.
 * Satu-satunya bagian yang tahu format JSON server dan URL endpoint.
 */
export function createHttpSource(listUrl) {
    if (!listUrl) {
        throw new Error('Music Player: listUrl belum dikonfigurasi.');
    }

    return {
        async listTracks() {
            const response = await fetch(listUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            let payload = null;
            try {
                payload = await response.json();
            } catch {
                payload = null;
            }
            if (!response.ok || !payload || payload.ok !== true) {
                throw new Error(payload?.message || `Daftar lagu gagal dimuat (HTTP ${response.status}).`);
            }
            return Array.isArray(payload.data) ? payload.data : [];
        },
    };
}

export function resolveHostTone(configuredTone) {
    if (configuredTone !== 'auto') return configuredTone === 'dark' ? 'dark' : 'light';
    const attr = document.documentElement.getAttribute('data-theme');
    if (attr === 'dark') return 'dark';
    if (attr === 'light') return 'light';
    return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}
