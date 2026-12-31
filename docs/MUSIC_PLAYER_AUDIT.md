# Music Player Beta 2.0 - Audit

Tanggal: 28 Desember 2026
Status: lokal, belum di-deploy.

Dokumen ini mencatat kondisi sebelum pekerjaan, kebutuhan yang disepakati, temuan selama verifikasi, dan batasan beta.

---

## 1. Kondisi sebelum implementasi

- Belum ada modul musik, tabel, route, permission, maupun aset pemutar audio.
- Website publik memiliki dua host layout: `resources/views/welcome.blade.php` (beranda dan halaman statis) serta `resources/views/layouts/public-articles.blade.php` (halaman artikel). Dashboard memakai `resources/views/layouts/admin.blade.php`.
- Permission dikelola lewat tabel `permissions` dan `permission_role` serta middleware `HasPermission`; seeder acuan ada di `database/seeders/LevelAccessSeeder.php`.
- Upload gambar server-side sudah punya pola validasi ketat (`PublicImageUpload`) sehingga cover musik harus mengikuti prinsip serupa: tidak menerima SVG, re-encode gambar, dan dibatasi dimensi/ukuran.
- Layout admin memanggil endpoint badge (`dashboard.inbox.aspirasi` dan `dashboard.recruitment.unread`) di semua halaman. Untuk akun Member yang tidak memiliki izin inbox/recruitment, pemanggilan ini selalu menghasilkan HTTP 403 di konsol browser.

## 2. Kebutuhan dan keputusan yang disepakati

| Topik | Keputusan |
|---|---|
| Bentuk | Addon mandiri bertema **Music Player Beta 2.0** di `addons/music-player`, dipakai bersama website publik dan dashboard. |
| Isolasi | Addon memiliki CSS, komponen, dan audio engine sendiri; tidak bergantung pada layout host. Host hanya menyediakan mounting point, konfigurasi, auth context, dan adapter data. |
| Jumlah instance | Satu `DocumentHost`: satu player aktif per dokumen, satu `HTMLAudioElement`. Mount kedua menggantikan instance sebelumnya. |
| Area tayang | Lagu dapat ditempatkan untuk website utama (`show_public`), dashboard (`show_dashboard`), atau keduanya. |
| Hak akses | `music.view` dan `music.manage`. Developer dan Penanggung Jawab mendapat keduanya; Member hanya `music.view` (lihat daftar dan memutar). |
| Penyimpanan beta | Folder privat `./data/music` (`tracks.json`, `audio/`, `covers/`), bukan tabel database. Kontrak `MusicLibrary` disiapkan agar bisa diganti Supabase. |
| Lirik | Teks LRC disimpan di record lagu, tanpa tabel terpisah. |
| Playlist | Belum ada tabel playlist; satu library berurutan berdasarkan `sort_order`. |
| Pemulihan sesi | Volume, posisi terakhir, lagu terakhir, dan posisi dock/panel dipulihkan dalam keadaan **paused**. |
| Favorit dan urutan | Favorit disimpan lokal per browser; shuffle didukung; repeat belum. |
| Streaming | File privat dilayani controller dengan dukungan `Range` (206) untuk seek. |

## 3. Audit keamanan dan batasan

- **File privat tidak terekspos langsung.** Library berada di luar `public/`; draft, arsip, dan file lagu dashboard tidak pernah bisa diakses lewat URL publik karena setiap endpoint publik memeriksa `isPubliclyVisible()`.
- **Filter katalog.**
  - Publik: `status === 'published'` dan `show_public === true`.
  - Dashboard player: `status !== 'archived'` dan `show_dashboard === true`.
  - Halaman kelola: semua lagu (termasuk draft/arsip).
- **Payload publik tidak memuat path internal.** `serializePublic` hanya mengirim id, judul, artis, album, durasi, lirik, URL audio/cover, dan `updated_at`. Nama file di disk, status, dan penempatan hanya ada di payload admin.
- **Validasi audio.** Ekstensi dan MIME hasil deteksi finfo sama-sama diperiksa (MP3, M4A, OGG, WAV). M4A yang terdeteksi `video/mp4` dinormalisasi menjadi `audio/mp4`. Nama file disimpan acak; nama asli hanya sebagai metadata yang dibersihkan.
- **Validasi cover.** Hanya JPEG/PNG/WebP valid yang di-decode ulang dengan GD, maksimal 2 MB, 4096 x 4096, dan 16 MP; SVG dan nama berekstensi ganda ditolak. Orientasi EXIF JPEG dinormalisasi. Jika ekstensi GD tidak tersedia, cover ditolak dengan pesan jelas.
- **Response file.** Header `X-Content-Type-Options: nosniff`, `Accept-Ranges: bytes`, `Content-Disposition: inline`, `Cache-Control: private, no-store`.
- **Otorisasi route.** Semua route dashboard memakai middleware `HasPermission`; mutasi (`store`, `update`, `destroy`) memakai `music.manage` dan throttle 30/menit. FormRequest juga memeriksa `music.manage` sebagai lapisan kedua.
- **Tanpa migrasi tabel.** Satu-satunya migration musik hanya menambahkan dua baris permission dan relasinya; idempoten untuk instalasi lama.
- **Tidak ada perubahan pada `.env`, `storage/`, `public/storage`, atau `.user.ini`.**

## 4. Temuan selama implementasi dan verifikasi

1. **Readonly promoted property.** `JsonMusicLibrary` dan `MusicCoverUpload` sempat memakai `readonly string $root` yang menyebabkan error saat properti di-*trim*. Sudah diubah menjadi `private string $root`; jangan dikembalikan.
2. **Deteksi MIME WAV.** finfo membaca WAV uji sebagai `audio/x-wav` / `audio/wav`; daftar MIME di `config/music.php` sudah mencakup keduanya.
3. **Endpoint badge 403 untuk Member.** Layout admin memanggil endpoint inbox/rekruitment tanpa memeriksa izin. Sudah diperbaiki di `layouts/admin.blade.php`: `refreshBadges()` hanya memanggil endpoint yang diizinkan (`inbox.view` dan `recruitment.view`). Ini menghilangkan error 403 di konsol halaman Member.
4. **Katalog pemutar basi setelah mutasi admin.** Setelah tambah/edit/hapus lagu, daftar pada player dashboard belum ikut berubah sehingga dock masih menampilkan lagu yang sudah dihapus. Sudah ditambahkan `reloadTracks()` / `refresh()` pada addon dan dipanggil dari halaman kelola setelah simpan/hapus. Lagu yang dihapus dilepas dari antrean dan audio dihentikan (`removedId`).
5. **Timing verifikasi otomatis.** Script verifikasi sempat menganggap baris "Memuat daftar..." sebagai baris lagu; wait script diperketat agar menunggu judul lagu sebenarnya.

## 5. Batasan beta yang diketahui

- Penyimpanan masih JSON satu berkas dengan lock; belum cocok untuk banyak penulis paralel atau volume besar. Rencana berikutnya Supabase/`MusicLibrary` pengganti.
- Belum ada repeat mode, playlist multi-daftar, kolaborasi/role khusus per lagu, atau transkode audio server-side.
- Durasi lagu diisi otomatis di browser lewat metadata audio saat unggah, tetapi tetap dapat disunting manual; server tidak menghitung durasi.
- Waveform adalah bar sintetis yang mengikuti posisi waktu, bukan analisis amplitudo audio.
- Pemutar hanya di-mount di halaman publik utama dan artikel, tidak di halaman pendaftaran (`recruitment`).
- Deploy produksi belum dilakukan; migration permission musik belum dijalankan di database lokal maupun produksi.
