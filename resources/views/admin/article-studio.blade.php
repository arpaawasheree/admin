@extends('layouts.admin')
@section('title', $articleId ? 'Edit Artikel' : 'Artikel Baru')

@section('content')
<style>
    /* ===== Article Studio — kanvas menulis modern ===== */
    .studio-wrap{max-width:1480px;margin:0 auto}
    .studio-bar{position:sticky;top:var(--studio-top,0px);z-index:40;display:flex;align-items:center;gap:16px;flex-wrap:wrap;
        padding:12px 16px;margin-bottom:18px;border-radius:18px;border:1px solid var(--line);background:var(--surface);
        box-shadow:var(--shadow);backdrop-filter:blur(14px) saturate(150%);-webkit-backdrop-filter:blur(14px) saturate(150%)}
    .studio-bar-id{min-width:0;flex:1 1 260px}
    .studio-back{display:inline-flex;align-items:center;gap:6px;font-size:.72rem;font-weight:800;letter-spacing:.04em;
        color:var(--muted);text-decoration:none;transition:color .18s}
    .studio-back:hover{color:var(--ocean)}
    .studio-bar h1{margin:3px 0 0;font-size:clamp(1.05rem,2.2vw,1.4rem);letter-spacing:-.02em;line-height:1.2}
    .studio-save{display:inline-flex;align-items:center;gap:7px;margin-top:3px;font-size:.72rem;font-weight:700;color:var(--muted)}
    .studio-save i{width:7px;height:7px;border-radius:50%;background:#94a3b8;flex:none}
    .studio-save[data-state="saved"]{color:#16834a}
    .studio-save[data-state="saved"] i{background:#22c55e}
    .studio-save[data-state="dirty"]{color:#a16207}
    .studio-save[data-state="dirty"] i{background:#f59e0b}
    .studio-save[data-state="saving"]{color:var(--ocean)}
    .studio-save[data-state="saving"] i{background:var(--sky);animation:studioPulse 1s ease-in-out infinite}
    @keyframes studioPulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.4;transform:scale(.7)}}
    .studio-bar-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .studio-sep{width:1px;height:26px;background:var(--line-strong);margin:0 2px}

    .studio-errors:empty{display:none}
    .studio-errors{margin-bottom:14px}

    .studio-grid{display:grid;grid-template-columns:minmax(0,1fr) 336px;gap:18px;align-items:start}
    .studio-canvas{min-width:0;display:grid;gap:16px}
    .studio-sheet{background:var(--surface-solid);border:1px solid var(--line);border-radius:20px;padding:22px 24px;
        box-shadow:var(--shadow);min-width:0}
    .studio-label{display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:.76rem;font-weight:800;
        letter-spacing:.01em;color:var(--ink);margin:0 0 7px}
    .studio-label .studio-count{font-size:.7rem;font-weight:700;color:var(--muted);letter-spacing:0}
    .studio-title{display:block;width:100%;border:0;border-bottom:2px solid transparent;border-radius:0;background:transparent;
        color:var(--ink);font:800 clamp(1.55rem,3vw,2.25rem)/1.16 var(--font);letter-spacing:-.035em;resize:none;overflow:hidden;
        min-height:2.6em;padding:2px 0 10px;transition:border-color .2s}
    .studio-title::placeholder{color:var(--muted);opacity:.55}
    .studio-title:focus,.studio-title:focus-visible{border-bottom-color:var(--sky);outline:none}
    .studio-textarea{display:block;width:100%;min-height:88px;resize:vertical;border:1px solid var(--line);border-radius:14px;
        background:var(--surface);color:var(--ink);padding:12px 14px;font:500 .93rem/1.7 var(--font);
        transition:border-color .18s,box-shadow .18s}
    .studio-textarea:focus,.studio-textarea:focus-visible{border-color:var(--sky);box-shadow:0 0 0 3px rgba(0,168,232,.16);outline:none}
    .studio-hint{margin:8px 0 0;font-size:.72rem;color:var(--muted);line-height:1.6}
    .studio-hint.is-warn{color:#b45309}
    [data-theme="dark"] .studio-hint.is-warn{color:#fcd34d}
    .studio-sheet + .studio-sheet{margin-top:0}
    .studio-sheet-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px}
    .studio-sheet-head h2{margin:0;font-size:.9rem;letter-spacing:-.01em}
    .studio-stats{display:flex;align-items:center;gap:14px;flex-wrap:wrap;font-size:.7rem;font-weight:800;letter-spacing:.03em;
        text-transform:uppercase;color:var(--muted)}
    .studio-stats strong{color:var(--ink);font-size:.82rem;letter-spacing:0;text-transform:none}
    .studio-editor-help{font-size:.72rem;color:var(--muted);margin:10px 0 0;line-height:1.6}
    .studio-import{margin-top:16px;border:1px solid var(--line);border-radius:14px;background:var(--surface);padding:0 14px}
    .studio-import summary{cursor:pointer;padding:12px 0;font-size:.8rem;font-weight:800;color:var(--ink);list-style:none;
        display:flex;align-items:center;gap:8px}
    .studio-import summary::-webkit-details-marker{display:none}
    .studio-import summary::before{content:"+";display:grid;place-items:center;width:20px;height:20px;border-radius:50%;
        background:rgba(0,168,232,.14);color:var(--ocean);font-weight:800;font-size:.8rem;flex:none;transition:transform .2s}
    .studio-import[open] summary::before{content:"−"}
    .studio-import-body{padding:0 0 14px}
    .studio-import .studio-file-line{margin:10px 0 0}
    .studio-import input[type=file]{font-size:.78rem;color:var(--muted);max-width:100%}

    .studio-side{min-width:0;display:grid;gap:14px}
    .studio-panel{background:var(--surface-solid);border:1px solid var(--line);border-radius:18px;padding:16px;
        box-shadow:var(--shadow);min-width:0}
    .studio-panel h2{margin:0 0 12px;font-size:.68rem;letter-spacing:.13em;text-transform:uppercase;color:var(--muted)}
    .studio-field + .studio-field{margin-top:14px}
    .studio-input,.studio-select{display:block;width:100%;min-height:42px;border:1px solid var(--line);border-radius:12px;
        background:var(--surface);color:var(--ink);padding:0 12px;font:600 .86rem var(--font);
        transition:border-color .18s,box-shadow .18s}
    .studio-select{appearance:none;background-image:linear-gradient(45deg,transparent 50%,var(--muted) 50%),linear-gradient(135deg,var(--muted) 50%,transparent 50%);
        background-position:calc(100% - 18px) 50%,calc(100% - 13px) 50%;background-size:5px 5px,5px 5px;background-repeat:no-repeat;padding-right:34px}
    .studio-input:focus,.studio-select:focus{border-color:var(--sky);box-shadow:0 0 0 3px rgba(0,168,232,.16);outline:none}
    .studio-status-row{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}
    .studio-public-link{display:inline-flex;align-items:center;gap:5px;font-size:.72rem;font-weight:800;color:var(--ocean);text-decoration:none}
    .studio-public-link:hover{text-decoration:underline}
    .studio-quick{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
    .studio-chip{border:1px solid var(--line-strong);background:var(--surface);color:var(--muted);border-radius:999px;
        padding:5px 10px;font:800 .68rem var(--font);cursor:pointer;transition:.16s}
    .studio-chip:hover{color:var(--ocean);border-color:var(--sky);background:rgba(0,168,232,.1)}
    .studio-drop{position:relative;display:grid;place-items:center;min-height:158px;border:1.5px dashed var(--line-strong);
        border-radius:16px;background:linear-gradient(160deg,rgba(0,168,232,.07),transparent 70%);overflow:hidden;
        transition:border-color .18s,background .18s}
    .studio-drop.is-drag{border-color:var(--sky);background:rgba(0,168,232,.14)}
    .studio-drop-empty{display:grid;place-items:center;gap:4px;width:100%;padding:20px 14px;text-align:center;cursor:pointer;
        color:var(--muted);text-decoration:none}
    .studio-drop-empty svg{width:26px;height:26px;stroke:var(--ocean);fill:none;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
    .studio-drop-empty strong{font-size:.8rem;color:var(--ink)}
    .studio-drop-empty span{font-size:.7rem;line-height:1.5}
    .studio-focal{position:relative;width:100%;aspect-ratio:16/9;overflow:hidden;cursor:crosshair;touch-action:none}
    .studio-focal img{display:block;width:100%;height:100%;object-fit:cover}
    .studio-focal-dot{position:absolute;left:50%;top:50%;width:18px;height:18px;margin:-9px 0 0 -9px;border-radius:50%;
        border:2px solid #fff;background:rgba(0,168,232,.65);box-shadow:0 0 0 3px rgba(0,168,232,.35);pointer-events:none;
        transition:left .08s linear,top .08s linear}
    .studio-focal-hint{position:absolute;left:8px;bottom:8px;padding:3px 8px;border-radius:999px;background:rgba(2,20,32,.62);
        color:#fff;font-size:.64rem;font-weight:700;pointer-events:none}
    .studio-file{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}
    .studio-inline-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
    .studio-range-row{display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:.72rem;font-weight:800;
        color:var(--muted);margin:12px 0 6px}
    .studio-range-row output{color:var(--ink);font-weight:800}
    .studio-range{-webkit-appearance:none;appearance:none;display:block;width:100%;height:6px;border-radius:999px;
        background:linear-gradient(90deg,var(--sky),var(--ocean));outline:none;margin:0}
    .studio-range::-webkit-slider-thumb{-webkit-appearance:none;width:18px;height:18px;border-radius:50%;background:var(--surface-solid);
        border:3px solid var(--ocean);box-shadow:0 2px 6px rgba(2,20,32,.28);cursor:pointer}
    .studio-range::-moz-range-thumb{width:14px;height:14px;border-radius:50%;background:var(--surface-solid);
        border:3px solid var(--ocean);box-shadow:0 2px 6px rgba(2,20,32,.28);cursor:pointer}
    .studio-range:focus-visible{outline:2px solid var(--cyan);outline-offset:4px}

    /* Pratinjau kartu artikel (tampilan di web utama) */
    .studio-card-preview{border:1px solid var(--line);border-radius:14px;overflow:hidden;background:var(--surface)}
    .studio-card-thumb{position:relative;aspect-ratio:16/9;background:linear-gradient(145deg,#0077B6,#00A8E8)}
    .studio-card-thumb img{width:100%;height:100%;object-fit:cover;display:block}
    .studio-card-thumb span{position:absolute;left:10px;bottom:9px;padding:3px 9px;border-radius:999px;
        background:rgba(2,20,32,.6);color:#fff;font-size:.62rem;font-weight:800;letter-spacing:.04em}
    .studio-card-body{padding:11px 12px 13px}
    .studio-card-body small{display:block;font-size:.62rem;font-weight:900;letter-spacing:.07em;text-transform:uppercase;color:var(--muted)}
    .studio-card-body strong{display:block;margin-top:5px;font-size:.86rem;line-height:1.35;letter-spacing:-.01em}
    .studio-card-body p{margin:5px 0 0;font-size:.72rem;line-height:1.55;color:var(--muted);
        display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
    .studio-author{display:flex;align-items:center;gap:10px}
    .studio-author .avatar{width:36px;height:36px;flex:none;border-radius:50%;display:grid;place-items:center;
        font-weight:800;color:#fff;background:linear-gradient(150deg,#55dcff,#0077B6)}
    .studio-author div{min-width:0}
    .studio-author strong{display:block;font-size:.84rem;line-height:1.3}
    .studio-author small{display:block;font-size:.68rem;color:var(--muted)}
    .studio-panel-note{margin:10px 0 0;font-size:.7rem;line-height:1.6;color:var(--muted)}

    /* Mode fokus: sembunyikan sidebar admin & panel samping. */
    body.studio-focus .side,body.studio-focus .topbar{display:none}
    body.studio-focus .shell{grid-template-columns:minmax(0,1fr)}
    body.studio-focus .content{width:min(1080px,100%);padding-top:18px}
    body.studio-focus .studio-bar{top:0}
    body.studio-focus .studio-grid{grid-template-columns:minmax(0,1fr)}
    body.studio-focus .studio-side{display:none}
    body.studio-focus .studio-title{font-size:clamp(1.8rem,3.6vw,2.6rem)}

    .studio-kbd{display:inline-block;padding:1px 6px;border-radius:6px;border:1px solid var(--line-strong);
        background:var(--surface);font-size:.66rem;font-weight:800;color:var(--muted)}

    @media(max-width:1100px){
        .studio-grid{grid-template-columns:minmax(0,1fr) 300px}
    }
    @media(max-width:900px){
        .studio-grid{grid-template-columns:1fr}
        .studio-side{grid-template-columns:repeat(2,minmax(0,1fr))}
        .studio-bar{position:static}
        .studio-bar-actions{width:100%}
        .studio-bar-actions .btn{flex:1}
        .studio-sep{display:none}
    }
    @media(max-width:600px){
        .studio-side{grid-template-columns:1fr}
        .studio-sheet{padding:16px}
        .studio-bar{padding:10px 12px}
        .studio-bar-actions{gap:6px}
        .studio-stats{gap:10px}
    }
    @media(prefers-reduced-motion:reduce){
        .studio-save[data-state="saving"] i{animation:none}
        .studio-focal-dot{transition:none}
    }
</style>

<div class="studio-wrap" id="studioRoot">
    <div class="studio-bar">
        <div class="studio-bar-id">
            <a class="studio-back" href="{{ route('dashboard.articles.index') }}">← Manajemen Artikel</a>
            <h1>{{ $articleId ? 'Edit artikel' : 'Buat artikel baru' }}</h1>
            <div class="studio-save" id="saveState" data-state="saved" role="status" aria-live="polite">
                <i aria-hidden="true"></i><span id="saveStateText">Belum ada perubahan</span>
            </div>
        </div>
        <div class="studio-bar-actions">
            <button class="btn btn-glass btn-sm" type="button" id="focusToggle" aria-pressed="false" title="Sembunyikan panel samping (Esc untuk keluar)">Mode fokus</button>
            <button class="btn btn-glass btn-sm" type="button" id="previewArticle" title="Buka pratinjau di tab baru (Ctrl+Shift+P)">Pratinjau</button>
            <span class="studio-sep" aria-hidden="true"></span>
            <button class="btn btn-glass" type="button" id="saveDraft" title="Simpan sebagai draf (Ctrl+S)">Simpan draf</button>
            <button class="btn btn-primary" type="button" id="publishArticle">Terbitkan</button>
        </div>
    </div>

    <div id="studioErrors" class="studio-errors" role="alert" aria-live="polite" tabindex="-1"></div>

    <div class="studio-grid">
        <main class="studio-canvas">
            <section class="studio-sheet">
                <label class="studio-label" for="articleTitle">
                    <span>Judul artikel</span>
                    <span class="studio-count" id="titleCount">0/255</span>
                </label>
                <textarea class="studio-title" id="articleTitle" rows="1" maxlength="255" placeholder="Tulis judul artikel..." autocomplete="off"></textarea>
                <p class="form-err" id="titleErr" role="alert"></p>

                <div class="studio-field">
                    <label class="studio-label" for="articleExcerpt">
                        <span>Ringkasan / excerpt</span>
                        <span class="studio-count" id="excerptCount">0/500</span>
                    </label>
                    <textarea class="studio-textarea" id="articleExcerpt" maxlength="500" rows="3" placeholder="Ringkasan singkat untuk kartu artikel dan mesin pencari..."></textarea>
                    <p class="studio-hint" id="excerptHint">Idealnya 120–160 karakter agar ringkasan tampil utuh di kartu dan hasil pencarian.</p>
                </div>
            </section>

            <section class="studio-sheet">
                <div class="studio-sheet-head">
                    <h2>Isi artikel</h2>
                    <div class="studio-stats" aria-live="polite">
                        <span><strong id="statWords">0</strong> kata</span>
                        <span><strong id="statChars">0</strong> karakter</span>
                        <span><strong id="statRead">1</strong> menit baca</span>
                    </div>
                </div>
                <textarea id="articleBody"></textarea>
                <p class="studio-editor-help">Perubahan belum otomatis tersimpan pada versi awal Studio. Tekan <kbd class="studio-kbd">Ctrl+S</kbd> untuk menyimpan sesuai status artikel (draf tetap draf, artikel terbit tetap terbit). Peringatan muncul jika meninggalkan halaman dengan perubahan belum tersimpan.</p>

                <details class="studio-import">
                    <summary>Impor dari Microsoft Word / Google Docs (.docx)</summary>
                    <div class="studio-import-body">
                        <p class="studio-hint">Unduh dokumen Google Docs sebagai Microsoft Word (.docx). Versi importer saat ini terutama mengambil teks paragraf; gambar dan layout kompleks perlu diperiksa atau disisipkan ulang.</p>
                        <input id="docxFile" type="file" accept=".docx" aria-label="Berkas dokumen Word">
                        <div class="studio-inline-actions">
                            <button class="btn btn-glass btn-sm" type="button" id="importDocx">Impor ke editor</button>
                        </div>
                        <div class="studio-field">
                            <label class="studio-label" for="pasteText"><span>Atau tempel teks dari Google Docs</span></label>
                            <textarea class="studio-textarea" id="pasteText" style="min-height:90px" placeholder="Tempel teks biasa di sini; baris kosong menjadi paragraf."></textarea>
                            <div class="studio-inline-actions">
                                <button class="btn btn-glass btn-sm" type="button" id="importPaste">Gunakan teks tempelan</button>
                            </div>
                        </div>
                    </div>
                </details>
            </section>
        </main>

        <aside class="studio-side">
            <section class="studio-panel">
                <h2>Publikasi</h2>
                <div class="studio-status-row">
                    <span class="tag" id="statusBadge">Draf</span>
                    <a id="publicLink" class="studio-public-link" hidden target="_blank" rel="noopener noreferrer">Buka versi publik →</a>
                </div>
                <div class="studio-field">
                    <label class="studio-label" for="articleCategory"><span>Kategori</span></label>
                    <input class="studio-input" id="articleCategory" maxlength="50" value="artikel" placeholder="Mis. Jurnalistik" list="categoryOptions" autocomplete="off">
                    <datalist id="categoryOptions">
                        <option value="Jurnalistik"></option>
                        <option value="Desain Grafis"></option>
                        <option value="Programming"></option>
                        <option value="Dokumentasi"></option>
                        <option value="Prestasi"></option>
                        <option value="Agenda"></option>
                    </datalist>
                </div>
                <div class="studio-field">
                    <label class="studio-label" for="articleDate"><span>Jadwal publikasi</span></label>
                    <input class="studio-input" id="articleDate" type="datetime-local">
                    <div class="studio-quick">
                        <button class="studio-chip" type="button" data-schedule="now">Sekarang</button>
                        <button class="studio-chip" type="button" data-schedule="tomorrow">Besok 08:00</button>
                        <button class="studio-chip" type="button" data-schedule="clear">Kosongkan</button>
                    </div>
                    <p class="studio-hint">Jika tanggal publikasi berada di masa depan, artikel tidak tampil ke publik sebelum waktunya. Kosongkan untuk menerbitkan sekarang.</p>
                </div>
            </section>

            <section class="studio-panel">
                <h2>Gambar utama</h2>
                <div class="studio-drop" id="imageDrop">
                    <label class="studio-drop-empty" id="imageEmpty" for="articleImage">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4m0 0L8 8m4-4 4 4"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>
                        <strong>Tarik &amp; lepas gambar</strong>
                        <span>atau klik untuk memilih · JPG, PNG, WebP maks. 2 MB</span>
                    </label>
                    <div class="studio-focal" id="imagePreview" hidden>
                        <img alt="">
                        <span class="studio-focal-dot" id="focalDot" aria-hidden="true"></span>
                        <span class="studio-focal-hint">Klik atau seret untuk atur titik fokus</span>
                    </div>
                    <input class="studio-file" id="articleImage" type="file" accept=".jpg,.jpeg,.png,.webp">
                </div>
                <div class="studio-inline-actions">
                    <label class="btn btn-glass btn-sm" for="articleImage">Pilih gambar</label>
                    <button class="btn btn-glass btn-sm" type="button" id="imageClear" hidden>Batalkan pilihan</button>
                </div>

                <div class="studio-field">
                    <label class="studio-label" for="articleImageAlt"><span>Deskripsi gambar (alt)</span></label>
                    <input class="studio-input" id="articleImageAlt" maxlength="255" placeholder="Deskripsikan gambar untuk aksesibilitas">
                </div>

                <div class="studio-range-row"><label for="focalX">Fokus horizontal</label><output id="focalXValue">50%</output></div>
                <input class="studio-range" id="focalX" type="range" min="0" max="100" value="50" aria-label="Fokus horizontal gambar">
                <div class="studio-range-row"><label for="focalY">Fokus vertikal</label><output id="focalYValue">50%</output></div>
                <input class="studio-range" id="focalY" type="range" min="0" max="100" value="50" aria-label="Fokus vertikal gambar">
                <div class="studio-inline-actions">
                    <button class="studio-chip" type="button" id="focalReset">Tengah (50% / 50%)</button>
                </div>
            </section>

            <section class="studio-panel">
                <h2>Pratinjau kartu</h2>
                <div class="studio-card-preview">
                    <div class="studio-card-thumb">
                        <img id="cardThumb" alt="" hidden>
                        <span id="cardBadge">Artikel</span>
                    </div>
                    <div class="studio-card-body">
                        <small id="cardMeta">Artikel</small>
                        <strong id="cardTitle">Judul artikel</strong>
                        <p id="cardExcerpt">Ringkasan artikel akan tampil di sini.</p>
                    </div>
                </div>
                <p class="studio-panel-note">Beginilah kartu artikel terlihat di halaman Karya &amp; Artikel.</p>
            </section>

            <section class="studio-panel">
                <h2>Penulis</h2>
                <div class="studio-author">
                    <span class="avatar" id="authorInitial" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()?->name ?? 'A', 0, 1)) }}</span>
                    <div>
                        <strong id="authorInfo">Penulis: {{ auth()->user()?->name ?? 'Penulis artikel' }}</strong>
                        <small>Penulis utama diambil dari akun yang membuat artikel.</small>
                    </div>
                </div>
                <p class="studio-panel-note">Collaborator dan last editor akan ditambahkan pada sprint editorial workflow.</p>
            </section>
        </aside>
    </div>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/hugerte@1.0.15/skins/ui/oxide/skin.min.css">
<script src="https://cdn.jsdelivr.net/npm/hugerte@1.0.15/hugerte.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/animejs@3.2.2/lib/anime.min.js"></script>
<script>
(() => {
    const A = window.Admin;
    const { get, sendForm, esc, storageUrl } = A;
    const ARTICLE_ID = @json($articleId);
    const BASE_URL = @json(url('dashboard/articles'));
    const CURRENT_USER = @json(['name' => auth()->user()?->name ?? 'Penulis artikel']);
    let editor = null;
    let article = null;
    let dirty = false;
    let saving = false;
    let featuredImagePath = null;
    let previewObjectUrl = null;
    let previewBlobUrl = null;
    let focalDragging = false;
    const el = (id) => document.getElementById(id);
    const imageUrl = (path) => !path ? '' : (/^https?:\/\//.test(path) ? path : (String(path).startsWith('images/') ? '/' + path : storageUrl(path)));
    const pad = (n) => String(n).padStart(2, '0');
    const reduceMotion = () => {
        try { return window.matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) { return false; }
    };
    // Server mengirim datetime sebagai ISO UTC; input datetime-local memakai waktu lokal browser.
    function toLocalInput(value) {
        if (!value) return '';
        const d = new Date(value);
        if (isNaN(d.getTime())) return String(value).slice(0, 16).replace(' ', 'T');
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    }
    function toLocalStamp(date) {
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate()) + 'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
    }
    function setState(state, message) {
        el('saveState').dataset.state = state;
        el('saveStateText').textContent = message;
    }
    function markDirty() {
        if (saving) return;
        dirty = true;
        setState('dirty', 'Perubahan belum disimpan');
    }

    /* ---------- Statistik & penghitung ---------- */
    function plainText() {
        if (editor) {
            try { return String(editor.getContent({ format: 'text' }) || ''); } catch (e) {}
        }
        return String(el('articleBody').value || '');
    }
    function updateStats() {
        const text = plainText().replace(/\s+/g, ' ').trim();
        const words = text ? text.split(' ').length : 0;
        el('statWords').textContent = words.toLocaleString('id-ID');
        el('statChars').textContent = text.length.toLocaleString('id-ID');
        el('statRead').textContent = String(Math.max(1, Math.ceil(words / 200)));
    }
    // Judul panjang membungkus rapi: textarea satu baris yang tumbuh otomatis.
    function autoGrowTitle() {
        const field = el('articleTitle');
        field.style.height = 'auto';
        field.style.height = field.scrollHeight + 'px';
    }
    function updateCounters() {
        autoGrowTitle();
        el('titleCount').textContent = el('articleTitle').value.length + '/255';
        const excerptLength = el('articleExcerpt').value.length;
        el('excerptCount').textContent = excerptLength + '/500';
        const hint = el('excerptHint');
        const tooShort = excerptLength > 0 && excerptLength < 80;
        const tooLong = excerptLength > 200;
        hint.classList.toggle('is-warn', tooShort || tooLong);
        hint.textContent = tooShort
            ? 'Ringkasan masih pendek. Tambahkan beberapa kalimat agar kartu artikel tidak kosong.'
            : (tooLong
                ? 'Ringkasan cukup panjang; sebagian akan terpotong di kartu artikel.'
                : 'Idealnya 120–160 karakter agar ringkasan tampil utuh di kartu dan hasil pencarian.');
    }

    /* ---------- Titik fokus & pratinjau gambar ---------- */
    function updateFocalPreview() {
        const x = Number(el('focalX').value);
        const y = Number(el('focalY').value);
        el('focalXValue').textContent = x + '%';
        el('focalYValue').textContent = y + '%';
        const img = el('imagePreview').querySelector('img');
        if (img) img.style.objectPosition = x + '% ' + y + '%';
        const dot = el('focalDot');
        if (dot) { dot.style.left = x + '%'; dot.style.top = y + '%'; }
        updateCardPreview();
    }
    function updateCardPreview() {
        const title = el('articleTitle').value.trim();
        const excerpt = el('articleExcerpt').value.trim();
        const category = el('articleCategory').value.trim() || 'artikel';
        el('cardTitle').textContent = title || 'Judul artikel';
        el('cardExcerpt').textContent = excerpt || 'Ringkasan artikel akan tampil di sini.';
        el('cardBadge').textContent = category.charAt(0).toUpperCase() + category.slice(1);
        el('cardMeta').textContent = category.charAt(0).toUpperCase() + category.slice(1) + (el('articleDate').value ? ' · ' + el('articleDate').value.replace('T', ' ') : '');
        const src = previewObjectUrl || imageUrl(featuredImagePath);
        const thumb = el('cardThumb');
        if (src) {
            thumb.src = src;
            thumb.hidden = false;
            thumb.style.objectPosition = el('focalX').value + '% ' + el('focalY').value + '%';
        } else {
            thumb.hidden = true;
            thumb.removeAttribute('src');
        }
    }
    function releasePreviewObjectUrl() {
        if (!previewObjectUrl) return;
        URL.revokeObjectURL(previewObjectUrl);
        previewObjectUrl = null;
    }
    function renderImage(path) {
        const src = imageUrl(path);
        const preview = el('imagePreview');
        if (!src) {
            preview.hidden = true;
            el('imageEmpty').hidden = false;
            el('imageClear').hidden = true;
            const img = preview.querySelector('img');
            if (img) img.removeAttribute('src');
        } else {
            el('imageEmpty').hidden = true;
            preview.hidden = false;
            const img = preview.querySelector('img');
            if (img) img.src = src;
            el('imageClear').hidden = !previewObjectUrl;
        }
        updateFocalPreview();
    }
    function setPendingImage(file) {
        releasePreviewObjectUrl();
        previewObjectUrl = URL.createObjectURL(file);
        el('imagePreview').hidden = false;
        el('imageEmpty').hidden = true;
        const img = el('imagePreview').querySelector('img');
        if (img) img.src = previewObjectUrl;
        el('imageClear').hidden = false;
        updateFocalPreview();
        markDirty();
    }
    function setFocalFromPointer(event) {
        const rect = el('imagePreview').getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        const x = Math.round(Math.min(100, Math.max(0, ((event.clientX - rect.left) / rect.width) * 100)));
        const y = Math.round(Math.min(100, Math.max(0, ((event.clientY - rect.top) / rect.height) * 100)));
        el('focalX').value = String(x);
        el('focalY').value = String(y);
        updateFocalPreview();
        markDirty();
    }

    /* ---------- Status ---------- */
    function isScheduled() {
        const value = el('articleDate').value;
        return !!value && new Date(value).getTime() > Date.now();
    }
    function applyStatus() {
        const published = article?.status === 'published';
        const scheduled = published && isScheduled();
        el('statusBadge').textContent = !published ? 'Draf' : (scheduled ? 'Terjadwal' : 'Terbit');
        el('statusBadge').className = !published ? 'tag' : (scheduled ? 'tag warn' : 'tag ok');
        el('saveDraft').textContent = published ? 'Turunkan ke draf' : 'Simpan draf';
        el('saveDraft').className = published ? 'btn btn-danger' : 'btn btn-glass';
        el('saveDraft').title = published ? 'Turunkan artikel ke draf (perlu konfirmasi)' : 'Simpan sebagai draf (Ctrl+S)';
        el('publishArticle').textContent = published ? 'Simpan perubahan' : 'Terbitkan';
        el('publishArticle').title = published ? 'Simpan perubahan artikel terbit (Ctrl+S)' : 'Terbitkan artikel (Ctrl+S)';
        const link = el('publicLink');
        if (published && article?.slug) {
            link.href = '/artikel/' + encodeURIComponent(article.slug);
            link.hidden = false;
        } else {
            link.hidden = true;
            link.removeAttribute('href');
        }
    }

    /* ---------- Editor ---------- */
    function uploadHandler(blobInfo, progress) {
        return new Promise((resolve, reject) => {
            const payload = new FormData();
            payload.append('image_file', blobInfo.blob(), blobInfo.filename());
            fetch(@json(route('dashboard.articles.image-upload')), {
                method: 'POST', credentials: 'same-origin',
                headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
                body: payload,
            }).then(async response => {
                const data = await response.json();
                if (!response.ok) throw new Error(data.message || 'Gambar tidak dapat diunggah.');
                const location = String(data.location || '');
                // Hanya terima path relatif yang lolos sanitizer server.
                if (!/^\/(?:storage|images)\//.test(location) || location.includes('..') || location.includes('\\')) {
                    throw new Error('Lokasi gambar tidak valid.');
                }
                progress(100); resolve(location);
            }).catch(reject);
        });
    }
    async function initEditor(content = '') {
        if (!window.hugerte) throw new Error('HugeRTE belum termuat. Periksa koneksi lalu muat ulang halaman.');
        const instances = await window.hugerte.init({
            selector:'#articleBody', height:520, menubar:false,
            plugins:'lists link image table code',
            toolbar:'undo redo | blocks | bold italic underline | bullist numlist blockquote | link image table | removeformat code',
            automatic_uploads:true, images_upload_handler:uploadHandler, branding:false,
            content_style:'body{font-family:"Plus Jakarta Sans",system-ui,sans-serif;font-size:15px;line-height:1.75;color:#101418;max-width:72ch;margin:0 auto;padding:6px 2px}'
        });
        editor = instances[0] || null;
        if (editor && content) editor.setContent(content);
        editor?.on('input change undo redo', () => { markDirty(); updateStats(); });
        updateStats();
    }

    /* ---------- Form ---------- */
    function fillForm(data) {
        article = data;
        el('articleTitle').value = data.title || '';
        el('articleExcerpt').value = data.excerpt || '';
        el('articleCategory').value = data.category || 'artikel';
        el('articleDate').value = toLocalInput(data.published_at);
        el('articleImageAlt').value = data.image_alt || '';
        el('focalX').value = data.focal_x ?? 50;
        el('focalY').value = data.focal_y ?? 50;
        featuredImagePath = data.featured_image || null;
        renderImage(featuredImagePath);
        const authorName = data.user?.name || CURRENT_USER.name || 'Penulis artikel';
        el('authorInfo').textContent = 'Penulis: ' + authorName;
        el('authorInitial').textContent = (authorName.trim().charAt(0) || 'A').toUpperCase();
        applyStatus();
        updateCounters();
        updateCardPreview();
    }
    function validateTitle() {
        const value = el('articleTitle').value.trim();
        el('titleErr').textContent = value ? '' : 'Judul artikel wajib diisi.';
        return !!value;
    }
    async function save(status) {
        if (saving) return;
        const title = el('articleTitle').value.trim();
        if (!validateTitle()) {
            el('articleTitle').focus();
            A.showToast('Judul artikel wajib diisi.');
            return;
        }
        const wasPublished = article?.status === 'published';
        if (status === 'published' && !wasPublished) {
            if (!(await A.confirm({title:'Terbitkan artikel?',message:'Artikel akan tampil di website publik sesuai jadwal publikasinya.',ok:'Terbitkan'}))) return;
        } else if (status === 'published' && wasPublished) {
            if (!(await A.confirm({title:'Simpan perubahan artikel terbit?',message:'Versi awal Beta 2.0 belum memiliki working copy/revision. Perubahan akan langsung terlihat pada artikel publik.',ok:'Simpan perubahan'}))) return;
        } else if (status === 'draft' && wasPublished) {
            if (!(await A.confirm({title:'Turunkan artikel ke draf?',message:'Artikel akan hilang dari indeks publik sampai diterbitkan kembali.',ok:'Turunkan ke draf'}))) return;
        }
        saving = true;
        setState('saving', 'Menyimpan…');
        el('saveDraft').disabled = el('publishArticle').disabled = true;
        const payload = new FormData();
        payload.append('title', title);
        payload.append('excerpt', el('articleExcerpt').value.trim());
        payload.append('category', el('articleCategory').value.trim() || 'artikel');
        payload.append('status', status);
        payload.append('published_at', el('articleDate').value);
        payload.append('image_alt', el('articleImageAlt').value.trim());
        payload.append('focal_x', el('focalX').value || '50');
        payload.append('focal_y', el('focalY').value || '50');
        payload.append('body', editor?.getContent() || '');
        const image = el('articleImage').files[0];
        if (image) payload.append('image_file', image);
        try {
            let response;
            if (ARTICLE_ID) {
                payload.append('_method','PUT');
                response = await sendForm(BASE_URL + '/' + ARTICLE_ID, 'POST', payload);
            } else {
                response = await sendForm(BASE_URL, 'POST', payload);
            }
            releasePreviewObjectUrl();
            el('articleImage').value = '';
            el('imageClear').hidden = true;
            fillForm(response.data);
            dirty = false;
            setState('saved', 'Tersimpan');
            A.showToast(status === 'published'
                ? (wasPublished ? 'Perubahan artikel terbit disimpan.' : 'Artikel berhasil diterbitkan.')
                : 'Artikel berhasil disimpan.');
            if (!ARTICLE_ID && article.id) {
                window.location.replace(BASE_URL + '/' + article.id + '/edit');
                return;
            }
        } catch (error) {
            setState('dirty', 'Gagal menyimpan — coba lagi');
            A.showFormErrors('studioErrors', error.fields, error.message);
            const box = el('studioErrors');
            if (box) box.focus();
        } finally {
            saving = false;
            el('saveDraft').disabled = el('publishArticle').disabled = false;
        }
    }

    /* ---------- Pratinjau ---------- */
    const PREVIEW_ALLOWED_TAGS = new Set(['P','BR','STRONG','B','EM','I','U','S','BLOCKQUOTE','UL','OL','LI','H2','H3','H4','HR','PRE','CODE','A','IMG','FIGURE','FIGCAPTION','TABLE','THEAD','TBODY','TR','TH','TD']);
    const PREVIEW_DROP_TAGS = new Set(['SCRIPT','STYLE','IFRAME','OBJECT','EMBED','SVG','MATH','FORM','INPUT','BUTTON','VIDEO','AUDIO','SOURCE','LINK','META','BASE']);
    const PREVIEW_ALLOWED_ATTRS = { A: ['href', 'title', 'target', 'rel'], IMG: ['src', 'alt', 'width', 'height'], TH: ['colspan', 'rowspan'], TD: ['colspan', 'rowspan'] };
    function sanitizePreviewBody(html) {
        // Samakan aturan dengan ArticleHtmlSanitizer server: buang tag/atribut berbahaya
        // agar konten yang belum disimpan tidak bisa menjalankan skrip di jendela pratinjau.
        const doc = new DOMParser().parseFromString('<div id="preview-root">' + String(html || '') + '</div>', 'text/html');
        const root = doc.getElementById('preview-root');
        if (!root) return '';
        const clean = (parent) => {
            [...parent.childNodes].forEach(node => {
                if (node.nodeType === Node.TEXT_NODE) return;
                if (node.nodeType !== Node.ELEMENT_NODE) { node.remove(); return; }
                const tag = node.tagName.toUpperCase();
                if (PREVIEW_DROP_TAGS.has(tag)) { node.remove(); return; }
                clean(node);
                if (!PREVIEW_ALLOWED_TAGS.has(tag)) {
                    while (node.firstChild) parent.insertBefore(node.firstChild, node);
                    node.remove();
                    return;
                }
                [...node.attributes].forEach(attr => {
                    const name = attr.name.toLowerCase();
                    const value = (attr.value || '').trim();
                    const allowed = (PREVIEW_ALLOWED_ATTRS[tag] || []).includes(name);
                    if (!allowed || name.startsWith('on')) { node.removeAttribute(attr.name); return; }
                    if (name === 'href' && !/^(?:https?:|mailto:|tel:|\/|#)/i.test(value)) { node.removeAttribute(attr.name); return; }
                    if (name === 'src') {
                        let ok = false;
                        if (/^https?:\/\//i.test(value) || value.startsWith('//')) {
                            try {
                                const parsed = new URL(value, window.location.href);
                                ok = parsed.origin === window.location.origin && /^(?:https?:)$/.test(parsed.protocol);
                            } catch (e) { ok = false; }
                        } else {
                            ok = /^(?:\/)?(?:storage|images)\//.test(value) && !value.includes('..') && !value.includes('\\');
                        }
                        if (!ok) { node.removeAttribute(attr.name); return; }
                    }
                    if (name === 'target' && !['_blank', '_self'].includes(value)) { node.removeAttribute(attr.name); return; }
                    if (['width', 'height', 'colspan', 'rowspan'].includes(name) && !/^\d+$/.test(value)) { node.removeAttribute(attr.name); }
                });
                if (tag === 'A' && node.getAttribute('target') === '_blank') node.setAttribute('rel', 'noopener noreferrer');
            });
        };
        clean(root);
        return root.innerHTML;
    }
    function buildPreviewHtml() {
        const title = el('articleTitle').value.trim() || 'Tanpa judul';
        const excerpt = el('articleExcerpt').value.trim();
        const rawBody = editor?.getContent() || '';
        const body = rawBody.trim() ? sanitizePreviewBody(rawBody) : '<p class="empty">Belum ada isi artikel.</p>';
        const category = el('articleCategory').value.trim() || 'artikel';
        const schedule = el('articleDate').value;
        const published = article?.status === 'published';
        // Tag penutup head/body dipecah agar tidak ada urutan penutup literal di dalam script inline;
        // injektor skrip (ekstensi browser, logger, dsb.) bisa menyisipkan kode di titik itu dan merusak halaman.
        const close = (tag) => '</' + tag + '>';
        return '<!doctype html><html lang="id"><head><meta charset="utf-8">'
            + '<meta name="viewport" content="width=device-width,initial-scale=1">'
            // Lapisan kedua: meski ada konten lolos, CSP melarang skrip berjalan di jendela pratinjau.
            + '<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src \'self\' data: blob:; style-src \'unsafe-inline\'; font-src \'self\'">'
            + '<meta name="referrer" content="no-referrer">'
            + '<title>Pratinjau — ' + esc(title) + '</title>'
            + '<style>body{margin:0;background:#f7fbfe;color:#101418;font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;line-height:1.75}'
            + 'main{max-width:760px;margin:0 auto;padding:36px 22px 72px;background:#fff}'
            + '.badge{display:inline-block;margin:0 0 10px;padding:4px 11px;border-radius:999px;background:rgba(0,168,232,.14);color:#0077B6;font-size:12px;font-weight:800;letter-spacing:.02em}'
            + 'h1{font-size:clamp(26px,4vw,40px);line-height:1.12;letter-spacing:-.02em;margin:0 0 12px}'
            + '.lead{font-size:17px;color:#3c5563;margin:0 0 14px}'
            + '.meta{font-size:13px;color:#4b5563;margin:0 0 20px}'
            + 'hr{border:0;border-top:1px dashed rgba(0,119,182,.24);margin:0 0 24px}'
            + 'img{max-width:100%;height:auto;border-radius:14px}h2,h3{line-height:1.3}'
            + '.empty{color:#4b5563;font-style:italic}' + close('style') + close('head')
            + '<body><main>'
            + '<p class="badge">Pratinjau ' + (published ? 'artikel terbit' : 'draf — belum diterbitkan') + '</p>'
            + '<h1>' + esc(title) + '</h1>'
            + (excerpt ? '<p class="lead">' + esc(excerpt) + '</p>' : '')
            + '<p class="meta">' + esc(category) + (schedule ? ' • jadwal ' + esc(schedule.replace('T', ' ')) : '') + '</p>'
            + '<hr>' + body + '</main>' + close('body') + close('html');
    }
    function openPreview() {
        if (previewBlobUrl) URL.revokeObjectURL(previewBlobUrl);
        previewBlobUrl = URL.createObjectURL(new Blob([buildPreviewHtml()], {type:'text/html'}));
        const win = window.open(previewBlobUrl, '_blank');
        if (win) win.opener = null;
        else A.showToast('Popup diblokir browser. Izinkan popup untuk pratinjau.');
    }

    /* ---------- Mode fokus ---------- */
    function setFocusMode(on) {
        document.body.classList.toggle('studio-focus', on);
        const btn = el('focusToggle');
        btn.setAttribute('aria-pressed', String(on));
        btn.textContent = on ? 'Keluar mode fokus' : 'Mode fokus';
        btn.classList.toggle('btn-primary', on);
        btn.classList.toggle('btn-glass', !on);
        if (on) {
            el('articleTitle').focus({ preventScroll: true });
        }
    }

    /* ---------- Sticky offset (di bawah topbar admin) ---------- */
    function syncStickyTop() {
        const bar = document.querySelector('.topbar');
        const height = bar ? Math.round(bar.getBoundingClientRect().height) : 0;
        document.documentElement.style.setProperty('--studio-top', height + 'px');
    }

    /* ---------- Animasi masuk (anime.js, hormati reduced-motion) ---------- */
    function playEntrance() {
        if (!window.anime || reduceMotion()) return;
        const targets = ['.studio-bar', '.studio-canvas > .studio-sheet', '.studio-side > .studio-panel'];
        try {
            window.anime({
                targets: targets.join(','),
                opacity: [0, 1],
                translateY: [10, 0],
                duration: 420,
                delay: window.anime.stagger(55),
                easing: 'easeOutQuad'
            });
            // Jaring aman: bila animasi terhenti (tab disembunyikan, dsb.), pastikan elemen tetap terlihat.
            window.setTimeout(() => {
                document.querySelectorAll(targets.join(',')).forEach(node => { node.style.opacity = ''; node.style.transform = ''; });
            }, 1400);
        } catch (e) {}
    }

    /* ---------- Boot ---------- */
    async function boot() {
        syncStickyTop();
        window.addEventListener('resize', () => { syncStickyTop(); autoGrowTitle(); });
        try {
            if (ARTICLE_ID) {
                const response = await get(BASE_URL + '/' + ARTICLE_ID);
                fillForm(response.data);
            } else {
                fillForm({title:'',excerpt:'',body:'',category:'artikel',status:'draft',focal_x:50,focal_y:50,user:CURRENT_USER});
            }
            await initEditor(article.body || '');

            ['articleTitle','articleExcerpt','articleCategory','articleImageAlt'].forEach(id => el(id).addEventListener('input', () => {
                markDirty(); updateCounters(); updateCardPreview();
            }));
            el('articleDate').addEventListener('input', () => { applyStatus(); updateCardPreview(); markDirty(); });
            ['focalX','focalY'].forEach(id => el(id).addEventListener('input', () => { updateFocalPreview(); markDirty(); }));
            el('articleTitle').addEventListener('blur', validateTitle);

            // Pratinjau titik fokus: klik/seret pada gambar.
            const focal = el('imagePreview');
            focal.addEventListener('pointerdown', (event) => {
                if (el('imagePreview').hidden) return;
                focalDragging = true;
                try { focal.setPointerCapture(event.pointerId); } catch (e) {}
                setFocalFromPointer(event);
            });
            focal.addEventListener('pointermove', (event) => { if (focalDragging) setFocalFromPointer(event); });
            ['pointerup','pointercancel'].forEach(ev => focal.addEventListener(ev, () => { focalDragging = false; }));
            el('focalReset').addEventListener('click', () => {
                el('focalX').value = '50'; el('focalY').value = '50';
                updateFocalPreview(); markDirty();
            });

            // Unggah gambar: klik, drag & drop.
            el('articleImage').addEventListener('change', (event) => {
                const file = event.target.files[0];
                if (file) setPendingImage(file);
            });
            const drop = el('imageDrop');
            ['dragenter','dragover'].forEach(ev => drop.addEventListener(ev, (event) => {
                event.preventDefault(); drop.classList.add('is-drag');
            }));
            ['dragleave','dragend'].forEach(ev => drop.addEventListener(ev, () => drop.classList.remove('is-drag')));
            drop.addEventListener('drop', (event) => {
                event.preventDefault();
                drop.classList.remove('is-drag');
                const file = event.dataTransfer?.files?.[0];
                if (!file) return;
                if (!/^image\//.test(file.type)) { A.showToast('Berkas harus berupa gambar (JPG, PNG, WebP).'); return; }
                if (file.size > 2 * 1024 * 1024) { A.showToast('Ukuran gambar maksimal 2 MB.'); return; }
                try {
                    const transfer = new DataTransfer();
                    transfer.items.add(file);
                    el('articleImage').files = transfer.files;
                } catch (e) {}
                setPendingImage(file);
            });
            el('imageClear').addEventListener('click', () => {
                releasePreviewObjectUrl();
                el('articleImage').value = '';
                renderImage(featuredImagePath);
                markDirty();
            });

            // Tombol cepat jadwal.
            document.querySelectorAll('[data-schedule]').forEach(btn => btn.addEventListener('click', () => {
                const mode = btn.dataset.schedule;
                if (mode === 'clear') el('articleDate').value = '';
                else if (mode === 'now') el('articleDate').value = toLocalStamp(new Date());
                else {
                    const tomorrow = new Date();
                    tomorrow.setDate(tomorrow.getDate() + 1);
                    tomorrow.setHours(8, 0, 0, 0);
                    el('articleDate').value = toLocalStamp(tomorrow);
                }
                applyStatus(); updateCardPreview(); markDirty();
            }));

            el('focusToggle').addEventListener('click', () => setFocusMode(!document.body.classList.contains('studio-focus')));

            setState('saved', 'Belum ada perubahan');
            updateCounters();
            updateStats();
            updateCardPreview();
            playEntrance();
        } catch (error) {
            el('studioErrors').innerHTML = `<p class="form-err">${esc(error.message)}</p>`;
        }
    }

    el('saveDraft').addEventListener('click', () => save('draft'));
    el('publishArticle').addEventListener('click', () => save('published'));
    el('previewArticle').addEventListener('click', openPreview);
    el('importDocx').addEventListener('click', async event => {
        const file = el('docxFile').files[0];
        if (!file) { A.showToast('Pilih dokumen .docx terlebih dahulu.'); return; }
        const button = event.currentTarget; button.disabled = true;
        const payload = new FormData(); payload.append('document', file);
        try {
            const result = await sendForm(@json(route('dashboard.articles.import-docx')), 'POST', payload);
            editor?.setContent(result.data.body || ''); markDirty(); updateStats();
            A.showToast('Konten DOCX berhasil dimasukkan. Periksa kembali formatnya.');
        } catch (error) { A.showToast(error.message); }
        finally { button.disabled = false; }
    });
    el('importPaste').addEventListener('click', () => {
        const text = el('pasteText').value.trim();
        if (!text) { A.showToast('Tempel teks terlebih dahulu.'); return; }
        const html = text.split(/\r?\n\s*\r?\n/).map((paragraph) => `<p>${esc(paragraph).replace(/\r?\n/g, '<br>')}</p>`).join('');
        editor?.setContent(html);
        markDirty();
        updateStats();
        A.showToast('Teks tempelan dimasukkan ke editor.');
    });

    // Pintasan keyboard: Ctrl+S menyimpan sesuai status artikel saat ini
    // (draf tetap draf, artikel terbit tetap terbit); turun ke draf hanya lewat tombol khusus.
    const saveCurrent = () => save(article?.status === 'published' ? 'published' : 'draft');
    document.addEventListener('keydown', (event) => {
        const mod = event.ctrlKey || event.metaKey;
        if (mod && !event.shiftKey && event.key.toLowerCase() === 's') {
            event.preventDefault();
            saveCurrent();
        } else if (mod && event.shiftKey && event.key.toLowerCase() === 'p') {
            event.preventDefault();
            openPreview();
        } else if (event.key === 'Escape' && document.body.classList.contains('studio-focus')) {
            setFocusMode(false);
        }
    });

    window.addEventListener('beforeunload', event => {
        if (!dirty || saving) return;
        event.preventDefault(); event.returnValue = '';
    });
    boot();
})();
</script>
@endsection
