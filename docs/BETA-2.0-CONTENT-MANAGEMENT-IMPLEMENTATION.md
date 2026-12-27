# Administrator SMAGA Beta 2.0 — Content Management & Article Studio

> Dokumen implementasi berdasarkan snapshot project `administrator.sman3-slo.sch.id_20261209_043253.zip`, backlog pengembangan, dan PRD Unified Blog/Wiki/Project yang tersedia pada sumber project. Snapshot kode: 9 Desember 2026.
>
> **Status penerapan lokal (16 Desember 2026):** Sprint 1 sudah diterapkan di workspace lokal dengan beberapa koreksi (status draf/terbit, jadwal timezone, impor tempel, slider fokus, pratinjau Blob). Belum di-deploy. Lihat `DEVELOPMENT_LOG.md` bagian 15 dan `TODO.md` bagian 4.12.

**Status:** Implementation baseline  
**Fokus:** Article Management, Dedicated Article Studio, editorial workflow, dan integrasi artikel publik.

---

## 1. Tujuan dan prinsip

Meningkatkan pengelolaan artikel tanpa mengganti fondasi aplikasi yang sudah berjalan. Artikel dibuat dan diedit melalui halaman khusus di dalam dashboard, bukan modal yang dapat tertutup karena klik di luar area.

Prinsip:

1. Pertahankan Laravel 12 dan struktur aplikasi sekarang.
2. Pertahankan tabel `articles`, model `Article`, endpoint yang sudah digunakan, serta URL publik.
3. Pertahankan `layouts.admin`, autentikasi, middleware, permission, dan pola UI yang sudah ada.
4. Bangun Article Studio sebagai halaman mandiri di dalam dashboard.
5. Tambahkan author, last editor, collaborator, revision, review, autosave, dan recovery secara bertahap.
6. Draft dan perubahan yang belum dipublikasikan tidak boleh terlihat di website publik.
7. Setiap perubahan harus kompatibel dengan artikel lama dan data produksi.

## 2. Audit snapshot project

### 2.1 Stack terverifikasi

| Komponen | Kondisi pada snapshot |
|---|---|
| PHP | `^8.2` |
| Laravel | `^12.0` |
| Dashboard | Blade + CSS project + Vanilla JavaScript |
| Build | Vite 7 |
| CSS tooling | Tailwind CSS 4 tersedia sebagai dependency build |
| ORM | Eloquent |
| Rich text editor | HugeRTE `1.0.15`, saat ini dimuat dari jsDelivr |
| Sanitasi | `App\Services\ArticleHtmlSanitizer` |
| DOCX import | Endpoint dan parser dasar sudah tersedia |
| Upload gambar | `PublicImageUpload` + Laravel Storage |
| Testing | Pest 3 / PHPUnit |

Daftar dependency bukan bukti bahwa seluruh dependency atau ekstensi PHP tersedia di server produksi. Verifikasi environment sebelum deployment.

### 2.2 File penting

- `app/Models/Article.php`
- `app/Http/Controllers/ArticleController.php`
- `app/Http/Controllers/PublicArticleController.php`
- `app/Services/ArticleHtmlSanitizer.php`
- `resources/views/admin/articles.blade.php`
- `resources/views/articles/show.blade.php`
- `resources/views/layouts/admin.blade.php`
- `database/migrations/2026_09_29_000008_create_articles_table.php`
- `database/migrations/2026_10_03_000001_fase1_level_auth.php`
- `database/migrations/2026_10_25_000001_add_content_editor_metadata_and_permissions.php`
- `tests/Feature/ArticleTest.php`
- `routes/web.php`

### 2.3 Kondisi artikel yang ditemukan

Tabel `articles` memiliki `user_id` (ditambahkan pada migration fase autentikasi), `title`, `slug`, `excerpt`, `body`, `category`, `status`, `featured_image`, metadata gambar, `published_at`, timestamps, dan soft deletes. Model `Article` sudah mempunyai relasi `user()`.

`ArticleController` sudah menyediakan:

