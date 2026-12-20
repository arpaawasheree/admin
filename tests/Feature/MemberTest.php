<?php

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('anggota bisa CRUD dengan izin members.manage', function () {
    $dev = makeAdmin();
    $created = $this->actingAs($dev)->post('/dashboard/members', [
        'name' => 'Anggota Baru', 'division' => 'Programming', 'role' => 'Anggota',
    ])->assertCreated()->json('data');
    expect($created['name'])->toBe('Anggota Baru');

    $this->actingAs($dev)->put('/dashboard/members/'.$created['id'], [
        'name' => 'Anggota Revisi', 'division' => 'Jurnalistik', 'role' => 'Sekretaris',
    ])->assertOk()->assertJsonPath('data.name', 'Anggota Revisi');

    $this->actingAs($dev)->getJson('/dashboard/members?q=Revisi')->assertOk();
    $this->actingAs($dev)->deleteJson('/dashboard/members/'.$created['id'])->assertOk();
    expect(Member::count())->toBe(0);
});

test('anggota validasi divisi dan foto', function () {
    Storage::fake('public');
    $dev = makeAdmin();
    $this->actingAs($dev)->post('/dashboard/members', [
        'name' => 'X', 'division' => 'Ngawur', 'role' => 'Anggota',
    ])->assertStatus(302)->assertSessionHasErrors('division');

    $foto = UploadedFile::fake()->image('foto.jpg', 400, 400);
    $res = $this->actingAs($dev)->post('/dashboard/members', [
        'name' => 'Berfoto', 'division' => 'Jurnalistik', 'role' => 'Anggota', 'photo' => $foto,
    ])->assertCreated();
    Storage::disk('public')->assertExists($res->json('data.image'));
});

test('tanpa members.manage ditolak, viewer hanya baca', function () {
    $dev = makeAdmin();
    $m = Member::create(['name' => 'Satu', 'division' => 'Programming', 'role' => 'Anggota', 'visible' => true]);
    $viewer = makeAdmin([], ['dashboard.view', 'members.view']);
    $this->actingAs($viewer)->getJson('/dashboard/members')->assertOk();
    $this->actingAs($viewer)->postJson('/dashboard/members', ['name' => 'X', 'division' => 'Programming', 'role' => 'Anggota'])->assertForbidden();
    $this->actingAs($viewer)->deleteJson('/dashboard/members/'.$m->id)->assertForbidden();
});

test('halaman anggota publik memakai fallback bila DB kosong', function () {
    Storage::fake('public');
    $this->get('/anggota')->assertOk()->assertSee('Muhammad Farras');
});

test('anggota DB tampil di halaman publik', function () {
    Storage::fake('public');
    $dev = makeAdmin();
    $this->actingAs($dev)->post('/dashboard/members', [
        'name' => 'Publik Nongol', 'division' => 'Programming', 'role' => 'Anggota',
    ])->assertCreated();
    $this->get('/anggota')->assertSee('Publik Nongol');
});
