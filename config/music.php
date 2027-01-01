<?php

return [
    /*
    | Lokasi library musik beta. Berada di luar public/ dan dilayani lewat
    | controller agar file draft tidak bisa diakses langsung lewat URL storage.
    */
    'storage_path' => env('MUSIC_STORAGE_PATH', base_path('data/music')),

    'max_audio_kb' => (int) env('MUSIC_MAX_AUDIO_KB', 25600),
    'max_cover_kb' => 2048,
    'max_lyrics_chars' => 100000,

    /*
    | Format audio yang diterima. Ekstensi dan MIME sama-sama diperiksa.
    */
    'audio_mimes' => [
        'mp3' => ['audio/mpeg', 'audio/mp3'],
        'm4a' => ['audio/mp4', 'audio/x-m4a', 'audio/m4a', 'video/mp4'],
        'ogg' => ['audio/ogg', 'application/ogg'],
        'wav' => ['audio/wav', 'audio/x-wav', 'audio/wave', 'audio/vnd.wave'],
    ],

    'statuses' => ['draft', 'published', 'archived'],

    /*
    | Batas ukuran file untuk aturan validasi Laravel (KB).
    */
    'player' => [
        'features' => [
            'playlist' => true,
            'lyrics' => true,
            'progress' => true,
            'notifications' => true,
            'shuffle' => true,
            'equalizer' => true,
            'waveform' => true,
            'mediaSession' => true,
            'metadataParser' => true,
        ],
    ],
];
