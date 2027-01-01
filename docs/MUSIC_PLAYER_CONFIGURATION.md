# Music Player Beta 2.0 - Konfigurasi

Tanggal: 28 Desember 2026
Diperbarui: 1 Januari 2027 (fitur versi berikutnya)

---

## 1. Konfigurasi Laravel (`config/music.php`)

| Key | Env | Default | Keterangan |
|---|---|---|---|
| `storage_path` | `MUSIC_STORAGE_PATH` | `base_path('data/music')` | Lokasi library privat (di luar `public/`). |
| `max_audio_kb` | `MUSIC_MAX_AUDIO_KB` | `25600` | Batas ukuran audio (KB) untuk validasi request. Pastikan melebihi `upload_max_filesize`/`post_max_size` PHP. |
| `max_cover_kb` | - | `2048` | Batas ukuran cover (KB). |
| `max_lyrics_chars` | - | `100000` | Batas panjang teks LRC. |
| `audio_mimes` | - | lihat bawah | Ekstensi yang diizinkan beserta daftar MIME yang diterima. |
| `statuses` | - | `draft`, `published`, `archived` | Nilai status yang valid. |
| `player.features` | - | semua `true` | Menyalakan/mematikan fitur player: `playlist`, `lyrics`, `progress`, `notifications`, `shuffle`, `equalizer`, `waveform`, `mediaSession`, dan `metadataParser` (khusus tombol metadata di halaman kelola). |

Daftar MIME audio:

```php
'mp3' => ['audio/mpeg', 'audio/mp3'],
'm4a' => ['audio/mp4', 'audio/x-m4a', 'audio/m4a', 'video/mp4'],
'ogg' => ['audio/ogg', 'application/ogg'],
'wav' => ['audio/wav', 'audio/x-wav', 'audio/wave', 'audio/vnd.wave'],
```

Catatan: `video/mp4` pada M4A dinormalisasi menjadi `audio/mp4` saat disimpan.

Tidak perlu menambah variabel baru ke `.env` untuk fitur beta; semua default sudah aman. Jika `MUSIC_STORAGE_PATH` diisi di produksi, arahkan ke folder di luar `public_html` yang dapat ditulis user PHP (misalnya `/www/wwwroot/administrator.sman3-slo.sch.id/data/music`).

## 2. Permission dan role

Sumber acuan: `database/seeders/LevelAccessSeeder.php` dan migration `2026_12_28_000001_add_music_permissions`.

| Permission | Label | Developer | Penanggung Jawab | Member |
|---|---|---|---|---|
| `music.view` | Melihat daftar musik | Ya | Ya | Ya |
| `music.manage` | Mengelola musik | Ya | Ya | Tidak |

Total izin Developer setelah perubahan: 25. Role lain yang tidak disebut tidak mendapat izin musik lewat migration; bila role kustom perlu akses, atur melalui menu hak akses (khusus Developer).

Instalasi lama:

```bash
php artisan migrate --force
```

Migration bersifat idempoten: memeriksa keberadaan permission dan relasi sebelum menyisipkan. `down()` mencabut relasi role lalu menghapus kedua permission.

## 3. Penyimpanan beta

```text
data/music/
  .gitkeep
  tracks.json
  .lock
  audio/
  covers/
```

- `.gitignore` mengecualikan `/data/music/tracks.json`, `tracks.json.tmp`, `.lock`, `audio/`, dan `covers/` agar data pengguna tidak ikut repo.
- Folder `data/music` harus dapat ditulis oleh proses PHP (`0775` biasanya cukup; jangan `chmod -R 777`).
- Saat deploy, jangan menimpa atau menghapus isi `data/music`; cukup pastikan folder ada dan dapat ditulis.
- Tidak ada perubahan pada `storage/`, `public/storage`, `public/.user.ini`, atau `.env`.

## 4. Konfigurasi host (`App\Support\MusicPlayerHost`)

Konfigurasi dikirim ke browser lewat elemen:

```html
<div id="smaga-music-player-root"></div>
<script id="smaga-music-player-config" type="application/json">{...}</script>
```

Contoh untuk area publik:

```json
{
  "area": "public",
  "source": { "listUrl": "https://contoh/musik/tracks" },
  "appearance": {
    "theme": "ninja",
    "tone": "light",
    "fallbackArtworkUrl": "https://contoh/images/logo-administrator-transparan.png"
  },
  "features": {
    "playlist": true,
    "lyrics": true,
    "progress": true,
    "notifications": true,
    "shuffle": true,
    "equalizer": true,
    "waveform": true,
    "mediaSession": true
  },
  "behavior": {
    "storageKey": "smaga.music.public.v1",
    "rememberVolume": true,
    "rememberPosition": true,
    "restorePaused": true
  }
}
```

Untuk area dashboard: `area: "dashboard"`, `source.listUrl` adalah route `dashboard.music.tracks`, `appearance.tone: "auto"` (mengikuti `data-theme` layout admin), dan `storageKey: "smaga.music.dashboard.v1"`. `appearance.fallbackArtworkUrl` dipakai Media Session bila lagu tidak punya cover atau cover dashboard gagal diambil. `metadataParser` tidak dikirim ke config player, melainkan ke `#music-admin-config`.

