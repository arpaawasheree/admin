# TODO - Administrator Smaga

Dokumen ini berisi pekerjaan yang belum selesai, bug yang masih ada, fitur yang direncanakan, dan prioritas pengerjaan berikutnya.

Legenda prioritas:

- **P0** = blocker produksi; segera.
- **P1** = penting; sebelum rilis berikutnya.
- **P2** = perbaikan kualitas; boleh menyusul.
- **P3** = usulan/opsional; belum tentu dikerjakan.

Status: `[TERBUKA]`, `[DIAGNOSIS]`, `[SEBAGIAN]`, `[USULAN]`.

---

## 1. Ringkasan prioritas

| Prioritas | Item | Status |
|---|---|---|
| P0 | Login produksi `arpaa` gagal | `[TERBUKA]` |
| P0 | Layanan MySQL produksi pernah dihentikan OOM | `[SEBAGIAN]` (16 Des 2026: layanan dipulihkan; query DB dan halaman 200; penyebab OOM masih perlu dipantau) |
| P0 | Dashboard gagal simpan (kolom metadata media hilang di DB produksi) | `[SELESAI]` (7 Des 2026) |
| P0 | Banyak gambar produksi hilang/rusak | `[SEBAGIAN]` (8 Des 2026: 25/25 foto anggota dan 19/20 gambar karya; 16 Des masih ada 2 fallback galeri 404: `documentation.jpg`, `coding-night.jpg`) |
| P0 | Form aspirasi produksi gagal mengirim | `[SELESAI]` (8 Des 2026: meta CSRF ditambahkan; POST produksi mendapat 200) |
| P0 | Favicon di halaman error/maintenance | `[SELESAI - source]` (sisa verifikasi file produksi) |
| P1 | Sitemap ikut 503 saat maintenance | `[SELESAI]` (6 Des 2026) |
| P1 | 2 test keamanan gagal karena `APP_URL` test | `[SELESAI]` (6 Des 2026) |
| P1 | `resources/js/app.js` mengimpor modul Flappy Bird yang tidak ada | `[SELESAI]` (6 Des 2026) |
| P1 | Teks ` ;..` muncul di halaman 404 | `[SELESAI]` (6 Des 2026) |
| P1 | Lorem ipsum sementara di kartu karya | `[SELESAI - source]` (update remote 22 Des 2026; dikunci `PublicSiteTest`; belum deploy) |
| P2 | Header artikel tidak konsisten + menu Artikel belum ada | `[SELESAI]` (7 Des 2026) |
| P2 | Navbar kaca publik seragam di semua halaman (partial bersama) | `[SELESAI]` (16 Des 2026, sudah deploy; halaman publik utama 200) |
| P2 | `public/build` mungkin tidak sinkron dengan source | `[SELESAI - lokal]` (rebuild 31 Des 2026 memulihkan entry Music Player yang hilang; produksi belum deploy) |
| P2 | Deployment lokal (MySQL XAMPP + dump) | `[SELESAI]` (6 Des 2026, `docs/LOCAL-DEPLOYMENT.md`) |
| P2 | Deployment aaPanel + MySQL | `[SELESAI]` (rilis 16 Des 2026; backup DB/kode, 0 migration pending, `/up`/halaman utama/sitemap/aset 200; runbook manual + patch cepat: `docs/DEPLOYMENT-AAPANEL.md` §8) |
| P2 | Pesan validasi admin bahasa Inggris + key mentah | `[SELESAI]` (6 Des 2026) |
| P2 | Latar ikut ter-scroll saat modal terbuka | `[SELESAI]` (6 Des 2026) |
| P2 | Drawer mobile tidak menutup saat klik luar | `[SELESAI]` (6 Des 2026) |
| P2 | Aksesibilitas, target sentuh, dan state pemuatan Pengaturan dashboard | `[SELESAI - lokal]` (1 Jan 2027; temuan audit #1-4; lihat `DEVELOPMENT_LOG.md` §40; #5-6 ditunda) |
| P2 | Pertanyaan tipe teks dengan opsi kosong menghasilkan HTTP 422 saat disimpan | `[SELESAI - lokal]` (2 Jan 2027; validasi opsi hanya berlaku untuk pertanyaan select; lihat `DEVELOPMENT_LOG.md` §40.3) |
| P3 | Kontras `.tag.ok` gagal audit Lighthouse | `[SELESAI]` (6 Des 2026) |
| P3 | Placeholder pencarian terpotong di layar sempit | `[SELESAI]` (6 Des 2026) |
| P2 | Verifikasi symlink `public/storage` produksi | `[SELESAI]` (8 Des 2026; direktori lama dipertahankan sebagai `public/storage.legacy-20261208`) |
| P2 | Verifikasi entri uji aspirasi produksi | `[BELUM VERIFIKASI]` (dump 14 Des berisi 0 aspirasi; kondisi inbox produksi saat ini belum dicek) |
| P2 | Sinkronkan lokal dari backup deploy 14 Desember | `[SELESAI]` (16 Des 2026; database, aset media yang tersedia, dan build diperbarui; `.env` lokal dipertahankan) |
| P2 | Dokumentasikan kredensial/nama database final | `[TERBUKA]` |
| P2 | Pastikan `memory_limit=512M` bertahan setelah restart | `[TERBUKA]` |
| P3 | Rapikan aset eksperimental (Flappy/emulator) | `[USULAN]` |
| P3 | Tambah test maintenance/sitemap | `[SELESAI]` (6 Des 2026, `SitemapTest`) |
| P2 | Article Studio fase 1: halaman buat/edit artikel mandiri (bukan modal) | `[SELESAI]` (16 Des 2026, sudah deploy) |
| P1 | Autosave, working copy, dan revisi artikel | `[TERBUKA]` (rencana: `docs/BETA-2.0-CONTENT-MANAGEMENT-IMPLEMENTATION.md`) |
| P2 | Update GitHub 22 Des 2026 (Misc, `show_soon`, redesign) belum di-deploy | `[TERBUKA]` (lihat `DEVELOPMENT_LOG.md` §21) |
| P2 | Migration lokal baru (`show_soon`, `miscellaneous_apps`, `add_music_permissions`) belum dijalankan | `[SELESAI - lokal]` (30 Des 2026; backup `database/backups/pre-migrate-20261230-115830.sql`, `migrate --force` sukses; produksi belum) |
| P2 | Runtime PHP terisolasi + verifikasi `ZipArchive` untuk aplikasi Miscellaneous | `[TERBUKA]` (aplikasi PHP sengaja tidak dapat diaktifkan/disajikan/diunduh; `ZipArchive` tersedia di lokal dan dipakai upload/unduh ZIP, tetap cek ekstensi di produksi) |
| P2 | Loading screen beranda gaya referensi Endfield (tampil tiap reload, ~6 dtk, palet biru + kontur peta lokal + logo transparan `#D1D1D1` + gauge sprite di atas garis yang mengikuti ujung bar di desktop & mobile) | `[SELESAI - lokal]` (27 Des 2026; lihat `DEVELOPMENT_LOG.md` bagian 22-24; belum deploy) |
| P2 | Transisi piksel dan aset + klik Beranda aktif tanpa reload | `[SELESAI - lokal]` (1 Jan 2027; logo/tulisan mulai naik bersamaan dengan latar, rise/fade 1000 ms, kontur proporsional dan mengikuti kotak navy; grid DPR, menu aktif, dan Back/Forward tetap; lihat `DEVELOPMENT_LOG.md` bagian 29-31 dan 34-37) |
| P2 | Music Player Beta 2.0 (addon mandiri publik + dashboard, kelola lagu, permission musik) | `[SELESAI - lokal, belum deploy]` (28 Des 2026; lihat `DEVELOPMENT_LOG.md` bagian 25; migration musik sudah jalan di lokal 30 Des 2026) |
| P2 | Music Player versi berikutnya (metadata parser opsional, equalizer, waveform statis/dinamis, Media Session, tema `ninja`) + layout samping/bawah, animasi `animejs`, redesign `/dashboard/music` | `[SELESAI - lokal, belum deploy]` (1 Jan 2027; test JS 15 + PHP 149 + build lulus; QA browser cover/host/layout/clamp/drag/anime/dashboard mobile + tema gelap lulus; QA browser metadata/EQ/waveform dinamis/Media Session dan emulasi reduced-motion belum; lihat `DEVELOPMENT_LOG.md` bagian 38-39) |
| P2 | Miscellaneous: perbaikan bug tabel/CSS global, iframe fullscreen, badge tipe, unduh HTML (bukan PHP), YouTube/terintegrasi, sampel `contoh-gameboy` | `[SELESAI - lokal, belum deploy]` (30 Des 2026; lihat `DEVELOPMENT_LOG.md` bagian 26; perlu verifikasi `ZipArchive` dan visual di produksi) |
| P3 | Minigame dashboard (Flappy Bird, 2048, Snake, Sliding Puzzle) + Typing Challenge Easter egg di menu Artikel | `[SELESAI - lokal, belum deploy]` (31 Des 2026; source sudah ada, tetapi manifest Vite perlu dibangun ulang setelah commit; lihat `DEVELOPMENT_LOG.md` bagian 27 dan 33) |

---

## 2. P0 - Blocker produksi

### 2.1 Login `arpaa` gagal

**Gejala:** pesan `Username atau password salah` saat login di produksi. `(percakapan)`

**Yang sudah diketahui:**

- Login memakai `users.password` per akun, bukan password level. `(source: AuthController)`
- User harus `is_active()` true dan punya role. `(source: User::hasPermission)`
- Rate limit bisa membuat akun terkunci sementara (5/menit per username, 20/menit per IP). `(source)`
- Database produksi sempat access denied dan diperbaiki dengan rekonsiliasi `.env`; nama DB final belum pasti. `(percakapan)`

**Langkah diagnosis (read-only dulu):**

1. Pastikan `.env` produksi menunjuk database yang benar.
2. Cek user tanpa mengubah apa pun:

   ```bash
   php artisan tinker
   ```

   ```php
   App\Models\User::where('username', 'arpaa')
       ->first(['id', 'username', 'name', 'is_active', 'status', 'role_id', 'last_login_at']);
   ```

3. Cek role dan permission:

   ```php
   $u = App\Models\User::where('username', 'arpaa')->first();
   $u?->role;
   $u?->role?->permissions()->pluck('name');
   ```

4. Cek apakah hash password ada:

   ```php
   $u?->password !== null;
   ```

5. Jika perlu, uji password tertentu tanpa mengubah data:

   ```php
   Illuminate\Support\Facades\Hash::check('PASSWORD_YANG_DIUJI', $u->password);
   ```

**Perbaikan yang disarankan (butuh persetujuan user):**

- Jika `is_active` false atau `status` bukan `active`: aktifkan.
- Jika `role_id` null: set ke role yang benar (Developer/Penanggung Jawab/Member).
- Jika password tidak cocok: reset lewat menu **Akun & Level** (hanya Developer), atau via tinker:

  ```php
  $u->password = Illuminate\Support\Facades\Hash::make('PASSWORD_BARU');
  $u->is_active = true;
  $u->status = 'active';
  $u->save();
  ```

- Jangan menjalankan `migrate:fresh`, jangan truncate `users`, jangan menghapus database.

**Kriteria selesai:**

- `arpaa` bisa login.
- Dashboard terbuka sesuai role.
- Activity log mencatat `login` sukses.
- Tidak ada perubahan pada user lain.

---

### 2.2 Gambar hilang/rusak

**Gejala:** banyak gambar tidak tampil di produksi; hasil pencarian Google menampilkan favicon globe. `(percakapan)`

**Temuan lokal (source):**

- 47 path `images/...` direferensikan di view.
- 30 di antaranya tidak ada di `public/images/`. `(source)`

Daftar file yang tidak ada di lokal:

```text
images/activity/coding-night.jpg
images/activity/design-sprint.jpg
images/activity/documentation.jpg
images/activity/journalism.jpg
images/activity/uiux.jpg
images/hero/foto-bersama-2.jpg
images/hero/foto-bersama-3.jpg
images/hero/mutta.jpeg
images/karya/foto-1.jpg
images/members/adeljadul.jpeg
images/members/adriel.jpg
images/members/albert.jpg
images/members/amira.jpg
images/members/angga.jpg
images/members/aqila.jpg
images/members/arva.jpg
images/members/asteri.jpg
images/members/daninggarjadul.jpeg
images/members/davin.jpg
images/members/deni.jpg
images/members/dhafino.jpg
images/members/djangkep.jpg
images/members/ello.jpg
images/members/fahmi.jpg
images/members/gilang.jpg
images/members/habibijadul.jpeg
images/members/justin.jpg
images/members/kella.jpg
images/members/naufal.jpg
images/members/salsajadul.jpeg
```

Catatan: daftar ini dari source lokal. Produksi bisa berbeda; hasil pemeriksaan produksi dicatat di bawah.

**Verifikasi produksi (8 Desember 2026):**

- `public/storage` sekarang symlink valid ke `storage/app/public`; direktori lama
  dipertahankan sebagai `public/storage.legacy-20261208`.
- URL turunan WebP memakai parameter versi untuk melewati cache 404 Cloudflare.
- `/anggota`: 25/25 foto termuat. `/karya`: 19/20 gambar termuat.
- Satu karya, **LOGO ADMINISTRATOR ANGKATAN 18**, masih 404 pada
  `storage/works/5dnMCcWxVUwET4aa28QnG140j0nJrRHOm7Df9JQj.png`; file sumbernya
  juga tidak ada di storage lokal. Perlu dipulihkan dari sumber asli.
- Beberapa gambar galeri statis (`documentation.jpg`, `coding-night.jpg`,
  `pilketum.jpeg`) masih 404; file sumber tidak tersedia lokal.

**Pilihan penyelesaian:**

1. **Restore file** ke `public/images/...` sesuai path yang direferensikan.
2. **Ganti path** di database (`works.image`, `members.image`, `site_media.image`, `articles.featured_image`) ke file yang benar.
3. **Ganti fallback** di `welcome.blade.php` dan seeder agar tidak menunjuk file yang tidak ada.
4. **Tambahkan placeholder** yang aman untuk gambar yang benar-benar belum tersedia.

**Langkah verifikasi (read-only, PowerShell):**

```powershell
$refs = Select-String -Path resources\views\*.blade.php,resources\views\**\*.blade.php -Pattern "images/[A-Za-z0-9_./\-]+\.(?:jpg|jpeg|png|webp|svg|gif)" -AllMatches |
  ForEach-Object { $_.Matches.Value } | Sort-Object -Unique

foreach ($r in $refs) {
  $p = Join-Path 'public' ($r -replace '/','\')
  if (-not (Test-Path $p)) { $r }
}
```

**Cek produksi:**

- Buka beberapa halaman dan lihat Network tab: cari `404` pada `/images/...` atau `/storage/...`.
- Pastikan `public/storage` adalah symlink/junction yang valid ke `storage/app/public`.
- Pastikan file unggahan benar-benar ada di `storage/app/public/...`.

**Kriteria selesai:**

- Tidak ada request gambar 404 di beranda, karya, anggota, galeri, dan artikel.
- Google Search Console tidak melaporkan error gambar baru.
- Fallback tetap aman jika file belum ada.

---

### 2.3 Favicon di halaman error dan maintenance

**Status: `[SELESAI - source]`** (diverifikasi ulang 6 Desember 2026).

Temuan source terbaru:

- `resources/views/errors/smaga-layout.blade.php` **sudah** punya `<link rel="icon">` dan `apple-touch-icon` (baris 7-8) ke `images/logo-administrator.png`.
- `404.blade.php` dan `503.blade.php` memakai `@extends('errors.smaga-layout')`, jadi favicon ikut tampil.
- `403.blade.php` memakai `@extends('layouts.admin')`, yang juga punya link favicon.
- Keempat layout kini **konsisten** memakai `asset('images/logo-administrator.png')`:
  - `welcome.blade.php` (plus `/favicon.ico` di baris 455)
  - `layouts/admin.blade.php`
  - `layouts/public-articles.blade.php`
  - `errors/smaga-layout.blade.php`

Sisa yang masih `[BELUM VERIFIKASI]` (produksi, bukan source):

- Pastikan `public/images/logo-administrator.png` ada dan ukurannya > 0 di produksi.
- `public/favicon.png` tidak ada di lokal; `public/favicon.ico` lokal valid (363.130 byte). Cek kondisi produksi.

**Kriteria selesai:** tab browser menampilkan favicon di `/`, `/login`, dashboard, 404, 503; file yang dirujuk mengembalikan 200. Google tetap butuh waktu memperbarui favicon di hasil pencarian.

### 2.4 Layanan MySQL produksi dihentikan OOM

**Status: `[SEBAGIAN]` (16 Desember 2026).**

- `mysqld.service` tercatat dihentikan oleh OOM killer; setelah itu Laravel gagal
  menyambung ke MySQL di `127.0.0.1:3306` dan halaman dinamis membalas 500.
- Layanan `mysql` dinyalakan kembali. `systemctl is-active mysql`, query `SELECT 1`,
  status migrasi, serta pemeriksaan HTTP setelah pemulihan berhasil.
- Perlu pantau penggunaan memori dan log layanan untuk mencari pemicu OOM agar
  gangguan tidak berulang. Jangan mengubah konfigurasi atau mematikan service lain
  tanpa diagnosis.

---

## 3. P1 - Penting sebelum rilis berikutnya

### 3.1 2 test keamanan gagal karena `APP_URL`

**Status: `[SELESAI]` (6 Desember 2026).** Perbaikan: `<env name="APP_URL" value="http://localhost"/>` ditambahkan ke `phpunit.xml`.

**Gejala (diverifikasi ulang 6 Desember 2026, setelah `php artisan route:clear`):**

```text
Tests: 2 failed, 114 passed (1172 assertions)
- SecurityTest baris 43 (HSTS)
- SecurityTest baris 71 (trusted proxy)
```

**Penyebab yang sudah dipastikan:**

- `SecurityTest` memakai `$this->get('/')`.
- Laravel membentuk URL absolut dengan `url()`.
- `url()` memakai `APP_URL`.
- Saat baseline, `.env` lokal berisi `APP_URL=https://administrator.sman3-slo.sch.id`. (Sudah diubah ke konfigurasi lokal 6 Des 2026; lihat `docs/LOCAL-DEPLOYMENT.md`.)
- Akibatnya semua request test dianggap HTTPS: HSTS terkirim dan `isSecure()` true.

**Catatan penting saat verifikasi 6 Desember 2026:**

- Awalnya muncul kegagalan ketiga di `LevelAccessTest` ("The files field is required") karena file cache route `bootstrap/cache/routes-v7.php` **stale**. Setelah `php artisan route:clear`, kegagalan itu hilang.
- Artinya: bila hasil test aneh setelah mengubah route, bersihkan cache route dulu. Di produksi, **wajib** `php artisan optimize` (atau `route:cache`) ulang setiap deploy yang mengubah route.
- Saat itu total 116 test (114 lulus + 2 gagal karena `APP_URL`). Setelah perbaikan + 2 test sitemap baru, total 118 test dan semuanya lulus.

**Perbaikan yang diterapkan (6 Desember 2026):**

Tambahkan di `phpunit.xml` (di dalam `<php>`):

```xml
<env name="APP_URL" value="http://localhost"/>
```

Atau buat `.env.testing` dengan:

```dotenv
APP_URL=http://localhost
APP_ENV=testing
```

Jalankan:

```bash
php artisan test --filter=SecurityTest
php artisan test
```

**Kriteria selesai (terpenuhi 6 Desember 2026):**

- `SecurityTest` lulus semua (5 test).
- Full suite lulus: **118 passed (1191 assertions)**, 0 gagal.
- Tidak mengubah perilaku produksi (`APP_URL` hanya di `phpunit.xml`).

**Catatan:** jangan mengubah test agar "menerima" HTTPS; perbaiki lingkungan test. Setelah itu, verifikasi juga perilaku `TRUSTED_PROXIES` di produksi.

---

### 3.2 `resources/js/app.js` mengimpor modul yang tidak ada

**Status: `[SELESAI]` (6 Desember 2026).** Import `./plugins/flappyBird` + instansiasi dihapus dari `resources/js/app.js`; Flappy tetap dimuat lewat `flappybird.blade.php` (include dashboard). `npm run build` sukses.

**Gejala:** build Vite berpotensi gagal.

**Bukti:**

- `resources/js/app.js` baris 3: `import FlappyBird from './plugins/flappyBird';`
- Folder `resources/js/plugins/` tidak ada.
- File yang ada: `resources/js/plugin/burung.js`, yang isinya HTML + `<script>` dan **tidak** mengekspor module.
- `public/build/assets/app-DMsN-rLE.js` tidak memuat string Flappy, jadi build terakhir berasal dari source sebelum perubahan ini. `(source)`

**Rencana perbaikan:**

1. Jika Flappy Bird tidak dipakai: hapus import + instansiasi dari `resources/js/app.js`.
2. Jika ingin dipakai: buat module ES yang valid (mis. `resources/js/plugins/flappyBird.js` dengan `export default`), bukan menyalin HTML+script mentah.
3. Jangan mengimpor `gbemu.html` sebagai module; itu halaman HTML penuh.
4. Setelah diperbaiki, jalankan:

   ```bash
   npm run build
   ```

5. Pastikan `public/build/manifest.json` dan asset baru ikut dideploy.

**Kriteria selesai:**

- `npm run build` sukses.
- Tidak ada error 404 asset di console browser.
- `public/build` sinkron dengan source.

---

### 3.3 Teks artefak di halaman 404

**Status: `[SELESAI]` (6 Desember 2026).** Karakter ` ;..` sudah dihapus dari `resources/views/errors/404.blade.php`.

**Gejala:** karakter ` ;..` tampil setelah section di halaman 404.

**Lokasi:** `resources/views/errors/404.blade.php`, setelah `</section>`.

**Perbaikan:** hapus karakter tersebut.

**Kriteria selesai:**

- Halaman 404 tidak menampilkan teks aneh.
- Tidak ada perubahan layout.

---

### 3.4 Lorem ipsum sementara di kartu karya

**Status: `[SELESAI - source]` (update remote 22 Des 2026, belum deploy).**
Lorem ipsum dihapus dari kartu karya; `PublicSiteTest` mengunci "halaman publik
bebas lorem ipsum dan gambar hilang memakai placeholder".

**Gejala:** deskripsi karya yang kosong diisi lorem ipsum.

**Lokasi:** `resources/views/welcome.blade.php` sekitar baris 46-49:

```php
$smagaSementaraDesc = 'Lorem ipsum ...';
$smagaDesc = fn (string $desc) => trim($desc) !== '' ? $desc : $smagaSementaraDesc;
```

**Keputusan yang dibutuhkan user:**

- Hapus placeholder dan biarkan kosong, atau
- Isi deskripsi asli untuk setiap karya.

**Kriteria selesai:**

- Tidak ada lorem ipsum di tampilan publik.
- Kartu tetap rapi saat deskripsi kosong.

---

### 3.5 Sitemap ikut terblokir saat maintenance

**Status: `[SELESAI]` (6 Desember 2026).** Route `/sitemap.xml` dipindah ke luar group `PublicMaintenance`; ditambahkan `tests/Feature/SitemapTest.php` yang memverifikasi sitemap tetap 200 saat maintenance. Full suite lulus (118 test).

**Gejala:** saat `public_maintenance_enabled=1`, `/sitemap.xml` ikut mengembalikan 503. Dokumen lama menyatakan route sudah dipindah ke luar middleware `PublicMaintenance`, tetapi source saat ini **tidak** demikian.

**Bukti source:**

- `routes/web.php` baris 31 membuka group `Route::middleware(PublicMaintenance::class)`.
- `routes/web.php` baris 60 mendefinisikan `/sitemap.xml` **di dalam** group itu (group ditutup di baris 64).
- `app/Http/Middleware/PublicMaintenance.php` mengembalikan 503 untuk **semua** request ketika maintenance aktif, tanpa pengecualian path.
- `sitemap-fix.zip` di root ternyata berisi `routes/web.php` yang identik dengan source sekarang (sitemap tetap di dalam group), jadi ZIP itu tidak memperbaiki hal ini.

**Dampak:** ketika situs di-maintenance, Google/mesin pencari menerima 503 untuk sitemap. Ini bertentangan dengan tujuan awal (sitemap harus tetap 200 saat maintenance).

**Perbaikan yang diterapkan (6 Desember 2026):**

1. `Route::get('/sitemap.xml', ...)` dipindah ke luar group `PublicMaintenance`.
2. Ditambahkan test: saat maintenance aktif, `/sitemap.xml` tetap 200, sedangkan `/` dan `/karya` 503.
3. Setelah mengubah route, jalankan `php artisan route:clear` (lokal) dan `php artisan optimize` (produksi).

**Kriteria selesai:**

- `/sitemap.xml` mengembalikan 200 saat maintenance aktif.
- Halaman publik lain tetap 503.
- Ada test yang mengunci perilaku ini.

---

## 4. P2 - Kualitas dan operasional

### 4.1 Sinkronkan `public/build`

**Status: `[SELESAI]` (rebuild ulang 23 Desember 2026 setelah update GitHub).**
`npm install` + `npm run build` sukses; `public/build/manifest.json` + asset
baru (termasuk `miscellaneous-*.js/css` dan font React95) tersedia.
Deploy folder `public/build` bersama kode; jangan unggah `node_modules/`.

### 4.2 Verifikasi symlink `public/storage` produksi

- Produksi pernah melaporkan "link already exists". `(percakapan)`
- **Selesai diverifikasi 8 Desember 2026:** `public/storage` adalah symlink valid
  ke `/www/wwwroot/administrator.sman3-slo.sch.id/storage/app/public`.
- Direktori lama dipertahankan sebagai `public/storage.legacy-20261208`;
  backup `public/storage.backup-20261206` juga tidak dihapus.
- **Temuan lokal (6 Desember 2026):** `public/storage` di lokal **bukan symlink/junction**, melainkan direktori nyata yang isinya duplikat `storage/app/public` (LinkType kosong). Upload baru ke `storage/app/public` bisa tidak muncul lewat `public/storage`; kondisi lokal ini masih perlu diperbaiki terpisah.
- Cek:

  ```bash
  ls -la public/storage
  readlink -f public/storage
  ```

- Target harus `storage/app/public`.
- Jika rusak: backup, hapus link lama, jalankan `php artisan storage:link`.

### 4.3 Dokumentasikan nama database final

- Dua kandidat nama muncul di riwayat:
  - `sql_administrator_sman3_slo_com`
  - `administrator_sman3_slo_sch_id`
- Jangan menebak. Catat nama final, user, dan lokasi backup di dokumen internal yang aman.
- Jangan menyimpan password di repo/dokumentasi publik.

### 4.4 Sinkronisasi lokal dari backup deploy 14 Desember 2026

**Status: `[SELESAI]` (16 Desember 2026).**

- Source aplikasi yang aman dibandingkan dengan arsip deploy: **222 file identik**.
  Dua perbedaan lokal sengaja dipertahankan: `tests/Feature/PublicSiteTest.php`
  memiliki assertion CSRF/cache-busting yang lebih baru, dan `phpunit.xml`
  menyimpan `APP_URL=http://localhost` untuk test lokal.
- `public/build` dibuat ulang dengan `npm run build`; manifest dan nama aset
  cocok dengan backup deploy.
- Database lokal `administrator_sman3_slo_sch_id` dipulihkan dari dump
  14 Desember setelah dump pemulihan database lokal dibuat. Hasil verifikasi:
  37 tabel, 44 migration, 25 members, 24 works, 2 articles, 0 aspirations,
  dan 1 recruitment application. `php artisan migrate:status` menunjukkan
  seluruh migration `Ran`.
- Hanya file media produksi yang belum ada di lokal yang ditambahkan ke
  `storage/app/public` dan `public/storage`; file lokal lain tidak ditimpa atau
  dihapus. Semua 152 file media dari backup tersedia pada kedua lokasi setelah
  sinkronisasi. Direktori `public/storage` lokal tetap direktori biasa,
  bukan symlink.
- `public/images/activity/pilketum.jpeg` tersedia dari backup; dua aset statis
  lain (`documentation.jpg` dan `coding-night.jpg`) tidak ada di backup.
  Gambar karya `storage/works/5dnMCcWxVUwET4aa28QnG140j0nJrRHOm7Df9JQj.png`
  juga tidak ada di backup.
- Arsip `.env` produksi, `storage/logs`, `vendor`, `node_modules`, cache
  bootstrap hasil deploy, dan `public/.user.ini` tidak disalin. `.env`,
  log, `vendor`, dan `node_modules` lokal tetap dipertahankan.
- Dump database lokal sebelum pemulihan disimpan di session state untuk
  rollback; file backup maupun dump produksi tidak dimasukkan ke proyek.
- Verifikasi otomatis: `PublicSiteTest` 9 lulus/73 assertions; test aspirasi
  1 lulus/6 assertions.

### 4.4 Pastikan `memory_limit=512M` bertahan

- Perbaikan 500 gambar dilakukan dengan menaikkan memory limit. `(percakapan)`
- Cek apakah nilainya diset di:
  - PHP-FPM pool aaPanel,
  - `.user.ini`,
  - `php.ini`,
  - atau hanya runtime sementara.
- Verifikasi:

  ```bash
  php -i | grep memory_limit
  ```

- Pastikan setelah restart PHP-FPM nilainya tetap 512M.

### 4.5 Konsistensi favicon

**Status: `[SELESAI - source]`** (6 Desember 2026). Keempat layout sudah konsisten memakai `asset('images/logo-administrator.png')`; `welcome.blade.php` juga menambahkan `/favicon.ico`. Sisa: pastikan file di produksi ada dan > 0 byte.

### 4.6 Cek ulang metadata gambar

- Pastikan `image_alt`, `focal_x`, `focal_y`, dan `focal_zoom` terisi untuk konten yang tampil.
- Fokus gambar yang salah membuat wajah/objek terpotong.

### 4.7 Audit tabel dormant

Tabel yang tidak dipakai:

- `divisions`, `events`, `page_sections`, `navigations`, `socials`, `testimonials`, `hero_photos`, `attendance_sessions`, `attendance_records`.

Tindakan:

- Jangan langsung drop.
- Backup dulu.
- Putuskan: diaktifkan, dihapus, atau dibiarkan.
- Jika dihapus, buat migration baru dan dokumentasikan.

### 4.8 Deployment lokal

**Status: `[SELESAI]` (6 Desember 2026).** MySQL XAMPP + dump produksi diimpor ke DB lokal `administrator_sman3_slo_sch_id`; `.env` lokal diarahkan ke `http://127.0.0.1:8000`; `public/storage` dijadikan junction (backup `public/storage.backup-20261206`); server dijalankan via `scripts/start-local.ps1`. Panduan lengkap: `docs/LOCAL-DEPLOYMENT.md`.

Catatan keamanan: `.env.local-backup` dan dump `.sql` berisi data/kredensial sensitif; jangan dimasukkan ke ZIP rilis.

### 4.9 Audit aset eksperimental

- `resources/js/plugin/burung.js`
- `resources/js/gbemu.html`
- `resources/views/flappybird.blade.php`

Tidak ada route/referensi aktif. `(source)`
Putuskan: hapus, arsipkan, atau integrasikan dengan benar.

### 4.10 Perbaikan bug dashboard & UI admin

**Status: `[SELESAI]` (6-7 Desember 2026).** Ditemukan lewat pengujian browser lokal (viewport 616×573, mode mobile).

- Grafik "Aktivitas 30 hari" tampil satu batang raksasa karena API hanya mengirim hari yang ada aktivitas. `DashboardController` kini selalu mengirim 30 hari (zero-filled). `(source)`
- Pencarian menu: kata seperti "karya" berakhir "Tidak ketemu." karena menu link tidak ikut dicari. Menu yang cocok kini selalu disertakan saat q ≥ 2 karakter. `(source)`
- Pesan validasi tampil bahasa Inggris (`The name field is required.`) karena `lang/` tidak ada. Ditambahkan `lang/id/validation.php` + `attributes`; `showFormErrors` memakai label Indonesia dan tidak lagi menampilkan key mentah. FormRequest lama tidak perlu diubah. `(source)`
- Latar halaman tetap bisa di-scroll saat modal terbuka; kini `html/body.modal-open{overflow:hidden}` di-set dari `openModal()`/`closeModal()`.
- Drawer mobile tidak menutup saat konten luar diklik; kini ditutup lewat listener klik (selain Esc dan klik nav).
- Kontras `.tag.ok` dinaikkan (Lighthouse `color-contrast` gagal): Accessibility kini 1.0 (sebelumnya 0.96).
- Placeholder pencarian terpotong di layar sempit; padding input dirapatkan pada ≤900px.
- `tests/Feature/ValidationLocaleTest.php` ditambahkan (2 test) agar pesan Indonesia tidak regresi.

Catatan: `lang/` wajib ikut ZIP rilis; lihat `AGENTS.md` bagian 10.1.

### 4.11 Database produksi tertinggal migration & header artikel

**Status: `[SELESAI]` (7 Desember 2026).**

- Dump produksi 7 Nov 2026 baru 41 migration; kolom `image_alt`, `focal_x`,
  `focal_y` (dan `focal_zoom` di `works`) belum ada, sehingga simpan anggota,
  karya, dan artikel dari dashboard gagal `SQLSTATE[42S22] Unknown column`.
- Migration idempoten `2026_12_07_000001_ensure_media_metadata_columns.php`
  menambah kolom yang hilang tanpa menyentuh data. **Wajib jalankan
  `php artisan migrate --force` saat deploy.**
- Test regresi `tests/Feature/SchemaMetadataTest.php` (2 test) menjaga skema.
- Header artikel (`layouts/public-articles.blade.php`) disamakan dengan header
  publik utama; menu **Artikel** ditambahkan di header desktop & mobile
  (beranda dan artikel); header sticky di mobile (ganti `overflow-x:hidden`
  menjadi `clip`).
- Detail: `docs/TASK-DB-ARTIKEL-HEADER.md`.

### 4.12 Article Studio fase 1 (Beta 2.0)

**Status: `[SELESAI]` (16 Desember 2026, sudah di-deploy ke produksi).**

- Buat/edit artikel tidak lagi memakai modal. Ada route halaman `dashboard/articles/create` dan `dashboard/articles/{article}/edit` yang memakai `layouts.admin` dan view baru `resources/views/admin/article-studio.blade.php`.
- `ArticleController` menambah `createPage()`/`editPage()`, memuat relasi `user:id,name` pada daftar, dan pencarian judul + slug.
- Daftar artikel (`articles.blade.php`) sekarang menampilkan author, nomor halaman, debounce pencarian, dan tombol "Coba lagi" yang berfungsi.
- Perbaikan bug pada paket patch asal: status artikel terbit kini bisa diturunkan ke draf (dengan konfirmasi), jadwal publikasi tidak lagi bergeser 7 jam (konversi UTC → waktu lokal), impor tempel teks Google Docs dan slider fokus gambar dipertahankan, input file direset setelah simpan.
- Pratinjau artikel memakai Blob HTML di tab baru (client-side, tanpa endpoint baru); draf bisa dipratinjau tanpa menerbitkan.
- QA browser lokal 16 Des 2026 selesai (login, daftar, buat, draf, terbit, turunkan ke draf, pratinjau, impor tempel, fokus gambar, hapus). Dua bug ditemukan & diperbaiki: tag penutup HTML literal di script inline (merusak halaman bila ada injektor skrip) dan label dialog konfirmasi yang selalu "Hapus". Lihat `DEVELOPMENT_LOG.md` 15.1.
- Belum ada: autosave, working copy artikel terbit, revisi, collaborator, last editor (`updated_by`), self-host HugeRTE, preview server-side.
- Rencana lengkap: `docs/BETA-2.0-CONTENT-MANAGEMENT-IMPLEMENTATION.md`.

### 4.13 Redesign Studio + artikel publik + /karya (16 Desember 2026)

**Status: `[SELESAI]` (16 Desember 2026, sudah di-deploy ke produksi).**

- Studio: command bar sticky + status simpan, mode fokus, statistik kata/karakter/menit baca, counter judul & excerpt, judul auto-grow, dropzone gambar, titik fokus klik/seret pada pratinjau, pratinjau kartu artikel, tombol jadwal cepat, pintasan `Ctrl+S` / `Ctrl+Shift+P` / `Esc`, animasi masuk anime.js (CDN, hormati `prefers-reduced-motion`).
- Halaman artikel: hero editorial, meta-bar pil kaca, kolom 68ch + drop cap, daftar isi akordeon (`<details>`), anchor subjudul, salin kode, lightbox gambar, kartu terkait memakai titik fokus.
- `/karya`: hero "Dari ide, jadi karya." + statistik, kartu artikel dengan chip tanggal dan excerpt clamp.
- Header publik diseragamkan (pil kaca + menu mobile) di beranda, artikel, `/karya`, dan halaman error 404/503.
- Navbar publik dipindahkan ke partial bersama `partials/public-nav{,-style,-script}.blade.php` dan dipakai semua halaman publik (beranda, visi-misi, anggota, FAQ, karya, artikel, error 404/503); `/pendaftaran` tetap tanpa navbar. Status aktif mengikuti route, termasuk `/karya?filter=artikel` dan `/artikel/{slug}` → "Artikel". Detail: `DEVELOPMENT_LOG.md` §17.
- Verifikasi: render Blade, `node --check` semua inline script, `php artisan test` → 124 passed (1255 assertions), QA browser desktop 1440 px & mobile 566 px (computed style nav identik + menu mobile buka/tutup), tema terang & gelap. Detail: `DEVELOPMENT_LOG.md` §16–§17.
- Follow-up 16 Des: header beranda tidak mengikuti scroll karena aturan `overflow-x:hidden` di `body` membuat scroll container semu. Source diperbaiki ke `overflow-x:clip`, diuji, dan dideploy ke produksi melalui aaPanel. Detail: `DEVELOPMENT_LOG.md` §19.
- Sisa: autosave/revisi/collaborator.

### 4.14 Update GitHub 22 Desember 2026 (Miscellaneous, `show_soon`, redesign)

**Status: `[SELESAI - lokal, belum deploy]` (23 Desember 2026).** Sumber:
`arpaawasheree/admin@65844dd5` (22 Des 2026). Detail: `DEVELOPMENT_LOG.md` §21.

- Miscellaneous: halaman dashboard desktop React95 untuk mengelola aplikasi
  mini (unggah HTML/ZIP statis atau URL HTTPS; persetujuan Developer; viewer
  tersandbox; CSP khusus konten). Aplikasi PHP disimpan privat tetapi belum
  punya runtime terisolasi. Test: `MiscellaneousTest`.
- Karya: kolom `works.show_soon` + tag "Segera hadir" untuk karya programming
  tanpa Demo/Repo.
- Artikel: fix `src` gambar relatif HugeRTE di `ArticleHtmlSanitizer`
  (`normalizeImageSrc`), `ArticleController` memuat `user:id,name` dan path
  upload relatif; test panel penulis, Ctrl+S, pratinjau tersanitasi.
- UI/redesign dibersihkan; heading 503 diselaraskan dengan test remote;
  README dibersihkan.
- Verifikasi: `php -l` 166 file OK; `npm run build` sukses; full suite
  **136 passed (1440 assertions)** per 27 Des 2026 (termasuk test loading screen beranda).
- Migration baru belum dijalankan di DB lokal (MySQL XAMPP mati):
  `2026_12_17_000001_add_show_soon_to_works_table`,
  `2026_12_22_000001_create_miscellaneous_apps_table`. Backup DB lalu
  `php artisan migrate --force` saat MySQL lokal dinyalakan.

### 4.15 Music Player Beta 2.0 (28 Desember 2026)

**Status: `[SELESAI - lokal, belum deploy]`.** Detail: `docs/MUSIC_PLAYER_*.md` dan `DEVELOPMENT_LOG.md` bagian 25.

- Addon mandiri `addons/music-player` (React + Shadow DOM + CSS `?inline`, satu `DocumentHost` + satu `HTMLAudioElement`) dipasang di beranda, halaman statis (kecuali pendaftaran), artikel, dan dashboard untuk pengguna `music.view`. Host hanya mounting point, config `MusicPlayerHost`, dan adapter data `resources/js/music-player/source.js`.
- Permission `music.view` (Developer, Penanggung Jawab, Member) dan `music.manage` (Developer, Penanggung Jawab); migration idempoten `2026_12_28_000001_add_music_permissions`; `LevelAccessSeeder` memuat 25 izin Developer.
- Library beta privat di `data/music` (`tracks.json` + `audio/` + `covers/`) lewat kontrak `MusicLibrary`/`JsonMusicLibrary` (lock + tulis atomic), tanpa tabel database. Audio divalidasi ekstensi + MIME (MP3/M4A/OGG/WAV); cover di-decode ulang GD (JPEG/PNG/WebP, maks 2 MB/4096x4096/16 MP, SVG ditolak). Streaming Range 206 dengan `nosniff` dan `private, no-store`.
- Visibilitas: publik = `published` + `show_public`; katalog player dashboard = bukan `archived` + `show_dashboard`; halaman kelola = semua lagu + `can_manage`. Endpoint dipisah: `/dashboard/music/tracks` dan `/dashboard/music/library`.
- Halaman `/dashboard/music`: CRUD, unggah audio/cover, lirik LRC, urutan, status, penempatan, preview, durasi otomatis dari metadata browser (dapat disunting). Member hanya melihat dan memutar; tombol mutasi tidak dirender untuk Member. Mutasi memanggil `SmagaMusicPlayer.refresh()`; hapus lagu melepas lagu aktif dan menghentikan audio.
- Perbaikan sampingan: `refreshBadges()` layout admin tidak memanggil endpoint inbox/recruitment untuk pengguna tanpa izin (menghilangkan 403 di konsol Member).
- Verifikasi: `MusicTest` 6 passed (108 assertions), `LevelAccessTest` 20 passed (754 assertions), `PublicSiteTest` 13 passed (127 assertions), full suite **142 passed (1599 assertions)**; `npm run build` sukses; Edge/CDP 9/9 skenario lulus (0 error, 0 HTTP >= 400, 0 request gagal).
- Deploy: backup DB, pastikan `data/music` writable dan di luar `public/`, jalankan `php artisan migrate --force` (termasuk migration musik), `php artisan optimize`, sertakan `public/build`; jangan unggah `.env`, `storage/`, `public/storage`, `public/.user.ini`; jangan menimpa `data/music` saat deploy. Setelah deploy, uji tambah/putar/hapus lagu uji dengan akun Developer/PJ/Member lalu bersihkan.
- Lanjutan (belum dikerjakan): library Supabase, repeat mode, playlist multi-daftar, verifikasi beban multi-admin, transkode audio (keputusan terpisah). **Belum di-deploy.**

### 4.16 Music Player versi berikutnya (1 Januari 2027)

**Status: `[SELESAI - lokal, belum deploy]`.** Detail: `docs/MUSIC_PLAYER_NEXT_VERSION_PLAN.md` (bagian 11 dan 13) dan `DEVELOPMENT_LOG.md` bagian 38. Tidak ada migration/endpoint baru; file audio server tidak diubah.

- **Parser metadata opsional** (`addons/music-player/src/core/metadata/`, `resources/js/music-admin.jsx`): MP3 ID3v2.2/2.3/2.4 + fallback ID3v1, M4A, OGG Vorbis/Opus, WAV RIFF/ID3; hasil `{ ok, reason, format, title, artist, album, lyrics, duration, cover }`; never throws. Tombol "Gunakan metadata file" + modal pratinjau; checkbox default hanya field kosong; Batal/Escape tanpa perubahan; cover blob menjadi `File` dengan preview + revoke; flag `metadataParser` di `#music-admin-config`. Memilih audio tidak auto-mengisi judul/artis/album/cover; durasi tetap terdeteksi otomatis.
- **Equalizer + Web Audio** (`equalizer.js`, `audio-graph.js`, `audio-engine.js`): 5 band 60/230/910/3600/14000 Hz, 6 preset (`flat`/`bass`/`vocal`/`rock`/`pop`/`custom`), gain -12..+12 dB, preamp headroom, bypass default nonaktif, graph lazy + satu `MediaElementAudioSourceNode`, fallback + `audioNotice`, preferensi `eqEnabled`/`eqPreset`/`eqBands` per area.
- **Waveform** (`waveform.js`): default statis amplitudo nyata (offline decode 11025 Hz, RMS+peak, 60 bar, batas 15 menit, fallback sintetis), cache localStorage per area/`updated_at`/versi (maks 200, LRU, quota-safe), dinamis `AnalyserNode` via rAF ~30 fps yang berhenti saat paused/tab tersembunyi, toggle Statis/Dinamis, persistensi `waveformMode`, reduced-motion.
- **Rich Presence** (`media-session.js`, `presence.js`, `index.jsx`): Media Session metadata/artwork/playback/position state + action handler; artwork dashboard blob URL + revoke; `SmagaMusicPlayer.version = '2.1.0'`; API `getNowPlaying()`, `setEqualizerEnabled/Preset/Band`, `resetEqualizer`, `setWaveformMode`; event `smaga:music-player-state`.
- **Tampilan & host**: `appearance.theme = ninja`, `fallbackArtworkUrl = asset('images/logo-administrator-transparan.png')`, fitur host `equalizer`/`waveform`/`mediaSession`; `config/music.php` flag `metadataParser`; CSS addon ditulis ulang (dock miring, panel gelap, tab/equalizer, mobile 640px, focus, reduced-motion).
- **Verifikasi**: `node --test tests/js/music-player.test.mjs` 12 passed; `MusicTest` 7 passed (122 assertions); `LevelAccessTest` 20 passed (760 assertions); `PublicSiteTest` 14 passed (170 assertions); full suite **149 passed (1739 assertions)**; `php -l` bersih; `npm run build` sukses (manifest memuat `host-*.js`, `music-admin-*.js/css`). QA browser untuk fitur baru (metadata modal, EQ, waveform dinamis, Media Session, tampilan `ninja` 390px) **belum dilakukan**.
- **Deploy**: tidak perlu migration baru; sertakan `public/build` hasil build terbaru; tidak perlu dependency baru. Setelah deploy, lakukan QA browser fitur baru lalu bersihkan data uji. Jangan ubah `.env`/`storage/`/`public/storage`/`public/.user.ini` atau file audio di `data/music`.

---

## 5. P3 - Usulan (belum tentu dikerjakan)

> Bagian ini adalah usulan, bukan permintaan user yang tercatat. Jangan mengerjakan tanpa persetujuan.

1. **Pecah `welcome.blade.php`** menjadi partial/komponen agar lebih mudah dirawat.
2. **Pindahkan query dari Blade ke controller/service**.
3. **Hapus duplikasi fallback array vs seeder**.
4. **Tambahkan test khusus maintenance + sitemap**:
   - sitemap tetap 200 saat maintenance,
   - halaman publik 503 saat maintenance.
5. **Tambahkan test bahwa favicon link ada di layout error**.
6. **Tambahkan test bahwa file gambar fallback benar-benar ada**. `[SELESAI]` — `PublicSiteTest` memverifikasi file fallback artikel/karya.
7. **Tambahkan panduan kontribusi** dan checklist rilis di `docs/`.
8. **Aktifkan CSP bertahap** setelah inline script dipindahkan/nonce.
9. **Optimasi gambar statis** (kompres `public/images` yang besar).
10. **Tambahkan placeholder gambar** yang konsisten.
11. **Aktifkan `SESSION_SECURE_COOKIE=true`** di produksi bila HTTPS sudah stabil (menurut docs deploy).
12. **Tambahkan monitoring uptime** untuk `/up`.

---

## 6. Checklist sebelum deploy berikutnya

> Rencana lengkap + status SQLite → MySQL: `docs/PLAN-DEPLOY-AAPANEL-MYSQL.md`.

1. Backup database (phpMyAdmin atau menu Backup).
2. Backup `.env` produksi secara aman.
3. Pastikan ZIP hanya berisi kode dan tidak menimpa:
   - `.env`
   - `storage/`
   - `public/storage`
   - `public/.user.ini`
4. Jalankan test lokal:
   - `php artisan route:clear` dulu (hindari cache route stale),
   - `php artisan test --filter=MusicTest`
   - `php artisan test --filter=PublicSiteTest`
   - `php artisan test --filter=SitemapTest`
   - `node --test tests/js/music-player.test.mjs` (target: 12 passed)
   - `php artisan test` (target: 149 passed, 1739 assertions, 0 gagal)
5. Build asset:
   - `npm run build`
   - pastikan `public/build/manifest.json` ada dan memuat entry `addons/music-player/src/host.jsx` serta `resources/js/music-admin.jsx`.
6. Cek sintaks file yang diubah:
   - `php -l <file>`
7. Pastikan folder `data/music` ada di luar `public/`, dapat ditulis user PHP, dan tidak ikut tertimpa isi library saat deploy (sertakan `data/music/.gitkeep`).
8. Deploy.
9. Di produksi:
   - `php artisan migrate --force` (WAJIB bila belum: update 22 Des 2026
     membawa `2026_12_17_000001_add_show_soon_to_works_table` dan
     `2026_12_22_000001_create_miscellaneous_apps_table`; Music Player
     membawa `2026_12_28_000001_add_music_permissions`; backup DB dulu),
   - `php artisan optimize`,
   - `php artisan storage:link` (hanya jika perlu),
   - cek `/up`,
   - cek login,
   - cek gambar,
   - cek sitemap,
   - cek halaman error/maintenance,
   - cek `/musik/tracks` (JSON 200) dan alur tambah/putar/hapus lagu uji di `/dashboard/music` dengan akun Developer/PJ/Member (lalu bersihkan data uji).
10. Catat perubahan di `DEVELOPMENT_LOG.md`.
11. Perbarui `TODO.md` (tandai item selesai).

---

## 7. Hal yang jangan dilakukan

- Jangan `migrate:fresh`.
- Jangan mengganti `APP_KEY` produksi.
- Jangan menimpa `.env` produksi dengan `.env` lokal.
- Jangan menghapus `storage/` atau `public/storage`.
- Jangan menimpa `public/.user.ini`.
- Jangan mengunggah `node_modules/` atau `vendor/` lokal.
- Jangan menyertakan dump database (`*.sql`) atau `.env` lokal ke ZIP rilis; keduanya berisi data/kredensial sensitif.
- Jangan menambahkan upload server-side ke alat kompres/jernih.
- Jangan mengklaim fitur "Jernih" sebagai AI.
- Jangan mengubah layout desktop saat memperbaiki mobile.
- Jangan menghapus tabel/data tanpa backup.
- Jangan menaruh password/kredensial di dokumentasi atau kode.
- Jangan memindahkan file musik ke `public/` atau `storage/app/public`, dan jangan menimpa folder `data/music` saat deploy.

---

## 8. Definisi selesai (Definition of Done)

Sebuah pekerjaan dianggap selesai jika:

- Perubahan sesuai permintaan dan tidak melanggar aturan di atas.
- Tidak ada error sintaks (`php -l`) dan test terkait lulus.
- Tidak ada regresi pada halaman publik utama dan dashboard.
- Perubahan mobile tidak menggeser desktop.
- Tidak ada kredensial baru yang bocor.
- `DEVELOPMENT_LOG.md` diperbarui.
- Item terkait di `TODO.md` ditandai selesai atau diberi catatan.

---

## 9. Loading screen beranda (27 Desember 2026)

- `[SELESAI - lokal]` Loading screen `/` ditulis ulang mengikuti referensi Endfield: latar gelap + kontur, aksen kuning `#fffa00`, progress vertikal (landscape) / horizontal (portrait), logo `gemini-svg.svg`, sprite `Sprite-0001 (1).gif`, persentase jujur dari aset nyata.
- Tampil di **setiap reload** beranda (tanpa `sessionStorage`), durasi total ~6,1-6,7 dtk (min 4000 ms + tahan 250 ms + keluar 1900 ms), fail-safe aset 5000 ms dan fallback head 8000 ms, `prefers-reduced-motion` melewati loader.
- Temuan audit `anti-slop/audit-001-2026-12-27.md` #1-#4 sudah ditindaklanjuti; detail di `DEVELOPMENT_LOG.md` bagian 22.
- Belum di-deploy. Setelah deploy, cek visual desktop + mobile di produksi dan pastikan server tidak meng-cache HTML beranda secara agresif.
- Catatan lingkungan: MySQL XAMPP lokal mati; backup DB lokal sebelum `php artisan migrate --force` (tiga migration masih pending: `show_soon`, `miscellaneous_apps`, `add_music_permissions`).