- Daftar artikel dengan pencarian judul, filter status, dan pagination.
- Create, read, update, soft delete.
- Slug unik.
- Sanitasi HTML saat create/update.
- Upload gambar utama dan gambar inline.
- Alt text dan focal point.
- Import DOCX dasar memakai `ZipArchive` dan `DOMDocument`.
- Activity logging.
- Status `draft` dan `published`.

Halaman `resources/views/admin/articles.blade.php` saat ini membuat dan mengedit artikel melalui `A.openModal()`. HugeRTE diinisialisasi di dalam modal. Ini merupakan masalah UX yang hendak diselesaikan: modal dapat tertutup sebelum progres disimpan.

### 2.4 Kondisi halaman publik

- `GET /artikel` saat ini redirect ke `/karya?filter=artikel`.
- `GET /artikel/{slug}` menampilkan detail artikel.
- `PublicArticleController` hanya mengambil artikel berstatus `published` dengan `published_at` kosong atau tidak melewati waktu sekarang.
- Detail artikel sudah memuat relasi author, sanitasi konten, artikel terkait, dan navigasi artikel sebelumnya/berikutnya.
- Homepage belum mengintegrasikan daftar artikel terbaru secara aktif pada snapshot yang diperiksa.

Perubahan publik wajib mempertahankan aturan bahwa draft dan artikel terjadwal tidak dapat dibaca sebelum waktunya.

---

## 3. Keputusan arsitektur

### 3.1 Pertahankan `articles`, jangan migrasi ke `posts`

PRD Unified Blog/Wiki/Project mengusulkan tabel generik `posts`. Untuk Beta 2.0, keputusan implementasi adalah **tidak mengganti tabel `articles`**.

Alasan:

- Tabel `articles` sudah dipakai model, controller, migration, test, dan halaman publik.
- `works` merupakan domain portofolio tersendiri.
- Migrasi ke `posts` meningkatkan risiko data dan URL tanpa kebutuhan langsung.
- Blog, Wiki, Karya, dan Project Repository dapat berbagi komponen editor tanpa harus berbagi satu tabel.

| Domain | Model/data | Tahap |
|---|---|---|
| Article | `articles` | Beta 2.0 |
| Work/Portfolio | `works` | Pertahankan terpisah |
| Wiki | domain dan tabel tersendiri | Beta 2.1 |
| Project Repository | domain/storage tersendiri | Setelah fondasi konten stabil |

### 3.2 Pertahankan layout dashboard

Article Studio tetap menggunakan `layouts.admin`. Tidak membuat aplikasi terpisah, SPA baru, atau dashboard kedua.

Route halaman target:

```text
/dashboard/articles
/dashboard/articles/create
/dashboard/articles/{article}/edit
```

Endpoint JSON yang dipertahankan:

```text
GET     /dashboard/articles
POST    /dashboard/articles
GET     /dashboard/articles/{article}
PUT     /dashboard/articles/{article}
DELETE  /dashboard/articles/{article}
POST    /dashboard/articles/image-upload
POST    /dashboard/articles/import-docx
```

Route halaman `create` harus didefinisikan sebelum route parameter `{article}`.

### 3.3 Editor engine

Gunakan HugeRTE yang sudah terintegrasi sebagai tahap pertama. Jangan memigrasikan engine editor bersamaan dengan remake halaman.

Tahap lanjutan:

1. Audit versi HugeRTE dan cara distribusinya.
2. Host aset editor secara lokal melalui asset pipeline atau direktori vendor terversi.
3. Buat plugin khusus secara bertahap.
4. Evaluasi Tiptap hanya jika kebutuhan tidak dapat dipenuhi HugeRTE dan tersedia rencana migrasi konten.

### 3.4 Sanitasi konten

`ArticleHtmlSanitizer` adalah batas keamanan server-side. Setiap elemen baru (callout, caption, embed, custom block) harus memiliki markup terdokumentasi, allowlist spesifik, validasi atribut/URL, dan test positif-negatif.

Jangan menonaktifkan sanitizer untuk mempermudah plugin editor. Jangan mengizinkan event handler, script, arbitrary iframe, atau HTML bebas.

---

## 4. Information architecture dan UI

Menu Konten:

```text
Konten
├── Karya
├── Artikel
│   ├── Article Management
│   └── Article Studio (dibuka melalui Buat/Edit)
└── Media
```

