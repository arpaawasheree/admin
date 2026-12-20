<?php

namespace Database\Seeders;

use App\Models\RecruitmentQuestion;
use App\Models\Setting;
use Illuminate\Database\Seeder;

// Pertanyaan awal + status default TUTUP. Idempotent: hanya mengisi bila kosong.
class RecruitmentSeeder extends Seeder
{
    public function run(): void
    {
        Setting::firstOrCreate(['key' => 'recruitment_open'], ['value' => '0']);
        Setting::firstOrCreate(['key' => 'recruitment_starts_at'], ['value' => null]);
        Setting::firstOrCreate(['key' => 'recruitment_ends_at'], ['value' => null]);

        if (RecruitmentQuestion::count() > 0) {
            return;
        }
        $rows = [
            ['label' => 'Nama', 'type' => 'text', 'required' => true, 'max_length' => 120],
            ['label' => 'Kelas', 'type' => 'text', 'required' => true, 'max_length' => 20],
            ['label' => 'Divisi yang ingin dipilih', 'type' => 'select', 'options' => ['Jurnalistik', 'Desain Grafis', 'Programming'], 'required' => true],
            ['label' => 'Pengalaman dan prestasi', 'type' => 'textarea', 'max_length' => 1000],
            ['label' => 'Modal peralatan yang dapat membantu pekerjaan', 'type' => 'textarea', 'max_length' => 1000],
            ['label' => 'Alasan memilih Administrator', 'type' => 'textarea', 'required' => true, 'max_length' => 1000],
            ['label' => 'Motto hidup', 'type' => 'text', 'max_length' => 200],
        ];
        foreach ($rows as $i => $r) {
            RecruitmentQuestion::create($r + ['order' => $i, 'is_active' => true]);
        }
    }
}
