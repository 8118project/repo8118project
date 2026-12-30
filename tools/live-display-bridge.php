<?php
/**
 * 818project — Local GOR Live Display Bridge (Mode Laptop -> Server 192.168.0.60 -> Web Online)
 *
 * Dijalankan di LAPTOP yang terhubung ke:
 *   1. Jaringan LAN GOR (bisa buka http://192.168.0.60/display_app/display)
 *   2. Internet (tethering HP / WiFi internet untuk kirim ke https://818-project.com)
 *
 * PC 192.168.0.60 TIDAK perlu internet dan TIDAK perlu diutak-atik!
 *
 * Cara pakai:
 *   php live-display-bridge.php --display-url=http://192.168.0.60/display_app --event=slug-event-anda
 */

if (PHP_SAPI !== 'cli') {
    exit("Script ini harus dijalankan via CLI (Command Prompt / PowerShell).\n");
}

$config = [
    'target'       => 'https://818-project.com/api/v1/sync/display',
    'key'          => '818PROJECT-LIVE-SYNC-KEY-2026',
    'event'        => 'piala-panglima-nusantara-cup-2026',
    'display_url'  => 'http://192.168.0.60/display_app',
    'display_dir'  => '', // Opsional: jika ingin baca file lokal langsung
    'interval_ms'  => 1500,
    'sync_matches' => true,
    'heartbeat_s'  => 30,
];

foreach ($argv as $idx => $arg) {
    if ($idx === 0) continue;
    if (preg_match('/^--([a-z0-9_-]+)=(.*)$/i', $arg, $m)) {
        $k = strtolower($m[1]);
        $v = trim($m[2], "\"'");
        if ($k === 'target') $config['target'] = $v;
        elseif ($k === 'key') $config['key'] = $v;
        elseif ($k === 'event') $config['event'] = $v;
        elseif ($k === 'display-url') $config['display_url'] = rtrim($v, '/');
        elseif ($k === 'display-dir') $config['display_dir'] = $v;
        elseif ($k === 'interval') $config['interval_ms'] = max(500, (int)$v);
        elseif ($k === 'sync-matches') $config['sync_matches'] = ($v === '1' || strtolower($v) === 'true');
    }
}

$displayUrl = rtrim($config['display_url'], '/');
$parsedDisplay = parse_url($displayUrl);
$displayOrigin = ($parsedDisplay['scheme'] ?? 'http') . '://' . ($parsedDisplay['host'] ?? '192.168.0.60')
    . (isset($parsedDisplay['port']) ? ':' . $parsedDisplay['port'] : '');

echo "=================================================================\n";
echo "  818PROJECT LIVE DISPLAY BRIDGE (LAPTOP -> 192.168.0.60 -> WEB)\n";
echo "=================================================================\n";
echo "  Sumber Display : {$displayUrl}\n";
echo "  Target Online  : {$config['target']}\n";
echo "  Event Slug     : {$config['event']}\n";
echo "  Interval       : {$config['interval_ms']} ms\n";
echo "=================================================================\n";
echo "Tekan Ctrl+C untuk berhenti.\n\n";

function httpGetRaw(string $url, int $timeoutSec = 3): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => $timeoutSec,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false || $code >= 400) {
            return null;
        }
        return $raw;
    }

    $ctx = stream_context_create(['http' => ['timeout' => $timeoutSec, 'ignore_errors' => true]]);
    $raw = @file_get_contents($url, false, $ctx);
    return $raw !== false ? $raw : null;
}

function httpGetJson(string $url, int $timeoutSec = 2): ?array
{
    $raw = httpGetRaw($url, $timeoutSec);
    if ($raw === null || $raw === '') {
        return null;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

function httpPostJson(string $url, string $apiKey, array $payload, int $timeoutSec = 15): array
{
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $start = microtime(true);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Expect:',
                'X-API-KEY: ' . $apiKey,
            ],
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nAccept: application/json\r\nX-API-KEY: {$apiKey}\r\n",
                'content' => $body,
                'timeout' => $timeoutSec,
                'ignore_errors' => true,
            ],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        $code = $raw !== false ? 200 : 0;
        $err = $raw === false ? 'file_get_contents failed' : '';
    }

    $ms = (int)round((microtime(true) - $start) * 1000);
    $json = is_string($raw) ? json_decode($raw, true) : null;

    return [
        'ok' => is_array($json) && !empty($json['ok']),
        'code' => $code,
        'ms' => $ms,
        'error' => $err ?: (is_array($json) ? ($json['message'] ?? '') : substr((string)$raw, 0, 120)),
        'response' => $json,
    ];
}

function resolveBoxUrlForLan(string $boxUrl, string $displayOrigin): string
{
    $u = trim($boxUrl);
    // Sama persis dengan resolveUrlForNetwork() di display_app/display.php:
    // Ganti http://localhost(:port) atau http://127.0.0.1(:port) ke origin server display (mis. http://192.168.0.60)
    $u = preg_replace('#^https?://(localhost|127\.0\.0\.1)(:\d+)?#i', $displayOrigin, $u);
    $u = preg_replace('#/info/?(\?.*)?$#i', '', $u);
    return rtrim($u, '/');
}

