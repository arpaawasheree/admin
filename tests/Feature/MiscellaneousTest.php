<?php

use App\Models\MiscellaneousApp;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function makeMiscellaneousUser(string $roleSlug, array $permissions = ['dashboard.view']): User
{
    $permissionIds = collect($permissions)->map(function (string $name) {
        return Permission::firstOrCreate(['name' => $name], ['label' => $name])->id;
    })->all();

    $role = Role::create([
        'name' => 'Misc '.Str::random(8),
        'slug' => $roleSlug,
        'label' => 'Pengujian',
    ]);
    $role->permissions()->sync($permissionIds);

    return User::create([
        'username' => 'misc.'.Str::lower(Str::random(8)),
        'name' => 'Pengguna Misc',
        'email' => Str::random(10).'@misc.local',
        'password' => Hash::make('kata-sandi-pengujian'),
        'role_id' => $role->id,
        'is_active' => true,
        'status' => 'active',
    ]);
}

test('pengguna dashboard hanya melihat aplikasi aktif sedangkan pengelolaan khusus Developer', function () {
    Storage::fake('local');
    $developer = makeMiscellaneousUser('developer');
    $member = makeMiscellaneousUser('member');
    Storage::disk('local')->put('miscellaneous/html/index.html', '<!doctype html><title>Mini</title>');

    $active = MiscellaneousApp::create([
        'name' => 'Aplikasi Mini',
        'slug' => 'aplikasi-mini',
        'source_type' => 'static',
        'status' => 'active',
        'storage_path' => 'miscellaneous/html',
        'entrypoint' => 'index.html',
    ]);
    $pending = MiscellaneousApp::create([
        'name' => 'Menunggu',
        'slug' => 'menunggu',
        'source_type' => 'url',
        'status' => 'pending',
        'target_url' => 'https://example.com/app',
    ]);

    $memberResponse = $this->actingAs($member)
        ->getJson(route('dashboard.miscellaneous.index'))
        ->assertOk()
        ->assertJsonPath('can_manage', false)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $active->id)
        ->assertJsonPath('data.0.type_label', 'HTML')
        ->assertJsonPath('data.0.download_url', route('dashboard.miscellaneous.download', $active))
        ->assertJsonPath('data.0.launch_url', route('dashboard.miscellaneous.content', [
            'app' => $active,
            'path' => 'index.html',
        ]));
    expect($memberResponse->headers->get('Content-Security-Policy-Report-Only'))
        ->toContain("frame-src 'self' https:");

    $this->actingAs($developer)
        ->getJson(route('dashboard.miscellaneous.index'))
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('can_manage', true);

    $this->actingAs($member)
        ->postJson(route('dashboard.miscellaneous.store'), [
            'name' => 'Tidak boleh',
            'url' => 'https://example.com/app',
        ])
        ->assertForbidden();

    expect($pending->fresh()->status)->toBe('pending');
});

test('Developer dapat mengunggah HTML privat, menyetujui, lalu membukanya melalui viewer tersandbox', function () {
    Storage::fake('local');
    $developer = makeMiscellaneousUser('developer');
    $html = UploadedFile::fake()->createWithContent('mini.html', '<!doctype html><h1>Aplikasi lokal</h1>');

    $response = $this->actingAs($developer)
        ->postJson(route('dashboard.miscellaneous.store'), [
            'name' => 'Mini Lokal',
            'file' => $html,
        ])
        ->assertCreated()
        ->assertJsonPath('ok', true);

    $app = MiscellaneousApp::findOrFail($response->json('data.id'));
    expect($app->status)->toBe('pending')
        ->and($app->source_type)->toBe('static')
        ->and($app->storage_path)->toStartWith('miscellaneous/');
    Storage::disk('local')->assertExists($app->storage_path.'/index.html');

    $this->actingAs($developer)
        ->patchJson(route('dashboard.miscellaneous.status', $app), ['status' => 'active'])
        ->assertOk()
        ->assertJsonPath('data.status', 'active')
        ->assertJsonPath('data.type_label', 'HTML')
        ->assertJsonPath('data.download_url', route('dashboard.miscellaneous.download', $app));

    $viewer = route('dashboard.miscellaneous.content', ['app' => $app, 'path' => 'index.html']);
    $contentResponse = $this->get($viewer)
        ->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'no-referrer');
    expect(Storage::disk('local')->get($app->storage_path.'/index.html'))->toContain('Aplikasi lokal');
    expect($contentResponse->headers->get('Cache-Control'))
        ->toContain('private')
        ->toContain('no-store');
    expect($contentResponse->headers->get('Content-Security-Policy'))
        ->toContain("frame-ancestors 'self'")
        ->toContain('sandbox allow-scripts allow-forms allow-popups allow-modals allow-downloads')
        ->toContain("form-action 'self'")
        ->and($contentResponse->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();

    $this->actingAs(makeMiscellaneousUser('member'))
        ->get(route('dashboard.miscellaneous.index'))
        ->assertOk()
        ->assertSee('misc-config', false)
        ->assertSee('misc-app', false);
});

