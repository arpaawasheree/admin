<?php

use App\Http\Middleware\HasPermission;
use App\Http\Middleware\RequireDeveloper;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\LevelAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function seedLevels(string $dev = 'dev-pass-12345', string $penanggung = 'penanggung-pass-12345', string $member = 'member-pass-12345'): array
{
    foreach (array_keys(LevelAccessSeeder::PERMISSIONS) as $name) {
        Permission::firstOrCreate(['name' => $name]);
    }
    $make = function (string $slug, string $name, array $perms, string $plain) {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $name]);
        $role->permissions()->sync(Permission::whereIn('name', $perms)->pluck('id')->all());
        $role->forceFill(['password_hash' => Hash::make($plain)])->save();

        return $role;
    };
    $devRole = $make('developer', 'Developer', array_keys(LevelAccessSeeder::PERMISSIONS), $dev);
    $pjRole = $make('penanggung-jawab', 'Penanggung Jawab', LevelAccessSeeder::PJ_PERMISSIONS, $penanggung);
    $memberRole = $make('member', 'Member', LevelAccessSeeder::MEMBER_PERMISSIONS, $member);

    $mk = function (string $username, Role $role, string $plain) {
        return User::create([
            'username' => $username, 'name' => $username,
            'email' => $username.'@accounts.local',
            'password' => Hash::make($plain),
            'role_id' => $role->id, 'is_active' => true, 'status' => 'active',
        ]);
    };

    return [
        'dev' => $mk('dev.utama', $devRole, $dev),
        'penanggung' => $mk('penanggung.satu', $pjRole, $penanggung),
        'member' => $mk('anggota.satu', $memberRole, $member),
        'passwords' => ['dev' => $dev, 'penanggung' => $penanggung, 'member' => $member],
    ];
}

test('login benar hanya dengan username persis dan password akun yang benar', function () {
    $s = seedLevels();
    $this->post('/login', ['username' => $s['dev']->username, 'password' => $s['passwords']['dev']])
        ->assertRedirect(route('dashboard.index'));
    $this->assertAuthenticated();
});

test('login gagal untuk username salah huruf besar-kecil', function () {
    $s = seedLevels();
    $this->post('/login', ['username' => Str::upper($s['dev']->username), 'password' => $s['passwords']['dev']])
        ->assertSessionHasErrors('username');
    $this->assertGuest();
});

test('login gagal untuk password akun lain dan akun nonaktif', function () {
    $s = seedLevels();
    // Password Penanggung Jawab dipakai untuk akun Developer.
    $this->post('/login', ['username' => $s['dev']->username, 'password' => $s['passwords']['penanggung']])
        ->assertSessionHasErrors('username');

    $s['member']->forceFill(['is_active' => false, 'status' => 'suspended'])->save();
    $this->post('/login', ['username' => $s['member']->username, 'password' => $s['passwords']['member']])
        ->assertSessionHasErrors('username');
});

test('login tidak membocorkan apakah username ada atau akun aktif', function () {
    $s = seedLevels();
    $wrongPassword = $this->postJson('/login', [
        'username' => $s['dev']->username,
        'password' => 'password-salah',
    ])->assertUnprocessable();
    $unknownUser = $this->postJson('/login', [
        'username' => 'akun.tidak.ada',
        'password' => 'password-salah',
    ])->assertUnprocessable();

    $s['member']->forceFill(['is_active' => false, 'status' => 'suspended'])->save();
    $inactiveUser = $this->postJson('/login', [
        'username' => $s['member']->username,
        'password' => $s['passwords']['member'],
    ])->assertUnprocessable();

    expect($wrongPassword->json('errors.username.0'))
        ->toBe('Username atau password salah.')
        ->and($unknownUser->json('errors.username.0'))->toBe($wrongPassword->json('errors.username.0'))
        ->and($inactiveUser->json('errors.username.0'))->toBe($wrongPassword->json('errors.username.0'));
});

test('throttle 5x per username+IP dan pesan sisa waktu', function () {
    $s = seedLevels();
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/login', ['username' => $s['dev']->username, 'password' => 'salah']);
    }
    $this->postJson('/login', ['username' => $s['dev']->username, 'password' => 'salah'])
        ->assertStatus(429);
    $this->post('/login', ['username' => $s['dev']->username, 'password' => 'salah'])
        ->assertSessionHasErrors('username');
});

