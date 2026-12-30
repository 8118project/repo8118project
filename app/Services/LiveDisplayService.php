<?php

namespace App\Services;

use App\Models\Event;
use App\Models\LiveMatch;
use Illuminate\Support\Str;

class LiveDisplayService
{
    private function storageDir(): string
    {
        $dir = storage_path('app/live-displays');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private function safeSlug(string $slug): string
    {
        $clean = Str::slug($slug);
        return $clean !== '' ? $clean : 'default';
    }

    public function statePath(string $slug): string
    {
        return $this->storageDir() . DIRECTORY_SEPARATOR . $this->safeSlug($slug) . '.json';
    }

    public function hasState(string $slug): bool
    {
        return is_file($this->statePath($slug));
    }

    public function getState(string $slug, ?Event $event = null): array
    {
        $path = $this->statePath($slug);
        if (is_file($path)) {
            $raw = @file_get_contents($path);
            $decoded = json_decode((string)$raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return $this->buildDefaultState($slug, $event);
    }

    public function buildDefaultState(string $slug, ?Event $event = null): array
    {
        $event = $event ?? Event::where('slug', $slug)->first();

        $liveMatches = LiveMatch::where('event_slug', $slug)
            ->orderByRaw("CASE status WHEN 'live' THEN 1 WHEN 'next' THEN 2 WHEN 'scheduled' THEN 3 ELSE 4 END")
            ->orderBy('arena')
            ->orderBy('match_number')
            ->take(4)
            ->get();

        $boxSettings = [];
        $boxes = [];

        if ($liveMatches->isNotEmpty()) {
            foreach ($liveMatches->values() as $idx => $m) {
                $k = (string)($idx + 1);
                $isSeni = stripos((string)$m->category, 'seni') !== false
                    || stripos((string)$m->source_app, 'seni') !== false;

                $gChar = $this->extractGelanggangChar((string)$m->arena, (string)($idx + 1));
                $partaiNum = $this->formatPartaiNumber((string)$m->match_number);

                $boxSettings[$k] = [
                    'name' => $m->arena . ' (' . ($isSeni ? 'Seni' : 'Tanding') . ')',
                    'type' => $isSeni ? 'seni' : 'tanding',
                    'zoom' => 100,
                    'auto_fit' => false,
                    'enabled' => true,
                    'show_frame' => false,
                ];

                if ($isSeni) {
                    $corner = strtolower((string)($m->winner_corner ?: 'blue')) === 'red' ? 'red' : 'blue';
                    $boxes[$k] = [
                        'type' => 'seni',
                        'gelanggang' => $gChar,
                        'partai' => $partaiNum,
                        'player_name' => $corner === 'red' ? $m->red_name : $m->blue_name,
                        'player_contingent' => $corner === 'red' ? $m->red_contingent : $m->blue_contingent,
                        'corner' => $corner,
                        'category' => $m->class_name ?: 'Tunggal',
                        'status' => $m->status,
                    ];
                } else {
                    $boxes[$k] = [
                        'type' => 'tanding',
                        'gelanggang' => $gChar,
                        'partai' => $partaiNum,
                        'blue_name' => $m->blue_name,
                        'blue_contingent' => $m->blue_contingent,
                        'blue_score' => (string)$m->blue_score,
                        'red_name' => $m->red_name,
                        'red_contingent' => $m->red_contingent,
                        'red_score' => (string)$m->red_score,
                        'winner' => $m->winner_corner ?? '',
                        'round' => (int)$m->round,
                        'class_name' => $m->class_name,
                        'status' => $m->status,
                    ];
                }
            }
            $boxesCount = max(1, min(8, $liveMatches->count()));
        } else {
            $boxesCount = 2;
            $boxSettings['1'] = [
                'name' => 'Gelanggang 1 (Tanding)',
                'type' => 'tanding',
                'zoom' => 100,
                'auto_fit' => false,
                'enabled' => true,
                'show_frame' => false,
            ];
            $boxSettings['2'] = [
                'name' => 'Gelanggang 2 (Seni)',
                'type' => 'seni',
                'zoom' => 100,
                'auto_fit' => false,
                'enabled' => true,
                'show_frame' => false,
            ];
            $boxes['1'] = [
                'type' => 'tanding',
                'gelanggang' => '1',
                'partai' => '000',
                'blue_name' => 'MENUNGGU SINKRONISASI',
                'blue_contingent' => '-',
                'blue_score' => '0',
                'red_name' => 'MENUNGGU SINKRONISASI',
                'red_contingent' => '-',
                'red_score' => '0',
                'winner' => '',
                'round' => 1,
                'status' => 'standby',
            ];
            $boxes['2'] = [
                'type' => 'seni',
                'gelanggang' => '2',
                'partai' => '000',
                'player_name' => 'MENUNGGU SINKRONISASI',
                'player_contingent' => '-',
                'corner' => 'blue',
                'category' => 'Tunggal',
                'status' => 'standby',
            ];
        }

        $logos = [];
        if ($event && !empty($event->logo_url)) {
            $logos[] = [
                'id' => 'event_logo',
                'name' => $event->title,
                'url' => $event->logo_url,
                'position' => 'left',
                'height' => 62,
                'active' => true,
            ];
        }

        return [
            'event_slug' => $slug,
            'source' => 'fallback',
            'general' => [
                'title' => strtoupper($event ? $event->title : 'LIVE DISPLAY PERTANDINGAN 818PROJECT'),
                'subtitle' => strtoupper($event ? trim($event->venue . '  ' . $event->date_display) : 'REALTIME DIGITAL SCORING & LIVE PARTAI'),
                'ticker_speed' => 45,
                'theme' => 'indigo',
                'title_align' => 'center',
                'title_size' => 26,
                'subtitle_size' => 15,
                'title_color' => '#ffffff',
                'header_height' => 82,
            ],
            'layout' => [
                'boxes_count' => $boxesCount,
                'two_box_direction' => 'vertical',
            ],
            'running_text' => [
                'JUNJUNG TINGGI SPORTIFITAS — LIVE REALTIME PERTANDINGAN BY 818PROJECT',
            ],
            'background' => [
                'enabled' => false,
                'image_url' => '',
                'opacity' => 45,
                'animation' => 'roll_left',
                'speed' => 45,
                'blur' => 3,
                'size_mode' => 'cover',
                'overlay_darkness' => 60,
            ],
            'logos' => $logos,
            'box_settings' => $boxSettings,
            'boxes' => $boxes,
            'updated_at' => time(),
        ];
    }

    public function saveFromPush(string $slug, array $payload): array
    {
        $safeSlug = $this->safeSlug($slug);
        $current = $this->hasState($safeSlug)
            ? $this->getState($safeSlug)
            : $this->buildDefaultState($safeSlug);

        // 1. Save uploaded base64 assets (logos / background from local display_app/uploads)
        $assetMap = [];
        if (!empty($payload['assets']) && is_array($payload['assets'])) {
            $assetMap = $this->storeUploadedAssets($safeSlug, $payload['assets']);
        }

        // 2. Merge display_app configuration sections
        foreach (['general', 'layout', 'running_text', 'background', 'logos', 'box_settings'] as $section) {
            if (array_key_exists($section, $payload) && is_array($payload[$section])) {
                $current[$section] = $payload[$section];
            }
        }

        // Rewrite relative "uploads/..." paths in background & logos to public URLs
        if (!empty($current['background']['image_url'])) {
            $current['background']['image_url'] = $this->rewriteAssetUrl($safeSlug, (string)$current['background']['image_url'], $assetMap);
        }
        if (!empty($current['logos']) && is_array($current['logos'])) {
            foreach ($current['logos'] as &$logo) {
                if (!empty($logo['url'])) {
                    $logo['url'] = $this->rewriteAssetUrl($safeSlug, (string)$logo['url'], $assetMap);
                }
            }
            unset($logo);
        }

        // 3. Merge live box payloads (boxes[1..8])
        if (!empty($payload['boxes']) && is_array($payload['boxes'])) {
            $existingBoxes = is_array($current['boxes'] ?? null) ? $current['boxes'] : [];
            foreach ($payload['boxes'] as $boxIdx => $boxData) {
                if (!is_array($boxData)) {
                    continue;
                }
                $k = (string)$boxIdx;
                $type = strtolower((string)($boxData['type'] ?? ($existingBoxes[$k]['type'] ?? 'tanding')));
                $type = $type === 'seni' ? 'seni' : 'tanding';

                if ($type === 'seni') {
                    $existingBoxes[$k] = [
                        'type' => 'seni',
                        'gelanggang' => (string)($boxData['gelanggang'] ?? '-'),
                        'partai' => $this->formatPartaiNumber((string)($boxData['partai'] ?? '000')),
                        'player_name' => (string)($boxData['player_name'] ?? '-'),
                        'player_contingent' => (string)($boxData['player_contingent'] ?? '-'),
                        'corner' => strtolower((string)($boxData['corner'] ?? 'blue')) === 'red' ? 'red' : 'blue',
                        'category' => (string)($boxData['category'] ?? 'Tunggal'),
                        'status' => (string)($boxData['status'] ?? 'live'),
                    ];
                } else {
                    $existingBoxes[$k] = [
                        'type' => 'tanding',
                        'gelanggang' => (string)($boxData['gelanggang'] ?? $k),
                        'partai' => $this->formatPartaiNumber((string)($boxData['partai'] ?? '000')),
                        'blue_name' => (string)($boxData['blue_name'] ?? ''),
                        'blue_contingent' => (string)($boxData['blue_contingent'] ?? ''),
                        'blue_score' => (string)($boxData['blue_score'] ?? '0'),
                        'red_name' => (string)($boxData['red_name'] ?? ''),
                        'red_contingent' => (string)($boxData['red_contingent'] ?? ''),
                        'red_score' => (string)($boxData['red_score'] ?? '0'),
                        'winner' => (string)($boxData['winner'] ?? ''),
                        'round' => (int)($boxData['round'] ?? 1),
                        'class_name' => (string)($boxData['class_name'] ?? ''),
                        'status' => (string)($boxData['status'] ?? 'live'),
                    ];
                }
            }
            $current['boxes'] = $existingBoxes;
        }

        $current['event_slug'] = $slug;
        $current['source'] = 'bridge_push';
        $current['updated_at'] = time();

        @file_put_contents(
            $this->statePath($safeSlug),
            json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        // Optional: also sync into live_matches table so cards below display stay updated
        if (!empty($payload['sync_matches']) && !empty($current['boxes'])) {
            $this->mirrorBoxesToLiveMatches($slug, $current['boxes'], $current['box_settings'] ?? []);
        }

        return $current;
    }

    private function storeUploadedAssets(string $safeSlug, array $assets): array
    {
        $publicDir = public_path('uploads/live-display/' . $safeSlug);
        if (!is_dir($publicDir)) {
            @mkdir($publicDir, 0775, true);
        }

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
        $map = [];

        foreach ($assets as $origPath => $dataUri) {
            if (!is_string($origPath) || !is_string($dataUri) || $dataUri === '') {
                continue;
            }
            $base = basename(str_replace('\\', '/', $origPath));
            $base = preg_replace('/[^a-zA-Z0-9._-]/', '_', $base);
            $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                continue;
            }

            $rawBytes = null;
            if (preg_match('#^data:[^;]+;base64,(.+)$#s', $dataUri, $m)) {
                $rawBytes = base64_decode($m[1], true);
            } else {
                $rawBytes = base64_decode($dataUri, true);
            }

            if ($rawBytes === false || $rawBytes === '' || strlen($rawBytes) > 8 * 1024 * 1024) {
                continue;
            }

            $dest = $publicDir . DIRECTORY_SEPARATOR . $base;
            if (@file_put_contents($dest, $rawBytes) !== false) {
                $publicUrl = '/uploads/live-display/' . $safeSlug . '/' . $base;
                $map[$origPath] = $publicUrl;
                $map['uploads/' . $base] = $publicUrl;
            }
        }

        return $map;
    }

    private function rewriteAssetUrl(string $safeSlug, string $url, array $assetMap): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }
        if (isset($assetMap[$trimmed])) {
            return $assetMap[$trimmed];
        }
        if (preg_match('#^(https?://|/)#i', $trimmed)) {
            return $trimmed;
        }
        if (str_starts_with($trimmed, 'uploads/')) {
            $base = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($trimmed));
            $candidate = public_path('uploads/live-display/' . $safeSlug . '/' . $base);
            if (is_file($candidate)) {
                return '/uploads/live-display/' . $safeSlug . '/' . $base;
            }
        }
        return $trimmed;
    }

