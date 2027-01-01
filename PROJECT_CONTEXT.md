# PROJECT CONTEXT - Administrator Smaga

Dokumen ini menyimpan konteks yang tidak selalu terlihat dari source code: latar belakang, keinginan user, preferensi desain/implementasi, keputusan dari percakapan sebelumnya, dan hal-hal yang tidak boleh diubah tanpa persetujuan.

Sumber informasi ditandai:

- `(source)` = dicek langsung di source code.
- `(percakapan)` = berasal dari riwayat percakapan sebelumnya; bisa saja belum tercermin di source lokal.
- `[BELUM VERIFIKASI]` = perlu dicek ulang (terutama kondisi produksi).

---

## 1. Latar belakang project

Administrator Smaga adalah ekstrakurikuler di SMA Negeri 3 Surakarta dengan tiga divisi: Jurnalistik, Desain Grafis, dan Programming. Project ini dibuat untuk menggantikan kebutuhan website profil + pengelolaan konten yang sebelumnya tersebar/statis.

Website dipakai untuk:

- memperkenalkan organisasi dan divisi,
- menampilkan anggota dan karya,
- menerbitkan artikel,
- membuka pendaftaran anggota baru,
- menerima aspirasi anonim,
- menjadi etalase kegiatan melalui galeri.

Panel admin dipakai oleh pengurus (Developer, Penanggung Jawab, Member) dengan hak akses berbeda. Developer adalah level tertinggi dan satu-satunya yang boleh mengelola akun, role, dan backup.

Lingkungan produksi:

- Domain: `https://administrator.sman3-slo.sch.id/` `(percakapan)`
- Panel hosting: aaPanel `(percakapan)`
- Path proyek: `/www/wwwroot/administrator.sman3-slo.sch.id` `(percakapan)`
- Document root wajib `public/` `(source: docs/DEPLOYMENT-AAPANEL.md)`
- Database: MySQL/MariaDB `(source: .env, config/database.php)`

Project **bukan** repo Git (`(source)`: tidak ada `.git`). Karena itu, tidak ada riwayat commit; dokumentasi ini dan file ZIP rilis menjadi jejak perubahan.

---

## 2. Kebutuhan dan keinginan user

### 2.1 Kebutuhan fungsional

| Kebutuhan | Status | Catatan |
|---|---|---|
| Website publik lengkap (beranda, visi-misi, anggota, karya, FAQ, artikel, pendaftaran). | `[SELESAI]` | Satu view besar `welcome.blade.php` + layout artikel. |
| Panel admin untuk mengelola konten tanpa edit kode. | `[SELESAI]` | CRUD via dashboard. |
| Role dan permission (Developer, Penanggung Jawab, Member). | `[SELESAI]` | `LevelAccessSeeder`, middleware permission. |
| Artikel kaya: judul, excerpt, body HTML, gambar unggulan, kategori, status, tanggal terbit. | `[SELESAI]` | Plus impor `.docx` dan sanitasi HTML. |
| Artikel tampil "kaya" di atas dan bawah halaman. | `[SELESAI]` | Metadata, daftar isi, share, artikel terkait, prev/next. |
| Galeri/hero/sorotan yang bisa diatur dari admin. | `[SELESAI]` | `site_media`, fokus X/Y, urutan, visibilitas. |
| Pendaftaran anggota dengan pertanyaan dinamis. | `[SELESAI]` | Status buka/tutup + jadwal. |
| Aspirasi anonim. | `[SELESAI]` | Honeypot, throttle, tanpa identitas/IP. |
| Kompres gambar dan video di browser. | `[SELESAI]` | Tanpa upload ke server. |
| "Jernih" gambar dan video. | `[SELESAI]` | Preset + slider; bukan AI. |
| Sitemap dan SEO. | `[SELESAI]` | Sitemap dinamis, meta/OG/canonical, GSC. |
| Maintenance mode publik. | `[SELESAI]` | 503 + halaman maintenance. |
| Favicon di situs utama, halaman error, dan maintenance. | `[SELESAI - source]` | Semua layout sudah punya link favicon; sisa verifikasi file produksi. |
| Backup data. | `[SELESAI]` | CSV/JSON/ZIP, khusus Developer. |

