# Rencana & TODO Deploy aaPanel + Status SQLite → MySQL

Dokumen ini adalah **persiapan, rencana, dan checklist** untuk men-deploy
Administrator Smaga ke aaPanel. Prosedur teknis rinci tetap ada di
`docs/DEPLOYMENT-AAPANEL.md`; dokumen ini fokus pada urutan kerja, keputusan,
dan daftar periksa yang bisa dicentang.

Tanggal: 7 Desember 2026
Status: `[RENCANA]`

---

## 1. Ringkasan status (fakta dari source)

| Lingkungan | Database | Keterangan |
|---|---|---|
| Produksi | MySQL/MariaDB | `.env` produksi memakai `DB_CONNECTION=mysql` |
| Lokal | MySQL (XAMPP) | `.env` lokal memakai `DB_CONNECTION=mysql` |
| Test | SQLite `:memory:` | Diatur di `phpunit.xml`, bukan database aplikasi |
| Legacy | `database/database.sqlite` | File sisa; **tidak dipakai** aplikasi |

Kesimpulan:

- **Migrasi SQLite → MySQL sudah dilakukan.** Tidak perlu migrasi ulang untuk
  produksi yang sekarang.
- SQLite hanya dipakai untuk test otomatis dan sebagai file legacy.
- `config/database.php` masih menyediakan koneksi `sqlite_legacy`
  (`LEGACY_SQLITE_PATH`), tetapi **belum ada command/controller yang memakainya**.
  Koneksi ini hanya jalur cadangan bila suatu saat data SQLite lama perlu disalin.

Yang masih perlu dikerjakan bukan migrasi database, melainkan:

1. memastikan migration produksi benar-benar lengkap,
2. memverifikasi koneksi MySQL produksi,
3. mengulang prosedur deploy yang aman.

---

## 2. Persiapan sebelum deploy

### 2.1 Akses dan informasi yang harus disiapkan

- [ ] Akses aaPanel (URL, akun operator) dan akses SSH/File Manager.
- [ ] Nama domain final dan akses DNS.
- [ ] Path proyek produksi: `/www/wwwroot/administrator.sman3-slo.sch.id`.
- [ ] Document root situs: `.../public`.
- [ ] Kredensial database produksi (nama DB, user, password) — **jangan ditulis di dokumen ini**.
- [ ] Versi PHP CLI yang sama dengan PHP-FPM situs (`php -v`).
- [ ] Path absolut PHP CLI untuk cron.
- [ ] Akses ke backup terakhir (database, `.env`, `storage/`).

### 2.2 Backup wajib (sebelum menyentuh server)

- [ ] Backup database produksi (export SQL) dan simpan di luar web root.
- [ ] Backup `.env` produksi secara terenkripsi.
- [ ] Backup `storage/` (unggahan pengguna) — jangan pernah menghapusnya.
- [ ] Catat konfigurasi cron dan SSL yang sedang aktif.
- [ ] Uji bahwa backup bisa dipulihkan di staging/lokal.

### 2.3 Cek kesiapan kode di lokal

- [ ] `php artisan route:clear` (hindari cache route stale).
- [ ] `php artisan test --no-coverage` → target **122 passed, 0 gagal**.
- [ ] `npm run build` dan pastikan `public/build/manifest.json` ada.
- [ ] `php -l` untuk file PHP yang berubah.
- [ ] `php artisan migrate:status` → tidak ada migration pending di lokal.
- [ ] Pastikan `.env` dan `.env.local-backup` **tidak** ikut paket rilis.

---

## 3. Rencana kerja (planning)

### 3.1 Fase 0 — H-1 (penyiapan)

1. Bekukan perubahan kode (freeze) setelah test lulus.
2. Build aset di lingkungan yang punya Node.js.
3. Susun paket rilis (lihat bagian 4.1).
4. Siapkan `.env` produksi baru **di server**, bukan di ZIP.
5. Siapkan daftar akun dan data yang akan dicek setelah deploy.

