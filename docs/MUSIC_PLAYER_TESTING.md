# Music Player Beta 2.0 - Pengujian

Tanggal: 28 Desember 2026

---

## 1. Perintah pengujian

```bash
php artisan route:clear
php artisan test --filter=MusicTest
php artisan test --filter=LevelAccessTest
php artisan test --filter=PublicSiteTest
php artisan test --no-coverage
```

Test memakai SQLite `:memory:` (lihat `phpunit.xml`). `MusicTest` mengarahkan `music.storage_path` ke folder sementara `storage/framework/testing/music-*` dan menghapusnya lewat `beforeApplicationDestroyed`, sehingga tidak menyentuh `data/music` lokal.

## 2. Cakupan `tests/Feature/MusicTest.php`

6 test, 108 assertions:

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

## 3. Test terkait lain

- `LevelAccessTest` - 20 passed (754 assertions). Termasuk assertion bahwa Developer memiliki 25 izin (bertambah `music.view` dan `music.manage`) dan matriks izin route dashboard mengikuti role.
- `PublicSiteTest` - 13 passed (127 assertions). Memastikan halaman publik tetap 200/aman setelah penambahan partial pemutar (termasuk halaman maintenance).
- Full suite terakhir (28 Desember 2026, setelah perubahan `refresh()` dan layout admin): **142 passed (1599 assertions)**, 0 gagal. Lihat `DEVELOPMENT_LOG.md` bagian 25.

## 4. Verifikasi browser manual (Edge headless via CDP)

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

## 5. Verifikasi build dan sintaks

- `npm run build`: sukses (Vite 7). Output mencakup `assets/host-*.js` (addon pemutar) dan `assets/music-admin-*.js` + `assets/music-admin-*.css` (halaman kelola).
- `php -l` bersih untuk seluruh file PHP baru/diubah.
- `php artisan route:clear` dijalankan bila route berubah.

## 6. Yang belum diuji otomatis/di produksi

- Pemutaran audio nyata di Chrome/Firefox/Safari perangkat fisik (verifikasi memakai Edge headless di Windows).
- Seek Range pada file MP3/M4A/OGG nyata (test memakai WAV sintetis; header Range diverifikasi, browser stream juga teruji pada WAV).
- Beban multi-admin bersamaan terhadap lock JSON.
- Lingkungan produksi aaPanel (PHP-FPM, Nginx, `open_basedir`, izin tulis `data/music`, `upload_max_filesize`/`post_max_size`).
- Setelah deploy: ulangi minimal langkah 1-6 dan 9 dengan akun Developer, PJ, dan Member nyata, lalu hapus data uji.
