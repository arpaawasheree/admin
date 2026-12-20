<?php

use App\Models\Announcement;
use App\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('faq bisa CRUD dan digeser urutannya', function () {
    $dev = makeAdmin();
    $a = $this->actingAs($dev)->postJson('/dashboard/faqs', ['q' => 'Apa ini?', 'a' => 'Ini itu.'])->assertCreated()->json('data');
    $b = $this->actingAs($dev)->postJson('/dashboard/faqs', ['q' => 'Siapa itu?', 'a' => 'Itu dia.'])->assertCreated()->json('data');

    $this->actingAs($dev)->patchJson('/dashboard/faqs/'.$b['id'].'/move', ['direction' => 'up'])->assertOk();
    expect(Faq::find($b['id'])->order)->toBeLessThanOrEqual(Faq::find($a['id'])->order);

    $this->actingAs($dev)->putJson('/dashboard/faqs/'.$a['id'], ['q' => 'Apa ini?', 'a' => 'Revisi.', 'visible' => false])->assertOk();
    $this->actingAs($dev)->deleteJson('/dashboard/faqs/'.$a['id'])->assertOk();
    expect(Faq::count())->toBe(1);
});

test('faq validasi dan izin non-pengelola ditolak', function () {
    $dev = makeAdmin();
    $this->actingAs($dev)->postJson('/dashboard/faqs', ['q' => '', 'a' => ''])->assertStatus(422);

    $viewer = makeAdmin([], ['dashboard.view', 'members.view']);
    $this->actingAs($viewer)->getJson('/dashboard/faqs')->assertForbidden();
    $this->actingAs($viewer)->postJson('/dashboard/faqs', ['q' => 'X?', 'a' => 'Y.'])->assertForbidden();
});

test('pengumuman CRUD dengan rentang tanggal dan scope aktif', function () {
    $dev = makeAdmin();
    $this->actingAs($dev)->postJson('/dashboard/announcements', [
        'title' => 'Tautan Berbahaya',
        'link' => 'javascript:alert(1)',
    ])->assertUnprocessable()->assertJsonValidationErrors('link');

    $created = $this->actingAs($dev)->postJson('/dashboard/announcements', [
        'title' => 'Pendaftaran dibuka', 'message' => 'Segera daftar.',
        'starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
        'ends_at' => now()->addDay()->format('Y-m-d H:i:s'),
    ])->assertCreated()->json('data');

    $this->actingAs($dev)->postJson('/dashboard/announcements', [
        'title' => 'X', 'ends_at' => now()->subDay()->format('Y-m-d H:i:s'),
        'starts_at' => now()->format('Y-m-d H:i:s'),
    ])->assertStatus(422);

    expect(Announcement::active()->count())->toBe(1);
    $this->actingAs($dev)->putJson('/dashboard/announcements/'.$created['id'], [
        'title' => 'Pendaftaran dibuka', 'is_active' => false,
    ])->assertOk();
    expect(Announcement::active()->count())->toBe(0);
});

test('halaman faq publik memakai fallback bila DB kosong', function () {
    $this->get('/faq')->assertOk()->assertSee('Apa itu Administrator Smaga?');
});

test('faq dan banner DB tampil di situs publik', function () {
    Storage::fake('public');
    $dev = makeAdmin();
    $this->actingAs($dev)->postJson('/dashboard/faqs', ['q' => 'Tanya DB Unik?', 'a' => 'Jawab DB.'])->assertCreated();
    $this->get('/faq')->assertSee('Tanya DB Unik?');

    $announcement = $this->actingAs($dev)->postJson('/dashboard/announcements', [
        'title' => 'Banner DB Unik',
        'starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
        'ends_at' => now()->addDay()->format('Y-m-d H:i:s'),
    ])->assertCreated()->json('data');
    DB::table('announcements')->where('id', $announcement['id'])->update(['link' => 'javascript:alert(1)']);
    $this->get('/')->assertSee('Banner DB Unik')->assertDontSee('javascript:alert(1)', false);
});
