# Music Player Beta 2.0 - Arsitektur

Tanggal: 28 Desember 2026

---

## 1. Prinsip desain

1. **Addon mandiri.** Seluruh tampilan dan logika pemutar berada di `addons/music-player/`. Addon tidak membaca variabel Laravel, tidak memakai layout Blade, dan tidak bergantung pada kelas CSS host.
2. **Host hanya sebagai pembungkus tipis.** Host Blade menyediakan `#smaga-music-player-root`, JSON konfigurasi, dan entry Vite. Adapter `resources/js/music-player/source.js` adalah satu-satunya bagian yang tahu format respons HTTP backend.
3. **Satu Audio Engine per dokumen.** `index.jsx` menyimpan satu `activeInstance`; pemanggilan `mountMusicPlayer` pada target berbeda akan memanggil `destroy()` instance lama sehingga tidak pernah ada dua audio berjalan bersamaan.
4. **Shadow DOM.** UI React dirender ke Shadow DOM dengan CSS string (`styles.css?inline`) agar gaya addon tidak bocor ke host dan sebaliknya. Tema host diteruskan lewat atribut `data-theme` dan `data-tone` pada root Shadow DOM.
5. **Backend di balik kontrak.** Semua akses data lewat `MusicLibrary`; implementasi beta `JsonMusicLibrary`. Mengganti ke Supabase cukup membuat implementasi baru dan mengubah binding di `AppServiceProvider`.

## 2. Diagram komponen

```text
Blade host (welcome / public-articles / admin)
  |-- #smaga-music-player-root          (mounting point)
  |-- #smaga-music-player-config        (JSON dari MusicPlayerHost)
  |-- @vite addons/music-player/src/host.jsx
          |
          v
  host.jsx
    |-- createHttpSource(config.source.listUrl)   (adapter HTTP)
    |-- createBrowserStorage(config.behavior.storageKey)
    |-- mountMusicPlayer(...)
          |
          v
  index.jsx (DocumentHost singleton)
    |-- Shadow Root + styles.css
    |-- PlayerController ------------------------------+
    |     |-- state + subscribe + persist             |
    |     |-- createAudioEngine() (1 HTMLAudioElement)|
    |     `-- lrc.js (parseLrc, findActiveLyricIndex) |
    `-- MusicPlayerApp.jsx (React UI di Shadow DOM) <-+
```

Untuk halaman kelola musik, host kedua adalah `resources/js/music-admin.jsx` yang berkomunikasi dengan backend lewat `window.Admin.api` dan memerintahkan pemutar lewat `window.SmagaMusicPlayer`.

## 3. Backend

### 3.1 Lapisan

| Lapisan | Berkas | Tanggung jawab |
|---|---|---|
| Konfigurasi | `config/music.php` | Path storage, batas ukuran, daftar MIME, status, fitur player. |
| Kontrak | `app/Services/Music/MusicLibrary.php` | `all`, `find`, `create`, `update`, `delete`. |
| Penyimpanan | `app/Services/Music/JsonMusicLibrary.php` | Baca/tulis `tracks.json` dengan `flock` (shared/exclusive), tulis atomic via `.tmp`, ID UUID, timestamp ISO-8601. |
| Upload cover | `app/Services/Music/MusicCoverUpload.php` | Validasi gambar, re-encode GD, orientasi EXIF, nama acak, simpan di `covers/`. |
| Orkestrasi | `app/Services/Music/MusicService.php` | Filter visibilitas, simpan/hapus file audio & cover, serialisasi payload per audiens, default `sort_order`. |
| Validasi | `app/Http/Requests/MusicTrackRequest.php` + `Store`/`Update` | Aturan field, pesan Indonesia, `authorize()` memeriksa `music.manage`. |
| Route publik | `PublicMusicController` | Katalog publik + streaming audio/cover dengan pengecekan visibilitas. |
| Route dashboard | `DashboardMusicController` | Halaman/JSON library, katalog dashboard, CRUD, streaming dashboard. |
| Streaming | `app/Http/Controllers/Concerns/ServesMusicFiles.php` | Header file privat, `Accept-Ranges`, `nosniff`, `no-store`. |
| Permission | `database/migrations/2026_12_28_000001_add_music_permissions.php` | Menambah `music.view` / `music.manage` dan memasangnya ke role yang ada. |

