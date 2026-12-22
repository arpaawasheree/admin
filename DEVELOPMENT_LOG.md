# DEVELOPMENT LOG - Administrator Smaga

Dokumen ini mencatat riwayat perkembangan project, fitur yang sudah selesai, perubahan penting, serta bug yang pernah ditemukan dan cara penyelesaiannya.

Catatan tentang akurasi:

- Tanggal fase diambil dari **tanggal migration** dan bukan selalu tanggal commit (project bukan repo Git).
- Kejadian produksi diambil dari riwayat percakapan dan ditandai `(percakapan)`.
- Kondisi yang belum dicek ulang ditandai `[BELUM VERIFIKASI]`.
- Log ini disusun ulang dari source code dan riwayat percakapan pada 5 Desember 2026.

---

## 1. Garis waktu perkembangan

| Tanggal migration | Fase | Perubahan utama | Status |
|---|---|---|---|
| 2026-09-29 | Fondasi | Tabel users, cache, jobs, aspirations, roles, permissions, articles, albums, media, events, page sections, navigations, divisions, settings, activity logs, members, works, gallery, FAQ, socials, testimonials, hero photos. | `[SELESAI]` |
| 2026-10-03 | Fase 1: level auth | Password per level (`roles.password_hash`), username unik, division, `is_active`, `articles.user_id`; tabel game/rom dihapus. Login kemudian diubah menjadi password per akun. | `[SELESAI]` |
| 2026-10-04 | Pengumuman | Tabel `announcements` (banner publik dengan jadwal). | `[SELESAI]` |
| 2026-10-05 | Presensi | Tabel `attendance_sessions` dan `attendance_records`. Tidak ada route/controller/model aktif; menjadi skema dormant. | `[SEBAGIAN]` |
| 2026-10-06 | Pembersihan | Tabel `service_requests` dihapus (fitur layanan dibatalkan). | `[SELESAI]` |
| 2026-10-07 | Eksperimen | Kolom `must_change_password` ditambahkan. | `[SELESAI]` |
| 2026-10-08 | RBAC | Slug role, matriks izin baru, izin usang dihapus. | `[SELESAI]` |
| 2026-10-09 | Visi, media situs, rekrutmen | Tabel `vision_items`, `chair_messages`, `site_media`, `recruitment_questions`, `recruitment_applications`; kolom `must_change_password` dihapus. | `[SELESAI]` |
| 2026-10-12 | Collation | Username MySQL memakai `utf8mb4_bin` agar case-sensitive. | `[SELESAI]` |
| 2026-10-25 | Metadata editor | `image_alt`, `focal_x`, `focal_y` untuk `site_media`, `works`, `members`, `articles`; izin editor konten. | `[SELESAI]` |
| 2026-11-03 | Fokus karya | Kolom `focal_zoom` pada `works`. | `[SELESAI]` |

Setelah migration terakhir, pekerjaan berlanjut tanpa tanggal migration baru: penyempurnaan UI publik, media compressor, "Jernih" gambar/video, sitemap, perbaikan produksi, dan dokumentasi handover. `(percakapan + source)`

---

## 2. Fitur yang sudah selesai

### 2.1 Website publik

- Beranda dengan hero, statistik, tiga divisi, galeri, sorotan karya, testimoni, artikel, FAQ, form aspirasi, dan footer.
- Halaman Visi & Misi dengan visi, misi, dan pesan Ketua Umum dari database.
- Halaman Anggota dengan filter divisi, kartu anggota, dan bagan pengurus.
- Halaman FAQ dengan accordion dan form aspirasi anonim.
- Halaman Karya:
  - kartu unggulan (`featured`),
  - filter divisi (Jurnalistik, Desain Grafis, Programming, Artikel),
  - pencarian/filter langsung di client,
  - lightbox detail karya,
  - dukungan fokus gambar X/Y + zoom,
  - tombol "Segera hadir" bila tautan belum ada.
