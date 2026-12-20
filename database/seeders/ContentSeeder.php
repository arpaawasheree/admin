<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\HeroPhoto;
use App\Models\Setting;
use App\Models\Social;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'site_name' => 'Administrator Smaga',
            'recruitment_status' => 'closed',
            'recruitment_opens' => '',
            'recruitment_deadline' => '',
            'recruitment_link' => '#',
            'recruitment_steps' => json_encode([]),
        ];
        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $socials = [
            ['label' => 'Instagram', 'url' => 'https://www.instagram.com/adminsmaga/', 'icon' => 'instagram', 'order' => 0, 'visible' => true],
            ['label' => 'TikTok', 'url' => 'https://www.tiktok.com/@administratorsmaga', 'icon' => 'tiktok', 'order' => 1, 'visible' => true],
            ['label' => 'WhatsApp', 'url' => 'https://wa.me/6285869021765', 'icon' => 'whatsapp', 'order' => 2, 'visible' => true],
            ['label' => 'GitHub', 'url' => 'https://github.com/arpaawasheree/Administrator-17-Programming', 'icon' => 'github', 'order' => 3, 'visible' => true],
        ];
        foreach ($socials as $s) {
            Social::updateOrCreate(['label' => $s['label']], $s);
        }

        $faqs = [
            ['q' => 'Apa itu Administrator Smaga?', 'a' => 'Administrator Smaga adalah ruang kolaborasi siswa untuk jurnalistik, desain grafis, programming, dokumentasi, dan kolaborasi kreatif.'],
            ['q' => 'Apakah harus sudah punya pengalaman?', 'a' => 'Tidak. Yang paling penting adalah rasa ingin belajar, mau bekerja dalam tim, dan berani mencoba hal baru.'],
            ['q' => 'Bagaimana cara bergabung?', 'a' => 'Hubungi pengurus Administrator. Informasi open recruitment akan diumumkan melalui kanal resmi sekolah.'],
            ['q' => 'Apakah aspirasi saya akan diketahui orang lain?', 'a' => 'Tidak. Form aspirasi ini dirancang tanpa meminta nama, email, atau identitas lain sehingga pesan dapat disampaikan secara anonim.'],
            ['q' => 'Divisi apa saja yang ada di Administrator?', 'a' => 'Ada tiga divisi: Jurnalistik, Desain Grafis, dan Programming. Ketiganya sering berkolaborasi dalam satu proyek bersama.'],
            ['q' => 'Apakah boleh ikut lebih dari satu divisi?', 'a' => 'Boleh, selama bisa membagi waktu dan komitmen. Banyak proyek justru membutuhkan kemampuan lintas divisi.'],
            ['q' => 'Kapan open recruitment dibuka?', 'a' => 'Open recruitment dibuka setiap awal periode kepengurusan dan diumumkan melalui kanal resmi sekolah serta pengurus.'],
            ['q' => 'Apakah ada biaya pendaftaran?', 'a' => 'Tidak ada. Seluruh kegiatan pembinaan di Administrator bersifat gratis bagi anggota.'],
        ];
        foreach ($faqs as $i => $faq) {
            Faq::updateOrCreate(['q' => $faq['q']], $faq + ['order' => $i, 'visible' => true]);
        }

        $photos = [
            ['src' => 'images/hero/mutta.jpeg', 'caption' => 'Foto bersama Angkatan 17', 'badge' => 'Angkatan 17', 'order' => 0, 'visible' => true],
            ['src' => 'images/hero/foto-bersama-2.jpg', 'caption' => 'Foto bersama Angkatan 18', 'badge' => 'Angkatan 18', 'order' => 1, 'visible' => true],
            ['src' => 'images/hero/foto-bersama-3.jpg', 'caption' => 'Foto bersama Angkatan 17 & 18', 'badge' => 'Angkatan 17 & 18', 'order' => 2, 'visible' => true],
        ];
        foreach ($photos as $p) {
            HeroPhoto::updateOrCreate(['src' => $p['src']], $p);
        }
    }
}
