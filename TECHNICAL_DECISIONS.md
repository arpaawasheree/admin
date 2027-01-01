# TECHNICAL DECISIONS - Administrator Smaga

Dokumen ini menjelaskan arsitektur, alasan pemilihan teknologi, struktur database, dependensi, dan keputusan teknis penting.

Prinsip penulisan:

- Fakta dicek ke source.
- Alasan yang tidak pernah dinyatakan eksplisit dalam percakapan ditulis sebagai "alasan yang dapat disimpulkan", bukan diklaim sebagai keputusan resmi.
- Informasi produksi yang belum dicek ditandai `[BELUM VERIFIKASI]`.

---

## 1. Arsitektur umum

Project adalah **monolith Laravel** dengan pola MVC klasik:

```text
Request
  -> global middleware (TrustProxies, SecurityHeaders)
  -> route (routes/web.php)
  -> route middleware (auth, permission, throttle, maintenance)
  -> controller / closure
  -> model (Eloquent) + support/service
  -> Blade view atau JSON response
  -> response + security headers
```

Karakteristik:

- **Satu aplikasi, satu database.** Tidak ada API publik terpisah, tidak ada SPA, tidak ada microservice.
- **Blade server-side rendering** untuk halaman publik dan admin.
- **JSON response** untuk operasi CRUD admin (fetch/Axios), dengan format umum `{ "ok": true, "data": ... }` atau `{ "ok": false, "message": ... }`.
- **Satu file route utama** `routes/web.php`.
- **Route closure** dipakai untuk halaman statis ringan (`/`, `/visi-misi`, `/anggota`, `/faq`, `/pendaftaran`, `/dashboard/media-compressor`).
- **Controller** dipakai untuk CRUD dan aksi yang punya logika.
- **Tanpa repository pattern.** Eloquent dipakai langsung di controller dan sebagian di Blade publik.
- **Tanpa job queue untuk fitur inti.** `QUEUE_CONNECTION=database`, tetapi belum ada job bisnis yang bergantung pada worker; cron hanya menjalankan pembersihan sesi.
- **Tanpa Git.** Tidak ada riwayat commit; perubahan dilacak lewat dokumentasi dan ZIP rilis.

### 1.1 Middleware dan urutan penting

Global (di `bootstrap/app.php`):

1. `TrustProxies` dengan header `X-Forwarded-For` dan `X-Forwarded-Proto`.
2. `SecurityHeaders` di-append ke semua respons web.
3. Redirect guest ke `/login`, redirect user yang sudah login ke `/dashboard`.

Route-level:

- `PublicMaintenance` membungkus semua route publik **kecuali** `/sitemap.xml`.
- `auth` + `throttle:dashboard` untuk seluruh dashboard.
- `HasPermission:<nama>` per route.
- `RequireDeveloper` untuk user/role/backup/sesi.
- `throttle:5,1` / `10,1` / `30,1` untuk endpoint sensitif.
- `AdminBasicAuth` untuk halaman legacy `/admin/aspirasi`.

Keputusan penting: **sitemap berada di luar maintenance**. Alasan: mesin pencari harus tetap bisa mengambil sitemap saat situs dalam perawatan. **Diterapkan 6 Desember 2026:** `/sitemap.xml` dipindah ke luar group `PublicMaintenance`; dijaga `tests/Feature/SitemapTest.php` (sitemap 200 saat maintenance, halaman publik lain tetap 503).

---

## 2. Alasan pemilihan teknologi

| Teknologi | Alasan yang dapat disimpulkan | Bukti |
|---|---|---|
| Laravel 12 | Ekosistem PHP matang, auth, migration, validasi, routing, Blade, testing. Cocok untuk hosting sekolah berbasis PHP/MySQL. | `composer.json`, struktur `app/` |
| PHP 8.2+ | Versi minimum Laravel 12; tersedia di aaPanel. | `composer.json` |
| MySQL/MariaDB | Database standar hosting; mudah dikelola lewat phpMyAdmin/aaPanel. | `.env`, docs deploy |
| Blade | Tidak perlu membangun SPA; halaman publik bisa dirender server dan ramah SEO. | `resources/views` |
| Vite 7 + Tailwind 4 | Build asset modern; Tailwind mempercepat styling utilitas. Namun sebagian besar tampilan memakai CSS kustom di dalam Blade. | `package.json`, `vite.config.js`, CSS |
| `motion` | Animasi UI yang lebih halus. | `package.json` |
| Axios | Request JSON dari panel admin. | `resources/js/bootstrap.js` |
| Pest 3 | Testing yang ringkas dan terbaca. | `tests/`, `composer.json` |
| GD + EXIF | Re-encode gambar, orientasi JPEG, validasi dimensi. Tersedia di hosting PHP umum. | `PublicImageUpload` |
| ZipArchive | Impor `.docx` dan ekspor ZIP backup. | `ArticleController`, `BackupController` |
| Quill/Hugerte dari jsDelivr | Editor HTML artikel tanpa perlu build editor sendiri. | `admin/article-studio.blade.php` |
| WebGL + Canvas + MediaRecorder | Kompresi/penjernihan media di browser tanpa upload. | `media-compressor.blade.php` |

Catatan: pemilihan `motion`, `axios`, dan Tailwind terlihat dari dependency, tetapi tidak ada dokumen keputusan resmi yang menjelaskan alasannya. Alasan di atas adalah inferensi teknis.

---

## 3. Autentikasi dan otorisasi

### 3.1 Login

- Form login hanya meminta `username` dan `password`.
- Username di-trim, **tidak** di-lowercase; pencocokan case-sensitive.
- MySQL memakai collation `utf8mb4_bin` pada kolom `username`; SQLite sudah case-sensitive.
- Password disimpan di `users.password` (hash Laravel).
- Login berhasil jika:
  - user ditemukan,
  - `is_active()` true,
  - password ada dan `Hash::check` cocok.