Fitur baru tidak menambah variabel `.env`: `equalizer`, `waveform`, `mediaSession`, dan `metadataParser` cukup diatur di `config/music.php`. Mematikan `equalizer` menyembunyikan tab Equalizer dan memaksa EQ nonaktif; mematikan `waveform` menyembunyikan toggle mode dan analisis (tetap memakai bar sintetis); mematikan `mediaSession` melewatkan bridge Media Session; mematikan `metadataParser` menyembunyikan tombol metadata di halaman kelola.

Kapan partial dipasang:

| Host | Area | Syarat |
|---|---|---|
| `resources/views/welcome.blade.php` | publik | Semua halaman kecuali `page === 'recruitment'`. |
| `resources/views/layouts/public-articles.blade.php` | publik | Semua halaman artikel. |
| `resources/views/layouts/admin.blade.php` | dashboard | Hanya pengguna login dengan `music.view`. |

## 5. Halaman kelola musik

- Route: `GET /dashboard/music` (memerlukan `music.view`).
- Konfigurasi klien (`#music-admin-config`): `canManage`, `listUrl`, `storeUrl`, `updateUrl`, `deleteUrl`, `maxAudioKb`, `maxCoverKb`, `maxLyricsChars`, `metadataParser`.
- Tombol "Gunakan metadata file" memakai parser client-side (tanpa endpoint server); batas cover mengikuti `maxCoverKb` dan batas lirik mengikuti `maxLyricsChars`.
- Menu sidebar "Musik" muncul hanya untuk pemilik `music.view`.
- `resources/views/admin/music.blade.php` memuat `resources/js/music-admin.jsx` via `@push('scripts')`.

## 6. Build aset

`vite.config.js` memuat entry berikut:

```js
'resources/js/music-admin.jsx',
'addons/music-player/src/host.jsx',
```

Setelah mengubah JS/CSS musik, jalankan:

```bash
npm run build
```

Pastikan `public/build/manifest.json` memuat entry `resources/js/music-admin.jsx` dan `addons/music-player/src/host.jsx` (hash file dapat berubah). `public/build/**` tidak diedit manual.

## 7. Konfigurasi PHP yang perlu diperhatikan saat deploy

- `upload_max_filesize` dan `post_max_size` harus cukup untuk audio hingga 25 MB (default `max_audio_kb` 25600) dan cover 2 MB.
- `max_execution_time` dan `memory_limit` cukup untuk pemrosesan GD cover (maksimal 16 MP).
- Ekstensi PHP yang dibutuhkan: `gd` (dengan dukungan JPEG/PNG/WebP), `fileinfo`, `exif` (opsional untuk orientasi JPEG; tanpa `exif` cover tetap diproses tanpa rotasi).
- Pastikan `data/music` berada di luar document root (`public/`) dan tidak dilayani langsung oleh web server.

## 8. Perilaku pemutar dan preferensi

- Kunci `localStorage` terpisah antara publik dan dashboard (`smaga.music.public.v1` / `smaga.music.dashboard.v1`).
- Yang dipulihkan: volume, status mute, shuffle, daftar favorit, posisi dock/panel, lagu terakhir, posisi waktu terakhir, `eqEnabled`, `eqPreset`, `eqBands`, dan `waveformMode`. Pemulihan selalu dimulai dari keadaan **paused**.
- Default: equalizer **nonaktif** (`flat`, semua band 0 dB) dan waveform **statis**. Preset EQ: Flat, Bass Boost, Vokal, Rock, Pop, Custom (5 band 60/230/910/3600/14000 Hz, rentang -12..+12 dB, langkah 0.5 dB).
- Cache waveform statis memakai kunci `smaga.music.waveform.v1.<area>.<track.id>.<updated_at>` berisi 60 angka amplitudo 0..1. Cache dibatasi 200 entri per area, dibersihkan LRU berdasarkan `savedAt`, invalid otomatis saat `updated_at` berubah/versi berubah, dan aman terhadap `QuotaExceededError`. Cache tidak berisi data audio mentah atau data sensitif.
- Media Session memakai `navigator.mediaSession` bila tersedia; cover dashboard diambil via `fetch` same-origin sebagai blob lalu object URL-nya di-revoke saat ganti lagu/destroy. Fallback artwork memakai `appearance.fallbackArtworkUrl`.
- `prefers-reduced-motion` dihormati oleh animasi UI dan laju update waveform dinamis.
- Tema addon selalu gelap `ninja` (monokrom + aksen cyan) di publik maupun dashboard; `appearance.tone` hanya menjadi penanda konteks host. `data-theme` dashboard tetap dipantau tanpa mengubah palet addon.
- Fallback: bila Web Audio tidak tersedia/gagal, pemutaran tetap memakai `HTMLAudioElement`, EQ dimatikan, mode waveform dinamis kembali ke statis + `audioNotice`; bila Media Session tidak didukung, bridge melewati semua panggilan tanpa error.
