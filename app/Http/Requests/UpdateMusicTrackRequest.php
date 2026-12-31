<?php

namespace App\Http\Requests;

class UpdateMusicTrackRequest extends MusicTrackRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge($this->commonRules(), [
            'audio' => ['nullable', 'file', 'max:'.(int) config('music.max_audio_kb', 25600)],
        ]);
    }
}
