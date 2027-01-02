# DEVELOPMENT LOG - Administrator Smaga

Dokumen ini mencatat riwayat perkembangan project, fitur yang sudah selesai, perubahan penting, serta bug yang pernah ditemukan dan cara penyelesaiannya.

Catatan tentang akurasi:

- Tanggal fase diambil dari **tanggal migration** dan bukan selalu tanggal commit (project bukan repo Git).
- Kejadian produksi diambil dari riwayat percakapan dan ditandai `(percakapan)`.
- Kondisi yang belum dicek ulang ditandai `[BELUM VERIFIKASI]`.
- Log ini disusun ulang dari source code dan riwayat percakapan pada 5 Desember 2026.
- **Sinkronisasi ulang 6 Desember 2026:** status favicon (source sudah beres) dan sitemap (saat itu masih bug) dikoreksi setelah verifikasi langsung ke source; baseline test saat itu 2 failed, 114 passed (1172 assertions). Setelah perbaikan di bagian 8, hasilnya 118 passed (1191 assertions).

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
| 9 | Sitemap 503 saat maintenance | Maintenance mode | **Diperbaiki 6 Des 2026:** `/sitemap.xml` dipindah ke luar group `PublicMaintenance`; ditambah `SitemapTest`. Catatan: `sitemap-fix.zip` lama ternyata identik dengan source dan tidak memperbaiki apa pun. | `[SELESAI]` |
| 10 | Database produksi access denied | `.env` tidak cocok dengan kredensial nyata | Rekonsiliasi `.env` dengan kredensial DB; nama DB final belum terkonfirmasi | `[SEBAGIAN]` |
| 11 | Login `arpaa` gagal | Belum dipastikan | Belum ada perbaikan | **Terbuka** |
| 12 | Favicon tidak muncul di Google | Google cache + favicon produksi 0 byte/tidak ada | Source 6 Des 2026: keempat layout sudah konsisten memakai `images/logo-administrator.png` (termasuk 404/503 via error layout). Sisa: verifikasi file produksi > 0 byte; Google butuh waktu. | `[SELESAI - source]` |
| 13 | Banyak gambar rusak | 30 dari 47 path `images/...` tidak ada di lokal; kemungkinan sama di produksi | Belum diperbaiki | **Terbuka** |
| 14 | Teks ` ;..` muncul di halaman 404 | Sisa karakter setelah `</section>` di `errors/404.blade.php` | Dihapus 6 Des 2026. | `[SELESAI]` |
| 15 | Build Vite berpotensi gagal | `resources/js/app.js` mengimpor `./plugins/flappyBird` yang tidak ada; file yang ada adalah `./plugin/burung.js` | Import Flappy dihapus 6 Des 2026; `npm run build` sukses. Flappy tetap dimuat via `flappybird.blade.php`. | `[SELESAI]` |
| 16 | 2 test keamanan gagal | `.env` lokal `APP_URL` HTTPS membuat `url()` test menghasilkan URL HTTPS | `APP_URL=http://localhost` ditambahkan ke `phpunit.xml`; `SecurityTest` lulus. | `[SELESAI]` |
| 17 | `public/build` tidak sinkron dengan `app.js` | Build terakhir tidak memuat Flappy Bird | `npm run build` dijalankan 6 Des 2026; manifest + asset baru tersedia. | `[SELESAI]` |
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

### Hasil terakhir (6 Desember 2026, setelah perbaikan)

```text
Tests:    118 passed (1191 assertions)
Duration: 90.32s
```

Tidak ada kegagalan. Sebelum perbaikan, baseline-nya `2 failed, 114 passed (1172 assertions)` dengan 2 kegagalan di `SecurityTest` (HSTS baris 43 dan forwarded proxy baris 71). Setelah `APP_URL=http://localhost` ditambahkan ke `phpunit.xml`, keduanya lulus. Dua test sitemap baru menambah total menjadi 118.

Analisis kegagalan lama:

- `tests/Feature/SecurityTest.php` memakai `$this->get('/')`.
- Laravel membentuk URL absolut lewat `url()`, yang memakai `APP_URL`.
- Saat baseline, `.env` lokal berisi `APP_URL=https://administrator.sman3-slo.sch.id` (sejak 6 Des 2026 diubah ke lokal; lihat bagian 9).
- Akibatnya request test dianggap HTTPS, sehingga HSTS dikirim dan `isSecure()` bernilai `true`, bertentangan dengan ekspektasi test.
- Ini masalah konfigurasi lingkungan test, bukan bukti bahwa header keamanan produksi salah.
- Perbaikan yang diterapkan 6 Des 2026: `APP_URL=http://localhost` di `phpunit.xml`.

Catatan tambahan (6 Desember 2026):

- Environment awal hanya berisi `vendor/` produksi (tanpa Pest/Pint/Collision), sehingga `php artisan test` tidak tersedia. Setelah `composer install` (mode dev), test bisa dijalankan.
- Sempat muncul kegagalan ketiga di `LevelAccessTest` ("The files field is required") karena cache route `bootstrap/cache/routes-v7.php` stale. Setelah `php artisan route:clear`, kegagalan itu hilang. Karena itu, bersihkan cache route sebelum test bila route baru diubah, dan jalankan `php artisan optimize` ulang di produksi setiap deploy yang mengubah route.

### Test yang relevan dan pernah lulus

- `PublicSiteTest` - lulus setelah patch `PublicImageDerivative`; mencakup perilaku maintenance.
- `SitemapTest` - **ditambahkan 6 Desember 2026**; memverifikasi halaman publik + artikel terbit masuk, draft/terjadwal tidak, dan sitemap tetap 200 saat maintenance.

### Cakupan test

- 17 file test feature, 1 file unit (total 18 file).
- Total 118 test (diverifikasi 6 Desember 2026).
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
| Maintenance/error | `[SELESAI - source]`: favicon konsisten, sitemap tetap 200 saat maintenance, artefak 404 dihapus |
| Produksi | `[SEBAGIAN]`, login `arpaa` dan gambar masih bermasalah |
| Test suite | `[SELESAI]`, 118 passed (1191 assertions) |
| Build asset | `[SELESAI]`, `npm run build` sukses 6 Des 2026 |
| Dokumentasi handover | `[SELESAI]` (file ini dan lima file lainnya) |

---

## 8. Perubahan 6 Desember 2026

Sesi ini berfokus pada sinkronisasi dokumentasi + perbaikan kode aman (tanpa menyentuh produksi).

### 8.1 Dokumentasi

- Verifikasi ulang seluruh klaim handover ke source.
- Koreksi status favicon (source sudah beres) dan sitemap (masih bug saat itu).
- Salinan dokumen usang di `routes/` dipindah ke `arsip/` dan diganti nama menjadi `*.old.md`.
- Angka test diperbarui.

### 8.2 Kode

- `routes/web.php`: `/sitemap.xml` dipindah ke luar group `PublicMaintenance`.
- `resources/views/errors/404.blade.php`: artefak ` ;..` dihapus.
- `resources/js/app.js`: import `./plugins/flappyBird` yang tidak ada dihapus; Flappy tetap dimuat via `flappybird.blade.php`.
- `phpunit.xml`: `APP_URL=http://localhost` ditambahkan untuk test.
- `tests/Feature/SitemapTest.php`: test baru (2 test).
- `public/build/`: di-rebuild; manifest + asset baru.

### 8.3 Verifikasi

- `php -l` untuk `routes/web.php` dan `SitemapTest.php`: bersih.
- `php artisan route:clear` sebelum test (cache route stale pernah menimbulkan kegagalan palsu).
- Full suite: **118 passed (1191 assertions)**.
- `npm run build`: sukses.

### 8.4 Catatan environment

- `composer install` mode dev dijalankan agar Pest tersedia.
- Output CSS build berubah (sekitar 62 KB → 17 KB) karena proses build dari source saat ini; perlu cek visual sekali di browser untuk memastikan tampilan tetap sama.

---

## 9. Deployment lokal 6 Desember 2026

Tujuan: membuat project bisa dijalankan di komputer lokal untuk pengecekan, tanpa menyentuh produksi.

### 9.1 Konfigurasi

- Database: MySQL/MariaDB XAMPP (10.4.32), DB `administrator_sman3_slo_sch_id`.
- Dump produksi `administrator_sman3_slo_sch_id_2026-11-07_04-11-45_mysql_data_kSkHV.sql` diimpor ke DB lokal (34 users, 24 works, 41 migration).
- `.env` lokal diubah (backup: `.env.local-backup`):
  - `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://127.0.0.1:8000`
  - `DB_USERNAME=root`, `DB_PASSWORD=` (khusus lokal)
  - `CACHE_STORE=file`, `SESSION_SECURE_COOKIE=false` (wajib untuk HTTP)
- `public/storage` yang sebelumnya folder nyata (119 file) diganti junction ke `storage/app/public` (181 file); folder lama dibackup ke `public/storage.backup-20261206`.
- `php artisan migrate --force` menjalankan 2 migration pending (metadata editor + `focal_zoom`).

### 9.2 Hasil verifikasi

- `http://127.0.0.1:8000/` → 200
- `/login`, `/visi-misi`, `/anggota`, `/faq`, `/karya`, `/pendaftaran`, `/artikel/tes` → 200
- `/sitemap.xml` → 200
- `/dashboard` → 302 ke `/login`; `/admin/aspirasi` → 401 (Basic Auth, sesuai)
- POST login dengan kredensial salah → 302 kembali ke `/login` (bukan 419/500)
- Gambar DB: 55 dari 58 path OK; 3 hilang (`storage/works/5dnMC...png`, `images/activity/documentation.jpg`, `images/activity/coding-night.jpg`).

### 9.3 Berkas baru

- `docs/LOCAL-DEPLOYMENT.md` — panduan deployment lokal.
- `scripts/start-local.ps1` — menyalakan MySQL XAMPP + `php artisan serve`.
- `.gitignore` — menambah `.env.local-backup` dan `public/storage.backup-*`.

---

## 10. Uji browser & perbaikan bug dashboard (6-7 Desember 2026)

Pengujian dilakukan di lokal (`http://127.0.0.1:8000`) memakai browser in-app, viewport 616×573 (layout mobile). Login memakai password sementara untuk akun `arpaa`, lalu hash asli dikembalikan dari dump produksi setelah selesai.

### 10.1 Bug yang diperbaiki

| Bug | Penyebab | Perbaikan |
|---|---|---|
| Grafik "Aktivitas 30 hari" satu batang cyan raksasa | API hanya mengirim hari yang ada aktivitas (1 titik) | `DashboardController` selalu mengirim 30 hari zero-filled |
| Cari "karya" → "Tidak ketemu." | Menu link tidak disertakan pada pencarian q ≥ 2 | Menu yang cocok digabung dengan hasil data |
| Pesan validasi Inggris + key mentah (`name: The name field is required.`) | `lang/` tidak ada; locale `id` fallback ke `en` | `lang/id/validation.php` + `attributes`; `showFormErrors` memakai label |
| Latar ikut ter-scroll saat modal terbuka | Tidak ada scroll lock | `html/body.modal-open{overflow:hidden}` |
| Drawer mobile tidak menutup saat konten luar diklik | Hanya Esc / nav link | Listener klik dokumen |
| Kontras `.tag.ok` (Lighthouse 0.96) | Hijau terlalu terang di latar translucent | `#1F5F00` + alpha `.18` |
| Placeholder pencarian terpotong di layar sempit | Badge Ctrl+K + padding 76px | Sembunyikan badge ≤900px, padding 10px |

### 10.2 Verifikasi

- `php -l` bersih untuk `lang/id/validation.php` dan `layouts/admin.blade.php`.
- Pesan validasi terverifikasi di UI: Anggota ("Nama wajib diisi."), Karya ("Judul wajib diisi."), Akun (username/nama/password), FAQ ("Pertanyaan/Jawaban wajib diisi."), Artikel ("Judul wajib diisi.").
- Scroll lock: `html`/`body` overflow `hidden` selama modal terbuka, kelas dilepas saat modal ditutup.
- Drawer mobile: `nav-open` hilang setelah konten luar diklik.
- Lighthouse dashboard: Accessibility **1.0**, Best Practices **1.0**, SEO 0.83 (hanya `meta-description`, memang `noindex`).
- Kontras `.tag.ok`: 6.50 (light), 9.13 (dark).
- Placeholder: lebar teks 130px vs ruang 135px (tidak terpotong).
- `tests/Feature/ValidationLocaleTest.php` (2 test) lulus.

### 10.3 Berkas yang diubah

- `app/Http/Controllers/DashboardController.php`
- `resources/views/layouts/admin.blade.php`
- `lang/id/validation.php` (baru)
- `tests/Feature/ValidationLocaleTest.php` (baru)
- `AGENTS.md`, `TODO.md`, `docs/DEPLOYMENT-AAPANEL.md`, `DEVELOPMENT_LOG.md`

Catatan deploy: `lang/` wajib ikut paket rilis.

---

## 11. Perbaikan database produksi & header artikel (7 Desember 2026)

### 11.1 Akar masalah database

- Dump produksi 7 Nov 2026 baru memuat 41 migration. Kolom metadata media
  (`image_alt`, `focal_x`, `focal_y` pada `articles`/`members`/`site_media`/`works`,
  dan `focal_zoom` pada `works`) belum ada, padahal kode dashboard sudah menulisnya.
- Akibatnya simpan data dari dashboard gagal:
  `SQLSTATE[42S22] Unknown column 'image_alt'` (HTTP 500) untuk anggota, karya,
  dan artikel. FAQ, visi-misi, pengaturan, dan teks website tetap sukses.
- Halaman publik tidak langsung error karena memakai `select *`.

### 11.2 Perbaikan

- Migration baru idempoten
  `database/migrations/2026_12_07_000001_ensure_media_metadata_columns.php`
  (hanya menambah kolom yang belum ada, `down()` kosong).
- Dijalankan di DB salinan dump: 3 migration tertinggal ikut berjalan
  (`2026_10_25`, `2026_11_03`, `2026_12_07`), total 44.
- Test regresi `tests/Feature/SchemaMetadataTest.php` (2 test, 23 assertion).

### 11.3 Header artikel & menu Artikel

- `layouts/public-articles.blade.php`: header disamakan dengan header publik
  utama (pil kaca, brand, nav desktop, hamburger + menu mobile), tetap sticky.
  `body{overflow-x:hidden}` diganti `overflow-x:clip` agar sticky andal di mobile.
- `welcome.blade.php`: menu **Artikel** ditambahkan di nav desktop dan menu
  mobile; status aktif untuk `/karya?filter=artikel`.
- Header artikel juga memuat menu lengkap (Beranda, Visi & Misi, Anggota,
  FAQ & Aspirasi, Karya, Artikel) dengan Artikel aktif di detail artikel.

### 11.4 Verifikasi

- Simulasi di DB salinan dump (`smaga_qa_prod`, port 8001): `member.store`,
  `work.store`, `article.store` → 201; halaman publik → 200 tanpa SQLSTATE.