Article Studio tidak wajib menjadi item sidebar permanen. Ia adalah halaman kerja yang dibuka melalui tombol **Artikel Baru** atau aksi **Edit**. Breadcrumb dan tombol kembali menuju Article Management.

### 4.1 Article Management

- Ringkasan jumlah artikel per status (setelah query statistik tersedia).
- Tombol Artikel Baru.
- Search judul/slug.
- Filter status, kategori, author, rentang tanggal.
- Daftar artikel dengan thumbnail, judul, kategori, author, status, tanggal update/publikasi.
- Aksi edit, preview, duplicate, archive/delete sesuai permission.
- Pagination server-side.
- Empty state dan error state.

Saved views yang direncanakan: Semua, Artikel Saya, Draf, Menunggu Review, Terjadwal, Terbit, Diarsipkan. Jangan menampilkan filter yang belum didukung backend.

### 4.2 Article Studio

Desktop:

- Header: kembali, status simpan, preview, simpan draft, publish.
- Area utama: judul, slug opsional, excerpt, editor.
- Panel kanan: status, kategori, author, collaborator, thumbnail, alt text, tanggal publikasi, SEO.
- Panel tambahan: riwayat versi dan diskusi ketika fitur tersedia.

Tablet/mobile:

- Editor satu kolom.
- Panel metadata menjadi drawer/accordion.
- Tombol simpan mudah dijangkau.
- Tidak menggunakan modal editor yang dapat tertutup karena backdrop.

### 4.3 Save status

Label status yang disarankan:

- Belum ada perubahan
- Perubahan belum disimpan
- Menyimpan…
- Tersimpan
- Gagal menyimpan — coba lagi
- Konflik versi — muat ulang atau simpan salinan

Status harus mengikuti respons server, bukan hanya keberhasilan event JavaScript.

---

## 5. Editorial workflow dan data model

### 5.1 Author dan last editor

- `articles.user_id` tetap menjadi author/penulis utama.
- Tambahkan `updated_by` melalui migration baru untuk mencatat editor terakhir.
- Jangan menimpa author ketika collaborator mengedit.
- Tampilkan author dan last editor secara terpisah.

### 5.2 Draft dan published copy

Untuk artikel baru yang belum pernah terbit, simpan sebagai `draft` menggunakan endpoint yang ada.

Untuk artikel yang sudah `published`, perubahan selanjutnya tidak boleh langsung mengubah konten publik ketika working-copy sudah diterapkan.

Rencana:

- `articles` menyimpan versi publik/versi utama.
- `article_drafts` menyimpan working copy perubahan setelah publikasi.
- Tombol Publish memvalidasi lalu mempromosikan working copy ke `articles` dalam transaksi.
- Jika belum ada working copy, artikel publik tetap dibaca dari `articles`.

### 5.3 Collaborator

Tabel `article_collaborators` direncanakan memuat:

- `article_id`
- `user_id`
- `role` (`editor`, `reviewer`, atau role terbatas yang disepakati)
- `invited_by`
- timestamps

Aturan:

- Author terpisah dari collaborator.
- Hanya user aktif yang dapat ditambahkan.
- Akses diperiksa server-side melalui Policy/authorization.
- `articles.view` tidak otomatis memberi hak edit.
- `articles.manage` tetap dihormati selama transisi.
- Petakan role yang ada sebelum memperkenalkan permission baru.

### 5.4 Revision history

Tabel `article_revisions` menyimpan snapshot:

- `article_id`, `user_id`
- `title`, `excerpt`, `body`
- metadata artikel relevan
- `revision_number`, `created_at`

Buat revision pada checkpoint bermakna, sebelum publish, dan sebelum restore. Jangan membuat revision untuk setiap keypress/autosave.

Restore harus membuat revision baru dari keadaan saat ini sebelum memulihkan snapshot lama.

### 5.5 Concurrency

Gunakan `lock_version` integer atau token `updated_at`. Request update mengirim versi terakhir yang dibaca. Jika versi server berubah, balas konflik HTTP 409 dan jangan menimpa perubahan terbaru.

---

## 6. Autosave dan recovery

Autosave adalah syarat sebelum Article Studio dinyatakan stabil.

