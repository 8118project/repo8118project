@extends('layouts.app')
@section('title', 'Upload Event & Rekapan Instan — Super Admin')

@section('content')
@php
    $tabParam = request()->query('tab');
    $activeTab = in_array($tabParam, ['recap', 'edit'], true) ? 'edit' : 'create';
    $preselectedSlug = (string) old('event_slug', request()->query('slug', ''));
@endphp
<section class="py-4">
    <div class="container-1440">
        <!-- Header -->
        <div class="bento-card p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <a href="{{ route('dashboard.events') }}" class="small font-mono text-muted-custom text-decoration-none d-inline-block mb-1">
                    <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Kembali ke Kelola Event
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
                <button class="nav-link {{ $activeTab === 'edit' ? 'active' : '' }} rounded-3 px-4 py-2 fw-semibold" data-bs-toggle="pill" data-bs-target="#pub-recap" type="button">
                    <i class="fa-solid fa-pen-to-square me-2" aria-hidden="true"></i>2. Edit Event &amp; Upload Dokumen Terbaru (Berjalan / Selesai)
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
                    <input type="hidden" name="auto_poster_dataurl" id="inpAutoPosterDataUrl" value="">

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
                            <div class="col-md-6 col-lg-3">
                                <label class="form-label small fw-semibold"><i class="fa-solid fa-file-pdf text-danger me-1" aria-hidden="true"></i>Proposal Event (PDF)</label>
                                <input type="file" name="proposal_pdf" id="inpProposalPdf" accept=".pdf" class="form-control">
                                <div class="form-text text-muted-custom" style="font-size:0.72rem;">Otomatis deteksi info event &amp; cover poster halaman 1.</div>
                            </div>
                            <div class="col-md-6 col-lg-3">
                                <label class="form-label small fw-semibold"><i class="fa-solid fa-chart-pie text-info me-1" aria-hidden="true"></i>Report Data Statistik (PDF)</label>
                                <input type="file" name="report_pdf" id="inpReportPdf" accept=".pdf" class="form-control">
                                <div class="form-text text-muted-custom" style="font-size:0.72rem;">Otomatis deteksi peserta, kontingen &amp; tabel statistik.</div>
                            </div>
                            <div class="col-md-6 col-lg-3">
                                <label class="form-label small fw-semibold"><i class="fa-solid fa-calendar-days text-warning me-1" aria-hidden="true"></i>Jadwal Pertandingan (PDF/Excel)</label>
                                <input type="file" name="schedule_files[]" accept=".pdf,.xlsx,.xls" multiple class="form-control">
                                <div class="form-text text-muted-custom" style="font-size:0.72rem;">Multi-file: bisa pilih banyak gelanggang sekaligus.</div>
                            </div>
                            <div class="col-md-6 col-lg-3">
                                <label class="form-label small fw-semibold"><i class="fa-solid fa-medal text-success me-1" aria-hidden="true"></i>Rekap Medali (PDF/Excel)</label>
                                <input type="file" name="medal_files[]" accept=".pdf,.xlsx,.xls" multiple class="form-control">
                                <div class="form-text text-muted-custom" style="font-size:0.72rem;">Multi-file: <code>.xlsx</code> ter-parse tabel + <code>.pdf</code> tampil unduh resmi.</div>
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

            <!-- TAB 2: EDIT EVENT & UPLOAD DOKUMEN TERBARU (BERJALAN / SELESAI) -->
            <div class="tab-pane fade {{ $activeTab === 'edit' ? 'show active' : '' }}" id="pub-recap">
                <form method="post" action="{{ route('dashboard.publisher.update') }}" enctype="multipart/form-data" class="bento-card p-4" id="editEventForm">
                    @csrf
                    <input type="hidden" name="parsed_report_json" id="editParsedReportJson" value="">
                    <input type="hidden" name="tm_date" id="editTmDate" value="">
                    <input type="hidden" name="reg_deadline_display" id="editRegDeadlineDisplay" value="">
                    <input type="hidden" name="bank_name" id="editBankName" value="">
                    <input type="hidden" name="bank_holder" id="editBankHolder" value="">
                    <input type="hidden" name="auto_poster_dataurl" id="editAutoPosterDataUrl" value="">

                    <h2 class="font-combat fs-3 mb-1" style="color: var(--text-primary);">EDIT EVENT &amp; UPLOAD DOKUMEN TERBARU (BERJALAN / SELESAI)</h2>
                    <p class="small text-muted-custom mb-4">Pilih event yang sedang berjalan, akan datang, maupun sudah selesai. Anda bisa memperbarui <strong>Proposal PDF revisi</strong>, <strong>Report Data PDF terbaru</strong>, <strong>Excel Rekap Medali</strong>, <strong>Cover Poster / Logo</strong>, serta mengedit seluruh detail event secara langsung.</p>

                    <div class="row g-3">
                        <div class="col-md-9">
                            <label class="form-label small fw-semibold">Pilih Event yang Ingin Diedit / Diperbarui <span class="text-danger">*</span></label>
                            <select name="event_slug" id="editEventSelect" class="form-select" required>
                                <option value="">-- Pilih Kejuaraan (Semua Status: Live, Open, Akan Datang, Selesai) --</option>
                                @foreach ($events as $ev)
                                    @php
                                        $docs = is_array($ev->documents) ? $ev->documents : [];
                                        $hasMed = !empty($docs['archive_medal_rekap']) || !empty($docs['upcoming_medal_rekap']);
                                    @endphp
                                    <option value="{{ $ev->slug }}" @selected($preselectedSlug === $ev->slug)>
                                        [{{ strtoupper($ev->status_label) }}] {{ $ev->title }} ({{ $ev->date_display }}){{ $hasMed ? ' ✓ Rekap Medali' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <a href="#" id="editViewEventBtn" target="_blank" class="btn btn-outline-light-custom w-100 rounded-3 d-none">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1" aria-hidden="true"></i>Lihat Halaman Event
                            </a>
                        </div>

                        <!-- Current Attached Documents Status Bar -->
                        <div class="col-12 d-none" id="editCurrentDocsBar">
                            <div class="p-3 rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: rgba(59,130,246,0.08); border: 1px solid rgba(59,130,246,0.28);">
                                <div class="d-flex flex-wrap align-items-center gap-2 small" id="editCurrentDocsBadges"></div>
                                <span class="small font-mono text-muted-custom">Upload file baru di bawah untuk mengganti dokumen lama</span>
                            </div>
                        </div>

                        <!-- Upload Latest Documents Box -->
                        <div class="col-12">
                            <div class="p-3 p-md-4 rounded-4" style="background: linear-gradient(135deg, rgba(37,99,235,0.12) 0%, rgba(16,20,29,0.85) 55%, rgba(16,185,129,0.12) 100%); border: 1px solid rgba(59,130,246,0.35);">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <div>
                                        <span class="badge bg-primary font-mono mb-1"><i class="fa-solid fa-cloud-arrow-up me-1" aria-hidden="true"></i>UPLOAD DOKUMEN TERBARU (OPSIONAL — HANYA UPLOAD YANG INGIN DIGANTI)</span>
                                        <div class="small text-muted-custom">Unggah Proposal PDF revisi, Report Data PDF terbaru, Excel Medali, atau Cover/Logo baru. Sistem otomatis mendeteksi data &amp; tabel terbaru.</div>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" id="editAutoFillSwitch" checked>
                                        <label class="form-check-label small fw-semibold text-gold" for="editAutoFillSwitch">Auto-update form dari PDF baru</label>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6 col-lg-3">
                                        <label class="form-label small fw-semibold"><i class="fa-solid fa-file-pdf text-danger me-1" aria-hidden="true"></i>Proposal Terbaru (PDF)</label>
                                        <input type="file" name="proposal_pdf" id="editProposalPdf" accept=".pdf" class="form-control">
                                        <div class="form-text text-muted-custom" style="font-size:0.72rem;">Mengganti Proposal PDF lama + opsional update info &amp; cover.</div>
                                    </div>
                                    <div class="col-md-6 col-lg-3">
                                        <label class="form-label small fw-semibold"><i class="fa-solid fa-chart-pie text-info me-1" aria-hidden="true"></i>Report Data Terbaru (PDF)</label>
                                        <input type="file" name="report_pdf" id="editReportPdf" accept=".pdf" class="form-control">
                                        <div class="form-text text-muted-custom" style="font-size:0.72rem;">Update statistik, Jenjang, Gelanggang &amp; daftar kontingen.</div>
                                    </div>
                                    <div class="col-md-6 col-lg-3">
                                        <label class="form-label small fw-semibold"><i class="fa-solid fa-calendar-days text-warning me-1" aria-hidden="true"></i>Jadwal Pertandingan (PDF/Excel)</label>
                                        <input type="file" name="schedule_files[]" id="editScheduleFiles" accept=".pdf,.xlsx,.xls" multiple class="form-control">
                                        <div class="form-text text-muted-custom" style="font-size:0.72rem;">Bisa pilih lebih dari 1 file (mis. G1, G2, G3...).</div>
                                        <div class="form-check mt-1">
                                            <input class="form-check-input" type="checkbox" name="replace_schedules" value="1" id="chkReplaceSched">
                                            <label class="form-check-label text-muted-custom" for="chkReplaceSched" style="font-size:0.72rem;">Ganti semua jadwal lama</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-lg-3">
                                        <label class="form-label small fw-semibold"><i class="fa-solid fa-medal text-success me-1" aria-hidden="true"></i>Rekap Medali (PDF/Excel)</label>
                                        <input type="file" name="medal_files[]" id="recapMedalFiles" accept=".pdf,.xlsx,.xls" multiple class="form-control">
                                        <div class="form-text text-muted-custom" style="font-size:0.72rem;">Bisa <code>.pdf</code> &amp; <code>.xlsx</code>/<code>.xls</code> sekaligus (multi-file).</div>
                                        <div class="form-check mt-1">
                                            <input class="form-check-input" type="checkbox" name="replace_medals" value="1" id="chkReplaceMedals">
                                            <label class="form-check-label text-muted-custom" for="chkReplaceMedals" style="font-size:0.72rem;">Ganti semua file medali lama</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold"><i class="fa-solid fa-image text-warning me-1" aria-hidden="true"></i>Ganti Cover Poster (JPG/PNG/WebP)</label>
                                        <input type="file" name="poster_file" id="editPosterFile" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold"><i class="fa-solid fa-shield-halved text-info me-1" aria-hidden="true"></i>Ganti Logo Event (PNG/JPG/WebP)</label>
                                        <input type="file" name="logo_file" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                                    </div>
                                </div>

                                <!-- Edit PDF Detect Status Box -->
                                <div class="mt-3 d-none" id="editPdfDetectBox">
                                    <div class="p-3 rounded-3 d-flex flex-wrap align-items-center gap-3" style="background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.35);">
                                        <img id="editPosterPreview" src="" alt="Preview Cover Baru" class="rounded-3 d-none" style="width:60px;height:76px;object-fit:cover;border:1px solid rgba(255,255,255,0.25);">
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="small font-mono fw-bold text-success" id="editPdfDetectStatus">Membaca dokumen terbaru...</div>
                                            <div class="small text-muted-custom mt-1" id="editPdfDetectSummary"></div>
                                        </div>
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

                        <!-- Editable Event Details -->
                        <div class="col-12 pt-2">
                            <h3 class="font-combat fs-4 mb-1" style="color: var(--text-primary);">DETAIL EVENT (EDIT LANGSUNG)</h3>
                            <p class="small text-muted-custom mb-0">Otomatis terisi sesuai event yang dipilih. Ubah kolom mana saja lalu klik simpan.</p>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Nama Kejuaraan <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="editTitle" required class="form-control" placeholder="Pilih event terlebih dahulu...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Status Tayang <span class="text-danger">*</span></label>
                            <select name="status" id="editStatus" class="form-select" required>
                                <option value="open">Pendaftaran Dibuka (Open)</option>
                                <option value="upcoming">Akan Datang / Pendaftaran Ditutup</option>
                                <option value="live">Sedang Berlangsung (Live)</option>
                                <option value="finished">Selesai (History Event)</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Level / Kategori Event <span class="text-danger">*</span></label>
                            <input type="text" name="level" id="editLevel" required class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="text" name="date_display" id="editDateDisplay" required class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Batas Pendaftaran (opsional)</label>
                            <input type="date" name="reg_deadline" id="editRegDeadline" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Lokasi / GOR Venue <span class="text-danger">*</span></label>
                            <input type="text" name="venue" id="editVenue" required class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Penyelenggara / Panitia</label>
                            <input type="text" name="organizer" id="editOrganizer" class="form-control">
                        </div>

                        <div class="col-4 col-md-2">
                            <label class="form-label small fw-semibold">Total Atlet</label>
                            <input type="number" name="athletes_count" id="editAthletes" min="0" class="form-control">
                        </div>
                        <div class="col-4 col-md-2">
                            <label class="form-label small fw-semibold">Kontingen</label>
                            <input type="number" name="contingents_count" id="editContingents" min="0" class="form-control">
                        </div>
                        <div class="col-4 col-md-2">
                            <label class="form-label small fw-semibold">Gelanggang</label>
                            <input type="number" name="arenas" id="editArenas" min="1" max="20" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Biaya Tanding (Rp)</label>
                            <input type="number" name="fee_tanding" id="editFeeTanding" min="0" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Rekening Panitia</label>
                            <input type="text" name="bank_acc" id="editBankAcc" class="form-control">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Ringkasan / Deskripsi</label>
                            <textarea name="excerpt" id="editExcerpt" rows="2" class="form-control"></textarea>
                        </div>

                        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2">
                            <button type="button" id="btnPreviewExcel" class="btn btn-outline-light-custom rounded-3 px-3 py-2 small fw-semibold">
                                <i class="fa-solid fa-eye me-1" aria-hidden="true"></i>Cek &amp; Preview Excel
                            </button>
                            <button type="submit" class="btn btn-crimson rounded-3 px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>Simpan Perubahan &amp; Publish Update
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

    async function ocrPdfPages(pdf, limit, onStatus, maxOcrPages = 8) {
        try {
            const Tess = await ensureTesseract();
            const ocrLimit = Math.min(limit, maxOcrPages);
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
                    const scale = Math.min(2.6, 1900 / vp0.width);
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
        } catch (ocrErr) {
            return { text: '', isOcr: true };
        }
    }

    async function readPdfText(file, maxPages = 30, onStatus = null, maxOcrPages = 8) {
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
            return await ocrPdfPages(pdf, limit, onStatus, maxOcrPages);
        }
        return { text: joined, isOcr: false };
    }

    async function renderCoverPoster(file) {
        if (!file || !window.pdfjsLib) return null;
        try {
            const buf = await file.arrayBuffer();
            const pdf = await pdfjsLib.getDocument({ data: buf }).promise;
            const page = await pdf.getPage(1);
            const vp0 = page.getViewport({ scale: 1 });
            const scale = Math.min(2.0, 820 / vp0.width);
            const vp = page.getViewport({ scale });
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(vp.width);
            canvas.height = Math.round(vp.height);
            await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
            const dataUrl = canvas.toDataURL('image/jpeg', 0.84);

            return await new Promise((resolve) => {
                canvas.toBlob((blob) => {
                    const coverFile = blob ? new File([blob], 'auto-cover-poster.jpg', { type: 'image/jpeg' }) : null;
                    resolve({ file: coverFile, dataUrl });
                }, 'image/jpeg', 0.84);
            });
        } catch (err) {
            return null;
        }
    }

    function cleanTitleFromFilename(fname) {
        if (!fname) return '';
        return fname
            .replace(/\.pdf$/i, '')
            .replace(/^(proposal|juknis|report|rekap|data|kegiatan|kejuaraan)[\s_\-]+/i, '')
            .replace(/[_\-]+/g, ' ')
            .replace(/\(\d+\)/g, '')
            .replace(/\s+/g, ' ')
            .trim();
    }

    const autoPosterField = document.getElementById('inpAutoPosterDataUrl');
    if (posterInput) {
        posterInput.addEventListener('change', function () {
            if (posterInput.files && posterInput.files.length > 0 && autoPosterField) {
                autoPosterField.value = '';
            }
        });
    }

    async function runPdfAutoDetect() {
        const propFile = propInput && propInput.files ? propInput.files[0] : null;
        const repFile = repInput && repInput.files ? repInput.files[0] : null;
        if (!propFile && !repFile) return;

        detectBox.classList.remove('d-none');
        detectStatus.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Mengekstrak cover halaman 1 &amp; membaca PDF...';
        detectSummary.textContent = '';

        // Quick fallback title from filename immediately so form is never empty
        const titleEl = document.getElementById('inpTitle');
        if (titleEl && !titleEl.value.trim()) {
            titleEl.value = cleanTitleFromFilename((propFile || repFile).name);
        }

        try {
            // STEP 1: Render Cover Poster FIRST (instant, < 0.3s) before heavy text/OCR
            const coverSource = propFile || repFile;
            if (coverSource && posterInput && (!posterInput.files || posterInput.files.length === 0)) {
                const rendered = await renderCoverPoster(coverSource);
                if (rendered) {
                    if (autoPosterField && rendered.dataUrl) {
                        autoPosterField.value = rendered.dataUrl;
                    }
                    if (rendered.file) {
                        try {
                            const dt = new DataTransfer();
                            dt.items.add(rendered.file);
                            posterInput.files = dt.files;
                        } catch (dtErr) { /* autoPosterField fallback handles it */ }
                    }
                    if (rendered.dataUrl) {
                        posterPreview.src = rendered.dataUrl;
                        posterPreview.classList.remove('d-none');
                    }
                }
            }

            // STEP 2: Read text / OCR (Proposal max 5 OCR pages, Report max 10 OCR pages)
            const setProgress = (msg) => {
                detectStatus.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>' + msg;
            };
            const propRes = propFile ? await readPdfText(propFile, 25, setProgress, 5) : { text: '', isOcr: false };
            const repRes = repFile ? await readPdfText(repFile, 30, setProgress, 10) : { text: '', isOcr: false };
            const propText = propRes.text;
            const repText = repRes.text;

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

    // Tab 2: Edit Event & Auto-Detect Latest Uploaded Proposal/Report PDF
    const eventsDataMap = @json($eventsPayload);
    const editSelect = document.getElementById('editEventSelect');
    const editViewBtn = document.getElementById('editViewEventBtn');
    const editDocsBar = document.getElementById('editCurrentDocsBar');
    const editDocsBadges = document.getElementById('editCurrentDocsBadges');
    const editPropInput = document.getElementById('editProposalPdf');
    const editRepInput = document.getElementById('editReportPdf');
    const editPosterInput = document.getElementById('editPosterFile');
    const editDetectBox = document.getElementById('editPdfDetectBox');
    const editDetectStatus = document.getElementById('editPdfDetectStatus');
    const editDetectSummary = document.getElementById('editPdfDetectSummary');
    const editPosterPreview = document.getElementById('editPosterPreview');
    const editAutoFillSwitch = document.getElementById('editAutoFillSwitch');

    function populateEditForm(slug) {
        const ev = eventsDataMap[slug];
        if (!ev) {
            if (editViewBtn) editViewBtn.classList.add('d-none');
            if (editDocsBar) editDocsBar.classList.add('d-none');
            return;
        }
        document.getElementById('editTitle').value = ev.title || '';
        document.getElementById('editStatus').value = ev.status || 'open';
        document.getElementById('editLevel').value = ev.level || '';
        document.getElementById('editDateDisplay').value = ev.date_display || '';
        document.getElementById('editRegDeadline').value = ev.reg_deadline || '';
        document.getElementById('editVenue').value = ev.venue || '';
        document.getElementById('editOrganizer').value = ev.organizer || '';
        document.getElementById('editAthletes').value = ev.athletes_count || 0;
        document.getElementById('editContingents').value = ev.contingents_count || 0;
        document.getElementById('editArenas').value = ev.arenas || 3;
        document.getElementById('editFeeTanding').value = ev.fee_tanding || 0;
        document.getElementById('editBankAcc').value = ev.bank_acc || '';
        document.getElementById('editBankName').value = ev.bank_name || '';
        document.getElementById('editBankHolder').value = ev.bank_holder || '';
        document.getElementById('editTmDate').value = ev.tm_date || '';
        document.getElementById('editRegDeadlineDisplay').value = ev.reg_deadline_display || '';
        document.getElementById('editExcerpt').value = ev.excerpt || ev.description || '';

        if (editViewBtn) {
            editViewBtn.href = ev.detail_url;
            editViewBtn.classList.remove('d-none');
        }
        if (editDocsBar && editDocsBadges) {
            const b = [];
            b.push(ev.proposal_pdf_url
                ? '<a href="' + ev.proposal_pdf_url + '" target="_blank" class="badge bg-danger text-decoration-none font-mono"><i class="fa-solid fa-file-pdf me-1"></i>Proposal PDF ✓</a>'
                : '<span class="badge bg-secondary bg-opacity-50 font-mono">Proposal PDF: Belum ada</span>');
            b.push(ev.report_pdf_url
                ? '<a href="' + ev.report_pdf_url + '" target="_blank" class="badge bg-info text-dark text-decoration-none font-mono"><i class="fa-solid fa-file-lines me-1"></i>Report PDF ✓</a>'
                : '<span class="badge bg-secondary bg-opacity-50 font-mono">Report PDF: Belum ada</span>');
            if (ev.poster_url) b.push('<span class="badge bg-success font-mono">Cover Poster ✓</span>');
            if (ev.has_stats) b.push('<span class="badge bg-primary font-mono">Statistik Report ✓</span>');
            if (ev.schedule_files_count > 0) b.push('<span class="badge bg-warning text-dark font-mono">Jadwal (' + ev.schedule_files_count + ' file) ✓</span>');
            if (ev.has_medal) b.push('<span class="badge bg-warning text-dark font-mono">Rekap Medali' + (ev.medal_files_count > 0 ? ' (' + ev.medal_files_count + ' file)' : '') + ' ✓</span>');
            editDocsBadges.innerHTML = b.join('');
            editDocsBar.classList.remove('d-none');
        }
    }

    if (editSelect) {
        editSelect.addEventListener('change', function () {
            populateEditForm(editSelect.value);
        });
        if (editSelect.value) {
            populateEditForm(editSelect.value);
        }
    }

    const editAutoPosterField = document.getElementById('editAutoPosterDataUrl');
    if (editPosterInput) {
        editPosterInput.addEventListener('change', function () {
            if (editPosterInput.files && editPosterInput.files.length > 0 && editAutoPosterField) {
                editAutoPosterField.value = '';
            }
        });
    }

    async function runEditPdfAutoDetect() {
        const propFile = editPropInput && editPropInput.files ? editPropInput.files[0] : null;
        const repFile = editRepInput && editRepInput.files ? editRepInput.files[0] : null;
        if (!propFile && !repFile) return;

        editDetectBox.classList.remove('d-none');
        editDetectStatus.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Mengekstrak cover &amp; membaca dokumen PDF terbaru...';
        editDetectSummary.textContent = '';

        try {
            if (propFile && editPosterInput && (!editPosterInput.files || editPosterInput.files.length === 0)) {
                const rendered = await renderCoverPoster(propFile);
                if (rendered) {
                    if (editAutoPosterField && rendered.dataUrl) {
                        editAutoPosterField.value = rendered.dataUrl;
                    }
                    if (rendered.file) {
                        try {
                            const dt = new DataTransfer();
                            dt.items.add(rendered.file);
                            editPosterInput.files = dt.files;
                        } catch (dtErr) { /* fallback via editAutoPosterField */ }
                    }
                    if (rendered.dataUrl) {
                        editPosterPreview.src = rendered.dataUrl;
                        editPosterPreview.classList.remove('d-none');
                    }
                }
            }

            const setProg = (msg) => {
                editDetectStatus.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>' + msg;
            };
            const propRes = propFile ? await readPdfText(propFile, 25, setProg, 5) : { text: '', isOcr: false };
            const repRes = repFile ? await readPdfText(repFile, 30, setProg, 10) : { text: '', isOcr: false };

            const res = await fetch(@json(route('dashboard.publisher.autodetect')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token())
                },
                body: JSON.stringify({
                    proposal_text: propRes.text,
                    report_text: repRes.text,
                    report_is_ocr: repRes.isOcr,
                    filename: (propFile ? propFile.name : (repFile ? repFile.name : ''))
                })
            });
            const json = await res.json();
            if (json.ok && json.data) {
                const d = json.data;
                const autoFill = !editAutoFillSwitch || editAutoFillSwitch.checked;

                if (d.has_structured_report) {
                    document.getElementById('editParsedReportJson').value = JSON.stringify({
                        upcoming_stats: d.upcoming_stats,
                        upcoming_contingents: d.upcoming_contingents || []
                    });
                }

                if (autoFill) {
                    if (propFile) {
                        if (d.date_display) document.getElementById('editDateDisplay').value = d.date_display;
                        if (d.venue && d.venue !== 'GOR Arena Pertandingan') document.getElementById('editVenue').value = d.venue;
                        if (d.organizer) document.getElementById('editOrganizer').value = d.organizer;
                        if (d.fee_tanding > 0) document.getElementById('editFeeTanding').value = d.fee_tanding;
                        if (d.bank_acc) document.getElementById('editBankAcc').value = (d.bank_name ? d.bank_name + ' ' : '') + d.bank_acc + (d.bank_holder ? ' a.n. ' + d.bank_holder : '');
                        if (d.bank_name) document.getElementById('editBankName').value = d.bank_name;
                        if (d.bank_holder) document.getElementById('editBankHolder').value = d.bank_holder;
                        if (d.reg_deadline) document.getElementById('editRegDeadline').value = d.reg_deadline;
                        if (d.reg_deadline_display) document.getElementById('editRegDeadlineDisplay').value = d.reg_deadline_display;
                        if (d.tm_date) document.getElementById('editTmDate').value = d.tm_date;
                    }
                    if (repFile) {
                        if (d.athletes_count > 0) document.getElementById('editAthletes').value = d.athletes_count;
                        if (d.contingents_count > 0) document.getElementById('editContingents').value = d.contingents_count;
                        if (d.arenas > 0) document.getElementById('editArenas').value = d.arenas;
                    }
                }

                const badges = [];
                if (propFile) badges.push('<span class="badge bg-danger font-mono">Proposal Baru Siap</span>');
                if (d.athletes_count > 0) badges.push('<span class="badge bg-warning text-dark font-mono">' + Number(d.athletes_count).toLocaleString('id-ID') + ' Atlet</span>');
                if (d.contingents_count > 0) badges.push('<span class="badge bg-info text-dark font-mono">' + d.contingents_count + ' Kontingen</span>');
                if (d.total_matches > 0) badges.push('<span class="badge bg-success font-mono">' + Number(d.total_matches).toLocaleString('id-ID') + ' Partai (' + d.arenas + ' Gel)</span>');
                if (d.parsed_counts && d.parsed_counts.contingents > 0) badges.push('<span class="badge bg-dark border border-info text-info font-mono">✓ ' + d.parsed_counts.contingents + ' Daftar Kontingen</span>');
                if (d.fee_tanding > 0) badges.push('<span class="badge bg-dark border border-warning text-warning font-mono">Rp ' + Number(d.fee_tanding).toLocaleString('id-ID') + '</span>');

                const editOcrNote = (d.report_is_ocr && (!d.parsed_counts || d.parsed_counts.jenjang === 0))
                    ? '<div class="mt-2 small text-warning"><i class="fa-solid fa-triangle-exclamation me-1"></i><strong>Report PDF ini berformat gambar (Microsoft Print to PDF).</strong> File PDF &amp; angka KPI utama akan diperbarui <em>tanpa menghapus tabel Jenjang/Medali/Kontingen yang sudah ada</em>. Agar seluruh tabel &amp; daftar kontingen ikut ter-update otomatis, cetak ulang dari browser dengan pilihan <strong>Save as PDF</strong> (bukan Microsoft Print to PDF).</div>'
                    : '';

                editDetectStatus.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i>DOKUMEN TERBARU SIAP DISIMPAN';
                editDetectSummary.innerHTML = '<div class="d-flex flex-wrap gap-1 mt-1">' + badges.join('') + '</div>' + editOcrNote;
            }
        } catch (e) {
            editDetectStatus.innerHTML = '<i class="fa-solid fa-triangle-exclamation text-warning me-1"></i>Dokumen siap diunggah — klik Simpan Perubahan untuk memperbarui.';
        }
    }

    if (editPropInput) editPropInput.addEventListener('change', runEditPdfAutoDetect);
    if (editRepInput) editRepInput.addEventListener('change', runEditPdfAutoDetect);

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

            const totalCats = (data.categories || []).length;
            const totalDocs = (data.doc_files || []).length;
            statusEl.textContent = (totalCats > 0 ? totalCats + ' tabel Excel' : '') + (totalCats > 0 && totalDocs > 0 ? ' + ' : '') + (totalDocs > 0 ? totalDocs + ' dokumen PDF/XLS' : '') + ' siap diterbitkan';
            const catCards = (data.categories || []).map(function (cat) {
                const topHtml = (cat.top3 || []).map(function (r) {
                    return '<div>#' + r.rank + ' <strong>' + r.contingent + '</strong> <span class="font-mono text-gold">(' + r.gold + 'E ' + r.silver + 'P ' + r.bronze + 'Pr)</span></div>';
                }).join('');
                return '<div class="col-md-6 col-lg-4"><div class="p-2 rounded-2 h-100" style="background:var(--bg-card-solid);border:1px solid var(--border-hairline);">' +
                    '<div class="d-flex justify-content-between align-items-center mb-1"><strong class="text-white">' + cat.label + '</strong><span class="badge bg-success font-mono">' + cat.count + ' kontingen</span></div>' +
                    '<div class="text-muted-custom" style="font-size:0.74rem;line-height:1.45;">' + topHtml + '</div>' +
                    '</div></div>';
            });
            const docCards = (data.doc_files || []).map(function (df) {
                return '<div class="col-md-6 col-lg-4"><div class="p-2 rounded-2 h-100" style="background:var(--bg-card-solid);border:1px solid var(--border-hairline);">' +
                    '<div class="d-flex justify-content-between align-items-center mb-1"><strong class="text-white text-truncate">' + df.name + '</strong><span class="badge bg-danger font-mono">' + df.ext + '</span></div>' +
                    '<div class="text-muted-custom" style="font-size:0.74rem;">Dokumen resmi (' + df.size_kb + ' KB) siap tampil di halaman event.</div>' +
                    '</div></div>';
            });
            bodyEl.innerHTML = catCards.concat(docCards).join('');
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
