# Analisis Pasca-Handover & Rekomendasi Redesign UI

Tanggal verifikasi: **16 Desember 2026**  
Lingkup: project lokal `C:\xampp\htdocs\admin` (Laravel 12, PHP 8.2, MariaDB 10.4 XAMPP).  
Status: **belum ada source code aplikasi yang diubah untuk redesign.** Dokumen ini berisi hasil analisis, temuan, dan usulan yang menunggu persetujuan user.

---

## 1. Ringkasan eksekutif

- Project lokal sudah berjalan di `http://127.0.0.1:8000` memakai database lokal `administrator_smaga_local` hasil import dump user.
- Sejak backup 7 Desember 2026, ada **9 file aplikasi berubah** dan **4 file aplikasi baru**. Perubahan terbesar: **Article Studio** sebagai editor artikel penuh dan **redesign halaman artikel + navbar publik bersama**.
- Verifikasi runtime 16 Des: halaman publik utama 200, login + dashboard 200, Article Studio create/edit berfungsi, CRUD artikel + upload gambar + sanitasi HTML berfungsi, halaman artikel publik + lightbox berfungsi, tidak ada error console browser.
- Test suite: **114 lulus, 2 gagal (1183 assertion, ~150 detik)**. Kedua kegagalan adalah ekspektasi test lama yang belum mengikuti Article Studio dan URL turunan gambar `?v=<hash>`.
- Ada **1 bug fungsional penting** di Article Studio: gambar yang diunggah lewat editor HugeRTE disimpan sebagai URL absolut, sedangkan sanitizer hanya mengizinkan path relatif, sehingga `src` gambar hilang saat artikel disimpan.
- Rekomendasi redesign disusun bertahap (P0 perbaikan bug → fondasi design token/komponen → halaman publik → admin/Article Studio → QA). **Belum dieksekusi.**

---

## 2. Kondisi lokal & backup

| Komponen | Kondisi |
|---|---|
| Server lokal | `php artisan serve --host=127.0.0.1 --port=8000` berjalan; `GET /` 200 (~0.5–1.2 dtk) |
| `.env` aktif | `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://127.0.0.1:8000`, `LOG_LEVEL=debug`, `DB_DATABASE=administrator_smaga_local`, `DB_USERNAME=root`, password kosong, `SESSION_SECURE_COOKIE=false`; `APP_KEY` terverifikasi tidak berubah dari backup |
| Database lokal | `administrator_smaga_local` hasil import dump `administrator_sman3_slo_sch_id_2026-12-16_13-37-16_mysql_data_XUork.sql` (148.295 byte): 37 tabel, 44 migrasi `Ran` |
| Isi data awal dump | `users=34`, `articles=4`, `works=24`, `members=25`, `site_media=16`, `settings=10`, `activity_logs=372`, `permissions=25`, `roles=7`, `permission_role=94` |
| Database cadangan | `smaga_admin` lama tidak dipakai `.env`; backup SQL di `storage\app\local-backups\smaga_admin-20261216-203044.sql` |
| Backup `.env` | `storage\app\local-backups\env-asli-20261216-203039.bak` dan backup sebelum pindah DB |
| Storage publik | `public\storage` = junction ke `storage\app\public`; `php artisan about` menunjukkan `LINKED`; salinan lama disimpan di `storage\app\local-backups\public-storage-copy-20261216-203220` |
| Akun Developer lokal | user baru `devlocal` (id 35, role Developer, aktif) di database lokal; akun `arpaa` dari dump tidak diubah; password acak lokal disimpan di `storage\app\local-backups\devlocal-password.txt` (tidak ditulis di dokumentasi) |
| Dokumen handover | 6 dokumen (`PROJECT_OVERVIEW.md`, `PROJECT_CONTEXT.md`, `DEVELOPMENT_LOG.md`, `TECHNICAL_DECISIONS.md`, `TODO.md`, `AGENTS.md`) dipulihkan dari `administrator-smaga-handover-docs.zip` |
| Dependency dev | `composer install` selesai; Pest tersedia |
| Data uji | Artikel uji (id 5–7), gambar uji, dan activity log `devlocal` sudah dibersihkan; `articles` kembali 4 dan `activity_logs` kembali 372 |

