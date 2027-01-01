<?php

use App\Models\Article;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\Work;
use App\Support\PublicImageDerivative;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function makePublicSiteAdmin(array $permissions = ['dashboard.view', 'settings.manage']): User
{
    $role = Role::create(['name' => 'Public maintenance test '.Str::random(6)]);
    $permissionIds = [];
    foreach ($permissions as $permission) {
        $permissionIds[] = Permission::firstOrCreate(['name' => $permission])->id;
    }
    $role->permissions()->sync($permissionIds);

    return User::create([
        'username' => 'public.'.Str::lower(Str::random(8)),
        'name' => 'Public maintenance test',
        'email' => 'public.'.Str::lower(Str::random(8)).'@smaga.local',
        'password' => Hash::make(Str::random(32)),
        'role_id' => $role->id,
        'is_active' => true,
        'status' => 'active',
    ]);
}

beforeEach(function () {
    Storage::fake('public');
});

test('public navigation and carousel controls are rendered accessibly', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('href="/artikel"', false)
        ->assertSee('id="heroPrev"', false)
        ->assertSee('id="heroNext"', false)
        ->assertSee('id="heroPause"', false)
        ->assertSee('id="galPrev"', false)
        ->assertSee('id="galNext"', false)
        ->assertSee('class="lightbox-description"', false)
        ->assertSee('btn-closed', false);

    $this->get('/anggota')->assertOk()->assertDontSee('href="/artikel"', false);
});

test('loading screen awal tersedia di semua halaman publik dan transisi antar-menu memakai piksel', function () {
    $response = $this->get('/');
    $response->assertOk()
        ->assertSee('id="homeLoader"', false)
        ->assertSee('images/gemini-svg.svg', false)
        ->assertSee('Sprite-0001%20%281%29.gif', false)
        ->assertSee('role="progressbar"', false)
        ->assertSee('role="dialog"', false)
        ->assertSee('data-loader-caption', false)
        ->assertSee('Memuat aset website', false)
        ->assertSee('home-loader-pending', false)
        ->assertSee('id="smagaPixelTransition"', false)
        ->assertSee('smagaPixelHandoff', false)
        ->assertSee('__smagaPixelEngine', false)
        ->assertSee('__smagaSiteLoader', false)
        // Tanpa penanda sesi: loading awal muncul saat masuk, transisi menu memakai overlay piksel.
        ->assertDontSee('smaga_home_loader_seen', false)
        ->assertDontSee('home-wipe-out', false)
        ->assertDontSee('smagaWipe', false)
        ->assertDontSee('is-wipe', false);

    // Halaman menu lain juga bisa menjadi pintu masuk pertama dan memakai gate + piksel yang sama.
    $this->get('/karya')
        ->assertOk()
        ->assertSee('id="homeLoader"', false)
        ->assertSee('data-loader-page="works"', false)
        ->assertSee('id="smagaPixelTransition"', false)
        ->assertSee('smaga-pixel-prepaint', false)
        ->assertSee('__smagaSiteLoader', false)
        ->assertSee('back_forward', false)
        ->assertDontSee('home-wipe-out', false);

    $this->get('/visi-misi')
        ->assertOk()
        ->assertSee('id="homeLoader"', false)
        ->assertSee('data-loader-page="vision"', false)
        ->assertSee('back_forward', false);

    expect(is_file(public_path('images/gemini-svg.svg')))->toBeTrue()
        ->and(is_file(public_path('images/Sprite-0001 (1).gif')))->toBeTrue();
});

