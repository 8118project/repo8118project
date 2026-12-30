<?php
/**
 * 818project — Auto-Capture Live Display Bridge (Background Chrome/Edge Headless)
 *
 * Cara kerja:
 *   1. Membuka http://192.168.0.60/display_app/display di background (tanpa ganggu layar laptop)
 *   2. Mengambil screenshot 1280x720 dan kompres ke JPG ringan (~80-130 KB)
 *   3. Mengirim ke https://818-project.com/api/v1/sync/display-capture setiap beberapa detik
 *
 * Cara pakai:
 *   php live-capture-bridge.php --url=http://192.168.0.60/display_app/display --event=slug-event
 */

if (PHP_SAPI !== 'cli') {
    exit("Script ini harus dijalankan via CLI (Command Prompt / PowerShell).\n");
}

$config = [
    'url'         => 'http://192.168.0.60/display_app/display',
    'target'      => 'https://818-project.com/api/v1/sync/display-capture',
    'key'         => '818PROJECT-LIVE-SYNC-KEY-2026',
    'event'       => 'kejuaraan-pencak-silat-makassar-championship-5',
    'width'       => 1920,
    'height'      => 1080,
    'quality'     => 78,
    'wait_ms'     => 3500, // waktu tunggu agar iframe gelanggang selesai muat
    'interval_ms' => 2000, // jeda antar capture
    'browser'     => '',
];

foreach ($argv as $idx => $arg) {
    if ($idx === 0) continue;
    if (preg_match('/^--([a-z0-9_-]+)=(.*)$/i', $arg, $m)) {
        $k = strtolower($m[1]);
        $v = trim($m[2], "\"'");
        if ($k === 'url') $config['url'] = $v;
        elseif ($k === 'target') $config['target'] = $v;
        elseif ($k === 'key') $config['key'] = $v;
        elseif ($k === 'event') $config['event'] = $v;
        elseif ($k === 'width') $config['width'] = max(640, (int)$v);
        elseif ($k === 'height') $config['height'] = max(360, (int)$v);
        elseif ($k === 'quality') $config['quality'] = max(40, min(95, (int)$v));
        elseif ($k === 'wait') $config['wait_ms'] = max(1000, (int)$v);
        elseif ($k === 'interval') $config['interval_ms'] = max(500, (int)$v);
        elseif ($k === 'browser') $config['browser'] = $v;
    }
}

function findBrowser(string $override): ?string
{
    if ($override !== '' && is_file($override)) {
        return $override;
    }
    $candidates = [
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
    ];
    foreach ($candidates as $c) {
        if (is_file($c)) {
            return $c;
        }
    }
    return null;
}

$browser = findBrowser($config['browser']);
if (!$browser) {
    fwrite(STDERR, "ERROR: Chrome / Microsoft Edge tidak ditemukan. Tentukan dengan --browser=\"path\\to\\chrome.exe\"\n");
    exit(1);
}

$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . '818_live_capture';
if (!is_dir($tmpDir)) {
    @mkdir($tmpDir, 0775, true);
}
$tmpPng = $tmpDir . DIRECTORY_SEPARATOR . 'frame.png';
$tmpJpg = $tmpDir . DIRECTORY_SEPARATOR . 'frame.jpg';
$profileDir = $tmpDir . DIRECTORY_SEPARATOR . 'browser_profile';
$hasGd = extension_loaded('gd') && function_exists('imagecreatefrompng') && function_exists('imagejpeg');

echo "=================================================================\n";
echo "  818PROJECT AUTO-CAPTURE LIVE DISPLAY (BACKGROUND MODE)\n";
echo "=================================================================\n";
echo "  Browser       : {$browser}\n";
echo "  Sumber Layar  : {$config['url']}\n";
echo "  Target Online : {$config['target']}\n";
echo "  Event Slug    : {$config['event']}\n";
echo "  Resolusi      : {$config['width']}x{$config['height']} (" . ($hasGd ? "JPEG q={$config['quality']}" : 'PNG') . ")\n";
echo "=================================================================\n";
echo "Tekan Ctrl+C untuk berhenti.\n\n";

function uploadCapture(string $targetUrl, string $apiKey, string $eventSlug, string $filePath): array
{
    $start = microtime(true);
    $mime = strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'jpg' ? 'image/jpeg' : 'image/png';
    $ch = curl_init($targetUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'event_slug' => $eventSlug,
            'image' => new CURLFile($filePath, $mime, basename($filePath)),
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Expect:',
            'X-API-KEY: ' . $apiKey,
        ],
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    $ms = (int)round((microtime(true) - $start) * 1000);
    $json = is_string($raw) ? json_decode($raw, true) : null;

    return [
        'ok' => is_array($json) && !empty($json['ok']),
        'code' => $code,
        'ms' => $ms,
        'error' => $err ?: (is_array($json) ? ($json['message'] ?? '') : substr((string)$raw, 0, 120)),
        'json' => $json,
    ];
}

while (true) {
    $capStart = microtime(true);
    @unlink($tmpPng);

    $cmd = sprintf(
        '"%s" --headless=new --disable-gpu --no-sandbox --hide-scrollbars --mute-audio --disable-background-networking --user-data-dir="%s" --window-size=%d,%d --virtual-time-budget=%d --screenshot="%s" "%s" 2>NUL',
        $browser,
        $profileDir,
        $config['width'],
        $config['height'],
        $config['wait_ms'],
        $tmpPng,
        $config['url']
    );

    @exec($cmd);
    $capMs = (int)round((microtime(true) - $capStart) * 1000);

    if (!is_file($tmpPng) || filesize($tmpPng) < 1000) {
        echo '[' . date('H:i:s') . "] GAGAL capture {$config['url']} ({$capMs}ms) — pastikan 192.168.0.60 aktif\n";
        usleep($config['interval_ms'] * 1000);
        continue;
    }

    $uploadFile = $tmpPng;
    if ($hasGd) {
        $im = @imagecreatefrompng($tmpPng);
        if ($im) {
            if (@imagejpeg($im, $tmpJpg, $config['quality'])) {
                $uploadFile = $tmpJpg;
            }
            imagedestroy($im);
        }
    }

    $sizeKb = max(1, (int)round(filesize($uploadFile) / 1024));
    $res = uploadCapture($config['target'], $config['key'], $config['event'], $uploadFile);
    $now = date('H:i:s');

    if ($res['ok']) {
        echo "[{$now}] OK | Capture {$capMs}ms | Upload {$res['ms']}ms | {$sizeKb} KB\n";
    } else {
        echo "[{$now}] GAGAL UPLOAD (HTTP {$res['code']}, {$res['ms']}ms, {$sizeKb} KB): {$res['error']}\n";
    }

    usleep($config['interval_ms'] * 1000);
}
