@extends('layouts.app')
@section('title', 'Dashboard — ' . $user->roleLabel())

@section('content')
@php
    $isSuper = $user->isSuperAdmin();
    $isEvAdmin = $user->isEventAdmin();
    $isOfficial = $user->isOfficial();
    $canVerify = $isSuper || $isEvAdmin;
    $statusColors = [
        'Terverifikasi' => 'bg-success',
        'Menunggu Verifikasi' => 'bg-warning text-dark',
        'Perlu Revisi' => 'bg-info text-dark',
        'Ditolak' => 'bg-danger',
    ];
    $statusLabelMap = [
        'open' => ['Pendaftaran Dibuka', 'bg-warning text-dark'],
        'upcoming' => ['Akan Datang', 'bg-info text-dark'],
        'live' => ['Sedang Berlangsung', 'bg-danger'],
        'finished' => ['Selesai', 'bg-success'],
    ];
@endphp
<section class="py-4">
    <div class="container-1440">

        @if (session('toast'))
            <div class="alert alert-success alert-dismissible fade show small" role="alert">
                <i class="fa-solid fa-circle-check me-1"></i>{{ session('toast') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger small">{{ $errors->first() }}</div>
        @endif

        <!-- Header -->
        <div class="bento-card p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge {{ $isSuper ? 'bg-danger' : ($isEvAdmin ? 'bg-primary' : 'bg-success') }} font-mono mb-1">{{ strtoupper($user->roleLabel()) }}</span>
                <h2 class="font-display fw-bold fs-2 mb-0">
                    @if ($isOfficial) {{ $user->contingent }}
                    @elseif ($isEvAdmin) {{ $assignedEvent->title ?? 'Belum ada event ditugaskan' }}
                    @else Panel Kendali Super Admin
                    @endif
                </h2>
                <div class="small text-muted-custom">Login sebagai <strong>{{ $user->name }}</strong> ({{ $user->email }})</div>
                @if ($isEvAdmin)
                    <div class="small text-info font-mono mt-1"><i class="fa-solid fa-lock me-1"></i>Akses terbatas: hanya memantau &amp; memverifikasi pendaftaran event ini.</div>
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($isSuper)
                    <a href="{{ route('dashboard.publisher') }}" class="btn btn-crimson btn-sm rounded-pill px-3"><i class="fa-solid fa-cloud-arrow-up me-1" aria-hidden="true"></i>Upload Event &amp; Rekapan Instan</a>
                @endif
                @if ($canVerify)
                    <a href="{{ route('dashboard.export.csv', ['event' => $eventFilter]) }}" class="btn btn-outline-light-custom btn-sm rounded-pill px-3"><i class="fa-solid fa-file-csv me-1"></i>Export CSV</a>
                @endif
                <a href="{{ route('kejuaraan') }}" class="btn btn-outline-light-custom btn-sm rounded-pill px-3">Direktori Event</a>
                <a href="{{ route('logout') }}" class="btn btn-outline-danger btn-sm rounded-pill px-3"><i class="fa-solid fa-right-from-bracket me-1"></i>Keluar</a>
            </div>
        </div>

        <!-- KPI -->
        <div class="row g-3 mb-4 tabular-nums">
            @foreach ([
                ['Total Pendaftaran', $kpi['total'], 'text-gold'],
                ['Terverifikasi', $kpi['verified'], 'text-success'],
                ['Menunggu Verifikasi', $kpi['pending'], 'text-warning'],
                ['Revisi / Ditolak', $kpi['revision'], 'text-danger'],
                ['Kontingen', $kpi['contingents'], 'text-info'],
            ] as $k)
                <div class="col-6 col-lg">
                    <div class="bento-card p-3 text-center h-100">
                        <div class="small text-muted-custom">{{ $k[0] }}</div>
                        <div class="font-combat display-6 {{ $k[2] }}">{{ number_format($k[1]) }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Tabs -->
        <ul class="nav nav-pills gap-2 mb-4 flex-nowrap overflow-auto pb-2">
            <li class="nav-item"><button class="nav-link active rounded-3 px-3 text-nowrap" data-bs-toggle="pill" data-bs-target="#tab-reg" type="button"><i class="fa-solid fa-clipboard-list me-1"></i>Data Pendaftaran ({{ $registrations->count() }})</button></li>
            @if ($isOfficial || $isSuper)
                <li class="nav-item"><button class="nav-link rounded-3 px-3 text-nowrap" data-bs-toggle="pill" data-bs-target="#tab-add" type="button"><i class="fa-solid fa-user-plus me-1"></i>Daftarkan Atlet</button></li>
            @endif
            @if ($isSuper)
                <li class="nav-item"><button class="nav-link rounded-3 px-3 text-nowrap" data-bs-toggle="pill" data-bs-target="#tab-events" type="button"><i class="fa-solid fa-calendar-plus me-1"></i>Kelola Event ({{ $allEvents->count() }})</button></li>
                <li class="nav-item"><button class="nav-link rounded-3 px-3 text-nowrap" data-bs-toggle="pill" data-bs-target="#tab-users" type="button"><i class="fa-solid fa-users-gear me-1"></i>Kelola Akun ({{ $users->count() }})</button></li>
            @endif
        </ul>

        <div class="tab-content">
            <!-- TAB: DATA PENDAFTARAN -->
            <div class="tab-pane fade show active" id="tab-reg">
                <div class="bento-card overflow-hidden">
                    <form method="get" action="{{ route('dashboard') }}" class="p-3 px-4 border-bottom border-secondary border-opacity-25 d-flex flex-wrap gap-2 align-items-center justify-content-between">
                        <h5 class="font-display fw-bold fs-4 mb-0">{{ $isOfficial ? 'ATLET KONTINGEN SAYA' : 'DATA PENDAFTARAN MASUK' }}</h5>
                        <div class="d-flex flex-wrap gap-2">
                            @if ($isSuper)
                                <select name="event" aria-label="Filter event" class="form-select form-select-sm" style="width:auto;max-width:260px;" onchange="this.form.submit()">
                                    <option value="all">Semua Event</option>
                                    @foreach ($allEvents as $e)
                                        <option value="{{ $e->slug }}" @selected($eventFilter === $e->slug)>{{ \Illuminate\Support\Str::limit($e->title, 40) }}</option>
                                    @endforeach
                                </select>
                            @endif
                            <select name="status" aria-label="Filter status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                                <option value="all">Semua Status</option>
                                @foreach (array_keys($statusColors) as $st)
                                    <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                            <input type="text" id="regSearch" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="width:200px;" placeholder="Cari nama / kontingen...">
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-818 align-middle mb-0" id="regTable">
                            <thead>
                                <tr>
                                    <th>QR</th>
                                    <th>Atlet</th>
                                    @unless ($isOfficial)<th>Kontingen</th>@endunless
                                    @unless ($isEvAdmin)<th>Event</th>@endunless
                                    <th>Kategori / Kelas</th>
                                    <th>Bukti Bayar</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($registrations as $r)
                                    @php $isPutri = strcasecmp((string)$r->gender, 'Putri') === 0; @endphp
                                    <tr data-text="{{ strtolower($r->name . ' ' . $r->contingent . ' ' . $r->class_name . ' ' . $r->qr_code) }}">
                                        <td class="font-mono small text-info">{{ $r->qr_code }}</td>
                                        <td>
                                            <div class="fw-bold">{{ $r->name }}</div>
                                            <div class="small">
                                                <span style="color: {{ $isPutri ? '#f472b6' : '#38bdf8' }};"><i class="fa-solid {{ $isPutri ? 'fa-venus' : 'fa-mars' }} me-1"></i>{{ $r->gender }}</span>
                                                <span class="text-muted-custom"> · {{ $r->jenjang }}@if ($r->weight) · {{ $r->weight }} kg @endif</span>
                                            </div>
                                            @if ($r->school)<div class="small text-muted-custom">{{ $r->school }}</div>@endif
                                        </td>
                                        @unless ($isOfficial)<td class="small fw-semibold">{{ $r->contingent }}</td>@endunless
                                        @unless ($isEvAdmin)<td class="small">{{ \Illuminate\Support\Str::limit($r->event_name, 38) }}</td>@endunless
                                        <td>
                                            <span class="badge {{ $r->category === 'Seni' ? 'bg-warning text-dark' : 'bg-primary' }} font-mono">{{ $r->category }}</span>
                                            <div class="small text-muted-custom mt-1">{{ $r->class_name }}</div>
                                        </td>
                                        <td>
                                            @if ($r->payment_proof)
                                                <a href="{{ asset($r->payment_proof) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info rounded-pill px-2"><i class="fa-solid fa-receipt me-1"></i>Lihat</a>
                                            @else
                                                <span class="small text-muted-custom">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $statusColors[$r->status] ?? 'bg-secondary' }}">{{ $r->status }}</span>
                                            @if ($r->verifier_note)<div class="small text-muted-custom mt-1" style="max-width:180px;">&ldquo;{{ $r->verifier_note }}&rdquo;</div>@endif
                                            @if ($r->verified_by)<div class="small font-mono text-muted-custom" style="font-size:0.66rem;">oleh {{ $r->verified_by }}</div>@endif
                                        </td>
                                        <td class="text-end" style="min-width:230px;">
                                            @if ($canVerify)
                                                <form method="post" action="{{ route('dashboard.athletes.verify', $r->id) }}" class="d-flex flex-column gap-1 align-items-end">
                                                    @csrf @method('PATCH')
                                                    <div class="d-flex gap-1">
                                                        <select name="status" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;">
                                                            @foreach (array_keys($statusColors) as $st)
                                                                <option value="{{ $st }}" @selected($r->status === $st)>{{ $st }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="submit" class="btn btn-sm btn-crimson rounded-pill px-2" title="Simpan status"><i class="fa-solid fa-check"></i></button>
                                                    </div>
                                                    <input type="text" name="verifier_note" value="{{ $r->verifier_note }}" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Catatan (opsional)">
                                                </form>
                                            @endif
                                            @if (!$isEvAdmin && !($isOfficial && $r->status === 'Terverifikasi'))
                                                <form method="post" action="{{ route('dashboard.athletes.destroy', $r->id) }}" class="d-inline mt-1" onsubmit="return confirm('Hapus data atlet ini?');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center text-muted-custom py-5">Belum ada data pendaftaran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB: DAFTARKAN ATLET (Official & Super Admin) -->
            @if ($isOfficial || $isSuper)
            <div class="tab-pane fade" id="tab-add">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="bento-card p-4">
                            <h5 class="font-display fw-bold fs-4 mb-3">FORM PENDAFTARAN ATLET</h5>
                            @if ($registrableEvents->isEmpty())
                                <div class="alert alert-warning small mb-0">Belum ada event yang membuka pendaftaran saat ini.</div>
                            @else
                            <form method="post" action="{{ route('dashboard.athletes.store') }}" enctype="multipart/form-data" class="row g-3">
                                @csrf
                                <div class="col-12">
                                    <label class="small font-mono text-muted-custom">EVENT TUJUAN</label>
                                    <select name="event_slug" required class="form-select bg-dark text-white border-secondary">
                                        @foreach ($registrableEvents as $e)
                                            <option value="{{ $e->slug }}">{{ $e->title }} — {{ $e->status_label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="small font-mono text-muted-custom">NAMA LENGKAP ATLET</label>
                                    <input type="text" name="name" required class="form-control bg-transparent text-reset border-secondary" placeholder="Sesuai KK / Akta">
                                </div>
                                @if ($isSuper)
                                    <div class="col-12">
                                        <label class="small font-mono text-muted-custom">KONTINGEN</label>
                                        <input type="text" name="contingent" required class="form-control bg-transparent text-reset border-secondary" placeholder="Nama kontingen">
                                    </div>
                                @endif
                                <div class="col-md-4">
                                    <label class="small font-mono text-muted-custom">KATEGORI</label>
                                    <select name="category" class="form-select bg-dark text-white border-secondary">
                                        <option value="Tanding">Tanding</option>
                                        <option value="Seni">Seni / Jurus</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="small font-mono text-muted-custom">GENDER</label>
                                    <select name="gender" class="form-select bg-dark text-white border-secondary">
                                        <option value="Putra">Putra</option>
                                        <option value="Putri">Putri</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="small font-mono text-muted-custom">JENJANG USIA</label>
                                    <select name="jenjang" class="form-select bg-dark text-white border-secondary">
                                        @foreach (['Pra Usia Dini', 'Usia Dini 1', 'Usia Dini 2', 'Pra Remaja', 'Remaja', 'Dewasa'] as $j)
                                            <option>{{ $j }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label class="small font-mono text-muted-custom">KELAS / NOMOR</label>
                                    <input type="text" name="class_name" required class="form-control bg-transparent text-reset border-secondary" placeholder="mis. Kelas B / Tunggal Tangan Kosong">
                                </div>
                                <div class="col-md-4">
                                    <label class="small font-mono text-muted-custom">BERAT BADAN (KG)</label>
                                    <input type="text" name="weight" class="form-control bg-transparent text-reset border-secondary" placeholder="mis. 38.5">
                                </div>
                                <div class="col-12">
                                    <label class="small font-mono text-muted-custom">SEKOLAH / INSTANSI (OPSIONAL)</label>
                                    <input type="text" name="school" class="form-control bg-transparent text-reset border-secondary">
                                </div>
                                <div class="col-12">
                                    <label class="small font-mono text-muted-custom">BUKTI PEMBAYARAN (JPG/PNG/PDF, maks 4 MB)</label>
                                    <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-control bg-transparent text-reset border-secondary">
                                </div>
                                <div class="col-12 d-grid">
                                    <button type="submit" class="btn btn-crimson rounded-pill fw-bold py-2"><i class="fa-solid fa-paper-plane me-2"></i>Kirim Pendaftaran Atlet</button>
                                </div>
                            </form>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="bento-card p-4 h-100">
                            <h5 class="font-display fw-bold fs-5 mb-3"><i class="fa-solid fa-circle-info text-info me-2"></i>ALUR PENDAFTARAN</h5>
                            <ol class="small text-muted-custom ps-3 d-flex flex-column gap-2 mb-3">
                                <li>Official mengisi data atlet &amp; mengunggah bukti bayar.</li>
                                <li>Status awal: <span class="badge bg-warning text-dark">Menunggu Verifikasi</span>.</li>
                                <li>Admin Event memeriksa berkas &rarr; <span class="badge bg-success">Terverifikasi</span>, <span class="badge bg-info text-dark">Perlu Revisi</span>, atau <span class="badge bg-danger">Ditolak</span>.</li>
                                <li>Atlet terverifikasi mendapat Kode QR dan masuk proses drawing bagan.</li>
                            </ol>
                            <div class="small text-muted-custom">Data yang sudah <strong>Terverifikasi</strong> tidak dapat dihapus Official — hubungi panitia bila perlu perubahan.</div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- TAB: KELOLA EVENT (Super Admin) -->
            @if ($isSuper)
            <div class="tab-pane fade" id="tab-events">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="bento-card overflow-hidden">
                            <div class="p-3 px-4 border-bottom border-secondary border-opacity-25"><h5 class="font-display fw-bold fs-4 mb-0">DAFTAR EVENT</h5></div>
                            <div class="table-responsive">
                                <table class="table table-818 align-middle mb-0">
                                    <thead><tr><th>Event</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                                    <tbody>
                                        @foreach ($allEvents as $e)
                                            @php
                                                $evThumb = $e->has_custom_logo ? $e->logo_url : ($e->poster_image_url ?: $e->logo_url);
                                                $evIsPoster = !$e->has_custom_logo && !empty($e->poster_image_url);
                                            @endphp
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <img src="{{ $evThumb }}" alt="" style="width:40px;height:40px;object-fit:{{ $evIsPoster ? 'cover' : 'contain' }};background:#fff;border-radius:8px;padding:{{ $evIsPoster ? '0' : '2px' }};">
                                                        <div>
                                                            <div class="fw-bold small">{{ \Illuminate\Support\Str::limit($e->title, 52) }}</div>
                                                            <div class="small text-muted-custom font-mono">{{ $e->date_display }} · {{ $e->city }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><span class="badge {{ $statusLabelMap[$e->status][1] ?? 'bg-secondary' }}">{{ $statusLabelMap[$e->status][0] ?? $e->status }}</span></td>
                                                <td class="text-end" style="min-width:240px;">
                                                    <form method="post" action="{{ route('dashboard.events.status', $e->id) }}" class="d-inline-flex gap-1">
                                                        @csrf @method('PATCH')
                                                        <select name="status" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;">
                                                            @foreach ($statusLabelMap as $sv => $sl)
                                                                <option value="{{ $sv }}" @selected($e->status === $sv)>{{ $sl[0] }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button class="btn btn-sm btn-crimson rounded-pill px-2" title="Simpan Status"><i class="fa-solid fa-check"></i></button>
                                                    </form>
                                                    <a href="{{ route('dashboard.publisher', ['tab' => 'edit', 'slug' => $e->slug]) }}" class="btn btn-sm btn-outline-info rounded-pill px-2" title="Edit Event &amp; Upload Dokumen Terbaru"><i class="fa-solid fa-pen-to-square"></i></a>
                                                    <form method="post" action="{{ route('dashboard.events.destroy', $e->id) }}" class="d-inline" onsubmit="return confirm('Hapus event beserta data tampilannya?');">
                                                        @csrf @method('DELETE')
                                                        <button class="btn btn-sm btn-outline-danger rounded-pill px-2"><i class="fa-solid fa-trash"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="bento-card p-4">
                            <h5 class="font-display fw-bold fs-5 mb-3">TAMBAH EVENT BARU</h5>
                            <form method="post" action="{{ route('dashboard.events.store') }}" enctype="multipart/form-data" class="d-grid gap-2">
                                @csrf
                                <input type="text" name="title" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Nama event">
                                <input type="text" name="organizer" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Penyelenggara">
                                <input type="text" name="level" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Tingkat (Nasional / Provinsi / ...)">
                                <select name="status" class="form-select form-select-sm bg-dark text-white border-secondary">
                                    @foreach ($statusLabelMap as $sv => $sl)<option value="{{ $sv }}" @selected($sv === 'open')>{{ $sl[0] }}</option>@endforeach
                                </select>
                                <input type="text" name="date_display" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Tanggal (mis. 10 – 12 Januari 2027)">
                                <input type="text" name="venue" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Lokasi / GOR">
                                <div class="row g-2">
                                    <div class="col-7"><input type="text" name="city" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Kota"></div>
                                    <div class="col-5"><input type="number" name="arenas" min="1" max="12" value="2" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Gelanggang"></div>
                                    <div class="col-6"><input type="number" name="fee_tanding" min="0" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Biaya Tanding"></div>
                                    <div class="col-6"><input type="number" name="fee_seni" min="0" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Biaya Seni"></div>
                                </div>
                                <textarea name="excerpt" rows="2" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Deskripsi singkat"></textarea>
                                <label class="small font-mono text-muted-custom mb-0">Logo event (opsional)</label>
                                <input type="file" name="logo" accept="image/*" class="form-control form-control-sm bg-transparent text-reset border-secondary">
                                <button type="submit" class="btn btn-crimson btn-sm rounded-pill fw-bold mt-1">Simpan Event</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB: KELOLA AKUN (Super Admin) -->
            <div class="tab-pane fade" id="tab-users">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="bento-card overflow-hidden">
                            <div class="p-3 px-4 border-bottom border-secondary border-opacity-25"><h5 class="font-display fw-bold fs-4 mb-0">DAFTAR AKUN</h5></div>
                            <div class="table-responsive">
                                <table class="table table-818 align-middle mb-0">
                                    <thead><tr><th>Nama</th><th>Peran</th><th>Cakupan</th><th class="text-end">Aksi</th></tr></thead>
                                    <tbody>
                                        @foreach ($users as $u)
                                            <tr>
                                                <td><div class="fw-bold small">{{ $u->name }}</div><div class="small text-muted-custom">{{ $u->email }}</div></td>
                                                <td><span class="badge {{ $u->role === 'super_admin' ? 'bg-danger' : ($u->role === 'event_admin' ? 'bg-primary' : 'bg-success') }}">{{ $u->roleLabel() }}</span></td>
                                                <td class="small text-muted-custom">
                                                    @if ($u->role === 'event_admin') {{ \Illuminate\Support\Str::limit(optional($allEvents->firstWhere('slug', $u->assigned_event_slug))->title ?? $u->assigned_event_slug, 34) }}
                                                    @elseif ($u->role === 'official') {{ $u->contingent }}
                                                    @else Semua event @endif
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-2 me-1 btn-open-reset-pass"
                                                            data-bs-toggle="modal" data-bs-target="#modalResetUserPass"
                                                            data-action="{{ route('dashboard.users.reset-password', $u->id) }}"
                                                            data-name="{{ $u->name }}" data-email="{{ $u->email }}"
                                                            title="Reset Kata Sandi Akun">
                                                        <i class="fa-solid fa-key"></i>
                                                    </button>
                                                    @if ($u->id !== $user->id)
                                                        <form method="post" action="{{ route('dashboard.users.destroy', $u->id) }}" class="d-inline" onsubmit="return confirm('Hapus akun ini?');">
                                                            @csrf @method('DELETE')
                                                            <button class="btn btn-sm btn-outline-danger rounded-pill px-2" title="Hapus Akun"><i class="fa-solid fa-trash"></i></button>
                                                        </form>
                                                    @else
                                                        <span class="small text-muted-custom">Anda</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="bento-card p-4">
                            <h5 class="font-display fw-bold fs-5 mb-3">BUAT AKUN BARU</h5>
                            <form method="post" action="{{ route('dashboard.users.store') }}" class="d-grid gap-2">
                                @csrf
                                <input type="text" name="name" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Nama lengkap">
                                <input type="email" name="email" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Email">
                                <input type="password" name="password" required minlength="6" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Kata sandi (min. 6)">
                                <select name="role" id="newUserRole" class="form-select form-select-sm bg-dark text-white border-secondary">
                                    <option value="event_admin">Admin Event (1 event)</option>
                                    <option value="official">Official Kontingen</option>
                                    <option value="super_admin">Super Admin</option>
                                </select>
                                <select name="assigned_event_slug" id="newUserEvent" class="form-select form-select-sm bg-dark text-white border-secondary">
                                    <option value="">— Event yang dipegang —</option>
                                    @foreach ($allEvents as $e)<option value="{{ $e->slug }}">{{ \Illuminate\Support\Str::limit($e->title, 44) }}</option>@endforeach
                                </select>
                                <input type="text" name="contingent" id="newUserContingent" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Nama kontingen (untuk Official)">
                                <input type="text" name="phone" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="No. WhatsApp (opsional)">
                                <button type="submit" class="btn btn-crimson btn-sm rounded-pill fw-bold mt-1">Buat Akun</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</section>

@if ($isSuper)
<!-- Modal Reset Kata Sandi User (Super Admin) -->
<div class="modal fade" id="modalResetUserPass" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="" id="resetUserPassForm" class="modal-content bg-dark text-white border border-secondary">
            @csrf @method('PATCH')
            <div class="modal-header border-secondary border-opacity-50">
                <h5 class="modal-title font-combat fs-4"><i class="fa-solid fa-key text-warning me-2"></i>RESET KATA SANDI AKUN</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted-custom mb-3">
                    Target akun: <strong class="text-white" id="resetTargetName">-</strong> (<span class="font-mono" id="resetTargetEmail">-</span>)
                </div>
                <label for="inpNewUserPass" class="form-label small fw-semibold">Kata Sandi Baru (opsional)</label>
                <input type="text" name="new_password" id="inpNewUserPass" minlength="6" class="form-control bg-transparent text-white border-secondary" placeholder="Kosongkan untuk buat otomatis (mis. 818-XXXXXX)">
                <div class="form-text text-muted-custom small mt-1">Jika dikosongkan, sistem otomatis membuat kata sandi sementara dan menampilkannya di notifikasi untuk Anda kirim via WhatsApp.</div>
            </div>
            <div class="modal-footer border-secondary border-opacity-50">
                <button type="button" class="btn btn-outline-light btn-sm rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning text-dark btn-sm fw-bold rounded-3 px-3"><i class="fa-solid fa-key me-1"></i>Reset Kata Sandi</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var s = document.getElementById('regSearch');
    if (s) s.addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        document.querySelectorAll('#regTable tbody tr[data-text]').forEach(function (tr) {
            tr.style.display = (!q || tr.getAttribute('data-text').indexOf(q) !== -1) ? '' : 'none';
        });
    });
    var role = document.getElementById('newUserRole');
    function syncRole() {
        if (!role) return;
        var ev = document.getElementById('newUserEvent'), ct = document.getElementById('newUserContingent');
        ev.style.display = role.value === 'event_admin' ? '' : 'none';
        ct.style.display = role.value === 'official' ? '' : 'none';
    }
    if (role) { role.addEventListener('change', syncRole); syncRole(); }
    document.querySelectorAll('.btn-open-reset-pass').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.getElementById('resetUserPassForm');
            if (form) form.action = btn.getAttribute('data-action');
            var nm = document.getElementById('resetTargetName');
            if (nm) nm.textContent = btn.getAttribute('data-name') || '-';
            var em = document.getElementById('resetTargetEmail');
            if (em) em.textContent = btn.getAttribute('data-email') || '-';
            var inp = document.getElementById('inpNewUserPass');
            if (inp) inp.value = '';
        });
    });
})();
</script>
@endpush