test('developer mendapat semua izin baru dan level lain mengikuti matriks default', function () {
    $s = seedLevels();
    expect($s['dev']->hasPermission('backup.manage'))->toBeTrue()
        ->and($s['dev']->role->permissions()->count())->toBe(25);
    foreach (LevelAccessSeeder::PJ_PERMISSIONS as $p) {
        expect($s['penanggung']->hasPermission($p))->toBeTrue();
    }
    expect($s['penanggung']->hasPermission('users.manage'))->toBeFalse()
        ->and($s['penanggung']->hasPermission('backup.manage'))->toBeFalse()
        ->and($s['penanggung']->hasPermission('articles.view'))->toBeTrue();
    foreach (LevelAccessSeeder::MEMBER_PERMISSIONS as $p) {
        expect($s['member']->hasPermission($p))->toBeTrue();
    }
    expect($s['member']->hasPermission('members.manage'))->toBeFalse();
});

test('izin akun dan backup tetap khusus developer walau role lain diberi permission tersebut', function () {
    $s = seedLevels();
    $privileged = Permission::whereIn('name', ['users.view', 'users.manage', 'roles.view', 'roles.manage', 'backup.manage'])->pluck('id');
    $s['penanggung']->role->permissions()->syncWithoutDetaching($privileged);

    expect($s['penanggung']->fresh()->hasPermission('users.manage'))->toBeFalse()
        ->and($s['penanggung']->fresh()->hasPermission('backup.manage'))->toBeFalse();
    $this->actingAs($s['penanggung'])->getJson('/dashboard/users')->assertForbidden();
    $this->actingAs($s['penanggung'])->getJson('/dashboard/backup')->assertForbidden();
});

test('penanggung jawab 200 pada anggotanya, 403 pada akun, hak akses, pengaturan, log, inbox', function () {
    $s = seedLevels();
    // Boleh: anggota, karya, galeri, visi-misi (kelola), pendaftaran (lihat).
    $this->actingAs($s['penanggung'])->getJson('/dashboard/members')->assertOk();
    $this->actingAs($s['penanggung'])->getJson('/dashboard/works')->assertOk();
    $this->actingAs($s['penanggung'])->getJson('/dashboard/media')->assertOk();
    $this->actingAs($s['penanggung'])->getJson('/dashboard/users')->assertForbidden();
    $this->actingAs($s['penanggung'])->get('/dashboard/users')->assertForbidden();
    $this->actingAs($s['penanggung'])->getJson('/dashboard/roles')->assertForbidden();
    $this->actingAs($s['penanggung'])->getJson('/dashboard/settings')->assertForbidden();
    $this->actingAs($s['penanggung'])->getJson('/dashboard/logs')->assertForbidden();
    $this->actingAs($s['penanggung'])->get('/dashboard/logs-page')->assertForbidden();
    $this->actingAs($s['penanggung'])->getJson('/dashboard/inbox/aspirasi')->assertForbidden();
    $this->actingAs($s['penanggung'])->getJson('/dashboard/backup')->assertForbidden();
    // Tanpa izin sensitif lain.
    expect($s['penanggung']->hasPermission('faq.manage'))->toBeFalse()
        ->and($s['penanggung']->hasPermission('announcements.manage'))->toBeFalse()
        ->and($s['penanggung']->hasPermission('backup.manage'))->toBeFalse();
});

test('setiap route dashboard mengarahkan tamu ke login sebelum memproses permintaan', function () {
    foreach (Route::getRoutes() as $route) {
        if (! str_starts_with($route->uri(), 'dashboard')) {
            continue;
        }

        $uri = '/'.preg_replace('/\{[^}]+\??\}/', '1', $route->uri());
        $methods = array_values(array_intersect($route->methods(), ['GET', 'POST', 'PUT', 'PATCH', 'DELETE']));
        $method = $methods[0];

        $this->call($method, $uri)->assertRedirect('/login');
    }
});

test('setiap route dashboard menerapkan matriks izin untuk seluruh level', function () {
    $users = seedLevels();
    $this->withoutMiddleware([SubstituteBindings::class, ThrottleRequests::class]);
    $routes = [];

    foreach (Route::getRoutes() as $route) {
        if (! str_starts_with($route->uri(), 'dashboard')) {
            continue;
        }

        $middleware = $route->gatherMiddleware();
        $permissionMiddleware = collect($middleware)->first(
            fn (string $item): bool => str_starts_with($item, HasPermission::class.':')
        );
        expect($permissionMiddleware)->not->toBeNull($route->uri());
        $permission = substr($permissionMiddleware, strlen(HasPermission::class) + 1);
        $developerOnly = in_array(RequireDeveloper::class, $middleware, true);
        $methods = array_values(array_intersect($route->methods(), ['GET', 'POST', 'PUT', 'PATCH', 'DELETE']));
        $method = $methods[0];
        $uri = '/'.preg_replace('/\{[^}]+\??\}/', '1', $route->uri());

        $action = $route->getAction();
        $action['uses'] = static fn () => response()->json(['ok' => true]);
        unset($action['controller']);
        $route->setAction($action);

        $routes[] = [$method, $uri, $permission, $developerOnly];
    }

    expect($routes)->not->toBeEmpty();

    foreach ($routes as [$method, $uri, $permission, $developerOnly]) {

        foreach (['dev', 'penanggung', 'member'] as $level) {
            $user = $users[$level];
            $allowed = $user->hasPermission($permission)
                && (! $developerOnly || $user->isDeveloper());

            $this->actingAs($user)->call($method, $uri)->assertStatus($allowed ? 200 : 403);
        }
    }
});

