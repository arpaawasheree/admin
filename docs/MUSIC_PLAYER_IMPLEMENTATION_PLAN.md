# Music Player Beta 2.0 - Implementation Plan

Tanggal: 28 Desember 2026
Status: tahap beta lokal selesai; deploy produksi belum.

---

## 1. Tujuan implementasi

Membangun addon Music Player mandiri yang:

1. bisa dipakai di website publik dan dashboard admin dari satu basis kode;
2. hanya memutar lagu yang memang ditempatkan untuk area tersebut;
3. membatasi pengelolaan lagu ke Developer dan Penanggung Jawab, sementara Member tetap bisa melihat daftar dan memutar;
4. menyimpan library secara privat di `./data/music` tanpa migration tabel;
5. menyiapkan kontrak `MusicLibrary` agar penyimpanan dapat diganti ke Supabase pada tahap berikutnya.

## 2. Ruang lingkup yang dikerjakan

### 2.1 Backend

- [x] `config/music.php` (path penyimpanan, batas ukuran, MIME audio, status, fitur player).
- [x] Kontrak `App\Services\Music\MusicLibrary` + implementasi `JsonMusicLibrary` (lock `flock`, tulis atomic via `.tmp`, struktur `./data/music/{tracks.json,audio/,covers/}`).
- [x] `MusicCoverUpload` (validasi GD, re-encode JPEG/PNG/WebP, orientasi EXIF, batas 2 MB / 4096 / 16 MP).
- [x] `MusicService` (filter publik/dashboard, CRUD file + record, serialisasi publik/dashboard/admin, hapus file saat diganti/dihapus).
- [x] `StoreMusicTrackRequest` dan `UpdateMusicTrackRequest` + pesan validasi Indonesia.
- [x] `PublicMusicController` (`/musik/tracks`, audio, cover).
- [x] `DashboardMusicController` (halaman kelola, library JSON, katalog player, CRUD, audio/cover).
- [x] Trait `ServesMusicFiles` (header file privat + dukungan Range).
- [x] Binding `MusicLibrary -> JsonMusicLibrary` di `AppServiceProvider`.
- [x] Migration `2026_12_28_000001_add_music_permissions` (idempoten; pasang `music.view` / `music.manage` ke role).
- [x] Seeder `LevelAccessSeeder` ikut memuat permission musik.

### 2.2 Addon frontend

- [x] `addons/music-player/src/core/audio-engine.js` - satu `HTMLAudioElement`, event ke controller.
- [x] `core/player-controller.js` - state, antrean, shuffle, favorit, persistensi, preview, `reloadTracks()`.
- [x] `core/storage.js` - memory storage dan browser `localStorage`.
- [x] `core/lrc.js` - parser LRC (metadata, multi-timestamp, offset, baris tanpa timestamp).
- [x] `ui/MusicPlayerApp.jsx` + `ui/icons.jsx` - dock, panel (antrean, lirik, tab), waveform bar, notifikasi ganti lagu.
- [x] `index.jsx` / `host.jsx` - API `mountMusicPlayer`, `DocumentHost` singleton, event `smaga:music-player-ready`, cleanup bfcache/HMR.
- [x] `resources/js/music-player/source.js` - adapter HTTP `createHttpSource`, resolusi tema host.

### 2.3 Integrasi host

- [x] `App\Support\MusicPlayerHost` - konfigurasi per area (`public` / `dashboard`).
- [x] `resources/views/partials/music-player.blade.php` - elemen mount, JSON config, entry Vite.
- [x] Mount di `layouts/admin.blade.php` (khusus pemilik `music.view`) + menu sidebar "Musik".
- [x] Mount di `welcome.blade.php` (kecuali halaman pendaftaran) dan `layouts/public-articles.blade.php`.
- [x] Halaman kelola `resources/views/admin/music.blade.php` + `resources/js/music-admin.jsx` + `resources/css/music-admin.css` (modal tambah/edit, upload, preview, modal konfirmasi hapus).
- [x] `vite.config.js` memuat entry `resources/js/music-admin.jsx` dan `addons/music-player/src/host.jsx`.