- Halaman Pendaftaran:
  - status buka/tutup dan jadwal dari `settings`,
  - pertanyaan dinamis dari `recruitment_questions`,
  - validasi jawaban wajib/panjang maksimal,
  - halaman sukses setelah submit.
- Halaman Artikel:
  - `/artikel` redirect ke `/karya?filter=artikel`,
  - detail artikel dengan gambar unggulan, kategori, penulis, tanggal, daftar isi otomatis dari heading `h2/h3`,
  - tombol share,
  - artikel terkait (prioritas kategori sama),
  - navigasi artikel lebih baru/lebih lama.
- SEO:
  - title dan description per halaman,
  - canonical,
  - Open Graph dan Twitter Card,
  - meta verifikasi Google,
  - sitemap XML dinamis,
  - `robots.txt`.
- Halaman error kustom 403/404/503 dan halaman maintenance.
- Form aspirasi anonim dengan honeypot dan throttle.

### 2.2 Panel admin

- Login username + password per akun, rate limit per username dan per IP, dummy hash untuk menyamakan waktu respons, activity log login sukses/gagal.
- Dashboard statistik + grafik aktivitas 30 hari + pencarian global.
- CRUD anggota, karya, artikel, media, gambar situs, visi/misi, FAQ, pengumuman.
- Artikel:
  - editor HTML,
  - unggah gambar di dalam artikel,
  - impor `.docx` (ZipArchive),
  - sanitasi HTML dengan allowlist,
  - slug unik,
  - soft delete.
- Media:
  - unggah banyak gambar,
  - re-encode dan validasi,
  - hapus media,
  - filter album/kategori,
  - info penggunaan storage.
- Gambar situs:
  - jenis `hero`, `gallery`, `spotlight`,
  - alt text, fokus X/Y, urutan, visibilitas.
- Rekrutmen:
  - status dan jadwal,
  - CRUD pertanyaan + urutan,
  - daftar pendaftar,
  - tandai dibaca/hapus,
  - badge jumlah belum dibaca.
- Aspirasi:
  - inbox,
  - tandai dibaca,
  - hapus,
  - ekspor.
- Pengaturan:
  - pengaturan umum,
  - maintenance publik,
  - status rekrutmen.
- Isi Teks Website:
  - override teks publik dengan key `website_copy.<page>.<section>.<field>`.
- Akun & Level (Developer):
  - CRUD user,
  - impor/ekspor CSV,
  - reset password,
  - pilihan divisi.
- Hak Akses (Developer):
  - CRUD role,
  - sinkronisasi permission.
- Backup (Developer):
  - ekspor semua tabel sebagai ZIP,
  - ekspor per tabel CSV/JSON.
- Log aktivitas + ekspor.
- Sesi login (Developer): daftar dan revoke.
- Sidebar responsif: bisa diciutkan di desktop, laci geser di mobile.
- Tema terang/gelap di panel admin.

### 2.3 Kompres Media

#### Kompres gambar

- Drag & drop / pilih berkas.
- Beberapa gambar sekaligus.
- Pengaturan kualitas/format/ukuran.
- Preview hasil dan unduh sebagai berkas baru.
- Tidak ada upload ke server.

#### Kompres video

- Drag & drop / pilih video.
- Preview sebelum/sesudah.
- Pengaturan format, resolusi, FPS, bitrate, trim, audio.
- Progress dan tombol stop.
- Hasil diunduh sebagai berkas baru.
- Perbaikan yang sudah dilakukan:
  - durasi `Infinity` pada WebM,
  - draw loop setelah `play()`,
  - progress berbasis `setTimeout` diganti pendekatan yang lebih andal,
  - guard untuk rekaman kosong.

#### Jernih gambar

- Preset + slider:
  - exposure,
  - contrast,
  - saturation,
  - temperature,
  - sharpness.
- Preview sebelum/sesudah.
- Download hasil.
- Label jelas: ini bukan AI.

