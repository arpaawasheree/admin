<?php

namespace Database\Seeders;

use App\Models\Member;
use Illuminate\Database\Seeder;

// Data dipindah dari array $members di welcome.blade.php (Angkatan 17).
class MemberSeeder extends Seeder
{
    public function run(): void
    {
        $members = [
            ['name' => 'Muhammad Farras', 'role' => 'Ketua Umum', 'division' => 'Jurnalistik', 'image' => 'images/members/farrasjadul.jpeg', 'ig' => 'mad.scientist1.048596'],
            ['name' => 'Aswin Apta Ady Daniswara', 'role' => 'Wakil Ketua Umum', 'division' => 'Programming', 'image' => 'images/members/aswinjadul.jpeg', 'ig' => 'pareudolya'],
            ['name' => 'Sarifa Noor Asteri', 'role' => 'Bendahara', 'division' => 'Jurnalistik', 'image' => 'images/members/asteri.jpg', 'ig' => 'norra_veeza'],
            ['name' => 'Ahmad Fahmi Shodiq', 'role' => 'Bendahara', 'division' => 'Programming', 'image' => 'images/members/fahmi.jpg', 'ig' => 'Pahmi_sekul'],
            ['name' => 'Salsabila Putri Nania', 'role' => 'Sekretaris', 'division' => 'Jurnalistik', 'image' => 'images/members/salsajadul.jpeg', 'ig' => 'inanialsa_'],
            ['name' => 'Daninggar Madi Putri', 'role' => 'Sekretaris', 'division' => 'Desain Grafis', 'image' => 'images/members/daninggarjadul.jpeg', 'ig' => 'itsmedyxra'],
            ['name' => 'Adelia Callysta Putri', 'role' => 'Penanggung Jawab', 'division' => 'Jurnalistik', 'image' => 'images/members/adeljadul.jpeg', 'ig' => 'caallysstta'],
            ['name' => 'Habibi Muhammad Yunanto', 'role' => 'Penanggung Jawab', 'division' => 'Programming', 'image' => 'images/members/habibi.jpg', 'ig' => 'koomet_ch'],
            ['name' => 'Davin Arya Ramadhan', 'role' => 'Penanggung Jawab', 'division' => 'Desain Grafis', 'image' => 'images/members/davin.jpg', 'ig' => '__davyyzz'],
            ['name' => 'Angga Pratama', 'role' => 'Anggota', 'division' => 'Jurnalistik', 'image' => 'images/members/angga.jpg', 'ig' => 'angga_pp10'],
            ['name' => 'Djangkep Geraldo Sahadi', 'role' => 'Anggota', 'division' => 'Jurnalistik', 'image' => 'images/members/djangkep.jpg', 'ig' => 'Aldojn'],
            ['name' => 'Aqila Putri Ricona', 'role' => 'Anggota', 'division' => 'Jurnalistik', 'image' => 'images/members/aqila.jpg', 'ig' => 'aquamarine._.'],
            ['name' => 'Aurello Orlin Gaviota', 'role' => 'Anggota', 'division' => 'Jurnalistik', 'image' => 'images/members/ello.jpg', 'ig' => 'aurello_ell'],
            ['name' => 'Albert Anastasius Sugiarto', 'role' => 'Anggota', 'division' => 'Jurnalistik', 'image' => 'images/members/albert.jpg', 'ig' => 'al_bertzzz'],
            ['name' => 'Dhafino Satria Pradana', 'role' => 'Anggota', 'division' => 'Programming', 'image' => 'images/members/dhafino.jpg', 'ig' => 'dhfino_sp'],
            ['name' => 'Yuma Asyhari', 'role' => 'Anggota', 'division' => 'Programming', 'image' => 'images/members/yumajadul.jpeg', 'ig' => 'yuma.asyhari'],
            ['name' => 'Arva Al Ghifari Prabowo', 'role' => 'Anggota', 'division' => 'Programming', 'image' => 'images/members/arva.jpg', 'ig' => 'arpapengenmartabak'],
            ['name' => 'Amira Qonita Safaraz', 'role' => 'Anggota', 'division' => 'Programming', 'image' => 'images/members/amira.jpg', 'ig' => 'winniethepink_'],
            ['name' => 'Keisha Abelia Putri', 'role' => 'Anggota', 'division' => 'Programming', 'image' => 'images/members/kella.jpg', 'ig' => 'keishabiela'],
            ['name' => 'Naufal Nizaar Saputra', 'role' => 'Anggota', 'division' => 'Programming', 'image' => 'images/members/naufal.jpg', 'ig' => 'nopal.nizar'],
            ['name' => 'Deni Putra Tiksa', 'role' => 'Anggota', 'division' => 'Desain Grafis', 'image' => 'images/members/deni.jpg', 'ig' => 'deniputratiksa'],
            ['name' => 'Fauzan Ahnaf Ma’rufi', 'role' => 'Anggota', 'division' => 'Desain Grafis', 'image' => 'images/members/fauzanjadul.jpeg', 'ig' => 're_kyz7'],
            ['name' => 'Gilang Rivalinov Tri Cahyo', 'role' => 'Anggota', 'division' => 'Desain Grafis', 'image' => 'images/members/gilang.jpg', 'ig' => 'gilangggrivaltc'],
            ['name' => 'Muhammad Justin Bintang Kahuripan', 'role' => 'Anggota', 'division' => 'Desain Grafis', 'image' => 'images/members/justin.jpg', 'ig' => 'justinbkahuripan'],
            ['name' => 'Adriel Brian Bagustama', 'role' => 'Anggota', 'division' => 'Desain Grafis', 'image' => 'images/members/adriel.jpg', 'ig' => 'brianta_86'],
        ];

        foreach ($members as $i => $m) {
            Member::updateOrCreate(
                ['name' => $m['name']],
                $m + ['batch' => '17', 'order' => $i, 'visible' => true]
            );
        }
    }
}
