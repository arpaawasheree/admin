<?php

use App\Models\Aspiration;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\LevelAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function makeAdmin(array $overrides = [], array $permissions = ['*'], string $password = 'rahasia-123'): User
{
    foreach (array_keys(LevelAccessSeeder::PERMISSIONS) as $name) {
        Permission::firstOrCreate(['name' => $name]);
    }
    $role = Role::create(['name' => 'Tes '.Str::random(6)]);
    if (in_array('*', $permissions)) {
        $ids = Permission::pluck('id')->all();
    } else {
        $ids = Permission::whereIn('name', $permissions)->pluck('id')->all();
    }
    $role->permissions()->sync($ids);

    return User::create([
        'username' => 'tester.'.Str::lower(Str::random(6)),
        'name' => 'Tester',
        'email' => 'tester'.Str::random(6).'@smaga.local',
        'password' => Hash::make($password),
        'role_id' => $role->id,
        'is_active' => true,
        'status' => 'active',
    ] + $overrides);
}

function loginAs(User $user, string $password = 'rahasia-123')
{
    return test()->post('/login', ['username' => $user->username, 'password' => $password]);
}

test('tamu diarahkan ke login saat membuka dashboard', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('pengguna yang sudah login dibuka /login ke dashboard bukan situs utama', function () {
    $user = makeAdmin();
    $this->actingAs($user)->get('/login')->assertRedirect('/dashboard');
});

test('login benar dengan username persis dan password akun', function () {
    $user = makeAdmin();
    $this->post('/login', ['username' => $user->username, 'password' => 'rahasia-123'])
        ->assertRedirect(route('dashboard.index'));
    $this->assertAuthenticated();
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

test('login gagal untuk password salah dengan pesan generik', function () {
    $user = makeAdmin();
    $this->post('/login', ['username' => $user->username, 'password' => 'salah'])
        ->assertSessionHasErrors('username');
    $this->assertGuest();
});

test('dashboard mengembalikan statistik dari database', function () {
    $user = makeAdmin();
    $res = $this->actingAs($user)->getJson('/dashboard');
    $res->assertOk()->assertJsonPath('ok', true);
    expect($res->json('stats'))->toHaveKeys(['anggota', 'karya', 'galeri', 'aspirasi_belum_dibaca']);
});

test('dashboard membatasi permintaan sesuai konfigurasi', function () {
    config(['security.dashboard_requests_per_minute' => 1]);
    $user = makeAdmin();

    $this->actingAs($user)->getJson('/dashboard')->assertOk();
    $this->getJson('/dashboard')->assertTooManyRequests();
});

test('role tanpa izin ditolak masuk anggota', function () {
    $user = makeAdmin([], ['dashboard.view']);
    $this->actingAs($user)->postJson('/dashboard/members', [
        'name' => 'X', 'division' => 'Programming', 'role' => 'Anggota',
    ])->assertForbidden();
    $this->actingAs($user)->getJson('/dashboard/members')->assertForbidden();
});

test('anggota bisa dibuat, divalidasi, dan dihapus', function () {
    $user = makeAdmin();
    $create = $this->actingAs($user)->postJson('/dashboard/members', [
        'name' => 'Anggota Tes', 'division' => 'Programming', 'role' => 'Anggota',
    ])->assertCreated()->json('data');
    expect($create['name'])->toBe('Anggota Tes');

    $this->actingAs($user)->postJson('/dashboard/members', [
        'name' => '', 'division' => 'Ngawur', 'role' => 'Anggota',
    ])->assertStatus(422)->assertJsonValidationErrors('division');

    // Tanpa members.manage, hapus ditolak.
    $viewer = makeAdmin([], ['dashboard.view', 'members.view']);
    $this->actingAs($viewer)->deleteJson('/dashboard/members/'.$create['id'])->assertForbidden();

    $this->actingAs($user)->deleteJson('/dashboard/members/'.$create['id'])->assertOk();
    expect(Member::find($create['id']))->toBeNull();
});

test('upload media tervalidasi dan tersimpan di storage', function () {
    Storage::fake('public');
    $user = makeAdmin();
    $file = UploadedFile::fake()->image('foto.jpg', 800, 600);
    $res = $this->actingAs($user)->post('/dashboard/media', [
        'files' => [$file], 'kategori' => 'dokumentasi',
    ])->assertCreated();
    Storage::disk('public')->assertExists($res->json('data.0.path'));

    $txt = UploadedFile::fake()->create('jahat.exe', 10, 'application/x-msdownload');
    $this->actingAs($user)->post('/dashboard/media', ['files' => [$txt]])
        ->assertStatus(302)->assertSessionHasErrors('files.0');
});

test('unggahan menolak PHP, SVG, dan nama gambar dengan ekstensi PHP ganda', function () {
    Storage::fake('public');
    $user = makeAdmin();
    $php = UploadedFile::fake()->createWithContent('payload.php', '<?php echo "unsafe";');
    $svg = UploadedFile::fake()->createWithContent('vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

    $validJpeg = UploadedFile::fake()->image('photo.jpg', 32, 24);
    $doubleExtension = new UploadedFile(
        $validJpeg->getPathname(),
        'payload.php.jpg',
        'image/jpeg',
        UPLOAD_ERR_OK,
        true
    );

    foreach ([$php, $svg, $doubleExtension] as $file) {
        $this->actingAs($user)->postJson('/dashboard/media', ['files' => [$file]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('files.0');
    }

    expect(Storage::disk('public')->allFiles())->toBe([]);
});

test('aspirasi tersimpan, honeypot dibuang, pendek ditolak', function () {
    $this->postJson('/aspirasi', ['message' => 'Pesan asli lebih dari sepuluh karakter.', 'website' => ''])
        ->assertOk()->assertJsonPath('ok', true);
    expect(Aspiration::count())->toBe(1);

    $this->postJson('/aspirasi', ['message' => 'Pesan bot yang harus dibuang diam-diam.', 'website' => 'http://spam.bot'])
        ->assertOk();
    expect(Aspiration::count())->toBe(1);

    $this->postJson('/aspirasi', ['message' => 'pendek', 'website' => ''])->assertStatus(422);
});

test('super admin tidak bisa dihapus atau dikunci', function () {
    $super = User::create([
        'username' => 'super.admin', 'name' => 'Super Admin', 'email' => 'super@smaga.local',
        'password' => Hash::make(Str::random(40)),
        'role_id' => Role::create(['name' => 'Super Admin'])->id, 'status' => 'active', 'is_active' => true,
    ]);
    $admin = makeAdmin();
    $admin->role()->update(['name' => 'Developer', 'slug' => 'developer']);
    $admin->refresh();

    $this->actingAs($admin)->deleteJson('/dashboard/users/'.$super->id)->assertStatus(422);
    expect(User::find($super->id))->not->toBeNull();
});

test('ekspor csv aspirasi dan log butuh izin logs.view', function () {
    $user = makeAdmin();
    $this->actingAs($user)->get('/dashboard/inbox/aspirasi-export')->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $this->actingAs($user)->get('/dashboard/logs-export')->assertOk();

    $tanpa = makeAdmin([], ['dashboard.view']);
    $this->actingAs($tanpa)->get('/dashboard/logs-export')->assertForbidden();
    $this->actingAs($tanpa)->get('/dashboard/logs')->assertForbidden();
});

test('ekspor CSV menetralkan sel yang diawali formula spreadsheet', function () {
    $user = makeAdmin();
    $this->postJson('/aspirasi', ['message' => '=HYPERLINK("https://example.test")', 'website' => ''])->assertOk();

    $csv = $this->actingAs($user)->get('/dashboard/inbox/aspirasi-export')->assertOk()->streamedContent();
    $rows = array_map('str_getcsv', preg_split('/\r\n|\n|\r/', trim($csv)));
    expect(str_starts_with($rows[1][1], "'="))->toBeTrue();
});

test('ekspor akun CSV menetralkan nama yang diawali formula spreadsheet', function () {
    $user = makeAdmin();
    $user->role()->update(['name' => 'Developer', 'slug' => 'developer']);
    $user->forceFill(['name' => '=HYPERLINK("https://example.test")'])->save();

    $csv = $this->actingAs($user)->get('/dashboard/users-export')->assertOk()->streamedContent();
    $rows = array_map('str_getcsv', preg_split('/\r\n|\n|\r/', trim($csv)));

    expect(str_starts_with($rows[1][1], "'="))->toBeTrue();
});