function formatPartai($val): string
{
    if ($val === null) return '000';
    $s = trim((string)$val);
    if ($s === '' || $s === '-' || $s === '0') return '000';
    if (ctype_digit($s)) return str_pad($s, 3, '0', STR_PAD_LEFT);
    if (preg_match('/^(\d+)([a-zA-Z]+)$/', $s, $m)) {
        return str_pad($m[1], 3, '0', STR_PAD_LEFT) . strtoupper($m[2]);
    }
    return $s;
}

function fetchTandingBox(string $baseUrl, int $boxIdx): ?array
{
    $resp = httpGetJson($baseUrl . '/info/realtime', 2);
    if (!$resp || empty($resp['valid'])) {
        return null;
    }

    $player = is_array($resp['player'] ?? null) ? $resp['player'] : [];
    $liveEv = is_array($resp['live_event'] ?? null) ? $resp['live_event'] : [];
    $cfg    = is_array($resp['config'] ?? null) ? $resp['config'] : [];

    $gChar = (string)$boxIdx;
    $evTitle = (string)($liveEv['event_title'] ?? '');
    $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n|<br\s*\/?>/i', $evTitle))));
    $line2 = count($lines) >= 2 ? $lines[1] : ($lines[0] ?? '');
    if (preg_match('/([a-zA-Z0-9])\s*$/', $line2, $m)) {
        $gChar = strtoupper($m[1]);
    }

    $winner = '';
    foreach ([$resp['winner'] ?? null, $player['winner'] ?? null, $liveEv['winner'] ?? null] as $cand) {
        if (is_string($cand) && trim($cand) !== '' && strtoupper(trim($cand)) !== 'NULL') {
            $winner = strtolower(trim($cand));
            break;
        }
    }

    return [
        'type' => 'tanding',
        'gelanggang' => $gChar,
        'partai' => formatPartai($player['competition_num'] ?? '000'),
        'blue_name' => (string)($player['bname'] ?? ''),
        'blue_contingent' => (string)($player['bcontingen'] ?? ''),
        'blue_score' => (string)($resp['sc_blue'] ?? '0'),
        'red_name' => (string)($player['rname'] ?? ''),
        'red_contingent' => (string)($player['rcontingen'] ?? ''),
        'red_score' => (string)($resp['sc_red'] ?? '0'),
        'winner' => $winner,
        'round' => (int)($cfg['live_round'] ?? 1),
        'class_name' => (string)($player['class'] ?? 'Tanding'),
        'status' => 'live',
    ];
}

function fetchSeniBox(string $baseUrl, int $boxIdx): ?array
{
    $ev = httpGetJson($baseUrl . '/events/show_current', 2);
    $setup = httpGetJson($baseUrl . '/live/get_live_setup_match', 2);
    $perf = httpGetJson($baseUrl . '/live/get_player_in_perform_judge', 2);

    if ($ev === null && $setup === null && $perf === null) {
        return null;
    }

    $stageStr = trim((string)($ev['event_stage'] ?? ''));
    $gChar = (string)$boxIdx;
    if (preg_match('/([0-9a-zA-Z])\s*$/', $stageStr, $m)) {
        $gChar = strtoupper($m[1]);
    }

    $partai = formatPartai($setup['match_number'] ?? '000');
    $category = (string)($setup['class'] ?? 'Seni');
    $perfData = is_array($perf['data'] ?? null) ? $perf['data'] : null;

    if (!$perfData) {
        return [
            'type' => 'seni',
            'gelanggang' => $gChar,
            'partai' => $partai,
            'player_name' => '-',
            'player_contingent' => '-',
            'corner' => 'blue',
            'category' => $category,
            'status' => 'standby',
        ];
    }

    return [
        'type' => 'seni',
        'gelanggang' => $gChar,
        'partai' => $partai,
        'player_name' => (string)($perfData['name'] ?? '-'),
        'player_contingent' => (string)($perfData['contingen'] ?? '-'),
        'corner' => strtolower((string)($perfData['corner'] ?? 'blue')) === 'red' ? 'red' : 'blue',
        'category' => $category,
        'status' => 'live',
    ];
}

