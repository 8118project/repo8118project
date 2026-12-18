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
        if (file_exists($flagFile)) {
            return;
        }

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
