<?php

namespace Database\Seeders;

use App\Models\ChairMessage;
use App\Models\VisionItem;
use Illuminate\Database\Seeder;

// Teks awal = teks yang tampil di situs saat ini (1 Visi, 1 Misi, 1 Pesan Ketua).
class VisionSeeder extends Seeder
{
    public function run(): void
    {
        VisionItem::firstOrCreate(
            ['type' => 'visi', 'headline' => 'Menjadi ruang tumbuh kreatif yang adaptif dan berdampak.'],
            [
                'body' => 'Membangun generasi yang mampu menyampaikan gagasan dengan jernih, menciptakan karya yang relevan, dan menggunakan teknologi untuk menjawab kebutuhan nyata di lingkungan sekolah.',
                'order' => 0,
                'visible' => true,
            ]
        );
        VisionItem::firstOrCreate(
            ['type' => 'misi', 'headline' => 'Belajar, berproses, lalu membagikan dampak.'],
            [
                'body' => 'Mengembangkan kemampuan jurnalistik, desain grafis, programming, dan dokumentasi melalui praktik; membiasakan kolaborasi lintas divisi; serta menjaga integritas dalam setiap karya.',
                'order' => 0,
                'visible' => true,
            ]
        );
        if (ChairMessage::count() === 0) {
            ChairMessage::create([
                'quote' => 'Administrator bukan hanya tentang siapa yang paling mahir. Ini tentang bagaimana kita bertumbuh bersama, berani mencoba, dan meninggalkan karya yang berarti bagi Smaga.',
                'name' => 'Muhammad Farras',
                'title' => 'Ketua Umum Administrator Smaga · Periode 2026/2027',
                'visible' => true,
            ]);
        }
    }
}
