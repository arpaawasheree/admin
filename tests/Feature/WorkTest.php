<?php

use App\Models\Work;
use App\Support\PublicImageUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('karya bisa CRUD dengan izin works.manage', function () {
    $dev = makeAdmin();
    $created = $this->actingAs($dev)->post('/dashboard/works', [
        'title' => 'Karya Baru', 'division' => 'programming',
    ])->assertCreated()->json('data');
    expect($created['slug'])->not->toBeEmpty();

    $this->actingAs($dev)->put('/dashboard/works/'.$created['id'], [
        'title' => 'Karya Revisi', 'division' => 'desain', 'year' => '2026',
    ])->assertOk()->assertJsonPath('data.title', 'Karya Revisi');

    $this->actingAs($dev)->getJson('/dashboard/works?q=Revisi')->assertOk();
    $this->actingAs($dev)->deleteJson('/dashboard/works/'.$created['id'])->assertOk();
    expect(Work::count())->toBe(0);
});

test('tag segera hadir mengikuti show_soon untuk karya programming tanpa demo atau repo', function () {
    $dev = makeAdmin();
    $work = $this->actingAs($dev)->post('/dashboard/works', [
        'title' => 'Karya Segera Tayang', 'division' => 'programming', 'show_soon' => false,
    ])->assertCreated()->json('data');
    expect($work['show_soon'])->toBeFalse();

    $this->get('/karya')->assertOk()
        ->assertSee('Karya Segera Tayang')
        ->assertDontSee('<span class="soon-note">Segera hadir</span>', false);

    $this->actingAs($dev)->putJson('/dashboard/works/'.$work['id'], [
        'title' => 'Karya Segera Tayang', 'division' => 'programming', 'show_soon' => true,
    ])->assertOk()->assertJsonPath('data.show_soon', true);

    $this->get('/karya')->assertOk()
        ->assertSee('<span class="soon-note">Segera hadir</span>', false);

    $this->actingAs($dev)->postJson('/dashboard/works', [
        'title' => 'Nilai Salah', 'division' => 'programming', 'show_soon' => 'bukan-boolean',
    ])->assertUnprocessable()->assertJsonValidationErrors('show_soon');
});

test('karya validasi divisi dan gambar', function () {
    Storage::fake('public');
    $dev = makeAdmin();
    $this->actingAs($dev)->post('/dashboard/works', [
        'title' => 'X', 'division' => 'ngawur',
    ])->assertStatus(302)->assertSessionHasErrors('division');

    $img = UploadedFile::fake()->image('karya.jpg', 800, 500);
    $res = $this->actingAs($dev)->post('/dashboard/works', [
        'title' => 'Bergambar', 'division' => 'jurnalistik', 'image_file' => $img,
    ])->assertCreated();
    Storage::disk('public')->assertExists($res->json('data.image'));
});

test('tautan karya menerima hanya URL dan path yang diizinkan', function () {
    $dev = makeAdmin();
    $this->actingAs($dev)->postJson('/dashboard/works', [
        'title' => 'Tautan Berbahaya',
        'division' => 'programming',
        'link' => 'javascript:alert(1)',
    ])->assertUnprocessable()->assertJsonValidationErrors('link');

    $response = $this->actingAs($dev)->postJson('/dashboard/works', [
        'title' => 'Tautan Aman',
        'division' => 'programming',
        'link' => '/karya',
        'demo' => 'https://example.com/demo',
    ])->assertCreated();
    expect($response->json('data.link'))->toBe('/karya')
        ->and($response->json('data.demo'))->toBe('https://example.com/demo');
});

