<?php

use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('backup csv dan json mengecualikan kolom sensitif', function () {
    $dev = makeAdmin();
    $dev->role()->update(['name' => 'Developer', 'slug' => 'developer']);
    $dev->refresh();
    $csv = $this->actingAs($dev)->get('/dashboard/backup/roles.csv')->assertOk()->streamedContent();
    expect($csv)->not->toContain('password_hash')
        ->and($csv)->not->toContain('remember_token');
    $head = explode("\n", trim($csv))[0];
    $cols = str_getcsv($head);
    expect($cols)->not->toContain('password', 'password_hash', 'remember_token');

    $json = $this->actingAs($dev)->getJson('/dashboard/backup/roles.json')->assertOk()->json();
    expect($json['columns'])->not->toContain('password', 'password_hash', 'remember_token');
    $this->actingAs($dev)->getJson('/dashboard/backup')->assertOk()
        ->assertJsonMissing(['table' => 'users']);
    $this->actingAs($dev)->get('/dashboard/backup/users.csv')->assertNotFound();
});

test('backup zip memuat semua tabel dan tanpa izin ditolak', function () {
    $dev = makeAdmin();
    $dev->role()->update(['name' => 'Developer', 'slug' => 'developer']);
    $dev->refresh();
    $this->actingAs($dev)->get('/dashboard/backup/all.zip')->assertOk()
        ->assertHeader('content-type', 'application/zip');

    $viewer = makeAdmin([], ['dashboard.view']);
    $this->actingAs($viewer)->getJson('/dashboard/backup')->assertForbidden();
    $this->actingAs($viewer)->get('/dashboard/backup/users.csv')->assertForbidden();
});

test('backup tidak mengubah atau menghapus data', function () {
    $dev = makeAdmin();
    $dev->role()->update(['name' => 'Developer', 'slug' => 'developer']);
    $dev->refresh();
    $before = User::count();
    $this->actingAs($dev)->get('/dashboard/backup/roles.csv')->assertOk();
    $this->actingAs($dev)->get('/dashboard/backup/all.zip')->assertOk();
    expect(User::count())->toBe($before);
});

test('backup CSV menetralkan teks formula spreadsheet', function () {
    $dev = makeAdmin();
    $dev->role()->update(['name' => 'Developer', 'slug' => 'developer']);
    Work::create([
        'title' => '=HYPERLINK("https://example.test")',
        'slug' => 'backup-formula',
        'division' => 'programming',
    ]);

    $csv = $this->actingAs($dev)->get('/dashboard/backup/works.csv')->assertOk()->streamedContent();
    $rows = array_map('str_getcsv', preg_split('/\r\n|\n|\r/', trim($csv)));
    $titleColumn = array_search('title', $rows[0], true);

    expect($titleColumn)->not->toBeFalse()
        ->and(str_starts_with($rows[1][$titleColumn], "'="))->toBeTrue();
});
