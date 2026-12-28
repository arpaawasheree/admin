import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import '../css/music-admin.css';

const config = (() => {
    try {
        const raw = JSON.parse(document.getElementById('music-admin-config')?.textContent || '{}');
        return raw && typeof raw === 'object' ? raw : {};
    } catch {
        return {};
    }
})();

const STATUS_META = {
    draft: { label: 'Draft', tone: 'warn' },
    published: { label: 'Terbit', tone: 'ok' },
    archived: { label: 'Arsip', tone: 'muted' },
};

const admin = () => window.Admin || {};

function notify(message) {
    if (!message) return;
    const api = admin();
    if (typeof api.showToast === 'function') api.showToast(message);
}

function formatDuration(seconds) {
    const value = Number(seconds);
    if (!Number.isFinite(value) || value <= 0) return '--:--';
    const total = Math.floor(value);
    return `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`;
}

function formatSize(bytes) {
    const value = Number(bytes);
    if (!Number.isFinite(value) || value <= 0) return '';
    if (value >= 1024 * 1024) return `${(value / (1024 * 1024)).toFixed(1)} MB`;
    return `${Math.max(1, Math.round(value / 1024))} KB`;
}

function formatDate(value) {
    if (!value) return '-';
    const api = admin();
    if (typeof api.fmtTanggal === 'function') return api.fmtTanggal(value);
    return String(value);
}

function flattenFields(fields) {
    if (!fields || typeof fields !== 'object') return [];
    return Object.values(fields).flat().filter(Boolean).map(String);
}

function requestErrorMessage(payload, fallback) {
    if (payload?.message) return String(payload.message);
    const first = flattenFields(payload?.errors)[0];
    return first || fallback;
}

function probeAudioDuration(file) {
    return new Promise((resolve) => {
        let settled = false;
        const url = URL.createObjectURL(file);
        const audio = new Audio();
        const finish = (value) => {
            if (settled) return;
            settled = true;
            window.clearTimeout(timer);
            try {
                audio.removeAttribute('src');
                audio.load();
            } catch {
                // abaikan
            }
            URL.revokeObjectURL(url);
            resolve(value);
        };
        const timer = window.setTimeout(() => finish(null), 7000);
        audio.preload = 'metadata';
        audio.addEventListener('loadedmetadata', () => {
            const duration = Number(audio.duration);
            finish(Number.isFinite(duration) && duration > 0 ? duration : null);
        }, { once: true });
        audio.addEventListener('error', () => finish(null), { once: true });
        audio.src = url;
    });
}

/** Menunggu player addon siap (katalog dashboard selesai dimuat). */
function waitForPlayer(timeoutMs = 5000) {
    return new Promise((resolve) => {
        let settled = false;
        let unsubscribe = null;
        const finish = (player) => {
            if (settled) return;
            settled = true;
            window.clearTimeout(timer);
            if (typeof unsubscribe === 'function') unsubscribe();
            resolve(player || null);
        };
        const handle = (player) => {
            if (!player) {
                finish(null);
                return;
            }
            if (player.getState?.()?.ready) {
                finish(player);
                return;
            }
            unsubscribe = player.subscribe?.(() => {
                if (player.getState?.()?.ready) finish(player);
            });
            if (player.getState?.()?.ready) finish(player);
        };
        const timer = window.setTimeout(() => finish(null), timeoutMs);
        if (window.SmagaMusicPlayer) {
            handle(window.SmagaMusicPlayer);
            return;
        }
        document.addEventListener('smaga:music-player-ready', (event) => handle(event.detail), { once: true });
    });
}

/** Menyegarkan katalog pemutar setelah tambah, ubah, atau hapus lagu. */
function refreshPlayer(options) {
    const player = window.SmagaMusicPlayer;
    if (!player || typeof player.refresh !== 'function') return;
    Promise.resolve(player.refresh(options)).catch(() => {});
}

function MusicNoteIcon() {
    return (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <path d="M9 18V6l10-2v12" />
            <circle cx="6.5" cy="18" r="2.5" />
            <circle cx="16.5" cy="16" r="2.5" />
        </svg>
    );
}