    private function mirrorBoxesToLiveMatches(string $slug, array $boxes, array $boxSettings): void
    {
        foreach ($boxes as $k => $box) {
            $cfg = $boxSettings[$k] ?? [];
            if (isset($cfg['enabled']) && $cfg['enabled'] === false) {
                continue;
            }
            $arenaLabel = 'Gelanggang ' . ($box['gelanggang'] ?? $k);
            $matchKey = strtoupper($this->safeSlug($slug) . '-DISPLAY-BOX-' . $k);
            $isSeni = ($box['type'] ?? 'tanding') === 'seni';

            LiveMatch::updateOrCreate(
                ['match_key' => $matchKey],
                [
                    'event_slug' => $slug,
                    'arena' => $arenaLabel,
                    'match_number' => (string)($box['partai'] ?? '000'),
                    'category' => $isSeni ? 'Seni' : 'Tanding',
                    'class_name' => (string)($isSeni ? ($box['category'] ?? 'Seni') : ($box['class_name'] ?? 'Tanding')),
                    'stage' => 'Live Display',
                    'round' => (int)($box['round'] ?? 1),
                    'status' => ($box['status'] ?? 'live') === 'standby' ? 'scheduled' : 'live',
                    'blue_name' => $isSeni
                        ? (($box['corner'] ?? 'blue') === 'blue' ? (string)($box['player_name'] ?? '-') : '-')
                        : (string)($box['blue_name'] ?? '-'),
                    'blue_contingent' => $isSeni
                        ? (($box['corner'] ?? 'blue') === 'blue' ? (string)($box['player_contingent'] ?? '-') : '-')
                        : (string)($box['blue_contingent'] ?? '-'),
                    'blue_score' => $isSeni ? '-' : (string)($box['blue_score'] ?? '0'),
                    'red_name' => $isSeni
                        ? (($box['corner'] ?? 'blue') === 'red' ? (string)($box['player_name'] ?? '-') : '-')
                        : (string)($box['red_name'] ?? '-'),
                    'red_contingent' => $isSeni
                        ? (($box['corner'] ?? 'blue') === 'red' ? (string)($box['player_contingent'] ?? '-') : '-')
                        : (string)($box['red_contingent'] ?? '-'),
                    'red_score' => $isSeni ? '-' : (string)($box['red_score'] ?? '0'),
                    'timer_display' => 'LIVE',
                    'winner_corner' => !empty($box['winner']) ? strtolower((string)$box['winner']) : null,
                    'source_app' => $isSeni ? 'seni_2027_1' : 'tanding_2027_1',
                ]
            );
        }
    }

