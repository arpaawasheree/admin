<?php

use App\Models\ActivityLog;
use App\Models\RecruitmentApplication;
use App\Models\RecruitmentQuestion;
use App\Models\Setting;
use Database\Seeders\RecruitmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function seedRecruitment(): void
{
    (new RecruitmentSeeder)->run();
}

function openRecruitment(): void
{
    Setting::updateOrCreate(['key' => 'recruitment_open'], ['value' => '1']);
}

test('tutup tampil pesan ditutup, buka tampil formulir dinamis', function () {
    seedRecruitment();
    $this->get('/pendaftaran')->assertOk()
        ->assertSee('Telah Ditutup')
        ->assertDontSee('id="recForm"');
    openRecruitment();
    $this->get('/pendaftaran')->assertOk()
        ->assertSee('id="recForm"', false)
        ->assertSee('Divisi yang ingin dipilih');
});

test('POST ditutup ditolak 403 walau form lama terbuka', function () {
    seedRecruitment();
    $q = RecruitmentQuestion::first();
    $this->postJson('/pendaftaran', ['q_'.$q->id => 'Isi', 'website' => ''])
        ->assertStatus(403)->assertJsonPath('message', 'Pendaftaran sedang ditutup.');
    expect(RecruitmentApplication::count())->toBe(0);
});

test('validasi dinamis dan jawaban tersimpan sebagai salinan', function () {
    seedRecruitment();
    openRecruitment();
    $nama = RecruitmentQuestion::where('label', 'Nama')->first();
    // Wajib kosong -> 422 per kolom.
    $this->postJson('/pendaftaran', ['website' => ''])->assertStatus(422)->assertJsonValidationErrors('q_'.$nama->id);
    // Select di luar opsi -> 422.
    $divisi = RecruitmentQuestion::where('label', 'Divisi yang ingin dipilih')->first();
    $payload = ['website' => '', 'q_'.$nama->id => 'Sinta', 'q_'.$divisi->id => 'Ngawur'];
    $this->postJson('/pendaftaran', $payload)->assertStatus(422)->assertJsonValidationErrors('q_'.$divisi->id);

    $payload['q_'.$divisi->id] = 'Programming';
    foreach (RecruitmentQuestion::whereIn('label', ['Kelas', 'Alasan memilih Administrator'])->get() as $req) {
        $payload['q_'.$req->id] = $req->label === 'Kelas' ? 'XI-1' : 'Ingin belajar.';
    }
    $this->postJson('/pendaftaran', $payload)->assertOk()->assertJsonPath('ok', true);
    $app = RecruitmentApplication::first();
    expect($app->answers[0]['label'])->toBe('Nama')
        ->and($app->answers[0]['answer'])->toBe('Sinta')
        ->and(ActivityLog::where('action', 'recruitment.apply')->exists())->toBeFalse();

    // Ubah/hapus pertanyaan tidak merusak jawaban lama.
    $dev = makeAdmin();
    $this->actingAs($dev)->putJson('/dashboard/recruitment/questions/'.$nama->id, [
        'label' => 'Nama Lengkap', 'type' => 'text',
    ])->assertOk();
    $this->actingAs($dev)->deleteJson('/dashboard/recruitment/questions/'.$divisi->id)->assertOk();
    expect(RecruitmentApplication::first()->answers[0]['label'])->toBe('Nama');
});

test('opsi kosong diabaikan untuk pertanyaan selain select', function () {
    $dev = makeAdmin();

    $created = $this->actingAs($dev)->postJson('/dashboard/recruitment/questions', [
        'label' => 'Catatan tambahan',
        'type' => 'text',
        'options' => [''],
    ])->assertCreated();

    $question = RecruitmentQuestion::findOrFail($created->json('data.id'));
    expect($question->options)->toBeNull();

    $this->actingAs($dev)->putJson('/dashboard/recruitment/questions/'.$question->id, [
        'label' => 'Catatan tambahan',
        'type' => 'textarea',
        'options' => [''],
    ])->assertOk()->assertJsonPath('data.options', null);

    expect($question->fresh()->type)->toBe('textarea')
        ->and($question->fresh()->options)->toBeNull();

    $this->actingAs($dev)->postJson('/dashboard/recruitment/questions', [
        'label' => 'Pilihan divisi',
        'type' => 'select',
        'options' => [''],
    ])->assertJsonValidationErrors('options.0');

    $this->assertDatabaseCount('recruitment_questions', 1);
});

