# Music Player - Rencana Versi Berikutnya

Tanggal: 29 Desember 2026
Status: **diimplementasikan di lokal (1 Januari 2027), belum deploy**; test unit JS/PHP dan build lulus, QA browser fitur baru masih perlu sebelum rilis.
Baseline: Music Player Beta 2.0 (commit `b3781a4`).

Dokumen ini merencanakan empat penambahan untuk versi setelah Beta 2.0:

1. Parser metadata audio yang **opsional** (tidak mengisi form otomatis).
2. Audio equalizer.
3. Toggle waveform **Statis (amplitudo nyata)** / **Dinamis (realtime)**.
4. Rich Presence yang dibaca browser dan device (Media Session API).

---

## 1. Prinsip dan batasan

- Tetap **addon mandiri** di `addons/music-player`; host Blade hanya mounting point, config, dan adapter data.
- Tetap **satu Audio Engine** (`HTMLAudioElement`) dan satu `DocumentHost` per dokumen.
- **Tidak mengubah file audio asli** di server. Equalizer, waveform, dan rich presence sepenuhnya sisi klien.
- **Tidak menambah dependency baru tanpa persetujuan.** Bila diperlukan library pihak ketiga (mis. parser metadata), tulis alasannya dan minta konfirmasi lebih dulu.
- Semua fitur baru harus punya **fallback** agar pemutaran tetap berjalan bila Web Audio atau API browser tidak tersedia.
- Tidak mengubah `.env`, `storage/`, `public/storage`, `public/.user.ini`, atau struktur `data/music` tanpa kebutuhan yang disetujui.
- Tidak menambah tabel/migration database untuk rencana ini. Metadata tambahan (bila nanti ada) cukup di record JSON yang sudah ada.
- Bahasa UI tetap Indonesia; pertahankan aksesibilitas (`aria-label`, keyboard, focus ring) dan `prefers-reduced-motion`.

---

## 2. Ringkasan prioritas (usulan)

| Prioritas | Fitur | Dampak utama | Ketergantungan |
|---|---|---|---|
| P1 | Parser metadata opsional | Form tambah/edit lagu tidak terisi otomatis; tombol "Gunakan metadata file" | Tidak ada (client-side) |
| P2 | Rich Presence / Media Session | Metadata lagu terbaca browser, media keys, notifikasi, dan lock screen device | Data track + cover dari player |
| P2 | Equalizer | Kontrol nada pemutaran tanpa mengubah file | Web Audio graph |
| P2 | Waveform statis amplitudo + dinamis | Visual waveform sesuai isi audio dan bisa realtime | Web Audio graph + dekode audio |

Urutan pengerjaan yang disarankan: **metadata parser -> Web Audio graph bersama (equalizer + analyser) -> waveform -> rich presence**. Dengan begitu equalizer dan waveform dinamis memakai satu graph/satu `AudioContext`, bukan dua.

---

## 3. Fitur 1 - Parser metadata opsional

### 3.1 Masalah

Saat ini form kelola lagu tidak mengisi judul/artis/album secara otomatis, tetapi durasi terdeteksi otomatis dari metadata audio di browser. User meminta agar metadata file (judul, album, artis, dan lain-lain) **tidak selalu dituliskan ke form**; pemakaian metadata file harus lewat **tombol opsional**.

### 3.2 Perilaku yang diinginkan

1. Saat user memilih file audio, field teks form **tidak berubah otomatis** (judul, artis, album, lirik, cover tetap seperti kondisi sebelum file dipilih).
2. Di dekat input audio muncul tombol opsional **"Gunakan metadata file"**. Tombol aktif setelah file audio dipilih.
3. Menekan tombol menjalankan parser di browser, lalu menampilkan panel/modal pratinjau berisi field yang ditemukan:
   - Judul
   - Artis
   - Album
   - Durasi (bila tag tersedia; lihat 3.4)
   - Cover tertanam (bila ada dan valid)
   - Lirik tertanam (bila ada; bisa ditunda ke fase lanjutan)
4. Setiap field di pratinjau memiliki checkbox. Hanya field yang dicentang yang diterapkan ke form. Default checkbox:
   - dicentang bila field form masih kosong,
   - **tidak dicentang** bila field form sudah berisi nilai manual, agar tidak menimpa tanpa sadar.
