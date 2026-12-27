# TASK - Audit Database (Dashboard → Web Utama) & Header Artikel

Tanggal dibuat: 7 Desember 2026
Status: `[SELESAI]`

Tujuan:

1. Menemukan dan memperbaiki bug database yang membuat halaman web utama
   menampilkan *database error* setelah data diunggah/diubah dari dashboard.
2. Menyamakan header halaman artikel dengan halaman publik lain, menambah menu
   **Artikel** (desktop + mobile), dan membuat header **sticky di mobile**.

Aturan: centang item setelah benar-benar diverifikasi (bukan sekadar ditulis).
Setiap perubahan besar dicatat di `DEVELOPMENT_LOG.md` dan `TODO.md`.

---

## A. Audit database: upload/update dashboard → web utama

- [x] A1. Nyalakan MySQL + `php artisan serve`, pastikan login dashboard bekerja.
- [x] A2. Reproduksi alur tulis dari dashboard: anggota (foto), karya (gambar),
      media situs, artikel, pengaturan/teks website.
- [x] A3. Cek `storage/logs/laravel.log`: cari `SQLSTATE`, `Unknown column`,
      `Incorrect ... value`, `doesn't have a default value`, `1055`.
- [x] A4. Bandingkan skema DB (dump produksi) dengan kolom yang dipakai kode
      (`focal_x`, `focal_y`, `focal_zoom`, `image_alt`, `content_editor`, dll).
- [x] A5. Cek `sql_mode` MySQL lokal (STRICT_TRANS_TABLES, ONLY_FULL_GROUP_BY)
      dan cari query yang tidak aman di mode ketat.
- [x] A6. Tulis daftar temuan + akar masalah di bagian D.
- [x] A7. Perbaiki akar masalah (migration baru / normalisasi data / query).
- [x] A8. Tambah test regresi (SQLite) untuk bug yang diperbaiki.
- [x] A9. Verifikasi halaman publik (beranda, anggota, karya, galeri, artikel,
      visi-misi, FAQ) setelah setiap update dashboard.

## B. Header halaman artikel (publik)

- [x] B1. Petakan header yang dipakai halaman publik: `welcome.blade.php`,
      halaman artikel, halaman error.
- [x] B2. Samakan markup/kelas header artikel dengan header publik lain.
- [x] B3. Tambah menu **Artikel** di header desktop (dengan status aktif).
- [x] B4. Tambah menu **Artikel** di menu mobile.
- [x] B5. Buat header **sticky di mobile** tanpa mengubah layout desktop.
- [x] B6. Uji desktop: header dan menu tidak berubah selain item baru.
- [x] B7. Uji mobile: menu buka/tutup, item Artikel bisa diklik, sticky bekerja.
- [x] B8. Cek aksesibilitas: `aria-*`, focus ring, `prefers-reduced-motion`.

## C. Verifikasi akhir

- [x] C1. `php -l` untuk file PHP yang diubah.
- [x] C2. `php artisan test` (semua lulus).
- [x] C3. Cek visual browser desktop + mobile (screenshot).
- [x] C4. Update `DEVELOPMENT_LOG.md` + `TODO.md` + dokumen ini.

---

## D. Temuan

### D1. Akar masalah: migration produksi tertinggal (bukan query rusak)

- Dump produksi 7 Nov 2026 hanya memuat **41 migration** dan **tidak punya**
  kolom `image_alt`, `focal_x`, `focal_y` pada tabel `articles`, `members`,
  `site_media`, `works`, serta `focal_zoom` pada `works`.
- Kode saat ini (model `$fillable` + controller dashboard) sudah menulis kolom
  tersebut, sehingga penyimpanan dari dashboard gagal:
  `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'image_alt'`.
- Reproduksi pada DB salinan dump (`smaga_qa_prod`):
  - `member.store`, `work.store`, `article.store` → **HTTP 500**.
  - `faq.store`, `vision.store`, `settings.update`, `website-text.update` → sukses.
- Halaman publik tetap 200 karena memakai `select *` (kolom hilang tidak
  dirujuk saat render), jadi gejala yang terlihat pengguna adalah dashboard
  gagal menyimpan, bukan halaman publik langsung rusak.
- `sql_mode` lokal: `NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION`
  (tanpa `ONLY_FULL_GROUP_BY`); tidak ada query `groupBy`/`raw` bermasalah.
- `content_editor` ternyata tidak dipakai di kode mana pun (tidak relevan).

### D2. Perbaikan

- Migration baru **idempoten**:
  `database/migrations/2026_12_07_000001_ensure_media_metadata_columns.php`.
  Hanya menambah kolom yang belum ada (`Schema::hasColumn`), `down()` kosong
  agar tidak menghapus data.
- Setelah `php artisan migrate --force`, tiga migration yang tertinggal ikut
  berjalan (`2026_10_25`, `2026_11_03`, `2026_12_07`), total menjadi 44.
- Pada DB salinan dump, ketiga penyimpanan yang sebelumnya 500 sekarang
  **201** dan halaman publik tetap 200 tanpa `SQLSTATE`.
- Test regresi: `tests/Feature/SchemaMetadataTest.php` (2 test, 23 assertion).

### D3. Header artikel

- Header artikel (`layouts/public-articles.blade.php`) memakai gaya berbeda:
  bar putih datar, tautan berjajar, tanpa menu mobile.
- Header publik utama (`welcome.blade.php`) memakai pil kaca + tombol hamburger
  di ≤1024px dan belum punya menu Artikel.
- Perbaikan: header artikel disamakan dengan header utama (pil kaca, brand,
  nav desktop, hamburger + menu mobile), menu **Artikel** ditambahkan di
  header utama (desktop & mobile) dan di header artikel, status aktif diatur
  untuk `/karya?filter=artikel` dan detail artikel.
- `overflow-x:hidden` pada `body` layout artikel diganti `overflow-x:clip`
  agar `position:sticky` tetap andal di browser mobile (iOS Safari).

## E. Catatan verifikasi

- `php artisan migrate --force` di DB salinan dump: 3 migration berjalan,
  kolom `image_alt`/`focal_x`/`focal_y`/`focal_zoom` ada.
- Simulasi tulis di `http://127.0.0.1:8001` (DB salinan dump):
  `member.store` 201, `work.store` 201, `article.store` 201; halaman publik
  `/`, `/anggota`, `/karya`, `/faq`, `/visi-misi` semuanya 200 tanpa SQLSTATE.
- `php artisan test --no-coverage`: **122 passed (1225 assertions)**.
- Visual mobile (viewport 616×573):
  - Header artikel: pil kaca, hamburger tampil, menu berisi 6 tautan
    (termasuk Artikel), `aria-expanded` berubah, klik luar/Escape menutup.
  - Header tetap di `top: 0` setelah scroll (sticky bekerja).
  - Menu mobile beranda menampilkan Artikel; di `/karya?filter=artikel`
    item Artikel berstatus aktif.
- Visual desktop (headless Chrome 1366×900): header beranda dan artikel
  identik gayanya; hanya bertambah item Artikel.