#### Jernih video

- Tab keempat "Jernih video"; judul section tetap "Penjernih video".
- File picker + drag & drop.
- Preview sebelum/sesudah di canvas.
- Preset dan slider:
  - exposure,
  - contrast,
  - saturation,
  - temperature,
  - sharpness.
- Pengaturan format, resolusi, FPS, bitrate, trim, audio.
- Suffix `-jernih`.
- Progress, stop, reset.
- Kartu hasil + unduh.
- Renderer:
  - WebGL shader untuk warna dan ketajaman,
  - fallback 2D canvas + SVG filter.
- Ketajaman default 0.
- Peringatan bahwa proses real-time dan klip panjang terasa lama.
- Peringatan bahwa hasil bisa lebih besar dari aslinya.

### 2.4 Keamanan dan operasional

- Middleware `SecurityHeaders` di semua respons web.
- CSP Report-Only default; bisa ditegakkan lewat `CSP_ENFORCE`.
- HSTS hanya dikirim untuk HTTPS dan `APP_ENV=production` (default).
- `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`.
- `X-Powered-By` dihapus.
- Trusted proxy headers dikonfigurasi di `bootstrap/app.php` (X-Forwarded-For + Proto).
- Rate limiter `dashboard` (120/menit default).
- Middleware permission `HasPermission` dan `RequireDeveloper`.
- Validasi upload gambar dan re-encode.
- Sanitasi HTML artikel.
- Maintenance publik 503.
- Sitemap tetap terbuka saat maintenance.
- Perintah `sessions:prune-anonymous` dijadwalkan tiap 15 menit.

---

## 3. Bug yang pernah ditemukan dan penyelesaiannya

| # | Gejala | Penyebab | Penyelesaian | Status |
|---|---|---|---|---|
| 1 | Migrasi MySQL gagal pada `->change()` | `doctrine/dbal` tidak terpasang | Migration Fase 1 memakai `ALTER TABLE ... MODIFY` langsung untuk MySQL; jalur SQLite tetap | `[SELESAI]` |
| 2 | Login level lama tidak sesuai | Login masih memakai password level | Login diubah memakai `users.password` per akun; hash level dipertahankan hanya untuk kompatibilitas | `[SELESAI]` |
| 3 | Username beda huruf besar/kecil dianggap sama di MySQL | Collation default case-insensitive | Kolom username memakai `utf8mb4_bin` | `[SELESAI]` |
| 4 | Video WebM memiliki durasi `Infinity` | Metadata WebM belum siap saat dibaca | Penanganan durasi yang aman + tunggu metadata | `[SELESAI]` |
| 5 | Preview video tidak menggambar setelah `play()` | Draw loop berhenti/terlalu awal | Draw loop dijalankan ulang setelah `play()` | `[SELESAI]` |
| 6 | Progress kompres video tidak akurat | Memakai `setTimeout` | Diganti pendekatan berbasis waktu rekaman | `[SELESAI]` |
| 7 | Rekaman kosong tetap diunduh | Tidak ada guard | Guard untuk hasil rekaman kosong | `[SELESAI]` |
| 8 | Produksi 500 saat memproses gambar | `memory_limit` 128M tidak cukup | Naikkan ke 512M + patch `PublicImageDerivative` (try/catch, free awal, decoder langsung, budget piksel dinamis) | `[SELESAI]` (produksi) |
| 9 | Sitemap 503 | Maintenance mode | Route `/sitemap.xml` dipindah ke luar middleware `PublicMaintenance` | `[SELESAI]` |
| 10 | Database produksi access denied | `.env` tidak cocok dengan kredensial nyata | Rekonsiliasi `.env` dengan kredensial DB; nama DB final belum terkonfirmasi | `[SEBAGIAN]` |
| 11 | Login `arpaa` gagal | Belum dipastikan | Belum ada perbaikan | **Terbuka** |
| 12 | Favicon tidak muncul di Google | Google cache + favicon produksi 0 byte/tidak ada | Dibuat favicon valid; disarankan Option B `images/logo-administrator.png`; user menolak upload ZIP | `[SEBAGIAN]` |
| 13 | Banyak gambar rusak | 30 dari 47 path `images/...` tidak ada di lokal; kemungkinan sama di produksi | Belum diperbaiki | **Terbuka** |
| 14 | Teks ` ;..` muncul di halaman 404 | Sisa karakter setelah `</section>` di `errors/404.blade.php` | Belum diperbaiki | **Terbuka** |
| 15 | Build Vite berpotensi gagal | `resources/js/app.js` mengimpor `./plugins/flappyBird` yang tidak ada; file yang ada adalah `./plugin/burung.js` | Belum diperbaiki | **Terbuka** |
| 16 | 2 test keamanan gagal | `.env` lokal `APP_URL` HTTPS membuat `url()` test menghasilkan URL HTTPS | Disarankan set `APP_URL=http://localhost` untuk test; belum diterapkan | **Terbuka (lingkungan)** |
| 17 | `public/build` tidak sinkron dengan `app.js` | Build terakhir tidak memuat Flappy Bird | Perlu build ulang setelah impor diperbaiki | **Terbuka** |
| 18 | Sesi anonim menumpuk | Tidak ada pembersihan | Command `sessions:prune-anonymous` + scheduler 15 menit | `[SELESAI]` |