test('transisi piksel memakai logo utuh bersama dan durasi tetap', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('smagaPixelHandoffLogoTemplate', false)
        ->assertSee('class="home-loader__logo"', false)
        ->assertSee('class="pixel-transition__logo-image"', false)
        ->assertSee('closeMs: 1000', false)
        ->assertSee('logoHoldMinMs: 350', false)
        ->assertSee('logoHoldMaxMs: 1500', false)
        ->assertSee('logoRiseDelayMs: 0', false)
        ->assertSee('openMs: 1000', false)
        ->assertSee('smagaPixelLogoFade', false)
        ->assertSee('smagaPixelLogoRise', false)
        ->assertSee('state.logoRiseStartedAt + CONFIG.timing.logoRiseDelayMs + CONFIG.reveal.durationMs', false)
        ->assertSee('overlay.classList.add(\'is-logo-rising\')', false)
        ->assertSee('class="pixel-transition__contours"', false)
        ->assertSee('--smaga-open-duration', false)
        ->assertSee('--smaga-rise-ease', false)
        ->assertSee('navyRects.forEach', false)
        ->assertSee('ctx.clip()', false)
        ->assertSee('Math.max(width / contours.naturalWidth, height / contours.naturalHeight)', false)
        ->assertSee('portrait ? 0.52 : 0.58', false)
        ->assertDontSee('contourCtx.drawImage(contours, 0, 0, contourCanvas.width, contourCanvas.height)', false)
        ->assertSee('minCssPx: 56', false)
        ->assertSee('frontNoise: 0.15', false)
        ->assertDontSee('pt-logo__text-sma3', false)
        ->assertDontSee('inset(44.5% 40% 32% 5%)', false);
});

test('maintenance memblokir halaman publik tetapi dashboard tetap dapat mengaturnya', function () {
    Setting::create(['key' => 'public_maintenance_enabled', 'value' => '0']);
    $administrator = makePublicSiteAdmin();

    $this->get('/login')->assertOk();
    $this->actingAs($administrator)->get('/dashboard/settings-page')
        ->assertOk()
        ->assertSee('public_maintenance_enabled')
        ->assertSee('Aktifkan maintenance');
    $this->actingAs($administrator)->putJson('/dashboard/settings', [
        'settings' => [
            ['key' => 'public_maintenance_enabled', 'value' => '1'],
        ],
    ])->assertOk();
    $this->assertDatabaseHas('settings', [
        'key' => 'public_maintenance_enabled',
        'value' => '1',
    ]);

    foreach (['/', '/visi-misi', '/anggota', '/faq', '/karya', '/pendaftaran', '/artikel', '/artikel/slug-tidak-ada'] as $path) {
        $this->get($path)->assertStatus(503)->assertSee('Sedang dalam proses pemeliharaan');
    }
    $this->postJson('/aspirasi', ['message' => 'Pesan aspirasi selama maintenance'])->assertStatus(503);

    $this->actingAs($administrator)->get('/dashboard')->assertOk();

    $this->actingAs($administrator)->putJson('/dashboard/settings', [
        'settings' => [
            ['key' => 'public_maintenance_enabled', 'value' => '0'],
        ],
    ])->assertOk();

    $this->assertDatabaseHas('settings', [
        'key' => 'public_maintenance_enabled',
        'value' => '0',
    ]);
    $this->get('/')->assertOk();
});

test('pengguna tanpa izin pengaturan tidak dapat menonaktifkan maintenance', function () {
    Setting::create(['key' => 'public_maintenance_enabled', 'value' => '1']);
    $viewer = makePublicSiteAdmin(['dashboard.view']);

    $this->actingAs($viewer)->putJson('/dashboard/settings', [
        'settings' => [
            ['key' => 'public_maintenance_enabled', 'value' => '0'],
        ],
    ])->assertForbidden();

    $this->assertDatabaseHas('settings', [
        'key' => 'public_maintenance_enabled',
        'value' => '1',
    ]);
    $this->get('/')->assertStatus(503);
});

test('featured work opens from its full card and keeps preview metadata available', function () {
    $this->get('/karya')
        ->assertOk()
        ->assertSee('data-portfolio-kind="work"', false)
        ->assertSee('class="portfolio-project glass reveal is-featured"', false)
        ->assertSee('class="project-visual', false)
        ->assertSee('data-project-index="01"', false)
        ->assertSee('data-label=', false)
        ->assertSee('id="projectPreviewEyebrow"', false)
        ->assertSee('id="portfolioSort"', false)
        ->assertSee('<option value="date-desc"', false)
        ->assertSee('<option value="date-asc"', false)
        ->assertSee('<option value="title-asc"', false)
        ->assertSee('<option value="title-desc"', false)
        ->assertDontSee('class="portfolio-open"', false);
});