function loadDisplayConfig(string $displayUrl, string $displayDir): ?array
{
    if ($displayDir !== '') {
        $file = rtrim($displayDir, "\\/") . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'data.json';
        if (is_file($file)) {
            $decoded = json_decode((string)@file_get_contents($file), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
    }

    $resp = httpGetJson($displayUrl . '/api.php?action=get_data&t=' . time(), 3);
    if ($resp && ($resp['status'] ?? '') === 'success' && is_array($resp['data'] ?? null)) {
        return $resp['data'];
    }
    return null;
}

function collectNewAssets(string $displayUrl, string $displayDir, array $data, array &$uploadedAssetHashes): array
{
    $paths = [];
    if (!empty($data['background']['enabled']) && !empty($data['background']['image_url'])) {
        $paths[] = (string)$data['background']['image_url'];
    }
    if (!empty($data['logos']) && is_array($data['logos'])) {
        foreach ($data['logos'] as $l) {
            if (($l['active'] ?? true) !== false && !empty($l['url'])) {
                $paths[] = (string)$l['url'];
            }
        }
    }

    $assets = [];
    $mimeMap = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
    ];

    foreach (array_unique($paths) as $rel) {
        if (preg_match('#^https?://#i', $rel)) continue;
        if (isset($uploadedAssetHashes[$rel])) continue;

        $bytes = null;
        if ($displayDir !== '') {
            $full = rtrim($displayDir, "\\/") . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($rel, '/'));
            if (is_file($full)) {
                $bytes = @file_get_contents($full);
            }
        }
        if ($bytes === null || $bytes === false) {
            $bytes = httpGetRaw($displayUrl . '/' . ltrim($rel, '/'), 4);
        }
        if (!is_string($bytes) || $bytes === '' || strlen($bytes) > 6 * 1024 * 1024) {
            continue;
        }

        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        $mime = $mimeMap[$ext] ?? 'application/octet-stream';
        $assets[$rel] = 'data:' . $mime . ';base64,' . base64_encode($bytes);
        $uploadedAssetHashes[$rel] = md5($bytes);
    }

    return $assets;
}

$lastHash = '';
$lastPushTime = 0;
$uploadedAssetHashes = [];

while (true) {
    $displayData = loadDisplayConfig($displayUrl, $config['display_dir']);
    if (!$displayData) {
        echo '[' . date('H:i:s') . "] Belum bisa terhubung ke {$displayUrl}/api.php ... mencoba lagi\n";
        usleep($config['interval_ms'] * 1000);
        continue;
    }

    $boxesCount = max(1, min(8, (int)($displayData['layout']['boxes_count'] ?? 2)));
    $boxSettings = is_array($displayData['box_settings'] ?? null) ? $displayData['box_settings'] : [];
    $liveBoxes = [];

    for ($i = 1; $i <= $boxesCount; $i++) {
        $k = (string)$i;
        $cfg = $boxSettings[$k] ?? null;
        if (!$cfg || ($cfg['enabled'] ?? true) === false || empty($cfg['url'])) {
            continue;
        }

        $url = trim((string)$cfg['url']);
        $base = resolveBoxUrlForLan($url, $displayOrigin);
        $isSeni = stripos($url, 'seni') !== false;

        $boxData = $isSeni ? fetchSeniBox($base, $i) : fetchTandingBox($base, $i);
        if ($boxData !== null) {
            $liveBoxes[$k] = $boxData;
        }
    }

    $corePayload = [
        'event_slug'   => $config['event'],
        'sync_matches' => $config['sync_matches'],
        'general'      => $displayData['general'] ?? [],
        'layout'       => $displayData['layout'] ?? ['boxes_count' => $boxesCount],
        'running_text' => $displayData['running_text'] ?? [],
        'background'   => $displayData['background'] ?? ['enabled' => false],
        'logos'        => $displayData['logos'] ?? [],
        'box_settings' => $boxSettings,
        'boxes'        => $liveBoxes,
    ];

    $hash = md5(json_encode($corePayload));
    $needHeartbeat = (time() - $lastPushTime) >= $config['heartbeat_s'];

    if ($hash !== $lastHash || $needHeartbeat) {
        // 1. Kirim data teks & skor dulu (ringan ~2KB) agar cepat masuk & tidak kena timeout gambar besar
        $res = httpPostJson($config['target'], $config['key'], $corePayload, 15);
        $now = date('H:i:s');

        if ($res['ok']) {
            $lastHash = $hash;
            $lastPushTime = time();
            echo "[{$now}] OK ({$res['ms']}ms) | " . count($liveBoxes) . "/{$boxesCount} kotak aktif\n";

            // 2. Upload logo & background satu per satu jika ada yang baru
            $newAssets = collectNewAssets($displayUrl, $config['display_dir'], $displayData, $uploadedAssetHashes);
            foreach ($newAssets as $relPath => $dataUri) {
                $assetPayload = [
                    'event_slug' => $config['event'],
                    'assets' => [$relPath => $dataUri],
                    'background' => $displayData['background'] ?? ['enabled' => false],
                    'logos' => $displayData['logos'] ?? [],
                ];
                $aRes = httpPostJson($config['target'], $config['key'], $assetPayload, 25);
                if ($aRes['ok']) {
                    echo '[' . date('H:i:s') . "]   + Asset OK ({$aRes['ms']}ms): {$relPath}\n";
                } else {
                    unset($uploadedAssetHashes[$relPath]);
                    echo '[' . date('H:i:s') . "]   ! Asset gagal ({$relPath}): {$aRes['error']}\n";
                }
            }
        } else {
            echo "[{$now}] GAGAL (HTTP {$res['code']}, {$res['ms']}ms): {$res['error']}\n";
        }
    }

    usleep($config['interval_ms'] * 1000);
}
