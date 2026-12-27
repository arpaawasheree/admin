# Ringkasan Perbaikan Produksi aaPanel

**Tanggal dokumentasi:** 9 Desember 2026  
**Perbaikan produksi diverifikasi:** 8 Desember 2026  
**Lingkungan:** Laravel 12, PHP 8.2, MySQL/MariaDB, aaPanel  
**Domain:** `administrator.sman3-slo.sch.id`

Dokumen ini merangkum gangguan yang dilaporkan, penyebab yang berhasil
diverifikasi, perubahan yang dilakukan, status yang belum selesai, dan langkah
diagnosis untuk mencegah serta menangani kejadian serupa.

## Ringkasan eksekutif

| Area | Penyebab yang ditemukan | Status |
|---|---|---|
| Database publik | Koneksi baca/tulis database produksi berfungsi. Pengiriman aspirasi berhasil menulis ke database. | Terverifikasi |
| Login dashboard | Gagal login bukan bukti koneksi database terputus. Status akun/role/hash belum dapat diperiksa. | Belum terdiagnosis |
| Foto anggota dan karya | `public/storage` bukan symlink yang benar; Cloudflare juga menyajikan cache 404 lama untuk sebagian URL turunan. | Sebagian besar diperbaiki |
| Form aspirasi | Halaman publik tidak menyediakan meta CSRF yang dibutuhkan JavaScript. Request gagal sebelum dikirim. | Diperbaiki dan diuji di produksi |

Password dashboard tidak diubah. Jangan menganggap seluruh masalah dashboard
selesai: login `arpaa` masih perlu diagnosis terpisah. Beberapa gambar memang
belum memiliki file sumber yang tersedia untuk dipulihkan.

## 1. Gejala dan temuan

### 1.1 Dugaan dashboard dan website tidak terhubung ke database

Konten publik dan statistik dapat ditampilkan. Bukti yang lebih kuat diperoleh
setelah perbaikan form: POST aspirasi produksi menerima HTTP 200 dan respons
sukses, sehingga aplikasi berhasil melakukan penulisan ke database produksi.

Dengan bukti ini, koneksi database publik saat uji dinyatakan berfungsi.
Kegagalan login dashboard merupakan masalah autentikasi/akun yang terpisah,
bukan bukti bahwa database tidak tersambung. Penyebab login belum dipastikan;
status akun, role, dan hash password belum diperiksa. Password tidak diubah.

### 1.2 Gambar anggota dan karya tidak tampil

- `public/storage` di produksi sebelumnya merupakan direktori biasa, bukan
  symlink menuju `storage/app/public`.
- Cloudflare pernah menyimpan respons 404 untuk URL aset. URL yang sama dengan
  parameter versi atau langsung ke origin dapat merespons 200.
- Ada aset yang file sumbernya memang tidak tersedia di salinan lokal, sehingga
  memperbaiki symlink atau cache tidak dapat memulihkan aset tersebut.

### 1.3 Form aspirasi gagal

JavaScript form membaca token CSRF dari
`meta[name="csrf-token"]`, tetapi layout publik belum menyediakan elemen meta
tersebut. Akibatnya, handler JavaScript gagal sebelum request POST sampai ke
route `/aspirasi`.

## 2. Perbaikan yang dilakukan

1. Direktori produksi `public/storage` yang lama dipertahankan dengan nama
   `public/storage.legacy-20261208`.
2. `public/storage` dibuat sebagai symlink ke:
   `/www/wwwroot/administrator.sman3-slo.sch.id/storage/app/public`.
   Backup terdahulu `public/storage.backup-20261206` juga tidak dihapus.
3. URL turunan WebP diberi parameter versi berdasarkan fingerprint sumber,
   agar browser/CDN tidak terus menggunakan cache 404 lama.
4. Meta CSRF ditambahkan pada `<head>` halaman publik agar JavaScript dapat
   mengirim token pada request aspirasi.
5. Tidak ada perubahan pada `.env`, `APP_KEY`, data akun, atau password
   dashboard.

Perubahan source lokal terkait:

- `app/Support/PublicImageDerivative.php`
- `resources/views/welcome.blade.php`
- `tests/Feature/PublicSiteTest.php`

## 3. Hasil verifikasi

### Produksi

- Halaman anggota: **25 dari 25** foto termuat.
- Halaman karya: **19 dari 20** gambar termuat.
- Pengiriman aspirasi dari `/faq`: **HTTP 200**, dengan respons sukses.
- Pengujian aspirasi membuktikan penulisan database publik berfungsi.
- Satu pesan diagnostik anonim berhasil tersimpan:
  `UJI ASPIRASI PRODUKSI 2026-12-08 - TOK 01`.
