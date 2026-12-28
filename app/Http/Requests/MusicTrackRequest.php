<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class MusicTrackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('music.manage') ?? false;
    }

    /** @return array<string, mixed> */
    protected function commonRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'artist' => ['required', 'string', 'max:160'],
            'album' => ['nullable', 'string', 'max:160'],
            'lyrics' => ['nullable', 'string', 'max:'.(int) config('music.max_lyrics_chars', 100000)],
            'duration' => ['nullable', 'numeric', 'min:0', 'max:86400'],
            'status' => ['required', 'string', Rule::in((array) config('music.statuses', ['draft', 'published', 'archived']))],
            'show_public' => ['sometimes', 'boolean'],
            'show_dashboard' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'cover' => ['nullable', 'file', 'max:'.(int) config('music.max_cover_kb', 2048)],
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul lagu wajib diisi.',
            'artist.required' => 'Nama artis wajib diisi.',
            'status.required' => 'Status lagu wajib dipilih.',
            'status.in' => 'Status lagu tidak dikenal.',
            'duration.numeric' => 'Durasi lagu harus berupa angka detik.',
            'audio.required' => 'Berkas audio wajib dipilih.',
            'audio.max' => 'Ukuran audio melebihi batas yang diizinkan.',
            'cover.max' => 'Ukuran cover melebihi 2 MB.',
            'cover.file' => 'Cover harus berupa berkas gambar.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'title' => 'judul lagu',
            'artist' => 'artis',
            'album' => 'album',
            'lyrics' => 'lirik',
            'duration' => 'durasi',
            'status' => 'status',
            'show_public' => 'tampil di website utama',
            'show_dashboard' => 'tampil di dashboard',
            'sort_order' => 'urutan',
            'audio' => 'berkas audio',
            'cover' => 'cover',
        ];
    }

    /** @return array<string, mixed> */
    public function normalized(): array
    {
        $data = $this->validated();

        return [
            'title' => trim((string) $data['title']),
            'artist' => trim((string) $data['artist']),
            'album' => $data['album'] ?? null,
            'lyrics' => $data['lyrics'] ?? null,
            'duration' => $data['duration'] ?? null,
            'status' => (string) $data['status'],
            'show_public' => $this->boolean('show_public'),
            'show_dashboard' => $this->boolean('show_dashboard'),
            'sort_order' => $data['sort_order'] ?? null,
        ];
    }
}