    private function extractGelanggangChar(string $arena, string $fallback = '1'): string
    {
        $trimmed = trim($arena);
        if (preg_match('/([0-9a-zA-Z])\s*$/', $trimmed, $m)) {
            return strtoupper($m[1]);
        }
        return $fallback;
    }

    private function formatPartaiNumber(string $val): string
    {
        $s = trim($val);
        if ($s === '' || $s === '-' || $s === '0') {
            return '000';
        }
        if (ctype_digit($s)) {
            return str_pad($s, 3, '0', STR_PAD_LEFT);
        }
        if (preg_match('/^(\d+)([a-zA-Z]+)$/', $s, $m)) {
            return str_pad($m[1], 3, '0', STR_PAD_LEFT) . strtoupper($m[2]);
        }
        return $s;
    }

    public function captureMetaPath(string $slug): string
    {
        return $this->storageDir() . DIRECTORY_SEPARATOR . $this->safeSlug($slug) . '_capture.json';
    }

    public function getCaptureInfo(string $slug): array
    {
        $safeSlug = $this->safeSlug($slug);
        $metaPath = $this->captureMetaPath($safeSlug);

        if (is_file($metaPath)) {
            $meta = json_decode((string)@file_get_contents($metaPath), true);
            if (is_array($meta) && !empty($meta['filename'])) {
                $full = public_path('uploads/live-capture/' . $meta['filename']);
                if (is_file($full)) {
                    $ts = (int)($meta['updated_at'] ?? filemtime($full));
                    return [
                        'has_capture' => true,
                        'updated_at' => $ts,
                        'server_time' => $meta['server_time'] ?? date('H:i:s', $ts),
                        'size_kb' => $meta['size_kb'] ?? (int)round(filesize($full) / 1024),
                        'image_url' => '/uploads/live-capture/' . $meta['filename'] . '?v=' . $ts,
                    ];
                }
            }
        }

        // Fallback check if file exists directly
        foreach (['jpg', 'webp', 'png'] as $ext) {
            $fname = $safeSlug . '.' . $ext;
            $full = public_path('uploads/live-capture/' . $fname);
            if (is_file($full)) {
                $ts = (int)@filemtime($full);
                return [
                    'has_capture' => true,
                    'updated_at' => $ts,
                    'server_time' => date('H:i:s', $ts),
                    'size_kb' => (int)round(filesize($full) / 1024),
                    'image_url' => '/uploads/live-capture/' . $fname . '?v=' . $ts,
                ];
            }
        }

        return [
            'has_capture' => false,
            'updated_at' => 0,
            'server_time' => now()->format('H:i:s'),
            'size_kb' => 0,
            'image_url' => null,
        ];
    }

