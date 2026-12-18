@extends('layouts.app')
@section('title', 'Upload Event & Rekapan Instan — Super Admin')

@section('content')
@php
    $activeTab = request()->query('tab') === 'recap' ? 'recap' : 'create';
@endphp
<section class="py-4">
    <div class="container-1440">
        <!-- Header -->
        <div class="bento-card p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <a href="{{ route('dashboard') }}" class="small font-mono text-muted-custom text-decoration-none d-inline-block mb-1">
                    <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali ke Dashboard
                </a>
                <h1 class="font-combat fs-1 mb-0" style="color: var(--text-primary); line-height: 1.04;">
                    UPLOAD EVENT &amp; REKAPAN INSTAN
                </h1>
                <div class="small text-muted-custom">
                    Unggah proposal PDF, cover poster, logo, serta file Excel (<code>.xlsx</code>) rekap medali — otomatis ter-parse dan langsung tayang di web.
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('kejuaraan') }}" target="_blank" class="btn btn-outline-light-custom btn-sm rounded-3 px-3">Lihat Direktori Event</a>
                <a href="{{ route('live-schedule') }}" target="_blank" class="btn btn-outline-light-custom btn-sm rounded-3 px-3">Lihat History Event</a>
            </div>
        </div>

        @if (session('toast'))
            <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2 small" role="alert">
                <div><i class="fa-solid fa-circle-check me-2" aria-hidden="true"></i><strong>{{ session('toast') }}</strong></div>
                @if (session('published_event_url'))
                    <a href="{{ session('published_event_url') }}" target="_blank" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold">
                        Buka Halaman Event &rarr;
                    </a>
                @endif
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger small" role="alert">
                <strong>Terjadi kesalahan:</strong>
                <ul class="mb-0 mt-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Mode Switcher Tabs -->
        <ul class="nav nav-pills gap-2 mb-4" role="tablist">
            <li class="nav-item">
                <button class="nav-link {{ $activeTab === 'create' ? 'active' : '' }} rounded-3 px-4 py-2 fw-semibold" data-bs-toggle="pill" data-bs-target="#pub-create" type="button">
                    <i class="fa-solid fa-calendar-plus me-2" aria-hidden="true"></i>1. Buat &amp; Publish Event Baru
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link {{ $activeTab === 'recap' ? 'active' : '' }} rounded-3 px-4 py-2 fw-semibold" data-bs-toggle="pill" data-bs-target="#pub-recap" type="button">
                    <i class="fa-solid fa-file-excel me-2" aria-hidden="true"></i>2. Upload Rekapan Event Selesai (Excel &amp; PDF)
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: BUAT & PUBLISH EVENT BARU -->
            <div class="tab-pane fade {{ $activeTab === 'create' ? 'show active' : '' }}" id="pub-create">
                <form method="post" action="{{ route('dashboard.publisher.create') }}" enctype="multipart/form-data" class="bento-card p-4" id="instantCreateForm">
                    @csrf
                    <input type="hidden" name="categories_count" id="inpCategoriesCount" value="0">
                    <input type="hidden" name="putra" id="inpPutra" value="0">
                    <input type="hidden" name="putri" id="inpPutri" value="0">
                    <input type="hidden" name="tanding" id="inpTanding" value="0">
                    <input type="hidden" name="seni" id="inpSeni" value="0">
                    <input type="hidden" name="tm_date" id="inpTmDate" value="">
                    <input type="hidden" name="reg_deadline_display" id="inpRegDeadlineDisplay" value="">
                    <input type="hidden" name="bank_name" id="inpBankName" value="">
                    <input type="hidden" name="bank_holder" id="inpBankHolder" value="">
                    <input type="hidden" name="parsed_report_json" id="inpParsedReportJson" value="">

                    <!-- INSTANT AUTO-DETECT DROPZONE -->
                    <div class="p-3 p-md-4 rounded-4 mb-4" style="background: linear-gradient(135deg, rgba(220,38,38,0.12) 0%, rgba(16,20,29,0.85) 55%, rgba(37,99,235,0.12) 100%); border: 1px solid rgba(220,38,38,0.38);">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <span class="badge bg-danger font-mono mb-1"><i class="fa-solid fa-bolt me-1" aria-hidden="true"></i>MODE UPLOAD INSTAN OTOMATIS</span>
                                <h2 class="font-combat fs-2 mb-0" style="color: var(--text-primary);">UPLOAD PROPOSAL PDF &amp;/ATAU REPORT DATA PDF</h2>
                                <div class="small text-muted-custom">Cukup pilih file PDF — sistem otomatis membaca judul, tanggal, venue, statistik atlet/kontingen, mengekstrak <strong>cover poster halaman 1</strong>, lalu siap diposting dalam 1 klik.</div>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="autoPublishSwitch">
                                <label class="form-check-label small fw-semibold text-gold" for="autoPublishSwitch">Auto-Publish langsung setelah terbaca</label>
                            </div>
                        </div>

                        <div class="row g-3 align-items-start">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold"><i class="fa-solid fa-file-pdf text-danger me-1" aria-hidden="true"></i>Proposal Event (PDF)</label>
                                <input type="file" name="proposal_pdf" id="inpProposalPdf" accept=".pdf" class="form-control">
                                <div class="form-text text-muted-custom" style="font-size:0.72rem;">Otomatis deteksi info event &amp; cover poster halaman 1.</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold"><i class="fa-solid fa-chart-pie text-info me-1" aria-hidden="true"></i>Report Data Statistik (PDF)</label>
                                <input type="file" name="report_pdf" id="inpReportPdf" accept=".pdf" class="form-control">
                                <div class="form-text text-muted-custom" style="font-size:0.72rem;">Otomatis deteksi total peserta, kontingen &amp; status Selesai.</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold"><i class="fa-solid fa-file-excel text-success me-1" aria-hidden="true"></i>Excel Rekap Medali (<code>.xlsx</code>, opsional)</label>
                                <input type="file" name="medal_files[]" accept=".xlsx" multiple class="form-control">
                                <div class="form-text text-muted-custom" style="font-size:0.72rem;">Opsional: bisa pilih sekaligus semua jenjang.</div>
                            </div>
                        </div>

                        <!-- Auto-Detect Status & Cover Preview -->
                        <div class="mt-3 d-none" id="pdfDetectBox">
                            <div class="p-3 rounded-3 d-flex flex-wrap align-items-center gap-3" style="background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.35);">
                                <img id="autoPosterPreview" src="" alt="Preview Cover Poster" class="rounded-3 d-none" style="width:68px;height:86px;object-fit:cover;border:1px solid rgba(255,255,255,0.25);">
                                <div class="flex-grow-1 min-w-0">
                                    <div class="small font-mono fw-bold text-success" id="pdfDetectStatus"><i class="fa-solid fa-spinner fa-spin me-1"></i>Membaca PDF...</div>
                                    <div class="small text-muted-custom mt-1" id="pdfDetectSummary"></div>
                                </div>
                                <button type="submit" class="btn btn-crimson btn-sm rounded-3 px-4 py-2 fw-semibold">
                                    <i class="fa-solid fa-rocket me-1" aria-hidden="true"></i>Posting Sekarang
                                </button>
                            </div>
                        </div>
                    </div>

                    <h3 class="font-combat fs-4 mb-1" style="color: var(--text-primary);">DATA EVENT (TERISI OTOMATIS / BISA DISESUAIKAN)</h3>
                    <p class="small text-muted-custom mb-3">Semua kolom di bawah otomatis terisi dari PDF yang Anda unggah — Anda tetap bisa mengedit manual bila perlu.</p>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Nama Kejuaraan <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="inpTitle" value="{{ old('title') }}" required class="form-control" placeholder="Otomatis terisi dari PDF atau ketik manual...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Status Tayang <span class="text-danger">*</span></label>
                            <select name="status" id="inpStatus" class="form-select" required>
                                <option value="open" @selected(old('status') === 'open')>Pendaftaran Dibuka (Open)</option>
                                <option value="upcoming" @selected(old('status', 'upcoming') === 'upcoming')>Akan Datang / Pendaftaran Ditutup</option>
                                <option value="live" @selected(old('status') === 'live')>Sedang Berlangsung (Live)</option>
                                <option value="finished" @selected(old('status') === 'finished')>Selesai (History Event)</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Level / Kategori Event <span class="text-danger">*</span></label>
                            <input type="text" name="level" id="inpLevel" value="{{ old('level', 'Nasional · Prestasi & Pemasalan') }}" required class="form-control" placeholder="Nasional / Provinsi / Kabupaten">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="text" name="date_display" id="inpDateDisplay" value="{{ old('date_display') }}" required class="form-control" placeholder="Contoh: 18 – 20 Desember 2026">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Batas Pendaftaran (opsional)</label>
                            <input type="date" name="reg_deadline" id="inpRegDeadline" value="{{ old('reg_deadline') }}" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Lokasi / GOR Venue <span class="text-danger">*</span></label>
                            <input type="text" name="venue" id="inpVenue" value="{{ old('venue') }}" required class="form-control" placeholder="Contoh: GOR Sritex Arena, Kota Surakarta">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Penyelenggara / Panitia</label>
                            <input type="text" name="organizer" id="inpOrganizer" value="{{ old('organizer') }}" class="form-control" placeholder="Contoh: Pengkot IPSI Surakarta">
                        </div>

                        <div class="col-4 col-md-2">
                            <label class="form-label small fw-semibold">Total Atlet</label>
                            <input type="number" name="athletes_count" id="inpAthletes" value="{{ old('athletes_count', 0) }}" min="0" class="form-control">
                        </div>
                        <div class="col-4 col-md-2">
                            <label class="form-label small fw-semibold">Kontingen</label>
                            <input type="number" name="contingents_count" id="inpContingents" value="{{ old('contingents_count', 0) }}" min="0" class="form-control">
                        </div>
                        <div class="col-4 col-md-2">
                            <label class="form-label small fw-semibold">Gelanggang</label>
                            <input type="number" name="arenas" id="inpArenas" value="{{ old('arenas', 3) }}" min="1" max="20" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Biaya Tanding (Rp)</label>
                            <input type="number" name="fee_tanding" id="inpFeeTanding" value="{{ old('fee_tanding', 250000) }}" min="0" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Rekening Panitia</label>
                            <input type="text" name="bank_acc" id="inpBankAcc" value="{{ old('bank_acc') }}" class="form-control" placeholder="BCA 1234567890">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Ringkasan / Deskripsi Singkat</label>
                            <textarea name="excerpt" id="inpExcerpt" rows="2" class="form-control" placeholder="Otomatis terisi dari PDF atau tulis ringkasan singkat...">{{ old('excerpt') }}</textarea>
                        </div>

                        <!-- Optional Manual Cover / Logo Override -->
                        <div class="col-12">
                            <div class="p-3 rounded-3" style="background: var(--bg-subtle); border: 1px dashed var(--border-hover);">
                                <div class="font-mono small fw-bold text-gold mb-2">
                                    <i class="fa-solid fa-image me-1" aria-hidden="true"></i>COVER POSTER &amp; LOGO (OPSIONAL — COVER OTOMATIS DIAMBIL DARI HALAMAN 1 PROPOSAL PDF)
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Cover Poster Manual (JPG/PNG/WebP)</label>
                                        <input type="file" name="poster_file" id="inpPosterFile" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Logo Event (PNG/JPG)</label>
                                        <input type="file" name="logo_file" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 d-flex justify-content-end pt-2">
                            <button type="submit" class="btn btn-crimson rounded-3 px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-rocket me-2" aria-hidden="true"></i>Publish Event Sekarang
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- TAB 2: UPLOAD REKAPAN EVENT SELESAI -->
            <div class="tab-pane fade {{ $activeTab === 'recap' ? 'show active' : '' }}" id="pub-recap">
                <form method="post" action="{{ route('dashboard.publisher.recap') }}" enctype="multipart/form-data" class="bento-card p-4" id="recapPublishForm">
                    @csrf
                    <input type="hidden" name="parsed_report_json" id="recapParsedReportJson" value="">
                    <h2 class="font-combat fs-3 mb-1" style="color: var(--text-primary);">UPLOAD REKAPAN HASIL EVENT SELESAI (EXCEL &amp; PDF)</h2>
                    <p class="small text-muted-custom mb-4">Pilih event, unggah file Excel (<code>.xlsx</code>) perolehan medali per jenjang &amp; Report PDF. Sistem otomatis membaca sheet <code>JUARA / KONTINGEN / EMAS / PERAK / PERUNGGU</code> dan menampilkan preview sebelum tayang.</p>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Pilih Event Target <span class="text-danger">*</span></label>
                            <select name="event_slug" class="form-select" required>
                                <option value="">-- Pilih Kejuaraan --</option>
                                @foreach ($events as $ev)
                                    @php
                                        $docs = is_array($ev->documents) ? $ev->documents : [];
                                        $hasMed = !empty($docs['archive_medal_rekap']) || !empty($docs['upcoming_medal_rekap']);
                                    @endphp
                                    <option value="{{ $ev->slug }}" @selected(old('event_slug') === $ev->slug)>
                                        [{{ strtoupper($ev->status_label) }}] {{ $ev->title }} ({{ $ev->date_display }}){{ $hasMed ? ' ✓ Sudah ada rekap medali' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="markFinishedSwitch" name="mark_finished" value="1" checked>
                                <label class="form-check-label small fw-semibold" for="markFinishedSwitch">Tandai sebagai Event Selesai</label>
                            </div>
                        </div>

                        <div class="col-4 col-md-4">
                            <label class="form-label small fw-semibold">Update Total Atlet (opsional)</label>
                            <input type="number" name="athletes_count" id="recapAthletes" min="0" class="form-control" placeholder="Biarkan kosong jika tetap">
                        </div>
                        <div class="col-4 col-md-4">
                            <label class="form-label small fw-semibold">Update Kontingen (opsional)</label>
                            <input type="number" name="contingents_count" id="recapContingents" min="0" class="form-control" placeholder="Biarkan kosong jika tetap">
                        </div>
                        <div class="col-4 col-md-4">
                            <label class="form-label small fw-semibold">Gelanggang (opsional)</label>
                            <input type="number" name="arenas" id="recapArenas" min="1" max="20" class="form-control" placeholder="Contoh: 3">
                        </div>

                        <!-- File Uploads -->
                        <div class="col-12">
                            <div class="p-3 p-md-4 rounded-3" style="background: var(--bg-subtle); border: 1px dashed var(--border-hover);">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold"><i class="fa-solid fa-file-excel text-success me-1" aria-hidden="true"></i>Upload Excel Rekap Medali (<code>.xlsx</code>, multi-file)</label>
                                        <input type="file" name="medal_files[]" id="recapMedalFiles" accept=".xlsx" multiple class="form-control">
                                        <div class="form-text text-muted-custom" style="font-size:0.74rem;">
                                            Pilih 1–6 file sekaligus (mis. <code>JUARA_FAVORIT.xlsx</code>, <code>1_JUARA_UMUM_USIA_DINI.xlsx</code>, dst.). Nama kategori otomatis terdeteksi dari nama file.
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold"><i class="fa-solid fa-file-pdf text-danger me-1" aria-hidden="true"></i>Report Resmi (PDF)</label>
                                        <input type="file" name="report_pdf" id="recapReportPdf" accept=".pdf" class="form-control">
                                        <div class="form-text text-muted-custom" id="recapReportStatus" style="font-size:0.72rem;">Otomatis baca tabel statistik &amp; semua kontingen.</div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold"><i class="fa-solid fa-image text-info me-1" aria-hidden="true"></i>Update Poster Cover</label>
                                        <input type="file" name="poster_file" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Live Excel Preview Box -->
                        <div class="col-12 d-none" id="excelPreviewWrap">
                            <div class="p-3 rounded-3" style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.35);">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong class="small font-mono text-success"><i class="fa-solid fa-magnifying-glass-chart me-1" aria-hidden="true"></i>PREVIEW HASIL PARSE EXCEL OTOMATIS</strong>
                                    <span class="small font-mono text-muted-custom" id="excelPreviewStatus">Memproses...</span>
                                </div>
                                <div id="excelPreviewBody" class="row g-2 small"></div>
                            </div>
                        </div>

                        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2">
                            <button type="button" id="btnPreviewExcel" class="btn btn-outline-light-custom rounded-3 px-3 py-2 small fw-semibold">
                                <i class="fa-solid fa-eye me-1" aria-hidden="true"></i>Cek &amp; Preview Excel
                            </button>
                            <button type="submit" class="btn btn-crimson rounded-3 px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-upload me-2" aria-hidden="true"></i>Terbitkan Rekapan ke Web
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
(function () {
    // 1. Instant PDF Auto-Detect + Auto Cover Poster Renderer (pdf.js)
    const propInput = document.getElementById('inpProposalPdf');
    const repInput = document.getElementById('inpReportPdf');
    const posterInput = document.getElementById('inpPosterFile');
    const detectBox = document.getElementById('pdfDetectBox');
    const detectStatus = document.getElementById('pdfDetectStatus');
    const detectSummary = document.getElementById('pdfDetectSummary');
    const posterPreview = document.getElementById('autoPosterPreview');
    const autoPublishSwitch = document.getElementById('autoPublishSwitch');
    const createForm = document.getElementById('instantCreateForm');

    if (window.pdfjsLib) {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    }

    async function ensureTesseract() {
        if (window.Tesseract) return window.Tesseract;
        await new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
            s.onload = resolve;
            s.onerror = reject;
            document.head.appendChild(s);
        });
        return window.Tesseract;
    }

    async function ocrPdfPages(pdf, limit, onStatus) {
        const Tess = await ensureTesseract();
        const ocrLimit = Math.min(limit, 15);
        const worker = await Tess.createWorker('eng');
        await worker.setParameters({
            tessedit_pageseg_mode: '6',
            preserve_interword_spaces: '1'
        });
        const pageTexts = [];
        try {
            for (let p = 1; p <= ocrLimit; p++) {
                if (onStatus) onStatus('PDF berupa gambar (Print to PDF / Scan) — membaca OCR halaman ' + p + '/' + ocrLimit + '...');
                const page = await pdf.getPage(p);
                const vp0 = page.getViewport({ scale: 1 });
                const scale = Math.min(3.0, 2200 / vp0.width);
                const vp = page.getViewport({ scale });
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(vp.width);
                canvas.height = Math.round(vp.height);
                await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
                const { data } = await worker.recognize(canvas);
                pageTexts.push((data && data.text) ? data.text : '');
            }
        } finally {
            await worker.terminate();
        }
        return { text: pageTexts.join('\n=== PAGE BREAK ===\n'), isOcr: true };
    }

    async function readPdfText(file, maxPages = 30, onStatus = null) {
        if (!file || !window.pdfjsLib) return { text: '', isOcr: false };
        const buf = await file.arrayBuffer();
        const pdf = await pdfjsLib.getDocument({ data: buf }).promise;
        const limit = Math.min(pdf.numPages, maxPages);
        const pageTexts = [];
        for (let p = 1; p <= limit; p++) {
            const page = await pdf.getPage(p);
            const content = await page.getTextContent();
            const rows = [];
            for (const it of content.items) {
                const str = (it.str || '').trim();
                if (!str) continue;
                const y = it.transform ? it.transform[5] : 0;
                const x = it.transform ? it.transform[4] : 0;
                let row = rows.find(r => Math.abs(r.y - y) <= 3.5);
                if (!row) {
                    row = { y, items: [] };
                    rows.push(row);
                }
                row.items.push({ x, str });
            }
            rows.sort((a, b) => b.y - a.y);
            const lines = rows.map(r => {
                r.items.sort((a, b) => a.x - b.x);
                return r.items.map(i => i.str).join(' ');
            });
            pageTexts.push(lines.join('\n'));
        }
        const joined = pageTexts.join('\n=== PAGE BREAK ===\n');
        const cleanLen = joined.replace(/=== PAGE BREAK ===|\s+/g, '').length;
        if (cleanLen < 120) {
            return await ocrPdfPages(pdf, limit, onStatus);
        }
        return { text: joined, isOcr: false };
    }

    async function renderCoverPoster(file) {
        if (!file || !window.pdfjsLib) return null;
        const buf = await file.arrayBuffer();
        const pdf = await pdfjsLib.getDocument({ data: buf }).promise;
        const page = await pdf.getPage(1);
        const vp0 = page.getViewport({ scale: 1 });
        const scale = Math.min(2.2, 850 / vp0.width);
        const vp = page.getViewport({ scale });
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(vp.width);
        canvas.height = Math.round(vp.height);
        await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;

        return new Promise((resolve) => {
            canvas.toBlob((blob) => {
                if (!blob) return resolve(null);
                const coverFile = new File([blob], 'auto-cover-poster.jpg', { type: 'image/jpeg' });
                resolve({ file: coverFile, dataUrl: canvas.toDataURL('image/jpeg', 0.84) });
            }, 'image/jpeg', 0.86);
        });
    }

    async function runPdfAutoDetect() {
        const propFile = propInput && propInput.files ? propInput.files[0] : null;
        const repFile = repInput && repInput.files ? repInput.files[0] : null;
        if (!propFile && !repFile) return;

        detectBox.classList.remove('d-none');
        detectStatus.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Membaca seluruh halaman PDF &amp; mengekstrak tabel statistik...';
        detectSummary.textContent = '';

        try {
            const setProgress = (msg) => {
                detectStatus.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>' + msg;
            };
            const propRes = propFile ? await readPdfText(propFile, 30, setProgress) : { text: '', isOcr: false };
            const repRes = repFile ? await readPdfText(repFile, 30, setProgress) : { text: '', isOcr: false };
            const propText = propRes.text;
            const repText = repRes.text;

            // Auto-render Page 1 of Proposal PDF (or Report PDF) into cover poster if manual poster not set
            const coverSource = propFile || repFile;
            if (coverSource && posterInput && (!posterInput.files || posterInput.files.length === 0)) {
                const rendered = await renderCoverPoster(coverSource);
                if (rendered) {
                    const dt = new DataTransfer();
                    dt.items.add(rendered.file);
                    posterInput.files = dt.files;
                    posterPreview.src = rendered.dataUrl;
                    posterPreview.classList.remove('d-none');
                }
            }

            const res = await fetch(@json(route('dashboard.publisher.autodetect')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token())
                },
                body: JSON.stringify({
                    proposal_text: propText,
                    report_text: repText,
                    report_is_ocr: repRes.isOcr,
                    filename: (propFile ? propFile.name : (repFile ? repFile.name : ''))
                })
            });
            const json = await res.json();
            if (json.ok && json.data) {
                const d = json.data;
                document.getElementById('inpTitle').value = d.title || '';
                document.getElementById('inpStatus').value = d.status || 'open';
                document.getElementById('inpLevel').value = d.level || 'Nasional · Prestasi & Pemasalan';
                document.getElementById('inpDateDisplay').value = d.date_display || '';
                document.getElementById('inpVenue').value = d.venue || '';
                document.getElementById('inpOrganizer').value = d.organizer || '';
                document.getElementById('inpAthletes').value = d.athletes_count || 0;
                document.getElementById('inpContingents').value = d.contingents_count || 0;
                document.getElementById('inpArenas').value = d.arenas || 3;
                document.getElementById('inpExcerpt').value = d.excerpt || '';
                document.getElementById('inpCategoriesCount').value = d.categories_count || 0;
                document.getElementById('inpPutra').value = d.putra || 0;
                document.getElementById('inpPutri').value = d.putri || 0;
                document.getElementById('inpTanding').value = d.tanding || 0;
                document.getElementById('inpSeni').value = d.seni || 0;
                if (d.fee_tanding > 0) document.getElementById('inpFeeTanding').value = d.fee_tanding;
                if (d.bank_acc) document.getElementById('inpBankAcc').value = (d.bank_name ? d.bank_name + ' ' : '') + d.bank_acc + (d.bank_holder ? ' a.n. ' + d.bank_holder : '');
                if (d.bank_name) document.getElementById('inpBankName').value = d.bank_name;
                if (d.bank_holder) document.getElementById('inpBankHolder').value = d.bank_holder;
                if (d.tm_date) document.getElementById('inpTmDate').value = d.tm_date;
                if (d.reg_deadline) document.getElementById('inpRegDeadline').value = d.reg_deadline;
                if (d.reg_deadline_display) document.getElementById('inpRegDeadlineDisplay').value = d.reg_deadline_display;

                // Store full structured Report JSON (all 5 tables + all contingents) for server save!
                const parsedField = document.getElementById('inpParsedReportJson');
                if (parsedField) {
                    parsedField.value = d.has_structured_report
                        ? JSON.stringify({
                            upcoming_stats: d.upcoming_stats,
                            upcoming_contingents: d.upcoming_contingents || []
                        })
                        : '';
                }

                const badges = [];
                if (d.athletes_count > 0) badges.push('<span class="badge bg-warning text-dark font-mono">' + Number(d.athletes_count).toLocaleString('id-ID') + ' Atlet (' + d.putra + ' Pa / ' + d.putri + ' Pi)</span>');
                if (d.contingents_count > 0) badges.push('<span class="badge bg-info text-dark font-mono">' + d.contingents_count + ' Kontingen</span>');
                if (d.categories_count > 0) badges.push('<span class="badge bg-success font-mono">' + d.categories_count + ' Kelas</span>');
                if (d.total_matches > 0) badges.push('<span class="badge bg-danger font-mono">' + Number(d.total_matches).toLocaleString('id-ID') + ' Partai (' + d.arenas + ' Gel)</span>');
                if (d.total_medals > 0) badges.push('<span class="badge bg-secondary font-mono">' + Number(d.total_medals).toLocaleString('id-ID') + ' Medali</span>');
                if (d.parsed_counts && d.parsed_counts.jenjang > 0) badges.push('<span class="badge bg-dark border border-success text-success font-mono">✓ ' + d.parsed_counts.jenjang + ' Jenjang</span>');
                if (d.parsed_counts && d.parsed_counts.contingents > 0) badges.push('<span class="badge bg-dark border border-info text-info font-mono">✓ ' + d.parsed_counts.contingents + ' Daftar Kontingen</span>');
                if (d.fee_tanding > 0) badges.push('<span class="badge bg-dark border border-warning text-warning font-mono">Rp ' + Number(d.fee_tanding).toLocaleString('id-ID') + '</span>');

                const ocrNote = (d.report_is_ocr && (!d.parsed_counts || d.parsed_counts.contingents === 0))
                    ? '<div class="mt-2 small text-warning"><i class="fa-solid fa-circle-info me-1"></i>Report PDF ini berformat gambar (<em>Microsoft Print to PDF</em>), sehingga angka KPI utama terbaca via OCR. Untuk mengimpor otomatis seluruh tabel Jenjang, Gelanggang, Medali &amp; daftar kontingen lengkap, cetak ulang report dengan pilihan <strong>Save as PDF</strong> (Simpan sebagai PDF) di browser.</div>'
                    : '';

                detectStatus.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i>DATA LENGKAP BERHASIL TERDETEKSI OTOMATIS';
                detectSummary.innerHTML =
                    '<div><strong>' + d.title + '</strong> &middot; ' + d.date_display + ' &middot; ' + d.venue + '</div>' +
                    (badges.length ? '<div class="d-flex flex-wrap gap-1 mt-2">' + badges.join('') + '</div>' : '') +
                    ocrNote;

                if (autoPublishSwitch && autoPublishSwitch.checked && createForm) {
                    detectStatus.innerHTML = '<i class="fa-solid fa-rocket me-1"></i>Auto-Publishing ke website...';
                    createForm.submit();
                }
            }
        } catch (err) {
            detectStatus.innerHTML = '<i class="fa-solid fa-triangle-exclamation text-warning me-1"></i>PDF terunggah — silakan cek/lengkapi kolom di bawah lalu klik Publish.';
        }
    }

    if (propInput) propInput.addEventListener('change', runPdfAutoDetect);
    if (repInput) repInput.addEventListener('change', runPdfAutoDetect);

    // Tab 2: Also auto-parse Report PDF when uploaded in Recap tab
    const recapRepInput = document.getElementById('recapReportPdf');
    const recapRepStatus = document.getElementById('recapReportStatus');
    if (recapRepInput) {
        recapRepInput.addEventListener('change', async function () {
            const f = recapRepInput.files && recapRepInput.files[0];
            if (!f) return;
            if (recapRepStatus) recapRepStatus.textContent = 'Membaca tabel Report PDF...';
            try {
                const repRes = await readPdfText(f, 30, (msg) => {
                    if (recapRepStatus) recapRepStatus.textContent = msg;
                });
                const res = await fetch(@json(route('dashboard.publisher.autodetect')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token())
                    },
                    body: JSON.stringify({ proposal_text: '', report_text: repRes.text, report_is_ocr: repRes.isOcr, filename: f.name })
                });
                const json = await res.json();
                if (json.ok && json.data && json.data.has_structured_report) {
                    const d = json.data;
                    document.getElementById('recapParsedReportJson').value = JSON.stringify({
                        upcoming_stats: d.upcoming_stats,
                        upcoming_contingents: d.upcoming_contingents || []
                    });
                    if (d.athletes_count > 0) document.getElementById('recapAthletes').value = d.athletes_count;
                    if (d.contingents_count > 0) document.getElementById('recapContingents').value = d.contingents_count;
                    if (d.arenas > 0) document.getElementById('recapArenas').value = d.arenas;
                    if (recapRepStatus) recapRepStatus.innerHTML = '<span class="text-success fw-semibold">✓ Terbaca: ' + d.athletes_count + ' atlet, ' + (d.parsed_counts ? d.parsed_counts.contingents : d.contingents_count) + ' kontingen, ' + d.total_matches + ' partai</span>';
                }
            } catch (e) {
                if (recapRepStatus) recapRepStatus.textContent = 'Report PDF siap diunggah.';
            }
        });
    }

    // 2. Excel Medal Preview (Tab 2)
    const fileInput = document.getElementById('recapMedalFiles');
    const previewBtn = document.getElementById('btnPreviewExcel');
    const wrap = document.getElementById('excelPreviewWrap');
    const statusEl = document.getElementById('excelPreviewStatus');
    const bodyEl = document.getElementById('excelPreviewBody');

    async function runPreview() {
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            if (typeof showToast818 === 'function') showToast818('Pilih minimal 1 file Excel (.xlsx) untuk preview.');
            return;
        }
        wrap.classList.remove('d-none');
        statusEl.textContent = 'Membaca ' + fileInput.files.length + ' file Excel...';
        bodyEl.innerHTML = '';

        const fd = new FormData();
        fd.append('_token', @json(csrf_token()));
        for (let i = 0; i < fileInput.files.length; i++) {
            fd.append('medal_files[]', fileInput.files[i]);
        }

        try {
            const res = await fetch(@json(route('dashboard.publisher.preview')), {
                method: 'POST',
                body: fd,
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (!data.ok) {
                statusEl.textContent = 'Gagal membaca Excel';
                bodyEl.innerHTML = '<div class="col-12 text-danger">' + ((data.errors && data.errors.join('<br>')) || data.message || 'Format Excel tidak dikenali.') + '</div>';
                return;
            }

            statusEl.textContent = data.categories.length + ' kategori siap diterbitkan';
            bodyEl.innerHTML = data.categories.map(function (cat) {
                const topHtml = (cat.top3 || []).map(function (r) {
                    return '<div>#' + r.rank + ' <strong>' + r.contingent + '</strong> <span class="font-mono text-gold">(' + r.gold + 'E ' + r.silver + 'P ' + r.bronze + 'Pr)</span></div>';
                }).join('');
                return '<div class="col-md-6 col-lg-4"><div class="p-2 rounded-2 h-100" style="background:var(--bg-card-solid);border:1px solid var(--border-hairline);">' +
                    '<div class="d-flex justify-content-between align-items-center mb-1"><strong class="text-white">' + cat.label + '</strong><span class="badge bg-success font-mono">' + cat.count + ' kontingen</span></div>' +
                    '<div class="text-muted-custom" style="font-size:0.74rem;line-height:1.45;">' + topHtml + '</div>' +
                    '</div></div>';
            }).join('');
        } catch (err) {
            statusEl.textContent = 'Error koneksi';
            bodyEl.innerHTML = '<div class="col-12 text-danger">Gagal memproses file Excel.</div>';
        }
    }

    if (fileInput) fileInput.addEventListener('change', runPreview);
    if (previewBtn) previewBtn.addEventListener('click', runPreview);
})();
</script>
@endpush
