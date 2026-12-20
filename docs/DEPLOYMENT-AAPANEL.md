# Panduan Deployment Administrator Smaga di aaPanel

Panduan ini untuk operator yang men-deploy aplikasi ke aaPanel. Langkah-langkah
di dalamnya bukan perubahan otomatis: sesuaikan dengan versi aaPanel, web
server, versi PHP, dan topologi jaringan yang benar-benar digunakan.

> **Penting:** jangan menaruh file proyek di web root yang dapat diakses publik.
> Document root situs wajib menunjuk ke direktori `public` Laravel. Jangan
> memindahkan `public/index.php` ke root proyek.

## 1. Siapkan deployment dan pemulihan

1. Pastikan domain sudah mengarah ke server dan akses aaPanel serta SSH dibatasi
   hanya ke operator tepercaya. Batasi akses panel dengan firewall atau allowlist
   IP jika tersedia.
2. Buat backup **file aplikasi dan database** sebelum upgrade atau migrasi.
   Backup `.env` mengandung rahasia: simpan terenkripsi dan batasi aksesnya.
   Uji proses pemulihan pada lingkungan staging bila memungkinkan.
3. Siapkan direktori proyek, misalnya `/www/wwwroot/admin.example.sch.id`.
   Struktur direktori proyek harus tetap utuh:

   ```text
   /www/wwwroot/admin.example.sch.id/
   ├── app/
   ├── artisan
   ├── bootstrap/
   ├── config/
   ├── public/
   ├── resources/
   ├── storage/
   └── vendor/
   ```

4. Unggah source code tanpa `.env`, `.git`, `node_modules`, atau kredensial lokal.
   Jangan menyalin database produksi ke lingkungan yang tidak berwenang.

Untuk rilis yang sering dilakukan, gunakan direktori rilis terpisah dan alihkan
symlink rilis aktif setelah pemeriksaan berhasil. Terapkan pola ini hanya jika
`.env`, data persisten `storage/`, dan symlink `public/storage` tetap tersedia
dan tertaut benar setelah pergantian rilis. Hindari menimpa kode rilis aktif
secara parsial.

## 2. Buat situs dan document root di aaPanel

1. Buat situs dengan domain yang benar melalui menu **Website**.
2. Pilih web server yang didukung oleh instalasi aaPanel (Nginx atau Apache) dan
   PHP **8.2 atau lebih baru yang masih kompatibel dengan `composer.json`**.
3. Atur document root situs ke:

   ```text
   /www/wwwroot/admin.example.sch.id/public
   ```

   Ganti domain dan path contoh dengan lokasi aktual.
4. Pastikan directory listing nonaktif dan file tersembunyi, termasuk `.env`,
   tidak dapat diakses dari HTTP.
5. Untuk Nginx, gunakan aturan Laravel berikut melalui konfigurasi situs aaPanel.
   Jangan mengganti seluruh virtual host aaPanel dengan contoh ini; pertahankan
   konfigurasi PHP-FPM yang dibuat panel:

   ```nginx
   location / {
       try_files $uri $uri/ /index.php?$query_string;
   }

   location ~ /\.(?!well-known).* {
       deny all;
   }
   ```

   Validasi konfigurasi Nginx dan reload melalui aaPanel setelah mengubah aturan.
   Untuk Apache, aktifkan `mod_rewrite`, izinkan aturan `.htaccess` Laravel pada
   direktori `public`, dan pastikan document root tetap `public`.

## 3. Pasang PHP dan dependensi

Pilih versi PHP-FPM yang sama dengan PHP CLI yang dipakai untuk perintah
deployment. Aplikasi memerlukan platform requirement Composer serta ekstensi
yang dipakai aplikasi, termasuk PDO MySQL, OpenSSL, Mbstring, XML, Fileinfo,
GD, EXIF, dan ZipArchive. Pastikan juga `upload_max_filesize` dan
`post_max_size` tidak menghalangi batas unggahan aplikasi (maksimum 2 MB per
gambar).

Periksa PHP CLI dan requirement proyek sebelum melanjutkan:

```bash
php -v
php -m
composer check-platform-reqs --no-dev
```

Jalankan Composer dari direktori proyek menggunakan PHP yang sama:

```bash
cd /www/wwwroot/admin.example.sch.id
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
```

Jangan memasang dependency development di server produksi. Build aset Vite di
lingkungan build tepercaya yang memiliki Node.js:

```bash
npm ci
npm run build
```

Sertakan hasil `public/build/` pada paket rilis. Tidak perlu mengunggah
`node_modules/` ke server produksi. Pastikan `public/build/manifest.json`
tersedia sebelum membuka aplikasi.

## 4. Siapkan database dan environment

1. Buat database MySQL/MariaDB dan pengguna database khusus aplikasi melalui
   aaPanel. Gunakan password acak yang unik; berikan hanya hak yang diperlukan
   aplikasi pada database tersebut. Jangan membuka port database ke internet
   publik.
2. Buat `.env` di direktori proyek dengan pengelola file/SSH yang tepercaya.
   Jangan commit, kirim lewat kanal publik, atau memasukkannya ke web root.