    public function saveCaptureBytes(string $slug, string $rawBytes, string $ext = 'jpg'): array
    {
        $safeSlug = $this->safeSlug($slug);
        $ext = strtolower($ext);
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }

        $dir = public_path('uploads/live-capture');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $filename = $safeSlug . '.' . $ext;
        $dest = $dir . DIRECTORY_SEPARATOR . $filename;
        $tmp  = $dest . '.tmp.' . uniqid('', true);

        if (@file_put_contents($tmp, $rawBytes, LOCK_EX) === false) {
            throw new \RuntimeException('Gagal menulis file capture ke public/uploads/live-capture');
        }
        @rename($tmp, $dest);

        $ts = time();
        $sizeKb = max(1, (int)round(strlen($rawBytes) / 1024));
        $meta = [
            'event_slug' => $slug,
            'filename' => $filename,
            'updated_at' => $ts,
            'server_time' => now()->format('H:i:s'),
            'size_kb' => $sizeKb,
        ];
        @file_put_contents(
            $this->captureMetaPath($safeSlug),
            json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        return [
            'has_capture' => true,
            'updated_at' => $ts,
            'server_time' => $meta['server_time'],
            'size_kb' => $sizeKb,
            'image_url' => '/uploads/live-capture/' . $filename . '?v=' . $ts,
        ];
    }