---

## 3. Perubahan sejak backup 7 Desember 2026

Pembanding: `C:\Users\ARVA\Downloads\administrator.sman3-slo.sch.id_20261207_223447.zip`, diekstrak selektif ke `storage\app\local-backups\backup-20261207-compare\`.

Hasil perbandingan (tanpa `vendor/`, `node_modules/`, `storage/`, `public/storage`, `.env`, `bootstrap/cache/`): **219 file tambahan, 9 file berubah, 0 file hilang**. Mayoritas file tambahan berasal dari `.github/prompts` + `.github/skills`, dokumen handover yang dipulihkan, dan aset build; 4 di antaranya file aplikasi baru.

### 3.1 File aplikasi berubah (9)

| File | Perubahan utama |
|---|---|
| `routes/web.php` | Tambah `GET dashboard/articles/create` (`dashboard.articles.create`) dan `GET dashboard/articles/{article}/edit` (`dashboard.articles.edit`) sebelum route parameter `{article}`. |
| `app/Http/Controllers/ArticleController.php` | `index` eager-load `user:id,name`, pencarian judul/slug via `q`, filter `status`, urut `updated_at` desc; tambah `createPage()` dan `editPage()` yang merender `admin.article-studio`; `show` eager-load user; response `update` memuat `user`. |
| `app/Support/PublicImageDerivative.php` | URL turunan menjadi `asset('storage/'.$derivative).'?v='.$fingerprintHash` (cache busting). |
| `resources/views/admin/articles.blade.php` | Menjadi halaman daftar artikel saja; form modal HugeRTE lama dihapus; tombol “+ Artikel Baru” dan “Ubah” menuju Article Studio; tambah kolom Author, pencarian judul/slug, debounce 250ms, info pagination. |
| `resources/views/layouts/public-articles.blade.php` | Redesign layout artikel: header kaca bersama, breadcrumb tanpa “Karya”, meta bar, TOC `<details>`, anchor `#` per subjudul, tombol salin tautan/blok kode, lightbox gambar, animasi reveal `anime.js`, helper `copyText`. |
| `resources/views/articles/show.blade.php` | Markup artikel baru: `article-head`, `meta-bar`, author/divisi/tanggal/jumlah kata/share, anchor heading, related + posisi fokus gambar artikel terkait, lightbox. |
| `resources/views/errors/smaga-layout.blade.php` | Header lama diganti include partial `public-nav`; link favicon sudah ada. |
| `resources/views/welcome.blade.php` | Pakai partial navbar bersama; tambah `<meta name="csrf-token">`; section `portfolio-hero` (“Dari ide, jadi karya.” + jumlah karya/artikel/3 divisi); kartu artikel dengan chip tanggal, ringkasan clamp 2 baris, meta dirapikan; CSS/JS navbar lama dihapus. |
| `public/build/manifest.json` | CSS entry berubah dari `app-D6nK6-_h.css` menjadi `app-DffL178V.css`; JS tetap `app-DMsN-rLE.js`. |

### 3.2 File aplikasi baru (4)

| File | Peran |
|---|---|
| `resources/views/admin/article-studio.blade.php` | Editor artikel penuh: HugeRTE via CDN, statistik kata/karakter/menit baca, impor DOCX/paste teks, panel publikasi (kategori datalist, jadwal + tombol cepat Sekarang/Besok 08:00/Kosongkan), upload gambar drag-drop + titik fokus + slider + reset, pratinjau kartu, panel penulis, pratinjau tab baru via Blob, mode fokus, shortcut `Ctrl+S`/`Ctrl+Shift+P`/`Esc`, peringatan perubahan belum tersimpan, konfirmasi terbit/turun draf, redirect ke halaman edit setelah create. |
| `resources/views/partials/public-nav.blade.php` | Markup header publik bersama untuk beranda, artikel, karya, dan halaman error. |
| `resources/views/partials/public-nav-style.blade.php` | CSS header kaca + menu mobile bersama. |
| `resources/views/partials/public-nav-script.blade.php` | JS pil kaca + toggle menu mobile (`@once`). |

