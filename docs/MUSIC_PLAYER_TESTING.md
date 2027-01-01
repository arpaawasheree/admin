# Music Player Beta 2.0 - Pengujian

Tanggal: 28 Desember 2026
Diperbarui: 1 Januari 2027 (fitur versi berikutnya, layout responsif/animasi anime.js, redesign halaman kelola, QA browser)

---

## 1. Perintah pengujian

```bash
php artisan route:clear
php artisan test --filter=MusicTest
php artisan test --filter=LevelAccessTest
php artisan test --filter=PublicSiteTest
php artisan test --no-coverage
node --test tests/js/music-player.test.mjs
```

Test PHP memakai SQLite `:memory:` (lihat `phpunit.xml`). `MusicTest` mengarahkan `music.storage_path` ke folder sementara `storage/framework/testing/music-*` dan menghapusnya lewat `beforeApplicationDestroyed`, sehingga tidak menyentuh `data/music` lokal. Test JS memakai Node built-in test runner (Node 24, tanpa dependency tambahan) dan fixture biner buatan sendiri.

## 2. Cakupan `tests/Feature/MusicTest.php`

7 test, 122 assertions:

1. **katalog publik hanya memuat lagu terbit yang ditempatkan untuk website dan menyembunyikan file privat**
   - Membuat lagu terbit publik, draft, khusus dashboard, dan arsip.
   - Memastikan `/musik/tracks` hanya memuat lagu terbit publik, tidak membocorkan `audio_file`/`cover_file`/`status`.
   - Endpoint audio publik mengembalikan 200 dengan `Accept-Ranges: bytes` dan `nosniff`; audio/cover draft dan arsip 404.
   - `/dashboard/music/tracks` memuat lagu non-arsip dengan `show_dashboard` (termasuk draft), tanpa arsip atau lagu khusus publik.
   - `/dashboard/music/library` memuat semua lagu dan `can_manage: false` untuk pengguna `music.view` saja.
2. **Developers dan Penanggung Jawab dapat CRUD lagu beserta file audio dan cover**
   - Create 201 + file di `audio/` dan `covers/` + lirik tersimpan.
   - Cover dashboard dapat diakses dan `Content-Type: image/jpeg`.
   - Update via `POST` + `_method=PUT`: mengganti audio, menghapus cover, file lama terhapus.
   - Delete: record dan file terhapus; delete ulang 404.
3. **validasi unggahan menolak audio dan cover yang tidak valid tanpa meninggalkan lagu**
   - Tanpa audio -> 422.
   - Audio palsu (`palsu.mp3` berisi teks) -> 422.
   - Cover SVG -> 422.
   - Status tidak dikenal -> 422.
   - Tidak ada record/file tersisa di storage.
4. **tamu tidak dapat membuka perpustakaan musik dashboard**
   - JSON library/tracks -> 401; halaman HTML -> redirect login.
5. **member hanya bisa melihat dan memutar, tanpa hak tambah ubah atau hapus**
   - Member (`music.view`) bisa membaca library/tracks, membuka halaman kelola (`canManage:false`), dan streaming audio dashboard.
   - POST/PUT/DELETE -> 403; pengguna tanpa `music.view` -> 403.
   - Data tetap utuh setelah percobaan.
6. **streaming audio mendukung range request untuk pencarian posisi**
   - `Range: bytes=0-3` -> 206 + `Content-Range: bytes 0-3/{total}` + `Accept-Ranges: bytes`.
   - Request penuh 200 dengan `Cache-Control` berisi `private` dan `no-store`.
7. **konfigurasi host pemutar memuat fitur versi berikutnya dan tetap terpisah per area**
   - `appearance.theme` = `ninja`, `fallbackArtworkUrl` berakhir di `/images/logo-administrator-transparan.png`.
   - Flag `equalizer`, `waveform`, `mediaSession` aktif di host; storage key publik/dashboard tetap terpisah.
   - Halaman `/dashboard/music` mengirim `metadataParser:true` dan `theme:"ninja"`.
   - Menonaktifkan flag lewat `config('music.player.features.*')` membuat host mengembalikan `false`.

## 2.1 Cakupan `tests/js/music-player.test.mjs`

15 test lulus (`node --test tests/js/music-player.test.mjs`):

