<?php

use App\Models\Article;
use App\Models\Setting;
use App\Services\ArticleHtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('artikel dapat dibuat, diunggah gambarnya, dan konten rich text disanitasi', function () {
    $developer = makeAdmin();
    Storage::fake('public');

    $response = $this->actingAs($developer)->postJson('/dashboard/articles', [
        'title' => 'Cerita Kegiatan',
        'excerpt' => 'Ringkasan artikel.',
        'body' => '<p>Isi <strong>tebal</strong></p><script>alert(1)</script><img src="javascript:alert(1)" onerror="alert(1)">',
        'category' => 'artikel',
        'status' => 'published',
        'image_alt' => 'Foto kegiatan',
        'focal_x' => 35,
        'focal_y' => 62,
        'image_file' => UploadedFile::fake()->image('artikel.jpg', 1200, 800),
    ])->assertCreated()
        ->assertJsonPath('data.slug', 'cerita-kegiatan')
        ->assertJsonPath('data.image_alt', 'Foto kegiatan')
        ->assertJsonPath('data.focal_x', 35)
        ->assertJsonPath('data.focal_y', 62);

    $article = Article::firstOrFail();
    Storage::disk('public')->assertExists($article->featured_image);
    expect($article->body)
        ->toContain('<strong>tebal</strong>')
        ->not->toContain('<script')
        ->not->toContain('onerror')
        ->not->toContain('javascript:');

    $this->actingAs($developer)->putJson('/dashboard/articles/'.$article->id, [
        'title' => 'Cerita Revisi',
        'excerpt' => 'Ringkasan revisi.',
        'body' => '<p>Isi baru.</p>',
        'category' => 'artikel',
        'status' => 'draft',
        'image_alt' => 'Deskripsi baru',
        'focal_x' => 100,
        'focal_y' => 0,
    ])->assertOk()->assertJsonPath('data.slug', 'cerita-revisi');

    expect($article->fresh()->status)->toBe('draft')
        ->and($article->fresh()->image_alt)->toBe('Deskripsi baru')
        ->and($article->fresh()->published_at)->toBeNull();

    $this->actingAs($developer)->deleteJson('/dashboard/articles/'.$article->id)->assertOk();
    expect(Article::count())->toBe(0);
    Storage::disk('public')->assertMissing($article->featured_image);
});

test('sanitizer link artikel hanya mempertahankan URL yang diizinkan dan melindungi tab baru', function () {
    $html = app(ArticleHtmlSanitizer::class)->sanitize(
        '<a href="javascript:alert(1)">buruk</a><a href="mailto:user@example.test">email</a><a href="https://example.test" target="_blank">aman</a>'
    );

    expect($html)->not->toContain('javascript:')
        ->and($html)->toContain('href="mailto:user@example.test"')
        ->and($html)->toContain('href="https://example.test"')
        ->and($html)->toContain('rel="noopener noreferrer"');
});

test('izin artikel membatasi endpoint dashboard dan validasi gambar serta fokus', function () {
    $developer = makeAdmin();
    $viewer = makeAdmin([], ['dashboard.view', 'articles.view']);

    $this->actingAs($viewer)->getJson('/dashboard/articles')->assertOk();
    $this->actingAs($viewer)->postJson('/dashboard/articles', [
        'title' => 'Tidak boleh',
        'status' => 'draft',
    ])->assertForbidden();

    $this->actingAs($developer)->postJson('/dashboard/articles', [
        'title' => 'Invalid',
        'status' => 'draft',
        'focal_x' => 101,
        'focal_y' => -1,
        'image_file' => UploadedFile::fake()->create('not-an-image.pdf', 12, 'application/pdf'),
    ])->assertUnprocessable()->assertJsonValidationErrors(['focal_x', 'focal_y', 'image_file']);

    $this->actingAs($viewer)->get('/dashboard/media-compressor')->assertForbidden();
});

