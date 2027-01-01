import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { parseAudioMetadata } from '../../addons/music-player/src/core/metadata/index.js';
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

const STATUS_FILTERS = [
    { id: 'all', label: 'Semua' },
    { id: 'published', label: 'Terbit' },
    { id: 'draft', label: 'Draft' },
    { id: 'archived', label: 'Arsip' },
];

const METADATA_REASON_MESSAGES = {
    invalid: 'Berkas audio tidak valid.',
    unreadable: 'Berkas audio tidak dapat dibaca.',
    'too-large': 'Berkas audio terlalu besar untuk dibaca metadatanya.',
    unsupported: 'Format berkas tidak mendukung pembacaan metadata.',
    'parse-error': 'Metadata berkas tidak dapat diproses.',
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

const Icon = ({ children, size = 18, ...props }) => (
    <svg
        viewBox="0 0 24 24"
        width={size}
        height={size}
        fill="none"
        stroke="currentColor"
        strokeWidth="1.8"
        strokeLinecap="round"
        strokeLinejoin="round"
        aria-hidden="true"
        focusable="false"
        {...props}
    >
        {children}
    </svg>
);

const MusicNoteIcon = (props) => (
    <Icon {...props}>
        <path d="M9 18V6l10-2v12" />
        <circle cx="6.5" cy="18" r="2.5" />
        <circle cx="16.5" cy="16" r="2.5" />
    </Icon>
);

const PlusIcon = (props) => (
    <Icon {...props}><path d="M12 5v14M5 12h14" /></Icon>
);

const SearchIcon = (props) => (
    <Icon {...props}><circle cx="11" cy="11" r="6.5" /><path d="m16 16 4.5 4.5" /></Icon>
);

const PlayIcon = (props) => (
    <Icon {...props}><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5Z" fill="currentColor" stroke="none" /></Icon>
);

const EditIcon = (props) => (
    <Icon {...props}>
        <path d="M4 20h4l10.5-10.5a2.1 2.1 0 0 0-3-3L5 17v3Z" />
        <path d="m13.5 7.5 3 3" />
    </Icon>
);

const TrashIcon = (props) => (
    <Icon {...props}>
        <path d="M4 7h16M9 7V5h6v2M6.5 7l.8 12h9.4l.8-12M10 11v5M14 11v5" />
    </Icon>
);

const CloseIcon = (props) => (
    <Icon {...props}><path d="m6 6 12 12M18 6 6 18" /></Icon>
);

const GlobeIcon = (props) => (
    <Icon {...props}>
        <circle cx="12" cy="12" r="8.5" />
        <path d="M3.5 12h17M12 3.5c2.4 2.3 3.6 5.1 3.6 8.5s-1.2 6.2-3.6 8.5c-2.4-2.3-3.6-5.1-3.6-8.5S9.6 5.8 12 3.5Z" />
    </Icon>
);

const MonitorIcon = (props) => (
    <Icon {...props}>
        <rect x="3" y="4.5" width="18" height="12" rx="2" />
        <path d="M8 20h8M12 16.5V20" />
    </Icon>
);

const DraftIcon = (props) => (
    <Icon {...props}>
        <path d="M6 3.5h8l4 4v13H6Z" />
        <path d="M14 3.5v4h4M9 12h6M9 16h4" />
    </Icon>
);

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
            decoding="async"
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
    const [metadataOpen, setMetadataOpen] = useState(false);
    const [metadataLoading, setMetadataLoading] = useState(false);
    const [metadataData, setMetadataData] = useState(null);
    const [metadataChecks, setMetadataChecks] = useState({});
    const [metadataMessage, setMetadataMessage] = useState('');
    const coverObjectUrl = useRef('');
    const metadataCoverUrl = useRef('');
    const metadataParseId = useRef(0);
    const metadataEnabled = config.metadataParser !== false;

    const clearMetadataPreview = useCallback(() => {
        if (metadataCoverUrl.current) {
            URL.revokeObjectURL(metadataCoverUrl.current);
            metadataCoverUrl.current = '';
        }
        setMetadataData(null);
        setMetadataChecks({});
    }, []);

    const closeMetadataPreview = useCallback(() => {
        setMetadataOpen(false);
        clearMetadataPreview();
    }, [clearMetadataPreview]);

    const resetMetadata = useCallback(() => {
        metadataParseId.current += 1;
        closeMetadataPreview();
        setMetadataLoading(false);
        setMetadataMessage('');
    }, [closeMetadataPreview]);

    useEffect(() => {
        titleRef.current?.focus();
    }, []);

    useEffect(() => {
        const previousOverflow = document.body.style.overflow;
        document.documentElement.classList.add('modal-open');
        document.body.classList.add('modal-open');
        return () => {
            document.documentElement.classList.remove('modal-open');
            document.body.classList.remove('modal-open');
            document.body.style.overflow = previousOverflow;
            if (coverObjectUrl.current) URL.revokeObjectURL(coverObjectUrl.current);
            if (metadataCoverUrl.current) URL.revokeObjectURL(metadataCoverUrl.current);
        };
    }, []);

    useEffect(() => {
        const onKey = (event) => {
            if (event.key !== 'Escape' || submitting) return;
            event.preventDefault();
            if (metadataOpen) {
                closeMetadataPreview();
                return;
            }
            onClose();
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [onClose, submitting, metadataOpen, closeMetadataPreview]);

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
        resetMetadata();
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

    const handleParseMetadata = async () => {
        if (!audioFile || metadataLoading || submitting) return;
        const parseId = ++metadataParseId.current;
        setMetadataLoading(true);
        setMetadataMessage('');
        try {
            const result = await parseAudioMetadata(audioFile, {
                maxCoverBytes: maxCoverKb * 1024,
                maxLyricsChars,
            });
            if (parseId !== metadataParseId.current) return;
            if (!result?.ok) {
                const reason = METADATA_REASON_MESSAGES[result?.reason] || 'Metadata berkas tidak dapat dibaca.';
                setMetadataMessage(reason);
                return;
            }
            const usable = Boolean(
                result.title
                || result.artist
                || result.album
                || result.lyrics
                || result.cover?.blob,
            );
            if (!usable) {
                setMetadataMessage('Tidak ada metadata judul, artis, album, lirik, atau cover pada berkas ini.');
                return;
            }

            clearMetadataPreview();
            let previewUrl = '';
            if (result.cover?.blob) {
                try {
                    previewUrl = URL.createObjectURL(result.cover.blob);
                    metadataCoverUrl.current = previewUrl;
                } catch {
                    previewUrl = '';
                }
            }
            setMetadataData(result);
            setMetadataChecks({
                title: Boolean(result.title) && !title.trim(),
                artist: Boolean(result.artist) && !artist.trim(),
                album: Boolean(result.album) && !album.trim(),
                lyrics: Boolean(result.lyrics) && !lyrics.trim(),
                cover: Boolean(result.cover?.blob) && !coverFile && !(editing && track?.cover_url && !removeCover),
            });
            setMetadataMessage('');
            setMetadataOpen(true);
        } catch {
            if (parseId === metadataParseId.current) {
                setMetadataMessage('Metadata berkas tidak dapat dibaca.');
            }
        } finally {
            if (parseId === metadataParseId.current) setMetadataLoading(false);
        }
    };

    const applyMetadata = () => {
        const data = metadataData;
        if (!data) return;
        if (metadataChecks.title && data.title) setTitle(data.title);
        if (metadataChecks.artist && data.artist) setArtist(data.artist);
        if (metadataChecks.album && data.album) setAlbum(data.album);
        if (metadataChecks.lyrics && data.lyrics) setLyrics(data.lyrics);

        const problems = [];
        if (metadataChecks.cover && data.cover?.blob) {
            const file = new File(
                [data.cover.blob],
                data.cover.name || 'metadata-cover.jpg',
                { type: data.cover.mime || data.cover.blob.type || 'image/jpeg' },
            );
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                problems.push('Cover dari metadata harus berupa gambar JPEG, PNG, atau WebP.');
            } else if (file.size > maxCoverKb * 1024) {
                problems.push(`Ukuran cover dari metadata melebihi ${(maxCoverKb / 1024).toFixed(maxCoverKb % 1024 === 0 ? 0 : 1)} MB.`);
            } else {
                resetCoverObjectUrl();
                const url = URL.createObjectURL(file);
                coverObjectUrl.current = url;
                setCoverFile(file);
                setRemoveCover(false);
                setCoverPreview(url);
            }
        }

        setErrors(problems);
        closeMetadataPreview();
        notify('Metadata dari berkas diterapkan.');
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
                <div className="music-modal-head">
                    <div className="music-modal-heading">
                        <span className="music-modal-kicker">{editing ? 'Ubah lagu' : 'Lagu baru'}</span>
                        <h2 id="music-modal-title">{editing ? `Edit lagu: ${track.title}` : 'Tambah lagu'}</h2>
                    </div>
                    <button type="button" className="music-modal-close" onClick={onClose} disabled={submitting} aria-label="Tutup formulir lagu">
                        <CloseIcon size={18} />
                    </button>
                </div>
                <p className="music-modal-sub">Berkas audio dan cover disimpan privat di penyimpanan server dan hanya dilayani lewat endpoint berizin.</p>

                {errors.length > 0 && (
                    <div className="music-alert" role="alert">
                        <ul>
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
                            {metadataEnabled && (
                                <div className="music-meta-bar">
                                    <button
                                        type="button"
                                        className="btn btn-glass btn-sm"
                                        onClick={handleParseMetadata}
                                        disabled={!audioFile || metadataLoading || submitting}
                                    >
                                        {metadataLoading ? 'Membaca metadata...' : 'Gunakan metadata file'}
                                    </button>
                                    <small>Opsional. Pratinjau dulu sebelum mengganti isian form.</small>
                                    {metadataMessage && <small className="music-meta-message" role="status">{metadataMessage}</small>}
                                </div>
                            )}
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
                                <label className="music-check music-check-inline">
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
                                    className="music-cover-preview"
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

            {metadataOpen && metadataData && (
                <div
                    className="music-meta-back"
                    role="presentation"
                    onMouseDown={(event) => {
                        if (event.target === event.currentTarget) closeMetadataPreview();
                    }}
                >
                    <div className="music-meta-modal" role="dialog" aria-modal="true" aria-labelledby="music-meta-title">
                        <div className="music-modal-head">
                            <div className="music-modal-heading">
                                <span className="music-modal-kicker">Pratinjau metadata</span>
                                <h3 id="music-meta-title">Metadata dari berkas audio</h3>
                            </div>
                            <button type="button" className="music-modal-close" onClick={closeMetadataPreview} aria-label="Tutup pratinjau metadata">
                                <CloseIcon size={18} />
                            </button>
                        </div>
                        <p className="music-modal-sub">Pilih data yang ingin dipakai. Kolom yang dicentang akan ditimpa; kolom lain tidak berubah.</p>

                        <div className="music-meta-list">
                            {[
                                { key: 'title', label: 'Judul', value: metadataData.title },
                                { key: 'artist', label: 'Artis', value: metadataData.artist },
                                { key: 'album', label: 'Album', value: metadataData.album },
                                { key: 'lyrics', label: 'Lirik', value: metadataData.lyrics },
                            ].filter((field) => Boolean(field.value)).map((field) => (
                                <label key={field.key} className="music-meta-item">
                                    <input
                                        type="checkbox"
                                        checked={Boolean(metadataChecks[field.key])}
                                        onChange={(event) => setMetadataChecks((previous) => ({
                                            ...previous,
                                            [field.key]: event.target.checked,
                                        }))}
                                    />
                                    <span className="music-meta-body">
                                        <strong>{field.label}</strong>
                                        <span className={`music-meta-value${field.key === 'lyrics' ? ' music-meta-lyrics' : ''}`}>
                                            {field.value}
                                        </span>
                                    </span>
                                </label>
                            ))}

                            {metadataData.cover?.blob && (
                                <label className="music-meta-item">
                                    <input
                                        type="checkbox"
                                        checked={Boolean(metadataChecks.cover)}
                                        onChange={(event) => setMetadataChecks((previous) => ({
                                            ...previous,
                                            cover: event.target.checked,
                                        }))}
                                    />
                                    <span className="music-meta-body">
                                        <strong>Cover</strong>
                                        <span className="music-meta-cover">
                                            {metadataCoverUrl.current ? (
                                                <img src={metadataCoverUrl.current} alt="Pratinjau cover dari metadata" />
                                            ) : (
                                                <span className="music-meta-cover-empty">Tanpa pratinjau</span>
                                            )}
                                            <span>
                                                {metadataData.cover.mime || 'gambar'}
                                                {metadataData.cover.size ? ` · ${formatSize(metadataData.cover.size)}` : ''}
                                            </span>
                                        </span>
                                    </span>
                                </label>
                            )}
                        </div>

                        <div className="music-modal-actions">
                            <button type="button" className="btn btn-glass" onClick={closeMetadataPreview}>
                                Batal
                            </button>
                            <button
                                type="button"
                                className="btn btn-primary"
                                onClick={applyMetadata}
                                disabled={!Object.values(metadataChecks).some(Boolean)}
                            >
                                Terapkan metadata
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}

function EmptyState({ icon, title, children, action }) {
    return (
        <div className="music-empty-state">
            <span className="music-empty-icon" aria-hidden="true">{icon}</span>
            <strong>{title}</strong>
            <p>{children}</p>
            {action}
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
    const [query, setQuery] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');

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
        const draftCount = tracks.filter((track) => track.status === 'draft').length;
        return { total: tracks.length, publicCount, dashboardCount, draftCount };
    }, [tracks]);

    const statusCounts = useMemo(() => {
        const counts = { all: tracks.length, published: 0, draft: 0, archived: 0 };
        tracks.forEach((track) => {
            if (counts[track.status] !== undefined) counts[track.status] += 1;
        });
        return counts;
    }, [tracks]);

    const filteredTracks = useMemo(() => {
        const needle = query.trim().toLowerCase();
        return tracks.filter((track) => {
            if (statusFilter !== 'all' && track.status !== statusFilter) return false;
            if (!needle) return true;
            const haystack = `${track.title || ''} ${track.artist || ''} ${track.album || ''}`.toLowerCase();
            return haystack.includes(needle);
        });
    }, [tracks, query, statusFilter]);

    const isFiltering = query.trim() !== '' || statusFilter !== 'all';

    const resetFilters = () => {
        setQuery('');
        setStatusFilter('all');
    };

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
            <header className="music-hero">
                <div className="music-hero-copy">
                    <span className="music-hero-icon" aria-hidden="true"><MusicNoteIcon size={24} /></span>
                    <div>
                        <h1>Musik</h1>
                        <p>Kelola lagu untuk pemutar di website utama dan dashboard admin.</p>
                    </div>
                </div>
                <div className="music-hero-side">
                    <span className="music-hero-chip">{stats.total} lagu di pustaka</span>
                    {canManage && (
                        <button type="button" className="btn btn-primary music-add-btn" onClick={() => setModal({ mode: 'create', track: null })}>
                            <PlusIcon size={17} />
                            Tambah lagu
                        </button>
                    )}
                </div>
            </header>

            {!canManage && (
                <p className="music-notice">
                    Anda dapat melihat daftar dan memutar lagu. Menambah, mengubah, atau menghapus lagu hanya dapat dilakukan Developer dan Penanggung Jawab.
                </p>
            )}

            {notice && <p className="music-notice music-notice-ok" role="status">{notice}</p>}
            {error && (
                <div className="music-alert" role="alert">
                    <span>{error}</span>
                    <button type="button" className="btn btn-glass btn-sm" onClick={loadTracks}>Coba lagi</button>
                </div>
            )}

            <section className="music-stats" aria-label="Ringkasan lagu">
                <article className="music-stat-card">
                    <span className="music-stat-icon" aria-hidden="true"><MusicNoteIcon size={20} /></span>
                    <div>
                        <small>Total lagu</small>
                        <strong>{stats.total}</strong>
                    </div>
                </article>
                <article className="music-stat-card">
                    <span className="music-stat-icon is-ok" aria-hidden="true"><GlobeIcon size={20} /></span>
                    <div>
                        <small>Tayang di website</small>
                        <strong>{stats.publicCount}</strong>
                    </div>
                </article>
                <article className="music-stat-card">
                    <span className="music-stat-icon is-cyan" aria-hidden="true"><MonitorIcon size={20} /></span>
                    <div>
                        <small>Aktif di dashboard</small>
                        <strong>{stats.dashboardCount}</strong>
                    </div>
                </article>
                <article className="music-stat-card">
                    <span className="music-stat-icon is-warn" aria-hidden="true"><DraftIcon size={20} /></span>
                    <div>
                        <small>Berstatus draft</small>
                        <strong>{stats.draftCount}</strong>
                    </div>
                </article>
            </section>

            <section className="panel music-board" aria-label="Pustaka lagu">
                <div className="music-board-head">
                    <div>
                        <h2>Pustaka lagu</h2>
                        <p>Urutan angka kecil tampil lebih dulu di pemutar.</p>
                    </div>
                </div>

                <div className="music-toolbar">
                    <div className="music-search">
                        <span className="music-search-icon" aria-hidden="true"><SearchIcon size={17} /></span>
                        <input
                            type="search"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder="Cari judul, artis, atau album..."
                            aria-label="Cari lagu"
                            autoComplete="off"
                        />
                        {query && (
                            <button type="button" className="music-search-clear" onClick={() => setQuery('')} aria-label="Bersihkan pencarian">
                                <CloseIcon size={14} />
                            </button>
                        )}
                    </div>
                    <div className="music-filters" role="group" aria-label="Filter status lagu">
                        {STATUS_FILTERS.map((filter) => (
                            <button
                                key={filter.id}
                                type="button"
                                className={statusFilter === filter.id ? 'is-active' : ''}
                                aria-pressed={statusFilter === filter.id}
                                onClick={() => setStatusFilter(filter.id)}
                            >
                                {filter.label}
                                <span>{statusCounts[filter.id]}</span>
                            </button>
                        ))}
                    </div>
                </div>

                {!loading && filteredTracks.length > 0 && (
                    <p className="music-result-count" role="status">
                        Menampilkan {filteredTracks.length} dari {tracks.length} lagu
                        {isFiltering ? ' sesuai pencarian.' : '.'}
                    </p>
                )}

                <div className="music-list" aria-busy={loading}>
                    {loading ? (
                        <>
                            <span className="music-sr-only" role="status">Memuat daftar lagu...</span>
                            {[0, 1, 2].map((item) => (
                                <div key={item} className="music-track-card is-skeleton" aria-hidden="true">
                                    <div className="music-track-main">
                                        <span className="music-skeleton music-skeleton-cover" />
                                        <div className="music-track-copy">
                                            <span className="music-skeleton music-skeleton-line" />
                                            <span className="music-skeleton music-skeleton-line is-short" />
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </>
                    ) : tracks.length === 0 ? (
                        <EmptyState
                            icon={<MusicNoteIcon size={26} />}
                            title="Belum ada lagu."
                            action={canManage ? (
                                <button type="button" className="btn btn-primary btn-sm" onClick={() => setModal({ mode: 'create', track: null })}>
                                    <PlusIcon size={16} />
                                    Tambah lagu pertama
                                </button>
                            ) : null}
                        >
                            {canManage
                                ? 'Tambahkan lagu pertama untuk website atau dashboard.'
                                : 'Lagu yang ditambahkan admin akan muncul di sini.'}
                        </EmptyState>
                    ) : filteredTracks.length === 0 ? (
                        <EmptyState
                            icon={<SearchIcon size={26} />}
                            title="Tidak ada lagu yang cocok."
                            action={<button type="button" className="btn btn-glass btn-sm" onClick={resetFilters}>Hapus filter</button>}
                        >
                            Coba kata kunci lain atau pilih status yang berbeda.
                        </EmptyState>
                    ) : filteredTracks.map((track) => {
                        const playing = playingId === track.id;
                        const deleting = busyId === track.id;
                        return (
                            <article key={track.id} className={`music-track-card${playing ? ' is-playing' : ''}`}>
                                <div className="music-track-main">
                                    <span className="music-cover-wrap">
                                        <CoverThumb track={track} />
                                    </span>
                                    <div className="music-track-copy">
                                        <h3>{track.title}</h3>
                                        <p>
                                            {track.artist}
                                            {track.album ? ` · ${track.album}` : ''}
                                        </p>
                                    </div>
                                </div>

                                <div className="music-track-state">
                                    <StatusBadge status={track.status} />
                                    <PlacementBadges track={track} />
                                </div>

                                <dl className="music-track-meta">
                                    <div>
                                        <dt>Durasi</dt>
                                        <dd>{formatDuration(track.duration)}</dd>
                                    </div>
                                    <div>
                                        <dt>Urutan</dt>
                                        <dd>{track.sort_order}</dd>
                                    </div>
                                    <div className="music-meta-updated">
                                        <dt>Diperbarui</dt>
                                        <dd>{formatDate(track.updated_at)}</dd>
                                    </div>
                                </dl>

                                <div className="music-actions">
                                    <button
                                        type="button"
                                        className="music-action-btn is-play"
                                        onClick={() => previewTrack(track)}
                                        disabled={playing}
                                        aria-label={`Putar ${track.title}`}
                                        title="Putar di pemutar musik"
                                    >
                                        <PlayIcon size={16} />
                                        <span>{playing ? 'Menyiapkan...' : 'Putar'}</span>
                                    </button>
                                    {canManage && (
                                        <>
                                            <button
                                                type="button"
                                                className="music-action-btn"
                                                onClick={() => setModal({ mode: 'edit', track })}
                                                disabled={deleting}
                                                aria-label={`Edit ${track.title}`}
                                                title="Edit lagu"
                                            >
                                                <EditIcon size={16} />
                                                <span>Edit</span>
                                            </button>
                                            <button
                                                type="button"
                                                className="music-action-btn is-danger"
                                                onClick={() => deleteTrack(track)}
                                                disabled={deleting}
                                                aria-label={`Hapus ${track.title}`}
                                                title="Hapus lagu"
                                            >
                                                <TrashIcon size={16} />
                                                <span>{deleting ? 'Menghapus...' : 'Hapus'}</span>
                                            </button>
                                        </>
                                    )}
                                </div>
                            </article>
                        );
                    })}
                </div>

                <p className="music-foot">
                    Tombol Putar memakai pemutar musik yang sama dengan yang tampil di pojok kanan bawah.
                    Website utama hanya menerima lagu berstatus Terbit dengan opsi Website; dashboard menerima lagu non-arsip dengan opsi Dashboard.
                </p>
            </section>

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