- `php artisan test --no-coverage`: 122 passed (1225 assertions).
- Visual mobile 616x573: hamburger, menu Artikel, klik luar/Escape, dan sticky
  header terverifikasi. Desktop 1366x900: header beranda/artikel konsisten.

### 11.5 Berkas yang diubah

- `database/migrations/2026_12_07_000001_ensure_media_metadata_columns.php` (baru)
- `tests/Feature/SchemaMetadataTest.php` (baru)
- `resources/views/layouts/public-articles.blade.php`
- `resources/views/welcome.blade.php`
- `docs/TASK-DB-ARTIKEL-HEADER.md` (baru), `DEVELOPMENT_LOG.md`, `TODO.md`

Catatan deploy: jalankan `php artisan migrate --force` setelah ekstrak rilis;
migration ini aman diulang dan hanya menambah kolom yang hilang.

### 11.6 Dokumen rencana deploy

- `docs/PLAN-DEPLOY-AAPANEL-MYSQL.md` (baru) memuat persiapan, rencana
  bertahap, checklist TODO deploy aaPanel, verifikasi, rollback, dan status
  SQLite → MySQL. Statusnya: produksi & lokal sudah MySQL; SQLite hanya untuk
  test dan file legacy.
- `docs/DEPLOYMENT-AAPANEL.md` dan `TODO.md` ditautkan ke dokumen tersebut.

---

## 12. Deploy produksi aaPanel + MySQL (7 Desember 2026)

### 12.1 Kesiapan dan paket rilis

- `php artisan route:clear` dijalankan.
- `php artisan test --no-coverage`: **122 passed (1225 assertions)**.
- `npm run build`: sukses; `public/build/manifest.json` dibuat.
- `php artisan migrate:status`: semua migration lokal berstatus `Ran`.
- Paket rilis `release-aapanel-20261207.zip` dibuat sebagai code-only package.
- Paket diverifikasi tidak berisi `.env`, `.env.local-backup`, `.user.ini`,
  `vendor/`, `node_modules/`, `storage/`, `public/storage`,
  `public/storage.backup-*`, `database/database.sqlite`, atau `tests/`.
- Cache bootstrap lokal (`bootstrap/cache/packages.php`,
  `bootstrap/cache/services.php`, `bootstrap/cache/events.php`) tidak disertakan
  agar tidak mereferensikan package development yang tidak ada di produksi.

### 12.2 Backup dan penerapan

- Backup database MySQL produksi baru dibuat melalui aaPanel pada
  7 Desember 2026 pukul 14:18:42.
- Nama database produksi terverifikasi:
  `administrator_sman3_slo_sch_id`.
- `.env` dan `storage/` produksi dicadangkan sebelum ekstraksi.
- PHP CLI produksi terverifikasi 8.2.35.
- Rilis diekstrak di atas project lama tanpa menghapus `.env`, `storage/`,
  `public/storage`, atau `public/.user.ini`.
- `composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist`
  dijalankan di server.
- `php artisan package:discover`, `php artisan migrate --force`,
  `php artisan optimize`, dan `php artisan up` dijalankan.
- Migration produksi
  `2026_12_07_000001_ensure_media_metadata_columns` berstatus `Ran`.

### 12.3 Verifikasi produksi

- `/up`: **200**, menampilkan `Application up`.
- `/`: **200**, beranda menampilkan konten.
- `/login`: **200**, form login tampil.
- `/sitemap.xml`: **200**, memuat URL publik dan artikel terbit.
- `php artisan schedule:list`: menampilkan
  `*/15 * * * * php artisan sessions:prune-anonymous`.
- Maintenance mode telah dinonaktifkan.

### 12.4 Catatan

- Login `arpaa` dan kualitas banyak aset produksi masih menjadi pekerjaan
  terbuka; deploy ini tidak mengubah password akun atau data gambar.
- Verifikasi `public/storage`, favicon produksi, dan `memory_limit=512M`
  tetap dilakukan terpisah.

## 13. Perbaikan gambar dan aspirasi produksi (8 Desember 2026)

- Produksi `public/storage` sebelumnya direktori biasa, bukan symlink.
  Direktori lama disimpan sebagai `public/storage.legacy-20261208`, lalu
  symlink dibuat ke `storage/app/public`; backup sebelumnya tetap dipertahankan.
- `app/Support/PublicImageDerivative.php` menambahkan parameter versi pada URL
  WebP agar cache 404 lama Cloudflare tidak terus dipakai. File ini sudah
  diterapkan di aaPanel.
- Verifikasi melalui situs produksi: 25/25 foto anggota termuat; 19/20 gambar
  di halaman Karya termuat. Satu sumber karya
  `storage/works/5dnMCcWxVUwET4aa28QnG140j0nJrRHOm7Df9JQj.png` masih 404 dan
  tidak tersedia di storage lokal. Beberapa gambar galeri statis juga masih
  404 karena sumbernya tidak tersedia lokal.
- Pengiriman aspirasi gagal sebelum request dibuat karena layout publik tidak
  memuat meta CSRF yang dibaca JavaScript. `resources/views/welcome.blade.php`
  kini menyertakan token tersebut. POST nyata dari `/faq` mendapat HTTP 200
  dan konfirmasi sukses; ini juga membuktikan koneksi tulis ke database
  produksi berfungsi.
- Entri diagnostik anonim berhasil tersimpan dengan teks
  `UJI ASPIRASI PRODUKSI 2026-12-08 - TOK 01`. Belum dapat dihapus karena akses
  phpMyAdmin meminta kredensial database terpisah; hapus entri ini dari inbox
  admin setelah akses tersedia.
- `/`, statistik publik, dan penyimpanan aspirasi mengonfirmasi operasi baca
  dan tulis database publik. Login dashboard `arpaa` tetap belum terverifikasi;
  tidak ada password atau akun yang diubah.
- Tes regresi lokal untuk meta CSRF ditambahkan di
  `tests/Feature/PublicSiteTest.php`.

## 14. Sinkronisasi lokal dari backup deploy 14 Desember (16 Desember 2026)

- Arsip aplikasi dan dump MySQL produksi 14 Desember dipakai untuk
  menyelaraskan lingkungan lokal. Arsip diperiksa dulu; `.env` produksi,
  `storage/logs`, `vendor`, `node_modules`, cache bootstrap hasil deploy,
  `public/.user.ini`, dan backup di dalam arsip tidak disalin ke project.
- Perbandingan checksum pada 224 file source/aset aman menemukan **222 file
  identik**. Dua perbedaan sengaja dipertahankan karena lebih baru/lokal:
  `tests/Feature/PublicSiteTest.php` (assertion CSRF dan versi URL derivative)
  dan `phpunit.xml` (`APP_URL=http://localhost` untuk test). `public/build`
  dibangun ulang dari source lokal; manifest serta nama CSS/JS sesuai backup.
- Database lokal `administrator_sman3_slo_sch_id` diperbarui dengan dump
  14 Desember. Sebelum impor, dump pemulihan database lokal dibuat dan
  disimpan di session state; database tidak di-drop, tetapi tabel dari dump
  diganti oleh perintah SQL backup melalui `DROP TABLE IF EXISTS`.
- Setelah impor, database memiliki 37 tabel dan 44 migration. Hitungan data
  yang diperiksa tanpa membaca isi pesan/identitas: 25 members, 24 works,
  2 articles, 0 aspirations, dan 1 recruitment application.
  `php artisan migrate:status` menunjukkan semua migration berstatus `Ran`.
- Dari 152 file di `storage/app/public` backup, hanya tiga file yang belum ada
  di lokal yang ditambahkan ke `storage/app/public` dan salinan lokal
  `public/storage`; file lokal lainnya tidak dihapus atau ditimpa. Total 152
  file produksi sekarang tersedia pada kedua lokasi. Direktori lokal
  `public/storage` tetap direktori biasa dan belum diubah menjadi symlink.
- `public/images/activity/pilketum.jpeg` ada pada arsip dan lokal; file
  `documentation.jpg`, `coding-night.jpg`, serta gambar karya
  `storage/works/5dnMCcWxVUwET4aa28QnG140j0nJrRHOm7Df9JQj.png` tidak ditemukan
  dalam backup sehingga masih perlu sumber asli/backup lain.
- Verifikasi pasca-sinkronisasi: `php artisan migrate:status` seluruhnya `Ran`;
  `php artisan test --filter=PublicSiteTest` lulus (9 tes, 73 assertions);
  `php artisan test --filter='aspirasi tersimpan'` lulus (1 tes, 6 assertions).
- XAMPP MySQL hanya dinyalakan sementara untuk backup/impor/verifikasi, lalu
  dihentikan. `.env` lokal tidak diubah; password dan konfigurasi produksi
  tidak disalin.

## 15. Article Studio fase 1 — halaman artikel mandiri (16 Desember 2026)

- Sumber: paket `administrator-smaga-article-studio-phase1.zip` (snapshot kode
  9 Desember 2026) dan dokumen `docs/BETA-2.0-CONTENT-MANAGEMENT-IMPLEMENTATION.md`.
  Paket diterapkan sebagai **edit terarah**, bukan overlay seluruh file.
- Route baru: `GET /dashboard/articles/create` (`dashboard.articles.create`) dan
  `GET /dashboard/articles/{article}/edit` (`dashboard.articles.edit`),
  keduanya `articles.manage`, dan diletakkan **sebelum** route `articles/{article}`.
- `ArticleController`: tambah `createPage()`/`editPage()`, eager load
  `user:id,name` pada daftar, dan pencarian judul + slug.
- View baru `resources/views/admin/article-studio.blade.php` (extends
  `layouts.admin`, HugeRTE 1.0.15 via CDN, unggah gambar, impor DOCX, tempel teks).
- `resources/views/admin/articles.blade.php` ditulis ulang: kolom Author, nomor
  halaman, debounce pencarian 250 ms, tombol Ubah menuju Studio, Hapus, dan
  "Coba lagi" memakai `data-action="retry"` global.
- Koreksi terhadap paket asal (ditemukan saat review):
  - artikel terbit tidak bisa diturunkan ke draf; kini ada tombol
    **Turunkan ke draf** + konfirmasi, dan select status dihapus agar tidak ambigu,
  - jadwal publikasi bergeser 7 jam setiap simpan karena ISO UTC dipotong ke
    `datetime-local`; kini dikonversi ke waktu lokal (`toLocalInput`) dan form
    di-refresh dari respons server,
  - tombol "Coba lagi" pada state error daftar artikel tidak punya handler,
  - impor tempel teks Google Docs dan slider fokus gambar (dengan preview
    `object-position`) dipertahankan,
  - input file dan object URL dibersihkan setelah simpan.
- Pratinjau memakai Blob HTML di tab baru (client-side, origin opaque), jadi draf
  bisa dipratinjau tanpa endpoint server dan tanpa menerbitkan artikel.
- Test: 2 test baru di `tests/Feature/ArticleTest.php` (studio mandiri + author +
  pencarian slug; viewer 403 di halaman studio) dan 1 test lama dipindah ke
  halaman create. `php artisan route:clear` lalu `php artisan test` →
  **124 passed (1255 assertions)**, 0 gagal.
- Tidak ada migration, dependency baru, atau perubahan `public/build`
  (CSS/JS inline). Tidak ada perubahan halaman publik.
- Belum dikerjakan: autosave, working copy/revisi artikel terbit, collaborator,
  `updated_by`, self-host HugeRTE, preview server-side, arsip `/artikel`.
- **Dideploy ke produksi pada 16 Desember 2026** bersama redesign Article Studio,
  halaman artikel publik, `/karya`, dan navbar bersama; lihat §18.

### 15.1 QA browser lokal (16 Desember 2026)

Diuji di `http://127.0.0.1:8000` dengan akun sementara (sudah dihapus setelah QA),
data uji artikel juga dihapus permanen sehingga DB lokal kembali 2 artikel/34 user.

Skenario yang lolos: login, daftar artikel (kolom Author, pager, pencarian slug),
buat artikel, simpan draf, pratinjau draf (badge "draf"), terbitkan (badge Terbit +
tautan publik muncul), jadwal `2026-12-20T09:30` tetap sama setelah simpan dan
reload (bukti perbaikan timezone), artikel terjadwal belum tampil di `/artikel/{slug}`
(404), turunkan ke draf, pratinjau artikel terbit, impor tempel (HTML Google Docs
di-escape, bukan dieksekusi), slider fokus 20%/80% tersimpan setelah reload, hapus
artikel (soft delete + toast benar), tanpa error konsol.

Dua bug ditemukan saat QA dan sudah diperbaiki:

1. Template pratinjau memuat literal `</head>`, `</body>`, `</html>` di dalam string
   JS. Jika ada injektor skrip (ekstensi browser, logger) yang menyisipkan kode di
   titik itu, inline script rusak (`SyntaxError`) dan halaman memanggil
   `/${previewObjectUrl}` (404). Kini tag penutup dirakit lewat helper `close(tag)`.
   **Aturan ke depan: jangan menaruh tag penutup itu secara literal di script inline.**
2. Dialog konfirmasi memakai label default "Hapus" untuk semua aksi. Kini `ok:`
   diisi sesuai aksi ("Terbitkan", "Simpan perubahan", "Turunkan ke draf").

Verifikasi akhir: `node --check` pada script inline hasil render OK, `php artisan test`
→ 124 passed (1255 assertions).

## 16. Redesign Article Studio, halaman artikel publik, dan /karya (16 Desember 2026)

Lingkup: tampilan + QOL editor, halaman baca artikel, halaman `/karya`, dan
keseragaman header publik. **Dideploy ke produksi 16 Desember 2026.** Tidak ada migration,
dependency baru, atau perubahan `public/build` (semua CSS/JS inline).

### 16.1 Article Studio (`resources/views/admin/article-studio.blade.php`)

- Tata letak dua kolom: kanvas tulis (judul, ringkasan, isi) + panel samping
  (publikasi, gambar utama, pratinjau kartu, penulis). Di bawah 900 px panel
  samping turun ke bawah kanvas.
- Sticky command bar dengan status simpan (`Belum ada perubahan` / `Perubahan
  belum disimpan` / `Menyimpan…` / `Tersimpan`). Offset sticky dihitung dari
  tinggi `.topbar` lewat variabel `--studio-top`.
- Mode fokus (`body.studio-focus`) menyembunyikan sidebar admin, topbar, dan panel
  samping. Keluar lewat tombol atau `Esc`.
- Pintasan: `Ctrl/⌘+S` simpan draf, `Ctrl/⌘+Shift+P` pratinjau, `Esc` keluar mode
  fokus. Peringatan `beforeunload` bila ada perubahan belum tersimpan.
- Statistik langsung: jumlah kata, karakter, estimasi menit baca (200 kata/menit).
  Penghitung judul (255) dan excerpt (500) dengan peringatan bila terlalu pendek
  (<80) atau terlalu panjang (>200).
- Judul memakai `textarea` auto-grow agar judul panjang membungkus, bukan terpotong
  di input satu baris.