- Jika gagal:
  - tetap menjalankan `Hash::check` dengan dummy bcrypt agar waktu respons tidak membocorkan keberadaan username,
  - menaikkan rate limiter per username dan per IP,
  - mencatat `login.failed` ke activity log.
- Rate limit:
  - 5 percobaan per username per menit,
  - 20 percobaan per IP per menit.
- Setelah login:
  - session diregenerasi,
  - `display_name` dan `access_level` disimpan di session,
  - `last_login_at` diperbarui,
  - activity log `login`.

### 3.2 Role dan permission

Role yang dibuat oleh `LevelAccessSeeder` (seeder aktif di `DatabaseSeeder`):

| Slug | Nama | Deskripsi |
|---|---|---|
| `developer` | Developer | Akses penuh; tidak boleh dikurangi. |
| `penanggung-jawab` | Penanggung Jawab | Koordinator divisi; izin terbatas pada konten dan anggota. |
| `member` | Member | 4 izin baca: dashboard, anggota, karya, galeri. |

`RolePermissionSeeder` legacy masih ada di repo (Super Admin/Admin/Editor/Viewer), tetapi **tidak dipanggil** oleh `DatabaseSeeder`. Model `User` tetap menghormati nama lama `Super Admin`/`Developer` untuk kompatibilitas instalasi lama.

Daftar izin otoritatif ada di `LevelAccessSeeder::PERMISSIONS` (23 entri):

```text
dashboard.view
members.view, members.manage
works.view, works.manage
articles.view, articles.manage
faq.manage
announcements.manage
gallery.view, gallery.manage
vision.manage
recruitment.view, recruitment.manage
inbox.view, inbox.manage
logs.view
users.view, users.manage
roles.view, roles.manage
settings.manage
backup.manage
```

Catatan: migration `2026_10_08_000002_permission_matrix_21.php` memakai nama "21", tetapi daftar final di seeder berisi 23 izin. Jumlah baris di database produksi `[BELUM VERIFIKASI]`. Gunakan seeder sebagai sumber kebenaran kode.

Aturan khusus di `User::hasPermission()`:

- Jika user tidak aktif -> selalu `false`.
- `users.view`, `users.manage`, `roles.view`, `roles.manage`, `backup.manage` hanya untuk role Developer.
- Role `developer` dan `super-admin` (slug/nama) -> selalu `true`.
- Selain itu, cek permission milik role.

### 3.3 Divisi

Divisi (`Jurnalistik`, `Desain Grafis`, `Programming`) adalah **label/filter**, bukan dasar otorisasi. Ini ditegaskan di komentar migration attendance dan desain role.

### 3.4 Aktivitas admin

`LogsActivity` mencatat:

- `user_id`,
- `action` (mis. `login`, `login.failed`, `media.upload`, `media.delete`),
- `subject_type` dan `subject_id` (opsional),
- `ip` admin,
- timestamp.

Aturan privasi: **jangan** memakai trait ini untuk data aspirasi; aspirasi anonim tidak boleh dicatat IP-nya.

---

## 4. Strategi rendering halaman publik

`resources/views/welcome.blade.php` adalah satu file besar yang menangani:

- beranda,
- visi-misi,
- anggota,
- FAQ,
- karya,
- pendaftaran.

Pola datanya:

1. Siapkan **array fallback** statis di dalam Blade (konten lama).
2. Coba baca database (`Work`, `Member`, `Faq`, `SiteMedia`, `VisionItem`, `ChairMessage`, `RecruitmentQuestion`, `Setting`).
3. Jika database kosong atau error, gunakan array fallback.
4. Escape output dengan helper `smaga_e()`.
5. Normalisasi path gambar dengan `PublicImageDerivative::url()`.

Konsekuensi:

- Halaman tetap tampil walau database kosong/error.
- Tetapi ada duplikasi konten antara array fallback dan seeder.
- Beberapa path fallback menunjuk gambar yang tidak ada (lihat `TODO.md`).
- Logika query ada di view, bukan controller/service. Ini utang teknis, bukan pola ideal.

Halaman artikel memakai layout terpisah `layouts/public-articles.blade.php` dan view `articles/show.blade.php`, dengan:

- sanitasi body via `ArticleHtmlSanitizer`,
- daftar isi otomatis dari `h2/h3`,
- share,
- artikel terkait,
- prev/next.

Header/navbar publik untuk beranda, visi-misi, anggota, FAQ, karya, artikel, dan halaman
error memakai partial bersama di `resources/views/partials/`:

- `public-nav.blade.php` — markup header; status aktif dari `request()->routeIs()`
  (`/karya?filter=artikel` dan `/artikel/{slug}` menandai "Artikel").
- `public-nav-style.blade.php` — CSS ber-scope `.site-header` dengan nilai pil kaca
  artikel (latar `rgba(255,255,255,.72)`, border `rgba(0,119,182,.22)`, shadow
  `0 24px 60px -40px rgba(0,88,140,.45)`, `backdrop-filter: blur(10px) saturate(160%)`).
- `public-nav-script.blade.php` — pil kaca + menu mobile, guard
  `window.__smagaPublicNavInit` dan `@once`.

`welcome.blade.php` masih menyimpan CSS nav lama, tetapi nilai finalnya berasal dari
`public-nav-style` yang dimuat setelah `</style>`; JS nav lama sudah dihapus agar
handler tidak ganda. `/pendaftaran` sengaja tanpa navbar/footer.

---

## 5. Pipeline unggahan gambar

### 5.1 `PublicImageUpload`

Tujuan: mencegah file berbahaya, memastikan gambar valid, dan menyeragamkan hasil.

