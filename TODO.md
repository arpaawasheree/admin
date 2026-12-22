# TODO - Administrator Smaga

Dokumen ini berisi pekerjaan yang belum selesai, bug yang masih ada, fitur yang direncanakan, dan prioritas pengerjaan berikutnya.

Legenda prioritas:

- **P0** = blocker produksi; segera.
- **P1** = penting; sebelum rilis berikutnya.
- **P2** = perbaikan kualitas; boleh menyusul.
- **P3** = usulan/opsional; belum tentu dikerjakan.

Status: `[TERBUKA]`, `[DIAGNOSIS]`, `[SEBAGIAN]`, `[USULAN]`.

---

## 0. Pembaruan verifikasi 16 Desember 2026

Project lokal sudah berjalan di `http://127.0.0.1:8000` dengan database lokal `administrator_smaga_local` (dump 16 Des) dan akun Developer lokal terpisah (akun `arpaa` tidak diubah). Detail lengkap ada di `docs/ANALISIS-PASCA-HANDOVER-2026-12-16.md`.

**Temuan baru dari perubahan pasca-handover (belum diperbaiki):**

| Prioritas | Item | Status |
|---|---|---|
| P1 | Gambar body yang diunggah lewat HugeRTE kehilangan `src` saat artikel disimpan: endpoint upload mengembalikan URL absolut, sedangkan `ArticleHtmlSanitizer` hanya menerima path relatif | `[TERBUKA]` |
| P1 | `Ctrl+S` di Article Studio selalu memanggil `save('draft')`; pada artikel terbit memicu konfirmasi turun ke draf | `[TERBUKA]` |
| P2 | Panel penulis artikel baru menampilkan “Penulis artikel” (inisial P) sampai halaman edit dimuat ulang | `[TERBUKA]` |
| P2 | Belum ada autosave/working copy/revisi; hanya peringatan `beforeunload` | `[TERBUKA]` |
| P2 | Pratinjau artikel memakai HTML editor tanpa sanitasi di Blob tab baru | `[TERBUKA]` |
| P2 | HugeRTE & anime.js bergantung CDN eksternal; bila gagal, editor tidak termuat | `[TERBUKA]` |
| P2 | Test suite lokal: 114 lulus, 2 gagal (`ArticleTest.php:177` ekspektasi HugeRTE lama; `PublicSiteTest.php:235` ekspektasi `.webp` tanpa query `?v=`) | `[TERBUKA]` |

**Terverifikasi sudah beres di lokal:** favicon ada di `errors/smaga-layout.blade.php`; teks artefak `;..` tidak ada di halaman 404; `resources/js/app.js` tidak lagi mengimpor modul Flappy Bird yang hilang; `public/storage` junction valid; 6 dokumen handover dipulihkan; **halaman 404 publik (HTTP 404 + layout/navbar/favicon) dan halaman maintenance (HTTP 503 + `Retry-After: 60`, `/login` + dashboard + `/sitemap.xml` tetap terbuka) sudah diuji live di lokal dan berfungsi** (lihat `DEVELOPMENT_LOG.md` bagian 8.7).

**Catatan:** `/dashboard/activity-logs` bukan route yang ada; route log aktivitas adalah `/dashboard/logs`. Tiga contoh gambar statis masih 404 di beranda/karya: `images/activity/documentation.jpg`, `images/activity/coding-night.jpg`, `images/karya/karya-jn.jpg` (bagian dari item 2.2).

---

## 1. Ringkasan prioritas

| Prioritas | Item | Status |
|---|---|---|
| P0 | Login produksi `arpaa` gagal | `[TERBUKA]` |
| P0 | Banyak gambar produksi hilang/rusak | `[TERBUKA]` |
| P0 | Favicon tidak muncul di halaman error/maintenance | `[SEBAGIAN]` (link sudah ada di layout error; verifikasi produksi tersisa) |
| P1 | Gambar body HugeRTE kehilangan `src` saat disimpan (URL absolut vs sanitizer) | `[TERBUKA]` |
| P1 | `Ctrl+S` di Article Studio selalu menyimpan sebagai draf | `[TERBUKA]` |
| P1 | Runtime PHP terisolasi untuk aplikasi Miscellaneous | `[TERBUKA]` (PHP tersimpan privat, eksekusi tetap dinonaktifkan sampai runtime terisolasi tersedia) |
| P2 | 2 test gagal karena ekspektasi lama (`ArticleTest`, `PublicSiteTest`) | `[TERBUKA]` |
| P1 | `resources/js/app.js` mengimpor modul Flappy Bird yang tidak ada | `[SELESAI]` (16 Des 2026: impor sudah dihapus, build sukses) |
| P1 | Teks ` ;..` muncul di halaman 404 | `[SELESAI]` (16 Des 2026: source & render bersih) |
| P1 | Lorem ipsum sementara di kartu karya | `[TERBUKA]` |
| P2 | Panel penulis artikel baru menampilkan “Penulis artikel” sampai reload | `[TERBUKA]` |
| P2 | Pratinjau artikel belum disanitasi; HugeRTE/anime.js bergantung CDN | `[TERBUKA]` |
| P2 | `public/build` tidak sinkron dengan source | `[SELESAI LOKAL]` (22 Des 2026: build Vite sukses dan entrypoint Miscellaneous direferensikan dengan `@vite`) |
| P2 | Verifikasi symlink `public/storage` produksi | `[TERBUKA]` |
| P2 | Dokumentasikan kredensial/nama database final | `[TERBUKA]` |
| P2 | Pastikan `memory_limit=512M` bertahan setelah restart | `[TERBUKA]` |
| P3 | Rapikan aset eksperimental (Flappy/emulator) | `[USULAN]` |
| P3 | Tambah test maintenance/sitemap | `[USULAN]` |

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