### 2.2 Kebutuhan non-fungsional

- **Privasi:** aspirasi anonim tidak boleh menyimpan nama, email, IP, atau user agent pengirim. `(source)`: `aspirations` hanya menyimpan pesan, `read_at`, timestamp; `SiteController` tidak mencatat IP.
- **Keamanan:** login rate-limited, password per akun, permission ketat, sanitasi HTML, validasi upload, header keamanan.
- **Kemudahan operasi:** deploy berupa ZIP code-only yang diekstrak menimpa project lama, bukan menghapus folder project.
- **Ramah perangkat:** halaman publik responsif; panel admin punya sidebar yang bisa diciutkan dan laci mobile.
- **Tidak merusak data produksi:** `.env`, `storage/`, `public/storage`, `public/.user.ini`, dan database tidak boleh tertimpa.
- **Kompatibel hosting murah:** PHP 8.2, MySQL, tanpa Redis/Elasticsearch; cache/session/queue memakai database.

---

## 3. Preferensi desain dan implementasi

### 3.1 Bahasa dan gaya

- UI berbahasa Indonesia; istilah teknis boleh tetap Inggris. `(source)`
- Komentar kode dan pesan validasi berbahasa Indonesia. `(source)`
- Gaya visual: bersih, modern, glassmorphism ringan, palet biru/cyan, sudut membulat, bayangan halus. `(source: welcome, admin layout, error layout)`
- Font publik: Plus Jakarta Sans / Sora (di layout admin dan error); font Tailwind default Instrument Sans di `app.css`. `(source)`
- Animasi memakai CSS + `motion` (dependency), tetapi tidak boleh mengorbankan performa. `(source: package.json, CSS/JS)`

### 3.2 Scrollbar

- Scrollbar harus **minimalis dan menyatu dengan UI**: tipis, membulat, warna biru transparan. `(percakapan + source)`
- Di layout admin dan error sudah ada styling `scrollbar-width: thin` dan `::-webkit-scrollbar` dengan warna `rgba(0,119,182,...)`. `(source)`
- Jangan mengganti dengan scrollbar tebal/default tanpa persetujuan.

### 3.3 Halaman artikel

- Bagian atas harus kaya: judul, kategori, penulis, tanggal, gambar, ringkasan, daftar isi. `(source)`
- Bagian bawah harus kaya: share, artikel terkait, navigasi artikel sebelumnya/berikutnya. `(source)`
- Jangan mengosongkan salah satu ujung saat merapikan layout. `(percakapan)`

### 3.4 Halaman Karya dan mobile

- Perubahan khusus mobile pada halaman Karya **tidak boleh mengubah tampilan desktop**. `(percakapan)`
- Kartu karya memakai fokus gambar X/Y dan zoom agar tidak ada celah warna di tepi kotak. `(source: focal_x, focal_y, focal_zoom)`
- Ada catatan sementara di `welcome.blade.php`: deskripsi kosong diisi lorem ipsum selama evaluasi ukuran kartu. `(source)` Ini **bukan** konten final; harus dihapus/diganti setelah ukuran kartu disepakati.

### 3.5 Media compressor

- Tetap **client-side**. Tidak ada endpoint upload untuk alat ini. `(source: halaman hanya Blade + JS)`
- Berkas asli tidak boleh diubah; hasil diunduh sebagai berkas baru. `(source: UI copy + implementasi)`
- Suffix hasil: `-jernih` untuk penjernih, suffix kompresi untuk kompres. `(source)`
- Video enhancer:
  - punya preset dan slider, `(source)`
  - menjelaskan bahwa ini **bukan AI**, `(source)`
  - ketajaman default **0/nonaktif**, `(source)`
  - menyarankan klip pendek karena proses real-time, `(source)`
  - memakai WebGL untuk warna/ketajaman, fallback 2D canvas + SVG filter. `(source)`