test('menu yang tidak diizinkan tidak muncul di sidebar', function () {
    $s = seedLevels();
    $pjHtml = $this->actingAs($s['penanggung'])->get('/dashboard')->content();
    expect($pjHtml)->toContain('Anggota')
        ->and($pjHtml)->not->toContain('data-nav="users"')
        ->and($pjHtml)->not->toContain('data-nav="backup"');
    $memberHtml = $this->actingAs($s['member'])->get('/dashboard')->content();
    expect($memberHtml)->toContain('Anggota')
        ->and($memberHtml)->not->toContain('data-nav="roles"')
        ->and($memberHtml)->not->toContain('data-nav="settings"');
});

test('nama tampilan Penanggung Jawab memakai slug stabil', function () {
    $s = seedLevels();
    expect($s['penanggung']->role->slug)->toBe('penanggung-jawab')
        ->and($s['penanggung']->role->name)->toBe('Penanggung Jawab');
});

test('member hanya baca, tulis selalu 403', function () {
    $s = seedLevels();
    $this->actingAs($s['member'])->getJson('/dashboard/members')->assertOk();
    $this->actingAs($s['member'])->postJson('/dashboard/members', [
        'name' => 'Coba', 'division' => 'Programming', 'role' => 'Anggota',
    ])->assertForbidden();
    $this->actingAs($s['member'])->postJson('/dashboard/works', [
        'title' => 'Coba', 'division' => 'desain',
    ])->assertForbidden();
    $this->actingAs($s['member'])->deleteJson('/dashboard/users/'.$s['dev']->id)->assertForbidden();
});

test('impor csv menolak duplikat dan developer terakhir dilindungi', function () {
    $s = seedLevels();
    $file = UploadedFile::fake()->createWithContent('akun.csv', "username,nama,level,divisi\ndev.utama,Nama Baru,Developer,Jurnalistik\ndev.utama,Nama Kembar,Member,Programming\n");
    $prev = $this->actingAs($s['dev'])->post('/dashboard/users/import/preview', ['file' => $file])
        ->assertOk()->json('data');
    expect(collect($prev)->where('valid', false)->count())->toBeGreaterThanOrEqual(1);

    // Nonaktifkan satu-satunya developer lain? dev.utama satu-satunya -> 422.
    $this->actingAs($s['dev'])->putJson('/dashboard/users/'.$s['dev']->id, [
        'username' => $s['dev']->username, 'name' => $s['dev']->name,
        'role_id' => $s['dev']->role_id, 'is_active' => false,
    ])->assertStatus(422);
    $this->actingAs($s['dev'])->deleteJson('/dashboard/users/'.$s['dev']->id)->assertStatus(422);

    $this->actingAs($s['dev'])->postJson('/dashboard/users/import', [
        'rows' => [[
            'username' => $s['dev']->username,
            'nama' => 'Dev Baru',
            'level' => 'Member',
            'divisi' => '',
        ]],
    ])->assertOk()->assertJsonPath('data.0.status', 'gagal');
    expect($s['dev']->fresh()->role->slug)->toBe('developer');
});

test('pengguna tanpa izin tidak dapat mengubah akun target atau menaikkan role', function () {
    $s = seedLevels();
    $originalRoleId = $s['member']->role_id;

    $this->actingAs($s['penanggung'])->putJson('/dashboard/users/'.$s['member']->id, [
        'username' => $s['member']->username,
        'name' => 'Nama Diubah Tanpa Izin',
        'role_id' => $s['dev']->role_id,
        'is_active' => true,
    ])->assertForbidden();

    $this->assertDatabaseHas('users', [
        'id' => $s['member']->id,
        'name' => $s['member']->name,
        'role_id' => $originalRoleId,
    ]);
});

