# AGENTS.md - Instruksi Kerja untuk AI Berikutnya

Dokumen ini adalah panduan operasional untuk AI yang melanjutkan project Administrator Smaga. Baca ini sebelum mengubah apa pun.

---

## 0. Urutan membaca yang disarankan

1. `PROJECT_OVERVIEW.md` - apa project ini dan fitur apa saja yang ada.
2. `PROJECT_CONTEXT.md` - keinginan user, keputusan dari percakapan, hal yang tidak boleh diubah.
3. `TECHNICAL_DECISIONS.md` - arsitektur, database, dependensi, alasan teknis.
4. `DEVELOPMENT_LOG.md` - apa yang sudah dikerjakan dan bug apa yang pernah ada.
5. `TODO.md` - pekerjaan yang masih terbuka dan prioritasnya.
6. `docs/DEPLOYMENT-AAPANEL.md` - prosedur deploy produksi.

Jika waktu terbatas, minimal baca `PROJECT_CONTEXT.md` bagian 5 dan `TODO.md` bagian 2.

---

## 1. Fakta project yang harus selalu diingat

- Lokasi lokal: `C:\xampp\htdocs\admin` (Windows, PowerShell).
- Produksi: `https://administrator.sman3-slo.sch.id/` (Linux, aaPanel).
- Path produksi: `/www/wwwroot/administrator.sman3-slo.sch.id`.
- Document root produksi: `public/`.
- Stack: PHP 8.2+, Laravel 12, MySQL/MariaDB produksi, SQLite `:memory:` untuk test, Blade, Vite 7, Tailwind 4, Pest 3.
- Repo Git lokal ada (remote `https://github.com/arpaawasheree/admin.git`, branch `main`); perubahan yang belum di-commit tetap harus dilaporkan lewat `git status`/`git diff`, dan dokumentasi tetap menjadi catatan perubahan. Hati-hati saat menimpa file.
- `.env` lokal kini dikonfigurasi untuk lokal (`APP_ENV=local`, MySQL XAMPP, `APP_URL=http://127.0.0.1:8000`); salinan nilai lama ada di `.env.local-backup`. **Jangan pernah mengunggah `.env` atau `.env.local-backup` ke produksi.** Panduan lokal: `docs/LOCAL-DEPLOYMENT.md`.
- Produksi: `CACHE_STORE=database`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`. Lokal (sejak 6 Des 2026): `CACHE_STORE=file`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`.
- Cron produksi menjalankan `php artisan schedule:run` tiap menit; scheduler menjalankan `sessions:prune-anonymous` tiap 15 menit.
- Tidak ada API publik terpisah. Admin memakai JSON endpoint di route yang sama.
- `resources/views/welcome.blade.php` adalah view publik raksasa yang menangani beranda, visi-misi, anggota, FAQ, karya, dan pendaftaran.
- Sejak update GitHub 22 Des 2026 dan penyempurnaan 30 Des 2026 (lokal, belum deploy): dashboard punya modul **Miscellaneous** (aplikasi mini HTML/HTM/ZIP, URL HTTPS beda domain, embed YouTube, dan path internal terintegrasi; React95; berkas di `storage/app/private/miscellaneous`; jendela iframe dengan minimize/maximize/fullscreen; unduh HTML tunggal/ZIP tetapi PHP tidak; hanya Developer yang menyetujui; aplikasi PHP belum punya runtime terisolasi) dan karya punya kolom `show_soon` untuk tag "Segera hadir".
- Music Player Beta 2.0 (28 Des 2026, lokal, belum deploy): addon mandiri `addons/music-player` di beranda/artikel/dashboard, halaman kelola `/dashboard/music`, permission `music.view`/`music.manage`, library privat `data/music` (JSON, di balik kontrak `MusicLibrary`). Detail: `docs/MUSIC_PLAYER_*.md`.
- Music Player versi berikutnya (1 Jan 2027, lokal, belum deploy): parser metadata opsional client-side di halaman kelola (tanpa auto-isi, tanpa endpoint baru), equalizer 5 band/6 preset (default nonaktif, Web Audio lazy + fallback), waveform statis amplitudo nyata/dinamis dengan cache localStorage per area, Media Session + `getNowPlaying()` + event `smaga:music-player-state`, dan tema gelap `ninja` (menggantikan `liquid-glass`). Tidak ada migration/dependency baru. Ditambah layout panel samping/bawah responsif (`core/layout.js`, persist `panelLayout`, clamp `visualViewport`, dock compact tersembunyi saat panel terbuka), animasi `animejs` (`ui/motion.js`, hormati `prefers-reduced-motion`), dan redesign halaman `/dashboard/music`. QA browser: layout/clamp/anime/dashboard mobile + tema gelap sudah dicek; metadata/EQ/waveform dinamis/Media Session dan `prefers-reduced-motion` emulasi belum. Detail: `DEVELOPMENT_LOG.md` bagian 38-39, `docs/MUSIC_PLAYER_NEXT_VERSION_PLAN.md`, dan `docs/MUSIC_PLAYER_TESTING.md` bagian 4.2.
- Ketiga migration pending lokal (`2026_12_17_000001_add_show_soon_to_works_table`, `2026_12_22_000001_create_miscellaneous_apps_table`, `2026_12_28_000001_add_music_permissions`) sudah dijalankan 30 Des 2026 setelah backup `database/backups/pre-migrate-20261230-115830.sql`. Di produksi tetap backup DB dulu sebelum `php artisan migrate --force`; jangan `migrate:fresh`.