- Jangan menambahkan klaim "AI upscale", "mengembalikan detail hilang", atau sejenisnya tanpa bukti dan persetujuan.

### 3.6 Favicon

- Favicon harus muncul di situs utama, halaman error (403/404/503), dan halaman maintenance. `(percakapan)`
- Keputusan yang diambil: gunakan `images/logo-administrator.png` sebagai fallback karena `public/favicon.ico` produksi sempat 0 byte dan `favicon.png` produksi tidak ada. `(percakapan)`
- Di source lokal (6 Des 2026):
  - `welcome.blade.php` memakai `asset('images/logo-administrator.png')` + `/favicon.ico`.
  - `layouts/admin.blade.php`, `layouts/public-articles.blade.php`, dan `errors/smaga-layout.blade.php` memakai `asset('images/logo-administrator.png')`.
  - `errors/smaga-layout.blade.php` **sudah** punya link favicon (dipakai 404 & 503); `403.blade.php` memakai `layouts.admin` yang juga punya favicon.
- Konsistensi source: `[SELESAI - source]`; sisa verifikasi file produksi > 0 byte.

### 3.7 Komunikasi dengan user

- User lebih suka **potongan kode singkat + lokasi penempatan yang tepat** daripada instruksi ZIP/upload yang panjang, ketika sedang memperbaiki bug. `(percakapan)`
- Untuk deploy, user memilih alur ZIP code-only yang diekstrak menimpa project lama. `(percakapan)`
- Jelaskan langkah secara operasional, bukan hanya teori. `(percakapan)`

---

## 4. Keputusan penting dari percakapan sebelumnya

### 4.1 Deploy

- Deploy memakai **ZIP berisi kode saja**, diekstrak ke atas project yang sudah ada. **Jangan menghapus folder project.** `(percakapan)`
- ZIP mengecualikan:
  - `.env`
  - `vendor/`
  - `node_modules/`
  - `storage/`
  - `public/storage`
  - `public/.user.ini`
  - `database/database.sqlite`
  - `tests/`
- `public/build/` **disertakan** karena produksi tidak menjalankan Vite. `(source: docs deploy)`
- Alasan: mempertahankan `.env`, data upload, symlink storage, dan konfigurasi hosting.

### 4.2 Database

- Produksi memakai MySQL/MariaDB. `(source: .env)`
- Backup database dilakukan sebelum deploy; user memilih ekspor via phpMyAdmin. `(percakapan)`
- **Jangan pernah** menjalankan `migrate:fresh` atau menghapus database untuk menyelesaikan error migrasi. `(source: docs deploy + percakapan)`
- Kredensial DB produksi sempat bermasalah (access denied) dan diperbaiki dengan menyesuaikan `.env` ke kredensial nyata. Nama database final **tidak terkonfirmasi** di riwayat yang tersedia. `[BELUM VERIFIKASI]`
- Di riwayat disebut dua kandidat nama:
  - `sql_administrator_sman3_slo_com` (pernah ada di `.env` lokal sebelum deployment lokal 6 Des 2026)
  - `administrator_sman3_slo_sch_id` (terlihat di phpMyAdmin)
  Jangan menebak; cek `.env` produksi dan daftar database di aaPanel/phpMyAdmin.
- Update GitHub 22 Des 2026 membawa tabel `miscellaneous_apps` dan kolom `works.show_soon`; ketiga migration pending lokal (`show_soon`, `miscellaneous_apps`, `add_music_permissions`) sudah dijalankan 30 Des 2026 setelah backup `database/backups/pre-migrate-20261230-115830.sql`. Produksi tetap perlu backup DB dan `php artisan migrate --force` saat deploy.

