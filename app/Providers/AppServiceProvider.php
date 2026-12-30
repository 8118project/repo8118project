<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use PDO;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Only bootstrap runtime SQLite file when SQLite is the active driver
        if (config('database.default') === 'sqlite') {
            $liveDb = storage_path('app/live_818project.sqlite');
            $seedDb = database_path('database.sqlite');
            if (!file_exists($liveDb) && file_exists($seedDb)) {
                @mkdir(dirname($liveDb), 0755, true);
                @copy($seedDb, $liveDb);
            }
        }
    }

    public function boot(): void
    {
        // One-time automatic bootstrap when switching an empty MySQL database live (zero SSH needed)
        if (config('database.default') !== 'mysql') {
            return;
        }

        $flagFile = storage_path('app/.mysql_bootstrapped_v1');
        if (!file_exists($flagFile)) {
            try {
                if (!Schema::hasTable('events')) {
                    Artisan::call('migrate', ['--force' => true]);
                }

                if (Schema::hasTable('events') && DB::table('events')->count() === 0) {
                    $this->seedMysqlFromSqliteTemplate();
                }

                @mkdir(dirname($flagFile), 0755, true);
                @file_put_contents($flagFile, date('c'));
            } catch (Throwable $e) {
                // Do not crash requests if DB is momentarily unavailable
                report($e);
            }
        }

        // One-time sync for POPDA Pencak Silat Kabupaten Jepara 2026 stats, contingents, categories, 115 matches & 4 PDFs
        $popdaFlag = storage_path('app/.sync_popda_jepara_2026_v1');
        if (!file_exists($popdaFlag)) {
            try {
                $this->syncPopdaJepara2026();
                @mkdir(dirname($popdaFlag), 0755, true);
                @file_put_contents($popdaFlag, date('c'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        // One-time sync for Ronggolawe Tuban 2026 official multi-jenjang medal standings & 5 PDFs
        $ronggolaweFlag = storage_path('app/.sync_ronggolawe_medals_2026_v1');
        if (!file_exists($ronggolaweFlag)) {
            try {
                $this->syncRonggolaweMedals2026();
                @mkdir(dirname($ronggolaweFlag), 0755, true);
                @file_put_contents($ronggolaweFlag, date('c'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        // One-time sync for POPDA Pencak Silat Kab. Jepara 2026 final medal recap, 63 winners & 113 match scores
        $popdaMedalsFlag = storage_path('app/.sync_popda_jepara_medals_2026_v1');
        if (!file_exists($popdaMedalsFlag)) {
            try {
                $this->syncPopdaJeparaMedals2026();
                @mkdir(dirname($popdaMedalsFlag), 0755, true);
                @file_put_contents($popdaMedalsFlag, date('c'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        // One-time sync for Kejurda 11 Tapak Suci PIMDA 014 Kab. Pekalongan 2026 medal recap (4 jenjang)
        $kejurda11Flag = storage_path('app/.sync_kejurda11_pimda014_medals_2026_v1');
        if (!file_exists($kejurda11Flag)) {
            try {
                $this->syncKejurda11Pimda014Medals2026();
                @mkdir(dirname($kejurda11Flag), 0755, true);
                @file_put_contents($kejurda11Flag, date('c'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        // One-time sync for Piala Bupati SH Cup 4 Cabang Demak 2026 medal recap (4 jenjang)
        $pshtDemakFlag = storage_path('app/.sync_psht_cup_4_demak_medals_2026_v1');
        if (!file_exists($pshtDemakFlag)) {
            try {
                $this->syncPshtCup4DemakMedals2026();
                @mkdir(dirname($pshtDemakFlag), 0755, true);
                @file_put_contents($pshtDemakFlag, date('c'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        // One-time sync for Bekasi Championship 3 2026 official multi-jenjang medal recap (Overall + 4 Jenjang)
        $bekasi3Flag = storage_path('app/.sync_bekasi_championship_3_medals_2026_v1');
        if (!file_exists($bekasi3Flag)) {
            try {
                $this->syncBekasiChampionship3Medals2026();
                @mkdir(dirname($bekasi3Flag), 0755, true);
                @file_put_contents($bekasi3Flag, date('c'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        // One-time sync for Dandim Cup II Kab. Jepara 2026 official multi-jenjang medal recap (Overall + 3 Kategori Jenjang)
        $dandimJeparaFlag = storage_path('app/.sync_dandim_cup_jepara_medals_2026_v1');
        if (!file_exists($dandimJeparaFlag)) {
            try {
                $this->syncDandimCupJeparaMedals2026();
                @mkdir(dirname($dandimJeparaFlag), 0755, true);
                @file_put_contents($dandimJeparaFlag, date('c'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        // One-time zero-SSH column upgrade for registrations (billing, payment status & athlete documents)
        $regBillingFlag = storage_path('app/.migrate_reg_billing_docs_v1');
        if (!file_exists($regBillingFlag)) {
            try {
                $this->ensureRegistrationBillingColumns();
                @mkdir(dirname($regBillingFlag), 0755, true);
                @file_put_contents($regBillingFlag, date('c'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        // One-time zero-SSH column upgrade for DATA UTAMA fields (age, height, competition_type)
        $regDataUtamaFlag = storage_path('app/.migrate_reg_data_utama_v1');
        if (!file_exists($regDataUtamaFlag)) {
            try {
                $this->ensureRegistrationDataUtamaColumns();
                @mkdir(dirname($regDataUtamaFlag), 0755, true);
                @file_put_contents($regDataUtamaFlag, date('c'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        // One-time zero-SSH upgrade for Master Athlete Profiles (NIK) & Custom Fields
        $profilesFlag = storage_path('app/.migrate_athlete_profiles_v1');
        if (!file_exists($profilesFlag)) {
            try {
                $this->ensureAthleteProfilesAndCustomFields();
                @mkdir(dirname($profilesFlag), 0755, true);
                @file_put_contents($profilesFlag, date('c'));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    private function ensureAthleteProfilesAndCustomFields(): void
    {
        if (!Schema::hasTable('athlete_profiles')) {
            Schema::create('athlete_profiles', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('nik', 32)->unique();
                $table->string('name', 140);
                $table->string('birth_date', 30)->nullable();
                $table->string('gender', 20)->default('Putra');
                $table->string('school', 140)->nullable();
                $table->string('default_contingent', 140)->nullable()->index();
                $table->text('permanent_docs')->nullable();
                $table->unsignedBigInteger('created_by_user_id')->nullable()->index();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('registrations')) {
            Schema::table('registrations', function (\Illuminate\Database\Schema\Blueprint $table) {
                if (!Schema::hasColumn('registrations', 'nik')) {
                    $table->string('nik', 32)->nullable()->index()->after('user_id');
                }
                if (!Schema::hasColumn('registrations', 'athlete_profile_id')) {
                    $table->unsignedBigInteger('athlete_profile_id')->nullable()->index()->after('nik');
                }
                if (!Schema::hasColumn('registrations', 'custom_fields_json')) {
                    $table->text('custom_fields_json')->nullable()->after('documents_json');
                }
            });
        }
    }

    private function ensureRegistrationDataUtamaColumns(): void
    {
        if (!Schema::hasTable('registrations')) {
            return;
        }
        Schema::table('registrations', function (\Illuminate\Database\Schema\Blueprint $table) {
            if (!Schema::hasColumn('registrations', 'age')) {
                $table->string('age', 30)->nullable()->after('birth_date');
            }
            if (!Schema::hasColumn('registrations', 'height')) {
                $table->string('height', 30)->nullable()->after('age');
            }
            if (!Schema::hasColumn('registrations', 'competition_type')) {
                $table->string('competition_type', 40)->default('PEMASALAN')->index()->after('class_name');
            }
        });
    }

    private function ensureRegistrationBillingColumns(): void
    {
        if (!Schema::hasTable('registrations')) {
            return;
        }
        Schema::table('registrations', function (\Illuminate\Database\Schema\Blueprint $table) {
            if (!Schema::hasColumn('registrations', 'birth_date')) {
                $table->string('birth_date', 30)->nullable()->after('weight');
            }
            if (!Schema::hasColumn('registrations', 'fee_amount')) {
                $table->unsignedInteger('fee_amount')->default(0)->after('payment_proof');
            }
            if (!Schema::hasColumn('registrations', 'paid_amount')) {
                $table->unsignedInteger('paid_amount')->default(0)->after('fee_amount');
            }
            if (!Schema::hasColumn('registrations', 'payment_status')) {
                $table->string('payment_status', 30)->default('Belum Bayar')->index()->after('paid_amount');
            }
            if (!Schema::hasColumn('registrations', 'payment_note')) {
                $table->string('payment_note', 255)->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('registrations', 'documents_json')) {
                $table->text('documents_json')->nullable()->after('payment_note');
            }
        });
    }

    private function syncPopdaJeparaMedals2026(): void
    {
        if (!Schema::hasTable('events')) {
            return;
        }
        $medalsPath = database_path('seeders/popda_kab_jepara_2026_medals.json');
        $popdaPath = database_path('seeders/popda_kab_jepara_2026.json');
        if (!file_exists($medalsPath)) {
            return;
        }
        $rekap = json_decode((string) file_get_contents($medalsPath), true);
        if (!is_array($rekap)) {
            return;
        }
        $popdaData = file_exists($popdaPath)
            ? json_decode((string) file_get_contents($popdaPath), true)
            : null;

        $ev = DB::table('events')->where('slug', 'popda-pencak-silat-kabupaten-jepara-2026')->first();
        if (!$ev) {
            $ev = DB::table('events')
                ->where('slug', 'like', '%popda%jepara%')
                ->orWhere('title', 'like', '%POPDA%JEPARA%')
                ->first();
        }
        if (!$ev) {
            return;
        }

        $docs = json_decode((string) ($ev->documents ?? '{}'), true);
        if (!is_array($docs)) {
            $docs = [];
        }
        $docs['upcoming_medal_rekap'] = $rekap;

        DB::table('events')->where('id', $ev->id)->update([
            'status' => 'finished',
            'status_label' => 'Selesai',
            'excerpt' => 'POPDA Kab. Jepara 2026 Cabor Pencak Silat telah selesai (113 partai · 63 medali: 16 Emas, 16 Perak, 31 Perunggu). Juara Umum Keseluruhan: SDIT AL ANWAR MAYONG JEPARA (3 Emas) & SMA NEGERI 1 WELAHAN (1 Emas, 2 Perak, 1 Perunggu).',
            'description' => 'Pekan Olahraga Pelajar Daerah (POPDA) Kabupaten Jepara Tahun 2026 Cabang Olahraga Pencak Silat diselenggarakan oleh DISDIKPORA Kab. Jepara bersama Pengkab IPSI Kab. Jepara pada 26 Desember 2026 di Gedung Wanita Kab. Jepara. Total 113 partai selesai dengan 63 medali terdistribusi (16 Emas, 16 Perak, 31 Perunggu) untuk 53 kontingen sekolah jenjang SD/MI, SMP/MTs, dan SMA/SMK/MA.',
            'documents' => json_encode($docs, JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);

        if (Schema::hasTable('live_matches') && is_array($popdaData) && !empty($popdaData['matches'])) {
            $slug = (string) $ev->slug;
            DB::table('live_matches')->where('event_slug', $slug)->delete();
            $now = now();
            foreach (array_chunk($popdaData['matches'], 100) as $chunk) {
                $rows = array_map(function ($m) use ($slug, $now) {
                    return [
                        'event_slug' => $slug,
                        'match_key' => (string) ($m['match_key'] ?? ''),
                        'arena' => (string) ($m['arena'] ?? ''),
                        'match_number' => (string) ($m['match_number'] ?? ''),
                        'category' => (string) ($m['category'] ?? (stripos((string) ($m['class_name'] ?? ''), 'JURUS') !== false ? 'Seni' : 'Tanding')),
                        'class_name' => (string) ($m['class_name'] ?? ''),
                        'stage' => (string) ($m['stage'] ?? 'Final'),
                        'round' => (int) ($m['round'] ?? 1),
                        'status' => (string) ($m['status'] ?? 'scheduled'),
                        'blue_name' => (string) ($m['blue_name'] ?? '-'),
                        'blue_contingent' => (string) ($m['blue_contingent'] ?? '-'),
                        'blue_score' => (string) ($m['blue_score'] ?? '0'),
                        'red_name' => (string) ($m['red_name'] ?? '-'),
                        'red_contingent' => (string) ($m['red_contingent'] ?? '-'),
                        'red_score' => (string) ($m['red_score'] ?? '0'),
                        'timer_display' => (string) ($m['timer_display'] ?? '02:00'),
                        'winner_corner' => $m['winner_corner'] ?? null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }, $chunk);
                DB::table('live_matches')->insert($rows);
            }
        }
    }

    private function syncKejurda11Pimda014Medals2026(): void
    {
        if (!Schema::hasTable('events')) {
            return;
        }
        $jsonPath = database_path('seeders/kejurda_11_pimda_014_pekalongan_2026_medals.json');
        if (!file_exists($jsonPath)) {
            return;
        }
        $rekap = json_decode((string) file_get_contents($jsonPath), true);
        if (!is_array($rekap)) {
            return;
        }

        $overallRows = $rekap['categories'][0]['rows'] ?? [];
        $contingentCount = count($overallRows);

        $ev = DB::table('events')
            ->where('slug', 'kejurda-11-tapak-suci-pimda-014-pekalongan-2026')
            ->orWhere('slug', 'like', '%014%')
            ->orWhere('title', 'like', '%PIMDA%014%')
            ->orWhere('title', 'like', '%KEJURDA%11%PEKALONGAN%')
            ->orWhere('title', 'like', '%TAPAK SUCI%014%')
            ->first();

        if ($ev) {
            $docs = json_decode((string) ($ev->documents ?? '{}'), true);
            if (!is_array($docs)) {
                $docs = [];
            }
            $docs['archive_medal_rekap'] = $rekap;

            $updates = [
                'status' => 'finished',
                'status_label' => 'Selesai',
                'documents' => json_encode($docs, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ];
            if ((int) ($ev->contingents_count ?? 0) <= 0 && $contingentCount > 0) {
                $updates['contingents_count'] = $contingentCount;
            }
            DB::table('events')->where('id', $ev->id)->update($updates);
            return;
        }

        DB::table('events')->insert([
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
            'contingents_count' => $contingentCount,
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
            'documents' => json_encode(['archive_medal_rekap' => $rekap], JSON_UNESCAPED_UNICODE),
            'requirements' => json_encode([
                'Kejuaraan telah selesai dilaksanakan pada 26 Desember 2026.',
                'Total medali resmi: 73 Emas, 73 Perak, dan 123 Perunggu (269 Medali) pada 4 jenjang pertandingan.',
            ], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function syncPshtCup4DemakMedals2026(): void
    {
        if (!Schema::hasTable('events')) {
            return;
        }
        $jsonPath = database_path('seeders/psht_cup_4_demak_2026_medals.json');
        if (!file_exists($jsonPath)) {
            return;
        }
        $rekap = json_decode((string) file_get_contents($jsonPath), true);
        if (!is_array($rekap)) {
            return;
        }

        $overallRows = $rekap['categories'][0]['rows'] ?? [];
        $contingentCount = count($overallRows);

        $ev = DB::table('events')
            ->where('slug', 'piala-bupati-sh-cup-4-cabang-demak-2026')
            ->orWhere('slug', 'like', '%sh-cup%demak%')
            ->orWhere('slug', 'like', '%psht%demak%')
            ->orWhere('title', 'like', '%SH CUP%DEMAK%')
            ->orWhere('title', 'like', '%PSHT%DEMAK%')
            ->first();

        if ($ev) {
            $docs = json_decode((string) ($ev->documents ?? '{}'), true);
            if (!is_array($docs)) {
                $docs = [];
            }
            $docs['archive_medal_rekap'] = $rekap;

            $updates = [
                'status' => 'finished',
                'status_label' => 'Selesai',
                'documents' => json_encode($docs, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ];
            if ((int) ($ev->contingents_count ?? 0) <= 0 && $contingentCount > 0) {
                $updates['contingents_count'] = $contingentCount;
            }
            DB::table('events')->where('id', $ev->id)->update($updates);
            return;
        }

        DB::table('events')->insert([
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
            'contingents_count' => $contingentCount,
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
            'documents' => json_encode(['archive_medal_rekap' => $rekap], JSON_UNESCAPED_UNICODE),
            'requirements' => json_encode([
                'Kejuaraan telah selesai dilaksanakan pada 26 – 27 Desember 2026 di GOR Kalijaga Demak.',
                'Total medali resmi: 78 Emas, 57 Perak, dan 30 Perunggu (165 Medali) pada 4 jenjang pertandingan.',
            ], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function syncRonggolaweMedals2026(): void
    {
        if (!Schema::hasTable('events')) {
            return;
        }
        $jsonPath = database_path('seeders/ronggolawe_tuban_2026_medals.json');
        if (!file_exists($jsonPath)) {
            return;
        }
        $rekap = json_decode((string) file_get_contents($jsonPath), true);
        if (!is_array($rekap)) {
            return;
        }

        $ev = DB::table('events')->where('slug', 'ronggolawe-tuban-2026')->first();
        if (!$ev) {
            return;
        }

        $docs = json_decode((string) ($ev->documents ?? '{}'), true);
        if (!is_array($docs)) {
            $docs = [];
        }
        $docs['archive_medal_rekap'] = $rekap;
        $docs['medal_files'] = [
            ['label' => 'Rekap Medali Keseluruhan (Overall — 155 Kontingen)', 'path' => 'assets/docs/ronggolawe-tuban-2026/rekap-medali-keseluruhan-overall.pdf', 'ext' => 'PDF', 'size_kb' => 3430],
            ['label' => 'Rekap Medali Usia Dini (4 Jenjang)', 'path' => 'assets/docs/ronggolawe-tuban-2026/rekap-medali-usia-dini.pdf', 'ext' => 'PDF', 'size_kb' => 1300],
            ['label' => 'Rekap Medali Pra Remaja', 'path' => 'assets/docs/ronggolawe-tuban-2026/rekap-medali-pra-remaja.pdf', 'ext' => 'PDF', 'size_kb' => 1101],
            ['label' => 'Rekap Medali Remaja & Remaja Prestasi', 'path' => 'assets/docs/ronggolawe-tuban-2026/rekap-medali-remaja.pdf', 'ext' => 'PDF', 'size_kb' => 2117],
            ['label' => 'Rekap Medali Dewasa & Dewasa Prestasi', 'path' => 'assets/docs/ronggolawe-tuban-2026/rekap-medali-dewasa.pdf', 'ext' => 'PDF', 'size_kb' => 1473],
        ];

        DB::table('events')->where('id', $ev->id)->update([
            'status' => 'finished',
            'status_label' => 'Selesai',
            'documents' => json_encode($docs, JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);
    }

    private function syncBekasiChampionship3Medals2026(): void
    {
        if (!Schema::hasTable('events')) {
            return;
        }
        $jsonPath = database_path('seeders/bekasi_championship_3_2026_medals.json');
        if (!file_exists($jsonPath)) {
            return;
        }
        $rekap = json_decode((string) file_get_contents($jsonPath), true);
        if (!is_array($rekap)) {
            return;
        }

        $ev = DB::table('events')
            ->where('slug', 'bekasi-championship-3-2026')
            ->orWhere('title', 'like', '%BEKASI CHAMPIONSHIP 3%')
            ->first();
        if (!$ev) {
            return;
        }

        $docs = json_decode((string) ($ev->documents ?? '{}'), true);
        if (!is_array($docs)) {
            $docs = [];
        }
        $docs['archive_medal_rekap'] = $rekap;

        $contingentCount = count($rekap['categories'][0]['rows'] ?? []);
        $updates = [
            'status' => 'finished',
            'status_label' => 'Selesai',
            'documents' => json_encode($docs, JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ];
        if ($contingentCount > 0) {
            $updates['contingents_count'] = $contingentCount;
        }

        DB::table('events')->where('id', $ev->id)->update($updates);
    }

    private function syncDandimCupJeparaMedals2026(): void
    {
        if (!Schema::hasTable('events')) {
            return;
        }
        $jsonPath = database_path('seeders/dandim_cup_jepara_2026_medals.json');
        if (!file_exists($jsonPath)) {
            return;
        }
        $rekap = json_decode((string) file_get_contents($jsonPath), true);
        if (!is_array($rekap)) {
            return;
        }

        $ev = DB::table('events')
            ->where('slug', 'dandim-cup-jepara-ii-2026')
            ->orWhere('title', 'like', '%DANDIM CUP%JEPARA%')
            ->first();
        if (!$ev) {
            return;
        }

        $docs = json_decode((string) ($ev->documents ?? '{}'), true);
        if (!is_array($docs)) {
            $docs = [];
        }
        $docs['archive_medal_rekap'] = $rekap;

        $contingentCount = count($rekap['categories'][0]['rows'] ?? []);
        $updates = [
            'status' => 'finished',
            'status_label' => 'Selesai',
            'date_display' => '26 – 29 Desember 2026',
            'excerpt' => 'Kejuaraan Pencak Silat Dandim Cup II Kab. Jepara 2026 di Gedung Wanita Jepara telah selesai (5 jenjang · 1.165 medali: 356 Emas, 347 Perak, 462 Perunggu). Juara Umum 1: PSHT CABANG JEPARA (89 Emas, 59 Perak, 81 Perunggu), #2 SMI KOMWIL JEPARA (88 Emas, 73 Perak, 66 Perunggu), #3 PAGAR NUSA JEPARA (51 Emas, 40 Perak, 59 Perunggu).',
            'description' => 'Kejuaraan Pencak Silat Dandim Cup II Kabupaten Jepara Tahun 2026 telah resmi selesai diselenggarakan pada 26 – 29 Desember 2026 di Gedung Wanita, Kabupaten Jepara meliputi 5 jenjang pertandingan (Pra Usia Dini, Usia Dini 1, Usia Dini 2, Pre Remaja, dan Remaja) dengan 14 kontingen dan total 1.165 medali terdistribusi (356 Emas, 347 Perak, 462 Perunggu).',
            'documents' => json_encode($docs, JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ];
        if ($contingentCount > 0) {
            $updates['contingents_count'] = $contingentCount;
        }

        DB::table('events')->where('id', $ev->id)->update($updates);
    }

    private function syncPopdaJepara2026(): void
    {
        if (!Schema::hasTable('events')) {
            return;
        }
        $jsonPath = database_path('seeders/popda_kab_jepara_2026.json');
        if (!file_exists($jsonPath)) {
            return;
        }
        $data = json_decode((string) file_get_contents($jsonPath), true);
        if (!is_array($data)) {
            return;
        }

        $ev = DB::table('events')->where('slug', 'popda-pencak-silat-kabupaten-jepara-2026')->first();
        if (!$ev) {
            $ev = DB::table('events')
                ->where('slug', 'like', '%popda%jepara%')
                ->orWhere('title', 'like', '%POPDA%JEPARA%')
                ->first();
        }
        if (!$ev) {
            return;
        }

        $docs = json_decode((string) ($ev->documents ?? '{}'), true);
        if (!is_array($docs)) {
            $docs = [];
        }
        $docs['upcoming_stats'] = $data['upcoming_stats'] ?? [];
        $docs['upcoming_contingents'] = $data['upcoming_contingents'] ?? [];
        $docs['upcoming_categories'] = $data['upcoming_categories'] ?? [];
        $docs['schedule_files'] = [
            ['label' => 'Bagan Pertandingan & Pool Lengkap (SD/MI, SMP/MTs, SMA/SMK)', 'path' => 'assets/docs/bagan-popda-kab-jepara-2026.pdf', 'ext' => 'PDF', 'size_kb' => 2886],
            ['label' => 'Jadwal Pertandingan Jenjang SD / MI', 'path' => 'assets/docs/jadwal-sd-mi-popda-kab-jepara-2026.pdf', 'ext' => 'PDF', 'size_kb' => 3123],
            ['label' => 'Jadwal Pertandingan Jenjang SMP / MTs', 'path' => 'assets/docs/jadwal-smp-mts-popda-kab-jepara-2026.pdf', 'ext' => 'PDF', 'size_kb' => 3134],
            ['label' => 'Jadwal Pertandingan Jenjang SMA / SMK / MA', 'path' => 'assets/docs/jadwal-sma-smk-popda-kab-jepara-2026.pdf', 'ext' => 'PDF', 'size_kb' => 2587],
        ];

        DB::table('events')->where('id', $ev->id)->update([
            'status' => 'upcoming',
            'status_label' => 'Pendaftaran Ditutup',
            'athletes_count' => (int) ($data['upcoming_stats']['athletes'] ?? 125),
            'contingents_count' => (int) ($data['upcoming_stats']['contingents'] ?? 90),
            'arenas' => (int) ($data['upcoming_stats']['arenas'] ?? 2),
            'documents' => json_encode($docs, JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);

        if (Schema::hasTable('live_matches') && !empty($data['matches'])) {
            $slug = (string) $ev->slug;
            DB::table('live_matches')->where('event_slug', $slug)->delete();
            $now = now();
            foreach (array_chunk($data['matches'], 100) as $chunk) {
                $rows = array_map(function ($m) use ($slug, $now) {
                    $m['event_slug'] = $slug;
                    $m['created_at'] = $now;
                    $m['updated_at'] = $now;
                    return $m;
                }, $chunk);
                DB::table('live_matches')->insert($rows);
            }
        }
    }

    private function seedMysqlFromSqliteTemplate(): void
    {
        $sqlitePath = file_exists(storage_path('app/live_818project.sqlite'))
            ? storage_path('app/live_818project.sqlite')
            : database_path('database.sqlite');

        if (!file_exists($sqlitePath)) {
            return;
        }

        $src = new PDO('sqlite:' . $sqlitePath);
        $src->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $dst = DB::connection()->getPdo();
        $dst->exec('SET FOREIGN_KEY_CHECKS=0');

        $tables = [
            'users',
            'events',
            'athletes',
            'news_articles',
            'registrations',
            'live_matches',
            'var_logs',
            'contact_messages',
        ];

        $hasLombokIv = false;
        foreach ($tables as $tbl) {
            if (!Schema::hasTable($tbl)) {
                continue;
            }
            $rows = $src->query("SELECT * FROM `{$tbl}`")->fetchAll(PDO::FETCH_ASSOC);
            if (empty($rows)) {
                continue;
            }

            $validCols = Schema::getColumnListing($tbl);
            $cols = array_values(array_intersect(array_keys($rows[0]), $validCols));
            $colList = implode(',', array_map(fn ($c) => "`{$c}`", $cols));
            $ph = implode(',', array_fill(0, count($cols), '?'));
            $stmt = $dst->prepare("INSERT IGNORE INTO `{$tbl}` ({$colList}) VALUES ({$ph})");

            foreach ($rows as $row) {
                if ($tbl === 'events') {
                    if (($row['slug'] ?? '') === 'kejuaraan-pencak-silat-ipsi-lombok-timur-championship-iv') {
                        $hasLombokIv = true;
                    }
                    // Ensure Ronggolawe Tuban has its full tables intact
                    if (($row['slug'] ?? '') === 'ronggolawe-tuban-2026') {
                        $docs = json_decode((string) ($row['documents'] ?? '{}'), true) ?: [];
                        if (empty($docs['upcoming_stats']['jenjang_detail'])) {
                            $seedFile = database_path('seeders/ronggolawe_tuban_2026.json');
                            if (file_exists($seedFile)) {
                                $seedData = json_decode((string) file_get_contents($seedFile), true);
                                if (!empty($seedData['upcoming_stats'])) {
                                    $docs['upcoming_stats'] = $seedData['upcoming_stats'];
                                }
                                if (!empty($seedData['upcoming_contingents'])) {
                                    $docs['upcoming_contingents'] = $seedData['upcoming_contingents'];
                                }
                                $row['documents'] = json_encode($docs, JSON_UNESCAPED_UNICODE);
                            }
                        }
                    }
                }
                $vals = array_map(fn ($c) => $row[$c], $cols);
                $stmt->execute($vals);
            }
        }

        // Ensure IPSI Lombok Timur Championship IV is synced to MySQL as well
        if (!$hasLombokIv) {
            $lombokFile = database_path('seeders/ipsi_lombok_timur_iv_2026.json');
            if (file_exists($lombokFile)) {
                $row = json_decode((string) file_get_contents($lombokFile), true);
                if (is_array($row) && !empty($row['slug'])) {
                    $validCols = Schema::getColumnListing('events');
                    $cols = array_values(array_intersect(array_keys($row), $validCols));
                    $colList = implode(',', array_map(fn ($c) => "`{$c}`", $cols));
                    $ph = implode(',', array_fill(0, count($cols), '?'));
                    $stmt = $dst->prepare("INSERT IGNORE INTO `events` ({$colList}) VALUES ({$ph})");
                    $stmt->execute(array_map(fn ($c) => $row[$c], $cols));
                }
            }
        }

        $dst->exec('SET FOREIGN_KEY_CHECKS=1');
    }
}