---

## 4. Kronologi insiden produksi (dari percakapan)

Urutan berikut adalah rekonstruksi dari riwayat; tanggal pasti tidak selalu tercatat.

1. **Deploy paket besar**
   - Dibuat ZIP `administrator-smaga-update.zip` (sekitar 2,95 MB, 201 entri).
   - User mengekstrak ke produksi.
   - `php artisan optimize` berhasil.
   - `php artisan storage:link` melaporkan link sudah ada. `[BELUM VERIFIKASI]` apakah symlink valid.

2. **Database access denied**
   - Produksi gagal terhubung ke database.
   - Setelah `.env` disesuaikan dengan kredensial nyata, akses pulih.
   - Nama database final tidak terkonfirmasi; ada dua kandidat nama.

3. **Login `arpaa` gagal**
   - Pesan: `Username atau password salah`.
   - Belum diselesaikan.

4. **Error 500 saat memproses gambar**
   - Penyebab: memory limit.
   - Perbaikan: `memory_limit=512M` + patch `PublicImageDerivative`.
   - Dibuat `public-image-derivative-fix.zip`; dideploy; `PublicSiteTest` lulus.

5. **Google Search Console**
   - Verifikasi meta tag berhasil.
   - Sitemap disubmit, status **Sukses**, 7 halaman ditemukan.
   - Favicon di hasil pencarian masih globe (normal, butuh waktu).

6. **Sitemap 503**
   - Disebabkan maintenance mode.
   - Route sitemap dipindah keluar middleware maintenance.
   - Dibuat `sitemap-fix.zip`.

7. **Favicon**
   - Ditemukan `favicon.ico` produksi 0 byte dan `favicon.png` tidak ada.
   - Dibuat `favicon-fix.zip` (ICO 32/64 + PNG 64).
   - User menolak upload dan meminta kode saja.
   - Disarankan memakai `images/logo-administrator.png` sebagai fallback.

---

## 5. Status pengujian

### Hasil terakhir (5 Desember 2026)

```text
Tests:    2 failed, 115 passed (1178 assertions)
Duration: 76.41s
```

Yang gagal:

1. `Tests\Feature\SecurityTest > HSTS hanya dikirim pada permintaan HTTPS` di baris 43.
2. `Tests\Feature\SecurityTest > forwarded IP dan skema hanya dipercaya dari proxy yang terdaftar` di baris 71.

Analisis:

