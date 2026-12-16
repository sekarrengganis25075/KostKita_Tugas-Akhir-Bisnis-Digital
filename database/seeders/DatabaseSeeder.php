<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Campus;
use App\Models\Facility;
use App\Models\Listing;
use App\Models\ListingStat;
use App\Models\Report;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\GeneralNotice;
use App\Services\BookingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data contoh KostKita. Semua data contoh berada di sekitar UTM (Telang, Kamal, Socah, Bangkalan kota); Telang paling banyak, dengan banyak kost murah yang bisa berdua. Koordinat adalah PERKIRAAN untuk keperluan demo.
 * Semua akun demo memakai kata sandi: password123
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(42);

        // ---------- Kampus ----------
        $campusRows = [
            'utm' => ['Universitas Trunojoyo Madura', 'UTM', 'Bangkalan', -7.1246, 112.7217],
        ];
        $campus = [];
        foreach ($campusRows as $key => [$name, $short, $city, $lat, $lng]) {
            $campus[$key] = Campus::create(['name' => $name, 'short_name' => $short, 'city' => $city, 'latitude' => $lat, 'longitude' => $lng]);
        }

        // ---------- Fasilitas ----------
        $facilityRows = [
            'wifi' => ['Wi-Fi', '📶'], 'ac' => ['AC', '❄️'], 'km-dalam' => ['Kamar mandi dalam', '🚿'],
            'meja' => ['Meja belajar', '📚'],
            'dapur' => ['Dapur bersama', '🍳'], 'parkir' => ['Parkir motor', '🏍️'], 'laundry' => ['Laundry', '🧺'],
            'cctv' => ['CCTV', '📹'], 'kulkas' => ['Kulkas bersama', '🧊'], 'water-heater' => ['Water heater', '♨️'],
            'mushola' => ['Mushola', '🕌'], 'penjaga' => ['Penjaga 24 jam', '🛡️'],
        ];
        $fac = [];
        foreach ($facilityRows as $slug => [$name, $icon]) {
            $fac[$slug] = Facility::create(['name' => $name, 'slug' => $slug, 'icon' => $icon]);
        }

        // ---------- Pengguna ----------
        $pw = Hash::make('password123');   // di-hash sekali saja supaya seeding cepat
        $mk = fn (array $a) => User::create($a + ['password' => $pw, 'privacy_consented_at' => now(), 'email_verified_at' => now()]);

        $admin = $mk(['name' => 'Admin KostKita', 'email' => 'admin@kostkita.test', 'role' => 'admin']);

        $owner1 = $mk(['name' => 'Bu Sari Wulandari', 'email' => 'owner1@kostkita.test', 'role' => 'owner', 'phone' => '081234567801',
            'plan' => 'premium', 'plan_expires_at' => now()->addDays(20)]);
        $owner2 = $mk(['name' => 'Pak Budi Santoso', 'email' => 'owner2@kostkita.test', 'role' => 'owner', 'phone' => '081234567802']);
        $owner3 = $mk(['name' => 'Bu Ratna Dewi', 'email' => 'owner3@kostkita.test', 'role' => 'owner', 'phone' => '081234567803',
            'plan' => 'verified_plus', 'plan_expires_at' => now()->addDays(12)]);

        $owner4 = $mk(['name' => 'Pak Hasan Basri', 'email' => 'owner4@kostkita.test', 'role' => 'owner', 'phone' => '081234567804', 'plan' => 'premium', 'plan_expires_at' => now()->addDays(25)]);
        $owner5 = $mk(['name' => 'Bu Nur Hayati', 'email' => 'owner5@kostkita.test', 'role' => 'owner', 'phone' => '081234567805']);
        $owner6 = $mk(['name' => 'Pak Mahfud Ridwan', 'email' => 'owner6@kostkita.test', 'role' => 'owner', 'phone' => '081234567806']);
        $owner7 = $mk(['name' => 'Bu Siti Maimunah', 'email' => 'owner7@kostkita.test', 'role' => 'owner', 'phone' => '081234567807', 'plan' => 'premium', 'plan_expires_at' => now()->addDays(8)]);
        $owner8 = $mk(['name' => 'Pak Zainal Arifin', 'email' => 'owner8@kostkita.test', 'role' => 'owner', 'phone' => '081234567808']);
        $owner9 = $mk(['name' => 'Pak Hamid Wahyudi', 'email' => 'owner9@kostkita.test', 'role' => 'owner', 'phone' => '081234567809']);

        Subscription::create(['user_id' => $owner4->id, 'plan' => 'premium', 'amount' => 99000, 'payment_method' => 'dana', 'starts_at' => now()->subDays(5), 'ends_at' => now()->addDays(25)]);
        Subscription::create(['user_id' => $owner7->id, 'plan' => 'premium', 'amount' => 99000, 'payment_method' => 'qris', 'starts_at' => now()->subDays(22), 'ends_at' => now()->addDays(8)]);
        Subscription::create(['user_id' => $owner1->id, 'plan' => 'premium', 'amount' => 99000, 'payment_method' => 'qris', 'starts_at' => now()->subDays(10), 'ends_at' => now()->addDays(20)]);
        Subscription::create(['user_id' => $owner3->id, 'plan' => 'verified_plus', 'amount' => 199000, 'payment_method' => 'bni', 'starts_at' => now()->subDays(18), 'ends_at' => now()->addDays(12)]);

        $naya  = $mk(['name' => 'Naya Putri', 'email' => 'naya@kostkita.test', 'phone' => '081234567811', 'campus_id' => $campus['utm']->id, 'budget_max' => 1200000]);
        $alya  = $mk(['name' => 'Alya Sabrina', 'email' => 'alya@kostkita.test', 'campus_id' => $campus['utm']->id, 'budget_max' => 900000]);
        $rizky = $mk(['name' => 'Rizky Pratama', 'email' => 'rizky@kostkita.test', 'campus_id' => $campus['utm']->id, 'budget_max' => 1500000]);
        $dewi  = $mk(['name' => 'Dewi Lestari', 'email' => 'dewi@kostkita.test', 'campus_id' => $campus['utm']->id, 'budget_max' => 1000000]);

        // Mahasiswa UTM lain (asal Madura & sekitarnya). Semua berkampus di UTM.
        $u = $campus['utm']->id;
        $fauzi  = $mk(['name' => 'Moh. Fauzi Rahman', 'email' => 'fauzi@kostkita.test', 'phone' => '081234567821', 'campus_id' => $u, 'budget_max' => 500000]);
        $aisyah = $mk(['name' => 'Siti Aisyah', 'email' => 'aisyah@kostkita.test', 'campus_id' => $u, 'budget_max' => 450000]);
        $zaki   = $mk(['name' => 'Ahmad Zaki Mubarok', 'email' => 'zaki@kostkita.test', 'campus_id' => $u, 'budget_max' => 700000]);
        $nurul  = $mk(['name' => 'Nurul Hidayah', 'email' => 'nurul@kostkita.test', 'campus_id' => $u, 'budget_max' => 500000]);
        $dimas  = $mk(['name' => 'Dimas Aji Saputra', 'email' => 'dimas@kostkita.test', 'campus_id' => $u, 'budget_max' => 800000]);
        $putri  = $mk(['name' => 'Putri Ramadhani', 'email' => 'putri@kostkita.test', 'campus_id' => $u, 'budget_max' => 700000]);
        $farhan = $mk(['name' => 'Farhan Maulana', 'email' => 'farhan@kostkita.test', 'campus_id' => $u, 'budget_max' => 900000]);
        $laila  = $mk(['name' => 'Laila Fitriani', 'email' => 'laila@kostkita.test', 'campus_id' => $u, 'budget_max' => 400000]);
        $hafidz = $mk(['name' => 'Hafidz Alfarizi', 'email' => 'hafidz@kostkita.test', 'campus_id' => $u, 'budget_max' => 450000]);
        $eka    = $mk(['name' => 'Eka Wulandari', 'email' => 'eka@kostkita.test', 'campus_id' => $u, 'budget_max' => 600000]);
        $salsa  = $mk(['name' => 'Salsabila Nur', 'email' => 'salsa@kostkita.test', 'campus_id' => $u, 'budget_max' => 650000]);
        $rafi   = $mk(['name' => 'Rafi Ramadhan', 'email' => 'rafi@kostkita.test', 'campus_id' => $u, 'budget_max' => 700000]);

        // ---------- Pool foto ----------
        // Taruh foto asli (jpg/jpeg/png/webp) di public/images/seed/ — seeder otomatis memakainya.
        // Kalau folder itu belum berisi foto asli, dipakai ilustrasi SVG bawaan.
        $pool = [];
        foreach (scandir(public_path('images/seed')) ?: [] as $file) {
            if (preg_match('/\.(jpe?g|png|webp)$/i', $file)) {
                $pool[] = 'seed/' . $file;
            }
        }
        sort($pool);
        if (! $pool) {
            $pool = array_map(fn ($n) => "seed/room-$n.svg", range(1, 8));
        }

        // ---------- Listing ----------
        // [pemilik, nama, tipe, kota/area, alamat, dlat, dlng, harga, ukuran, total, kosong, deposit, listrik, air, fasilitas, status, verified, deskripsi, aturan, maks. penghuni, tambahan jika berdua]
        $std = ['wifi'];   // fasilitas dasar (kasur, bantal, lemari) tidak dicantumkan karena sudah umum
        $rows = [
            // ----- 12 listing awal (tetap) -----
            [$owner1, 'Kost Melati Telang', 'putri', 'Telang', 'Jl. Raya Telang No. 12, Kamal', 0.0021, 0.0012, 750000, '3x4', 12, 3, 200000, 0, 0, [...$std, 'km-dalam', 'meja', 'laundry', 'cctv', 'parkir'], 'active', true, 'Kost putri nyaman dengan lingkungan tenang, hanya 5 menit berjalan kaki ke gerbang kampus. Kamar bersih, ventilasi baik, dan pemilik tinggal di lokasi sehingga terasa aman.', "Jam malam pukul 22.00\nTamu lawan jenis dilarang masuk kamar\nMenjaga kebersihan area bersama\nTidak boleh memasak di kamar", 1, 0],
            [$owner1, 'Kost Anggrek Kamal', 'campur', 'Kamal', 'Jl. Pesantren No. 7, Kamal', -0.0043, 0.0031, 550000, '3x3', 20, 6, 100000, 50000, 0, [...$std, 'dapur', 'parkir', 'mushola'], 'active', true, 'Pilihan hemat untuk mahasiswa dengan budget terbatas. Dapur bersama luas dan musholla di lantai satu. Akses angkutan umum mudah.', "Tamu maksimal pukul 21.00\nListrik di atas 1 token dibagi rata\nParkir motor rapi", 1, 0],
            [$owner1, 'Kost Putra Mandiri', 'putra', 'Telang', 'Jl. Raya Telang Gg. 3 No. 21', 0.0062, -0.0020, 650000, '3x4', 10, 0, 150000, 0, 0, [...$std, 'meja', 'parkir', 'cctv'], 'active', true, 'Kost putra dengan parkir luas dan ruang santai untuk diskusi tugas kelompok. Saat ini penuh, aktifkan notifikasi untuk dikabari jika ada kamar kosong.', "Dilarang merokok di dalam kamar\nJam tenang 23.00 - 05.00\nTidak boleh membawa hewan peliharaan", 1, 0],
            [$owner1, 'Kost Edelweis Executive', 'putri', 'Telang', 'Jl. Raya Telang No. 88', 0.0098, 0.0075, 1250000, '4x4', 8, 2, 500000, 0, 0, [...$std, 'ac', 'km-dalam', 'water-heater', 'meja', 'kulkas', 'laundry', 'cctv', 'penjaga'], 'active', true, 'Kost putri eksklusif dengan AC dan kamar mandi dalam water heater. Penjaga 24 jam, CCTV di setiap sudut, cocok untuk yang mengutamakan keamanan.', "Jam malam pukul 22.00\nTamu hanya di ruang tamu\nWajib lapor jika menginap di luar", 1, 0],
            [$owner1, 'Griya Kamboja', 'campur', 'Telang', 'Jl. Telang Indah No. 5', -0.0090, -0.0060, 480000, '3x3', 15, 5, 0, 75000, 25000, [...$std, 'dapur', 'mushola'], 'active', false, 'Kost murah meriah, cocok untuk mahasiswa baru. Lokasi agak masuk gang tetapi dekat warung makan dan fotokopi. Kamar bisa dihuni berdua, harga di atas per orang.', "Menjaga ketenangan\nTamu maksimal pukul 20.00", 2, 0],
            [$owner2, 'Kost Pak Budi Sederhana', 'putra', 'Telang', 'Jl. Kampus Barat No. 2, Kamal', 0.0010, -0.0085, 600000, '3x3.5', 6, 2, 100000, 0, 0, [...$std, 'parkir', 'dapur'], 'active', false, 'Kost sederhana milik keluarga, pemilik ramah dan responsif. Parkir motor aman dan dapur bisa dipakai bersama.', "Jam tenang 22.00\nDilarang membawa minuman keras\nKebersihan kamar tanggung jawab penghuni", 1, 0],
            [$owner3, 'Kost Socah Asri', 'campur', 'Socah', 'Jl. Raya Socah No. 15, Socah', 0.0310, 0.0065, 700000, '3x4', 18, 4, 300000, 0, 0, [...$std, 'ac', 'km-dalam', 'laundry', 'parkir', 'cctv'], 'active', true, 'Kost di Socah, sekitar 10 menit bermotor ke UTM. Kamar luas dengan AC dan kamar mandi dalam, banyak warung makan di sekitar.', "Tamu dilarang menginap\nJam malam 23.00\nSampah dibuang pada tempatnya", 1, 0],
            [$owner3, 'Kost Putri Socah Residence', 'putri', 'Socah', 'Jl. Raya Socah Gg. 5, Socah', 0.0350, 0.0090, 1100000, '4x4', 14, 1, 500000, 0, 0, [...$std, 'ac', 'km-dalam', 'water-heater', 'meja', 'laundry', 'cctv', 'penjaga', 'kulkas'], 'active', true, 'Kost putri modern di Socah dengan fasilitas lengkap, laundry kiloan, dan penjaga 24 jam. Sisa 1 kamar tipe deluxe.', "Jam malam pukul 22.30\nTamu hanya di lobi\nWajib mengisi buku tamu", 1, 0],
            [$owner3, 'Kost Bangkalan Kota Hemat', 'putra', 'Bangkalan', 'Jl. Soekarno Hatta No. 30, Bangkalan Kota', 0.0790, 0.0120, 600000, '3x3', 22, 7, 150000, 60000, 0, [...$std, 'parkir', 'dapur', 'mushola'], 'active', false, 'Kost putra di pusat Bangkalan kota, dekat pasar dan alun-alun. Listrik dibayar sesuai pemakaian.', "Jam tenang 23.00\nDilarang merokok di dalam kamar", 1, 0],
            [$owner3, 'Kost Alun-alun Hijau', 'putri', 'Bangkalan', 'Jl. Sultan Abdul Kadir No. 44, Bangkalan Kota', 0.0810, 0.0135, 850000, '3x4', 16, 5, 250000, 0, 0, [...$std, 'km-dalam', 'meja', 'laundry', 'cctv'], 'active', true, 'Kost putri di kawasan alun-alun Bangkalan, tenang dan mudah dijangkau angkutan umum. Kamar luas dengan meja belajar serta Wi-Fi cepat.', "Jam malam 22.00\nTamu maksimal 21.00 di ruang tamu", 1, 0],
            [$owner3, 'Kost Kamal Pesisir Campur', 'campur', 'Kamal', 'Jl. Raya Kamal Gg. 2 No. 9, Kamal', -0.0085, -0.0050, 750000, '3x4', 25, 9, 200000, 0, 0, [...$std, 'ac', 'parkir', 'dapur', 'kulkas', 'cctv'], 'active', true, 'Kost campur dengan area terpisah putra dan putri di dekat pelabuhan Kamal. Dapur bersama lengkap dan kulkas besar, 5 menit ke UTM.', "Area putra dan putri terpisah\nTamu maksimal 21.00\nDilarang membawa alat masak listrik besar", 1, 0],
            [$owner3, 'Kost Baru Kamal Putra', 'putra', 'Kamal', 'Jl. Pelabuhan Kamal No. 3, Kamal', -0.0120, -0.0030, 800000, '3x4', 10, 3, 200000, 0, 0, [...$std, 'km-dalam', 'parkir'], 'pending', false, 'Kost putra baru dibuka dengan kamar mandi dalam, lingkungan tenang, dekat pelabuhan Kamal dan UTM.', "Jam tenang 23.00\nDilarang merokok di kamar", 1, 0],

            // ----- Tambahan: kost murah di Telang (banyak yang bisa berdua dalam satu kamar) -----
            [$owner4, 'Pondok Hasan Putra', 'putra', 'Telang', 'Jl. Telang Barat Gg. 1 No. 4', 0.0030, -0.0040, 350000, '3x3', 16, 5, 0, 50000, 0, [...$std, 'parkir'], 'active', true, 'Kost putra paling hemat di Telang. Kamar bisa diisi berdua (sharing), harganya Rp350 ribu per orang, jadi satu kamar berdua Rp700 ribu. Kamar mandi di luar tapi bersih, 7 menit jalan kaki ke kampus.', "Jam tenang 22.00\nTamu maksimal pukul 21.00\nListrik dibagi rata penghuni satu kamar", 2, 0],
            [$owner4, 'Pondok Hasan Putri', 'putri', 'Telang', 'Jl. Telang Barat Gg. 1 No. 9', 0.0034, -0.0038, 400000, '3x3', 12, 3, 0, 50000, 0, [...$std, 'cctv', 'laundry'], 'active', true, 'Kost putri murah dengan CCTV dan ibu kost tinggal di depan. Bisa berdua dengan teman satu jurusan. Laundry kiloan ada di ujung gang.', "Jam malam pukul 21.30\nTamu dilarang masuk kamar\nMenjaga kebersihan kamar mandi bersama", 2, 0],
            [$owner4, 'Kost Telang Hemat Campur', 'campur', 'Telang', 'Jl. Raya Telang No. 56', 0.0045, 0.0030, 380000, '3x3', 20, 7, 0, 0, 0, [...$std, 'dapur', 'mushola', 'parkir'], 'active', false, 'Kost campur dengan harga terendah di sekitar UTM. Dapur bersama dan mushola tersedia, cocok untuk mahasiswa baru yang masih menyesuaikan budget.', "Area putra dan putri terpisah lantai\nTamu maksimal 20.00\nParkir motor rapi", 2, 0],
            [$owner4, 'Kost Hasan Premium AC', 'putra', 'Telang', 'Jl. Raya Telang No. 61', 0.0052, 0.0041, 450000, '3x4', 8, 2, 300000, 0, 0, [...$std, 'ac', 'km-dalam', 'meja', 'parkir', 'cctv'], 'active', true, 'Kamar ber-AC dengan kamar mandi dalam dan meja belajar. Kamar cukup luas sehingga bisa dihuni berdua, harga per orang jadi lebih ringan.', "Dilarang merokok di dalam kamar\nJam tenang 23.00\nWajib menjaga AC tetap bersih", 2, 0],
            [$owner5, 'Kost Bu Nur Telang', 'putri', 'Telang', 'Jl. Telang Timur No. 3', 0.0015, 0.0058, 300000, '3x3', 8, 2, 0, 40000, 0, [...$std], 'active', false, 'Kost putri sederhana milik Bu Nur, hanya 3 menit jalan kaki dari gerbang UTM. Fasilitas seperlunya tetapi bersih dan penghuninya akrab seperti keluarga.', "Jam malam pukul 21.00\nTamu tidak boleh masuk kamar\nKamar mandi dibersihkan bergiliran", 2, 0],
            [$owner6, 'Kost Mahfud Gang Mawar', 'putra', 'Telang', 'Gg. Mawar No. 12, Telang', -0.0030, 0.0025, 320000, '3x3', 10, 4, 0, 60000, 0, ['parkir', 'mushola'], 'active', false, 'Kost putra murah di gang yang tenang dengan mushola di sebelah. Bisa berdua dengan teman sekamar. Belum ada Wi-Fi, tetapi sinyal seluler kuat dan warung internet dekat.', "Jam tenang 22.00\nWajib ikut menjaga kebersihan gang\nDilarang membawa minuman keras", 2, 0],
            [$owner7, 'Kost Aisyah Telang', 'putri', 'Telang', 'Jl. Telang Indah No. 18', -0.0025, -0.0015, 350000, '3x3.5', 14, 4, 100000, 0, 0, [...$std, 'km-dalam', 'meja', 'laundry', 'cctv'], 'active', true, 'Kost putri dengan kamar mandi dalam dan meja belajar. Penjaga kost ramah, lingkungan tenang, bisa dihuni berdua, harga di atas per orang.', "Jam malam pukul 22.00\nTamu hanya di ruang tamu\nJemuran di lantai atas", 2, 0],
            [$owner7, 'Kost Sakinah Telang', 'putri', 'Telang', 'Jl. Telang Indah No. 22', -0.0030, -0.0010, 300000, '3x3', 10, 1, 100000, 0, 0, [...$std, 'dapur', 'mushola', 'cctv'], 'active', true, 'Kost putri bernuansa islami dengan mushola dan dapur bersama yang bersih. Sisa 1 kamar, bisa dihuni berdua.', "Jam malam pukul 21.30\nBerpakaian sopan di area bersama\nTamu tidak boleh masuk kamar", 2, 0],
            [$owner7, 'Kost Barokah Telang', 'putra', 'Telang', 'Jl. Telang Tengah No. 7', 0.0008, 0.0048, 300000, '3x3', 12, 6, 100000, 0, 0, [...$std, 'dapur', 'parkir'], 'pending', false, 'Kost putra baru di Telang dengan dapur bersama dan parkir luas. Kamar bisa dihuni berdua.', "Jam tenang 22.30\nTamu maksimal pukul 21.00", 2, 0],
            [$owner8, 'Kost Zainal Dekat Gerbang', 'campur', 'Telang', 'Jl. Kampus Timur No. 1, Telang', 0.0005, 0.0020, 350000, '3x4', 15, 5, 150000, 0, 0, [...$std, 'dapur', 'kulkas', 'parkir', 'cctv'], 'active', true, 'Paling dekat dengan gerbang UTM, cukup 5 menit jalan kaki. Kamar luas bisa berdua, ada kulkas dan dapur bersama.', "Area putra dan putri terpisah\nTamu maksimal 21.00\nParkir motor wajib rapi", 2, 0],
            [$owner9, 'Kost Kamal Bahari', 'campur', 'Kamal', 'Jl. Bahari No. 5, Kamal', -0.0100, -0.0070, 300000, '3x3', 18, 6, 100000, 0, 0, [...$std, 'dapur', 'parkir'], 'active', true, 'Kost di Kamal dekat pelabuhan, sekitar 10 menit bermotor ke UTM. Harga bersahabat dan pemilik responsif. Bisa berdua, harga di atas per orang.', "Jam tenang 22.30\nTamu maksimal pukul 21.00", 2, 0],
        ];

        $listings = [];
        foreach ($rows as $i => [$owner, $name, $type, $city, $addr, $dlat, $dlng, $price, $size, $total, $avail, $dep, $elec, $water, $fs, $status, $verified, $desc, $rules, $occ, $extra]) {
            $c = $campus['utm'];
            $l = Listing::create([
                'user_id' => $owner->id, 'campus_id' => $c->id, 'name' => $name, 'description' => $desc, 'type' => $type,
                'address' => $addr, 'city' => $city, 'latitude' => $c->latitude + $dlat, 'longitude' => $c->longitude + $dlng,
                'price' => $price, 'room_size' => $size, 'max_occupants' => $occ, 'extra_person_fee' => $extra,
                'total_rooms' => $total, 'available_rooms' => $avail,
                'deposit' => $dep, 'electricity_fee' => $elec, 'water_fee' => $water, 'rules' => $rules,
                'other_costs' => $elec ? 'Listrik sesuai pemakaian / bulan.' : null,
                'status' => $status, 'is_verified' => $verified = ($verified || $status === 'active'), 'verified_at' => $verified ? now()->subDays(rand(5, 40)) : null,
            ]);
            $l->facilities()->sync(collect(array_unique($fs))->map(fn ($s) => $fac[$s]->id)->all());
            foreach (range(0, min(2, count($pool) - 1)) as $j) {
                $l->photos()->create(['path' => $pool[($i * 3 + $j) % count($pool)], 'sort' => $j]);
            }
            if ($status === 'active') {
                for ($d = 13; $d >= 0; $d--) {
                    $v = rand(6, 45) + ($owner->plan !== 'free' ? rand(5, 25) : 0);
                    ListingStat::create(['listing_id' => $l->id, 'date' => now()->subDays($d)->toDateString(), 'views' => $v, 'contact_clicks' => (int) round($v * rand(8, 22) / 100)]);
                }
            }
            $listings[$name] = $l;
        }

        // ---------- Booking, ulasan, favorit ----------
        $svc = app(BookingService::class);
        $book = function (User $u, Listing $l, string $status, string $method = 'qris', int $inDays = 14) use ($svc) {
            $q = $svc->quote($l->price);

            return Booking::create([
                'code' => 'KK-' . strtoupper(substr(md5($u->id . $l->id . $status), 0, 6)), 'user_id' => $u->id, 'listing_id' => $l->id,
                'check_in' => now()->addDays($inDays)->toDateString(), 'duration_months' => 6, 'monthly_price' => $l->price,
                'dp_amount' => $q['dp'], 'service_fee' => $q['fee'], 'total_amount' => $q['total'], 'commission_amount' => $q['commission'],
                'payment_method' => $method, 'payment_ref' => 'SEED-' . strtoupper(substr(md5($l->id . $u->id), 0, 8)), 'status' => $status,
                'expires_at' => $status === 'expired' ? now()->subDay() : now()->addHours(24),
                'paid_at' => in_array($status, ['paid', 'confirmed']) ? now()->subHours(2) : null,
                'responded_at' => in_array($status, ['confirmed', 'rejected']) ? now()->subHour() : null,
                'owner_note' => $status === 'rejected' ? 'Mohon maaf, kamar sudah terisi.' : null,
                'refund_amount' => in_array($status, ['rejected', 'cancelled']) ? $q['total'] : null,
                'refunded_at' => in_array($status, ['rejected', 'cancelled']) ? now()->subMinutes(30) : null,
            ]);
        };

        $review = function (User $u, string $listing, int $rating, string $text, int $daysAgo) use ($book, $listings) {
            $b = $book($u, $listings[$listing], 'confirmed', 'bca', -30);
            Review::unguarded(fn () => Review::create([
                'listing_id' => $listings[$listing]->id, 'user_id' => $u->id, 'booking_id' => $b->id, 'rating' => $rating, 'comment' => $text,
                'created_at' => now()->subDays($daysAgo), 'updated_at' => now()->subDays($daysAgo),
            ]));
        };

        // Ulasan: semua penulis adalah mahasiswa UTM yang pernah menghuni kost di sekitar kampus.
        $review($naya, 'Kost Melati Telang', 5, 'Kamarnya bersih dan ibu kostnya baik banget. Dekat kampus, jalan kaki 5 menit. Wi-Fi lancar buat kuliah online.', 40);
        $review($alya, 'Kost Melati Telang', 4, 'Aman dan tenang. Cuma jam malamnya agak ketat, tapi masuk akal untuk kost putri.', 33);
        $review($alya, 'Kost Anggrek Kamal', 4, 'Harganya murah, dapur bersamanya luas. Kadang antre kamar mandi pagi hari.', 28);
        $review($naya, 'Kost Edelweis Executive', 5, 'Fasilitas lengkap, AC dingin, water heater nyala. Worth it untuk harganya.', 21);
        $review($rizky, 'Kost Socah Asri', 4, 'Ke kampus sekitar 10 menit naik motor lewat jalan Socah–Kamal dan jarang macet. Banyak warung makan di sekitar. Kamar sesuai foto, parkir kadang penuh.', 18);
        $review($dewi, 'Kost Alun-alun Hijau', 5, 'Sejuk dan nyaman, pemilik responsif di WhatsApp. Cocok buat yang tidak masalah agak jauh dari kampus, tinggal naik motor atau angkot ke Telang.', 15);

        $review($fauzi, 'Pondok Hasan Putra', 4, 'Murah banget buat anak rantau. Aku sekamar berdua sama teman satu kelas Teknik Informatika, jadi per orang cuma Rp350 ribu. Kamar mandi di luar tapi bersih.', 26);
        $review($zaki, 'Kost Zainal Dekat Gerbang', 4, 'Paling dekat ke gerbang kampus, lima menit jalan kaki. Kulkas bersama enak buat nyimpen makanan dan parkir motor aman.', 12);
        $review($aisyah, 'Pondok Hasan Putri', 5, 'Aman, ada CCTV dan ibu kost tinggal di depan. Aku sekamar sama teman satu jurusan Agribisnis, lumayan hemat. Laundry dekat.', 24);
        $review($nurul, 'Pondok Hasan Putri', 4, 'Wi-Fi kadang lambat kalau malam tapi masih bisa buat ngerjain tugas. Cocok untuk mahasiswa baru yang budget-nya pas-pasan.', 9);
        $review($dimas, 'Kost Telang Hemat Campur', 3, 'Harganya paling murah di sekitar kampus, tapi karena campur kadang agak ramai malam hari. Dapur bersama lumayan luas. Kalau butuh tenang, mending cari yang khusus putra atau putri.', 20);
        $review($farhan, 'Kost Hasan Premium AC', 5, 'AC dingin, kamar mandi dalam, dan meja belajar bikin betah garap skripsi. Berdua tambah Rp200 ribu aja, cocok patungan sama teman.', 7);
        $review($laila, 'Kost Bu Nur Telang', 4, 'Murah dan Bu Nur ramah banget. Fasilitasnya seadanya (kasur, lemari, Wi-Fi) tapi bersih. Jalan kaki ke gerbang UTM cuma 3 menit.', 30);
        $review($hafidz, 'Kost Mahfud Gang Mawar', 4, 'Gangnya agak sempit buat motor tapi aman. Ada mushola, jadi enak buat jamaah subuh. Aku sekamar berdua sama teman SMA dari Sampang.', 17);
        $review($putri, 'Kost Aisyah Telang', 5, 'Kamar mandi dalam dan ada meja belajar. Penjaga kost ramah dan jam malamnya masuk akal. Worth it untuk Rp550 ribu.', 11);
        $review($eka, 'Griya Kamboja', 3, 'Murah meriah dan dekat warung serta fotokopi, tapi lokasinya agak masuk gang. Kamar mandi antre kalau pagi.', 35);
        $review($salsa, 'Kost Sakinah Telang', 5, 'Dapur bersamanya bersih dan mushola dekat kamar. Sisa kamar tinggal sedikit, jadi cepat-cepat booking kalau berminat.', 14);
        $review($rafi, 'Kost Kamal Pesisir Campur', 4, 'Area putra dan putri terpisah, dapur lengkap. Lima menit naik motor ke UTM lewat jalan Kamal. Listrik perlu dicek ulang sebelum deal.', 22);
        $review($putri, 'Kost Kamal Bahari', 4, 'Dekat pelabuhan jadi agak bising pagi hari, tapi harganya bersahabat dan pemilik sangat responsif. Ke kampus sekitar 10 menit naik motor.', 6);
        $review($fauzi, 'Kost Putra Mandiri', 5, 'Parkir luas dan ruang santainya enak buat kerja kelompok. Sayang selalu penuh, jadi harus booking jauh-jauh hari.', 45);
        $review($farhan, 'Kost Pak Budi Sederhana', 4, 'Pak Budi ramah dan cepat membalas chat. Kost sederhana tapi bersih, parkir motor aman.', 38);
        $review($zaki, 'Pondok Hasan Putra', 5, 'Sekamar berdua sama adik tingkat dari Sumenep, hemat banget. Listrik dibagi rata, jalan kaki ke kampus 7 menit.', 5);

        // Booking dengan berbagai status (tanpa ulasan)
        $book($naya, $listings['Kost Anggrek Kamal'], 'pending_payment', 'bca');
        $book($alya, $listings['Kost Edelweis Executive'], 'paid', 'gopay', 10);
        $book($rizky, $listings['Kost Putri Socah Residence'], 'cancelled');
        $book($dimas, $listings['Kost Hasan Premium AC'], 'paid', 'qris', 7);
        $book($salsa, $listings['Kost Aisyah Telang'], 'pending_payment', 'qris', 5);
        $book($rafi, $listings['Kost Zainal Dekat Gerbang'], 'confirmed', 'bri', -10);
        $book($nurul, $listings['Kost Bu Nur Telang'], 'confirmed', 'dana', 9);
        $book($laila, $listings['Kost Sakinah Telang'], 'cancelled', 'ovo', 20);
        $book($hafidz, $listings['Pondok Hasan Putra'], 'expired', 'qris');
        $book($eka, $listings['Kost Putri Socah Residence'], 'rejected', 'mandiri', 12);

        // Favorit
        $naya->favorites()->attach([$listings['Kost Putra Mandiri']->id, $listings['Kost Edelweis Executive']->id, $listings['Kost Melati Telang']->id]);
        $dewi->favorites()->attach([$listings['Kost Kamal Pesisir Campur']->id]);
        $fauzi->favorites()->attach([$listings['Kost Hasan Premium AC']->id, $listings['Pondok Hasan Putra']->id]);
        $salsa->favorites()->attach([$listings['Kost Aisyah Telang']->id, $listings['Kost Sakinah Telang']->id, $listings['Kost Edelweis Executive']->id]);
        $dimas->favorites()->attach([$listings['Kost Telang Hemat Campur']->id, $listings['Kost Zainal Dekat Gerbang']->id]);
        $nurul->favorites()->attach([$listings['Kost Bu Nur Telang']->id, $listings['Pondok Hasan Putri']->id]);
        $rafi->favorites()->attach([$listings['Kost Pak Budi Sederhana']->id, $listings['Kost Kamal Bahari']->id]);

        // Pencairan dana: tiap booking terkonfirmasi dijadwalkan cair H+1 setelah check-in.
        // Yang check-in-nya sudah lama contohnya sudah dicairkan, yang baru lewat tanggalnya "siap dicairkan", sisanya "terjadwal".
        foreach (Booking::where('status', 'confirmed')->get() as $confirmed) {
            $payout = $svc->schedulePayout($confirmed);
            if ($confirmed->check_in->lt(now()->subDays(20))) {
                $payout->update(['status' => 'paid', 'paid_at' => now()->subDays(18), 'reference' => 'TRF-' . strtoupper(substr(md5((string) $payout->id), 0, 8))]);
            }
        }

        // E-voucher: booking yang tanggal check-in-nya sudah lewat contohnya sudah diverifikasi pemilik.
        foreach (Booking::where('status', 'confirmed')->get() as $confirmed) {
            if ($confirmed->check_in->lt(now()->subDay())) {
                $confirmed->update(['checked_in_at' => $confirmed->check_in->copy()->setTime(10, 0)]);
            }
        }

        // Rekening pencairan pemilik (owner9 sengaja dikosongkan untuk contoh peringatan).
        $banks = [['BCA', '8830123401'], ['BRI', '0231010023456'], ['Mandiri', '1430009876543'], ['BNI', '0567891234'], ['Dana', '081234567805'], ['BCA', '8830987612'], ['BRI', '0231010099887'], ['Mandiri', '1430001122334']];
        foreach (User::where('role', 'owner')->where('email', '!=', 'owner9@kostkita.test')->orderBy('id')->get() as $i => $o) {
            [$bank, $no] = $banks[$i % count($banks)];
            $o->update(['bank_name' => $bank, 'bank_account_number' => $no, 'bank_account_name' => strtoupper(preg_replace('/^(Bu|Pak)\s+/', '', $o->name))]);
        }

        // Chat contoh sebelum booking
        $chat = function ($listing, $student, array $lines) use ($listings) {
            $l = $listings[$listing];
            foreach ($lines as $k => [$who, $text]) {
                \App\Models\Message::create([
                    'listing_id' => $l->id, 'student_id' => $student->id,
                    'sender_id' => $who === 's' ? $student->id : $l->user_id, 'body' => $text,
                    'read_at' => now()->subMinutes(30), 'created_at' => now()->subHours(3)->addMinutes($k * 7),
                ]);
            }
        };
        $chat('Kost Melati Telang', $naya, [
            ['s', 'Halo Bu, kamar yang AC masih kosong? Jarak ke kampus berapa menit ya?'],
            ['o', 'Halo Naya, masih ada 3 kamar. Jalan kaki sekitar 8 menit ke gerbang UTM.'],
            ['s', 'Boleh survei dulu hari Sabtu?'],
            ['o', 'Boleh, Sabtu pagi bisa. Kalau cocok langsung booking lewat aplikasi ya.'],
        ]);

        // Laporan (yang pertama harus tetap laporan Dewi)
        Report::create([
            'user_id' => $dewi->id, 'listing_id' => $listings['Kost Kamal Pesisir Campur']->id, 'reason' => 'harga_berbeda',
            'detail' => 'Di iklan tertulis sudah termasuk listrik, tapi saat survei diminta tambahan biaya listrik bulanan.',
        ]);
        Report::create([
            'user_id' => $zaki->id, 'listing_id' => $listings['Kost Telang Hemat Campur']->id, 'reason' => 'foto_menyesatkan',
            'detail' => 'Foto kamar di iklan terlihat lebih luas dari kenyataan saat saya survei langsung ke lokasi.',
        ]);
        // Contoh komplain yang belum ditangani lebih dari 24 jam (muncul sebagai "Terlambat" di panel admin)
        Report::where('user_id', $zaki->id)->update(['created_at' => now()->subHours(30)]);
        Report::create([
            'user_id' => $putri->id, 'listing_id' => $listings['Kost Kamal Bahari']->id, 'reason' => 'info_tidak_sesuai',
            'detail' => 'Jarak ke kampus tertulis 5 menit, kenyataannya sekitar 10 menit naik motor.',
            'status' => 'dismissed', 'admin_note' => 'Sudah dicek: selisih waktu tempuh wajar dan deskripsi sudah diperbarui pemilik.',
        ]);
        Report::create([
            'user_id' => $hafidz->id, 'listing_id' => $listings['Kost Bu Nur Telang']->id, 'reason' => 'lainnya',
            'detail' => 'Nomor WhatsApp pemilik awalnya salah ketik, sekarang sudah benar. Mohon dicek ulang datanya.',
            'status' => 'resolved', 'admin_note' => 'Nomor sudah diperbaiki oleh pemilik.',
        ]);

        // ---------- Notifikasi contoh ----------
        $naya->notify(new GeneralNotice('Selamat datang di KostKita 👋', 'Simpan kost favoritmu dan bandingkan hingga 3 kost sekaligus.', route('listings.index'), 'lav'));
        $salsa->notify(new GeneralNotice('Selesaikan pembayaran DP', 'Booking Kost Aisyah Telang menunggu pembayaran dalam 24 jam.', route('bookings.index'), 'butter'));
        $dimas->notify(new GeneralNotice('Pembayaran diterima', 'DP Kost Hasan Premium AC sudah diterima. Menunggu konfirmasi pemilik.', route('bookings.index'), 'mint'));
        $rafi->notify(new GeneralNotice('Booking dikonfirmasi', 'Kost Zainal Dekat Gerbang mengonfirmasi bookingmu. Tunjukkan e-voucher saat check-in.', route('bookings.index'), 'mint'));
        $eka->notify(new GeneralNotice('Booking ditolak pemilik', 'Kamar di Kost Putri Socah Residence sudah terisi. DP dikembalikan penuh.', route('bookings.index'), 'rose'));
        $owner1->notify(new GeneralNotice('Booking baru dibayar', 'Alya Sabrina membayar DP untuk Kost Edelweis Executive. Segera konfirmasi.', route('owner.bookings.index'), 'sky'));
        $owner4->notify(new GeneralNotice('Booking baru dibayar', 'Dimas Aji Saputra membayar DP untuk Kost Hasan Premium AC. Segera konfirmasi.', route('owner.bookings.index'), 'sky'));
        $owner7->notify(new GeneralNotice('Paket Premium segera berakhir', 'Paket Premium kamu berakhir dalam 8 hari. Perpanjang agar statistik dan posisi unggulan tetap aktif.', route('owner.plans'), 'butter'));
        $admin->notify(new GeneralNotice('Listing baru menunggu verifikasi', 'Bu Ratna Dewi mengunggah "Kost Baru Kamal Putra".', route('admin.listings.index', ['status' => 'pending']), 'butter'));
        $admin->notify(new GeneralNotice('Listing baru menunggu verifikasi', 'Bu Siti Maimunah mengunggah "Kost Barokah Telang".', route('admin.listings.index', ['status' => 'pending']), 'butter'));
        $admin->notify(new GeneralNotice('Laporan baru masuk', 'Ahmad Zaki Mubarok melaporkan "Kost Telang Hemat Campur".', route('admin.reports.index'), 'rose'));
    }
}
