<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            LevelAccessSeeder::class,
            ContentSeeder::class,
            MemberSeeder::class,
            WorkSeeder::class,
            GallerySeeder::class,
            VisionSeeder::class,
            SiteMediaSeeder::class,
            RecruitmentSeeder::class,
        ]);
    }
}