Langkah:

1. Tolak nama file dengan ekstensi ganda berbahaya (`.php.jpg`, `.phtml.png`, `.phar.webp`) dan SVG.
2. Pastikan ekstensi GD tersedia.
3. Baca `getimagesize`; hanya izinkan JPEG, PNG, WebP.
4. Batas:
   - lebar maksimal 4096,
   - tinggi maksimal 4096,
   - total piksel maksimal 16.777.216 (16 MP).
5. Baca isi file, decode dengan `imagecreatefromstring`.
6. Untuk JPEG, perbaiki orientasi EXIF (flip/rotate).
7. Re-encode:
   - JPEG kualitas 85,
   - PNG kompresi 6 + alpha,
   - WebP kualitas 85 + alpha.
8. Simpan ke disk `public` dengan nama acak 40 karakter + ekstensi sesuai tipe asli.
9. Kembalikan path relatif (mis. `media/xxxx.jpg`).

Keputusan: **re-encode** lebih aman daripada menyimpan file mentah, karena metadata berbahaya dan payload polyglot ikut dibuang.

### 5.2 `PublicImageDerivative`

Tujuan: membuat turunan WebP yang lebih kecil untuk halaman publik, dengan fallback aman.

Perilaku yang diketahui dari source dan riwayat patch:

- Menghitung turunan berdasarkan path `images/...` atau `storage/...`.
- Memakai cache/turunan di `storage/app/public/public-optimized`.
- Membungkus proses dengan `try/catch` agar kegagalan gambar tidak menghasilkan 500.
- Membebaskan resource gambar lebih awal.
- Memakai decoder langsung.
- Menghitung budget piksel dari `memory_limit`.
- Menaikkan memory limit bila diizinkan.
- Melewati gambar yang terlalu besar.

Keputusan: **fail soft**. Gambar yang gagal diproses dikembalikan ke URL asli, bukan membuat halaman error.

### 5.3 Batas unggahan

- Validasi request gambar: maksimal 2 MB (`SiteMediaController`, `MediaUploadRequest`).
- Dimensi maksimal 4096x4096.
- `PublicImageUpload` melakukan validasi tambahan di server.

---

## 6. Sanitasi HTML artikel

`ArticleHtmlSanitizer` memakai `DOMDocument` dan allowlist.

Tag yang diizinkan:

```text
p, br, strong, b, em, i, u, s, blockquote,
ul, ol, li, h2, h3, h4, hr, pre, code,
a, img, figure, figcaption, table, thead, tbody, tr, th, td
```

Tag yang dibuang beserta isinya:

```text
script, style, iframe, object, embed, svg, math,
form, input, button, video, audio, source
```

Atribut yang diizinkan:

- `a`: `href`, `title`, `target`, `rel`
- `img`: `src`, `alt`, `width`, `height`
- `th`, `td`: `colspan`, `rowspan`

Aturan tambahan:

- Atribut `on*` selalu dibuang.
- `href` divalidasi dengan `SafeUrl` (hanya skema aman).
- `src` gambar divalidasi (harus aman dan tag harus `img`).
- `target` hanya `_blank` atau `_self`; `_blank` otomatis diberi `rel`.
- `width`/`height`/`colspan`/`rowspan` harus angka 1-2000.

Keputusan: **allowlist**, bukan blacklist. Ini lebih aman untuk konten yang berasal dari editor HTML.

---

## 7. Arsitektur media compressor (client-side)

Halaman: `resources/views/admin/media-compressor.blade.php` (Blade + CSS + JavaScript inline).

### 7.1 Prinsip

- Tidak ada endpoint upload untuk alat ini.
- Semua pemrosesan di browser.
- Hasil diunduh sebagai berkas baru.
- Tidak ada penyimpanan server.

### 7.2 Gambar

- `FileReader` / `createImageBitmap` / canvas.
- Kompresi mengubah kualitas/format/ukuran.
- "Jernih gambar" memakai filter kanvas + kontrol slider.

### 7.3 Video

- Video dimuat ke elemen `<video>`.
- Diputar dan direkam ulang dengan `MediaRecorder`.
- `canvas.captureStream()` menjadi sumber rekaman.
- Audio disertakan bila dipilih.
- Format output bergantung dukungan browser (WebM/MP4).
- Progress dihitung dari waktu rekaman, bukan `setTimeout`.
- Ada tombol stop dan guard hasil kosong.

### 7.4 "Jernih video"

- **WebGL renderer** untuk color grading dan sharpening.
- **Fallback** 2D canvas + SVG filter bila WebGL tidak tersedia.
- Preset + slider:
  - exposure,
  - contrast,
  - saturation,
  - temperature,
  - sharpness.
- Ketajaman default 0.
- Label "bukan AI".
- Panduan klip pendek.

### 7.5 Keterbatasan yang harus diakui

- Proses real-time: durasi hasil kira-kira sama dengan durasi klip.
- Kualitas bergantung codec browser.
- Hasil bisa lebih besar dari aslinya.
- Perangkat lama bisa berat, terutama saat sharpening.
- Tidak bisa mengembalikan detail yang tidak ada.
- Tidak ada kontrol bitrate codec yang presisi di semua browser.

---

## 8. SEO, sitemap, dan favicon

### 8.1 Meta

Halaman publik memakai:

- `<title>` dan `<meta name="description">` per halaman,
- canonical,
- Open Graph,
- Twitter Card,
- meta verifikasi Google.

Halaman artikel memakai layout sendiri dengan meta serupa.

### 8.2 Sitemap

`SitemapController`:

- halaman statis: home, visi-misi, anggota, karya, FAQ, pendaftaran,
- artikel `published` dengan `published_at` null atau <= sekarang,
- `lastmod` dari `updated_at`,
- `changefreq` dan `priority`,
- response `application/xml; charset=UTF-8`.

