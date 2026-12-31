import React, { useCallback, useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Button, TitleBar } from '@react95/core';
import '@react95/core/themes/win95.css';
import '../css/miscellaneous.css';

const config = JSON.parse(document.getElementById('misc-config')?.textContent || '{}');
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

const STATUS_MESSAGES = {
    400: 'Permintaan tidak valid.',
    401: 'Sesi berakhir. Silakan masuk lagi.',
    403: 'Akun ini tidak memiliki izin untuk aksi tersebut.',
    404: 'Data tidak ditemukan.',
    413: 'Berkas terlalu besar untuk diunggah.',
    419: 'Sesi berakhir. Silakan masuk lagi.',
    429: 'Terlalu sering. Tunggu sebentar lalu coba lagi.',
};

const TYPE_META = {
    static: { label: 'HTML', glyph: 'HTML', badge: 'html' },
    php: { label: 'PHP', glyph: 'PHP', badge: 'php' },
    url: { label: 'URL', glyph: 'URL', badge: 'url' },
    integrated: { label: 'Terintegrasi', glyph: 'APP', badge: 'integrated' },
    youtube: { label: 'YouTube', glyph: 'YT', badge: 'youtube' },
};

const STATUS_LABEL = {
    pending: 'Menunggu',
    active: 'Aktif',
    inactive: 'Nonaktif',
};

function typeMeta(app) {
    return TYPE_META[app.source_type] || { label: app.type_label || 'Aplikasi', glyph: 'APP', badge: 'url' };
}

function statusLabel(status) {
    return STATUS_LABEL[status] || status;
}

function iframeSandbox(app) {
    switch (app.source_type) {
        case 'static':
            return 'allow-forms allow-scripts allow-downloads allow-modals allow-popups';
        case 'url':
            return 'allow-forms allow-scripts allow-same-origin allow-downloads allow-modals allow-popups allow-popups-to-escape-sandbox';
        case 'youtube':
            return 'allow-scripts allow-same-origin allow-presentation allow-popups';
        case 'integrated':
            return 'allow-forms allow-scripts allow-same-origin allow-downloads allow-modals allow-popups';
        default:
            return 'allow-scripts';
    }
}

function iframeAllow(app) {
    if (app.source_type === 'youtube') {
        return 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen';
    }

    return 'fullscreen; autoplay; clipboard-write; encrypted-media; picture-in-picture';
}

async function requestJson(url, options = {}) {
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), options.timeout ?? 20000);
    const { timeout: _timeout, headers, ...fetchOptions } = options;

    try {
        const response = await fetch(url, {
            credentials: 'same-origin',
            ...fetchOptions,
            signal: controller.signal,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(headers || {}),
            },
        });
        const contentType = response.headers.get('content-type') || '';
        const payload = contentType.includes('application/json')
            ? await response.json().catch(() => ({}))
            : {};

        if (response.status === 401 || response.status === 419 || (response.redirected && response.url.includes('/login'))) {
            if (config.loginUrl) {
                window.location.assign(config.loginUrl);
            }
            throw new Error(STATUS_MESSAGES[response.status] || 'Sesi berakhir. Silakan masuk lagi.');
        }
        if (!contentType.includes('application/json')) {
            throw new Error(`Respons server tidak valid (HTTP ${response.status}). Coba muat ulang halaman.`);
        }
        if (!response.ok || payload.ok !== true) {
            const firstError = Object.values(payload.errors || {}).flat()[0];
            throw new Error(firstError || payload.message || STATUS_MESSAGES[response.status] || `Permintaan gagal (HTTP ${response.status}).`);
        }

        return payload;
    } catch (error) {
        if (error?.name === 'AbortError') {
            throw new Error('Waktu habis. Periksa koneksi lalu coba lagi.');
        }
        if (error instanceof TypeError) {
            throw new Error('Server tidak terjangkau. Periksa koneksi lalu coba lagi.');
        }
        throw error;
    } finally {
        window.clearTimeout(timeout);
    }
}