- `tests/Feature/SecurityTest.php` memakai `$this->get('/')`.
- Laravel membentuk URL absolut lewat `url()`, yang memakai `APP_URL`.
- `.env` lokal berisi `APP_URL=https://administrator.sman3-slo.sch.id`.
- Akibatnya request test dianggap HTTPS, sehingga HSTS dikirim dan `isSecure()` bernilai `true`, bertentangan dengan ekspektasi test.
- Ini masalah konfigurasi lingkungan test, bukan bukti bahwa header keamanan produksi salah.
- Perbaikan yang disarankan: set `APP_URL=http://localhost` di `phpunit.xml` atau file `.env.testing`; belum diterapkan karena tugas dokumentasi tidak mengubah source.

### Test yang relevan dan pernah lulus

- `PublicSiteTest` - lulus setelah patch `PublicImageDerivative`.
- `SitemapTest` - lulus; memverifikasi halaman publik dan artikel terbit muncul, draft tidak muncul.

### Cakupan test

- 17 file test feature, 1 file unit.
- Total 117 test.
- Menggunakan SQLite `:memory:`, cache array, queue sync, session array.
- Beberapa test memakai `RefreshDatabase`.

---

## 6. Perubahan yang belum tercatat di migration

Perubahan berikut ada di source tetapi tidak punya migration baru:

- Perbaikan `PublicImageDerivative`.
- Perbaikan `PublicImageUpload`.
- Sitemap controller + view + route.
- Favicon lokal (ICO/PNG).
- UI "Jernih gambar" dan "Jernih video".
- Perbaikan bug kompres video.
- Penyesuaian SEO/meta.
- Penyesuaian error page dan maintenance.
- Penyesuaian scrollbar.
- Penyesuaian layout mobile Karya.

Karena project bukan repo Git, tidak ada diff resmi. Dokumentasi ini adalah catatan terbaik yang tersedia.

---

## 7. Ringkasan status akhir

| Area | Status |
|---|---|
| Website publik | `[SELESAI]`, dengan masalah gambar yang belum beres |
| Panel admin | `[SELESAI]` |
| RBAC | `[SELESAI]` |
| Media compressor | `[SELESAI]`, perlu uji manual di perangkat nyata |
| SEO/sitemap | `[SELESAI]`, status GSC terakhir sukses |
| Maintenance/error | `[SEBAGIAN]`, favicon belum di halaman error |
| Produksi | `[SEBAGIAN]`, login `arpaa` dan gambar masih bermasalah |
| Test suite | `[SEBAGIAN]`, 2 gagal karena konfigurasi test |
| Dokumentasi handover | `[SELESAI]` (file ini dan lima file lainnya) |

---

## 8. Pembaruan 16 Desember 2026 (pasca-handover)

Catatan: bagian 1–7 di atas adalah snapshot 5 Desember 2026. Bagian ini mencatat kondisi terbaru setelah project dipulihkan di lokal dan dibandingkan dengan backup ZIP 7 Desember 2026. Detail lengkap + rekomendasi redesign ada di `docs/ANALISIS-PASCA-HANDOVER-2026-12-16.md`.

### 8.1 Setup lokal

- `.env` lokal aktif: `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://127.0.0.1:8000`, `LOG_LEVEL=debug`, `DB_DATABASE=administrator_smaga_local`, `DB_USERNAME=root`, `DB_PASSWORD` kosong, `SESSION_SECURE_COOKIE=false`; `APP_KEY` terverifikasi tidak berubah dari backup. Backup `.env` asli ada di `storage\app\local-backups\`.
- Database `administrator_smaga_local` dibuat dari dump user `administrator_sman3_slo_sch_id_2026-12-16_13-37-16_mysql_data_XUork.sql`: 37 tabel, 44 migrasi `Ran`. Isi awal: `users=34`, `articles=4`, `works=24`, `members=25`, `site_media=16`, `settings=10`, `activity_logs=372`, `permissions=25`, `roles=7`, `permission_role=94`. Database lama `smaga_admin` dibackup dan tidak dipakai `.env`.
- `public\storage` diganti junction resmi ke `storage\app\public` setelah salinan lama dipastikan identik; `php artisan about` menunjukkan `LINKED`.
- Enam dokumen handover dipulihkan dari `administrator-smaga-handover-docs.zip`.
- Dependency dev dipasang (`composer install`), `php artisan optimize:clear` dijalankan, server lokal berjalan di `http://127.0.0.1:8000`.
- Akun Developer lokal terpisah `devlocal` (id 35, role Developer) dibuat untuk pengujian. Akun `arpaa` dari dump tidak diubah. Password lokal tidak ditulis di dokumentasi.

