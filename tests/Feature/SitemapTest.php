<?php

use App\Models\Article;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('sitemap memuat halaman publik dan artikel terbit, tanpa draft atau terjadwal', function () {
    Setting::create(['key' => 'public_maintenance_enabled', 'value' => '0']);

    Article::create([
        'title' => 'Artikel Terbit',
        'slug' => 'artikel-terbit',
        'body' => '<p>Isi artikel.</p>',
        'status' => 'published',
        'category' => 'artikel',
        'published_at' => now()->subDay(),
    ]);

    Article::create([
        'title' => 'Artikel Draf',
        'slug' => 'artikel-draf',
        'body' => 'Belum untuk publik',
        'status' => 'draft',
        'category' => 'artikel',
    ]);

    Article::create([
        'title' => 'Artikel Terjadwal',
        'slug' => 'artikel-terjadwal',
        'body' => 'Akan datang',
        'status' => 'published',
        'category' => 'artikel',
        'published_at' => now()->addDay(),
    ]);

    $response = $this->get('/sitemap.xml');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('/visi-misi', false)
        ->assertSee('/anggota', false)
        ->assertSee('/karya', false)
        ->assertSee('/faq', false)
        ->assertSee('/pendaftaran', false)
        ->assertSee('/artikel/artikel-terbit', false)
        ->assertDontSee('/artikel/artikel-draf', false)
        ->assertDontSee('/artikel/artikel-terjadwal', false);
});

test('sitemap tetap 200 saat maintenance sementara halaman publik 503', function () {
    Setting::create(['key' => 'public_maintenance_enabled', 'value' => '1']);

    $this->get('/sitemap.xml')->assertOk();
    $this->get('/')->assertStatus(503);
    $this->get('/karya')->assertStatus(503);
});
