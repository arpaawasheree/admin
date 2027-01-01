# Music Player Beta 2.0 - API

Tanggal: 28 Desember 2026
Diperbarui: 1 Januari 2027 (fitur versi berikutnya; tidak ada endpoint backend baru)

---

## 1. Konvensi umum

- Format JSON sukses: `{ "ok": true, "data": ... }` (kadang disertai `message` dan `can_manage`).
- Format error JSON: `{ "ok": false, "message": "..." }` atau format validasi Laravel `{ "message": "...", "errors": { "field": ["..."] } }` dengan HTTP 422.
- Endpoint publik di dalam group `PublicMaintenance`: saat situs dalam mode perawatan, endpoint musik publik ikut mengembalikan 503.
- Endpoint dashboard memerlukan sesi login (middleware `auth`), throttle `dashboard` (default 120/menit), dan `Accept: application/json`. Mutasi (POST/PUT/DELETE) memerlukan token CSRF (`X-CSRF-TOKEN`).
- Tanggal/waktu dikirim dalam format ISO-8601 (mis. `2026-12-28T21:30:00+07:00`).
- Semua URL file audio/cover dibangun dari nama route Laravel dan membutuhkan sesi (dashboard) atau lolos filter publik (publik).

## 2. Endpoint publik

### 2.1 Katalog publik

```http
GET /musik/tracks
Accept: application/json
```

Middleware: `PublicMaintenance`, `throttle:60,1`. Route name: `music.public.tracks`.

Hanya mengembalikan lagu dengan `status = published` dan `show_public = true`, diurutkan berdasarkan `sort_order` lalu `created_at`.

Contoh respons 200:

```json
{
  "ok": true,
  "data": [
    {
      "id": "b30f90ae-a5c1-4834-a53c-6feefd5531fe",
      "title": "Lagu Verifikasi Revisi",
      "artist": "Tim Musik Revisi",
      "album": "Uji Beta 2.0",
      "duration": 6,
      "lyrics": "[ti:Lagu Verifikasi]\n[00:00.50] Baris pertama",
      "audio_url": "https://contoh/musik/tracks/b30f90ae-a5c1-4834-a53c-6feefd5531fe/audio",
      "cover_url": "https://contoh/musik/tracks/b30f90ae-a5c1-4834-a53c-6feefd5531fe/cover",
      "updated_at": "2026-12-28T21:31:00+07:00"
    }
  ]
}
```

Field internal seperti `audio_file`, `cover_file`, `status`, `show_public`, `show_dashboard`, dan `sort_order` **tidak pernah** dikirim ke publik. `cover_url` bernilai `null` bila lagu tidak punya cover.

### 2.2 Stream audio publik

```http
GET /musik/tracks/{track}/audio
```

Route name: `music.public.audio`.

- 200 bila ada dan lolos filter publik (`published` + `show_public`); selain itu 404 (termasuk draft, arsip, lagu khusus dashboard, dan id tidak dikenal).
- Respons berupa file dengan `Content-Type` MIME audio tersimpan, `Accept-Ranges: bytes`, `Content-Disposition: inline; filename="{id}.{ext}"`.
- Mendukung header `Range: bytes=0-3` -> HTTP 206 dengan `Content-Range`.
- `Cache-Control: private, no-store`, `X-Content-Type-Options: nosniff`.

### 2.3 Cover publik

```http
GET /musik/tracks/{track}/cover
```

Route name: `music.public.cover`. Aturan visibilitas sama dengan audio publik; 404 bila tidak lolos atau cover tidak ada.

## 3. Endpoint dashboard

Prefix `/dashboard`, name prefix `dashboard.`. Semua memerlukan `music.view` kecuali disebut lain.

### 3.1 Halaman kelola musik

```http
GET /dashboard/music
```

Route name: `dashboard.music.index`. Mengembalikan view `admin.music` berisi elemen `#music-admin-config` (JSON konfigurasi klien) dan `#music-admin-app`. Jika header `Accept: application/json` dikirim, otomatis mengembalikan respons yang sama dengan `dashboard.music.library`.

Contoh isi `#music-admin-config`:

```json
{
  "canManage": true,
  "listUrl": "https://contoh/dashboard/music/library",
  "storeUrl": "https://contoh/dashboard/music/tracks",
  "updateUrl": "https://contoh/dashboard/music/tracks/__ID__",
  "deleteUrl": "https://contoh/dashboard/music/tracks/__ID__",
  "maxAudioKb": 25600,
  "maxCoverKb": 2048,
  "maxLyricsChars": 100000,
  "metadataParser": true
}
```

`metadataParser` menentukan apakah tombol "Gunakan metadata file" dan modal pratinjau metadata dirender. Parsing metadata sepenuhnya dilakukan di browser (MP3/M4A/OGG/WAV); tidak ada endpoint server baru untuk membaca metadata. Cover hasil ekstraksi tetap dikirim sebagai bagian form multipart biasa dan divalidasi ulang oleh server.