### 8.2 Perubahan sejak backup 7 Desember 2026

Dibanding `administrator.sman3-slo.sch.id_20261207_223447.zip` (tanpa vendor/node_modules/storage/.env/bootstrap cache): **9 file aplikasi berubah, 4 file aplikasi baru, 0 file hilang**.

- Berubah: `routes/web.php`, `app/Http/Controllers/ArticleController.php`, `app/Support/PublicImageDerivative.php`, `resources/views/admin/articles.blade.php`, `resources/views/layouts/public-articles.blade.php`, `resources/views/articles/show.blade.php`, `resources/views/errors/smaga-layout.blade.php`, `resources/views/welcome.blade.php`, `public/build/manifest.json`.
- Baru: `resources/views/admin/article-studio.blade.php`, `resources/views/partials/public-nav.blade.php`, `resources/views/partials/public-nav-style.blade.php`, `resources/views/partials/public-nav-script.blade.php`.
- Ringkas: Article Studio menjadi editor artikel penuh (HugeRTE, statistik, impor DOCX/paste, panel publikasi, unggah gambar + fokus, pratinjau, mode fokus, shortcut, konfirmasi status, redirect ke edit). Daftar artikel menjadi halaman list saja dengan kolom Author + pencarian judul/slug. Halaman artikel didesain ulang (navbar kaca bersama, meta bar, TOC, anchor heading, tombol salin, lightbox, animasi reveal). Beranda memakai partial navbar bersama, `portfolio-hero` baru, dan kartu artikel dengan chip tanggal. URL turunan gambar memakai `?v=<hash>`. `/artikel` → `/karya?filter=artikel` sudah perilaku lama.

### 8.3 Hasil verifikasi

- HTTP: `/` 200 (~0.5–1.2 dtk), `/karya`, `/karya?filter=artikel`, `/login`, `/sitemap.xml`, `/visi-misi`, `/anggota`, `/faq`, `/pendaftaran` semua 200; `/artikel` 302 → `/karya?filter=artikel`; `/artikel/fractal` dan `/artikel/look-at-this-boy` 200; draf `/artikel/stuff-look-at-this-boy` 404.
- Login `devlocal` via HTTP dan browser berhasil; `/dashboard`, daftar artikel, create/edit Article Studio, media compressor, users, roles, backup, settings semua 200; tidak ada error console browser di halaman yang diuji.
- JSON artikel: list dengan search `q` + filter `status` + relasi `user` bekerja; show/update memuat `user`; create 201, update 200, delete `{ok:true}` (soft delete + hapus gambar unggulan). Uji CRUD memakai artikel sementara yang sudah dibersihkan.
- Sanitasi HTML menghapus `<script>`/`onclick`; gambar body dengan path relatif `/storage/...` dipertahankan; lightbox terverifikasi buka/tutup dengan gambar relatif.
- Upload gambar endpoint berhasil; import-docx tidak valid mengembalikan 422.
- Turunan gambar `.webp?v=<hash>` 200 `image/webp`.
- Masih ada 404 gambar statis di beranda/karya: `images/activity/documentation.jpg`, `images/activity/coding-night.jpg`, `images/karya/karya-jn.jpg` (bagian dari 30 gambar hilang yang sudah tercatat).
- Favicon sudah ada di `errors/smaga-layout.blade.php`; teks artefak `;..` tidak muncul di halaman 404.