### 3.2 Aturan visibilitas

| Audiens | Filter | Serializer | Catatan |
|---|---|---|---|
| Publik | `status === 'published' && show_public` | `serializePublic` | Tidak pernah membuka data privat/status. |
| Player dashboard | `status !== 'archived' && show_dashboard` | `serializeDashboard` | Draft boleh tampil di dashboard selama `show_dashboard` aktif. |
| Halaman kelola (`music.view`) | Semua lagu | `serializeAdmin` + `can_manage` | Termasuk draft dan arsip; tombol mutasi hanya muncul jika `can_manage`. |
| Endpoint file publik | Track harus lolos filter publik | - | Draft/arsip/khusus dashboard mengembalikan 404. |
| Endpoint file dashboard | Cukup `music.view` | - | Semua track yang ada di library dapat diputar pengguna berizin. |

Urutan daftar di semua katalog: `sort_order` naik, lalu `created_at` naik.

### 3.3 Struktur data beta

```text
data/music/
  .gitkeep
  tracks.json        (array record lagu, diabaikan Git)
  .lock              (lock flock, diabaikan Git)
  audio/<40 acak>.<mp3|m4a|ogg|wav>
  covers/<32 acak>.<jpg|png|webp>
```

Field record di `tracks.json`:

- `id`, `created_at`, `updated_at`
- `title`, `artist`, `album`, `lyrics`, `duration`
- `status` (`draft` / `published` / `archived`), `show_public`, `show_dashboard`, `sort_order`
- `audio_file`, `audio_mime`, `audio_size`, `audio_original_name`
- `cover_file`, `cover_mime`, `cover_size` (nullable)
- `created_by`, `updated_by`

Konsistensi file: `MusicService::create`/`update` menghapus file baru lagi bila penulisan record gagal; `update` menghapus file lama setelah record baru tersimpan; `delete` menghapus record lalu file audio dan cover.

## 4. Frontend addon

### 4.1 `PlayerController`

- Menyimpan state tunggal: `tracks`, `currentIndex`, `currentTrack`, `isPlaying`, `buffering`, `duration`, `currentTime`, `volume`, `muted`, `shuffle`, `panelOpen`, `panelView`, `error`, `notice`, `favorites`, `dockPos`, `panelPos`, `appearance`.
- `init()` membaca preferensi tersimpan, membuat Audio Engine, memuat daftar dari adapter, lalu memulihkan lagu terakhir pada posisi terakhir dalam keadaan **paused** (`restorePaused`).
- `playIndex`, `next`, `previous`, `handleEnded` menangani antrean; shuffle memilih indeks acak dan menyimpan riwayat untuk `previous`.
- `previewTrack(track)` dipakai halaman kelola untuk memutar lagu yang belum tentu masuk katalog dashboard; lagu pratinjau ditambahkan ke antrean bila belum ada.
- `reloadTracks({ removedId })` menyegarkan katalog dari adapter tanpa memutus lagu yang sedang berjalan. Jika `removedId` sama dengan lagu aktif, engine dihentikan dan lagu dilepas dari antrean. Lagu pratinjau yang tidak ada di katalog dashboard dipertahankan.
- `persist()` menulis preferensi ke storage pada event penting (pause, `pagehide`, `visibilitychange`, perubahan volume/shuffle/favorit/posisi).

### 4.2 Audio Engine

`createAudioEngine()` membungkus satu `new Audio()` dan meneruskan event `timeupdate`, `loadedmetadata`, `durationchange`, `play`, `playing`, `pause`, `waiting`, `canplay`, `ended`, `error` ke controller. Method: `load`, `play`, `pause`, `stop`, `seek`, `setVolume`, `setMuted`, `getCurrentTime`, `getDuration`, `on`, `destroy`.

