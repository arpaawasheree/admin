<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;

class WebsiteTextController extends Controller
{
    use LogsActivity;

    public const BLOCKS = [
        'website_copy.home.hero.eyebrow' => ['label' => 'Beranda · Hero · Label kecil', 'help' => 'Copy label kecil pada hero beranda.', 'default' => 'Jurnalistik × Desain Grafis × Programming'],
        'website_copy.home.hero.title' => ['label' => 'Beranda · Hero · Judul', 'help' => 'Judul utama hero beranda.', 'default' => 'Tempat siswa Smaga belajar dunia teknologi.'],
        'website_copy.home.hero.description' => ['label' => 'Beranda · Hero · Deskripsi', 'help' => 'Paragraf pendamping judul hero.', 'default' => 'Administrator adalah tempat siswa SMAGA mengeksplorasi ide, mengasah kreativitas, dan menciptakan sesuatu bersama melalui jurnalistik, desain grafis, dan programming.'],
        'website_copy.home.divisions.eyebrow' => ['label' => 'Beranda · Divisi · Label kecil', 'help' => 'Label bagian tiga divisi.', 'default' => '01 / THREE DIVISIONS'],
        'website_copy.home.divisions.title' => ['label' => 'Beranda · Divisi · Judul', 'help' => 'Judul bagian tiga divisi.', 'default' => 'Tiga divisi menjadi satu kesatuan.'],
        'website_copy.home.divisions.jurnalistik.label' => ['label' => 'Beranda · Divisi Jurnalistik · Label', 'help' => 'Label bahasa Inggris pada tab dan panel Jurnalistik.', 'default' => 'JOURNALISM'],
        'website_copy.home.divisions.jurnalistik.title' => ['label' => 'Beranda · Divisi Jurnalistik · Judul', 'help' => 'Judul pada tab dan panel Jurnalistik.', 'default' => 'Jurnalistik'],
        'website_copy.home.divisions.jurnalistik.tagline' => ['label' => 'Beranda · Divisi Jurnalistik · Kalimat utama', 'help' => 'Kalimat tebal pada panel Jurnalistik.', 'default' => 'Informasi yang punya konteks.'],
        'website_copy.home.divisions.jurnalistik.description' => ['label' => 'Beranda · Divisi Jurnalistik · Deskripsi', 'help' => 'Deskripsi panel Jurnalistik.', 'default' => 'Liputan berita sekolah, penulisan artikel, wawancara, majalah dinding, podcast, dan dokumentasi digital.'],
        'website_copy.home.divisions.jurnalistik.focus' => ['label' => 'Beranda · Divisi Jurnalistik · Keahlian', 'help' => 'Ubah teks chip, pisahkan setiap item dengan koma.', 'default' => 'Reportase, Wawancara, Storytelling, Podcast'],
        'website_copy.home.divisions.desain.label' => ['label' => 'Beranda · Divisi Desain Grafis · Label', 'help' => 'Label bahasa Inggris pada tab dan panel Desain Grafis.', 'default' => 'GRAPHIC DESIGN'],
        'website_copy.home.divisions.desain.title' => ['label' => 'Beranda · Divisi Desain Grafis · Judul', 'help' => 'Judul pada tab dan panel Desain Grafis.', 'default' => 'Desain Grafis'],
        'website_copy.home.divisions.desain.tagline' => ['label' => 'Beranda · Divisi Desain Grafis · Kalimat utama', 'help' => 'Kalimat tebal pada panel Desain Grafis.', 'default' => 'Visual yang membuat sistem terasa hidup.'],
        'website_copy.home.divisions.desain.description' => ['label' => 'Beranda · Divisi Desain Grafis · Deskripsi', 'help' => 'Deskripsi panel Desain Grafis.', 'default' => 'Identitas visual, branding event, UI/UX, konten media sosial, layout, dan sistem visual yang konsisten.'],
        'website_copy.home.divisions.desain.focus' => ['label' => 'Beranda · Divisi Desain Grafis · Keahlian', 'help' => 'Ubah teks chip, pisahkan setiap item dengan koma.', 'default' => 'Branding, UI/UX, Layout, Visual System'],
        'website_copy.home.divisions.programming.label' => ['label' => 'Beranda · Divisi Programming · Label', 'help' => 'Label bahasa Inggris pada tab dan panel Programming.', 'default' => 'PROGRAMMING'],
        'website_copy.home.divisions.programming.title' => ['label' => 'Beranda · Divisi Programming · Judul', 'help' => 'Judul pada tab dan panel Programming.', 'default' => 'Programming'],
        'website_copy.home.divisions.programming.tagline' => ['label' => 'Beranda · Divisi Programming · Kalimat utama', 'help' => 'Kalimat tebal pada panel Programming.', 'default' => 'Kode yang memecahkan masalah nyata.'],
        'website_copy.home.divisions.programming.description' => ['label' => 'Beranda · Divisi Programming · Deskripsi', 'help' => 'Deskripsi panel Programming.', 'default' => 'Pengembangan website, aplikasi sekolah, basis data, otomasi, dan eksperimen digital yang bisa benar-benar dipakai.'],
        'website_copy.home.divisions.programming.focus' => ['label' => 'Beranda · Divisi Programming · Keahlian', 'help' => 'Ubah teks chip, pisahkan setiap item dengan koma.', 'default' => 'Web, Database, Automation, Logic'],
        'website_copy.home.stats.members.label' => ['label' => 'Beranda · Statistik · Label anggota', 'help' => 'Label di bawah jumlah anggota yang dihitung otomatis.', 'default' => 'Anggota'],
        'website_copy.home.stats.divisions.label' => ['label' => 'Beranda · Statistik · Label divisi', 'help' => 'Label di bawah jumlah divisi.', 'default' => 'Divisi'],
        'website_copy.home.stats.works.label' => ['label' => 'Beranda · Statistik · Label karya', 'help' => 'Label di bawah jumlah karya yang dihitung otomatis.', 'default' => 'Karya'],
        'website_copy.home.stats.activities.label' => ['label' => 'Beranda · Statistik · Label kegiatan', 'help' => 'Label di bawah jumlah kegiatan yang dihitung otomatis.', 'default' => 'Kegiatan'],
        'website_copy.home.gallery.eyebrow' => ['label' => 'Beranda · Galeri · Label kecil', 'help' => 'Label bagian galeri beranda.', 'default' => 'GALERI'],
        'website_copy.home.gallery.title' => ['label' => 'Beranda · Galeri · Judul', 'help' => 'Judul bagian galeri beranda.', 'default' => 'Jejak kegiatan yang membentuk Administrator.'],
        'website_copy.home.spotlight.eyebrow' => ['label' => 'Beranda · Sorotan · Label kecil', 'help' => 'Label bagian sorotan karya.', 'default' => 'KARYA'],
        'website_copy.home.spotlight.title' => ['label' => 'Beranda · Sorotan · Judul', 'help' => 'Judul bagian sorotan karya.', 'default' => 'Beberapa Karya Administrator.'],
        'website_copy.home.social.title' => ['label' => 'Footer · Judul media sosial', 'help' => 'Judul di atas tautan media sosial.', 'default' => 'SOCIAL'],
        'website_copy.home.social.instagram' => ['label' => 'Footer · Nama Instagram', 'help' => 'Teks pada tombol Instagram.', 'default' => 'Instagram'],
        'website_copy.home.social.tiktok' => ['label' => 'Footer · Nama TikTok', 'help' => 'Teks pada tombol TikTok.', 'default' => 'TikTok'],
        'website_copy.home.social.whatsapp' => ['label' => 'Footer · Nama WhatsApp', 'help' => 'Teks pada tombol WhatsApp.', 'default' => 'WhatsApp'],
        'website_copy.home.social.github' => ['label' => 'Footer · Nama GitHub', 'help' => 'Teks pada tombol GitHub.', 'default' => 'GitHub'],
        'website_copy.vision.title' => ['label' => 'Visi & Misi · Judul', 'help' => 'Judul pengantar halaman visi dan misi.', 'default' => 'Bergerak dengan arah, berkarya dengan makna.'],
        'website_copy.vision.description' => ['label' => 'Visi & Misi · Deskripsi', 'help' => 'Paragraf pengantar halaman visi dan misi.', 'default' => 'Visi dan misi Administrator Smaga menjadi kompas untuk setiap cerita, visual, dan teknologi yang kami bangun bersama.'],
        'website_copy.members.title' => ['label' => 'Anggota · Judul', 'help' => 'Judul pengantar halaman anggota.', 'default' => 'Orang-orang di balik setiap karya.'],
        'website_copy.members.description' => ['label' => 'Anggota · Deskripsi', 'help' => 'Paragraf pengantar halaman anggota.', 'default' => 'Kenali anggota Administrator Smaga yang menghidupkan informasi, kreativitas, dan teknologi di sekolah.'],
        'website_copy.faq.title' => ['label' => 'FAQ · Judul', 'help' => 'Judul pengantar halaman FAQ.', 'default' => 'Ruang untuk bertanya dan menyampaikan.'],
        'website_copy.faq.description' => ['label' => 'FAQ · Deskripsi', 'help' => 'Paragraf pengantar halaman FAQ.', 'default' => 'Temukan jawaban singkat tentang Administrator, atau kirimkan aspirasi secara anonim dan rahasia.'],
        'website_copy.works.toolbar.title' => ['label' => 'Karya · Judul bagian daftar', 'help' => 'Judul di atas daftar karya.', 'default' => 'Ide → proses → karya.'],
        'website_copy.home.footer.description' => ['label' => 'Footer · Deskripsi', 'help' => 'Deskripsi singkat pada footer beranda.', 'default' => 'Satu ruang untuk informasi, kreativitas, dan teknologi di lingkungan Smaga.'],
    ];

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.website-text');
        }

        $values = Setting::query()
            ->whereIn('key', array_keys(self::BLOCKS))
            ->pluck('value', 'key');

        return response()->json([
            'ok' => true,
            'data' => collect(self::BLOCKS)->map(function ($meta, $key) use ($values) {
                $value = $values[$key] ?? null;

                return [
                    'key' => $key,
                    'label' => $meta['label'],
                    'help' => $meta['help'],
                    'value' => is_string($value) && trim($value) !== '' ? $value : $meta['default'],
                ];
            })->values(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'blocks' => ['required', 'array'],
            'blocks.*.key' => ['required', 'string', 'in:'.implode(',', array_keys(self::BLOCKS))],
            'blocks.*.value' => ['nullable', 'string', 'max:5000'],
        ]);

        foreach ($data['blocks'] as $block) {
            Setting::updateOrCreate(
                ['key' => $block['key']],
                ['value' => $block['value'] ?? null]
            );
        }
        $this->logActivity('website_text.update');

        return response()->json(['ok' => true]);
    }
}
