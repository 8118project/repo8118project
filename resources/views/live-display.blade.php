<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Display — {{ $event ? $event->title : '818project' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@600;800&family=Plus+Jakarta+Sans:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #0b0f19;
            color: #f8fafc;
            user-select: none;
            -webkit-user-select: none;
        }

        body {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }

        .font-mono-clock {
            font-family: 'JetBrains Mono', monospace;
        }

        /* Dynamic Background System */
        #dynamic-bg-container {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
            display: none;
        }
        #dynamic-bg-layer, #dynamic-bg-overlay {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
        }

        @keyframes bgRollLeft {
            0% { background-position: 0 50%; }
            100% { background-position: -2560px 50%; }
        }
        @keyframes bgRollRight {
            0% { background-position: 0 50%; }
            100% { background-position: 2560px 50%; }
        }
        @keyframes bgKenBurns {
            0% { transform: scale(1); }
            100% { transform: scale(1.12); }
        }

        /* Glassmorphism Header & Footer */
        .glass-header {
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .glass-card {
            background: rgba(15, 23, 42, 0.9);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        /* Top Header */
        #main-header {
            padding: 0 24px;
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.45);
            flex-shrink: 0;
            overflow: hidden;
            min-height: 75px;
            height: 75px;
        }

        #header-zone-left {
            height: 100%;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        #header-zone-center {
            height: 100%;
            flex: 1;
            min-width: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            padding: 0 8px;
            text-align: center;
            overflow: hidden;
        }

        #header-zone-right {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            flex-shrink: 0;
        }

        .logo-group {
            height: 100%;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .logo-item {
            height: 100%;
            padding: 6px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .logo-item img {
            height: 100%;
            width: auto;
            max-height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 2px 6px rgba(0, 0, 0, 0.4));
        }

        .header-title-box {
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-width: 0;
        }
        .header-title-box.align-left { text-align: left; align-items: flex-start; }
        .header-title-box.align-center { text-align: center; align-items: center; }
        .header-title-box.align-right { text-align: right; align-items: flex-end; }

        .header-title-box h1 {
            margin: 0;
            font-weight: 900;
            letter-spacing: 0.03em;
            line-height: 1.15;
            text-transform: uppercase;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.45);
        }

        .header-title-box p {
            margin: 2px 0 0 0;
            color: #a5b4fc;
            font-weight: 600;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        /* Main Grid Wrapper */
        #display-content-wrapper {
            flex: 1;
            position: relative;
            width: 100%;
            overflow: hidden;
            z-index: 10;
        }

        #display-main-container {
            position: absolute;
            inset: 0;
            padding: 10px;
            width: 100%;
            height: 100%;
            display: grid;
            gap: 10px;
            overflow: hidden;
        }

        .grid-1 { grid-template-columns: 1fr; grid-template-rows: 1fr; }
        .grid-2-h { grid-template-columns: repeat(2, minmax(0, 1fr)); grid-template-rows: 1fr; }
        .grid-2-v { grid-template-columns: 1fr; grid-template-rows: repeat(2, minmax(0, 1fr)); }
        .grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); grid-template-rows: repeat(2, minmax(0, 1fr)); }
        .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); grid-template-rows: repeat(2, minmax(0, 1fr)); }
        .grid-5 { grid-template-columns: repeat(2, minmax(0, 1fr)); grid-template-rows: repeat(3, minmax(0, 1fr)); }
        .grid-6 { grid-template-columns: repeat(2, minmax(0, 1fr)); grid-template-rows: repeat(3, minmax(0, 1fr)); }
        .grid-7 { grid-template-columns: repeat(2, minmax(0, 1fr)); grid-template-rows: repeat(4, minmax(0, 1fr)); }
        .grid-8 { grid-template-columns: repeat(2, minmax(0, 1fr)); grid-template-rows: repeat(4, minmax(0, 1fr)); }
        .col-span-2 { grid-column: span 2; }

        /* Box Container (Frame vs Frameless) */
        .box-card-container {
            width: 100%;
            height: 100%;
            min-width: 0;
            min-height: 0;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .box-card-framed {
            border-radius: 12px;
            border: 1px solid rgba(51, 65, 85, 0.85);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.45);
            background: rgba(2, 6, 23, 0.85);
        }

        .box-header-bar {
            height: 26px;
            padding: 0 12px;
            background: rgba(15, 23, 42, 0.95);
            border-bottom: 1px solid #1e293b;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 11px;
            flex-shrink: 0;
        }

        .box-badge-name {
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 800;
            background: rgba(79, 70, 229, 0.35);
            color: #c7d2fe;
            border: 1px solid rgba(99, 102, 241, 0.45);
            font-family: 'JetBrains Mono', monospace;
        }

        .box-badge-src {
            font-size: 9px;
            font-weight: 700;
            color: #94a3b8;
            background: #1e293b;
            padding: 1px 6px;
            border-radius: 4px;
            border: 1px solid #334155;
            margin-left: 6px;
        }

        .box-live-pill {
            color: #34d399;
            font-weight: 700;
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .box-live-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #34d399;
            animation: pulseDot 1.5s infinite;
        }

        @keyframes pulseDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.8); }
        }

        /* Scaled Arena Stage */
        .arena-stage {
            flex: 1;
            width: 100%;
            height: 100%;
            min-height: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        .arena-scaler {
            width: 960px;
            transform-origin: center center;
            flex-shrink: 0;
        }

        /* =========================================================
           EXACT TANDING_2027_1/INFO & SENI_2027_1/INFO STYLES
           ========================================================= */
        .info_match_wrapper {
            width: 960px;
            margin: 0 auto;
            padding: 0 15px;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        /* Tanding Row */
        .tanding-box .player_score_row {
            display: flex;
            align-items: stretch;
            justify-content: center;
            gap: 6px;
            width: 100%;
            margin-bottom: 5px;
        }

        .tanding-box .layout_player_left,
        .tanding-box .layout_player_right {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            justify-content: stretch;
        }

        .tanding-box .score_box_container {
            flex: 0 0 auto;
            display: flex;
            align-items: stretch;
            justify-content: center;
        }

        .tanding-box .player_name {
            color: #ffffff;
            padding: 5px 12px;
            line-height: 1.2;
            text-transform: uppercase;
            font-weight: bold;
            width: 100%;
            margin: 0 0 2px 0;
            font-size: 18pt;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-align: center;
            font-family: Arial, Helvetica, sans-serif;
        }

        .tanding-box .player_nation {
            color: #ffffff;
            width: 100%;
            padding: 3px 12px;
            margin: 0;
            font-weight: bold;
            font-size: 13.5pt;
            line-height: 1.25;
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-align: center;
            font-family: Arial, Helvetica, sans-serif;
        }

        .tanding-box .layout_player_left .player_name {
            background: #1023ef;
            border-top-left-radius: 6px;
            border-top-right-radius: 3px;
        }
        .tanding-box .layout_player_left .player_nation {
            background: #100da1;
            border-bottom-left-radius: 6px;
            border-bottom-right-radius: 3px;
        }

        .tanding-box .layout_player_right .player_name {
            background: #d31714;
            border-top-right-radius: 6px;
            border-top-left-radius: 3px;
        }
        .tanding-box .layout_player_right .player_nation {
            background: #970c09;
            border-bottom-right-radius: 6px;
            border-bottom-left-radius: 3px;
        }

        .tanding-box .grand_total {
            width: 85px;
            min-height: 100%;
            border-radius: 6px;
            border: 2px solid #000000;
            text-align: center;
            font-size: 32pt;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
            font-family: Arial, Helvetica, sans-serif;
        }

        .tanding-box .blue_grand_total {
            background: linear-gradient(blue, #8a8dec);
            color: #ffffff;
        }
        .tanding-box .red_grand_total {
            background: linear-gradient(red, #e97b7b);
            color: #ffffff;
        }
        .tanding-box .blue_grand_total.box-blue-lose {
            background: #d9e2e9;
            color: #2048e5;
            opacity: 0.85;
            transform: scale(0.98);
            box-shadow: none;
        }
        .tanding-box .red_grand_total.box-red-lose {
            background: #facfcf;
            color: #fd2d2d;
            opacity: 0.85;
            transform: scale(0.98);
            box-shadow: none;
        }

        /* Seni Row */
        .seni-box .player_score_row {
            display: flex;
            flex-direction: column;
            width: 100%;
            margin-bottom: 5px;
        }

        .seni-box .player-middle-wrapper {
            width: 100%;
            display: flex;
            flex-direction: column;
            justify-content: stretch;
        }

        .seni-box .player-name-box {
            width: 100%;
            min-height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            padding: 8px 15px;
            line-height: 1.15;
            text-transform: uppercase;
            font-weight: bold;
            margin: 0 0 2px 0;
            font-size: 20pt;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-align: center;
            border-radius: 6px 6px 0 0;
            font-family: Arial, Helvetica, sans-serif;
            transition: background-color 0.3s ease;
        }

        .seni-box .player-name {
            color: #ffffff;
            margin: 0;
            padding: 0;
            width: 100%;
            text-align: center;
            text-transform: uppercase;
            font-weight: bold;
            line-height: 1.15;
            font-size: inherit;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-family: Arial, Helvetica, sans-serif;
        }

        .seni-box .player-name.name-ganda .name-line {
            display: inline-block;
            padding: 0 8px;
            font-size: 0.95em;
        }
        .seni-box .player-name.name-regu .name-line {
            display: inline-block;
            padding: 0 6px;
            font-size: 0.85em;
        }

        .seni-box .kontingen-box {
            width: 100%;
            min-height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            padding: 6px 15px;
            margin: 0;
            font-weight: bold;
            font-size: 15pt;
            line-height: 1.15;
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-align: center;
            border-radius: 0 0 6px 6px;
            font-family: Arial, Helvetica, sans-serif;
            transition: background-color 0.3s ease;
        }

        .seni-box .kontingen {
            color: #ffffff;
            margin: 0;
            padding: 0;
            width: 100%;
            text-align: center;
            text-transform: uppercase;
            font-weight: bold;
            font-size: inherit;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-family: Arial, Helvetica, sans-serif;
        }

        .seni-box .player-name-box.bg-primary { background: #1023ef; }
        .seni-box .kontingen-box.bg-primary { background: #100da1; }
        .seni-box .player-name-box.bg-danger { background: #d31714; }
        .seni-box .kontingen-box.bg-danger { background: #970c09; }

        /* Shared Box Match Info (G 1 | 024) */
        .box_match_info {
            width: 100%;
            background: #091f29;
            border: 6px solid #ffffff;
            border-radius: 12px;
            color: #ffffff;
            padding: 0 75px;
            font-weight: 800;
            font-size: 135px;
            min-height: 165px;
            height: 165px;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            line-height: 1;
            white-space: nowrap;
            overflow: hidden;
            font-family: Arial, Helvetica, sans-serif;
        }

        .box_match_info .gelanggang_prefix,
        .box_match_info .partai_num {
            color: #ffffff;
            font-weight: 800;
            font-size: 135px;
            letter-spacing: 3px;
            font-family: Arial, Helvetica, sans-serif;
        }

        /* Standby Card */
        .standby-card {
            width: 100%;
            height: 100%;
            border-radius: 12px;
            padding: 16px;
            border: 1px solid #1e293b;
            background: rgba(2, 6, 23, 0.8);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Bottom Ticker Footer */
        footer.display-footer {
            height: 40px;
            display: flex;
            align-items: center;
            z-index: 20;
            border-top: 1px solid #1e293b;
            box-shadow: 0 -10px 25px rgba(0, 0, 0, 0.4);
            flex-shrink: 0;
        }

        .clock-box {
            height: 100%;
            padding: 0 14px;
            background: linear-gradient(90deg, #0f172a, rgba(30, 27, 75, 0.85), #0f172a);
            border-right: 1px solid #1e293b;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .clock-icon {
            width: 24px;
            height: 24px;
            border-radius: 8px;
            background: rgba(99, 102, 241, 0.2);
            color: #818cf8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }

        .marquee-wrapper {
            overflow: hidden;
            white-space: nowrap;
            position: relative;
            flex: 1;
        }

        .marquee-content {
            display: inline-block;
            animation: marquee 45s linear infinite;
            padding-left: 100%;
            font-size: 13px;
            font-weight: 600;
            color: #e2e8f0;
        }

        @keyframes marquee {
            0% { transform: translate3d(0, 0, 0); }
            100% { transform: translate3d(-100%, 0, 0); }
        }

        .footer-controls {
            height: 100%;
            padding: 0 10px;
            background: rgba(15, 23, 42, 0.9);
            border-left: 1px solid #1e293b;
            display: flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }

        .ctrl-btn {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: #1e293b;
            color: #cbd5e1;
            border: 1px solid #334155;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 12px;
            transition: background 0.15s, color 0.15s;
        }
        .ctrl-btn:hover {
            background: #334155;
            color: #ffffff;
        }

        @media (max-width: 768px) {
            #main-header { padding: 0 12px; gap: 8px; }
            .clock-date-sep, #live-date { display: none; }
        }
    </style>
</head>
<body>
    <!-- LIVE CAPTURE OVERLAY (OTOMATIS AKTIF JIKA ADA SCREENSHOT DARI LAPTOP GOR) -->
    <div id="live-capture-layer" style="position:fixed;inset:0;z-index:50;background:#0b0f19;display:{{ !empty($captureInfo['has_capture']) ? 'flex' : 'none' }};align-items:center;justify-content:center;">
        <img
            id="live-capture-img"
            src="{{ !empty($captureInfo['image_url']) ? $captureInfo['image_url'] : '' }}"
            alt="Live Display Capture"
            style="width:100%;height:100%;object-fit:contain;display:block;background:#0b0f19;">
        <div style="position:fixed;right:12px;bottom:12px;display:flex;align-items:center;gap:8px;z-index:60;">
            <span id="live-capture-badge" style="background:rgba(15,23,42,0.85);color:#34d399;border:1px solid rgba(52,211,153,0.4);border-radius:999px;padding:4px 10px;font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:700;backdrop-filter:blur(6px);">
                ● LIVE {{ $captureInfo['server_time'] ?? '' }}
            </span>
            <button type="button" id="btn-capture-fullscreen" title="Layar Penuh (F)" class="ctrl-btn">
                <i class="fa-solid fa-expand"></i>
            </button>
        </div>
    </div>

    <!-- DYNAMIC BACKGROUND SYSTEM -->
    <div id="dynamic-bg-container">
        <div id="dynamic-bg-layer"></div>
        <div id="dynamic-bg-overlay"></div>
    </div>

    <!-- TOP HEADER (KOP ATAS DISPLAY) -->
    <header id="main-header" class="glass-header">
        <div id="header-zone-left"></div>
        <div id="header-zone-center"></div>
        <div id="header-zone-right">
            <div id="header-title-right-container"></div>
            <div id="header-logos-right" class="logo-group"></div>
        </div>
    </header>

    <!-- DISPLAY CONTENT WRAPPER (KOTAKAN GRID GELANGGANG) -->
    <div id="display-content-wrapper">
        <main id="display-main-container" class="grid-2-v"></main>
    </div>

    <!-- BOTTOM RUNNING TEXT TICKER -->
    <footer class="display-footer glass-header">
        <div class="clock-box">
            <div class="clock-icon"><i class="fa-regular fa-clock"></i></div>
            <div style="display:flex;align-items:baseline;gap:8px;">
                <span id="live-time" class="font-mono-clock" style="font-size:13px;font-weight:800;color:#ffffff;">00:00:00 WIB</span>
                <span class="clock-date-sep" style="color:#475569;">•</span>
                <span id="live-date" style="font-size:12px;color:#a5b4fc;font-weight:600;">Senin, 01 Jan 2026</span>
            </div>
        </div>

        <div class="marquee-wrapper">
            <div id="ticker-content" class="marquee-content">JUNJUNG TINGGI SPORTIFITAS</div>
        </div>

        <div class="footer-controls">
            <button type="button" id="btn-reload" title="Muat Ulang Data" class="ctrl-btn">
                <i class="fa-solid fa-rotate"></i>
            </button>
            <button type="button" id="btn-fullscreen" title="Layar Penuh (F)" class="ctrl-btn">
                <i class="fa-solid fa-expand"></i>
            </button>
        </div>
    </footer>

    <script>
    (function () {
        var EVENT_SLUG = @json($slug);
        var API_URL = @json(url('/api/v1/live-display/' . $slug));
        var CAPTURE_API_URL = @json(url('/api/v1/live-capture/' . $slug));
        var appData = @json($initialState);
        var lastCaptureTs = @json((int)($captureInfo['updated_at'] ?? 0));
        var lastRenderHash = '';

        var days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        var months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        function updateClock() {
            var now = new Date();
            var h = String(now.getHours()).padStart(2, '0');
            var m = String(now.getMinutes()).padStart(2, '0');
            var s = String(now.getSeconds()).padStart(2, '0');
            var d = String(now.getDate()).padStart(2, '0');
            document.getElementById('live-time').textContent = h + ':' + m + ':' + s + ' WIB';
            document.getElementById('live-date').textContent = days[now.getDay()] + ', ' + d + ' ' + months[now.getMonth()] + ' ' + now.getFullYear();
        }
        setInterval(updateClock, 1000);
        updateClock();

        function esc(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function renderLogo(l) {
            if (!l || !l.url) return '';
            var name = l.name || 'Logo';
            return '<div class="logo-item" title="' + esc(name) + '">' +
                '<img src="' + esc(l.url) + '" alt="' + esc(name) + '" onerror="this.parentElement.style.display=\'none\'">' +
                '</div>';
        }

        function getLogos(pos) {
            if (!appData || !Array.isArray(appData.logos)) return [];
            return appData.logos.filter(function (l) {
                return l && l.active !== false && (l.position === pos || l.position === 'all');
            });
        }

        function getTitleHtml(align) {
            var g = appData.general || {};
            var title = g.title || 'LIVE DISPLAY PERTANDINGAN';
            var subtitle = g.subtitle || '';
            var titleSize = parseInt(g.title_size, 10) || 24;
            var subtitleSize = parseInt(g.subtitle_size, 10) || 14;
            var titleColor = g.title_color || '#ffffff';

            // Adapt header font scale on smaller screens / embedded previews
            var vwScale = Math.min(1, Math.max(0.55, window.innerWidth / 1280));
            var tSize = Math.round(titleSize * vwScale);
            var sSize = Math.round(subtitleSize * vwScale);

            return '<div class="header-title-box align-' + align + '">' +
                '<h1 style="font-size:' + tSize + 'px;color:' + esc(titleColor) + ';">' + esc(title) + '</h1>' +
                (subtitle ? '<p style="font-size:' + sSize + 'px;">' + esc(subtitle) + '</p>' : '') +
                '</div>';
        }

        function renderHeader() {
            var g = appData.general || {};
            var mainHeader = document.getElementById('main-header');
            var leftZone = document.getElementById('header-zone-left');
            var centerZone = document.getElementById('header-zone-center');
            var rightTitle = document.getElementById('header-title-right-container');
            var rightLogos = document.getElementById('header-logos-right');

            var vwScale = Math.min(1, Math.max(0.62, window.innerWidth / 1280));
            var kopH = Math.round((parseInt(g.header_height, 10) || 75) * vwScale);
            mainHeader.style.height = kopH + 'px';
            mainHeader.style.minHeight = kopH + 'px';

            var align = g.title_align || 'center';
            var lList = getLogos('left');
            var cList = getLogos('center');
            var rList = getLogos('right');

            var leftHtml = '';
            if (lList.length) {
                leftHtml += '<div class="logo-group">' + lList.map(renderLogo).join('') + '</div>';
            }
            if (align === 'left') {
                leftHtml += getTitleHtml('left');
            }
            leftZone.innerHTML = leftHtml;

            var centerHtml = '';
            if (align === 'center') {
                if (cList.length >= 2) {
                    var half = Math.ceil(cList.length / 2);
                    centerHtml = '<div class="logo-group">' + cList.slice(0, half).map(renderLogo).join('') + '</div>' +
                        getTitleHtml('center') +
                        '<div class="logo-group">' + cList.slice(half).map(renderLogo).join('') + '</div>';
                } else if (cList.length === 1) {
                    centerHtml = '<div class="logo-group">' + renderLogo(cList[0]) + '</div>' + getTitleHtml('center');
                } else {
                    centerHtml = getTitleHtml('center');
                }
            } else if (cList.length) {
                centerHtml = '<div class="logo-group">' + cList.map(renderLogo).join('') + '</div>';
            }
            centerZone.innerHTML = centerHtml;

            rightTitle.innerHTML = align === 'right' ? getTitleHtml('right') : '';
            rightLogos.innerHTML = rList.map(renderLogo).join('');
        }

        function renderBackground() {
            var bgContainer = document.getElementById('dynamic-bg-container');
            var bgLayer = document.getElementById('dynamic-bg-layer');
            var bgOverlay = document.getElementById('dynamic-bg-overlay');
            var bg = appData.background || { enabled: false };

            if (!bg.enabled || !bg.image_url) {
                bgContainer.style.display = 'none';
                return;
            }
            bgContainer.style.display = 'block';
            bgLayer.style.backgroundImage = "url('" + bg.image_url.replace(/'/g, "\\'") + "')";

            var sizeMode = bg.size_mode || 'cover';
            if (sizeMode === 'repeat') {
                bgLayer.style.backgroundRepeat = 'repeat';
                bgLayer.style.backgroundSize = 'auto';
            } else if (sizeMode === 'contain') {
                bgLayer.style.backgroundRepeat = 'no-repeat';
                bgLayer.style.backgroundSize = 'contain';
            } else {
                bgLayer.style.backgroundRepeat = 'repeat-x';
                bgLayer.style.backgroundSize = 'cover';
            }

            bgLayer.style.opacity = (bg.opacity !== undefined ? parseInt(bg.opacity, 10) : 35) / 100;
            var blurVal = bg.blur !== undefined ? parseInt(bg.blur, 10) : 0;
            bgLayer.style.filter = blurVal > 0 ? 'blur(' + blurVal + 'px)' : 'none';

            var anim = bg.animation || 'roll_left';
            var speed = parseInt(bg.speed, 10) || 45;
            if (anim === 'roll_left') {
                bgLayer.style.backgroundRepeat = 'repeat-x';
                bgLayer.style.animation = 'bgRollLeft ' + speed + 's linear infinite';
            } else if (anim === 'roll_right') {
                bgLayer.style.backgroundRepeat = 'repeat-x';
                bgLayer.style.animation = 'bgRollRight ' + speed + 's linear infinite';
            } else if (anim === 'ken_burns') {
                bgLayer.style.animation = 'bgKenBurns ' + speed + 's ease-in-out infinite alternate';
            } else {
                bgLayer.style.animation = 'none';
                bgLayer.style.backgroundPosition = 'center center';
            }

            var darkness = (bg.overlay_darkness !== undefined ? parseInt(bg.overlay_darkness, 10) : 35) / 100;
            bgOverlay.style.backgroundColor = 'rgba(11, 15, 25, ' + darkness + ')';
        }

        function renderTicker() {
            var list = appData.running_text;
            if (Array.isArray(list) && list.length > 0) {
                var tickerEl = document.getElementById('ticker-content');
                var combined = list.map(esc).join(' &nbsp;•&nbsp; ');
                if (tickerEl.innerHTML !== combined) {
                    tickerEl.innerHTML = combined;
                }
                var speed = (appData.general && appData.general.ticker_speed) ? parseInt(appData.general.ticker_speed, 10) : 45;
                tickerEl.style.animationDuration = speed + 's';
            }
        }

        function renderTandingInner(box) {
            var bName = box.blue_name && box.blue_name.trim() !== '' ? esc(box.blue_name) : '&nbsp;';
            var bKont = box.blue_contingent && box.blue_contingent.trim() !== '' ? esc(box.blue_contingent) : '&nbsp;';
            var rName = box.red_name && box.red_name.trim() !== '' ? esc(box.red_name) : '&nbsp;';
            var rKont = box.red_contingent && box.red_contingent.trim() !== '' ? esc(box.red_contingent) : '&nbsp;';

            var scBlue = (box.blue_score !== undefined && box.blue_score !== '') ? box.blue_score : '0';
            var scRed = (box.red_score !== undefined && box.red_score !== '') ? box.red_score : '0';

            var blueLose = '';
            var redLose = '';
            var win = (box.winner || '').trim().toLowerCase();
            if (win === 'red' || win === 'r') {
                blueLose = ' box-blue-lose';
            } else if (win === 'blue' || win === 'b') {
                redLose = ' box-red-lose';
            } else {
                var nRed = parseFloat(scRed);
                var nBlue = parseFloat(scBlue);
                if (!isNaN(nRed) && !isNaN(nBlue)) {
                    if (nRed > nBlue) blueLose = ' box-blue-lose';
                    else if (nBlue > nRed) redLose = ' box-red-lose';
                }
            }

            var gChar = esc(box.gelanggang || '1');
            var partai = esc(box.partai || '000');

            return '<div class="info_match_wrapper tanding-box">' +
                '<div class="player_score_row">' +
                    '<div class="layout_player_left">' +
                        '<h3 class="player_name">' + bName + '</h3>' +
                        '<h4 class="player_nation">' + bKont + '</h4>' +
                    '</div>' +
                    '<div class="score_box_container">' +
                        '<div class="grand_total blue_grand_total' + blueLose + '">' + esc(scBlue) + '</div>' +
                    '</div>' +
                    '<div class="score_box_container">' +
                        '<div class="grand_total red_grand_total' + redLose + '">' + esc(scRed) + '</div>' +
                    '</div>' +
                    '<div class="layout_player_right">' +
                        '<h3 class="player_name">' + rName + '</h3>' +
                        '<h4 class="player_nation">' + rKont + '</h4>' +
                    '</div>' +
                '</div>' +
                '<div class="box_match_info">' +
                    '<div class="gelanggang_prefix">G ' + gChar + '</div>' +
                    '<div class="partai_num">' + partai + '</div>' +
                '</div>' +
            '</div>';
        }

        function renderSeniInner(box) {
            var cornerCls = (box.corner || 'blue').toLowerCase() === 'red' ? 'bg-danger' : 'bg-primary';
            var rawName = (box.player_name || '-').trim();
            var arrNama = rawName.split(/[\r\n,]+|\s+-\s+/).map(function (s) { return s.trim(); }).filter(Boolean);

            var nameCls = 'name-single';
            var nameInner = esc(rawName || '-');
            if (arrNama.length === 2) {
                nameCls = 'name-ganda';
                nameInner = '<div class="name-line">' + esc(arrNama[0]) + '</div><div class="name-line">' + esc(arrNama[1]) + '</div>';
            } else if (arrNama.length >= 3) {
                nameCls = 'name-regu';
                nameInner = arrNama.map(function (n) { return '<div class="name-line">' + esc(n) + '</div>'; }).join('');
            }

            var kont = esc((box.player_contingent || '-').trim() || '-');
            var gChar = esc(box.gelanggang || '-');
            var partai = esc(box.partai || '000');

            return '<div class="info_match_wrapper seni-box">' +
                '<div class="player_score_row">' +
                    '<div class="player-middle-wrapper">' +
                        '<div class="player-name-box ' + cornerCls + '">' +
                            '<h3 class="player-name ' + nameCls + '">' + nameInner + '</h3>' +
                        '</div>' +
                        '<div class="kontingen-box ' + cornerCls + '">' +
                            '<h4 class="kontingen">' + kont + '</h4>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="box_match_info">' +
                    '<div class="gelanggang_prefix">G&nbsp;' + gChar + '</div>' +
                    '<div class="partai_num">' + partai + '</div>' +
                '</div>' +
            '</div>';
        }

        function buildBoxHtml(index, spanCls, defaultName) {
            var k = String(index);
            var cfg = (appData.box_settings && appData.box_settings[k]) ? appData.box_settings[k] : {
                name: defaultName || ('Gelanggang ' + index),
                enabled: true,
                show_frame: false,
                zoom: 100
            };
            var box = (appData.boxes && appData.boxes[k]) ? appData.boxes[k] : null;
            var boxName = cfg.name || defaultName || ('Gelanggang ' + index);
            var enabled = cfg.enabled !== false;
            var showFrame = cfg.show_frame === true || cfg.show_frame === 'true' || cfg.show_frame === 1 || cfg.show_frame === '1';
            var zoomPct = parseInt(cfg.zoom, 10) || 100;

            if (!enabled || !box) {
                return '<div class="box-card-container ' + spanCls + '">' +
                    '<div class="standby-card">' +
                        '<div>' +
                            '<span class="box-badge-name">' + esc(boxName) + '</span>' +
                            '<div style="font-size:13px;font-weight:700;color:#94a3b8;margin-top:6px;">Standby — Menunggu Data Gelanggang</div>' +
                        '</div>' +
                        '<span style="font-size:11px;color:#64748b;font-family:\'JetBrains Mono\',monospace;">ZONE-0' + index + '</span>' +
                    '</div>' +
                '</div>';
            }

            var isSeni = (box.type || cfg.type || 'tanding').toLowerCase() === 'seni';
            var innerHtml = isSeni ? renderSeniInner(box) : renderTandingInner(box);
            var srcBadge = isSeni ? 'SENI' : 'TANDING';

            if (!showFrame) {
                return '<div class="box-card-container ' + spanCls + '">' +
                    '<div class="arena-stage" data-zoom="' + zoomPct + '">' +
                        '<div class="arena-scaler">' + innerHtml + '</div>' +
                    '</div>' +
                '</div>';
            }

            return '<div class="box-card-container box-card-framed ' + spanCls + '">' +
                '<div class="box-header-bar">' +
                    '<div style="display:flex;align-items:center;min-width:0;">' +
                        '<span class="box-badge-name">' + esc(boxName) + '</span>' +
                        '<span class="box-badge-src">' + srcBadge + '</span>' +
                    '</div>' +
                    '<span class="box-live-pill"><span class="box-live-dot"></span>LIVE</span>' +
                '</div>' +
                '<div class="arena-stage" data-zoom="' + zoomPct + '">' +
                    '<div class="arena-scaler">' + innerHtml + '</div>' +
                '</div>' +
            '</div>';
        }

        function fitAllStages() {
            var stages = document.querySelectorAll('.arena-stage');
            stages.forEach(function (stage) {
                var scaler = stage.querySelector('.arena-scaler');
                if (!scaler) return;
                var availW = stage.clientWidth;
                var availH = stage.clientHeight;
                if (availW <= 10 || availH <= 10) return;

                var naturalW = 960;
                var naturalH = scaler.offsetHeight || 255;
                var zoomFactor = (parseInt(stage.getAttribute('data-zoom'), 10) || 100) / 100;
                var scale = Math.min((availW - 8) / naturalW, (availH - 8) / naturalH) * zoomFactor;
                scale = Math.max(0.2, Math.min(1.35, scale));
                scaler.style.transform = 'scale(' + scale.toFixed(4) + ')';
            });
        }

        function renderBoxes() {
            var layout = appData.layout || {};
            var count = Math.max(1, Math.min(8, parseInt(layout.boxes_count, 10) || 2));
            var twoDir = layout.two_box_direction || 'horizontal';

            var container = document.getElementById('display-main-container');
            var gridCls = 'grid-' + count;
            if (count === 2) {
                gridCls = twoDir === 'vertical' ? 'grid-2-v' : 'grid-2-h';
            }

            var html = [];
            for (var i = 1; i <= count; i++) {
                var span = '';
                if ((count === 3 && i === 1) || (count === 5 && i === 5) || (count === 7 && i === 7)) {
                    span = 'col-span-2';
                }
                html.push(buildBoxHtml(i, span, 'Gelanggang ' + i));
            }

            container.className = gridCls;
            container.innerHTML = html.join('');
            requestAnimationFrame(fitAllStages);
        }

        function renderAll(force) {
            if (!appData) return;
            var hash = JSON.stringify({
                g: appData.general,
                l: appData.layout,
                r: appData.running_text,
                bg: appData.background,
                lg: appData.logos,
                bs: appData.box_settings,
                bx: appData.boxes
            });
            if (!force && hash === lastRenderHash) return;
            lastRenderHash = hash;

            renderHeader();
            renderBackground();
            renderTicker();
            renderBoxes();
        }

        async function pollDisplay() {
            try {
                var res = await fetch(API_URL + '?t=' + Date.now(), { cache: 'no-store' });
                var json = await res.json();
                if (json && json.ok && json.data) {
                    appData = json.data;
                    renderAll(false);
                }
            } catch (e) {
                // Keep last state visible if network drops momentarily
            }
        }

        async function pollCapture() {
            try {
                var res = await fetch(CAPTURE_API_URL + '?t=' + Date.now(), { cache: 'no-store' });
                var json = await res.json();
                var layer = document.getElementById('live-capture-layer');
                var imgEl = document.getElementById('live-capture-img');
                var badgeEl = document.getElementById('live-capture-badge');
                if (json && json.ok && json.has_capture && json.image_url) {
                    if (layer) layer.style.display = 'flex';
                    if (json.updated_at !== lastCaptureTs || !imgEl.getAttribute('src')) {
                        var nextUrl = json.image_url + '&_r=' + Date.now();
                        var pre = new Image();
                        pre.onload = function () {
                            imgEl.src = nextUrl;
                            lastCaptureTs = json.updated_at;
                            if (badgeEl && json.server_time) {
                                badgeEl.textContent = '● LIVE ' + json.server_time;
                            }
                        };
                        pre.src = nextUrl;
                    }
                }
            } catch (e) {
                // ignore transient network errors
            }
        }

        // Initial render + realtime polling
        renderAll(true);
        pollCapture();
        setInterval(pollDisplay, 2500);
        setInterval(pollCapture, 2000);
        window.addEventListener('resize', function () {
            renderHeader();
            fitAllStages();
        });

        // Controls
        document.getElementById('btn-reload').addEventListener('click', function () {
            lastRenderHash = '';
            lastCaptureTs = 0;
            pollDisplay();
            pollCapture();
        });

        var btnFs = document.getElementById('btn-fullscreen');
        var btnCaptureFs = document.getElementById('btn-capture-fullscreen');
        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(function () {});
                if (btnFs) btnFs.innerHTML = '<i class="fa-solid fa-compress"></i>';
                if (btnCaptureFs) btnCaptureFs.innerHTML = '<i class="fa-solid fa-compress"></i>';
            } else if (document.exitFullscreen) {
                document.exitFullscreen();
                if (btnFs) btnFs.innerHTML = '<i class="fa-solid fa-expand"></i>';
                if (btnCaptureFs) btnCaptureFs.innerHTML = '<i class="fa-solid fa-expand"></i>';
            }
        }
        if (btnFs) btnFs.addEventListener('click', toggleFullscreen);
        if (btnCaptureFs) btnCaptureFs.addEventListener('click', toggleFullscreen);
        window.addEventListener('keydown', function (e) {
            if (e.key === 'f' || e.key === 'F') toggleFullscreen();
        });
    })();
    </script>
</body>
</html>
