
  <p align="center"><a href="https://administrator.sman3-slo.sch.id/" target="_blank" rel="noopener"><img src="./public/images/Sprite-0001 (1).gif" width="400" alt="Administrator Smaga"></a></p>
<div align="center">
  <p align="center"><a href="https://administrator.sman3-slo.sch.id/" target="_blank" rel="noopener"><img src="./data/gif.gif" width="400" alt="Administrator Smaga"></a></p>

  <p><strong>Website Resmi dan Platform Administrasi Digital SMA Negeri 3 Surakarta</strong></p>
  <p>
    <a href="https://administrator.sman3-slo.sch.id/">Website</a>
    ·
    <a href="#fitur">Fitur</a>
    ·
    <a href="#instalasi">Instalasi</a>
    ·
    <a href="#kontribusi">Kontribusi</a>
  </p>

  <p>
    <img src="https://img.shields.io/badge/PHP-Backend-777BB4?logo=php&logoColor=white" alt="PHP Backend">
    <img src="https://img.shields.io/badge/Laravel-Framework-FF2D20?logo=laravel&logoColor=white" alt="Laravel Framework">
    <img src="https://img.shields.io/badge/Status-Beta-64748b" alt="Project status Beta">
    <img src="https://img.shields.io/badge/Responsive-Yes-2563eb" alt="Responsive website">
  </p>
</div>

---

## Tentang Proyek

**Administrator SMAGA** merupakan website publik sekaligus panel administrasi digital untuk ekstrakurikuler Administrator SMA Negeri 3 Surakarta. Aplikasi ini menjadi pusat informasi organisasi dan membantu pengurus mengelola konten, dokumentasi, keanggotaan, rekrutmen, aspirasi, serta kebutuhan operasional internal.

Aplikasi dikembangkan sebagai **satu instalasi untuk satu organisasi**. Fokus utamanya adalah pengalaman pengguna yang konsisten, pengelolaan data yang terstruktur, kontrol akses, keamanan, dan kemudahan pemeliharaan.