- Gambar: dropzone tarik & lepas + validasi tipe/2 MB, klik pratinjau untuk
  menetapkan titik fokus (pointer capture, bisa diseret), slider fokus dan tombol
  "Tengah" tetap ada. Pratinjau kartu memakai `object-position` yang sama.
- Pratinjau kartu artikel kecil: chip kategori, thumbnail, tanggal, judul, excerpt
  clamp 2 baris.
- Tombol jadwal cepat: Sekarang / Besok 08:00 / Kosongkan; badge status berubah
  menjadi "Terjadwal" bila tanggal publikasi di masa depan.
- Validation inline pada judul + `A.showFormErrors` untuk error server.
- Input dirapikan: label + counter, focus ring 3 px, select kustom dengan panah SVG,
  range bertema biru, panel dengan radius 18–20 px. Tema terang/gelap memakai token
  `layouts.admin` (`--surface`, `--surface-solid`, `--line`, `--ink`, `--muted`).
- Animasi masuk memakai **anime.js 3.2.2 via CDN jsDelivr**, dibungkus guard
  `prefers-reduced-motion` dan safety timeout 1,4 s supaya elemen tidak tertinggal
  transparan bila animasi terhenti.
- Semua `id`/route/endpoint lama dipertahankan (`articleTitle`, `articleBody`,
  `saveDraft`, `publishArticle`, `previewArticle`, `importDocx`, `importPaste`,
  `image-upload`, `import-docx`, `authorInfo`, dll) agar `tests/Feature/ArticleTest.php`
  tetap valid.

### 16.2 Halaman baca artikel (`layouts/public-articles.blade.php` + `articles/show.blade.php`)

- Hero editorial tanpa kotak ganda: remah roti, chip kategori/tanggal/menit baca,
  judul besar, lede, lalu **meta-bar pil kaca** (avatar inisial, penulis, divisi,
  tanggal, jumlah kata, tombol share).
- Kolom baca `68ch`, drop cap pada paragraf pertama, `h2` dengan garis aksen, tabel
  dan blok kode bergaya gelap, gambar `border-radius` + `cursor: zoom-in`.
- Daftar isi memakai `<details id="articleToc">`: terbuka di desktop, akordeon
  tertutup di mobile (disinkronkan lewat `matchMedia`). Item aktif mengikuti scroll
  via `IntersectionObserver`.
- Setiap `h2`/`h3` mendapat `id` (slug unik, aman untuk duplikat) dan tombol `#`
  untuk menyalin tautan bagian.
- Tombol "Salin" pada blok kode; `copyText` mencoba Clipboard API lalu fallback
  `execCommand` sehingga tetap bekerja saat API ditolak (izin/aktivasi).
- Lightbox gambar isi artikel: klik gambar, tutup lewat tombol/klik latar/`Esc`,
  fokus dikembalikan ke elemen sebelumnya.
- Kartu artikel terkait memakai `object-position` dari titik fokus; penulis, share,
  prev/next, dan CTA dirapikan.
- anime.js untuk entrance + scroll reveal, dengan guard reduced-motion dan safety
  timeout.

### 16.3 `/karya`

- Hero baru memakai CSS `.portfolio-hero` yang sudah ada: kicker "KARYA & ARTIKEL",
  judul "Dari ide, jadi karya.", ringkasan, dan statistik (karya/artikel/divisi).
- Kartu artikel diperkaya: chip tanggal di atas gambar, meta dengan pemisah `·`,
  excerpt clamp 2 baris, judul lebih rapat, dan panah pada "Baca artikel".
- Filter, pencarian, dan lightbox tidak diubah kontraknya (`.portfolio-filter-btn`,
  `#portfolioSearch`, `#portfolioResults`, `[data-portfolio-item]`, `.project-visual`).

### 16.4 Header publik seragam

- `welcome.blade.php`: brand menuju `route('home')`, `.brand-logo` selalu tampil
  (tidak lagi bergantung event `onload`).
- `layouts/public-articles.blade.php` dan `errors/smaga-layout.blade.php` memakai pil
  kaca yang sama: `.site-header .nav.glass`, `.nav-pill`, `#menuToggle`,
  `#mobileMenu`, plus JS pil (aktif/hover) dan JS buka-tutup menu (klik luar, `Esc`).
- Halaman error 404/503 kini punya navigasi lengkap + logo, bukan hanya tautan brand.

### 16.5 Verifikasi

- Render Blade: `admin.article-studio` (94.169 byte), `layouts.public-articles`,
  `articles.show`, `errors.smaga-layout` — semua sukses.
- `node --check` pada seluruh inline script hasil render (beranda, /karya, artikel,
  studio, 404) → OK.
- `php artisan test` → **124 passed (1255 assertions)**.
- QA browser lokal (desktop 1440 px via frame berskala + viewport 566/830 px, tema
  terang & gelap): studio (counter, pratinjau kartu, dropzone gambar, titik fokus
  30%/70%, mode fokus, status sticky), artikel (hero, meta-bar, TOC akordeon,
  salin tautan bagian, menu mobile), `/karya` (hero, filter artikel, pencarian,
  lightbox karya), 404 (nav + menu mobile). Tanpa error konsol selain status 404
  yang memang diharapkan.

### 16.6 Belum dikerjakan

- Autosave, working copy/revisi artikel terbit, collaborator, `updated_by`.
- Pratinjau artikel server-side (masih Blob client-side).
- ~~Header publik pada sisa halaman lain masih memakai markup masing-masing; baru
  beranda, artikel, `/karya`, dan halaman error yang seragam.~~ Diselesaikan
  16 Desember 2026 lewat partial bersama, lihat §17.

---

## 17. Partial navbar publik bersama (16 Desember 2026)

Tindak lanjut §16.4: seluruh halaman publik kini memakai satu navbar kaca yang sama
dengan halaman artikel. Dideploy ke produksi 16 Desember 2026; tanpa
migration/dependency baru.

- Partial baru di `resources/views/partials/`:
  - `public-nav.blade.php` — markup header (brand, `#desktopNav`, `#menuToggle`,
    `#mobileMenu`) dengan status aktif dari `request()->routeIs()`. `/karya?filter=artikel`
    dan `/artikel/{slug}` menandai **Artikel**; `/karya` menandai **Karya**; halaman
    lain menandai menunya; halaman error tidak menandai menu. Logo memakai
    `asset('images/logo-administrator.png')`; header mempertahankan `id="top"`.
  - `public-nav-style.blade.php` — CSS ber-scope `.site-header ...` dengan nilai pil
    kaca artikel: latar `rgba(255,255,255,.72)`, border `rgba(0,119,182,.22)`, shadow
    `0 24px 60px -40px rgba(0,88,140,.45)`, `backdrop-filter: blur(10px) saturate(160%)`,
    tinggi nav 52 px (54 px di ≤640 px), menu mobile di ≤1024 px.
  - `public-nav-script.blade.php` — pil kaca + buka/tutup menu mobile (klik luar,
    `Esc`, `aria-expanded`/`aria-label`), guard `window.__smagaPublicNavInit` dan `@once`.
- `welcome.blade.php` (beranda, visi-misi, anggota, FAQ, karya) menyertakan partial;
  JS pil/menu lama dan pemaksa nav desktop inline dihapus agar handler tidak ganda.
  `/pendaftaran` tetap tanpa navbar/footer dan tidak memuat partial/script nav.
- `layouts/public-articles.blade.php` dan `errors/smaga-layout.blade.php` memakai
  partial yang sama; CSS/JS nav duplikat dihapus.
- Verifikasi: semua halaman (beranda, visi-misi, anggota, FAQ, karya,
  `karya?filter=artikel`, artikel, 404) merender tepat satu header. Computed style
  identik di mobile 566 px (nav 54 px, bg/border/shadow/backdrop sama, menu mobile
  buka/tutup via klik + `Esc`) dan desktop 1440 px via iframe (nav 1120 × 52 px, link
  aktif dan pil sesuai). `node --check` semua inline script hasil render OK;
  `php artisan test` → **124 passed (1255 assertions)**.

## 18. Deployment aaPanel dan pemulihan MySQL (16 Desember 2026)

- Rilis source lokal dan `public/build` dipaketkan sebagai ZIP code-only
  (208 file, 3.34 MB). Arsip diuji; tidak memuat `.env`, storage, `vendor`,
  tests, database SQLite/dump, `public/storage`, atau `public/.user.ini`.
- Sebelum ekstraksi, dibuat backup database baru dari aaPanel dan backup kode
  produksi di `/www/backup/site-code/administrator_sman3_slo_sch_id_predeploy_20261216.tar.gz`.
  `.env`, `storage/`, `public/storage`, `public/.user.ini`, dan database tidak
  ditimpa.
- Sebelum deploy ditemukan `mysqld.service` dihentikan OOM killer dan halaman
  dinamis membalas 500 karena MySQL tidak menerima koneksi. Service `mysql`
  dijalankan kembali; setelah itu query DB `SELECT 1` berhasil. Pemicu OOM belum
  diketahui dan perlu dipantau.
- PHP CLI produksi 8.2.35. `composer.json`/`composer.lock` di server sama dengan
  paket, jadi Composer tidak dijalankan. `php artisan migrate:status` menunjukkan
  0 migration pending; tidak ada migration atau perubahan data yang dijalankan.
- Rilis diekstrak saat maintenance, `php artisan optimize` berhasil, lalu aplikasi
  dibuka kembali. Verifikasi `/`, `/visi-misi`, `/anggota`, `/faq`, `/karya`,
  `/pendaftaran`, `/sitemap.xml`, `/up`, dan `/login` semuanya 200; `/dashboard`
  mengarahkan tamu ke `/login`. Query DB, status migration, jadwal
  `sessions:prune-anonymous`, dan asset CSS/JS build semuanya terverifikasi.
- Test lokal sebelum rilis: **124 passed (1255 assertions)**; `npm run build`
  berhasil. Pemeriksaan visual halaman utama berhasil. Dua gambar fallback galeri
  (`/images/activity/documentation.jpg`, `/images/activity/coding-night.jpg`)
  masih 404; berkas sumbernya memang belum tersedia dan tercatat pada TODO aset.
- Uji login dashboard dengan akun pengguna produksi tidak dilakukan karena
  kredensial tidak tersedia pada sesi deploy. Route dashboard dan proteksi login
  terverifikasi, tetapi alur dashboard terautentikasi tetap perlu dicek operator.

## 19. Perbaikan sticky navbar beranda (16 Desember 2026)

- Pengguna melaporkan navbar beranda tidak tetap terlihat saat halaman di-scroll.
  `header.site-header` sudah memakai `position: sticky`; masalahnya adalah aturan
  `body{overflow-x:hidden}` pada `welcome.blade.php` membuat computed
  `overflow-y:auto`. Sticky lalu terikat ke body yang tidak ikut menggulir,
  sementara halaman bergulir pada root.
- Mengganti overflow horizontal body menjadi `clip`. Ini mempertahankan clipping
  horizontal tanpa membuat scroll container baru; header sticky dan isi navbar
  tidak perlu diposisikan fixed.
- Verifikasi browser produksi sebelum perubahan: beranda kehilangan sticky pada
  `scrollY=700`, sedangkan `/artikel/fractal` sudah sticky. Mengaplikasikan
  `overflow-x:clip` sementara di browser pada beranda membuat header tetap di
  `top:0` pada posisi scroll yang sama.
- `php artisan test --filter=PublicSiteTest`: **9 passed (73 assertions)**.
- Deploy aaPanel: patch satu-file berisi `resources/views/welcome.blade.php`
  diunggah ke root proyek; hash file setelah ekstraksi cocok dengan source lokal.
  Sebelum penggantian, salinan lama dibuat di
  `/www/backup/site-code/administrator_sman3_slo_sch_id_welcome_pre_navsticky_20261216_1810.blade.php`.
  `php artisan view:clear` dan `php artisan view:cache` berhasil. ZIP sementara
  di root produksi sudah dihapus; tidak ada migration atau perubahan database.
- Smoke test HTTP sesudah deploy: `/`, `/artikel/fractal`, `/login`,
  `/sitemap.xml`, dan `/up` semuanya 200. Browser produksi sesudah reload
  menunjukkan `body` overflow-x `clip`, overflow-y `visible`, header
  `position:sticky`, dan posisi header `top:0` pada `scrollY=700`; menu mobile
  tetap terbuka dengan header pada `top:0`.

## 20. Runbook deploy manual aaPanel (18 Desember 2026)

- `docs/DEPLOYMENT-AAPANEL.md` §8 ditambahkan sebagai panduan operasional untuk
  deploy source + asset dan patch satu file, memakai root proyek serta domain
  Administrator Smaga yang sebenarnya.
- Runbook mencakup test/build lokal, ZIP tanpa data/rahasia, backup file dan DB,
  maintenance untuk rilis multi-file, kapan perlu Composer/migration/
  `storage:link`, optimasi cache, smoke test, rollback, dan opsi unggah SSH.
- Dokumentasi membedakan patch source/Blade dari rilis aset atau database;
  contoh patch memakai backup file di luar web root dan tidak menjalankan
  migration atau `optimize:clear` tanpa kebutuhan.

## 21. Update dari repository GitHub (22-23 Desember 2026)

Sumber: repository `arpaawasheree/admin` branch `main`, HEAD
`65844dd55dc199a67a089752d9356f07396997ea` (22 Des 2026). Hasil pembandingan:
410 file diproses - 123 baru, 45 diperbarui, 242 identik. Backup 45 file lokal
yang tertimpa disimpan di luar proyek
(`%TEMP%\opencode\admin-local-backup-20261223`).

### 21.1 Fitur dan perubahan dari remote

- **Miscellaneous**: halaman dashboard desktop bergaya React95/98.css untuk
  mengelola aplikasi mini. Menambah `MiscellaneousController`,
  `MiscellaneousApp`, `MiscellaneousAppCatalog`, view
  `admin/miscellaneous.blade.php`, `resources/js/miscellaneous.jsx` +
  `resources/css/miscellaneous.css`, dan migration
  `2026_12_22_000001_create_miscellaneous_apps_table` (`miscellaneous_apps`).
  Route dashboard: `GET miscellaneous`, `POST miscellaneous/apps`,
  `PATCH miscellaneous/apps/{app}/status`, `DELETE miscellaneous/apps/{app}`,
  `GET miscellaneous/apps/{app}/content/{path?}`. Hanya Developer yang dapat
  menambah/menyetujui/menghapus; pengguna dengan `dashboard.view` hanya melihat
  aplikasi aktif bertipe `static`/`url`. Berkas HTML/ZIP statis disimpan di
  disk `local` (`storage/app/private/miscellaneous`) dan disajikan lewat viewer
  tersandbox dengan header khusus (`MiscellaneousContentPolicy`, `nosniff`,
  `no-referrer`, `no-store`). URL harus HTTPS; aplikasi PHP disimpan privat
  tetapi ditolak saat diaktifkan/disajikan (runtime PHP terisolasi belum ada);
  ekstraksi ZIP dibatasi jumlah file/ukuran dan menolak path traversal.
  Test: `MiscellaneousTest` (6 test).
