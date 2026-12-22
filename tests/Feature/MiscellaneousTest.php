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
        ->assertJsonPath('data.status', 'active');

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