- Debounce sekitar 1–2 detik setelah pengguna berhenti mengetik.
- Simpan metadata dan konten melalui endpoint draft khusus.
- Tampilkan status penyimpanan.
- Retry terbatas saat jaringan gagal.
- Jangan mengandalkan `beforeunload` sebagai mekanisme penyimpanan.
- Sediakan recovery lokal untuk draft yang belum berhasil dikirim.
- Bersihkan recovery setelah server mengonfirmasi penyimpanan.

IndexedDB lebih cocok daripada localStorage untuk konten besar. Data lokal diberi identitas artikel, user, dan timestamp. Jangan menawarkan draft lokal milik akun lain.

Saat membuka editor:

1. Ambil artikel/working copy dari server.
2. Periksa recovery lokal yang cocok.
3. Bandingkan versi dan waktu.
4. Tawarkan pulihkan atau abaikan jika recovery lebih baru.
5. Jangan otomatis menimpa konten server.

Sebelum autosave tersedia, gunakan dirty-state warning. Peringatan navigasi hanya mitigasi, bukan pengganti penyimpanan.

---

## 7. DOCX dan media

### 7.1 DOCX

Endpoint import DOCX saat ini mengekstrak teks paragraf sederhana dari `word/document.xml`; gambar, tabel, style kompleks, dan layout tidak dijamin ikut terkonversi.

Rencana peningkatan:

- Pertahankan batas ukuran upload.
- Validasi struktur DOCX/ZIP.
- Batasi ukuran entry hasil ekstraksi.
- Tolak path traversal dan arsip abnormal.
- Konversi heading, paragraf, list, dan tabel bertahap.
- Jangan mengeksekusi macro atau external relationship.
- Beri pesan bahwa hasil impor perlu diperiksa.
- DOCX export adalah fitur terpisah.

### 7.2 Media picker

Gunakan Media Library yang sudah ada sebagai sumber pemilihan media. Upload inline HugeRTE tetap melewati endpoint server dan `PublicImageUpload`.

Metadata media: alt text, caption, focal point, dan source/credit bila dibutuhkan.

---

## 8. Halaman publik dan SEO

### 8.1 Homepage Latest Articles

Gunakan query artikel published yang sama dengan aturan publik, bukan array kosong atau data hardcoded.

Rekomendasi: satu artikel unggulan dan 2–3 artikel terbaru. Tampilkan thumbnail, kategori, judul, excerpt, author, tanggal, estimasi baca, serta CTA ke arsip.

### 8.2 Arsip `/artikel`

Setelah arsip khusus selesai:

- Jadikan `/artikel` halaman indeks artikel.
- Tambahkan pencarian, kategori, pagination.
- Pertahankan URL detail `/artikel/{slug}`.
- Ubah test redirect lama sesuai perilaku baru.
- Perbarui canonical dan sitemap.

### 8.3 SEO

- Pertahankan canonical dan metadata sosial yang sudah ada.
- Tambahkan JSON-LD `Article` atau `NewsArticle` bila field lengkap.
- Sertakan author, headline, image, datePublished, dateModified, publisher.
- Draft dan artikel terjadwal tidak masuk sitemap.
- Jangan membuat tanggal publikasi atau author palsu.

---

## 9. Keamanan dan permission

- Semua halaman/endpoint tetap di middleware `auth` dan `throttle:dashboard`.
- Read menggunakan `articles.view`; write menggunakan `articles.manage` sampai permission granular disepakati.
- Tambahkan Policy untuk akses per artikel saat collaborator/ownership aktif.
- Validasi input di server.
- Sanitasi body saat create/update.
- Validasi file berdasarkan MIME dan ukuran.
- Simpan file nonpublik di private disk.
- Draft tidak boleh masuk endpoint publik.
- Jangan mempercayai author/role dari browser.
- Catat publish, restore, archive, dan perubahan collaborator di activity log.
- Gunakan transaksi untuk publish/restore multi-tabel.

---

## 10. Roadmap engineering

### Sprint 0 — Baseline & safety

- [x] Audit snapshot project.
- [x] Identifikasi route, model, controller, view, migration, test.
- [x] Putuskan mempertahankan tabel `articles`.
- [ ] Jalankan test suite pada environment dengan dependency terpasang.
- [ ] Buat branch kerja dan backup baseline sebelum deploy.