### 3.2 Daftar kelola (semua lagu)

```http
GET /dashboard/music/library
Accept: application/json
```

Route name: `dashboard.music.library`. Mengembalikan semua lagu (termasuk draft dan arsip) dengan serializer admin:

```json
{
  "ok": true,
  "can_manage": false,
  "data": [
    {
      "id": "...",
      "title": "...",
      "artist": "...",
      "album": null,
      "duration": 6,
      "lyrics": "...",
      "audio_url": ".../dashboard/music/tracks/{id}/audio",
      "cover_url": ".../dashboard/music/tracks/{id}/cover",
      "updated_at": "...",
      "status": "published",
      "show_public": true,
      "show_dashboard": true,
      "sort_order": 7,
      "audio_original_name": "lagu.wav",
      "audio_size": 48044,
      "cover_size": 12345,
      "created_at": "...",
      "updated_at": "..."
    }
  ]
}
```

`can_manage` bergantung pada izin `music.manage` pengguna.

### 3.3 Katalog player dashboard

```http
GET /dashboard/music/tracks
Accept: application/json
```

Route name: `dashboard.music.tracks`. Hanya lagu dengan `status != archived` dan `show_dashboard = true`. Bentuk data sama dengan serializer dashboard (tanpa field status/penempatan/sort_order/admin), URL audio/cover mengarah ke route dashboard.

### 3.4 Tambah lagu

```http
POST /dashboard/music/tracks
Content-Type: multipart/form-data
```

Route name: `dashboard.music.store`. Middleware tambahan: `music.manage`, `throttle:30,1`. FormRequest: `StoreMusicTrackRequest`.

Field:

| Field | Wajib | Aturan |
|---|---|---|
| `title` | Ya | string, maks 160 |
| `artist` | Ya | string, maks 160 |
| `album` | Tidak | string, maks 160 |
| `lyrics` | Tidak | string, maks `max_lyrics_chars` (default 100000) |
| `duration` | Tidak | numeric, 0-86400 (detik; bisa desimal) |
| `status` | Ya | `draft` / `published` / `archived` |
| `show_public` | Tidak | boolean (`1`/`0`/`true`/`false`) |
| `show_dashboard` | Tidak | boolean |
| `sort_order` | Tidak | integer 0-9999; kosong = otomatis setelah urutan terbesar (+10) |
| `audio` | Ya | file, maks `max_audio_kb` (default 25600 KB), ekstensi + MIME valid (MP3/M4A/OGG/WAV) |
| `cover` | Tidak | file, maks 2048 KB, harus gambar JPEG/PNG/WebP valid; SVG ditolak; dimensi maks 4096x4096 dan 16 MP |

Respons 201:

```json
{
  "ok": true,
  "message": "Lagu berhasil ditambahkan.",
  "data": { "...serializer admin..." }
}
```

Respons 422 (contoh):

```json
{
  "message": "Format audio harus MP3, M4A, OGG, atau WAV yang valid.",
  "errors": { "audio": ["Format audio harus MP3, M4A, OGG, atau WAV yang valid."] }
}
```

### 3.5 Ubah lagu

```http
PUT /dashboard/music/tracks/{track}
Content-Type: multipart/form-data
```

Route name: `dashboard.music.update`. FormRequest: `UpdateMusicTrackRequest`. Karena PHP/HTML tidak selalu mengirim PUT multipart, Laravel menerima `POST` dengan field `_method=PUT` (cara yang dipakai halaman kelola dan test). Middleware: `music.manage`, `throttle:30,1`.

Aturan field sama dengan tambah, kecuali:

- `audio` opsional; bila tidak dikirim file lama dipertahankan.
- `remove_cover` opsional (boolean); `1` menghapus cover lama kecuali ada `cover` baru yang diunggah.
- `sort_order` kosong mempertahankan urutan lama; `duration` kosong menjadi `null`; `lyrics` kosong menjadi `null`; `album` kosong menjadi `null`.

Respons 200: `{ "ok": true, "message": "Lagu berhasil diperbarui.", "data": {...} }`. Jika id tidak ditemukan: 404 `{ "ok": false, "message": "Lagu tidak ditemukan." }`. File audio/cover lama dihapus setelah record baru tersimpan.

### 3.6 Hapus lagu

```http
DELETE /dashboard/music/tracks/{track}
Accept: application/json
```

Route name: `dashboard.music.destroy`. Middleware: `music.manage`, `throttle:30,1`.

Respons 200: `{ "ok": true, "message": "Lagu berhasil dihapus." }`; record dan file audio/cover ikut dihapus. Id tidak ditemukan -> 404 JSON.

### 3.7 Stream audio & cover dashboard