Catatan: `resources/js/app.js` dan `resources/css/app.css` tidak berubah dibanding backup. `/artikel` → `/karya?filter=artikel` sudah merupakan perilaku lama (`PublicArticleController@index`), bukan perubahan pasca-handover.

---

## 4. Hasil verifikasi 16 Desember 2026

### 4.1 HTTP & halaman

| URL | Hasil |
|---|---|
| `/` | 200 (~0.49–1.16 dtk) |
| `/karya`, `/karya?filter=artikel` | 200 |
| `/login` | 200 |
| `/sitemap.xml`, `/visi-misi`, `/anggota`, `/faq`, `/pendaftaran` | 200 |
| `/artikel` | 302 → `/karya?filter=artikel` |
| `/artikel/fractal` | 200; TOC `<details open>`, heading anchor, meta bar, share, related tampil |
| `/artikel/look-at-this-boy` | 200; TOC tidak dirender karena artikel pendek/tanpa heading |
| `/artikel/stuff-look-at-this-boy` (draf) | 404 (benar) |
| `/artikel/tidak-ada` (halaman 404 kustom) | 404; favicon link ada; teks artefak `;..` tidak muncul |
| URL turunan gambar `storage/public-optimized/...webp?v=<hash>` | 200, `image/webp` |
| 3 gambar statis di beranda/karya | **404**: `images/activity/documentation.jpg`, `images/activity/coding-night.jpg`, `images/karya/karya-jn.jpg` (bagian dari daftar 30 gambar hilang yang sudah ada di TODO) |

### 4.2 Login & dashboard (akun `devlocal`)

- `POST /login` → 302 ke `/dashboard`; cookie sesi + CSRF berfungsi.
- 200: `/dashboard`, `/dashboard/articles`, `/dashboard/articles/create`, `/dashboard/articles/2/edit`, `/dashboard/media-compressor`, `/dashboard/articles?search=fractal`, `/dashboard/users`, `/dashboard/roles`, `/dashboard/backup`, `/dashboard/settings`.
- Catatan: `/dashboard/activity-logs` 404 karena route yang benar adalah `/dashboard/logs` (`dashboard.logs.index`).
- Browser in-app (Chromium): login berhasil, **tidak ada error console** di login, dashboard, Article Studio create/edit, media compressor, beranda, artikel, dan karya.

### 4.3 Article Studio & endpoint artikel