function MiscellaneousApp() {
    const [apps, setApps] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');
    const [busy, setBusy] = useState(false);
    const [windows, setWindows] = useState([]);
    const [activeWindow, setActiveWindow] = useState(null);
    const [startOpen, setStartOpen] = useState(false);
    const [now, setNow] = useState(() => new Date());
    const desktopRef = useRef(null);
    const windowsRef = useRef([]);
    const windowRefs = useRef(new Map());
    const activeWindowRef = useRef(null);
    const zIndexRef = useRef(10);
    const startRef = useRef(null);

    const setActive = useCallback((id) => {
        activeWindowRef.current = id;
        setActiveWindow(id);
    }, []);

    const setWindowsSafe = useCallback((updater) => {
        const next = typeof updater === 'function' ? updater(windowsRef.current) : updater;
        windowsRef.current = next;
        setWindows(next);
    }, []);

    const loadApps = useCallback(async (silent = false) => {
        if (!silent) {
            setLoading(true);
        }
        setError('');
        try {
            const payload = await requestJson(config.listUrl);
            setApps(payload.data || []);
        } catch (loadError) {
            setError(loadError.message || 'Daftar aplikasi gagal dimuat.');
        } finally {
            if (!silent) {
                setLoading(false);
            }
        }
    }, []);

    useEffect(() => {
        loadApps();
    }, [loadApps]);

    useEffect(() => {
        const timer = window.setInterval(() => setNow(new Date()), 30_000);
        return () => window.clearInterval(timer);
    }, []);

    useEffect(() => {
        const activeIds = new Set(
            apps.filter((app) => app.status === 'active' && app.launch_url).map((app) => app.id)
        );
        if (!windowsRef.current.length || windowsRef.current.every((item) => activeIds.has(item.id))) {
            return;
        }
        const next = windowsRef.current.filter((item) => activeIds.has(item.id));
        setWindowsSafe(next);
        if (!next.some((item) => item.id === activeWindowRef.current && !item.minimized)) {
            const top = next.filter((item) => !item.minimized).sort((a, b) => b.zIndex - a.zIndex)[0];
            setActive(top?.id ?? null);
        }
    }, [apps, setActive, setWindowsSafe]);

    useEffect(() => {
        if (!startOpen) {
            return undefined;
        }
        const closeOnOutside = (event) => {
            if (startRef.current && !startRef.current.contains(event.target)) {
                setStartOpen(false);
            }
        };
        const closeOnEscape = (event) => {
            if (event.key === 'Escape') {
                setStartOpen(false);
            }
        };
        document.addEventListener('pointerdown', closeOnOutside);
        document.addEventListener('keydown', closeOnEscape);
        return () => {
            document.removeEventListener('pointerdown', closeOnOutside);
            document.removeEventListener('keydown', closeOnEscape);
        };
    }, [startOpen]);

    useEffect(() => {
        const syncFullscreen = () => {
            const fullscreenElement = document.fullscreenElement;
            const next = windowsRef.current.map((item) => ({
                ...item,
                fullscreen: windowRefs.current.get(item.id) === fullscreenElement,
            }));
            if (next.some((item, index) => item.fullscreen !== windowsRef.current[index]?.fullscreen)) {
                setWindowsSafe(next);
            }
        };
        document.addEventListener('fullscreenchange', syncFullscreen);
        return () => document.removeEventListener('fullscreenchange', syncFullscreen);
    }, [setWindowsSafe]);

    useEffect(() => {
        const exitFallbackOnEscape = (event) => {
            if (event.key !== 'Escape' || document.fullscreenElement) {
                return;
            }
            if (!windowsRef.current.some((item) => item.fullscreen)) {
                return;
            }
            setWindowsSafe((current) => current.map((item) => ({ ...item, fullscreen: false })));
        };
        document.addEventListener('keydown', exitFallbackOnEscape);
        return () => document.removeEventListener('keydown', exitFallbackOnEscape);
    }, [setWindowsSafe]);

    const updateWindow = useCallback((id, changes) => {
        setWindowsSafe((current) => current.map((item) => (
            item.id === id ? { ...item, ...changes } : item
        )));
    }, [setWindowsSafe]);

    const focusWindow = useCallback((id) => {
        const target = windowsRef.current.find((item) => item.id === id);
        if (!target) {
            return;
        }
        const nextZIndex = ++zIndexRef.current;
        setWindowsSafe((current) => current.map((item) => (
            item.id === id ? { ...item, minimized: false, zIndex: nextZIndex } : item
        )));
        setActive(id);
    }, [setActive, setWindowsSafe]);

    const openApp = useCallback((app) => {
        if (!app || !app.launch_url || app.source_type === 'php') {
            return;
        }
        setStartOpen(false);
        if (windowsRef.current.some((item) => item.id === app.id)) {
            focusWindow(app.id);
            return;
        }
        const nextZIndex = ++zIndexRef.current;
        const offset = windowsRef.current.length % 4;
        setWindowsSafe((current) => {
            if (current.some((item) => item.id === app.id)) {
                return current;
            }
            return [
                ...current,
                {
                    id: app.id,
                    app,
                    minimized: false,
                    maximized: false,
                    fullscreen: false,
                    loading: true,
                    frameKey: 0,
                    left: 18 + offset * 24,
                    top: 20 + offset * 22,
                    zIndex: nextZIndex,
                },
            ];
        });
        setActive(app.id);
    }, [focusWindow, setActive, setWindowsSafe]);

    const closeWindow = useCallback((id) => {
        const next = windowsRef.current.filter((item) => item.id !== id);
        setWindowsSafe(next);
        if (activeWindowRef.current === id) {
            const top = next.filter((item) => !item.minimized).sort((a, b) => b.zIndex - a.zIndex)[0];
            setActive(top?.id ?? null);
        }
    }, [setActive, setWindowsSafe]);

    const minimizeWindow = useCallback((id) => {
        const current = windowsRef.current;
        const target = current.find((item) => item.id === id);
        if (!target) {
            return;
        }
        const next = current.map((item) => (item.id === id ? { ...item, minimized: true } : item));
        setWindowsSafe(next);
        if (activeWindowRef.current === id) {
            const top = next.filter((item) => !item.minimized).sort((a, b) => b.zIndex - a.zIndex)[0];
            setActive(top?.id ?? null);
        }
    }, [setActive, setWindowsSafe]);

    const toggleMaximize = useCallback((id) => {
        const target = windowsRef.current.find((item) => item.id === id);
        if (!target) {
            return;
        }
        updateWindow(id, { maximized: !target.maximized, fullscreen: false });
    }, [updateWindow]);

    const reloadWindow = useCallback((id) => {
        const target = windowsRef.current.find((item) => item.id === id);
        if (!target) {
            return;
        }
        updateWindow(id, { loading: true, frameKey: (target.frameKey || 0) + 1 });
    }, [updateWindow]);

    const toggleFullscreen = useCallback(async (item) => {
        const element = windowRefs.current.get(item.id);
        if (!element) {
            return;
        }
        if (item.fullscreen || document.fullscreenElement === element) {
            updateWindow(item.id, { fullscreen: false });
            if (document.fullscreenElement) {
                try {
                    await document.exitFullscreen();
                } catch (_exitError) {
                    // Abaikan; status layar penuh disinkronkan oleh event fullscreenchange.
                }
            }
            return;
        }
        // Aktifkan kelas lebih dulu agar fallback CSS tetap bekerja walau Fullscreen API tertunda/ditolak.
        updateWindow(item.id, { fullscreen: true });
        if (element.requestFullscreen) {
            try {
                await element.requestFullscreen();
            } catch (_fullscreenError) {
                // Browser menolak Fullscreen API; fallback CSS sudah aktif.
            }
        }
    }, [updateWindow]);

    const submit = async (event) => {
        event.preventDefault();
        setBusy(true);
        setError('');
        setNotice('');
        const form = event.currentTarget;
        try {
            const response = await requestJson(config.storeUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                body: new FormData(form),
            });
            form.reset();
            setNotice(response.message || 'Aplikasi ditambahkan.');
            await loadApps(true);
        } catch (submitError) {
            setError(submitError.message || 'Aplikasi gagal ditambahkan.');
        } finally {
            setBusy(false);
        }
    };

    const setStatus = async (app, status) => {
        setBusy(true);
        setError('');
        setNotice('');
        try {
            const response = await requestJson(config.statusUrl.replace('__APP__', app.id), {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ status }),
            });
            if (status !== 'active') {
                closeWindow(app.id);
            }
            setNotice(response.message || 'Status aplikasi diubah.');
            await loadApps(true);
        } catch (statusError) {
            setError(statusError.message || 'Status aplikasi gagal diubah.');
        } finally {
            setBusy(false);
        }
    };

    const deleteApp = async (app) => {
        if (!window.confirm(`Hapus aplikasi "${app.name}" beserta berkas privatnya?`)) {
            return;
        }
        setBusy(true);
        setError('');
        setNotice('');
        try {
            const response = await requestJson(config.deleteUrl.replace('__APP__', app.id), {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken },
            });
            closeWindow(app.id);
            setNotice(response.message || 'Aplikasi dihapus.');
            await loadApps(true);
        } catch (deleteError) {
            setError(deleteError.message || 'Aplikasi gagal dihapus.');
        } finally {
            setBusy(false);
        }
    };

    const startDrag = (event, item) => {
        if (event.target.closest('button') || item.maximized || item.fullscreen) {
            return;
        }
        if (window.matchMedia('(max-width: 700px)').matches) {
            return;
        }
        const desktop = desktopRef.current?.getBoundingClientRect();
        if (!desktop) {
            return;
        }
        const titlebar = event.currentTarget;
        const offsetX = event.clientX - desktop.left - item.left;
        const offsetY = event.clientY - desktop.top - item.top;
        titlebar.setPointerCapture(event.pointerId);
        const move = (moveEvent) => {
            if (moveEvent.pointerId !== event.pointerId) {
                return;
            }
            updateWindow(item.id, {
                left: Math.max(0, Math.min(moveEvent.clientX - desktop.left - offsetX, desktop.width - 300)),
                top: Math.max(0, Math.min(moveEvent.clientY - desktop.top - offsetY, desktop.height - 70)),
            });
        };
        const stop = (stopEvent) => {
            if (stopEvent.pointerId !== event.pointerId) {
                return;
            }
            titlebar.removeEventListener('pointermove', move);
            titlebar.removeEventListener('pointerup', stop);
            titlebar.removeEventListener('pointercancel', stop);
        };
        titlebar.addEventListener('pointermove', move);
        titlebar.addEventListener('pointerup', stop);
        titlebar.addEventListener('pointercancel', stop);
    };

    const visibleApps = apps.filter((app) => app.status === 'active' && app.launch_url && app.source_type !== 'php');

    return (
        <div className="misc-app">
            <header className="misc-heading">
                <div>
                    <h1>Miscellaneous</h1>
                    <p>Buka aplikasi yang sudah disetujui di ruang kerja.</p>
                </div>
                <div className="misc-heading-actions">
                    <Button type="button" onClick={() => loadApps(true)} disabled={loading || busy}>
                        Muat ulang
                    </Button>
                    <span className="misc-system-label">Ruang kerja</span>
                </div>
            </header>

            {error && <p className="misc-message misc-error" role="alert">{error}</p>}
            {notice && <p className="misc-message misc-notice" role="status">{notice}</p>}

            <section className="misc-desktop" aria-label="Ruang kerja aplikasi">
                <div className="misc-icons" aria-label="Aplikasi tersedia">
                    {loading ? (
                        <p className="misc-desktop-message" role="status">Memuat daftar aplikasi...</p>
                    ) : visibleApps.length ? visibleApps.map((app) => {
                        const meta = typeMeta(app);
                        return (
                            <button
                                className="misc-app-icon"
                                key={app.id}
                                type="button"
                                onClick={() => openApp(app)}
                                aria-label={`Buka aplikasi ${app.name} (${meta.label})`}
                                title={`${app.name} — ${meta.label}`}
                            >
                                <span className={`misc-icon-glyph is-${meta.badge}`} aria-hidden="true">
                                    {meta.glyph}
                                </span>
                                <span>{app.name}</span>
                            </button>
                        );
                    }) : (
                        <p className="misc-desktop-message">
                            {error ? 'Daftar aplikasi tidak tersedia.' : 'Belum ada aplikasi yang disetujui.'}
                        </p>
                    )}
                </div>

                <div className="misc-window-layer" ref={desktopRef}>
                    {windows.map((item) => {
                        const meta = typeMeta(item.app);
                        const itemActive = activeWindow === item.id;
                        return (
                            <section
                                className={[
                                    'window',
                                    'misc-window',
                                    itemActive ? 'is-active' : '',
                                    item.maximized ? 'is-maximized' : '',
                                    item.minimized ? 'is-minimized' : '',
                                    item.fullscreen ? 'is-fullscreen' : '',
                                ].filter(Boolean).join(' ')}
                                key={item.id}
                                ref={(element) => {
                                    if (element) {
                                        windowRefs.current.set(item.id, element);
                                    } else {
                                        windowRefs.current.delete(item.id);
                                    }
                                }}
                                style={{
                                    '--window-left': `${item.left}px`,
                                    '--window-top': `${item.top}px`,
                                    zIndex: item.zIndex,
                                }}
                                aria-label={`${item.app.name}, jendela aplikasi`}
                                onPointerDown={() => focusWindow(item.id)}
                            >
                                <TitleBar
                                    active={itemActive}
                                    title={item.app.name}
                                    className="misc-titlebar"
                                    onPointerDown={(event) => startDrag(event, item)}
                                    onDoubleClick={(event) => {
                                        if (!event.target.closest('button')) {
                                            toggleMaximize(item.id);
                                        }
                                    }}
                                >
                                    <TitleBar.OptionsBox>
                                        <TitleBar.Minimize
                                            aria-label={`Minimalkan ${item.app.name}`}
                                            title="Minimalkan"
                                            onClick={() => minimizeWindow(item.id)}
                                        />
                                        {item.maximized ? (
                                            <TitleBar.Restore
                                                aria-label={`Pulihkan ${item.app.name}`}
                                                title="Pulihkan"
                                                onClick={() => toggleMaximize(item.id)}
                                            />
                                        ) : (
                                            <TitleBar.Maximize
                                                aria-label={`Maksimalkan ${item.app.name}`}
                                                title="Maksimalkan"
                                                onClick={() => toggleMaximize(item.id)}
                                            />
                                        )}
                                        <button
                                            className="misc-title-button"
                                            type="button"
                                            aria-label={item.fullscreen ? `Keluar layar penuh ${item.app.name}` : `Layar penuh ${item.app.name}`}
                                            title={item.fullscreen ? 'Keluar layar penuh' : 'Layar penuh'}
                                            onClick={() => toggleFullscreen(item)}
                                        >
                                            <svg width="10" height="10" viewBox="0 0 10 10" aria-hidden="true">
                                                <path d="M1 4V1h3M6 1h3v3M9 6v3H6M4 9H1V6" fill="none" stroke="currentColor" strokeWidth="1.2" />
                                            </svg>
                                        </button>
                                        <TitleBar.Close
                                            aria-label={`Tutup ${item.app.name}`}
                                            title="Tutup"
                                            onClick={() => closeWindow(item.id)}
                                        />
                                    </TitleBar.OptionsBox>
                                </TitleBar>
                                <div className="window-body misc-window-body">
                                    <div className="misc-window-tools">
                                        <span className={`misc-badge is-${meta.badge} misc-window-type`}>{meta.label}</span>
                                        {item.app.download_url && (
                                            <a className="misc-tool-link" href={item.app.download_url} download>
                                                Unduh
                                            </a>
                                        )}
                                        {item.app.open_url && (
                                            <a
                                                className="misc-tool-link"
                                                href={item.app.open_url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                Buka di tab baru
                                            </a>
                                        )}
                                        <button className="misc-tool-link" type="button" onClick={() => reloadWindow(item.id)}>
                                            Muat ulang
                                        </button>
                                    </div>
                                    <div className="misc-frame-wrap">
                                        <iframe
                                            key={`${item.id}-${item.frameKey || 0}`}
                                            src={item.app.launch_url}
                                            title={item.app.name}
                                            sandbox={iframeSandbox(item.app)}
                                            allow={iframeAllow(item.app)}
                                            referrerPolicy="no-referrer"
                                            onLoad={() => updateWindow(item.id, { loading: false })}
                                        />
                                        {item.loading && (
                                            <div className="misc-frame-loading" role="status">
                                                <span className="misc-spinner" aria-hidden="true" />
                                                <span>Memuat {item.app.name}...</span>
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </section>
                        );
                    })}
                </div>

                <div className="misc-taskbar" aria-label="Bilah tugas">
                    <div className="misc-start-wrap" ref={startRef}>
                        <Button
                            className="misc-start-button"
                            type="button"
                            onClick={() => setStartOpen((open) => !open)}
                            aria-haspopup="menu"
                            aria-expanded={startOpen}
                        >
                            Ruang kerja
                        </Button>
                        {startOpen && (
                            <div className="misc-start-menu" role="menu" aria-label="Daftar aplikasi">
                                <span className="misc-start-menu-title">Aplikasi</span>
                                {visibleApps.length ? visibleApps.map((app) => {
                                    const meta = typeMeta(app);
                                    return (
                                        <button
                                            className="misc-start-item"
                                            key={app.id}
                                            type="button"
                                            role="menuitem"
                                            onClick={() => openApp(app)}
                                        >
                                            <span className={`misc-icon-glyph is-${meta.badge}`} aria-hidden="true">
                                                {meta.glyph}
                                            </span>
                                            <span>{app.name}</span>
                                        </button>
                                    );
                                }) : (
                                    <span className="misc-start-item">Belum ada aplikasi aktif.</span>
                                )}
                            </div>
                        )}
                    </div>
                    <div className="misc-task-list">
                        {windows.map((item) => (
                            <Button
                                className={`misc-task-button${activeWindow === item.id ? ' is-active' : ''}`}
                                key={item.id}
                                type="button"
                                aria-pressed={activeWindow === item.id}
                                title={item.app.name}
                                onClick={() => {
                                    if (activeWindow === item.id && !item.minimized) {
                                        minimizeWindow(item.id);
                                    } else {
                                        focusWindow(item.id);
                                    }
                                }}
                            >
                                {item.app.name}
                            </Button>
                        ))}
                    </div>
                    <span className="misc-clock" aria-label="Waktu lokal">
                        {new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' }).format(now)}
                    </span>
                </div>
            </section>

            {config.canManage && (
                <section className="window misc-manager" aria-labelledby="misc-manager-title">
                    <TitleBar title="Pengelola aplikasi" active />
                    <div className="window-body">
                        <h2 id="misc-manager-title">Pengelola aplikasi</h2>
                        <p className="misc-manager-note">
                            Berkas disimpan privat. Aplikasi baru menunggu persetujuan Developer.
                            PHP lokal tidak dijalankan tanpa runtime terisolasi dan tidak dapat diunduh.
                        </p>

                        <div className="misc-forms">
                            <form onSubmit={submit}>
                                <h3>Unggah HTML / PHP / ZIP</h3>
                                <label htmlFor="misc-name-file">Nama aplikasi</label>
                                <input id="misc-name-file" name="name" type="text" maxLength="120" required />
                                <label htmlFor="misc-file">Berkas HTML, HTM, PHP, atau ZIP</label>
                                <input id="misc-file" name="file" type="file" accept=".html,.htm,.php,.zip" required />
                                <small>ZIP harus memuat index.html atau index.php pada folder utama.</small>
                                <Button type="submit" disabled={busy}>
                                    {busy ? 'Menyimpan...' : 'Unggah aplikasi'}
                                </Button>
                            </form>

                            <form onSubmit={submit}>
                                <h3>URL deployment</h3>
                                <input type="hidden" name="kind" value="url" />
                                <label htmlFor="misc-name-url">Nama aplikasi deployment</label>
                                <input id="misc-name-url" name="name" type="text" maxLength="120" required />
                                <label htmlFor="misc-url">URL deployment (HTTPS)</label>
                                <input id="misc-url" name="url" type="url" placeholder="https://contoh.domain/aplikasi" required />
                                <small>Harus HTTPS dan berada di domain yang berbeda dari dashboard.</small>
                                <Button type="submit" disabled={busy}>
                                    {busy ? 'Menyimpan...' : 'Daftarkan URL'}
                                </Button>
                            </form>

                            <form onSubmit={submit}>
                                <h3>Embed YouTube</h3>
                                <input type="hidden" name="kind" value="youtube" />
                                <label htmlFor="misc-name-youtube">Nama video</label>
                                <input id="misc-name-youtube" name="name" type="text" maxLength="120" required />
                                <label htmlFor="misc-youtube-url">URL video YouTube</label>
                                <input
                                    id="misc-youtube-url"
                                    name="url"
                                    type="url"
                                    placeholder="https://www.youtube.com/watch?v=..."
                                    required
                                />
                                <small>Tautan watch, shorts, live, embed, atau youtu.be.</small>
                                <Button type="submit" disabled={busy}>
                                    {busy ? 'Menyimpan...' : 'Tambahkan YouTube'}
                                </Button>
                            </form>

                            <form onSubmit={submit}>
                                <h3>Aplikasi terintegrasi</h3>
                                <input type="hidden" name="kind" value="integrated" />
                                <label htmlFor="misc-name-integrated">Nama aplikasi</label>
                                <input id="misc-name-integrated" name="name" type="text" maxLength="120" required />
                                <label htmlFor="misc-path">Path internal website</label>
                                <input id="misc-path" name="path" type="text" maxLength="2048" placeholder="/dashboard/music" required />
                                <small>Halaman GET internal yang sudah tertanam di website ini.</small>
                                <Button type="submit" disabled={busy}>
                                    {busy ? 'Menyimpan...' : 'Tambahkan aplikasi'}
                                </Button>
                            </form>
                        </div>

                        <h3>Aplikasi terdaftar</h3>
                        {loading ? (
                            <p role="status">Memuat daftar aplikasi...</p>
                        ) : apps.length === 0 ? (
                            <p>Belum ada aplikasi. Unggah HTML/ZIP, daftarkan URL, embed YouTube, atau tambahkan aplikasi terintegrasi.</p>
                        ) : (
                            <ul className="misc-review-list">
                                {apps.map((app) => {
                                    const meta = typeMeta(app);
                                    return (
                                        <li key={app.id}>
                                            <div>
                                                <strong>{app.name}</strong>
                                                <div className="misc-review-meta">
                                                    <span className={`misc-badge is-${meta.badge}`}>{meta.label}</span>
                                                    <span className={`misc-status-badge is-${app.status}`}>{statusLabel(app.status)}</span>
                                                </div>
                                                {app.source_type === 'php' && (
                                                    <small>Runtime PHP terisolasi belum tersedia. Aplikasi tidak dapat dijalankan atau diunduh.</small>
                                                )}
                                            </div>
                                            <div className="misc-review-actions">
                                                {app.download_url && (
                                                    <a className="misc-tool-link" href={app.download_url} download>
                                                        Unduh
                                                    </a>
                                                )}
                                                {app.source_type !== 'php' && app.status !== 'active' && (
                                                    <Button type="button" disabled={busy} onClick={() => setStatus(app, 'active')}>
                                                        Setujui &amp; aktifkan
                                                    </Button>
                                                )}
                                                {app.status === 'active' && (
                                                    <Button type="button" disabled={busy} onClick={() => setStatus(app, 'inactive')}>
                                                        Nonaktifkan
                                                    </Button>
                                                )}
                                                <Button type="button" disabled={busy} onClick={() => deleteApp(app)}>
                                                    Hapus
                                                </Button>
                                            </div>
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </div>
                </section>
            )}
        </div>
    );
}

const rootElement = document.getElementById('misc-app');
if (rootElement) {
    createRoot(rootElement).render(<MiscellaneousApp />);
}
