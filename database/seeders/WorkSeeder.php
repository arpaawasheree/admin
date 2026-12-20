<?php

namespace Database\Seeders;

use App\Models\Work;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

// Data dipindah dari array $works di welcome.blade.php.
class WorkSeeder extends Seeder
{
    public function run(): void
    {
        $works = [
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Liputan Pekan Olahraga', 'desc' => 'Reportase dengan wawancara, kronologi, dan visual pendukung.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Buletin Semester', 'desc' => 'Kabar sekolah, opini siswa, dan agenda dalam satu terbitan.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Wawancara Guru Berprestasi', 'desc' => 'Profil dan kisah inspiratif guru SMAGA.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Liputan Class Meeting', 'desc' => 'Keseruan lomba antar kelas beserta pemenangnya.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Podcast Sekolah Perdana', 'desc' => 'Episode piloting podcast Administrator Smaga.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Profil Ekstrakurikuler', 'desc' => 'Mengenal lebih dekat ekskul-eskul di sekolah.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Opini: Kantin Sehat', 'desc' => 'Suara siswa tentang kantin sekolah.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Liputan Study Tour', 'desc' => 'Catatan perjalanan study tour sekolah.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Dokumenter Lingkungan', 'desc' => 'Cerita visual tentang lingkungan sekolah.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Berita Perpisahan', 'desc' => 'Momen haru pelepasan kelas XII.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Kliping Prestasi', 'desc' => 'Kumpulan prestasi siswa semester ini.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Majalah Digital 1', 'desc' => 'Edisi perdana majalah digital sekolah.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Buletin PPDB', 'desc' => 'Informasi penerimaan peserta didik baru.'],
            ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Resensi Mading', 'desc' => 'Ulasan majalah dinding bulan ini.'],
            ['category' => 'coding', 'label' => 'CODING', 'division' => 'programming', 'title' => 'Digital Attendance', 'desc' => 'Konsep dashboard absensi dengan rekap otomatis per kelas.'],
            ['category' => 'coding', 'label' => 'CODING', 'division' => 'programming', 'title' => 'Library Borrowing App', 'desc' => 'Eksperimen aplikasi peminjaman dan katalog buku sekolah.'],
            ['category' => 'design', 'label' => 'DESIGN', 'division' => 'desain', 'title' => 'Event Identity System', 'desc' => 'Poster, feed, banner, dan komponen visual yang konsisten.'],
            ['category' => 'design', 'label' => 'DESIGN', 'division' => 'desain', 'title' => 'Social Media Kit', 'desc' => 'Sistem template untuk konten sekolah yang mudah dipakai tim.'],
            ['category' => 'design', 'label' => 'DESIGN', 'division' => 'desain', 'title' => 'Poster Pentas Seni', 'desc' => 'Desain poster acara pentas seni sekolah.'],
            ['category' => 'design', 'label' => 'DESIGN', 'division' => 'desain', 'title' => 'Feed Instagram PPDB', 'desc' => 'Rangkaian feed promosi PPDB sekolah.'],
            ['category' => 'design', 'label' => 'DESIGN', 'division' => 'desain', 'title' => 'Spanduk Wisuda', 'desc' => 'Desain spanduk wisuda purna siswa.'],
            ['category' => 'design', 'label' => 'DESIGN', 'division' => 'desain', 'title' => 'Maskot Administrator', 'desc' => 'Maskot resmi subsie Administrator Smaga.'],
        ];

        $tones = ['jurnalistik' => 'cyan', 'desain' => 'mint', 'programming' => 'lime'];

        foreach ($works as $i => $w) {
            Work::updateOrCreate(
                ['slug' => Str::slug($w['title'])],
                $w + [
                    'slug' => Str::slug($w['title']),
                    'tone' => $tones[$w['division']] ?? 'blue',
                    'link' => '#', 'image' => null, 'stack' => [],
                    'demo' => '#', 'repo' => '#', 'year' => null,
                    'order' => $i, 'visible' => true,
                ]
            );
        }
    }
}