- JSON `GET /dashboard/articles` mengembalikan paginator di dalam `data`; `?q=boy` menemukan 2 artikel (`look-at-this-boy`, `stuff-look-at-this-boy`) beserta `user.name`; `?q=fractal&status=published` mengembalikan 1 artikel.
- JSON `GET /dashboard/articles/2` memuat `user` (Habibi) dan body tersanitasi; `GET /dashboard/articles/4` memuat user Nabil.
- Halaman edit `/dashboard/articles/2/edit`: HugeRTE termuat dari CDN (`hugerte@1.0.15`), editor berisi 18.554 karakter, statistik kata `2.552`, panel penulis menampilkan **Habibi** (inisial H), status **Terbit**, tanggal jadwal terisi, gambar pratinjau tampil.
- Halaman create: HugeRTE termuat, status **Draf**, panel penulis masih menampilkan **“Penulis artikel”** (inisial P) sampai artikel disimpan.
- CRUD API: create 201 → `slug` dibuat dari judul, `user_id` terisi; show; update via `_method=PUT` → 200 + `user`; delete → `{ok:true}`, artikel soft-delete, gambar unggulan dihapus dari disk. Semua artikel uji sudah dibersihkan.
- Sanitasi HTML: `<script>` dihapus, atribut `onclick` dihapus, heading dipertahankan.
- Upload gambar `POST /dashboard/articles/image-upload` berhasil (lokasi berisi URL absolut `http://127.0.0.1:8000/storage/article-images/...`).
- `POST /dashboard/articles/import-docx` dengan file tidak valid → 422 JSON `Berkas bukan dokumen .docx yang valid.`
- Lightbox: diuji dengan artikel uji sementara berisi gambar relatif `/storage/...`; klik gambar → lightbox `display:grid`, gambar terisi, scroll dikunci; `Escape` → tertutup, fokus/scroll pulih.
- Media compressor: halaman 200, tanpa error console; semua proses tetap client-side (belum diuji dengan berkas media nyata di sesi ini).

### 4.4 Test suite

```text
php artisan test
114 passed, 2 failed (1183 assertions, 150.26s)
```

Dua kegagalan:

1. `tests/Feature/ArticleTest.php:177` — masih mengharapkan `hugerte@1.0.15`, teks `Impor dari Google Docs`, dan `images_upload_handler` ada di `/dashboard/articles`. Sekarang HugeRTE ada di Article Studio (`/dashboard/articles/create`).
2. `tests/Feature/PublicSiteTest.php:235` — memakai `toEndWith('.webp')`, gagal karena URL turunan sekarang berakhiran `?v=<hash>` (path file tetap `.webp`).

Keduanya adalah ekspektasi test lama yang perlu disesuaikan; belum diubah.

### 4.5 Konsistensi build

- `resources/js/app.js` saat ini tidak lagi mengimpor modul Flappy Bird yang hilang (komentar di file menyatakan import lama sudah dihapus).
- Build percobaan ke folder sementara (`npx vite build --outDir storage/logs/build-check --emptyOutDir`, folder sudah dihapus): **sukses**.
  - JS: `app-DMsN-rLE.js` — hash sama dengan manifest saat ini.
  - CSS: build baru menghasilkan `app-AsxB7lmd.css` (48.23 kB) sedangkan manifest menunjuk `app-DffL178V.css` (62.7 kB) — **tidak sama**.
- Tidak ditemukan `@vite`/referensi `build/assets` di view manapun; semua halaman yang diperiksa memakai CSS/JS inline dan CDN. Artinya bundle `public/build` saat ini tidak dipakai tampilan, tetapi tetap tidak sinkron dan menyisakan file lama (`app-BF5zDjFK.css`, `app-D6nK6-_h.css`).

---

## 5. Temuan, bug, dan risiko

Status: `[TERVERIFIKASI]` = dibuktikan di lokal; `[BELUM TERVERIFIKASI]` = belum diuji penuh.