### 8.4 Test suite & build

- `php artisan test`: **114 passed, 2 failed (1183 assertions, 150.26s)**.
  - `tests/Feature/ArticleTest.php:177`: masih mengharapkan HugeRTE/impor Google Docs/upload handler di `/dashboard/articles`; sekarang ada di Article Studio.
  - `tests/Feature/PublicSiteTest.php:235`: `toEndWith('.webp')` gagal karena URL turunan berakhiran `?v=<hash>`.
  - Keduanya ekspektasi test lama; belum diubah.
- Build percobaan ke folder sementara (sudah dihapus) sukses: JS `app-DMsN-rLE.js` sama dengan manifest; CSS build baru `app-AsxB7lmd.css` berbeda dari manifest `app-DffL178V.css` (62.7 kB vs 48.23 kB). Tidak ditemukan referensi `@vite`/`build/assets` di view; `public/build` saat ini tidak dipakai tampilan dan masih menyimpan file CSS lama.
- `resources/js/app.js` saat ini sudah tidak mengimpor modul Flappy Bird yang hilang.

### 8.5 Temuan baru (belum diperbaiki)

1. **P1 — Gambar body hasil upload HugeRTE kehilangan `src` saat disimpan.** `uploadImage()` mengembalikan URL absolut (`Storage::disk('public')->url()`), sedangkan `ArticleHtmlSanitizer::isSafeImage()` hanya menerima path relatif (`storage/...`, `/storage/...`, `images/...`, `/images/...`). Terverifikasi lewat uji sanitizer langsung: URL absolut → `src` dihapus; relatif → dipertahankan.
2. **P1 — `Ctrl+S` selalu memanggil `save('draft')`.** Pada artikel terbit, shortcut memicu konfirmasi “Turunkan artikel ke draf?”. Terverifikasi dari source; tidak diuji klik nyata agar data tidak berubah.
3. **P2 — Panel penulis artikel baru menampilkan “Penulis artikel”** (inisial P) sampai halaman edit dimuat ulang setelah redirect. Terverifikasi di browser.
4. **P2 — Belum ada autosave/working copy/revisi**; hanya ada peringatan `beforeunload`.
5. **P2 — Ketergantungan CDN eksternal**: HugeRTE + anime.js via jsDelivr (plus Google Fonts). Bila CDN gagal, editor tidak termuat.
6. **P2 — Pratinjau artikel memakai HTML editor tanpa sanitasi** di Blob tab baru; server baru menyaring saat disimpan. Perlu sanitasi/sandbox.
7. **P2 — `public/build` tidak sinkron dan tidak direferensikan view**; file CSS lama tertinggal.

### 8.6 Status akhir 16 Desember 2026

| Area | Status |
|---|---|
| Setup lokal + database | `[SELESAI]` — berjalan di `http://127.0.0.1:8000` |
| Login & dashboard lokal | `[SELESAI]` — diuji via akun Developer lokal |
| Article Studio (fitur utama) | `[SEBAGIAN]` — berfungsi, ada bug P1 gambar body + shortcut Ctrl+S |
| Halaman artikel publik | `[SELESAI]` untuk verifikasi fungsional; perlu uji visual menyeluruh |
| Test suite lokal | `[SEBAGIAN]` — 114 lulus, 2 gagal karena ekspektasi lama |
| Build `public/build` | `[SEBAGIAN]` — JS cocok, CSS tidak sinkron, tidak direferensikan view |
| Redesign UI | `[USULAN]` — rekomendasi tersusun, **belum dieksekusi** |

### 8.7 Verifikasi halaman 404 & maintenance (16 Des 2026)