### Sprint 1 — Dedicated Article Studio

- [x] Tambah route halaman `create` dan `edit`.
- [x] Buat Blade view mandiri memakai `layouts.admin`.
- [x] Pindahkan alur buat/edit dari modal ke halaman.
- [x] Tampilkan author pada daftar artikel melalui relasi `user`.
- [ ] Tambah Last Editor setelah migration `updated_by`.
- [x] Tambah dirty-state warning (`beforeunload`) sebagai mitigasi sementara.
- [x] Pertahankan upload gambar inline dan import DOCX pada halaman Studio.
- [ ] Implementasikan preview draft khusus; preview saat ini hanya membuka URL publik untuk artikel yang sudah terbit.

### Sprint 2 — Autosave & recovery

- [ ] Draft endpoint.
- [ ] Debounced autosave.
- [ ] Save status.
- [ ] IndexedDB recovery.
- [ ] Retry/offline handling.
- [ ] Conflict/version guard.

### Sprint 3 — Editorial workflow

- [ ] Revision migration/model.
- [ ] Revision snapshots dan restore.
- [ ] Collaborator migration/model.
- [ ] Policy dan permission matrix.
- [ ] Review state dan komentar internal.

### Sprint 4 — Editor enhancement

- [ ] Audit dan self-host HugeRTE.
- [ ] Toolbar dan block styles.
- [ ] Callout blocks.
- [ ] Slash command dasar.
- [ ] DOCX import improvement.
- [ ] DOCX export.
- [ ] Media picker.

### Sprint 5 — Public integration

- [ ] Latest Articles homepage.
- [ ] Dedicated article archive.
- [ ] Search/filter/pagination.
- [ ] Article structured data.
- [ ] Sitemap dan canonical review.
- [ ] Responsive/accessibility QA.

### Beta 2.1+

- Wiki dengan hierarki halaman, backlinks, dan wiki links.
- Project Repository dengan ZIP inspection dan private storage.
- File tree/code viewer.
- Realtime collaboration jika kebutuhan dan kapasitas operasional sudah jelas.

---

## 11. Acceptance criteria

Beta 2.0 Article Studio belum dianggap selesai sebelum:

1. Editor bukan modal dan tidak dapat tertutup karena klik backdrop.
2. Author asli tetap tercatat ketika collaborator mengedit.
3. Daftar artikel menampilkan author dan status akurat.
4. Pengguna dapat membuat, mengedit, menyimpan draft, preview, dan publish.
5. Upload gambar dan DOCX import tetap bekerja.
6. Draft tidak dapat diakses melalui halaman publik.
7. Artikel terjadwal tidak tampil sebelum waktunya.
8. Sanitizer tetap aktif dan diuji.
9. Perubahan belum tersimpan diperingatkan.
10. Autosave menampilkan status server yang akurat.
11. Konflik versi tidak menimpa perubahan pengguna lain.
12. Revision dapat dipulihkan tanpa menghilangkan jejak versi sebelumnya.
13. Permission diuji untuk viewer dan editor.
14. Layout berfungsi pada desktop, tablet, dan mobile.
15. Test fitur artikel dan halaman publik lulus.

---

## 12. Instruksi untuk coding agent

Sebelum mengubah kode:

1. Baca file pada bagian 2.
2. Periksa route dan permission aktual; jangan mengarang nama permission.
3. Jalankan test terkait artikel jika environment siap.
4. Buat perubahan kecil per sprint.
5. Jangan menghapus endpoint lama sebelum penggantinya diuji.
6. Jangan mengubah URL publik atau tabel inti tanpa migration dan test.
7. Jangan memasukkan Wiki/ZIP repository ke sprint Article Studio.
8. Jalankan formatter dan test terkait setelah setiap perubahan.
9. Laporkan file berubah, migration baru, hasil test, dan hal yang belum diverifikasi.
10. Jangan deploy ke server produksi otomatis.

**Titik mulai:** Sprint 1 — Dedicated Article Studio. Pertahankan endpoint JSON yang sudah ada dan ubah alur UI dari modal menjadi halaman kerja mandiri.
