<?php

namespace Database\Seeders;

use App\Models\Athlete;
use App\Models\Event;
use App\Models\LiveMatch;
use App\Models\NewsArticle;
use App\Models\Registration;
use App\Models\VarLog;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $this->seedAll();
            \Illuminate\Support\Facades\DB::commit();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            throw $e;
        }
    }

    private function seedAll(): void
    {
        // 1. Events — Kejurnas 3 Merpati Putih 2026 (Selesai · Rekap Medali Resmi 6 PDF) + Upcoming Events
        $kejurnas3RekapPath = database_path('seeders/kejurnas_3_mp_2026_results.json');
        $kejurnas3Rekap = file_exists($kejurnas3RekapPath)
            ? json_decode(file_get_contents($kejurnas3RekapPath), true)
            : null;

        $events = [
            [
                'slug' => 'kejurnas-3-merpati-putih-2026',
                'title' => 'KEJURNAS 3 ANTAR PELAJAR & MAHASISWA PPS BETAKO MERPATI PUTIH 2026',
                'organizer' => 'Pengurus Pusat PPS Betako Merpati Putih & Pengda Jawa Barat',
                'level' => 'Nasional · Pelajar & Mahasiswa',
                'status' => 'finished',
                'status_label' => 'Selesai',
                'date_display' => '11 – 13 Desember 2026',
                'reg_deadline' => '2026-12-10 08:00:00',
                'reg_deadline_display' => '5 Desember 2026',
                'tm_date' => '9 Desember 2026',
                'venue' => 'Bandung Arena — Jl. Cikutra No. 278, Kota Bandung, Jawa Barat',
                'city' => 'Bandung',
                'athletes_count' => 1500,
                'contingents_count' => 59,
                'arenas' => 4,
                'rules' => 'Digital Scoring & VAR 818project',
                'fee_tanding' => 300000,
                'fee_seni' => 350000,
                'fee_kontingen' => 0,
                'bank_name' => 'BRI Virtual Account',
                'bank_acc' => '146030200009',
                'bank_holder' => 'PENDAFTARAN KEJURNAS 3 – 2026',
                'poster_accent' => 'linear-gradient(135deg, #1e3a8a 0%, #0f172a 55%, #b45309 100%)',
                'excerpt' => 'Kejuaraan Nasional 3 Antar Pelajar & Mahasiswa PPS Betako Merpati Putih 2026 di GOR Bandung Arena (11 – 13 Desember 2026). Juara Umum 1 Grand Champions: Cabang Cirebon (20 Emas, 13 Perak, 11 Perunggu).',
                'description' => 'Kejuaraan Nasional 3 Antar Pelajar dan Mahasiswa PPS Betako Merpati Putih Tahun 2026 telah resmi selesai diselenggarakan oleh Pengurus Pusat PPS Betako Merpati Putih & Pengda Jawa Barat di GOR Bandung Arena, Kota Bandung pada 11 – 13 Desember 2026 meliputi 14 jenjang pertandingan.',
                'documents' => array_filter([
                    'archive_medal_rekap' => $kejurnas3Rekap,
                    'proposal_info' => [
                        'theme' => 'Membangun dan Memperkuat Persaudaraan, Melahirkan Atlet Berprestasi',
                        'poster_path' => 'assets/img/events/kejurnas-3-merpati-putih-2026-poster.jpg',
                        'proposal_pdf' => 'assets/docs/proposal-kejurnas-3-mp-2026.pdf',
                        'reg_url' => 'https://hobisilat.com',
                        'chairman' => 'Erwin Jaya Zuchri, S.T',
                        'secretariat' => 'Jalan Belitung No. 2A, Merdeka, Kec. Sumur Bandung, Kota Bandung, Jawa Barat 40113',
                        'timeline' => [
                            ['label' => 'Pendaftaran Online', 'date' => '1 Oktober – 5 Desember 2026', 'note' => 'Melalui portal pendaftaran online'],
                            ['label' => 'Drawing & Undian Bagan', 'date' => 'Minggu, 6 Desember 2026', 'note' => 'Online via Zoom'],
                            ['label' => 'Technical Meeting (TM)', 'date' => 'Rabu, 9 Desember 2026', 'note' => 'Lokasi & waktu diinformasikan panitia'],
                            ['label' => 'Pelaksanaan Pertandingan', 'date' => 'Kamis – Minggu, 10 – 13 Desember 2026', 'note' => 'Bandung Arena, Kota Bandung (08.00 – 20.00 WIB)'],
                        ],
                        'categories' => [
                            ['name' => 'Tanding (Laga / Fight)', 'detail' => 'Pemasalan Versi IPSI (Usia Dini 1, Usia Dini 2, Pra Remaja, Remaja) & Prestasi Versi MP (Remaja, Dewasa/Mahasiswa).'],
                            ['name' => 'Rangkaian Gerak Terikat (RGT)', 'detail' => 'Tingkat Tunas, Balik 1 (SMP, SMA, Mahasiswa), dan Balik 2 (SMA, Mahasiswa) — Putra & Putri (Regu 3 orang).'],
                            ['name' => 'Rangkaian Gerak Bebas (RGB)', 'detail' => 'Tingkat SMP, SMA, dan Mahasiswa — Putra & Putri (gerak dasar, praktis, tangkap kunci + senjata kudi).'],
                            ['name' => 'Stamina & Tenaga (STAGA)', 'detail' => 'Kategori Pelajar (SMA), Mahasiswa, dan Umum/Eksibisi — Tingkat Balik, Kombinasi, dan Khusus (pematahan sasaran).'],
                            ['name' => 'Getaran (Prestasi)', 'detail' => 'Tingkat Usia 16 Tahun ke atas (minimal Balik 1) — Putra & Putri format sportainment.'],
                            ['name' => 'MP Street Fighter (Eksibisi)', 'detail' => 'Pertarungan eksibisi pembukaan usia 18 – 25 tahun (Fly Weight, Bantam, Feather Putra & 52–56,6 kg Putri).'],
                        ],
                        'fees' => [
                            ['kategori' => 'Tanding Pemasalan', 'biaya' => 'Rp 300.000 / Atlet'],
                            ['kategori' => 'Tanding Prestasi', 'biaya' => 'Rp 300.000 / Atlet'],
                            ['kategori' => 'Rangkaian Gerak Terikat (RGT)', 'biaya' => 'Rp 350.000 / Regu'],
                            ['kategori' => 'Rangkaian Gerak Bebas (RGB)', 'biaya' => 'Rp 250.000 / Atlet'],
                            ['kategori' => 'Stamina Tenaga Tingkat Balik', 'biaya' => 'Rp 300.000 / Atlet'],
                            ['kategori' => 'Stamina Tenaga Tingkat Kombinasi', 'biaya' => 'Rp 400.000 / Atlet'],
                            ['kategori' => 'Stamina Tenaga Tingkat Khusus', 'biaya' => 'Rp 500.000 / Atlet'],
                            ['kategori' => 'Getaran', 'biaya' => 'Rp 250.000 / Atlet'],
                        ],
                        'contacts' => [
                            ['role' => 'Pendaftaran', 'name' => 'Mas Tikno', 'phone' => '0823-2405-1902'],
                            ['role' => 'Pendaftaran', 'name' => 'Mas Kamal', 'phone' => '0896-7125-1196'],
                            ['role' => 'Laga & Tata Gerak', 'name' => 'Mbak Diah', 'phone' => '0813-2470-4428'],
                            ['role' => 'Stamina Tenaga', 'name' => 'Mas Tunjung', 'phone' => '0877-7792-5169'],
                            ['role' => 'Getaran', 'name' => 'Mas Joni P.', 'phone' => '0813-1159-7686'],
                        ],
                    ],
                ]),
                'requirements' => [
                    'Pas foto berwarna berseragam Perguruan MP berlisensi MPOM',
                    'Salinan KIA / KTP / Kartu Pelajar / KTM & Akta Kelahiran + Kartu Keluarga (KK)',
                    'Salinan E-KTA aktif & Sertifikat/Ijazah Tingkatan yang sah',
                    'Surat Rekomendasi Pengcab/Pengda (serta rekomendasi Kampus bagi Mahasiswa)',
                    'Surat Keterangan Sehat dari Dokter/Puskesmas & Surat Izin Orang Tua/Wali',
                ],
            ],
            [
                'slug' => 'ganesha-cup-iv-salatiga-2026',
                'title' => 'GANESHA CUP IV – PIALA KETUA DPRD KOTA SALATIGA',
                'organizer' => 'Ikatan Pencak Silat Indonesia (IPSI) Kota Salatiga',
                'level' => 'Eks-Karesidenan Semarang',
                'status' => 'upcoming',
                'status_label' => 'Akan Datang',
                'date_display' => '12 – 13 Desember 2026',
                'reg_deadline' => '2026-11-30 23:59:59',
                'reg_deadline_display' => '30 November 2026',
                'tm_date' => '11 Desember 2026',
                'venue' => 'GOR Tennis Indoor Kridanggo, Kota Salatiga',
                'city' => 'Salatiga',
                'athletes_count' => 0,
                'contingents_count' => 0,
                'arenas' => 2,
                'rules' => 'Peraturan Pertandingan Pencak Silat IPSI',
                'fee_tanding' => 225000,
                'fee_seni' => 225000,
                'fee_kontingen' => 0,
                'bank_name' => 'Bank Syariah Indonesia (BSI)',
                'bank_acc' => '7343436968',
                'bank_holder' => 'Nur Athia Azmi',
                'poster_accent' => 'linear-gradient(135deg, #0f294a 0%, #1e3a8a 55%, #b45309 100%)',
                'excerpt' => 'Kejuaraan pencak silat tingkat Eks-Karesidenan Semarang bertema "Tangguh untuk Indonesia" untuk kelompok usia Dini 1, Dini 2, Pra Remaja, Remaja, dan Dewasa.',
                'description' => 'Ganesha Cup IV – Piala Ketua DPRD Kota Salatiga merupakan kejuaraan pencak silat tingkat Eks-Karesidenan Semarang yang diselenggarakan oleh Ikatan Pencak Silat Indonesia (IPSI) Kota Salatiga pada 12 – 13 Desember 2026 di GOR Tennis Indoor Kridanggo, Kota Salatiga dengan tema "Tangguh untuk Indonesia".',
                'documents' => [
                    'proposal_info' => [
                        'theme' => 'Tangguh untuk Indonesia',
                        'poster_path' => 'assets/img/events/ganesha-cup-iv-salatiga-2026-poster.png',
                        'proposal_pdf' => 'assets/docs/proposal-ganesha-cup-iv-2026.pdf',
                        'reg_url' => 'https://bit.ly/GaneshaCup4',
                        'secretariat' => 'Jalan Veteran No. 45, Kelurahan Gendongan, Kecamatan Tingkir, Kota Salatiga, Jawa Tengah 50732',
                        'timeline' => [
                            ['label' => 'Batas Waktu Pendaftaran Online', 'date' => 's.d. 30 November 2026', 'note' => 'Kolektif melalui https://bit.ly/GaneshaCup4'],
                            ['label' => 'Technical Meeting (TM)', 'date' => '11 Desember 2026', 'note' => 'Waktu & lokasi diinformasikan via WhatsApp Group Official'],
                            ['label' => 'Pertandingan Hari Pertama', 'date' => 'Sabtu, 12 Desember 2026', 'note' => 'GOR Tennis Indoor Kridanggo, Kota Salatiga (06.00 – 17.00)'],
                            ['label' => 'Pertandingan Hari Kedua & Penutupan', 'date' => 'Minggu, 13 Desember 2026', 'note' => 'GOR Tennis Indoor Kridanggo, Kota Salatiga (06.00 – 17.15)'],
                        ],
                        'categories' => [
                            ['name' => 'Kategori Tanding', 'detail' => 'Kelompok Usia Dini 1 (UD1), Usia Dini 2 (UD2), Pra Remaja, Remaja, dan Dewasa (Putra & Putri).'],
                            ['name' => 'Kategori Seni', 'detail' => 'Seni Tunggal Tangan Kosong, Seni Tunggal Bersenjata, Seni Tunggal Lengkap, Seni Ganda, Seni Regu, Solo Kreatif, dan Festival (maks. 8 pesilat/tim).'],
                        ],
                        'fees' => [
                            ['kategori' => 'Tanding', 'biaya' => 'Rp 225.000 / Atlet'],
                            ['kategori' => 'Seni Tunggal', 'biaya' => 'Rp 225.000 / Nomor'],
                            ['kategori' => 'Seni Ganda', 'biaya' => 'Rp 300.000 / Nomor'],
                            ['kategori' => 'Seni Regu', 'biaya' => 'Rp 300.000 / Tim'],
                            ['kategori' => 'Festival', 'biaya' => 'Rp 500.000 / Tim (maks. 8 atlet)'],
                        ],
                        'contacts' => [
                            ['role' => 'Admin Pendaftaran', 'name' => 'Afifah', 'phone' => '081578265576'],
                            ['role' => 'Bendahara', 'name' => 'Azmi', 'phone' => '+62 856-4001-8852'],
                        ],
                    ],
                ],
                'requirements' => [
                    'Formulir pendaftaran atlet (online via https://bit.ly/GaneshaCup4)',
                    'Salinan akta kelahiran atau kartu identitas resmi / kartu keluarga',
                    'Surat keterangan sehat dari dokter atau fasilitas pelayanan kesehatan',
                    'Surat izin orang tua/wali bagi peserta yang belum dewasa',
                    'Surat mandat kolektif kontingen yang ditandatangani pimpinan perguruan/klub/sekolah',
                ],
            ],
            [
                'slug' => 'malang-series-1-2026',
                'title' => 'KEJUARAAN PENCAK SILAT MALANG SERIES 1 (PIALA KONI & IPSI KOTA MALANG)',
                'organizer' => 'PT. RBS Management / RBS Event Organizer, KONI & IPSI Kota Malang',
                'level' => 'Nasional · Prestasi & Pemasalan',
                'status' => 'upcoming',
                'status_label' => 'Akan Datang',
                'date_display' => '11 – 13 Desember 2026',
                'reg_deadline' => '2026-11-11 23:59:59',
                'reg_deadline_display' => '11 November 2026',
                'tm_date' => '11 Desember 2026 (15.30 WIB)',
                'venue' => 'GOR Ken Arok, Kota Malang',
                'city' => 'Malang',
                'athletes_count' => 0,
                'contingents_count' => 0,
                'arenas' => 4,
                'rules' => 'Peraturan IPSI Tahun 2026 · Digital Scoring',
                'fee_tanding' => 350000,
                'fee_seni' => 350000,
                'fee_kontingen' => 0,
                'bank_name' => 'Bank BRI',
                'bank_acc' => '006901116118505',
                'bank_holder' => 'MAYASARI',
                'poster_accent' => 'linear-gradient(135deg, #1d4ed8 0%, #0f172a 55%, #b45309 100%)',
                'excerpt' => 'Memperebutkan Piala KONI Kota Malang & Piala IPSI Kota Malang di GOR Ken Arok Kota Malang (11 – 13 Desember 2026). Kategori Usia Dini hingga Dewasa (Prestasi & Pemasalan).',
                'description' => 'Kejuaraan Pencak Silat Malang Series 1 Tahun 2026 diselenggarakan oleh PT. RBS Management / RBS Event Organizer dengan rekomendasi KONI Kota Malang, IPSI Kota Malang, dan Pengprov IPSI Jawa Timur pada 11 – 13 Desember 2026 di GOR Ken Arok, Kota Malang. Seluruh peserta diasuransikan BPJS Ketenagakerjaan (syarat & ketentuan berlaku).',
                'documents' => [
                    'proposal_info' => [
                        'theme' => 'Satu Jiwa Satu Prestasi — Prestasi Membentuk Generasi Maju',
                        'poster_path' => 'assets/img/events/malang-series-1-2026-poster.png',
                        'proposal_pdf' => 'assets/docs/proposal-malang-series-1-2026.pdf',
                        'chairman' => 'Aryo Buwono S.',
                        'timeline' => [
                            ['label' => 'Pendaftaran Online', 'date' => '1 September – 11 November 2026', 'note' => 'Pendaftaran dilakukan secara online melalui link/nomor panitia (kuota terbatas)'],
                            ['label' => 'Technical Meeting (TM)', 'date' => 'Jumat, 11 Desember 2026 (15.30 WIB)', 'note' => 'Wajib diikuti oleh perwakilan kontingen'],
                            ['label' => 'Pelaksanaan Pertandingan', 'date' => '11 – 13 Desember 2026', 'note' => 'GOR Ken Arok, Kota Malang'],
                        ],
                        'categories' => [
                            ['name' => 'Kategori Tanding', 'detail' => 'Usia Dini 1 (5–6 th), Usia Dini 2A (7–9 th), Usia Dini 2B (10–12 th), Pra Remaja (12–14 th), Remaja (14–17 th), dan Dewasa/Mahasiswa (18+ th).'],
                            ['name' => 'Kategori Seni TGR', 'detail' => 'Tunggal Tangan Kosong, Tunggal Bersenjata, Ganda Tangan Kosong, Ganda Senjata, dan Beregu (Usia Dini 1A s.d. Dewasa/Umum/Mahasiswa).'],
                            ['name' => 'Kategori Festival', 'detail' => 'Perorangan (Tunggal Bebas), Berpasangan (Ganda Bebas), dan Beregu (Regu Bebas) dengan senjata Nusantara (maks. 3 senjata) & musik MP3 minus one.'],
                        ],
                        'fees' => [
                            ['kategori' => 'Festival', 'biaya' => 'Rp 350.000 / Atlet'],
                            ['kategori' => 'Tanding', 'biaya' => 'Rp 350.000 / Atlet'],
                            ['kategori' => 'Seni Tunggal', 'biaya' => 'Rp 350.000 / Atlet'],
                            ['kategori' => 'Seni Ganda', 'biaya' => 'Rp 550.000'],
                            ['kategori' => 'Seni Regu', 'biaya' => 'Rp 750.000'],
                        ],
                        'contacts' => [
                            ['role' => 'Pendaftaran & Pembayaran', 'name' => 'Lala', 'phone' => '088212806360'],
                            ['role' => 'Hotel & Akomodasi', 'name' => 'Herlin (RedDoorz)', 'phone' => '0856-4837-9539'],
                            ['role' => 'Konsumsi / Catering', 'name' => 'Maya', 'phone' => '0895-4164-81359'],
                            ['role' => 'Stand & Merchandise', 'name' => 'Nana', 'phone' => '0852-1668-4829'],
                        ],
                    ],
                ],
                'requirements' => [
                    'Fotocopy Akta Kelahiran',
                    'Fotocopy KTP/KIA atau Kartu Pelajar/Mahasiswa/Keanggotaan',
                    'Pas foto 3x4 cm 2 pcs dengan background polos warna bebas',
                    'Printout/scan bukti transfer uang pendaftaran beserta daftar nama seluruh peserta dan kontingen',
                    'Surat kesehatan dari dokter/puskesmas/klinik (mencatat tinggi badan, berat badan, dan kondisi kesehatan atlet)',
                    'Surat izin pernyataan orang tua/wali bertanda tangan di atas meterai Rp10.000',
                ],
            ],
            [
                'slug' => 'bekasi-championship-3-2026',
                'title' => 'KEJUARAAN PENCAK SILAT BEKASI CHAMPIONSHIP 3 TAHUN 2026',
                'organizer' => 'Harimau Muda Event Organizer · Pengcab IPSI Kota Bekasi',
                'level' => 'Nasional · Prestasi & Pemasalan',
                'status' => 'upcoming',
                'status_label' => 'Pendaftaran Ditutup',
                'date_display' => '21 – 23 Desember 2026',
                'reg_deadline' => '2026-12-21 16:00:00',
                'reg_deadline_display' => '21 November 2026',
                'tm_date' => 'Senin, 21 Desember 2026 (16.00 WIB)',
                'venue' => 'Mall Revo Lt. 2 Kota Bekasi',
                'city' => 'Bekasi',
                'athletes_count' => 764,
                'contingents_count' => 87,
                'arenas' => 3,
                'rules' => 'Peraturan IPSI Tahun 2025/2026 · Digital Scoring',
                'fee_tanding' => 350000,
                'fee_seni' => 350000,
                'fee_kontingen' => 0,
                'bank_name' => 'Bank Mandiri',
                'bank_acc' => '1370041055555',
                'bank_holder' => 'HARIMAU MUDA SEMESTA',
                'poster_accent' => 'linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #b91c1c 100%)',
                'excerpt' => 'Diikuti 764 pesilat dari 87 kontingen pada 154 kategori/kelas dengan total 573 partai di 3 gelanggang, Mall Revo Lt. 2 Kota Bekasi.',
                'description' => 'Kejuaraan Pencak Silat Bekasi Championship 3 Tahun 2026 diikuti 764 pesilat dari 87 kontingen pada 154 kategori/kelas dengan total 573 partai di 3 gelanggang, Mall Revo Lt. 2 Kota Bekasi.',
                'documents' => file_exists(database_path('seeders/bekasi_championship_3_2026.json'))
                    ? json_decode(file_get_contents(database_path('seeders/bekasi_championship_3_2026.json')), true)
                    : [],
                'requirements' => [
                    'Fotocopy Akta Kelahiran / Kartu Keluarga',
                    'Fotocopy KTP / KIA / Kartu Pelajar atau Mahasiswa',
                    'Surat Keterangan Sehat dari Dokter / Puskesmas / Klinik',
                    'Surat Izin Orang Tua / Wali bermeterai Rp10.000',
                    'Bukti transfer biaya pendaftaran resmi ke rekening panitia',
                ],
            ],
            [
                'slug' => 'ronggolawe-tuban-2026',
                'title' => 'RONGGOLAWE TUBAN PENCAK SILAT 2026 (PIALA BUPATI TUBAN)',
                'organizer' => 'CV. Tournament Inti Management · PB IPSI, Pengprov IPSI Jatim & Pengkab IPSI Tuban',
                'level' => 'Nasional · Piala Bupati Tuban',
                'status' => 'upcoming',
                'status_label' => 'Pendaftaran Ditutup',
                'date_display' => '20 – 22 Desember 2026',
                'reg_deadline' => '2026-12-20 07:30:00',
                'reg_deadline_display' => '5 Desember 2026',
                'tm_date' => 'Sabtu, 19 Desember 2026 (15.30 WIB)',
                'venue' => 'GOR Ranggajaya Anoraga, Kab. Tuban',
                'city' => 'Tuban',
                'athletes_count' => 946,
                'contingents_count' => 157,
                'arenas' => 3,
                'rules' => 'Peraturan IPSI Tahun 2025/2026 · Digital Scoring',
                'fee_tanding' => 300000,
                'fee_seni' => 300000,
                'fee_kontingen' => 0,
                'bank_name' => 'Bank Mandiri',
                'bank_acc' => '137-00-4101111-1',
                'bank_holder' => 'CV TOURNAMENT INTI MANAGEMENT',
                'poster_accent' => 'linear-gradient(135deg, #0f172a 0%, #92400e 55%, #b45309 100%)',
                'excerpt' => 'Memperebutkan Piala Bupati Tuban — diikuti 946 pesilat dari 157 kontingen pada 182 kategori/kelas dengan total 651 partai di 3 gelanggang, GOR Ranggajaya Anoraga Tuban.',
                'description' => 'Ronggolawe Tuban Nasional Pencak Silat 2026 — Piala Bupati Tuban diikuti 946 pesilat dari 157 kontingen pada 182 kategori/kelas dengan total 651 partai di 3 gelanggang, GOR Ranggajaya Anoraga Tuban.',
                'documents' => file_exists(database_path('seeders/ronggolawe_tuban_2026.json'))
                    ? json_decode(file_get_contents(database_path('seeders/ronggolawe_tuban_2026.json')), true)
                    : [],
                'requirements' => [
                    'Fotocopy Akta Kelahiran / Kartu Keluarga',
                    'Fotocopy KTP / KIA / Kartu Pelajar atau Mahasiswa',
                    'Surat Keterangan Sehat dari Dokter / Puskesmas / Klinik',
                    'Surat Izin Orang Tua / Wali bermeterai Rp10.000',
                    'Bukti transfer biaya pendaftaran resmi ke rekening CV Tournament Inti Management',
                ],
            ],
        ];
        foreach ($events as $ev) {
            Event::updateOrCreate(['slug' => $ev['slug']], $ev);
        }

        // 2. Athletes
        $athletes = [
            ['name' => 'Ardian Kusuma Putra', 'contingent' => 'Kontingen 818 Nusantara', 'school' => 'SMA Negeri 8 Jakarta', 'category' => 'tanding', 'gold' => 8, 'silver' => 2, 'bronze' => 1, 'events_count' => 11, 'points' => 29, 'history' => [['event' => 'Jatim International Silat Series 2026', 'kategori' => 'Tanding', 'kelas' => 'Kelas E Putra - Pool 1', 'kelompok' => 'REMAJA - PUTRA', 'kontingen' => 'Kontingen 818 Nusantara', 'medali' => 'Emas']]],
            ['name' => 'Nadia Kusuma Putri', 'contingent' => 'SMI Fighter Bekasi', 'school' => 'Universitas Negeri Jakarta', 'category' => 'seni', 'gold' => 7, 'silver' => 3, 'bronze' => 0, 'events_count' => 10, 'points' => 27, 'history' => [['event' => 'Jatim International Silat Series 2026', 'kategori' => 'Seni', 'kelas' => 'Tunggal IPSI Putri - Pool 1', 'kelompok' => 'DEWASA - PUTRI', 'kontingen' => 'SMI Fighter Bekasi', 'medali' => 'Emas']]],
            ['name' => 'Bagas Mahendra Putra', 'contingent' => 'PSHT Cabang Surabaya', 'school' => 'Universitas Airlangga', 'category' => 'tanding', 'gold' => 7, 'silver' => 2, 'bronze' => 1, 'events_count' => 10, 'points' => 26, 'history' => [['event' => 'Jatim International Silat Series 2026', 'kategori' => 'Tanding', 'kelas' => 'Kelas C Putra - Pool 1', 'kelompok' => 'DEWASA - PUTRA', 'kontingen' => 'PSHT Cabang Surabaya', 'medali' => 'Emas']]],
            ['name' => 'Aulia Rahmawati', 'contingent' => 'Tapak Suci Pimda Sleman', 'school' => 'SMA Muhammadiyah 1 Yogyakarta', 'category' => 'tanding', 'gold' => 6, 'silver' => 2, 'bronze' => 2, 'events_count' => 10, 'points' => 24, 'history' => []],
            ['name' => 'Dimas Arya Nugroho', 'contingent' => 'Merpati Putih Bandung', 'school' => 'UPI Bandung', 'category' => 'seni', 'gold' => 6, 'silver' => 1, 'bronze' => 3, 'events_count' => 10, 'points' => 23, 'history' => []],
            ['name' => 'Fajar Ramadhan', 'contingent' => 'IKSPI Kera Sakti Madiun', 'school' => 'SMK Negeri 1 Madiun', 'category' => 'tanding', 'gold' => 5, 'silver' => 3, 'bronze' => 1, 'events_count' => 9, 'points' => 22, 'history' => []],
            ['name' => 'Siti Nurhaliza Zahra', 'contingent' => 'Perisai Diri Bali', 'school' => 'Universitas Udayana', 'category' => 'seni', 'gold' => 5, 'silver' => 2, 'bronze' => 2, 'events_count' => 9, 'points' => 21, 'history' => []],
            ['name' => 'M. Iqbal Maulana', 'contingent' => 'Pagar Nusa Semarang', 'school' => 'MAN 1 Semarang', 'category' => 'tanding', 'gold' => 5, 'silver' => 2, 'bronze' => 1, 'events_count' => 8, 'points' => 20, 'history' => []],
        ];
        foreach ($athletes as $a) {
            Athlete::updateOrCreate(['name' => $a['name']], $a);
        }

        // 3. News
        $news = [
            [
                'slug' => 'implementasi-var-4-kamera-pb-ipsi-persilat-terbaru-di-818project',
                'title' => 'Implementasi VAR 4-Kamera & Digital Scoring sesuai peraturan dan regulasi PB IPSI dan PERSILAT terbaru di 818project',
                'category' => 'Teknologi VAR',
                'date_label' => '04 Desember 2026',
                'read_time' => '3 menit membaca',
                'author' => 'Tim Teknis 818project',
                'accent' => 'linear-gradient(135deg, #991b1b 0%, #0f172a 100%)',
                'excerpt' => 'Sistem Video Assistant Referee (VAR) multi-sudut terintegrasi langsung dengan konsol Dewan dan layar arena untuk menjamin keputusan sah dalam hitungan detik.',
                'content' => [
                    'Perkembangan olahraga Pencak Silat modern menuntut tingkat transparansi dan akurasi penilaian yang setara dengan cabang olahraga internasional lainnya.',
                    '818project Pencak Silat Scoring dan VAR menghadirkan 4 kamera sudut gelanggang, kontrol slow-motion 0.25x, serta sinkronisasi real-time ke website publik melalui REST API Laravel.',
                ],
            ],
            [
                'slug' => 'sinkronisasi-live-match-schedule-arena-ke-web-818project',
                'title' => 'Sinkronisasi Real-Time Live Match Schedule & Skor Multi-Gelanggang ke Portal 818project',
                'category' => 'Integrasi API',
                'date_label' => '05 Desember 2026',
                'read_time' => '2 menit membaca',
                'author' => 'Tim Engineering 818project',
                'accent' => 'linear-gradient(135deg, #1d4ed8 0%, #0f172a 100%)',
                'excerpt' => 'Pelatih, atlet, dan penonton kini dapat memantau antrean partai dan skor langsung dari seluruh gelanggang lewat HP secara real-time.',
                'content' => [
                    'Melalui API Sync v1 di 818project, aplikasi scoring lokal di GOR (Tanding, Seni/Jurus, dan Drawing Bagan) mengirimkan update partai berjalan dan hasil akhir secara otomatis.',
                    'Seluruh proses di gelanggang tetap berjalan aman di jaringan lokal LAN tanpa ketergantungan internet venue.',
                ],
            ],
        ];
        foreach ($news as $n) {
            NewsArticle::updateOrCreate(['slug' => $n['slug']], $n);
        }

        // 4. Live Match Schedule (Real event matches imported below)
        $matches = [];
        foreach ($matches as $m) {
            LiveMatch::updateOrCreate(['match_key' => $m['match_key']], $m);
        }

        // 4b. Import Real PORPROV JAWA TENGAH XVII 2026 SEMARANG RAYA from drowing818 JSON
        $porprovPath = database_path('seeders/porprov_jateng_2026.json');
        if (file_exists($porprovPath)) {
            $porprov = json_decode(file_get_contents($porprovPath), true);
            if (is_array($porprov) && isset($porprov['event'])) {
                $evData = $porprov['event'];
                $evData['documents'] = [
                    'archive_stats' => $porprov['stats'] ?? [],
                    'archive_winners' => $porprov['winners'] ?? [],
                    'archive_medals' => $porprov['medals'] ?? [],
                    'archive_brackets_tree' => $porprov['brackets_tree'] ?? [],
                ];
                $evData['requirements'] = ['Kejuaraan PORPROV XVII Jawa Tengah 2026 telah selesai dilaksanakan.'];
                Event::updateOrCreate(['slug' => $evData['slug']], $evData);

                foreach (($porprov['matches'] ?? []) as $pm) {
                    LiveMatch::updateOrCreate(['match_key' => $pm['match_key']], $pm);
                }
            }
        }

        // 4c. Import Real 4 Events (Purwokerto, Gedungsongo, UIN Gusdur, Piala Walikota)
        $rekap4Path = database_path('seeders/rekap_4_events_2026.json');
        if (file_exists($rekap4Path)) {
            $rekapEvents = json_decode(file_get_contents($rekap4Path), true);
            if (is_array($rekapEvents)) {
                foreach ($rekapEvents as $re) {
                    if (!isset($re['event'])) continue;
                    $evData = $re['event'];
                    $evData['documents'] = [
                        'archive_stats' => $re['stats'] ?? [],
                        'archive_winners' => $re['winners'] ?? [],
                        'archive_medals' => $re['medals'] ?? [],
                    ];
                    $evData['requirements'] = ['Kejuaraan telah selesai dilaksanakan.'];
                    Event::updateOrCreate(['slug' => $evData['slug']], $evData);

                    foreach (($re['matches'] ?? []) as $rm) {
                        LiveMatch::updateOrCreate(['match_key' => $rm['match_key']], $rm);
                    }
                }
            }
        }

        // 4d. Import Real DANDIM CUP JEPARA II TAHUN 2026 (Pendaftaran Ditutup, Menunggu Pelaksanaan)
        $dandimPath = database_path('seeders/dandim_cup_jepara_2026.json');
        if (file_exists($dandimPath)) {
            $dandim = json_decode(file_get_contents($dandimPath), true);
            if (is_array($dandim) && isset($dandim['event'])) {
                $evData = $dandim['event'];
                $evData['documents'] = [
                    'upcoming_stats' => $dandim['stats'] ?? [],
                    'upcoming_contingents' => $dandim['contingents'] ?? [],
                    'upcoming_categories' => $dandim['categories'] ?? [],
                ];
                $evData['requirements'] = [
                    'Pendaftaran resmi telah ditutup.',
                    'Menunggu pelaksanaan tanggal 27 – 29 Desember 2026 di Gedung Wanita, Kabupaten Jepara.',
                    'Technical Meeting: 26 Desember 2026 bersama Technical Delegate IPSI Kab. Jepara.',
                ];
                Event::updateOrCreate(['slug' => $evData['slug']], $evData);

                foreach (($dandim['matches'] ?? []) as $dm) {
                    LiveMatch::updateOrCreate(['match_key' => $dm['match_key']], $dm);
                }
            }
        }

        // 4e. Import 12 Real Finished Championships from Official PDF Reports
        $pdfArchivePath = database_path('seeders/archive_pdf_events_2026.json');
        if (file_exists($pdfArchivePath)) {
            $pdfEvents = json_decode(file_get_contents($pdfArchivePath), true);
            if (is_array($pdfEvents)) {
                foreach ($pdfEvents as $pe) {
                    if (!isset($pe['event'])) continue;
                    $evData = $pe['event'];
                    $evData['fee_tanding'] = $evData['fee_tanding'] ?? 0;
                    $evData['fee_seni'] = $evData['fee_seni'] ?? 0;
                    $evData['fee_kontingen'] = $evData['fee_kontingen'] ?? 0;
                    $evData['bank_name'] = $evData['bank_name'] ?? 'Resmi Event';
                    $evData['bank_acc'] = $evData['bank_acc'] ?? '-';
                    $evData['bank_holder'] = $evData['bank_holder'] ?? $evData['title'];
                    $evData['documents'] = [
                        'archive_report' => $pe['report'] ?? [],
                    ];
                    $evData['requirements'] = ['Kejuaraan telah selesai dilaksanakan.'];
                    Event::updateOrCreate(['slug' => $evData['slug']], $evData);
                }
            }
        }

        // 4f. Import Real MALANG SERIES 1 2026 Report & 742 Matches
        $ms1ReportPath = database_path('seeders/malang_series_1_2026_report.json');
        if (file_exists($ms1ReportPath)) {
            $ms1Report = json_decode(file_get_contents($ms1ReportPath), true);
            $ms1Ev = Event::where('slug', 'malang-series-1-2026')->first();
            if ($ms1Ev && is_array($ms1Report)) {
                $docs = is_array($ms1Ev->documents) ? $ms1Ev->documents : [];
                $docs['upcoming_stats'] = $ms1Report['upcoming_stats'] ?? [];
                $docs['upcoming_contingents'] = $ms1Report['upcoming_contingents'] ?? [];
                if (isset($docs['proposal_info']) && is_array($docs['proposal_info'])) {
                    $docs['proposal_info']['report_pdf'] = 'assets/docs/report-malang-series-1-2026.pdf';
                }
                $ms1MedalsPath = database_path('seeders/malang_series_1_2026_medals.json');
                if (file_exists($ms1MedalsPath)) {
                    $ms1Medals = json_decode(file_get_contents($ms1MedalsPath), true);
                    if (is_array($ms1Medals)) {
                        $docs['upcoming_medal_rekap'] = $ms1Medals;
                    }
                }
                $ms1Ev->update([
                    'status' => 'finished',
                    'status_label' => 'Selesai',
                    'athletes_count' => 943,
                    'contingents_count' => 113,
                    'arenas' => 3,
                    'documents' => $docs,
                ]);
            }
        }
        $ms1MatchesPath = database_path('seeders/malang_series_1_2026_matches.json');
        if (file_exists($ms1MatchesPath)) {
            $ms1Matches = json_decode(file_get_contents($ms1MatchesPath), true);
            if (is_array($ms1Matches)) {
                foreach ($ms1Matches as $mm) {
                    LiveMatch::updateOrCreate(['match_key' => $mm['match_key']], $mm);
                }
            }
        }

        // 4g. Import Real UIN SUNAN KALIJAGA CUP V 2026 Medal Rekap (4 Jenjang) & Report PDF
        $uinSukaMedalsPath = database_path('seeders/uin_sunan_kalijaga_cup_v_2026_medals.json');
        if (file_exists($uinSukaMedalsPath)) {
            $uinSukaMedals = json_decode(file_get_contents($uinSukaMedalsPath), true);
            $uinEv = Event::where('slug', 'uin-sunan-kalijaga-cup-v-2026')->first();
            if ($uinEv && is_array($uinSukaMedals)) {
                $docs = is_array($uinEv->documents) ? $uinEv->documents : [];
                $docs['archive_medal_rekap'] = $uinSukaMedals;
                $docs['report_pdf'] = 'assets/docs/report-uin-sunan-kalijaga-cup-v-2026.pdf';
                $uinEv->update([
                    'status' => 'finished',
                    'status_label' => 'Selesai',
                    'athletes_count' => 867,
                    'contingents_count' => 118,
                    'documents' => $docs,
                ]);
            }
        }

        // 4h. Import BUPATI LOMBOK TIMUR CUP 2026 (History Event + Proposal PDF + Rekap Medali)
        Event::updateOrCreate(
            ['slug' => 'bupati-lombok-timur-cup-2026'],
            [
                'title' => 'KEJUARAAN PENCAK SILAT BUPATI LOMBOK TIMUR CUP 2026',
                'organizer' => 'Panitia Pelaksana Open Turnamen IPSI Kabupaten Lombok Timur',
                'level' => 'Kabupaten / Open · Piala Bupati Lombok Timur',
                'status' => 'finished',
                'status_label' => 'Selesai',
                'date_display' => '10 – 11 Oktober 2026',
                'tm_date' => '9 Oktober 2026',
                'reg_deadline' => '2026-09-12 17:00:00',
                'reg_deadline_display' => '12 September 2026',
                'venue' => 'Sport Hall GOR Lalu Muslihin Selong, Kab. Lombok Timur, NTB',
                'city' => 'Selong, Lombok Timur',
                'poster_accent' => 'linear-gradient(135deg, #7c2d12 0%, #1c1917 55%, #b45309 100%)',
                'excerpt' => 'Kejuaraan Pencak Silat Lombok Timur Smart memperebutkan Piala Bupati Lombok Timur 2026 di Sport Hall GOR Lalu Muslihin Selong dengan total 752 medali terdistribusi (236 Emas, 225 Perak, 291 Perunggu).',
                'description' => 'Diselenggarakan oleh Panitia Pelaksana Open Turnamen IPSI Kabupaten Lombok Timur bekerja sama dengan Pemkab Lombok Timur, IPSI Provinsi NTB, KONI, dan Dinas Pendidikan & Kebudayaan Kab. Lombok Timur mengacu pada Peraturan Pertandingan PB IPSI MUNAS 2025 dengan sistem penilaian digital.',
                'athletes_count' => 752,
                'contingents_count' => 29,
                'arenas' => 3,
                'bank_name' => 'BCA',
                'bank_acc' => '7255442775',
                'bank_holder' => 'Muhammad Patoni',
                'rules' => 'Peraturan Pertandingan PB IPSI MUNAS 2025 (Penilaian Digital)',
                'fee_tanding' => 250000,
                'fee_seni' => 250000,
                'fee_kontingen' => 0,
                'requirements' => [
                    'Kejuaraan telah selesai dilaksanakan pada 10 – 11 Oktober 2026 di Sport Hall GOR Lalu Muslihin Selong, Lombok Timur.',
                    'Total medali terdistribusi resmi: 236 Emas, 225 Perak, dan 291 Perunggu (752 Medali).',
                ],
                'documents' => [
                    'report_pdf' => 'assets/docs/proposal-bupati-lombok-timur-cup-2026.pdf',
                    'archive_report' => [
                        'athletes' => 752,
                        'contingents' => 29,
                        'categories' => 11,
                        'putra' => 390,
                        'putri' => 362,
                        'tanding' => 642,
                        'seni' => 110,
                        'by_type' => [
                            ['label' => 'Medali Emas Terdistribusi', 'kelas' => 11, 'peserta' => 236, 'pct' => 31.4],
                            ['label' => 'Medali Perak Terdistribusi', 'kelas' => 11, 'peserta' => 225, 'pct' => 29.9],
                            ['label' => 'Medali Perunggu Terdistribusi', 'kelas' => 11, 'peserta' => 291, 'pct' => 38.7],
                        ],
                        'by_age' => [
                            ['label' => 'Usia Dini 2A (SD 7–9 Thn)', 'kelas' => 15, 'peserta' => 148, 'pct' => 19.7],
                            ['label' => 'Usia Dini 2B (SD 10–12 Thn)', 'kelas' => 15, 'peserta' => 196, 'pct' => 26.1],
                            ['label' => 'Pra Remaja (SMP/MTs 12–14 Thn)', 'kelas' => 14, 'peserta' => 244, 'pct' => 32.4],
                            ['label' => 'Remaja (SMA/SMK/MA 14–17 Thn)', 'kelas' => 11, 'peserta' => 164, 'pct' => 21.8],
                        ],
                        'top_contingents' => [],
                    ],
                ],
            ]
        );

        // 4g. Import Real POPDA KAB. JEPARA 2026 — CABOR PENCAK SILAT (Selesai · Rekap Medali & 113 Partai)
        $popdaPath = database_path('seeders/popda_kab_jepara_2026.json');
        $popdaMedalsPath = database_path('seeders/popda_kab_jepara_2026_medals.json');
        if (file_exists($popdaPath)) {
            $popda = json_decode(file_get_contents($popdaPath), true);
            $popdaMedals = file_exists($popdaMedalsPath)
                ? json_decode(file_get_contents($popdaMedalsPath), true)
                : null;
            if (is_array($popda)) {
                Event::updateOrCreate(['slug' => 'popda-pencak-silat-kabupaten-jepara-2026'], [
                    'title' => 'POPDA PENCAK SILAT KABUPATEN JEPARA 2026',
                    'organizer' => 'DISDIKPORA Kab. Jepara · Pengkab IPSI Kab. Jepara',
                    'level' => 'Kabupaten · Prestasi (SD/MI, SMP/MTs, SMA/SMK/MA)',
                    'status' => 'finished',
                    'status_label' => 'Selesai',
                    'date_display' => '26 Desember 2026',
                    'reg_deadline' => '2026-12-26 08:00:00',
                    'reg_deadline_display' => '24 Desember 2026',
                    'tm_date' => '24 Desember 2026',
                    'venue' => 'Gedung Wanita Kab. Jepara',
                    'city' => 'Jepara',
                    'athletes_count' => (int)($popda['upcoming_stats']['athletes'] ?? 125),
                    'contingents_count' => (int)($popda['upcoming_stats']['contingents'] ?? 90),
                    'arenas' => 2,
                    'rules' => 'Peraturan IPSI Tahun 2025/2026 · Digital Scoring 818project',
                    'fee_tanding' => 0,
                    'fee_seni' => 0,
                    'fee_kontingen' => 0,
                    'bank_name' => 'DISDIKPORA Kab. Jepara',
                    'bank_acc' => '-',
                    'bank_holder' => 'POPDA Kab. Jepara 2026',
                    'poster_accent' => 'linear-gradient(135deg, #0f172a 0%, #1d4ed8 55%, #b91c1c 100%)',
                    'excerpt' => 'POPDA Kab. Jepara 2026 Cabor Pencak Silat telah selesai (113 partai · 63 medali: 16 Emas, 16 Perak, 31 Perunggu). Juara Umum Keseluruhan: SDIT AL ANWAR MAYONG JEPARA (3 Emas) & SMA NEGERI 1 WELAHAN (1 Emas, 2 Perak, 1 Perunggu).',
                    'description' => 'Pekan Olahraga Pelajar Daerah (POPDA) Kabupaten Jepara Tahun 2026 Cabang Olahraga Pencak Silat diselenggarakan oleh DISDIKPORA Kab. Jepara bersama Pengkab IPSI Kab. Jepara pada 26 Desember 2026 di Gedung Wanita Kab. Jepara. Total 113 partai selesai dengan 63 medali terdistribusi (16 Emas, 16 Perak, 31 Perunggu) untuk 53 kontingen sekolah jenjang SD/MI, SMP/MTs, dan SMA/SMK/MA.',
                    'documents' => array_filter([
                        'upcoming_stats' => $popda['upcoming_stats'] ?? [],
                        'upcoming_contingents' => $popda['upcoming_contingents'] ?? [],
                        'upcoming_categories' => $popda['upcoming_categories'] ?? [],
                        'upcoming_medal_rekap' => is_array($popdaMedals) ? $popdaMedals : null,
                        'proposal_info' => $popda['proposal_info'] ?? [],
                        'schedule_files' => [
                            ['label' => 'Bagan Pertandingan & Pool Lengkap (SD/MI, SMP/MTs, SMA/SMK)', 'path' => 'assets/docs/bagan-popda-kab-jepara-2026.pdf', 'ext' => 'PDF', 'size_kb' => 2886],
                            ['label' => 'Jadwal Pertandingan Jenjang SD / MI', 'path' => 'assets/docs/jadwal-sd-mi-popda-kab-jepara-2026.pdf', 'ext' => 'PDF', 'size_kb' => 3123],
                            ['label' => 'Jadwal Pertandingan Jenjang SMP / MTs', 'path' => 'assets/docs/jadwal-smp-mts-popda-kab-jepara-2026.pdf', 'ext' => 'PDF', 'size_kb' => 3134],
                            ['label' => 'Jadwal Pertandingan Jenjang SMA / SMK / MA', 'path' => 'assets/docs/jadwal-sma-smk-popda-kab-jepara-2026.pdf', 'ext' => 'PDF', 'size_kb' => 2587],
                        ],
                    ], fn ($v) => $v !== null),
                    'requirements' => [
                        'Pelajar aktif jenjang SD/MI, SMP/MTs, dan SMA/SMK/MA di Kabupaten Jepara.',
                        'Seluruh nomor pertandingan (16 kelas) menggunakan sistem Prestasi / Gugur (BYE: TOP).',
                        'Rekap medali resmi, daftar peraih medali, dan hasil skor pertandingan telah diterbitkan pada halaman ini.',
                    ],
                ]);
                foreach (($popda['matches'] ?? []) as $pm) {
                    LiveMatch::updateOrCreate(['match_key' => $pm['match_key']], $pm);
                }
            }
        }

        // 4h. Import Official Multi-Jenjang Medal Rekap for RONGGOLAWE TUBAN 2026
        $ronggolaweMedalPath = database_path('seeders/ronggolawe_tuban_2026_medals.json');
        if (file_exists($ronggolaweMedalPath)) {
            $rmData = json_decode(file_get_contents($ronggolaweMedalPath), true);
            $rmEv = Event::where('slug', 'ronggolawe-tuban-2026')->first();
            if ($rmEv && is_array($rmData)) {
                $docs = is_array($rmEv->documents) ? $rmEv->documents : [];
                $docs['archive_medal_rekap'] = $rmData;
                $docs['medal_files'] = [
                    ['label' => 'Rekap Medali Keseluruhan (Overall — 155 Kontingen)', 'path' => 'assets/docs/ronggolawe-tuban-2026/rekap-medali-keseluruhan-overall.pdf', 'ext' => 'PDF', 'size_kb' => 3430],
                    ['label' => 'Rekap Medali Usia Dini (4 Jenjang)', 'path' => 'assets/docs/ronggolawe-tuban-2026/rekap-medali-usia-dini.pdf', 'ext' => 'PDF', 'size_kb' => 1300],
                    ['label' => 'Rekap Medali Pra Remaja', 'path' => 'assets/docs/ronggolawe-tuban-2026/rekap-medali-pra-remaja.pdf', 'ext' => 'PDF', 'size_kb' => 1101],
                    ['label' => 'Rekap Medali Remaja & Remaja Prestasi', 'path' => 'assets/docs/ronggolawe-tuban-2026/rekap-medali-remaja.pdf', 'ext' => 'PDF', 'size_kb' => 2117],
                    ['label' => 'Rekap Medali Dewasa & Dewasa Prestasi', 'path' => 'assets/docs/ronggolawe-tuban-2026/rekap-medali-dewasa.pdf', 'ext' => 'PDF', 'size_kb' => 1473],
                ];
                $rmEv->update([
                    'status' => 'finished',
                    'status_label' => 'Selesai',
                    'documents' => $docs,
                ]);
            }
        }

        // 4i. Import Official Multi-Jenjang Medal Rekap for KEJURDA 11 TAPAK SUCI PIMDA 014 KAB. PEKALONGAN 2026
        $kejurda11MedalPath = database_path('seeders/kejurda_11_pimda_014_pekalongan_2026_medals.json');
        if (file_exists($kejurda11MedalPath)) {
            $k11Data = json_decode(file_get_contents($kejurda11MedalPath), true);
            if (is_array($k11Data)) {
                $k11Contingents = count($k11Data['categories'][0]['rows'] ?? []);
                $k11Ev = Event::where('slug', 'kejurda-11-tapak-suci-pimda-014-pekalongan-2026')
                    ->orWhere('slug', 'like', '%014%')
                    ->orWhere('title', 'like', '%PIMDA%014%')
                    ->orWhere('title', 'like', '%KEJURDA%11%PEKALONGAN%')
                    ->orWhere('title', 'like', '%TAPAK SUCI%014%')
                    ->first();

                if ($k11Ev) {
                    $docs = is_array($k11Ev->documents) ? $k11Ev->documents : [];
                    $docs['archive_medal_rekap'] = $k11Data;
                    $updates = [
                        'status' => 'finished',
                        'status_label' => 'Selesai',
                        'documents' => $docs,
                    ];
                    if ((int) ($k11Ev->contingents_count ?? 0) <= 0 && $k11Contingents > 0) {
                        $updates['contingents_count'] = $k11Contingents;
                    }
                    $k11Ev->update($updates);
                } else {
                    Event::create([
                        'slug' => 'kejurda-11-tapak-suci-pimda-014-pekalongan-2026',
                        'title' => 'KEJURDA 11 TAPAK SUCI PIMDA 014 KAB. PEKALONGAN 2026',
                        'organizer' => 'PIMDA 014 Tapak Suci Putera Muhammadiyah Kab. Pekalongan',
                        'level' => 'Kabupaten · Kejurda Tapak Suci',
                        'status' => 'finished',
                        'status_label' => 'Selesai',
                        'date_display' => '26 Desember 2026',
                        'reg_deadline' => '2026-12-26 08:00:00',
                        'reg_deadline_display' => '24 Desember 2026',
                        'tm_date' => '25 Desember 2026',
                        'venue' => 'Kab. Pekalongan, Jawa Tengah',
                        'city' => 'Kab. Pekalongan',
                        'athletes_count' => 269,
                        'contingents_count' => $k11Contingents,
                        'arenas' => 2,
                        'rules' => 'Peraturan Pertandingan Tapak Suci / IPSI · Digital Scoring & VAR 818project',
                        'fee_tanding' => 0,
                        'fee_seni' => 0,
                        'fee_kontingen' => 0,
                        'bank_name' => 'Panitia Kejurda 11 PIMDA 014',
                        'bank_acc' => '-',
                        'bank_holder' => 'PIMDA 014 Kab. Pekalongan',
                        'poster_accent' => 'linear-gradient(135deg, #7f1d1d 0%, #0f172a 55%, #b45309 100%)',
                        'excerpt' => 'Kejurda 11 Tapak Suci PIMDA 014 Kab. Pekalongan 2026 telah selesai (4 jenjang · 269 medali: 73 Emas, 73 Perak, 123 Perunggu). Juara Umum 1: SDM TANJUNGKULON (10 Emas, 5 Perak, 5 Perunggu), #2 IMBS MIFTAHUL ULUM (8 Emas, 12 Perak, 6 Perunggu), #3 MUHAMKA TEAM (5 Emas, 4 Perak, 2 Perunggu).',
                        'description' => 'Kejuaraan Daerah (Kejurda) 11 Tapak Suci Putera Muhammadiyah PIMDA 014 Kabupaten Pekalongan Tahun 2026 telah resmi selesai diselenggarakan pada 26 Desember 2026 meliputi 4 jenjang pertandingan (Usia Dini, Pra Remaja, Remaja, dan Dewasa) dengan total 269 medali terdistribusi (73 Emas, 73 Perak, 123 Perunggu).',
                        'documents' => [
                            'archive_medal_rekap' => $k11Data,
                        ],
                        'requirements' => [
                            'Kejuaraan telah selesai dilaksanakan pada 26 Desember 2026.',
                            'Total medali resmi: 73 Emas, 73 Perak, dan 123 Perunggu (269 Medali) pada 4 jenjang pertandingan.',
                        ],
                    ]);
                }
            }
        }

        // 4j. Import Official Multi-Jenjang Medal Rekap for PIALA BUPATI SH CUP 4 CABANG DEMAK 2026
        $pshtDemakMedalPath = database_path('seeders/psht_cup_4_demak_2026_medals.json');
        if (file_exists($pshtDemakMedalPath)) {
            $shdData = json_decode(file_get_contents($pshtDemakMedalPath), true);
            if (is_array($shdData)) {
                $shdContingents = count($shdData['categories'][0]['rows'] ?? []);
                $shdEv = Event::where('slug', 'piala-bupati-sh-cup-4-cabang-demak-2026')
                    ->orWhere('slug', 'like', '%sh-cup%demak%')
                    ->orWhere('slug', 'like', '%psht%demak%')
                    ->orWhere('title', 'like', '%SH CUP%DEMAK%')
                    ->orWhere('title', 'like', '%PSHT%DEMAK%')
                    ->first();

                if ($shdEv) {
                    $docs = is_array($shdEv->documents) ? $shdEv->documents : [];
                    $docs['archive_medal_rekap'] = $shdData;
                    $updates = [
                        'status' => 'finished',
                        'status_label' => 'Selesai',
                        'documents' => $docs,
                    ];
                    if ((int) ($shdEv->contingents_count ?? 0) <= 0 && $shdContingents > 0) {
                        $updates['contingents_count'] = $shdContingents;
                    }
                    $shdEv->update($updates);
                } else {
                    Event::create([
                        'slug' => 'piala-bupati-sh-cup-4-cabang-demak-2026',
                        'title' => 'KEJUARAAN PENCAK SILAT PIALA BUPATI SH CUP 4 CABANG DEMAK 2026',
                        'organizer' => 'PSHT Cabang Demak · Pengkab IPSI Demak',
                        'level' => 'Kabupaten · Piala Bupati Demak',
                        'status' => 'finished',
                        'status_label' => 'Selesai',
                        'date_display' => '26 – 27 Desember 2026',
                        'reg_deadline' => '2026-12-25 23:59:59',
                        'reg_deadline_display' => '24 Desember 2026',
                        'tm_date' => '25 Desember 2026',
                        'venue' => 'GOR Kalijaga Demak',
                        'city' => 'Demak',
                        'athletes_count' => 165,
                        'contingents_count' => $shdContingents,
                        'arenas' => 2,
                        'rules' => 'Peraturan Pertandingan IPSI · Digital Scoring & VAR 818project',
                        'fee_tanding' => 0,
                        'fee_seni' => 0,
                        'fee_kontingen' => 0,
                        'bank_name' => 'Panitia SH Cup 4 Demak',
                        'bank_acc' => '-',
                        'bank_holder' => 'PSHT Cabang Demak',
                        'poster_accent' => 'linear-gradient(135deg, #0f172a 0%, #991b1b 55%, #b45309 100%)',
                        'excerpt' => 'Kejuaraan Pencak Silat Piala Bupati SH Cup 4 Cabang Demak 2026 di GOR Kalijaga Demak telah selesai (4 jenjang · 165 medali: 78 Emas, 57 Perak, 30 Perunggu). Juara Umum 1: TANGKIS (16 Emas, 9 Perak, 3 Perunggu), #2 SH TERATE SMA NEGERI 3 PATI (13 Emas, 1 Perak), #3 SASANA SATRIA TERATE (10 Emas, 9 Perak).',
                        'description' => 'Kejuaraan Pencak Silat Piala Bupati SH Cup 4 Cabang Demak Tahun 2026 telah resmi selesai diselenggarakan pada 26 – 27 Desember 2026 di GOR Kalijaga Demak meliputi 4 jenjang pertandingan (Usia Dini, Pra Remaja, Remaja, dan Dewasa) dengan 25 kontingen peraih medali (78 Emas, 57 Perak, 30 Perunggu).',
                        'documents' => [
                            'archive_medal_rekap' => $shdData,
                        ],
                        'requirements' => [
                            'Kejuaraan telah selesai dilaksanakan pada 26 – 27 Desember 2026 di GOR Kalijaga Demak.',
                            'Total medali resmi: 78 Emas, 57 Perak, dan 30 Perunggu (165 Medali) pada 4 jenjang pertandingan.',
                        ],
                    ]);
                }
            }
        }

        // 4k. Import Official Multi-Jenjang Medal Rekap for BEKASI CHAMPIONSHIP 3 2026
        $bekasi3MedalPath = database_path('seeders/bekasi_championship_3_2026_medals.json');
        if (file_exists($bekasi3MedalPath)) {
            $bc3Data = json_decode(file_get_contents($bekasi3MedalPath), true);
            $bc3Ev = Event::where('slug', 'bekasi-championship-3-2026')->first();
            if ($bc3Ev && is_array($bc3Data)) {
                $docs = is_array($bc3Ev->documents) ? $bc3Ev->documents : [];
                $docs['archive_medal_rekap'] = $bc3Data;
                $bc3Contingents = count($bc3Data['categories'][0]['rows'] ?? []);
                $updates = [
                    'status' => 'finished',
                    'status_label' => 'Selesai',
                    'documents' => $docs,
                ];
                if ($bc3Contingents > 0) {
                    $updates['contingents_count'] = $bc3Contingents;
                }
                $bc3Ev->update($updates);
            }
        }

        // 4l. Import Official Multi-Jenjang Medal Rekap for DANDIM CUP II KAB. JEPARA 2026
        $dandimMedalPath = database_path('seeders/dandim_cup_jepara_2026_medals.json');
        if (file_exists($dandimMedalPath)) {
            $djData = json_decode(file_get_contents($dandimMedalPath), true);
            $djEv = Event::where('slug', 'dandim-cup-jepara-ii-2026')->first();
            if ($djEv && is_array($djData)) {
                $docs = is_array($djEv->documents) ? $djEv->documents : [];
                $docs['archive_medal_rekap'] = $djData;
                $djContingents = count($djData['categories'][0]['rows'] ?? []);
                $updates = [
                    'status' => 'finished',
                    'status_label' => 'Selesai',
                    'date_display' => '26 – 29 Desember 2026',
                    'excerpt' => 'Kejuaraan Pencak Silat Dandim Cup II Kab. Jepara 2026 di Gedung Wanita Jepara telah selesai (5 jenjang · 1.165 medali: 356 Emas, 347 Perak, 462 Perunggu). Juara Umum 1: PSHT CABANG JEPARA (89 Emas, 59 Perak, 81 Perunggu), #2 SMI KOMWIL JEPARA (88 Emas, 73 Perak, 66 Perunggu), #3 PAGAR NUSA JEPARA (51 Emas, 40 Perak, 59 Perunggu).',
                    'description' => 'Kejuaraan Pencak Silat Dandim Cup II Kabupaten Jepara Tahun 2026 telah resmi selesai diselenggarakan pada 26 – 29 Desember 2026 di Gedung Wanita, Kabupaten Jepara meliputi 5 jenjang pertandingan (Pra Usia Dini, Usia Dini 1, Usia Dini 2, Pre Remaja, dan Remaja) dengan 14 kontingen dan total 1.165 medali terdistribusi (356 Emas, 347 Perak, 462 Perunggu).',
                    'documents' => $docs,
                ];
                if ($djContingents > 0) {
                    $updates['contingents_count'] = $djContingents;
                }
                $djEv->update($updates);
            }
        }

        // 5. Akun Portal (RBAC): Super Admin, Admin 1 Event, Official — GANTI KATA SANDI SEBELUM PRODUKSI!
        $accounts = [
            ['name' => 'Super Admin 818', 'email' => 'superadmin@818project.com', 'password' => 'Super818#2026', 'role' => 'super_admin', 'phone' => '081575998118'],
            ['name' => 'Admin Event Kejurnas 3', 'email' => 'admin.kejurnas3@818project.com', 'password' => 'Admin818#2026', 'role' => 'event_admin', 'assigned_event_slug' => 'kejurnas-3-merpati-putih-2026'],
            ['name' => 'Official Demo Kontingen', 'email' => 'official@818project.com', 'password' => 'Official818#2026', 'role' => 'official', 'contingent' => 'KONTINGEN DEMO 818'],
        ];
        foreach ($accounts as $acc) {
            \App\Models\User::updateOrCreate(['email' => $acc['email']], $acc + ['password' => $acc['password']]);
        }

        // 6. VAR Logs
        if (VarLog::count() === 0) {
            VarLog::create(['logged_time' => '12:40:18', 'arena' => 'Arena A · Partai 024', 'cam' => 'CAM 1 + CAM 3', 'incident' => 'Verifikasi Jatuhan Sudut Biru (Ronde 2)', 'decision' => 'SAH (+3 Poin Biru)', 'status' => 'valid']);
            VarLog::create(['logged_time' => '12:34:05', 'arena' => 'Arena A · Partai 024', 'cam' => 'CAM 2 Sudut Biru', 'incident' => 'Dugaan Tendangan Masuk Saat Aba-Aba Berhenti', 'decision' => 'BATAL / TIDAK SAH', 'status' => 'invalid']);
        }
    }
}