- **Karya `show_soon`**: migration
  `2026_12_17_000001_add_show_soon_to_works_table` menambah kolom boolean
  `works.show_soon` (default true). Kartu karya programming tanpa Demo/Repo
  menampilkan tag "Segera hadir"; bisa diatur dari form karya. Test di
  `WorkTest`.
- **Artikel**: `ArticleController` dari remote memuat relasi `user:id,name`
  pada daftar/simpan/perbarui dan mengembalikan path unggahan relatif
  `/storage/...`; `ArticleHtmlSanitizer` menambah `normalizeImageSrc()` agar
  `src` gambar relatif/absolut yang diizinkan dipertahankan. Test remote
  mencakup panel penulis, pintasan Ctrl+S, dan pratinjau tersanitasi.
- **Redesign dan pembersihan UI**: pembaruan `welcome.blade.php`, partial nav
  publik, halaman artikel, studio artikel, beberapa view admin, halaman error,
  media compressor, dan flappybird. Lorem ipsum di kartu karya dihapus dan
  gambar hilang memakai placeholder (dikunci `PublicSiteTest`); heading halaman
  503 menjadi "Sedang dalam proses pemeliharaan, mohon bersabar." agar cocok
  dengan test remote; README remote dibersihkan (header Laravel duplikat dan
  tautan rusak).
- **Dependency dan build**: React 19.2, `@react95/core` 10.4.11, `98.css`
  0.1.21, `animejs` ^5.1.0, `@vitejs/plugin-react` 5.2.0, entry
  `resources/js/miscellaneous.jsx`. `npm install` dan `npm run build` sukses
  (aset `app-*.css`, `miscellaneous-*.css`, `app-*.js`, `miscellaneous-*.js`,
  font React95).
- **Testing**: 20 file `tests/Feature` + 1 `tests/Unit`; full suite
  **135 passed (1426 assertions)** pada 23 Des 2026 (sebelum perbaikan heading
  503: 2 gagal, 133 lulus). `php -l` 166 file PHP: semua OK.
- **Dokumentasi remote**: `DESIGN.md`, `CLAUDE.md`, `GEMINI.md`,
  `docs/ANALISIS-PASCA-HANDOVER-2026-12-16.md`, data `banner.svg`/`gif.gif`.
  Dokumen lokal (`AGENTS.md`, `PROJECT_*`, `DEVELOPMENT_LOG.md`, `TODO.md`,
  `docs/LOCAL-DEPLOYMENT.md`, dll.) dipertahankan lalu digabung informasinya.

### 21.2 Yang dipertahankan dari lokal

- `.env`, `.env.local-backup`, `storage/`, `public/storage`,
  `public/.user.ini`, `vendor/`, `node_modules/`, DB lokal, dan semua dump/
  arsip backup tidak disentuh.
- `phpunit.xml` (`APP_URL=http://localhost`), test lokal-only
  (`SitemapTest`, `SchemaMetadataTest`, `ValidationLocaleTest`), draf docs
  lokal-only, `scripts/start-local.ps1`, dan konfigurasi lokal lain.
- File remote-only `.well-known/acme-challenge/...` dan
  `public/storage.legacy-20261208/.gitignore` tidak disalin.

### 21.3 Catatan lingkungan

- MySQL XAMPP lokal sedang tidak berjalan (`Connection refused`), sehingga
  `php artisan migrate:status` belum bisa dijalankan. Dua migration baru
  (`add_show_soon_to_works_table`, `create_miscellaneous_apps_table`) masih
  pending di DB lokal.
- Sebelum `php artisan migrate --force`, backup DB lokal
  `administrator_sman3_slo_sch_id` terlebih dahulu; jangan `migrate:fresh`.
- Update ini belum di-deploy ke produksi.

---

## 22. Loading Screen Beranda Bergaya Referensi Endfield (27 Desember 2026)

Implementasi ulang loading screen beranda `/` di `resources/views/partials/home-loader.blade.php` dan early script di `resources/views/welcome.blade.php`. Hanya beranda yang memuat loader; halaman lain tidak berubah.

### 22.1 Perilaku

- **Tampil di setiap reload beranda**: penanda `sessionStorage` (`smaga_home_loader_seen`) dihapus, jadi reload berulang, buka ulang tab, maupun kembali ke `/` selalu memutar loader. Navigasi ke halaman lain (mis. `/karya`) tidak memuat loader.
- **Durasi lebih lama**: loader tampil minimal **4000 ms**, menahan **250 ms** di 100%, lalu transisi keluar **1900 ms** (sapuan kuning 600 ms mulai 450 ms + fade container 700 ms mulai 1150 ms). Total terlihat sekitar **6,1-6,7 detik** di jaringan cepat.
- **Persentase jujur**: angka mengikuti `min(kesiapan aset nyata, ritme minimum 4000 ms)`, sehingga tidak pernah lebih tinggi dari aset yang benar-benar siap. Aset yang gagal tidak dihitung siap; total pembagi dikurangi dan caption berubah menjadi "Sebagian aset tidak tersedia" / "Aset tidak tersedia". Aset yang menggantung dianggap gagal setelah **5000 ms** (fail-safe). Fallback darurat di `<head>` melepas loader pada **8000 ms** bila skrip body tidak berjalan.
- **Reduced motion**: pengguna `prefers-reduced-motion: reduce` langsung melihat konten; loader tidak ditampilkan (`display:none !important` + early script berhenti).
- **Aksesibilitas**: loader `role="dialog" aria-modal="true" tabindex="-1"`, fokus dipindahkan ke loader, seluruh sibling `<body>` (nav, main, banner, modal) diberi `inert` saat loader aktif dan dilepas saat selesai (dipasang ulang pada `DOMContentLoaded` karena nav/main berada setelah skrip loader). Persentase diumumkan lewat `role="status" aria-live="polite"`; progress bar memakai `role="progressbar"`, `aria-valuenow`, dan `aria-valuetext`.
- **Aset yang dipantau**: `images/gemini-svg.svg` (logo), `images/Sprite-0001 (1).gif` (sprite dekoratif), `images/logo-administrator.png`, hero pertama beranda (bila ada), dan `document.fonts.ready`.

### 22.2 Alasan keputusan visual (R-31)

- **Latar gelap `#141414` + aksen kuning `#fffa00`**: mengikuti referensi langsung `https://endfield.gryphline.com/id-id#home` (class `__00-Loading_container__aBijT`, `__00-Loading_bg__mahvH`) yang diminta user. Tidak ada aset CDN Endfield yang di-hotlink atau disalin; garis kontur topografi dan grid dibuat sendiri dengan SVG inline + CSS gradient.
- **Logo `gemini-svg.svg`**: berkas aslinya berupa kartu putih 1000x1000 dengan teks hitam. Agar menyatu dengan latar gelap tanpa kotak putih, logo dibalik dengan `filter: invert(1) hue-rotate(180deg)` lalu `mix-blend-mode: screen` (latar putih menjadi transparan, teks menjadi putih, aksen biru/cyan/magenta/kuning tetap terbaca).
- **Komposisi landscape**: progress bar vertikal kuning di tepi kiri, logo di kanan-atas (`left: 64.45%; top: 39%`), klaster dekoratif (sprite GIF + label mono + tick) dan tagline "Administrator Smaga / SMAN 3 Surakarta" di bawah logo, persentase kuning besar dengan aksen bar kecil di kiri-bawah.
- **Komposisi portrait**: logo terpusat di atas, progress bar horizontal di kiri-bawah (`82.4vw`, tinggi 10-14 px), persentase bergerak mengikuti ujung bar (dibatasi agar tidak overflow), klaster dekoratif + tagline di kiri-bawah. Breakpoint `orientation: landscape` dengan tinggi <= 520 px diringkas agar ponsel landscape tetap muat.
- **Animasi keluar**: sapuan kuning `scaleX(0 -> 1)` dari kiri (`0.6s cubic-bezier(1,0,.7,1)` delay `0.45s`) lalu fade container (`0.7s` delay `1.15s`), diadaptasi dari `.__00-Loading_leaving__IKIPd` referensi namun lebih singkat.

### 22.3 Tindak lanjut audit `anti-slop/audit-001-2026-12-27.md`

- **#1 HIGH R-03 (mobile centering)**: desain portrait baru disusun ulang; logo terpusat (`x=109..281` pada viewport 390, pusat 195) dan progress/readout berada pada rel horizontal kiri-bawah yang sengaja mengikuti referensi, tanpa `align-self:end` yang menggantung.
- **#2 HIGH R-32 (fokus bocor)**: sibling body kini `inert` selama loader aktif; verifikasi Tab tetap tidak mencapai tautan navbar (`inertCount=8`, `navInert=true`, `mainInert=true`).
- **#3 HIGH R-17 (aset gagal dihitung siap)**: aset gagal dikeluarkan dari pembagi dan tidak menambah `readyCount`; caption menampilkan status tidak tersedia. Saat sprite diblokir, `naturalWidth=0` dan caption "Sebagian aset tidak tersedia" muncul sejak awal.
- **#4 LOW R-31 (alasan keputusan)**: alasan warna, komposisi, durasi, dan fail-safe dicatat di bagian 22.2 dan komentar kode.

### 22.4 Verifikasi (Edge headless via CDP, server SQLite temp, `.env` tidak disentuh)

- `php artisan test --filter=PublicSiteTest`: **13 passed (127 assertions)**.
- `php artisan test`: **136 passed (1440 assertions)**, 0 gagal.
- `npm run build`: sukses (aset `public/build` terbarui).
- Desktop 1440x900: 100% pada ~4,5 dtk, `is-leaving` ~4,78 dtk, tersembunyi ~6,67 dtk; reload 3x berturut-turut selalu menampilkan loader; `sessionStorage` kosong; `inert` aktif lalu dilepas; console error 0.
- Mobile 390x844: 100% ~4,16 dtk, `is-leaving` ~4,42 dtk, tersembunyi ~6,32 dtk; tanpa overflow horizontal. Viewport 360x640, 768x1024, dan 1920x1080 juga tanpa overflow.
- Reduced motion: loader `display:none`, kelas `home-loader-pending` tidak dipasang, konten langsung tampil.
- Sprite diblokir: caption "Sebagian aset tidak tersedia", sprite `naturalWidth=0`, loader tetap keluar normal.
- Aset menggantung (logo SVG ditahan): loader keluar oleh timeout aset, tersembunyi ~7,54 dtk (sebelum fallback head 8000 ms).
- Screenshot verifikasi: `%TEMP%\opencode\loader-verify\new-desktop-*.png`, `new-mobile-*.png`, `new-wide-desktop-mid.png`; data: `results2.json`.

### 22.5 Berkas diubah

- `resources/views/partials/home-loader.blade.php` (ditulis ulang).
- `resources/views/welcome.blade.php` (early script tanpa sessionStorage, fallback 8000 ms).
- `tests/Feature/PublicSiteTest.php` (assert dialog, caption, pending, tanpa sessionStorage).
- `anti-slop/audit-001-2026-12-27.md` (tindak lanjut), `DEVELOPMENT_LOG.md`, `TODO.md`.
- `public/build/*` (hasil `npm run build`).

Belum di-commit dan belum di-deploy. Pengingat: MySQL XAMPP lokal masih mati; backup DB lokal sebelum `php artisan migrate --force` untuk dua migration yang masih pending (`show_soon`, `miscellaneous_apps`).

---

## 23. Palet Biru, Kontur Peta Lokal, dan Logo Warna Asli pada Loading Screen (27 Desember 2026)

User meminta palet loading screen diubah dari gelap+kuning menjadi **biru** sesuai identitas situs, memakai aset kontur dari `D:\download tapi versi yang kedua\contours.svg` (dengan smoothing dan penyesuaian), serta mengembalikan warna asli logo `gemini-svg.svg`.

### 23.1 Perubahan

- **Palet biru/cyan**: latar `#04101c` dengan radial `#0d2d4d -> #081d33 -> #040e1a`; variabel `--loader-accent: #00a8e8` (token `--sky`) menggantikan `--loader-yellow`; track progress `rgba(0,168,232,.14)`, grid `rgba(126,200,255,.045)`, garis pemisah `rgba(158,216,255,.24)`, teks redup `rgba(190,226,255,.62)`, tagline `#eaf6ff`, sapuan keluar `#00a8e8`. Semua sisa warna kuning (`#fffa00`, `rgba(255,250,0,...)`) dihapus.
- **Kontur peta**: `D:\download tapi versi yang kedua\contours.svg` (1000x500, 118 `<polyline>`, 2176 titik, grid 19x19) diolah menjadi `public/images/home-loader-contours.svg` (72.497 byte, viewBox `0 0 500 500`, 118 path, 7 grup, 2038 kurva). Hanya area peta `x 0..500` yang dipakai; 8 `<rect>` dan 7 `<text>` legenda ("399 m".."1610 m") di `x >= 500` dibuang. Titik di-dedupe, dihaluskan Chaikin 2x, disederhanakan RDP toleransi 0.55, lalu diubah ke cubic Bezier Catmull-Rom (1 desimal). Warna sumber dipetakan ke 7 nuansa biru/cyan (`#2a6fb8`, `#1b8fe0`, `#00a8e8`, `#00b8d4`, `#3ecbff`, `#7fdcff`, `#bdefff`), `stroke-width="1.05"`, `stroke-linecap/linejoin="round"`.
- **Penempatan kontur**: `<img class="home-loader__contours">` di dalam `.home-loader__bg` (bukan SVG inline lagi), `object-fit: cover`, desktop `object-position: 58% 52%` opacity `.52`, portrait `52% 50%` opacity `.44`, dengan mask radial agar kontur memudar ke tepi dan tidak mengganggu angka persen. Aset kontur ikut masuk `$loaderAssets` sehingga persentase menghitung kesiapannya.
- **Logo warna asli**: `filter: invert(1) hue-rotate(180deg)` dan `mix-blend-mode: screen` dihapus. Logo `gemini-svg.svg` kini tampil sebagai kartu putih dengan warna aslinya (hitam, biru `#0054A6`, bar cyan/magenta/kuning), `border-radius: clamp(16px,1.8vw,26px)`, bayangan halus + ring tipis `rgba(158,216,255,.22)`. Ukuran diperkecil agar kartu rapi: landscape `clamp(150px, 15vw, 236px)`, portrait `clamp(128px, 36vw, 180px)`, landscape pendek `clamp(100px, 15vw, 150px)`; posisi desktop `top: 38%`.

### 23.2 Alasan keputusan (R-31)

