# PROJECT OVERVIEW - Administrator Smaga

Dokumen ini adalah ringkasan project untuk AI/orang berikutnya.

- Lokasi project lokal: `C:\xampp\htdocs\admin`
- URL produksi: `https://administrator.sman3-slo.sch.id/`
- Path produksi (menurut riwayat percakapan): `/www/wwwroot/administrator.sman3-slo.sch.id`
- Document root produksi harus menunjuk ke `public/`
- Tanggal verifikasi source: 5 Desember 2026
- Status verifikasi: seluruh isi di bawah dicek langsung ke source lokal. Klaim tentang kondisi produksi ditandai `[BELUM VERIFIKASI]` karena sesi ini tidak memiliki akses langsung ke server produksi.

Label status yang dipakai di seluruh dokumentasi:

| Label | Arti |
|---|---|
| `[SELESAI]` | Ada di source dan tampak berfungsi; sudah dipakai/diuji setidaknya secara lokal. |
| `[SEBAGIAN]` | Implementasi ada, tetapi masih ada bug, pekerjaan lanjutan, atau belum diverifikasi penuh. |
| `[RENCANA]` | Baru berupa rencana/usulan; belum ada implementasi. |
| `[BELUM VERIFIKASI]` | Informasi berasal dari riwayat percakapan atau asumsi, belum dicek ulang di lingkungan terkait. |

---

## 1. Tujuan project

Project ini adalah **website publik + panel admin (CMS) untuk ekstrakurikuler "Administrator" SMA Negeri 3 Surakarta (Smaga)**.

Tujuan utamanya:

1. Menjadi wajah digital resmi Administrator Smaga: profil, visi-misi, anggota, karya, galeri, FAQ, dan artikel.
2. Menjadi alat kerja pengurus: mengelola anggota, karya, artikel, media, pengumuman, pendaftaran anggota baru, aspirasi anonim, dan log aktivitas.
3. Menyediakan alat media berbasis browser ("Kompres Media") untuk memperkecil gambar/video dan memperjelas ("menjernihkan") gambar/video **tanpa mengunggah berkas ke server**.
4. Menjaga keamanan dan privasi: aspirasi anonim tidak menyimpan identitas/IP pengirim, akses admin dibatasi role/permission, dan header keamanan aktif.

Project ini **bukan** aplikasi multi-sekolah, bukan SaaS, dan bukan platform AI. Fokusnya satu instalasi untuk satu organisasi.

---

## 2. Deskripsi dan fungsi project

### 2.1 Website publik

Dibangun dengan Blade dan CSS kustom (glassmorphism, palet biru/cyan), berbahasa Indonesia.

Halaman publik:

| Halaman | Route | Fungsi |
|---|---|---|
| Beranda | `/` | Hero, statistik, tiga divisi, galeri, sorotan karya, testimoni, blog/artikel, FAQ + form aspirasi. |
| Visi & Misi | `/visi-misi` | Visi, misi, dan pesan Ketua Umum dari database. |
| Anggota | `/anggota` | Daftar anggota dari database, filter divisi, bagan pengurus. |
| FAQ & Aspirasi | `/faq` | FAQ dari database + form aspirasi anonim. |
| Karya | `/karya` | Portofolio karya + artikel terbit, filter divisi/artikel, kartu unggulan, lightbox. |
| Pendaftaran | `/pendaftaran` | Form pendaftaran anggota dengan pertanyaan dinamis dari database. |
| Artikel | `/artikel` | Redirect ke `/karya?filter=artikel`. |
| Detail artikel | `/artikel/{slug}` | Artikel kaya: metadata, daftar isi, share, artikel terkait, navigasi sebelumnya/berikutnya. |
| Sitemap | `/sitemap.xml` | Sitemap XML dinamis (halaman statis + artikel terbit). Tetap dapat diakses saat maintenance. |
| Health check | `/up` | Endpoint kesehatan bawaan Laravel. |

### 2.2 Panel admin

Prefix `/dashboard`, memakai session login dan permission.