5. Tombol **"Terapkan ke form"** menggabungkan field terpilih; **"Batal"** menutup panel tanpa mengubah form.
6. Bila metadata tidak ditemukan, format tidak didukung, atau file rusak: tampilkan pesan informasi yang jelas, form tetap bisa diisi manual, dan tidak ada error di konsol.
7. Parsing hanya berjalan saat tombol ditekan. Tidak ada parsing otomatis saat file dipilih dan tidak ada upload tambahan ke server.

### 3.3 Cakupan format dan pemetaan field

Format audio yang didukung tetap: MP3, M4A, OGG, WAV.

| Format | Sumber metadata | Contoh field |
|---|---|---|
| MP3 | ID3v2 (2.3/2.4), fallback ID3v1 | `TIT2` judul, `TPE1` artis, `TALB` album, `TLEN` durasi, `USLT`/`SYLT` lirik, `APIC` cover |
| M4A | Atom `moov/udta/meta/ilst` | `©nam` judul, `©ART` artis, `©alb` album, `©lyr` lirik, `covr` cover |
| OGG | Vorbis comment | `TITLE`, `ARTIST`, `ALBUM`, `LYRICS`, `METADATA_BLOCK_PICTURE` |
| WAV | RIFF `LIST/INFO` (dan chunk ID3 bila ada) | `INAM` judul, `IART` artis, `IPRD` album, `ICRD` tahun, `ICMT` komentar |

Catatan:
- Hanya field yang sudah ada di form yang dipetakan pada fase pertama: judul, artis, album, durasi, lirik, cover. Field baru seperti genre, tahun, atau nomor track ditunda sampai ada kebutuhan nyata.
- Teks tag harus dibersihkan dari karakter kontrol dan di-escape oleh React; jangan pernah dirender sebagai HTML.
- Cover hasil ekstraksi tetap melewati validasi server (`MusicCoverUpload`) saat disimpan; parser hanya menyiapkan file kandidat.
- Lirik tertanam fase pertama hanya teks tanpa timestamp (USLT/`©lyr`/`LYRICS`). Konversi SYLT ke LRC ditunda karena butuh pemetaan waktu yang tidak selalu konsisten.

### 3.4 Durasi otomatis

Durasi saat ini diisi otomatis dari `HTMLAudioElement` saat file dipilih. Ada dua opsi:

- **Rekomendasi:** durasi tetap terdeteksi otomatis seperti sekarang karena bukan tag teks dan membantu validasi, sedangkan field judul/artis/album/cover hanya lewat tombol metadata.
- **Alternatif:** durasi juga hanya diterapkan lewat tombol metadata; form durasi kosong sampai diisi manual atau metadata diterapkan.

Keputusan ini perlu dikonfirmasi sebelum implementasi.

### 3.5 Pendekatan teknis

- Modul baru: `addons/music-player/src/core/metadata/` (parser murni, tanpa React).
  - `detectFormat.js`, `id3.js`, `mp4.js`, `vorbis.js`, `riff.js`, `index.js`.
- Baca file via `file.slice()` / `file.arrayBuffer()` hanya saat tombol ditekan; batas ukuran mengikuti `max_audio_kb` (default 25 MB).
- Untuk MP4 yang `moov`-nya di akhir file, boleh membaca seluruh buffer hanya saat parsing lalu lepaskan setelah selesai.
- Batasi ukuran tag/frame (mis. cover maks 2 MB, teks tag maks 100 KB) agar file aneh tidak menghabiskan memori.
- **Dua opsi implementasi parser:**
  - **Opsi A - parser mandiri (rekomendasi awal):** tanpa dependency baru, hanya field yang dibutuhkan, ukuran bundle kecil, tetapi cakupan encoding/format lebih terbatas.
  - **Opsi B - library seperti `music-metadata`:** dukungan lebih lengkap, tetapi menambah dependency dan ukuran bundle; perlu persetujuan user.
- Tidak ada perubahan backend untuk fase pertama. Jika nanti metadata tambahan disimpan, cukup tambahkan field opsional di record `data/music/tracks.json` dan serializer.

### 3.6 Kriteria lulus