### 4.3 APP_KEY

- **Jangan mengganti `APP_KEY` produksi.** `(percakapan + docs deploy)`
- Mengganti key dapat membuat data terenkripsi dan cookie lama tidak terbaca.
- `php artisan key:generate` hanya untuk instalasi baru.

### 4.4 Sitemap dan maintenance

- Sitemap harus tetap bisa diakses Google **bahkan** saat maintenance. `(percakapan)`
- **Diperbaiki 6 Des 2026:** route `/sitemap.xml` sudah dipindah ke luar group `PublicMaintenance`; tetap 200 saat maintenance dan dijaga `tests/Feature/SitemapTest.php`. Status: `[SELESAI]`.
- Sitemap bersifat dinamis: halaman publik statis + artikel `published` dengan `published_at` null atau <= sekarang; draft dikecualikan. `(source: SitemapController)`
- Penyebab sitemap sempat 503 adalah maintenance mode, bukan error sitemap. `(percakapan)`

### 4.5 Google Search Console

- Verifikasi kepemilikan lewat meta tag:
  `lfLgYemc6xP7Nu9jZGOnXhdPFzsVAUs0ADgcqV_u_GU` `(source: welcome.blade.php)`
- Sitemap sudah disubmit dan berstatus **Sukses**, 7 halaman ditemukan. `(percakapan)`
- Google memperbarui favicon di hasil pencarian secara independen dari tab browser; bisa butuh hari-minggu. `(percakapan)`

### 4.6 Produksi: memory limit dan gambar

- Produksi sempat 500 saat memproses gambar. Penyebab: `memory_limit` 128M tidak cukup. `(percakapan)`
- Solusi: naikkan `memory_limit` ke 512M dan patch `PublicImageDerivative` agar:
  - membungkus proses dengan try/catch,
  - membebaskan gambar lebih awal,
  - memakai decoder langsung,
  - menghitung budget piksel dari `memory_limit`,
  - menaikkan memory bila diizinkan. `(source)`
- Sudah dibuat `public-image-derivative-fix.zip` dan dideploy; test `PublicSiteTest` lulus. `(percakapan)`

### 4.7 Favicon produksi

- `public/favicon.ico` produksi dilaporkan 0 byte dan `public/favicon.png` tidak ada. `(percakapan)`
- Sudah dibuat `favicon-fix.zip` berisi ICO valid 32/64 + PNG 64px, tetapi user menolak upload dan meminta kode saja. `(percakapan)`
- Rekomendasi yang diberikan: pakai `images/logo-administrator.png` sebagai fallback (Option B). `(percakapan)`

### 4.8 Music Player Beta 2.0 (28 Desember 2026)