| Modul | Fungsi | Status |
|---|---|---|
| Login/logout | Username + password per akun, rate limit, activity log. | `[SELESAI]` |
| Dashboard | Statistik anggota/karya/galeri, aspirasi & pendaftar belum dibaca, grafik aktivitas 30 hari, pencarian. | `[SELESAI]` |
| Miscellaneous | Katalog mini-app privat, unggahan HTML/ZIP/PHP nonaktif, deployment HTTPS, approval Developer, jendela/taskbar bergaya Windows 95/98. | `[SELESAI]` (eksekusi PHP menunggu runtime terisolasi) |
| Anggota | CRUD anggota, foto, bio, fokus gambar, status tampil. | `[SELESAI]` |
| Karya | CRUD karya, kategori/divisi, gambar, fokus + zoom, tautan, visibilitas. | `[SELESAI]` |
| Artikel | CRUD artikel, editor HTML, unggah gambar, impor `.docx`, sanitasi HTML, soft delete. | `[SELESAI]` |
| Media | Unggah/hapus media, filter album/kategori. | `[SELESAI]` |
| Gambar situs | Hero, galeri, sorotan; alt text, fokus X/Y, urutan, visibilitas. | `[SELESAI]` |
| Kompres Media | Kompres gambar, kompres video, Jernih gambar, Jernih video (semua client-side). | `[SELESAI]` (lihat catatan batasan) |
| Visi & Misi | CRUD visi/misi + pesan Ketua Umum. | `[SELESAI]` |
| FAQ & Info | CRUD FAQ dan pengumuman (banner). | `[SELESAI]` |
| Pendaftaran | Status buka/tutup, jadwal, pertanyaan dinamis, daftar pendaftar, baca/hapus. | `[SELESAI]` |
| Aspirasi | Inbox aspirasi anonim, tandai dibaca, hapus, ekspor. | `[SELESAI]` |
| Pengaturan | Pengaturan situs, maintenance publik, status rekrutmen. | `[SELESAI]` |
| Isi Teks Website | Override teks publik via key `website_copy.*`. | `[SELESAI]` |
| Akun & Level | CRUD user, impor/ekspor, reset password. Hanya Developer. | `[SELESAI]` |
| Hak Akses | CRUD role + permission. Hanya Developer. | `[SELESAI]` |
| Backup | Ekspor tabel CSV/JSON dan ZIP semua data. Hanya Developer. | `[SELESAI]` |
| Log | Log aktivitas admin + ekspor. | `[SELESAI]` |
| Sesi | Daftar/revoke sesi login. Hanya Developer. | `[SELESAI]` |
| `/admin/aspirasi` lama | Halaman aspirasi lama dengan HTTP Basic Auth. | `[SELESAI]` (legacy) |

### 2.3 Alat media client-side ("Kompres Media")

Satu halaman: `resources/views/admin/media-compressor.blade.php`.

Empat tab:

1. **Gambar** - kompres gambar di browser, unduh hasil sebagai berkas baru.
2. **Video** - kompres video di browser (MediaRecorder), unduh hasil sebagai berkas baru.
3. **Jernih gambar** - peningkatan exposure/kontras/saturasi/suhu warna/ketajaman, preview sebelum/sesudah.
4. **Jernih video** - peningkatan warna dan ketajaman video, preset + slider, preview, rekam ulang di browser.

Prinsip yang tidak boleh dilanggar:

- **Tidak ada unggahan ke server.** Semua proses berjalan di browser.
- **Berkas asli tidak diubah.** Hasil diunduh sebagai berkas baru dengan suffix `-jernih` (atau suffix kompresi).
- **Bukan AI.** Detail yang hilang tidak bisa diciptakan; hanya dipertegas. Label ini harus tetap jujur di UI.
- **Ketajaman video default 0 (nonaktif).** Pengguna menaikkan sendiri bila perangkat kuat.
- **Panduan klip pendek.** Video diproses real-time, jadi durasi panjang terasa lama dan berat.

### 2.4 Keamanan dan operasional