- [ ] Memilih file audio tidak mengubah field judul/artis/album/cover secara otomatis.
- [ ] Tombol "Gunakan metadata file" muncul dan hanya berjalan saat diklik.
- [ ] Modal pratinjau menampilkan field yang ditemukan dan tidak menimpa nilai manual tanpa centang.
- [ ] File tanpa metadata atau metadata rusak tidak membuat form error.
- [ ] Cover hasil ekstraksi ditolak dengan aman bila SVG/terlalu besar/tidak valid.
- [ ] Parser diuji dengan fixture kecil buatan sendiri (bukan file berhak cipta) untuk MP3 ID3v2.3/2.4, M4A, OGG, WAV, dan file rusak.

---

## 4. Fitur 2 - Audio Equalizer

### 4.1 Tujuan dan batasan

- Mengubah warna suara saat pemutaran di browser (bass, vocal, rock, pop, custom).
- Tidak mengubah file audio di server dan tidak menambah endpoint upload/transkode.
- Default **nonaktif** (flat); pemutaran tanpa equalizer harus tetap sama seperti Beta 2.0.

### 4.2 Arsitektur Web Audio

Gunakan satu Web Audio graph yang dibuat *lazy* saat pertama kali diperlukan (equalizer diaktifkan atau waveform dinamis dipilih):

```text
HTMLAudioElement
  -> MediaElementAudioSourceNode
  -> GainNode (preamp/headroom)
  -> BiquadFilterNode 60 Hz   (lowshelf)
  -> BiquadFilterNode 230 Hz  (peaking)
  -> BiquadFilterNode 910 Hz  (peaking)
  -> BiquadFilterNode 3.6 kHz (peaking)
  -> BiquadFilterNode 14 kHz  (highshelf)
  -> AnalyserNode (untuk waveform dinamis)
  -> AudioContext.destination
```

Catatan penting:
- `createMediaElementSource()` hanya boleh dibuat **sekali** per elemen `<audio>`. Simpan node di engine dan jangan buat ulang saat ganti lagu.
- Buat/resume `AudioContext` pada interaksi user (`play`), karena browser mobile/IOS dapat menangguhkan context sebelum gesture.
- Bila pembuatan graph atau `resume()` gagal, tampilkan notifikasi halus dan tetap pakai jalur `HTMLAudioElement` biasa; jangan sampai audio diam tanpa penjelasan.
- Saat equalizer nonaktif, semua filter berada di gain 0 dB (atau graph belum dibuat sama sekali bila waveform juga statis).
- `stop()`/`destroy()` harus melepas listener dan menutup AudioContext bila tidak dipakai.

### 4.3 Band dan preset usulan

- 5 band: **60 Hz, 230 Hz, 910 Hz, 3.6 kHz, 14 kHz** (cukup untuk mobile, tetap terasa jelas).
- Rentang gain: **-12 dB sampai +12 dB**.
- Preamp/headroom otomatis untuk mencegah clipping saat boost; opsional slider preamp manual.
- Preset awal:

| Preset | 60 Hz | 230 Hz | 910 Hz | 3.6 kHz | 14 kHz |
|---|---:|---:|---:|---:|---:|
| Flat | 0 | 0 | 0 | 0 | 0 |
| Bass Boost | +6 | +4 | +1 | 0 | 0 |
| Vocal | -2 | 0 | +3 | +4 | +1 |
| Rock | +4 | +2 | -1 | +3 | +4 |
| Pop | -1 | +2 | +4 | +2 | -1 |
| Custom | manual | manual | manual | manual | manual |

### 4.4 UI dan persistensi

- Tombol/ikon equalizer di panel pemutar membuka bagian **Equalizer** (bisa berupa tab atau sub-panel).
- Isi: toggle aktif/nonaktif, pilihan preset, 5 slider dengan label frekuensi dan nilai dB, tombol Reset.
- Slider memakai `<input type="range">` dengan `aria-label`, bisa dioperasikan keyboard, dan tidak menyebabkan overflow di mobile 390px.
- Preset aktif berubah menjadi "Custom" saat slider diubah manual.
- Simpan preferensi di storage pemutar (`eqEnabled`, `eqPreset`, `eqBands`) agar bertahan setelah reload; status pemulihan tetap **paused** seperti perilaku sekarang.
- Sediakan tombol pintas "Matikan EQ" yang mengembalikan flat tanpa menghapus preset custom.

### 4.5 Kriteria lulus

