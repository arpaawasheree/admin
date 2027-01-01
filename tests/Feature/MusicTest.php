<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function musicTempStorage(): string
{
    $path = storage_path('framework/testing/music-'.Str::random(12));
    File::ensureDirectoryExists($path);
    config(['music.storage_path' => $path]);
    test()->beforeApplicationDestroyed(fn () => File::deleteDirectory($path));

    return $path;
}

function musicUser(array $permissions = ['music.view']): User
{
    $names = array_values(array_unique(array_merge(['dashboard.view'], $permissions)));
    $permissionIds = collect($names)->map(
        fn (string $name): int => Permission::firstOrCreate(['name' => $name], ['label' => $name])->id
    )->all();

    $role = Role::create([
        'name' => 'Musik '.Str::random(8),
        'slug' => 'musik-'.Str::lower(Str::random(8)),
        'label' => 'Pengujian musik',
    ]);
    $role->permissions()->sync($permissionIds);

    return User::create([
        'username' => 'musik.'.Str::lower(Str::random(8)),
        'name' => 'Pengguna Musik',
        'email' => Str::random(10).'@musik.local',
        'password' => Hash::make('kata-sandi-pengujian'),
        'role_id' => $role->id,
        'is_active' => true,
        'status' => 'active',
    ]);
}

function musicFakeWav(string $name = 'lagu.wav', int $samples = 4000): UploadedFile
{
    $sampleRate = 8000;
    $data = str_repeat("\0", $samples);
    $size = strlen($data);
    $header = 'RIFF'.pack('V', 36 + $size).'WAVEfmt '.pack('V', 16)
        .pack('v', 1).pack('v', 1).pack('V', $sampleRate).pack('V', $sampleRate)
        .pack('v', 1).pack('v', 8).'data'.pack('V', $size);
    $path = tempnam(sys_get_temp_dir(), 'music-wav-');
    file_put_contents($path, $header.$data);

    return new UploadedFile($path, $name, 'audio/wav', null, true);
}

function musicCreateTrack(User $user, array $overrides = [], ?UploadedFile $audio = null, ?UploadedFile $cover = null)
{
    return test()->actingAs($user)->post(route('dashboard.music.store'), array_merge([
        'title' => 'Lagu Uji',
        'artist' => 'Artis Uji',
        'album' => 'Album Uji',
        'status' => 'published',
        'show_public' => '1',
        'show_dashboard' => '1',
        'duration' => '12.5',
    ], $overrides, [
        'audio' => $audio ?? musicFakeWav(),
        'cover' => $cover,
    ]));
}

test('katalog publik hanya memuat lagu terbit yang ditempatkan untuk website dan menyembunyikan file privat', function () {
    $storage = musicTempStorage();
    $admin = musicUser(['music.view', 'music.manage']);

    $published = musicCreateTrack($admin, ['title' => 'Tayang Publik', 'status' => 'published', 'show_public' => '1', 'show_dashboard' => '0'])
        ->assertCreated()->json('data');
    musicCreateTrack($admin, ['title' => 'Draft Website', 'status' => 'draft', 'show_public' => '1'])
        ->assertCreated();
    musicCreateTrack($admin, ['title' => 'Khusus Dashboard', 'status' => 'published', 'show_public' => '0', 'show_dashboard' => '1'])
        ->assertCreated();
    musicCreateTrack($admin, ['title' => 'Arsip', 'status' => 'archived', 'show_public' => '1', 'show_dashboard' => '1'])
        ->assertCreated();

    $public = $this->getJson(route('music.public.tracks'))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $published['id'])
        ->assertJsonPath('data.0.title', 'Tayang Publik')
        ->assertJsonPath('data.0.audio_url', route('music.public.audio', ['track' => $published['id']]))
        ->assertJsonPath('data.0.cover_url', null);

    $payload = $public->json('data.0');
    expect(array_key_exists('audio_file', $payload))->toBeFalse()
        ->and(array_key_exists('cover_file', $payload))->toBeFalse()
        ->and(array_key_exists('status', $payload))->toBeFalse();

    $audioResponse = $this->get(route('music.public.audio', ['track' => $published['id']]))
        ->assertOk()
        ->assertHeader('Accept-Ranges', 'bytes')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($audioResponse->headers->get('Content-Type'))->toStartWith('audio/');
    expect(is_file($storage.'/tracks.json'))->toBeTrue();

    $all = collect(app(\App\Services\Music\MusicService::class)->adminTracks());
    $draft = $all->firstWhere('title', 'Draft Website');
    $archived = $all->firstWhere('title', 'Arsip');
    $this->get(route('music.public.audio', ['track' => $draft['id']]))->assertNotFound();
    $this->get(route('music.public.cover', ['track' => $archived['id']]))->assertNotFound();

    $dashboard = $this->actingAs(musicUser(['music.view']))
        ->getJson(route('dashboard.music.tracks'))
        ->assertOk();
    $dashboardTitles = collect($dashboard->json('data'))->pluck('title')->all();
    expect($dashboardTitles)->toContain('Khusus Dashboard')
        ->and($dashboardTitles)->toContain('Draft Website')
        ->and($dashboardTitles)->not->toContain('Arsip')
        ->and($dashboardTitles)->not->toContain('Tayang Publik');

    $library = $this->actingAs(musicUser(['music.view']))
        ->getJson(route('dashboard.music.library'))
        ->assertOk()
        ->assertJsonPath('can_manage', false);
    expect(collect($library->json('data'))->pluck('title')->all())
        ->toContain('Arsip')
        ->toContain('Khusus Dashboard')
        ->toContain('Tayang Publik')
        ->toContain('Draft Website');
});