| Informasi | Detail |
|---|---|
| Nama | Administrator SMAGA |
| Organisasi | Administrator — SMA Negeri 3 Surakarta |
| Website | [administrator.sman3-slo.sch.id](https://administrator.sman3-slo.sch.id/) |
| Repository | [arpaawasheree/admin](https://github.com/arpaawasheree/admin) |
| Jenis aplikasi | Website publik dan dashboard CMS |
| Status | Beta; lihat branch dan riwayat rilis repository |
| Bahasa antarmuka | Bahasa Indonesia |

> **Ruang lingkup dokumentasi:** fitur yang disebut sebagai tersedia merujuk pada implementasi di source code yang diperiksa. Kondisi server produksi, kredensial, dan konfigurasi aktual harus diverifikasi secara terpisah.

## Daftar Isi

- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Arsitektur Singkat](#arsitektur-singkat)
- [Struktur Proyek](#struktur-proyek)
- [Persyaratan](#persyaratan)
- [Instalasi Lokal](#instalasi-lokal)
- [Perintah Pengembangan](#perintah-pengembangan)
- [Pengujian](#pengujian)
- [Deployment](#deployment)
- [Keamanan dan Privasi](#keamanan-dan-privasi)
- [Status Pengembangan](#status-pengembangan)
- [Kontribusi](#kontribusi)
- [Dokumentasi Internal](#dokumentasi-internal)
- [Lisensi](#lisensi)

---

## Fitur

### Website Publik

- **Beranda** — ringkasan organisasi, statistik, divisi, galeri, karya unggulan, artikel, testimoni, FAQ, dan formulir aspirasi.
- **Visi & Misi** — menampilkan visi, misi, dan pesan Ketua Umum dari database.
- **Anggota** — daftar anggota, filter divisi, dan bagan kepengurusan.
- **Karya** — portofolio karya dan artikel terbit, filter konten, kartu unggulan, serta lightbox.
- **Artikel** — halaman detail artikel dengan metadata, daftar isi, tautan berbagi, artikel terkait, dan navigasi artikel.
- **FAQ** — pertanyaan umum yang dikelola melalui dashboard.
- **Pendaftaran** — formulir rekrutmen dengan pertanyaan dinamis dan status pendaftaran yang dapat diatur.
- **Aspirasi anonim** — formulir aspirasi publik dengan perlindungan spam.
- **Sitemap dan SEO dasar** — sitemap XML dinamis, `robots.txt`, canonical, Open Graph, dan metadata halaman.
- **Halaman sistem** — health check Laravel serta halaman error dan maintenance khusus.

### Dashboard Administrasi

| Modul | Cakupan |
|---|---|
| Dashboard | Statistik, aktivitas, item belum dibaca, dan pencarian |
| Anggota | Tambah, ubah, hapus, foto, bio, divisi, dan visibilitas |
| Karya | CRUD karya, kategori/divisi, gambar, tautan, fokus gambar, dan visibilitas |
| Artikel | Pengelolaan artikel melalui Article Studio, editor HTML, impor DOCX, unggah gambar, dan status publikasi |
| Media | Pengelolaan album dan media |
| Media situs | Pengelolaan hero, galeri, dan sorotan termasuk alt text serta posisi fokus |
| Kompres Media | Kompres gambar/video dan penyesuaian gambar/video di browser |
| Visi & Misi | Pengelolaan visi, misi, dan pesan Ketua Umum |
| FAQ & Pengumuman | Pengelolaan FAQ dan banner pengumuman |
| Rekrutmen | Status pendaftaran, pertanyaan dinamis, dan data pendaftar |
| Inbox Aspirasi | Membaca, mengelola, dan mengekspor aspirasi |
| Pengaturan | Pengaturan situs, maintenance publik, dan teks website |
| Miscellaneous | Katalog mini-app privat dan viewer aplikasi web |
| Akun & Hak Akses | Pengelolaan akun, role, dan permission khusus Developer |
| Backup | Ekspor data CSV/JSON dan arsip ZIP khusus Developer |
| Log Aktivitas | Riwayat aktivitas administrator |
| Sesi | Pemantauan dan pencabutan sesi login |

### Kompres Media

Fitur Kompres Media berjalan di sisi browser (*client-side*) dan memiliki empat alat:

1. **Kompres gambar** — memproses gambar dan mengunduh hasil sebagai file baru.
2. **Kompres video** — menggunakan kemampuan perekaman media browser untuk menghasilkan file baru.
3. **Jernih gambar** — pengaturan exposure, kontras, saturasi, suhu warna, dan ketajaman.
4. **Jernih video** — penyesuaian warna dan ketajaman dengan preview serta preset.

> Pemrosesan Kompres Media tidak mengunggah file ke server dan tidak mengubah file asli. Fitur “Jernih” merupakan penyesuaian visual, bukan pemrosesan AI dan tidak dapat mengembalikan detail yang memang sudah hilang. Kinerja pemrosesan video bergantung pada browser dan perangkat.

### Mini-app Miscellaneous

Dashboard menyediakan katalog mini-app privat. Aplikasi HTML dan URL HTTPS dapat dibuka melalui antarmuka jendela. Unggahan PHP tidak dieksekusi oleh aplikasi; eksekusi PHP mini-app memerlukan runtime terisolasi dan tidak boleh diaktifkan tanpa desain serta pengujian keamanan tersendiri.

---

## Teknologi

Versi berikut diambil dari manifest dependency repository (`composer.json` dan `package.json`), bukan perkiraan.

### Backend

| Teknologi | Versi / constraint | Peran |
|---|---:|---|
| PHP | `^8.2` | Bahasa backend |
| Laravel | `^12.0` | Framework aplikasi |
| Laravel Tinker | `^2.10.1` | REPL Laravel |
| Eloquent ORM | Laravel 12 | Akses database |
| MySQL / MariaDB | Mengikuti konfigurasi deployment | Database utama |
| Pest | `^3.8` | Pengujian |
| Laravel Pint | `^1.24` | Code style PHP |

### Frontend dan Build

| Teknologi | Versi / constraint | Peran |
|---|---:|---|
| React | `19.2.0` | UI interaktif untuk modul tertentu |
| React DOM | `19.2.0` | Rendering React |
| Vite | `^7.0.7` | Development server dan asset build |
| Tailwind CSS | `^4.0.0` | Utility-first CSS |
| `@tailwindcss/vite` | `^4.0.0` | Integrasi Tailwind dengan Vite |
| `laravel-vite-plugin` | `^2.0.0` | Integrasi Laravel dan Vite |
| Motion | `^13.4.0` | Animasi antarmuka |
| Anime.js | `^5.1.0` | Animasi |
| React95 | `10.4.11` | Komponen antarmuka bergaya desktop klasik |
| 98.css | `0.1.21` | Styling bergaya Windows 98 |
| Axios | `^1.11.0` | HTTP client |

### Infrastruktur dan tooling

- **Composer** — dependency manager PHP.
- **NPM** — dependency manager frontend.
- **Git dan GitHub** — version control dan kolaborasi.
- **SQLite in-memory** — database untuk pengujian, sesuai `phpunit.xml`.
- **MySQL/MariaDB** — database aplikasi pada konfigurasi deployment.
- **Laravel Filesystem** — penyimpanan file aplikasi.

> Repository juga menggunakan Blade untuk rendering halaman publik dan dashboard. React digunakan pada modul interaktif tertentu; aplikasi bukan SPA React sepenuhnya.

## Arsitektur Singkat

Aplikasi menggunakan arsitektur monolitik Laravel dengan rendering Blade dan komponen frontend interaktif seperlunya.

```text
Browser
  │
  ├── Website publik (Blade)
  │
  └── Dashboard (Blade + JavaScript/React pada modul tertentu)
          │
          ▼
      Laravel Routes
          │
          ▼
   Middleware & Permission
          │
          ▼
      Controllers
          │
          ├── Form Request / Validation
          ├── Services / Support
          └── Eloquent Models
                  │
                  ▼
           MySQL / MariaDB

File upload ── Laravel Filesystem ── storage/app/public
```

Prinsip arsitektur penting:

- Autentikasi menggunakan akun individual.
- Otorisasi dashboard menggunakan role dan permission.
- Aksi admin dicatat melalui activity log.
- Validasi dilakukan di backend, bukan hanya melalui browser.
- Artikel disimpan sebagai HTML yang disanitasi.
- File gambar diproses melalui pipeline validasi dan re-encode.
- Kompres Media tetap berjalan di browser dan tidak mengirim file ke server.

## Struktur Proyek

```text
.
├── app/
│   ├── Console/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   ├── Providers/
│   ├── Services/
│   ├── Support/
│   └── Traits/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docs/
│   ├── ANALISIS-PASCA-HANDOVER-2026-12-16.md
│   └── DEPLOYMENT-AAPANEL.md
├── public/
│   ├── build/
│   └── images/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
├── storage/
├── tests/
├── .env.example
├── artisan
├── composer.json
├── package.json
└── README.md
```

### Route utama

| Area | Route | Keterangan |
|---|---|---|
| Beranda | `/` | Halaman utama |
| Visi & Misi | `/visi-misi` | Informasi organisasi |
| Anggota | `/anggota` | Daftar anggota |
| FAQ | `/faq` | FAQ dan aspirasi |
| Karya | `/karya` | Karya dan publikasi |
| Artikel | `/artikel/{slug}` | Detail artikel |
| Pendaftaran | `/pendaftaran` | Form rekrutmen |
| Login | `/login` | Autentikasi dashboard |
| Dashboard | `/dashboard` | Panel administrasi |
| Sitemap | `/sitemap.xml` | Sitemap dinamis |
| Health check | `/up` | Endpoint kesehatan Laravel |

Dashboard berada di bawah prefix `/dashboard` dan dilindungi middleware autentikasi, rate limit, serta permission sesuai modul. Akses pengelolaan akun, role, dan backup dibatasi untuk Developer.

---

## Persyaratan

Pastikan perangkat pengembangan memenuhi kebutuhan berikut:

- PHP **8.2 atau lebih baru**, dengan ekstensi yang dibutuhkan aplikasi.
- Composer.
- Node.js dan NPM.
- MySQL atau MariaDB untuk menjalankan aplikasi secara lokal.
- Git.
- Ekstensi PHP yang digunakan aplikasi, antara lain PDO MySQL, OpenSSL, Mbstring, XML, Fileinfo, GD, EXIF, dan ZipArchive.

Periksa kompatibilitas lingkungan sebelum instalasi:

```bash
php -v
php -m
composer --version
node --version
npm --version
```

## Instalasi Lokal

### 1. Clone repository

```bash
git clone https://github.com/arpaawasheree/admin.git
cd admin
```

### 2. Install dependency

```bash
composer install
npm install
```

### 3. Siapkan environment

Linux/macOS/Git Bash:

```bash
cp .env.example .env
```

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Buat application key:

```bash
php artisan key:generate
```

### 4. Konfigurasi database

Buat database lokal, lalu sesuaikan nilai berikut pada `.env`:

```dotenv
APP_NAME="Administrator Smaga"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=administrator_smaga_local
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Gunakan kredensial database lokal milik sendiri. Jangan menyalin kredensial production ke file atau lingkungan yang dibagikan.

### 5. Jalankan migration

```bash
php artisan migrate
```

Seeder hanya dijalankan jika memang diperlukan untuk lingkungan lokal dan isi seeder telah diperiksa:

```bash
php artisan db:seed
```

### 6. Hubungkan public storage

```bash
php artisan storage:link
```

### 7. Jalankan aplikasi

```bash
composer run dev
```

Perintah tersebut menjalankan server Laravel, queue listener, dan Vite secara bersamaan sesuai script di `composer.json`.

Aplikasi lokal umumnya tersedia di:

```text
http://127.0.0.1:8000
```

Untuk menjalankan proses secara terpisah:

```bash
php artisan serve
```

Terminal lain:

```bash
npm run dev
```

---

## Perintah Pengembangan

| Perintah | Fungsi |
|---|---|
| `composer run dev` | Menjalankan server, queue listener, dan Vite |
| `php artisan serve` | Menjalankan server development Laravel |
| `npm run dev` | Menjalankan Vite development server |
| `npm run build` | Build asset frontend |
| `php artisan migrate` | Menjalankan migration |
| `php artisan migrate:status` | Melihat status migration |
| `php artisan storage:link` | Membuat symbolic link storage publik |
| `php artisan optimize:clear` | Membersihkan cache optimasi Laravel |
| `php artisan test` | Menjalankan test suite |
| `vendor/bin/pint` | Memeriksa/memformat gaya kode PHP |

## Pengujian

Jalankan test suite dengan:

```bash
php artisan test
```

Atau:

```bash
composer test
```

Pengujian menggunakan Pest dan konfigurasi database test pada `phpunit.xml`. Pastikan test berjalan di lingkungan terpisah dan tidak menunjuk ke database production.

Sebelum mengirim perubahan, lakukan pemeriksaan yang relevan:

```bash
php artisan optimize:clear
php artisan test
npm run build
```

Hasil test dan build harus dicatat berdasarkan eksekusi terbaru. Jangan menganggap seluruh test lulus hanya karena perintah tersedia.

---

## Deployment

Panduan deployment terpisah tersedia di:

[`docs/DEPLOYMENT-AAPANEL.md`](./docs/DEPLOYMENT-AAPANEL.md)

Ringkasan prinsip deployment:

1. Buat backup file aplikasi dan database sebelum rilis.
2. Gunakan PHP CLI dan PHP-FPM yang kompatibel dengan dependency aplikasi.
3. Pastikan **document root mengarah ke direktori `public/` Laravel**.
4. Jangan mengunggah `.env`, `vendor/` development, `node_modules/`, atau kredensial ke area publik.
5. Install dependency production:

   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
   ```

6. Build asset di lingkungan build:

   ```bash
   npm ci
   npm run build
   ```

7. Pastikan hasil `public/build/` ikut dalam paket rilis.
8. Periksa `.env`, permission `storage/` dan `bootstrap/cache/`, serta koneksi database.
9. Jalankan migration setelah backup dan pemeriksaan perubahan:

   ```bash
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   ```

10. Verifikasi halaman publik, login, dashboard, upload media, HTTPS, log, dan scheduler setelah rilis.

> Jangan menjalankan `migrate:fresh`, menghapus database, mengganti `APP_KEY` instalasi aktif, atau menggunakan `chmod -R 777` sebagai langkah pemulihan deployment.

---

## Keamanan dan Privasi

Beberapa prinsip keamanan yang diterapkan pada aplikasi:

- Login per akun dengan pembatasan percobaan login.
- Role dan permission untuk membatasi akses dashboard.
- Modul akun, role, dan backup dibatasi untuk Developer.
- Rate limiting pada endpoint penting, termasuk formulir publik.
- Activity log untuk aktivitas administrator.
- Aspirasi publik dirancang anonim dan tidak menyimpan IP/identitas pengirim.
- Sanitasi HTML artikel menggunakan allowlist.
- Validasi serta re-encode gambar unggahan.
- Security headers, termasuk proteksi frame, MIME sniffing, referrer, dan permissions policy.
- HSTS untuk HTTPS pada environment production.
- Content Security Policy berada pada mode Report-Only secara default sampai seluruh kebutuhan halaman diverifikasi.
- File privat dan konfigurasi environment tidak boleh dapat diakses melalui web.

**Panduan pelaporan masalah keamanan:** jangan publikasikan kredensial, token, data pribadi, atau detail eksploitasi pada issue publik. Hubungi maintainer repository secara privat.

## Status Pengembangan

Repository berada pada fase Beta dan dikembangkan bertahap. Berikut pemisahan antara implementasi yang ditemukan pada source dan arah pengembangan berikutnya.

### Implementasi yang sudah tersedia di source

- Website publik dan halaman informasi organisasi.
- Dashboard CMS dengan autentikasi dan permission.
- Pengelolaan anggota, karya, artikel, media, visi-misi, FAQ, dan pengumuman.
- Rekrutmen dengan pertanyaan dinamis.
- Aspirasi anonim dan inbox admin.
- Kompres Media client-side.
- Pengaturan situs, teks website, activity log, backup, dan sesi.
- Katalog mini-app Miscellaneous.

### Arah pengembangan Beta 2.0

Rencana berikut merupakan backlog/arah pengembangan, bukan klaim bahwa semua modul sudah selesai:

- Penyempurnaan Utility Center dan alat bantu berbasis browser.
- Fitur produktivitas seperti catatan, task, dan reminder.
- Submission system dengan alur pengajuan dan review.
- Asset/inventory management.
- Penyempurnaan modularitas backend dan pengalaman dashboard.
- Peningkatan kualitas UI/UX, aksesibilitas, performa, dan keamanan.

Status rinci pekerjaan, bug, serta prioritas sebaiknya dicatat pada dokumen backlog dan issue repository agar README tetap menjadi pengantar proyek, bukan log perubahan harian.

---

## Kontribusi

Kontribusi dapat dilakukan melalui branch terpisah dan Pull Request.

Alur yang disarankan:

```bash
git switch main
git pull origin main
git switch -c feat/nama-fitur

# lakukan perubahan
git add .
git commit -m "feat: deskripsi perubahan"
git push -u origin feat/nama-fitur
```

Buat Pull Request ke branch utama setelah perubahan siap ditinjau.

### Konvensi commit

| Prefix | Penggunaan |
|---|---|
| `feat:` | Fitur baru |
| `fix:` | Perbaikan bug |
| `refactor:` | Perubahan struktur tanpa mengubah perilaku |
| `docs:` | Dokumentasi |
| `style:` | Format atau styling tanpa perubahan logika |
| `test:` | Penambahan atau perubahan test |
| `chore:` | Pemeliharaan dependency/tooling |

### Checklist sebelum Pull Request

- [ ] Perubahan sesuai ruang lingkup issue atau kesepakatan tim.
- [ ] Validasi dan authorization backend sudah diperiksa.
- [ ] Tidak menyertakan `.env`, kredensial, token, atau data production.
- [ ] Test yang relevan sudah dijalankan.
- [ ] `npm run build` berhasil jika asset frontend berubah.
- [ ] Tampilan desktop dan mobile sudah diperiksa jika UI berubah.
- [ ] Dokumentasi diperbarui jika perilaku atau setup aplikasi berubah.

---
Kontribusi
Kontribusi dilakukan melalui koordinasi dengan tim pengembang.
1. Periksa branch dan perubahan terbaru sebelum mulai bekerja.
2. Pastikan pekerjaan tidak berbenturan dengan perubahan developer lain.
3. Buat branch terpisah untuk fitur atau perbaikan yang cukup besar.
4. Ikuti pola penulisan kode yang sudah digunakan proyek.
5. Jalankan test dan periksa perubahan sebelum commit.
6. Sertakan ringkasan perubahan saat membuat Pull Request.
<details>
  <summary><strong>Contoh format ringkasan Pull Request</strong></summary>
    
    
```
## Ringkasan
Jelaskan perubahan yang dibuat.

## Jenis perubahan
- [ ] Feature
- [ ] Bug fix
- [ ] Refactor
- [ ] Documentation

## Pengujian
Jelaskan test atau pemeriksaan yang sudah dijalankan.

## Catatan tambahan
Tambahkan informasi yang perlu diketahui reviewer.
```
</details>

## Dokumentasi Internal

Dokumen berikut tersedia di repository untuk kebutuhan pengembangan dan pemeliharaan.

| Dokumen | Isi |
|---|---|
| [`PROJECT_OVERVIEW.md`](./PROJECT_OVERVIEW.md) | Tujuan, fitur, route, dan status implementasi |
| [`PROJECT_CONTEXT.md`](./PROJECT_CONTEXT.md) | Latar belakang, kebutuhan, preferensi, dan batasan |
| [`DEVELOPMENT_LOG.md`](./DEVELOPMENT_LOG.md) | Riwayat pengembangan dan verifikasi |
| [`TECHNICAL_DECISIONS.md`](./TECHNICAL_DECISIONS.md) | Arsitektur dan keputusan teknis |
| [`TODO.md`](./TODO.md) | Backlog, bug, prioritas, dan checklist rilis |
| [`AGENTS.md`](./AGENTS.md) | Panduan kerja untuk agen pengembangan |
| [`docs/DEPLOYMENT-AAPANEL.md`](./docs/DEPLOYMENT-AAPANEL.md) | Panduan deployment aaPanel |
| [`docs/ANALISIS-PASCA-HANDOVER-2026-12-16.md`](./docs/ANALISIS-PASCA-HANDOVER-2026-12-16.md) | Analisis pasca-handover |

README ini ditujukan sebagai titik masuk bagi developer baru. Untuk keputusan implementasi dan kondisi terbaru yang lebih rinci, rujuk dokumen terkait di atas.

## NOTE dari penganggung jawab
  <img src="[https://img.shields.io/badge/Status-Beta-64748b](https://media1.tenor.com/m/RmSSkBDgcmcAAAAC/umamusume-happy.gif)" alt="idk man">

  - Gimana kalau full release pas hari pertama kita masuk kelas 12?

---

<div align="center">
  <sub>Administrator SMAGA · SMA Negeri 3 Surakarta</sub>
</div>