- [ ] Audio tetap berjalan normal saat Web Audio tidak didukung atau context gagal dibuat.
- [ ] Equalizer nonaktif default; mengaktifkan/menonaktifkan tidak mengubah posisi lagu.
- [ ] Preset dan slider mengubah suara secara nyata di Chrome/Edge; tidak memicu clipping parah.
- [ ] Preferensi bertahan setelah reload dan tidak bocor antar-area (publik vs dashboard).
- [ ] Tidak ada error konsol saat pindah lagu, seek, pause, atau destroy.
- [ ] Tampilan mobile tidak overflow dan semua slider bisa diakses keyboard.

---

## 5. Fitur 3 - Waveform Statis (amplitudo) vs Dinamis

### 5.1 Kondisi sekarang

Waveform berupa 60 bar sintetis; tinggi bar tidak berasal dari audio, hanya bar aktif yang mengikuti rasio `currentTime / duration`.

### 5.2 Target dua mode

| Mode | Tinggi bar | Perilaku saat diputar | Sumber data |
|---|---|---|---|
| **Statis** (default usulan) | Sesuai amplitudo nyata tiap segmen lagu | Tetap; hanya warna/progres yang bergerak mengikuti posisi | Hasil dekode offline audio |
| **Dinamis** | Mengikuti frekuensi/energi audio saat itu | Berubah realtime mengikuti suara | `AnalyserNode` Web Audio |

- Toggle **Statis / Dinamis** ditempatkan dekat waveform atau di pengaturan panel, dengan `aria-pressed`/segmented control.
- Pilihan disimpan di storage pemutar.
- Default **Statis** agar tampilan tetap dekat dengan Beta 2.0 tetapi bar mencerminkan isi lagu.
- Bila mode dinamis dipilih tetapi Web Audio tidak tersedia, fallback ke statis (atau bar sintetis bila analisis statis juga gagal).

### 5.3 Analisis statis (amplitudo)

1. Saat lagu aktif pertama kali dan mode statis dipakai, ambil audio yang sama dengan stream player (same-origin, cookie sesi dashboard ikut terkirim).
2. Dekode di browser dengan `OfflineAudioContext` pada sample rate rendah (mis. 8000-11025 Hz, mono) agar memori PCM kecil; batasi durasi ekstrem (mis. > 15 menit fallback ke bar sintetis).
3. Hitung 60 bin amplitudo (peak/RMS per segmen), normalisasi ke skala 0..100 dengan kurva yang tidak membuat bar pelan menghilang.
4. Tampilkan bar statis; progres aktif tetap dihitung dari posisi waktu.
5. Selama analisis berjalan atau bila gagal, tampilkan bar sintetis lama agar UI tidak kosong.
6. Batalkan analisis bila lagu diganti/destroy (`AbortController`/token) supaya hasil lagu lama tidak menimpa lagu baru.

Cache:
- Simpan array 60 angka (0..100) di `localStorage` dengan kunci yang memuat `track.id` + `updated_at` + versi cache, dipisah per area (publik/dashboard).
- Invalidasi otomatis saat file lagu diperbarui (`updated_at` berubah) atau bila cache rusak/versi berbeda.
- Batasi jumlah entri (mis. 200 lagu, hapus yang paling lama) dan tangani `QuotaExceededError` dengan aman.
- Cache tidak boleh berisi data sensitif; hanya angka amplitudo.

### 5.4 Analisis dinamis (realtime)

- Memakai `AnalyserNode` dari Web Audio graph bersama (lihat bagian 4.2).
- `fftSize` 256/512; petakan bin frekuensi ke 60 bar dengan skala logaritmik (mis. 40 Hz - 14 kHz); ambil amplitudo dengan `getByteFrequencyData`.
- Update memakai `requestAnimationFrame`, dibatasi sekitar 30 fps; hentikan loop saat paused, tab tersembunyi (`document.hidden`), atau mode kembali statis.
- Hormati `prefers-reduced-motion`: kurangi frekuensi update/amplitudo gerak, atau sarankan mode statis sebagai default; pengguna tetap bisa memilih dinamis.
- Tidak ada cache untuk mode dinamis.

### 5.5 Kriteria lulus

