<?php

use App\Models\SiteMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('gambar situs bisa CRUD per tab dengan izin gallery.manage', function () {
    $dev = makeAdmin();
    Storage::fake('public');
    $img = UploadedFile::fake()->image('hero.jpg', 1600, 1200);
    $created = $this->actingAs($dev)->post('/dashboard/site-media', [
        'kind' => 'hero', 'description' => 'Caption tes', 'label' => 'Badge tes', 'image_file' => $img,
    ])->assertCreated()->json('data');
    expect($created['kind'])->toBe('hero');
    Storage::disk('public')->assertExists($created['image']);

    $this->actingAs($dev)->post('/dashboard/site-media', ['kind' => 'ngawur'])
        ->assertStatus(302)->assertSessionHasErrors('kind');

    $this->actingAs($dev)->putJson('/dashboard/site-media/'.$created['id'], [
        'kind' => 'hero', 'description' => 'Revisi', 'visible' => false,
    ])->assertOk();
    $this->actingAs($dev)->patchJson('/dashboard/site-media/'.$created['id'].'/move', ['direction' => 'up'])
        ->assertStatus(422);
    $this->actingAs($dev)->deleteJson('/dashboard/site-media/'.$created['id'])->assertOk();
    expect(SiteMedia::count())->toBe(0);
});

test('ganti gambar menghapus file storage lama, bukan public/images', function () {
    $dev = makeAdmin();
    Storage::fake('public');
    $old = SiteMedia::create(['kind' => 'gallery', 'title' => 'Lama', 'image' => 'site-media/lama.jpg', 'visible' => true]);
    Storage::disk('public')->put('site-media/lama.jpg', 'x');
    $img = UploadedFile::fake()->image('baru.jpg', 800, 500);
    $res = $this->actingAs($dev)->post('/dashboard/site-media/'.$old->id, [
        '_method' => 'PUT', 'kind' => 'gallery', 'title' => 'Lama', 'image_file' => $img,
    ])->assertOk()->json('data');
    Storage::disk('public')->assertMissing('site-media/lama.jpg');
    Storage::disk('public')->assertExists($res['image']);

    $legacy = SiteMedia::create(['kind' => 'gallery', 'title' => 'Bawaan', 'image' => 'images/activity/sounkard.jpeg', 'visible' => true]);
    $this->actingAs($dev)->deleteJson('/dashboard/site-media/'.$legacy->id)->assertOk();
});

test('tanpa gallery.manage hanya melihat', function () {
    $dev = makeAdmin();
    $viewer = makeAdmin([], ['dashboard.view', 'gallery.view']);
    $this->actingAs($viewer)->getJson('/dashboard/site-media?kind=hero')->assertOk();
    $this->actingAs($viewer)->postJson('/dashboard/site-media', ['kind' => 'hero'])->assertForbidden();
    $item = SiteMedia::create(['kind' => 'hero', 'description' => 'X', 'visible' => true]);
    $this->actingAs($viewer)->deleteJson('/dashboard/site-media/'.$item->id)->assertForbidden();
    expect(SiteMedia::find($item->id))->not->toBeNull();
});

test('galeri publik dari DB dengan tone kategori, fallback bila kosong', function () {
    Storage::fake('public');
    $this->get('/')->assertOk()->assertSee('Persiapan Live Streaming');
    $dev = makeAdmin();
    SiteMedia::create(['kind' => 'gallery', 'title' => 'Galeri DB Unik', 'category' => 'Programming', 'label' => 'Lab', 'description' => 'Deskripsi.', 'image' => 'images/activity/sounkard.jpeg', 'visible' => true]);
    $this->get('/')->assertSee('Galeri DB Unik');
});

test('hero dan sorotan publik dari DB', function () {
    Storage::fake('public');
    $dev = makeAdmin();
    SiteMedia::create(['kind' => 'hero', 'description' => 'Caption DB Unik', 'label' => 'Badge DB', 'image' => 'images/hero/mutta.jpeg', 'visible' => true]);
    SiteMedia::create(['kind' => 'spotlight', 'title' => 'Sorotan DB Unik', 'label' => 'Meta DB', 'image' => 'images/karya/karya-dg.jpg', 'visible' => true]);
    $this->get('/')->assertSee('Caption DB Unik')->assertSee('Sorotan DB Unik');
});