- Pesan diagnostik tersebut belum dapat dibersihkan melalui phpMyAdmin karena
  akses meminta kredensial database terpisah. Hapus secara manual dari inbox
  admin setelah akses tersedia. Jangan hapus aspirasi lain.

### Sisa masalah gambar

- Satu gambar karya **LOGO ADMINISTRATOR ANGKATAN 18** masih 404:
  `storage/works/5dnMCcWxVUwET4aa28QnG140j0nJrRHOm7Df9JQj.png`.
  File sumbernya tidak ditemukan di storage lokal; pulihkan dari backup atau
  unggah ulang file asli melalui dashboard jika tersedia.
- Beberapa gambar galeri statis, termasuk
  `images/activity/documentation.jpg`,
  `images/activity/coding-night.jpg`, dan
  `images/activity/pilketum.jpeg`, masih tidak tersedia di lokal. Pulihkan dari
  arsip sumber atau ganti referensinya dengan aset yang valid setelah disetujui.
- Jangan menghapus backup direktori storage produksi saat mencari atau
  memulihkan file.

### Tes lokal

- `php artisan test --filter=PublicSiteTest`: **9 tes lulus, 73 assertions**.
- Tes aspirasi `aspirasi tersimpan`: **1 tes lulus, 6 assertions**.
- `php -l` untuk `resources/views/welcome.blade.php` dan
  `tests/Feature/PublicSiteTest.php`: bersih.

Tes lokal memverifikasi source dan perilaku aplikasi; tes tersebut bukan
pengganti smoke test produksi.

## 4. Pekerjaan yang masih terbuka

1. Diagnosis login dashboard `arpaa` secara read-only:
   - pastikan username dan database yang dipakai aplikasi;
   - periksa apakah akun ada dan aktif;
   - periksa relasi role dan izin;
   - pastikan password hash tersedia dan uji password yang diberikan pengguna
     tanpa mengubahnya;
   - cek apakah rate limit sedang berlaku;
   - periksa log login tanpa menampilkan password atau hash.
2. Hapus hanya pesan aspirasi uji yang tercatat di bagian 3 dari inbox admin.
3. Pulihkan satu gambar karya dan aset galeri yang masih hilang dari sumber
   asli/backup, lalu verifikasi HTTP 200 dan tampilan halaman.
4. Verifikasi dashboard setelah diagnosis login; pastikan operasi baca/simpan
   yang diperlukan berjalan dan tidak ada error SQL.

## 5. Checklist pencegahan setelah deploy

### Sebelum deploy

- Buat backup database dan pastikan backup berada di luar document root.
- Pastikan paket tidak memuat `.env`, `.env.local-backup`, `storage/`,
  `public/storage`, `public/.user.ini`, atau kredensial.
- Jalankan tes yang relevan dan `php -l` pada file PHP/Blade yang berubah.
- Periksa bahwa aset media penting ada pada sumber deploy atau storage produksi.
- Jangan mengganti `APP_KEY`, menghapus storage, atau menjalankan
  `migrate:fresh`.

### Sesudah deploy

- Cek `/up`, beranda, `/anggota`, `/karya`, `/faq`, `/login`, dan `/sitemap.xml`.
- Login hanya dengan akun yang memang berwenang; jangan reset password sebagai
  langkah diagnosis pertama.
- Pada halaman anggota/karya, periksa beberapa gambar dari awal hingga akhir
  daftar dan pastikan request aset tidak 404.
- Verifikasi symlink produksi:

  ```bash
  ls -ld public/storage
  readlink -f public/storage
  ```

  Target yang diharapkan:
  `/www/wwwroot/administrator.sman3-slo.sch.id/storage/app/public`.
- Pastikan file sumber yang diminta memang ada di `storage/app/public` atau
  `public/images` sebelum menyimpulkan masalah hanya berasal dari CDN.
- Uji pengiriman aspirasi end-to-end di staging atau dengan pesan uji yang
  disetujui, lalu bersihkan hanya data uji yang dibuat.
- Periksa log Laravel dan log web server aaPanel; jangan menyalin `.env`,
  password, token, atau data pribadi ke tiket/chat.

## 6. Prosedur diagnosis bila terulang

### A. Website menampilkan error terkait database

1. Catat URL, waktu, status HTTP, dan pesan yang terlihat. Periksa tab Network
   browser untuk melihat request yang gagal.