### 3.2 Fase 1 — deploy

1. Aktifkan maintenance bila perlu: `php artisan down --retry=60`.
2. Upload dan ekstrak ZIP menimpa folder proyek (jangan hapus folder).
3. `composer install --no-dev --optimize-autoloader`.
4. `php artisan migrate --force`.
5. `php artisan storage:link` (hanya bila link belum ada/rusak).
6. `php artisan optimize`.
7. Matikan maintenance: `php artisan up`.
8. Pastikan cron `schedule:run` tetap ada.

### 3.3 Fase 2 — verifikasi dan promosi

1. Jalankan smoke test bagian 5.
2. Cek log aplikasi dan error log aaPanel.
3. Bila kritis gagal → rollback (bagian 7), jangan promosi paksa.

### 3.4 Risiko utama

| Risiko | Dampak | Mitigasi |
|---|---|---|
| `.env` tertimpa | Aplikasi mati / kredensial bocor | Jangan masukkan `.env` ke ZIP; cek setelah ekstrak |
| Migration tertinggal | Simpan dashboard gagal (`Unknown column`) | Wajib `migrate --force`; cek `migrate:status` |
| `APP_KEY` berubah | Sesi/data terenkripsi rusak | Jangan jalankan `key:generate` di instalasi lama |
| `storage/` terhapus | Gambar pengguna hilang | Jangan hapus folder; backup dulu |
| Symlink `public/storage` rusak | Gambar 404 | Cek target symlink; jalankan `storage:link` |
| `public/build` tidak ikut | CSS/JS rusak | Sertakan `public/build/` hasil build |
| Izin file salah | 500 / gagal tulis log | Ikuti user PHP-FPM; jangan `chmod -R 777` |
| Cron tidak jalan | Sesi anonim menumpuk | Cek `schedule:list` dan log cron |

---

## 4. TODO deploy aaPanel

### 4.1 Paket rilis

Sertakan:

- [ ] `app/`, `bootstrap/app.php`, `config/`
- [ ] `database/migrations/`, `database/seeders/`
- [ ] `lang/` (wajib; tanpa ini pesan validasi kembali bahasa Inggris)
- [ ] `public/` termasuk `public/build/`, favicon, `robots.txt`, `.htaccess`
- [ ] `resources/`, `routes/`
- [ ] `composer.json`, `composer.lock`
- [ ] `package.json`, `package-lock.json` (untuk build)
- [ ] `artisan`

Jangan sertakan:

- [ ] `.env`, `.env.local-backup`
- [ ] `vendor/`, `node_modules/`
- [ ] `storage/`, `public/storage`
- [ ] `public/.user.ini`
- [ ] `database/database.sqlite`
- [ ] `tests/`, file backup, file rahasia

### 4.2 Situs dan PHP di aaPanel

- [ ] Buat situs dengan domain final.
- [ ] Set document root ke `public/`.
- [ ] Pilih PHP 8.2+ (samakan PHP-FPM dan PHP CLI).
- [ ] Pastikan ekstensi: `pdo_mysql`, `openssl`, `mbstring`, `xml`, `fileinfo`,
      `gd`, `exif`, `zip`.
- [ ] `upload_max_filesize` dan `post_max_size` cukup (aplikasi membatasi 2 MB/gambar).
- [ ] Nonaktifkan directory listing.
- [ ] Pastikan `.env`, `vendor/`, `storage/logs/` tidak bisa diakses via HTTP.
- [ ] Untuk Nginx, pastikan `try_files $uri $uri/ /index.php?$query_string;`
      dan blokir dotfile. Jangan menimpa seluruh vhost aaPanel.

### 4.3 Database MySQL

- [ ] Buat database MySQL/MariaDB khusus aplikasi.
- [ ] Buat user database dengan hak minimum (bukan `root`).
- [ ] Simpan kredensial di `.env` server; jangan di kode/dokumen.
- [ ] Pastikan port MySQL tidak terbuka ke internet.
- [ ] **Tidak perlu** mengimpor `database/database.sqlite`.
- [ ] Bila memulihkan data lama, impor dump MySQL produksi — bukan file SQLite.