test('hanya artikel terbit yang terjadwal tampil di halaman indeks dan detail publik', function () {
    Article::create([
        'title' => 'Artikel Terbit',
        'slug' => 'artikel-terbit',
        'body' => '<p>Aman <strong>terformat</strong></p><h2>Bagian Pertama</h2><p>Isi bagian pertama.</p><h3>Rincian</h3><p>Rincian isi.</p><script>document.body.innerHTML = 1</script><a href="javascript:alert(1)" onclick="alert(1)">tautan</a>',
        'status' => 'published',
        'category' => 'artikel',
    ]);
    Article::create([
        'title' => 'Artikel Pendamping',
        'slug' => 'artikel-pendamping',
        'body' => '<p>Artikel lain untuk uji terkait.</p>',
        'status' => 'published',
        'category' => 'artikel',
        'published_at' => now()->subDay(),
    ]);
    Article::create([
        'title' => 'Artikel Draf Rahasia',
        'slug' => 'artikel-draf',
        'body' => 'Belum untuk publik',
        'status' => 'draft',
    ]);
    Article::create([
        'title' => 'Artikel Terjadwal',
        'slug' => 'artikel-terjadwal',
        'body' => 'Akan datang',
        'status' => 'published',
        'published_at' => now()->addDay(),
    ]);

    $this->get('/artikel')->assertRedirect('/karya?filter=artikel');

    $this->get('/karya?filter=artikel')->assertOk()
        ->assertSee('Artikel Terbit')
        ->assertSee('data-portfolio-filter="artikel"', false)
        ->assertSee('class="article-project-visual', false)
        ->assertSee('images/karya/karya-jn.jpg')
        ->assertSee('Baca artikel')
        ->assertSee('id="articleSkeleton"', false)
        ->assertSee('class="article-skel"', false)
        ->assertDontSee('Artikel Draf Rahasia')
        ->assertDontSee('Artikel Terjadwal');

    $this->get('/artikel/artikel-terbit')->assertOk()
        ->assertSee('class="article-frame"', false)
        ->assertSee('class="hero-img"', false)
        ->assertSee('fetchpriority="high"', false)
        ->assertSee('id="articleSkeleton"', false)
        ->assertSee('<strong>terformat</strong>', false)
        ->assertSee('Daftar isi')
        ->assertSee('Artikel terkait')
        ->assertDontSee('document.body.innerHTML', false)
        ->assertDontSee('onclick', false)
        ->assertDontSee('javascript:', false);
    $this->get('/artikel/artikel-draf')->assertNotFound();
    $this->get('/artikel/artikel-terjadwal')->assertNotFound();
});

