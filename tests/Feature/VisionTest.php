<?php

use App\Models\ChairMessage;
use App\Models\VisionItem;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('visi misi bisa CRUD dengan batas teks', function () {
    $dev = makeAdmin();
    $a = $this->actingAs($dev)->postJson('/dashboard/vision', [
        'type' => 'misi', 'headline' => 'Judul Misi', 'body' => 'Isi misi.',
    ])->assertCreated()->json('data');
    expect($a['headline'])->toBe('Judul Misi');

    $this->actingAs($dev)->postJson('/dashboard/vision', [
        'type' => 'misi', 'headline' => str_repeat('x', 101), 'body' => 'Isi.',
    ])->assertStatus(422);
    $this->actingAs($dev)->postJson('/dashboard/vision', [
        'type' => 'visi', 'headline' => 'J', 'body' => str_repeat('y', 241),
    ])->assertStatus(422);

    $this->actingAs($dev)->putJson('/dashboard/vision/'.$a['id'], [
        'type' => 'misi', 'headline' => 'Judul Revisi', 'body' => 'Isi.', 'visible' => false,
    ])->assertOk();
    $this->actingAs($dev)->deleteJson('/dashboard/vision/'.$a['id'])->assertOk();
    expect(VisionItem::count())->toBe(0);
});

test('urutan visi bisa digeser naik turun', function () {
    $dev = makeAdmin();
    $a = $this->actingAs($dev)->postJson('/dashboard/vision', [
        'type' => 'visi', 'headline' => 'Pertama', 'body' => 'Isi.', 'order' => 0,
    ])->assertCreated()->json('data');
    $b = $this->actingAs($dev)->postJson('/dashboard/vision', [
        'type' => 'visi', 'headline' => 'Kedua', 'body' => 'Isi.', 'order' => 1,
    ])->assertCreated()->json('data');
    $this->actingAs($dev)->patchJson('/dashboard/vision/'.$b['id'].'/move', ['direction' => 'up'])->assertOk();
    expect(VisionItem::find($b['id'])->order)->toBeLessThanOrEqual(VisionItem::find($a['id'])->order);
});

test('pesan ketua bisa disimpan dan inisial otomatis', function () {
    $dev = makeAdmin();
    $this->actingAs($dev)->putJson('/dashboard/vision/chair', [
        'quote' => 'Kutipan baru.', 'name' => 'Budi Santoso', 'title' => 'Ketua',
    ])->assertOk();
    $chair = ChairMessage::first();
    expect($chair->quote)->toBe('Kutipan baru.')->and($chair->initials())->toBe('BS');
    $this->get('/visi-misi')->assertSee('Budi Santoso');
});

test('tanpa vision.manage ditolak, penanggung jawab boleh', function () {
    $dev = makeAdmin();
    $member = makeAdmin([], ['dashboard.view', 'members.view']);
    $this->actingAs($member)->getJson('/dashboard/vision')->assertForbidden();
    $this->actingAs($member)->postJson('/dashboard/vision', ['type' => 'misi', 'headline' => 'X', 'body' => 'Y'])->assertForbidden();

    $pj = makeAdmin([], ['dashboard.view', 'vision.manage']);
    $this->actingAs($pj)->getJson('/dashboard/vision')->assertOk();
});

test('halaman visi publik fallback bila DB kosong, DB bila ada', function () {
    $this->get('/visi-misi')->assertOk()->assertSee('Belajar, berproses, lalu membagikan dampak.');
    $dev = makeAdmin();
    $this->actingAs($dev)->postJson('/dashboard/vision', [
        'type' => 'visi', 'headline' => 'Visi DB Unik', 'body' => 'Isi DB.',
    ])->assertCreated();
    $this->actingAs($dev)->postJson('/dashboard/vision', [
        'type' => 'visi', 'headline' => 'Visi Kedua DB', 'body' => 'Isi DB.',
    ])->assertCreated();
    $this->get('/visi-misi')->assertSee('Visi DB Unik')->assertSee('02');
});