test('Developers dan Penanggung Jawab dapat CRUD lagu beserta file audio dan cover', function () {
    $storage = musicTempStorage();
    $manager = musicUser(['music.view', 'music.manage']);
    $cover = UploadedFile::fake()->image('sampul.jpg', 320, 320);

    $created = musicCreateTrack($manager, ['lyrics' => "[00:01.00] Baris pertama\n[00:03.50] Baris kedua"], null, $cover)
        ->assertCreated()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.title', 'Lagu Uji')
        ->assertJsonPath('data.status', 'published')
        ->assertJsonPath('data.show_public', true)
        ->assertJsonPath('data.show_dashboard', true)
        ->json('data');

    expect($created['cover_url'])->toBe(route('dashboard.music.cover', ['track' => $created['id']]))
        ->and($created['audio_url'])->toBe(route('dashboard.music.audio', ['track' => $created['id']]));

    $library = json_decode(file_get_contents($storage.'/tracks.json'), true);
    $internal = $library[0];
    expect(is_file($storage.'/audio/'.$internal['audio_file']))->toBeTrue()
        ->and(is_file($storage.'/covers/'.$internal['cover_file']))->toBeTrue()
        ->and($internal['lyrics'])->toContain('[00:01.00]');

    $this->actingAs($manager)
        ->get(route('dashboard.music.cover', ['track' => $created['id']]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');

    $oldAudio = $internal['audio_file'];
    $oldCover = $internal['cover_file'];
    $newAudio = musicFakeWav('pengganti.wav', 6000);

    $this->actingAs($manager)
        ->post(route('dashboard.music.update', ['track' => $created['id']]), [
            '_method' => 'PUT',
            'title' => 'Judul Revisi',
            'artist' => 'Artis Revisi',
            'status' => 'draft',
            'show_public' => '0',
            'show_dashboard' => '1',
            'remove_cover' => '1',
            'audio' => $newAudio,
        ])
        ->assertOk()
        ->assertJsonPath('data.title', 'Judul Revisi')
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.cover_url', null);

    $library = json_decode(file_get_contents($storage.'/tracks.json'), true);
    $updated = $library[0];
    expect($updated['audio_file'])->not->toBe($oldAudio)
        ->and(is_file($storage.'/audio/'.$oldAudio))->toBeFalse()
        ->and(is_file($storage.'/audio/'.$updated['audio_file']))->toBeTrue()
        ->and(is_file($storage.'/covers/'.$oldCover))->toBeFalse()
        ->and($updated['cover_file'])->toBeNull();

    $this->actingAs($manager)
        ->deleteJson(route('dashboard.music.destroy', ['track' => $created['id']]))
        ->assertOk()
        ->assertJsonPath('ok', true);

    expect(json_decode(file_get_contents($storage.'/tracks.json'), true))->toBe([])
        ->and(is_file($storage.'/audio/'.$updated['audio_file']))->toBeFalse();

    $this->actingAs($manager)
        ->deleteJson(route('dashboard.music.destroy', ['track' => $created['id']]))
        ->assertNotFound();
});

test('validasi unggahan menolak audio dan cover yang tidak valid tanpa meninggalkan lagu', function () {
    $storage = musicTempStorage();
    $manager = musicUser(['music.view', 'music.manage']);

    $this->actingAs($manager)
        ->postJson(route('dashboard.music.store'), [
            'title' => 'Tanpa Audio',
            'artist' => 'Artis',
            'status' => 'published',
            'show_public' => true,
            'show_dashboard' => true,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('audio');

    $invalidAudioPath = tempnam(sys_get_temp_dir(), 'music-invalid-');
    file_put_contents($invalidAudioPath, 'bukan audio');
    $invalidAudio = new UploadedFile($invalidAudioPath, 'palsu.mp3', 'audio/mpeg', null, true);

    $this->actingAs($manager)
        ->post(route('dashboard.music.store'), [
            'title' => 'Audio Palsu',
            'artist' => 'Artis',
            'status' => 'published',
            'show_public' => '1',
            'show_dashboard' => '1',
            'audio' => $invalidAudio,
        ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('audio');

    $this->actingAs($manager)
        ->post(route('dashboard.music.store'), [
            'title' => 'Cover SVG',
            'artist' => 'Artis',
            'status' => 'published',
            'show_public' => '1',
            'show_dashboard' => '1',
            'audio' => musicFakeWav(),
            'cover' => UploadedFile::fake()->createWithContent('cover.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
        ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('cover');

    $this->actingAs($manager)
        ->postJson(route('dashboard.music.store'), [
            'title' => 'Status Salah',
            'artist' => 'Artis',
            'status' => 'sembarang',
            'audio' => musicFakeWav(),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');

    expect(app(\App\Services\Music\MusicService::class)->adminTracks())->toBe([])
        ->and(glob($storage.'/audio/*'))->toBe([])
        ->and(glob($storage.'/covers/*'))->toBe([]);
});

test('tamu tidak dapat membuka perpustakaan musik dashboard', function () {
    musicTempStorage();

    $this->getJson(route('dashboard.music.library'))->assertUnauthorized();
    $this->getJson(route('dashboard.music.tracks'))->assertUnauthorized();
    $this->get(route('dashboard.music.index'))->assertRedirect(route('login'));
});

test('member hanya bisa melihat dan memutar, tanpa hak tambah ubah atau hapus', function () {
    musicTempStorage();
    $manager = musicUser(['music.view', 'music.manage']);
    $member = musicUser(['music.view']);
    $noAccess = musicUser([]);

    $track = musicCreateTrack($manager)->assertCreated()->json('data');

    $this->actingAs($member)
        ->getJson(route('dashboard.music.tracks'))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($member)
        ->getJson(route('dashboard.music.library'))
        ->assertOk()
        ->assertJsonPath('can_manage', false)
        ->assertJsonCount(1, 'data');

    $this->actingAs($member)->get(route('dashboard.music.index'))
        ->assertOk()
        ->assertSee('music-admin-config', false)
        ->assertSee('"canManage":false', false)
        ->assertSee('smaga-music-player-root', false);

    $this->actingAs($member)
        ->get(route('dashboard.music.audio', ['track' => $track['id']]))
        ->assertOk();

    $this->actingAs($member)->post(route('dashboard.music.store'), [
        'title' => 'Tidak Boleh',
        'artist' => 'Member',
        'status' => 'published',
        'show_public' => '1',
        'show_dashboard' => '1',
        'audio' => musicFakeWav(),
    ])->assertForbidden();

    $this->actingAs($member)
        ->putJson(route('dashboard.music.update', ['track' => $track['id']]), [
            'title' => 'Tidak Boleh',
            'artist' => 'Member',
            'status' => 'published',
        ])
        ->assertForbidden();

    $this->actingAs($member)
        ->deleteJson(route('dashboard.music.destroy', ['track' => $track['id']]))
        ->assertForbidden();

    $this->actingAs($noAccess)
        ->getJson(route('dashboard.music.library'))
        ->assertForbidden();

    $this->actingAs($noAccess)
        ->getJson(route('dashboard.music.tracks'))
        ->assertForbidden();

    expect(app(\App\Services\Music\MusicService::class)->adminTracks())->toHaveCount(1);
});

test('streaming audio mendukung range request untuk pencarian posisi', function () {
    musicTempStorage();
    $manager = musicUser(['music.view', 'music.manage']);
    $track = musicCreateTrack($manager)->assertCreated()->json('data');
    $url = route('music.public.audio', ['track' => $track['id']]);

    $partial = $this->get($url, ['Range' => 'bytes=0-3']);
    $partial->assertStatus(206)
        ->assertHeader('Content-Range', 'bytes 0-3/'.(44 + 4000))
        ->assertHeader('Accept-Ranges', 'bytes');
    expect($partial->headers->get('Content-Type'))->toStartWith('audio/');

    $full = $this->get($url)->assertOk();
    expect($full->headers->get('Cache-Control'))->toContain('private')->toContain('no-store');
});

test('konfigurasi host pemutar memuat fitur versi berikutnya dan tetap terpisah per area', function () {
    musicTempStorage();
    $host = app(\App\Support\MusicPlayerHost::class);
    $request = \Illuminate\Http\Request::create('/');

    $public = $host->configFor($request, 'public');
    $dashboard = $host->configFor($request, 'dashboard');

    expect($public['appearance']['theme'])->toBe('ninja')
        ->and($public['appearance']['fallbackArtworkUrl'])->toEndWith('/images/logo-administrator-transparan.png')
        ->and($public['features']['equalizer'])->toBeTrue()
        ->and($public['features']['waveform'])->toBeTrue()
        ->and($public['features']['mediaSession'])->toBeTrue()
        ->and($public['behavior']['storageKey'])->toBe('smaga.music.public.v1')
        ->and($dashboard['behavior']['storageKey'])->toBe('smaga.music.dashboard.v1');

    $manager = musicUser(['music.view', 'music.manage']);
    $this->actingAs($manager)
        ->get(route('dashboard.music.index'))
        ->assertOk()
        ->assertSee('"metadataParser":true', false)
        ->assertSee('"theme":"ninja"', false);

    config([
        'music.player.features.equalizer' => false,
        'music.player.features.waveform' => false,
        'music.player.features.mediaSession' => false,
        'music.player.features.metadataParser' => false,
    ]);
    $disabled = $host->configFor($request, 'public');
    expect($disabled['features']['equalizer'])->toBeFalse()
        ->and($disabled['features']['waveform'])->toBeFalse()
        ->and($disabled['features']['mediaSession'])->toBeFalse()
        ->and(config('music.player.features.metadataParser'))->toBeFalse();
});