- User meminta addon Music Player mandiri untuk website publik dan dashboard admin dengan keputusan: arsitektur `DocumentHost` (satu player per dokumen) untuk beta, Developer dan Penanggung Jawab boleh mengelola, Member hanya melihat daftar dan memutar, lagu bisa ditempatkan untuk website utama dan/atau dashboard, penyimpanan beta di `./data/music` dan rencana berikutnya Supabase. `(percakapan)`
- Implementasi: permission `music.view` dan `music.manage`; library JSON privat di `data/music` (`tracks.json` + `audio/` + `covers/`) di balik kontrak `MusicLibrary`; lirik LRC; favorit lokal; shuffle; durasi terdeteksi otomatis di browser dan tetap dapat disunting. `(source)`
- Perbaikan sampingan: `refreshBadges()` di layout admin tidak memanggil endpoint inbox/recruitment bila pengguna tidak memiliki izin, menghilangkan 403 di konsol Member; katalog pemutar dashboard disegarkan setelah mutasi lewat `SmagaMusicPlayer.refresh()`. `(source)`
- Detail lengkap: `docs/MUSIC_PLAYER_*.md` dan `DEVELOPMENT_LOG.md` bagian 25. Belum di-deploy; migration `2026_12_28_000001_add_music_permissions` belum dijalankan di DB lokal/produksi. `(source)`
- **Tindak lanjut 1 Januari 2027 (lokal, belum deploy):** fitur versi berikutnya diimplementasikan sesuai `docs/MUSIC_PLAYER_NEXT_VERSION_PLAN.md`: parser metadata opsional client-side (tombol "Gunakan metadata file" + modal pratinjau, tidak auto-isi, tidak ada endpoint baru), equalizer 5 band/6 preset (default nonaktif, Web Audio lazy + fallback), waveform statis amplitudo nyata (default) / dinamis dengan cache localStorage per area, Media Session + `getNowPlaying()` + event `smaga:music-player-state`, dan tema visual `ninja` (gelap monokrom + aksen cyan) menggantikan `liquid-glass`. Keputusan user: parser mandiri tanpa dependency baru, durasi tetap otomatis, field judul/artis/album/cover/lirik, lirik tertanam fase pertama, tanpa Discord RPC. Tidak ada migration/endpoint baru. QA browser fitur baru masih perlu sebelum deploy. `(source)`

---

## 5. Hal yang tidak boleh diubah tanpa persetujuan user

1. **`APP_KEY` produksi.** Jangan pernah regenerate.
2. **`.env` produksi.** Jangan menimpa dengan `.env` lokal. Sejak 6 Des 2026 `.env` lokal berisi konfigurasi lokal (`APP_ENV=local`, MySQL XAMPP, `APP_URL=http://127.0.0.1:8000`); nilai lama dibackup ke `.env.local-backup`. `(source + perubahan 6 Des 2026)`
3. **`storage/` dan `public/storage`.** Jangan hapus, jangan ganti symlink tanpa cek.
4. **`public/.user.ini`.** Berisi `open_basedir` dan `session.save_path` khusus hosting. Jangan timpa.
5. **Database produksi.** Jangan `migrate:fresh`, jangan drop tabel, jangan truncate tanpa backup.
6. **Tampilan desktop halaman Karya.** Perubahan mobile tidak boleh menggeser desktop.
7. **Prinsip privasi aspirasi.** Jangan menambahkan pencatatan IP/identitas ke data aspirasi.
8. **Prinsip client-side media.** Jangan menambahkan upload berkas ke server untuk alat kompres/jernih.
9. **Label "bukan AI".** Jangan mengubahnya menjadi klaim AI.
10. **Batas akses Developer.** Modul user/role/backup tetap hanya untuk Developer.
11. **CSP default Report-Only.** Jangan set `CSP_ENFORCE=true` tanpa meninjau pelanggaran di halaman nyata.
12. **Struktur URL publik** yang sudah diindeks Google (`/`, `/visi-misi`, `/anggota`, `/faq`, `/karya`, `/pendaftaran`, `/artikel/{slug}`). Perubahan harus disertai redirect.
13. **Privasi library musik beta.** Jangan memindahkan file musik ke `public/` atau `storage/app/public`; tetap di `data/music` (atau path privat lewat `MUSIC_STORAGE_PATH`) dan dilayani lewat controller dengan pengecekan visibilitas.

---

## 6. Kondisi produksi yang belum beres

### 6.1 Login user `arpaa`

- User melaporkan login gagal dengan pesan `Username atau password salah`. `(percakapan)`
- Penyebab belum dipastikan. Kemungkinan:
  - password salah,
  - user tidak ada / `is_active=false`,
  - role tidak ada,
  - data user di database berbeda dari yang diperkirakan,
  - password hash tidak cocok.
- Jangan langsung reset seluruh database. Cek satu user terlebih dahulu.

### 6.2 Gambar hilang

