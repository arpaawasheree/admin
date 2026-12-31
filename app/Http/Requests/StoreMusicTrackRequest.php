<?php

namespace App\Http\Requests;

class StoreMusicTrackRequest extends MusicTrackRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge($this->commonRules(), [
            'audio' => ['required', 'file', 'max:'.(int) config('music.max_audio_kb', 25600)],
            'cover' => ['nullable', 'file', 'max:'.(int) config('music.max_cover_kb', 2048)],
        ]);
    }
}