test('unggahan gambar diberi nama acak dan diubah sesuai MIME terdeteksi', function () {
    Storage::fake('public');
    $fakeImage = UploadedFile::fake()->image('payload.png', 800, 500);
    $path = app(PublicImageUpload::class)->store(
        new UploadedFile($fakeImage->getPathname(), 'payload.php', 'image/png', UPLOAD_ERR_OK, true),
        'works'
    );
    expect($path)->toMatch('/^works\/[A-Za-z0-9]{40}\.png$/')
        ->and(getimagesizefromstring(Storage::disk('public')->get($path)))->not->toBeFalse();

    $dev = makeAdmin();
    $this->actingAs($dev)->postJson('/dashboard/works', [
        'title' => 'Gambar Terlalu Lebar',
        'division' => 'programming',
        'image_file' => UploadedFile::fake()->image('wide.jpg', 4097, 1),
    ])->assertUnprocessable()->assertJsonValidationErrors('image_file');
});

test('unggahan JPEG mengikuti orientasi EXIF dan menghapus metadatanya', function () {
    Storage::fake('public');
    $fakeImage = UploadedFile::fake()->image('oriented.jpg', 8, 4);
    $jpeg = file_get_contents($fakeImage->getPathname());
    $tiff = 'II'.pack('v', 42).pack('V', 8).pack('v', 1)
        .pack('vvV', 0x0112, 3, 1).pack('v', 6).pack('v', 0).pack('V', 0);
    $payload = "Exif\0\0".$tiff;
    $segment = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;
    file_put_contents($fakeImage->getPathname(), substr($jpeg, 0, 2).$segment.substr($jpeg, 2));
    $file = new UploadedFile($fakeImage->getPathname(), 'oriented.jpg', 'image/jpeg', UPLOAD_ERR_OK, true);

    $path = app(PublicImageUpload::class)->store($file, 'works');
    $storedImage = Storage::disk('public')->get($path);
    $size = getimagesizefromstring($storedImage);

    expect($size[0])->toBe(4)
        ->and($size[1])->toBe(8)
        ->and(array_key_exists('Orientation', exif_read_data(Storage::disk('public')->path($path)) ?: []))->toBeFalse();
});

test('zoom gambar karya tersimpan dan divalidasi', function () {
    $dev = makeAdmin();
    $w = $this->actingAs($dev)->post('/dashboard/works', [
        'title' => 'Karya Zoom', 'division' => 'programming',
        'focal_x' => 30, 'focal_y' => 70, 'focal_zoom' => 1.8,
    ])->assertCreated()->json('data');
    expect((float) $w['focal_zoom'])->toBe(1.8);

    $this->actingAs($dev)->postJson('/dashboard/works', [
        'title' => 'Zoom Salah', 'division' => 'desain', 'focal_zoom' => 4,
    ])->assertUnprocessable()->assertJsonValidationErrors('focal_zoom');
});

test('tanpa works.manage ditolak, viewer hanya baca', function () {
    $dev = makeAdmin();
    $w = $this->actingAs($dev)->post('/dashboard/works', [
        'title' => 'Satu', 'division' => 'desain',
    ])->assertCreated()->json('data');
    $viewer = makeAdmin([], ['dashboard.view', 'works.view']);
    $this->actingAs($viewer)->getJson('/dashboard/works')->assertOk();
    $this->actingAs($viewer)->postJson('/dashboard/works', ['title' => 'X', 'division' => 'desain'])->assertForbidden();
    $this->actingAs($viewer)->deleteJson('/dashboard/works/'.$w['id'])->assertForbidden();
});

test('halaman karya publik memakai fallback bila DB kosong', function () {
    Storage::fake('public');
    $this->get('/karya')->assertOk()->assertSee('Liputan Pekan Olahraga');
});

test('hapus karya menghilangkan dari halaman publik', function () {
    $dev = makeAdmin();
    $w = $this->actingAs($dev)->post('/dashboard/works', [
        'title' => 'Karya Hapus Saya', 'division' => 'desain',
    ])->assertCreated()->json('data');
    $this->get('/karya')->assertSee('Karya Hapus Saya');
    $this->actingAs($dev)->deleteJson('/dashboard/works/'.$w['id'])->assertOk();
    $this->get('/karya')->assertDontSee('Karya Hapus Saya');
});
