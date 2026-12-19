<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EventMedia extends Model
{
    protected $table = 'event_media';

    protected $guarded = [];

    protected $hidden = ['content'];

    private static bool $tableChecked = false;

    public static function ensureTable(): void
    {
        if (self::$tableChecked) {
            return;
        }
        self::$tableChecked = true;

        if (Schema::hasTable('event_media')) {
            return;
        }

        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("
                CREATE TABLE IF NOT EXISTS `event_media` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `event_slug` VARCHAR(191) NULL,
                    `kind` VARCHAR(40) NOT NULL DEFAULT 'file',
                    `filename` VARCHAR(255) NOT NULL,
                    `mime_type` VARCHAR(120) NOT NULL DEFAULT 'application/octet-stream',
                    `size_bytes` INT UNSIGNED NOT NULL DEFAULT 0,
                    `content` LONGBLOB NOT NULL,
                    `created_at` TIMESTAMP NULL DEFAULT NULL,
                    `updated_at` TIMESTAMP NULL DEFAULT NULL,
                    INDEX `idx_event_media_slug_kind` (`event_slug`, `kind`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } else {
            DB::statement("
                CREATE TABLE IF NOT EXISTS event_media (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    event_slug VARCHAR(191) NULL,
                    kind VARCHAR(40) NOT NULL DEFAULT 'file',
                    filename VARCHAR(255) NOT NULL,
                    mime_type VARCHAR(120) NOT NULL DEFAULT 'application/octet-stream',
                    size_bytes INTEGER NOT NULL DEFAULT 0,
                    content BLOB NOT NULL,
                    created_at DATETIME NULL,
                    updated_at DATETIME NULL
                )
            ");
        }
    }

    public static function storeBinary(string $eventSlug, string $kind, string $filename, string $mimeType, string $binary): string
    {
        self::ensureTable();

        $media = self::create([
            'event_slug' => $eventSlug,
            'kind' => $kind,
            'filename' => $filename,
            'mime_type' => $mimeType,
            'size_bytes' => strlen($binary),
            'content' => $binary,
        ]);

        return 'media/file/' . $media->id . '/' . rawurlencode($filename);
    }
}