### 4.3 UI Shadow DOM

`MusicPlayerApp.jsx` menampilkan `null` bila daftar lagu kosong dan tidak ada `currentTrack`, sehingga dock tidak mengganggu halaman. Komponen utama:

- **Dock** ringkas: cover, judul/artis, tombol putar, buka panel. Posisi dapat digeser di desktop dan disimpan.
- **Panel** dengan tab Antrean dan Lirik, kontrol sebelumnya/putar/berikutnya, tombol acak, favorit, pengatur volume, waveform sintetis 60 bar dengan `role="slider"`-style ARIA value, serta pusat area sentuh pada mobile.
- **Lirik** dari parser LRC: metadata `[ti:]`, `[ar:]`, `[offset:]`, beberapa timestamp per baris, baris tanpa timestamp ditampilkan setelah baris berwaktu; baris aktif disorot berdasarkan `currentTime`.
- **Notifikasi ganti lagu** muncul sementara saat lagu berganti otomatis (kecuali panel terbuka).
- **Responsif**: breakpoint desktop/mobile di 641px; dock dan panel menyesuaikan tanpa overflow horizontal.
- `prefers-reduced-motion` dihormati pada animasi UI.

### 4.4 Halaman kelola (`music-admin.jsx`)

- Memuat daftar dari `dashboard.music.library` (semua lagu + `can_manage`).
- Jika `canManage` false: hanya tombol "Putar" dan pemberitahuan read-only; tombol tambah/edit/hapus tidak dirender.
- Form modal: judul, artis, album, status, durasi (otomatis dari metadata audio di browser via `probeAudioDuration`, tetap dapat disunting), urutan, centang tampil website/dashboard, lirik LRC, unggah audio dan cover, hapus cover saat edit.
- Validasi klien sebelum kirim (judul/artis wajib, ukuran file, dsb.) dan menampilkan error 422 dari server per kolom.
- Setelah simpan/hapus, daftar dimuat ulang dan `SmagaMusicPlayer.refresh()` dipanggil agar dock/antrean dashboard ikut mutakhir; saat hapus, `removedId` diferuskan agar lagu yang dihapus dilepas.

## 5. Integrasi host

```text
welcome.blade.php (kecuali page=recruitment) --\
layouts/public-articles.blade.php --------------> partials/music-player (area=public)
layouts/admin.blade.php (@auth + music.view) ---> partials/music-player (area=dashboard)
```

`MusicPlayerHost::configFor(request, area)` menghasilkan:

- `area` (`public` / `dashboard`)
- `source.listUrl` (`route('music.public.tracks')` atau `route('dashboard.music.tracks')`)
- `appearance.theme` (`liquid-glass`) dan `tone` (`light` untuk publik, `auto` untuk dashboard agar mengikuti `data-theme` admin)
- `features` dari `config/music.php` (`playlist`, `lyrics`, `progress`, `notifications`, `shuffle`)
- `behavior.storageKey` terpisah per area (`smaga.music.public.v1` / `smaga.music.dashboard.v1`), `rememberVolume`, `rememberPosition`, `restorePaused`

`host.jsx` mengamati perubahan `data-theme` pada dashboard, memanggil `setAppearance({ tone })`, membersihkan instance pada `pagehide` (kecuali `event.persisted` untuk bfcache), dan menyiarkan event `smaga:music-player-ready`.

## 6. Keputusan yang perlu dipertahankan

- Jangan mengubah `JsonMusicLibrary::$root` / `MusicCoverUpload::$root` menjadi `readonly` promoted property.
- Jangan menaruh file musik di bawah `public/` atau `storage/app/public`.
- Jangan menggabungkan endpoint `dashboard.music.tracks` (katalog player) dengan `dashboard.music.library` (daftar kelola).
- Jangan menghapus `nosniff`, `no-store`, atau pemeriksaan visibilitas di endpoint file.
- Jangan menghapus Shadow DOM/CSS `?inline` tanpa alasan; itu yang menjaga addon tetap mandiri dari layout host.
