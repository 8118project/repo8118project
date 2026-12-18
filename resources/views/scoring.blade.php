@extends('layouts.app')
@section('title', 'Console Digital Scoring, Dewan, Jurus & VAR')

@section('content')
<section class="py-4">
    <div class="container-1440">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
            <div>
                <h1 class="font-combat display-4 mb-0" style="color: var(--text-primary); line-height: 1;">CONSOLE SCORING, DEWAN, JURUS &amp; <span class="text-crimson">VAR</span></h1>
                <p class="small text-muted-custom mb-0 mt-1">Simulasi interaktif sistem Tanding, Seni/Jurus, VAR 4-kamera, dan rekapan medali.</p>
            </div>
            <div class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-2 scoring-toolbar">
                <label for="arenaSelect" class="visually-hidden">Pilih Arena</label>
                <select id="arenaSelect" class="form-select form-select-sm rounded-3 px-3 flex-grow-1 flex-sm-grow-0" style="min-width:0; max-width:100%;">
                    <option value="ARENA A · PARTAI 024">ARENA A · PARTAI 024 (Final Remaja E Putra)</option>
                    <option value="ARENA B · PARTAI 019">ARENA B · PARTAI 019 (Semifinal Dewasa C Putra)</option>
                </select>
                <button type="button" class="btn btn-outline-light-custom btn-sm rounded-3 px-3 text-nowrap flex-shrink-0" id="btnResetMatch"><i class="fa-solid fa-rotate-left me-1" aria-hidden="true"></i>Reset Partai</button>
            </div>
        </div>

        <ul class="nav nav-pills gap-2 mb-3 mb-md-4 flex-nowrap overflow-auto pb-2 scoring-tabs-bar" id="scoringTabs" role="tablist">
            <li class="nav-item"><button class="nav-link active rounded-pill fw-bold px-3 text-nowrap small" data-bs-toggle="pill" data-bs-target="#tab-display-tanding" type="button"><i class="fa-solid fa-tv me-1"></i>1. Display Tanding</button></li>
            <li class="nav-item"><button class="nav-link rounded-pill fw-bold px-3 text-nowrap small" data-bs-toggle="pill" data-bs-target="#tab-juri-tanding" type="button"><i class="fa-solid fa-tablet-screen-button me-1"></i>2. Penilaian Juri</button></li>
            <li class="nav-item"><button class="nav-link rounded-pill fw-bold px-3 text-nowrap small" data-bs-toggle="pill" data-bs-target="#tab-kp-dewan" type="button"><i class="fa-solid fa-gavel me-1"></i>3. Penilaian KP / Dewan</button></li>
            <li class="nav-item"><button class="nav-link rounded-pill fw-bold px-3 text-nowrap small" data-bs-toggle="pill" data-bs-target="#tab-var" type="button" id="varTabBtn"><i class="fa-solid fa-video me-1"></i>4. VAR 4-Kamera</button></li>
            <li class="nav-item"><button class="nav-link rounded-pill fw-bold px-3 text-nowrap small" data-bs-toggle="pill" data-bs-target="#tab-seni-juri" type="button"><i class="fa-solid fa-hand-sparkles me-1"></i>5. Juri &amp; KP Seni</button></li>
            <li class="nav-item"><button class="nav-link rounded-pill fw-bold px-3 text-nowrap small" data-bs-toggle="pill" data-bs-target="#tab-display-seni" type="button"><i class="fa-solid fa-star me-1"></i>6. Display Seni</button></li>
            <li class="nav-item"><button class="nav-link rounded-pill fw-bold px-3 text-nowrap small" data-bs-toggle="pill" data-bs-target="#tab-rekap" type="button"><i class="fa-solid fa-medal me-1"></i>7. Bagan &amp; Rekapan</button></li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: DISPLAY TANDING -->
            <div class="tab-pane fade show active" id="tab-display-tanding">
                <div class="arena-white-stage p-2 p-sm-3 p-md-4 mb-3">
                    <div class="row g-1 g-md-2 align-items-center mb-1">
                        <div class="col-5"><div class="p818-name-blue fs-5" id="blueName">ARDIAN KUSUMA PUTRA</div><div class="p818-nation-blue">KOTA SURAKARTA</div></div>
                        <div class="col-2 text-center"><img src="{{ asset('assets/img/logo-818project.png') }}" alt="818project" class="p818-center-logo"></div>
                        <div class="col-5"><div class="p818-name-red fs-5" id="redName">BAGAS MAHENDRA PUTRA</div><div class="p818-nation-red">KOTA SEMARANG</div></div>
                    </div>

                    <div class="p818-info-bar-wrap">
                        <div class="p818-flag-box-blue d-none d-md-flex"><img src="{{ asset('assets/silat-img/flag-blue.webp') }}" alt="Biru"></div>
                        <div class="p818-info-bar">
                            <div class="text-center lh-sm"><div class="fw-extrabold text-dark p818-arena-title" id="displayArenaLabel">KELAS E / PUTRA</div><div class="fw-bold text-secondary p818-arena-sub">REMAJA / FINAL</div></div>
                            <div class="p818-hexagon"><div class="p818-hex-lbl">PARTAI</div><div class="p818-hex-num">24</div></div>
                            <div class="text-center d-flex flex-column align-items-center">
                                <div class="font-mono fw-extrabold text-dark p818-timer-txt lh-1 tabular-nums" id="matchTimer">02:00</div>
                                <div class="d-flex gap-1 mt-1">
                                    <button type="button" class="btn btn-success btn-sm py-0 px-2" id="btnTimerStart" aria-label="Mulai timer"><i class="fa-solid fa-play" style="font-size:10px" aria-hidden="true"></i></button>
                                    <button type="button" class="btn btn-secondary btn-sm py-0 px-2" id="btnTimerPause" aria-label="Jeda timer"><i class="fa-solid fa-pause" style="font-size:10px" aria-hidden="true"></i></button>
                                    <button type="button" class="btn btn-outline-dark btn-sm py-0 px-2" id="btnTimerReset" aria-label="Reset timer"><i class="fa-solid fa-rotate-left" style="font-size:10px" aria-hidden="true"></i></button>
                                </div>
                            </div>
                        </div>
                        <div class="p818-flag-box-red d-none d-md-flex"><img src="{{ asset('assets/silat-img/flag-red.webp') }}" alt="Merah"></div>
                    </div>

                    <div class="row g-2 align-items-stretch mb-3">
                        <div class="col-6 col-md-2 order-3 order-md-1 p818-indicators-col small font-mono">
                            <div class="p818-indicator-slot"><img src="{{ asset('assets/silat-img/one_finger.webp') }}" class="p818-hand-icon" alt="Binaan"><strong class="text-primary" id="blueBinaan">0</strong></div>
                            <div class="p818-indicator-slot"><img src="{{ asset('assets/silat-img/two_finger.webp') }}" class="p818-hand-icon rot-up" alt="Teguran"><strong class="text-warning" id="blueTeguran">0</strong></div>
                            <div class="p818-indicator-slot"><img src="{{ asset('assets/silat-img/hold_one_finger.webp') }}" class="p818-hand-icon" alt="Peringatan"><strong class="text-danger" id="bluePeringatan">0</strong></div>
                            <div class="p818-indicator-slot bg-primary bg-opacity-10 border-primary"><span class="text-primary fw-bold" style="font-size:10px">JATUHAN</span><strong class="text-primary" id="blueDrop">1</strong></div>
                        </div>
                        <div class="col-6 col-md-4 order-1 order-md-2"><div class="p818-score-box-blue h-100 py-3"><div class="score-big-number" id="scoreBlue" style="font-size: clamp(3.4rem, 9vw, 6.4rem);">14</div></div></div>
                        <div class="col-6 col-md-4 order-2 order-md-3"><div class="p818-score-box-red h-100 py-3"><div class="score-big-number" id="scoreRed" style="font-size: clamp(3.4rem, 9vw, 6.4rem);">12</div></div></div>
                        <div class="col-6 col-md-2 order-4 order-md-4 p818-indicators-col small font-mono">
                            <div class="p818-indicator-slot active-warn"><strong class="text-danger" id="redBinaan">1</strong><img src="{{ asset('assets/silat-img/one_finger_red.webp') }}" class="p818-hand-icon" alt="Binaan"></div>
                            <div class="p818-indicator-slot"><strong class="text-warning" id="redTeguran">0</strong><img src="{{ asset('assets/silat-img/two_finger_red.webp') }}" class="p818-hand-icon rot-up" alt="Teguran"></div>
                            <div class="p818-indicator-slot"><strong class="text-danger" id="redPeringatan">0</strong><img src="{{ asset('assets/silat-img/hold_one_finger_red.webp') }}" class="p818-hand-icon" alt="Peringatan"></div>
                            <div class="p818-indicator-slot bg-danger bg-opacity-10 border-danger"><strong class="text-danger" id="redDrop">1</strong><span class="text-danger fw-bold" style="font-size:10px">JATUHAN</span></div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="btn-group btn-group-sm flex-grow-1 flex-sm-grow-0">
                            <button type="button" class="btn btn-outline-dark round-btn" data-round="1">BABAK 1</button>
                            <button type="button" class="btn btn-dark fw-bold round-btn active" data-round="2">BABAK 2</button>
                            <button type="button" class="btn btn-outline-dark round-btn" data-round="3">BABAK 3</button>
                        </div>
                        <button type="button" class="btn btn-warning btn-sm fw-bold rounded-pill px-3 flex-grow-1 flex-sm-grow-0" id="btnQuickVarFromBoard"><i class="fa-solid fa-video me-1"></i>Verifikasi VAR 4-Kamera</button>
                    </div>

                    <div class="row g-2 bg-dark p-2 rounded-3 text-white">
                        <div class="col-4 col-md-2"><div class="juri-lamp" id="lamp-blue-1">J1 BIRU</div></div>
                        <div class="col-4 col-md-2"><div class="juri-lamp" id="lamp-blue-2">J2 BIRU</div></div>
                        <div class="col-4 col-md-2"><div class="juri-lamp" id="lamp-blue-3">J3 BIRU</div></div>
                        <div class="col-4 col-md-2"><div class="juri-lamp" id="lamp-red-1">J1 MERAH</div></div>
                        <div class="col-4 col-md-2"><div class="juri-lamp" id="lamp-red-2">J2 MERAH</div></div>
                        <div class="col-4 col-md-2"><div class="juri-lamp" id="lamp-red-3">J3 MERAH</div></div>
                    </div>
                </div>
                <div class="p-2 px-3 rounded-3 font-mono small bg-dark border border-info border-opacity-50 text-info text-center" id="consensusBanner">
                    Buka tab "2. Penilaian Juri" atau "3. Penilaian KP / Dewan" — setiap klik langsung terhubung ke Display Tanding!
                </div>
            </div>

            <!-- TAB 2: PENILAIAN JURI -->
            <div class="tab-pane fade" id="tab-juri-tanding">
                <div class="arena-black-tablet p-3 p-md-4">
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-5"><div class="p818-name-blue small">ARDIAN KUSUMA PUTRA</div><div class="p818-nation-blue" style="font-size:0.7rem;">KOTA SURAKARTA</div></div>
                        <div class="col-2 text-center"><div class="juri-round-lime" id="juriRoundBadge">2</div><div class="d-inline-block border border-white border-2 px-2 py-0 mt-1 font-mono fw-bold" style="font-size:10px;" id="activeJurorLabel">JURI 1</div></div>
                        <div class="col-5"><div class="p818-name-red small">BAGAS MAHENDRA PUTRA</div><div class="p818-nation-red" style="font-size:0.7rem;">KOTA SEMARANG</div></div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
                        <button type="button" class="btn btn-sm btn-success fw-bold px-3 flex-fill flex-sm-grow-0 juror-switch-btn active" data-juror="1">Juri 1</button>
                        <button type="button" class="btn btn-sm btn-outline-light px-3 flex-fill flex-sm-grow-0 juror-switch-btn" data-juror="2">Juri 2</button>
                        <button type="button" class="btn btn-sm btn-outline-light px-3 flex-fill flex-sm-grow-0 juror-switch-btn" data-juror="3">Juri 3</button>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><div class="d-flex flex-column gap-1"><div class="juri-log-strip" id="logBlueR1">R1: 1, 2, 1</div><div class="juri-log-strip border-primary" id="logBlueR2">R2: 2, 1</div><div class="juri-log-strip" id="logBlueR3">R3: -</div></div></div>
                        <div class="col-6"><div class="d-flex flex-column gap-1"><div class="juri-log-strip" id="logRedR1">R1: 2, 1</div><div class="juri-log-strip border-danger" id="logRedR2">R2: 1, 2</div><div class="juri-log-strip" id="logRedR3">R3: -</div></div></div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6 col-md-3 order-1"><button type="button" class="btn-juri-bevel-blue w-100 active-juror-btn" data-corner="blue" data-type="pukulan" data-val="1"><div>PUNCH</div><img src="{{ asset('assets/silat-img/punch.webp') }}" alt="Punch"></button></div>
                        <div class="col-6 col-md-2 order-3 order-md-2"><button type="button" class="btn-juri-bevel-blue btn-juri-del w-100 h-100 small" onclick="showToast818('Hapus nilai terakhir Biru')">DEL LAST BIRU</button></div>
                        <div class="col-md-2 d-none d-md-flex order-md-3 align-items-center justify-content-center"><img src="{{ asset('assets/img/logo-818project.png') }}" alt="818" style="height:44px;"></div>
                        <div class="col-6 col-md-2 order-4 order-md-4"><button type="button" class="btn-juri-bevel-red btn-juri-del w-100 h-100 small" onclick="showToast818('Hapus nilai terakhir Merah')">DEL LAST MERAH</button></div>
                        <div class="col-6 col-md-3 order-2 order-md-5"><button type="button" class="btn-juri-bevel-red w-100 active-juror-btn" data-corner="red" data-type="pukulan" data-val="1"><div>PUNCH</div><img src="{{ asset('assets/silat-img/punch.webp') }}" alt="Punch"></button></div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6 col-md-3 order-1"><button type="button" class="btn-juri-bevel-blue w-100 active-juror-btn" data-corner="blue" data-type="tendangan" data-val="2"><div>KICK</div><img src="{{ asset('assets/silat-img/kick.webp') }}" alt="Kick"></button></div>
                        <div class="col-12 col-md-6 order-3 order-md-2 d-flex align-items-center justify-content-center text-center small font-mono text-secondary py-1">Konsensus &ge;2 dari 3 Juri dalam &le;2 detik</div>
                        <div class="col-6 col-md-3 order-2 order-md-3"><button type="button" class="btn-juri-bevel-red w-100 active-juror-btn" data-corner="red" data-type="tendangan" data-val="2"><div>KICK</div><img src="{{ asset('assets/silat-img/kick.webp') }}" alt="Kick"></button></div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: KP / DEWAN -->
            <div class="tab-pane fade" id="tab-kp-dewan">
                <div class="arena-white-stage p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-5"><div class="row g-2">
                            <div class="col-4"><button type="button" class="btn btn-outline-primary w-100 py-2 fw-bold small dewan-btn" data-corner="blue" data-action="binaan"><img src="{{ asset('assets/silat-img/one_finger.webp') }}" class="p818-hand-icon d-block mx-auto mb-1">Binaan</button></div>
                            <div class="col-4"><button type="button" class="btn btn-outline-primary w-100 py-2 fw-bold small dewan-btn" data-corner="blue" data-action="teguran"><img src="{{ asset('assets/silat-img/two_finger.webp') }}" class="p818-hand-icon rot-up d-block mx-auto mb-1">Teguran</button></div>
                            <div class="col-4"><button type="button" class="btn btn-outline-danger w-100 py-2 fw-bold small dewan-btn" data-corner="blue" data-action="peringatan"><img src="{{ asset('assets/silat-img/hold_one_finger.webp') }}" class="p818-hand-icon d-block mx-auto mb-1">Peringatan</button></div>
                            <div class="col-12"><button type="button" class="btn btn-primary w-100 py-2 fw-bold dewan-btn" data-corner="blue" data-action="jatuhan">JATUHAN SAH BIRU (+3)</button></div>
                        </div></div>
                        <div class="col-md-2 d-flex flex-column justify-content-center text-center"><button type="button" class="btn btn-warning btn-sm fw-bold py-2" onclick="document.getElementById('varTabBtn').click()"><i class="fa-solid fa-video d-block fs-5 mb-1"></i>Verifikasi VAR</button></div>
                        <div class="col-md-5"><div class="row g-2">
                            <div class="col-4"><button type="button" class="btn btn-outline-danger w-100 py-2 fw-bold small dewan-btn" data-corner="red" data-action="binaan"><img src="{{ asset('assets/silat-img/one_finger_red.webp') }}" class="p818-hand-icon d-block mx-auto mb-1">Binaan</button></div>
                            <div class="col-4"><button type="button" class="btn btn-outline-danger w-100 py-2 fw-bold small dewan-btn" data-corner="red" data-action="teguran"><img src="{{ asset('assets/silat-img/two_finger_red.webp') }}" class="p818-hand-icon rot-up d-block mx-auto mb-1">Teguran</button></div>
                            <div class="col-4"><button type="button" class="btn btn-outline-dark w-100 py-2 fw-bold small dewan-btn" data-corner="red" data-action="peringatan"><img src="{{ asset('assets/silat-img/hold_one_finger_red.webp') }}" class="p818-hand-icon d-block mx-auto mb-1">Peringatan</button></div>
                            <div class="col-12"><button type="button" class="btn btn-danger w-100 py-2 fw-bold dewan-btn" data-corner="red" data-action="jatuhan">JATUHAN SAH MERAH (+3)</button></div>
                        </div></div>
                    </div>
                    <div id="matchLogBox" class="p-2 rounded bg-dark text-light font-mono small mt-3" style="height:105px; overflow-y:auto;">
                        <div class="text-success">[SYS] Laravel 818project Scoring &amp; VAR Engine aktif.</div>
                    </div>
                </div>
            </div>

            <!-- TAB 4: VAR -->
            <div class="tab-pane fade" id="tab-var">
                <div class="row g-3">
                    <div class="col-lg-8">
                        <div class="glass-card p-3 p-md-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="badge bg-danger font-mono">REC 60FPS · VAR 4-KAMERA</span>
                                <span class="font-mono small text-gold" id="varTimecode">TC 00:01:28:14 · 0.25x</span>
                            </div>
                            <div class="var-stage p-2 p-sm-3 mb-3 d-flex flex-column justify-content-between">
                                <div class="var-grid-overlay"></div>
                                <div class="d-flex flex-wrap justify-content-between gap-1 position-relative z-1 small font-mono">
                                    <span class="badge bg-dark border border-danger" id="activeCamBadge">CAM 1 · MATRAS UTAMA</span>
                                    <span class="badge bg-warning text-dark" id="varIncidentBadge">REVIEW: JATUHAN BIRU</span>
                                </div>
                                <div class="var-mat-arena my-2 position-relative z-1"><div class="var-mat-circle"><div class="var-fighter bg-primary" id="varBlueDot" style="top:38%; left:26%;">BIRU</div><div class="var-fighter bg-danger" id="varRedDot" style="top:44%; left:54%;">MRH</div></div></div>
                                <div class="position-relative z-1">
                                    <input type="range" class="form-range" min="0" max="100" value="48" id="varScrubber">
                                    <div class="d-flex flex-wrap justify-content-between gap-2 mt-1">
                                        <div class="btn-group btn-group-sm flex-grow-1 flex-sm-grow-0"><button type="button" class="btn btn-crimson" id="btnVarPlay">Play Replay</button><button type="button" class="btn btn-outline-light" id="btnVarPrev">-1f</button><button type="button" class="btn btn-outline-light" id="btnVarNext">+1f</button></div>
                                        <div class="btn-group btn-group-sm flex-grow-1 flex-sm-grow-0"><button type="button" class="btn btn-warning text-dark fw-bold var-speed-btn active" data-speed="0.25">0.25x</button><button type="button" class="btn btn-outline-light var-speed-btn" data-speed="0.5">0.5x</button><button type="button" class="btn btn-outline-light var-speed-btn" data-speed="1">1.0x</button></div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-6 col-sm-3"><button type="button" class="btn btn-crimson w-100 btn-sm font-mono var-cam-btn active" data-cam="CAM 1 · MATRAS UTAMA">CAM 1</button></div>
                                <div class="col-6 col-sm-3"><button type="button" class="btn btn-outline-light-custom w-100 btn-sm font-mono var-cam-btn" data-cam="CAM 2 · SUDUT BIRU">CAM 2</button></div>
                                <div class="col-6 col-sm-3"><button type="button" class="btn btn-outline-light-custom w-100 btn-sm font-mono var-cam-btn" data-cam="CAM 3 · SUDUT MERAH">CAM 3</button></div>
                                <div class="col-6 col-sm-3"><button type="button" class="btn btn-outline-light-custom w-100 btn-sm font-mono var-cam-btn" data-cam="CAM 4 · OVERHEAD">CAM 4</button></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="glass-card p-3 p-md-4 h-100">
                            <h5 class="font-display fw-bold fs-4 mb-3">KEPUTUSAN VAR DEWAN</h5>
                            <select id="varIncidentType" class="form-select form-select-sm bg-dark text-white border-secondary mb-3">
                                <option value="Verifikasi Jatuhan Sudut Biru">Verifikasi Jatuhan Sudut Biru</option>
                                <option value="Verifikasi Jatuhan Sudut Merah">Verifikasi Jatuhan Sudut Merah</option>
                                <option value="Dugaan Pelanggaran Berat Sudut Biru">Dugaan Pelanggaran Berat Sudut Biru</option>
                            </select>
                            <div class="d-grid gap-2 mb-3">
                                <button type="button" class="btn btn-success btn-sm fw-bold var-decide-btn" data-status="valid" data-label="SAH / VALID (+3 Poin)">SAH / VALID (+3 Poin)</button>
                                <button type="button" class="btn btn-danger btn-sm fw-bold var-decide-btn" data-status="invalid" data-label="BATAL / TIDAK SAH">BATAL / TIDAK SAH</button>
                                <button type="button" class="btn btn-warning btn-sm text-dark fw-bold var-decide-btn" data-status="penalty" data-label="PELANGGARAN (-5 Poin)">PELANGGARAN (-5 Poin)</button>
                            </div>
                            <div class="table-responsive" style="max-height:175px; overflow-y:auto;">
                                <table class="table table-sm table-818" id="varLogTable">
                                    <thead><tr><th>Jam</th><th>Insiden</th><th>Keputusan</th></tr></thead>
                                    <tbody>
                                        @foreach ($varLogs as $log)
                                            <tr>
                                                <td class="font-mono" style="font-size:11px">{{ $log->logged_time }}</td>
                                                <td style="font-size:11px">{{ $log->incident }}</td>
                                                <td><span class="badge {{ $log->status === 'valid' ? 'bg-success' : ($log->status === 'penalty' ? 'bg-warning text-dark' : 'bg-danger') }}" style="font-size:10px">{{ $log->decision }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 5: SENI JURI & KP -->
            <div class="tab-pane fade" id="tab-seni-juri">
                <div class="row g-3">
                    <div class="col-lg-6">
                        <div class="arena-white-stage p-3 h-100">
                            <div class="d-flex justify-content-between mb-3"><strong class="text-dark">PENILAIAN JURI SENI / JURUS</strong><strong class="fs-4 text-primary font-mono" id="seniJuriTotal">9.95</strong></div>
                            <div class="row g-2 mb-3">
                                <div class="col-7"><button type="button" class="btn btn-danger w-100 py-3 fw-bold" id="btnWrongMove">WRONG MOVE (-0.01)</button></div>
                                <div class="col-5"><div class="border border-primary rounded p-2 text-center"><div class="small text-muted">ACCURACY</div><div class="fs-4 fw-bold text-dark font-mono" id="seniAccuracy">9.90</div></div></div>
                            </div>
                            <div class="d-flex flex-wrap gap-1 justify-content-center mb-3">
                                @for ($st = 1; $st <= 10; $st++)
                                    @php $v = number_format($st / 100, 2); @endphp
                                    <button type="button" class="btn btn-sm btn-success fw-bold font-mono btn-stamina-score {{ $st === 5 ? 'active border-dark border-2' : '' }}" data-stamina="{{ $v }}">{{ $v }}</button>
                                @endfor
                            </div>
                            <div class="d-flex justify-content-between small font-mono bg-light p-2 rounded border">
                                <span>Wrong: <strong class="text-danger" id="seniWrongCount">0</strong></span>
                                <span>Stamina: <strong class="text-success" id="seniStaminaVal">0.05</strong></span>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0" id="btnResetSeniJuri">Reset</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="arena-white-stage p-3 h-100">
                            <div class="d-flex justify-content-between mb-3"><strong class="text-dark">PANEL PENALTI DEWAN SENI</strong><strong class="fs-4 text-danger font-mono" id="kpSeniTotalPen">-0.00</strong></div>
                            @foreach (['time'=>'PERFORMANCE EXCEEDED TOLERANCE TIME','border'=>'EXCEEDED BORDER LINE 10x10 ARENA','weapon'=>'DROPPING OF WEAPON','attire'=>'IMPERFECT ATTIRE','stay'=>'STAYING > 5 SECONDS'] as $k => $lbl)
                                <div class="row g-1 align-items-center mb-2">
                                    <div class="col-12 col-sm-7"><div class="bg-primary text-white p-2 rounded fw-semibold" style="font-size:0.7rem;">{{ $lbl }}</div></div>
                                    <div class="col-12 col-sm-5 d-flex gap-1">
                                        <button type="button" class="btn btn-secondary btn-sm px-2 kp-pen-clear" data-key="{{ $k }}" style="font-size:0.7rem;">CLR</button>
                                        <button type="button" class="btn btn-danger btn-sm px-2 fw-bold kp-pen-add" data-key="{{ $k }}" style="font-size:0.7rem;">-0.50</button>
                                        <div class="border border-danger rounded text-center fw-bold font-mono flex-grow-1 py-1 text-danger" id="kpPenVal-{{ $k }}" style="font-size:0.75rem;">0.00</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 6: DISPLAY SENI -->
            <div class="tab-pane fade" id="tab-display-seni">
                <div class="arena-white-stage p-3 p-md-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h4 class="font-display fw-bold mb-0 text-dark fs-5 fs-md-4">NADIA KUSUMA PUTRI — TUNGGAL PUTRI</h4>
                        <div class="d-flex gap-2 align-items-center">
                            <div class="bg-dark text-warning font-mono fw-bold px-3 py-1 rounded fs-5 fs-md-4" id="seniTimer">03:00</div>
                            <button type="button" class="btn btn-success btn-sm" id="btnSeniStart" aria-label="Mulai timer seni"><i class="fa-solid fa-play"></i></button>
                            <button type="button" class="btn btn-outline-dark btn-sm" id="btnSeniReset" aria-label="Reset timer seni"><i class="fa-solid fa-rotate-left"></i></button>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        @foreach ([9.95, 9.94, 9.96, 9.95, 9.94, 9.95] as $idx => $sc)
                            <div class="col-4 col-md-2"><div class="bg-info text-dark text-center rounded-top fw-bold font-mono" style="font-size:11px;">JUROR {{ $idx + 1 }}</div><div class="seni-juror-tile rounded-top-0 fs-5 fs-md-4" id="dispSeniJ{{ $idx + 1 }}">{{ number_format($sc, 2) }}</div></div>
                        @endforeach
                    </div>
                    <div class="row g-2 g-md-3 text-center">
                        <div class="col-6 col-md-4"><div class="p-2 p-md-3 rounded bg-light border"><div class="small text-muted">MEDIAN</div><div class="fs-3 fs-md-2 fw-bold font-mono text-dark" id="seniMedian">9.950</div></div></div>
                        <div class="col-6 col-md-4"><div class="p-2 p-md-3 rounded bg-light border"><div class="small text-muted">PENALTI</div><div class="fs-3 fs-md-2 fw-bold font-mono text-danger" id="seniPenaltyDisp">-0.00</div></div></div>
                        <div class="col-12 col-md-4"><div class="p-3 rounded bg-dark text-warning border border-warning"><div class="small text-white-50">FINAL SCORE</div><div class="fs-1 fw-bold font-mono" id="seniFinalScore">9.950</div></div></div>
                    </div>
                </div>
            </div>

            <!-- TAB 7: REKAP -->
            <div class="tab-pane fade" id="tab-rekap">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="glass-card p-3 p-md-4 h-100">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <h5 class="font-display fw-bold fs-4 mb-0">HASIL REKAPAN JUARA</h5>
                                <div class="btn-group btn-group-sm flex-wrap" id="rekapMedalTabs">
                                    <button type="button" class="btn btn-warning text-dark fw-bold" data-med="Emas">Juara 1 (Emas)</button>
                                    <button type="button" class="btn btn-outline-light" data-med="Perak">Juara 2 (Perak)</button>
                                    <button type="button" class="btn btn-outline-light" data-med="Perunggu">Juara 3 Bersama</button>
                                </div>
                            </div>
                            <div class="table-responsive">
                            <table class="table table-sm table-818 mb-0" id="rekapJuaraTable">
                                <thead><tr><th>No</th><th>Nama Atlet</th><th>Kontingen</th><th>Kelas</th><th>Medali</th></tr></thead>
                                <tbody>
                                    <tr data-med="Emas"><td>1</td><td class="fw-bold">Ardian Kusuma Putra</td><td>Kontingen 818 Nusantara</td><td>Remaja E Putra</td><td><span class="badge bg-warning text-dark">Emas</span></td></tr>
                                    <tr data-med="Perak"><td>1</td><td class="fw-bold">Bagas Mahendra Putra</td><td>PSHT Cabang Surabaya</td><td>Remaja E Putra</td><td><span class="badge bg-secondary">Perak</span></td></tr>
                                    <tr data-med="Perunggu"><td>1</td><td class="fw-bold">Fajar Ramadhan</td><td>IKSPI Madiun</td><td>Remaja E Putra</td><td><span class="badge bg-danger">Perunggu</span></td></tr>
                                </tbody>
                            </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="glass-card p-3 p-md-4 h-100">
                            <h5 class="font-display fw-bold fs-4 mb-3">KLASEMEN MEDALI KONTINGEN</h5>
                            <div class="table-responsive">
                            <table class="table table-sm table-818 mb-0">
                                <thead><tr><th>#</th><th>Kontingen</th><th class="text-center text-gold">E</th><th class="text-center">P</th><th class="text-center">Pr</th></tr></thead>
                                <tbody>
                                    @foreach ($medals as $m)
                                        <tr><td class="font-mono">{{ $m['rank'] }}</td><td class="small fw-semibold">{{ $m['contingent'] }}</td><td class="text-center font-mono text-gold fw-bold">{{ $m['gold'] }}</td><td class="text-center font-mono">{{ $m['silver'] }}</td><td class="text-center font-mono">{{ $m['bronze'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/scoring-var.js?v=20261205e') }}"></script>
@endpush