- [ ] Mode statis menampilkan tinggi bar yang berbeda sesuai audio (bukan 60 bar datar/sintetis) setelah analisis selesai.
- [ ] Mode statis tetap menyorot progres sesuai posisi waktu dan bisa di-seek.
- [ ] Mode dinamis merespons suara saat playing dan berhenti/tenang saat paused.
- [ ] Toggle bertahan setelah reload; fallback berjalan bila Web Audio/dekode gagal.
- [ ] Tidak ada kebocoran listener, request ganda, atau analisis lagu lama menimpa lagu baru.
- [ ] Pindah lagu, hapus lagu, dan destroy tidak meninggalkan loop `requestAnimationFrame`.

---

## 6. Fitur 4 - Rich Presence (Browser dan Device)

### 6.1 Arti "rich presence" di sini

Prioritas utama: **Media Session API** standar browser. Ini membuat judul, artis, album, cover, status putar, dan posisi lagu terbaca oleh:

- kontrol media browser (Chrome/Edge media hub, tab media),
- tombol media hardware/keyboard,
- notifikasi dan lock screen Android,
- panel media Windows/macOS bila didukung browser.

Tambahan internal: event/API state pemutar agar host atau skrip browser lain bisa membaca "sedang diputar apa" tanpa mengubah DOM.

Di luar cakupan: rich presence aplikasi eksternal seperti Discord RPC yang membutuhkan jembatan lokal/aplikasi desktop; browser biasa tidak bisa menulis ke sana secara langsung. Bila nanti dibutuhkan, buat adapter terpisah dan minta persetujuan.

### 6.2 Perilaku Media Session

- Set metadata setiap lagu aktif berubah:
  - `title`, `artist`, `album`,
  - `artwork` dari cover lagu (bila ada), dengan beberapa ukuran bila tersedia (mis. 96, 128, 192, 256, 384, 512) dan fallback artwork dari config host.
- Atur `navigator.mediaSession.playbackState` ke `playing` / `paused` / `none` sesuai state engine.
- Atur `navigator.mediaSession.setPositionState({ duration, position, playbackRate })` dengan penjagaan `duration > 0` dan nilai finite; perbarui saat play/pause/seek/ratechange dan periodik (mis. tiap 1 detik saat playing, bukan tiap `timeupdate`).
- Daftarkan action handler (dibungkus `try/catch` karena dukungan browser berbeda):
  - `play` -> `controller.play()`
  - `pause` -> `controller.pause()`
  - `previoustrack` -> `controller.previous()`
  - `nexttrack` -> `controller.next()`
  - `seekto` -> `controller.seek(detail.seekTime)`
  - `seekbackward` / `seekforward` -> geser ±10 detik (atau `detail.seekOffset`)
  - `stop` -> pause dan posisi kembali ke 0
- Jangan menduplikasi handler saat init ulang; lepas handler dengan `setActionHandler(action, null)` saat `destroy()`.
- Jangan mengubah `document.title` host; biarkan Media Session yang menangani informasi media.

### 6.3 Cover untuk device

- Cover publik memakai URL same-origin HTTPS yang sudah ada.
- Cover dashboard membutuhkan sesi login; jangan asumsikan OS bisa mengambil URL dashboard dengan cookie. Ambil cover lewat `fetch` same-origin (`credentials: 'same-origin'`), ubah menjadi `Blob`/object URL untuk `artwork`, dan `revokeObjectURL` saat lagu berganti/destroy.
- Bila cover tidak ada atau gagal diambil, boleh pakai artwork fallback dari konfigurasi host; jangan mengirim URL rusak.

### 6.4 API/event internal untuk host

- Tambahkan `SmagaMusicPlayer.getNowPlaying()` yang mengembalikan snapshot read-only:
  - `track` (`id`, `title`, `artist`, `album`, `coverUrl`),
  - `isPlaying`, `currentTime`, `duration`, `area`.
- Kirim event `smaga:music-player-state` di `document` pada perubahan penting (ganti lagu, play/pause, seek selesai, ended, error) dengan detail snapshot yang sama. Jangan kirim tiap `timeupdate` agar tidak membebani listener.
- Event ini tidak boleh memuat token/kredensial baru; hanya data lagu yang memang sudah ada di katalog area tersebut.

### 6.5 Kriteria lulus