| # | Prioritas | Temuan | Bukti / status |
|---|---|---|---|
| 1 | **P1** | **Gambar body yang diunggah via HugeRTE kehilangan `src` saat artikel disimpan.** `uploadImage()` mengembalikan URL absolut (`Storage::disk('public')->url()`), sementara `ArticleHtmlSanitizer::isSafeImage()` hanya menerima `storage/...`, `/storage/...`, `images/...`, `/images/...`. | `[TERVERIFIKASI]` Uji sanitizer langsung: input `<img src="http://127.0.0.1:8000/storage/...jpg">` → output `<img alt="...">` tanpa `src`; input path relatif `/storage/...` → `src` dipertahankan. Dampak: gambar yang disisipkan lewat toolbar editor hilang saat disimpan. |
| 2 | **P1** | **`Ctrl+S` selalu menyimpan sebagai draf.** Pada artikel berstatus terbit, shortcut memicu konfirmasi “Turunkan artikel ke draf?” dan bila disetujui artikel turun dari publik. Tooltip tombol juga menyebut “Simpan sebagai draf (Ctrl+S)”. | `[TERVERIFIKASI]` dari source `article-studio.blade.php`: handler `keydown` memanggil `save('draft')`; `save()` menampilkan konfirmasi turun draf bila `status==='draft' && wasPublished`. Belum diuji klik nyata agar tidak mengubah data. |
| 3 | **P2** | **Panel penulis artikel baru menampilkan “Author: Penulis artikel”** (inisial P) sampai halaman edit dimuat ulang setelah redirect. | `[TERVERIFIKASI]` di browser pada `/dashboard/articles/create`; `store()` tidak mengembalikan relasi `user`, dan `fillForm()` memakai fallback “Penulis artikel”. Transien karena setelah create langsung redirect ke `/edit`. |
| 4 | **P2** | **Belum ada autosave/working copy/revisi.** Peringatan hanya `beforeunload`; pesan di kode menyebut “Versi awal Beta 2.0 belum memiliki working copy/revision”. | `[TERVERIFIKASI]` dari source; risiko kehilangan perubahan bila tab tertutup paksa atau sesi habis. |
| 5 | **P2** | **Ketergantungan CDN eksternal**: HugeRTE `cdn.jsdelivr.net/npm/hugerte@1.0.15`, anime.js `cdn.jsdelivr.net/npm/animejs@3.2.2` (plus Google Fonts). Bila CDN diblokir, editor tidak termuat dan hanya error di area form. | `[TERVERIFIKASI]` dari source + network browser (CDN 200 di lingkungan uji). |
| 6 | **P2** | **Pratinjau artikel memakai HTML editor tanpa sanitasi** di Blob tab baru (`window.open(blobUrl)`), sedangkan server baru menyaring saat disimpan. | `[TERVERIFIKASI]` dari source (`buildPreviewHtml`); risiko self-XSS jika HTML berbahaya ditempel ke editor lalu dipratinjau. Belum diuji eksploitasi. |
| 7 | **P2** | **2 test gagal karena ekspektasi lama** (lihat 4.4). | `[TERVERIFIKASI]` |
| 8 | **P2** | **`public/build` tidak sinkron & tidak direferensikan view**; ada file CSS lama tertinggal di `public/build/assets`. | `[TERVERIFIKASI]` build sementara; keputusan perlu: sinkronkan/hapus build atau biarkan karena tidak dipakai. |
| 9 | **P1 (lama)** | **Gambar statis hilang** masih ada (3 contoh 404 ditemukan di beranda/karya); daftar 30 path ada di TODO 2.2. | `[TERVERIFIKASI]` di lokal |
| 10 | **P2** | **Konsistensi desain**: token warna/radius/shadow/typography tersebar sebagai CSS inline di banyak view (terutama `welcome.blade.php` ~170 KB), admin memakai pola berbeda dari publik; halaman artikel sudah lebih baru daripada beranda/karya/visi-misi/FAQ/error. | `[TERVERIFIKASI]` dari source |

Catatan item lama yang sudah tidak sesuai:

- TODO 2.3 (favicon di layout error): `errors/smaga-layout.blade.php` **sudah punya** `<link rel="icon">` dan `<link rel="apple-touch-icon">`; `public/favicon.ico` (363.130 byte) dan `images/logo-administrator.png` ada. Yang tersisa adalah verifikasi produksi.
- TODO 3.3 (teks `;..` di 404): source `errors/404.blade.php` sudah bersih dan render 404 tidak menampilkan artefak tersebut.
- TODO 3.2 (`resources/js/app.js` impor Flappy Bird): file saat ini sudah tidak mengimpor modul yang hilang; build percobaan sukses.

---

## 6. Rekomendasi redesign UI (usulan — belum dieksekusi)

### 6.1 Prinsip