test('field tambahan pada permintaan akun tidak mengubah izin role', function () {
    $s = seedLevels();
    $role = $s['member']->role;
    $permissionsBefore = $role->permissions()->pluck('permissions.id')->all();
    $elevatedPermissions = Permission::whereIn('name', [
        'users.manage',
        'roles.manage',
        'backup.manage',
    ])->pluck('id')->all();

    $this->actingAs($s['dev'])->putJson('/dashboard/users/'.$s['member']->id, [
        'username' => $s['member']->username,
        'name' => $s['member']->name,
        'role_id' => $role->id,
        'permissions' => $elevatedPermissions,
        'is_developer' => true,
    ])->assertOk();

    expect($role->fresh()->permissions()->pluck('permissions.id')->all())->toBe($permissionsBefore)
        ->and($s['member']->fresh()->isDeveloper())->toBeFalse();
});

test('password tersimpan sebagai hash bukan plaintext', function () {
    $s = seedLevels();
    expect($s['dev']->password)->not->toBe($s['passwords']['dev']);
    expect(Hash::check($s['passwords']['dev'], $s['dev']->password))->toBeTrue();
});

test('pembuatan akun menolak password pendek dan password umum', function () {
    $s = seedLevels();
    $payload = [
        'username' => 'akun.baru',
        'name' => 'Akun Baru',
        'role_id' => $s['member']->role_id,
    ];

    $this->actingAs($s['dev'])->postJson('/dashboard/users', $payload + [
        'password' => 'pendek123',
    ])->assertUnprocessable()->assertJsonValidationErrors('password');
    $this->actingAs($s['dev'])->postJson('/dashboard/users', $payload + [
        'password' => 'password123456789',
    ])->assertUnprocessable()->assertJsonValidationErrors('password');
    $this->actingAs($s['dev'])->postJson('/dashboard/users', $payload + [
        'password' => 'unik-panjang-aman-2026',
    ])->assertCreated();
});

test('developer me-reset password permanen, langsung bisa dipakai login', function () {
    $s = seedLevels();
    // Penanggung Jawab tidak boleh reset (403).
    $this->actingAs($s['penanggung'])->postJson('/dashboard/users/'.$s['member']->id.'/reset-password', ['password' => 'sementara-123'])
        ->assertForbidden();

    // Developer reset untuk member: terlalu pendek ditolak, sisanya langsung permanen.
    $this->actingAs($s['dev'])->postJson('/dashboard/users/'.$s['member']->id.'/reset-password', ['password' => 'sement'])
        ->assertStatus(422);
    $this->actingAs($s['dev'])->postJson('/dashboard/users/'.$s['member']->id.'/reset-password', ['password' => $s['passwords']['member']])
        ->assertStatus(422);
    $this->actingAs($s['dev'])->postJson('/dashboard/users/'.$s['member']->id.'/reset-password', ['password' => 'passwordpassword'])
        ->assertStatus(422);
    $this->actingAs($s['dev'])->postJson('/dashboard/users/'.$s['member']->id.'/reset-password', ['password' => 'sementara-1234'])
        ->assertOk();

    // Developer tidak bisa mereset akunnya sendiri lewat endpoint ini.
    $this->actingAs($s['dev'])->postJson('/dashboard/users/'.$s['dev']->id.'/reset-password', ['password' => 'sementara-1234'])
        ->assertStatus(422);

    // Keluar dulu agar bisa menguji alur login (route login memakai middleware guest).
    $this->post('/logout')->assertRedirect(route('login'));

    // Password lama tak berlaku, yang baru langsung masuk dashboard (tanpa ganti paksa).
    $this->post('/login', ['username' => $s['member']->username, 'password' => $s['passwords']['member']]);
    $this->assertGuest();
    $this->post('/login', ['username' => $s['member']->username, 'password' => 'sementara-1234'])
        ->assertRedirect(route('dashboard.index'));
    $this->assertAuthenticated();
    $this->get('/dashboard')->assertOk();
});

test('reset password mencabut seluruh sesi pengguna target', function () {
    config(['session.driver' => 'database']);
    $s = seedLevels();
    DB::table('sessions')->insert([
        ['id' => str_repeat('a', 40), 'user_id' => $s['member']->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => str_repeat('b', 40), 'user_id' => $s['member']->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp],
    ]);

    $this->actingAs($s['dev'])->postJson('/dashboard/users/'.$s['member']->id.'/reset-password', [
        'password' => 'password-baru-aman',
    ])->assertOk();

    expect(DB::table('sessions')->where('user_id', $s['member']->id)->count())->toBe(0);
});