- [ ] `navigator.mediaSession.metadata` berisi judul, artis, album, dan artwork yang sesuai saat lagu diputar.
- [ ] `playbackState` dan `positionState` berubah benar saat play/pause/seek/ended.
- [ ] Tombol next/previous/seek dari media hub memanggil aksi player dengan benar.
- [ ] Tidak ada artwork yang gagal dimuat di dashboard (memakai blob URL yang di-revoke).
- [ ] `getNowPlaying()` dan event `smaga:music-player-state` mengembalikan data yang konsisten.
- [ ] `destroy()` melepas action handler dan tidak memicu error setelah player dilepas.

---

## 7. Perubahan file yang diperkirakan

### 7.1 Modul baru (addon)

- `addons/music-player/src/core/metadata/` - parser MP3/M4A/OGG/WAV dan helper sanitasi.
- `addons/music-player/src/core/audio-graph.js` - Web Audio graph bersama (preamp, EQ, analyser, fallback).
- `addons/music-player/src/core/equalizer.js` - definisi band/preset dan mapping nilainya.
- `addons/music-player/src/core/waveform.js` - analisis amplitudo statis, cache, mapper analyser dinamis.
- `addons/music-player/src/core/media-session.js` - integrasi Media Session + artwork blob.
- `addons/music-player/src/core/presence.js` - snapshot `getNowPlaying()` dan event state (bila dipisah).

### 7.2 File diubah (perkiraan)

- `addons/music-player/src/core/audio-engine.js` - dukungan graph, analyser, fallback.
- `addons/music-player/src/core/player-controller.js` - state EQ, mode waveform, cache, Media Session, snapshot presence.
- `addons/music-player/src/ui/MusicPlayerApp.jsx` - toggle waveform, panel equalizer, label/aria.
- `addons/music-player/src/ui/icons.jsx` - ikon equalizer/waveform.
- `addons/music-player/src/styles.css` - gaya panel/slider/segmented control + mobile + reduced motion.
- `addons/music-player/src/index.jsx` - ekspos `getNowPlaying()` dan refresh state.
- `resources/js/music-admin.jsx` - tombol "Gunakan metadata file" + modal pratinjau + merge field.
- `resources/css/music-admin.css` - gaya modal/tombol metadata.
- `resources/views/admin/music.blade.php` / `config/music.php` - hanya bila perlu feature flag (`metadataParser`, `equalizer`, `waveformModes`, `mediaSession`).
- `resources/views/partials/music-player.blade.php` / `app/Support/MusicPlayerHost.php` - hanya bila config fallback artwork atau feature flag perlu dikirim ke klien.
- Test dan dokumentasi baru di `docs/MUSIC_PLAYER_NEXT_VERSION_PLAN.md` (dokumen ini), `docs/MUSIC_PLAYER_*.md` terkait, `DEVELOPMENT_LOG.md`, `TODO.md`.

Tidak diperlukan migration database baru.

---

## 8. Tahapan implementasi dan estimasi urutan

### Fase 0 - Konfirmasi keputusan
- Setujui opsi parser (mandiri vs library), perilaku durasi, jumlah band/preset EQ, default waveform, ruang lingkup Media Session.
- Buat fixture audio kecil untuk pengujian parser dan sample rate waveform.

### Fase 1 - Parser metadata opsional (P1)
- Implementasi parser mandiri (atau library bila disetujui).
- Tombol "Gunakan metadata file" + modal pratinjau + merge aman.
- Uji unit fungsi murni dan QA browser tambah/edit lagu.

### Fase 2 - Web Audio graph + equalizer (P2)
- Graph bersama dengan fallback; preset/band/slider; persistensi.
- QA desktop/mobile, reload, playback tetap normal saat fitur dimatikan.

### Fase 3 - Waveform statis/dinamis (P2)
- Analisis amplitudo offline, cache, fallback sintetis.
- Analyser realtime + toggle; QA seek, ganti lagu, hapus lagu, reduced motion.

### Fase 4 - Rich Presence (P2)
- Media Session metadata/action/position, artwork blob dashboard.
- `getNowPlaying()` + event host; QA browser/device manual.

### Fase 5 - QA akhir, build, dokumentasi, rilis
- Jalankan seluruh test PHP yang ada (`MusicTest`, `LevelAccessTest`, full suite) dan verifikasi browser/CDP.
- `npm run build`, perbarui dokumentasi dan `TODO.md`.
- Deploy mengikuti checklist yang ada (backup DB, migration pending, `data/music` writable, `public/build` disertakan).