---

## 2. Aturan emas (jangan dilanggar)

1. **Jangan mengganti `APP_KEY` produksi.**
2. **Jangan menjalankan `migrate:fresh`, drop database, atau truncate tabel tanpa backup dan persetujuan eksplisit.**
3. **Jangan menimpa `.env` produksi.**
4. **Jangan menghapus/menimpa `storage/`, `public/storage`, atau `public/.user.ini`.**
5. **Jangan menambahkan upload server-side ke alat kompres/jernih media.** Semua harus tetap client-side.
6. **Jangan mengklaim fitur "Jernih" sebagai AI.** Ini hanya peningkatan warna/kontras/ketajaman.
7. **Jangan mengubah tampilan desktop halaman Karya saat memperbaiki mobile.** Uji keduanya.
8. **Jangan menambahkan pencatatan IP/identitas ke data aspirasi.**
9. **Jangan membuka akses user/role/backup ke selain Developer.**
10. **Jangan mengaktifkan `CSP_ENFORCE=true`** tanpa menangani inline script/gaya.
11. **Jangan menghapus aset eksperimental** (`burung.js`, `gbemu.html`, `flappybird.blade.php`, `data/splash.txt`) tanpa bertanya.
12. **Jangan menaruh kredensial/password di kode atau dokumentasi.**

Jika permintaan user bertentangan dengan aturan di atas, jelaskan risikonya dan minta konfirmasi sebelum melanjutkan.

---

## 3. Alur kerja yang diharapkan

### 3.1 Sebelum mengubah

1. Baca file yang relevan, jangan menebak.
2. Cari referensi dengan `grep`/`Select-String` sebelum mengedit.
3. Tentukan apakah perubahan menyentuh:
   - route,
   - controller,
   - model/migration,
   - view publik,
   - view admin,
   - aset build,
   - konfigurasi produksi.
4. Jika menyentuh database: rencanakan backup dan migration baru (jangan edit migration lama yang sudah jalan di produksi).
5. Jika menyentuh UI: tentukan breakpoint dan pastikan desktop tidak berubah.

### 3.2 Saat mengubah

- Lakukan perubahan **minimal** dan terfokus.
- Pertahankan gaya kode dan bahasa komentar yang ada (Indonesia).
- Jangan merapikan file besar sekaligus tanpa diminta; risiko konflik tinggi.
- Jangan mengubah nama route/kolom/format JSON tanpa alasan dan tanpa memperbarui semua pemakai.
- Jangan menambahkan dependency baru tanpa persetujuan; produksi memakai `composer install --no-dev`.

### 3.3 Setelah mengubah

- `php -l` untuk file PHP yang diubah.
- Jalankan test terkait.
- Jika mengubah view/build: `npm run build` (impor rusak di `app.js` sudah dibersihkan 6 Des 2026; tetap cek output build).
- Perbarui `DEVELOPMENT_LOG.md` dan `TODO.md`.
- Laporkan file yang diubah dan hasil verifikasi.

---

## 4. Konvensi kode

### 4.1 PHP / Laravel