    /**
     * List all active live captures (updated within $maxAgeSeconds, newest first).
     */
    public function listActiveCaptures(int $maxAgeSeconds = 86400): array
    {
        $dir = $this->storageDir();
        $files = @glob($dir . DIRECTORY_SEPARATOR . '*_capture.json') ?: [];
        $now = time();
        $items = [];

        foreach ($files as $metaPath) {
            $meta = json_decode((string)@file_get_contents($metaPath), true);
            if (!is_array($meta) || empty($meta['filename'])) {
                continue;
            }
            $full = public_path('uploads/live-capture/' . $meta['filename']);
            if (!is_file($full)) {
                continue;
            }
            $ts = (int)($meta['updated_at'] ?? filemtime($full));
            if ($maxAgeSeconds > 0 && ($now - $ts) > $maxAgeSeconds) {
                continue;
            }
            $slug = (string)($meta['event_slug'] ?? preg_replace('/_capture\.json$/', '', basename($metaPath)));
            $items[] = [
                'event_slug' => $slug,
                'updated_at' => $ts,
                'server_time' => $meta['server_time'] ?? date('H:i:s', $ts),
                'size_kb' => (int)($meta['size_kb'] ?? round(filesize($full) / 1024)),
                'image_url' => '/uploads/live-capture/' . $meta['filename'] . '?v=' . $ts,
            ];
        }

        usort($items, fn (array $a, array $b) => $b['updated_at'] <=> $a['updated_at']);
        return $items;
    }

    /**
     * Remove live capture files & metadata so the live display closes immediately.
     */
    public function clearCapture(string $slug): bool
    {
        $safeSlug = $this->safeSlug($slug);
        $removed = false;

        $metaPath = $this->captureMetaPath($safeSlug);
        if (is_file($metaPath)) {
            $meta = json_decode((string)@file_get_contents($metaPath), true);
            if (is_array($meta) && !empty($meta['filename'])) {
                $full = public_path('uploads/live-capture/' . basename((string)$meta['filename']));
                if (is_file($full) && @unlink($full)) {
                    $removed = true;
                }
            }
            if (@unlink($metaPath)) {
                $removed = true;
            }
        }

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $full = public_path('uploads/live-capture/' . $safeSlug . '.' . $ext);
            if (is_file($full) && @unlink($full)) {
                $removed = true;
            }
        }

        return $removed;
    }
}
