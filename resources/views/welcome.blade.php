<?php
$page = $page ?? 'home';

// FASE 3: konten publik dibaca dari database bila ada, fallback ke array lama.
// $smagaImg: normalisasi path gambar DB (images/* bawaan, http(s), atau storage/* unggahan).
// File yang tidak ada di disk menghasilkan '' agar tampilan memakai placeholder, bukan gambar rusak.
$smagaPublicFileExists = function (string $path): bool {
    $relative = ltrim(parse_url($path, PHP_URL_PATH) ?: $path, '/');
    if (str_starts_with($relative, 'images/')) {
        return is_file(public_path($relative));
    }
    if (str_starts_with($relative, 'storage/')) {
        $relative = substr($relative, strlen('storage/'));
    }
    if ($relative === '') {
        return false;
    }
    try {
        return \Illuminate\Support\Facades\Storage::disk('public')->exists($relative);
    } catch (\Throwable $e) {
        return false;
    }
};
$smagaImg = function ($p) use ($smagaPublicFileExists) {
    $p = trim((string) ($p ?? ''));
    if ($p === '') return '';
    if (preg_match('~^(?:https?:)?//|^data:~i', $p)) return $p;
    $clean = ltrim($p, '/');
    $path = str_starts_with($clean, 'images/')
        ? $clean
        : (str_starts_with($clean, 'storage/') ? $clean : 'storage/' . $clean);
    if (! $smagaPublicFileExists($path)) return '';

    return app(\App\Support\PublicImageDerivative::class)->url($path);
};
$smagaPublicImage = $smagaImg;
$smagaObjectPosition = function ($record) {
    $value = function ($key) use ($record) {
        if (is_array($record)) return $record[$key] ?? null;
        return method_exists($record, 'getAttributes') ? ($record->getAttributes()[$key] ?? null) : null;
    };
    $x = is_numeric($value('focal_x')) ? max(0, min(100, (float) $value('focal_x'))) : 50;
    $y = is_numeric($value('focal_y')) ? max(0, min(100, (float) $value('focal_y'))) : 50;
    return rtrim(rtrim(number_format($x, 2, '.', ''), '0'), '.') . '% ' . rtrim(rtrim(number_format($y, 2, '.', ''), '0'), '.') . '%';
};
// Zoom gambar (1 = normal, >1 diperbesar). Dipakai bersama focal_x/focal_y.
$smagaZoom = function ($record) {
    $value = function ($key) use ($record) {
        if (is_array($record)) return $record[$key] ?? null;
        return method_exists($record, 'getAttributes') ? ($record->getAttributes()[$key] ?? null) : null;
    };
    $z = is_numeric($value('focal_zoom')) ? max(1, min(3, (float) $value('focal_zoom'))) : 1;

    return rtrim(rtrim(number_format($z, 2, '.', ''), '0'), '.');
};
// Gaya gambar karya: fokus X/Y + zoom (bila >1) agar tidak ada celah warna di tepi kotak.
$smagaWorkStyle = function (array $item) {
    $pos = $item['focal'] ?? '50% 50%';
    $zoom = (float) ($item['zoom'] ?? 1);
    $style = 'object-position:'.$pos;
    if ($zoom > 1) {
        $style .= ';transform:scale('.$item['zoom'].');transform-origin:'.$pos;
    }

    return $style;
};
$websiteCopy = [];
try {
    $websiteCopy = \App\Models\Setting::query()->get(['key', 'value'])
        ->filter(fn ($setting) => str_starts_with((string) $setting->key, 'website_copy.'))
        ->mapWithKeys(fn ($setting) => [substr((string) $setting->key, strlen('website_copy.')) => (string) ($setting->value ?? '')])
        ->all();
} catch (\Throwable $e) { /* pakai salinan aman di bawah */ }
// Plain text keys use website_copy.<page>.<section>.<field>; render sites escape their values.
$smagaCopy = function ($key, $default) use ($websiteCopy) {
    $value = $websiteCopy[$key] ?? null;
    return is_string($value) && trim($value) !== '' ? trim($value) : $default;
};

$divisions = [
    'jurnalistik' => [
        'label' => 'JOURNALISM',
        'title' => 'Jurnalistik',
        'tagline' => 'Informasi yang punya konteks.',
        'description' => 'Liputan berita sekolah, penulisan artikel, wawancara, majalah dinding, podcast, dan dokumentasi digital.',
        'focus' => ['Reportase', 'Wawancara', 'Storytelling', 'Podcast'],
        'output' => 'Artikel · Buletin · Dokumenter',
        'tone' => 'cyan',
        'icon' => 'news',
    ],
    'desain' => [
        'label' => 'GRAPHIC DESIGN',
        'title' => 'Desain Grafis',
        'tagline' => 'Visual yang membuat sistem terasa hidup.',
        'description' => 'Identitas visual, branding event, UI/UX, konten media sosial, layout, dan sistem visual yang konsisten.',
        'focus' => ['Branding', 'UI/UX', 'Layout', 'Visual System'],
        'output' => 'Poster · Feed · Mascot · Layout',
        'tone' => 'mint',
        'icon' => 'palette',
    ],
    'programming' => [
        'label' => 'PROGRAMMING',
        'title' => 'Programming',
        'tagline' => 'Kode yang memecahkan masalah nyata.',
        'description' => 'Pengembangan website, aplikasi sekolah, basis data, otomasi, dan eksperimen digital yang bisa benar-benar dipakai.',
        'focus' => ['Web', 'Database', 'Automation', 'Logic'],
        'output' => 'Website · App · System · Script',
        'tone' => 'lime',
        'icon' => 'code',
    ],
];
foreach ($divisions as $key => &$division) {
    foreach (['label', 'title', 'tagline', 'description'] as $field) {
        $division[$field] = $smagaCopy('home.divisions.'.$key.'.'.$field, $division[$field]);
    }
    $focus = $smagaCopy('home.divisions.'.$key.'.focus', implode(', ', $division['focus']));
    $division['focus'] = array_values(array_filter(array_map('trim', explode(',', $focus)), fn ($item) => $item !== ''));
}
unset($division);