test('tanpa IP dan user-agent tersimpan', function () {
    seedRecruitment();
    openRecruitment();
    $cols = Schema::getColumnListing('recruitment_applications');
    expect($cols)->not->toContain('ip_address', 'ip', 'user_agent');
});

test('izin per level dan honeypot', function () {
    seedRecruitment();
    $member = makeAdmin([], ['dashboard.view', 'members.view']);
    $this->actingAs($member)->getJson('/dashboard/recruitment/questions')->assertForbidden();
    $this->actingAs($member)->postJson('/dashboard/recruitment/questions', ['label' => 'X', 'type' => 'text'])->assertForbidden();

    // Honeypot terisi: sukses palsu tanpa menyimpan.
    openRecruitment();
    $q = RecruitmentQuestion::first();
    $this->postJson('/pendaftaran', ['q_'.$q->id => 'Bot', 'website' => 'http://spam.bot'])->assertOk();
    expect(RecruitmentApplication::count())->toBe(0);
});

test('jadwal otomatis membuka dan menutup tanpa ubah saklar', function () {
    Storage::fake('public');
    seedRecruitment();
    $dev = makeAdmin();
    // Saklar ON + berakhir kemarin = tertutup; label tombol ikut.
    $this->actingAs($dev)->putJson('/dashboard/recruitment/status', [
        'open' => true, 'ends_at' => now()->subDay()->format('Y-m-d H:i:s'),
    ])->assertOk();
    $this->get('/')->assertSee('Pendaftaran Ditutup');
    $this->postJson('/pendaftaran', ['website' => ''])->assertStatus(403);

    // Saklar ON + mulai besok = tertutup + hitung mundur buka.
    $this->actingAs($dev)->putJson('/dashboard/recruitment/status', [
        'open' => true,
        'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'ends_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
    ])->assertOk();
    $this->get('/')->assertSee('Pendaftaran Ditutup')->assertSee('Dibuka');

    // Rentang mencakup kini = buka + hitung mundur tutup.
    $this->actingAs($dev)->putJson('/dashboard/recruitment/status', [
        'open' => true,
        'starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
        'ends_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
    ])->assertOk();
    $html = $this->get('/')->assertOk()->content();
    expect($html)->toContain('Gabung Sekarang')->and($html)->toContain('Ditutup');
});

test('status butuh recruitment.manage, baca cukup recruitment.view', function () {
    seedRecruitment();
    $viewer = makeAdmin([], ['dashboard.view', 'recruitment.view']);
    $this->actingAs($viewer)->getJson('/dashboard/recruitment/status')->assertOk();
    $this->actingAs($viewer)->putJson('/dashboard/recruitment/status', ['open' => true])->assertForbidden();
    $dev = makeAdmin();
    $this->actingAs($dev)->putJson('/dashboard/recruitment/status', ['open' => true])->assertOk();
    expect(Setting::where('key', 'recruitment_open')->value('value'))->toBe('1');
});

test('pendaftar terbaca, ditandai, dan dihapus', function () {
    seedRecruitment();
    openRecruitment();
    $dev = makeAdmin();
    $qs = RecruitmentQuestion::where('is_active', true)->get()->keyBy('label');
    $payload = ['website' => '', 'q_'.$qs['Nama']->id => 'Dito', 'q_'.$qs['Kelas']->id => 'XI-1',
        'q_'.$qs['Divisi yang ingin dipilih']->id => 'Programming', 'q_'.$qs['Alasan memilih Administrator']->id => 'Ingin belajar.'];
    $this->postJson('/pendaftaran', $payload)->assertOk();
    $id = RecruitmentApplication::first()->id;
    expect(RecruitmentApplication::first()->read_at)->toBeNull();
    $this->actingAs($dev)->getJson('/dashboard/recruitment/applications/'.$id)->assertOk();
    expect(RecruitmentApplication::find($id)->read_at)->not->toBeNull();
    $this->actingAs($dev)->deleteJson('/dashboard/recruitment/applications/'.$id)->assertOk();
    expect(RecruitmentApplication::count())->toBe(0);
});
