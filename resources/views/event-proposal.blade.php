@extends('layouts.app')
@section('title', $event->title)

@section('content')
<section class="py-4">
    <div class="container-1440">
        <a href="{{ route('kejuaraan', ['status' => 'upcoming']) }}" class="text-muted-custom text-decoration-none small font-mono d-inline-block mb-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Direktori Kejuaraan
        </a>

        <!-- Hero Kop Event -->
        <div class="bento-card p-3 p-md-4 mb-4 text-white" style="background: {{ $event->poster_accent }};">
            <div class="row g-4 align-items-center">
                <div class="col-lg-8">
                    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center gap-3">
                        <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-4 shadow" style="width:104px;height:104px;padding:8px;background:rgba(255,255,255,0.96);border:2px solid rgba(255,255,255,0.3);">
                            <img src="{{ $event->logo_url }}" alt="Logo {{ $event->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                        </div>
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <span class="badge bg-info text-dark rounded-pill px-3 py-1 font-mono fw-bold"><i class="fa-solid fa-calendar-check me-1"></i>EVENT AKAN DATANG</span>
                                <span class="badge bg-dark bg-opacity-75 font-mono px-2 py-1">{{ $event->level }}</span>
                            </div>
                            <h1 class="font-combat fw-bold fs-1 mb-1">{{ $event->title }}</h1>
                            @if (!empty($info['theme']))
                                <p class="small text-warning fst-italic mb-2">&ldquo;{{ $info['theme'] }}&rdquo;</p>
                            @endif
                            <div class="small opacity-75 font-mono mb-3">
                                <i class="fa-solid fa-calendar text-gold me-1"></i>{{ $event->date_display }} &middot;
                                <i class="fa-solid fa-location-dot text-gold ms-2 me-1"></i>{{ $event->venue }}
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @if (!empty($info['proposal_pdf']))
                                    <a href="{{ asset($info['proposal_pdf']) }}" target="_blank" rel="noopener" class="btn btn-crimson rounded-pill px-4 fw-semibold">
                                        <i class="fa-solid fa-file-pdf me-2"></i>Download Proposal Resmi (PDF)
                                    </a>
                                @endif
                                <a href="#info-biaya" class="btn btn-outline-light rounded-pill px-4 fw-semibold">
                                    <i class="fa-solid fa-list-check me-1"></i>Nomor &amp; Biaya
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="p-3 rounded-4 bg-dark bg-opacity-50 border border-white border-opacity-25 text-center">
                        <div class="small font-mono text-info fw-bold mb-1"><i class="fa-solid fa-clock me-1"></i>MENUJU HARI PELAKSANAAN</div>
                        <div class="small opacity-75 mb-2">{{ $event->date_display }}</div>
                        <div data-countdown="{{ $event->reg_deadline }}" class="mb-2"></div>
                        <div class="small font-mono text-gold">Target Peserta: {{ number_format($event->athletes_count) }} Pesilat</div>
                    </div>
                </div>
            </div>
        </div>

        @include('partials.event-extra-docs', ['event' => $event])

        <div class="row g-4">
            <!-- Left Main Content -->
            <div class="col-lg-8">
                <!-- Timeline -->
                <div class="bento-card p-4 mb-4">
                    <h4 class="font-combat fw-bold mb-3"><i class="fa-solid fa-timeline text-info me-2"></i>JADWAL &amp; TAHAPAN KEGIATAN</h4>
                    <div class="row g-3">
                        @foreach (($info['timeline'] ?? []) as $idx => $tl)
                            <div class="col-md-6">
                                <div class="p-3 rounded-3 h-100" style="background: rgba(15,23,42,0.55); border: 1px solid rgba(255,255,255,0.08);">
                                    <div class="small font-mono text-crimson fw-bold mb-1">0{{ $idx + 1 }} · {{ strtoupper($tl['label']) }}</div>
                                    <div class="fw-bold mb-1">{{ $tl['date'] }}</div>
                                    <div class="small text-muted-custom">{{ $tl['note'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Nomor Pertandingan -->
                <div class="bento-card p-4 mb-4">
                    <h4 class="font-combat fw-bold mb-3"><i class="fa-solid fa-trophy text-gold me-2"></i>NOMOR PERTANDINGAN</h4>
                    <div class="row g-3">
                        @foreach (($info['categories'] ?? []) as $cat)
                            <div class="col-md-6">
                                <div class="p-3 rounded-3 h-100" style="background: rgba(15,23,42,0.55); border: 1px solid rgba(255,255,255,0.08);">
                                    <div class="fw-bold text-info mb-1">{{ $cat['name'] }}</div>
                                    <div class="small text-muted-custom">{{ $cat['detail'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Biaya Pendaftaran & Rekening -->
                <div class="bento-card p-4 mb-4" id="info-biaya">
                    <h4 class="font-combat fw-bold mb-3"><i class="fa-solid fa-receipt text-warning me-2"></i>BIAYA PENDAFTARAN &amp; PEMBAYARAN</h4>
                    <div class="table-responsive mb-3">
                        <table class="table table-818 align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kategori Pertandingan</th>
                                    <th class="text-end">Biaya Pendaftaran</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (($info['fees'] ?? []) as $fee)
                                    <tr>
                                        <td class="fw-semibold">{{ $fee['kategori'] }}</td>
                                        <td class="text-end font-mono fw-bold text-gold">{{ $fee['biaya'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-3 rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: rgba(56,189,248,0.08); border: 1px solid rgba(56,189,248,0.28);">
                        <div class="small font-mono">
                            <span class="text-info fw-bold">{{ $event->bank_name }}</span> &middot;
                            No. Rek: <strong class="text-white">{{ $event->bank_acc }}</strong> &middot;
                            a.n. {{ $event->bank_holder }}
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3" data-copy-text="{{ $event->bank_acc }}">
                            <i class="fa-regular fa-copy me-1"></i>Salin Nomor VA
                        </button>
                    </div>
                </div>

                <!-- Persyaratan & Kontak Panitia -->
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="bento-card p-4 h-100">
                            <h5 class="font-combat fw-bold mb-3"><i class="fa-solid fa-clipboard-check text-success me-2"></i>PERSYARATAN PESERTA</h5>
                            <ul class="small text-muted-custom ps-3 mb-0 d-flex flex-column gap-2">
                                @foreach (($event->requirements ?? []) as $req)
                                    <li>{{ $req }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="bento-card p-4 h-100">
                            <h5 class="font-combat fw-bold mb-3"><i class="fa-brands fa-whatsapp text-success me-2"></i>KONTAK PANITIA</h5>
                            <ul class="list-unstyled small mb-3 d-flex flex-column gap-2">
                                @foreach (($info['contacts'] ?? []) as $ct)
                                    <li class="d-flex justify-content-between gap-2">
                                        <span><strong class="text-white">{{ $ct['name'] }}</strong> <span class="text-muted-custom">({{ $ct['role'] }})</span></span>
                                        <span class="font-mono text-info">{{ $ct['phone'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            @if (!empty($info['secretariat']))
                                <div class="small text-muted-custom pt-2 border-top border-secondary border-opacity-25">
                                    <i class="fa-solid fa-location-dot text-crimson me-1"></i><strong>Sekretariat:</strong> {{ $info['secretariat'] }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Poster Column -->
            <div class="col-lg-4">
                @if (!empty($info['poster_path']))
                    <div class="bento-card p-3 sticky-top" style="top: 88px;">
                        <div class="small font-mono text-muted-custom text-center mb-2">POSTER RESMI KEJUARAAN</div>
                        <img src="{{ asset($info['poster_path']) }}" alt="Poster {{ $event->title }}" class="img-fluid rounded-3 shadow mb-3 w-100">
                        @if (!empty($info['proposal_pdf']))
                            <a href="{{ asset($info['proposal_pdf']) }}" target="_blank" rel="noopener" class="btn btn-crimson w-100 rounded-pill fw-semibold">
                                <i class="fa-solid fa-file-arrow-down me-2"></i>Unduh Proposal Lengkap (PDF)
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
