<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://administrator.sman3-slo.sch.id/images/logo-administrator.png" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

<div align="center">
  <h1>Administrator SMAGA</h1>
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

**Administrator SMAGA** adalah website dan platform administrasi digital yang dikembangkan untuk mendukung publikasi informasi, dokumentasi, pengelolaan konten, serta aktivitas internal Administrator SMA Negeri 3 Surakarta.

Proyek ini dikembangkan secara bertahap. Fokus pengembangannya meliputi kemudahan penggunaan, konsistensi antarmuka, pengelolaan data yang lebih terstruktur, keamanan, dan kemudahan pemeliharaan oleh tim developer.

| Informasi | Detail |
|---|---|
| Nama proyek | Administrator SMAGA |
| Organisasi | SMA Negeri 3 Surakarta |
| Website | [administrator.sman3-slo.sch.id](https://administrator.sman3-slo.sch.id/) |
| Status pengembangan | Beta — mengikuti versi yang dirilis pada repository |
| Tipe aplikasi | Website publik dan dashboard administrasi |

> **Catatan:** README ini menjelaskan gambaran proyek dan cara menjalankan aplikasi secara umum. Detail fitur yang benar-benar tersedia harus mengikuti source code dan branch yang sedang digunakan. Fitur yang masih direncanakan diberi label *Planned*.

## Daftar Isi

- [Tentang Proyek](#tentang-proyek)
- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Struktur Direktori](#struktur-direktori)
- [Persyaratan](#persyaratan)
- [Instalasi](#instalasi)
- [Perintah Pengembangan](#perintah-pengembangan)
- [Alur Kerja Git](#alur-kerja-git)
- [Roadmap](#roadmap)
- [Keamanan](#keamanan)
- [Kontribusi](#kontribusi)
- [Lisensi](#lisensi)

---

## Fitur

### Website Publik

Ruang lingkup website publik mencakup halaman informasi dan publikasi organisasi, seperti:

- Beranda dan informasi organisasi.
- Visi dan misi.
- Informasi anggota.
- Artikel atau berita.
- Karya dan dokumentasi.
- Tampilan responsif untuk perangkat desktop maupun mobile.
- Metadata halaman untuk kebutuhan mesin pencari.

### Dashboard Administrasi

Dashboard digunakan untuk mendukung pengelolaan konten dan kebutuhan administrasi. Cakupan pengelolaannya meliputi:

- Dashboard administrasi.
- Pengelolaan anggota.
- Pengelolaan artikel.
- Pengelolaan karya.
- Pengelolaan aspirasi.
- Pengelolaan konten dan media.

### Rencana Pengembangan Beta 2.0

Bagian berikut merupakan **target pengembangan**, bukan pernyataan bahwa semua fitur sudah tersedia pada branch saat ini.

<details>
  <summary><strong>Lihat cakupan pengembangan Beta 2.0</strong></summary>

  | Modul | Rencana fitur |
  |---|---|
  | Utility Center | Color Picker, Color Palette Generator, QR Generator, Link Shortener |
  | Productivity | Notepad, Todo List, Task Management, Reminder |
  | Submission System | Form pengajuan dan proses review |
  | Asset Management | Pencatatan dan pengelolaan inventaris |
  | Content Management | Penyempurnaan pengelolaan konten |
  | System Improvement | Peningkatan keamanan, performa, aksesibilitas, dan UI/UX |

</details>

## Teknologi

Teknologi utama dan komponen pendukung yang digunakan atau menjadi bagian dari pengembangan proyek:

| Teknologi | Kegunaan |
|---|---|
| PHP | Bahasa pemrograman backend |
| Laravel | Framework aplikasi backend |
| MySQL / MariaDB | Database relasional, sesuai konfigurasi aplikasi |
| JavaScript | Interaksi pada sisi frontend |
| HTML5 | Struktur halaman |
| CSS3 | Presentasi dan styling |
| Composer | Manajemen dependency PHP |
| Node.js dan NPM | Manajemen dependency dan proses asset frontend |
| Git dan GitHub | Version control dan kolaborasi |

Komponen Laravel yang dapat digunakan sesuai implementasi aplikasi meliputi Eloquent ORM, Migrations, Form Request Validation, Middleware, Policies, Filesystem, Queue, dan Scheduler.

> Versi PHP, Laravel, Node.js, serta package yang tepat dapat diperiksa pada `composer.json`, `composer.lock`, `package.json`, dan konfigurasi environment. Jangan mengasumsikan versi hanya dari badge atau README.

## Struktur Direktori

Berikut gambaran direktori utama aplikasi Laravel. Struktur aktual dapat berbeda mengikuti implementasi repository.

```text
repository/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   ├── Policies/
│   └── Providers/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── public/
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

## Persyaratan

Sebelum menjalankan proyek, siapkan:

- PHP dengan versi yang memenuhi persyaratan Laravel pada repository.
- Composer.
- Node.js dan NPM, apabila aplikasi menggunakan asset frontend berbasis NPM.
- MySQL atau MariaDB sesuai konfigurasi database.
- Git.

Periksa versi framework dan dependency dari file konfigurasi proyek sebelum memasang atau memperbarui versi perangkat lunak.

## Instalasi

### 1. Clone repository

Ganti alamat berikut dengan URL repository yang sebenarnya.

```bash
git clone https://github.com/USERNAME/REPOSITORY.git
cd REPOSITORY
```

### 2. Pasang dependency

```bash
composer install
```

Jika repository memiliki `package.json`, pasang dependency frontend:

```bash
npm install
```

### 3. Siapkan environment

Salin file contoh environment:

```bash
cp .env.example .env
```

Pada Windows Command Prompt, file juga dapat disalin dengan:

```bat
copy .env.example .env
```

Buat application key:

```bash
php artisan key:generate
```

### 4. Atur database

Buat database lokal, kemudian sesuaikan konfigurasi pada `.env`:

```env
APP_NAME="Administrator SMAGA"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=username_database
DB_PASSWORD=password_database
```

Sesuaikan nama database, username, password, dan jenis database dengan lingkungan lokal. Jangan menggunakan kredensial production.

Jalankan migration:

```bash
php artisan migrate
```

Seeder hanya dijalankan apabila tersedia dan memang ditujukan untuk development:

```bash
php artisan db:seed
```

### 5. Siapkan storage

```bash
php artisan storage:link
```

### 6. Jalankan asset frontend

Untuk mode development:

```bash
npm run dev
```

Untuk membuat asset production:

```bash
npm run build
```

Jalankan perintah NPM sesuai script yang tersedia di `package.json`.

### 7. Jalankan aplikasi

```bash
php artisan serve
```

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000) pada browser.

## Perintah Pengembangan

| Kebutuhan | Perintah |
|---|---|
| Melihat informasi aplikasi | `php artisan about` |
| Melihat daftar route | `php artisan route:list` |
| Melihat status migration | `php artisan migrate:status` |
| Menjalankan test | `php artisan test` |
| Membersihkan cache aplikasi | `php artisan optimize:clear` |
| Menjalankan server lokal | `php artisan serve` |

> Jalankan perintah yang mengubah database hanya pada environment yang tepat. Jangan menjalankan `php artisan migrate:fresh` pada database production karena perintah tersebut menghapus seluruh tabel sebelum membuat ulang skema.

## Alur Kerja Git

Karena repository dapat dikerjakan oleh beberapa developer, setiap developer perlu memastikan source code lokal selaras dengan branch yang menjadi acuan tim.

### Alur sederhana

```text
Update branch kerja
       ↓
Kerjakan perubahan lokal
       ↓
Jalankan test dan pemeriksaan
       ↓
Commit perubahan
       ↓
Push ke repository
       ↓
Review dan integrasi
       ↓
Deploy setelah disetujui
```

Contoh perintah:

```bash
# Pastikan berada pada branch yang benar
git status
git pull origin main

# Setelah perubahan selesai
git add .
git commit -m "feat: describe the change"
git push origin HEAD
```

Untuk fitur besar atau pekerjaan paralel, gunakan branch terpisah. Hindari mengerjakan perubahan berbeda pada branch yang sama tanpa koordinasi.

### Konvensi commit

| Prefix | Penggunaan |
|---|---|
| `feat:` | Menambahkan fitur |
| `fix:` | Memperbaiki bug |
| `refactor:` | Merapikan atau mengubah struktur kode tanpa mengubah tujuan fitur |
| `style:` | Perubahan tampilan atau formatting |
| `docs:` | Mengubah dokumentasi |
| `test:` | Menambah atau memperbaiki test |
| `chore:` | Pemeliharaan dependency atau konfigurasi |

Contoh: `fix: resolve article image upload`.

## Roadmap

Tahapan berikut merupakan gambaran arah pengembangan. Status rilis resmi harus mengikuti tag dan catatan rilis pada repository.

| Versi | Fokus |
|---|---|
| Beta 1.0 | Fondasi website dan fungsi inti |
| Beta 1.1 | Penyempurnaan dan perbaikan bug |
| Beta 2.0 | Pengembangan fitur besar dan peningkatan sistem |
| Beta 2.1+ | Optimasi serta pengembangan lanjutan berdasarkan evaluasi |

<details>
  <summary><strong>Checklist persiapan rilis</strong></summary>

  - [ ] Fitur yang masuk rilis sudah diuji.
  - [ ] Tidak ada kredensial atau data sensitif di repository.
  - [ ] Migration sudah ditinjau dan diuji pada database pengembangan.
  - [ ] Build frontend berhasil.
  - [ ] Dokumentasi perubahan diperbarui.
  - [ ] Backup production tersedia sebelum deployment.
  - [ ] Catatan rilis dan tag versi dibuat.

</details>

## Keamanan

- Jangan commit file `.env` atau kredensial lainnya.
- Jangan menaruh password, token, private key, atau API key di source code.
- Gunakan validasi pada sisi server untuk setiap input.
- Terapkan authentication dan authorization sesuai peran pengguna.
- Periksa tipe MIME, ukuran, dan izin akses file yang diunggah.
- Jangan menampilkan detail exception atau konfigurasi server kepada pengguna umum.
- Lakukan backup database dan file penting sebelum perubahan production.
- Tinjau dependency sebelum melakukan upgrade.

Laporkan potensi kerentanan secara bertanggung jawab kepada maintainer repository dan jangan memublikasikan detail eksploitasi pada issue publik.

## Kontribusi

Kontribusi dilakukan melalui koordinasi dengan tim pengembang.

1. Periksa branch dan perubahan terbaru sebelum mulai bekerja.
2. Pastikan pekerjaan tidak berbenturan dengan perubahan developer lain.
3. Buat branch terpisah untuk fitur atau perbaikan yang cukup besar.
4. Ikuti pola penulisan kode yang sudah digunakan proyek.
5. Jalankan test dan periksa perubahan sebelum commit.
6. Sertakan ringkasan perubahan saat membuat Pull Request.

<details>
  <summary><strong>Contoh format ringkasan Pull Request</strong></summary>

  ```text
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

## Lisensi

Ketentuan penggunaan, modifikasi, dan distribusi source code mengikuti lisensi yang ditetapkan pemilik repository. Tambahkan file `LICENSE` dan ubah bagian ini setelah keputusan lisensi dibuat.

Hingga lisensi resmi ditambahkan, jangan menganggap source code ini sebagai perangkat lunak open-source dengan izin penggunaan tanpa batas.

---

<div align="center">
  <p><strong>Administrator SMAGA</strong></p>

<svg xmlns="http://w3.org" width="600" height="260">
  <style>
    text {
      font-family: "Courier New", Courier, monospace;
      font-size: 13px;
      fill: #2563EB; /* Change to any hex blue */
      white-space: pre;
    }
  </style>
  <text x="10" y="25">
 █████╗ ██████╗ ███╗   ███╗██╗███╗   ██╗            
██╔══██╗██╔══██╗████╗ ████║██║████╗  ██║            
███████║██║  ██║██╔████╔██║██║██╔██╗ ██║            
██╔══██║██║  ██║██║╚██╔╝██║██║██║╚██╗██║            
██║  ██║██████╔╝██║ ╚═╝ ██║██║██║ ╚████║            
╚═╝  ╚═╝╚═════╝ ╚═╝     ╚═╝╚═╝╚═╝  ╚═══╝            
                                                    
        ███████╗███╗   ███╗ █████╗  ██████╗  █████╗ 
        ██╔════╝████╗ ████║██╔══██╗██╔════╝ ██╔══██╗
        ███████╗██╔████╔██║███████║██║  ███╗███████║
        ╚════██║██║╚██╔╝██║██╔══██║██║   ██║██╔══██║
        ███████║██║ ╚═╝ ██║██║  ██║╚██████╔╝██║  ██║
        ╚══════╝╚═╝     ╚═╝╚═╝  ╚═╝ ╚═════╝ ╚═╝  ╚═╝
                                                    
  ──●────●────●────●────●────●──
  #ADMIN WANI
  </text>
</svg>
  <sub>Developed for SMA Negeri 3 Surakarta.</sub>
</div>