function CoverThumb({ track }) {
    const [failed, setFailed] = useState(false);
    useEffect(() => setFailed(false), [track.cover_url]);

    if (!track.cover_url || failed) {
        return <span className="music-cover" aria-hidden="true"><MusicNoteIcon /></span>;
    }
    return (
        <img
            className="music-cover"
            src={track.cover_url}
            alt=""
            loading="lazy"
            draggable="false"
            onError={() => setFailed(true)}
        />
    );
}

function PlacementBadges({ track }) {
    const published = track.status === 'published';
    return (
        <div className="music-badges">
            {track.show_public ? (
                <span className={`tag ${published ? 'ok' : 'pending'}`} title={published ? 'Tayang di website utama' : 'Belum tayang karena status bukan Terbit'}>
                    Website{published ? '' : ' (belum tayang)'}
                </span>
            ) : (
                <span className="tag off">Website nonaktif</span>
            )}
            {track.show_dashboard ? (
                <span className={`tag ${track.status === 'archived' ? 'muted' : ''}`} title="Tampil di pemutar dashboard">
                    Dashboard{track.status === 'archived' ? ' (arsip)' : ''}
                </span>
            ) : (
                <span className="tag off">Dashboard nonaktif</span>
            )}
        </div>
    );
}

function StatusBadge({ status }) {
    const meta = STATUS_META[status] || { label: status || 'Draft', tone: '' };
    const tone = meta.tone === 'warn' ? 'warn' : meta.tone === 'ok' ? 'ok' : meta.tone === 'muted' ? 'muted' : '';
    return <span className={`tag ${tone}`}>{meta.label}</span>;
}

