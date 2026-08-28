<?php

namespace Database\Seeders;

use App\Models\Album;
use App\Models\Alumni;
use App\Models\Angkatan;
use App\Models\Artikel;
use App\Models\Content;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Kelas;
use App\Models\PengurusAlumni;
use App\Models\PrestasiAlumni;
use App\Models\Testimony;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Disable foreign key checks to allow clean seeding
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Testimony::truncate();
        PrestasiAlumni::truncate();
        PengurusAlumni::truncate();
        Gallery::truncate();
        Album::truncate();
        Artikel::truncate();
        Event::truncate();
        Content::truncate();
        Alumni::truncate();
        Kelas::truncate();
        Angkatan::truncate();
        User::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 1. ANGKATAN
        $angkatanData = [
            ['tahun_angkatan' => 2020, 'nama_angkatan' => 'Angkatan 2020 (Adhyasta)'],
            ['tahun_angkatan' => 2021, 'nama_angkatan' => 'Angkatan 2021 (Arunika)'],
            ['tahun_angkatan' => 2022, 'nama_angkatan' => 'Angkatan 2022 (Bratasena)'],
            ['tahun_angkatan' => 2023, 'nama_angkatan' => 'Angkatan 2023 (Cakrawala)'],
            ['tahun_angkatan' => 2024, 'nama_angkatan' => 'Angkatan 2024 (Danadyaksa)'],
        ];
        $angkatanIds = [];
        foreach ($angkatanData as $ang) {
            $created = Angkatan::create($ang);
            $angkatanIds[] = $created->id;
        }

        // 2. KELAS
        $kelasNames = [
            'XII RPL 1 (Rekayasa Perangkat Lunak)',
            'XII RPL 2 (Rekayasa Perangkat Lunak)',
            'XII TKJ 1 (Teknik Komputer Jaringan)',
            'XII TKJ 2 (Teknik Komputer Jaringan)',
            'XII DMM (Desain Multimedia)',
        ];
        $kelasIds = [];
        foreach ($angkatanIds as $angId) {
            foreach ($kelasNames as $kName) {
                $created = Kelas::create([
                    'angkatan_id' => $angId,
                    'nama_kelas' => $kName,
                ]);
                $kelasIds[] = $created->id;
            }
        }

        // 3. USERS
        $adminUser = User::create([
            'username' => 'admin_alumni',
            'email' => 'admin@alumni.sch.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $modUser = User::create([
            'username' => 'moderator',
            'email' => 'moderator@alumni.sch.id',
            'password' => Hash::make('password123'),
            'role' => 'moderator',
        ]);

        $alumniUsers = [];
        $samplePeople = [
            ['username' => 'rizky_pratama', 'email' => 'rizky.pratama@example.com', 'name' => 'Rizky Pratama, S.Kom', 'gender' => 'L', 'job' => 'Senior Frontend Engineer at Tokopedia', 'phone' => '081234567890', 'address' => 'Jl. Sudirman No. 45, Jakarta Selatan'],
            ['username' => 'anisa_rahma', 'email' => 'anisa.rahma@example.com', 'name' => 'Anisa Rahmawati, S.Ds', 'gender' => 'P', 'job' => 'Lead UI/UX Designer at GoTo', 'phone' => '081298765432', 'address' => 'Jl. Dago No. 112, Bandung'],
            ['username' => 'budi_santoso', 'email' => 'budi.santoso@example.com', 'name' => 'Budi Santoso, M.T', 'gender' => 'L', 'job' => 'Cloud Infrastructure Architect at AWS Indonesia', 'phone' => '081377889900', 'address' => 'Jl. Diponegoro No. 88, Surabaya'],
            ['username' => 'citra_lestari', 'email' => 'citra.lestari@example.com', 'name' => 'Citra Dewi Lestari', 'gender' => 'P', 'job' => 'Product Manager at Traveloka', 'phone' => '081566778899', 'address' => 'Jl. Malioboro No. 23, Yogyakarta'],
            ['username' => 'dimas_anggoro', 'email' => 'dimas.anggoro@example.com', 'name' => 'Dimas Anggoro Putra', 'gender' => 'L', 'job' => 'Founder & CEO di Digikarya Solusi', 'phone' => '081622334455', 'address' => 'Jl. Gatot Subroto No. 67, Jakarta Pusat'],
            ['username' => 'eka_nurul', 'email' => 'eka.nurul@example.com', 'name' => 'Eka Nurul Hidayah, S.Tr.Kom', 'gender' => 'P', 'job' => 'Cyber Security Analyst at BSSN', 'phone' => '081733445566', 'address' => 'Jl. Gajah Mada No. 15, Semarang'],
            ['username' => 'fajar_nugroho', 'email' => 'fajar.nugroho@example.com', 'name' => 'Fajar Nugroho', 'gender' => 'L', 'job' => 'Fullstack Developer at Bukalapak', 'phone' => '081844556677', 'address' => 'Jl. Pahlawan No. 90, Malang'],
            ['username' => 'gita_savira', 'email' => 'gita.savira@example.com', 'name' => 'Gita Savira Maharani', 'gender' => 'P', 'job' => 'Data Scientist at Bank Mandiri', 'phone' => '081955667788', 'address' => 'Jl. Pemuda No. 42, Medan'],
            ['username' => 'hendra_wijaya', 'email' => 'hendra.wijaya@example.com', 'name' => 'Hendra Wijaya, S.T', 'gender' => 'L', 'job' => 'DevOps Specialist at Telkomsel', 'phone' => '082166778899', 'address' => 'Jl. R.E. Martadinata No. 71, Bandung'],
            ['username' => 'indah_permata', 'email' => 'indah.permata@example.com', 'name' => 'Indah Permata Sari', 'gender' => 'P', 'job' => 'Digital Marketing Lead at Shopee', 'phone' => '082277889900', 'address' => 'Jl. Asia Afrika No. 19, Bandung'],
            ['username' => 'joko_prasetyo', 'email' => 'joko.prasetyo@example.com', 'name' => 'Joko Prasetyo', 'gender' => 'L', 'job' => 'Mobile App Developer (Flutter/iOS)', 'phone' => '082388990011', 'address' => 'Jl. Kusumanegara No. 54, Yogyakarta'],
            ['username' => 'kurnia_sari', 'email' => 'kurnia.sari@example.com', 'name' => 'Kurnia Sari Putri', 'gender' => 'P', 'job' => 'Human Resource Business Partner', 'phone' => '083199001122', 'address' => 'Jl. Rasuna Said Kav. 5, Jakarta Selatan'],
            ['username' => 'lucky_aditya', 'email' => 'lucky.aditya@example.com', 'name' => 'Lucky Aditya Firmansyah', 'gender' => 'L', 'job' => 'Machine Learning Engineer', 'phone' => '083811223344', 'address' => 'Jl. Veteran No. 33, Malang'],
            ['username' => 'maya_anggraini', 'email' => 'maya.anggraini@example.com', 'name' => 'Maya Anggraini, S.Kom', 'gender' => 'P', 'job' => 'Quality Assurance Lead', 'phone' => '085222334455', 'address' => 'Jl. Brigjen Katamso No. 10, Solo'],
            ['username' => 'naufal_hadi', 'email' => 'naufal.hadi@example.com', 'name' => 'Naufal Hadi Alamsyah', 'gender' => 'L', 'job' => 'Network Security Engineer', 'phone' => '085733445566', 'address' => 'Jl. Juanda No. 8, Depok'],
        ];

        // 4. ALUMNI
        $createdAlumni = [];
        $avatarSeed = 101;
        foreach ($samplePeople as $idx => $p) {
            $user = User::create([
                'username' => $p['username'],
                'email' => $p['email'],
                'password' => Hash::make('password123'),
                'role' => 'user',
            ]);
            $alumniUsers[] = $user;

            $angId = $angkatanIds[$idx % count($angkatanIds)];
            $kId = $kelasIds[$idx % count($kelasIds)];
            $nisn = '00' . (58000000 + $idx * 137);
            $avatarUrl = "https://i.pravatar.cc/300?img=" . (($idx % 50) + 1);

            $alumni = Alumni::create([
                'user_id' => $user->id,
                'angkatan_id' => $angId,
                'kelas_id' => $kId,
                'nisn' => $nisn,
                'nama_lengkap' => $p['name'],
                'jenis_kelamin' => $p['gender'],
                'telepon' => $p['phone'],
                'alamat' => $p['address'],
                'pekerjaan_saat_ini' => $p['job'],
                'foto_profil' => $avatarUrl,
            ]);
            $createdAlumni[] = $alumni;
        }

        // 5. ALBUMS
        $albumsData = [
            [
                'nama_album' => 'Reuni Akbar & Silaturahmi Lintas Angkatan 2024',
                'deskripsi' => 'Dokumentasi kegiatan temu kangen seluruh alumni angkatan 2020 hingga 2024 bertempat di Grand Ballroom Hotel.',
                'cover_image' => 'https://images.unsplash.com/photo-1511578314322-379afb476865?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'nama_album' => 'Alumni Career Day & Mentoring Session 2023',
                'deskripsi' => 'Sesi sharing industri teknologi, karir, dan bimbingan persiapan kerja oleh alumni kepada siswa tingkat akhir.',
                'cover_image' => 'https://images.unsplash.com/photo-1528605248644-14dd04022da1?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'nama_album' => 'Bakti Sosial & Santunan Anak Yatim',
                'deskripsi' => 'Aksi nyata kepedulian ikatan alumni dalam menyalurkan bantuan sembako dan beasiswa santunan.',
                'cover_image' => 'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'nama_album' => 'Turnamen Futsal & Olahraga Alumni Cup',
                'deskripsi' => 'Keseruan kompetisi olahraga antar angkatan guna mempererat tali persaudaraan dan kekeluargaan.',
                'cover_image' => 'https://images.unsplash.com/photo-1574629810360-7efbbe195018?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'nama_album' => 'Workshop & Tech Talk: AI in 2024',
                'deskripsi' => 'Bedah tuntas pemanfaatan Artificial Intelligence dalam industri modern bersama para praktisi alumni.',
                'cover_image' => 'https://images.unsplash.com/photo-1531482615713-2afd69097998?w=800&auto=format&fit=crop&q=80',
            ],
        ];

        $createdAlbums = [];
        foreach ($albumsData as $idx => $alb) {
            $alb['user_id'] = $alumniUsers[$idx % count($alumniUsers)]->id;
            $createdAlbums[] = Album::create($alb);
        }

        // 6. GALLERIES
        $galleriesPhotos = [
            ['url' => 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?w=800&auto=format&fit=crop&q=80', 'cap' => 'Sesi foto bersama seluruh panitia dan peserta reuni akbar di panggung utama.'],
            ['url' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800&auto=format&fit=crop&q=80', 'cap' => 'Sambutan hangat dari Ketua Ikatan Alumni membuka rangkaian acara.'],
            ['url' => 'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=800&auto=format&fit=crop&q=80', 'cap' => 'Suasana santap malam bersama dan ramah tamah antar angkatan.'],
            ['url' => 'https://images.unsplash.com/photo-1524178232363-1fb2b075b655?w=800&auto=format&fit=crop&q=80', 'cap' => 'Pemateri menjelaskan tren karir Software Engineering di era modern.'],
            ['url' => 'https://images.unsplash.com/photo-1515187029135-18ee286d815b?w=800&auto=format&fit=crop&q=80', 'cap' => 'Sesi tanya jawab interaktif antara alumni dan adik-adik kelas.'],
            ['url' => 'https://images.unsplash.com/photo-1593113598332-cd288d649433?w=800&auto=format&fit=crop&q=80', 'cap' => 'Penyerahan simbolis paket bantuan sembako dan dana pendidikan.'],
            ['url' => 'https://images.unsplash.com/photo-1509099836639-18ba1795216d?w=800&auto=format&fit=crop&q=80', 'cap' => 'Senyum bahagia adik-adik penerima santunan beasiswa alumni.'],
            ['url' => 'https://images.unsplash.com/photo-1529900748604-07564a03e7a6?w=800&auto=format&fit=crop&q=80', 'cap' => 'Pertandingan seru final Futsal Alumni Cup antar angkatan 2021 vs 2022.'],
            ['url' => 'https://images.unsplash.com/photo-1517649763962-0c623266ddc0?w=800&auto=format&fit=crop&q=80', 'cap' => 'Penyerahan piala bergilir kepada tim juara turnamen alumni.'],
            ['url' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800&auto=format&fit=crop&q=80', 'cap' => 'Live coding demonstration dan implementasi Generative AI.'],
        ];

        foreach ($galleriesPhotos as $idx => $g) {
            $album = $createdAlbums[$idx % count($createdAlbums)];
            Gallery::create([
                'album_id' => $album->id,
                'file_url' => $g['url'],
                'caption' => $g['cap'],
            ]);
        }

        // 7. ARTIKELS
        $artikelsData = [
            [
                'judul' => 'Tips Menembus Karir Tech di Perusahaan Unicorn untuk Fresh Graduate',
                'konten' => '<p>Industri teknologi terus berkembang dengan sangat dinamis. Bagi para lulusan baru, mempersiapkan diri dengan portofolio proyek riil, pemahaman algoritma dasar, serta keterampilan komunikasi tim adalah kunci utama untuk lolos seleksi.</p><p>Berikut adalah 5 langkah strategis yang bisa Anda terapkan mulai dari sekarang...</p>',
                'gambar_utama' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=800&auto=format&fit=crop&q=80',
                'status' => 'published',
            ],
            [
                'judul' => 'Kisah Inspiratif: Membangun Startup Digital dari Garasi Rumah',
                'konten' => '<p>Dimas Anggoro Putra, alumni angkatan 2021 menceritakan perjalanannya merintis startup software house yang kini telah melayani puluhan klien enterprise di Asia Tenggara.</p><p>Kunci utamanya adalah konsistensi, integritas dalam pengerjaan, dan terus belajar adaptif terhadap teknologi baru.</p>',
                'gambar_utama' => 'https://images.unsplash.com/photo-1556761175-5973dc0f32e7?w=800&auto=format&fit=crop&q=80',
                'status' => 'published',
            ],
            [
                'judul' => 'Program Beasiswa Dana Abadi Ikatan Alumni Resmi Diluncurkan',
                'konten' => '<p>Pengurus Ikatan Alumni dengan bangga mengumumkan program beasiswa pendidikan untuk siswa berprestasi yang membutuhkan dukungan finansial. Pendaftaran dibuka hingga akhir bulan ini.</p>',
                'gambar_utama' => 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?w=800&auto=format&fit=crop&q=80',
                'status' => 'published',
            ],
            [
                'judul' => 'Pentingnya Membangun Jejaring Profesional Sejak Masa Sekolah',
                'konten' => '<p>Jejaring atau networking bukan hanya sekedar bertukar kartu nama, melainkan membangun relasi saling mendukung. Ikatan alumni hadir sebagai jembatan sinergi tanpa batas.</p>',
                'gambar_utama' => 'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?w=800&auto=format&fit=crop&q=80',
                'status' => 'published',
            ],
            [
                'judul' => 'Draft Rencana Kerja & Anggaran Tahunan Ikatan Alumni 2025',
                'konten' => '<p>Dokumen internal mengenai proyeksi kegiatan bakti sosial, seminar berkala, serta digitalisasi database alumni secara terpusat.</p>',
                'gambar_utama' => 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=800&auto=format&fit=crop&q=80',
                'status' => 'draft',
            ],
        ];

        foreach ($artikelsData as $idx => $art) {
            Artikel::create([
                'user_id' => $adminUser->id,
                'judul' => $art['judul'],
                'slug' => Str::slug($art['judul']) . '-' . rand(100, 999),
                'konten' => $art['konten'],
                'gambar_utama' => $art['gambar_utama'],
                'status' => $art['status'],
            ]);
        }

        // 8. CONTENTS
        $contentsData = [
            [
                'key_identifier' => 'hero_section',
                'judul' => 'Sinergi, Inspirasi, dan Kolaborasi Alumni Tanpa Batas',
                'isi' => 'Selamat datang di Portal Resmi Ikatan Alumni. Wadah silaturahmi, pertukaran peluang karir, dan wadah kontribusi nyata untuk almamater tercinta.',
                'gambar' => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'key_identifier' => 'about_us',
                'judul' => 'Tentang Ikatan Alumni',
                'isi' => 'Ikatan Alumni didirikan sebagai sarana komunikasi berkelanjutan bagi ribuan alumni di seluruh penjuru dunia. Kami berkomitmen untuk terus mendukung pengembangan potensi setiap alumni.',
                'gambar' => 'https://images.unsplash.com/photo-1521737711867-e3b97375f902?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'key_identifier' => 'visi_misi',
                'judul' => 'Visi & Misi Organisasi',
                'isi' => 'Visi: Menjadi ikatan alumni yang solid, inovatif, dan berdaya saing global. Misi: Menyelenggarakan program pengabdian, memperluas jejaring profesional, dan memberikan manfaat bagi kemajuan almamater.',
                'gambar' => 'https://images.unsplash.com/photo-1497366216548-37526070297c?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'key_identifier' => 'contact_info',
                'judul' => 'Hubungi Sekretariat Alumni',
                'isi' => 'Alamat: Gedung Alumni Center Lt. 2 | Email: sekretariat@alumni.sch.id | Hotline: (021) 7890-1234 | Jam Layanan: Senin - Jumat (08.00 - 16.00 WIB)',
                'gambar' => 'https://images.unsplash.com/photo-1423666639041-f56000c27a9a?w=800&auto=format&fit=crop&q=80',
            ],
        ];

        foreach ($contentsData as $c) {
            Content::create($c);
        }

        // 9. EVENTS
        $eventsData = [
            [
                'nama_event' => 'Reuni Perak 25 Tahun & Grand Gala Dinner',
                'deskripsi' => 'Malam penganugerahan alumni berprestasi dan konser musik silaturahmi akbar.',
                'tanggal_mulai' => now()->addDays(15)->setHour(18)->setMinute(0),
                'tanggal_selesai' => now()->addDays(15)->setHour(22)->setMinute(30),
                'lokasi' => 'Auditorium Utama Grand City Hall',
                'banner_image' => 'https://images.unsplash.com/photo-1511578314322-379afb476865?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'nama_event' => 'National Alumni Hackathon 2024',
                'deskripsi' => 'Ajang kompetisi inovasi perangkat lunak dan solusi AI bertema Smart Green Technology.',
                'tanggal_mulai' => now()->addDays(30)->setHour(9)->setMinute(0),
                'tanggal_selesai' => now()->addDays(32)->setHour(17)->setMinute(0),
                'lokasi' => 'Hybrid (Zoom & Digital Innovation Hub)',
                'banner_image' => 'https://images.unsplash.com/photo-1504384308090-c894fdcc538d?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'nama_event' => 'Donor Darah & Pemeriksaan Kesehatan Gratis',
                'deskripsi' => 'Bekerja sama dengan PMI untuk menyalurkan kepedulian kesehatan bagi masyarakat umum.',
                'tanggal_mulai' => now()->addDays(7)->setHour(8)->setMinute(0),
                'tanggal_selesai' => now()->addDays(7)->setHour(14)->setMinute(0),
                'lokasi' => 'Klinik Pratama Almamater',
                'banner_image' => 'https://images.unsplash.com/photo-1615461066841-6116e61058f4?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'nama_event' => 'Webinar: Strategi Menembus Beasiswa Luar Negeri',
                'deskripsi' => 'Diskusi santai dan tips lolos beasiswa Chevening, LPDP, dan Erasmus bersama awardee alumni.',
                'tanggal_mulai' => now()->subDays(10)->setHour(19)->setMinute(0),
                'tanggal_selesai' => now()->subDays(10)->setHour(21)->setMinute(0),
                'lokasi' => 'Live Streaming YouTube & Zoom',
                'banner_image' => 'https://images.unsplash.com/photo-1524178232363-1fb2b075b655?w=800&auto=format&fit=crop&q=80',
            ],
        ];

        foreach ($eventsData as $idx => $ev) {
            $ev['user_id'] = $adminUser->id;
            Event::create($ev);
        }

        // 10. PENGURUS ALUMNI
        $pengurusData = [
            ['jabatan' => 'Ketua Umum Ikatan Alumni', 'mulai' => '2023-01-01', 'selesai' => '2026-12-31'],
            ['jabatan' => 'Wakil Ketua Umum', 'mulai' => '2023-01-01', 'selesai' => '2026-12-31'],
            ['jabatan' => 'Sekretaris Jenderal', 'mulai' => '2023-01-01', 'selesai' => '2026-12-31'],
            ['jabatan' => 'Bendahara Umum', 'mulai' => '2023-01-01', 'selesai' => '2026-12-31'],
            ['jabatan' => 'Koordinator Divisi Hubungan Masyarakat', 'mulai' => '2023-01-01', 'selesai' => '2026-12-31'],
            ['jabatan' => 'Koordinator Divisi Karir & Pengembangan', 'mulai' => '2023-01-01', 'selesai' => '2026-12-31'],
            ['jabatan' => 'Koordinator Divisi Sosial & Pengabdian', 'mulai' => '2023-01-01', 'selesai' => '2026-12-31'],
        ];

        foreach ($pengurusData as $idx => $peng) {
            if (isset($createdAlumni[$idx])) {
                PengurusAlumni::create([
                    'alumni_id' => $createdAlumni[$idx]->id,
                    'jabatan' => $peng['jabatan'],
                    'periode_mulai' => $peng['mulai'],
                    'periode_selesai' => $peng['selesai'],
                ]);
            }
        }

        // 11. PRESTASI ALUMNI
        $prestasiData = [
            [
                'nama_prestasi' => 'Juara 1 National Tech Startup Hackathon 2023',
                'tingkat' => 'Nasional',
                'tahun' => 2023,
                'deskripsi' => 'Berhasil memenangkan penghargaan utama untuk inovasi platform logistik berbasis AI.',
                'sertifikat' => 'https://images.unsplash.com/photo-1567427017947-545c5f8d16ad?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'nama_prestasi' => 'Awardee LPDP Magister Ilmu Komputer ke NUS Singapore',
                'tingkat' => 'Internasional',
                'tahun' => 2022,
                'deskripsi' => 'Mendapatkan beasiswa penuh untuk melanjutkan riset di National University of Singapore.',
                'sertifikat' => 'https://images.unsplash.com/photo-1567427017947-545c5f8d16ad?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'nama_prestasi' => 'Top 10 Finalist Google Developer Student Club Solution Challenge',
                'tingkat' => 'Internasional',
                'tahun' => 2024,
                'deskripsi' => 'Mewakili Indonesia dalam kompetisi solusi digital berkelanjutan tingkat dunia.',
                'sertifikat' => 'https://images.unsplash.com/photo-1567427017947-545c5f8d16ad?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'nama_prestasi' => 'Juara 2 Desain UI/UX Tingkat Nasional Kompas Digital',
                'tingkat' => 'Nasional',
                'tahun' => 2023,
                'deskripsi' => 'Inovasi antarmuka aplikasi perbankan inklusif bagi penyandang disabilitas.',
                'sertifikat' => 'https://images.unsplash.com/photo-1567427017947-545c5f8d16ad?w=800&auto=format&fit=crop&q=80',
            ],
            [
                'nama_prestasi' => 'Medali Emas Lomba Keterampilan Siswa (LKS) Web Technologies',
                'tingkat' => 'Provinsi',
                'tahun' => 2021,
                'deskripsi' => 'Meraih skor sempurna dalam arsitektur backend dan responsive web frontend.',
                'sertifikat' => 'https://images.unsplash.com/photo-1567427017947-545c5f8d16ad?w=800&auto=format&fit=crop&q=80',
            ],
        ];

        foreach ($prestasiData as $idx => $prest) {
            $targetAlumni = $createdAlumni[$idx % count($createdAlumni)];
            PrestasiAlumni::create([
                'alumni_id' => $targetAlumni->id,
                'nama_prestasi' => $prest['nama_prestasi'],
                'tingkat' => $prest['tingkat'],
                'tahun_perolehan' => $prest['tahun'],
                'deskripsi' => $prest['deskripsi'],
                'sertifikat_url' => $prest['sertifikat'],
            ]);
        }

        // 12. TESTIMONIES
        $testimoniesData = [
            [
                'pesan' => 'Sekolah ini tidak hanya membekali keahlian teknis pemrograman, tapi juga membentuk mentalitas pantang menyerah dalam menghadapi tantangan industri.',
                'status' => 'approved',
            ],
            [
                'pesan' => 'Jejaring alumni yang solid sangat membantu saya ketika mencari bimbingan karir dan kesempatan magang pertama di industri kreatif.',
                'status' => 'approved',
            ],
            [
                'pesan' => 'Guru dan fasilitas laboratorium komputer yang lengkap menjadi fondasi utama kesuksesan saya melanjutkan kuliah di bidang Teknik Informatika.',
                'status' => 'approved',
            ],
            [
                'pesan' => 'Banyak kenangan indah dan ilmu bermanfaat yang hingga kini selalu saya terapkan di tempat kerja.',
                'status' => 'approved',
            ],
            [
                'pesan' => 'Saran saya, adakan lebih banyak lagi sesi mentoring langsung dengan para alumni senior setiap bulannya.',
                'status' => 'pending',
            ],
            [
                'pesan' => 'Bangga menjadi bagian dari keluarga besar ikatan alumni ini!',
                'status' => 'approved',
            ],
        ];

        foreach ($testimoniesData as $idx => $testi) {
            $targetAlumni = $createdAlumni[($idx + 2) % count($createdAlumni)];
            Testimony::create([
                'alumni_id' => $targetAlumni->id,
                'pesan' => $testi['pesan'],
                'status' => $testi['status'],
            ]);
        }
    }
}