- User melaporkan banyak gambar tidak tampil, dan hasil pencarian Google menampilkan favicon globe. `(percakapan)`
- Di source lokal, dari 47 path `images/...` yang direferensikan, **30 tidak ada** di `public/images/`. `(source)`
- Angka ini menjelaskan mengapa gambar bisa rusak ketika fallback array dipakai atau ketika DB menyimpan path `images/...` yang tidak ada. `(source)`
- Kondisi produksi belum dicek langsung. `[BELUM VERIFIKASI]`

### 6.3 Favicon

- `[SELESAI - source]` (6 Des 2026): semua layout, termasuk `errors/smaga-layout.blade.php` (404/503), sudah punya link favicon ke `images/logo-administrator.png`.
- Sisa `[BELUM VERIFIKASI]`: pastikan `public/images/logo-administrator.png` dan `public/favicon.ico` di produksi ada dan > 0 byte.

### 6.4 Test suite

- Hasil terakhir (1 Januari 2027, setelah fitur versi berikutnya Music Player): **149 passed (1739 assertions)**, 0 gagal. Test JS addon: 12 passed (`node --test tests/js/music-player.test.mjs`).
- Riwayat: 118 passed (6 Des 2026) -> 124 passed/1255 assertions (16 Des 2026) -> 135 passed/1426 assertions (23 Des 2026) -> 136 passed/1440 assertions (27 Des 2026, loading screen) -> 142 passed/1599 assertions (28 Des 2026, Music Player) -> 145 passed/1671 assertions (30 Des 2026, Miscellaneous) -> 149 passed/1739 assertions (1 Jan 2027, Music Player versi berikutnya).
- Perbaikan: `<env name="APP_URL" value="http://localhost"/>` ditambahkan ke `phpunit.xml`; ini menyelesaikan kegagalan lama `SecurityTest` baris 43 (HSTS) dan 71 (trusted proxy).
- Catatan: kegagalan tambahan di `LevelAccessTest` sempat muncul karena cache route `bootstrap/cache/routes-v7.php` stale; hilang setelah `php artisan route:clear`. Jalankan `route:clear` bila hasil test aneh setelah mengubah route.
- Penyebab yang teridentifikasi: `.env` lokal memakai `APP_URL=https://administrator.sman3-slo.sch.id`, sehingga helper `url()` di test membentuk URL HTTPS; akibatnya semua request test dianggap secure. Ini masalah konfigurasi lingkungan test, bukan bukti fitur produksi rusak. `(source: analisis kode test + `.env`)`

---

## 7. Aset dan hal yang bukan fitur aplikasi

- `.agents/skills/` - kumpulan skill AI (security testing), bukan fitur aplikasi.
- `.github/prompts/`, `.github/skills/` - aset tooling AI.
- `boost.json`, `skills-lock.json` - konfigurasi tooling.
- `resources/js/plugin/burung.js` - plugin Flappy Bird eksperimental.
- `resources/js/gbemu.html` - halaman emulator game eksperimental.
- `resources/views/flappybird.blade.php` - view eksperimental tanpa route.
- `data/splash.txt` - daftar teks Easter egg/loading, bukan data bisnis.
- `console.log(latest)` - file kosong.
- `docs/DEPLOYMENT-AAPANEL.md` - panduan deploy, bukan fitur.

Jangan menghapus aset eksperimental di atas tanpa bertanya; bisa jadi user masih menginginkannya. `(Lihat TODO.md)`

---

## 8. Ringkasan preferensi yang paling sering relevan

1. Jawab ringkas, beri kode + lokasi pasti.
2. Jangan merusak produksi; pertahankan `.env`, storage, symlink, `.user.ini`.
3. Jangan mengubah desktop saat memperbaiki mobile.
4. Jangan mengubah perilaku privat alat media.
5. Jangan mengklaim AI untuk fitur "Jernih".
6. Selalu backup database sebelum perubahan skema.
7. Bedakan fakta source, riwayat percakapan, dan asumsi.
