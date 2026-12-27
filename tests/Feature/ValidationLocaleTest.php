<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

// Bug yang diperbaiki 6 Des 2026: tanpa lang/id, locale id jatuh ke en
// sehingga form admin menampilkan "The name field is required."
test('pesan validasi tampil dalam bahasa Indonesia dan memakai label field', function () {
    $dev = makeAdmin();

    $res = $this->actingAs($dev)->post('/dashboard/members', []);
    $res->assertStatus(302)->assertSessionHasErrors(['name', 'division', 'role']);

    $errors = session('errors')->getBag('default');
    expect(Str::lower($errors->first('name')))->toContain('nama wajib diisi');
    expect(Str::lower($errors->first('division')))->toContain('divisi wajib diisi');
});

test('label validasi untuk berkas memakai nama Indonesia, bukan key mentah', function () {
    $dev = makeAdmin();

    $res = $this->actingAs($dev)->post('/dashboard/media', []);
    $res->assertStatus(302)->assertSessionHasErrors('files');

    $errors = session('errors')->getBag('default');
    expect(Str::lower($errors->first('files')))->toContain('berkas wajib diisi');
});