Catatan: daftar ini dari source lokal. Produksi bisa berbeda; cek langsung. `[BELUM VERIFIKASI]`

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

> **Status 16 Des 2026:** `resources/views/errors/smaga-layout.blade.php` sudah memiliki `<link rel="icon" type="image/png" href="{{ asset('images/logo-administrator.png') }}">` dan `<link rel="apple-touch-icon" ...>`. `public/favicon.ico` (363.130 byte) dan `public/images/logo-administrator.png` ada di lokal. Yang tersisa: verifikasi di produksi. `[BELUM VERIFIKASI]`

**Gejala:** halaman 403/404/503 dan maintenance tidak menampilkan favicon. `(source)`

**Penyebab:**

- `resources/views/errors/smaga-layout.blade.php` tidak punya `<link rel="icon">`. `(source)`
- `welcome.blade.php` memakai `favicon.png`, sedangkan layout admin/artikel memakai `images/logo-administrator.png`. `(source)`
- Produksi pernah memiliki `favicon.ico` 0 byte dan tidak punya `favicon.png`. `(percakapan)`

**Rencana perbaikan:**

1. Tambahkan link favicon di `errors/smaga-layout.blade.php`, konsisten dengan layout lain:

   ```blade
   <link rel="icon" type="image/png" href="{{ asset('images/logo-administrator.png') }}">
   <link rel="apple-touch-icon" href="{{ asset('images/logo-administrator.png') }}">
   ```

2. Pilih satu sumber favicon yang konsisten:
   - Opsi A: semua layout memakai `favicon.ico` + `favicon.png` yang valid.
   - Opsi B: semua layout memakai `images/logo-administrator.png` (rekomendasi sebelumnya).
3. Pastikan file di produksi benar-benar ada dan ukurannya > 0.
4. Jangan mengharapkan Google langsung memperbarui favicon; butuh waktu.

**Kriteria selesai:**

- Tab browser menampilkan favicon di `/`, `/login`, dashboard, 404, 503.
- `https://domain/favicon.ico` dan/atau logo mengembalikan 200 dengan ukuran wajar.
- Google Search Console tidak melaporkan error favicon.

---

## 3. P1 - Penting sebelum rilis berikutnya

### 3.1 2 test keamanan gagal karena `APP_URL`

> **Catatan 16 Des 2026:** dengan `.env` lokal (`APP_URL=http://127.0.0.1:8000`), `SecurityTest` tidak lagi menjadi kegagalan. Hasil `php artisan test` terbaru: **114 lulus, 2 gagal** — `ArticleTest.php:177` (ekspektasi HugeRTE/impor Google Docs/upload handler lama di `/dashboard/articles`) dan `PublicSiteTest.php:235` (`toEndWith('.webp')` gagal karena URL turunan kini `...webp?v=<hash>`). Detail di bagian 0 dan `DEVELOPMENT_LOG.md` bagian 8. Teks di bawah adalah catatan historis 5 Des 2026.

**Gejala:**

```text
Tests: 2 failed, 115 passed (1178 assertions)
- SecurityTest baris 43 (HSTS)
- SecurityTest baris 71 (trusted proxy)
```

**Penyebab yang sudah dipastikan:**

- `SecurityTest` memakai `$this->get('/')`.
- Laravel membentuk URL absolut dengan `url()`.
- `url()` memakai `APP_URL`.
- `.env` lokal berisi `APP_URL=https://administrator.sman3-slo.sch.id`.
- Akibatnya semua request test dianggap HTTPS: HSTS terkirim dan `isSecure()` true.

**Perbaikan yang disarankan:**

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

**Kriteria selesai:**

- `SecurityTest` lulus semua.
- Full suite 117 lulus.
- Tidak mengubah perilaku produksi.

