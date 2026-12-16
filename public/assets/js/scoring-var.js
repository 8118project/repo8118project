/**
 * 818project — Authentic Scoring, Seni/Jurus, Dewan, VAR & Rekap Engine
 * Syncs Display Tanding, Tablet Juri 1-3, Panel KP/Dewan, VAR 4-Kamera, Seni Juri/KP/Display, and Rekap.
 */

(function () {
    'use strict';

    var state = {
        blue: { score: 14, drop: 1, binaan: 0, teguran: 0, peringatan: 0 },
        red:  { score: 12, drop: 1, binaan: 1, teguran: 0, peringatan: 0 },
        round: 2,
        activeJuror: 1,
        timerSec: 120,
        timerInterval: null,
        votes: [],
        logsBlue: { 1: ['1', '2', '1'], 2: ['2', '1'], 3: [] },
        logsRed:  { 1: ['2', '1'], 2: ['1', '2'], 3: [] }
    };

    var el = {
        scoreBlue: document.getElementById('scoreBlue'),
        scoreRed: document.getElementById('scoreRed'),
        blueDrop: document.getElementById('blueDrop'),
        redDrop: document.getElementById('redDrop'),
        blueBinaan: document.getElementById('blueBinaan'),
        redBinaan: document.getElementById('redBinaan'),
        blueTeguran: document.getElementById('blueTeguran'),
        redTeguran: document.getElementById('redTeguran'),
        bluePeringatan: document.getElementById('bluePeringatan'),
        redPeringatan: document.getElementById('redPeringatan'),
        matchTimer: document.getElementById('matchTimer'),
        consensusBanner: document.getElementById('consensusBanner'),
        matchLogBox: document.getElementById('matchLogBox'),
        arenaSelect: document.getElementById('arenaSelect'),
        displayArenaLabel: document.getElementById('displayArenaLabel'),
        juriRoundBadge: document.getElementById('juriRoundBadge'),
        activeJurorLabel: document.getElementById('activeJurorLabel')
    };

    function fmtTime(sec) {
        var m = Math.floor(sec / 60);
        var s = sec % 60;
        return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    }

    function addLog(msg, cls) {
        if (!el.matchLogBox) return;
        var t = new Date().toTimeString().slice(0, 8);
        var div = document.createElement('div');
        div.className = cls || 'text-light';
        div.textContent = '[' + t + '] ' + msg;
        el.matchLogBox.prepend(div);
    }

    function renderBoard() {
        el.scoreBlue.textContent = state.blue.score;
        el.scoreRed.textContent  = state.red.score;
        el.blueDrop.textContent  = state.blue.drop;
        el.redDrop.textContent   = state.red.drop;
        el.blueBinaan.textContent = state.blue.binaan;
        el.redBinaan.textContent  = state.red.binaan;
        el.blueTeguran.textContent = state.blue.teguran;
        el.redTeguran.textContent  = state.red.teguran;
        el.bluePeringatan.textContent = state.blue.peringatan;
        el.redPeringatan.textContent  = state.red.peringatan;
        el.matchTimer.textContent = fmtTime(state.timerSec);
        if (el.juriRoundBadge) el.juriRoundBadge.textContent = state.round;
        for (var r = 1; r <= 3; r++) {
            var lb = document.getElementById('logBlueR' + r);
            var lr = document.getElementById('logRedR' + r);
            if (lb) lb.textContent = 'R' + r + ': ' + (state.logsBlue[r].length ? state.logsBlue[r].join(', ') : '-');
            if (lr) lr.textContent = 'R' + r + ': ' + (state.logsRed[r].length ? state.logsRed[r].join(', ') : '-');
        }
    }

    if (el.arenaSelect) {
        el.arenaSelect.addEventListener('change', function () {
            el.displayArenaLabel.textContent = this.value;
            addLog('Berpindah ke ' + this.value, 'text-info');
        });
    }

    // Round buttons
    document.querySelectorAll('.round-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.round-btn').forEach(function (b) { b.className = 'btn btn-outline-dark round-btn'; });
            this.className = 'btn btn-dark fw-bold round-btn active';
            state.round = parseInt(this.getAttribute('data-round'), 10);
            renderBoard();
            addLog('Memasuki Babak ' + state.round, 'text-warning');
        });
    });

    // Switch Active Juror Tablet (1 / 2 / 3)
    document.querySelectorAll('.juror-switch-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.juror-switch-btn').forEach(function (b) { b.className = 'btn btn-sm btn-outline-light px-3 juror-switch-btn'; });
            this.className = 'btn btn-sm btn-success fw-bold px-3 juror-switch-btn active';
            state.activeJuror = parseInt(this.getAttribute('data-juror'), 10);
            if (el.activeJurorLabel) el.activeJurorLabel.textContent = 'JURI ' + state.activeJuror;
        });
    });

    // Timer
    document.getElementById('btnTimerStart').addEventListener('click', function () {
        if (state.timerInterval) return;
        addLog('Waktu Babak ' + state.round + ' dimulai', 'text-success');
        state.timerInterval = setInterval(function () {
            if (state.timerSec > 0) {
                state.timerSec--;
                renderBoard();
            } else {
                clearInterval(state.timerInterval);
                state.timerInterval = null;
                addLog('WAKTU HABIS — Babak ' + state.round + ' selesai', 'text-warning');
                if (window.showToast818) window.showToast818('Waktu Babak ' + state.round + ' Selesai!');
            }
        }, 1000);
    });
    document.getElementById('btnTimerPause').addEventListener('click', function () {
        clearInterval(state.timerInterval);
        state.timerInterval = null;
    });
    document.getElementById('btnTimerReset').addEventListener('click', function () {
        clearInterval(state.timerInterval);
        state.timerInterval = null;
        state.timerSec = 120;
        renderBoard();
    });
    document.getElementById('btnResetMatch').addEventListener('click', function () {
        clearInterval(state.timerInterval);
        state.timerInterval = null;
        state.blue = { score: 0, drop: 0, binaan: 0, teguran: 0, peringatan: 0 };
        state.red  = { score: 0, drop: 0, binaan: 0, teguran: 0, peringatan: 0 };
        state.logsBlue = { 1: [], 2: [], 3: [] };
        state.logsRed  = { 1: [], 2: [], 3: [] };
        state.timerSec = 120;
        state.votes = [];
        renderBoard();
        addLog('Partai direset ke 0 - 0', 'text-warning');
    });

    function flashLamp(corner, judge, mode) {
        var lamp = document.getElementById('lamp-' + corner + '-' + judge);
        if (!lamp) return;
        lamp.classList.remove('lit-blue', 'lit-red', 'lit-valid');
        lamp.classList.add(mode);
        setTimeout(function () { lamp.classList.remove(mode); }, 1800);
    }

    // Active Juror Tablet Buttons (3-Judge 2-Second Consensus)
    document.querySelectorAll('.active-juror-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var judge  = String(state.activeJuror);
            var corner = this.getAttribute('data-corner');
            var type   = this.getAttribute('data-type');
            var val    = parseInt(this.getAttribute('data-val'), 10);
            var now    = Date.now();

            if (corner === 'blue') state.logsBlue[state.round].push(String(val));
            else state.logsRed[state.round].push(String(val));

            state.votes = state.votes.filter(function (v) { return (now - v.ts) <= 2000; });
            var exists = state.votes.some(function (v) { return v.judge === judge && v.corner === corner && v.type === type; });
            if (!exists) state.votes.push({ judge: judge, corner: corner, type: type, val: val, ts: now });

            flashLamp(corner, judge, corner === 'blue' ? 'lit-blue' : 'lit-red');

            var matching = state.votes.filter(function (v) { return v.corner === corner && v.type === type; });
            var cLabel = corner === 'blue' ? 'SUDUT BIRU' : 'SUDUT MERAH';

            if (matching.length >= 2) {
                state[corner].score += val;
                matching.forEach(function (m) { flashLamp(corner, m.judge, 'lit-valid'); });
                state.votes = state.votes.filter(function (v) { return !(v.corner === corner && v.type === type); });
                el.consensusBanner.className = 'p-2 px-3 rounded-3 font-mono small bg-success bg-opacity-25 border border-success text-success text-center fw-bold';
                el.consensusBanner.textContent = 'POIN SAH! ' + cLabel + ' +' + val + ' (' + type.toUpperCase() + ' · Konsensus ' + matching.length + ' Juri)';
                addLog('SAH: ' + cLabel + ' +' + val + ' (' + type + ', konsensus ' + matching.length + ' Juri)', 'text-success');
                if (window.showToast818) window.showToast818('POIN SAH! ' + cLabel + ' +' + val);
            } else {
                el.consensusBanner.className = 'p-2 px-3 rounded-3 font-mono small bg-warning bg-opacity-10 border border-warning text-warning text-center';
                el.consensusBanner.textContent = 'Juri ' + judge + ' menekan ' + cLabel + ' +' + val + ' — Menunggu 1 juri lain dalam 2 detik...';
                if (window.showToast818) window.showToast818('Juri ' + judge + ': ' + cLabel + ' +' + val + ' (tunggu konsensus)');
            }
            renderBoard();
        });
    });

    // Dewan Buttons
    document.querySelectorAll('.dewan-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var corner = this.getAttribute('data-corner');
            var action = this.getAttribute('data-action');
            var label  = corner === 'blue' ? 'BIRU' : 'MERAH';
            if (action === 'jatuhan') { state[corner].drop++; state[corner].score += 3; addLog('DEWAN: Jatuhan SAH ' + label + ' (+3)', 'text-info'); }
            else if (action === 'binaan') { state[corner].binaan++; addLog('DEWAN: Binaan ' + label, 'text-secondary'); }
            else if (action === 'teguran') { state[corner].teguran++; var p = state[corner].teguran >= 2 ? 2 : 1; state[corner].score -= p; addLog('DEWAN: Teguran ' + label + ' (-' + p + ')', 'text-warning'); }
            else if (action === 'peringatan') { state[corner].peringatan++; var pv = state[corner].peringatan >= 2 ? 10 : 5; state[corner].score -= pv; addLog('DEWAN: Peringatan ' + label + ' (-' + pv + ')', 'text-danger'); }
            renderBoard();
            if (window.showToast818) window.showToast818('Dewan: ' + action.toUpperCase() + ' ' + label + ' diterapkan ke Display');
        });
    });

    var quickVarBtn = document.getElementById('btnQuickVarFromBoard');
    if (quickVarBtn) {
        quickVarBtn.addEventListener('click', function () {
            clearInterval(state.timerInterval);
            state.timerInterval = null;
            bootstrap.Tab.getOrCreateInstance(document.getElementById('varTabBtn')).show();
            addLog('VERIFIKASI VAR DIMINTA — Waktu dijeda', 'text-danger');
        });
    }

    // VAR Console
    var varScrubber = document.getElementById('varScrubber');
    var varBlueDot  = document.getElementById('varBlueDot');
    var varRedDot   = document.getElementById('varRedDot');
    var varTimecode = document.getElementById('varTimecode');
    var activeCamBadge = document.getElementById('activeCamBadge');
    var varIncidentType = document.getElementById('varIncidentType');
    var varIncidentBadge = document.getElementById('varIncidentBadge');
    var varSpeed = 0.25;
    var varPlayTimer = null;
    var activeCam = 'CAM 1 · MATRAS UTAMA';

    function updateVarFrame(val) {
        var pct = parseInt(val, 10);
        if (varBlueDot && varRedDot) {
            varBlueDot.style.left = (20 + pct * 0.28) + '%';
            varBlueDot.style.top  = (45 - Math.sin(pct / 12) * 14) + '%';
            varRedDot.style.left  = (68 - pct * 0.22) + '%';
            varRedDot.style.top   = (42 + Math.cos(pct / 10) * 14) + '%';
        }
        if (varTimecode) varTimecode.textContent = 'TC 00:01:28:' + String(pct % 60).padStart(2, '0') + ' · ' + varSpeed + 'x SLOW-MO';
    }
    if (varScrubber) varScrubber.addEventListener('input', function () { updateVarFrame(this.value); });
    document.getElementById('btnVarPrev').addEventListener('click', function () { varScrubber.value = Math.max(0, parseInt(varScrubber.value, 10) - 2); updateVarFrame(varScrubber.value); });
    document.getElementById('btnVarNext').addEventListener('click', function () { varScrubber.value = Math.min(100, parseInt(varScrubber.value, 10) + 2); updateVarFrame(varScrubber.value); });
    document.getElementById('btnVarPlay').addEventListener('click', function () {
        if (varPlayTimer) { clearInterval(varPlayTimer); varPlayTimer = null; this.innerHTML = '<i class="fa-solid fa-play me-1"></i>Play Replay'; return; }
        this.innerHTML = '<i class="fa-solid fa-pause me-1"></i>Pause';
        varPlayTimer = setInterval(function () { varScrubber.value = (parseInt(varScrubber.value, 10) + 1) % 101; updateVarFrame(varScrubber.value); }, Math.round(45 / varSpeed));
    });
    document.querySelectorAll('.var-speed-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.var-speed-btn').forEach(function (b) { b.className = 'btn btn-outline-light var-speed-btn'; });
            this.className = 'btn btn-warning text-dark fw-bold var-speed-btn active';
            varSpeed = parseFloat(this.getAttribute('data-speed'));
            updateVarFrame(varScrubber.value);
        });
    });
    document.querySelectorAll('.var-cam-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.var-cam-btn').forEach(function (b) { b.className = 'btn btn-outline-light-custom w-100 btn-sm font-mono var-cam-btn'; });
            this.className = 'btn btn-crimson w-100 btn-sm font-mono var-cam-btn active';
            activeCam = this.getAttribute('data-cam');
            activeCamBadge.textContent = activeCam;
        });
    });
    if (varIncidentType) varIncidentType.addEventListener('change', function () { varIncidentBadge.textContent = 'REVIEW: ' + this.value.toUpperCase(); });

    document.querySelectorAll('.var-decide-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var status = this.getAttribute('data-status');
            var decisionLabel = this.getAttribute('data-label');
            var incident = varIncidentType.value;
            var corner = incident.toLowerCase().indexOf('biru') !== -1 ? 'blue' : 'red';
            if (status === 'valid') { state[corner].score += 3; state[corner].drop++; renderBoard(); }
            else if (status === 'penalty') { state[corner].score -= 5; state[corner].peringatan++; renderBoard(); }

            fetch((window.APP_BASE_URL || '') + '/api/v1/var-logs', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ arena: el.arenaSelect ? el.arenaSelect.value : 'ARENA A', cam: activeCam, incident: incident, decision: decisionLabel, status: status })
            }).then(function (r) { return r.json(); }).then(function (res) {
                var tbody = document.querySelector('#varLogTable tbody');
                if (tbody && res && res.entry) {
                    var badgeCls = status === 'valid' ? 'bg-success' : (status === 'penalty' ? 'bg-warning text-dark' : 'bg-danger');
                    var tr = document.createElement('tr');
                    tr.innerHTML = '<td class="font-mono" style="font-size:11px">' + res.entry.time + '</td><td style="font-size:11px">' + res.entry.incident + '</td><td><span class="badge ' + badgeCls + '" style="font-size:10px">' + res.entry.decision + '</span></td>';
                    tbody.prepend(tr);
                }
                if (window.showToast818) window.showToast818('Keputusan VAR disimpan: ' + decisionLabel);
            });
        });
    });

    // =========================================================================
    // AUTHENTIC SENI / JURUS ENGINE (seni_2027_1 Juri + KP + Display Sync)
    // =========================================================================
    var seniState = {
        wrongMoves: 0,
        stamina: 0.05,
        penalties: { time: 0, border: 0, weapon: 0, attire: 0, stay: 0 },
        otherJurors: [9.94, 9.96, 9.95, 9.94, 9.95]
    };

    function renderSeni() {
        var acc = Math.max(0, 9.90 - (seniState.wrongMoves * 0.01));
        var j1Total = acc + seniState.stamina;
        var totalPen = 0;
        Object.keys(seniState.penalties).forEach(function (k) {
            totalPen += seniState.penalties[k];
            var box = document.getElementById('kpPenVal-' + k);
            if (box) box.textContent = seniState.penalties[k].toFixed(2);
        });

        document.getElementById('seniAccuracy').textContent = acc.toFixed(2);
        document.getElementById('seniWrongCount').textContent = seniState.wrongMoves;
        document.getElementById('seniStaminaVal').textContent = seniState.stamina.toFixed(2);
        document.getElementById('seniJuriTotal').textContent = j1Total.toFixed(2);
        document.getElementById('kpSeniTotalPen').textContent = '-' + totalPen.toFixed(2);

        // Sync Display Seni Juror 1 & Median
        var d1 = document.getElementById('dispSeniJ1');
        if (d1) d1.textContent = j1Total.toFixed(2);
        var allScores = [j1Total].concat(seniState.otherJurors).sort(function (a, b) { return a - b; });
        var median = (allScores[2] + allScores[3]) / 2;
        var finalScore = Math.max(0, median - totalPen);
        document.getElementById('seniMedian').textContent = median.toFixed(3);
        document.getElementById('seniPenaltyDisp').textContent = '-' + totalPen.toFixed(2);
        document.getElementById('seniFinalScore').textContent = finalScore.toFixed(3);
    }

    document.getElementById('btnWrongMove').addEventListener('click', function () { seniState.wrongMoves++; renderSeni(); });
    document.getElementById('btnResetSeniJuri').addEventListener('click', function () { seniState.wrongMoves = 0; seniState.stamina = 0.05; renderSeni(); });
    document.querySelectorAll('.btn-stamina-score').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.btn-stamina-score').forEach(function (b) { b.classList.remove('active', 'border-dark', 'border-2'); });
            this.classList.add('active', 'border-dark', 'border-2');
            seniState.stamina = parseFloat(this.getAttribute('data-stamina'));
            renderSeni();
        });
    });
    document.querySelectorAll('.kp-pen-add').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var k = this.getAttribute('data-key');
            seniState.penalties[k] += 0.50;
            renderSeni();
        });
    });
    document.querySelectorAll('.kp-pen-clear').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var k = this.getAttribute('data-key');
            seniState.penalties[k] = 0;
            renderSeni();
        });
    });

    // Seni Timer
    var seniSec = 180, seniInt = null;
    document.getElementById('btnSeniStart').addEventListener('click', function () {
        if (seniInt) return;
        seniInt = setInterval(function () {
            if (seniSec > 0) { seniSec--; document.getElementById('seniTimer').textContent = fmtTime(seniSec); }
            else { clearInterval(seniInt); seniInt = null; }
        }, 1000);
    });
    document.getElementById('btnSeniReset').addEventListener('click', function () { clearInterval(seniInt); seniInt = null; seniSec = 180; document.getElementById('seniTimer').textContent = '03:00'; });

    // Rekap Juara Medal Filter Tabs (drowing818)
    document.querySelectorAll('#rekapMedalTabs [data-med]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var med = this.getAttribute('data-med');
            document.querySelectorAll('#rekapMedalTabs button').forEach(function (b) { b.className = 'btn btn-outline-light'; });
            this.className = 'btn btn-warning text-dark fw-bold';
            document.querySelectorAll('#rekapJuaraTable tbody tr').forEach(function (tr) {
                tr.style.display = tr.getAttribute('data-med') === med ? '' : 'none';
            });
        });
    });

    renderBoard();
    renderSeni();
})();