3. Atur minimal konfigurasi berikut dengan nilai milik deployment:

   ```dotenv
   APP_NAME="Administrator Smaga"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://admin.example.sch.id

   LOG_CHANNEL=daily
   LOG_LEVEL=info
   LOG_DAILY_DAYS=14

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=<nama_database>
   DB_USERNAME=<pengguna_database>
   DB_PASSWORD="<password_database>"

   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=true
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   ```

   Ganti semua nilai contoh. Bila password mengandung tanda kutip atau karakter
   khusus, pastikan format `.env` tetap valid. Jangan menyalin `.env.example`
   tanpa mengisi kredensial dan URL produksi.
4. Buat `APP_KEY` hanya pada instalasi baru yang belum memiliki key:

   ```bash
   php artisan key:generate
   ```

   **Jangan mengganti `APP_KEY` pada instalasi yang sudah berjalan** tanpa
   rencana rotasi dan pengujian: key lama dapat dibutuhkan untuk membaca data
   terenkripsi dan cookie yang sudah ada.
5. Atur pemilik dan izin file menggunakan pengguna/grup PHP-FPM yang benar-benar
   ditampilkan oleh instalasi aaPanel. Source code harus dapat dibaca PHP;
   `storage/` dan `bootstrap/cache/` harus dapat ditulis oleh PHP. Batasi izin
   `.env` hanya untuk pemilik dan grup operasional yang memerlukannya. Jangan
   menggunakan `chmod -R 777` atau mengubah izin seluruh server.

## 5. Jalankan langkah Laravel

Lakukan langkah berikut dari root proyek setelah backup database dan memeriksa
migrasi yang akan diterapkan:

```bash
php artisan migrate --force
php artisan storage:link
php artisan optimize
php artisan about
php artisan schedule:list
```

`storage:link` menghubungkan `public/storage` ke `storage/app/public`, lokasi
berkas publik aplikasi. Pastikan target symlink tidak mengarah keluar ke lokasi
yang tidak disengaja.

Jangan menghapus atau mengosongkan database untuk menyelesaikan kegagalan
migrasi. Hentikan deployment, simpan pesan error, periksa status migrasi dan
backup, lalu pulihkan sesuai prosedur operator. Jalankan ulang `optimize` setelah
mengubah `.env` agar cache konfigurasi mencerminkan nilai yang benar.

## 6. Aktifkan HTTPS, proxy tepercaya, dan cron

1. Pasang sertifikat TLS untuk domain melalui fitur SSL aaPanel dan verifikasi
   bahwa HTTPS bekerja. Aktifkan pengalihan HTTP ke HTTPS setelah sertifikat
   diuji.
2. Pertahankan `APP_DEBUG=false` dan `SESSION_SECURE_COOKIE=true`.
3. Bila TLS berakhir di reverse proxy/CDN, isi `TRUSTED_PROXIES` hanya dengan IP
   atau CIDR proxy yang benar-benar terhubung langsung ke server aplikasi.
   Jangan memakai wildcard (`*`) atau menebak alamat proxy. Pastikan header
   `X-Forwarded-Proto` hanya dipercaya dari proxy tersebut.
4. HSTS aktif secara default untuk environment produksi dan hanya dikirim saat
   request terdeteksi HTTPS. CSP tetap **Report-Only** secara default. Jangan
   mengaktifkan `CSP_ENFORCE=true` sebelum seluruh pelanggaran pada halaman
   nyata ditinjau; kebijakan yang terlalu ketat dapat mematikan skrip atau gaya
   halaman.
5. Di menu **Cron** aaPanel, buat tugas shell yang berjalan setiap menit.
   Gunakan path absolut ke PHP CLI yang versinya sama dengan PHP situs:

   ```bash
   cd /www/wwwroot/admin.example.sch.id && /path/absolut/php artisan schedule:run >> /dev/null 2>&1
   ```

   Ganti path contoh. Pastikan tugas berjalan sebagai pengguna yang dapat
   membaca `.env` dan menulis lokasi yang diperlukan aplikasi. Scheduler
   menjalankan pembersihan sesi anonim kedaluwarsa setiap 15 menit; satu entri
   cron `schedule:run` per menit sudah cukup.

## 7. Pemeriksaan setelah deployment

- Buka halaman publik, `/login`, dan dashboard dengan akun yang sesuai.
- Pastikan upload gambar berhasil dan URL berkas di bawah `/storage/` dapat
  diakses.
- Pastikan HTTP dialihkan ke HTTPS, cookie sesi memiliki flag `Secure`,
  `HttpOnly`, dan `SameSite`, serta header keamanan hadir.
- Pastikan `/up` memberi respons sehat dan halaman error tidak menampilkan
  stack trace atau konfigurasi.
- Pastikan permintaan ke `/.env`, `/vendor/`, `/storage/logs/`, dan file
  konfigurasi tidak menampilkan isi berkas.
- Periksa log aplikasi dan error log situs di aaPanel. Lindungi log; jangan
  mencatat password, token sesi, atau seluruh body permintaan.
- Verifikasi tugas cron berjalan dan `schedule:list` menampilkan
  `sessions:prune-anonymous`.
- Simpan salinan backup sebelum menutup prosedur deployment dan pastikan operator
  mengetahui langkah rollback.

Jika pemeriksaan kritis gagal, hentikan promosi rilis dan ikuti prosedur rollback.
Panduan ini tidak menjalankan perubahan pada server atau database dengan
sendirinya.

## Referensi

- [Laravel 12 deployment](https://laravel.com/docs/12.x/deployment)
- [Laravel 12 task scheduling](https://laravel.com/docs/12.x/scheduling)
- [aaPanel documentation](https://www.aapanel.com/docs/)