---

## 9. Rencana pengujian

### 9.1 Test otomatis/fungsi murni
- Parser metadata: tag lengkap, tag sebagian, tanpa tag, encoding UTF-8/UTF-16/Latin-1, cover valid/terlalu besar, file terpotong/rusak.
- Equalizer: mapping preset ke 5 band, perubahan menjadi Custom, nilai clamp -12..+12, bypass/flat.
- Waveform: normalisasi peak/RMS, jumlah 60 bar, invalidasi cache saat `updated_at` berubah, fallback saat dekode gagal.

### 9.2 Verifikasi browser (Edge headless/CDP + manual)
- Form tambah lagu: pilih audio tidak mengubah field; tombol metadata menampilkan pratinjau; merge tidak menimpa manual tanpa centang; batal tidak mengubah form.
- Equalizer: aktif/nonaktif, preset, slider, persistensi, pindah lagu, seek, tanpa error konsol.
- Waveform: statis berbeda tinggi sesuai audio, dinamis bereaksi saat playing, toggle persistensi, fallback saat Web Audio diblokir.
- Rich Presence: cek `navigator.mediaSession.metadata`, `playbackState`, `positionState`, action handler next/previous/seek, `getNowPlaying()`, event state.
- Device/manual: Chrome/Edge desktop (Windows media hub), Android Chrome (notifikasi/lock screen) bila tersedia; catat perbedaan Firefox/Safari.
- Regresi: 9 skenario verifikasi Beta 2.0 tetap lulus (publik, Member read-only, mobile, hapus lagu, 0 error/HTTP >= 400).

### 9.3 Keamanan dan privasi
- Parsing metadata sepenuhnya client-side; tidak ada endpoint baru untuk membaca file.
- Semua teks tag ditampilkan lewat React (escape otomatis) dan dibatasi ukurannya.
- Cover ekstraksi tetap divalidasi ulang server; SVG ditolak.
- Blob URL artwork di-revoke; tidak ada kebocoran URL privat dashboard ke pihak ketiga.
- Tidak ada data pribadi/IP yang dicatat.

---

## 10. Risiko dan mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Parser mandiri tidak mencakup semua varian tag | Metadata sebagian tidak terbaca | Cakup format utama, fallback aman, catat field yang didukung; opsi library bila disetujui |
| `AudioContext` ditolak/ditangguhkan di mobile | Audio diam atau EQ gagal | Buat/resume saat gesture user; fallback ke `HTMLAudioElement` biasa dan beri notifikasi halus |
| `MediaElementAudioSourceNode` hanya sekali per elemen | Graph rusak saat re-init | Simpan node di engine; jangan buat ulang; tangani cleanup destroy |
| Dekode audio statis memakan memori | Lag/crash di file panjang | Sample rate rendah, batas durasi, batalkan saat ganti lagu, fallback bar sintetis |
| Analisis/waveform mengganggu playback | Patah-patah | Analisis async di luar jalur playback, cache, batasi fps rAF |
| Media Session berbeda antar browser | Kontrol device tidak seragam | Feature detect + try/catch, uji manual per browser, jangan andalkan sebagai satu-satunya kontrol |
| Cover dashboard butuh auth | Artwork tidak muncul di OS | Fetch blob same-origin + object URL, revoke saat ganti lagu |
| Preferensi EQ/waveform bentrok antar-area | Pengalaman tidak konsisten | Simpan di storage pemutar per area (publik/dashboard) dan beri versi skema |

---

## 11. Keputusan yang diambil (diimplementasikan 1 Januari 2027)

