export function createMemoryStorage(initial = {}) {
    let state = { ...initial };
    return {
        read() {
            return { ...state };
        },
        write(value) {
            state = { ...value };
        },
        clear() {
            state = {};
        },
    };
}

export function createBrowserStorage(key) {
    const storageKey = key || 'smaga.music.player.v1';

    return {
        read() {
            try {
                const raw = window.localStorage.getItem(storageKey);
                const parsed = raw ? JSON.parse(raw) : {};
                return parsed && typeof parsed === 'object' ? parsed : {};
            } catch {
                return {};
            }
        },
        write(value) {
            try {
                window.localStorage.setItem(storageKey, JSON.stringify(value));
            } catch {
                // Penyimpanan lokal bisa diblokir (mode privat); player tetap jalan.
            }
        },
        clear() {
            try {
                window.localStorage.removeItem(storageKey);
            } catch {
                // abaikan
            }
        },
    };
}