- **Parser metadata**: ID3v2.3 lengkap (termasuk lirik `USLT` dan cover `APIC`), ID3v2.4 syncsafe + UTF-16, fallback ID3v1, penolakan cover di atas batas, M4A/OGG Vorbis/WAV RIFF, file rusak/kosong/tidak didukung, file tidak terbaca/terlalu besar.
- **Equalizer**: 5 band dan 6 preset, clamp -12..+12, normalisasi state, perubahan manual menjadi `custom`, bypass saat nonaktif, reset, preamp headroom.
- **Waveform**: bar sintetis deterministik, bins amplitudo RMS+peak, mapping frekuensi logaritmik, sampling `AnalyserNode`, cache per area + invalidasi `updated_at`/versi, prune LRU, `QuotaExceededError`, analisis offline sukses/batas durasi/gagal dekode/HTTP gagal.
- **Layout**: normalisasi `panelLayout` dan ambang layout samping (900px), clamp posisi dock/panel (termasuk posisi negatif dan ukuran elemen lebih besar dari viewport), posisi default panel di atas dock dan penyesuaian saat resize/compact mobile.
- **Presence**: snapshot `getNowPlaying` untuk track kosong dan terisi.
- **Media Session**: metadata/artwork publik + fallback, `playbackState`, `positionState`, action handler (`play`, `pause`, `previous`, `next`, `seek`, `seekBy`, `stop`), artwork dashboard via fetch blob + revoke saat ganti lagu/destroy, dan fallback aman saat API tidak didukung.

## 3. Test terkait lain

- `LevelAccessTest` - 20 passed (760 assertions). Termasuk assertion bahwa Developer memiliki 25 izin (bertambah `music.view` dan `music.manage`) dan matriks izin route dashboard mengikuti role.
- `PublicSiteTest` - 14 passed (170 assertions). Memastikan halaman publik tetap 200/aman setelah penambahan partial pemutar (termasuk halaman maintenance).
- Full suite terakhir (1 Januari 2027, setelah fitur versi berikutnya Music Player): **149 passed (1739 assertions)**, 0 gagal, durasi ~159,41 dtk. Test JS: **15 passed**. Lihat `DEVELOPMENT_LOG.md` bagian 38, 39, dan 25.

## 4. Verifikasi browser manual (Edge headless via CDP)

### 4.1 Beta 2.0 (28 Desember 2026)

Lingkungan: server temp `http://127.0.0.1:8011` dengan SQLite temp, storage temp `MUSIC_STORAGE_PATH`, `.env` lokal tidak disentuh. Script dan artefak: `%TEMP%\opencode\music-verify\` (`verify.js`, `verification.json`, folder `shots/`). Akun uji sementara `verifydev` (Developer) dan `verifymember` (Member).

Hasil final: **9/9 skenario lulus, 0 error konsol, 0 respons HTTP >= 400, 0 request gagal** di semua langkah.

| Langkah | Yang diverifikasi | Hasil |
|---|---|---|
| 1 | Login Developer, halaman `/dashboard/music` kosong, menu "Musik" di sidebar, player belum menampilkan dock | Lulus; empty state tampil; 0 error. |
| 2 | Tambah lagu lewat modal: judul, artis, album, status Terbit, centang Website+Dashboard, urutan 7, lirik LRC, upload WAV 6 detik, cover PNG. Durasi terdeteksi otomatis. | Lulus; durasi 6 terisi otomatis ("Durasi terdeteksi otomatis: 0:06 (6 detik)."), 1 baris tabel, ringkasan "1 total lagu 1 tayang di website 1 aktif di dashboard"; dock player dashboard ikut memuat lagu (1 track). |
| 3 | Klik "Putar" di tabel: preview lagu, panel Shadow DOM terbuka, tab Lirik, seek ke 2.8 dtk. | Lulus; `isPlaying=true`, waveform 60 bar, lirik 3 baris, baris aktif "Baris kedua lirik", cover termuat (`naturalWidth=613`). |
| 4 | Edit lagu: prefill modal (termasuk cover dan centang hapus cover), validasi klien judul kosong, lalu simpan perubahan. | Lulus; pesan validasi "Judul lagu wajib diisi."; data berubah menjadi "Lagu Verifikasi Revisi" / "Tim Musik Revisi"; jumlah & ringkasan tetap benar. |
| 5 | Halaman publik `/`: host player tersedia, katalog dimuat, buka panel, putar lagu. | Lulus; katalog 1 lagu, dock tampil di kanan bawah, `isPlaying=true` dan `currentTime` berjalan (>1,5 detik), judul lagu benar. |
| 6 | Logout, login Member, buka `/dashboard/music`: hanya tombol "Putar", tidak ada "Tambah lagu"/"Edit"/"Hapus"; config `canManage=false`; klik Putar berhasil. | Lulus; tidak ada error 403 di konsol setelah perbaikan badge; preview Member berjalan. |
| 7 | Mobile 390x844 sebagai Member: daftar dalam wrapper scroll horizontal tanpa overflow halaman; buka panel pemutar. | Lulus; `overflowX=0` pada dokumen, wrapper 332px dengan tabel 576px dapat digulir, panel berada di dalam viewport (`x=8..382`, `y=425..836`), 0 error. |
| 8 | Mobile 390x844 sebagai Developer: buka modal "Tambah lagu", ukur modal dan tombol aksi. | Lulus; modal 358x793 di dalam viewport, `modalOverflowX=0`, `pageOverflowX=0`, form satu kolom (`324px`), tombol aksi tercapai dengan menggulir modal, lalu "Batal" menutup modal. |
| 9 | Desktop 1440x900: hapus lagu lewat tombol "Hapus" + dialog konfirmasi. | Lulus; dialog "Hapus lagu?" tampil, setelah konfirmasi daftar kembali kosong, ringkasan 0, dock player hilang (0 track, katalog dashboard kosong), `/musik/tracks` publik kosong. |

### 4.2 Fitur versi berikutnya, layout responsif, animasi, dan redesign halaman kelola (1 Januari 2027)

Verifikasi lokal via tool browser (Chromium, tab login memakai user sementara `qa.music.temp` yang sudah dihapus setelahnya; viewport tab ~445x573; QA desktop memakai iframe 1280x800 yang di-scale 0.34; preferensi localStorage QA dikembalikan ke default):

- **Cover/fallback & host**: cover tampil akurat, fallback artwork sebelum ikon saat tanpa cover (dock + panel), host `#smaga-music-player-root` `position: fixed; inset: 0; z-index: 2147483002; pointer-events: none` dan tidak `inert` saat loader; dock tampil di atas loading screen/transisi piksel; 0 error konsol.
- **Panel & layout**: buka/tutup panel dianimasikan anime.js (opacity/transform antara terukur), tab lirik/daftar lagu/equalizer berganti dengan transisi; mobile compact menampilkan panel dalam viewport dan menyembunyikan dock selama panel terbuka lalu menampilkannya kembali; `panelLayout` `side`/`bottom` persist per area (`smaga.music.dashboard.v1`); di layar sempit tetap efektif `bottom`.
- **Clamp & drag**: iframe desktop 1280x800 (layout `side`, dua panel 404px berdampingan, toggle Samping/Bawah aktif) — drag panel dan dock ke batas maksimal menghasilkan `stack left 8`, `dock left 8.07`, `dock bottom 8` saat ditarik ke sudut lain, tanpa koordinat negatif; resize ke 390 beralih ke `bottom` compact tanpa overflow horizontal, resize kembali memulihkan `side` dan ukuran dock terukur benar (bug `scrollbar-gutter: stable` dan remount dock sudah diperbaiki).
- **Animasi dock/notice**: `next()` saat panel tertutup menjalankan animasi dock (cover/title antara terukur), notice muncul hingga opacity 1, klik notice membuka panel.
- **Dashboard `/dashboard/music`**: hero/statistik/filter pencarian/empty state/modal responsif di mobile, label statistik tidak terpotong, modal dalam viewport; tema gelap (`data-theme="dark"`) membuat modal/kartu/input memakai palet gelap; submit form kosong menampilkan 3 pesan validasi klien; tombol tutup/modal berfungsi; 0 error konsol selama QA.