test('public website copy settings render as escaped plain text with defaults available', function () {
    Setting::create([
        'key' => 'website_copy.home.hero.title',
        'value' => '<script>alert("unsafe")</script>Editable title',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(&quot;unsafe&quot;)&lt;/script&gt;Editable title', false)
        ->assertDontSee('<script>alert("unsafe")</script>Editable title', false);
});

test('dashboard copy settings are connected to homepage statistics, divisions, and social labels', function () {
    Setting::create([
        'key' => 'website_copy.home.stats.members.label',
        'value' => 'Kru aktif',
    ]);
    Setting::create([
        'key' => 'website_copy.home.divisions.jurnalistik.tagline',
        'value' => 'Cerita sekolah dari sudut pandang siswa.',
    ]);
    Setting::create([
        'key' => 'website_copy.home.divisions.jurnalistik.focus',
        'value' => 'Liputan, Wawancara',
    ]);
    Setting::create([
        'key' => 'website_copy.home.social.title',
        'value' => 'Ikuti kami',
    ]);
    Setting::create([
        'key' => 'website_copy.home.social.instagram',
        'value' => 'Instagram resmi',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Kru aktif')
        ->assertSee('Cerita sekolah dari sudut pandang siswa.')
        ->assertSee('Liputan')
        ->assertSee('Ikuti kami')
        ->assertSee('Instagram resmi');
});

test('members appear in leadership order and regular division groups', function () {
    $members = [
        ['Secretary', 'Secretary first by insert order', 'Programming'],
        ['Chairman', 'Chairman first', 'Journalism'],
        ['Deputy', 'Deputy second', 'Programming'],
        ['Treasurer', 'Treasurer third', 'Graphic Design'],
        ['Member design', 'Member design', 'Graphic Design'],
        ['Member programming', 'Member programming', 'Programming'],
        ['Member journalism', 'Member journalism', 'Journalism'],
    ];

    foreach ($members as [$role, $name, $division]) {
        Member::create([
            'name' => $name,
            'role' => $role,
            'division' => $division,
            'order' => 0,
            'visible' => true,
        ]);
    }

    $html = $this->get('/anggota')->assertOk()->getContent();
    $names = [
        'Chairman first',
        'Deputy second',
        'Treasurer third',
        'Secretary first by insert order',
        'Member journalism',
        'Member programming',
        'Member design',
    ];
    $positions = array_map(fn ($name) => strpos($html, 'data-member-name="'.$name.'"'), $names);
    $sortedPositions = $positions;
    sort($sortedPositions);

    expect($positions)->toBe($sortedPositions);
});

test('XSS tersimpan di-escape pada halaman publik dan respons JSON dashboard', function () {
    $payload = 'Payload "><script>alert(1)</script>';
    Member::create([
        'name' => $payload,
        'role' => 'Anggota',
        'division' => 'Programming',
        'visible' => true,
    ]);

    $publicHtml = $this->get('/anggota')->assertOk()->content();

    expect($publicHtml)
        ->toContain('&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script>alert(1)</script>');

    $administrator = makePublicSiteAdmin(['dashboard.view', 'members.view']);
    $dashboardResponse = $this->actingAs($administrator)
        ->getJson('/dashboard/search?q=Payload')
        ->assertOk()
        ->assertJsonPath('data.0.judul', $payload);

    expect($dashboardResponse->getContent())->not->toContain('<script>alert(1)</script>');
});

test('image derivatives are WebP, never upscale, and preserve originals', function () {
    $source = UploadedFile::fake()->image('portrait.png', 240, 360);
    $original = file_get_contents($source->getRealPath());
    Storage::disk('public')->put('site-media/portrait.png', $original);

    $url = app(PublicImageDerivative::class)->url('storage/site-media/portrait.png');
    $urlPath = (string) parse_url($url, PHP_URL_PATH);
    parse_str((string) parse_url($url, PHP_URL_QUERY), $urlQuery);

    expect($url)->toContain('/storage/public-optimized/')
        ->and($urlPath)->toEndWith('.webp')
        ->and($urlQuery['v'] ?? '')->not->toBe('');
    $derivative = 'public-optimized/'.basename($urlPath);
    Storage::disk('public')->assertExists($derivative);
    expect(Storage::disk('public')->get('site-media/portrait.png'))->toBe($original);

    $dimensions = getimagesize(Storage::disk('public')->path($derivative));
    expect([$dimensions[0], $dimensions[1]])->toBe([240, 360]);

    $sourcePath = Storage::disk('public')->path('site-media/portrait.png');
    $modifiedAt = filemtime($sourcePath);
    file_put_contents($sourcePath, str_repeat("\0", strlen($original)));
    touch($sourcePath, $modifiedAt);
    clearstatcache(true, $sourcePath);
    $urlCache = new ReflectionProperty(PublicImageDerivative::class, 'urlCache');
    $urlCache->setAccessible(true);
    $urlCache->setValue(null, []);

    expect(app(PublicImageDerivative::class)->url('storage/site-media/portrait.png'))->toBe($url);
});

test('halaman publik bebas lorem ipsum dan gambar hilang memakai placeholder', function () {
    Work::create([
        'title' => 'Karya Tanpa Deskripsi',
        'slug' => 'karya-tanpa-deskripsi',
        'category' => 'design',
        'label' => 'DESIGN',
        'division' => 'desain',
        'desc' => '',
        'tone' => 'blue',
        'image' => 'images/karya/tidak-ada.jpg',
        'visible' => true,
        'order' => 1,
    ]);

    $home = $this->get('/')->assertOk();
    $home->assertDontSee('Lorem ipsum')
        ->assertDontSee('tidak-ada.jpg')
        ->assertDontSee('images/activity/journalism.jpg')
        ->assertDontSee('images/hero/mutta.jpeg')
        ->assertDontSee('images/members/asteri.jpg');
    expect($home->getContent())->not->toContain('src=""');

    $works = $this->get('/karya')->assertOk();
    $works->assertDontSee('Lorem ipsum')
        ->assertDontSee('tidak-ada.jpg')
        ->assertSee('Karya Tanpa Deskripsi')
        ->assertSee('class="work-initial"', false);
    expect($works->getContent())->not->toContain('src=""');

    $members = $this->get('/anggota')->assertOk();
    $members->assertDontSee('images/members/asteri.jpg')
        ->assertSee('class="member-fallback"', false);
    expect($members->getContent())->not->toContain('src=""');
});

test('artikel dengan gambar yang tidak tersedia memakai gambar fallback yang ada', function () {
    $this->withoutVite();

    Article::create([
        'title' => 'Artikel Gambar Hilang',
        'slug' => 'artikel-gambar-hilang',
        'body' => '<p>Isi artikel.</p>',
        'status' => 'published',
        'published_at' => now()->subDay(),
        'category' => 'artikel',
        'featured_image' => 'article-images/hilang.jpg',
        'image_alt' => 'Ilustrasi cadangan',
    ]);

    $this->get('/karya?filter=artikel')->assertOk()
        ->assertSee('images/karya/karya-jn.jpg')
        ->assertDontSee('article-images/hilang.jpg');

    $this->get('/artikel/artikel-gambar-hilang')->assertOk()
        ->assertSee('images/karya/karya-jn.jpg')
        ->assertDontSee('article-images/hilang.jpg');

    expect(is_file(public_path('images/karya/karya-jn.jpg')))->toBeTrue();
});

test('halaman publik menjaga viewport, breakpoint responsif, dan prefers-reduced-motion', function () {
    foreach (['/', '/karya', '/anggota'] as $path) {
        $this->get($path)->assertOk()
            ->assertSee('name="viewport"', false)
            ->assertSee('@media(max-width:', false)
            ->assertSee('prefers-reduced-motion', false);
    }
});