- Login per akun (bukan password per level), username case-sensitive.
- Role/permission; modul user/role/backup khusus Developer.
- Rate limit login, dashboard, form publik, dan endpoint ekspor.
- Activity log untuk aksi admin; data aspirasi tidak mencatat IP/identitas.
- Sanitasi HTML artikel dengan allowlist.
- Validasi dan re-encode gambar unggahan (JPEG/PNG/WebP, maksimal 4096x4096 dan 16 MP).
- Header keamanan: CSP (Report-Only secara default), HSTS hanya untuk HTTPS, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`.
- Maintenance publik: middleware `PublicMaintenance` mengembalikan 503 + `Retry-After: 60`; sitemap dikecualikan.
- Halaman error kustom 403/404/503.
- Sitemap dinamis + `robots.txt`.
- Backup database lewat menu Backup atau phpMyAdmin (prosedur deploy).

---

## 3. Teknologi dan framework

| Komponen | Versi/ketentuan | Sumber |
|---|---|---|
| PHP | `^8.2` | `composer.json` |
| Laravel | `^12.0` | `composer.json` |
| Laravel Tinker | `^2.10.1` | `composer.json` |
| Pest | `^3.8` + `pest-plugin-laravel ^3.2` | `composer.json` |
| Laravel Pint | `^1.24` | `composer.json` |
| Vite | `^7.0.7` | `package.json` |
| Tailwind CSS | `^4.0.0` + `@tailwindcss/vite` | `package.json` |
| `laravel-vite-plugin` | `^2.0.0` | `package.json` |
| `motion` | `^13.4.0` | `package.json` |
| React95 + 98.css | `@react95/core`, `98.css`, React 19 | `package.json` |
| Axios | `^1.11.0` | `package.json` |
| Database produksi | MySQL/MariaDB | `.env`, `config/database.php`, docs deploy |
| Database test | SQLite `:memory:` | `phpunit.xml` |
| Cache/session/queue | Database (lokal dan produksi) | `.env` |
| Ekstensi PHP yang dipakai | PDO MySQL, GD, EXIF, ZipArchive, Mbstring, XML, Fileinfo, OpenSSL | kode + docs deploy |

Catatan: `composer.json` masih memakai nama paket `laravel/laravel` dan README masih README bawaan Laravel. Ini bukan indikasi bahwa project belum dikustomisasi; kustomisasi ada di `app/`, `routes/`, `resources/views/`, dan `public/`.

---

## 4. Struktur folder penting

```text
app/
  Console/Commands/PruneAnonymousSessions.php   # hapus session anonim kedaluwarsa
  Http/Controllers/                             # 23 controller
  Http/Middleware/                              # AdminBasicAuth, HasPermission,
                                                # PublicMaintenance, RequireDeveloper,
                                                # SecurityHeaders
  Http/Requests/                                # validasi form
  Models/                                       # 22 model Eloquent
  Providers/AppServiceProvider.php              # rate limiter "dashboard"
  Services/ArticleHtmlSanitizer.php             # sanitasi HTML artikel
  Support/                                      # CsvCell, PasswordPolicy,
                                                # PublicImageDerivative, PublicImageUpload,
                                                # SafeUrl
  Traits/LogsActivity.php                       # log aktivitas admin
bootstrap/app.php                               # middleware global + trust proxies
config/                                         # admin, security, trustedproxy, dll.
database/migrations/                            # 43 migration
database/seeders/                               # 10 seeder
docs/DEPLOYMENT-AAPANEL.md                      # panduan deploy
public/
  build/                                        # hasil Vite (saat ini ada)
  images/                                       # aset gambar statis
  favicon.ico, favicon.png                      # favicon lokal
  robots.txt, .htaccess, .user.ini
resources/views/
  welcome.blade.php                             # seluruh halaman publik (satu file besar)
  admin/                                        # 16 view admin
  articles/                                     # index, show, _share
  auth/login.blade.php
  errors/                                       # 403, 404, 503, smaga-layout
  layouts/                                      # admin, public-articles