1. **Perbaiki dulu yang merusak konten/kepercayaan** (upload gambar, shortcut simpan, data hilang) sebelum kosmetik.
2. **Satu bahasa visual** untuk publik dan admin: token warna, tipografi, radius, shadow, spacing, state fokus, tombol, kartu, form, tabel.
3. **Redesign bertahap per halaman**, jangan tulis ulang `welcome.blade.php` sekaligus; pecah komponen/partial dulu.
4. **Hormati batasan yang ada** (lihat bagian 7) dan uji desktop + mobile.

### 6.2 Prioritas pekerjaan

#### P0 — Perbaikan fungsional sebelum redesign (wajib)

- Perbaiki URL gambar body HugeRTE: opsi terbaik `uploadImage()` mengembalikan path relatif `/storage/...` (atau sanitizer menerima URL same-origin lalu menormalkan ke relatif), ditambah test regresi.
- Perbaiki semantik `Ctrl+S`: simpan sesuai status artikel saat ini (draf tetap draf, terbit tetap terbit dengan konfirmasi yang jelas), bukan selalu memicu turun draf; perjelas label tombol.
- Tampilkan penulis yang benar di panel Article Studio untuk artikel baru (bisa dari data user yang dikirim controller atau dari `/dashboard` yang sudah memuat user).
- Sesuaikan 2 test lama (ArticleTest & PublicSiteTest) — setelah disetujui.
- Putuskan penanganan 30 gambar statis hilang (restore file atau ganti path/fallback).

#### P1 — Fondasi design system

- Kumpulkan token yang sudah ada di CSS publik/admin ke satu sumber (partial atau `resources/css` yang benar-benar dipakai):
  - warna primary/ocean (`#0077B6`, `#00A8E8`, cyan aksen), netral, surface, border, status;
  - radius, shadow, spacing scale, font scale, state hover/focus/disabled;
  - dark mode admin memakai token semantik yang sama.
- Standarkan komponen dasar: tombol (primary/glass/ghost/danger, ukuran sm/md), input + label + error + hint, kartu, badge/chip, tabs, modal/confirm, toast, pagination, empty/loading/error state.
- Standarkan aksesibilitas: kontras teks, ring fokus konsisten, target sentuh ≥44px di mobile, `prefers-reduced-motion`, ARIA pada menu/tab/dialog.
- Pisahkan CSS/JS inline besar dari `welcome.blade.php` per partial/komponen (navbar publik sudah jadi contoh yang baik).

#### P1 — Halaman publik

- **Beranda**: pertahankan identitas biru/glass yang sudah ada, rapikan hierarki hero → statistik → 3 divisi → karya/artikel → FAQ; samakan gaya kartu artikel/karya dengan token baru; pastikan kartu artikel konsisten (chip tanggal, clamp judul/ringkasan, author).
- **Karya**: jangan ubah layout desktop saat menyentuh mobile (batasan); fokus pada konsistensi tombol filter/search, empty state, dan fokus gambar.
- **Artikel**: pertahankan layout baca kaya (hero, meta bar, TOC, anchor, share, lightbox, related); evaluasi:
  - lebar baca ideal 65–75 karakter, ritme heading/paragraf, tabel & blok kode;
  - TOC desktop sticky dengan highlight aktif, mobile akordeon (sudah ada);
  - gambar body dengan caption/alt dan lightbox; tombol salin tautan/blok kode dengan feedback visual.
- **Visi & Misi / Anggota / FAQ / Pendaftaran**: samakan header, spacing section, kartu, form, dan empty state dengan bahasa visual baru; pastikan halaman error/maintenance konsisten.

#### P1 — Panel admin & Article Studio