Draft dan artikel terjadwal di masa depan tidak masuk.

### 8.3 Favicon

Kondisi source lokal (6 Desember 2026):

- `public/favicon.ico` valid (363.130 byte).
- `public/favicon.png` tidak ada di lokal.
- `welcome.blade.php`, `layouts/admin.blade.php`, `layouts/public-articles.blade.php`, dan `errors/smaga-layout.blade.php` semuanya memakai `images/logo-administrator.png`; `welcome` juga menambahkan `/favicon.ico`.
- 404/503 memakai `errors/smaga-layout`, 403 memakai `layouts.admin`; keduanya sudah punya link favicon.

Status: konsistensi source `[SELESAI - source]`. Sisa: verifikasi file produksi > 0 byte. Google tetap butuh waktu untuk memperbarui favicon di hasil pencarian.

---

## 9. Keamanan

### 9.1 Header

`SecurityHeaders` mengatur:

- `X-Frame-Options: SAMEORIGIN`
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin`, kecuali route konten/
  unduhan Miscellaneous memakai `no-referrer`.
- `Permissions-Policy` (mematikan kamera, mikrofon, geolokasi, dll.)
- CSP:
  - default Report-Only (`CSP_ENFORCE=false`),
  - `default-src 'self'`,
  - `script-src 'self' https://cdn.jsdelivr.net`,
  - `style-src 'self' https://fonts.googleapis.com https://cdn.jsdelivr.net`,
  - `font-src 'self' https://fonts.gstatic.com data:`,
  - `img-src 'self' data: blob: https:`,
  - `media-src 'self' blob:`,
  - `frame-ancestors 'self'`,
  - `form-action 'self'`.
  - Halaman dashboard Miscellaneous memakai `frame-src 'self' https:` agar
    iframe aplikasi URL/YouTube diizinkan.
- Route konten Miscellaneous memakai CSP ditegakkan `MISCELLANEOUS_CONTENT_POLICY`
  (`sandbox allow-scripts allow-forms allow-popups allow-modals
  allow-downloads`; `default-src 'self' data: blob:`; `style-src 'self'
  'unsafe-inline'`; `script-src 'self' 'unsafe-inline'`; `connect-src 'self'`)
  dan tidak memakai header Report-Only.
- HSTS hanya jika request secure dan `security.hsts.enabled`.
- Hapus `X-Powered-By`.

### 9.2 CSP dan inline script

Banyak halaman memakai `<script>` inline dan `style` inline. Karena itu CSP default **Report-Only**: menegakkan CSP akan memblokir inline script/gaya. Jangan set `CSP_ENFORCE=true` tanpa menambahkan nonce/hash atau memindahkan script ke file.

### 9.3 Trusted proxy

- `bootstrap/app.php` memanggil `trustProxies(headers: X-Forwarded-For | X-Forwarded-Proto)`.
- `config/trustedproxy.php` membaca `TRUSTED_PROXIES` dan memvalidasi IP/CIDR.
- Framework `TrustProxies` membaca `config('trustedproxy.proxies')` bila `proxies()` kosong.
- Artinya: isi `TRUSTED_PROXIES` hanya dengan proxy yang benar-benar ada. Jangan `*`.
- Test yang gagal saat ini adalah soal `APP_URL` HTTPS di test, bukan bukti bahwa produksi salah. Namun perilaku proxy produksi `[BELUM VERIFIKASI]`.

### 9.4 Rate limit

| Konteks | Batas |
|---|---|
| Login per username | 5/menit |
| Login per IP | 20/menit |
| Dashboard | 120/menit (config) |
| Pendaftaran | 5/menit |
| Aspirasi | 10/menit |
| Impor docx | 10/menit |
| Unggah gambar artikel | 30/menit |
| Ekspor/backup | 5-10/menit |
| Legacy basic auth | 10 percobaan, lalu 429 |

### 9.5 Privasi aspirasi

- Tabel `aspirations`: `id`, `message`, `created_at`, `read_at`.
- Tidak ada nama, email, IP, user agent.
- Honeypot field `website`.
- Throttle 10/menit.
- Admin hanya bisa melihat pesan dan status baca.
- Activity log tidak dipakai untuk aspirasi.

### 9.6 Miscellaneous (aplikasi mini)

Ditambahkan dari update GitHub 22 Des 2026; diperbarui 30 Des 2026 (lokal,
belum deploy).

- Tabel `miscellaneous_apps`; berkas disimpan di disk `local` pada
  `storage/app/private/miscellaneous/{uuid}` (bukan `public`).
- Sumber aplikasi: `static` (HTML/HTM atau ZIP berisi `index.html`), `url`
  (wajib HTTPS, tanpa kredensial, host wajib berbeda dari host dashboard),
  `youtube` (parse ID video ke embed `youtube.com/embed/{id}?rel=0`),
  `integrated` (path GET internal yang sudah ada di router), atau `php`
  (berkas PHP/ZIP berisi `index.php`, disimpan privat tetapi **tidak dapat
  diaktifkan/disajikan/diunduh** karena belum ada runtime PHP terisolasi).
- Path `integrated` divalidasi sebagai path internal diawali `/` tanpa query/
  fragmen/traversal, cocok dengan route GET, dan tidak boleh mengarah ke
  `dashboard.miscellaneous.*`, `dashboard.sessions*`, `login`, `logout`, atau
  `admin.*`.
- Semua aplikasi baru berstatus `pending`; hanya Developer
  (`RequireDeveloper`) yang dapat menyetujui/menonaktifkan/menghapus.
  Pengguna dengan `dashboard.view` hanya melihat aplikasi `active` bertipe
  `static`/`url`/`youtube`/`integrated`. Setiap aplikasi diserialisasi dengan
  `type_label` (HTML/PHP/URL/YouTube/Terintegrasi), `launch_url`, `open_url`,
  `download_url`, dan `runtime_available`.