// ================================================================
// DATA KARYA (halaman menu Karya).
//  - 'division': jurnalistik | desain | programming (untuk filter).
//  - FOTO: taruh file di public/images/works/ lalu isi 'image'.
//    Dimensi seragam (kartu unggulan desktop 16:9, kartu grid 16:10):
//      Semua divisi : landscape 16:10 (ideal 1600 x 1000, objek penting di tengah)
//    Kosongkan '' bila belum ada foto -> tampil inisial di kotak biru.
//  - 'link': tautan karya (mis. Instagram/drive). '#' = belum ada (tombol jadi "Segera hadir").
//  - 'demo'/'repo': tautan demo & GitHub khusus programming. '#' = belum ada.
//  - 'stack': daftar teknologi (programming). Kosong = chip disembunyikan.
//  - 'year': tahun pembuatan. Kosong (null) = tidak ditampilkan.
// ================================================================
$works = [
    // --- Jurnalistik (14, termasuk featured) ---
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Liputan Pekan Olahraga', 'desc' => 'Reportase dengan wawancara, kronologi, dan visual pendukung.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Buletin Semester', 'desc' => 'Kabar sekolah, opini siswa, dan agenda dalam satu terbitan.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Wawancara Guru Berprestasi', 'desc' => 'Profil dan kisah inspiratif guru SMAGA.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Liputan Class Meeting', 'desc' => 'Keseruan lomba antar kelas beserta pemenangnya.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Podcast Sekolah Perdana', 'desc' => 'Episode piloting podcast Administrator Smaga.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Profil Ekstrakurikuler', 'desc' => 'Mengenal lebih dekat ekskul-eskul di sekolah.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Opini: Kantin Sehat', 'desc' => 'Suara siswa tentang kantin sekolah.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Liputan Study Tour', 'desc' => 'Catatan perjalanan study tour sekolah.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Dokumenter Lingkungan', 'desc' => 'Cerita visual tentang lingkungan sekolah.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Berita Perpisahan', 'desc' => 'Momen haru pelepasan kelas XII.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Kliping Prestasi', 'desc' => 'Kumpulan prestasi siswa semester ini.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Majalah Digital 1', 'desc' => 'Edisi perdana majalah digital sekolah.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Buletin PPDB', 'desc' => 'Informasi penerimaan peserta didik baru.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'article', 'label' => 'ARTICLE', 'division' => 'jurnalistik', 'title' => 'Resensi Mading', 'desc' => 'Ulasan majalah dinding bulan ini.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    // --- Programming (2) ---
    ['category' => 'coding', 'label' => 'CODING', 'division' => 'programming', 'title' => 'Digital Attendance', 'desc' => 'Konsep dashboard absensi dengan rekap otomatis per kelas.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'coding', 'label' => 'CODING', 'division' => 'programming', 'title' => 'Library Borrowing App', 'desc' => 'Eksperimen aplikasi peminjaman dan katalog buku sekolah.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    // --- Desain Grafis (6) ---
    ['category' => 'design', 'label' => 'DESIGN', 'division' => 'desain', 'title' => 'Event Identity System', 'desc' => 'Poster, feed, banner, dan komponen visual yang konsisten.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'design', 'label' => 'DESIGN', 'division' => 'desain', 'title' => 'Social Media Kit', 'desc' => 'Sistem template untuk konten sekolah yang mudah dipakai tim.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'design', 'label' => 'DESIGN', 'division' => 'desain', 'title' => 'Poster Pentas Seni', 'desc' => 'Desain poster acara pentas seni sekolah.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'design', 'label' => 'DESIGN', 'division' => 'desain', 'title' => 'Feed Instagram PPDB', 'desc' => 'Rangkaian feed promosi PPDB sekolah.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'design', 'label' => 'DESIGN', 'division' => 'desain', 'title' => 'Spanduk Wisuda', 'desc' => 'Desain spanduk wisuda purna siswa.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
    ['category' => 'design', 'label' => 'DESIGN', 'division' => 'desain', 'title' => 'Maskot Administrator', 'desc' => 'Maskot resmi subsie Administrator Smaga.', 'tone' => 'blue', 'link' => '#', 'image' => ''],
];

// Warna karya mengikuti divisinya (dipakai smaga_tone di bawah).
$toneByDivision = ['jurnalistik' => 'cyan', 'desain' => 'mint', 'programming' => 'lime'];
foreach ($works as $k => $w) { $works[$k]['tone'] = $toneByDivision[$w['division']] ?? 'blue'; }
// Kolom opsional karya — TODO: isi per karya bila datanya sudah ada.
// 'stack' = daftar teknologi (programming), 'demo'/'repo' = tautan (pakai '#' bila belum ada),
// 'year' = tahun pembuatan (null bila belum tahu). Kosong = disembunyikan otomatis.
foreach ($works as $k => $w) {
    $works[$k]['stack'] = $w['stack'] ?? [];
    $works[$k]['demo'] = $w['demo'] ?? '#';
    $works[$k]['repo'] = $w['repo'] ?? '#';
    $works[$k]['year'] = $w['year'] ?? null;
}

// FASE 3 Fitur 2: karya publik dari DB (visible, urut order) — fallback array lama bila kosong/error.
try {
    $dbWorks = \App\Models\Work::where('visible', true)->orderBy('order')->orderBy('id')->get();
    if ($dbWorks->isNotEmpty()) {
        $works = $dbWorks->map(function ($w) use ($smagaImg, $smagaObjectPosition, $smagaZoom, $toneByDivision) {
            $division = in_array($w->division, ['jurnalistik', 'desain', 'programming'], true) ? $w->division : 'jurnalistik';
            return [
                'category' => $w->category ?: 'article',
                'label' => $w->label ?: strtoupper($w->category ?: 'article'),
                'division' => $division,
                'title' => $w->title,
                'desc' => trim((string) ($w->desc ?? '')),
                'tone' => $toneByDivision[$division] ?? 'blue',
                'link' => $w->link ?: '#',
                'image' => $smagaImg($w->image),
                'focal' => $smagaObjectPosition($w),
                'zoom' => $smagaZoom($w),
                'stack' => array_values((array) ($w->stack ?? [])),
                'demo' => $w->demo ?: '#',
                'repo' => $w->repo ?: '#',
                'year' => $w->year,
                'created_ts' => $w->created_at?->timestamp ?? 0,
                'show_soon' => (bool) ($w->show_soon ?? true),
            ];
        })->all();
    }
} catch (\Throwable $e) { /* pakai array lama */ }
foreach ($works as &$work) {
    $work['focal'] = $work['focal'] ?? '50% 50%';
    $work['zoom'] = $work['zoom'] ?? '1';
    $work['created_ts'] = (int) ($work['created_ts'] ?? 0);
    $work['show_soon'] = $work['show_soon'] ?? true;
    $work['desc'] = trim((string) ($work['desc'] ?? ''));
    foreach (['link', 'demo', 'repo'] as $urlField) {
        $work[$urlField] = \App\Support\SafeUrl::output($work[$urlField] ?? '#');
    }
}
unset($work);

$activities = [
    ['eyebrow' => 'WORKSHOP', 'title' => 'Design Sprint', 'desc' => 'Latihan cepat membuat konsep visual dari brief sederhana.', 'date' => 'Creative Lab', 'tone' => 'mint'],
    ['eyebrow' => 'FIELD WORK', 'title' => 'School Coverage', 'desc' => 'Tim turun ke lapangan untuk mengumpulkan fakta, visual, dan cerita.', 'date' => 'Journalism Desk', 'tone' => 'cyan'],
    ['eyebrow' => 'TECH LAB', 'title' => 'Build Session', 'desc' => 'Sesi fokus untuk merancang interface, logic, dan prototype digital.', 'date' => 'Programming Lab', 'tone' => 'lime'],
    ['eyebrow' => 'COLLAB', 'title' => 'Cross Division Night', 'desc' => 'Satu proyek kecil dikerjakan bersama tiga divisi.', 'date' => 'Administrator Smaga', 'tone' => 'blue'],
];

// Foto anggota yang belum tersedia di public/images/members/ dikosongkan agar kartu memakai placeholder inisial.
$members = [
    // --- Pimpinan ---
    ['name' => 'Muhammad Farras', 'role' => 'Ketua Umum', 'division' => 'Jurnalistik', 'image' => 'images/members/farrasjadul.jpeg', 'ig' => 'mad.scientist1.048596'],
    ['name' => 'Aswin Apta Ady Daniswara', 'role' => 'Wakil Ketua Umum', 'division' => 'Programming', 'image' => 'images/members/aswinjadul.jpeg', 'ig' => 'pareudolya'],
    // --- Bendahara ---
    ['name' => 'Sarifa Noor Asteri', 'role' => 'Bendahara', 'division' => 'Jurnalistik', 'image' => '', 'ig' => 'norra_veeza'],
    ['name' => 'Ahmad Fahmi Shodiq', 'role' => 'Bendahara', 'division' => 'Programming', 'image' => '', 'ig' => 'Pahmi_sekul'],
    // --- Sekretaris ---
    ['name' => 'Salsabila Putri Nania', 'role' => 'Sekretaris', 'division' => 'Jurnalistik', 'image' => '', 'ig' => 'inanialsa_'],
    ['name' => 'Daninggar Madi Putri', 'role' => 'Sekretaris', 'division' => 'Desain Grafis', 'image' => '', 'ig' => 'itsmedyxra'],
    // --- Penanggung Jawab divisi ---
    ['name' => 'Adelia Callysta Putri', 'role' => 'Penanggung Jawab', 'division' => 'Jurnalistik', 'image' => '', 'ig' => 'caallysstta'],
    ['name' => 'Habibi Muhammad Yunanto', 'role' => 'Penanggung Jawab', 'division' => 'Programming', 'image' => '', 'ig' => 'koomet_ch'],
    ['name' => 'Davin Arya Ramadhan', 'role' => 'Penanggung Jawab', 'division' => 'Desain Grafis', 'image' => '', 'ig' => '__davyyzz'],
    // --- Anggota Jurnalistik ---
    ['name' => 'Angga Pratama', 'role' => 'Anggota', 'division' => 'Jurnalistik', 'image' => '', 'ig' => 'angga_pp10'],
    ['name' => 'Djangkep Geraldo Sahadi', 'role' => 'Anggota', 'division' => 'Jurnalistik', 'image' => '', 'ig' => 'Aldojn'],
    ['name' => 'Aqila Putri Ricona', 'role' => 'Anggota', 'division' => 'Jurnalistik', 'image' => '', 'ig' => 'aquamarine._.'],
    ['name' => 'Aurello Orlin Gaviota', 'role' => 'Anggota', 'division' => 'Jurnalistik', 'image' => '', 'ig' => 'aurello_ell'],
    ['name' => 'Albert Anastasius Sugiarto', 'role' => 'Anggota', 'division' => 'Jurnalistik', 'image' => '', 'ig' => 'al_bertzzz'],
    // --- Anggota Programming ---
    ['name' => 'Dhafino Satria Pradana', 'role' => 'Anggota', 'division' => 'Programming', 'image' => '', 'ig' => 'dhfino_sp'],
    ['name' => 'Yuma Asyhari', 'role' => 'Anggota', 'division' => 'Programming', 'image' => 'images/members/yumajadul.jpeg', 'ig' => 'yuma.asyhari'],
    ['name' => 'Arva Al Ghifari Prabowo', 'role' => 'Anggota', 'division' => 'Programming', 'image' => '', 'ig' => 'arpapengenmartabak'],
    ['name' => 'Amira Qonita Safaraz', 'role' => 'Anggota', 'division' => 'Programming', 'image' => '', 'ig' => 'winniethepink_'],
    ['name' => 'Keisha Abelia Putri', 'role' => 'Anggota', 'division' => 'Programming', 'image' => '', 'ig' => 'keishabiela'],
    ['name' => 'Naufal Nizaar Saputra', 'role' => 'Anggota', 'division' => 'Programming', 'image' => '', 'ig' => 'nopal.nizar'],
    // --- Anggota Desain Grafis ---
    ['name' => 'Deni Putra Tiksa', 'role' => 'Anggota', 'division' => 'Desain Grafis', 'image' => '', 'ig' => 'deniputratiksa'],
    ['name' => 'Fauzan Ahnaf Ma’rufi', 'role' => 'Anggota', 'division' => 'Desain Grafis', 'image' => 'images/members/fauzanjadul.jpeg', 'ig' => 're_kyz7'],
    ['name' => 'Gilang Rivalinov Tri Cahyo', 'role' => 'Anggota', 'division' => 'Desain Grafis', 'image' => '', 'ig' => 'gilangggrivaltc'],
    ['name' => 'Muhammad Justin Bintang Kahuripan', 'role' => 'Anggota', 'division' => 'Desain Grafis', 'image' => '', 'ig' => 'justinbkahuripan'],
    ['name' => 'Adriel Brian Bagustama', 'role' => 'Anggota', 'division' => 'Desain Grafis', 'image' => '', 'ig' => 'brianta_86'],

];

// Batch default dipakai bila anggota belum punya field 'batch' sendiri.
foreach ($members as $k => $m) { if (!isset($m['batch'])) $members[$k]['batch'] = '17'; }

// FASE 3 Fitur 1: anggota publik dari DB (visible, urut order) — fallback array lama bila kosong/error.
try {
    $dbMembers = \App\Models\Member::where('visible', true)->orderBy('order')->orderBy('name')->get();
    if ($dbMembers->isNotEmpty()) {
        $members = $dbMembers->map(function ($m) use ($smagaImg, $smagaObjectPosition) {
            return [
                'name' => $m->name,
                'role' => $m->role ?: 'Anggota',
                'division' => $m->division ?: 'Jurnalistik',
                'image' => $smagaImg($m->image),
                'focal' => $smagaObjectPosition($m),
                'ig' => (string) ($m->ig ?? ''),
                'batch' => (string) ($m->batch ?: '17'),
                'order' => (int) ($m->order ?? 0),
            ];
        })->all();
    }
} catch (\Throwable $e) { /* pakai array lama */ }

$memberRoleRank = function ($role) {
    $role = mb_strtolower(trim((string) $role));
    if (str_contains($role, 'deputy') || str_contains($role, 'wakil')) return 1;
    if (str_contains($role, 'chairman') || str_contains($role, 'ketua')) return 0;
    if (str_contains($role, 'treasurer') || str_contains($role, 'bendahara')) return 2;
    if (str_contains($role, 'secretary') || str_contains($role, 'sekretaris')) return 3;
    return 4;
};
$memberDivisionRank = function ($division) {
    $division = mb_strtolower(trim((string) $division));
    if (str_contains($division, 'jurnalistik') || str_contains($division, 'journalism')) return 0;
    if (str_contains($division, 'programming')) return 1;
    if (str_contains($division, 'desain grafis') || str_contains($division, 'graphic design')) return 2;
    return 3;
};
foreach ($members as $index => &$member) {
    $member['focal'] = $member['focal'] ?? $smagaObjectPosition($member);
    $member['_sequence'] = $index;
}
unset($member);
usort($members, function ($left, $right) use ($memberRoleRank, $memberDivisionRank) {
    $leftRole = $memberRoleRank($left['role'] ?? '');
    $rightRole = $memberRoleRank($right['role'] ?? '');
    if ($leftRole !== $rightRole) return $leftRole <=> $rightRole;
    if ($leftRole === 4) {
        $divisionOrder = $memberDivisionRank($left['division'] ?? '') <=> $memberDivisionRank($right['division'] ?? '');
        if ($divisionOrder !== 0) return $divisionOrder;
    }
    $displayOrder = ($left['order'] ?? $left['_sequence']) <=> ($right['order'] ?? $right['_sequence']);
    if ($displayOrder !== 0) return $displayOrder;
    $nameOrder = strcasecmp((string) ($left['name'] ?? ''), (string) ($right['name'] ?? ''));
    return $nameOrder !== 0 ? $nameOrder : ($left['_sequence'] <=> $right['_sequence']);
});
foreach ($members as &$member) unset($member['_sequence']);
unset($member);

$faqs = [
    ['q' => 'Apa itu Administrator Smaga?', 'a' => 'Administrator Smaga adalah ruang kolaborasi siswa untuk jurnalistik, desain grafis, programming, dokumentasi, dan kolaborasi kreatif.'],
    ['q' => 'Apakah harus sudah punya pengalaman?', 'a' => 'Tidak. Yang paling penting adalah rasa ingin belajar, mau bekerja dalam tim, dan berani mencoba hal baru.'],
    ['q' => 'Bagaimana cara bergabung?', 'a' => 'Hubungi pengurus Administrator. Informasi open recruitment akan diumumkan melalui kanal resmi sekolah.'],
    ['q' => 'Apakah aspirasi saya akan diketahui orang lain?', 'a' => 'Tidak. Form aspirasi ini dirancang tanpa meminta nama, email, atau identitas lain sehingga pesan dapat disampaikan secara anonim.'],
    ['q' => 'Divisi apa saja yang ada di Administrator?', 'a' => 'Ada tiga divisi: Jurnalistik, Desain Grafis, dan Programming. Ketiganya sering berkolaborasi dalam satu proyek bersama.'],
    ['q' => 'Apakah boleh ikut lebih dari satu divisi?', 'a' => 'Boleh, selama bisa membagi waktu dan komitmen. Banyak proyek justru membutuhkan kemampuan lintas divisi.'],
    ['q' => 'Kapan open recruitment dibuka?', 'a' => 'Open recruitment dibuka setiap awal periode kepengurusan dan diumumkan melalui kanal resmi sekolah serta pengurus.'],
    ['q' => 'Apakah ada biaya pendaftaran?', 'a' => 'Tidak ada. Seluruh kegiatan pembinaan di Administrator bersifat gratis bagi anggota.'],
];

// FASE 3 Fitur 3: FAQ publik dari DB (visible, urut order) — fallback array lama bila kosong/error.
try {
    $dbFaqs = \App\Models\Faq::where('visible', true)->orderBy('order')->orderBy('id')->get();
    if ($dbFaqs->isNotEmpty()) {
        $faqs = $dbFaqs->map(fn ($f) => ['q' => $f->q, 'a' => $f->a])->all();
    }
} catch (\Throwable $e) { /* pakai array lama */ }

// TODO: isi dengan testimoni asli (kutipan + nama + kelas) yang sudah disetujui pemiliknya.
// Section testimoni otomatis disembunyikan selama array ini kosong.
$testimonials = [];
// TODO: draf di bawah ini BUKAN data asli — jangan tampilkan ke publik.
// Pindahkan ke $testimonials hanya setelah ada testimoni nyata yang disetujui.
$testimonialsDraft = [
    ['text' => 'Ikut Administrator bikin aku berani liputan dan belajar nulis berita. Seru karena langsung praktik di lapangan.', 'name' => 'Siswa 1 · Kelas X'],
    ['text' => 'Di divisi desain aku belajar bikin poster dan feed yang rapi. Sekarang tiap event sekolah ada karya kami.', 'name' => 'Siswa 2 · Kelas XI'],
    ['text' => 'Awalnya nggak bisa coding, sekarang bisa bantu bikin website sederhana buat sekolah.', 'name' => 'Siswa 3 · Kelas XII'],
    ['text' => 'Aku jadi tahu cara wawancara yang baik dan menyusun berita yang enak dibaca.', 'name' => 'Siswa 4 · Kelas X'],
    ['text' => 'Seru bisa kolaborasi tiga divisi dalam satu proyek event sekolah.', 'name' => 'Siswa 5 · Kelas XI'],
    ['text' => 'Portofolio desainku bertambah banyak berkat tugas-tugas di Administrator.', 'name' => 'Siswa 6 · Kelas XII'],
];

// ================================================================
// TAUTAN RESMI (footer: Instagram, TikTok, WhatsApp, GitHub).
// Cara isi: ganti '#' dengan tautan resmi, contoh:
//   'url' => 'https://instagram.com/administratorsmaga'
//   'url' => 'https://wa.me/6281234567890'
// Biarkan '#' bila belum ada -> tombol menampilkan toast pengingat.
// ================================================================
$socials = [
    ['label' => 'Instagram', 'url' => 'https://www.instagram.com/adminsmaga/', 'icon' => 'instagram'],
    ['label' => 'TikTok', 'url' => 'https://www.tiktok.com/@administratorsmaga', 'icon' => 'tiktok'],
    ['label' => 'WhatsApp', 'url' => 'https://wa.me/6285869021765', 'icon' => 'whatsapp'],
    ['label' => 'GitHub', 'url' => 'https://github.com/arpaawasheree/Administrator-17-Programming', 'icon' => 'github'],
];
foreach ($socials as &$social) {
    $social['label'] = $smagaCopy('home.social.'.$social['icon'], $social['label']);
    $social['url'] = \App\Support\SafeUrl::output($social['url'] ?? '#');
}
unset($social);

// Foto galeri yang belum tersedia dikosongkan agar kartu memakai placeholder yang rapi.
$gallery = [
    ['title' => 'Persiapan Live Streaming', 'category' => 'Programming', 'date' => 'Tech Lab', 'description' => 'Sesi belajar membangun interface web, struktur halaman, dan dasar deployment.', 'image' => 'images/activity/sounkard.jpeg', 'tone' => 'lime'],
    ['title' => 'Liputan Kegiatan Sekolah', 'category' => 'Jurnalistik', 'date' => 'Field Work', 'description' => 'Tim jurnalistik mengumpulkan fakta, melakukan wawancara, dan menyusun cerita.', 'image' => '', 'tone' => 'cyan'],
    ['title' => 'Design Sprint', 'category' => 'Desain Grafis', 'date' => 'Creative Lab', 'description' => 'Eksplorasi poster, identitas visual, komposisi, dan sistem desain sederhana.', 'image' => '', 'tone' => 'mint'],
    ['title' => 'Latihan Rutin', 'category' => 'Kolaborasi', 'date' => 'Administrator Smaga', 'description' => 'Satu proyek dikerjakan bersama: informasi, visual, dan teknologi menyatu.', 'image' => 'images/activity/collab.jpeg', 'tone' => 'blue'],
    ['title' => 'Documentation Day', 'category' => 'Jurnalistik', 'date' => 'Media Desk', 'description' => 'Latihan mengambil momen kegiatan dengan framing yang kuat dan natural.', 'image' => '', 'tone' => 'cyan'],
    ['title' => 'UI/UX Practice', 'category' => 'Desain Grafis', 'date' => 'Creative Lab', 'description' => 'Menyusun wireframe dan prototype untuk kebutuhan digital sekolah.', 'image' => '', 'tone' => 'mint'],
    ['title' => 'Build & Debug Night', 'category' => 'Programming', 'date' => 'Tech Lab', 'description' => 'Sesi fokus mengembangkan fitur, menguji bug, dan merapikan kode.', 'image' => '', 'tone' => 'lime'],
    ['title' => 'Pemilihan Ketua Umum', 'category' => 'Kolaborasi', 'date' => 'Pilketum', 'description' => 'Dokumentasi proses di balik karya: riset, produksi, review, dan publikasi.', 'image' => 'images/activity/pilketum.jpeg', 'tone' => 'blue'],
];

// FASE 4: galeri dari DB (visible, urut order) — fallback array lama bila kosong/error.
// Tone diturunkan dari kategori seperti pola karya (Kolaborasi = blue).
try {
    $dbGallery = \App\Models\SiteMedia::where('kind', 'gallery')->where('visible', true)->orderBy('order')->orderBy('id')->get();
    if ($dbGallery->isNotEmpty()) {
        $galleryTone = ['jurnalistik' => 'cyan', 'desain' => 'mint', 'programming' => 'lime'];
    $gallery = $dbGallery->map(function ($g) use ($smagaImg, $smagaObjectPosition, $galleryTone) {
            $cat = (string) ($g->category ?: 'Kolaborasi');
            return [
                'title' => (string) ($g->title ?? ''),
                'category' => $cat,
                'date' => (string) ($g->label ?? ''),
                'description' => (string) ($g->description ?? ''),
                'image' => $smagaImg($g->image),
                'focal' => $smagaObjectPosition($g),
                'tone' => $galleryTone[strtolower($cat)] ?? 'blue',
            ];
        })->all();
    }
} catch (\Throwable $e) { /* pakai array lama */ }
foreach ($gallery as &$galleryItem) {
    $galleryItem['focal'] = $galleryItem['focal'] ?? '50% 50%';
}
unset($galleryItem);

// Foto hero belum tersedia di public/images/hero/; slide memakai placeholder bermakna.
$heroPhotos = [
    ['src' => '', 'caption' => 'Foto bersama Angkatan 17', 'badge' => 'Angkatan 17'],
    ['src' => '', 'caption' => 'Foto bersama Angkatan 18', 'badge' => 'Angkatan 18'],
    ['src' => '', 'caption' => 'Foto bersama Angkatan 17 & 18', 'badge' => 'Angkatan 17 & 18'],
];

// FASE 4: foto hero dari DB (visible, urut order) — fallback array lama bila kosong/error.
try {
    $dbHero = \App\Models\SiteMedia::where('kind', 'hero')->where('visible', true)->orderBy('order')->orderBy('id')->get();
    if ($dbHero->isNotEmpty()) {
        $heroPhotos = $dbHero->map(fn ($h) => ['src' => $smagaImg($h->image), 'caption' => (string) ($h->description ?? ''), 'badge' => (string) ($h->label ?? ''), 'focal' => $smagaObjectPosition($h)])->all();
    }
} catch (\Throwable $e) { /* pakai array lama */ }
foreach ($heroPhotos as &$heroPhoto) {
    $heroPhoto['focal'] = $heroPhoto['focal'] ?? '50% 50%';
}
unset($heroPhoto);

$spotlight = [
    ['title' => 'Desain Grafis', 'meta' => 'Administrator Smaga', 'image' => 'images/karya/karya-dg.jpg'],
    ['title' => 'Desain Grafis', 'meta' => 'Administrator Smaga', 'image' => 'images/karya/karya-dg2.jpg'],
    ['title' => 'Jurnalistik', 'meta' => 'Administrator Smaga', 'image' => 'images/karya/karya-jn.jpg'],
    ['title' => 'Jurnalistik', 'meta' => 'Administrator Smaga', 'image' => 'images/karya/karya-jn2.jpg'],
    ['title' => 'Programming', 'meta' => 'Administrator Smaga', 'image' => 'images/karya/karya-pg.jpg'],
    ['title' => 'Programming', 'meta' => 'Administrator Smaga', 'image' => 'images/karya/karya-pg2.jpg'],
];

// FASE 4: sorotan dari DB (visible, urut order) — fallback array lama bila kosong/error.
try {
    $dbSpot = \App\Models\SiteMedia::where('kind', 'spotlight')->where('visible', true)->orderBy('order')->orderBy('id')->get();
    if ($dbSpot->isNotEmpty()) {
        $spotlight = $dbSpot->map(fn ($s) => ['title' => (string) ($s->title ?? ''), 'meta' => (string) ($s->label ?? ''), 'image' => $smagaImg($s->image), 'focal' => $smagaObjectPosition($s)])->all();
    }
} catch (\Throwable $e) { /* pakai array lama */ }
foreach ($spotlight as &$spotlightItem) {
    $spotlightItem['focal'] = $spotlightItem['focal'] ?? '50% 50%';
}
unset($spotlightItem);

// TODO: Open Recruitment — isi bila rekrutmen dibuka. Selama 'status' closed,
// section menampilkan "Belum dibuka" dan mengarahkan ke Instagram.
$recruitment = [
    'status' => 'closed', // 'open' | 'closed'
    'opens' => null,      // TODO: contoh '1 Juli 2026'
    'deadline' => null,   // TODO: contoh '14 Juli 2026'
    'link' => '#',        // TODO: tautan Google Form / WhatsApp saat dibuka
    'steps' => [],        // TODO: tahapan seleksi, mis. ['Isi formulir', 'Wawancara santai']
];

// TODO: Blog Jurnalistik — isi bila ada artikel asli. Section disembunyikan bila kosong.
// Format: ['title' => ..., 'excerpt' => ..., 'date' => ... (opsional), 'link' => '#' (opsional)].
$posts = [];
$articles = $articles ?? collect();

if (!function_exists('smaga_e')) { function smaga_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('smaga_tone')) { function smaga_tone($tone) {
    switch ($tone) {
        case 'mint': return ['#00A99D', '#19DCCB'];
        case 'lime': return ['#38B000', '#70E000'];
        case 'blue': return ['#0077B6', '#00A8E8'];
        default:     return ['#0077B6', '#00E5FF'];
    }
} }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <meta name="csrf-token" content="<?= smaga_e(csrf_token()) ?>">
    <link rel="icon" type="image/png" href="<?= asset('images/logo-administrator.png') ?>">
    <link rel="apple-touch-icon" href="<?= asset('images/logo-administrator.png') ?>">
    <meta name="google-site-verification" content="lfLgYemc6xP7Nu9jZGOnXhdPFzsVAUs0ADgcqV_u_GU" />
    <link rel="icon" href="/favicon.ico" sizes="any">



<?php
    $seoTitles = [
        'home' => 'Administrator Smaga',
        'vision' => 'Visi & Misi — Administrator Smaga',
        'members' => 'Anggota — Administrator Smaga',
        'faq' => 'FAQ — Administrator Smaga',
        'works' => 'Karya — Administrator Smaga',
        'recruitment' => 'Pendaftaran — Administrator Smaga'
    ];

    $seoDescs = [
        'home' => 'Administrator Smaga: ruang kolaborasi siswa SMAGA untuk jurnalistik, desain grafis, dan programming.',
        'vision' => 'Visi dan misi Administrator Smaga: arah gerak subsie kreatif-teknologi SMAGA.',
        'members' => 'Kenali anggota Administrator Smaga angkatan 17 dari tiga divisi.',
        'faq' => 'Pertanyaan umum dan kotak aspirasi anonim Administrator Smaga.',
        'works' => 'Arsip karya Jurnalistik, Desain Grafis, dan Programming Administrator Smaga.',
        'recruitment' => 'Pendaftaran calon Administrator Smaga.',
    ];

    $currentPage = $page ?? 'home';
    $isHome = $currentPage === 'home';

    $seoTitle = $seoTitles[$currentPage] ?? 'Administrator Smaga';
    $seoDesc = $seoDescs[$currentPage] ?? $seoDescs['home'];
    $seoUrl = url()->current();

    // Homepage memakai banner khusus; halaman lain tetap memakai logo.
    $seoImage = $isHome
        ? asset('images/activity/collab.jpeg')
        : asset('images/logo-administrator.png');
?>

<?php if ($isHome): ?>
<script>
(() => {
    try {
        // Tampil di setiap reload beranda; pengguna reduced-motion langsung melihat konten.
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const root = document.documentElement;
        root.classList.add('home-loader-pending', 'home-loader-lock');
        // Fallback darurat bila skrip loader di body tidak pernah berjalan.
        window.setTimeout(() => {
            if (!root.classList.contains('home-loader-pending')) return;
            root.classList.remove('home-loader-pending', 'home-loader-lock');
            const loader = document.getElementById('homeLoader');
            if (loader) loader.hidden = true;
        }, 8000);
    } catch (error) {}
})();
</script>
<?php endif; ?>

<title><?= smaga_e($seoTitle) ?></title>
<meta name="description" content="<?= smaga_e($seoDesc) ?>">
<link rel="canonical" href="<?= smaga_e($seoUrl) ?>">

<!-- Open Graph -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="Administrator Smaga">
<meta property="og:title" content="<?= smaga_e($seoTitle) ?>">
<meta property="og:description" content="<?= smaga_e($seoDesc) ?>">
<meta property="og:url" content="<?= smaga_e($seoUrl) ?>">
<meta property="og:image" content="<?= smaga_e($seoImage) ?>">

<?php if ($isHome): ?>
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1599">
<meta property="og:image:height" content="899">
<meta property="og:image:alt" content="Kegiatan kolaborasi Administrator Smaga — SMAN 3 Surakarta">
<?php endif; ?>

<!-- Twitter / X -->
<meta name="twitter:card"
      content="<?= $isHome ? 'summary_large_image' : 'summary' ?>">
<meta name="twitter:title" content="<?= smaga_e($seoTitle) ?>">
<meta name="twitter:description" content="<?= smaga_e($seoDesc) ?>">
<meta name="twitter:image" content="<?= smaga_e($seoImage) ?>">

    <style>
        :root{--sky:#00A8E8;--ocean:#0077B6;--cyan:#00B8D4;--mint:#00A99D;--green:#2E7D00;--lime:#4fae00;
        --ink:#101418;--muted:#4b5563;--bg:#ffffff;--surface:rgba(255,255,255,.72);
        --surface-strong:#ffffff;--line:rgba(0,0,0,.1);--line-strong:rgba(0,0,0,.14);
        --shadow:0 18px 44px -24px rgba(0,0,0,.22);
        --footer:#0b2b33;--radius-xl:34px;--radius-lg:26px;--wrap:min(1180px,calc(100% - 2rem));
        --font:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;
        --fs-body:clamp(.8125rem,.78rem + .16vw,.875rem);--fs-h1:clamp(1.6rem,1.1rem + 2.8vw,3.2rem);--fs-h2:clamp(1.25rem,1rem + 1.5vw,2rem);--sec-y:clamp(28px,4vw,56px)}
        *{box-sizing:border-box}html{scroll-behavior:smooth;scroll-padding-top:84px}
        /* Scrollbar minimalis: tipis, membulat, menyatu dengan latar halaman. */
        *{scrollbar-width:thin;scrollbar-color:rgba(0,119,182,.24) transparent}
        ::-webkit-scrollbar{width:9px;height:9px}
        ::-webkit-scrollbar-track{background:transparent}
        ::-webkit-scrollbar-thumb{background:rgba(0,119,182,.24);border:2px solid transparent;background-clip:content-box;border-radius:999px}
        ::-webkit-scrollbar-thumb:hover{background:rgba(0,119,182,.44);background-clip:content-box}
        ::-webkit-scrollbar-corner{background:transparent}
        html,body{overflow-x:hidden;overflow-x:clip;max-width:100%}
        body{margin:0;background-color:#ffffff;color:var(--ink);font-family:var(--font);font-size:var(--fs-body);line-height:1.6;overflow-x:clip;-webkit-font-smoothing:antialiased;
        background-image:linear-gradient(rgba(0,0,0,.06) 1px,transparent 1px),linear-gradient(90deg,rgba(0,0,0,.06) 1px,transparent 1px);background-size:32px 32px}
        a{color:inherit}[hidden]{display:none!important}:focus-visible{outline:3px solid var(--cyan);outline-offset:3px}
        .wrap{width:var(--wrap);margin-inline:auto}.section{position:relative;padding:var(--sec-y) 0}.section-sm{padding:calc(var(--sec-y) * .8) 0}
        .eyebrow,.section-kicker,.tiny-label{display:inline-flex;align-items:center;gap:.55rem;font-size:.76rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--ocean)}
        .section-heading{display:grid;grid-template-columns:minmax(0,1fr) minmax(260px,.68fr);gap:2.5rem;align-items:end;margin-bottom:40px}
        .section-heading.center{display:block;text-align:center;max-width:760px;margin-inline:auto}
        .section-heading h2{margin:.65rem 0 0;font-size:var(--fs-h2);line-height:1.08;letter-spacing:-.045em}
        .section-heading h2 em{color:var(--ocean);font-style:normal}
        .section-heading p{margin:0;color:var(--muted)}.heading-copy{margin:.95rem auto 0!important;max-width:680px}
        .glass{position:relative;background:var(--surface);border:1px solid var(--line-strong);box-shadow:var(--shadow);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}
        .tone-cyan{--o1:#53d9ff;--o2:#0077B6;--tone:var(--sky);--glow:rgba(0,168,232,.42)}
        .tone-mint{--o1:#87fae8;--o2:#00a99d;--tone:var(--mint);--glow:rgba(0,217,191,.36)}
        .tone-lime{--o1:#c6ff66;--o2:#38B000;--tone:var(--lime);--glow:rgba(112,224,0,.34)}
        .tone-blue{--o1:#72b7ff;--o2:#375be4;--tone:#4f8dff;--glow:rgba(79,141,255,.28)}
        .icon{width:26px;height:26px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}.icon-sm{width:19px;height:19px}
        .btn{position:relative;display:inline-flex;align-items:center;justify-content:center;gap:.5rem;min-height:44px;padding:0 1.15rem;border-radius:999px;border:1px solid transparent;font-size:.88rem;font-weight:800;text-decoration:none;cursor:pointer;transition:transform .22s,box-shadow .25s;overflow:hidden;font-family:var(--font)}
        .btn::after{content:"";position:absolute;top:0;bottom:0;left:-70%;width:38%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.8),transparent);transform:skewX(-20deg);transition:left .62s}
        .btn:hover::after{left:135%}.btn:hover{transform:translateY(-2px)}
        .btn-primary{color:#fff;background:linear-gradient(180deg,#18a9ee 0%,#0788cb 48%,#0077B6 100%);box-shadow:0 14px 30px -12px rgba(0,119,182,.74)}
        .btn-closed{color:#fff;background:linear-gradient(180deg,#8b949d,#626d76);box-shadow:0 12px 24px -12px rgba(35,45,55,.48)}
        .btn-glass{color:var(--ink);background:var(--surface-strong);border-color:var(--line-strong);box-shadow:var(--shadow)}
        .btn-small{min-height:44px;padding:0 1rem;font-size:.88rem}
        .icon-button{width:44px;height:44px;border-radius:50%;border:1px solid var(--line-strong);background:var(--surface-strong);display:grid;place-items:center;cursor:pointer;box-shadow:var(--shadow);font-family:var(--font)}
        .muted{color:var(--muted)}
        /* Header */
        .site-header{position:sticky;top:0;z-index:100;padding:8px 16px}
        .nav{width:min(1120px,100%);height:52px;margin:auto;padding:0 .45rem 0 .85rem;display:flex;align-items:center;gap:.75rem;border-radius:999px}
        .brand{display:flex;align-items:center;gap:.7rem;text-decoration:none}
        .brand-logo{display:block;width:50px;height:50px;flex:none;border-radius:50%;object-fit:cover}
        .brand-logo.show{display:block}
        .brand-fallback{display:flex;align-items:center;gap:.7rem}
        .brand-mark{width:40px;height:40px;border-radius:50%;display:grid;place-items:center;color:#fff;background:linear-gradient(150deg,#55dcff,#0077B6 55%,#38B000)}
        .brand-text strong{display:block;font-size:1rem;letter-spacing:.08em;color:var(--ocean)}
        .brand-text small{display:block;font-size:.8125rem;color:var(--muted)}
        /* Font teks di samping logo: Sora */
        .brand-text{font-family:"Sora","Plus Jakarta Sans",system-ui,sans-serif}
        .brand-text strong{letter-spacing:.04em}
        .desktop-nav{display:flex;gap:.1rem;margin:0 auto;position:relative}
        .desktop-nav a{padding:.45rem .6rem;border-radius:999px;font-size:.78rem;font-weight:700;text-decoration:none;color:var(--muted);position:relative;z-index:1;transition:color .25s}
        .desktop-nav a:hover,.desktop-nav a.active{color:var(--ocean);background:transparent}
        .nav-pill{position:absolute;top:3px;bottom:3px;left:0;width:0;z-index:0;border-radius:999px;background:rgba(0,168,232,.14);border:1px solid rgba(0,168,232,.32);-webkit-backdrop-filter:blur(12px) saturate(160%);backdrop-filter:blur(12px) saturate(160%);box-shadow:0 6px 18px -8px rgba(0,119,182,.5),inset 0 1px 0 rgba(255,255,255,.55);opacity:0;pointer-events:none;transition:left .38s cubic-bezier(.2,.9,.25,1.15),width .38s cubic-bezier(.2,.9,.25,1.15),opacity .25s}
        .mobile-menu a:hover{color:var(--ocean);background:rgba(0,168,232,.12);box-shadow:inset 0 0 0 1px rgba(0,168,232,.28)}
        .nav-actions{display:flex;align-items:center;gap:.45rem;margin-left:auto}.menu-toggle{display:none}.mobile-menu{display:none}
        /* Hero */
        .hero{padding-top:56px;min-height:calc(100vh - 84px);min-height:calc(100svh - 84px);display:flex;align-items:center}
        .hero-grid{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr);gap:3rem;align-items:center;text-align:left}
        .hero-copy{max-width:640px}
        .eyebrow-dot{width:8px;height:8px;border-radius:50%;background:var(--lime);box-shadow:0 0 10px var(--lime)}
        .hero h1{margin:20px 0 0;font-size:var(--fs-h1);line-height:1;letter-spacing:-.055em}
        .hero h1 span{color:var(--ocean)}
        .hero-sub{max-width:600px;margin:22px 0 0;font-size:1.06rem;color:var(--muted)}
        .hero-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:28px}
        .hero-media{position:relative;width:100%;max-width:430px;justify-self:end}
        .hero-frame{position:relative;background:#fff;padding:10px;border-radius:26px;box-shadow:0 34px 60px -24px rgba(0,119,182,.5);border:1px solid var(--line-strong)}
        .hero-slides{position:relative;aspect-ratio:16/9;border-radius:18px;overflow:hidden;background:linear-gradient(140deg,#4fc3f7,#0288d1);touch-action:pan-y}
        .hero-slide{position:absolute;inset:0;opacity:0;transition:opacity .6s ease;pointer-events:none}
        .hero-slide.active{opacity:1;pointer-events:auto}
        .hero-slide img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
        .hero-slide::after{content:"";position:absolute;left:0;right:0;bottom:0;height:42%;background:linear-gradient(180deg,transparent,rgba(0,70,120,.85))}
        .hero-ph{position:absolute;inset:0;display:grid;place-items:center;color:#fff;text-align:center;padding:20px}
        .hero-ph b{font-size:1.3rem}.hero-ph small{display:block;margin-top:6px;font-size:.8rem;opacity:.92}
        .hero-cap{position:absolute;left:14px;bottom:12px;z-index:2}
        .hero-badge{padding:.4rem .7rem;border-radius:999px;background:rgba(0,40,70,.55);border:1px solid rgba(255,255,255,.4);color:#fff;font-size:.68rem;font-weight:800;backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}
        .hero-nav{position:absolute;top:50%;transform:translateY(-50%);z-index:3;width:40px;height:40px;border-radius:50%;border:1px solid rgba(255,255,255,.5);background:rgba(255,255,255,.25);color:#fff;font-size:18px;cursor:pointer;backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);font-family:var(--font)}
        .hero-prev{left:12px}.hero-next{right:12px}
        .hero-dots{position:absolute;right:14px;bottom:14px;z-index:3;display:flex;gap:6px}
        .hero-dots button{width:8px;height:8px;border-radius:50%;border:0;background:rgba(255,255,255,.5);cursor:pointer;padding:0}
        .hero-dots button.active{background:#fff;width:22px;border-radius:99px}
        .hero-nav{display:grid;place-items:center}
        .hero-dots button.hero-pause{width:36px;height:36px;border-radius:50%;background:rgba(0,40,70,.55);color:#fff;font:800 .8rem var(--font);border:1px solid rgba(255,255,255,.45)}


        /* Marquee */
        .marquee{overflow:hidden;border-block:1px solid var(--line-strong);background:#fff}
        .marquee-track{display:flex;gap:0;width:max-content;animation:scroll-x 26s linear infinite;padding:14px 0;font-weight:800;letter-spacing:.12em;font-size:.82rem;color:var(--ocean);will-change:transform;transform:translateZ(0)}
        .marquee-track span{padding:0 26px;white-space:nowrap}
        @keyframes scroll-x{from{transform:translateX(-50%)}to{transform:translateX(0)}}
        /* Divisi — tab di kiri, panel di kanan */
        .divisions-shell{padding:14px;border-radius:var(--radius-xl)}
        .divisions-layout{display:grid;grid-template-columns:280px minmax(0,1fr);gap:14px;align-items:start}
        .division-tabs{display:grid;grid-template-columns:1fr;gap:10px;margin-bottom:0}
        .division-tab{border:1px solid var(--line);background:rgba(255,255,255,.6);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);border-radius:20px;padding:16px;text-align:left;cursor:pointer;font-family:var(--font);position:relative;overflow:hidden}
        .division-tab::before{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(255,255,255,.65),transparent 55%);pointer-events:none}
        .division-tab[aria-selected="true"]{background:rgba(0,168,232,.1);box-shadow:0 0 0 1px var(--tone, #00A8E8),0 14px 28px -16px var(--glow)}
        .division-tab-top{display:flex;align-items:center;gap:.75rem}
        .division-tab .div-num{font-size:1.25rem;font-weight:800;font-family:var(--font);color:#0077B6;line-height:1.5;padding-right:.7rem;margin-right:.15rem;border-right:2px solid rgba(0,119,182,.32);flex:none}
        .division-panel{padding:24px;border-radius:24px;min-height:100%}
        .panel-copy h3{margin:10px 0 8px;font-size:clamp(1.8rem,3vw,2.45rem)}.panel-copy p{color:var(--muted)}
        .focus-list{display:flex;flex-wrap:wrap;gap:.55rem;margin-top:18px}
        .focus-list span{padding:.45rem .75rem;border-radius:999px;background:#f4fafd;border:1px solid var(--line);font-size:.76rem;font-weight:700}
        /* Works */
        .filter-bar{display:flex;flex-wrap:wrap;gap:.55rem;padding:8px;width:max-content;max-width:100%;border-radius:999px;margin-bottom:22px;position:relative;overflow:hidden}
        .filter-bar::before{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(255,255,255,.6),transparent 60%);pointer-events:none}
        .filter-btn{min-height:40px;padding:0 1rem;border:0;background:transparent;border-radius:999px;cursor:pointer;font-size:.8rem;font-weight:800;color:var(--muted);font-family:var(--font);position:relative;z-index:1}
        .filter-btn.active{color:#fff;background:linear-gradient(180deg,#1596dc,#0077B6);box-shadow:0 8px 18px -8px rgba(0,119,182,.7),inset 0 1px 0 rgba(255,255,255,.5);overflow:hidden}
        .filter-btn.active::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(255,255,255,.35),transparent 55%);pointer-events:none}
        /* Galeri — photo card landscape, shadow biru di DALAM bawah foto */
        .gallery-grid{display:flex;gap:16px;overflow-x:auto;scroll-snap-type:x mandatory;padding:6px 2px 18px;scrollbar-width:none}
        .gallery-grid::-webkit-scrollbar{display:none}
        .gallery-card{flex:0 0 min(360px,84%);scroll-snap-align:start;border-radius:22px;overflow:hidden;transition:transform .3s;min-height:0;background:transparent}
        .gallery-card.reveal.in:hover{transform:translateY(-6px)}
        .gallery-image{position:relative;aspect-ratio:16/9;overflow:hidden;background:linear-gradient(140deg,#4fc3f7,#0288d1);border:0;width:100%;padding:0;cursor:pointer;display:block;text-align:left;color:inherit;font-family:var(--font);border-radius:22px}
        .gallery-image img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:2}
        .gallery-placeholder{position:absolute;inset:0;display:grid;place-items:center;color:#fff;text-align:center;padding:24px;z-index:1}
        .gallery-placeholder b{display:block;font-size:1.25rem;letter-spacing:-.01em;text-shadow:0 2px 12px rgba(0,40,80,.35)}
        .gallery-placeholder small{display:block;margin-top:6px;font-size:.8rem;font-weight:600;opacity:.95}
        .gallery-image::after{content:"";position:absolute;left:0;right:0;bottom:0;height:48%;z-index:3;pointer-events:none;background:linear-gradient(180deg,transparent,rgba(0,70,120,.88))}
        .gallery-caption{position:absolute;left:16px;right:16px;bottom:14px;z-index:4;color:#fff}
        .gallery-caption b{display:block;font-size:1rem;line-height:1.3;text-shadow:0 2px 10px rgba(0,40,80,.5)}
        .gallery-caption small{display:block;margin-top:3px;font-size:.72rem;font-weight:700;letter-spacing:.06em;opacity:.92}
        .gallery-nav{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:4px}
        .gallery-arrows{display:flex;gap:8px}
        /* Sorotan karya — terang, selaras elemen lain */
        .cover-shell{padding:6px 2px 10px}
        .cover-slot{min-width:0;max-width:400px}
        .cover-slot[data-pos="center"]{box-shadow:0 30px 60px -20px rgba(0,119,182,.5)}

        .cover-stage{display:flex;align-items:center;justify-content:center;perspective:1200px;min-height:260px}
        .cover-slot{flex:0 0 min(400px,62%);border:0;background:none;padding:0;cursor:pointer;font-family:var(--font);transition:transform .55s cubic-bezier(.2,.8,.2,1),opacity .45s}
        .cover-slot[data-pos="left"]{transform:translateX(22%) rotateY(30deg) scale(.8);opacity:.94}
        .cover-slot[data-pos="right"]{transform:translateX(-22%) rotateY(-30deg) scale(.8);opacity:.94}
        .cover-slot[data-pos="center"]{z-index:2;border-radius:22px;box-shadow:0 30px 60px -20px rgba(0,119,182,.5)}
        .cover-slot[data-pos="center"] .cover-visual{animation:coverIn .55s cubic-bezier(.2,.8,.2,1)}
        @keyframes coverIn{from{opacity:.15;transform:translateX(var(--covdir,70px)) scale(.93)}to{opacity:1;transform:none}}
        @media(prefers-reduced-motion:reduce){.cover-slot[data-pos="center"] .cover-visual{animation:none}}
        .cover-visual{position:relative;display:block;aspect-ratio:16/10;border-radius:22px;overflow:hidden;background:linear-gradient(140deg,#4fc3f7,#0288d1);color:#fff;text-align:left}
        .cover-visual img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
        .cover-visual::after{content:"";position:absolute;left:0;right:0;bottom:0;top:32%;background:linear-gradient(180deg,transparent,rgba(0,60,105,.93))}
        
       /* ================================================================
   PATCH: Perbaikan Kontras & Keterbacaan Teks Sorotan Karya
   ================================================================ */
.cover-visual::after {
    content: "";
    position: absolute;
    inset: 0;
    z-index: 2;
    pointer-events: none;
    /* Overlay gelap gradasi dari transparan di atas hingga gelap pekat di bawah */
    background: linear-gradient(
        180deg, 
        rgba(0, 0, 0, 0) 25%, 
        rgba(0, 0, 0, 0.45) 60%, 
        rgba(0, 0, 0, 0.88) 100%
    );
}

.cover-cap {
    position: absolute;
    left: 16px;
    right: 16px;
    bottom: 14px;
    z-index: 3; /* Memastikan teks berada di atas lapisan overlay */
    color: #ffffff;
    pointer-events: none;
}

.cover-cap b {
    display: block;
    font-size: 1.05rem;
    font-weight: 800;
    line-height: 1.25;
    color: #ffffff;
    /* Menghapus stroke putih, mengganti dengan drop shadow tegas */
    text-shadow: 0 2px 6px rgba(0, 0, 0, 0.95), 0 0 10px rgba(0, 0, 0, 0.7);
}

.cover-cap small {
    display: block;
    margin-top: 4px;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    color: #e2e8f0; /* Warna agak terang tajam agar kontras dengan latar gelap */
    text-shadow: 0 1px 4px rgba(0, 0, 0, 0.9);
}
        .cover-cap small{display:block;margin-top:3px;font-size:.76rem;font-weight:800;letter-spacing:.06em;color:#fff;opacity:1;text-shadow:0 1px 3px rgba(0,0,0,.95),0 0 12px rgba(0,0,0,.8)}
        .cover-cap b{display:block;font-size:.95rem}.cover-cap small{display:block;margin-top:2px;font-size:.68rem;opacity:.9}
        .cover-dots{display:flex;gap:6px;justify-content:center;margin-top:16px}
        .cover-dots button{width:8px;height:8px;border-radius:50%;border:0;background:rgba(0,119,182,.25);cursor:pointer;padding:0}
        .cover-dots button.active{background:var(--ocean);width:22px;border-radius:99px}

        .gallery-filter{margin-inline:auto;justify-content:center}
        .gallery-count{font-size:.85rem;color:var(--muted)}
        /* Aktivitas */
        footer{margin-top:40px;color:#fff;background:linear-gradient(180deg,#0a4d49,var(--footer))}
        .footer-wave{height:100px;margin-top:-40px;background:var(--bg);clip-path:ellipse(70% 65% at 50% 100%)}
        .footer-inner{padding:46px 0 24px}.footer-grid{display:grid;grid-template-columns:1.25fr .75fr .95fr;gap:32px}
        .footer-links{list-style:none;padding:0;margin:0;display:grid;gap:6px}.footer-links a{font-size:.8rem;text-decoration:none;opacity:.86;padding:.3rem .6rem;margin-left:-.6rem;border-radius:999px;transition:background .25s,box-shadow .25s,color .25s}.footer-links a:hover{opacity:1;color:#8fdcff;background:rgba(0,168,232,.14);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);box-shadow:inset 0 0 0 1px rgba(0,168,232,.3)}
        .socials{display:grid;grid-template-columns:repeat(2,max-content);gap:8px;justify-content:start}.soc-pill{display:flex;align-items:center;gap:10px;width:max-content;max-width:100%;padding:6px 16px 6px 6px;border-radius:14px;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.08);color:#fff;text-decoration:none;font-size:.78rem;font-weight:700;transition:transform .2s,background .2s}.soc-pill:hover{transform:translateY(-2px);background:rgba(255,255,255,.15)}.soc-pill > span{display:inline-flex;align-items:center}.soc-ico{width:32px;height:32px;flex:none;display:grid;place-items:center;border-radius:10px;background:transparent;color:#fff;border:0;box-shadow:none}.soc-ico svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}.soc-ico svg.fill{fill:currentColor;stroke:none}
        .footer-meta{margin-top:34px;padding-top:16px;border-top:1px solid rgba(255,255,255,.15);display:flex;justify-content:space-between;color:rgba(255,255,255,.62);font-size:.7rem}
        .toast{position:fixed;left:50%;bottom:22px;z-index:120;transform:translate(-50%,22px);padding:.8rem 1rem;border-radius:999px;background:rgba(5,30,45,.92);color:#fff;font-size:.78rem;opacity:0;pointer-events:none;transition:.25s}
        .toast.show{transform:translate(-50%,0);opacity:1}
        .reveal{opacity:0;transform:translateY(16px);transition:opacity .65s,transform .65s}
        .reveal.in{opacity:1;transform:none}
        .lightbox{position:fixed;inset:0;z-index:200;background:rgba(2,22,34,.78);backdrop-filter:blur(16px);display:grid;place-items:center;padding:24px;opacity:0;pointer-events:none;transition:opacity .25s;overflow:hidden;overscroll-behavior:contain}
        .lightbox.open{opacity:1;pointer-events:auto}
        .lightbox-panel{width:min(920px,100%);max-height:calc(100dvh - 48px);min-height:0;padding:14px;border-radius:28px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);color:#fff;overflow:hidden}
        .lightbox-default{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr);gap:14px;align-items:stretch;min-height:0}
        .lightbox-description{min-width:0;max-height:calc(100dvh - 110px);overflow-y:auto;overscroll-behavior:contain;padding:12px 8px 12px 4px}
        .lightbox-description p{color:rgba(255,255,255,.75);white-space:pre-wrap;overflow-wrap:anywhere}
        .lightbox-media{aspect-ratio:16/9;max-height:calc(100dvh - 110px);min-height:0;border-radius:20px;overflow:hidden;background:linear-gradient(140deg,#4fc3f7,#0288d1);position:relative;display:grid;place-items:center}
        .lightbox-media img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:none}
        .lightbox-panel.narrow{width:min(460px,100%)}
        .lightbox-panel.narrow .lightbox-default{grid-template-columns:minmax(0,1fr)}
        .lightbox-panel.narrow .lightbox-description{max-height:calc(100dvh - 110px)}
        .lightbox-media.portrait{aspect-ratio:3/4;max-height:64vh;max-width:min(400px,80vw);margin-inline:auto}
        .lightbox-project-shell{min-height:0;max-height:calc(100dvh - 110px);overflow:hidden}
        .lightbox-project-body{min-height:0;max-height:calc(100dvh - 110px);overflow-y:auto;overscroll-behavior:contain;padding-right:12px}
        .close{position:absolute;right:18px;top:14px;width:44px;height:44px;border-radius:50%;border:1px solid rgba(255,255,255,.35);background:rgba(255,255,255,.12);color:#fff;font-size:22px;cursor:pointer;z-index:2}
        .back-top{position:fixed;right:20px;bottom:20px;z-index:110;width:48px;height:48px;border-radius:50%;border:1px solid var(--line-strong);background:var(--surface-strong);box-shadow:var(--shadow);cursor:pointer;display:none;font-size:20px}
        .back-top.show{display:grid;place-items:center}.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
        .page-hero{padding:72px 0 34px}.page-hero h1{max-width:760px;margin:.55rem 0 0;font-size:clamp(2.3rem,5vw,4.2rem);line-height:1.04;letter-spacing:-.055em}.page-hero h1 em{color:var(--ocean);font-style:normal}.page-hero p{max-width:650px;color:var(--muted);font-size:1rem}
        .content-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:14px}.content-panel{padding:22px;border-radius:22px}.content-panel h2{margin:0 0 8px;font-size:1.35rem}.content-panel p{color:var(--muted)}.quote-panel{padding:34px;border-radius:28px;background:linear-gradient(145deg,#0077B6,#003d69);color:#fff;box-shadow:0 22px 45px -24px rgba(0,77,135,.8)}.quote-panel p{font-size:1.25rem;line-height:1.45}.quote-panel small{color:rgba(255,255,255,.72)}
        .vm-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px;align-items:start}.vm-col{display:grid;gap:18px;align-content:start}
        .vm-visi{position:relative;overflow:hidden}
        .vm-num{position:absolute;right:14px;top:2px;font-size:3.4rem;font-weight:800;line-height:1;color:transparent;-webkit-text-stroke:1.5px rgba(0,119,182,.4);pointer-events:none;user-select:none}

        .quote-card{position:relative;overflow:hidden;padding:24px;border-radius:22px;background:#fff}
        .quote-card::before{content:"";position:absolute;left:0;top:0;bottom:0;width:6px;background:linear-gradient(180deg,#18a9ee,#0077B6)}
        .quote-mark{display:block;font-size:3.2rem;line-height:.8;font-weight:800;color:var(--ocean);opacity:.28}
        .quote-text{margin:10px 0 0;font-size:1.08rem;line-height:1.6;color:#1c2b36}
        .quote-by{display:flex;align-items:center;gap:.75rem;margin-top:18px}
        .quote-avatar{width:46px;height:46px;flex:none;border-radius:50%;display:grid;place-items:center;color:#fff;font-weight:800;background:linear-gradient(150deg,#55dcff,#0077B6)}
        .batch-title{display:inline-block;font-size:1.05rem;font-weight:800;letter-spacing:.12em;color:var(--ocean)}
        .member-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}.member-card{overflow:hidden;border-radius:18px;min-width:0}.member-photo{position:relative;aspect-ratio:3/4;overflow:hidden;background:linear-gradient(155deg,#4fc3f7,#0288d1)}.member-photo::after{content:"";position:absolute;inset:38% 0 0;background:linear-gradient(180deg,transparent,rgba(0,70,120,.9))}.member-photo img{width:100%;height:100%;object-fit:cover;display:block}.member-photo img:not([src]){display:none}.member-fallback{position:absolute;inset:0;display:grid;place-items:center;color:#fff;font-size:2.6rem;font-weight:800}.member-info{position:absolute;z-index:2;left:14px;right:14px;bottom:13px;color:#fff}.member-info h3{margin:0;font-size:.85rem;line-height:1.2}.member-info p{margin:5px 0 0;color:#a9efff;font-size:.65rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em}.member-ig{display:flex;align-items:center;gap:5px;margin-top:5px;font-size:.62rem;font-weight:700;color:#fff;opacity:.94}.member-ig svg{width:12px;height:12px;flex:none;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}.faq-layout{display:grid;grid-template-columns:1.05fr .95fr;gap:20px}.faq-list{display:grid;gap:10px}.faq-item{padding:13px 18px;border-radius:16px;position:relative;overflow:hidden}.faq-item::before{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(255,255,255,.6),transparent 55%);pointer-events:none}.faq-item summary,.faq-item p{position:relative;z-index:1}.faq-item summary{cursor:pointer;font-weight:800}.faq-item p{color:var(--muted);margin:.7rem 0 0;font-size:.9rem}.aspiration textarea{width:100%;min-height:170px;resize:vertical;border:1px solid var(--line);border-radius:16px;background:var(--surface-strong);color:var(--ink);padding:14px;font:inherit;margin:12px 0}.privacy-note{display:flex;gap:9px;align-items:flex-start;color:var(--muted);font-size:.78rem}.privacy-note strong{color:var(--ocean)}.testi-cols{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;max-height:620px;overflow:hidden;-webkit-mask-image:linear-gradient(to bottom,transparent,black 10%,black 90%,transparent);mask-image:linear-gradient(to bottom,transparent,black 10%,black 90%,transparent)}
.testi-col{display:flex;flex-direction:column;gap:16px;padding-bottom:16px;animation:testi-col-up 24s linear infinite;will-change:transform;transform:translateZ(0)}
.testi-col .testi-card{flex:none;width:100%;background:#fff;border:1px solid var(--line-strong);box-shadow:var(--shadow)}
        .testi-who{display:flex;align-items:center;gap:.6rem;margin-top:2px}
        .testi-avatar{width:36px;height:36px;flex:none;border-radius:50%;display:grid;place-items:center;color:#fff;font-size:.85rem;font-weight:800;background:linear-gradient(150deg,#55dcff,#0077B6)}
        .testi-who strong{display:block;font-size:.88rem;line-height:1.2}.testi-who small{font-size:.74rem}
        @keyframes testi-col-up{to{transform:translateY(-50%)}}


        @media(prefers-reduced-motion:reduce){.testi-col{animation:none}}.works-page-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}


        @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}.reveal{opacity:1;transform:none}.marquee-track{animation:none}.cover-slot{transition:none}}
        /* Halaman Karya */
        .portfolio-hero{padding-top:20px;padding-bottom:28px}
        .portfolio-hero-shell{position:relative;overflow:hidden;padding:34px 36px 30px;border-radius:34px;display:grid;grid-template-columns:1fr auto;gap:28px;align-items:end;background:linear-gradient(135deg,rgba(255,255,255,.84),rgba(236,251,255,.65))}
        .portfolio-gridlines{position:absolute;inset:0;opacity:.55;background-image:linear-gradient(rgba(0,119,182,.08) 1px,transparent 1px),linear-gradient(90deg,rgba(0,119,182,.08) 1px,transparent 1px);background-size:28px 28px;pointer-events:none}
        .portfolio-hero-shell::after{content:"";position:absolute;width:390px;height:390px;right:-120px;top:-190px;border-radius:50%;background:radial-gradient(circle,rgba(0,229,255,.2),transparent 68%);filter:blur(5px);pointer-events:none}
        .portfolio-hero-copy{position:relative;z-index:1;max-width:770px}.portfolio-hero-copy h1{margin:.55rem 0 0;font-size:clamp(2.3rem,5.4vw,4.5rem);line-height:1;letter-spacing:-.055em}.portfolio-hero-copy h1 em{font-style:normal;color:var(--ocean)}.portfolio-hero-copy p{max-width:680px;margin:14px 0 0;color:var(--muted);font-size:.94rem}
        .portfolio-hero-data{position:relative;z-index:1;display:flex;gap:8px}.portfolio-hero-data div{min-width:86px;padding:11px 12px;border-radius:16px;background:rgba(255,255,255,.54);border:1px solid rgba(255,255,255,.75);box-shadow:0 10px 20px rgba(0,119,182,.06)}.portfolio-hero-data strong{display:block;font-size:1.3rem;line-height:1}.portfolio-hero-data span{display:block;margin-top:5px;color:var(--muted);font-size:.56rem;font-weight:900;letter-spacing:.13em}
        .portfolio-section{padding-top:18px}.portfolio-toolbar{display:flex;justify-content:space-between;align-items:end;gap:20px;margin-bottom:20px}.portfolio-toolbar>div:first-child{flex:0 0 auto;max-width:100%}.portfolio-toolbar h2{margin:6px 0 0;font-size:clamp(1.65rem,3vw,2.45rem);letter-spacing:-.045em}.portfolio-toolbar h2 em{font-style:normal;color:var(--ocean)}
        .portfolio-controls{display:flex;flex-wrap:wrap;align-items:center;justify-content:flex-end;gap:12px}.portfolio-search-wrap{display:flex;align-items:center;gap:10px;flex:1 1 300px;min-width:min(300px,100%);padding:0 14px;height:48px;border-radius:999px;background:rgba(255,255,255,.72);border:1px solid rgba(0,119,182,.12);box-shadow:0 12px 28px rgba(0,119,182,.07);backdrop-filter:blur(12px)}.portfolio-search-wrap:focus-within{border-color:rgba(0,168,232,.48);box-shadow:0 0 0 4px rgba(0,168,232,.12)}.portfolio-search-wrap svg{width:18px;height:18px;stroke:var(--ocean);stroke-width:2;fill:none}.portfolio-search-wrap input{width:100%;border:0;background:transparent;font:600 .8rem/1 var(--font);color:var(--ink);padding:0}.portfolio-search-wrap input::placeholder{color:rgba(16,20,24,.52)}
        .portfolio-filter{display:flex;flex-wrap:wrap;gap:5px;padding:5px;border-radius:999px;max-width:100%}.portfolio-filter::-webkit-scrollbar{display:none}.portfolio-filter-btn{border:0;display:inline-flex;align-items:center;gap:7px;white-space:nowrap;padding:8px 12px;min-height:35px;border-radius:999px;background:transparent;color:var(--muted);font-size:.7rem;font-weight:900;cursor:pointer;font-family:var(--font);transition:.2s}.portfolio-filter-btn span{font-size:.58rem;opacity:.65}        .portfolio-filter-btn.active{color:#fff;background:linear-gradient(180deg,#1596dc,#0077B6);box-shadow:0 9px 18px rgba(0,119,182,.2),inset 0 1px 0 rgba(255,255,255,.5);position:relative;overflow:hidden}
        .portfolio-filter-btn.active::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(255,255,255,.35),transparent 55%);pointer-events:none}
        .portfolio-sort-wrap{display:inline-flex;align-items:center;gap:8px;height:48px;padding:0 10px 0 14px;border-radius:999px;background:#fff;border:1px solid rgba(0,119,182,.14);box-shadow:0 10px 24px -18px rgba(0,88,140,.45);flex:none}
        .portfolio-sort-wrap:focus-within{border-color:rgba(0,168,232,.48);box-shadow:0 0 0 4px rgba(0,168,232,.12)}
        .portfolio-sort-wrap label{font-size:.66rem;font-weight:900;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);cursor:pointer;white-space:nowrap}
        .portfolio-sort-field{position:relative;display:flex;align-items:center;flex:1 1 auto}
        .portfolio-sort-field select{-webkit-appearance:none;appearance:none;border:0;background:transparent;height:44px;width:100%;padding:0 24px 0 0;margin:0;font:800 .8rem var(--font);color:var(--ink);cursor:pointer}
        .portfolio-sort-field select:focus-visible{outline:2px solid var(--ocean);outline-offset:2px;border-radius:8px}
        .portfolio-sort-field svg{position:absolute;right:2px;width:16px;height:16px;pointer-events:none;stroke:var(--ocean);stroke-width:2;fill:none}
        .portfolio-results{margin:0 0 18px;display:flex;align-items:center;justify-content:flex-end;color:var(--muted);font-size:.72rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
        /* Kartu unggulan: berlaku untuk item paling atas yang sedang tampil, bukan judul tertentu. */
        .portfolio-project.is-featured{display:grid;grid-template-columns:1.28fr .72fr;grid-column:1/-1;border-radius:28px;min-height:420px;transform:translateZ(0);cursor:pointer}
        .portfolio-project.is-featured .project-visual,.portfolio-project.is-featured .article-project-visual{min-height:420px;aspect-ratio:16/9}
        .portfolio-project.is-featured .project-copy{padding:clamp(24px,3.2vw,38px) clamp(22px,3vw,36px);display:flex;flex-direction:column;justify-content:center;background:rgba(255,255,255,.54)}
        .portfolio-project.is-featured .project-copy h3{margin:12px 0 0;font-size:clamp(2rem,3vw,3rem);line-height:1.02;letter-spacing:-.05em}
        .portfolio-project.is-featured .project-copy p{margin:12px 0 0;color:var(--muted);font-size:.82rem;line-height:1.7;max-width:420px;min-height:0;display:block;-webkit-line-clamp:unset;overflow:visible}
        .project-index{display:none}
        .portfolio-project.is-featured .project-index{display:block;color:var(--muted);font-weight:900;letter-spacing:.06em;text-transform:uppercase}
        .featured-tags{display:none;flex-wrap:wrap;gap:6px;margin-top:18px}
        .portfolio-project.is-featured .featured-tags{display:flex}
        .featured-tags span{padding:6px 9px;border-radius:999px;background:rgba(255,255,255,.54);border:1px solid rgba(0,119,182,.1);font-size:.58rem;font-weight:900;color:var(--muted)}
        .lightbox-project{display:none}.lightbox-project.is-open{display:block}.lightbox-project-shell{display:grid;grid-template-columns:1.2fr .8fr;gap:20px;padding:8px 2px 2px}.lightbox-project-visual{position:relative;min-height:320px;border-radius:24px;overflow:hidden;background:linear-gradient(140deg,var(--c1),var(--c2));border:1px solid rgba(255,255,255,.22);box-shadow:inset 0 4px 12px rgba(255,255,255,.2)}.lightbox-project-visual::before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 12% 12%,rgba(255,255,255,.7),transparent 18%),linear-gradient(145deg,rgba(255,255,255,.08),rgba(0,0,0,.08));pointer-events:none}.lightbox-project-body{padding:12px 8px 8px;color:#fff}.project-preview-kicker{display:inline-flex;align-items:center;gap:8px;font-size:.58rem;font-weight:900;letter-spacing:.16em;text-transform:uppercase;color:#dffaff}.project-preview-title{margin:14px 0 10px;font-size:clamp(1.8rem,3vw,3rem);line-height:1.02;letter-spacing:-.05em}.project-preview-description{margin:0;color:rgba(255,255,255,.8);font-size:.9rem;line-height:1.75}.project-preview-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:22px}.project-preview-grid div{padding:12px 14px;border-radius:14px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.15)}.project-preview-grid span{display:block;color:rgba(255,255,255,.72);font-size:.56rem;font-weight:900;letter-spacing:.12em;text-transform:uppercase}.project-preview-grid strong{display:block;margin-top:6px;font-size:1rem;font-weight:800}.project-preview-link{display:inline-flex;align-items:center;gap:8px;margin-top:22px;padding:0;text-decoration:none;color:#dffaff;font-size:.72rem;font-weight:900;letter-spacing:.1em;text-transform:uppercase}.project-preview-link span{font-size:1rem}.project-preview-surface{position:absolute;inset:0}
        .lightbox-default[hidden]{display:none}.lightbox-project[hidden]{display:none}.lightbox-panel.project-mode{width:min(980px,100%)}
        .portfolio-supporting{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}.portfolio-project{border-radius:25px;overflow:hidden;transition:transform .26s,box-shadow .26s}.portfolio-project:hover{transform:translateY(-6px)}.project-visual{position:relative;width:100%;aspect-ratio:16/10;border:0;border-radius:0;background:linear-gradient(145deg,var(--c1),var(--c2));display:block;overflow:hidden;cursor:pointer;font-family:var(--font);color:#fff}.project-visual::before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 15% 15%,rgba(255,255,255,.74),transparent 17%),linear-gradient(145deg,rgba(255,255,255,.08),rgba(0,0,0,.1))}.project-visual::after{content:"";position:absolute;inset:auto -10% -42% 26%;height:75%;border-radius:50%;background:rgba(255,255,255,.14);filter:blur(18px)}.project-shine{position:absolute;inset:0;background:linear-gradient(110deg,transparent 37%,rgba(255,255,255,.35) 50%,transparent 63%);transform:translateX(-120%);transition:transform .65s;z-index:5}.portfolio-project:hover .project-shine{transform:translateX(120%)}
        .article-project-visual{position:relative;display:block;aspect-ratio:16/10;overflow:hidden;background:linear-gradient(145deg,#0077B6,#00A8E8);color:#fff;text-decoration:none}
        .article-project-visual::after{content:"";position:absolute;inset:35% 0 0;background:linear-gradient(180deg,transparent,rgba(0,35,60,.72));pointer-events:none}
        .portfolio-article .work-photo{object-fit:cover}
        .div-badge-artikel{background:linear-gradient(180deg,#00A8E8,#0077B6)}
        .article-copy h3 a{color:inherit;text-decoration:none}
        .article-copy h3 a:hover{color:var(--ocean)}
        .article-copy p{min-height:0}
        .article-meta{display:block;color:var(--muted);font-size:.65rem;font-weight:900;letter-spacing:.06em;text-transform:uppercase}
        .article-read-more{display:inline-flex;align-items:center;gap:7px;margin-top:12px;color:var(--ocean);font-size:.7rem;font-weight:900;text-decoration:none}
        .article-read-more span{transition:transform .2s}
        .article-read-more:hover span{transform:translate(2px,-2px)}
        /* Kartu artikel: tinggi ringkasan seragam + chip tanggal di atas gambar. */
        .portfolio-article .article-copy p{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
        .article-date-chip{position:absolute;left:14px;top:12px;z-index:4;padding:.32rem .66rem;border-radius:999px;
        background:rgba(2,20,32,.55);border:1px solid rgba(255,255,255,.35);color:#fff;font-size:.66rem;font-weight:800;
        letter-spacing:.03em;backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}
        .portfolio-article .article-meta{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
        .portfolio-article .article-meta i{font-style:normal;opacity:.45}
        .portfolio-article .project-copy{padding:16px 17px 18px}
        .portfolio-article .article-copy h3{font-size:1.05rem;line-height:1.35;margin:7px 0 0}
        .work-photo{position:absolute;inset:0;z-index:3;width:100%;height:100%;object-fit:cover}
        .mini-browser{position:absolute;z-index:2;left:15%;right:15%;top:17%;bottom:18%;border-radius:17px;background:rgba(4,28,40,.91);box-shadow:0 22px 32px rgba(0,54,73,.2);padding:12px}.mini-browser-bar{display:flex;gap:5px}.mini-browser-bar i{width:7px;height:7px;border-radius:50%;background:#ff6b6b}.mini-browser-bar i:nth-child(2){background:#ffd43b}.mini-browser-bar i:nth-child(3){background:#70E000}.mini-browser>span{display:block;height:6px;border-radius:999px;background:#00E5FF;margin-top:12px;width:88%;box-shadow:0 0 9px rgba(0,229,255,.25)}.mini-browser>span:nth-child(3){width:65%;margin-left:13%}.mini-browser>span:nth-child(4){width:46%}.mini-design{position:absolute;z-index:2;left:25%;top:15%;width:44%;height:67%;border-radius:16px;background:linear-gradient(145deg,#f9ffff,#dffdf6);box-shadow:0 24px 38px rgba(0,79,90,.15);transform:rotate(-7deg);color:#08756a;padding:19px}.mini-design b{font-size:2.6rem;line-height:1}.mini-design i{display:block;height:5px;width:75%;border-radius:99px;background:#00a99d;margin-top:auto}.mini-design span{display:block;width:34px;height:34px;border-radius:50%;background:#38B000;margin-top:12px}.mini-article{position:absolute;z-index:2;left:23%;top:16%;width:44%;height:65%;border-radius:15px;background:linear-gradient(145deg,#fbffff,#e2f8ff);box-shadow:0 23px 35px rgba(0,73,99,.15);transform:rotate(-7deg);padding:18px;color:#0c5574}.mini-article b{font-size:2.4rem;line-height:1}.mini-article span{display:block;height:5px;border-radius:99px;background:#00A8E8;margin-top:18px;width:84%}.mini-article span:nth-child(3){width:62%}.mini-article i{display:block;width:24px;height:24px;border-radius:50%;background:#0077B6;margin-top:15px}
        .project-copy{padding:17px 18px 19px}
        .work-initial{position:absolute;inset:0;z-index:2;display:grid;place-items:center;font-size:4.2rem;font-weight:800;color:rgba(255,255,255,.92);text-shadow:0 4px 22px rgba(0,50,90,.35)}
        .lightbox-project-visual .work-initial{font-size:5rem}.project-copy h3{margin:8px 0 0;font-size:1.03rem;letter-spacing:-.02em}.project-copy p{margin:5px 0 0;color:var(--muted);font-size:.72rem;line-height:1.6;min-height:2.3em}
        .portfolio-empty{padding:36px 22px;text-align:center;border-radius:23px;margin-top:18px}.empty-orb{margin:0 auto 12px;width:50px;height:50px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(145deg,#e8fbff,#b7eef8);color:var(--ocean);font-size:1.2rem;box-shadow:inset 0 2px 8px rgba(255,255,255,.8),0 10px 24px rgba(0,119,182,.11)}.portfolio-empty h3{font-size:1rem}.portfolio-empty p{margin:4px auto 0;max-width:400px;color:var(--muted);font-size:.72rem}.portfolio-empty-reset{margin-top:14px;border:1px solid rgba(0,119,182,.18);background:rgba(255,255,255,.6);padding:8px 12px;border-radius:999px;color:var(--ocean);font:800 .7rem var(--font);cursor:pointer}.portfolio-note{display:flex;gap:11px;align-items:center;margin-top:20px;padding:13px 16px;border-radius:17px;background:rgba(255,255,255,.33);border:1px dashed rgba(0,119,182,.16)}.note-orb{width:31px;height:31px;border-radius:50%;display:grid;place-items:center;flex:none;background:linear-gradient(145deg,#fff,#dffbff);color:var(--ocean);font-size:.8rem}.portfolio-note p{margin:0;color:var(--muted);font-size:.68rem;line-height:1.55}.portfolio-note strong{color:var(--ink)}
        @media(prefers-reduced-motion:reduce){.portfolio-project,.project-shine{transition:none}}
        /* Lantai ukuran teks fungsional: tidak ada teks antarmuka di bawah 12px. */
        .brand-text small,.member-info p,.portfolio-hero-data span,.project-index,.featured-tags span,.portfolio-results,.portfolio-empty p,.portfolio-note p,.quote-panel small,.testi-who small,.member-ig,.hero-badge,.toast,.footer-meta,.footer-links a,.project-preview-grid span,.project-preview-kicker,.project-preview-link,.portfolio-filter-btn,.tag,.gallery-caption small,.cover-cap small,.faq-item summary,.portfolio-empty-reset{font-size:.8125rem}
        .portfolio-filter-btn span{font-size:.7rem}
        .gallery-body p,.project-copy p,.testi-card p,.faq-item p,.content-panel p{font-size:.9375rem}
        /* Responsif: hanya 1024px (tablet) dan 640px (HP). */
        @media(max-width:1024px){
        .desktop-nav{display:none}.menu-toggle{display:grid}
        .mobile-menu{width:min(1180px,calc(100% - 2rem));margin:6px auto 0;padding:8px;display:none;flex-direction:column;gap:2px;border-radius:24px;background:#fff;border:1px solid var(--line-strong);box-shadow:var(--shadow)}.mobile-menu.open{display:flex}
        .mobile-menu a{padding:12px 14px;min-height:44px;display:flex;align-items:center;border-radius:14px;text-decoration:none;font-weight:700;font-size:.95rem}
        .testi-cols{grid-template-columns:repeat(2,1fr)}.member-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
        .portfolio-hero-shell{grid-template-columns:1fr}.portfolio-hero-data{justify-self:start}.portfolio-project.is-featured{grid-template-columns:1fr}.portfolio-project.is-featured .project-visual{min-height:300px;aspect-ratio:16/10}.portfolio-project.is-featured .project-copy{padding:22px}.portfolio-supporting{grid-template-columns:repeat(2,1fr)}
        .portfolio-toolbar{align-items:flex-start;flex-direction:column}.portfolio-controls{flex-wrap:wrap;flex-direction:column;align-items:stretch;width:100%}.portfolio-sort-wrap{width:100%}.portfolio-search-wrap{flex:none;width:100%}.portfolio-filter{justify-content:flex-start;flex:none;max-width:100%;overflow-x:auto}
        .faq-layout{grid-template-columns:1fr}.vm-grid{grid-template-columns:1fr}.vm-col{display:contents}.vm-misi{order:1}.vm-visi{order:2}.vm-quote{order:3}
        }
        @media(max-width:640px){
        .glass{-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px);background:rgba(255,255,255,.88)}
        @supports not (backdrop-filter:blur(1px)){.glass{background:#fff}}
        .site-header{padding:6px}.nav{height:54px}.footer-grid{grid-template-columns:1fr}.footer-meta{flex-direction:column}.mobile-menu{width:calc(100% - 14px)}
        .hero-grid{grid-template-columns:1fr;text-align:center;gap:2rem}.hero-copy{max-width:640px;margin-inline:auto;order:1}.hero-sub{margin-inline:auto}.hero-actions{justify-content:center}.hero-media{max-width:520px;margin-inline:auto;justify-self:center;order:2}.hero-actions .btn{width:100%}
        .divisions-layout{grid-template-columns:1fr}.division-tabs{grid-template-columns:repeat(3,1fr)}.division-tab{padding:.7rem .4rem;text-align:center}.division-tab-top{flex-direction:column;gap:.4rem}.division-tab small{display:none}.division-tab .div-num{border-right:0;border-bottom:2px solid rgba(0,119,182,.32);padding-right:0;margin-right:0;padding-bottom:.3rem;font-size:1rem}
        .section-heading{grid-template-columns:1fr}
        .testi-cols{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;padding-bottom:10px;max-height:none;scrollbar-width:none}.testi-cols::-webkit-scrollbar{display:none}.testi-col{display:contents}.testi-card{flex:0 0 84%;scroll-snap-align:center}.testi-cols [aria-hidden="true"]{display:none}
        .member-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        .cover-slot{flex-basis:74%}.cover-stage{min-height:220px;overflow:hidden;border-radius:20px}
        .gallery-filter{max-width:100%;overflow-x:auto}.filter-bar{border-radius:24px}
        .portfolio-hero-data{width:100%;display:grid;grid-template-columns:repeat(3,1fr)}.portfolio-supporting{grid-template-columns:1fr}.portfolio-project.is-featured{border-radius:21px;min-height:0}.portfolio-project.is-featured .project-visual{min-height:0;aspect-ratio:16/10}.portfolio-project.is-featured .project-copy{padding:22px}.portfolio-project.is-featured .project-copy h3{font-size:1.6rem}.portfolio-project.is-featured .project-index,.portfolio-project.is-featured .featured-tags{display:none}.lightbox{padding:12px}.lightbox-panel{width:100%;max-width:100%}.lightbox-media.portrait{max-height:52vh;max-width:100%}.lightbox-project-shell{grid-template-columns:1fr;gap:8px}.project-preview-grid{grid-template-columns:1fr 1fr}
        .faq-item{padding:12px 15px}
        /* HP: semua kartu karya memakai susunan dan ukuran teks yang sama. */
        .portfolio-supporting .portfolio-project:not(.portfolio-article){display:flex;flex-direction:column}
        .portfolio-supporting .portfolio-project:not(.portfolio-article) .project-visual{flex:none}
        .portfolio-supporting .portfolio-project:not(.portfolio-article) .project-copy{flex:1;display:flex;flex-direction:column;justify-content:center;padding:10px 12px}
        .portfolio-supporting .portfolio-project:not(.portfolio-article) .project-copy h3{margin:0;font-size:1rem;line-height:1.3;letter-spacing:-.02em}
        .portfolio-supporting .portfolio-project:not(.portfolio-article) .project-copy p{margin:10px 0 0;min-height:0;line-height:1.7}
        .portfolio-supporting .portfolio-project:not(.portfolio-article) .project-copy .work-links{margin-top:10px}
        }
        /* Fase 3: statistik, filter anggota, formulir, bagan. */
        .stat-band{display:grid;grid-template-columns:repeat(4,1fr);gap:var(--gap);padding:22px;border-radius:var(--radius-card);text-align:center}
        .stat strong{display:block;font-size:clamp(1.6rem,1.2rem + 2vw,2.4rem);letter-spacing:-.03em}
        .stat span{display:block;margin-top:4px;color:var(--muted);font-size:.8125rem;font-weight:700}
        .member-filter{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
        .member-filter .filter-bar{margin-bottom:0}
        .batch-select{display:flex;align-items:center;gap:8px;font-size:.8125rem;font-weight:700;color:var(--muted)}
        .batch-select select{min-height:44px;border-radius:999px;border:1px solid var(--line-strong);background:#fff;padding:0 14px;font:inherit;font-weight:700;color:var(--ink)}
        .narrow-panel{max-width:680px;margin-inline:auto}
        .service-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .hp-field{position:absolute !important;left:-9999px;width:1px;height:1px;opacity:0}
        .form-status{margin:10px 0;min-height:1.4em;font-size:.85rem;font-weight:700;color:var(--ocean)}
        .btn[disabled]{opacity:.6;cursor:wait}
        a.member-ig{text-decoration:none;color:#fff}
        .org-chart{display:grid;gap:14px;margin-top:6px}
        .org-tier{padding:18px 20px;border-radius:20px;background:var(--surface);border:1px solid var(--line-strong);box-shadow:var(--shadow)}
        .org-tier .focus-list{margin-top:10px}
        .misi-list{list-style:none;margin:16px 0 0;padding:0;display:grid;gap:10px}
        .misi-list li{display:flex;gap:.7rem;align-items:flex-start;background:rgba(255,255,255,.6);border:1px solid var(--line);border-radius:16px;padding:12px 14px;font-size:.9rem}
        .misi-num{flex:none;width:28px;height:28px;border-radius:50%;display:grid;place-items:center;color:#fff;font-weight:800;font-size:.8rem;background:linear-gradient(160deg,#5bdfff,#0077B6)}
        @media(max-width:640px){.stat-band{grid-template-columns:repeat(2,1fr)}.service-row{grid-template-columns:1fr}}
        /* Halaman Karya: toolbar sticky, chip satu baris, badge divisi. */
        .portfolio-controls{position:sticky;top:74px;z-index:60}
        .portfolio-filter{flex-wrap:nowrap;overflow-x:auto;scrollbar-width:none}
        .portfolio-filter::-webkit-scrollbar{display:none}
        .div-badge{position:absolute;left:14px;bottom:12px;z-index:4;padding:.35rem .7rem;border-radius:999px;font-size:.7rem;font-weight:800;color:#fff;letter-spacing:.04em}
        .div-badge-jurnalistik{background:linear-gradient(180deg,#00A8E8,#0077B6)}
        .div-badge-desain{background:linear-gradient(180deg,#19DCCB,#00A99D)}
        .div-badge-programming{background:linear-gradient(180deg,#70E000,#38B000)}
        .stack-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
        .stack-chips span{padding:.3rem .6rem;border-radius:999px;background:rgba(0,119,182,.08);border:1px solid rgba(0,119,182,.16);font-size:.7rem;font-weight:800;color:var(--ocean)}
        .work-links{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;align-items:center}
        .soon-note{display:inline-flex;align-items:center;min-height:30px;padding:4px 11px;border-radius:999px;background:#fff;border:1px solid rgba(0,119,182,.18);font-size:.78rem;font-weight:800;color:var(--muted)}
        #projectPreviewAction{display:none}
        @media(max-width:640px){
        @media(max-width:640px){
        #projectPreviewLinkBox{display:none}
        .member-info{left:10px;right:10px;bottom:9px}
        .member-info h3{font-size:.78rem}
        .member-info p{font-size:.6rem}
        .member-ig{font-size:.6rem}
        .portfolio-filter{flex-wrap:wrap;overflow:visible}
        .project-preview-grid{grid-template-columns:1fr}
        }
        .portfolio-hero{padding-top:10px}.portfolio-hero-shell{padding:22px 20px}
        #projectPreviewAction{display:flex;width:100%;justify-content:center;align-items:center;gap:8px;margin-top:18px;min-height:48px;border-radius:14px;background:linear-gradient(180deg,#18a9ee,#0077B6);color:#fff;font-weight:800;font-size:.85rem;text-decoration:none}
        .lightbox-panel.project-mode{border-radius:24px 24px 0 0;align-self:end;animation:sheetUp .35s cubic-bezier(.2,.8,.2,1)}
        @keyframes sheetUp{from{transform:translateY(40px);opacity:.4}to{transform:none;opacity:1}}
        }
        @media(prefers-reduced-motion:reduce){.lightbox-panel.project-mode{animation:none}}
        @media(max-width:767px){
            .hero-nav{display:none}
            .lightbox-default{grid-template-columns:minmax(0,1fr);gap:8px}
            .lightbox-media{max-height:38dvh}
            .lightbox-description{max-height:34dvh}
            .lightbox-panel.narrow .lightbox-description{max-height:34dvh}
            .lightbox-project-shell{grid-template-columns:minmax(0,1fr);gap:8px;max-height:calc(100dvh - 82px)}
            .lightbox-project-visual{min-height:180px;max-height:34dvh}
            .lightbox-project-body{max-height:34dvh}
        }
        </style>
@if ($page !== 'recruitment')
    @include('partials.public-nav-style')
@endif
</head>
<body>

<?php if ($isHome): ?>
    @include('partials.home-loader')
<?php endif; ?>

<?php if ($page !== 'recruitment'): ?>
    @include('partials.public-nav')
<?php endif; ?>

<?php
// FASE 3 Fitur 3: banner pengumuman aktif (is_active + dalam rentang tanggal).
$smagaBanners = [];
try {
    $smagaBanners = \App\Models\Announcement::active()->orderBy('order')->orderByDesc('id')->get();
} catch (\Throwable $e) { $smagaBanners = []; }
?>
<?php foreach ($smagaBanners as $smagaBanner): ?>
<div class="wrap" style="margin-top:12px"><div class="glass" role="note" style="border-radius:20px;padding:14px 18px;display:flex;gap:12px;align-items:center;flex-wrap:wrap">
    <span class="section-kicker">PENGUMUMAN</span>
    <span><strong><?= smaga_e($smagaBanner->title) ?></strong><?php if (!empty($smagaBanner->message)): ?> — <?= smaga_e($smagaBanner->message) ?><?php endif; ?></span>
    <?php $bannerLink = \App\Support\SafeUrl::output($smagaBanner->link); if ($bannerLink !== '#'): ?><a class="btn btn-glass btn-small" href="<?= smaga_e($bannerLink) ?>">Selengkapnya</a><?php endif; ?>
</div></div>
<?php endforeach; ?>

<main>
<?php if ($page === 'home'): ?>
    <!-- HERO -->
    <section class="section hero" id="beranda">
        <div class="wrap hero-grid">
            <div class="hero-copy reveal">
                <span class="eyebrow"><span class="eyebrow-dot"></span> <?= smaga_e($smagaCopy('home.hero.eyebrow', 'Jurnalistik × Desain Grafis × Programming')) ?></span>
                <h1><?= smaga_e($smagaCopy('home.hero.title', 'Tempat siswa Smaga belajar dunia teknologi.')) ?></h1>
                <p class="hero-sub"><?= smaga_e($smagaCopy('home.hero.description', 'Administrator adalah tempat siswa SMAGA mengeksplorasi ide, mengasah kreativitas, dan menciptakan sesuatu bersama melalui jurnalistik, desain grafis, dan programming.')) ?></p>
                <div class="hero-actions">
                    <?php $recHero = ['label' => 'Gabung Menjadi Administrator', 'countdown' => '']; try { $recHero = \App\Http\Controllers\RecruitmentController::heroState(); } catch (\Throwable $e) {} ?>
                    <a class="btn <?= !empty($recHero['open']) ? 'btn-primary' : 'btn-closed' ?>" href="<?= route('recruitment') ?>"><?= smaga_e($recHero['label']) ?></a>
                    <a class="btn btn-glass" href="<?= route('works') ?>">Lihat Hasil Karya</a>
                </div>
                <?php if (!empty($recHero['countdown'])): ?><p class="hero-countdown muted" style="font-size:.82rem;font-weight:700;margin-top:10px"><?= smaga_e($recHero['countdown']) ?></p><?php endif; ?>
            </div>
            <div class="hero-media reveal">
                <div class="hero-frame">
                    <div class="hero-slides" id="heroSlides">
                        <?php foreach ($heroPhotos as $hi => $hp): ?>
                            <div class="hero-slide<?= $hi === 0 ? ' active' : '' ?>">
                                <?php if (!empty($hp['src'])): ?><img src="<?= smaga_e($smagaPublicImage($hp['src'])) ?>" alt="<?= smaga_e($hp['caption']) ?>" style="object-position:<?= smaga_e($hp['focal']) ?>" loading="eager" decoding="async" onload="var ph=this.parentNode.querySelector('.hero-ph');if(ph)ph.style.display='none'" onerror="this.style.display='none'"><?php endif; ?>
                                <span class="hero-ph"><span><b>Administrator Smaga</b><small><?= smaga_e($hp['caption']) ?></small></span></span>
                                <span class="hero-cap"><span class="hero-badge"><?= smaga_e($hp['badge']) ?></span></span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (count($heroPhotos) > 1): ?>
                            <button class="hero-nav hero-prev" id="heroPrev" type="button" aria-label="Foto sebelumnya">‹</button>
                            <button class="hero-nav hero-next" id="heroNext" type="button" aria-label="Foto berikutnya">›</button>
                        <?php endif; ?>
                        <span class="hero-dots" id="heroDots"><?php foreach ($heroPhotos as $hi => $hp): ?><button type="button" class="<?= $hi === 0 ? 'active' : '' ?>" data-hero-dot="<?= $hi ?>" aria-label="Foto <?= $hi + 1 ?>"></button><?php endforeach; ?><?php if (count($heroPhotos) > 1): ?><button class="hero-pause" id="heroPause" type="button" aria-label="Jeda pergantian foto" aria-pressed="false">Ⅱ</button><?php endif; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- STATISTIK (dihitung dari data) -->
    <section class="section-sm" style="padding-top:0" aria-label="Statistik">
        <div class="wrap"><div class="stat-band glass reveal">
            <?php $statItems = [
                [$smagaCopy('home.stats.members.label', 'Anggota'), count($members)],
                [$smagaCopy('home.stats.divisions.label', 'Divisi'), count($divisions)],
                [$smagaCopy('home.stats.works.label', 'Karya'), count($works)],
                [$smagaCopy('home.stats.activities.label', 'Kegiatan'), count($activities)],
            ]; ?>
            <?php foreach ($statItems as [$statLabel, $statValue]): ?><div class="stat"><strong data-countup="<?= (int)$statValue ?>"><?= (int)$statValue ?></strong><span><?= smaga_e($statLabel) ?></span></div><?php endforeach; ?>
        </div></div>
    </section>

    <!-- MARQUEE -->
    <div class="marquee" aria-hidden="true">
        <div class="marquee-track">
            <span>JURNALISTIK ✦ DESAIN GRAFIS ✦ PROGRAMMING ✦ DOKUMENTASI ✦ KOLABORASI ✦&nbsp;</span>
            <span>JURNALISTIK ✦ DESAIN GRAFIS ✦ PROGRAMMING ✦ DOKUMENTASI ✦ KOLABORASI ✦&nbsp;</span>
        </div>
    </div>

    <!-- DIVISI -->
    <section class="section" id="divisi">
        <div class="wrap">
            <div class="section-heading center reveal">
                <span class="section-kicker"><?= smaga_e($smagaCopy('home.divisions.eyebrow', '01 / THREE DIVISIONS')) ?></span>
                <h2><?= smaga_e($smagaCopy('home.divisions.title', 'Tiga divisi menjadi satu kesatuan.')) ?></h2>
            </div>
            <div class="divisions-shell glass reveal">
                <div class="divisions-layout">
                <div class="division-tabs" role="tablist" aria-label="Divisi">
                    <?php $i = 0; foreach ($divisions as $key => $d): $i++; ?>
                        <button class="division-tab tone-<?= smaga_e($d['tone']) ?>" type="button" role="tab" data-division="<?= smaga_e($key) ?>" aria-selected="<?= $i === 1 ? 'true' : 'false' ?>">
                            <div class="division-tab-top">
                                <span class="div-num"><?= '0' . $i ?></span>
                                <span><strong><?= smaga_e($d['title']) ?></strong><br><small class="muted"><?= smaga_e($d['label']) ?></small></span>
                            </div>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php $i = 0; foreach ($divisions as $key => $d): $i++; ?>
                    <div class="division-panel glass tone-<?= smaga_e($d['tone']) ?>" data-panel="<?= smaga_e($key) ?>" <?= $i === 1 ? '' : 'hidden' ?>>
                        <div class="panel-copy">
                            <span class="tiny-label"><?= smaga_e($d['label']) ?></span>
                            <h3><?= smaga_e($d['title']) ?></h3>
                            <div><strong><?= smaga_e($d['tagline']) ?></strong></div>
                            <p><?= smaga_e($d['description']) ?></p>
                            <div class="focus-list"><?php foreach ($d['focus'] as $f): ?><span><?= smaga_e($f) ?></span><?php endforeach; ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- GALERI -->
    <section class="section" id="galeri">
        <div class="wrap">
            <div class="section-heading center reveal">
                <div><span class="section-kicker"><?= smaga_e($smagaCopy('home.gallery.eyebrow', 'GALERI')) ?></span><h2><?= smaga_e($smagaCopy('home.gallery.title', 'Jejak kegiatan yang membentuk Administrator.')) ?></h2></div>
            </div>
            <div class="filter-bar glass reveal gallery-filter" aria-label="Filter galeri">
                <button class="filter-btn g-filter active" type="button" data-filter="all">Semua</button>
                <button class="filter-btn g-filter" type="button" data-filter="Jurnalistik">Jurnalistik</button>
                <button class="filter-btn g-filter" type="button" data-filter="Desain Grafis">Desain Grafis</button>
                <button class="filter-btn g-filter" type="button" data-filter="Programming">Programming</button>
                <button class="filter-btn g-filter" type="button" data-filter="Kolaborasi">Kolaborasi</button>
            </div>
            <div class="gallery-grid" id="galleryGrid">
                <?php foreach ($gallery as $g): $galleryImage = $smagaPublicImage($g['image']); ?>
                    <article class="gallery-card glass reveal" data-category="<?= smaga_e($g['category']) ?>">
                        <button class="gallery-image" type="button"
                            data-title="<?= smaga_e($g['title']) ?>"
                            data-meta="<?= smaga_e($g['category'] . ' · ' . $g['date']) ?>"
                            data-desc="<?= smaga_e($g['description']) ?>"
                            data-img="<?= smaga_e($galleryImage) ?>"
                            data-focal="<?= smaga_e($g['focal']) ?>">
                            <?php if (!empty($g['image'])): ?>
                                <img src="<?= smaga_e($galleryImage) ?>" alt="<?= smaga_e($g['title']) ?>" style="object-position:<?= smaga_e($g['focal']) ?>" loading="lazy" decoding="async" onload="var ph=this.parentNode.querySelector('.gallery-placeholder');if(ph)ph.style.display='none'" onerror="this.style.display='none'">
                            <?php endif; ?>
                            <span class="gallery-placeholder"><span><b><?= smaga_e($g['title']) ?></b><small><?= smaga_e($g['category']) ?> · <?= smaga_e($g['date']) ?></small></span></span>
                            <span class="gallery-caption"><b><?= smaga_e($g['title']) ?></b><small><?= smaga_e(strtoupper($g['category'])) ?> · <?= smaga_e($g['date']) ?></small></span>
                        </button>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="gallery-nav">
                <small class="muted">Geser ke kanan / kiri · klik foto untuk memperbesar</small>
                <div class="gallery-arrows">
                    <button class="icon-button" id="galPrev" type="button" aria-label="Galeri sebelumnya">‹</button>
                    <button class="icon-button" id="galNext" type="button" aria-label="Galeri berikutnya">›</button>
                </div>
            </div>
        </div>
    </section>

    <!-- SOROTAN KARYA (coverflow) -->
    <section class="section-sm" id="sorotan">
        <div class="wrap">
            <div class="section-heading center reveal"><span class="section-kicker"><?= smaga_e($smagaCopy('home.spotlight.eyebrow', 'KARYA')) ?></span><h2><?= smaga_e($smagaCopy('home.spotlight.title', 'Beberapa Karya Administrator.')) ?></h2></div>
            <div class="cover-shell reveal">
                <div class="cover-stage" id="coverStage">
                    <?php $spotN = count($spotlight); $spotInit = [[$spotN - 1, 'left', 'Foto sebelumnya'], [0, 'center', 'Perbesar foto'], [1, 'right', 'Foto berikutnya']]; ?>
                    <?php foreach ($spotInit as [$sk, $spos, $slabel]): $sd = $spotlight[(($sk % $spotN) + $spotN) % $spotN]; ?>
                    <button class="cover-slot" type="button" data-pos="<?= $spos ?>" aria-label="<?= $slabel ?>"><span class="cover-visual"><?php if (!empty($sd['image'])): ?><img src="<?= smaga_e($smagaPublicImage($sd['image'])) ?>" alt="<?= smaga_e($sd['title']) ?>" style="object-position:<?= smaga_e($sd['focal']) ?>" loading="lazy" decoding="async" onload="var ph=this.parentNode.querySelector('.cover-ph');if(ph)ph.style.display='none'" onerror="this.style.display='none'"><?php endif; ?><span class="cover-ph"><b>FOTO</b></span><span class="cover-cap"><b><?= smaga_e($sd['title']) ?></b><small><?= smaga_e($sd['meta']) ?></small></span></span></button>
                    <?php endforeach; ?>
                </div>
                <div class="cover-dots" id="coverDots"></div>
            </div>
        </div>
    </section>

    <?php if (!empty($testimonials)): ?>
    <section class="section-sm"><div class="wrap"><div class="section-heading center reveal"><span class="section-kicker">TESTIMONI</span><h2>Kata mereka tentang <em>Administrator.</em></h2></div><?php $tCols = [array_slice($testimonials, 0, 2), array_slice($testimonials, 2, 2), array_slice($testimonials, 4, 2)]; $tDur = [24, 31, 27]; $tHide = ['', '', '']; ?>
<div class="testi-cols reveal"><?php foreach ($tCols as $ci => $col): ?><div class="testi-col<?= $tHide[$ci] ?>" style="animation-duration:<?= (int)$tDur[$ci] ?>s"><?php for ($rep = 0; $rep < 2; $rep++): ?><?php foreach ($col as $t): $tParts = explode(' · ', $t['name']); ?><article class="testi-card"<?= $rep === 1 ? ' aria-hidden="true"' : '' ?>><div class="stars">★★★★★</div><p>"<?= smaga_e($t['text']) ?>"</p><div class="testi-who"><span class="testi-avatar"><?= smaga_e(mb_substr(trim($tParts[0]), 0, 1, 'UTF-8')) ?></span><span><strong><?= smaga_e(trim($tParts[0])) ?></strong><br><small class="muted"><?= smaga_e(trim($tParts[1] ?? '')) ?></small></span></div></article><?php endforeach; ?><?php endfor; ?></div><?php endforeach; ?></div></div></section>
    <?php endif; ?>

    <?php if (!empty($posts)): ?>
    <!-- BLOG -->
    <section class="section-sm" id="blog">
        <div class="wrap">
            <div class="section-heading center reveal"><span class="section-kicker">BLOG</span><h2>Tulisan <em>terbaru.</em></h2></div>
            <div class="content-grid">
                <?php foreach ($posts as $post): ?><article class="content-panel glass reveal"><span class="tiny-label"><?= smaga_e($post['date'] ?? '') ?></span><h2><?= smaga_e($post['title']) ?></h2><p><?= smaga_e($post['excerpt']) ?></p><?php if (($post['link'] ?? '#') !== '#'): ?><p><a class="btn btn-glass btn-small" href="<?= smaga_e($post['link']) ?>">Baca selengkapnya</a></p><?php endif; ?></article><?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

<?php elseif ($page === 'vision'): ?>
    <section class="page-hero"><div class="wrap reveal in"><span class="section-kicker">VISI & MISI</span><h1><?= smaga_e($smagaCopy('vision.title', 'Bergerak dengan arah, berkarya dengan makna.')) ?></h1><p><?= smaga_e($smagaCopy('vision.description', 'Visi dan misi Administrator Smaga menjadi kompas untuk setiap cerita, visual, dan teknologi yang kami bangun bersama.')) ?></p></div></section>
    <?php
    // FASE 3: kartu Visi/Misi + Pesan Ketua dari DB (markup/kelas identik).
    // Fallback per blok ke teks lama bila tidak ada baris tampil/error.
    $vmVisi = collect(); $vmMisi = collect(); $vmChair = null;
    try {
        $vmVisi = \App\Models\VisionItem::where('type', 'visi')->where('visible', true)->orderBy('order')->orderBy('id')->get();
        $vmMisi = \App\Models\VisionItem::where('type', 'misi')->where('visible', true)->orderBy('order')->orderBy('id')->get();
        $vmChair = \App\Models\ChairMessage::where('visible', true)->orderByDesc('id')->first();
    } catch (\Throwable $e) { $vmVisi = collect(); $vmMisi = collect(); $vmChair = null; }
    $vmInit = '';
    if ($vmChair) {
        foreach (array_slice(preg_split('/\s+/', trim((string) $vmChair->name), -1, PREG_SPLIT_NO_EMPTY), 0, 2) as $vmW) { $vmInit .= mb_strtoupper(mb_substr($vmW, 0, 1)); }
        if ($vmInit === '') $vmInit = '?';
    }
    ?>
    <section class="section-sm" style="padding-top:0"><div class="wrap"><div class="vm-grid"><div class="vm-col"><?php if ($vmMisi->isNotEmpty() || $vmChair): ?><?php foreach ($vmMisi as $vm): ?><article class="content-panel glass reveal vm-misi"><span class="section-kicker">MISI</span><h2><?= smaga_e($vm->headline) ?></h2><p><?= smaga_e($vm->body) ?></p></article><?php endforeach; ?><?php if ($vmChair): ?><article class="quote-card glass reveal vm-quote"><span class="quote-mark">"</span><span class="section-kicker">PESAN KETUA UMUM</span><p class="quote-text"><?= smaga_e($vmChair->quote) ?></p><div class="quote-by"><span class="quote-avatar"><?= smaga_e($vmInit) ?></span><span><strong><?= smaga_e($vmChair->name) ?></strong><br><small class="muted"><?= smaga_e($vmChair->title) ?></small></span></div></article><?php endif; ?><?php else: ?><article class="content-panel glass reveal vm-misi"><span class="section-kicker">MISI</span><h2>Belajar, berproses, lalu membagikan dampak.</h2><p>Mengembangkan kemampuan jurnalistik, desain grafis, programming, dan dokumentasi melalui praktik; membiasakan kolaborasi lintas divisi; serta menjaga integritas dalam setiap karya.</p></article><!-- TODO: pastikan kutipan Ketua Umum di bawah sudah disetujui yang bersangkutan. --><article class="quote-card glass reveal vm-quote"><span class="quote-mark">"</span><span class="section-kicker">PESAN KETUA UMUM</span><p class="quote-text">Administrator bukan hanya tentang siapa yang paling mahir. Ini tentang bagaimana kita bertumbuh bersama, berani mencoba, dan meninggalkan karya yang berarti bagi Smaga.</p><div class="quote-by"><span class="quote-avatar">MF</span><span><strong>Muhammad Farras</strong><br><small class="muted">Ketua Umum Administrator Smaga · Periode 2026/2027</small></span></div></article><?php endif; ?></div><div class="vm-col"><?php if ($vmVisi->isNotEmpty()): ?><?php $vmN = 0; foreach ($vmVisi as $vm): $vmN++; ?><article class="content-panel glass reveal vm-visi"><span class="vm-num" aria-hidden="true"><?= sprintf('%02d', $vmN) ?></span><span class="section-kicker">VISI</span><h2><?= smaga_e($vm->headline) ?></h2><p><?= smaga_e($vm->body) ?></p></article><?php endforeach; ?><?php else: ?><article class="content-panel glass reveal vm-visi"><span class="vm-num" aria-hidden="true">01</span><span class="section-kicker">VISI</span><h2>Menjadi ruang tumbuh kreatif yang adaptif dan berdampak.</h2><p>Membangun generasi yang mampu menyampaikan gagasan dengan jernih, menciptakan karya yang relevan, dan menggunakan teknologi untuk menjawab kebutuhan nyata di lingkungan sekolah.</p></article><?php endif; ?></div></div></div></section>

<?php elseif ($page === 'members'): ?>
    <section class="page-hero"><div class="wrap reveal in"><span class="section-kicker">ANGGOTA</span><h1><?= smaga_e($smagaCopy('members.title', 'Orang-orang di balik setiap karya.')) ?></h1><p><?= smaga_e($smagaCopy('members.description', 'Kenali anggota Administrator Smaga yang menghidupkan informasi, kreativitas, dan teknologi di sekolah.')) ?></p>
    <section class="section-sm"><div class="wrap"><div style="text-align:center;margin-bottom:18px"><span class="batch-title">ANGKATAN <?= smaga_e($members[0]['batch'] ?? '17') ?> · <?= count($members) ?> ANGGOTA</span></div><div class="member-filter reveal">
                <div class="filter-bar glass" role="group" aria-label="Filter divisi anggota">
                    <button class="filter-btn m-filter active" type="button" data-division="all">Semua</button>
                    <button class="filter-btn m-filter" type="button" data-division="Jurnalistik">Jurnalistik</button>
                    <button class="filter-btn m-filter" type="button" data-division="Desain Grafis">Desain Grafis</button>
                    <button class="filter-btn m-filter" type="button" data-division="Programming">Programming</button>
                </div>
                <label class="batch-select">Angkatan
                    <select id="batchSelect"><?php foreach (array_values(array_unique(array_column($members, 'batch'))) as $b): ?><option value="<?= smaga_e($b) ?>">Angkatan <?= smaga_e($b) ?></option><?php endforeach; ?></select>
                </label>
            </div><div class="member-grid">
        <?php foreach (array_values($members) as $member): $memberImage = $smagaPublicImage($member['image']); ?><article class="member-card glass reveal" style="cursor:pointer" data-member-name="<?= smaga_e($member['name']) ?>" data-member-meta="<?= smaga_e($member['role'] . ' · ' . $member['division']) ?>" data-member-img="<?= smaga_e($memberImage) ?>" data-member-focal="<?= smaga_e($member['focal']) ?>" data-division="<?= smaga_e($member['division']) ?>" data-batch="<?= smaga_e($member['batch'] ?? '17') ?>" data-member-ig="<?= smaga_e(ltrim($member['ig'] ?? '', '@')) ?>" tabindex="0" role="button" aria-label="Lihat <?= smaga_e($member['name']) ?>"><div class="member-photo"><?php if ($memberImage !== ''): ?><img src="<?= smaga_e($memberImage) ?>" alt="<?= smaga_e($member['name']) ?>" style="object-position:<?= smaga_e($member['focal']) ?>" loading="lazy" decoding="async" onload="var fb=this.parentNode.querySelector('.member-fallback');if(fb)fb.style.display='none'" onerror="this.style.display='none'"><?php endif; ?><span class="member-fallback" aria-hidden="true"><?= smaga_e(mb_strtoupper(mb_substr($member['name'], 0, 1))) ?></span><div class="member-info"><h3><?= smaga_e($member['name']) ?></h3><a class="member-ig" href="https://instagram.com/<?= smaga_e(ltrim($member['ig'] ?? 'instagram', '@')) ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram <?= smaga_e($member['name']) ?>"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor" stroke="none"/></svg><?= smaga_e($member['ig'] ?? 'instagram') ?></a><p><?= smaga_e($member['role']) ?> · <?= smaga_e($member['division']) ?></p></div></div></article><?php endforeach; ?>
    </div>
            <?php
            $roleRank = ['Ketua Umum' => 0, 'Wakil Ketua Umum' => 1, 'Bendahara' => 2, 'Sekretaris' => 2, 'Penanggung Jawab' => 3];
            $orgLead = []; $orgCore = []; $orgPj = []; $orgDiv = [];
            foreach ($members as $m) {
                $r = $roleRank[$m['role']] ?? 4;
                if ($r <= 1) $orgLead[] = $m;
                elseif ($r === 2) $orgCore[] = $m;
                elseif ($r === 3) $orgPj[] = $m;
                else $orgDiv[$m['division']][] = $m;
            }
            ?>
            <div class="section-heading center reveal" style="margin-top:44px"><span class="section-kicker">STRUKTUR</span><h2>Bagan <em>pengurus.</em></h2></div>
            <div class="org-chart reveal">
                <div class="org-tier"><span class="tiny-label">PIMPINAN</span><div class="focus-list"><?php foreach ($orgLead as $m): ?><span><?= smaga_e($m['name']) ?> · <?= smaga_e($m['role']) ?></span><?php endforeach; ?></div></div>
                <div class="org-tier"><span class="tiny-label">PENGURUS INTI</span><div class="focus-list"><?php foreach ($orgCore as $m): ?><span><?= smaga_e($m['name']) ?> · <?= smaga_e($m['role']) ?></span><?php endforeach; ?></div></div>
                <div class="org-tier"><span class="tiny-label">PENANGGUNG JAWAB DIVISI</span><div class="focus-list"><?php foreach ($orgPj as $m): ?><span><?= smaga_e($m['name']) ?> · <?= smaga_e($m['division']) ?></span><?php endforeach; ?></div></div>
                <?php foreach ($orgDiv as $divName => $divMembers): ?><div class="org-tier"><span class="tiny-label">ANGGOTA · <?= smaga_e(strtoupper($divName)) ?> (<?= count($divMembers) ?>)</span><div class="focus-list"><?php foreach ($divMembers as $m): ?><span><?= smaga_e($m['name']) ?></span><?php endforeach; ?></div></div><?php endforeach; ?>
            </div>
    </div></section>

<?php elseif ($page === 'faq'): ?>
    <section class="page-hero"><div class="wrap reveal in"><span class="section-kicker">TANYA JAWAB</span><h1><?= smaga_e($smagaCopy('faq.title', 'Ruang untuk bertanya dan menyampaikan.')) ?></h1><p><?= smaga_e($smagaCopy('faq.description', 'Temukan jawaban singkat tentang Administrator, atau kirimkan aspirasi secara anonim dan rahasia.')) ?></p></div></section>
    <section class="section-sm"><div class="wrap faq-layout"><div class="faq-list"><?php foreach ($faqs as $faq): ?><details class="faq-item glass reveal"><summary><?= smaga_e($faq['q']) ?></summary><p><?= smaga_e($faq['a']) ?></p></details><?php endforeach; ?></div><form class="aspiration content-panel glass reveal" id="aspirationForm" action="<?= route('aspirasi.store') ?>" method="post"><span class="section-kicker">KOTAK ASPIRASI</span><h2>Suaramu tetap aman.</h2><p class="muted">Tidak perlu nama, email, atau akun. Tulis pesan yang ingin kamu sampaikan kepada Administrator.</p><label class="sr-only" for="aspirationMessage">Isi aspirasi</label><textarea id="aspirationMessage" name="message" required minlength="10" maxlength="1000" placeholder="Tulis aspirasi atau pertanyaanmu di sini (min. 10 karakter)..."></textarea><input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true"><p class="privacy-note"><strong>100% anonim</strong><span>Pesan ini tidak meminta atau menampilkan identitas pribadi.</span></p><p class="form-status" id="aspirationStatus" role="status" aria-live="polite"></p><button class="btn btn-primary" type="submit" id="aspirationSubmit">Kirim aspirasi <span aria-hidden="true">→</span></button></form></div></section>

<?php elseif ($page === 'works'): ?>
    <?php
        $workCounts = ['all' => count($works) + $articles->count(), 'jurnalistik' => 0, 'desain' => 0, 'programming' => 0, 'artikel' => $articles->count()];
        $activePortfolioFilter = request()->query('filter') === 'artikel' ? 'artikel' : 'all';
        foreach ($works as $cw) {
            if (isset($workCounts[$cw['division']])) $workCounts[$cw['division']]++;
        }
        $divisionLabel = ['jurnalistik' => 'Jurnalistik', 'desain' => 'Desain Grafis', 'programming' => 'Programming'];
    ?>

    <section class="portfolio-hero" aria-labelledby="portfolioHeroTitle">
        <div class="wrap">
            <div class="portfolio-hero-shell glass reveal">
                <span class="portfolio-gridlines" aria-hidden="true"></span>
                <div class="portfolio-hero-copy">
                    <span class="section-kicker">KARYA &amp; ARTIKEL</span>
                    <h1 id="portfolioHeroTitle">Dari ide, <em>jadi karya.</em></h1>
                    <p>Jelajahi hasil kerja divisi Jurnalistik, Desain Grafis, dan Programming — termasuk artikel yang ditulis anggota Administrator Smaga.</p>
                </div>
                <div class="portfolio-hero-data" aria-label="Ringkasan jumlah konten">
                    <div><strong><?= count($works) ?></strong><span>KARYA</span></div>
                    <div><strong><?= $articles->count() ?></strong><span>ARTIKEL</span></div>
                    <div><strong>3</strong><span>DIVISI</span></div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-sm portfolio-section">
        <div class="wrap">
            <div class="portfolio-toolbar reveal">
                <div>
                    <span class="tiny-label">EXPLORE THE WORK</span>
                    <h2><?= smaga_e($smagaCopy('works.toolbar.title', 'Ide → proses → karya.')) ?></h2>
                </div>
                <div class="portfolio-controls">
                    <label class="portfolio-search-wrap glass" for="portfolioSearch">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6"></circle><path d="M16 16l5 5"></path></svg>
                        <input id="portfolioSearch" type="search" placeholder="Cari karya, artikel, atau kata kunci..." aria-label="Cari karya, artikel, atau kata kunci" autocomplete="off">
                    </label>
                    <div class="portfolio-filter glass" role="tablist" aria-label="Filter karya dan artikel">
                        <button class="portfolio-filter-btn<?= $activePortfolioFilter === 'all' ? ' active' : '' ?>" type="button" role="tab" aria-selected="<?= $activePortfolioFilter === 'all' ? 'true' : 'false' ?>" data-portfolio-filter="all">Semua <span><?= smaga_e($workCounts['all']) ?></span></button>
                        <button class="portfolio-filter-btn" type="button" role="tab" aria-selected="false" data-portfolio-filter="jurnalistik">Jurnalistik <span><?= smaga_e($workCounts['jurnalistik']) ?></span></button>
                        <button class="portfolio-filter-btn" type="button" role="tab" aria-selected="false" data-portfolio-filter="desain">Desain Grafis <span><?= smaga_e($workCounts['desain']) ?></span></button>
                        <button class="portfolio-filter-btn" type="button" role="tab" aria-selected="false" data-portfolio-filter="programming">Programming <span><?= smaga_e($workCounts['programming']) ?></span></button>
                        <button class="portfolio-filter-btn<?= $activePortfolioFilter === 'artikel' ? ' active' : '' ?>" type="button" role="tab" aria-selected="<?= $activePortfolioFilter === 'artikel' ? 'true' : 'false' ?>" data-portfolio-filter="artikel">Artikel <span><?= smaga_e($workCounts['artikel']) ?></span></button>
                    </div>
                    <div class="portfolio-sort-wrap">
                        <label for="portfolioSort">Urutkan</label>
                        <span class="portfolio-sort-field">
                            <select id="portfolioSort">
                                <option value="default">Default</option>
                                <option value="date-desc">Terbaru</option>
                                <option value="date-asc">Terlama</option>
                                <option value="title-asc">A - Z</option>
                                <option value="title-desc">Z - A</option>
                            </select>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
                        </span>
                    </div>
                </div>
            </div>
            <div class="portfolio-results" id="portfolioResults" aria-live="polite"><?= $activePortfolioFilter === 'artikel' ? $articles->count().' Artikel' : count($works).' Karya' ?></div>

            <div class="portfolio-supporting" id="portfolioGrid">
                <?php foreach ($works as $idx => $w):
                    $projectIndex = $idx + 1;
                    $workImage = $smagaPublicImage($w['image'] ?? '');
                    [$c1, $c2] = smaga_tone($w['tone']);
                    $divisionText = $divisionLabel[$w['division']] ?? $w['division'];
                    $hasDemo = ($w['demo'] ?? '#') !== '#';
                    $hasRepo = ($w['repo'] ?? '#') !== '#';
                    $showSoon = !empty($w['show_soon']) && !$hasDemo && !$hasRepo;
                ?>
                    <article class="portfolio-project glass reveal<?= $idx === 0 ? ' is-featured' : '' ?>" data-portfolio-item data-portfolio-kind="work" data-category="<?= smaga_e($w['category']) ?>" data-division="<?= smaga_e($w['division']) ?>" data-title="<?= smaga_e($w['title']) ?>" data-label="<?= smaga_e($w['label']) ?>" data-description="<?= smaga_e($w['desc']) ?>" data-tone="<?= smaga_e($w['tone']) ?>" data-link="<?= smaga_e($w['link'] ?? '#') ?>" data-image="<?= smaga_e($workImage) ?>" data-focal="<?= smaga_e($w['focal']) ?>" data-zoom="<?= smaga_e($w['zoom']) ?>" data-date="<?= (int) ($w['created_ts'] ?? 0) ?>" data-project-index="<?= str_pad((string)$projectIndex, 2, '0', STR_PAD_LEFT) ?>">
                        <button class="project-visual tone-<?= smaga_e($w['tone']) ?>" type="button" style="--c1:<?= smaga_e($c1) ?>;--c2:<?= smaga_e($c2) ?>" data-title="<?= smaga_e($w['title']) ?>" data-label="<?= smaga_e($w['label']) ?>" data-category="<?= smaga_e($w['category']) ?>" data-description="<?= smaga_e($w['desc']) ?>" data-tone="<?= smaga_e($w['tone']) ?>" data-project-index="<?= str_pad((string)$projectIndex, 2, '0', STR_PAD_LEFT) ?>" aria-label="Pratinjau karya <?= smaga_e($w['title']) ?>">
                            <span class="work-initial" aria-hidden="true"><?= smaga_e(mb_strtoupper(mb_substr((string) ($w['title'] ?? 'K'), 0, 1))) ?></span>
                            <?php if ($workImage !== ''): ?><img class="work-photo" src="<?= smaga_e($workImage) ?>" alt="<?= smaga_e($w['title']) ?>" style="<?= smaga_e($smagaWorkStyle($w)) ?>" loading="lazy" decoding="async" onerror="this.style.display='none'"><?php endif; ?>
                            <span class="div-badge div-badge-<?= smaga_e($w['division']) ?>"><?= smaga_e($divisionText) ?></span>
                            <span class="project-shine"></span>
                        </button>
                        <div class="project-copy">
                            <div class="project-index">KARYA <?= str_pad((string)$projectIndex, 2, '0', STR_PAD_LEFT) ?> &bull; <?= smaga_e(strtoupper($w['category'])) ?></div>
                            <h3><?= smaga_e($w['title']) ?></h3>
                            <?php if (($w['desc'] ?? '') !== ''): ?><p><?= smaga_e($w['desc']) ?></p><?php endif; ?>
                            <?php if ($w['division'] === 'programming'): ?>
                                <?php if (!empty($w['stack'])): ?><div class="stack-chips"><?php foreach ($w['stack'] as $st): ?><span><?= smaga_e($st) ?></span><?php endforeach; ?></div><?php endif; ?>
                                <?php if ($hasDemo || $hasRepo || $showSoon): ?>
                                <div class="work-links">
                                    <?php if ($hasDemo): ?><a class="btn btn-primary btn-small" href="<?= smaga_e($w['demo']) ?>" target="_blank" rel="noopener noreferrer">Demo</a><?php endif; ?>
                                    <?php if ($hasRepo): ?><a class="btn btn-glass btn-small" href="<?= smaga_e($w['repo']) ?>" target="_blank" rel="noopener noreferrer">GitHub</a><?php endif; ?>
                                    <?php if ($showSoon): ?><span class="soon-note">Segera hadir</span><?php endif; ?>
                                </div>
                                <?php endif; ?>
                            <?php endif; ?>
                            <div class="featured-tags"><span><?= smaga_e($w['label']) ?></span><span><?= smaga_e($divisionText) ?></span><?php if (!empty($w['year'])): ?><span><?= smaga_e($w['year']) ?></span><?php endif; ?></div>
                        </div>
                    </article>
                <?php endforeach; ?>
                <?php foreach ($articles as $article): ?>
                    <?php
                        $articleImage = $smagaPublicImage($article->featured_image ?: '');
                        if ($articleImage === '') {
                            $articleImage = $smagaPublicImage('images/karya/karya-jn.jpg');
                        }
                        $articleImageAlt = $article->image_alt ?: 'Ilustrasi artikel '.$article->title;
                        $articleFocal = $smagaObjectPosition($article);
                        $articleLabel = ucfirst((string) $article->category);
                    ?>
                    <article class="portfolio-project portfolio-article glass reveal" data-portfolio-item data-category="artikel" data-division="artikel" data-title="<?= smaga_e($article->title) ?>" data-label="<?= smaga_e($articleLabel) ?>" data-description="<?= smaga_e($article->excerpt ?? '') ?>" data-date="<?= (int) (($article->published_at ?? $article->created_at)?->timestamp ?? 0) ?>">
                        <a class="article-project-visual tone-cyan" href="<?= route('articles.public.show', $article->slug) ?>" aria-label="Baca artikel <?= smaga_e($article->title) ?>">
                            <img class="work-photo" src="<?= smaga_e($articleImage) ?>" alt="<?= smaga_e($articleImageAlt) ?>" style="object-position:<?= smaga_e($articleFocal) ?>" loading="lazy" decoding="async" onerror="this.src='<?= smaga_e(asset('images/karya/karya-jn.jpg')) ?>'">
                            <?php if ($article->published_at): ?><span class="article-date-chip"><?= smaga_e($article->published_at->translatedFormat('j M Y')) ?></span><?php endif; ?>
                            <span class="div-badge div-badge-artikel">Artikel</span>
                            <span class="project-shine"></span>
                        </a>
                        <div class="project-copy article-copy">
                            <span class="article-meta"><?= smaga_e($articleLabel) ?><?php if ($article->published_at): ?> <i aria-hidden="true">·</i> <?= smaga_e($article->published_at->translatedFormat('j F Y')) ?><?php endif; ?></span>
                            <h3><a href="<?= route('articles.public.show', $article->slug) ?>"><?= smaga_e($article->title) ?></a></h3>
                            <p><?= smaga_e($article->excerpt ?? '') ?></p>
                            <a class="article-read-more" href="<?= route('articles.public.show', $article->slug) ?>">Baca artikel <span aria-hidden="true">↗</span></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div style="text-align:center;margin-top:18px"><button id="portfolioMore" class="btn btn-glass btn-small" type="button" hidden></button></div>

            <div class="portfolio-empty glass" id="portfolioEmpty" hidden>
                <div class="empty-orb">◌</div>
                <h3>Karya atau artikel tidak ditemukan.</h3>
                <p>Coba kata kunci lain atau atur ulang filter.</p>
                <button class="portfolio-empty-reset" type="button" id="portfolioReset">Atur ulang</button>
            </div>

            <div class="portfolio-note reveal">
                <span class="note-orb">✦</span>
                <p><strong>Satu project, banyak peran.</strong> Karya Administrator bisa berpindah tangan antar-divisi: jurnalistik mengisi cerita, desain membangun bahasa visual, programming membuatnya hidup.</p>
            </div>
        </div>
    </section>
<?php elseif ($page === 'recruitment'): ?>
    <?php
    // FASE 5: data dibaca dari DB dengan fallback aman (tutup bila error/kosong izin).
    $recOpen = false;
    $recQuestions = [];
    try {
        $recOpen = \App\Models\Setting::where('key', 'recruitment_open')->value('value') === '1';
        $recQuestions = \App\Models\RecruitmentQuestion::where('is_active', true)->orderBy('order')->orderBy('id')->get();
    } catch (\Throwable $e) { $recOpen = false; $recQuestions = []; }
    ?>
    <style>
        #recForm select,#recForm input[type="text"],#recForm textarea{width:100%;border:1px solid var(--line);border-radius:16px;background:var(--surface-strong);color:var(--ink);padding:14px;font:inherit}
        #recForm textarea{min-height:110px;resize:vertical}
        .rec-back{position:fixed;right:22px;bottom:22px;z-index:90}
        .rec-wrap-pad{padding-bottom:24px}
        @media(max-width:767px){
            .rec-back{left:0;right:0;bottom:0;border-radius:0;min-height:48px;padding-bottom:env(safe-area-inset-bottom)}
            .rec-wrap-pad{padding-bottom:110px}
        }
    </style>
    <section class="section-sm"><div class="wrap rec-wrap-pad">
        <div class="section-heading center reveal in"><span class="section-kicker">PENDAFTARAN</span><h1>Gabung <em>Administrator.</em></h1></div>
        <?php if ($recOpen): ?>
        <form class="content-panel glass reveal in" id="recForm" action="<?= route('recruitment.store') ?>" method="post" style="max-width:720px;margin:0 auto">
            <div id="recFields">
            <?php foreach ($recQuestions as $rq): ?>
                <div style="margin-bottom:16px">
                    <label class="tiny-label" for="rec_q_<?= $rq->id ?>"><?= smaga_e($rq->label) ?><?= $rq->required ? ' *' : '' ?></label>
                    <?php if ($rq->type === 'textarea'): ?>
                        <textarea id="rec_q_<?= $rq->id ?>" name="q_<?= $rq->id ?>" <?= $rq->required ? 'required' : '' ?> maxlength="<?= (int) ($rq->max_length ?: 2000) ?>" placeholder="<?= smaga_e($rq->help_text ?: 'Tulis jawabanmu...') ?>"></textarea>
                    <?php elseif ($rq->type === 'select'): ?>
                        <select id="rec_q_<?= $rq->id ?>" name="q_<?= $rq->id ?>" <?= $rq->required ? 'required' : '' ?>>
                            <option value="">— Pilih —</option>
                            <?php foreach ((array) ($rq->options ?? []) as $opt): ?><option value="<?= smaga_e($opt) ?>"><?= smaga_e($opt) ?></option><?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input id="rec_q_<?= $rq->id ?>" name="q_<?= $rq->id ?>" type="text" <?= $rq->required ? 'required' : '' ?> maxlength="<?= (int) ($rq->max_length ?: 200) ?>" placeholder="<?= smaga_e($rq->help_text ?: '') ?>">
                    <?php endif; ?>
                    <?php if (!empty($rq->help_text) && $rq->type !== 'textarea'): ?><p class="muted" style="font-size:.8rem;margin:6px 0 0"><?= smaga_e($rq->help_text) ?></p><?php endif; ?>
                    <p class="form-status" data-err-for="q_<?= $rq->id ?>" role="alert"></p>
                </div>
            <?php endforeach; ?>
            </div>
            <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
            <p class="form-status" id="recStatus" role="status" aria-live="polite"></p>
            <button class="btn btn-primary" type="submit" id="recSubmit">Kirim pendaftaran</button>
            <p class="privacy-note" style="margin-top:14px"><strong>Privasi</strong><span>Data yang kamu isi hanya digunakan untuk proses seleksi calon Administrator.</span></p>
        </form>
        <div class="content-panel glass" id="recDone" hidden style="max-width:720px;margin:0 auto;text-align:center">
            <h2>Terima kasih! Pendaftaranmu sudah kami terima.</h2>
            <p class="muted">Pantau kanal resmi sekolah untuk info seleksi berikutnya.</p>
        </div>
        <?php else: ?>
        <div style="text-align:center;padding:24px 0">
            <p style="font-size:clamp(1.3rem,1rem + 2vw,1.8rem);font-weight:800;letter-spacing:-.02em">Maaf, Pendaftaran Calon Administrator Telah Ditutup</p>
            <p class="muted">Nantikan pendaftaran calon Administrator berikutnya. Jangan sampai terlewatkan yaa!</p>
        </div>
        <?php endif; ?>
    </div></section>
    <a class="btn btn-glass rec-back" href="<?= route('home') ?>">← Kembali</a>
    <script>
    (() => {
        const form = document.getElementById('recForm');
        if (!form) return;
        const status = document.getElementById('recStatus');
        const btn = document.getElementById('recSubmit');
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            btn.disabled = true;
            const orig = btn.textContent;
            btn.textContent = 'Mengirim...';
            form.querySelectorAll('[data-err-for]').forEach(el => { el.textContent = ''; });
            status.textContent = '';
            try {
                const payload = {};
                new FormData(form).forEach((v, k) => { payload[k] = v; });
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content') },
                    body: JSON.stringify(payload),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.ok) {
                    if (res.status === 422 && data.errors) {
                        Object.entries(data.errors).forEach(([k, v]) => {
                            const slot = form.querySelector('[data-err-for="' + k + '"]');
                            const msg = Array.isArray(v) ? v[0] : v;
                            if (slot) slot.textContent = msg;
                        });
                        throw new Error('Periksa lagi isian formulirmu.');
                    }
                    throw new Error((data && data.message) || ('HTTP ' + res.status));
                }
                form.hidden = true;
                document.getElementById('recDone').hidden = false;
            } catch (err) {
                status.textContent = err.message || 'Gagal mengirim. Coba lagi.';
            } finally {
                btn.disabled = false;
                btn.textContent = orig;
            }
        });
    })();
    </script>
<?php endif; ?>
</main>

<?php if ($page !== 'recruitment'): ?>
<div class="footer-wave" aria-hidden="true"></div>
<footer>
    <div class="wrap footer-inner">
        <div class="footer-grid">
            <div>
                <strong>ADMINISTRATOR SMAGA</strong>
            <p style="color:rgba(255,255,255,.78);font-size:.8rem"><?= smaga_e($smagaCopy('home.footer.description', 'Satu ruang untuk informasi, kreativitas, dan teknologi di lingkungan Smaga.')) ?></p>
            </div>
            <div>
                <h4 style="font-size:.78rem;opacity:.7">NAVIGATION</h4>
                <ul class="footer-links">
                    <li><a href="<?= route('home') ?>">Beranda</a></li>
                    <li><a href="<?= route('vision') ?>">Visi & Misi</a></li>
                    <li><a href="<?= route('members') ?>">Anggota</a></li>
                    <li><a href="<?= route('faq') ?>">FAQ & Aspirasi</a></li>
                    <li><a href="<?= route('works') ?>">Karya</a></li>
                </ul>
            </div> 

          

            <div>
                <h4 style="font-size:.78rem;opacity:.7"><?= smaga_e($smagaCopy('home.social.title', 'SOCIAL')) ?></h4>
                <div class="socials">
                    <?php foreach ($socials as $soc): if (($soc['url'] ?? '#') === '#') continue; ?>
                    <a class="soc-pill" href="<?= smaga_e($soc['url']) ?>" data-placeholder="<?= smaga_e($soc['label']) ?>" aria-label="<?= smaga_e($soc['label']) ?>"<?= $soc['url'] === '#' ? '' : ' target="_blank" rel="noopener noreferrer"' ?>>
                        <span class="soc-ico">
                            <?php if ($soc['icon'] === 'instagram'): ?>
                                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor" stroke="none"/></svg>
                            <?php elseif ($soc['icon'] === 'tiktok'): ?>
                                <svg class="fill" viewBox="0 0 16 16"><path d="M9 0h1.98c.144.715.54 1.617 1.235 2.512C12.895 3.389 13.797 4 15 4v2c-1.753 0-3.07-.814-4-1.829V11a5 5 0 1 1-5-5v2a3 3 0 1 0 3 3z"/></svg>
                            <?php elseif ($soc['icon'] === 'whatsapp'): ?>
                                <svg viewBox="0 0 24 24"><path d="M20.5 11.5a8.5 8.5 0 0 1-12.6 7.4L3 20l1.2-4.7A8.5 8.5 0 1 1 20.5 11.5Z"/><path d="M8.4 7.7c.2-.5.4-.5.7-.5h.5c.2 0 .4.1.5.4l.7 1.7c.1.2.1.4-.1.6l-.5.6c-.2.2-.2.4 0 .6.4.7 1 1.3 1.7 1.7.2.1.4.1.6-.1l.7-.8c.2-.2.4-.2.6-.1l1.6.8c.2.1.3.3.3.5 0 .3-.2 1.1-.7 1.5-.5.5-1.2.7-1.9.5-.7-.2-1.7-.6-2.8-1.6-1.4-1.2-2.3-2.7-2.5-3.4-.2-.7 0-1.5.5-2Z"/></svg>
                            <?php elseif ($soc['icon'] === 'github'): ?>
                                <svg class="fill" viewBox="0 0 24 24"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg>
                            <?php endif; ?>
                        </span>
                        <span><?= smaga_e($soc['label']) ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="footer-meta">
            <span>© <?= date('Y') ?> Administrator Smaga.</span>
            <span>Dibuat oleh divisi Programming Administrator Smaga.</span>
        </div>
    </div>
</footer>
<?php endif; ?>

<!-- Lightbox galeri -->
<div class="lightbox" id="lightbox" aria-hidden="true">
    <div class="lightbox-panel" id="lightboxPanel" role="dialog" aria-modal="true" aria-label="Detail">
        <button class="close" id="lightboxClose" type="button" aria-label="Tutup">×</button>
        <div class="lightbox-default" id="lightboxDefault">
            <div class="lightbox-media"><img id="lightboxImage" alt=""><div id="lightboxFallback" style="text-align:center;padding:20px"><b id="lightboxTitle">Documentation</b><br><small id="lightboxMeta"></small></div></div>
            <div class="lightbox-description"><h3 id="lightboxHeading" style="margin:0"></h3><p id="lightboxDesc"></p></div>
        </div>
        <div class="lightbox-project" id="lightboxProject" hidden>
            <div class="lightbox-project-shell">
                <div class="lightbox-project-visual" id="projectPreviewVisual" aria-hidden="true">
                    <div class="project-preview-surface" id="projectPreviewSurface"></div>
                </div>
                <div class="lightbox-project-body">
                    <span class="project-preview-kicker" id="projectPreviewEyebrow">KARYA · PRATINJAU</span>
                    <h3 class="project-preview-title" id="projectPreviewTitle">Liputan Pekan Olahraga</h3>
                    <p class="project-preview-description" id="projectPreviewDescription">Reportase dengan wawancara, kronologi, dan visual pendukung.</p>
                    <div class="project-preview-grid">
                        <div><span>Division</span><strong id="projectPreviewDivision">Jurnalistik</strong></div>
                        <div id="projectPreviewLinkBox"><span>Tautan</span><strong><a id="projectPreviewLink" href="#" style="color:#dffaff">Lihat karya ↗</a></strong></div>
                    </div>
                    <a id="projectPreviewAction" class="project-preview-link" href="#" aria-label="Lihat detail karya" hidden>Lihat karya <span aria-hidden="true">↗</span></a>
                </div>
            </div>
        </div>
    </div>
</div>

<button class="back-top" id="backTop" type="button" aria-label="Kembali ke atas">↑</button>
<div class="toast" id="toast"></div>

@if ($page !== 'recruitment')
@include('partials.public-nav-script')
@endif

<script>
(() => {
    const root = document.documentElement;
    const toast = document.getElementById('toast');
    const showToast = (m) => { toast.textContent = m; toast.classList.add('show'); clearTimeout(showToast.t); showToast.t = setTimeout(() => toast.classList.remove('show'), 2800); };

    // Swipe universal (sentuh/mouse): geser kiri = maju, geser kanan = mundur
    const addSwipe = (el, onLeft, onRight) => {
        if (!el) return false;
        let sx = null, sy = null, moved = false;
        el.addEventListener('pointerdown', e => { sx = e.clientX; sy = e.clientY; moved = false; });
        el.addEventListener('pointermove', e => { if (sx !== null && Math.abs(e.clientX - sx) > 12) moved = true; });
        el.addEventListener('pointerup', e => {
            if (sx === null) return;
            const dx = e.clientX - sx, dy = e.clientY - sy; sx = sy = null;
            if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.4) { if (dx < 0) onLeft(); else onRight(); }
        });
        el.addEventListener('pointercancel', () => { sx = sy = null; });
        el.addEventListener('click', e => { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
        return true;
    };

    // Reveal + transisi cascade (kartu muncul berurutan dari bawah)
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: .1 });
    document.querySelectorAll('.reveal').forEach(el => io.observe(el));
    document.querySelectorAll('.member-grid,.gallery-grid,.testi-col,.works-page-grid,.faq-list').forEach(grid => {
        [...grid.children].forEach((child, idx) => { child.style.transitionDelay = Math.min(idx * 70, 560) + 'ms'; });
    });

    // Scrollspy
    const links = [...document.querySelectorAll('#desktopNav a[href^="#"]')];
    const secs = ['divisi','galeri'].map(id => document.getElementById(id)).filter(Boolean);
    const spy = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) links.forEach(l => l.classList.toggle('active', l.getAttribute('href') === '#' + e.target.id)); }), { rootMargin: '-44% 0px -48% 0px' });
    secs.forEach(s => spy.observe(s));

    // Tab divisi
    const tabs = [...document.querySelectorAll('.division-tab')];
    tabs.forEach(t => t.addEventListener('click', () => {
        tabs.forEach(x => x.setAttribute('aria-selected', String(x === t)));
        document.querySelectorAll('[data-panel]').forEach(p => p.hidden = p.dataset.panel !== t.dataset.division);
    }));

    // Testimoni kini kolom auto-scroll (CSS) — tanpa tombol panah.

    // Filter galeri
    document.querySelectorAll('.g-filter').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('.g-filter').forEach(x => x.classList.toggle('active', x === b));
        const f = b.dataset.filter; let visible = 0;
        document.querySelectorAll('#galleryGrid .gallery-card').forEach(c => {
            const show = f === 'all' || c.dataset.category === f;
            c.hidden = !show; if (show) visible++;
        });
        showToast(visible + ' dokumentasi ditampilkan.');
    }));

    // Coverflow sorotan karya.
    // DATA FOTO DIAMBIL DARI ARRAY $spotlight DI ATAS FILE (bukan dari galeri).
    // Cukup isi 'image' di sana, misal: 'image' => 'images/karya/karya-jn.jpg'
    const covSrc = <?= json_encode(array_map(function ($slide) use ($smagaPublicImage) { $slide['image'] = $smagaPublicImage($slide['image'] ?? ''); return $slide; }, array_values($spotlight)), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
    const covStage = document.getElementById('coverStage');
    const covDots = document.getElementById('coverDots');
    const escapeHtml = (s) => String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    let covIdx = 0, covTimer = null, covDir = 1;
    const covGo = (n, dir) => { covDir = dir >= 0 ? 1 : -1; covIdx = (n + covSrc.length) % covSrc.length; if (covStage) covStage.style.setProperty('--covdir', (covDir * 70) + 'px'); covRender(); covAuto(); };
    const covFill = (slot, d) => {
        const img = d.image || '';
        slot.innerHTML = '<span class="cover-visual">' + (img ? '<img src="' + img.replace(/"/g, '') + '" alt="' + escapeHtml(d.title) + '" loading="lazy" decoding="async" onload="var ph=this.parentNode.querySelector(\'.cover-ph\');if(ph)ph.style.display=\'none\'" onerror="this.style.display=\'none\'">' : '')
            + '<span class="cover-ph"><b>FOTO</b></span>'
            + '<span class="cover-cap"><b>' + escapeHtml(d.title) + '</b><small>' + escapeHtml(d.meta) + '</small></span></span>';
        const coverImage = slot.querySelector('img');
        if (coverImage) coverImage.style.objectPosition = d.focal || '50% 50%';
        slot._d = d;
    };
    const covRender = () => {
        if (!covStage || !covSrc.length) return;
        const n = covSrc.length;
        const slots = [...covStage.querySelectorAll('.cover-slot')];
        [['left', covIdx - 1], ['center', covIdx], ['right', covIdx + 1]].forEach(([pos, k], i) => {
            const d = covSrc[((k % n) + n) % n];
            slots[i].dataset.pos = pos;
            covFill(slots[i], d);
        });
        if (covDots) {
            covDots.innerHTML = '';
            covSrc.forEach((_, i) => {
                const b = document.createElement('button');
                b.type = 'button'; b.setAttribute('aria-label', 'Foto ' + (i + 1));
                if (i === covIdx) b.classList.add('active');
                b.addEventListener('click', () => covGo(i, i >= covIdx ? 1 : -1));
                covDots.appendChild(b);
            });
        }
    };
    const covAuto = () => { clearInterval(covTimer); if (covSrc.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) covTimer = setInterval(() => covGo(covIdx + 1, 1), 6000); };
    if (covStage) {
        [...covStage.querySelectorAll('.cover-slot')].forEach(slot => slot.addEventListener('click', () => {
            const pos = slot.dataset.pos, d = slot._d;
            if (!d) return;
            if (pos === 'left') covGo(covIdx - 1, -1);
            else if (pos === 'right') covGo(covIdx + 1, 1);
            else openLb(d.title, d.meta, '', d.image || '', false, d.focal || '50% 50%');
        }));
        covStage.addEventListener('pointerenter', () => clearInterval(covTimer));
        covStage.addEventListener('pointerleave', covAuto);
        addSwipe(covStage, () => covGo(covIdx + 1, 1), () => covGo(covIdx - 1, -1));
        covRender(); covAuto();
    }

    // Panah galeri (geser kiri / kanan)
    const galTrack = document.getElementById('galleryGrid');
    const galStep = (dir) => { if (galTrack) galTrack.scrollBy({ left: dir * Math.min(galTrack.clientWidth * 0.9, 380), behavior: 'smooth' }); };
    document.getElementById('galNext')?.addEventListener('click', () => galStep(1));
    document.getElementById('galPrev')?.addEventListener('click', () => galStep(-1));

    // Lightbox
    const lb = document.getElementById('lightbox'), lbImg = document.getElementById('lightboxImage'),
          lbH = document.getElementById('lightboxHeading'), lbD = document.getElementById('lightboxDesc'),
          lbT = document.getElementById('lightboxTitle'), lbM = document.getElementById('lightboxMeta'),
          lbF = document.getElementById('lightboxFallback');
    const lockPageScroll = () => {
        if (!lb._previousOverflow) {
            lb._previousOverflow = {
                html: document.documentElement.style.overflow,
                body: document.body.style.overflow,
            };
        }
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';
    };
    const restorePageScroll = () => {
        if (!lb._previousOverflow) return;
        document.documentElement.style.overflow = lb._previousOverflow.html;
        document.body.style.overflow = lb._previousOverflow.body;
        lb._previousOverflow = null;
    };
    const closeLb = () => {
        resetLightboxMode();
        lb.classList.remove('open');
        lb.setAttribute('aria-hidden', 'true');
        restorePageScroll();
        const panel = lb.querySelector('.lightbox-panel');
        const media = lb.querySelector('.lightbox-media');
        if (panel) panel.classList.remove('narrow');
        if (media) media.classList.remove('portrait');
        if (lb._opener && lb._opener.focus) lb._opener.focus({ preventScroll: true });
        lb._opener = null;
    };
    const openLb = (title, meta, desc, img, portrait = false, focal = '50% 50%') => {
        resetLightboxMode();
        lb._opener = document.activeElement;
        lbH.textContent = title; lbT.textContent = title;
        lbM.textContent = meta; lbD.textContent = desc;
        const panel = lb.querySelector('.lightbox-panel');
        const media = lb.querySelector('.lightbox-media');
        if (panel) panel.classList.toggle('narrow', portrait);
        if (media) media.classList.toggle('portrait', portrait);
        lbImg.style.objectPosition = focal;
        lbImg.onload = lbImg.onerror = null; lbImg.removeAttribute('src');
        lbImg.style.display = 'none'; lbF.style.display = '';
        if (img) {
            lbImg.onload = () => { lbImg.style.display = 'block'; lbF.style.display = 'none'; };
            lbImg.onerror = () => { lbImg.style.display = 'none'; lbF.style.display = ''; };
            lbImg.alt = title; lbImg.src = img;
        }
        lb.classList.add('open'); lb.setAttribute('aria-hidden', 'false'); lockPageScroll();
        document.getElementById('lightboxClose').focus({ preventScroll: true });
    };
    document.querySelectorAll('.gallery-image').forEach(btn => btn.addEventListener('click', () => {
        openLb(btn.dataset.title, btn.dataset.meta, btn.dataset.desc, btn.dataset.img, false, btn.dataset.focal || '50% 50%');
    }));
    // Preview anggota (portrait)
    document.querySelectorAll('.member-card').forEach(card => {
        const open = () => openLb(card.dataset.memberName, card.dataset.memberMeta, '@' + (card.dataset.memberIg || 'instagram'), card.dataset.memberImg, true, card.dataset.memberFocal || '50% 50%');
        card.addEventListener('click', e => { if (e.target.closest('a')) return; open(); });
        card.addEventListener('keydown', (ev) => { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); open(); } });
    });
    document.getElementById('lightboxClose').addEventListener('click', closeLb);
    lb.addEventListener('click', e => { if (e.target === lb) closeLb(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLb(); });

    // Hero slider foto (otomatis + panah + dots + klik membesar)
    const heroSlides = [...document.querySelectorAll('#heroSlides .hero-slide')];
    const heroDots = [...document.querySelectorAll('#heroDots [data-hero-dot]')];
    const heroPause = document.getElementById('heroPause');
    let heroIdx = 0, heroTimer = null, heroPaused = false;
    const heroShow = (n) => {
        if (!heroSlides.length) return;
        heroIdx = (n + heroSlides.length) % heroSlides.length;
        heroSlides.forEach((s, i) => s.classList.toggle('active', i === heroIdx));
        heroDots.forEach((d, i) => d.classList.toggle('active', i === heroIdx));
    };
    const heroAuto = () => {
        clearInterval(heroTimer);
        if (heroSlides.length > 1 && !heroPaused && !window.matchMedia('(prefers-reduced-motion: reduce)').matches && !heroBox?.matches(':focus-within')) {
            heroTimer = setInterval(() => heroShow(heroIdx + 1), 4500);
        }
    };
    heroDots.forEach(d => d.addEventListener('click', () => { heroShow(+d.dataset.heroDot); heroAuto(); }));
    const heroBox = document.getElementById('heroSlides');
    document.getElementById('heroPrev')?.addEventListener('click', () => { heroShow(heroIdx - 1); heroAuto(); });
    document.getElementById('heroNext')?.addEventListener('click', () => { heroShow(heroIdx + 1); heroAuto(); });
    heroPause?.addEventListener('click', () => {
        heroPaused = !heroPaused;
        heroPause.setAttribute('aria-pressed', String(heroPaused));
        heroPause.setAttribute('aria-label', heroPaused ? 'Lanjutkan pergantian foto' : 'Jeda pergantian foto');
        heroPause.textContent = heroPaused ? '▶' : 'Ⅱ';
        if (heroPaused) clearInterval(heroTimer);
        else heroAuto();
    });
    heroBox?.addEventListener('pointerenter', () => clearInterval(heroTimer));
    heroBox?.addEventListener('pointerleave', heroAuto);
    heroBox?.addEventListener('focusin', () => clearInterval(heroTimer));
    heroBox?.addEventListener('focusout', event => { if (!heroBox.contains(event.relatedTarget)) heroAuto(); });
    addSwipe(heroBox, () => { heroShow(heroIdx + 1); heroAuto(); }, () => { heroShow(heroIdx - 1); heroAuto(); });
    heroSlides.forEach(s => s.addEventListener('click', (ev) => {
        if (ev.target.closest('.hero-nav,.hero-dots')) return;
        const img = s.querySelector('img');
        const src = (img && img.style.display !== 'none') ? img.getAttribute('src') : '';
        openLb('Administrator Smaga', s.querySelector('.hero-badge')?.textContent || '', s.querySelector('.hero-ph small')?.textContent || '', src, false, img?.style.objectPosition || '50% 50%');
    }));
    heroAuto();

    // Back to top (scroll di-throttle via rAF agar ringan)
    const backTop = document.getElementById('backTop');
    let backTick = false;
    addEventListener('scroll', () => {
        if (backTick) return; backTick = true;
        requestAnimationFrame(() => { backTop.classList.toggle('show', scrollY > 600); backTick = false; });
    }, { passive: true });
    backTop.addEventListener('click', () => scrollTo({ top: 0, behavior: 'smooth' }));


    const projectPreviewState = {
        category: 'all',
        query: '',
        sort: 'default'
    };
    let portfolioShown = 8;
    const portfolioPageSize = 8;

    const portfolioButtons = [...document.querySelectorAll('.portfolio-filter-btn')];
    let portfolioItems = [...document.querySelectorAll('[data-portfolio-item]')];
    const portfolioDefaultOrder = new Map(portfolioItems.map((item, index) => [item, index]));
    const portfolioGrid = document.getElementById('portfolioGrid');
    const portfolioSort = document.getElementById('portfolioSort');
    const portfolioEmpty = document.getElementById('portfolioEmpty');
    const portfolioSearch = document.getElementById('portfolioSearch');
    const portfolioResults = document.getElementById('portfolioResults');
    const portfolioReset = document.getElementById('portfolioReset');
    const lightboxProject = document.getElementById('lightboxProject');
    const lightboxDefault = document.getElementById('lightboxDefault');
    const projectPreviewSurface = document.getElementById('projectPreviewSurface');
    const projectPreviewEyebrow = document.getElementById('projectPreviewEyebrow');
    const projectPreviewTitle = document.getElementById('projectPreviewTitle');
    const projectPreviewDescription = document.getElementById('projectPreviewDescription');
    const projectPreviewDivision = document.getElementById('projectPreviewDivision');
    const projectPreviewLink = document.getElementById('projectPreviewLink');
    const lightboxPanel = document.getElementById('lightboxPanel');
    const divisionMap = {
        jurnalistik: 'Jurnalistik',
        desain: 'Desain Grafis',
        programming: 'Programming',
        article: 'Jurnalistik',
        design: 'Desain Grafis',
        coding: 'Programming'
    };

    const normalizeProjectText = (value) => (value || '').toString().trim().toLowerCase();
    const matchesProjectSearch = (item) => {
        const query = normalizeProjectText(projectPreviewState.query);
        if (!query) return true;
        const haystack = [
            item.dataset.title || '',
            item.dataset.description || '',
            item.dataset.category || '',
            item.dataset.division || '',
            item.dataset.label || ''
        ].join(' ').toLowerCase();
        return haystack.includes(query);
    };
    const setProjectPreview = (el) => {
        const title = el.dataset.title || 'Project';
        const division = (el.dataset.division || el.dataset.category || 'jurnalistik').toLowerCase();
        const label = el.dataset.label || 'ARTICLE';
        const description = el.dataset.description || '';
        const projectIndex = el.dataset.projectIndex || '01';
        const link = el.dataset.link || '#';
        const img = el.dataset.image || '';
        const focal = el.dataset.focal || '50% 50%';
        const zoom = parseFloat(el.dataset.zoom || '1') || 1;
        const divisionName = divisionMap[division] || 'Administrator';

        resetLightboxMode();
        projectPreviewEyebrow.textContent = 'KARYA ' + projectIndex + ' · ' + label;
        projectPreviewTitle.textContent = title;
        projectPreviewDescription.textContent = description;
        projectPreviewDescription.hidden = !description;
        projectPreviewDivision.textContent = divisionName;
        const hasLink = link !== '#';
        projectPreviewLink.textContent = hasLink ? 'Lihat karya ↗' : 'Segera hadir';
        if (hasLink) {
            projectPreviewLink.setAttribute('href', link);
            projectPreviewLink.setAttribute('aria-label', 'Buka tautan ' + title);
            projectPreviewLink.style.pointerEvents = '';
            projectPreviewLink.style.opacity = '';
        } else {
            projectPreviewLink.removeAttribute('href');
            projectPreviewLink.style.pointerEvents = 'none';
            projectPreviewLink.style.opacity = '.7';
        }
        const linkBox = document.getElementById('projectPreviewLinkBox');
        const isMobileSheet = window.matchMedia('(max-width:640px)').matches;
        if (linkBox) linkBox.style.display = (!hasLink || !isMobileSheet) ? '' : 'none';
        projectPreviewAction.hidden = !hasLink;
        if (hasLink) {
            projectPreviewAction.setAttribute('href', link);
            projectPreviewAction.setAttribute('aria-label', 'Buka tautan ' + title);
        }
        if (img) {
            projectPreviewSurface.innerHTML = '<img class="work-photo" src="' + img.replace(/"/g, '') + '" alt="' + escapeHtml(title) + '" onerror="this.style.display=\'none\'"><span class="work-initial">' + escapeHtml(title.charAt(0)) + '</span>';
        } else {
            projectPreviewSurface.innerHTML = '<span class="work-initial">' + escapeHtml(title.charAt(0)) + '</span>';
        }
        const previewImage = projectPreviewSurface.querySelector('img');
        if (previewImage) {
            previewImage.style.objectPosition = focal;
            if (zoom > 1) {
                previewImage.style.transformOrigin = focal;
                previewImage.style.transform = 'scale(' + zoom + ')';
            }
        }
        const tonePair = { cyan: ['#0077B6', '#00E5FF'], mint: ['#00A99D', '#19DCCB'], lime: ['#38B000', '#70E000'] }[(el.dataset.tone || 'blue').toLowerCase()] || ['#0077B6', '#00A8E8'];
        projectPreviewSurface.style.setProperty('--c1', tonePair[0]);
        projectPreviewSurface.style.setProperty('--c2', tonePair[1]);
        lightboxDefault.hidden = true;
        lightboxProject.hidden = false;
        lightboxProject.classList.add('is-open');
        lightboxPanel.classList.add('project-mode');
        lockPageScroll();
        lb.classList.add('open');
        lb.setAttribute('aria-hidden', 'false');
        lb._opener = document.activeElement;
        document.getElementById('lightboxClose').focus({ preventScroll: true });
    };

    const resetLightboxMode = () => {
        lightboxDefault.hidden = false;
        lightboxProject.hidden = true;
        lightboxProject.classList.remove('is-open');
        lightboxPanel.classList.remove('project-mode');
    };

    const renumberPortfolioItems = () => {
        let workNumber = 0;
        portfolioItems.forEach(item => {
            if (item.dataset.portfolioKind !== 'work') return;
            workNumber++;
            const num = String(workNumber).padStart(2, '0');
            item.dataset.projectIndex = num;
            const label = item.querySelector('.project-index');
            if (label) label.textContent = 'KARYA ' + num + ' \u2022 ' + (item.dataset.category || 'karya').toUpperCase();
        });
    };

    const updateFeaturedCard = (visibleItems) => {
        portfolioItems.forEach(item => item.classList.remove('is-featured'));
        const topWork = visibleItems.find(item => item.dataset.portfolioKind === 'work');
        if (!topWork) return;
        topWork.classList.add('is-featured');
        if (portfolioGrid && portfolioGrid.firstElementChild !== topWork) {
            portfolioGrid.prepend(topWork);
        }
    };

    const sortPortfolioItems = (sortKey) => {
        const orderOf = (item) => portfolioDefaultOrder.get(item) ?? 0;
        const dateOf = (item) => parseInt(item.dataset.date || '0', 10) || 0;
        const titleCompare = (a, b) => normalizeProjectText(a.dataset.title || '').localeCompare(normalizeProjectText(b.dataset.title || ''), 'id', { sensitivity: 'base', numeric: true });
        const comparators = {
            'date-desc': (a, b) => dateOf(b) - dateOf(a) || orderOf(a) - orderOf(b),
            'date-asc': (a, b) => dateOf(a) - dateOf(b) || orderOf(a) - orderOf(b),
            'title-asc': (a, b) => titleCompare(a, b) || orderOf(a) - orderOf(b),
            'title-desc': (a, b) => titleCompare(b, a) || orderOf(a) - orderOf(b)
        };
        const compare = comparators[sortKey] || ((a, b) => orderOf(a) - orderOf(b));
        portfolioItems = [...portfolioItems].sort(compare);
        if (portfolioGrid) {
            portfolioItems.forEach(item => portfolioGrid.appendChild(item));
        }
        renumberPortfolioItems();
    };

    const applyPortfolioFilter = (filter, query = projectPreviewState.query) => {
        projectPreviewState.category = filter;
        projectPreviewState.query = query.trim();
        sortPortfolioItems(projectPreviewState.sort);
        const matched = [];
        portfolioButtons.forEach(btn => {
            const active = btn.dataset.portfolioFilter === filter;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-selected', String(active));
        });
        portfolioItems.forEach(item => {
            const matchesCategory = filter === 'all' || (item.dataset.division || '') === filter;
            const matchesQuery = matchesProjectSearch(item);
            if (matchesCategory && matchesQuery) {
                matched.push(item);
            } else {
                item.hidden = true;
            }
        });
        let visible = 0;
        matched.forEach((item, i) => {
            const show = i < portfolioShown;
            item.hidden = !show;
            if (show) visible++;
        });
        updateFeaturedCard(matched.slice(0, portfolioShown));
        if (portfolioEmpty) portfolioEmpty.hidden = visible !== 0;
        if (portfolioResults) {
            const matchedCount = matched.length;
            const contentLabel = filter === 'artikel' ? 'Artikel' : 'Karya';
            if (visible === 0) {
                portfolioResults.textContent = 'Tidak ada ' + contentLabel.toLowerCase() + ' yang cocok';
            } else if (visible === matchedCount) {
                portfolioResults.textContent = matchedCount + ' ' + contentLabel;
            } else {
                portfolioResults.textContent = 'Menampilkan ' + visible + ' dari ' + matchedCount + ' ' + contentLabel.toLowerCase();
            }
        }
        if (portfolioSearch) portfolioSearch.value = projectPreviewState.query;
        const moreBtn = document.getElementById('portfolioMore');
        if (moreBtn) {
            const rest = matched.length - visible;
            moreBtn.hidden = rest <= 0;
            moreBtn.textContent = 'Tampilkan lebih banyak (' + rest + ' lagi)';
        }
    };

    portfolioButtons.forEach(btn => btn.addEventListener('click', () => { portfolioShown = portfolioPageSize; applyPortfolioFilter(btn.dataset.portfolioFilter, portfolioSearch ? portfolioSearch.value : ''); }));
    if (portfolioSort) {
        portfolioSort.addEventListener('change', () => {
            projectPreviewState.sort = portfolioSort.value;
            portfolioShown = portfolioPageSize;
            applyPortfolioFilter(projectPreviewState.category, portfolioSearch ? portfolioSearch.value : '');
        });
    }
    if (portfolioSearch) {
        portfolioSearch.addEventListener('input', (event) => {
            portfolioShown = portfolioPageSize;
            applyPortfolioFilter(projectPreviewState.category, event.target.value);
        });
        portfolioSearch.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                portfolioSearch.value = '';
                applyPortfolioFilter('all', '');
            }
        });
    }
    if (portfolioReset) {
        portfolioReset.addEventListener('click', () => {
            if (portfolioSearch) portfolioSearch.value = '';
            portfolioShown = portfolioPageSize;
            applyPortfolioFilter('all', '');
        });
    }
    document.querySelectorAll('.project-visual').forEach(el => el.addEventListener('click', () => setProjectPreview(el.closest('[data-portfolio-item]') || el)));
    portfolioItems.forEach(item => {
        const copy = item.querySelector('.project-copy');
        if (copy && item.dataset.portfolioKind === 'work') copy.addEventListener('click', e => { if (e.target.closest('a')) return; setProjectPreview(item); });
    });
    const moreBtnInit = document.getElementById('portfolioMore');
    if (moreBtnInit) moreBtnInit.addEventListener('click', () => { portfolioShown += portfolioPageSize; applyPortfolioFilter(projectPreviewState.category, projectPreviewState.query); });
    if (document.getElementById('portfolioGrid')) {
        const requestedFilter = new URLSearchParams(window.location.search).get('filter');
        const initialFilter = portfolioButtons.some(button => button.dataset.portfolioFilter === requestedFilter) ? requestedFilter : 'all';
        applyPortfolioFilter(initialFilter, '');
    }

    // Statistik hitung naik (hormati reduced-motion).
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const counters = document.querySelectorAll('[data-countup]');
    if (counters.length && 'IntersectionObserver' in window && !reduceMotion) {
        const cio = new IntersectionObserver(entries => entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            cio.unobserve(entry.target);
            const end = parseInt(entry.target.dataset.countup || '0', 10);
            const t0 = performance.now(), dur = 1200;
            const step = (t) => {
                const p = Math.min((t - t0) / dur, 1);
                entry.target.textContent = Math.round(end * (1 - Math.pow(1 - p, 3)));
                if (p < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        }), { threshold: .4 });
        counters.forEach(el => cio.observe(el));
    } else {
        counters.forEach(el => { el.textContent = el.dataset.countup || '0'; });
    }

    // Filter anggota (divisi + angkatan).
    const mFilters = [...document.querySelectorAll('.m-filter')];
    const batchSelect = document.getElementById('batchSelect');
    let mDivision = 'all';
    const applyMemberFilter = () => {
        const batch = batchSelect ? batchSelect.value : 'all';
        document.querySelectorAll('.member-card').forEach(card => {
            const okDiv = mDivision === 'all' || card.dataset.division === mDivision;
            const okBatch = !batch || batch === 'all' || String(card.dataset.batch) === String(batch);
            card.hidden = !(okDiv && okBatch);
        });
    };
    mFilters.forEach(b => b.addEventListener('click', () => {
        mFilters.forEach(x => x.classList.toggle('active', x === b));
        mDivision = b.dataset.division || 'all';
        applyMemberFilter();
    }));
    batchSelect?.addEventListener('change', applyMemberFilter);

    // Kirim form aspirasi anonim lewat fetch.
    const postForm = (formId, statusId, btnId) => {
        const form = document.getElementById(formId);
        if (!form) return;
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById(btnId);
            const status = document.getElementById(statusId);
            btn.disabled = true; status.textContent = 'Mengirim...';
            try {
                const payload = {};
                new FormData(form).forEach((v, k) => { payload[k] = v; });
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content') },
                    body: JSON.stringify(payload),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.ok) {
                    if (res.status === 422) throw new Error('Periksa lagi isianmu (pesan min. 10 karakter).');
                    throw new Error((data && data.message) || ('HTTP ' + res.status));
                }
                status.textContent = data.message || 'Terkirim. Terima kasih.';
                form.reset();
            } catch (err) {
                status.textContent = 'Gagal mengirim. Periksa koneksi lalu coba lagi.';
            } finally {
                btn.disabled = false;
            }
        });
    };
    postForm('aspirationForm', 'aspirationStatus', 'aspirationSubmit');
})();
</script>
@include('partials.article-loading')
@if(($page ?? 'home') !== 'recruitment')
    @include('partials.music-player', ['area' => 'public'])
@endif
@vite('resources/js/typing-challenge.js')
</body>
</html>