- **Shell admin**: pertajam hierarki sidebar/topbar, judul halaman, breadcrumb, spacing konten; konsisten di tema terang/gelap.
- **Dashboard**: kartu statistik lebih ringkas dengan hierarki angka/label yang jelas, grafik aktivitas responsif dan punya empty state.
- **Daftar artikel/tabel lain**: konsistenkan toolbar (search + filter + tombol utama), kolom author, pagination, loading/empty/error state, dan aksi baris.
- **Article Studio**:
  - pertahankan panel publikasi, statistik, impor DOCX/paste, fokus gambar, mode fokus, shortcut;
  - perjelas state simpan (belum berubah / berubah / menyimpan / tersimpan / gagal), bedakan aksi “Simpan draf” vs “Terbitkan/Simpan perubahan”;
  - tambahkan konfirmasi yang tepat untuk perubahan artikel terbit; pertimbangkan autosave draf lokal atau revision bila disetujui;
  - pratinjau via tab baru: sanitasi HTML atau tampilkan dalam sandbox iframe;
  - fallback bila CDN gagal (pesan jelas + opsi muat ulang) atau bundel lokal HugeRTE/anime bila diizinkan.
- **Kompres Media**: pertahankan semua proses client-side, label “bukan AI”, sharpening default 0; rapikan alur tab (Kompres gambar/video, Jernih gambar/video), area drop, perbandingan sebelum/sesudah, progress/stop, dan pesan peringatan di mobile.

#### P2 — Kualitas & performa

- Bersihkan/sinkronkan `public/build` atau hapus jika dipastikan tidak dipakai (setelah keputusan user).
- Lazy-load gambar non-hero, atribut `width`/`height` untuk mencegah CLS, kompres gambar statis yang besar.
- Audit aksesibilitas (keyboard, screen reader, kontras) dan uji Lighthouse untuk halaman publik utama.
- Tambah test untuk Article Studio (upload gambar body, shortcut simpan, sanitasi, redirect, pratinjau) dan perbarui ekspektasi lama.

### 6.3 Urutan eksekusi yang disarankan

1. **Tahap 0 (P0)**: perbaiki upload gambar body, `Ctrl+S`, panel penulis, dan test lama; putuskan gambar statis hilang.
2. **Tahap 1 (Fondasi)**: token + komponen dasar + partial CSS/JS; tidak mengubah tampilan besar dulu.
3. **Tahap 2 (Publik)**: beranda, karya (tanpa ubah desktop saat maintenance mobile), artikel polish, visi-misi/anggota/FAQ/pendaftaran, error.
4. **Tahap 3 (Admin)**: shell, dashboard, tabel, Article Studio, media compressor.
5. **Tahap 4 (QA)**: test suite, Lighthouse/a11y, regresi desktop+mobile, build check, dokumentasi.

Setiap tahap perlu konfirmasi user sebelum implementasi.

---

## 7. Batasan yang harus dipertahankan

- Jangan ubah/unggah `.env` produksi; jangan ganti `APP_KEY` produksi; jangan `migrate:fresh`.
- Jangan menimpa `storage/`, `public/storage` (junction/symlink resmi), `public/.user.ini`, atau database produksi.
- Media compressor tetap **client-side**; file asli tidak disentuh; label jelas **bukan AI**; sharpening default **0**.
- Scrollbar tetap minimalis; artikel tetap kaya (atas-bawah); perbaikan mobile Karya tidak boleh mengubah tampilan desktop.
- Jangan mengarang informasi; bedakan `[SELESAI]` / proses / rencana; tandai `[BELUM VERIFIKASI]`.
- Jangan menaruh password/kredensial di kode atau dokumentasi.
- Jangan hapus aset eksperimental atau tabel dormant tanpa persetujuan.

---

## 8. Langkah berikutnya (menunggu persetujuan user)

1. Konfirmasi prioritas redesign (mulai dari P0 bug fix, fondasi token, atau halaman tertentu).
2. Setujui perbaikan bug Article Studio (upload gambar body + `Ctrl+S` + author panel) dan penyesuaian test.
3. Tentukan nasib `public/build` dan 30 gambar statis yang hilang.