test('copy blocks hanya dapat diperbarui oleh pengelola pengaturan dan melalui key yang diizinkan', function () {
    $developer = makeAdmin();
    $viewer = makeAdmin([], ['dashboard.view', 'settings.manage']);

    $this->actingAs($viewer)->getJson('/dashboard/website-text')->assertOk()
        ->assertJsonPath('data.0.key', 'website_copy.home.hero.eyebrow')
        ->assertJsonFragment(['key' => 'website_copy.home.divisions.jurnalistik.tagline'])
        ->assertJsonFragment(['key' => 'website_copy.home.stats.members.label'])
        ->assertJsonFragment(['key' => 'website_copy.home.social.instagram'])
        ->assertJsonPath('data.0.value', 'Jurnalistik × Desain Grafis × Programming');
    $this->actingAs($viewer)->putJson('/dashboard/website-text', [
        'blocks' => [
            ['key' => 'website_copy.home.hero.title', 'value' => 'Judul pilihan editor'],
        ],
    ])->assertOk();
    expect(Setting::where('key', 'website_copy.home.hero.title')->value('value'))->toBe('Judul pilihan editor');
    $this->get('/')->assertOk()->assertSee('Judul pilihan editor');

    $this->actingAs($developer)->putJson('/dashboard/website-text', [
        'blocks' => [
            ['key' => 'database.password', 'value' => 'tidak boleh'],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors('blocks.0.key');

    $withoutSettings = makeAdmin([], ['dashboard.view']);
    $this->actingAs($withoutSettings)->get('/dashboard/website-text')->assertForbidden();
});

test('studio artikel memakai HugeRTE dan menampilkan instruksi impor Google Docs', function () {
    $editor = makeAdmin([], ['dashboard.view', 'articles.view', 'articles.manage']);

    $this->actingAs($editor)->get('/dashboard/articles/create')
        ->assertOk()
        ->assertSee('hugerte@1.0.15')
        ->assertSee('Impor dari Microsoft Word / Google Docs')
        ->assertSee('images_upload_handler', false)
        ->assertSee('id="articleBody"', false);

    $this->actingAs($editor)->get('/dashboard/articles')
        ->assertOk()
        ->assertSee('Daftar artikel')
        ->assertSee('+ Artikel Baru');
});

test('upload gambar editor mengembalikan path relatif dan src gambar dipertahankan setelah disimpan', function () {
    $editor = makeAdmin([], ['dashboard.view', 'articles.view', 'articles.manage']);
    Storage::fake('public');

    $upload = $this->actingAs($editor)->postJson('/dashboard/articles/image-upload', [
        'image_file' => UploadedFile::fake()->image('isi.jpg', 600, 400),
    ])->assertOk();

    $location = (string) $upload->json('location');
    expect($location)
        ->toStartWith('/storage/article-images/')
        ->not->toContain('http');
    Storage::disk('public')->assertExists(substr($location, strlen('/storage/')));

    $absolute = url($location);
    $body = '<p>Paragraf dengan gambar.</p>'
        .'<img src="'.$location.'" alt="Gambar relatif">'
        .'<img src="'.$absolute.'" alt="Gambar absolut">'
        .'<img src="https://evil.test/storage/luar.jpg" alt="Luar">'
        .'<img src="javascript:alert(1)" alt="Jahat">';

    $created = $this->actingAs($editor)->postJson('/dashboard/articles', [
        'title' => 'Artikel Bergambar',
        'body' => $body,
        'status' => 'draft',
        'category' => 'artikel',
    ])->assertCreated();

    $article = Article::firstOrFail();
    expect(substr_count($article->body, 'src="'.$location.'"'))->toBe(2)
        ->and($article->body)->toContain('alt="Gambar relatif"')
        ->and($article->body)->toContain('alt="Gambar absolut"')
        ->and($article->body)->not->toContain('evil.test')
        ->and($article->body)->not->toContain('javascript:');

    $updatedBody = '<img src="'.e($absolute).'" alt="Gambar pembaruan">';
    $this->actingAs($editor)->putJson('/dashboard/articles/'.$article->id, [
        'title' => 'Artikel Bergambar',
        'body' => $updatedBody,
        'status' => 'draft',
        'category' => 'artikel',
    ])->assertOk();

    expect($article->fresh()->body)
        ->toContain('src="'.$location.'"')
        ->toContain('alt="Gambar pembaruan"');
    expect($created->json('data.id'))->toBe($article->id);
});

test('panel penulis artikel baru langsung menampilkan nama akun yang login', function () {
    $editor = makeAdmin([], ['dashboard.view', 'articles.view', 'articles.manage']);
    $editor->update(['name' => 'Nadia Editor']);

    $this->actingAs($editor)->get('/dashboard/articles/create')
        ->assertOk()
        ->assertSee('Penulis: Nadia Editor')
        ->assertSee('"name":"Nadia Editor"', false);

    $this->actingAs($editor)->postJson('/dashboard/articles', [
        'title' => 'Cerita Penulis Baru',
        'status' => 'draft',
        'category' => 'artikel',
    ])->assertCreated()
        ->assertJsonPath('data.user.id', $editor->id)
        ->assertJsonPath('data.user.name', 'Nadia Editor');
});

test('Ctrl+S menyimpan sesuai status dan pratinjau artikel disanitasi', function () {
    $editor = makeAdmin([], ['dashboard.view', 'articles.view', 'articles.manage']);

    $this->actingAs($editor)->get('/dashboard/articles/create')
        ->assertOk()
        ->assertSee('Ctrl+S')
        ->assertSee('saveCurrent', false)
        ->assertSee("article?.status === 'published' ? 'published' : 'draft'", false)
        ->assertSee('sanitizePreviewBody', false)
        ->assertSee('sanitizePreviewBody(rawBody)', false)
        ->assertSee('Content-Security-Policy', false)
        ->assertSee('default-src', false)
        ->assertSee('PREVIEW_DROP_TAGS', false);

    $body = app(ArticleHtmlSanitizer::class)->sanitize(
        '<p onclick="alert(1)">Aman</p><script>alert(1)</script><iframe src="https://example.test"></iframe><img src="/storage/article-images/a.jpg" onerror="alert(1)" alt="Gambar">'
    );
    expect($body)
        ->toContain('<p>Aman</p>')
        ->toContain('src="/storage/article-images/a.jpg"')
        ->not->toContain('<script')
        ->not->toContain('onclick')
        ->not->toContain('onerror')
        ->not->toContain('<iframe');
});

test('kontrol fokus dan deskripsi gambar tersimpan untuk gambar situs, karya, dan anggota', function () {
    $developer = makeAdmin();

    $siteMedia = $this->actingAs($developer)->postJson('/dashboard/site-media', [
        'kind' => 'hero',
        'description' => 'Caption',
        'image_alt' => 'Pemandangan kegiatan',
        'focal_x' => 23,
        'focal_y' => 74,
        'image_file' => UploadedFile::fake()->image('hero.jpg'),
    ])->assertCreated()->json('data');
    expect($siteMedia['image_alt'])->toBe('Pemandangan kegiatan')
        ->and((float) $siteMedia['focal_x'])->toBe(23.0)
        ->and((float) $siteMedia['focal_y'])->toBe(74.0);

    $work = $this->actingAs($developer)->postJson('/dashboard/works', [
        'title' => 'Karya dengan fokus',
        'division' => 'desain',
        'image_alt' => 'Poster acara',
        'focal_x' => 16,
        'focal_y' => 81,
    ])->assertCreated()->json('data');
    expect($work['image_alt'])->toBe('Poster acara')
        ->and((float) $work['focal_x'])->toBe(16.0)
        ->and((float) $work['focal_y'])->toBe(81.0);

    $member = $this->actingAs($developer)->postJson('/dashboard/members', [
        'name' => 'Anggota Tes',
        'division' => 'Jurnalistik',
        'role' => 'Anggota',
        'image_alt' => 'Potret anggota',
        'focal_x' => 49,
        'focal_y' => 34,
    ])->assertCreated()->json('data');
    expect($member['image_alt'])->toBe('Potret anggota')
        ->and((float) $member['focal_x'])->toBe(49.0)
        ->and((float) $member['focal_y'])->toBe(34.0);
});

test('unggah gambar editor dan impor dokumen tetap memerlukan izin artikel', function () {
    $viewer = makeAdmin([], ['dashboard.view', 'articles.view']);
    $this->actingAs($viewer)->postJson('/dashboard/articles/image-upload', [
        'image_file' => UploadedFile::fake()->image('inline.jpg'),
    ])->assertForbidden();
    $this->actingAs($viewer)->postJson('/dashboard/articles/import-docx', [])->assertForbidden();

    $editor = makeAdmin([], ['dashboard.view', 'articles.view', 'articles.manage']);
    $this->actingAs($editor)->postJson('/dashboard/articles/import-docx', [
        'document' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
    ])->assertUnprocessable()->assertJsonValidationErrors('document');

    $this->get('/artikel')->assertRedirect('/karya?filter=artikel');
});

test('dashboard kompresor tersedia untuk pengelola galeri tanpa mengunggah media', function () {
    $viewer = makeAdmin([], ['dashboard.view', 'gallery.view']);

    $this->actingAs($viewer)->get('/dashboard/media-compressor')
        ->assertOk()
        ->assertSee('Kompres gambar')
        ->assertSee('Kompres video')
        ->assertSee('Penjernih gambar')
        ->assertSee('Penjernih video')
        ->assertSee('Berkas asli tidak diunggah atau ditimpa');
});