- **Biru/cyan, bukan kuning**: user meminta palet mengikuti identitas situs; `--sky #00a8e8` dipakai sebagai aksen utama karena merupakan token resmi `DESIGN.md` dan kontras terhadap latar navy > 6:1 untuk teks persen besar.
- **Kontur dari berkas user**: mengganti SVG kontur buatan sendiri dengan peta kontur asli yang diminta; smoothing (Chaikin + RDP + Bezier) dipilih agar garis grid 19x19 yang kaku tidak terlihat patah-patah dan ukuran berkas tetap wajar (72 KB). Legenda dibuang karena tidak relevan dan mengandung satuan meter dari data sumber.
- **Mask radial + opacity**: menjaga hierarki visual; area persentase dan logo tetap tenang meski kontur padat.
- **Kartu putih logo**: warna asli SVG harus dipertahankan; latar SVG memang putih 1000x1000, sehingga ditampilkan sebagai kartu dengan sudut membulat dan bayangan agar terlihat disengaja di atas latar biru.

### 23.3 Verifikasi

- `php -l` bersih; `php artisan view:clear` dijalankan.
- `php artisan test --filter=PublicSiteTest`: **13 passed (127 assertions)**; full suite **136 passed (1440 assertions)**.
- `npm run build`: sukses (aset `public/build` terbarui).
- Edge headless via CDP (server 8001, SQLite temp, `.env` tidak disentuh): desktop 1440x900 100% ~4,51 dtk, `is-leaving` ~4,77 dtk, tersembunyi ~6,67 dtk; mobile 390x844 100% ~4,18 dtk, tersembunyi ~6,34 dtk; reload 3x selalu tampil, `sessionStorage` kosong; `inertCount=8` lalu 0; console error 0.
- Warna terukur: `bg rgb(4,16,28)`, `barBg rgb(0,168,232)`, `percentColor rgb(0,168,232)`, `logoStyle {filter:"none", blend:"normal"}`.
- Tanpa overflow horizontal di 360x640, 390x844, 768x1024, 1440x900, 1920x1080.
- Reduced motion `display:none`; sprite diblokir memunculkan "Sebagian aset tidak tersedia" dengan `naturalWidth=0`; aset menggantung keluar ~7,5 dtk.
- Screenshot: `%TEMP%\opencode\loader-verify\new-desktop-*.png`, `new-mobile-*.png`, `new-wide-desktop-mid.png`, `contours-processed.png`; data: `results2.json`.

### 23.4 Berkas diubah

- `resources/views/partials/home-loader.blade.php` (palet biru, kontur `<img>`, logo asli).
- `public/images/home-loader-contours.svg` (baru, hasil olahan kontur user).
- `DEVELOPMENT_LOG.md`, `TODO.md`, `anti-slop/audit-001-2026-12-27.md`.
- `public/build/*` (hasil `npm run build`).

Belum di-commit dan belum di-deploy.

---

## 24. Gauge Persen dengan Sprite, Logo Transparan #D1D1D1, dan Kontur Lebih Bulat (27 Desember 2026)

Dikerjakan setelah repo lokal di-pull ke `origin/main` `822eeb3` (11 commit masuk dari GitHub, termasuk `55fcd53` "warna loadingscreen" dan aturan pemusatan logo/meta desktop). Ide UI/UX dari user:

### 24.1 Perubahan

- **Gauge persen baru**: blok angka di kiri-bawah kini berupa `.home-loader__gauge` berisi garis aksen horizontal (`--loader-accent`) yang memotong sedikit bagian atas angka persen, dengan sprite GIF (`Sprite-0001 (1).gif`) duduk tepat di atas garis (tengah), menggantikan pil aksen vertikal sebelumnya. Sprite dipindahkan dari klaster dekoratif meta ke gauge; klaster meta tetap menampilkan label + tick dengan teks statis baru "Menyiapkan tampilan" agar tidak dobel dengan caption dinamis "Memuat aset beranda".
  - Posisi potong garis diatur variabel `--gauge-cut` (`0.16em` desktop, `0.1em` portrait); sprite berukuran `2.15em` dan menempel di tepi atas garis.
  - Angka tetap mengikuti progress bar: desktop vertikal di kiri, mobile horizontal dengan jumlah bergeser mengikuti ujung bar (`left: clamp(16px, ... , calc(100vw - 168px))`), tanpa overflow di 360/390.
  - Caption mobile dibatasi `max-width: 132px` dan boleh membungkus agar caption panjang "Sebagian aset tidak tersedia" tidak terpotong di tepi kanan.
- **Logo transparan warna asli**: latar kartu putih (`background:#fff`, `border-radius`, `box-shadow`) dihapus dari `.home-loader__logo`; `<rect>` putih di SVG memang sudah tidak ada sejak commit sebelumnya. Di `public/images/gemini-svg.svg`, hanya elemen hitam (`fill="#000000"`: dua baris horizontal dan dua grup huruf "ADMINISTRATOR" + "SMA3") yang diubah ke `#D1D1D1`. Aksen biru `#1565C0`, chevron/underscore putih, bar cyan/magenta/kuning, dan hatch `#DCE6F0` dipertahankan. Ukuran disesuaikan agar proporsional tanpa kartu: desktop `clamp(180px, 19vw, 440px)`, portrait `clamp(200px, 72vw, 560px)`, landscape pendek `clamp(110px, 17vw, 170px)`; diberi `drop-shadow` halus.
- **Kontur lebih bulat**: generator kontur (`%TEMP%\opencode\loader-verify\build-contours.js`, sumber `D:\download tapi versi yang kedua\contours.svg`) ditingkatkan: Chaikin 2 pass → **Taubin smoothing 16 iterasi** (λ=0.5, μ=-0.53, mencegah penyusutan bentuk) → RDP toleransi **0.30** → kurva Bezier Catmull-Rom. Hasil `public/images/home-loader-contours.svg`: 99.224 byte, 118 path, 7 grup, 2.859 titik, 2.827 kurva (sebelumnya 72.497 byte / 2.038 kurva); sudut low-poly jauh berkurang dan garis terlihat lebih bulat.

### 24.2 Verifikasi

- `php -l resources/views/partials/home-loader.blade.php` bersih; `php artisan view:clear`.
- Edge headless via CDP (server 8001 + SQLite temp, `.env` tidak disentuh):
  - Desktop 1440x900: 100% ~4,28 dtk, `is-leaving` ~4,54 dtk, tersembunyi ~6,46 dtk; tanpa overflow; `logoStyle.filter: drop-shadow(...)`, `background-color: rgba(0,0,0,0)`; logo/contours/sprite termuat (`naturalWidth` 1000 / >0 / 256).
  - Mobile 390x844: tersembunyi ~6,66 dtk, tanpa overflow; 360x640, 768x1024, 1920x1080, dan 844x390 juga tanpa overflow.
  - Reload 3x selalu tampil, `sessionStorage` kosong; reduced motion `display:none`; sprite diblokir → caption "Sebagian aset tidak tersedia"; aset menggantung keluar ~7,83 dtk (sebelum fallback 8000 ms + transisi); console error 0.
- Screenshot: `%TEMP%\opencode\loader-verify\v4-desktop.png`, `v4-mobile.png`, `v4-small.png`, `v4-wide.png`, `v4-landscapeShort.png`, `v5-desktop-gauge-crop.png`; data `results2.json` dan `quick-results.json`.

### 24.3 Berkas diubah

- `resources/views/partials/home-loader.blade.php` (gauge baru, logo transparan, ukuran logo, caption mobile).
- `public/images/gemini-svg.svg` (hitam → `#D1D1D1`, tanpa BOM).
- `public/images/home-loader-contours.svg` (regenerasi dengan smoothing lebih kuat).
- `DEVELOPMENT_LOG.md`, `TODO.md`, `anti-slop/audit-001-2026-12-27.md`.

Belum di-commit dan belum di-push.

### 24.4 Tindak Lanjut: Garis Lebih Tinggi dan Readout Mengikuti Bar di Desktop (27 Desember 2026)

- **Garis sedikit di atas**: `--gauge-cut` diturunkan menjadi `.13em` (desktop) dan `.09em` (portrait) agar garis hanya memotong tipis bagian atas angka.
- **Readout mengikuti bar di desktop**: `.home-loader__readout` kini `display:flex; flex-direction:column` (menghapus celah line-box inline-flex ±25px yang membuat garis tidak sejajar). `bottom` dihitung dari `--pr` dengan `--readout-offset: calc(.73em + clamp(8px,.75vw,12px) + var(--readout-caption-h))`, lalu di-clamp `[24px, 100vh - 24px - offset - 2.15em]`; transisi `bottom .22s linear` disamakan dengan transisi tinggi bar sehingga garis aksen duduk tepat di tepi isi bar vertikal (terukur `rule.y == bar.top` pada p71/p75 dan p55 wide). Saat 100%, clamp atas menjaga sprite tetap utuh (`sprite.y = 23px` di desktop/wide/landscape pendek).
- **Ujung bar lebih tegas**: `.home-loader__bar::after` menambahkan kap terang `#9fe4ff` setebal 2–3px di tepi isi bar (atas pada desktop, kanan pada portrait).
- **Portrait stabil**: caption mobile memakai `margin-top: calc(clamp(10px,3.4vw,14px) + 12px)` agar melewati bar horizontal dan `min-height: 2.8em` (2 baris) sehingga posisi gauge tidak melompat saat caption berubah dari dua baris ("Memuat aset beranda") menjadi satu baris ("Aset siap"); sprite/rule/gauge tetap di y yang sama dari 19% sampai 100%.
- **Verifikasi ulang**: `follow-shots.js` (Edge CDP) menunjukkan di 1440x900 bar vs rule sejajar (`bar.top=304`, `rule.y=304` pada 71%; sprite y=23 di 100%), wide 1920x1080 sejajar (`bar.top=540`, `rule.y=540`), mobile 390x844 gauge tetap `y=649–693`, rule `y=653`, caption `y=718–743` di semua persen, tanpa overflow. `capture-100.js` memastikan 100% tanpa clipping di 1440x900, 1920x1080, 390x844, 360x640, 768x1024, 844x390. `verify2.js`: desktop selesai ~6,41 dtk (100% ~4,25 dtk, leaving ~4,52 dtk), reload 3x tampil, reduced motion `display:none`, sprite diblokir → "Sebagian aset tidak tersedia", aset menggantung keluar ~7,62 dtk, console error 0. `npm run build` sukses; `php artisan test --no-coverage`: 136 passed (1440 assertions).
- Screenshot terbaru: `v6-desktop-71.png`, `v6-desktop-100.png` (diambil ulang via `v7-desktop-100.png`), `v7-desktop-100.png`, `v7-mobile-100.png`, `v7-wide-100.png`, `v7-small-100.png`, `v7-tablet-100.png`, `v7-short-100.png`, `v7-desktop-gauge.png`, `v7-mobile-gauge.png`.

---

## 25. Music Player Beta 2.0 (28 Desember 2026)

Lokal, belum di-deploy. Dokumentasi teknis lengkap ada di `docs/MUSIC_PLAYER_AUDIT.md`, `MUSIC_PLAYER_IMPLEMENTATION_PLAN.md`, `MUSIC_PLAYER_ARCHITECTURE.md`, `MUSIC_PLAYER_CONFIGURATION.md`, `MUSIC_PLAYER_API.md`, dan `MUSIC_PLAYER_TESTING.md`.

### 25.1 Ringkasan fitur

- **Addon mandiri** di `addons/music-player`: React + Shadow DOM + CSS `?inline`, satu `DocumentHost`/satu `HTMLAudioElement` per dokumen, tidak bergantung pada layout CSS host. Host Blade hanya menyediakan mounting point, JSON config (`MusicPlayerHost`), dan adapter data (`resources/js/music-player/source.js`). Dipasang di beranda, halaman statis (kecuali pendaftaran), artikel, dan dashboard untuk pengguna berizin `music.view`.
- **Backend**: permission `music.view` dan `music.manage`; library privat di `data/music` (JSON `tracks.json` dengan lock `flock` dan tulis atomic `.tmp`, audio/cover nama acak) di balik kontrak `MusicLibrary` agar dapat diganti ke Supabase. Audio divalidasi ekstensi + MIME finfo (MP3/M4A/OGG/WAV); cover di-decode ulang GD (JPEG/PNG/WebP, maks 2 MB, 4096x4096, 16 MP, orientasi EXIF); SVG ditolak. Streaming privat mendukung Range 206 dengan `nosniff` dan `Cache-Control: private, no-store`.
- **Visibilitas**: publik hanya `status=published` + `show_public`; katalog player dashboard hanya `status != archived` + `show_dashboard`; halaman kelola (`music.view`) menampilkan semua lagu + `can_manage`. Endpoint dashboard dipisah: `/dashboard/music/tracks` (katalog player) dan `/dashboard/music/library` (daftar kelola).
- **Halaman kelola** `/dashboard/music`: CRUD lagu, unggah audio/cover, lirik LRC, urutan, status, penempatan website/dashboard, durasi terdeteksi otomatis dari metadata browser (tetap dapat disunting), preview. Developer dan Penanggung Jawab boleh mengelola; Member hanya melihat daftar dan memutar. Mutasi memanggil `SmagaMusicPlayer.refresh()`; saat hapus, lagu aktif dilepas dan audio dihentikan (`removedId`).
- **Pemutar**: parser LRC sendiri, waveform bar sintetis mengikuti posisi waktu, favorit lokal per browser, shuffle, pemulihan volume/posisi/lagu terakhir dalam keadaan paused, tema dashboard mengikuti `data-theme`, mobile 390px tanpa overflow horizontal.

### 25.2 Bug dan perbaikan selama QA

1. `JsonMusicLibrary`/`MusicCoverUpload` memakai `readonly string $root` promoted property sehingga error saat properti di-*trim*; diubah menjadi `private string $root` (jangan dikembalikan).
2. `refreshBadges()` di `resources/views/layouts/admin.blade.php` selalu memanggil endpoint inbox/recruitment; akun Member tanpa izin memicu 403 di konsol. Kini hanya endpoint yang diizinkan (`inbox.view`/`recruitment.view`) yang dipanggil.
3. Katalog pemutar dashboard masih basi setelah tambah/edit/hapus lagu. Ditambahkan `PlayerController::reloadTracks()` + API `SmagaMusicPlayer.refresh({ removedId })` + `AudioEngine.stop()`, dipanggil dari halaman kelola.
4. Script verifikasi sempat menganggap baris "Memuat daftar..." sebagai baris lagu; wait diperketat agar menunggu judul lagu nyata.

### 25.3 Verifikasi

- `php artisan test --filter=MusicTest`: **6 passed (108 assertions)**.
- `php artisan test --filter=LevelAccessTest`: **20 passed (754 assertions)** termasuk 25 izin Developer.
- `php artisan test --filter=PublicSiteTest`: **13 passed (127 assertions)**.
- Full suite `php artisan test --no-coverage`: **142 passed (1599 assertions)**, 0 gagal, durasi ~145,95 dtk.
- `npm run build`: sukses (Vite 7); `public/build/manifest.json` memuat `addons/music-player/src/host.jsx` dan `resources/js/music-admin.jsx` (`host-*.js`, `music-admin-*.js`, `music-admin-*.css`).
- Verifikasi browser Edge headless via CDP (server temp port 8011, SQLite temp, `MUSIC_STORAGE_PATH` temp, `.env` tidak disentuh): **9/9 skenario lulus, 0 error konsol, 0 HTTP >= 400, 0 request gagal**. Skenario: halaman kosong + nav Musik; tambah lagu dengan cover/lirik/durasi otomatis 6 dtk; preview + panel lirik + waveform; edit dengan validasi klien; putar di halaman publik (`isPlaying=true`, posisi berjalan); login Member hanya tombol Putar tanpa 403; mobile Member tanpa overflow; modal tambah mobile Developer; hapus lagu (dock hilang, katalog dashboard dan publik kosong). Artefak: `%TEMP%\opencode\music-verify\verification.json` dan `shots/`.
- `php -l` bersih untuk file PHP baru/diubah.

