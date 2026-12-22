import React, { useCallback, useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Button, TitleBar } from '@react95/core';
import '@react95/core/themes/win95.css';
import '98.css';
import '../css/miscellaneous.css';

const config = JSON.parse(document.getElementById('misc-config')?.textContent || '{}');
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

function requestError(payload, fallback) {
    return payload?.message || Object.values(payload?.errors || {}).flat()[0] || fallback;
}

function MiscellaneousApp() {
    const [apps, setApps] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');
    const [busy, setBusy] = useState(false);
    const [windows, setWindows] = useState([]);
    const [activeWindow, setActiveWindow] = useState(null);
    const [zIndex, setZIndex] = useState(10);
    const [now, setNow] = useState(() => new Date());
    const desktopRef = useRef(null);

    const loadApps = useCallback(async () => {
        setLoading(true);
        setError('');
        try {
            const response = await fetch(config.listUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const payload = await response.json();
            if (!response.ok || payload.ok !== true) {
                throw new Error(requestError(payload, 'Daftar aplikasi gagal dimuat.'));
            }
            setApps(payload.data || []);
        } catch (loadError) {
            setError(loadError.message || 'Daftar aplikasi gagal dimuat.');
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        loadApps();
    }, [loadApps]);

    useEffect(() => {
        const timer = window.setInterval(() => setNow(new Date()), 30_000);
        return () => window.clearInterval(timer);
    }, []);

    const focusWindow = (id) => {
        setZIndex((current) => current + 1);
        setActiveWindow(id);
        setWindows((current) => current.map((item) => (
            item.id === id ? { ...item, minimized: false, zIndex: zIndex + 1 } : item
        )));
    };

    const openApp = (app) => {
        if (!app.launch_url || app.source_type === 'php') {
            return;
        }
        const existing = windows.find((item) => item.id === app.id);
        if (existing) {
            focusWindow(app.id);
            return;
        }
        const nextZIndex = zIndex + 1;
        setZIndex(nextZIndex);
        setActiveWindow(app.id);
        setWindows((current) => [
            ...current,
            {
                id: app.id,
                app,
                minimized: false,
                maximized: false,
                left: 18 + (current.length % 4) * 24,
                top: 20 + (current.length % 4) * 22,
                zIndex: nextZIndex,
            },
        ]);
    };

    const updateWindow = (id, changes) => {
        setWindows((current) => current.map((item) => (
            item.id === id ? { ...item, ...changes } : item
        )));
    };

    const closeWindow = (id) => {
        setWindows((current) => current.filter((item) => item.id !== id));
        if (activeWindow === id) {
            const remaining = windows.filter((item) => item.id !== id && !item.minimized);
            setActiveWindow(remaining.at(-1)?.id || null);
        }
    };

    const submit = async (event) => {
        event.preventDefault();
        setBusy(true);
        setError('');
        setNotice('');
        try {
            const form = event.currentTarget;
            const response = await fetch(config.storeUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                credentials: 'same-origin',
                body: new FormData(form),
            });
            const payload = await response.json();
            if (!response.ok || payload.ok !== true) {
                throw new Error(requestError(payload, 'Aplikasi gagal ditambahkan.'));
            }
            form.reset();
            setNotice(payload.message);
            await loadApps();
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
            const response = await fetch(config.statusUrl.replace('__APP__', app.id), {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ status }),
            });
            const payload = await response.json();
            if (!response.ok || payload.ok !== true) {
                throw new Error(requestError(payload, 'Status aplikasi gagal diubah.'));
            }
            setNotice(payload.message);
            await loadApps();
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
            const response = await fetch(config.deleteUrl.replace('__APP__', app.id), {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                credentials: 'same-origin',
            });
            const payload = await response.json();
            if (!response.ok || payload.ok !== true) {
                throw new Error(requestError(payload, 'Aplikasi gagal dihapus.'));
            }
            closeWindow(app.id);
            setNotice(payload.message);
            await loadApps();
        } catch (deleteError) {
            setError(deleteError.message || 'Aplikasi gagal dihapus.');
        } finally {
            setBusy(false);
        }
    };

    const startDrag = (event, item) => {
        if (event.target.closest('button')) {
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

    const openedWindows = windows.filter((item) => !item.minimized);
    const visibleApps = apps.filter((app) => app.status === 'active' && app.launch_url);

    return (
        <div className="misc-app">
            <header className="misc-heading">
                <div>
                    <h1>Miscellaneous</h1>
                    <p>Buka aplikasi yang sudah disetujui di ruang kerja.</p>
                </div>
                <span className="misc-system-label">Ruang kerja</span>
            </header>

            {error && <p className="misc-message misc-error" role="alert">{error}</p>}
            {notice && <p className="misc-message misc-notice" role="status">{notice}</p>}

            <section className="misc-desktop" aria-label="Ruang kerja aplikasi">
                <div className="misc-icons" aria-label="Aplikasi tersedia">
                    {loading ? (
                        <p className="misc-desktop-message" role="status">Memuat daftar aplikasi...</p>
                    ) : visibleApps.length ? visibleApps.map((app) => (
                        <button
                            className="misc-app-icon"
                            key={app.id}
                            type="button"
                            onClick={() => openApp(app)}
                            aria-label={`Buka aplikasi ${app.name}`}
                        >
                            <span className="misc-icon-glyph" aria-hidden="true">
                                {app.source_type === 'url' ? 'WEB' : 'HTML'}
                            </span>
                            <span>{app.name}</span>
                        </button>
                    )) : (
                        <p className="misc-desktop-message">
                            {error ? 'Daftar aplikasi tidak tersedia.' : 'Belum ada aplikasi yang disetujui.'}
                        </p>
                    )}
                </div>

                <div className="misc-window-layer" ref={desktopRef}>
                    {openedWindows.map((item) => (
                        <section
                            className={`window misc-window${activeWindow === item.id ? ' is-active' : ''}${item.maximized ? ' is-maximized' : ''}`}
                            key={item.id}
                            style={{
                                '--window-left': `${item.left}px`,
                                '--window-top': `${item.top}px`,
                                zIndex: item.zIndex,
                            }}
                            aria-label={`${item.app.name}, jendela aplikasi`}
                            onPointerDown={() => focusWindow(item.id)}
                        >
                            <TitleBar
                                active={activeWindow === item.id}
                                title={item.app.name}
                                className="misc-titlebar"
                                onPointerDown={(event) => startDrag(event, item)}
                            >
                                <TitleBar.OptionsBox>
                                    <TitleBar.Minimize
                                        aria-label={`Minimalkan ${item.app.name}`}
                                        title="Minimalkan"
                                        onClick={() => {
                                            updateWindow(item.id, { minimized: true });
                                            setActiveWindow(null);
                                        }}
                                    />
                                    {item.maximized ? (
                                        <TitleBar.Restore
                                            aria-label={`Pulihkan ${item.app.name}`}
                                            title="Pulihkan"
                                            onClick={() => updateWindow(item.id, { maximized: false })}
                                        />
                                    ) : (
                                        <TitleBar.Maximize
                                            aria-label={`Maksimalkan ${item.app.name}`}
                                            title="Maksimalkan"
                                            onClick={() => updateWindow(item.id, { maximized: true })}
                                        />
                                    )}
                                    <TitleBar.Close
                                        aria-label={`Tutup ${item.app.name}`}
                                        title="Tutup"
                                        onClick={() => closeWindow(item.id)}
                                    />
                                </TitleBar.OptionsBox>
                            </TitleBar>
                            <div className="window-body misc-window-body">
                                <iframe
                                    src={item.app.launch_url}
                                    title={item.app.name}
                                    width="960"
                                    height="600"
                                    loading="lazy"
                                    sandbox="allow-forms allow-scripts"
                                    referrerPolicy="no-referrer"
                                />
                                {item.app.source_type === 'url' && (
                                    <a
                                        className="misc-open-tab"
                                        href={item.app.launch_url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Buka di tab baru jika situs menolak ditampilkan di jendela.
                                    </a>
                                )}
                            </div>
                        </section>
                    ))}
                </div>

                <div className="misc-taskbar" aria-label="Bilah tugas">
                    <Button className="misc-start-button" type="button" onClick={() => setActiveWindow(null)}>
                        Ruang kerja
                    </Button>
                    <div className="misc-task-list">
                        {windows.map((item) => (
                            <Button
                                className={`misc-task-button${activeWindow === item.id ? ' is-active' : ''}`}
                                key={item.id}
                                type="button"
                                aria-pressed={activeWindow === item.id}
                                onClick={() => focusWindow(item.id)}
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
                            PHP lokal tidak dijalankan tanpa runtime terisolasi.
                        </p>

                        <div className="misc-forms">
                            <form onSubmit={submit}>
                                <label htmlFor="misc-name-file">Nama aplikasi</label>
                                <input id="misc-name-file" name="name" type="text" maxLength="120" required />
                                <label htmlFor="misc-file">Berkas HTML, PHP, atau ZIP</label>
                                <input id="misc-file" name="file" type="file" accept=".html,.php,.zip" required />
                                <small>ZIP harus memuat index.html atau index.php pada folder utama.</small>
                                <Button type="submit" disabled={busy}>
                                    {busy ? 'Menyimpan...' : 'Unggah aplikasi'}
                                </Button>
                            </form>

                            <form onSubmit={submit}>
                                <label htmlFor="misc-name-url">Nama aplikasi deployment</label>
                                <input id="misc-name-url" name="name" type="text" maxLength="120" required />
                                <label htmlFor="misc-url">URL deployment (HTTPS)</label>
                                <input id="misc-url" name="url" type="url" placeholder="https://contoh.domain/aplikasi" required />
                                <Button type="submit" disabled={busy}>
                                    {busy ? 'Menyimpan...' : 'Daftarkan URL'}
                                </Button>
                            </form>
                        </div>

                        <h3>Aplikasi terdaftar</h3>
                        {loading ? (
                            <p role="status">Memuat daftar aplikasi...</p>
                        ) : apps.length === 0 ? (
                            <p>Belum ada aplikasi. Unggah HTML/ZIP atau daftarkan URL deployment.</p>
                        ) : (
                            <ul className="misc-review-list">
                                {apps.map((app) => (
                                    <li key={app.id}>
                                        <div>
                                            <strong>{app.name}</strong>
                                            <span>{app.source_type.toUpperCase()} · {app.status}</span>
                                            {app.source_type === 'php' && (
                                                <small>Runtime PHP terisolasi belum tersedia. Aplikasi tidak dapat dijalankan.</small>
                                            )}
                                        </div>
                                        <div className="misc-review-actions">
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
                                ))}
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