1. **Parser metadata:** parser mandiri tanpa dependency baru (tanpa `music-metadata`).
2. **Durasi:** tetap terdeteksi otomatis dari browser seperti sebelumnya; durasi hasil tag hanya tersedia di hasil parser untuk pratinjau dan tidak ditampilkan sebagai field terpisah di modal.
3. **Field yang diambil:** judul, artis, album, cover, lirik. Genre/tahun/nomor track tidak ditambahkan ke form/record.
4. **Equalizer:** 5 band (60/230/910/3600/14000 Hz) + 6 preset (Flat, Bass Boost, Vokal, Rock, Pop, Custom); rentang -12..+12 dB langkah 0.5 dB; preamp headroom otomatis.
5. **Default equalizer:** nonaktif (`flat`); EQ dan preferensi tersimpan terpisah per area.
6. **Waveform default:** statis amplitudo nyata (60 bar, cache localStorage per area), dinamis sebagai pilihan dengan fallback statis.
7. **Rich Presence:** Media Session + event `smaga:music-player-state` + `getNowPlaying()`; tanpa integrasi Discord RPC/pihak ketiga.
8. **Lirik tertanam:** ikut fase pertama sebagai teks biasa (USLT/Aclyr/LYRICS/komentar); konversi SYLT ber-timestamp ditunda.
9. **Tampilan:** addon beralih ke tema gelap `ninja` (monokrom, aksen cyan, tipografi monospace, dock miring) sebagai arah visual baru; `liquid-glass` tidak lagi dipakai host.

---

## 12. Definisi selesai rencana ini

- Semua fitur yang disetujui berfungsi di area publik dan dashboard tanpa mengubah file audio di server.
- Tidak ada regresi pada pemutaran, pemulihan sesi paused, tampilan mobile, dan verifikasi Beta 2.0.
- Fallback berjalan saat Web Audio/Media Session tidak tersedia.
- `php artisan test` tetap lulus, `npm run build` sukses, dan verifikasi browser/CDP terdokumentasi.
- `DEVELOPMENT_LOG.md` dan `TODO.md` diperbarui saat implementasi dimulai/selesai.

## 13. Status implementasi (1 Januari 2027)

Sudah diimplementasikan di lokal, **belum di-deploy**:

- **Parser metadata** (`addons/music-player/src/core/metadata/`): MP3 ID3v2.2/2.3/2.4 + fallback ID3v1, M4A, OGG Vorbis/Opus, WAV RIFF/ID3; teks dibersihkan, cover dibatasi (`maxCoverKb`), SVG ditolak; tidak pernah melempar error ke UI.
- **Halaman kelola** (`resources/js/music-admin.jsx`): tombol "Gunakan metadata file", modal pratinjau dengan checkbox per field (default hanya field kosong), merge aman, Batal/Escape tanpa perubahan, cover blob menjadi `File` dengan preview dan revoke object URL, status pesan untuk file tanpa metadata/rusak/terlalu besar. Flag `metadataParser` dihormati.
- **Equalizer** (`equalizer.js`, `audio-graph.js`, `audio-engine.js`, `player-controller.js`, UI): 5 band/6 preset, graph Web Audio lazy dengan satu `MediaElementSource`, preamp headroom, bypass flat, persistensi `eqEnabled`/`eqPreset`/`eqBands`, fallback + `audioNotice`.
- **Waveform** (`waveform.js`, UI): statis amplitudo nyata (offline decode 11.025 kHz, RMS+peak, 60 bar, batas 15 menit), fallback sintetis, cache per area/`updated_at`/versi (maks 200, LRU, quota-safe), dinamis `AnalyserNode` (~30 fps, berhenti saat paused/tab tersembunyi, reduced-motion), persistensi `waveformMode`.
- **Rich Presence** (`media-session.js`, `presence.js`, `index.jsx`): metadata/artwork/playback/position state, action handler lengkap, artwork dashboard blob URL + revoke, `getNowPlaying()`, event `smaga:music-player-state`, `destroy()` melepas handler.
- **Host/backend**: `appearance.theme = ninja`, `fallbackArtworkUrl`, flag fitur `equalizer`/`waveform`/`mediaSession` di host, `metadataParser` di config admin; `config/music.php` diperluas. Tidak ada migration/endpoint baru.
- **Test**: `tests/js/music-player.test.mjs` (12 test lulus) dan test baru di `tests/Feature/MusicTest.php` (total 7 test/122 assertions lulus). `npm run build` sukses.
- **Dokumentasi**: `docs/MUSIC_PLAYER_ARCHITECTURE.md`, `CONFIGURATION`, `API`, `TESTING`, `DEVELOPMENT_LOG.md` bagian 38, `TODO.md`.

Belum selesai: verifikasi browser/CDP untuk fitur baru (metadata modal, EQ, waveform, Media Session), QA perangkat fisik, dan deploy. Checkbox kriteria di dokumen ini sengaja belum ditandai seluruhnya sampai QA browser selesai.