### 25.4 Berkas diubah/ditambah

- Backend: `config/music.php`, `app/Services/Music/*`, `app/Http/Controllers/PublicMusicController.php`, `app/Http/Controllers/DashboardMusicController.php`, `app/Http/Controllers/Concerns/ServesMusicFiles.php`, `app/Http/Requests/{MusicTrackRequest,StoreMusicTrackRequest,UpdateMusicTrackRequest}.php`, `app/Support/MusicPlayerHost.php`, `app/Providers/AppServiceProvider.php`, `database/migrations/2026_12_28_000001_add_music_permissions.php`, `database/seeders/LevelAccessSeeder.php`, `routes/web.php`.
- Addon/frontend: `addons/music-player/**`, `resources/js/music-admin.jsx`, `resources/js/music-player/source.js`, `resources/css/music-admin.css`, `resources/views/admin/music.blade.php`, `resources/views/partials/music-player.blade.php`, `resources/views/layouts/admin.blade.php`, `resources/views/layouts/public-articles.blade.php`, `resources/views/welcome.blade.php`, `vite.config.js`, `public/build/*`.
- Repo/dokumen/test: `.gitignore`, `data/music/.gitkeep`, `tests/Feature/MusicTest.php`, `tests/Feature/LevelAccessTest.php`, `docs/MUSIC_PLAYER_*.md`, `PROJECT_OVERVIEW.md`, `PROJECT_CONTEXT.md`, `TECHNICAL_DECISIONS.md`, `DEVELOPMENT_LOG.md`, `TODO.md`.
- `.env`, `storage/`, `public/storage`, `public/.user.ini` tidak diubah.

### 25.5 Deploy dan migration pending

- Migration yang belum dijalankan di DB lokal/produksi: `2026_12_17_000001_add_show_soon_to_works_table`, `2026_12_22_000001_create_miscellaneous_apps_table`, dan `2026_12_28_000001_add_music_permissions`. Backup database lebih dulu; jangan pernah `migrate:fresh`.
- Folder `data/music` harus berada di luar `public/`, dapat ditulis user PHP, dan isinya tidak boleh tertimpa saat deploy kode. Sertakan `data/music/.gitkeep` dan `public/build`. Jangan unggah `.env`, `storage/`, `public/storage`, atau `public/.user.ini`.
- Setelah deploy: jalankan `php artisan migrate --force` lalu `php artisan optimize`; uji login Developer/PJ/Member, tambah lagu uji, putar di dashboard dan halaman publik, cek Range audio, lalu hapus lagu uji.
- Tahap berikutnya (belum dikerjakan): implementasi `MusicLibrary` berbasis Supabase, repeat mode, playlist multi-daftar, verifikasi beban multi-admin, transkode audio (keputusan terpisah).

Belum di-deploy.


## 26. Perbaikan dan Penyempurnaan Miscellaneous (30 Desember 2026)

Lokal, belum di-deploy. Melanjutkan modul Miscellaneous dari update 22 Des 2026.

### 26.1 Bug yang diperbaiki

1. **Tabel `miscellaneous_apps` belum ada** (`SQLSTATE[42S02]`): MySQL XAMPP lokal tadinya mati. Backup DB dibuat lebih dulu (`database/backups/pre-migrate-20261230-115830.sql`), lalu `php artisan migrate --force` menjalankan tiga migration pending: `2026_12_17_000001_add_show_soon_to_works_table`, `2026_12_22_000001_create_miscellaneous_apps_table`, dan `2026_12_28_000001_add_music_permissions`.
2. **`98.css` global merusak shell admin** (tombol topbar, scrollbar, dark mode): import `98.css` dihapus. Font `Pixelated MS Sans Serif` disalin ke `resources/css/fonts/`, didefinisikan ulang via `@font-face` lokal, dan seluruh CSS Misc di-scope ke `.misc-app`. Style `.window`/`.window-body` direplikasi ter-scope. `@react95/core/themes/win95.css` hanya menyisakan variabel `:root` dan class `.r95_*`; tidak ada lagi aturan global `body`/`html`.
3. **Kontras dark mode**: heading di luar jendela memakai `var(--ink)` shell admin; teks di dalam window/taskbar/start menu tetap gelap di latar abu-abu Win95.
4. **Vite CSS Misc dipindah ke `<head>`**: `layouts/admin.blade.php` ditambah `@stack('styles')`; blade Misc mem-push `@vite(...)` ke stack tersebut dan `aria-live="polite"` dihapus dari `#misc-app`.

### 26.2 Fitur baru/penyempurnaan

- **Tipe aplikasi + badge**: `static` (HTML), `php` (PHP), `url` (URL), `youtube` (YouTube), `integrated` (Terintegrasi). `serializeApp()` mengirim `type_label`, `launch_url`, `open_url`, `download_url`, `runtime_available`.
- **YouTube**: `kind=youtube` mem-parse URL `watch`, `shorts`, `live`, `embed`, `youtu.be` menjadi ID 11 karakter dan menampilkan embed `https://www.youtube.com/embed/{id}?rel=0`.
- **Terintegrasi**: `kind=integrated` menerima path internal GET yang cocok dengan router; menolak path traversal/query/fragmen, route tidak dikenal, serta `dashboard.miscellaneous.*`, `dashboard.sessions*`, `login`, `logout`, `admin.*`. Ditampilkan dalam iframe `allow-same-origin`.
- **URL deployment**: wajib HTTPS, tanpa kredensial di URL, dan host wajib berbeda dari host dashboard. Iframe URL memakai `allow-same-origin` (host dibatasi beda origin).
- **Unduh**: route `GET miscellaneous/apps/{app}/download` hanya untuk `static` aktif. Satu berkas `index.html` diunduh sebagai `<nama>.html`; multi-berkas dibuat ZIP berisi berkas allowlist (PHP otomatis tidak ikut). PHP/pending/nonaktif 404. Tombol Unduh muncul di jendela dan daftar pengelola.
- **Unggah**: `.htm` didukung dan disimpan sebagai `index.html`. Allowlist MIME diperluas (htm, csv, xml, webmanifest, avif, bmp, eot, wav, ogg, oga, m4a, mov, wasm).
- **Jendela iframe**: drag titlebar (desktop), minimize tanpa mematikan iframe, maximize, fullscreen (Fullscreen API + fallback CSS `position: fixed` 100vw/100dvh; Escape keluar), muat ulang, loading overlay, start menu, taskbar, tombol buka tab baru. Iframe `static` tetap tanpa `allow-same-origin`.
- **CSP**: route konten Misc memakai header `Content-Security-Policy` tegas `MISCELLANEOUS_CONTENT_POLICY` (`sandbox allow-scripts allow-forms allow-popups allow-modals allow-downloads`, `form-action 'self'`, tanpa akses jaringan keluar); route dashboard Misc memakai `frame-src 'self' https:`. Unduhan dan konten memakai `Referrer-Policy: no-referrer`.
- **Sampel**: `resources/js/gbemu.html` disalin ke `storage/app/private/miscellaneous/contoh-gameboy/index.html`; auto-discovery membuat entri `Contoh Gameboy` dan di lokal sudah disetujui/aktif untuk pengujian. Sampel tidak ikut deploy (di luar paket rilis `storage/`).

### 26.3 Verifikasi

- `php -l` bersih untuk `SecurityHeaders.php`, `MiscellaneousController.php`, `MiscellaneousAppCatalog.php`, `routes/web.php`.
- `php artisan test --filter=MiscellaneousTest --no-coverage`: **9 passed (126 assertions)** (6 test lama + 3 test baru: unduh HTML/ZIP vs PHP, validasi URL satu domain/YouTube/terintegrasi, non-Developer dilarang ubah status/hapus).
- `npm run build`: sukses (Vite 7); `public/build/manifest.json` memuat `resources/js/miscellaneous.jsx` (`miscellaneous-*.js/css`, font lokal `ms_sans_serif*`). Tidak ada aturan global `body`/`html` di CSS hasil build.
- Verifikasi browser (Chromium in-app, viewport 566x573, tema gelap): halaman Misc termuat tanpa error JS; entri sampel `Contoh Gameboy` muncul; persetujuan mengaktifkan aplikasi; jendela iframe memuat konten (`loading=false`, sandbox tanpa `allow-same-origin`); tombol fullscreen mengisi viewport (rect 0,0,566x573) dan Escape keluar; start menu berisi aplikasi; unduh mengembalikan 200 `text/html` `attachment; filename=contoh-gameboy.html`; dark mode tetap kontras (heading terang, jendela abu-abu teks gelap), `body` margin 0, tanpa overflow horizontal. Catatan: font Google di dalam sampel diblokir CSP konten (fallback font lokal) dan tidak memengaruhi fungsi.
- Full suite `php artisan test --no-coverage`: **145 passed (1671 assertions)**, 0 gagal, durasi ~183 dtk.

### 26.4 Berkas diubah/ditambah

- `app/Http/Middleware/SecurityHeaders.php`
- `app/Http/Controllers/MiscellaneousController.php`
- `app/Services/MiscellaneousAppCatalog.php`
- `routes/web.php`
- `resources/css/miscellaneous.css`, `resources/css/fonts/ms_sans_serif*.woff*`
- `resources/js/miscellaneous.jsx`
- `resources/views/admin/miscellaneous.blade.php`, `resources/views/layouts/admin.blade.php`
- `tests/Feature/MiscellaneousTest.php`
- `public/build/*` (hasil `npm run build`, gitignored)
- `storage/app/private/miscellaneous/contoh-gameboy/index.html` (sampel lokal, tidak di-commit)
- Dokumentasi: `DEVELOPMENT_LOG.md`, `TODO.md`, `TECHNICAL_DECISIONS.md`, `PROJECT_OVERVIEW.md`, `PROJECT_CONTEXT.md`, `AGENTS.md`

### 26.5 Deploy dan tindak lanjut

- Sertakan `resources/css/fonts/` dan `public/build` dalam paket rilis; jalankan `npm run build` di lingkungan build bila perlu.
- Pastikan ekstensi `zip` PHP tersedia di produksi (upload ZIP dan unduh multi-berkas bergantung `ZipArchive`).
- Jalankan `php artisan migrate --force` setelah backup DB di produksi untuk ketiga migration pending.
- Uji manual di produksi: unggah HTML, setujui, buka jendela, fullscreen, unduh; uji URL HTTPS beda domain, YouTube, path terintegrasi; cek shell admin (terutama dark mode) tidak berubah.
- Runtime PHP terisolasi tetap belum ada; aplikasi PHP tidak dapat diaktifkan/disajikan/diunduh.

## 27. Test regresi gambar fallback publik (31 Desember 2026)

- Test fallback artikel/karya di `tests/Feature/PublicSiteTest.php` kini memastikan `public/images/karya/karya-jn.jpg` benar-benar tersedia, bukan hanya memastikan HTML menunjuk ke path tersebut.
- Test menonaktifkan Vite khusus di skenario ini agar pemeriksaan tidak bergantung pada `public/build` yang tidak tersedia di workspace test.
- Verifikasi: test terpilih menghasilkan 7 assertion; PHP lint bersih. Runner menampilkan warning karena file `.env` tidak tersedia di workspace ini.

## 28. Pemulihan manifest Vite Music Player (31 Desember 2026)

- Gejala: halaman publik menghasilkan `ViteException` karena `addons/music-player/src/host.jsx` tidak ditemukan di `public/build/manifest.json`; source dan entry Vite sebenarnya sudah terdaftar. Build lokal tertinggal dari source setelah penambahan Music Player.
- Perbaikan: jalankan `npm run build`; manifest kini memiliki entry `addons/music-player/src/host.jsx` dan aset player `host-*.js`.
- Verifikasi: build sukses; homepage lokal mengembalikan HTTP 200 dan memuat aset player; `php artisan test tests/Feature/MusicTest.php tests/Feature/PublicSiteTest.php --no-coverage`: **19 passed (253 assertions)**.
- Status: sudah pulih di lokal. Produksi belum diubah; jika mengalami error yang sama, rilis harus menyertakan `public/build` hasil build terbaru.

## 29. Tahap kedua transisi aset beranda (31 Desember 2026)

- Konten hero disembunyikan sejak render pertama melalui `smaga-asset-pending`, lalu tampil dengan opacity 0→1 dan translateY 32→0 selama 800 ms, easing `cubic-bezier(.22,1,.36,1)`.
- Urutan baca hero kini stagger per elemen: label, judul, paragraf, dua CTA, lalu media carousel; jeda 70 ms dengan batas total 600 ms. Reveal dimulai pada 76% fase pembukaan piksel.
- Sebelum layar dibuka, mesin menunggu `img.decode()` dan `document.fonts.ready` dengan batas 1500 ms. Target di bawah layar memakai IntersectionObserver dan hanya dianimasikan sekali; counter/coverflow tetap tanpa animasi ulang, kontainernya yang bergerak.
- Klik tautan Beranda pada route aktif mencegah navigasi ulang tanpa memblokir handler lain, sehingga menu mobile tetap menutup.
- Verifikasi browser Chromium: urutan hero memakai delay 0/70/140/210/280/350 ms, durasi 800 ms, kondisi awal opacity 0/translateY 32 px; target offscreen naik sekali; klik Beranda tidak mengubah `performance.timeOrigin` pada desktop maupun mobile; menu mobile menutup; reduced motion menampilkan konten tanpa animasi. `scrollbar-gutter: stable` tetap dipakai.
- Verifikasi regresi: `php artisan test tests/Feature/PublicSiteTest.php --no-coverage`: **13 passed (145 assertions)**.
- Status: selesai lokal; belum di-deploy.

## 30. Penyempurnaan transisi piksel dan handoff logo (31 Desember 2026)