routes/web.php                                  # seluruh route web
storage/app/public/                             # berkas unggahan (via public/storage)
tests/Feature/                                  # 17 file test feature
```

---

## 5. Peta route utama

### Publik (di dalam middleware `PublicMaintenance`)

- `GET /` -> `home`
- `GET /visi-misi` -> `vision`
- `GET /anggota` -> `members`
- `GET /faq` -> `faq`
- `GET /karya` -> `works`
- `GET /pendaftaran` -> `recruitment`
- `POST /pendaftaran` -> `recruitment.store` (throttle 5/menit)
- `GET /artikel` -> `articles.public.index` (redirect ke karya)
- `GET /artikel/{slug}` -> `articles.public.show`
- `POST /aspirasi` -> `aspirasi.store` (throttle 10/menit, honeypot)

### Di luar maintenance

- `GET /sitemap.xml` -> `sitemap`

### Legacy admin

- `GET /admin/aspirasi` -> `admin.aspirasi.index` (HTTP Basic Auth)
- `PATCH /admin/aspirasi/{aspiration}/read` -> `admin.aspirasi.read`

### Autentikasi

- `GET /login` -> `login` (guest)
- `POST /login` -> `login.attempt` (guest)
- `POST /logout` -> `logout` (auth)

### Dashboard

Semua di prefix `/dashboard`, middleware `auth` + `throttle:dashboard`, lalu permission per route:

- Dashboard: `/dashboard`, `/dashboard/search`, `/dashboard/sessions`
- Miscellaneous: `/dashboard/miscellaneous` (katalog, upload, approval, dan viewer tersandbox)
- Media: `/dashboard/media`, `/dashboard/site-media`, `/dashboard/media-compressor`
- Artikel: `/dashboard/articles` (+ impor docx, unggah gambar)
- Anggota: `/dashboard/members`
- Karya: `/dashboard/works`
- Visi & Misi: `/dashboard/vision` (+ `vision/chair`)
- FAQ: `/dashboard/faqs`
- Pengumuman: `/dashboard/announcements`
- Backup: `/dashboard/backup` (Developer)
- User: `/dashboard/users` (Developer)
- Role: `/dashboard/roles` (Developer)
- Pengaturan: `/dashboard/settings`, `/dashboard/website-text`
- Rekrutmen: `/dashboard/recruitment/*`
- Inbox: `/dashboard/inbox/aspirasi`
- Log: `/dashboard/logs`, `/dashboard/logs-page`

---

## 6. Status project secara ringkas

### Sudah selesai

- Seluruh halaman publik utama.
- Panel admin dan RBAC.
- CRUD konten (anggota, karya, artikel, media, visi/misi, FAQ, pengumuman).
- Rekrutmen dinamis.
- Aspirasi anonim.
- Media compressor + Jernih gambar + Jernih video (client-side).
- Menu Miscellaneous untuk mini-app HTML dan URL HTTPS dalam jendela desktop; PHP lokal tidak dieksekusi tanpa runtime terisolasi.
- SEO dasar: meta, Open Graph, canonical, sitemap, robots.
- Google Search Console sudah terverifikasi dan sitemap berstatus "Sukses" (7 halaman ditemukan) menurut riwayat percakapan. `[BELUM VERIFIKASI]` untuk status terbaru.
- Perbaikan memory limit produksi dan pipeline gambar.
- Halaman maintenance dan error kustom.

### Sedang dikerjakan / belum tuntas

- Login produksi user `arpaa` masih dilaporkan gagal ("Username atau password salah").
- Banyak gambar produksi dilaporkan hilang/rusak.
- Favicon belum muncul di halaman error/maintenance; favicon produksi sempat 0 byte.
- 2 test keamanan gagal secara lokal (penyebab: `APP_URL` HTTPS di `.env`, lihat `TODO.md`).
- Eksekusi PHP mini-app menunggu runtime terisolasi; ZIP belum teruji dengan ekstensi `ZipArchive` di lingkungan ini.

### Direncanakan / belum ada implementasi

- Ide-ide di `TODO.md` bagian "Usulan" berstatus usulan, bukan komitmen.

---

## 7. Batasan yang disengaja (jangan diubah tanpa persetujuan)

1. Media compressor tetap **client-side**, tanpa upload ke server.
2. "Jernih" tetap **bukan AI** dan tidak boleh diklaim sebagai AI.
3. Satu instalasi untuk satu organisasi; tidak ada multi-tenant.
4. Artikel disimpan sebagai HTML tersanitasi, bukan page builder.
5. Favicon dan aset publik memakai file statis di `public/`, bukan pipeline upload.
6. Tampilan desktop yang sudah ada adalah baseline; perubahan mobile tidak boleh menggeser layout desktop.

---

## 8. Dokumen handover lain

- `PROJECT_CONTEXT.md` - latar belakang, kebutuhan user, preferensi, hal yang tidak boleh diubah.
- `DEVELOPMENT_LOG.md` - riwayat perkembangan, fitur selesai, bug dan penyelesaian.
- `TECHNICAL_DECISIONS.md` - arsitektur, alasan teknologi, struktur database, keputusan teknis.
- `TODO.md` - pekerjaan tersisa, bug, prioritas.
- `AGENTS.md` - aturan kerja untuk AI berikutnya.
- `docs/DEPLOYMENT-AAPANEL.md` - panduan deploy produksi.