2. Bedakan error autentikasi pengguna dari error koneksi database:
   - Pesan “Username atau password salah” mengarah ke autentikasi/akun, tetapi
     perlu pemeriksaan log untuk memastikan.
   - HTTP 500 dengan `SQLSTATE`, `connection refused`, `access denied`, atau
     `Unknown column` mengarah ke koneksi/kredensial/skema database.
3. Dari SSH aaPanel, pemeriksaan aman yang dapat dilakukan:

   ```bash
   cd /www/wwwroot/administrator.sman3-slo.sch.id
   php artisan about
   php artisan migrate:status
   tail -n 100 storage/logs/laravel.log
   ```

   Jangan menampilkan isi `.env`. Jangan menjalankan migrasi destruktif.
4. Untuk gangguan dashboard, cek keberadaan akun, status aktif, role, izin,
   dan rate limit melalui prosedur read-only. Jangan reset password atau
   mengubah akun sebelum penyebab diketahui dan tindakan disetujui.

### B. Gambar menampilkan 404

1. Salin URL gambar yang gagal dan catat status serta response headers di
   Network browser.
2. Pastikan path sumber ada di server dan symlink `public/storage` mengarah ke
   `storage/app/public`.
3. Jika sumber ada dan origin menyajikan file tetapi CDN masih memberikan 404,
   gunakan URL versi baru atau purge cache hanya untuk URL terkait.
4. Jika sumber tidak ada, pulihkan dari backup atau unggah ulang. Cache busting
   tidak dapat memperbaiki file sumber yang hilang.
5. Uji ulang URL melalui domain publik setelah perubahan; jangan hanya
   mengandalkan pemeriksaan di origin.

### C. Form aspirasi gagal

1. Buka DevTools → Console dan Network, lalu kirim pesan uji yang disetujui.
2. Jika tidak ada request POST, periksa error JavaScript dan pastikan halaman
   memiliki `meta[name="csrf-token"]`.
3. Jika ada request, catat status:
   - `419`: periksa token/session CSRF dan cookie;
   - `422`: periksa format/panjang pesan;
   - `429`: throttle aktif;
   - `500` atau `SQLSTATE`: cek log aplikasi dan koneksi database.
4. Jangan menonaktifkan CSRF atau throttle sebagai jalan pintas.
5. Konfirmasi request sukses tanpa menyimpan identitas/IP pengirim; bersihkan
   hanya entri uji yang dibuat.

## 7. Referensi internal

- Status pekerjaan dan item tersisa: `TODO.md`.
- Riwayat perubahan produksi: `DEVELOPMENT_LOG.md`.
- Prosedur deploy: `docs/DEPLOYMENT-AAPANEL.md`.
- Rencana deploy dan verifikasi MySQL: `docs/PLAN-DEPLOY-AAPANEL-MYSQL.md`.

## 8. Pembaruan lokal dari backup deploy 14 Desember 2026

Pada 16 Desember 2026, arsip aplikasi dan dump database 14 Desember digunakan
untuk menyelaraskan lokal:

- **Source:** 222 file source/aset aman memiliki checksum sama. Dua file lokal
  yang lebih baru/lokal (`tests/Feature/PublicSiteTest.php` dan `phpunit.xml`)
  dipertahankan.
- **Database:** database lokal diperbarui dari dump; 37 tabel dan 44 migration
  terverifikasi. Sebelum impor dibuat backup pemulihan lokal di session state.
  `.env` lokal tidak diubah.
- **Build:** `npm run build` berhasil; manifest serta aset CSS/JS sesuai backup.
- **Media:** tiga file produksi yang belum ada ditambahkan tanpa menghapus atau
  menimpa file lokal lainnya. Seluruh 152 file media pada backup kini ada di
  dua lokasi lokal `storage/app/public` dan `public/storage`.
- **Batasan:** `.env` produksi, log, `vendor`, `node_modules`, cache deploy,
  `public/.user.ini`, dan backup lama dalam arsip tidak disalin. `public/storage`
  lokal tetap direktori biasa, bukan symlink. Sumber gambar karya
  `storage/works/5dnMCcWxVUwET4aa28QnG140j0nJrRHOm7Df9JQj.png` dan gambar statis
  `documentation.jpg` serta `coding-night.jpg` tidak ada dalam arsip.
- **Tes:** `PublicSiteTest` lulus 9 tes/73 assertions dan tes aspirasi lulus
  1 tes/6 assertions. Seluruh migration berstatus `Ran`.

