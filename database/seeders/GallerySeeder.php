<?php

namespace Database\Seeders;

use App\Models\GalleryItem;
use Illuminate\Database\Seeder;

// Data dipindah dari array $gallery di welcome.blade.php.
class GallerySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['title' => 'Persiapan Live Streaming', 'category' => 'Programming', 'date_label' => 'Tech Lab', 'description' => 'Sesi belajar membangun interface web, struktur halaman, dan dasar deployment.', 'image' => 'images/activity/sounkard.jpeg', 'tone' => 'lime'],
            ['title' => 'Liputan Kegiatan Sekolah', 'category' => 'Jurnalistik', 'date_label' => 'Field Work', 'description' => 'Tim jurnalistik mengumpulkan fakta, melakukan wawancara, dan menyusun cerita.', 'image' => 'images/activity/journalism.jpg', 'tone' => 'cyan'],
            ['title' => 'Design Sprint', 'category' => 'Desain Grafis', 'date_label' => 'Creative Lab', 'description' => 'Eksplorasi poster, identitas visual, komposisi, dan sistem desain sederhana.', 'image' => 'images/activity/design-sprint.jpg', 'tone' => 'mint'],
            ['title' => 'Latihan Rutin', 'category' => 'Kolaborasi', 'date_label' => 'Administrator Smaga', 'description' => 'Satu proyek dikerjakan bersama: informasi, visual, dan teknologi menyatu.', 'image' => 'images/activity/collab.jpeg', 'tone' => 'blue'],
            ['title' => 'Documentation Day', 'category' => 'Jurnalistik', 'date_label' => 'Media Desk', 'description' => 'Latihan mengambil momen kegiatan dengan framing yang kuat dan natural.', 'image' => 'images/activity/documentation.jpg', 'tone' => 'cyan'],
            ['title' => 'UI/UX Practice', 'category' => 'Desain Grafis', 'date_label' => 'Creative Lab', 'description' => 'Menyusun wireframe dan prototype untuk kebutuhan digital sekolah.', 'image' => 'images/activity/uiux.jpg', 'tone' => 'mint'],
            ['title' => 'Build & Debug Night', 'category' => 'Programming', 'date_label' => 'Tech Lab', 'description' => 'Sesi fokus mengembangkan fitur, menguji bug, dan merapikan kode.', 'image' => 'images/activity/coding-night.jpg', 'tone' => 'lime'],
            ['title' => 'Pemilihan Ketua Umum', 'category' => 'Kolaborasi', 'date_label' => 'Pilketum', 'description' => 'Dokumentasi proses di balik karya: riset, produksi, review, dan publikasi.', 'image' => 'images/activity/pilketum.jpeg', 'tone' => 'blue'],
        ];

        foreach ($items as $i => $item) {
            GalleryItem::updateOrCreate(
                ['title' => $item['title']],
                $item + ['order' => $i, 'visible' => true]
            );
        }
    }
}