### 2.4 Keamanan dan kebersihan repo

- [x] `.gitignore` mengecualikan data runtime (`/data/music/tracks.json`, `.tmp`, `.lock`, `audio/`, `covers/`); `data/music/.gitkeep` disertakan.
- [x] Perbaikan layout admin agar Member tidak memicu 403 endpoint badge.
- [x] Payload publik tanpa path internal dan tanpa status/penempatan.
- [x] Route mutasi memakai throttle dan middleware permission.

### 2.5 Verifikasi

- [x] `tests/Feature/MusicTest.php` - 6 test, 108 assertions.
- [x] `LevelAccessTest` - 20 passed (754 assertions) dengan 25 izin Developer.
- [x] `PublicSiteTest` - 13 passed (127 assertions).
- [x] Full suite - lihat `docs/MUSIC_PLAYER_TESTING.md` untuk hasil akhir.
- [x] Verifikasi browser Edge/CDP 9 skenario (desktop, mobile, publik, Member, hapus).
- [x] `npm run build` sukses.

## 3. Alur kerja yang direncanakan (sudah dijalankan)

1. Baca dokumentasi project, route, layout, dan pola upload yang ada.
2. Rancang kontrak backend dan API sebelum UI.
3. Implementasi library, service, controller, request, route, permission, test.
4. Implementasi addon inti (LRC, audio engine, storage, controller) lalu UI Shadow DOM.
5. Integrasikan host publik dan dashboard + halaman kelola.
6. Build aset, uji unit/feature, verifikasi browser dengan DB SQLite temp dan storage temp (tanpa menyentuh `.env`).
7. Perbaiki temuan (readonly property, 403 badge Member, katalog basi setelah mutasi).
8. Dokumentasikan audit, arsitektur, konfigurasi, API, pengujian, dan catat di `DEVELOPMENT_LOG.md` / `TODO.md`.

## 4. Rencana tahap berikutnya (belum dikerjakan)

| Prioritas | Pekerjaan | Catatan |
|---|---|---|
| P1 | Deploy ke produksi | Backup DB dan `.env`, unggah kode + `public/build` + `data/music/.gitkeep`, jalankan migration permission, `php artisan optimize`. Pastikan folder `data/music` dapat ditulis PHP. |
| P1 | Verifikasi pasca-deploy | Login Developer/PJ/Member, tambah lagu uji, cek streaming Range, cek halaman publik, hapus lagu uji. |
| P2 | Ganti `JsonMusicLibrary` ke Supabase | Cukup buat implementasi baru kontrak `MusicLibrary` dan ubah binding; controller, player, dan format respons tidak perlu berubah. |
| P2 | Repeat mode & playlist multi-daftar | Perlu desain data tambahan. |
| P2 | Kompresi/transkode audio | Jangan menambah upload server-side ke alat kompres/jernih; ini keputusan terpisah. |
| P3 | Analisis waveform nyata | Saat ini bar sintetis mengikuti posisi waktu. |

## 5. Catatan deploy

- Migration yang perlu dijalankan di produksi: `2026_12_28_000001_add_music_permissions` (selain migration pending `show_soon` dan `miscellaneous_apps` yang sudah tercatat di `TODO.md`).
- Jangan pernah menjalankan `migrate:fresh`; backup database terlebih dahulu.
- Folder `data/music` harus berada di luar `public/` dan dapat ditulis oleh user PHP. Jangan ikut menimpa isi library saat deploy kode.
- Jangan unggah `.env`, `storage/`, `public/storage`, atau `public/.user.ini`.
- `public/build` hasil `npm run build` wajib ikut rilis karena addon dan halaman kelola adalah entry Vite baru.
