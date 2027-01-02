<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function makeSettingsUser(string $roleName, ?string $roleSlug): User
{
    $role = Role::create([
        'name' => $roleName.' '.Str::random(6),
        'slug' => $roleSlug,
    ]);
    $permission = Permission::firstOrCreate(['name' => 'settings.manage']);
    $role->permissions()->attach($permission);

    return User::create([
        'username' => 'settings.'.Str::lower(Str::random(8)),
        'name' => 'Settings Test',
        'email' => 'settings.'.Str::lower(Str::random(8)).'@smaga.local',
        'password' => Hash::make(Str::random(32)),
        'role_id' => $role->id,
        'is_active' => true,
        'status' => 'active',
    ]);
}

test('tab sesi hanya ditampilkan untuk Developer', function () {
    $superAdmin = makeSettingsUser('Super Admin', 'super-admin');
    $developer = makeSettingsUser('Developer', 'developer');

    $superAdminPage = $this->actingAs($superAdmin)->get('/dashboard/settings-page')->assertOk();
    expect($superAdminPage->getContent())
        ->toMatch('/<button\b(?=[^>]*\bid="tabKeamanan")(?=[^>]*\shidden(?:\s|>))[^>]*>/');

    $this->actingAs($superAdmin)->getJson('/dashboard/sessions')->assertForbidden();

    $developerPage = $this->actingAs($developer)->get('/dashboard/settings-page')->assertOk();
    expect($developerPage->getContent())
        ->not->toMatch('/<button\b(?=[^>]*\bid="tabKeamanan")(?=[^>]*\shidden(?:\s|>))[^>]*>/');
    $developerPage->assertSee('role="tab"', false)->assertSee('role="tabpanel"', false);
});

test('panel pengaturan menyertakan aksi coba lagi khusus saat pemuatan gagal', function () {
    $developer = makeSettingsUser('Developer', 'developer');

    $this->actingAs($developer)
        ->get('/dashboard/settings-page')
        ->assertOk()
        ->assertSee('aria-live="polite"', false)
        ->assertSee('retry-rec-status', false)
        ->assertSee('retry-questions', false)
        ->assertSee('retry-apps', false)
        ->assertSee('retry-sessions', false);
});