**Catatan:** jangan mengubah test agar "menerima" HTTPS; perbaiki lingkungan test. Setelah itu, verifikasi juga perilaku `TRUSTED_PROXIES` di produksi.

---

### 3.2 `resources/js/app.js` mengimpor modul yang tidak ada — `[SELESAI 16 Des 2026]`

> **Status 16 Des 2026:** `resources/js/app.js` saat ini hanya mengimpor `./bootstrap`; komentar di file menyatakan import `./plugins/flappyBird` sudah dihapus. Build percobaan ke folder sementara sukses. Tidak perlu tindakan lebih lanjut untuk item ini; lihat 4.1 untuk status `public/build`.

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

### 3.3 Teks artefak di halaman 404 — `[SELESAI 16 Des 2026]`

> **Status 16 Des 2026:** `resources/views/errors/404.blade.php` sudah tidak memuat karakter tersebut; render 404 kustom tidak menampilkan artefak `;..`. Tidak ada perubahan lebih lanjut.

**Gejala:** karakter ` ;..` tampil setelah section di halaman 404.

**Lokasi:** `resources/views/errors/404.blade.php`, setelah `</section>`.

**Perbaikan:** hapus karakter tersebut.

**Kriteria selesai:**

- Halaman 404 tidak menampilkan teks aneh.
- Tidak ada perubahan layout.

---

### 3.4 Lorem ipsum sementara di kartu karya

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

### 3.5 Gambar body HugeRTE kehilangan `src` saat artikel disimpan (P1)

**Gejala:** gambar yang disisipkan lewat toolbar Image di Article Studio hilang (hanya tersisa `<img alt="...">`) setelah artikel disimpan.

**Penyebab (terverifikasi 16 Des 2026):**

- `ArticleController::uploadImage()` mengembalikan `Storage::disk('public')->url($path)` → URL absolut `http://.../storage/article-images/...`.
- `resources/views/admin/article-studio.blade.php` (`uploadHandler`) memakai `data.location` apa adanya sebagai `src` gambar di editor.
- `App\Services\ArticleHtmlSanitizer::isSafeImage()` hanya menerima URL yang diawali `storage/`, `/storage/`, `images/`, atau `/images/`; URL absolut `http://...` ditolak sehingga atribut `src` dihapus saat `store()`/`update()`.

**Opsi perbaikan (belum dieksekusi, perlu persetujuan):**

1. Kembalikan path relatif `/storage/...` dari `uploadImage()` (dan sesuaikan test terkait), atau
2. Terima URL absolut yang same-origin di sanitizer lalu normalkan menjadi path relatif `/storage/...`, atau
3. Keduanya (paling aman).

**Kriteria selesai:** gambar yang diunggah lewat toolbar editor tetap tampil di editor, pratinjau, dan halaman publik setelah artikel disimpan; test regresi untuk upload gambar body lulus.

---

### 3.6 `Ctrl+S` di Article Studio selalu menyimpan sebagai draf (P1)

**Gejala:** pada artikel berstatus terbit, menekan `Ctrl+S` memicu konfirmasi “Turunkan artikel ke draf?”; jika dikonfirmasi artikel turun dari publik.

**Penyebab (source, 16 Des 2026):**

- Handler `keydown` di `resources/views/admin/article-studio.blade.php` memanggil `save('draft')` untuk `Ctrl/Cmd+S`.
- `save(status)` menampilkan konfirmasi turun draf bila `status === 'draft' && wasPublished`.

**Rencana perbaikan:** simpan sesuai status artikel saat ini (draf → `save('draft')`; terbit → `save('published')` dengan konfirmasi “Simpan perubahan artikel terbit?”), lalu perjelas label/tooltip tombol. **Kriteria selesai:** `Ctrl+S` tidak pernah menurunkan artikel terbit ke draf tanpa aksi eksplisit “Turunkan ke draf”.

---

## 4. P2 - Kualitas dan operasional

### 4.1 Sinkronkan `public/build` `[SELESAI LOKAL 22 Des 2026]`

- `npm run build` berhasil setelah entrypoint React Miscellaneous ditambahkan.
- `resources/views/admin/miscellaneous.blade.php` memakai `@vite('resources/js/miscellaneous.jsx')`; halaman memakai manifest dan aset hasil build.
- `public/build` tetap harus disertakan dalam paket rilis setelah build. Folder ini diabaikan Git, jadi pastikan proses packaging mengambil aset hasil build dari workspace.
- Jangan mengunggah `node_modules/` atau mengedit file hasil build secara manual.

### 4.2 Verifikasi symlink `public/storage` produksi

- Produksi pernah melaporkan "link already exists". `(percakapan)`
- Belum dipastikan itu symlink valid. `[BELUM VERIFIKASI]`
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