- Penyebab glitch sebelumnya: halaman lama menganimasikan lalu memudarkan logo sebelum navigasi, sedangkan gate halaman tujuan hanya menggambar latar navy sebelum JavaScript memasang logo baru; jeda parse halaman menampakkan layar kosong. Layer logo SMA3 memakai `clip-path` kanan 40% sehingga angka 3 terpotong. Grid lama menggunakan ukuran/posisi subpiksel, noise acak lebar, dan overlap yang tidak cukup untuk menghindari celah raster.
- Tetap memakai full-page navigation karena artikel memakai layout berbeda dan halaman publik mempunyai konten/skrip khusus. Gate head sekarang menyiapkan SVG logo sebagai data URI dan langsung menampilkan logo utuh di atas latar navy. Mesin piksel memindahkan node logo yang sama ke overlay, sehingga tidak ada mount logo kedua atau jeda layar kosong pada handoff.
- CONFIG transisi disatukan: tutup 750 ms, tahan logo minimum 350 ms (aset siap) / maksimum 1500 ms, buka 750 ms. Sapuan memakai cubic-bezier(.65,0,.35,1); sel memakai easeOutCubic saat muncul dan easeInCubic saat hilang.
- Sel grid seragam 56–96 CSS px (6vw), dibulatkan ke device pixel; noise deterministik 15%, cyan mendahului navy 75 ms setelah melewati skala 0,85, dan setiap kotak overlap agar raster tidak meninggalkan celah. Reveal aset diselaraskan ke 70% pembukaan, 1000 ms, stagger 80 ms dengan batas 700 ms.
- Verifikasi browser lokal: navigasi menu berurutan dan Back/Forward tetap berfungsi; klik menu aktif tidak mengganti `performance.timeOrigin`; klik kedua selama transisi tidak mengganti tujuan pertama; reduced motion melewati overlay piksel dan konten tetap terlihat. Saat handoff, hanya ada satu logo ter-decode (1000×1000); screenshot menunjukkan “SMA3” utuh dan ada jarak sebelum ikon terminal. Pada DPR simulasi 1, 1,25, dan 1,5, raster canvas saat tertutup penuh memiliki 0 piksel transparan dan 0 piksel selain navy.
- Verifikasi regresi: `php artisan test --filter=PublicSiteTest`: **14 passed (157 assertions)**; `npm run build`: sukses.
- Berkas: `pixel-transition.blade.php`, `home-loader-gate.blade.php`, `home-loader.blade.php`, `site-logo-mark.blade.php`, `PublicSiteTest.php`, dan dokumen ini.
- Status: selesai lokal; belum di-deploy.

## 31. Menyelaraskan fade logo dengan pembukaan piksel (31 Desember 2026)

- Pengguna melihat logo masih tertinggal saat halaman tujuan hampir terbuka. Logo overlay sebelumnya statis selama fase buka; sekarang opacity logo bertahan 700 ms lalu turun halus selama 300 ms, tepat sampai durasi sapuan buka berakhir.
- Durasi sapuan tutup dan buka dinaikkan menjadi 1000 ms, dan pop per sel menjadi 180 ms agar ritme lebih tenang tanpa mengubah arah atau ukuran grid. Reduced motion tetap memakai jalur fade pendek tanpa piksel.
- Verifikasi Chromium: animasi CSS logo memiliki delay 700 ms/durasi 300 ms; opacity mulai 1, menurun pada akhir sapuan, lalu 0 ketika overlay nonaktif. Config tutup/buka masing-masing 1000 ms.
- Verifikasi: `php artisan test --filter=PublicSiteTest`: **14 passed (159 assertions)**; `npm run build`: sukses.
- Status: selesai lokal; belum di-deploy.

## 32. Minigame Dashboard dan Easter Egg Typing Challenge (31 Desember 2026)

Lokal, belum di-deploy. Flappy Bird tetap dipertahankan dan ikon melayangnya
sekarang membuka empat pilihan permainan berbentuk lingkaran.

### 32.1 Perubahan

- **Arah visual**: energy 2, rhythm 2, motion 1. Palet biru/cyan mengikuti
  dashboard; lingkaran menjadi pemilih game, kontrol tetap ringkas, dan animasi
  dibatasi ke umpan balik ringan.
- **Chooser dashboard**: Flappy Bird, 2048, Snake, dan Sliding Puzzle dapat
  dipilih dari ikon melayang yang sama. Tombol arah tersedia untuk layar sentuh;
  permainan juga mendukung keyboard. Snake menerima swipe di papan. Flappy Bird
  dan Snake memiliki tombol jeda/lanjut.
- **Typing Challenge**: tidak ditambahkan sebagai pilihan dashboard atau tautan
  publik biasa. Easter egg dibuka dengan tiga klik cepat pada Artikel; klik
  tunggal tetap menuju halaman Artikel. Challenge berlangsung 30 detik dan
  menampilkan WPM serta akurasi hitungan karakter yang diketik, termasuk
  koreksi setelah salah ketik.
- Seluruh permainan berjalan di browser; tidak ada route, tabel, leaderboard,
  penyimpanan skor server, atau dependency baru.
- Menu Artikel di mobile tetap terbuka selama rangkaian klik Easter egg dan
  ditutup ketika challenge dibuka.
- **Aksesibilitas**: fokus keyboard tertahan di dialog permainan/challenge,
  Escape menutup dialog, target tombol sentuh minimum 44 px, hover/active dan
  focus ring memakai kontras yang terukur, serta animasi launcher dihentikan
  pada `prefers-reduced-motion`.

### 32.2 Verifikasi

- `npm run build`: sukses; entry `typing-challenge.js` dan CSS-nya tercatat di
  manifest Vite.
- `GameLauncherTest`: 2 test / 11 assertions lulus. PHPUnit memberi peringatan
  lingkungan karena file `.env` tidak tersedia; test dijalankan dengan
  `APP_KEY` sementara yang hanya berlaku untuk proses test.
- Verifikasi browser lokal: chooser menampilkan empat game; 2048 menerima
  kontrol arah dan dapat dijeda, Snake bergerak dan dapat dijeda, Sliding
  Puzzle memindahkan ubin dengan tombol arah, dan Flappy Bird tetap terbuka
  serta dapat dijeda dari chooser. Escape menutup dialog dan mengembalikan
  fokus ke launcher; Tab/Shift+Tab berputar di dalam dialog.
- Typing Challenge lanjut ke frasa berikutnya, skor akurasi memperhitungkan
  karakter salah yang lalu dikoreksi, tombol tutup berfungsi, dan fokus keyboard
  terkurung di overlay. Klik Artikel biasa tetap menavigasi.
- Viewport 320 px, 390 px, 768 px, dan 1440 px tidak menunjukkan horizontal
  overflow pada chooser/panel yang diperiksa; target kontrol arah berukuran
  minimal 46 x 44 px. Konsol tidak mencatat error JavaScript aplikasi;
  permintaan font Google gagal karena DNS jaringan uji.
- Contrast checker: `#005F8C` / `#EAF8FF` dan `#B42318` / `#FFFFFF` lulus AA.
- Selektor tes tambahan untuk `PublicSiteTest`, `ArticleTest`, dan `AdminTest`
  menemui 7 kegagalan lingkungan karena ekstensi PHP GD tidak terpasang.

### 32.3 Berkas diubah/ditambah

- `resources/views/flappybird.blade.php`
- `resources/views/partials/public-nav.blade.php`
- `resources/views/partials/public-nav-script.blade.php`
- `resources/views/layouts/public-articles.blade.php`
- `resources/views/welcome.blade.php`
- `resources/js/typing-challenge.js`, `resources/css/typing-challenge.css`
- `vite.config.js`, `tests/Feature/GameLauncherTest.php`
- `anti-slop/audit-002-2026-12-31.md` (AFTER audit; 8 findings disetujui dan diperbaiki)
- Build `public/build/*` (hasil `npm run build`) tidak masuk PR karena diabaikan Git; sertakan hasil build terbaru dalam paket rilis.

## 33. Memperbarui manifest Vite Typing Challenge (31 Desember 2026)

- Gejala: Laravel melempar `ViteException` untuk `resources/js/typing-challenge.js` saat membuka beranda. File sumber dan input `vite.config.js` sudah benar; `public/build/manifest.json` lokal masih hasil build lama dan belum memiliki entry tersebut.
- Perbaikan: jalankan kembali `npm run build`; manifest kini berisi entry JS dan CSS Typing Challenge beserta aset hasil hash.
- Verifikasi: homepage HTTP 200; halaman artikel HTTP 200 dan memuat kedua aset `typing-challenge`; `php artisan test --filter=PublicSiteTest`: **14 passed (159 assertions)**.
- Status: pulih di lokal. Karena `public/build` diabaikan Git, jalankan build setelah mengambil perubahan sumber dan sertakan hasil build terbaru pada paket rilis.

## 34. Sinkronisasi fade transisi dan kontur (31 Desember 2026)

- Gejala: logo overlay masih tertinggal ketika layar hampir selesai terbuka; transisi juga belum memiliki kontur seperti loading screen.
- Perbaikan: logo dan kontur kini memakai durasi pembukaan yang sama (1000 ms), easing sapuan yang sama (`cubic-bezier(.65,0,.35,1)`), dan tanpa delay logo. Kontur memakai aset `home-loader-contours.svg`, posisi/mask radial yang mengikuti loading screen, dan berada di atas canvas tetapi di bawah logo.
- Verifikasi Chromium lokal: kontur termuat dengan opacity awal `0.24`; pada titik animasi 500 ms, opacity logo `0.5` dan kontur `0.12`; animasi CSS keduanya berdurasi 1000 ms tanpa delay; overlay menjadi nonaktif setelah pembukaan. Uji memakai halaman publik lokal; browser automation berjalan dalam tab hidden, sehingga currentTime animasi disetel manual untuk memeriksa nilai tengah.
- `php artisan test --filter=PublicSiteTest`: **14 passed (161 assertions)**. `npm run build`: sukses.
- Status: selesai lokal, belum deploy.

## 35. Kontur mengikuti kotak navy dan logo bergerak naik (31 Desember 2026)

- Gejala: kontur terlihat sebelum sapuan navy menutup layar karena sebelumnya dirender sebagai lapisan penuh layar dengan opacity tetap.
- Perbaikan: tekstur kontur kini dimask radial lalu digambar di canvas hanya dalam area kotak navy yang sedang terlihat. Saat membuka, klip kontur mengikuti kotak navy yang sama sehingga tidak mendahului atau tertinggal dari latar. Logo dan tulisan SMAN 3 SURAKARTA masuk dengan opacity 0→1 dan gerak naik 32 px selama 1000 ms memakai easing reveal aset; ketika layar terbuka, logo memudar sambil naik dan selesai bersamaan dengan sapuan.
- Verifikasi Chromium lokal: pada 260 ms sapuan awal belum ada pixel navy maupun kontur; pada 560 ms terdapat navy dan kontur di canvas. Logo masuk memakai `smagaPixelLogoRise` (1000 ms, easing `cubic-bezier(.22,1,.36,1)`); saat membuka, opacity titik tengah 0.5, logo terus naik, lalu overlay berakhir nonaktif dengan opacity 0. DPR 1.25 dan 1.5 menghasilkan backing canvas sesuai dimensi dan 0 pixel transparan setelah sapuan penuh; uji ponsel dan desktop juga memuat aset kontur.
- `php artisan test --filter=PublicSiteTest`: **14 passed (164 assertions)**. Perubahan Blade inline, jadi tidak memerlukan build Vite.
- Status: selesai lokal, belum deploy.

## 36. Sinkronisasi awal logo dengan latar (1 Januari 2027)

- Jeda 300 ms sebelum logo mulai muncul dihapus. Logo dan tagline mulai naik saat transisi latar dimulai, tetap bergerak 32 px selama 1000 ms dengan easing yang sama seperti reveal aset.
- Fase tahan menunggu animasi masuk logo selesai dan aset siap sebelum mulai membuka layar, tetap dibatasi maksimum 1500 ms. Pada fase membuka, logo memudar sambil naik bersama sapuan.
- Verifikasi Chromium lokal dan `PublicSiteTest`: konfigurasi delay `0 ms`, rise `1000 ms`; jalur reduced-motion tidak menjalankan animasi piksel atau logo.
- `php artisan test --filter=PublicSiteTest`: **14 passed (167 assertions)**. `git diff --check`: bersih.
- Status: selesai lokal, belum deploy.

## 37. Menjaga proporsi kontur transisi (1 Januari 2027)

- Gejala: garis kontur saat transisi antarmenu tampak gepeng dan berantakan, terutama saat rasio layar berbeda dari SVG kontur yang persegi.
- Penyebab: tekstur transisi sebelumnya meregangkan SVG langsung ke seluruh dimensi canvas, sedangkan loading screen memakai `object-fit: cover`; karena itu proporsi gambar dan posisi crop berbeda.
- Perbaikan: tekstur kini memakai perhitungan cover tanpa distorsi dan posisi objek yang sama dengan loading screen (desktop 58% 52%, portrait 52% 50%). Kontur tetap dimask di area kotak navy, tanpa mengubah warna, opacity, atau tempo transisi.
- Status: selesai lokal, belum deploy.

## 38. Music Player versi berikutnya: metadata, equalizer, waveform, Media Session, tema ninja (1 Januari 2027)

Lokal, belum di-deploy. Melanjutkan Beta 2.0 (bagian 25) sesuai `docs/MUSIC_PLAYER_NEXT_VERSION_PLAN.md`. Tidak ada migration baru, endpoint backend baru, perubahan `.env`, atau dependency baru.

### 38.1 Fitur

- **Parser metadata opsional** (`addons/music-player/src/core/metadata/`): MP3 ID3v2.2/2.3/2.4 + fallback ID3v1, M4A (`moov/udta/meta/ilst`), OGG Vorbis/Opus comment, dan WAV RIFF INFO/chunk ID3. Hasil `{ ok, reason, format, title, artist, album, lyrics, duration, cover }`; teks dibersihkan, ukuran cover/teks dibatasi, SVG ditolak, dan parser tidak pernah melempar error ke UI. Tidak ada endpoint server; parsing berjalan di browser.
- **Halaman kelola** (`resources/js/music-admin.jsx`): tombol \"Gunakan metadata file\" (mengikuti flag `metadataParser` di `#music-admin-config`), modal pratinjau berisi field yang ditemukan, checkbox per field dengan default hanya field kosong, merge aman saat \"Terapkan metadata\", Batal/Escape tanpa mengubah form, dan cover hasil ekstraksi menjadi `File` kandidat dengan preview + revoke object URL. Memilih file audio tidak auto-mengisi judul/artis/album/cover; durasi tetap terdeteksi otomatis dari browser.
- **Equalizer** (`equalizer.js`, `audio-graph.js`, `audio-engine.js`, controller, UI): 5 band (60/230/910/3600/14000 Hz), 6 preset (`flat`, `bass`, `vocal`, `rock`, `pop`, `custom`), gain -12..+12 dB langkah 0.5 dB, preamp headroom, default nonaktif (`flat`), graph Web Audio lazy dengan satu `MediaElementAudioSourceNode`, bypass flat, preferensi `eqEnabled`/`eqPreset`/`eqBands` tersimpan per area. Bila Web Audio tidak tersedia/gagal, pemutaran tetap memakai `HTMLAudioElement` + `audioNotice`.
- **Waveform** (`waveform.js`, UI): default statis amplitudo nyata (fetch same-origin + `OfflineAudioContext` 11025 Hz, RMS+peak, 60 bar, batas 15 menit, fallback bar sintetis), cache localStorage per area/`updated_at`/versi (maksimal 200 entri, prune LRU, aman `QuotaExceededError`), mode dinamis `AnalyserNode` via `requestAnimationFrame` ~30 fps yang berhenti saat paused/tab tersembunyi, toggle Statis/Dinamis, `waveformMode` tersimpan, dan `prefers-reduced-motion` dihormati.
- **Rich Presence** (`media-session.js`, `presence.js`, `index.jsx`): Media Session metadata/artwork/playback state/position state + action handler (`play`, `pause`, `previoustrack`, `nexttrack`, `seekto`, `seekbackward`, `seekforward`, `stop`), fallback artwork dari `appearance.fallbackArtworkUrl`, cover dashboard via fetch blob URL + revoke saat ganti lagu/destroy, `getNowPlaying()`, event `smaga:music-player-state` (bukan tiap `timeupdate`), dan `destroy()` melepas handler.
- **Tampilan & host**: tema addon diganti ke `ninja` (gelap monokrom, aksen cyan, tipografi monospace, dock miring) menggantikan `liquid-glass`; `MusicPlayerHost` mengirim `theme: ninja`, `fallbackArtworkUrl`, fitur `equalizer`/`waveform`/`mediaSession`, storage key tetap terpisah per area; `config/music.php` menambah flag fitur; `DashboardMusicController` menambah `metadataParser` di config admin. API player naik ke `2.1.0`.

