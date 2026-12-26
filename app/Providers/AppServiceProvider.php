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