- Ekstraksi ZIP: `ZipArchive` wajib ada, batas 300 file dan 100 MB
  tidak terkompresi, path traversal ditolak; bila ekstensi tidak tersedia,
  unggahan ZIP ditolak dengan pesan jelas.
- Penyajian konten statis: route `miscellaneous.content` memvalidasi path
  (tanpa `\`, NUL, `..`), `realpath` harus di dalam folder aplikasi,
  ekstensi dibatasi allowlist; header `Content-Type` sesuai ekstensi,
  `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`,
  `Referrer-Policy: no-referrer`, `Cache-Control: private, no-store`, dan
  CSP khusus `MISCELLANEOUS_CONTENT_POLICY` yang ditegakkan lewat header
  `Content-Security-Policy` dengan `sandbox allow-scripts allow-forms
  allow-popups allow-modals allow-downloads` dan `form-action 'self'`.
- Unduhan: route `miscellaneous.download` hanya untuk `static` berstatus
  `active`. Satu file `index.html` diunduh sebagai `.html`; multi-berkas
  dibuat ZIP berisi berkas dengan ekstensi allowlist (PHP otomatis tidak
  ikut). PHP/pending/nonaktif mendapat 404. `ZipArchive` diperlukan untuk
  unduhan multi-berkas.
- Halaman dashboard Misc memakai CSP utama dengan `frame-src 'self' https:`
  agar aplikasi URL/YouTube dapat dibuka di viewer tersandbox. iframe `static`
  memakai `sandbox` tanpa `allow-same-origin`; `url`/`integrated` memakai
  `allow-same-origin` (URL dibatasi beda host dari dashboard).
- Frontend: React 19 + `@react95/core`, entry Vite
  `resources/js/miscellaneous.jsx`; UI desktop gaya Windows 95. `98.css`
  global **tidak lagi diimpor**; font `Pixelated MS Sans Serif` disalin ke
  `resources/css/fonts/` dan seluruh CSS Misc di-scope ke `.misc-app` agar
  tidak merusak shell admin. Jendela mendukung drag, minimize (iframe tetap
  hidup), maximize, fullscreen (Fullscreen API + fallback CSS `position:
  fixed`, Escape keluar), muat ulang, loading overlay, start menu, dan badge
  tipe/status.

### 9.7 Music Player Beta 2.0 (28 Desember 2026, lokal, belum deploy)

- Addon mandiri di `addons/music-player` (React + Shadow DOM + CSS `?inline`),
  satu instance per dokumen (`DocumentHost`), satu `HTMLAudioElement`.
  Host Blade hanya menyediakan `#smaga-music-player-root`, JSON config dari
  `App\Support\MusicPlayerHost`, dan entry Vite `addons/music-player/src/host.jsx`.
- Backend tidak menambah tabel. Permission `music.view` / `music.manage`
  ditambahkan lewat migration idempoten `2026_12_28_000001_add_music_permissions`
  (Developer & Penanggung Jawab keduanya, Member hanya `music.view`; total 25 izin
  Developer). Seeder `LevelAccessSeeder` ikut diperbarui.
- Library beta memakai kontrak `App\Services\Music\MusicLibrary` dengan
  implementasi `JsonMusicLibrary`: satu berkas `data/music/tracks.json` + lock
  `flock` + tulis atomic `.tmp` + folder privat `audio/` dan `covers/`.
  Mengganti ke Supabase cukup membuat implementasi baru dan mengubah binding di
  `AppServiceProvider`.
- Visibilitas: publik = `status=published` dan `show_public`; katalog player
  dashboard = `status != archived` dan `show_dashboard`; halaman kelola
  (`music.view`) melihat semua lagu. Endpoint file memeriksa aturan yang sama
  dan mengembalikan 404 bila tidak lolos; file dilayani controller privat dengan
  `Accept-Ranges: bytes`, `X-Content-Type-Options: nosniff`, dan `Cache-Control:
  private, no-store`.
- Audio divalidasi ekstensi + MIME finfo (MP3/M4A/OGG/WAV; M4A `video/mp4`
  dinormalisasi ke `audio/mp4`), disimpan dengan nama acak. Cover di-decode ulang
  via GD ke JPEG/PNG/WebP (maks 2 MB, 4096x4096, 16 MP, orientasi EXIF
  dinormalisasi); SVG ditolak.
- Addon memakai parser LRC sendiri, waveform bar sintetis yang mengikuti posisi
  waktu, favorit lokal per browser, shuffle, dan pemulihan state dalam keadaan
  paused. `PlayerController::reloadTracks()` menyegarkan antrean setelah mutasi
  admin tanpa memutus lagu yang sedang berjalan.
- Endpoint dashboard dipisah: `dashboard.music.tracks` untuk player dashboard
  dan `dashboard.music.library` untuk daftar kelola (semua lagu + `can_manage`).
- Layout admin hanya memanggil endpoint badge inbox/rekrutmen bila pengguna
  memiliki izin terkait, sehingga Member tidak memicu 403 di konsol.

### 9.8 Music Player versi berikutnya (1 Januari 2027, lokal, belum deploy)

- Parser metadata audio ditulis mandiri di `addons/music-player/src/core/metadata/`
  (MP3 ID3v2.2/2.3/2.4 + ID3v1, M4A, OGG Vorbis/Opus, WAV RIFF/ID3) tanpa
  dependency baru dan tanpa endpoint server. Halaman kelola hanya memanggilnya
  saat tombol "Gunakan metadata file" diklik; modal pratinjau memakai checkbox
  per field dan tidak menimpa nilai manual tanpa centang. Cover hasil ekstraksi
  tetap divalidasi ulang server.
- Web Audio graph dibuat lazy di `audio-graph.js` hanya saat equalizer aktif atau
  waveform dinamis dipilih. Satu `MediaElementAudioSourceNode` per elemen audio,
  preamp headroom otomatis, 5 filter biquad (60/230/910/3600/14000 Hz), dan
  `AnalyserNode` fftSize 512. Kegagalan Web Audio tidak menghentikan pemutaran:
  EQ dimatikan, mode dinamis kembali statis, dan `audioNotice` ditampilkan.
- Equalizer default nonaktif (`flat`); preset `flat`, `bass`, `vocal`, `rock`,
  `pop`, `custom`; gain -12..+12 dB langkah 0.5 dB. Preferensi disimpan per area
  di storage pemutar.
- Waveform default statis: fetch same-origin + `OfflineAudioContext` 11025 Hz,
  60 bin RMS+peak, batas durasi 15 menit, fallback bar sintetis. Cache localStorage
  per area dengan kunci `smaga.music.waveform.v1.<area>.<id>.<updated_at>`,
  maksimal 200 entri per area, prune LRU, aman terhadap quota. Mode dinamis
  memakai `AnalyserNode` via rAF ~30 fps dan berhenti saat paused/tab tersembunyi.
- Media Session bridge (`media-session.js`) mengatur metadata/artwork,
  playback/position state, dan action handler; artwork cover dashboard diambil
  via fetch same-origin sebagai blob URL lalu di-revoke. `getNowPlaying()` dan
  event `smaga:music-player-state` menjadi API/event presence tanpa data sensitif.
- Tema addon diganti ke `ninja` (gelap monokrom, aksen cyan, tipografi monospace,
  dock miring) dan `fallbackArtworkUrl` ditambahkan ke config host. Host tetap
  menyediakan storage key terpisah per area; tidak ada perubahan skema data,
  migration, atau endpoint backend.
- Test JS murni memakai Node built-in test runner (`tests/js/music-player.test.mjs`),
  tanpa dependency npm baru; `MusicTest` ditambah test konfigurasi host/metadata.

### 9.9 Music Player: layout responsif, animasi anime.js, redesign halaman kelola (1 Januari 2027, lokal, belum deploy)

- Panel memakai `.smp-stack` (`data-layout="side"|"bottom"`, `.is-compact`) dengan
  `.smp-panel-main` + `.smp-panel-aux`; `panelLayout` dipersist per area. Mode
  `side` hanya efektif pada lebar >= 900px; mobile memakai stack bawah penuh.
- `panelPos`/`dockPos` disimpan sebagai jarak kanan/bawah dan di-clamp di
  `core/layout.js` tiap render/resize. Viewport diukur dari `visualViewport`
  (`readViewport`) karena beranda memakai `scrollbar-gutter: stable` (area fixed
  10px lebih sempit dari `innerWidth`/`clientWidth`).
- Di mobile compact, dock di-unmount sementara selama panel terbuka/animasi tutup
  (`hideDock = compact && panelRendered`); `useElementSize` mengabaikan elemen
  terlepas dan mengukur ulang saat dock remount.
- Transisi panel/tab/dock/notice memakai `animejs` via `ui/motion.js`; keyframes
  CSS lama dihapus; `prefers-reduced-motion` dilewati di hook dan CSS. Host
  `#smaga-music-player-root` memakai `position: fixed; inset: 0; z-index:
  2147483002; pointer-events: none` (di atas loader/transisi, di bawah modal admin);
  `home-loader.blade.php` mengecualikan host dari `lockBackground()`.
- Halaman `/dashboard/music` didesain ulang di `music-admin.jsx` + `music-admin.css`
  (hero, statistik, pencarian/filter, daftar kartu responsif, modal sticky, tema
  terang/gelap) tanpa mengubah endpoint atau logika form/metadata.

---

## 10. Struktur database

Database produksi: MySQL/MariaDB. Test: SQLite `:memory:`.

### 10.1 Tabel aktif (dipakai fitur)

#### `users`

| Kolom | Tipe/catatan |
|---|---|
| `id` | bigint PK |
| `name` | string |
| `username` | string(30), unique, `utf8mb4_bin` di MySQL |
| `division` | string(50), nullable |
| `is_active` | boolean, default true |
| `email` | string, nullable, unique |
| `password` | string, nullable (hash) |
| `role_id` | FK `roles.id`, nullOnDelete |
| `status` | string(20), default `active` |
| `last_login_at` | timestamp nullable |
| `remember_token` | string nullable |
| `email_verified_at` | timestamp nullable |
| `created_at`, `updated_at` | timestamp |

Relasi: `role()` belongsTo `Role`.

#### `roles`

`id`, `name` unique, `label`, `password_hash` (legacy, tidak dipakai login), `slug` unique, timestamps.

Relasi: `permissions()` belongsToMany `permissions` via `permission_role`; `users()` hasMany.

#### `permissions`

`id`, `name` unique, `label`, timestamps.

#### `permission_role`

Pivot `role_id`, `permission_id`.

#### `articles`

`id`, `user_id` FK users nullOnDelete, `title`, `slug` unique, `excerpt` (500), `body` longText, `category` (default `artikel`), `status` (default `draft`), `featured_image`, `image_alt`, `focal_x`, `focal_y`, `published_at`, timestamps, `deleted_at` (soft delete).

#### `members`

`id`, `name`, `role`, `bio`, `division`, `image`, `image_alt`, `focal_x`, `focal_y`, `ig`, `batch`, `order`, `visible`, timestamps.

#### `works`

`id`, `category`, `label`, `division`, `title`, `slug` unique, `desc`, `tone`, `link`, `image`, `image_alt`, `focal_x`, `focal_y`, `focal_zoom`, `stack` JSON, `demo`, `repo`, `year`, `order`, `visible`, `show_soon` (boolean, default true; tag "Segera hadir" untuk karya programming tanpa Demo/Repo), timestamps.

#### `site_media`

`id`, `kind` (`hero`/`gallery`/`spotlight`), `image`, `title`, `description`, `image_alt`, `focal_x`, `focal_y`, `category`, `label`, `order`, `visible`, timestamps.

#### `settings`

`id`, `key` unique, `value` text, timestamps (model mematikan timestamps). Dipakai untuk:
- `public_maintenance_enabled`,
- `recruitment_open`, `recruitment_starts_at`, `recruitment_ends_at`,
- `website_copy.*`,
- pengaturan lama lain.

#### `aspirations`

`id`, `message`, `created_at` (useCurrent), `read_at` nullable. Tanpa identitas.

#### `announcements`

`id`, `title`, `message`, `link`, `starts_at`, `ends_at`, `is_active`, `order`, timestamps.

#### `activity_logs`

`id`, `user_id` FK users nullOnDelete, `action`, `subject_type`, `subject_id`, `ip` (45), timestamps.

#### `vision_items`

`id`, `type` (`visi`/`misi`), `headline` (100), `body` (240), `order`, `visible`, timestamps.

#### `chair_messages`

`id`, `quote` (400), `name` (80), `title` (120), `visible`, timestamps.

#### `recruitment_questions`

`id`, `label` (200), `type` (20), `options` JSON, `required`, `help_text`, `max_length`, `order`, `is_active`, timestamps.

#### `recruitment_applications`

`id`, `answers` JSON, `read_at`, `created_at`. Tanpa `updated_at`, tanpa IP/UA.

#### `media_items`

`id`, `filename`, `path`, `mime`, `size`, `album_id` FK albums nullOnDelete, `kategori`, timestamps.

#### `albums`

`id`, `name`, `slug` unique, timestamps. Dipakai sebagai relasi opsional media.

#### `faqs`

`id`, `q`, `a`, `order`, `visible`, timestamps.

#### `gallery_items`

`id`, `title`, `category`, `date_label`, `description`, `image`, `tone`, `order`, `visible`, timestamps. Dipakai untuk hitungan dashboard dan seeder; rendering galeri publik memakai `site_media`.

#### `miscellaneous_apps`

`id`, `name` (120), `slug` unique, `source_type` (`static`/`url`/`php`),
`status` (`pending`/`active`/`inactive`, default `pending`, index),
`storage_path` nullable, `entrypoint` nullable, `target_url` text nullable,
`created_by` FK `users.id` nullOnDelete, `approved_by` FK `users.id`
nullOnDelete, timestamps. Model: `MiscellaneousApp`.

#### Infrastruktur Laravel

- `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`.

### 10.2 Tabel legacy/dormant

Tabel berikut masih ada di migration/seed tetapi tidak punya alur fitur aktif yang jelas. Jangan dihapus tanpa backup dan persetujuan:

- `divisions` - belum ada model/controller yang memakainya; divisi publik masih hardcoded.
- `events` - tidak ada route/controller.
- `page_sections` - tidak ada route/controller.
- `navigations` - tidak ada route/controller.
- `socials` - diisi `ContentSeeder`, tetapi halaman publik memakai tautan statis.
- `testimonials` - diisi array statis di Blade, bukan query DB.
- `hero_photos` - diisi seeder, tetapi hero publik memakai `site_media`.
- `attendance_sessions`, `attendance_records` - tidak ada model/controller/route.

### 10.3 Tabel yang sudah dihapus

- `service_requests` (migration `2026_10_06_000001`).
- `game_items`, `roms` (migration `2026_10_03_000002`).

Penghapusan bersifat final; pemulihan hanya lewat backup database.

---

## 11. Dependensi

### 11.1 Composer (produksi)

- `php ^8.2`
- `laravel/framework ^12.0`
- `laravel/tinker ^2.10.1`

### 11.2 Composer (development)

- `fakerphp/faker`
- `laravel/boost`
- `laravel/pail`
- `laravel/pint`
- `laravel/sail`
- `mockery/mockery`
- `nunomaduro/collision`
- `pestphp/pest`
- `pestphp/pest-plugin-laravel`

### 11.3 NPM

- `@tailwindcss/vite`, `tailwindcss`
- `axios`
- `concurrently`
- `laravel-vite-plugin`
- `vite`
- `motion`
- `animejs` `^5.1.0`
- `react`, `react-dom` `19.2.0`
- `@react95/core` `10.4.11`, `98.css` `0.1.21`
- `@vitejs/plugin-react` `5.2.0`

### 11.4 Layanan eksternal

- Google Fonts: Plus Jakarta Sans, Sora.
- jsDelivr: CSS + JS Hugerte (editor artikel).
- Tidak ada layanan pembayaran, email transaksional, atau cloud storage. `MAIL_MAILER=log`.

Catatan: `animejs` sudah masuk `package.json` sejak update 22 Des 2026 (dipakai
untuk animasi sesuai kebutuhan; inline script tetap menghormati
`prefers-reduced-motion`). Tidak ada lagi tag anime.js CDN di view; HugeRTE
masih dimuat dari CDN.

---

## 12. Deployment

Panduan lengkap: `docs/DEPLOYMENT-AAPANEL.md`.

Ringkasan keputusan:

- Document root = `public/`.
- PHP 8.2+ dengan ekstensi PDO MySQL, GD, EXIF, ZipArchive, Mbstring, XML, Fileinfo, OpenSSL.
- `composer install --no-dev --optimize-autoloader`.
- Build Vite di lingkungan build; unggah `public/build/`; jangan unggah `node_modules/`.
- Backup database sebelum migrasi.
- `php artisan migrate --force`, `storage:link`, `optimize`. **`optimize` wajib diulang setiap deploy yang mengubah route/config** agar cache route tidak stale (cache stale pernah membuat test `LevelAccessTest` gagal di lokal).
- Cron `schedule:run` tiap menit untuk `sessions:prune-anonymous`.
- HTTPS + `SESSION_SECURE_COOKIE=true`.
- Jangan mengubah `APP_KEY`.
- Jangan `chmod -R 777`.
- Deploy ZIP code-only, ekstrak menimpa project lama, preserve `.env`, `storage/`, `public/storage`, `public/.user.ini`.

---

## 13. Keputusan teknis penting (ringkas)

1. **Monolith + Blade** dipilih daripada SPA karena kebutuhan utama adalah konten dan SEO, bukan interaksi aplikasi berat.
2. **Database-first dengan fallback array** membuat situs tetap tampil walau database kosong, tetapi menambah duplikasi konten.
3. **Password per akun** menggantikan password per level; hash level lama dipertahankan untuk kompatibilitas.
4. **Username case-sensitive** via collation `utf8mb4_bin`.
5. **Permission gate di route**, bukan hanya di UI. UI juga menyembunyikan menu, tetapi otorisasi tetap di middleware.
6. **Developer-only** untuk user/role/backup/sesi.
7. **Allowlist sanitizer** untuk HTML artikel.
8. **Re-encode gambar** untuk keamanan dan konsistensi.
9. **Fail-soft image derivative** agar gambar bermasalah tidak menjatuhkan halaman.
10. **Sitemap di luar maintenance** agar SEO tidak terganggu.
11. **CSP Report-Only** karena banyak inline script; enforcement harus bertahap.
12. **Media compressor client-side** untuk privasi dan biaya server.
13. **WebGL + fallback** untuk menjaga kompatibilitas perangkat.
14. **Database session/cache/queue** agar tidak bergantung Redis.
15. **Backup via aplikasi** (CSV/JSON/ZIP) di samping backup hosting.
16. **Miscellaneous memakai viewer tersandbox + CSP khusus**, bukan mengeksekusi PHP di web root; aplikasi baru wajib disetujui Developer dan berkas disimpan di disk privat. Tipe URL/YouTube/Terintegrasi didukung lewat iframe; unduhan hanya untuk HTML statis aktif (tunggal `.html` atau ZIP multi-berkas), PHP tidak pernah diunduh/dijalankan.
17. **Tag "Segera hadir" karya** dikendalikan kolom `show_soon` (default true) dan hanya tampil untuk karya tanpa Demo/Repo yang valid.
18. **Music Player sebagai addon mandiri** dengan `DocumentHost`, Shadow DOM, dan kontrak `MusicLibrary`; library beta JSON di `data/music` (di luar `public/`) agar file privat tidak dapat diakses langsung dan mudah diganti ke Supabase.

---

## 14. Utang teknis yang diketahui

| Utang | Dampak | Rujukan |
|---|---|---|
| Query database di dalam `welcome.blade.php` | Sulit diuji dan dipelihara | `welcome.blade.php` |
| Satu view publik sangat besar | Rawan konflik dan sulit dibaca | `welcome.blade.php` |
| Array fallback duplikat dengan seeder | Konten bisa berbeda | `welcome.blade.php`, seeder |
| Banyak path gambar fallback tidak ada | Gambar rusak | 30 dari 47 path |
| Tabel dormant | Membingungkan | `divisions`, `events`, dll. |
| ~~`resources/js/app.js` mengimpor file hilang~~ | Sudah dihapus (6 Des 2026), build sukses | `resources/js/app.js` |
| Aset eksperimental Flappy Bird/emulator | Tidak jelas apakah dipakai | `plugin/burung.js`, `gbemu.html`, `flappybird.blade.php` |
| ~~Test bergantung pada `APP_URL`~~ | Sudah diperbaiki via `phpunit.xml` (6 Des 2026) | `phpunit.xml` |
| ~~Favicon tidak konsisten antar layout~~ | Sudah diselaraskan di source (6 Des 2026) | keempat layout |
| ~~Sitemap berada di dalam group maintenance~~ | Sudah dipindah keluar (6 Des 2026) | `routes/web.php`, `SitemapTest` |
| Tidak ada repo Git | Tidak ada diff/rollback resmi | root project |
| `public/build` hasil rebuild 23 Des 2026 | Sudah termasuk aset Misc/React95; belum di-deploy/cek visual produksi | `public/build` |
| ~~Lorem ipsum sementara di kartu karya~~ | Sudah dihapus update 22 Des 2026; dikunci `PublicSiteTest` | `welcome.blade.php` |
| ~~Teks ` ;..` di 404~~ | Sudah dihapus (6 Des 2026) | `errors/404.blade.php` |
| Aplikasi PHP Misc belum punya runtime terisolasi | Unggahan PHP ditolak saat diaktifkan/disajikan | `MiscellaneousAppCatalog`, `MiscellaneousController` |
| Ekstraksi ZIP Misc bergantung `ZipArchive` | ZIP ditolak jelas bila ekstensi tidak ada; perlu verifikasi di produksi | `MiscellaneousTest` |
| Library musik beta masih JSON satu berkas | Tidak cocok untuk penulis paralel/volume besar; rencana ganti Supabase lewat `MusicLibrary` | `JsonMusicLibrary`, `docs/MUSIC_PLAYER_*.md` |
| Repeat mode & jaket playlist musik belum ada | Fitur player masih terbatas pada shuffle + satu antrean | `PlayerController`, `TODO.md` |