### 38.2 Verifikasi

- `node --test tests/js/music-player.test.mjs`: **12 passed** (parser metadata, equalizer, waveform, presence, Media Session; Node built-in test runner tanpa dependency baru).
- `php artisan test --filter=MusicTest`: **7 passed (122 assertions)** termasuk test konfigurasi host/fitur baru dan mode/flag metadata.
- `php artisan test --filter=LevelAccessTest`: **20 passed (760 assertions)**.
- `php artisan test --filter=PublicSiteTest`: **14 passed (170 assertions)**.
- Full suite `php artisan test --no-coverage`: **149 passed (1739 assertions)**, 0 gagal, durasi ~159,41 dtk.
- `php -l` bersih untuk `app/Support/MusicPlayerHost.php`, `app/Http/Controllers/DashboardMusicController.php`, `config/music.php`, dan `tests/Feature/MusicTest.php`; `php artisan route:clear` dijalankan.
- `npm run build` sukses (Vite 7); `public/build/manifest.json` memuat entry `addons/music-player/src/host.jsx` (`host-*.js`) dan `resources/js/music-admin.jsx` (`music-admin-*.js` + CSS).
- **QA browser fitur baru belum dilakukan**: tombol/modal metadata, equalizer, waveform dinamis, Media Session, dan tampilan `ninja` desktop/390px masih perlu diverifikasi di browser sebelum deploy (lihat `docs/MUSIC_PLAYER_TESTING.md` bagian 4.2). Verifikasi browser Beta 2.0 sebelumnya (bagian 25.3) tetap berlaku untuk fitur lama.

### 38.3 Berkas diubah/ditambah

- Addon: `addons/music-player/src/core/audio-engine.js`, `player-controller.js`, `audio-graph.js` (baru), `equalizer.js` (baru), `waveform.js` (baru), `presence.js` (baru), `media-session.js` (baru), `metadata/` (baru: `index.js`, `text.js`, `detectFormat.js`, `id3.js`, `mp4.js`, `vorbis.js`, `riff.js`), `src/index.jsx`, `src/ui/MusicPlayerApp.jsx`, `src/ui/icons.jsx`, `src/styles.css`.
- Host/backend/frontend: `app/Support/MusicPlayerHost.php`, `app/Http/Controllers/DashboardMusicController.php`, `config/music.php`, `resources/js/music-admin.jsx`, `resources/css/music-admin.css`.
- Test: `tests/js/music-player.test.mjs` (baru), `tests/Feature/MusicTest.php`.
- Dokumentasi: `docs/MUSIC_PLAYER_ARCHITECTURE.md`, `CONFIGURATION.md`, `API.md`, `TESTING.md`, `NEXT_VERSION_PLAN.md`, `PROJECT_CONTEXT.md`, `PROJECT_OVERVIEW.md`, `TECHNICAL_DECISIONS.md`, `DEVELOPMENT_LOG.md`, `TODO.md`, `AGENTS.md`.
- Skill lokal (untracked, bukan bagian aplikasi/rilis): `.agents/skills/design-taste-frontend/`, `.agents/skills/taste-copywriting/`.
- `public/build/*` hasil `npm run build` (gitignored; sertakan dalam paket rilis).
- `.env`, `storage/`, `public/storage`, `public/.user.ini`, migration, dan `data/music` tidak diubah.

### 38.4 Deploy dan tindak lanjut

- Tidak perlu `php artisan migrate`; tidak ada dependency composer/npm baru. Sertakan `addons/music-player/src/core/**` (termasuk folder `metadata/`) dan `public/build` terbaru dalam paket rilis.
- Setelah deploy: lakukan QA browser fitur baru (metadata modal, EQ, waveform statis/dinamis, Media Session, layout `ninja` 390px), lalu bersihkan data uji. Jangan menimpa `.env`, `storage/`, `public/storage`, `public/.user.ini`, atau file audio di `data/music`.

## 39. Music Player: perbaikan cover/dock, layout responsif, animasi anime.js, dan redesign halaman kelola (1 Januari 2027)

Lokal, belum di-deploy. Tidak ada migration, endpoint backend, atau perubahan `.env`/`storage`/`public/storage`/`public/.user.ini`/`data/music`; bergantung pada `animejs` yang sudah tercatat di `package.json`.

### 39.1 Perubahan UI pemutar

- **Cover**: dekorasi cover yang janggal dihapus; cover tampil akurat (`object-fit: cover`) dan memakai `fallbackArtworkUrl` sebelum ikon ketika tidak ada gambar. Dock menampilkan cover kecil + fallback artwork.
- **Layout panel**: panel daftar lagu/lirik/equalizer dapat tampil di samping (`data-layout="side"`) atau di bawah (`data-layout="bottom"`) lewat `.smp-stack` (`.smp-panel-main` + `.smp-panel-aux`). Pilihan `panelLayout` dipersist per area di storage pemutar; layout samping hanya efektif di lebar >= 900px dan otomatis kembali ke bawah di mobile.
- **Mobile compact**: panel memakai stack bawah penuh; dock disembunyikan sementara (`hideDock = compact && panelRendered`) selama panel compact terbuka/animasi tutup agar tidak menimpa daftar lagu, lalu kembali saat panel tertutup.
- **Clamp posisi**: `panelPos`/`dockPos` disimpan sebagai jarak kanan/bawah; modul murni `addons/music-player/src/core/layout.js` meng-clamp ulang tiap render/resize/orientationchange. Perbaikan bug QA: pembacaan viewport memakai `visualViewport.width/height` (dengan fallback `documentElement.clientWidth` lalu `innerWidth`) karena beranda memakai `scrollbar-gutter: stable` sehingga `innerWidth`/`clientWidth` lebih lebar 10px daripada area fixed; selain itu pengukuran ulang dock setelah dock remount (mobile compact -> desktop) dibetulkan agar tidak memakai fallback 280px.
- **Animasi**: transisi panel/tab/dock/notice memakai `animejs` lewat `addons/music-player/src/ui/motion.js` (keyframes CSS lama dihapus). Termasuk animasi pergantian lagu pada dock saat panel minimize, animasi notice, dan transisi konten tab/layout. `prefers-reduced-motion` dihormati (hook melewati animasi; CSS juga menonaktifkan).
- **Host**: `#smaga-music-player-root` memakai `position: fixed; inset: 0; z-index: 2147483002; pointer-events: none` sehingga tetap tampil di atas loading screen (z-index 3000) dan transisi piksel (2147483000/2147483001), di bawah modal admin (2147483050). `home-loader.blade.php` mengecualikan host pemutar dari `lockBackground()`; `index.jsx` menambah API `setPanelLayout`.

### 39.2 Redesign `/dashboard/music`

- `resources/js/music-admin.jsx` dan `resources/css/music-admin.css` ditulis ulang: hero gradien dengan ikon + chip jumlah lagu, 4 kartu statistik (total, tayang website, aktif dashboard, draft), pencarian judul/artis/album, filter status dengan hitungan, daftar kartu responsif (cover, status/penempatan, durasi/urutan/diperbarui, tombol Putar/Edit/Hapus berikon), skeleton/empty/error state, serta modal dengan header sticky, tombol tutup, validasi klien, dan pratinjau metadata yang konsisten. Seluruh logika API/form/metadata tetap sama. Mendukung tema admin terang/gelap dan layar sempit.

### 39.3 Verifikasi

- `node --test tests/js/music-player.test.mjs`: **15 passed** (tambah test normalisasi layout panel/ambang viewport, clamp dock/panel, panel default di atas dock saat resize, dan posisi negatif ditarik ke margin).
- `php artisan test --filter=MusicTest`: **7 passed (122 assertions)**.
- Full suite `php artisan test --no-coverage`: **149 passed (1739 assertions)**, 0 gagal.
- `npm run build` sukses (aset terbaru `host-ThUSH642.js`, `music-admin-BAw_-JPe.js`, `music-admin-CqfZkMW_.css`).
- QA browser lokal (Chromium via tool browser): beranda + `/dashboard/music` — cover/fallback tampil, host di atas loader/transisi, animasi panel/tab/notice/dock berjalan (nilai antara terukur), notice membuka panel, panel compact mobile muat di viewport tanpa menimpa dock, `setPanelLayout` persist per area, iframe desktop 1280x800 layout `side` dua panel berdampingan, drag panel/dock ke batas maksimal tetap di dalam viewport dengan margin >= 8px (`stack left 8`, `dock left 8.07`, `dock bottom 8` saat ditarik ke sudut lain), resize ke 390 lalu kembali memulihkan layout tanpa overflow horizontal; dashboard mobile: pencarian/filter/empty state/modal/validasi dan tema gelap terverifikasi; 0 error konsol. Data uji sementara (`qa.music.temp`, id 38) sudah dihapus dan preferensi localStorage QA dikembalikan ke default.
- Catatan: submit form tambah/edit lewat UI setelah redesign belum dijalankan ulang di QA ini (logika submit tidak diubah; validasi klien kosong dan tampilan modal sudah diuji). Emulasi `prefers-reduced-motion` di browser belum dilakukan; jalur reduced-motion diverifikasi lewat kode hook + CSS.

### 39.4 Berkas diubah/ditambah

- Addon: `addons/music-player/src/core/layout.js` (baru), `src/core/player-controller.js`, `src/ui/motion.js` (baru), `src/ui/MusicPlayerApp.jsx`, `src/index.jsx`, `src/styles.css`.
- Dashboard: `resources/js/music-admin.jsx`, `resources/css/music-admin.css`.
- Host/loader: `resources/views/partials/home-loader.blade.php`.
- Test: `tests/js/music-player.test.mjs`.
- Dokumentasi: `DEVELOPMENT_LOG.md`, `TODO.md`, `docs/MUSIC_PLAYER_TESTING.md`, `AGENTS.md`, `PROJECT_OVERVIEW.md`, `TECHNICAL_DECISIONS.md`.
- `public/build/*` hasil `npm run build` (gitignored; sertakan dalam paket rilis).

## 40. Perbaikan aksesibilitas dan state Pengaturan dashboard (1 Januari 2027)

Lokal, belum di-deploy. Perubahan dibatasi pada temuan audit `anti-slop/audit-003-2027-01-01.md` #1-4; perilaku simpan dan pengelompokan baru (#5-6) tetap ditunda.

- Target sentuh tombol pada halaman Pengaturan menjadi minimal 44 px.
- Tab memakai `role="tab"`/`tabpanel`, status pilihan dan relasi panel yang jelas, navigasi panah/Home/End, serta pemulihan fokus setelah aksi selesai. Fokus terlihat pada tema terang dan gelap.
- Field pengaturan dinamis memiliki label yang terhubung ke input dan keterangan melalui `aria-describedby`.
- Kegagalan pemuatan pengaturan, status pendaftaran, pertanyaan, pendaftar, dan sesi menampilkan pesan serta aksi coba lagi; state kosong tidak dipakai untuk menyamarkan error.
- Tab sesi hanya terlihat untuk Developer; pembatasan route sesi tetap tidak berubah.

### 40.1 Verifikasi

- `php artisan test --filter=AdminSettingsTest --no-coverage`: 2 test, 13 assertion lulus. Lingkungan tidak memiliki `.env`, sehingga test menghasilkan warning; test dijalankan dengan `APP_KEY` sementara.
- `php -l resources/views/admin/settings.blade.php`, `php -l tests/Feature/AdminSettingsTest.php`, `git diff --check`, dan `npm run build` berhasil.
- QA browser lokal: lebar 320, 390, 768, dan 1280 px tanpa overflow; kontrol tab/simpan yang terlihat memenuhi minimum 44 px. Navigasi keyboard panah dan fokus pada tema gelap berfungsi.
- Simulasi kegagalan jaringan menampilkan state error dan retry; retry kembali ke state normal untuk sesi. Pemuatan/pemulihan umum, status pendaftaran, pertanyaan, serta pendaftar juga diuji. Pengaturan umum berhasil disimpan lalu dipulihkan; status pendaftaran dikembalikan ke kondisi semula; pertanyaan uji dibuat lalu dihapus.
- Endpoint sesi menunjukkan data kosong karena driver session lokal `file`, bukan database; pengujian ini tidak mewakili daftar sesi aktif di produksi.
- Menyimpan pertanyaan tipe teks dengan opsi kosong sempat menerima HTTP 422; diperbaiki pada bagian 40.3. Permintaan Google Fonts gagal karena DNS lingkungan QA.

### 40.2 Berkas diubah

- `resources/views/admin/settings.blade.php`
- `tests/Feature/AdminSettingsTest.php`
- `anti-slop/audit-003-2027-01-01.md`
- `TODO.md`
- `DEVELOPMENT_LOG.md`

### 40.3 Perbaikan validasi opsi pertanyaan (2 Januari 2027)

QA menunjukkan endpoint menolak pertanyaan `text`/`textarea` dengan `options: [""]` karena aturan `options.*: required` diterapkan meskipun `normalizeQuestion()` membuang opsi untuk tipe tersebut. Validasi `options` dan `options.*` kini hanya ditambahkan untuk tipe `select`. Pertanyaan tipe lain mengabaikan input opsi yang tidak relevan dan menyimpan `options` sebagai `null`; validasi opsi select tetap aktif.

- Regression test endpoint mencakup create `text` dengan opsi kosong, update menjadi `textarea` dengan opsi kosong, dan penolakan `select` tanpa opsi terisi.
- Test `RecruitmentTest` terkait lulus dengan `APP_KEY` sementara; sintaks PHP bersih. Tidak ada perubahan skema atau data produksi.

Berkas tambahan: `app/Http/Controllers/RecruitmentController.php` dan `tests/Feature/RecruitmentTest.php`.