### 4.4 `.env` produksi (di server)

Isi minimal (nilai disesuaikan, **jangan salin kredensial ke dokumen**):

```dotenv
APP_NAME="Administrator Smaga"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://administrator.sman3-slo.sch.id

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

- [ ] `APP_KEY` **tidak diubah** pada instalasi lama.
- [ ] `APP_DEBUG=false`.
- [ ] `SESSION_SECURE_COOKIE=true` karena HTTPS.
- [ ] Jangan mengunggah `.env` lokal.
- [ ] Jangan menambahkan `TRUSTED_PROXIES=*`.

Catatan: `QUEUE_CONNECTION=database` boleh dipertahankan, tetapi saat ini tidak
ada job yang di-dispatch, jadi **queue worker tidak wajib** dijalankan.

### 4.5 Unggah dan jalankan

```bash
cd /www/wwwroot/administrator.sman3-slo.sch.id
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
php artisan migrate --force
php artisan storage:link
php artisan optimize
php artisan about
php artisan schedule:list
```

- [ ] Ekstrak ZIP menimpa proyek lama **tanpa menghapus folder**.
- [ ] `migrate --force` dijalankan — **wajib** karena ada
      `2026_12_07_000001_ensure_media_metadata_columns`.
- [ ] `storage:link` hanya bila link belum ada/rusak.
- [ ] `optimize` dijalankan setelah `.env` final.
- [ ] `schedule:list` menampilkan `sessions:prune-anonymous`.

### 4.6 Izin file

- [ ] Pemilik file sesuai user PHP-FPM aaPanel.
- [ ] `storage/` dan `bootstrap/cache/` dapat ditulis PHP.
- [ ] `.env` hanya dapat dibaca pemilik/grup operasional.
- [ ] Jangan `chmod -R 777`.

### 4.7 HTTPS, cron, keamanan

- [ ] Pasang sertifikat TLS dan aktifkan redirect HTTP → HTTPS.
- [ ] Cron tiap menit:

```bash
cd /www/wwwroot/administrator.sman3-slo.sch.id && /path/absolut/php artisan schedule:run >> /dev/null 2>&1
```

- [ ] `CSP_ENFORCE` tetap `false` (Report-Only).
- [ ] `APP_DEBUG=false`, cookie `Secure`/`HttpOnly`/`SameSite` aktif.
- [ ] `/.env`, `/vendor/`, `/storage/logs/` tidak membocorkan isi.

---

## 5. Verifikasi setelah deploy

### 5.1 Fungsional

- [ ] `/` (beranda) → 200.
- [ ] `/visi-misi`, `/anggota`, `/faq`, `/karya`, `/pendaftaran` → 200.
- [ ] `/artikel/<slug>` → 200; header sticky dan menu Artikel muncul di mobile.
- [ ] `/karya?filter=artikel` → item Artikel aktif di menu.
- [ ] `/sitemap.xml` → 200 dan memuat artikel terbit.
- [ ] `/up` → sehat.
- [ ] Login dashboard berhasil dengan akun yang sesuai.
- [ ] Simpan anggota, karya, artikel dari dashboard → sukses (bukan 500).
- [ ] Unggah gambar → file masuk `storage/app/public`, URL `/storage/...` 200.
- [ ] Halaman 404 dan maintenance tampil rapi, favicon ada.

### 5.2 Database

- [ ] `php artisan migrate:status` → semua `Ran`, tidak ada pending.
- [ ] Cek kolom metadata:

```bash
php artisan db:table works
php artisan db:table members
```

- [ ] Tidak ada `SQLSTATE`, `Unknown column`, atau `QueryException` baru di
      `storage/logs/laravel.log`.
- [ ] Halaman publik tetap 200 setelah update dashboard.

### 5.3 Operasional

- [ ] Cron berjalan (cek log/`schedule:list`).
- [ ] Log aplikasi dan error log aaPanel bersih dari error kritis.
- [ ] Backup pasca-deploy dibuat.
- [ ] Operator tahu langkah rollback.

---

## 6. SQLite → MySQL: status dan rencana cadangan

### 6.1 Status saat ini

**Sudah MySQL.** Tidak ada pekerjaan migrasi yang tertunda. Jangan mengubah
`DB_CONNECTION` ke `sqlite` di produksi.

### 6.2 Bila suatu saat harus menyalin data dari SQLite lama

Gunakan hanya jika benar-benar ada database SQLite berisi data yang belum masuk
MySQL. Jangan mengarahkan aplikasi produksi ke file SQLite.

Rencana aman:

1. **Backup** file SQLite dan database MySQL tujuan.
2. Siapkan MySQL kosong, lalu jalankan `php artisan migrate --force`.
3. Buat command sementara (di lokal/staging, bukan produksi) yang:
   - membaca koneksi `sqlite_legacy`,
   - menyalin tabel sesuai urutan dependensi,
   - mempertahankan `id` asli,
   - mengubah boolean `0/1` dan format tanggal bila perlu,
   - menangani `AUTO_INCREMENT` setelah insert.
4. Tabel yang perlu diperhatikan (urutan kasar):
   `roles`, `permissions`, `permission_role`, `users`, `articles`,
   `members`, `works`, `site_media`, `faqs`, `vision_items`,
   `chair_messages`, `settings`, `announcements`, `recruitment_*`,
   `aspirations`, `activity_logs`, `sessions`, `cache`, `jobs`.
5. Setelah salin:
   - bandingkan jumlah baris per tabel,
   - cek beberapa baris kunci (user `arpaa`, artikel terbit, karya, anggota),
   - cek `username` tetap case-sensitive (`utf8mb4_bin`),
   - jalankan test/smoke test.
6. Baru setelah valid, arahkan `.env` produksi ke MySQL.
7. Simpan file SQLite asli minimal sampai verifikasi selesai.

Catatan teknis:

- Jangan mengandalkan collation SQLite; produksi memakai MySQL/MariaDB.
- Migration yang memakai `->change()` pernah bermasalah tanpa DBAL; gunakan
  `DB::statement` bila perlu.
- Jangan `migrate:fresh`, `db:wipe`, atau truncate tanpa backup dan persetujuan.

---

## 7. Rollback

1. Aktifkan maintenance: `php artisan down`.
2. Kembalikan kode rilis sebelumnya (folder rilis/symlink atau ZIP lama).
3. Pulihkan database dari dump sebelum deploy bila migration bermasalah.
4. Pulihkan `.env` dan `storage/` bila tersentuh.
5. `php artisan optimize:clear`, lalu `php artisan optimize`.
6. `php artisan up`, lalu jalankan smoke test.
7. Catat penyebab dan langkah perbaikan di `DEVELOPMENT_LOG.md`.

Jangan melakukan rollback database dengan menghapus tabel secara manual tanpa
backup yang sudah diverifikasi.

---

## 8. Pekerjaan terbuka yang memengaruhi deploy

Rujuk `TODO.md` untuk detail. Ringkas:

- [ ] Login produksi `arpaa` belum beres.
- [ ] Banyak gambar produksi hilang/rusak (30 dari 47 path `images/...`).
- [ ] Verifikasi symlink `public/storage` produksi.
- [ ] Verifikasi favicon produksi > 0 byte.
- [ ] Pastikan `memory_limit=512M` bertahan setelah restart.
- [ ] Lorem ipsum sementara di kartu karya.

---

## 9. Referensi

- `docs/DEPLOYMENT-AAPANEL.md` — prosedur teknis deployment.
- `docs/LOCAL-DEPLOYMENT.md` — deployment lokal.
- `TODO.md` — daftar pekerjaan terbuka.
- `AGENTS.md` — aturan dan larangan operasional.
- `TECHNICAL_DECISIONS.md` — keputusan arsitektur/database.
