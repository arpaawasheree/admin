<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Konfigurasi host untuk addon Music Player. Addon tidak membaca konfigurasi
 * Laravel; host hanya memberitahu URL data, tema, dan kunci preferensi.
 */
class MusicPlayerHost
{
    /** @return array<string, mixed> */
    public function configFor(Request $request, string $area): array
    {
        $dashboard = $area === 'dashboard';
        $features = (array) config('music.player.features', []);

        return [
            'area' => $dashboard ? 'dashboard' : 'public',
            'source' => [
                'listUrl' => $dashboard
                    ? route('dashboard.music.tracks')
                    : route('music.public.tracks'),
            ],
            'appearance' => [
                'theme' => 'ninja',
                'tone' => $dashboard ? 'auto' : 'light',
                'fallbackArtworkUrl' => asset('images/logo-administrator-transparan.png'),
            ],
            'features' => [
                'playlist' => (bool) ($features['playlist'] ?? true),
                'lyrics' => (bool) ($features['lyrics'] ?? true),
                'progress' => (bool) ($features['progress'] ?? true),
                'notifications' => (bool) ($features['notifications'] ?? true),
                'shuffle' => (bool) ($features['shuffle'] ?? true),
                'equalizer' => (bool) ($features['equalizer'] ?? true),
                'waveform' => (bool) ($features['waveform'] ?? true),
                'mediaSession' => (bool) ($features['mediaSession'] ?? true),
            ],
            'behavior' => [
                'storageKey' => $dashboard ? 'smaga.music.dashboard.v1' : 'smaga.music.public.v1',
                'rememberVolume' => true,
                'rememberPosition' => true,
                'restorePaused' => true,
            ],
        ];
    }
}
