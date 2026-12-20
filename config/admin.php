<?php

return [
    // Kredensial darurat untuk /admin/aspirasi lama. JANGAN diisi password asli
    // di kode — cukup lewat .env (ADMIN_USER / ADMIN_PASS).
    // Dibaca via config() agar aman setelah config:cache.
    'user' => env('ADMIN_USER', 'admin'),
    'pass' => env('ADMIN_PASS', ''),
];