- Selaraskan `welcome.blade.php`, `layouts/admin.blade.php`, `layouts/public-articles.blade.php`, dan `errors/smaga-layout.blade.php`.
- Pilih satu sumber kebenaran.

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

### 4.8 Audit aset eksperimental

- `resources/js/plugin/burung.js`
- `resources/js/gbemu.html`
- `resources/views/flappybird.blade.php`

Tidak ada route/referensi aktif. `(source)`
Putuskan: hapus, arsipkan, atau integrasikan dengan benar.

### 4.9 Panel penulis artikel baru & pratinjau (P2, temuan 16 Des 2026)

- **Penulis artikel baru:** `fillForm()` memakai fallback “Penulis artikel” karena response `store()` belum memuat relasi `user`; setelah redirect ke halaman edit baru tampil benar. Perbaiki dengan mengirim data user pada response `store()` atau memakai nama user yang dirender server.
- **Pratinjau:** `buildPreviewHtml()` memakai HTML editor tanpa sanitasi di Blob tab baru. Pertimbangkan sanitasi server-side (mis. endpoint preview) atau sandbox iframe, dan tambahkan fallback/pesan yang jelas bila CDN HugeRTE gagal dimuat.
- **Autosave/working copy:** belum ada; pertimbangkan draft lokal atau revisi bila disetujui user.

### 4.10 Konsistensi build dan aset `[SELESAI LOKAL 22 Des 2026]`

Entrypoint Miscellaneous menggunakan Vite dan build lokal sudah sinkron. Pertahankan `npm run build` serta sertakan `public/build` pada paket rilis.

### 4.11 Verifikasi ZIP dengan ekstensi `ZipArchive`

PHP CLI pada lingkungan ini tidak memiliki ekstensi ZIP. Jalur yang menolak ZIP dengan pesan yang jelas sudah tercakup test; ekstraksi ZIP valid serta kasus path traversal/symlink tetap perlu dijalankan pada lingkungan yang memiliki `ZipArchive`.

### 4.12 Runtime PHP terisolasi untuk Miscellaneous

- File PHP diunggah ke penyimpanan privat, tetapi tidak dieksekusi dan tidak dapat diaktifkan.
- Jangan menjalankan file tersebut melalui Laravel/PHP-FPM.
- Implementasi hanya dapat dilanjutkan setelah runtime/container terisolasi tersedia dan endpoint integrasinya disepakati.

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
6. **Tambahkan test bahwa file gambar fallback benar-benar ada**.
7. **Tambahkan panduan kontribusi** dan checklist rilis di `docs/`.
8. **Aktifkan CSP bertahap** setelah inline script dipindahkan/nonce.
9. **Optimasi gambar statis** (kompres `public/images` yang besar).
10. **Tambahkan placeholder gambar** yang konsisten.
11. **Aktifkan `SESSION_SECURE_COOKIE=true`** di produksi bila HTTPS sudah stabil (menurut docs deploy).
12. **Tambahkan monitoring uptime** untuk `/up`.

---

## 6. Checklist sebelum deploy berikutnya

1. Backup database (phpMyAdmin atau menu Backup).
2. Backup `.env` produksi secara aman.
3. Pastikan ZIP hanya berisi kode dan tidak menimpa:
   - `.env`
   - `storage/`
   - `public/storage`
   - `public/.user.ini`
4. Jalankan test lokal:
   - `php artisan test --filter=PublicSiteTest`
   - `php artisan test --filter=SitemapTest`
   - `php artisan test` (setelah `APP_URL` test diperbaiki)
5. Build asset:
   - `npm run build`
   - pastikan `public/build/manifest.json` ada.
6. Cek sintaks file yang diubah:
   - `php -l <file>`
7. Deploy.
8. Di produksi:
   - `php artisan migrate --force` (hanya jika ada migration baru),
   - `php artisan optimize`,
   - `php artisan storage:link` (hanya jika perlu),
   - cek `/up`,
   - cek login,
   - cek gambar,
   - cek sitemap,
   - cek halaman error/maintenance.
9. Catat perubahan di `DEVELOPMENT_LOG.md`.
10. Perbarui `TODO.md` (tandai item selesai).

---

## 7. Hal yang jangan dilakukan

- Jangan `migrate:fresh`.
- Jangan mengganti `APP_KEY` produksi.
- Jangan menimpa `.env` produksi dengan `.env` lokal.
- Jangan menghapus `storage/` atau `public/storage`.
- Jangan menimpa `public/.user.ini`.
- Jangan mengunggah `node_modules/` atau `vendor/` lokal.
- Jangan menambahkan upload server-side ke alat kompres/jernih.
- Jangan mengklaim fitur "Jernih" sebagai AI.
- Jangan mengubah layout desktop saat memperbaiki mobile.
- Jangan menghapus tabel/data tanpa backup.
- Jangan menaruh password/kredensial di dokumentasi atau kode.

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