Belum diverifikasi ulang di QA ini:

- submit form tambah/edit berhasil lewat UI setelah redesign (logika API tidak diubah; validasi klien dan tampilan modal sudah diuji);
- tombol metadata/equalizer/waveform dinamis/Media Session pada data audio nyata (test unit JS mencakup logika murni; QA browser fitur tersebut masih perlu sebelum deploy);
- emulasi `prefers-reduced-motion` di browser (jalur reduced-motion diverifikasi lewat hook `matchMedia` dan aturan CSS `@media (prefers-reduced-motion: reduce)`, belum diemulasi runtime);
- perangkat fisik Android/iOS dan Firefox/Safari.

## 5. Verifikasi build dan sintaks

- `npm run build`: sukses (Vite 7). Output mencakup `assets/host-*.js` (addon pemutar) dan `assets/music-admin-*.js` + `assets/music-admin-*.css` (halaman kelola); manifest lokal mencakup entry `addons/music-player/src/host.jsx` dan `resources/js/music-admin.jsx`.
- `php -l` bersih untuk file PHP yang diubah (`app/Support/MusicPlayerHost.php`, `app/Http/Controllers/DashboardMusicController.php`, `config/music.php`, `tests/Feature/MusicTest.php`).
- `php artisan route:clear` dijalankan bila route berubah.
- Tidak ada dependency npm/composer baru; parser metadata, equalizer, waveform, dan test JS memakai modul/kode yang sudah ada.

## 6. Yang belum diuji otomatis/di produksi

- Verifikasi browser fitur versi berikutnya (lihat 4.2) di Chrome/Edge/Firefox/Safari dan perangkat fisik (Android lock screen/Windows media hub).
- Pemutaran audio nyata di Chrome/Firefox/Safari perangkat fisik (verifikasi memakai Edge headless di Windows).
- Seek Range pada file MP3/M4A/OGG nyata (test memakai WAV sintetis; header Range diverifikasi, browser stream juga teruji pada WAV).
- Beban multi-admin bersamaan terhadap lock JSON.
- Lingkungan produksi aaPanel (PHP-FPM, Nginx, `open_basedir`, izin tulis `data/music`, `upload_max_filesize`/`post_max_size`).
- Setelah deploy: ulangi minimal langkah 1-6 dan 9 dengan akun Developer, PJ, dan Member nyata, lalu hapus data uji.
