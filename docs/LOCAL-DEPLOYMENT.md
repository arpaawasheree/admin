# Deployment Lokal (XAMPP + MySQL)

Panduan menjalankan project di komputer lokal (Windows, XAMPP). Untuk produksi tetap ikuti `docs/DEPLOYMENT-AAPANEL.md`.

Status terakhir disiapkan: 6 Desember 2026, diverifikasi berjalan di `http://127.0.0.1:8000`.

---

## 1. Ringkasan konfigurasi lokal

| Item | Nilai lokal |
|---|---|
| URL | `http://127.0.0.1:8000` |
| PHP | 8.2.12 (CLI XAMPP) |
| Database | MySQL/MariaDB XAMPP, DB `administrator_sman3_slo_sch_id` |
| DB user | `root` tanpa password (khusus lokal) |
| Cache | `file` |
| Session | `database` |
| Build asset | `public/build` (hasil `npm run build`) |
| Storage publik | junction `public/storage` -> `storage/app/public` |

`.env` lokal sudah diubah dari nilai mirip produksi. Salinan nilai lama ada di `.env.local-backup` (jangan diunggah/dibagikan).

---

## 2. Menjalankan cepat

```powershell
powershell -ExecutionPolicy Bypass -File scripts\start-local.ps1
```

Lalu buka `http://127.0.0.1:8000`.

Script akan:
1. menyalakan `mysqld` XAMPP jika port 3306 belum listen,
2. `php artisan config:clear`,
3. `php artisan serve` di `127.0.0.1:8000`.

Untuk port lain:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\start-local.ps1 -Port 8001
```

---

## 3. Menyiapkan dari nol (sekali saja)

1. Pastikan PHP 8.2+, Composer, Node, dan XAMPP terpasang.
2. `composer install` (butuh mode dev agar Pest tersedia).
3. `npm install` lalu `npm run build`.
4. Salin `.env.example` menjadi `.env`, lalu isi minimal:

   ```dotenv
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=administrator_sman3_slo_sch_id
   DB_USERNAME=root
   DB_PASSWORD=
   CACHE_STORE=file
   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=false
   ```

5. Nyalakan MySQL, lalu buat database:

   ```powershell
   & C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS administrator_sman3_slo_sch_id CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

6. Impor dump (jika memakai data yang sudah ada) atau jalankan seeder:

   ```powershell
   cmd /c "C:\xampp\mysql\bin\mysql.exe -u root administrator_sman3_slo_sch_id < nama_dump.sql"
   php artisan migrate --force
   ```

   Alternatif tanpa dump:

   ```powershell
   php artisan migrate --seed
   ```

7. Buat link storage:

   ```powershell
   php artisan storage:link
   ```

8. Jalankan `scripts\start-local.ps1`.

---

## 4. Catatan penting

- **`SESSION_SECURE_COOKIE=false`** wajib untuk `http://`. Jika `true`, cookie sesi tidak dikirim browser dan login gagal dengan 419.
- **`APP_URL` harus sama** dengan alamat yang dibuka. Jika beda, URL aset/redirect bisa salah.
- **Jangan memakai `migrate:fresh`** di database yang berisi data.
- **Jangan mengunggah `.env`, `.env.local-backup`, dump `.sql`, atau `storage/`** ke server.
- Folder `public/storage.backup-20261206` adalah cadangan folder storage lama sebelum dijadikan junction. Jangan dihapus sampai yakin.
- Jika hasil test aneh setelah mengubah route: `php artisan route:clear`.
- `public/build` sudah di-rebuild 6 Desember 2026; ukuran CSS turun tajam (~62 KB -> ~17 KB). Cek tampilan sekali di browser.

---

## 5. Login lokal

Data hasil impor dump berisi user produksi (34 akun, semuanya aktif dan punya role). Gunakan kredensial yang Anda ketahui. Jangan menaruh password di dokumen ini atau di kode.

Dashboard: `http://127.0.0.1:8000/dashboard` (redirect ke `/login` jika belum masuk).

---

## 6. Perintah verifikasi cepat

```powershell
php artisan about
php artisan migrate:status
php artisan route:list
php artisan test
```

Cek HTTP:

```powershell
curl.exe -s -o NUL -w "%{http_code}" http://127.0.0.1:8000/
curl.exe -s -o NUL -w "%{http_code}" http://127.0.0.1:8000/login
curl.exe -s -o NUL -w "%{http_code}" http://127.0.0.1:8000/sitemap.xml
```
