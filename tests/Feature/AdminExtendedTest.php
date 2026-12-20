<?php

use App\Models\Aspiration;
use App\Models\Member;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('pengelola konten bisa kelola karya tapi tidak bisa kelola pengguna', function () {
    $editor = makeAdmin([], ['dashboard.view', 'works.view', 'works.manage']);
    $this->actingAs($editor)->postJson('/dashboard/works', [
        'title' => 'Karya Editor', 'division' => 'desain',
    ])->assertCreated();
    $this->actingAs($editor)->getJson('/dashboard/users')->assertForbidden();
    $this->actingAs($editor)->get('/dashboard/users')->assertForbidden();
});

test('viewer hanya bisa buka dashboard, ditolak di tempat lain', function () {
    $viewer = makeAdmin([], ['dashboard.view']);
    $this->actingAs($viewer)->get('/dashboard')->assertOk();
    $this->actingAs($viewer)->getJson('/dashboard/members')->assertForbidden();
    $this->actingAs($viewer)->get('/dashboard/media')->assertForbidden();
});

test('karya bisa diupdate dan slug unik otomatis', function () {
    $user = makeAdmin();
    $a = $this->actingAs($user)->postJson('/dashboard/works', [
        'title' => 'Judul Sama', 'division' => 'desain',
    ])->assertCreated()->json('data');
    $b = $this->actingAs($user)->postJson('/dashboard/works', [
        'title' => 'Judul Sama', 'division' => 'desain',
    ])->assertCreated()->json('data');
    expect($a['slug'])->not->toBe($b['slug']);

    $this->actingAs($user)->putJson('/dashboard/works/'.$a['id'], [
        'title' => 'Judul Sama Revisi', 'division' => 'desain',
    ])->assertOk()->assertJsonPath('data.title', 'Judul Sama Revisi');
});

test('login di-throttle setelah 5x gagal', function () {
    $user = makeAdmin();
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/login', ['username' => $user->username, 'password' => 'salah']);
    }
    $this->postJson('/login', ['username' => $user->username, 'password' => 'salah'])
        ->assertStatus(429);
});

test('upload menolak file kebesaran dan tipe bebas', function () {
    Storage::fake('public');
    $user = makeAdmin();
    $big = UploadedFile::fake()->image('besar.jpg', 100, 100)->size(6000);
    $this->actingAs($user)->post('/dashboard/media', ['files' => [$big]])
        ->assertStatus(302)->assertSessionHasErrors('files.0');
});

test('aspirasi bisa dibaca, ditandai, dan dihapus dari inbox', function () {
    $user = makeAdmin();
    $this->postJson('/aspirasi', ['message' => 'Pesan inbox yang cukup panjang.', 'website' => ''])->assertOk();
    $id = Aspiration::first()->id;
    $this->actingAs($user)->getJson('/dashboard/inbox/aspirasi?filter=unread')->assertOk();
    $this->actingAs($user)->patchJson('/dashboard/inbox/aspirasi/'.$id)->assertOk();
    expect(Aspiration::first()->read_at)->not->toBeNull();
    $this->actingAs($user)->deleteJson('/dashboard/inbox/aspirasi/'.$id)->assertOk();
    expect(Aspiration::count())->toBe(0);
});

test('anggota bisa CRUD dan filter divisi', function () {
    $user = makeAdmin();
    $m = $this->actingAs($user)->postJson('/dashboard/members', [
        'name' => 'Anggota Rutin', 'division' => 'Programming', 'role' => 'Anggota',
    ])->assertCreated()->json('data');
    $this->actingAs($user)->getJson('/dashboard/members?division=Programming')->assertOk();
    $this->actingAs($user)->deleteJson('/dashboard/members/'.$m['id'])->assertOk();
    expect(Member::count())->toBe(0);
});

test('settings bisa dibaca dan diubah', function () {
    $user = makeAdmin();
    $this->actingAs($user)->getJson('/dashboard/settings')->assertOk();
    $this->actingAs($user)->putJson('/dashboard/settings', [
        'settings' => [['key' => 'site_name', 'value' => 'Administrator Smaga']],
    ])->assertOk();
    expect(Setting::where('key', 'site_name')->first()->value)->toBe('Administrator Smaga');
});
