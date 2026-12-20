<?php

namespace Database\Seeders;

use App\Models\SiteMedia;
use Illuminate\Database\Seeder;

// Impor isi array publik ke site_media. Path 'images/...' dipertahankan apa adanya
// (tanpa menyalin file). Idempotent berdasarkan pasangan [kind, image].
class SiteMediaSeeder extends Seeder
{
    public function run(): void
    {
        $hero = [
            ['image' => 'images/hero/mutta.jpeg', 'description' => 'Foto bersama Angkatan 17', 'label' => 'Angkatan 17'],
            ['image' => 'images/hero/foto-bersama-2.jpg', 'description' => 'Foto bersama Angkatan 18', 'label' => 'Angkatan 18'],
            ['image' => 'images/hero/foto-bersama-3.jpg', 'description' => 'Foto bersama Angkatan 17 & 18', 'label' => 'Angkatan 17 & 18'],
        ];
        foreach ($hero as $i => $h) {
            SiteMedia::firstOrCreate(
                ['kind' => 'hero', 'image' => $h['image']],
                $h + ['order' => $i, 'visible' => true]
            );
        }

        $gallery = [
            ['title' => 'Persiapan Live Streaming', 'category' => 'Programming', 'label' => 'Tech Lab', 'description' => 'Sesi belajar membangun interface web, struktur halaman, dan dasar deployment.', 'image' => 'images/activity/sounkard.jpeg'],
            ['title' => 'Liputan Kegiatan Sekolah', 'category' => 'Jurnalistik', 'label' => 'Field Work', 'description' => 'Tim jurnalistik mengumpulkan fakta, melakukan wawancara, dan menyusun cerita.', 'image' => 'images/activity/journalism.jpg'],
            ['title' => 'Design Sprint', 'category' => 'Desain Grafis', 'label' => 'Creative Lab', 'description' => 'Eksplorasi poster, identitas visual, komposisi, dan sistem desain sederhana.', 'image' => 'images/activity/design-sprint.jpg'],
            ['title' => 'Latihan Rutin', 'category' => 'Kolaborasi', 'label' => 'Administrator Smaga', 'description' => 'Satu proyek dikerjakan bersama: informasi, visual, dan teknologi menyatu.', 'image' => 'images/activity/collab.jpeg'],
            ['title' => 'Documentation Day', 'category' => 'Jurnalistik', 'label' => 'Media Desk', 'description' => 'Latihan mengambil momen kegiatan dengan framing yang kuat dan natural.', 'image' => 'images/activity/documentation.jpg'],
            ['title' => 'UI/UX Practice', 'category' => 'Desain Grafis', 'label' => 'Creative Lab', 'description' => 'Menyusun wireframe dan prototype untuk kebutuhan digital sekolah.', 'image' => 'images/activity/uiux.jpg'],
            ['title' => 'Build & Debug Night', 'category' => 'Programming', 'label' => 'Tech Lab', 'description' => 'Sesi fokus mengembangkan fitur, menguji bug, dan merapikan kode.', 'image' => 'images/activity/coding-night.jpg'],
            ['title' => 'Pemilihan Ketua Umum', 'category' => 'Kolaborasi', 'label' => 'Pilketum', 'description' => 'Dokumentasi proses di balik karya: riset, produksi, review, dan publikasi.', 'image' => 'images/activity/pilketum.jpeg'],
        ];
        foreach ($gallery as $i => $g) {
            SiteMedia::firstOrCreate(
                ['kind' => 'gallery', 'image' => $g['image']],
                $g + ['order' => $i, 'visible' => true]
            );
        }

        $spotlight = [
            ['title' => 'Desain Grafis', 'label' => 'Administrator Smaga', 'image' => 'images/karya/karya-dg.jpg'],
            ['title' => 'Desain Grafis', 'label' => 'Administrator Smaga', 'image' => 'images/karya/karya-dg2.jpg'],
            ['title' => 'Jurnalistik', 'label' => 'Administrator Smaga', 'image' => 'images/karya/karya-jn.jpg'],
            ['title' => 'Jurnalistik', 'label' => 'Administrator Smaga', 'image' => 'images/karya/karya-jn2.jpg'],
            ['title' => 'Programming', 'label' => 'Administrator Smaga', 'image' => 'images/karya/karya-pg.jpg'],
            ['title' => 'Programming', 'label' => 'Administrator Smaga', 'image' => 'images/karya/karya-pg2.jpg'],
        ];
        foreach ($spotlight as $i => $s) {
            SiteMedia::firstOrCreate(
                ['kind' => 'spotlight', 'image' => $s['image']],
                $s + ['order' => $i, 'visible' => true]
            );
        }
    }
}
