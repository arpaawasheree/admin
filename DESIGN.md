# DESIGN.md - Arah Desain Administrator Smaga

Design Read: Reading this as: situs profil dan publikasi ekstrakurikuler siswa SMAN 3 Surakarta untuk siswa, guru, dan calon anggota, dengan bahasa visual biru/cyan Smaga yang bersih dan editorial, dial ENERGY 2 / RHYTHM 2 / MOTION 2.

Dial: ENERGY 2 / RHYTHM 2 / MOTION 2

## Identitas yang dipertahankan

- Nama dan logo Administrator Smaga (SMAN 3 Surakarta) memakai aset yang sudah ada.
- Palet inti biru/cyan: `--sky #00A8E8`, `--ocean #0077B6`, `--cyan #00B8D4`; netral `--ink #101418`, `--muted #4b5563`. Warna mint dan lime hanya penanda tiga divisi (Jurnalistik, Desain Grafis, Programming) dan status, bukan aksen dekoratif bebas.
- Tipografi Plus Jakarta Sans untuk teks dan Sora untuk nama merek di header, karena keduanya sudah dipakai dan terbaca jelas di layar kecil maupun besar.
- Bentuk membulat dan bayangan halus dipertahankan secukupnya sebagai penanda elevasi, bukan di semua komponen.

## Alasan keputusan (R-31)

- Palet biru/cyan dipertahankan karena identitas Administrator Smaga; mint dan lime dibatasi pada label divisi. Tidak ada gradien ungu atau orb dekoratif.
- Ikon memakai sprite SVG internal yang maknanya sesuai isi menu (grid untuk Dashboard, dokumen untuk Artikel, gambar untuk Media, lapisan untuk Karya, dan seterusnya); tidak ada ikon bintang untuk Karya.
- Kaca (backdrop blur) hanya dipakai pada satu elemen, yaitu header publik yang menempel di atas konten saat menggulir. Kartu, panel, modal, skeleton, dan header admin memakai permukaan solid.
- Latar grid dan orb radial dihapus karena tidak punya fungsi identitas.
- Gradien biru pada tombol utama dipakai untuk menandai aksi utama di antara tombol sekunder; bayangan disimpan pada kartu yang memang perlu elevasi (header lengket, kartu konten, modal).
- Ikon panah hanya dipakai untuk arah navigasi (sebelumnya/berikutnya, kembali, lihat semua, tautan keluar) dan tombol kirim tidak memakai panah dekoratif.
- Animasi dikurangi ke gerak yang menjelaskan status: transisi hover/fokus, skeleton saat memuat, slider hero dengan tombol jeda. Tidak ada marquee berulang, putaran roda gigi tanpa henti, atau auto-rotate coverflow tanpa kontrol.
- Frasa "Belum ada" dan tanda "-" dipakai untuk data kosong; em dash dihapus dari semua teks dan komentar sesuai R-02.
- Login memakai foto latar yang sudah ada dengan posisi gulir biasa, bukan fixed, agar tidak tersendat di ponsel.
