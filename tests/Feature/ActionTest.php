<?php

use App\Models\Aspiration;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Work;
use Database\Seeders\LevelAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('aksi ubah mengembalikan JSON dan mengubah database', function () {
    $dev = makeAdmin();
    $m = Member::create(['name' => 'Lama', 'division' => 'Programming', 'role' => 'Anggota', 'visible' => true]);
    $this->actingAs($dev)->getJson('/dashboard/members/'.$m->id)->assertOk()->assertJsonPath('data.name', 'Lama');
    $this->actingAs($dev)->putJson('/dashboard/members/'.$m->id, [
        'name' => 'Baru', 'division' => 'Jurnalistik', 'role' => 'Sekretaris',
    ])->assertOk()->assertJsonPath('data.name', 'Baru');
    expect(Member::find($m->id)->name)->toBe('Baru');

    $w = Work::create(['title' => 'Lama', 'slug' => 'lama', 'division' => 'desain']);
    $this->actingAs($dev)->putJson('/dashboard/works/'.$w->id, ['title' => 'Revisi', 'division' => 'desain'])->assertOk();
    expect(Work::find($w->id)->title)->toBe('Revisi');
});

test('aksi hapus mengembalikan JSON dan menghapus database', function () {
    $dev = makeAdmin();
    $w = Work::create(['title' => 'Hapus Saya', 'slug' => 'hapus-saya', 'division' => 'desain']);
    $this->actingAs($dev)->deleteJson('/dashboard/works/'.$w->id)->assertOk()->assertJsonPath('ok', true);
    expect(Work::find($w->id))->toBeNull();

    $m = Member::create(['name' => 'Hilang', 'division' => 'Programming', 'role' => 'Anggota', 'visible' => true]);
    $this->actingAs($dev)->deleteJson('/dashboard/members/'.$m->id)->assertOk();
    expect(Member::find($m->id))->toBeNull();
});

test('aksi tandai dibaca mengubah read_at aspirasi', function () {
    $dev = makeAdmin();
    $this->postJson('/aspirasi', ['message' => 'Pesan cukup panjang untuk dibaca.', 'website' => ''])->assertOk();
    $asp = Aspiration::first();
    $this->actingAs($dev)->patchJson('/dashboard/inbox/aspirasi/'.$asp->id)->assertOk();
    expect(Aspiration::find($asp->id)->read_at)->not->toBeNull();
});

test('validasi 422 berbentuk JSON errors per kolom', function () {
    $dev = makeAdmin();
    $res = $this->actingAs($dev)->postJson('/dashboard/members', ['name' => '', 'division' => 'Ngawur', 'role' => 'Anggota']);
    $res->assertStatus(422)->assertJsonValidationErrors('division');
    $res2 = $this->actingAs($dev)->postJson('/dashboard/works', ['title' => '', 'division' => 'ngawur']);
    $res2->assertStatus(422)->assertJsonValidationErrors('division');
});

test('tanpa izin aksi tulis ditolak 403 dan data utuh', function () {
    $dev = makeAdmin();
    $m = Member::create(['name' => 'Utuh', 'division' => 'Programming', 'role' => 'Anggota', 'visible' => true]);
    $viewer = makeAdmin([], ['dashboard.view', 'members.view', 'gallery.view']);
    $this->actingAs($viewer)->putJson('/dashboard/members/'.$m->id, ['name' => 'Curi', 'division' => 'Programming', 'role' => 'Anggota'])->assertForbidden();
    $this->actingAs($viewer)->deleteJson('/dashboard/members/'.$m->id)->assertForbidden();
    $this->actingAs($viewer)->postJson('/dashboard/members', ['name' => 'X', 'division' => 'Programming', 'role' => 'Anggota'])->assertForbidden();
    expect(Member::find($m->id)->name)->toBe('Utuh');
});

test('nonaktifkan akun terakhir developer ditolak dan akun tetap aktif', function () {
    $s = seedLevelsForAction();
    $this->actingAs($s['dev'])->putJson('/dashboard/users/'.$s['dev']->id, [
        'username' => $s['dev']->username, 'name' => $s['dev']->name,
        'role_id' => $s['dev']->role_id, 'is_active' => false,
    ])->assertStatus(422);
    expect(User::find($s['dev']->id)->isActive())->toBeTrue();
});

function seedLevelsForAction(): array
{
    foreach (array_keys(LevelAccessSeeder::PERMISSIONS) as $name) {
        Permission::firstOrCreate(['name' => $name]);
    }
    $role = Role::firstOrCreate(['slug' => 'developer'], ['name' => 'Developer']);
    $role->permissions()->sync(Permission::pluck('id')->all());
    $u = User::create([
        'username' => 'dev.aksi', 'name' => 'Dev Aksi', 'email' => 'dev.aksi@accounts.local',
        'password' => Hash::make(Str::random(40)),
        'role_id' => $role->id, 'is_active' => true, 'status' => 'active',
    ]);

    return ['dev' => $u];
}
