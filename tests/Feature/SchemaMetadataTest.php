<?php

use App\Models\Article;
use App\Models\Member;
use App\Models\SiteMedia;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

/**
 * Regresi bug 7 Desember 2026:
 * database produksi yang dipulihkan dari dump lama tidak punya kolom metadata
 * media (image_alt, focal_x, focal_y, focal_zoom), sehingga simpan data dari
 * dashboard gagal dengan "Unknown column 'image_alt'".
 */
test('kolom metadata media selalu ada di skema', function () {
    foreach (['site_media', 'works', 'members', 'articles'] as $table) {
        expect(Schema::hasColumn($table, 'image_alt'))->toBeTrue("{$table}.image_alt hilang");
        expect(Schema::hasColumn($table, 'focal_x'))->toBeTrue("{$table}.focal_x hilang");
        expect(Schema::hasColumn($table, 'focal_y'))->toBeTrue("{$table}.focal_y hilang");
    }

    expect(Schema::hasColumn('works', 'focal_zoom'))->toBeTrue('works.focal_zoom hilang');
});

test('simpan anggota, karya, artikel, dan media situs menerima metadata fokus', function () {
    $dev = makeAdmin();

    $this->actingAs($dev)->postJson('/dashboard/members', [
        'name' => 'Anggota Metadata', 'division' => 'Programming', 'role' => 'Anggota',
        'image_alt' => 'Foto anggota', 'focal_x' => 40, 'focal_y' => 60,
    ])->assertCreated()->assertJsonPath('data.image_alt', 'Foto anggota');

    $this->actingAs($dev)->postJson('/dashboard/works', [
        'title' => 'Karya Metadata', 'division' => 'programming',
        'image_alt' => 'Alt karya', 'focal_x' => 35, 'focal_y' => 65, 'focal_zoom' => 1.5,
    ])->assertCreated()->assertJsonPath('data.focal_zoom', 1.5);

    $this->actingAs($dev)->postJson('/dashboard/articles', [
        'title' => 'Artikel Metadata', 'body' => '<p>Isi</p>', 'status' => 'draft',
        'image_alt' => 'Alt artikel', 'focal_x' => 45, 'focal_y' => 55,
    ])->assertCreated()->assertJsonPath('data.image_alt', 'Alt artikel');

    SiteMedia::create([
        'kind' => 'gallery', 'title' => 'Media Metadata', 'visible' => true,
        'image_alt' => 'Alt media', 'focal_x' => 30, 'focal_y' => 70,
    ]);

    expect(Member::where('image_alt', 'Foto anggota')->exists())->toBeTrue();
    expect(Work::where('focal_zoom', 1.5)->exists())->toBeTrue();
    expect(Article::where('image_alt', 'Alt artikel')->exists())->toBeTrue();
    expect(SiteMedia::where('image_alt', 'Alt media')->exists())->toBeTrue();
});
