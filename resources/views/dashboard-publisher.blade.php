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
                <form method="post" action="{{ route('dashboard.publisher.create') }}" enctype="multipart/form-data" class="bento-card p-4">
                    @csrf
                    <h2 class="font-combat fs-3 mb-1" style="color: var(--text-primary);">FORMULIR PUBLISH EVENT BARU</h2>
                    <p class="small text-muted-custom mb-4">Isi data inti kejuaraan, unggah poster/logo/proposal PDF, lalu klik Publish — kartu poster 4:5 dan halaman detail langsung aktif.</p>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Nama Kejuaraan <span class="text-danger">*</span></label>
                            <input type="text" name="title" value="{{ old('title') }}" required class="form-control" placeholder="Contoh: KEJUARAAN PENCAK SILAT SOLO OPEN 2026">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Status Tayang <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="open" @selected(old('status') === 'open')>Pendaftaran Dibuka (Open)</option>
                                <option value="upcoming" @selected(old('status', 'upcoming') === 'upcoming')>Akan Datang / Pendaftaran Ditutup</option>
                                <option value="live" @selected(old('status') === 'live')>Sedang Berlangsung (Live)</option>
                                <option value="finished" @selected(old('status') === 'finished')>Selesai (History Event)</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Level / Kategori Event <span class="text-danger">*</span></label>
                            <input type="text" name="level" value="{{ old('level', 'Nasional · Prestasi & Pemasalan') }}" required class="form-control" placeholder="Nasional / Provinsi / Kabupaten">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="text" name="date_display" value="{{ old('date_display') }}" required class="form-control" placeholder="Contoh: 18 – 20 Desember 2026">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Batas Pendaftaran (opsional)</label>
                            <input type="date" name="reg_deadline" value="{{ old('reg_deadline') }}" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Lokasi / GOR Venue <span class="text-danger">*</span></label>
                            <input type="text" name="venue" value="{{ old('venue') }}" required class="form-control" placeholder="Contoh: GOR Sritex Arena, Kota Surakarta">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Penyelenggara / Panitia</label>
                            <input type="text" name="organizer" value="{{ old('organizer') }}" class="form-control" placeholder="Contoh: Pengkot IPSI Surakarta">
                        </div>

                        <div class="col-4 col-md-2">
                            <label class="form-label small fw-semibold">Total Atlet</label>
                            <input type="number" name="athletes_count" value="{{ old('athletes_count', 0) }}" min="0" class="form-control">
                        </div>
                        <div class="col-4 col-md-2">
                            <label class="form-label small fw-semibold">Kontingen</label>
                            <input type="number" name="contingents_count" value="{{ old('contingents_count', 0) }}" min="0" class="form-control">
                        </div>
                        <div class="col-4 col-md-2">
                            <label class="form-label small fw-semibold">Gelanggang</label>
                            <input type="number" name="arenas" value="{{ old('arenas', 3) }}" min="1" max="20" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Biaya Tanding (Rp)</label>
                            <input type="number" name="fee_tanding" value="{{ old('fee_tanding', 250000) }}" min="0" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Rekening Panitia</label>
                            <input type="text" name="bank_acc" value="{{ old('bank_acc') }}" class="form-control" placeholder="BCA 1234567890">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Ringkasan / Deskripsi Singkat</label>
                            <textarea name="excerpt" rows="2" class="form-control" placeholder="Penjelasan singkat kejuaraan, jenjang yang dipertandingkan, dan info penting lainnya...">{{ old('excerpt') }}</textarea>
                        </div>

                        <!-- Upload Files Box -->
                        <div class="col-12">
                            <div class="p-3 p-md-4 rounded-3" style="background: var(--bg-subtle); border: 1px dashed var(--border-hover);">
                                <div class="font-mono small fw-bold text-gold mb-3">
                                    <i class="fa-solid fa-cloud-arrow-up me-1" aria-hidden="true"></i>UPLOAD ASET VISUAL, PROPOSAL PDF &amp; EXCEL (OPSIONAL)
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Cover Poster (JPG/PNG/WebP)</label>
                                        <input type="file" name="poster_file" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                                        <div class="form-text text-muted-custom" style="font-size:0.72rem;">Rasio vertikal 4:5 (tampil penuh di kartu katalog).</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Logo Event (PNG/JPG)</label>
                                        <input type="file" name="logo_file" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                                        <div class="form-text text-muted-custom" style="font-size:0.72rem;">Tampil di kop detail event &amp; auto-poster.</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Proposal Resmi (PDF)</label>
                                        <input type="file" name="proposal_pdf" accept=".pdf" class="form-control form-control-sm">
                                        <div class="form-text text-muted-custom" style="font-size:0.72rem;">Maks. 25MB — otomatis jadi tombol Unduh Proposal.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Report Resmi (PDF — jika sudah selesai)</label>
                                        <input type="file" name="report_pdf" accept=".pdf" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Excel Rekap Medali (<code>.xlsx</code>, bisa banyak file)</label>
                                        <input type="file" name="medal_files[]" accept=".xlsx" multiple class="form-control form-control-sm">
                                        <div class="form-text text-muted-custom" style="font-size:0.72rem;">Bisa pilih sekaligus: Juara Favorit, Usia Dini, Pra Remaja, Remaja, Dewasa.</div>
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
                            <input type="number" name="athletes_count" min="0" class="form-control" placeholder="Biarkan kosong jika tetap">
                        </div>
                        <div class="col-4 col-md-4">
                            <label class="form-label small fw-semibold">Update Kontingen (opsional)</label>
                            <input type="number" name="contingents_count" min="0" class="form-control" placeholder="Biarkan kosong jika tetap">
                        </div>
                        <div class="col-4 col-md-4">
                            <label class="form-label small fw-semibold">Gelanggang (opsional)</label>
                            <input type="number" name="arenas" min="1" max="20" class="form-control" placeholder="Contoh: 3">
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
                                        <input type="file" name="report_pdf" accept=".pdf" class="form-control">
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
<script>
(function () {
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