function TrackFormModal({ mode, track, onClose, onSaved }) {
    const editing = mode === 'edit' && track;
    const maxAudioKb = Number(config.maxAudioKb) || 25600;
    const maxCoverKb = Number(config.maxCoverKb) || 2048;
    const maxLyricsChars = Number(config.maxLyricsChars) || 100000;
    const titleRef = useRef(null);

    const [title, setTitle] = useState(track?.title || '');
    const [artist, setArtist] = useState(track?.artist || '');
    const [album, setAlbum] = useState(track?.album || '');
    const [status, setStatus] = useState(track?.status || 'draft');
    const [showPublic, setShowPublic] = useState(Boolean(track?.show_public));
    const [showDashboard, setShowDashboard] = useState(Boolean(track?.show_dashboard));
    const [sortOrder, setSortOrder] = useState(track?.sort_order != null ? String(track.sort_order) : '');
    const [duration, setDuration] = useState(track?.duration != null ? String(Number(track.duration).toFixed(2).replace(/\.?0+$/, '')) : '');
    const [lyrics, setLyrics] = useState(track?.lyrics || '');
    const [audioFile, setAudioFile] = useState(null);
    const [coverFile, setCoverFile] = useState(null);
    const [coverPreview, setCoverPreview] = useState(track?.cover_url || '');
    const [removeCover, setRemoveCover] = useState(false);
    const [durationHint, setDurationHint] = useState('');
    const [errors, setErrors] = useState([]);
    const [submitting, setSubmitting] = useState(false);
    const [probing, setProbing] = useState(false);
    const coverObjectUrl = useRef('');

    useEffect(() => {
        titleRef.current?.focus();
    }, []);

    useEffect(() => {
        const previousOverflow = document.body.style.overflow;
        document.documentElement.classList.add('modal-open');
        document.body.classList.add('modal-open');
        const onKey = (event) => {
            if (event.key === 'Escape' && !submitting) {
                event.preventDefault();
                onClose();
            }
        };
        window.addEventListener('keydown', onKey);
        return () => {
            window.removeEventListener('keydown', onKey);
            document.documentElement.classList.remove('modal-open');
            document.body.classList.remove('modal-open');
            document.body.style.overflow = previousOverflow;
            if (coverObjectUrl.current) URL.revokeObjectURL(coverObjectUrl.current);
        };
    }, [onClose, submitting]);

    const resetCoverObjectUrl = () => {
        if (coverObjectUrl.current) {
            URL.revokeObjectURL(coverObjectUrl.current);
            coverObjectUrl.current = '';
        }
    };

    const handleAudioChange = async (event) => {
        const file = event.target.files?.[0] || null;
        setErrors([]);
        setDurationHint('');
        if (!file) {
            setAudioFile(null);
            return;
        }
        if (file.size > maxAudioKb * 1024) {
            event.target.value = '';
            setAudioFile(null);
            setErrors([`Ukuran audio melebihi batas ${(maxAudioKb / 1024).toFixed(maxAudioKb % 1024 === 0 ? 0 : 1)} MB.`]);
            return;
        }
        setAudioFile(file);
        setProbing(true);
        const detected = await probeAudioDuration(file);
        setProbing(false);
        if (detected && Number.isFinite(detected) && detected > 0) {
            const rounded = Math.round(detected * 100) / 100;
            setDuration(String(rounded));
            setDurationHint(`Durasi terdeteksi otomatis: ${formatDuration(rounded)} (${rounded} detik).`);
        } else {
            setDurationHint('Durasi tidak dapat dibaca browser. Isi manual atau biarkan kosong.');
        }
    };

    const handleCoverChange = (event) => {
        const file = event.target.files?.[0] || null;
        setErrors([]);
        if (!file) {
            setCoverFile(null);
            resetCoverObjectUrl();
            setCoverPreview(removeCover ? '' : (track?.cover_url || ''));
            return;
        }
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            event.target.value = '';
            setCoverFile(null);
            setErrors(['Cover harus berupa gambar JPEG, PNG, atau WebP.']);
            return;
        }
        if (file.size > maxCoverKb * 1024) {
            event.target.value = '';
            setCoverFile(null);
            setErrors([`Ukuran cover melebihi ${(maxCoverKb / 1024).toFixed(maxCoverKb % 1024 === 0 ? 0 : 1)} MB.`]);
            return;
        }
        resetCoverObjectUrl();
        const url = URL.createObjectURL(file);
        coverObjectUrl.current = url;
        setCoverFile(file);
        setRemoveCover(false);
        setCoverPreview(url);
    };

    const toggleRemoveCover = (checked) => {
        setRemoveCover(checked);
        if (checked) {
            setCoverFile(null);
            resetCoverObjectUrl();
            setCoverPreview('');
        } else {
            setCoverPreview(track?.cover_url || '');
        }
    };

    const handleSubmit = async (event) => {
        event.preventDefault();
        const problems = [];
        const trimmedTitle = title.trim();
        const trimmedArtist = artist.trim();
        if (!trimmedTitle) problems.push('Judul lagu wajib diisi.');
        if (!trimmedArtist) problems.push('Nama artis wajib diisi.');
        if (!editing && !audioFile) problems.push('Berkas audio wajib dipilih.');
        if (sortOrder !== '' && (!/^\d+$/.test(sortOrder.trim()) || Number(sortOrder) > 9999)) {
            problems.push('Urutan harus berupa bilangan bulat 0 sampai 9999.');
        }
        if (duration !== '' && (!Number.isFinite(Number(duration)) || Number(duration) < 0 || Number(duration) > 86400)) {
            problems.push('Durasi harus berupa angka detik yang valid.');
        }
        if (lyrics.length > maxLyricsChars) {
            problems.push(`Teks lirik melebihi batas ${maxLyricsChars} karakter.`);
        }
        if (problems.length > 0) {
            setErrors(problems);
            return;
        }

        setSubmitting(true);
        setErrors([]);
        try {
            const form = new FormData();
            form.append('title', trimmedTitle);
            form.append('artist', trimmedArtist);
            form.append('album', album.trim());
            form.append('lyrics', lyrics);
            form.append('status', status);
            form.append('show_public', showPublic ? '1' : '0');
            form.append('show_dashboard', showDashboard ? '1' : '0');
            form.append('sort_order', sortOrder.trim());
            form.append('duration', duration === '' ? '' : String(duration).trim());
            form.append('remove_cover', removeCover ? '1' : '0');
            if (audioFile) form.append('audio', audioFile);
            if (coverFile) form.append('cover', coverFile);

            let url = config.storeUrl;
            if (editing) {
                url = config.updateUrl.replace('__ID__', encodeURIComponent(track.id));
                form.append('_method', 'PUT');
            }

            const api = admin();
            if (!api.api) throw new Error('Modul admin belum siap. Muat ulang halaman.');
            const payload = await api.api(url, { method: 'POST', body: form });
            notify(payload.message || (editing ? 'Lagu berhasil diperbarui.' : 'Lagu berhasil ditambahkan.'));
            onSaved?.(payload.data);
        } catch (error) {
            if (error?.status === 401 || error?.message === 'auth') return;
            const fieldErrors = flattenFields(error?.fields);
            setErrors(fieldErrors.length > 0 ? fieldErrors : [error?.message || 'Lagu gagal disimpan.']);
        } finally {
            setSubmitting(false);
        }
    };

    const audioLimitText = `${(maxAudioKb / 1024).toFixed(maxAudioKb % 1024 === 0 ? 0 : 1)} MB`;
    const coverLimitText = `${(maxCoverKb / 1024).toFixed(maxCoverKb % 1024 === 0 ? 0 : 1)} MB`;
    const statusHint = status === 'published'
        ? 'Status Terbit membuat lagu bisa tampil di area yang dicentang.'
        : status === 'archived'
            ? 'Status Arsip menyembunyikan lagu dari website dan dashboard.'
            : 'Status Draft belum tampil di website meskipun opsi Website dicentang.';

    return (
        <div
            className="music-modal-back"
            role="presentation"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget && !submitting) onClose();
            }}
        >
            <div className="music-modal" role="dialog" aria-modal="true" aria-labelledby="music-modal-title">
                <h2 id="music-modal-title">{editing ? `Edit lagu: ${track.title}` : 'Tambah lagu'}</h2>
                <p className="music-modal-sub">Berkas audio dan cover disimpan privat di penyimpanan server dan hanya dilayani lewat endpoint berizin.</p>

                {errors.length > 0 && (
                    <div className="music-alert" role="alert">
                        <ul style={{ margin: 0, paddingLeft: 18 }}>
                            {errors.map((message, index) => <li key={index}>{message}</li>)}
                        </ul>
                    </div>
                )}

                <form onSubmit={handleSubmit} noValidate>
                    <div className="music-form-grid">
                        <div className="music-field">
                            <label htmlFor="music-title">Judul lagu *</label>
                            <input
                                ref={titleRef}
                                id="music-title"
                                type="text"
                                value={title}
                                onChange={(event) => setTitle(event.target.value)}
                                maxLength={160}
                                required
                                disabled={submitting}
                                autoComplete="off"
                            />
                        </div>
                        <div className="music-field">
                            <label htmlFor="music-artist">Artis *</label>
                            <input
                                id="music-artist"
                                type="text"
                                value={artist}
                                onChange={(event) => setArtist(event.target.value)}
                                maxLength={160}
                                required
                                disabled={submitting}
                                autoComplete="off"
                            />
                        </div>
                        <div className="music-field">
                            <label htmlFor="music-album">Album</label>
                            <input
                                id="music-album"
                                type="text"
                                value={album}
                                onChange={(event) => setAlbum(event.target.value)}
                                maxLength={160}
                                disabled={submitting}
                                autoComplete="off"
                            />
                        </div>
                        <div className="music-field">
                            <label htmlFor="music-status">Status *</label>
                            <select
                                id="music-status"
                                value={status}
                                onChange={(event) => setStatus(event.target.value)}
                                disabled={submitting}
                            >
                                <option value="draft">Draft (belum tayang)</option>
                                <option value="published">Terbit</option>
                                <option value="archived">Arsip</option>
                            </select>
                            <small>{statusHint}</small>
                        </div>

                        <div className="music-field full">
                            <span className="music-label">Penempatan</span>
                            <div className="music-checks">
                                <label className="music-check">
                                    <input
                                        type="checkbox"
                                        checked={showPublic}
                                        onChange={(event) => setShowPublic(event.target.checked)}
                                        disabled={submitting}
                                    />
                                    <span>
                                        Website utama
                                        <small>Tampil di pemutar publik hanya jika status Terbit.</small>
                                    </span>
                                </label>
                                <label className="music-check">
                                    <input
                                        type="checkbox"
                                        checked={showDashboard}
                                        onChange={(event) => setShowDashboard(event.target.checked)}
                                        disabled={submitting}
                                    />
                                    <span>
                                        Dashboard admin
                                        <small>Tampil di pemutar dashboard untuk pengguna yang berhak.</small>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div className="music-field">
                            <label htmlFor="music-audio">
                                {editing ? 'Ganti berkas audio' : 'Berkas audio *'}
                            </label>
                            {editing && (
                                <small>
                                    Audio saat ini: {track.audio_original_name || 'audio'} {track.audio_size ? `(${formatSize(track.audio_size)})` : ''}. Biarkan kosong jika tidak mengganti.
                                </small>
                            )}
                            <input
                                id="music-audio"
                                type="file"
                                accept=".mp3,.m4a,.ogg,.wav,audio/mpeg,audio/mp4,audio/ogg,audio/wav"
                                onChange={handleAudioChange}
                                disabled={submitting}
                                required={!editing}
                            />
                            <small>Format MP3, M4A, OGG, atau WAV. Maksimal {audioLimitText}.</small>
                        </div>

                        <div className="music-field">
                            <label htmlFor="music-cover">
                                {editing ? 'Ganti cover' : 'Cover (opsional)'}
                            </label>
                            {editing && track.cover_url && !removeCover && (
                                <small>Cover saat ini tersimpan. Pilih berkas baru untuk mengganti.</small>
                            )}
                            <input
                                id="music-cover"
                                type="file"
                                accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                                onChange={handleCoverChange}
                                disabled={submitting || removeCover}
                            />
                            <small>JPEG, PNG, atau WebP. Maksimal {coverLimitText}. Cover diproses ulang di server.</small>
                            {editing && track.cover_url && !coverFile && (
                                <label className="music-check" style={{ marginTop: 2 }}>
                                    <input
                                        type="checkbox"
                                        checked={removeCover}
                                        onChange={(event) => toggleRemoveCover(event.target.checked)}
                                        disabled={submitting}
                                    />
                                    <span>Hapus cover saat ini</span>
                                </label>
                            )}
                            {coverPreview && (
                                <img
                                    src={coverPreview}
                                    alt="Pratinjau cover"
                                    style={{ width: 76, height: 76, objectFit: 'cover', borderRadius: 14, border: '1px solid var(--line)' }}
                                />
                            )}
                        </div>

                        <div className="music-field">
                            <label htmlFor="music-duration">Durasi (detik)</label>
                            <input
                                id="music-duration"
                                type="number"
                                min="0"
                                max="86400"
                                step="0.01"
                                value={duration}
                                onChange={(event) => {
                                    setDuration(event.target.value);
                                    setDurationHint('');
                                }}
                                placeholder="Terisi otomatis dari audio"
                                disabled={submitting || probing}
                            />
                            <small>{probing ? 'Membaca metadata audio...' : (durationHint || 'Terisi otomatis dari metadata berkas audio yang dipilih; boleh disunting.')}</small>
                        </div>

                        <div className="music-field">
                            <label htmlFor="music-order">Urutan tampil</label>
                            <input
                                id="music-order"
                                type="number"
                                min="0"
                                max="9999"
                                step="1"
                                value={sortOrder}
                                onChange={(event) => setSortOrder(event.target.value)}
                                placeholder="Otomatis di akhir daftar"
                                disabled={submitting}
                            />
                            <small>Angka kecil tampil lebih dulu. Kosongkan untuk otomatis.</small>
                        </div>

                        <div className="music-field full">
                            <label htmlFor="music-lyrics">Lirik (format LRC)</label>
                            <textarea
                                id="music-lyrics"
                                value={lyrics}
                                onChange={(event) => setLyrics(event.target.value)}
                                maxLength={maxLyricsChars}
                                placeholder={'[ti:Judul]\n[ar:Artis]\n[00:12.50] Baris lirik pertama\n[00:18.00] Baris lirik kedua'}
                                disabled={submitting}
                            />
                            <small>Gunakan timestamp [mm:ss.xx] di awal baris agar lirik tersorot mengikuti pemutaran.</small>
                        </div>
                    </div>

                    <div className="music-modal-actions">
                        <button type="button" className="btn btn-glass" onClick={onClose} disabled={submitting}>
                            Batal
                        </button>
                        <button type="submit" className="btn btn-primary" disabled={submitting}>
                            {submitting ? 'Menyimpan...' : (editing ? 'Simpan perubahan' : 'Tambah lagu')}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

