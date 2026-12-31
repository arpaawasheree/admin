<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('dashboard game launcher offers four games', function () {
    $permission = Permission::firstOrCreate(['name' => 'dashboard.view']);
    $role = Role::create(['name' => 'Game '.Str::random(8)]);
    $role->permissions()->sync([$permission->id]);
    $viewer = User::create([
        'username' => 'game.'.Str::lower(Str::random(8)),
        'name' => 'Game Test',
        'email' => Str::random(8).'@smaga.local',
        'password' => Hash::make('rahasia-123'),
        'role_id' => $role->id,
        'is_active' => true,
        'status' => 'active',
    ]);

    $this->actingAs($viewer)->get('/dashboard')
        ->assertOk()
        ->assertSee('data-game="flappy"', false)
        ->assertSee('data-game="2048"', false)
        ->assertSee('data-game="snake"', false)
        ->assertSee('data-game="sliding"', false)
        ->assertSee('data-pause', false)
        ->assertSee('Tutup permainan');
});

test('public Artikel links include the hidden typing challenge trigger', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('data-typing-challenge-trigger', false)
        ->assertSee('href="'.route('works', ['filter' => 'artikel']).'"', false)
        ->assertSee('typing-challenge', false);
});