- **Halaman 404 `[SELESAI]` (lokal):** `GET /halaman-tidak-ada`, `/artikel/tidak-ada`, dan draf `/artikel/stuff-look-at-this-boy` mengembalikan HTTP 404 dengan view `errors.404` + layout `errors.smaga-layout`: title “Halaman tidak ditemukan”, navbar bersama, CSS layout, favicon, `noindex, nofollow`, tombol Beranda/Karya, chip Visi & Misi/Anggota/FAQ, tanpa teks artefak `;..`, tanpa gambar rusak. Browser: tidak ada error JS (console hanya mencatat status dokumen 404); lebar dokumen = viewport (tidak overflow horizontal di 624px).
- **Halaman maintenance `[SELESAI]` (lokal):** diuji dengan set `settings.public_maintenance_enabled = 1` di database lokal lalu dikembalikan ke `0`.
  - Semua route publik dalam middleware `PublicMaintenance` (`/`, `/karya`, `/karya?filter=artikel`, `/visi-misi`, `/anggota`, `/faq`, `/pendaftaran`, `/artikel`, `/artikel/fractal`) → **HTTP 503**, header `Retry-After: 60`, view `errors.503` (“Maintenance Website”, gear animasi, tombol Muat ulang, kontak Instagram & WhatsApp).
  - Tetap terbuka: `/sitemap.xml` 200, `/login` 200, `/up` 200, dan dashboard (`/dashboard`) 200 dalam sesi login browser saat maintenance aktif.
  - Browser: halaman maintenance tampil dengan navbar + CSS + favicon, tanpa gambar rusak/tidak ada error JS (console hanya mencatat status 503 dokumen).
  - Setelah revert ke `0`: seluruh halaman publik kembali 200.
  - Catatan kecil: URL yang tidak terdaftar (mis. `/tidak-ada`) tetap menghasilkan 404 biasa saat maintenance aktif; navbar pada halaman 503 masih menampilkan tautan publik yang juga mengembalikan 503; `/health` bukan route lokal (yang tersedia `/up`). Verifikasi di belakang Apache/produksi tetap `[BELUM VERIFIKASI]`.

### 8.8 Menu Miscellaneous (22 Desember 2026)

- Menu dashboard **Miscellaneous** menyediakan katalog mini-app privat, unggahan HTML/PHP/ZIP, pendaftaran deployment HTTPS, dan approval Developer. Aplikasi aktif dapat dibuka pengguna dashboard dalam workspace bergaya Windows 95/98 dengan taskbar.
- Konten statis hanya dilayani melalui viewer dengan allowlist file, pemeriksaan path, CSP terarah, serta iframe sandbox. PHP disimpan privat tetapi tidak dieksekusi atau dapat diaktifkan sebelum runtime terisolasi tersedia.
- Dibuat tabel `miscellaneous_apps` dan migrasi `2026_12_22_000001_create_miscellaneous_apps_table`. Manajemen aplikasi hanya Developer; akses aplikasi aktif mengikuti permission dashboard.
- Build `npm run build` berhasil. Feature suite Miscellaneous: 6 test, 57 assertions, tanpa kegagalan; Pest menampilkan warning di lingkungan tanpa `.env`. PHP syntax check lulus.
- Uji browser pada 390px: tidak ada horizontal overflow, jendela tidak menutupi taskbar, kontrol jendela dan taskbar memenuhi target sentuh 44px. Click-through: daftar URL, approval, buka, minimize, pulihkan dari taskbar, maximize, restore, close, dan toggle tema terang/gelap; palet workspace Windows 95 tetap konsisten.
- Batas verifikasi: ekstensi PHP `ZipArchive` tidak tersedia, sehingga ekstraksi ZIP valid dan penolakan traversal/symlink belum dijalankan di lingkungan ini. Pada browser, akses DNS ke Google Fonts dan situs contoh eksternal tidak tersedia; tidak ditemukan error JavaScript khusus Miscellaneous.