function MusicAdminApp() {
    const [tracks, setTracks] = useState([]);
    const [canManage, setCanManage] = useState(Boolean(config.canManage));
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');
    const [busyId, setBusyId] = useState('');
    const [modal, setModal] = useState(null);
    const [playingId, setPlayingId] = useState('');

    const loadTracks = useCallback(async () => {
        setLoading(true);
        setError('');
        try {
            const api = admin();
            if (!api.get) throw new Error('Modul admin belum siap. Muat ulang halaman.');
            const payload = await api.get(config.listUrl);
            setTracks(Array.isArray(payload?.data) ? payload.data : []);
            if (typeof payload?.can_manage === 'boolean') setCanManage(payload.can_manage);
        } catch (loadError) {
            if (loadError?.message !== 'auth') {
                setError(loadError?.message || 'Daftar lagu gagal dimuat.');
            }
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        loadTracks();
    }, [loadTracks]);

    useEffect(() => {
        if (!notice) return undefined;
        const timer = window.setTimeout(() => setNotice(''), 3600);
        return () => window.clearTimeout(timer);
    }, [notice]);

    const stats = useMemo(() => {
        const publicCount = tracks.filter((track) => track.status === 'published' && track.show_public).length;
        const dashboardCount = tracks.filter((track) => track.status !== 'archived' && track.show_dashboard).length;
        return { total: tracks.length, publicCount, dashboardCount };
    }, [tracks]);

    const previewTrack = useCallback(async (track) => {
        setPlayingId(track.id);
        try {
            const player = await waitForPlayer();
            if (!player) {
                notify('Pemutar musik belum siap. Coba lagi sebentar.');
                return;
            }
            if (typeof player.preview !== 'function' || !player.preview(track)) {
                notify('Lagu tidak dapat diputar.');
                return;
            }
            if (typeof player.open === 'function') player.open();
        } finally {
            setPlayingId('');
        }
    }, []);

    const deleteTrack = useCallback(async (track) => {
        const api = admin();
        const ok = api.confirm
            ? await api.confirm({
                title: 'Hapus lagu?',
                message: `Lagu "${track.title}" beserta berkas audio dan covernya akan dihapus permanen.`,
                ok: 'Hapus',
            })
            : window.confirm(`Hapus lagu "${track.title}"?`);
        if (!ok) return;

        setBusyId(track.id);
        setError('');
        try {
            if (!api.api) throw new Error('Modul admin belum siap. Muat ulang halaman.');
            const payload = await api.api(config.deleteUrl.replace('__ID__', encodeURIComponent(track.id)), { method: 'DELETE' });
            setNotice(payload.message || 'Lagu berhasil dihapus.');
            await loadTracks();
            refreshPlayer({ removedId: track.id });
        } catch (deleteError) {
            if (deleteError?.message !== 'auth') {
                setError(deleteError?.message || 'Lagu gagal dihapus.');
            }
        } finally {
            setBusyId('');
        }
    }, [loadTracks]);

    const handleSaved = useCallback(async () => {
        setModal(null);
        await loadTracks();
        refreshPlayer();
    }, [loadTracks]);

    const closeModal = useCallback(() => setModal(null), []);

    return (
        <div className="music-admin">
            <div className="panel">
                <div className="music-head">
                    <div>
                        <h2>Musik</h2>
                        <p>Kelola lagu untuk pemutar di website utama dan dashboard admin.</p>
                    </div>
                    {canManage && (
                        <button type="button" className="btn btn-primary" onClick={() => setModal({ mode: 'create', track: null })}>
                            + Tambah lagu
                        </button>
                    )}
                </div>

                {!canManage && (
                    <p className="music-notice">
                        Anda dapat melihat daftar dan memutar lagu. Menambah, mengubah, atau menghapus lagu hanya dapat dilakukan Developer dan Penanggung Jawab.
                    </p>
                )}

                {notice && <p className="music-notice" role="status">{notice}</p>}
                {error && (
                    <div className="music-alert" role="alert">
                        {error}{' '}
                        <button type="button" className="btn btn-glass btn-sm" onClick={loadTracks}>Coba lagi</button>
                    </div>
                )}

                <div className="music-stats" aria-label="Ringkasan lagu">
                    <span className="music-stat"><strong>{stats.total}</strong> total lagu</span>
                    <span className="music-stat"><strong>{stats.publicCount}</strong> tayang di website</span>
                    <span className="music-stat"><strong>{stats.dashboardCount}</strong> aktif di dashboard</span>
                </div>

                <div className="music-table-wrap">
                    <table className="music-table" aria-label="Daftar lagu">
                        <thead>
                            <tr>
                                <th>Lagu</th>
                                <th>Status</th>
                                <th>Penempatan</th>
                                <th>Durasi</th>
                                <th className="music-col-optional">Urutan</th>
                                <th className="music-col-optional">Diperbarui</th>
                                <th style={{ textAlign: 'right' }}>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {loading ? (
                                <tr>
                                    <td colSpan={7}>
                                        <div className="music-empty">Memuat daftar lagu...</div>
                                    </td>
                                </tr>
                            ) : tracks.length === 0 ? (
                                <tr>
                                    <td colSpan={7}>
                                        <div className="music-empty">
                                            <strong>Belum ada lagu.</strong>
                                            {canManage ? 'Tambahkan lagu pertama untuk website atau dashboard.' : 'Lagu yang ditambahkan admin akan muncul di sini.'}
                                        </div>
                                    </td>
                                </tr>
                            ) : tracks.map((track) => (
                                <tr key={track.id}>
                                    <td>
                                        <div className="music-track-cell">
                                            <CoverThumb track={track} />
                                            <div>
                                                <strong>{track.title}</strong>
                                                <small>
                                                    {track.artist}
                                                    {track.album ? ` · ${track.album}` : ''}
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><StatusBadge status={track.status} /></td>
                                    <td><PlacementBadges track={track} /></td>
                                    <td className="music-num">{formatDuration(track.duration)}</td>
                                    <td className="music-num music-col-optional">{track.sort_order}</td>
                                    <td className="music-num music-col-optional">{formatDate(track.updated_at)}</td>
                                    <td>
                                        <div className="music-actions">
                                            <button
                                                type="button"
                                                className="btn btn-glass btn-sm"
                                                onClick={() => previewTrack(track)}
                                                disabled={playingId === track.id}
                                            >
                                                {playingId === track.id ? 'Menyiapkan...' : 'Putar'}
                                            </button>
                                            {canManage && (
                                                <>
                                                    <button
                                                        type="button"
                                                        className="btn btn-glass btn-sm"
                                                        onClick={() => setModal({ mode: 'edit', track })}
                                                        disabled={busyId === track.id}
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="btn btn-danger btn-sm"
                                                        onClick={() => deleteTrack(track)}
                                                        disabled={busyId === track.id}
                                                    >
                                                        {busyId === track.id ? 'Menghapus...' : 'Hapus'}
                                                    </button>
                                                </>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <p className="music-foot">
                    Tombol Putar memakai pemutar musik yang sama dengan yang tampil di pojok kanan bawah.
                    Website utama hanya menerima lagu berstatus Terbit dengan opsi Website; dashboard menerima lagu non-arsip dengan opsi Dashboard.
                </p>
            </div>

            {modal && (
                <TrackFormModal
                    key={modal.mode === 'edit' ? modal.track.id : 'create'}
                    mode={modal.mode}
                    track={modal.track}
                    onClose={closeModal}
                    onSaved={handleSaved}
                />
            )}
        </div>
    );
}

const rootElement = document.getElementById('music-admin-app');
if (rootElement) {
    createRoot(rootElement).render(<MusicAdminApp />);
}
