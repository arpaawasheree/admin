@extends('layouts.admin')
@section('title', 'Kompres Media')

@section('content')
<div id="mediaCompressor">
<style>
#mediaCompressor .field{display:flex;flex-direction:column;gap:6px}
#mediaCompressor .field>label{font-size:.78rem;font-weight:800;letter-spacing:.01em}
#mediaCompressor .hint{font-size:.74rem;color:var(--muted);font-weight:500;letter-spacing:0}
#mediaCompressor input[type="number"],#mediaCompressor input[type="text"],#mediaCompressor select{width:100%;min-height:44px;border:1px solid var(--line);border-radius:12px;background:var(--surface-solid);color:var(--ink);padding:0 12px;font:inherit;font-size:.86rem}
#mediaCompressor input[type="color"]{width:100%;height:44px;padding:4px;border:1px solid var(--line);border-radius:12px;background:var(--surface-solid)}
#mediaCompressor input[type="file"]{width:100%;min-height:44px;border:1px dashed var(--line-strong);border-radius:12px;background:var(--surface-solid);color:var(--muted);padding:6px 10px;font:inherit;font-size:.8rem;cursor:pointer}
#mediaCompressor input[type="file"]::file-selector-button{min-height:44px;margin-right:10px;border:1px solid var(--line);border-radius:14px;background:var(--surface);color:var(--ink);padding:0 14px;font:inherit;font-weight:700;cursor:pointer}
#mediaCompressor input[type="file"]:focus-visible{outline:3px solid var(--cyan);outline-offset:2px}
#mediaCompressor .sr-file{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}
#mediaCompressor input[type="range"]{width:100%;accent-color:var(--ocean);margin:10px 0}
#mediaCompressor .checkline{display:inline-flex;align-items:center;gap:8px;font-size:.86rem;font-weight:600;min-height:44px;margin-right:14px}
#mediaCompressor .checkline input{width:18px;height:18px;accent-color:var(--ocean)}
#mediaCompressor .grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
#mediaCompressor .mc-drop{display:block;position:relative;border:1.5px dashed var(--line-strong);border-radius:14px;padding:18px;text-align:center;transition:.18s;cursor:pointer;background:rgba(0,168,232,.04)}
#mediaCompressor .mc-drop:hover,#mediaCompressor .mc-drop.is-over{border-color:var(--ocean);background:rgba(0,168,232,.12)}
#mediaCompressor .mc-drop:focus-within{outline:3px solid var(--cyan);outline-offset:2px}
#mediaCompressor .filelist{margin:10px 0 0;padding:0;list-style:none;display:grid;gap:6px;font-size:.8rem}
#mediaCompressor .filelist li{display:flex;justify-content:space-between;gap:10px;padding:8px 10px;border:1px solid var(--line);border-radius:10px}
#mediaCompressor .results{display:grid;gap:10px;margin-top:14px}
#mediaCompressor .result{display:grid;grid-template-columns:84px minmax(0,1fr) auto;gap:12px;align-items:center;padding:10px;border:1px solid var(--line);border-radius:12px;background:var(--surface-solid)}
#mediaCompressor .result img{width:84px;height:60px;object-fit:cover;border-radius:8px;background:var(--bg)}
#mediaCompressor .result strong{display:block;font-size:.82rem;word-break:break-word}
#mediaCompressor .result small{display:block;color:var(--muted);font-size:.74rem;margin-top:2px}
#mediaCompressor .bar{height:8px;border-radius:999px;background:rgba(0,168,232,.14);overflow:hidden;margin-top:12px}
#mediaCompressor .bar>i{display:block;height:100%;width:0;border-radius:999px;background:linear-gradient(90deg,#18a9ee,#0077B6);transition:width .15s}
#mediaCompressor .split{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:14px}
#mediaCompressor .preview-box{border:1px solid var(--line);border-radius:12px;padding:8px;background:var(--surface-solid);text-align:center;font-size:.74rem;color:var(--muted)}
#mediaCompressor .preview-box img{display:block;width:100%;max-height:200px;object-fit:contain;border-radius:8px;margin-bottom:6px;background:repeating-conic-gradient(rgba(0,0,0,.07) 0 25%,transparent 0 50%) 0 0/16px 16px}
#mediaCompressor .preview-box canvas{display:block;width:100%;max-height:220px;object-fit:contain;border-radius:8px;margin-bottom:6px;background:repeating-conic-gradient(rgba(0,0,0,.07) 0 25%,transparent 0 50%) 0 0/16px 16px}
#mediaCompressor .preview-box .preview-label{display:block;font-weight:800;letter-spacing:.06em;text-transform:uppercase;font-size:.68rem}
@media(max-width:720px){#mediaCompressor .grid3,#mediaCompressor .split{grid-template-columns:1fr}}
</style>

<div class="panel">
    <h2>Kompres &amp; jernihkan media</h2>
    <p class="muted">Pemrosesan berjalan di browser. Berkas asli tidak diunggah atau ditimpa; hasil kompresi atau penjernihan diunduh sebagai berkas baru.</p>
    <div class="toolbar" role="group" aria-label="Jenis kompresi">
        <button class="btn btn-primary" type="button" data-action="compress-tab" data-id="image" aria-pressed="true">Gambar</button>
        <button class="btn btn-glass" type="button" data-action="compress-tab" data-id="video" aria-pressed="false">Video</button>
        <button class="btn btn-glass" type="button" data-action="compress-tab" data-id="enhance" aria-pressed="false">Jernih gambar</button>
        <button class="btn btn-glass" type="button" data-action="compress-tab" data-id="enhanceVideo" aria-pressed="false">Jernih video</button>
    </div>
</div>

<section class="panel" id="imagePanel">
    <h2>Kompres gambar</h2>
    <p class="muted">Atur ukuran, format, kualitas, dan penyesuaian. Bisa beberapa gambar sekaligus. Metadata seperti EXIF dan lokasi GPS otomatis hilang karena gambar digambar ulang di canvas.</p>

    <label class="mc-drop" for="imageFile" id="imageDrop">
        <strong>Pilih atau tarik gambar ke sini</strong><br>
        <span class="hint">JPG, PNG, WebP, AVIF, GIF (frame pertama). Bisa pilih banyak berkas.</span>
        <input class="sr-file" id="imageFile" type="file" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" multiple>
    </label>
    <ul class="filelist" id="imageFileList"></ul>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="imageFormat">Format hasil</label>
            <select id="imageFormat"><option value="auto">Ikuti format asli</option></select>
            <span class="hint" id="imageFormatHint">Format yang didukung browser Anda muncul di sini.</span>
        </div>
        <div class="field">
            <label for="imageResize">Cara mengecilkan</label>
            <select id="imageResize">
                <option value="longest">Sisi terpanjang</option>
                <option value="width">Lebar maksimum</option>
                <option value="height">Tinggi maksimum</option>
                <option value="none">Tanpa ubah ukuran</option>
            </select>
        </div>
        <div class="field">
            <label for="imageMax">Batas ukuran (px)</label>
            <input id="imageMax" type="number" min="64" max="8000" step="10" value="1920">
        </div>
    </div>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="imageRatio">Potong rasio</label>
            <select id="imageRatio">
                <option value="free">Bebas (tanpa potong)</option>
                <option value="16:9">16:9 (landscape)</option>
                <option value="4:3">4:3</option>
                <option value="1:1">1:1 (persegi)</option>
                <option value="3:4">3:4 (portrait)</option>
                <option value="9:16">9:16 (vertikal)</option>
            </select>
            <span class="hint">Potong di tengah, cocok untuk menyamakan kartu karya.</span>
        </div>
        <div class="field">
            <label for="imageRotate">Putar</label>
            <select id="imageRotate">
                <option value="0">Tidak diputar</option>
                <option value="90">90° searah jarum jam</option>
                <option value="180">180°</option>
                <option value="270">270° (90° berlawanan)</option>
            </select>
        </div>
        <div class="field">
            <label for="imageBg">Latar (untuk JPEG)</label>
            <input id="imageBg" type="color" value="#ffffff">
            <span class="hint">JPEG tidak mendukung transparansi; warna ini mengisi bagian kosong.</span>
        </div>
    </div>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="imageQuality">Kualitas (0.20-0.95): <output id="imageQualityValue">0.80</output></label>
            <input id="imageQuality" type="range" min="0.2" max="0.95" step="0.05" value="0.8">
            <span class="hint" id="imageQualityHint">Berlaku untuk WebP, JPEG, dan AVIF. PNG mengabaikan kualitas.</span>
        </div>
        <div class="field">
            <label for="imageTarget">Target ukuran (KB, opsional)</label>
            <input id="imageTarget" type="number" min="10" max="20000" step="10" placeholder="mis. 200">
            <span class="hint">Kualitas dicari otomatis agar mendekati target.</span>
        </div>
        <div class="field">
            <label for="imageSuffix">Akhiran nama berkas</label>
            <input id="imageSuffix" type="text" value="-kompres" maxlength="30">
        </div>
    </div>

    <div style="margin-top:12px">
        <label class="checkline"><input id="imageFlipH" type="checkbox"> Balik horizontal</label>
        <label class="checkline"><input id="imageFlipV" type="checkbox"> Balik vertikal</label>
    </div>

    <div class="toolbar" style="margin-top:14px;margin-bottom:0">
        <button class="btn btn-primary" id="compressImage" type="button">Kompres gambar</button>
        <button class="btn btn-glass" id="resetImage" type="button">Atur ulang</button>
    </div>
    <div class="bar" id="imageBarWrap" hidden><i id="imageBar"></i></div>
    <div id="imageResult" class="muted" role="status" aria-live="polite" style="margin-top:12px"></div>
    <div class="results" id="imageResults"></div>
    <canvas id="imageCanvas" hidden></canvas>
</section>

<section class="panel" id="enhancePanel" hidden>
    <h2>Penjernih gambar</h2>
    <p class="muted">Memperjelas pencahayaan, warna, ketajaman, dan noise. Semua berjalan di browser dan berkas asli tidak diubah. Ini bukan AI: detail yang benar-benar hilang tidak bisa diciptakan, hanya dipertegas.</p>

    <label class="mc-drop" for="enhanceFile" id="enhanceDrop">
        <strong>Pilih atau tarik gambar ke sini</strong><br>
        <span class="hint">JPG, PNG, WebP, AVIF, GIF (frame pertama). Bisa pilih banyak berkas.</span>
        <input id="enhanceFile" type="file" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" multiple class="sr-file">
    </label>
    <ul class="filelist" id="enhanceFileList"></ul>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="enhancePreset">Preset</label>
            <select id="enhancePreset">
                <option value="auto" selected>Otomatis (aman)</option>
                <option value="indoor">Dokumentasi dalam ruangan</option>
                <option value="night">Foto malam / kurang cahaya</option>
                <option value="text">Teks, poster, papan tulis</option>
                <option value="portrait">Potret / orang</option>
                <option value="custom">Atur sendiri</option>
            </select>
            <span class="hint" id="enhancePresetHint">Pilih preset, lalu sesuaikan bila perlu.</span>
        </div>
        <div class="field">
            <label for="enhanceFormat">Format hasil</label>
            <select id="enhanceFormat"><option value="auto">Ikuti format asli</option></select>
            <span class="hint">Format yang didukung browser ini muncul otomatis.</span>
        </div>
        <div class="field">
            <label for="enhanceMax">Sisi terpanjang (px)</label>
            <input id="enhanceMax" type="number" min="64" max="8000" step="10" value="1920">
            <span class="hint">Situs sudah memakai batas 1920px untuk gambar publik.</span>
        </div>
    </div>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="enhanceExposure">Exposure: <output id="enhanceExposureValue">0</output></label>
            <input id="enhanceExposure" type="range" min="-100" max="100" step="1" value="0">
        </div>
        <div class="field">
            <label for="enhanceContrast">Kontras: <output id="enhanceContrastValue">+12</output></label>
            <input id="enhanceContrast" type="range" min="-100" max="100" step="1" value="12">
        </div>
        <div class="field">
            <label for="enhanceSaturation">Saturasi: <output id="enhanceSaturationValue">+8</output></label>
            <input id="enhanceSaturation" type="range" min="-100" max="100" step="1" value="8">
        </div>
    </div>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="enhanceTemperature">Suhu warna: <output id="enhanceTemperatureValue">0</output></label>
            <input id="enhanceTemperature" type="range" min="-100" max="100" step="1" value="0">
            <span class="hint">Negatif lebih dingin, positif lebih hangat.</span>
        </div>
        <div class="field">
            <label for="enhanceSharpen">Ketajaman: <output id="enhanceSharpenValue">+20</output></label>
            <input id="enhanceSharpen" type="range" min="0" max="100" step="1" value="20">
        </div>
        <div class="field">
            <label for="enhanceDenoise">Kurangi noise: <output id="enhanceDenoiseValue">+5</output></label>
            <input id="enhanceDenoise" type="range" min="0" max="100" step="1" value="5">
        </div>
    </div>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="enhanceUpscale">Perbesar</label>
            <select id="enhanceUpscale">
                <option value="1" selected>Tidak diperbesar</option>
                <option value="1.5">1,5×</option>
                <option value="2">2×</option>
            </select>
            <span class="hint">Interpolasi, bukan menambah detail baru.</span>
        </div>
        <div class="field">
            <label for="enhanceQuality">Kualitas: <output id="enhanceQualityValue">0.80</output></label>
            <input id="enhanceQuality" type="range" min="0.2" max="0.95" step="0.05" value="0.8">
            <span class="hint">Hasil bisa lebih besar dari aslinya; situs membuat versi WebP terpisah untuk tampilan publik.</span>
        </div>
        <div class="field">
            <label for="enhanceSuffix">Akhiran nama berkas</label>
            <input id="enhanceSuffix" type="text" value="-jernih" maxlength="30">
        </div>
    </div>

    <div style="margin-top:12px">
        <label class="checkline"><input id="enhanceAutoLevels" type="checkbox" checked> Ratakan level warna otomatis</label>
    </div>

    <div class="split" id="enhancePreviewWrap" hidden>
        <div class="preview-box"><canvas id="enhanceBefore" width="1" height="1"></canvas><span class="preview-label">Sebelum</span></div>
        <div class="preview-box"><canvas id="enhanceAfter" width="1" height="1"></canvas><span class="preview-label">Sesudah</span></div>
    </div>
    <p class="hint" id="enhancePreviewInfo" style="margin-top:8px"></p>

    <div class="toolbar" style="margin-top:14px;margin-bottom:0">
        <button class="btn btn-primary" id="enhanceRun" type="button">Jernihkan gambar</button>
        <button class="btn btn-glass" id="enhanceReset" type="button">Atur ulang</button>
    </div>
    <div class="bar" id="enhanceBarWrap" hidden><i id="enhanceBar"></i></div>
    <div id="enhanceResult" class="muted" role="status" aria-live="polite" style="margin-top:12px"></div>
    <div class="results" id="enhanceResults"></div>
</section>

<section class="panel" id="videoPanel" hidden>
    <h2>Kompres video</h2>
    <p class="muted">Video diputar sekali secara lokal lalu direkam ulang dari canvas, jadi ukuran layar, frame rate, bitrate, dan potongan durasi bisa diatur. Proses berlangsung hampir selama durasi video.</p>

    <div class="field">
        <label for="videoFile">Pilih video</label>
        <input id="videoFile" type="file" accept="video/*">
    </div>
    <video id="videoPreview" width="720" height="405" controls playsinline style="display:block;width:min(100%,720px);height:auto;max-height:420px;margin-top:12px;background:#071a25;border-radius:12px"></video>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="videoFormat">Format hasil</label>
            <select id="videoFormat"></select>
            <span class="hint">Hanya format yang didukung browser ini yang tampil.</span>
        </div>
        <div class="field">
            <label for="videoResolution">Resolusi</label>
            <select id="videoResolution">
                <option value="source">Ikuti asli</option>
                <option value="1080">1080p (tinggi maks 1080)</option>
                <option value="720" selected>720p (tinggi maks 720)</option>
                <option value="480">480p</option>
                <option value="360">360p</option>
            </select>
        </div>
        <div class="field">
            <label for="videoFps">Frame rate</label>
            <select id="videoFps">
                <option value="24">24 fps (film)</option>
                <option value="30" selected>30 fps (standar)</option>
                <option value="60">60 fps (gerakan halus)</option>
            </select>
        </div>
    </div>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="videoBitrate">Bitrate video (kbps)</label>
            <input id="videoBitrate" type="number" min="200" max="12000" step="100" value="1500">
            <span class="hint">Makin kecil makin hemat, tapi bisa belang.</span>
        </div>
        <div class="field">
            <label for="videoStart">Mulai (detik)</label>
            <input id="videoStart" type="number" min="0" step="0.1" value="0">
        </div>
        <div class="field">
            <label for="videoEnd">Selesai (detik)</label>
            <input id="videoEnd" type="number" min="0" step="0.1" value="0">
            <span class="hint">Terisi otomatis setelah video dimuat.</span>
        </div>
    </div>

    <div style="margin-top:12px">
        <label class="checkline"><input id="videoAudio" type="checkbox" checked> Sertakan audio</label>
    </div>
    <p class="muted" id="videoEstimate" style="margin:8px 0 0">Perkiraan hasil muncul setelah video dimuat.</p>

    <div class="toolbar" style="margin-top:14px;margin-bottom:0">
        <button class="btn btn-primary" id="compressVideo" type="button">Kompres video</button>
        <button class="btn btn-glass" id="stopVideo" type="button" disabled>Hentikan</button>
    </div>
    <div class="bar" id="videoBarWrap" hidden><i id="videoBar"></i></div>
    <div id="videoResult" class="muted" role="status" aria-live="polite" style="margin-top:12px"></div>
</section>

<section class="panel" id="enhanceVideoPanel" hidden>
    <h2>Penjernih video</h2>
    <p class="muted">Memperbaiki pencahayaan, kontras, warna, dan ketajaman video, lalu merekam ulang hasilnya di browser. Berkas asli tidak diubah. Ini bukan AI: detail yang hilang tidak bisa diciptakan, hanya dipertegas.</p>

    <label class="mc-drop" for="evFile" id="evDrop">
        <strong>Pilih atau tarik video ke sini</strong><br>
        <span class="hint">MP4, WebM, atau MOV sesuai dukungan browser. Disarankan klip di bawah 60 detik.</span>
        <input id="evFile" type="file" accept="video/*" class="sr-file">
    </label>
    <ul class="filelist" id="evFileList"></ul>
    <video id="evPreview" width="720" height="405" controls playsinline style="display:block;width:min(100%,720px);height:auto;max-height:420px;margin-top:12px;background:#071a25;border-radius:12px"></video>

    <p class="hint" style="margin-top:10px;padding:10px 12px;border:1px solid rgba(0,168,232,.35);border-radius:10px;background:rgba(0,168,232,.07)">
        Video diputar sekali secara real-time dan direkam ulang, jadi prosesnya memakan waktu hampir selama durasi klip. Ketajaman diproses lewat GPU (WebGL) sehingga jauh lebih ringan, tetapi perangkat lama bisa tetap terasa berat, biarkan 0 bila perlu. Hasil bisa lebih besar dari berkas aslinya.
    </p>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="evPreset">Preset</label>
            <select id="evPreset">
                <option value="auto" selected>Otomatis (aman)</option>
                <option value="indoor">Dokumentasi dalam ruangan</option>
                <option value="night">Video malam / kurang cahaya</option>
                <option value="text">Teks, poster, papan tulis</option>
                <option value="custom">Atur sendiri</option>
            </select>
            <span class="hint" id="evPresetHint">Seimbang untuk sebagian besar video.</span>
        </div>
        <div class="field">
            <label for="evFormat">Format hasil</label>
            <select id="evFormat"></select>
            <span class="hint">Hanya format yang didukung browser ini yang tampil.</span>
        </div>
        <div class="field">
            <label for="evResolution">Resolusi</label>
            <select id="evResolution">
                <option value="source">Ikuti asli</option>
                <option value="1080">1080p (tinggi maks 1080)</option>
                <option value="720" selected>720p (tinggi maks 720)</option>
                <option value="480">480p</option>
                <option value="360">360p</option>
            </select>
        </div>
    </div>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="evFps">Frame rate</label>
            <select id="evFps">
                <option value="24">24 fps (film)</option>
                <option value="30" selected>30 fps (standar)</option>
                <option value="60">60 fps (gerakan halus)</option>
            </select>
        </div>
        <div class="field">
            <label for="evBitrate">Bitrate video (kbps)</label>
            <input id="evBitrate" type="number" min="200" max="12000" step="100" value="2000">
            <span class="hint">Makin kecil makin hemat, tapi detail bisa hilang.</span>
        </div>
        <div class="field">
            <label for="evSuffix">Akhiran nama berkas</label>
            <input id="evSuffix" type="text" value="-jernih" maxlength="30">
        </div>
    </div>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="evExposure">Exposure: <output id="evExposureValue">0</output></label>
            <input id="evExposure" type="range" min="-100" max="100" step="1" value="0">
        </div>
        <div class="field">
            <label for="evContrast">Kontras: <output id="evContrastValue">+10</output></label>
            <input id="evContrast" type="range" min="-100" max="100" step="1" value="10">
        </div>
        <div class="field">
            <label for="evSaturation">Saturasi: <output id="evSaturationValue">+6</output></label>
            <input id="evSaturation" type="range" min="-100" max="100" step="1" value="6">
        </div>
    </div>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="evTemperature">Suhu warna: <output id="evTemperatureValue">0</output></label>
            <input id="evTemperature" type="range" min="-100" max="100" step="1" value="0">
            <span class="hint">Negatif lebih dingin, positif lebih hangat.</span>
        </div>
        <div class="field">
            <label for="evSharpen">Ketajaman: <output id="evSharpenValue">0</output></label>
            <input id="evSharpen" type="range" min="0" max="100" step="1" value="0">
            <span class="hint">Opsional. Mulai dari 0, naikkan sedikit bila perlu.</span>
        </div>
        <div class="field">
            <label for="evStart">Mulai (detik)</label>
            <input id="evStart" type="number" min="0" step="0.1" value="0">
        </div>
    </div>

    <div class="grid3" style="margin-top:14px">
        <div class="field">
            <label for="evEnd">Selesai (detik)</label>
            <input id="evEnd" type="number" min="0" step="0.1" value="0">
            <span class="hint">Terisi otomatis setelah video dimuat.</span>
        </div>
        <div class="field" style="justify-content:flex-end">
            <label class="checkline"><input id="evAudio" type="checkbox" checked> Sertakan audio</label>
        </div>
        <div class="field" style="justify-content:flex-end">
            <span class="hint" id="evSupportHint"></span>
        </div>
    </div>

    <div class="split" id="evPreviewWrap" hidden>
        <div class="preview-box"><canvas id="evBefore" width="1" height="1"></canvas><span class="preview-label">Sebelum</span></div>
        <div class="preview-box"><canvas id="evAfter" width="1" height="1"></canvas><span class="preview-label">Sesudah</span></div>
    </div>
    <p class="hint" id="evPreviewInfo" style="margin-top:8px"></p>
    <p class="muted" id="evEstimate" style="margin:8px 0 0">Perkiraan hasil muncul setelah video dimuat.</p>

    <div class="toolbar" style="margin-top:14px;margin-bottom:0">
        <button class="btn btn-primary" id="evRun" type="button">Jernihkan video</button>
        <button class="btn btn-glass" id="evStop" type="button" disabled>Hentikan</button>
        <button class="btn btn-glass" id="evReset" type="button">Atur ulang</button>
    </div>
    <div class="bar" id="evBarWrap" hidden><i id="evBar"></i></div>
    <div id="evResult" class="muted" role="status" aria-live="polite" style="margin-top:12px"></div>

    <svg width="0" height="0" aria-hidden="true" focusable="false" style="position:absolute;width:0;height:0;overflow:hidden">
        <filter id="evSharpenFilter" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">
            <feConvolveMatrix id="evSharpenKernel" order="3" preserveAlpha="true" edgeMode="duplicate" divisor="1"
                kernelMatrix="0 0 0 0 1 0 0 0 0"></feConvolveMatrix>
        </filter>
    </svg>
</section>
</div>

<script>
(() => {
    const A = window.Admin;
    const $ = (id) => document.getElementById(id);
    const fmt = (bytes) => bytes >= 1048576 ? `${(bytes / 1048576).toFixed(2)} MB` : `${(bytes / 1024).toFixed(1)} KB`;
    const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
    const safeName = (name, ext, suffix) => (name.replace(/\.[^.]+$/, '') + (suffix || '')).replace(/[^\w.-]+/g, '-') + `.${ext}`;

    // MediaRecorder WebM sering tidak menyimpan durasi (Infinity). Paksa browser menghitungnya.
    function resolveMediaDuration(element, done) {
        if (Number.isFinite(element.duration) && element.duration > 0) {
            done(element.duration);
            return;
        }
        let settled = false;
        const finish = () => {
            if (settled) return;
            settled = true;
            element.removeEventListener('timeupdate', finish);
            element.removeEventListener('seeked', finish);
            window.clearTimeout(timer);
            const duration = Number.isFinite(element.duration) && element.duration > 0 ? element.duration : 0;
            try { element.currentTime = 0; } catch (error) { /* abaikan */ }
            done(duration);
        };
        const timer = window.setTimeout(finish, 1500);
        element.addEventListener('timeupdate', finish);
        element.addEventListener('seeked', finish);
        try { element.currentTime = 1e101; } catch (error) { finish(); }
    }

    function download(blob, name) {
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = name;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 30000);
    }

    async function canEncode(type) {
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 1;
        return new Promise((resolve) => {
            try {
                canvas.toBlob((blob) => resolve(!!blob && blob.type === type), type, 0.8);
            } catch (error) {
                resolve(false);
            }
        });
    }

    // Tab gambar / video / penjernih
    A.action('compress-tab', async (id) => {
        const panels = { image: 'imagePanel', video: 'videoPanel', enhance: 'enhancePanel', enhanceVideo: 'enhanceVideoPanel' };
        Object.entries(panels).forEach(([key, panelId]) => {
            const panel = $(panelId);
            if (panel) panel.hidden = key !== id;
        });
        document.querySelectorAll('[data-action="compress-tab"]').forEach((button) => {
            const active = button.dataset.id === id;
            button.classList.toggle('btn-primary', active);
            button.classList.toggle('btn-glass', !active);
            button.setAttribute('aria-pressed', String(active));
        });
    });

    /* ---------------------------------------------------------------- gambar */

    const IMAGE_FORMATS = {
        webp: { mime: 'image/webp', ext: 'webp', label: 'WebP' },
        jpeg: { mime: 'image/jpeg', ext: 'jpg', label: 'JPEG' },
        png: { mime: 'image/png', ext: 'png', label: 'PNG' },
        avif: { mime: 'image/avif', ext: 'avif', label: 'AVIF' },
    };
    const RATIOS = { '16:9': 16 / 9, '4:3': 4 / 3, '1:1': 1, '3:4': 3 / 4, '9:16': 9 / 16 };

    const imageFile = $('imageFile');
    let selectedImages = [];

    function formatInfo(type) {
        if (type === 'image/jpeg') return { ext: 'jpg', label: 'JPEG' };
        if (type === 'image/png') return { ext: 'png', label: 'PNG' };
        if (type === 'image/avif') return { ext: 'avif', label: 'AVIF' };
        return { ext: 'webp', label: 'WebP' };
    }

    async function initImageFormats() {
        const select = $('imageFormat');
        select.innerHTML = '';
        select.add(new Option('Ikuti format asli', 'auto'));
        const available = [];
        for (const [key, info] of Object.entries(IMAGE_FORMATS)) {
            if (await canEncode(info.mime)) {
                select.add(new Option(info.label, key));
                available.push(info.label);
            }
        }
        select.value = await canEncode('image/webp') ? 'webp' : 'jpeg';
        $('imageFormatHint').textContent = available.length
            ? `Didukung browser ini: ${available.join(', ')}.`
            : 'Browser ini hanya bisa membuat format asli.';
        syncImageFormatState();
    }

    function syncImageFormatState() {
        const isPng = $('imageFormat').value === 'png';
        $('imageQuality').disabled = isPng;
        $('imageTarget').disabled = isPng;
        $('imageQualityHint').textContent = isPng
            ? 'PNG tidak memakai kualitas; perkecil lewat batas ukuran.'
            : 'Berlaku untuk WebP, JPEG, dan AVIF. PNG mengabaikan kualitas.';
    }

    function setSelectedImages(files) {
        selectedImages = Array.from(files || []).filter((file) => file.type.startsWith('image/'));
        const list = $('imageFileList');
        list.innerHTML = '';
        selectedImages.forEach((file) => {
            const item = document.createElement('li');
            const name = document.createElement('span');
            name.textContent = file.name;
            const size = document.createElement('span');
            size.className = 'muted';
            size.textContent = fmt(file.size);
            item.append(name, size);
            list.append(item);
        });
        $('imageResults').innerHTML = '';
        $('imageBarWrap').hidden = true;
        $('imageBar').style.width = '0%';
        $('imageResult').textContent = selectedImages.length
            ? `${selectedImages.length} gambar dipilih.`
            : '';
    }

    imageFile.addEventListener('change', () => setSelectedImages(imageFile.files));

    const drop = $('imageDrop');
    ['dragenter', 'dragover'].forEach((name) => drop.addEventListener(name, (event) => {
        event.preventDefault();
        drop.classList.add('is-over');
    }));
    ['dragleave', 'drop'].forEach((name) => drop.addEventListener(name, (event) => {
        event.preventDefault();
        drop.classList.remove('is-over');
    }));
    drop.addEventListener('drop', (event) => {
        if (event.dataTransfer && event.dataTransfer.files.length) setSelectedImages(event.dataTransfer.files);
    });

    async function loadBitmap(file) {
        if (window.createImageBitmap) {
            try {
                return await createImageBitmap(file, { imageOrientation: 'from-image' });
            } catch (error) {
                try { return await createImageBitmap(file); } catch (error2) { /* lanjut ke fallback */ }
            }
        }
        const url = URL.createObjectURL(file);
        const image = new Image();
        image.src = url;
        await image.decode();
        return image;
    }

    function buildCanvas(bitmap, options) {
        const sourceWidth = bitmap.width || bitmap.naturalWidth;
        const sourceHeight = bitmap.height || bitmap.naturalHeight;

        let cropWidth = sourceWidth;
        let cropHeight = sourceHeight;
        if (options.ratio) {
            if (sourceWidth / sourceHeight > options.ratio) cropWidth = sourceHeight * options.ratio;
            else cropHeight = sourceWidth / options.ratio;
        }
        const cropX = (sourceWidth - cropWidth) / 2;
        const cropY = (sourceHeight - cropHeight) / 2;

        const crop = document.createElement('canvas');
        crop.width = Math.max(1, Math.round(cropWidth));
        crop.height = Math.max(1, Math.round(cropHeight));
        crop.getContext('2d').drawImage(bitmap, cropX, cropY, cropWidth, cropHeight, 0, 0, crop.width, crop.height);

        const rotated = options.rotate % 180 !== 0;
        const baseWidth = rotated ? crop.height : crop.width;
        const baseHeight = rotated ? crop.width : crop.height;
        let scale = 1;
        if (options.resize === 'width') scale = Math.min(1, options.maxPx / baseWidth);
        else if (options.resize === 'height') scale = Math.min(1, options.maxPx / baseHeight);
        else if (options.resize === 'longest') scale = Math.min(1, options.maxPx / Math.max(baseWidth, baseHeight));

        const width = Math.max(1, Math.round(baseWidth * scale));
        const height = Math.max(1, Math.round(baseHeight * scale));

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const context = canvas.getContext('2d');
        if (options.background) {
            context.fillStyle = options.background;
            context.fillRect(0, 0, width, height);
        }
        context.imageSmoothingQuality = 'high';
        context.translate(width / 2, height / 2);
        context.rotate((options.rotate * Math.PI) / 180);
        context.scale(options.flipH ? -1 : 1, options.flipV ? -1 : 1);
        const drawWidth = rotated ? height : width;
        const drawHeight = rotated ? width : height;
        context.drawImage(crop, -drawWidth / 2, -drawHeight / 2, drawWidth, drawHeight);

        return canvas;
    }

    function toBlob(canvas, mime, quality) {
        return new Promise((resolve, reject) => {
            try {
                canvas.toBlob((blob) => blob ? resolve(blob) : reject(new Error(`Browser tidak dapat membuat ${mime}.`)), mime, quality);
            } catch (error) {
                reject(error);
            }
        });
    }

    async function encodeToTarget(canvas, mime, targetKB, maxQuality) {
        let low = 0.2;
        let high = maxQuality;
        let best = null;
        let smallest = null;
        for (let step = 0; step < 8; step++) {
            const quality = (low + high) / 2;
            const blob = await toBlob(canvas, mime, quality);
            if (!smallest || blob.size < smallest.size) smallest = blob;
            if (blob.size <= targetKB * 1024) {
                best = blob;
                low = quality;
            } else {
                high = quality;
            }
        }
        return best || smallest || toBlob(canvas, mime, low);
    }

    function addImageResult(container, file, output, info, name, ratio, targetKB) {
        const item = document.createElement('div');
        item.className = 'result';

        const thumb = document.createElement('img');
        thumb.width = 84; thumb.height = 60;
        thumb.loading = 'lazy';
        thumb.alt = 'Pratinjau hasil ' + file.name;
        thumb.src = URL.createObjectURL(output.blob);

        const body = document.createElement('div');
        const title = document.createElement('strong');
        title.textContent = name;
        const meta = document.createElement('small');
        const saved = ratio >= 0 ? `${ratio.toFixed(1)}% lebih kecil` : `${Math.abs(ratio).toFixed(1)}% lebih besar`;
        meta.textContent = `${info.label} · ${output.width}×${output.height}px · ${fmt(file.size)} menjadi ${fmt(output.blob.size)} (${saved})`;
        body.append(title, meta);
        if (targetKB && output.blob.size > targetKB * 1024) {
            const note = document.createElement('small');
            note.textContent = `Target ${targetKB} KB belum tercapai; hasil terkecil yang bisa dibuat ${fmt(output.blob.size)}.`;
            body.append(note);
        }

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-glass btn-sm';
        button.textContent = 'Unduh';
        button.addEventListener('click', () => download(output.blob, name));

        item.append(thumb, body, button);
        container.append(item);
    }

    $('imageQuality').addEventListener('input', () => {
        $('imageQualityValue').value = Number($('imageQuality').value).toFixed(2);
    });
    $('imageFormat').addEventListener('change', syncImageFormatState);
    $('imageResize').addEventListener('change', () => {
        $('imageMax').disabled = $('imageResize').value === 'none';
    });

    $('resetImage').addEventListener('click', () => {
        imageFile.value = '';
        setSelectedImages([]);
        $('imageMax').value = 1920;
        $('imageMax').disabled = false;
        $('imageQuality').value = 0.8;
        $('imageQualityValue').value = '0.80';
        $('imageTarget').value = '';
        $('imageSuffix').value = '-kompres';
        $('imageFlipH').checked = false;
        $('imageFlipV').checked = false;
        $('imageRotate').value = '0';
        $('imageRatio').value = 'free';
        $('imageResize').value = 'longest';
        $('imageBg').value = '#ffffff';
        syncImageFormatState();
    });

    $('compressImage').addEventListener('click', async (event) => {
        if (!selectedImages.length) {
            A.showToast('Pilih gambar terlebih dahulu.');
            return;
        }
        const button = event.currentTarget;
        const barWrap = $('imageBarWrap');
        const bar = $('imageBar');
        const status = $('imageResult');
        const results = $('imageResults');
        button.disabled = true;
        results.innerHTML = '';
        barWrap.hidden = false;
        bar.style.width = '0%';

        const formatKey = $('imageFormat').value;
        const baseOptions = {
            resize: $('imageResize').value,
            maxPx: clamp(Number($('imageMax').value) || 1920, 64, 8000),
            ratio: RATIOS[$('imageRatio').value] || null,
            rotate: Number($('imageRotate').value) || 0,
            flipH: $('imageFlipH').checked,
            flipV: $('imageFlipV').checked,
            background: $('imageBg').value || '#ffffff',
            quality: clamp(Number($('imageQuality').value) || 0.8, 0.2, 0.95),
            targetKB: Number($('imageTarget').value) || 0,
        };
        const suffix = $('imageSuffix').value.trim();

        try {
            for (let index = 0; index < selectedImages.length; index++) {
                const file = selectedImages[index];
                status.textContent = `Memproses ${index + 1} dari ${selectedImages.length}: ${file.name}`;
                let mime;
                if (formatKey === 'auto') {
                    mime = file.type === 'image/png' ? 'image/png' : file.type === 'image/webp' ? 'image/webp' : 'image/jpeg';
                } else {
                    mime = IMAGE_FORMATS[formatKey].mime;
                }
                const bitmap = await loadBitmap(file);
                const canvas = buildCanvas(bitmap, baseOptions);
                if (bitmap.close) bitmap.close();

                let blob;
                if (baseOptions.targetKB && mime !== 'image/png') {
                    blob = await encodeToTarget(canvas, mime, baseOptions.targetKB, baseOptions.quality);
                } else {
                    blob = await toBlob(canvas, mime, baseOptions.quality);
                }
                if (!blob || (blob.type && blob.type !== mime && mime !== 'image/png')) {
                    blob = await toBlob(canvas, mime, baseOptions.quality);
                }

                const info = formatInfo(blob.type || mime);
                const ratio = 100 * (1 - blob.size / file.size);
                const name = safeName(file.name, info.ext, suffix);
                addImageResult($('imageResults'), file, { blob, width: canvas.width, height: canvas.height }, info, name, ratio, baseOptions.targetKB);
                if (selectedImages.length === 1) download(blob, name);
                bar.style.width = `${Math.round(((index + 1) / selectedImages.length) * 100)}%`;
            }
            status.textContent = selectedImages.length === 1
                ? 'Selesai dan diunduh.'
                : `Selesai: ${selectedImages.length} gambar diproses. Klik Unduh pada tiap hasil.`;
        } catch (error) {
            A.showToast(error.message || 'Gambar tidak dapat dikompres.');
            status.textContent = '';
        } finally {
            button.disabled = false;
        }
    });

    initImageFormats();

    /* -------------------------------------------------------------- penjernih */

    const ENHANCE_PRESETS = {
        auto: { exposure: 0, contrast: 12, saturation: 8, temperature: 0, sharpen: 20, denoise: 5, autoLevels: true },
        indoor: { exposure: 16, contrast: 10, saturation: 6, temperature: 8, sharpen: 20, denoise: 14, autoLevels: true },
        night: { exposure: 30, contrast: 16, saturation: 4, temperature: -4, sharpen: 14, denoise: 32, autoLevels: true },
        text: { exposure: 4, contrast: 22, saturation: -12, temperature: 0, sharpen: 48, denoise: 0, autoLevels: true },
        portrait: { exposure: 8, contrast: 6, saturation: 6, temperature: 6, sharpen: 18, denoise: 20, autoLevels: true },
    };
    const ENHANCE_PRESET_HINTS = {
        auto: 'Seimbang untuk sebagian besar foto.',
        indoor: 'Mencerahkan foto dalam ruangan yang agak gelap.',
        night: 'Menaikkan cahaya sambil menekan noise.',
        text: 'Menegaskan tepi huruf dan garis.',
        portrait: 'Lembut di kulit, tetap jelas di mata.',
    };
    const ENHANCE_SLIDERS = ['enhanceExposure', 'enhanceContrast', 'enhanceSaturation', 'enhanceTemperature', 'enhanceSharpen', 'enhanceDenoise'];

    const enhanceFile = $('enhanceFile');
    let enhanceFiles = [];
    let enhancePreviewTimer = null;
    let enhanceApplyingPreset = false;

    function syncEnhanceLabels() {
        const labels = {
            enhanceExposure: 'enhanceExposureValue',
            enhanceContrast: 'enhanceContrastValue',
            enhanceSaturation: 'enhanceSaturationValue',
            enhanceTemperature: 'enhanceTemperatureValue',
            enhanceSharpen: 'enhanceSharpenValue',
            enhanceDenoise: 'enhanceDenoiseValue',
        };
        Object.entries(labels).forEach(([inputId, outputId]) => {
            const value = Number($(inputId).value) || 0;
            $(outputId).value = value > 0 ? `+${value}` : `${value}`;
        });
        $('enhanceQualityValue').value = Number($('enhanceQuality').value).toFixed(2);
    }

    function applyEnhancePreset(key) {
        const preset = ENHANCE_PRESETS[key];
        if (!preset) return;
        enhanceApplyingPreset = true;
        $('enhanceExposure').value = preset.exposure;
        $('enhanceContrast').value = preset.contrast;
        $('enhanceSaturation').value = preset.saturation;
        $('enhanceTemperature').value = preset.temperature;
        $('enhanceSharpen').value = preset.sharpen;
        $('enhanceDenoise').value = preset.denoise;
        $('enhanceAutoLevels').checked = preset.autoLevels;
        enhanceApplyingPreset = false;
        syncEnhanceLabels();
        scheduleEnhancePreview();
    }

    function enhanceOptions() {
        return {
            exposure: Number($('enhanceExposure').value) || 0,
            contrast: Number($('enhanceContrast').value) || 0,
            saturation: Number($('enhanceSaturation').value) || 0,
            temperature: Number($('enhanceTemperature').value) || 0,
            sharpen: Number($('enhanceSharpen').value) || 0,
            denoise: Number($('enhanceDenoise').value) || 0,
            autoLevels: $('enhanceAutoLevels').checked,
            maxPx: clamp(Number($('enhanceMax').value) || 1920, 64, 8000),
            upscale: Number($('enhanceUpscale').value) || 1,
            quality: clamp(Number($('enhanceQuality').value) || 0.8, 0.2, 0.95),
            format: $('enhanceFormat').value,
            suffix: $('enhanceSuffix').value.trim(),
        };
    }

    function computeLevels(data) {
        const histogram = [new Uint32Array(256), new Uint32Array(256), new Uint32Array(256)];
        const total = data.length / 4;
        for (let i = 0; i < data.length; i += 4) {
            histogram[0][data[i]]++;
            histogram[1][data[i + 1]]++;
            histogram[2][data[i + 2]]++;
        }
        const cut = Math.max(1, Math.floor(total * 0.005));
        const channelLevels = (channelHistogram) => {
            let acc = 0;
            let low = 0;
            let high = 255;
            for (let value = 0; value < 256; value++) {
                acc += channelHistogram[value];
                if (acc >= cut) { low = value; break; }
            }
            acc = 0;
            for (let value = 255; value >= 0; value--) {
                acc += channelHistogram[value];
                if (acc >= cut) { high = value; break; }
            }
            if (high - low < 12) return null;
            return { low, high };
        };
        const red = channelLevels(histogram[0]);
        const green = channelLevels(histogram[1]);
        const blue = channelLevels(histogram[2]);
        if (!red || !green || !blue) return null;
        return { red, green, blue };
    }

    function adjustPixels(data, options, levels) {
        const exposure = Math.pow(2, options.exposure / 100);
        const contrast = 1 + options.contrast / 100;
        const saturation = 1 + options.saturation / 100;
        const temperature = options.temperature * 0.3;
        const levelBlend = 0.65;
        const levelMap = (value, level) => {
            const outLow = level.low * (1 - levelBlend);
            const outHigh = level.high + (255 - level.high) * levelBlend;
            return outLow + ((value - level.low) * (outHigh - outLow)) / (level.high - level.low);
        };
        for (let i = 0; i < data.length; i += 4) {
            let r = data[i];
            let g = data[i + 1];
            let b = data[i + 2];
            if (levels) {
                r = levelMap(r, levels.red);
                g = levelMap(g, levels.green);
                b = levelMap(b, levels.blue);
            }
            r *= exposure;
            g *= exposure;
            b *= exposure;
            r = (r - 128) * contrast + 128;
            g = (g - 128) * contrast + 128;
            b = (b - 128) * contrast + 128;
            const gray = r * 0.299 + g * 0.587 + b * 0.114;
            r = gray + (r - gray) * saturation;
            g = gray + (g - gray) * saturation;
            b = gray + (b - gray) * saturation;
            data[i] = r + temperature;
            data[i + 1] = g;
            data[i + 2] = b - temperature;
        }
    }

    function denoisePixels(data, width, height, amount) {
        if (amount <= 0) return;
        const source = new Uint8ClampedArray(data);
        const strength = (amount / 100) * 0.75;
        for (let y = 0; y < height; y++) {
            for (let x = 0; x < width; x++) {
                const index = (y * width + x) * 4;
                let r = 0;
                let g = 0;
                let b = 0;
                let count = 0;
                for (let dy = -1; dy <= 1; dy++) {
                    const ny = y + dy;
                    if (ny < 0 || ny >= height) continue;
                    for (let dx = -1; dx <= 1; dx++) {
                        const nx = x + dx;
                        if (nx < 0 || nx >= width) continue;
                        const neighbor = (ny * width + nx) * 4;
                        r += source[neighbor];
                        g += source[neighbor + 1];
                        b += source[neighbor + 2];
                        count++;
                    }
                }
                data[index] = source[index] + (r / count - source[index]) * strength;
                data[index + 1] = source[index + 1] + (g / count - source[index + 1]) * strength;
                data[index + 2] = source[index + 2] + (b / count - source[index + 2]) * strength;
            }
        }
    }

    function sharpenPixels(data, width, height, amount) {
        if (amount <= 0) return;
        const source = new Uint8ClampedArray(data);
        const strength = (amount / 100) * 1.2;
        for (let y = 0; y < height; y++) {
            const upRow = (y > 0 ? y - 1 : y) * width;
            const downRow = (y < height - 1 ? y + 1 : y) * width;
            for (let x = 0; x < width; x++) {
                const index = (y * width + x) * 4;
                const up = (upRow + x) * 4;
                const down = (downRow + x) * 4;
                const left = (y * width + (x > 0 ? x - 1 : x)) * 4;
                const right = (y * width + (x < width - 1 ? x + 1 : x)) * 4;
                for (let channel = 0; channel < 3; channel++) {
                    data[index + channel] = source[index + channel] * (1 + 4 * strength)
                        - strength * (source[up + channel] + source[down + channel] + source[left + channel] + source[right + channel]);
                }
            }
        }
    }

    function applyEnhance(canvas, options) {
        const context = canvas.getContext('2d');
        const width = canvas.width;
        const height = canvas.height;
        const image = context.getImageData(0, 0, width, height);
        const data = image.data;
        const levels = options.autoLevels ? computeLevels(data) : null;
        adjustPixels(data, options, levels);
        denoisePixels(data, width, height, options.denoise);
        sharpenPixels(data, width, height, options.sharpen);
        context.putImageData(image, 0, 0);
        return canvas;
    }

    function resizeTo(source, targetLongest, allowUpscale) {
        const sourceWidth = source.width || source.naturalWidth;
        const sourceHeight = source.height || source.naturalHeight;
        let scale = targetLongest / Math.max(1, Math.max(sourceWidth, sourceHeight));
        if (!allowUpscale) scale = Math.min(1, scale);
        const width = Math.max(1, Math.round(sourceWidth * scale));
        const height = Math.max(1, Math.round(sourceHeight * scale));
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const context = canvas.getContext('2d');
        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';
        context.drawImage(source, 0, 0, width, height);
        return canvas;
    }

    function cloneCanvas(source) {
        const canvas = document.createElement('canvas');
        canvas.width = source.width;
        canvas.height = source.height;
        canvas.getContext('2d').drawImage(source, 0, 0);
        return canvas;
    }

    function flattenOnWhite(canvas) {
        const flat = document.createElement('canvas');
        flat.width = canvas.width;
        flat.height = canvas.height;
        const context = flat.getContext('2d');
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, flat.width, flat.height);
        context.drawImage(canvas, 0, 0);
        return flat;
    }

    function resolveEnhanceMime(file, formatKey) {
        if (formatKey !== 'auto') return IMAGE_FORMATS[formatKey].mime;
        if (file.type === 'image/png') return 'image/png';
        if (file.type === 'image/webp') return 'image/webp';
        if (file.type === 'image/avif') return 'image/avif';
        return 'image/jpeg';
    }

    function scheduleEnhancePreview() {
        window.clearTimeout(enhancePreviewTimer);
        enhancePreviewTimer = window.setTimeout(renderEnhancePreview, 260);
    }

    async function renderEnhancePreview() {
        const wrap = $('enhancePreviewWrap');
        const info = $('enhancePreviewInfo');
        if (!enhanceFiles.length) {
            wrap.hidden = true;
            info.textContent = '';
            return;
        }
        const file = enhanceFiles[0];
        try {
            const bitmap = await loadBitmap(file);
            const longest = Math.max(bitmap.width || bitmap.naturalWidth, bitmap.height || bitmap.naturalHeight);
            const before = resizeTo(bitmap, Math.min(900, longest), false);
            const after = applyEnhance(cloneCanvas(before), enhanceOptions());
            if (bitmap.close) bitmap.close();

            const beforeEl = $('enhanceBefore');
            beforeEl.width = before.width;
            beforeEl.height = before.height;
            beforeEl.getContext('2d').drawImage(before, 0, 0);

            const afterEl = $('enhanceAfter');
            afterEl.width = after.width;
            afterEl.height = after.height;
            afterEl.getContext('2d').drawImage(after, 0, 0);

            wrap.hidden = false;
            info.textContent = `Pratinjau: ${file.name} · ${before.width}×${before.height}px. Hasil akhir mengikuti sisi terpanjang dan faktor perbesar.`;
        } catch (error) {
            wrap.hidden = true;
            info.textContent = 'Pratinjau tidak tersedia untuk berkas ini.';
        }
    }

    function setEnhanceFiles(files) {
        enhanceFiles = Array.from(files || []).filter((file) => file.type.startsWith('image/'));
        const list = $('enhanceFileList');
        list.innerHTML = '';
        enhanceFiles.forEach((file) => {
            const item = document.createElement('li');
            const name = document.createElement('span');
            name.textContent = file.name;
            const size = document.createElement('span');
            size.className = 'muted';
            size.textContent = fmt(file.size);
            item.append(name, size);
            list.append(item);
        });
        $('enhanceResults').innerHTML = '';
        $('enhanceBarWrap').hidden = true;
        $('enhanceBar').style.width = '0%';
        $('enhanceResult').textContent = enhanceFiles.length ? `${enhanceFiles.length} gambar dipilih.` : '';
        scheduleEnhancePreview();
    }

    enhanceFile.addEventListener('change', () => setEnhanceFiles(enhanceFile.files));

    const enhanceDrop = $('enhanceDrop');
    ['dragenter', 'dragover'].forEach((name) => enhanceDrop.addEventListener(name, (event) => {
        event.preventDefault();
        enhanceDrop.classList.add('is-over');
    }));
    ['dragleave', 'drop'].forEach((name) => enhanceDrop.addEventListener(name, (event) => {
        event.preventDefault();
        enhanceDrop.classList.remove('is-over');
    }));
    enhanceDrop.addEventListener('drop', (event) => {
        if (event.dataTransfer && event.dataTransfer.files.length) setEnhanceFiles(event.dataTransfer.files);
    });

    ENHANCE_SLIDERS.forEach((id) => {
        $(id).addEventListener('input', () => {
            syncEnhanceLabels();
            if (!enhanceApplyingPreset && $('enhancePreset').value !== 'custom') {
                $('enhancePreset').value = 'custom';
                $('enhancePresetHint').textContent = 'Setelan manual. Pilih preset untuk kembali ke nilai awal.';
            }
            scheduleEnhancePreview();
        });
    });

    ['enhanceQuality', 'enhanceUpscale', 'enhanceMax', 'enhanceAutoLevels'].forEach((id) => {
        $(id).addEventListener('input', () => {
            syncEnhanceLabels();
            scheduleEnhancePreview();
        });
        $(id).addEventListener('change', () => {
            syncEnhanceLabels();
            scheduleEnhancePreview();
        });
    });

    $('enhancePreset').addEventListener('change', () => {
        const key = $('enhancePreset').value;
        if (key === 'custom') return;
        applyEnhancePreset(key);
        $('enhancePresetHint').textContent = ENHANCE_PRESET_HINTS[key] || 'Pilih preset, lalu sesuaikan bila perlu.';
    });

    $('enhanceReset').addEventListener('click', () => {
        enhanceFile.value = '';
        setEnhanceFiles([]);
        $('enhancePreset').value = 'auto';
        $('enhancePresetHint').textContent = ENHANCE_PRESET_HINTS.auto;
        $('enhanceMax').value = 1920;
        $('enhanceUpscale').value = '1';
        $('enhanceQuality').value = 0.8;
        $('enhanceSuffix').value = '-jernih';
        applyEnhancePreset('auto');
        syncEnhanceLabels();
    });

    $('enhanceRun').addEventListener('click', async (event) => {
        if (!enhanceFiles.length) {
            A.showToast('Pilih gambar terlebih dahulu.');
            return;
        }
        const button = event.currentTarget;
        const barWrap = $('enhanceBarWrap');
        const bar = $('enhanceBar');
        const status = $('enhanceResult');
        const results = $('enhanceResults');
        button.disabled = true;
        results.innerHTML = '';
        barWrap.hidden = false;
        bar.style.width = '0%';

        const options = enhanceOptions();

        try {
            for (let index = 0; index < enhanceFiles.length; index++) {
                const file = enhanceFiles[index];
                status.textContent = `Memproses ${index + 1} dari ${enhanceFiles.length}: ${file.name}`;
                await new Promise((resolve) => setTimeout(resolve, 0));

                const mime = resolveEnhanceMime(file, options.format);
                const bitmap = await loadBitmap(file);
                const longest = Math.max(bitmap.width || bitmap.naturalWidth, bitmap.height || bitmap.naturalHeight);
                const baseScale = Math.min(1, options.maxPx / longest);
                let canvas = resizeTo(bitmap, longest * baseScale * options.upscale, true);
                if (bitmap.close) bitmap.close();
                if (mime === 'image/jpeg') canvas = flattenOnWhite(canvas);
                applyEnhance(canvas, options);

                const blob = await toBlob(canvas, mime, options.quality);
                const info = formatInfo(blob.type || mime);
                const ratio = 100 * (1 - blob.size / file.size);
                const name = safeName(file.name, info.ext, options.suffix);
                addImageResult(results, file, { blob, width: canvas.width, height: canvas.height }, info, name, ratio, 0);
                if (enhanceFiles.length === 1) download(blob, name);
                bar.style.width = `${Math.round(((index + 1) / enhanceFiles.length) * 100)}%`;
            }
            status.textContent = enhanceFiles.length === 1
                ? 'Selesai dan diunduh.'
                : `Selesai: ${enhanceFiles.length} gambar diproses. Klik Unduh pada tiap hasil.`;
        } catch (error) {
            A.showToast(error.message || 'Gambar tidak dapat diproses.');
            status.textContent = '';
        } finally {
            button.disabled = false;
        }
    });

    async function initEnhanceFormats() {
        const select = $('enhanceFormat');
        select.innerHTML = '';
        select.add(new Option('Ikuti format asli', 'auto'));
        for (const [key, info] of Object.entries(IMAGE_FORMATS)) {
            if (await canEncode(info.mime)) select.add(new Option(info.label, key));
        }
        select.value = await canEncode('image/webp') ? 'webp' : 'jpeg';
    }

    initEnhanceFormats();
    syncEnhanceLabels();
    applyEnhancePreset('auto');

    /* ----------------------------------------------------------------- video */

    const VIDEO_CODECS = [
        ['vp9', 'WebM · VP9 (kualitas terbaik)', 'video/webm;codecs=vp9,opus', 'webm'],
        ['vp8', 'WebM · VP8 (paling kompatibel)', 'video/webm;codecs=vp8,opus', 'webm'],
        ['webm', 'WebM · otomatis', 'video/webm', 'webm'],
        ['mp4', 'MP4 · H.264', 'video/mp4;codecs=avc1.42E01E,mp4a.40.2', 'mp4'],
        ['mp4b', 'MP4 · otomatis', 'video/mp4', 'mp4'],
    ];

    const videoFile = $('videoFile');
    const video = $('videoPreview');
    let videoUrl = null;
    let recorder = null;
    let videoParts = [];
    let sourceStream = null;
    let vDuration = 0;

    function initVideoFormats() {
        const select = $('videoFormat');
        select.innerHTML = '';
        VIDEO_CODECS.forEach(([key, label, mime]) => {
            if (window.MediaRecorder && MediaRecorder.isTypeSupported(mime)) select.add(new Option(label, key));
        });
        if (!select.options.length) {
            select.add(new Option('Browser tidak mendukung perekaman video', ''));
            $('compressVideo').disabled = true;
        }
    }

    function updateEstimate() {
        const start = Number($('videoStart').value) || 0;
        const end = Number($('videoEnd').value) || vDuration || 0;
        const duration = Math.max(0, end - start);
        const kbps = clamp(Number($('videoBitrate').value) || 1500, 200, 12000) + ($('videoAudio').checked ? 96 : 0);
        $('videoEstimate').textContent = duration > 0
            ? `Perkiraan hasil: ± ${fmt((duration * kbps / 8) * 1024)} untuk ${duration.toFixed(1)} detik pada ${kbps} kbps. Angka nyata bisa berbeda.`
            : 'Perkiraan hasil muncul setelah video dimuat.';
    }

    ['videoBitrate', 'videoStart', 'videoEnd', 'videoAudio'].forEach((id) => {
        $(id).addEventListener('input', updateEstimate);
    });

    videoFile.addEventListener('change', () => {
        if (videoUrl) URL.revokeObjectURL(videoUrl);
        videoUrl = videoFile.files[0] ? URL.createObjectURL(videoFile.files[0]) : null;
        video.src = videoUrl || '';
        video.load();
        vDuration = 0;
        $('videoStart').value = 0;
        $('videoEnd').value = 0;
        $('videoBarWrap').hidden = true;
        $('videoBar').style.width = '0%';
        $('videoResult').textContent = videoUrl ? `${videoFile.files[0].name} · ${fmt(videoFile.files[0].size)}` : '';
        updateEstimate();
    });

    video.addEventListener('loadedmetadata', () => {
        resolveMediaDuration(video, (duration) => {
            vDuration = duration;
            $('videoEnd').value = vDuration ? vDuration.toFixed(1) : 0;
            $('videoEnd').max = vDuration ? vDuration.toFixed(1) : 0;
            $('videoStart').max = vDuration ? Math.max(0, vDuration - 0.1).toFixed(1) : 0;
            updateEstimate();
        });
    });

    function stopVideo() {
        if (recorder && recorder.state !== 'inactive') recorder.stop();
        video.pause();
        if (sourceStream) {
            sourceStream.getTracks().forEach((track) => track.stop());
            sourceStream = null;
        }
    }

    $('stopVideo').addEventListener('click', stopVideo);

    $('compressVideo').addEventListener('click', async (event) => {
        const file = videoFile.files[0];
        if (!file) {
            A.showToast('Pilih video terlebih dahulu.');
            return;
        }
        if (!vDuration) {
            A.showToast('Tunggu video selesai dimuat.');
            return;
        }
        const codec = VIDEO_CODECS.find((entry) => entry[0] === $('videoFormat').value);
        if (!codec) {
            A.showToast('Format video tidak tersedia di browser ini.');
            return;
        }
        const capture = video.captureStream || video.mozCaptureStream;
        if (!window.MediaRecorder || !capture || typeof document.createElement('canvas').captureStream !== 'function') {
            A.showToast('Browser ini belum mendukung perekaman video lokal.');
            return;
        }

        const start = clamp(Number($('videoStart').value) || 0, 0, Math.max(0, vDuration - 0.1));
        const end = clamp(Number($('videoEnd').value) || vDuration, start + 0.1, vDuration);
        const bitrate = clamp(Number($('videoBitrate').value) || 1500, 200, 12000);
        const fps = Number($('videoFps').value) || 30;
        const keepAudio = $('videoAudio').checked;
        const resolution = $('videoResolution').value;
        const scale = resolution === 'source' ? 1 : Math.min(1, Number(resolution) / video.videoHeight);
        const width = Math.max(2, Math.round((video.videoWidth * scale) / 2) * 2);
        const height = Math.max(2, Math.round((video.videoHeight * scale) / 2) * 2);

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const context = canvas.getContext('2d');

        const button = event.currentTarget;
        const stopButton = $('stopVideo');
        const barWrap = $('videoBarWrap');
        const bar = $('videoBar');
        button.disabled = true;
        stopButton.disabled = false;
        barWrap.hidden = false;
        bar.style.width = '0%';
        videoParts = [];

        try {
            if (Math.abs(video.currentTime - start) > 0.01) {
                await new Promise((resolve) => {
                    const onSeeked = () => {
                        video.removeEventListener('seeked', onSeeked);
                        resolve();
                    };
                    video.addEventListener('seeked', onSeeked);
                    video.currentTime = start;
                });
            }

            const stream = canvas.captureStream(fps);
            if (keepAudio) {
                sourceStream = capture.call(video);
                sourceStream.getAudioTracks().forEach((track) => stream.addTrack(track));
            }

            const mimeType = codec[2];
            const recorderOptions = { mimeType, videoBitsPerSecond: bitrate * 1000 };
            if (keepAudio) recorderOptions.audioBitsPerSecond = 96000;
            recorder = new MediaRecorder(stream, recorderOptions);
            recorder.ondataavailable = (chunk) => {
                if (chunk.data.size) videoParts.push(chunk.data);
            };
            recorder.onstop = () => {
                stream.getTracks().forEach((track) => track.stop());
                if (sourceStream) {
                    sourceStream.getTracks().forEach((track) => track.stop());
                    sourceStream = null;
                }
                if (!videoParts.length) {
                    barWrap.hidden = true;
                    $('videoResult').textContent = 'Perekaman tidak menghasilkan data. Coba lagi atau turunkan resolusi.';
                    button.disabled = false;
                    stopButton.disabled = true;
                    return;
                }
                const output = new Blob(videoParts, { type: mimeType });
                const ratio = 100 * (1 - output.size / file.size);
                bar.style.width = '100%';
                $('videoResult').textContent = `Selesai: ${width}×${height}px · ${fmt(output.size)} (${ratio >= 0 ? `${ratio.toFixed(1)}% lebih kecil` : `${Math.abs(ratio).toFixed(1)}% lebih besar`}).`;
                download(output, safeName(file.name, codec[3], ''));
                button.disabled = false;
                stopButton.disabled = true;
            };

            const draw = () => {
                if (video.paused || video.ended) return;
                context.drawImage(video, 0, 0, width, height);
                requestAnimationFrame(draw);
            };

            await video.play();
            draw();
            recorder.start();

            const tick = () => {
                if (!recorder || recorder.state === 'inactive') return;
                const now = video.currentTime;
                bar.style.width = `${clamp(((now - start) / Math.max(0.1, end - start)) * 100, 0, 100)}%`;
                $('videoResult').textContent = `Memproses ${now.toFixed(1)} / ${end.toFixed(1)} detik…`;
                if (now >= end - 0.05 || video.ended) {
                    stopVideo();
                    return;
                }
                window.setTimeout(tick, 200);
            };
            tick();
        } catch (error) {
            stopVideo();
            button.disabled = false;
            stopButton.disabled = true;
            A.showToast(error.message || 'Video tidak dapat diproses.');
        }
    });

    initVideoFormats();

    /* --------------------------------------------------------- penjernih video */

    const EV_PRESETS = {
        auto: { exposure: 0, contrast: 10, saturation: 6, temperature: 0, sharpen: 0 },
        indoor: { exposure: 18, contrast: 8, saturation: 5, temperature: 6, sharpen: 12 },
        night: { exposure: 34, contrast: 14, saturation: 2, temperature: -4, sharpen: 0 },
        text: { exposure: 4, contrast: 24, saturation: -14, temperature: 0, sharpen: 35 },
    };
    const EV_PRESET_HINTS = {
        auto: 'Seimbang untuk sebagian besar video.',
        indoor: 'Mencerahkan rekaman dalam ruangan yang agak gelap.',
        night: 'Menaikkan cahaya tanpa membuat warna terlalu jenuh.',
        text: 'Menegaskan tepi huruf, garis, dan papan tulis.',
    };
    const EV_SLIDERS = ['evExposure', 'evContrast', 'evSaturation', 'evTemperature', 'evSharpen'];

    const evFile = $('evFile');
    const evVideo = $('evPreview');
    let evUrl = null;
    let evDuration = 0;
    let evRecorder = null;
    let evParts = [];
    let evSourceStream = null;
    let evApplyingPreset = false;
    let evPreviewTimer = null;

    function evSupportsFilter() {
        try {
            return !!document.createElement('canvas').getContext('webgl');
        } catch (error) {
            return false;
        }
    }

    function syncEvLabels() {
        const labels = {
            evExposure: 'evExposureValue',
            evContrast: 'evContrastValue',
            evSaturation: 'evSaturationValue',
            evTemperature: 'evTemperatureValue',
            evSharpen: 'evSharpenValue',
        };
        Object.entries(labels).forEach(([inputId, outputId]) => {
            const value = Number($(inputId).value) || 0;
            $(outputId).value = value > 0 ? `+${value}` : `${value}`;
        });
    }

    function evOptions() {
        return {
            exposure: Number($('evExposure').value) || 0,
            contrast: Number($('evContrast').value) || 0,
            saturation: Number($('evSaturation').value) || 0,
            temperature: Number($('evTemperature').value) || 0,
            sharpen: Number($('evSharpen').value) || 0,
            resolution: $('evResolution').value,
            fps: Number($('evFps').value) || 30,
            bitrate: clamp(Number($('evBitrate').value) || 2000, 200, 12000),
            start: Number($('evStart').value) || 0,
            end: Number($('evEnd').value) || 0,
            audio: $('evAudio').checked,
            suffix: $('evSuffix').value.trim(),
        };
    }

    function applyEvPreset(key) {
        const preset = EV_PRESETS[key];
        if (!preset) return;
        evApplyingPreset = true;
        $('evExposure').value = preset.exposure;
        $('evContrast').value = preset.contrast;
        $('evSaturation').value = preset.saturation;
        $('evTemperature').value = preset.temperature;
        $('evSharpen').value = preset.sharpen;
        evApplyingPreset = false;
        syncEvLabels();
        updateEvKernel(preset.sharpen);
        scheduleEvPreview();
    }

    function updateEvKernel(amount) {
        const kernel = $('evSharpenKernel');
        if (!kernel) return;
        const strength = (clamp(amount, 0, 100) / 100) * 0.5;
        const center = 1 + 4 * strength;
        kernel.setAttribute('kernelMatrix', `0 ${-strength} 0 ${-strength} ${center} ${-strength} 0 ${-strength} 0`);
    }

    function buildEvFilter(options) {
        const parts = [];
        const brightness = Math.pow(2, options.exposure / 100);
        if (Math.abs(brightness - 1) > 0.001) parts.push(`brightness(${brightness.toFixed(3)})`);
        const contrast = 1 + options.contrast / 100;
        if (Math.abs(contrast - 1) > 0.001) parts.push(`contrast(${contrast.toFixed(3)})`);
        const saturation = 1 + options.saturation / 100;
        if (Math.abs(saturation - 1) > 0.001) parts.push(`saturate(${saturation.toFixed(3)})`);
        if (options.sharpen > 0) parts.push('url(#evSharpenFilter)');
        return parts.length ? parts.join(' ') : 'none';
    }

    function drawEvFrame(context, source, width, height, options) {
        context.save();
        context.filter = buildEvFilter(options);
        context.drawImage(source, 0, 0, width, height);
        context.restore();

        if (options.temperature !== 0) {
            context.save();
            context.globalCompositeOperation = 'soft-light';
            const alpha = Math.min(0.42, (Math.abs(options.temperature) / 100) * 0.42);
            context.fillStyle = options.temperature > 0
                ? `rgba(255,166,77,${alpha})`
                : `rgba(90,160,255,${alpha})`;
            context.fillRect(0, 0, width, height);
            context.restore();
        }
    }

    let evAfterRenderer = null;

    // Pemrosesan warna dan ketajaman lewat shader WebGL agar cukup cepat untuk video.
    function createEvRenderer(canvas) {
        const gl = canvas.getContext('webgl', { alpha: false, premultipliedAlpha: false, preserveDrawingBuffer: true });
        if (!gl) return null;

        const compile = (type, source) => {
            const shader = gl.createShader(type);
            gl.shaderSource(shader, source);
            gl.compileShader(shader);
            if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
                console.warn('Shader penjernih video:', gl.getShaderInfoLog(shader));
                return null;
            }
            return shader;
        };

        const vertex = compile(gl.VERTEX_SHADER, `
            attribute vec2 a_pos;
            varying vec2 v_uv;
            void main() {
                v_uv = a_pos * 0.5 + 0.5;
                gl_Position = vec4(a_pos, 0.0, 1.0);
            }
        `);
        const fragment = compile(gl.FRAGMENT_SHADER, `
            precision mediump float;
            varying vec2 v_uv;
            uniform sampler2D u_texture;
            uniform vec2 u_texel;
            uniform float u_exposure;
            uniform float u_contrast;
            uniform float u_saturation;
            uniform float u_temperature;
            uniform float u_sharpen;
            void main() {
                vec3 color = texture2D(u_texture, v_uv).rgb;
                vec3 result = color;
                if (u_sharpen > 0.0001) {
                    vec3 up = texture2D(u_texture, v_uv + vec2(0.0, u_texel.y)).rgb;
                    vec3 down = texture2D(u_texture, v_uv - vec2(0.0, u_texel.y)).rgb;
                    vec3 left = texture2D(u_texture, v_uv - vec2(u_texel.x, 0.0)).rgb;
                    vec3 right = texture2D(u_texture, v_uv + vec2(u_texel.x, 0.0)).rgb;
                    result = color * (1.0 + 4.0 * u_sharpen) - u_sharpen * (up + down + left + right);
                }
                result *= u_exposure;
                result = (result - 0.5) * u_contrast + 0.5;
                float luma = dot(result, vec3(0.299, 0.587, 0.114));
                result = mix(vec3(luma), result, u_saturation);
                result.r += u_temperature;
                result.b -= u_temperature;
                gl_FragColor = vec4(clamp(result, 0.0, 1.0), 1.0);
            }
        `);
        if (!vertex || !fragment) return null;

        const program = gl.createProgram();
        gl.attachShader(program, vertex);
        gl.attachShader(program, fragment);
        gl.linkProgram(program);
        if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
            console.warn('Program penjernih video:', gl.getProgramInfoLog(program));
            return null;
        }
        gl.useProgram(program);

        const buffer = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
        const position = gl.getAttribLocation(program, 'a_pos');
        gl.enableVertexAttribArray(position);
        gl.vertexAttribPointer(position, 2, gl.FLOAT, false, 0, 0);

        const texture = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, texture);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);

        const uniforms = {
            texture: gl.getUniformLocation(program, 'u_texture'),
            texel: gl.getUniformLocation(program, 'u_texel'),
            exposure: gl.getUniformLocation(program, 'u_exposure'),
            contrast: gl.getUniformLocation(program, 'u_contrast'),
            saturation: gl.getUniformLocation(program, 'u_saturation'),
            temperature: gl.getUniformLocation(program, 'u_temperature'),
            sharpen: gl.getUniformLocation(program, 'u_sharpen'),
        };
        gl.uniform1i(uniforms.texture, 0);

        return {
            canvas,
            resize(width, height) {
                if (canvas.width !== width || canvas.height !== height) {
                    canvas.width = width;
                    canvas.height = height;
                }
                gl.viewport(0, 0, width, height);
            },
            draw(source, options) {
                gl.bindTexture(gl.TEXTURE_2D, texture);
                gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true);
                gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, source);
                gl.uniform2f(uniforms.texel, 1 / canvas.width, 1 / canvas.height);
                gl.uniform1f(uniforms.exposure, Math.pow(2, options.exposure / 100));
                gl.uniform1f(uniforms.contrast, 1 + options.contrast / 100);
                gl.uniform1f(uniforms.saturation, 1 + options.saturation / 100);
                gl.uniform1f(uniforms.temperature, (options.temperature / 100) * 0.06);
                gl.uniform1f(uniforms.sharpen, (options.sharpen / 100) * 0.5);
                gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
            },
        };
    }

    function scheduleEvPreview() {
        window.clearTimeout(evPreviewTimer);
        evPreviewTimer = window.setTimeout(renderEvPreview, 160);
    }

    function renderEvPreview() {
        const wrap = $('evPreviewWrap');
        const info = $('evPreviewInfo');
        if (!evVideo.videoWidth || evVideo.readyState < 2) {
            wrap.hidden = true;
            info.textContent = '';
            return;
        }
        const options = evOptions();
        updateEvKernel(options.sharpen);

        const targetWidth = Math.min(560, evVideo.videoWidth);
        const targetHeight = Math.max(2, Math.round((evVideo.videoHeight * targetWidth) / evVideo.videoWidth));

        const before = $('evBefore');
        before.width = targetWidth;
        before.height = targetHeight;
        const beforeContext = before.getContext('2d');
        beforeContext.filter = 'none';
        beforeContext.drawImage(evVideo, 0, 0, targetWidth, targetHeight);

        const after = $('evAfter');
        if (!evAfterRenderer) evAfterRenderer = createEvRenderer(after);
        if (evAfterRenderer) {
            evAfterRenderer.resize(targetWidth, targetHeight);
            evAfterRenderer.draw(evVideo, options);
        } else {
            after.width = targetWidth;
            after.height = targetHeight;
            const fallback = after.getContext('2d');
            if (fallback) drawEvFrame(fallback, evVideo, targetWidth, targetHeight, options);
        }

        wrap.hidden = false;
        info.textContent = `Pratinjau bingkai saat ini (${targetWidth}×${targetHeight}px). Hasil akhir mengikuti resolusi dan frame rate yang dipilih.`;
    }

    function evEstimate() {
        const start = Number($('evStart').value) || 0;
        const end = Number($('evEnd').value) || evDuration || 0;
        const duration = Math.max(0, end - start);
        const kbps = clamp(Number($('evBitrate').value) || 2000, 200, 12000) + ($('evAudio').checked ? 96 : 0);
        $('evEstimate').textContent = duration > 0
            ? `Perkiraan hasil: ± ${fmt((duration * kbps / 8) * 1024)} untuk ${duration.toFixed(1)} detik pada ${kbps} kbps. Angka nyata bisa berbeda.`
            : 'Perkiraan hasil muncul setelah video dimuat.';
    }

    function setEvFile(file) {
        if (evUrl) URL.revokeObjectURL(evUrl);
        evUrl = file ? URL.createObjectURL(file) : null;
        evVideo.src = evUrl || '';
        evVideo.load();
        evDuration = 0;
        $('evStart').value = 0;
        $('evEnd').value = 0;
        $('evBarWrap').hidden = true;
        $('evBar').style.width = '0%';
        $('evPreviewWrap').hidden = true;
        $('evPreviewInfo').textContent = '';
        $('evResult').textContent = file ? `${file.name} · ${fmt(file.size)}` : '';

        const list = $('evFileList');
        list.innerHTML = '';
        if (file) {
            const item = document.createElement('li');
            const name = document.createElement('span');
            name.textContent = file.name;
            const size = document.createElement('span');
            size.className = 'muted';
            size.textContent = fmt(file.size);
            item.append(name, size);
            list.append(item);
        }
        evEstimate();
    }

    evFile.addEventListener('change', () => setEvFile(evFile.files[0] || null));

    const evDrop = $('evDrop');
    ['dragenter', 'dragover'].forEach((name) => evDrop.addEventListener(name, (event) => {
        event.preventDefault();
        evDrop.classList.add('is-over');
    }));
    ['dragleave', 'drop'].forEach((name) => evDrop.addEventListener(name, (event) => {
        event.preventDefault();
        evDrop.classList.remove('is-over');
    }));
    evDrop.addEventListener('drop', (event) => {
        const file = event.dataTransfer && event.dataTransfer.files[0];
        if (!file || !file.type.startsWith('video/')) return;
        setEvFile(file);
    });

    evVideo.addEventListener('loadedmetadata', () => {
        resolveMediaDuration(evVideo, (duration) => {
            evDuration = duration;
            $('evEnd').value = evDuration ? evDuration.toFixed(1) : 0;
            $('evEnd').max = evDuration ? evDuration.toFixed(1) : 0;
            $('evStart').max = evDuration ? Math.max(0, evDuration - 0.1).toFixed(1) : 0;
            evEstimate();
            renderEvPreview();
        });
    });
    evVideo.addEventListener('loadeddata', renderEvPreview);
    evVideo.addEventListener('seeked', renderEvPreview);

    ['evBitrate', 'evStart', 'evEnd', 'evAudio'].forEach((id) => {
        $(id).addEventListener('input', evEstimate);
    });

    EV_SLIDERS.forEach((id) => {
        $(id).addEventListener('input', () => {
            syncEvLabels();
            if (!evApplyingPreset && $('evPreset').value !== 'custom') {
                $('evPreset').value = 'custom';
                $('evPresetHint').textContent = 'Setelan manual. Pilih preset untuk kembali ke nilai awal.';
            }
            updateEvKernel(Number($('evSharpen').value) || 0);
            scheduleEvPreview();
        });
    });

    $('evPreset').addEventListener('change', () => {
        const key = $('evPreset').value;
        if (key === 'custom') return;
        applyEvPreset(key);
        $('evPresetHint').textContent = EV_PRESET_HINTS[key] || 'Pilih preset, lalu sesuaikan bila perlu.';
    });

    ['evResolution', 'evFps'].forEach((id) => {
        $(id).addEventListener('change', scheduleEvPreview);
    });

    function stopEv() {
        if (evRecorder && evRecorder.state !== 'inactive') evRecorder.stop();
        evVideo.pause();
        if (evSourceStream) {
            evSourceStream.getTracks().forEach((track) => track.stop());
            evSourceStream = null;
        }
    }

    $('evStop').addEventListener('click', stopEv);

    $('evReset').addEventListener('click', () => {
        stopEv();
        setEvFile(null);
        evFile.value = '';
        $('evPreset').value = 'auto';
        $('evPresetHint').textContent = EV_PRESET_HINTS.auto;
        $('evResolution').value = '720';
        $('evFps').value = '30';
        $('evBitrate').value = 2000;
        $('evSuffix').value = '-jernih';
        $('evAudio').checked = true;
        applyEvPreset('auto');
        evEstimate();
    });

    $('evRun').addEventListener('click', async (event) => {
        const file = evFile.files[0];
        if (!file) {
            A.showToast('Pilih video terlebih dahulu.');
            return;
        }
        if (!evDuration) {
            A.showToast('Tunggu video selesai dimuat.');
            return;
        }
        const codec = VIDEO_CODECS.find((entry) => entry[0] === $('evFormat').value);
        if (!codec) {
            A.showToast('Format video tidak tersedia di browser ini.');
            return;
        }
        const capture = evVideo.captureStream || evVideo.mozCaptureStream;
        if (!window.MediaRecorder || !capture || typeof document.createElement('canvas').captureStream !== 'function') {
            A.showToast('Browser ini belum mendukung perekaman video lokal.');
            return;
        }

        const options = evOptions();
        const start = clamp(options.start, 0, Math.max(0, evDuration - 0.1));
        const end = clamp(options.end || evDuration, start + 0.1, evDuration);
        const fps = options.fps;
        const scale = options.resolution === 'source' ? 1 : Math.min(1, Number(options.resolution) / evVideo.videoHeight);
        const width = Math.max(2, Math.round((evVideo.videoWidth * scale) / 2) * 2);
        const height = Math.max(2, Math.round((evVideo.videoHeight * scale) / 2) * 2);

        updateEvKernel(options.sharpen);

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const renderer = createEvRenderer(canvas);
        const context = renderer ? null : canvas.getContext('2d');
        if (!renderer && !context) {
            A.showToast('Browser tidak mendukung pemrosesan video.');
            return;
        }

        const button = event.currentTarget;
        const stopButton = $('evStop');
        const barWrap = $('evBarWrap');
        const bar = $('evBar');
        button.disabled = true;
        stopButton.disabled = false;
        barWrap.hidden = false;
        bar.style.width = '0%';
        $('evResult').textContent = 'Menyiapkan…';
        evParts = [];

        try {
            if (Math.abs(evVideo.currentTime - start) > 0.01) {
                await new Promise((resolve) => {
                    const onSeeked = () => {
                        evVideo.removeEventListener('seeked', onSeeked);
                        resolve();
                    };
                    evVideo.addEventListener('seeked', onSeeked);
                    evVideo.currentTime = start;
                });
            }

            const stream = canvas.captureStream(fps);
            if (options.audio) {
                evSourceStream = capture.call(evVideo);
                evSourceStream.getAudioTracks().forEach((track) => stream.addTrack(track));
            }

            const mimeType = codec[2];
            const recorderOptions = { mimeType, videoBitsPerSecond: options.bitrate * 1000 };
            if (options.audio) recorderOptions.audioBitsPerSecond = 96000;
            evRecorder = new MediaRecorder(stream, recorderOptions);
            evRecorder.ondataavailable = (chunk) => {
                if (chunk.data.size) evParts.push(chunk.data);
            };
            evRecorder.onstop = () => {
                stream.getTracks().forEach((track) => track.stop());
                if (evSourceStream) {
                    evSourceStream.getTracks().forEach((track) => track.stop());
                    evSourceStream = null;
                }
                if (!evParts.length) {
                    barWrap.hidden = true;
                    $('evResult').textContent = 'Perekaman tidak menghasilkan data. Coba lagi atau turunkan resolusi.';
                    button.disabled = false;
                    stopButton.disabled = true;
                    return;
                }
                const output = new Blob(evParts, { type: mimeType });
                const ratio = 100 * (1 - output.size / file.size);
                bar.style.width = '100%';
                $('evResult').textContent = `Selesai: ${width}×${height}px · ${fmt(output.size)} (${ratio >= 0 ? `${ratio.toFixed(1)}% lebih kecil` : `${Math.abs(ratio).toFixed(1)}% lebih besar`}).`;
                download(output, safeName(file.name, codec[3], options.suffix));
                button.disabled = false;
                stopButton.disabled = true;
            };

            const draw = () => {
                if (evVideo.paused || evVideo.ended) return;
                if (renderer) renderer.draw(evVideo, options);
                else drawEvFrame(context, evVideo, width, height, options);
                requestAnimationFrame(draw);
            };

            await evVideo.play();
            draw();
            evRecorder.start();

            const tick = () => {
                if (!evRecorder || evRecorder.state === 'inactive') return;
                const now = evVideo.currentTime;
                bar.style.width = `${clamp(((now - start) / Math.max(0.1, end - start)) * 100, 0, 100)}%`;
                $('evResult').textContent = `Memproses ${now.toFixed(1)} / ${end.toFixed(1)} detik…`;
                if (now >= end - 0.05 || evVideo.ended) {
                    stopEv();
                    return;
                }
                window.setTimeout(tick, 200);
            };
            tick();
        } catch (error) {
            stopEv();
            button.disabled = false;
            stopButton.disabled = true;
            A.showToast(error.message || 'Video tidak dapat diproses.');
        }
    });

    function initEvFormats() {
        const select = $('evFormat');
        select.innerHTML = '';
        VIDEO_CODECS.forEach(([key, label, mime]) => {
            if (window.MediaRecorder && MediaRecorder.isTypeSupported(mime)) select.add(new Option(label, key));
        });
        if (!select.options.length) {
            select.add(new Option('Browser tidak mendukung perekaman video', ''));
            $('evRun').disabled = true;
        }
        $('evSupportHint').textContent = evSupportsFilter()
            ? 'Pratinjau dan hasil memakai pemrosesan GPU (WebGL).'
            : 'WebGL tidak tersedia; pemrosesan memakai canvas biasa dan bisa lebih lambat.';
    }

    initEvFormats();
    syncEvLabels();
    applyEvPreset('auto');
})();
</script>
@endsection