```http
GET /dashboard/music/tracks/{track}/audio
GET /dashboard/music/tracks/{track}/cover
```

Route name: `dashboard.music.audio` / `dashboard.music.cover`. Memerlukan `music.view`; semua lagu di library dapat diputar (termasuk draft/arsip). 404 bila id atau file tidak ada. Header dan dukungan Range sama dengan endpoint publik.

## 4. Ringkasan status HTTP

| Kondisi | Status |
|---|---|
| Katalog/list/stream sukses | 200 |
| Tambah lagu sukses | 201 |
| Range request audio | 206 |
| Tamu mengakses endpoint dashboard (JSON) | 401 |
| Tamu mengakses `/dashboard/music` (HTML) | redirect ke login |
| Tanpa `music.view` / `music.manage` | 403 |
| Id lagu tidak ditemukan | 404 |
| Validasi field/upload gagal | 422 |
| Rate limit terlambat | 429 |
| Situs maintenance (endpoint publik) | 503 |

## 5. API JavaScript addon

Modul `addons/music-player/src/index.jsx` mengekspor:

```js
mountMusicPlayer({ target, config, source, storage })
```

- `target`: elemen DOM yang akan diberi Shadow Root.
- `config`: `{ area, appearance, features, behavior }` (lihat `DEFAULT_CONFIG`). `appearance` mencakup `theme: 'ninja'`, `tone`, dan `fallbackArtworkUrl`; `features` mencakup `equalizer`, `waveform`, `mediaSession` selain fitur Beta 2.0.
- `source`: `{ listTracks: () => Promise<object[]> }` (adapter HTTP ada di `resources/js/music-player/source.js`).
- `storage`: `{ read, write, clear }`.

Mengembalikan objek `player` (versi `2.1.0`, juga tersedia di `window.SmagaMusicPlayer` setelah `host.jsx` boot):

| Method | Keterangan |
|---|---|
| `getState()` | Snapshot state saat ini. |
| `getNowPlaying()` | Snapshot read-only `{ track: { id, title, artist, album, coverUrl } \| null, isPlaying, currentTime, duration, area }`. |
| `subscribe(fn)` | Berlangganan perubahan state; mengembalikan fungsi unsubscribe. |
| `play()` / `pause()` | Toggle/set pemutaran lagu aktif. |
| `playTrack(index)` | Putar lagu berdasarkan indeks antrean. |
| `next()` / `previous()` | Navigasi antrean (menghormati shuffle). |
| `seek(seconds)` / `setVolume(0..1)` | Atur posisi dan volume. |
| `preview(track)` | Putar lagu dari data admin meski tidak termasuk katalog dashboard. |
| `refresh(options)` | Muat ulang katalog dari adapter; `{ removedId }` melepas lagu yang dihapus. |
| `open()` / `close()` / `toggle()` | Buka/tutup panel pemutar. |
| `setAppearance(patch)` | Ubah tema/tone/fallback artwork, mis. `{ tone: 'dark' }`. |
| `setEqualizerEnabled(enabled)` | Aktif/nonaktifkan EQ; mengembalikan `Promise<boolean>` dan fallback bila Web Audio gagal. |
| `setEqualizerPreset(id)` | Terapkan preset `flat`/`bass`/`vocal`/`rock`/`pop`/`custom`. |
| `setEqualizerBand(index, value)` | Atur gain band 0-4 (-12..+12 dB, dibulatkan 0.5); preset menjadi `custom`. |
| `resetEqualizer()` | Reset band ke flat tanpa mengubah status aktif/nonaktif. |
| `setWaveformMode('static' \| 'dynamic')` | Ganti mode waveform; `dynamic` fallback ke `static` bila Web Audio tidak tersedia. Mengembalikan `Promise<boolean>`. |
| `destroy()` | Lepas React root, hentikan engine, tutup AudioContext, lepas action handler Media Session, bersihkan listener/timer. |

Event DOM:

- `smaga:music-player-ready` - dikirim ke `document`, `event.detail` berisi objek player.
- `smaga:music-player-state` - dikirim ke `document` pada perubahan penting (ganti lagu, play/pause, seek selesai, ended, error, pemulihan state), `event.detail` sama dengan hasil `getNowPlaying()`. Tidak dikirim tiap `timeupdate`; tidak memuat token/kredensial baru.

`host.jsx` juga membersihkan dirinya saat `pagehide` (kecuali bfcache) dan HMR dispose.

Modul lain yang diekspor: `PlayerController`, `parseLrc`, `findActiveLyricIndex`, `formatTime`, `createAudioEngine`, `createMemoryStorage`, `createBrowserStorage`, `DEFAULT_CONFIG`, `EQ_BANDS`, `EQ_PRESETS`. Parser metadata tersedia dari `addons/music-player/src/core/metadata/index.js` (`parseAudioMetadata`) dan dipakai `resources/js/music-admin.jsx`.