- PSR-4, namespace `App\`.
- Controller di `app/Http/Controllers`.
- Form request di `app/Http/Requests` bila validasi kompleks.
- Model di `app/Models`.
- Support/helper di `app/Support`, service di `app/Services`.
- Middleware di `app/Http/Middleware`.
- Gunakan `declare(strict_types=1)` hanya jika file di sekitarnya sudah memakainya; saat ini tidak konsisten. Ikuti file yang diedit.
- Gunakan tipe return dan parameter bila memungkinkan.
- Komentar dan pesan validasi berbahasa Indonesia.
- Nama variabel/kolom `snake_case`; nama class `PascalCase`; method `camelCase`.
- Query Eloquent langsung boleh, tetapi jangan menambah query baru di Blade; pindahkan ke controller/service jika memungkinkan.
- Gunakan `Hash::make`/`Hash::check`, jangan hash manual.
- Gunakan `Str::random`/`Str::uuid` untuk nama file.
- Jangan memakai `env()` di luar `config/`; gunakan `config()`.
- Jangan menaruh logika otorisasi hanya di UI; pasang middleware permission di route.

### 4.2 Route

- Semua route web di `routes/web.php`.
- Beri nama route yang konsisten: `dashboard.<modul>.<aksi>`.
- Gunakan `Route::view` hanya untuk halaman statis tanpa data.
- Route publik yang boleh diakses saat maintenance harus di luar group `PublicMaintenance`.
- Endpoint mutasi harus memakai method yang tepat dan CSRF (kecuali endpoint publik yang memang JSON + throttle).
- Tambahkan throttle untuk endpoint sensitif (login, form publik, ekspor, impor, unggah).

### 4.3 Response JSON admin

Format umum:

```json
{ "ok": true, "data": {} }
```

atau

```json
{ "ok": false, "message": "Pesan untuk pengguna" }
```

Gunakan status HTTP yang tepat: 200, 201, 403, 404, 422, 429.

### 4.4 Blade / UI

- Bahasa UI: Indonesia.
- Escape output: `{{ }}` atau `smaga_e()` di view publik yang memakai PHP mentah.
- Jangan menambahkan `{!! !!}` untuk konten pengguna kecuali sudah disanitasi.
- Pertahankan palet dan gaya: biru/cyan, glass, rounded, shadow halus.
- Scrollbar tetap tipis dan menyatu.
- Hormati `prefers-reduced-motion`.
- Jangan mengubah layout desktop saat memperbaiki mobile.
- Gunakan `asset()`/`route()` daripada URL hardcoded (kecuali fallback yang sudah ada).
- Untuk gambar, gunakan `PublicImageDerivative::url()` atau helper yang sudah ada agar turunan WebP tetap dipakai.

### 4.5 JavaScript

- Sebagian besar JS ada inline di Blade. Jika menambah, ikuti pola file tersebut.
- Jangan mengimpor file HTML sebagai module.
- Jangan menambah dependency tanpa persetujuan.
- Untuk alat media, jaga fallback (WebGL -> 2D canvas).
- Selalu bebaskan resource (`URL.revokeObjectURL`, `canvas` cleanup) setelah dipakai.

### 4.6 CSS

- Tailwind tersedia, tetapi banyak styling kustom. Ikuti file yang diedit.
- Jangan mengganti seluruh stylesheet global.
- Untuk perubahan mobile, gunakan media query yang tidak memengaruhi desktop.
- Jangan memakai `!important` baru tanpa alasan.

---

## 5. Aturan modifikasi file

### 5.1 File yang aman diubah (dengan test)

- `app/Http/Controllers/*`
- `app/Http/Requests/*`
- `app/Models/*`
- `app/Support/*`, `app/Services/*`, `app/Traits/*`
- `resources/views/**/*.blade.php`
- `routes/web.php`
- `resources/js/*`, `resources/css/*`
- `tests/*`
- dokumentasi `*.md`

### 5.2 File yang harus sangat hati-hati

- `bootstrap/app.php` - middleware global, redirect, trust proxy.
- `config/security.php`, `config/trustedproxy.php`, `config/admin.php`.
- `public/.htaccess`, `public/.user.ini`, `public/index.php`.
- `resources/views/welcome.blade.php` - file besar, banyak logika.
- `resources/views/admin/media-compressor.blade.php` - JS kompleks.
- `app/Support/PublicImageDerivative.php` - pernah menyebabkan 500 produksi.
- `.env.example` - jangan masukkan rahasia.

### 5.3 File yang jangan diubah tanpa izin eksplisit

- `.env` (lokal maupun produksi).
- `storage/**` (data pengguna).
- `public/storage` (symlink).
- `public/.user.ini`.
- `database/database.sqlite` (jika ada).
- `public/build/**` (hasil generate; ubah source lalu build).
- `vendor/**`, `node_modules/**`.

### 5.4 Migration

- Jangan mengedit migration yang sudah dijalankan di produksi.
- Buat migration baru dengan tanggal/nama yang jelas.
- Migration harus idempotent bila menyentuh tabel yang mungkin sudah ada (`Schema::hasTable`, `Schema::hasColumn`).
- Untuk MySQL, hindari `->change()` tanpa DBAL; gunakan `DB::statement` bila perlu.
- Selalu sediakan `down()` yang aman, kecuali penghapusan final yang disengaja.
- Uji di SQLite dan, bila memungkinkan, MySQL.

---

## 6. Database

- Produksi: MySQL/MariaDB.
- Test: SQLite `:memory:`.
- Jangan mengandalkan perilaku collation SQLite untuk produksi.
- Username case-sensitive di MySQL memakai `utf8mb4_bin`.
- Tabel aktif dan dormant dijelaskan di `TECHNICAL_DECISIONS.md` bagian 10.
- Tabel `aspirations` tidak boleh ditambah kolom identitas.
- Tabel `recruitment_applications` tidak menyimpan IP/UA.
- `settings` menyimpan key-value; `website_copy.*` untuk teks publik.
- `roles.password_hash` adalah warisan; login memakai `users.password`.

Perintah aman untuk inspeksi:

```bash
php artisan migrate:status
php artisan db:show
php artisan db:table users
```

Jangan menjalankan `db:wipe`, `migrate:fresh`, atau `migrate:reset` di produksi.

---

## 7. Media: aturan khusus

### 7.1 Unggahan gambar server-side

- Gunakan `PublicImageUpload`.
- Jangan menyimpan file mentah tanpa re-encode.
- Jangan mengizinkan SVG.
- Batas: 2 MB per request gambar, 4096x4096, 16 MP.
- Gunakan disk `public`.
- Hapus file lama saat mengganti gambar (controller sudah melakukannya; pastikan tidak ada orphan).

### 7.2 Turunan gambar

- Gunakan `PublicImageDerivative::url()` untuk gambar publik.
- Jangan menambah pemrosesan gambar berat di request utama tanpa fallback.
- Hormati budget memori; jangan menghapus try/catch yang ada.

### 7.3 Kompresor client-side

- Jangan menambahkan endpoint upload.
- Jangan mengubah berkas asli.
- Hasil harus diunduh sebagai berkas baru.
- Pertahankan suffix `-jernih`.
- Pertahankan label "bukan AI".
- Pertahankan sharpening default 0.
- Pertahankan panduan klip pendek.
- Uji di Chrome/Edge; sebutkan batasan Firefox/Safari bila relevan.

---

## 8. Keamanan

- Gunakan middleware `HasPermission` dan `RequireDeveloper`.
- Jangan menambahkan bypass permission di controller tanpa alasan.
- Validasi semua input; gunakan FormRequest bila kompleks.
- Sanitasi HTML artikel dengan `ArticleHtmlSanitizer`.
- Jangan menonaktifkan CSRF untuk route web.
- Jangan menambahkan `TRUSTED_PROXIES=*`.
- Jangan menaikkan `CSP_ENFORCE` tanpa audit.
- Jangan mencatat password/token/body sensitif di log.
- Jangan menambahkan data pribadi ke aspirasi.
- Rate limit endpoint baru yang bisa disalahgunakan.
- Gunakan `hash_equals` untuk perbandingan rahasia (contoh: `AdminBasicAuth`).
- Jangan menaruh kredensial di kode; gunakan `.env`/config.

Jika menemukan kerentanan, jangan mengeksploitasi data produksi. Dokumentasikan dan usulkan perbaikan.

---

## 9. Testing

### 9.1 Perintah

```bash
php artisan test
php artisan test --filter=SecurityTest
php artisan test --filter=PublicSiteTest
php artisan test --filter=SitemapTest
php artisan test --no-coverage
node --test tests/js/music-player.test.mjs
```

Catatan: `SitemapTest` ditambahkan 6 Desember 2026 (memverifikasi sitemap + perilaku maintenance). Test JS addon memakai Node built-in test runner (Node 24, tanpa dependency npm baru).

### 9.2 Kondisi saat ini

- 149 test, 1739 assertions (diverifikasi 1 Januari 2027, setelah fitur versi berikutnya Music Player; sebelumnya 145 test/1671 assertions per 30 Des 2026). Test JS addon: 15 passed (`tests/js/music-player.test.mjs`).
- Semua lulus (0 gagal). `APP_URL=http://localhost` sudah diset di `phpunit.xml` (memperbaiki 2 kegagalan lama di `SecurityTest`).
- `SitemapTest` mencakup sitemap + perilaku maintenance.
- Jika hasil test aneh setelah mengubah route: jalankan `php artisan route:clear` dulu (cache route stale pernah membuat `LevelAccessTest` gagal).
- Jangan "memperbaiki" test dengan melonggarkan assertion; perbaiki konfigurasi test.

### 9.3 Saat menambah test

- Gunakan Pest.
- Gunakan `RefreshDatabase` bila menyentuh database.
- Gunakan `Storage::fake('public')` untuk upload.
- Jangan bergantung pada data produksi.
- Test harus deterministik dan tidak bergantung pada waktu nyata kecuali memakai `now()` yang bisa dibekukan.
- Tambahkan test untuk bug yang diperbaiki.

---

## 10. Deployment

Ikuti `docs/DEPLOYMENT-AAPANEL.md`.

### 10.1 Paket rilis

Sertakan:

- `app/`
- `bootstrap/app.php`
- `config/`
- `database/migrations/`, `database/seeders/`
- `lang/` (terjemahan pesan validasi Indonesia; wajib, tanpa ini pesan kembali bahasa Inggris)
- `public/` (termasuk `public/build`, favicon, robots, `.htaccess`)
- `resources/`
- `routes/`
- `composer.json`, `composer.lock`
- `package.json`, `package-lock.json` (untuk build di lingkungan build)
- `artisan`

Jangan sertakan:

- `.env`
- `vendor/`
- `node_modules/`
- `storage/`
- `public/storage`
- `public/.user.ini`
- `database/database.sqlite`
- `tests/`
- file backup/rahasia

### 10.2 Langkah produksi

1. Backup database dan `.env`.
2. Ekstrak ZIP menimpa project lama (jangan hapus folder).
3. `composer install --no-dev --optimize-autoloader` bila dependency berubah.
4. `php artisan migrate --force` bila ada migration baru.
5. `php artisan storage:link` bila link belum ada/rusak.
6. `php artisan optimize`.
7. Cek `/up`, login, gambar, sitemap, halaman error.
8. Catat perubahan.

### 10.3 Jangan

- Jangan menimpa `.env`.
- Jangan menghapus `storage/`.
- Jangan mengunggah `vendor/`/`node_modules/`.
- Jangan menjalankan `migrate:fresh`.
- Jangan `chmod -R 777`.
- Jangan mengganti `APP_KEY`.

---

## 11. Aturan UI/UX khusus

1. **Scrollbar minimalis**: tipis, membulat, biru transparan, menyatu dengan latar.
2. **Halaman artikel**: kaya di atas (metadata, gambar, ringkasan, TOC) dan bawah (share, terkait, prev/next).
3. **Mobile Karya**: perubahan hanya di breakpoint mobile; desktop harus identik.
4. **Kartu karya**: fokus X/Y + zoom harus dihormati; jangan memotong wajah.
5. **Aksesibilitas**: pertahankan `aria-label`, `role`, `alt`, focus ring, dan `prefers-reduced-motion`.
6. **Kontras**: jangan mengubah warna teks menjadi terlalu pudar.
7. **Favicon**: harus ada di semua layout, termasuk error/maintenance.
8. **Tema admin**: terang/gelap harus tetap berfungsi.
9. **Sidebar admin**: desktop bisa diciutkan; mobile memakai laci.
10. **Jangan menambah animasi berat** yang mengganggu.

---

## 12. SEO

- Pertahankan title/description/canonical/OG/Twitter.
- Pertahankan meta verifikasi Google.
- Sitemap harus tetap 200 saat maintenance. **Sudah diperbaiki 6 Des 2026**: `/sitemap.xml` berada di luar group `PublicMaintenance`, dijaga `SitemapTest`.
- Sitemap hanya memuat artikel `published` dengan `published_at` null/<= sekarang.
- Jangan menambahkan halaman publik baru tanpa memasukkan ke sitemap.
- Jangan mengubah URL publik tanpa redirect 301.
- Favicon Google butuh waktu; jangan panik jika belum berubah.

---

## 13. Gaya komunikasi dengan user

- Gunakan bahasa Indonesia.
- Ringkas, langsung ke solusi.
- Jika user meminta perbaikan: berikan **potongan kode + lokasi penempatan yang tepat**.
- Jika user meminta deploy: berikan langkah operasional yang aman, bukan teori.
- Bedakan:
  - fakta yang dicek di source,
  - info dari percakapan,
  - asumsi.
- Jika informasi tidak diketahui, katakan tidak diketahui. Jangan mengarang.
- Jika ada risiko produksi, hentikan dan minta konfirmasi.
- Jangan menampilkan kredensial.

---

## 14. Kondisi terbuka saat handover

Lihat `TODO.md` untuk detail. Ringkas:

- Login produksi `arpaa` belum beres.
- Banyak gambar produksi hilang/rusak (30 dari 47 path `images/...` tidak ada di lokal).
- Music Player Beta 2.0 (28 Des 2026, lokal, **belum deploy**): migration `2026_12_28_000001_add_music_permissions` sudah dijalankan di lokal (30 Des 2026) tetapi belum di produksi; folder `data/music` harus writable dan di luar `public/`; lihat `docs/MUSIC_PLAYER_*.md` dan `DEVELOPMENT_LOG.md` bagian 25.
- Music Player versi berikutnya (1 Jan 2027, lokal, belum deploy): tidak ada migration/endpoint/dependency baru; test JS (15)/PHP dan build lulus; QA browser layout/clamp/anime/redesign dashboard mobile + tema gelap sudah dilakukan, tetapi QA browser metadata modal, EQ, waveform dinamis, Media Session, dan emulasi `prefers-reduced-motion` **belum**; lihat `DEVELOPMENT_LOG.md` bagian 38-39 dan `docs/MUSIC_PLAYER_TESTING.md` bagian 4.2.
- Favicon: **sudah beres di source** (semua layout, termasuk error/maintenance); sisa verifikasi file produksi > 0 byte.
- Article Studio fase 1 (16 Des 2026, lokal, **belum deploy**): buat/edit artikel lewat halaman `dashboard/articles/create` dan `dashboard/articles/{article}/edit`, bukan modal. Autosave, working copy artikel terbit, revisi, dan collaborator belum ada — lihat `docs/BETA-2.0-CONTENT-MANAGEMENT-IMPLEMENTATION.md`.
- `public/build` sudah di-rebuild 6 Des 2026; ukuran CSS turun tajam (~62 KB -> ~17 KB) dan **belum diverifikasi visual** di produksi.
- Lorem ipsum sementara di kartu karya.
- Symlink `public/storage` produksi belum diverifikasi; di lokal berupa direktori nyata, bukan symlink.

Jangan menganggap kondisi produksi sama dengan lokal.

---

## 15. Checklist 10 menit pertama

1. `Get-ChildItem` di root; pastikan struktur sesuai.
2. Baca `PROJECT_CONTEXT.md` bagian 5 (larangan).
3. Baca `TODO.md` bagian 2 (P0).
4. Cek `git status` dan `git diff --stat` untuk mengetahui perubahan lokal yang belum di-commit; jangan menimpa perubahan itu tanpa membaca.
5. Cek `php -v`, `php artisan about`.
6. Jalankan `php artisan route:clear`, lalu `php artisan test --filter=PublicSiteTest` untuk memastikan environment dasar.
7. Sebelum mengedit view publik, buka halaman terkait di browser dan catat baseline desktop/mobile.
8. Sebelum mengedit database, backup.
9. Setelah mengedit, perbarui dokumentasi.

---

## 16. Perintah cepat

```bash
# Info aplikasi
php artisan about
php artisan route:list
php artisan schedule:list
php artisan migrate:status

# Test
php artisan test
php artisan test --filter=PublicSiteTest
node --test tests/js/music-player.test.mjs

# Cache (hati-hati: CACHE_STORE=database)
php artisan optimize
php artisan optimize:clear

# Build asset
npm run build

# Cek sintaks
php -l path/to/file.php
```

Catatan: `php artisan cache:clear` dan `optimize:clear` membutuhkan koneksi database yang benar karena cache memakai database.

---

## 17. Memperbarui dokumentasi

Setiap perubahan penting harus memperbarui:

- `DEVELOPMENT_LOG.md` - apa yang berubah, bug, penyelesaian.
- `TODO.md` - tandai selesai, tambah item baru.
- `TECHNICAL_DECISIONS.md` - jika ada keputusan arsitektur/database baru.
- `PROJECT_CONTEXT.md` - jika ada preferensi/permintaan user baru.
- `PROJECT_OVERVIEW.md` - jika ada fitur/teknologi baru.

Dokumentasi ini adalah pengganti riwayat Git. Jaga tetap akurat.