test('aplikasi PHP tersimpan privat tetapi tidak dapat diaktifkan atau disajikan', function () {
    Storage::fake('local');
    $developer = makeMiscellaneousUser('developer');
    $php = UploadedFile::fake()->createWithContent('mini.php', '<?php echo "tidak dijalankan";');

    $response = $this->actingAs($developer)
        ->postJson(route('dashboard.miscellaneous.store'), [
            'name' => 'PHP Lokal',
            'file' => $php,
        ])
        ->assertCreated();

    $app = MiscellaneousApp::findOrFail($response->json('data.id'));
    expect($app->source_type)->toBe('php')
        ->and($app->status)->toBe('pending');
    Storage::disk('local')->assertExists($app->storage_path.'/index.php');

    $this->actingAs($developer)
        ->patchJson(route('dashboard.miscellaneous.status', $app), ['status' => 'active'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');

    $this->actingAs($developer)
        ->get(route('dashboard.miscellaneous.content', ['app' => $app, 'path' => 'index.php']))
        ->assertNotFound();
});

test('URL deployment wajib HTTPS dan status aplikasi ditolak jika tidak dikenal', function () {
    $developer = makeMiscellaneousUser('developer');

    $this->actingAs($developer)
        ->postJson(route('dashboard.miscellaneous.store'), [
            'name' => 'Tidak Aman',
            'url' => 'http://example.com/app',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('url');

    $created = $this->actingAs($developer)
        ->postJson(route('dashboard.miscellaneous.store'), [
            'name' => 'URL Uji',
            'url' => 'https://example.com/app',
        ])
        ->assertCreated();
    $app = MiscellaneousApp::findOrFail($created->json('data.id'));

    $this->actingAs($developer)
        ->patchJson(route('dashboard.miscellaneous.status', $app), ['status' => 'active'])
        ->assertOk();

    $this->actingAs($developer)
        ->patchJson(route('dashboard.miscellaneous.status', $app), ['status' => 'published'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});

test('pemindaian menemukan folder aplikasi lokal sebagai entri menunggu persetujuan', function () {
    Storage::fake('local');
    Storage::disk('local')->put('miscellaneous/alat-kecil/index.html', '<h1>Alat</h1>');
    $developer = makeMiscellaneousUser('developer');

    $response = $this->actingAs($developer)
        ->getJson(route('dashboard.miscellaneous.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Alat Kecil')
        ->assertJsonPath('data.0.status', 'pending');

    expect(MiscellaneousApp::where('storage_path', 'miscellaneous/alat-kecil')->exists())->toBeTrue();
});

test('ZIP traversal ditolak dan ZIP dinonaktifkan secara jelas jika ekstensi tidak tersedia', function () {
    Storage::fake('local');
    $developer = makeMiscellaneousUser('developer');

    if (! class_exists(ZipArchive::class)) {
        $this->actingAs($developer)
            ->postJson(route('dashboard.miscellaneous.store'), [
                'name' => 'ZIP Uji',
                'file' => UploadedFile::fake()->createWithContent('app.zip', 'bukan arsip zip'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        return;
    }

    $path = tempnam(sys_get_temp_dir(), 'misc-zip-');
    $zip = new ZipArchive;
    expect($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    $zip->addFromString('index.html', '<h1>App</h1>');
    $zip->addFromString('../di-luar.txt', 'tidak boleh diekstrak');
    $zip->close();

    try {
        $this->actingAs($developer)
            ->postJson(route('dashboard.miscellaneous.store'), [
                'name' => 'ZIP traversal',
                'file' => new UploadedFile($path, 'app.zip', 'application/zip', null, true),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        expect(MiscellaneousApp::count())->toBe(0);
        expect(Storage::disk('local')->allFiles())->toBe([]);
    } finally {
        @unlink($path);
    }
});

test('HTML aktif dapat diunduh sebagai file tunggal atau ZIP, sedangkan PHP tidak dapat diunduh', function () {
    Storage::fake('local');
    $developer = makeMiscellaneousUser('developer');

    $upload = $this->actingAs($developer)
        ->postJson(route('dashboard.miscellaneous.store'), [
            'name' => 'Unduh Satu Halaman',
            'file' => UploadedFile::fake()->createWithContent('mini.htm', '<!doctype html><h1>Halaman unduhan</h1>'),
        ])
        ->assertCreated()
        ->assertJsonPath('data.type_label', 'HTML');
    $single = MiscellaneousApp::findOrFail($upload->json('data.id'));
    Storage::disk('local')->assertExists($single->storage_path.'/index.html');

    $this->actingAs($developer)
        ->patchJson(route('dashboard.miscellaneous.status', $single), ['status' => 'active'])
        ->assertOk();

    $singleDownload = $this->actingAs($developer)
        ->get(route('dashboard.miscellaneous.download', $single))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8');
    $disposition = (string) $singleDownload->headers->get('Content-Disposition');
    expect($disposition)->toContain('attachment')->toContain('unduh-satu-halaman.html');
    expect(file_get_contents($singleDownload->baseResponse->getFile()->getPathname()))
        ->toContain('Halaman unduhan');

    $multi = MiscellaneousApp::create([
        'name' => 'Unduh Banyak Berkas',
        'slug' => 'unduh-banyak-berkas',
        'source_type' => 'static',
        'status' => 'active',
        'storage_path' => 'miscellaneous/unduh-banyak',
        'entrypoint' => 'index.html',
    ]);
    Storage::disk('local')->put('miscellaneous/unduh-banyak/index.html', '<h1>Banyak</h1>');
    Storage::disk('local')->put('miscellaneous/unduh-banyak/app.js', 'console.log("ok");');
    Storage::disk('local')->put('miscellaneous/unduh-banyak/rahasia.php', '<?php echo "jangan";');

    if (! class_exists(ZipArchive::class)) {
        $this->markTestSkipped('Ekstensi ZIP tidak tersedia.');
    }

    $zipDownload = $this->actingAs($developer)
        ->get(route('dashboard.miscellaneous.download', $multi))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/zip');
    expect((string) $zipDownload->headers->get('Content-Disposition'))
        ->toContain('attachment')
        ->toContain('unduh-banyak-berkas.zip');

    $zipPath = $zipDownload->baseResponse->getFile()->getPathname();
    $archive = new ZipArchive;
    expect($archive->open($zipPath))->toBeTrue();
    $entries = [];
    for ($index = 0; $index < $archive->numFiles; $index++) {
        $entries[] = $archive->getNameIndex($index);
    }
    $archive->close();
    @unlink($zipPath);
    sort($entries);
    expect($entries)->toBe(['app.js', 'index.html']);

    $php = UploadedFile::fake()->createWithContent('mini.php', '<?php echo "tidak dijalankan";');
    $phpUpload = $this->actingAs($developer)
        ->postJson(route('dashboard.miscellaneous.store'), [
            'name' => 'PHP Terunduh',
            'file' => $php,
        ])
        ->assertCreated();
    $phpApp = MiscellaneousApp::findOrFail($phpUpload->json('data.id'));
    $phpApp->update(['status' => 'active']);

    $this->actingAs($developer)
        ->get(route('dashboard.miscellaneous.download', $phpApp))
        ->assertNotFound();
    $this->actingAs($developer)
        ->get(route('dashboard.miscellaneous.download', $single))
        ->assertOk();
    $this->actingAs($developer)
        ->get(route('dashboard.miscellaneous.content', ['app' => $single, 'path' => '../unduh-banyak/rahasia.php']))
        ->assertNotFound();
    $this->actingAs($developer)
        ->getJson(route('dashboard.miscellaneous.index'))
        ->assertOk()
        ->assertJsonPath('data.0.source_type', 'php')
        ->assertJsonPath('data.0.download_url', null);
});

test('URL deployment satu domain ditolak, YouTube dan aplikasi terintegrasi tervalidasi', function () {
    $developer = makeMiscellaneousUser('developer');

    $this->actingAs($developer)
        ->postJson(route('dashboard.miscellaneous.store'), [
            'name' => 'Domain Sendiri',
            'url' => 'https://localhost/aplikasi',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('url');

    $youtube = $this->actingAs($developer)
        ->postJson(route('dashboard.miscellaneous.store'), [
            'name' => 'Video Uji',
            'kind' => 'youtube',
            'url' => 'https://youtu.be/dQw4w9WgXcQ',
        ])
        ->assertCreated()
        ->assertJsonPath('data.source_type', 'youtube')
        ->assertJsonPath('data.type_label', 'YouTube')
        ->assertJsonPath('data.launch_url', 'https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0')
        ->assertJsonPath('data.open_url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ');
    expect($youtube->json('data.download_url'))->toBeNull();

    $this->actingAs($developer)
        ->postJson(route('dashboard.miscellaneous.store'), [
            'name' => 'Video Salah',
            'kind' => 'youtube',
            'url' => 'https://example.com/bukan-youtube',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('url');

    $integrated = $this->actingAs($developer)
        ->postJson(route('dashboard.miscellaneous.store'), [
            'name' => 'Musik Terintegrasi',
            'kind' => 'integrated',
            'path' => '/dashboard/music',
        ])
        ->assertCreated()
        ->assertJsonPath('data.source_type', 'integrated')
        ->assertJsonPath('data.type_label', 'Terintegrasi')
        ->assertJsonPath('data.launch_url', url('/dashboard/music'));
    expect($integrated->json('data.download_url'))->toBeNull();

    foreach ([
        '/dashboard/miscellaneous',
        '/login',
        '/tidak-ada-halaman',
        '//example.com/aplikasi',
        '/dashboard/music?x=1',
    ] as $invalidPath) {
        $this->actingAs($developer)
            ->postJson(route('dashboard.miscellaneous.store'), [
                'name' => 'Terintegrasi Salah',
                'kind' => 'integrated',
                'path' => $invalidPath,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('path');
    }
});

test('pengguna non-Developer tidak dapat mengubah status atau menghapus aplikasi', function () {
    Storage::fake('local');
    $member = makeMiscellaneousUser('member');
    $app = MiscellaneousApp::create([
        'name' => 'Aplikasi Aktif',
        'slug' => 'aplikasi-aktif',
        'source_type' => 'static',
        'status' => 'active',
        'storage_path' => 'miscellaneous/aktif',
        'entrypoint' => 'index.html',
    ]);
    Storage::disk('local')->put('miscellaneous/aktif/index.html', '<h1>Aktif</h1>');

    $this->actingAs($member)
        ->patchJson(route('dashboard.miscellaneous.status', $app), ['status' => 'inactive'])
        ->assertForbidden();
    $this->actingAs($member)
        ->deleteJson(route('dashboard.miscellaneous.destroy', $app))
        ->assertForbidden();

    expect($app->fresh()->status)->toBe('active');
    Storage::disk('local')->assertExists('miscellaneous/aktif/index.html');
});
