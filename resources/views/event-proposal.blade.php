@extends('layouts.app')
@section('title', $event->title)

@section('content')
@php
    $isOpen = ($event->status === 'open');
    $posterUrl = !empty($info['poster_path']) ? asset($info['poster_path']) : $event->poster_image_url;
    $timelineList = is_array($info['timeline'] ?? null) ? $info['timeline'] : [];
    $categoriesList = is_array($info['categories'] ?? null) ? $info['categories'] : [];
    $feesList = is_array($info['fees'] ?? null) ? $info['fees'] : [];
    $contactsList = is_array($info['contacts'] ?? null) ? $info['contacts'] : [];
@endphp
<section class="py-4">
    <div class="container-1440">
        <a href="{{ route('kejuaraan', ['status' => $isOpen ? 'open' : 'upcoming']) }}" class="text-muted-custom text-decoration-none small font-mono d-inline-block mb-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Direktori Kejuaraan
        </a>

        <!-- Hero Kop Event -->
        <div class="bento-card p-3 p-md-4 mb-4 text-white" style="background: {{ $event->poster_accent }};">
            <div class="row g-4 align-items-center">
                <div class="col-lg-8">
                    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center gap-3">
                        <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-4 shadow overflow-hidden" style="width:104px;height:104px;padding:{{ $event->has_custom_logo ? '8px' : ($posterUrl ? '0' : '8px') }};background:rgba(255,255,255,0.96);border:2px solid rgba(255,255,255,0.3);">
                            @if (!$event->has_custom_logo && $posterUrl)
                                <img src="{{ $posterUrl }}" alt="Cover {{ $event->title }}" style="width:100%;height:100%;object-fit:cover;">
                            @else
                                <img src="{{ $event->logo_url }}" alt="Logo {{ $event->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                            @endif
                        </div>
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                @if ($isOpen)
                                    <span class="badge bg-warning text-dark rounded-pill px-3 py-1 font-mono fw-bold"><i class="fa-solid fa-fire me-1"></i>PENDAFTARAN DIBUKA</span>
                                @else
                                    <span class="badge bg-info text-dark rounded-pill px-3 py-1 font-mono fw-bold"><i class="fa-solid fa-calendar-check me-1"></i>EVENT AKAN DATANG</span>
                                @endif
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
                                @if ($isOpen)
                                    <a href="{{ route('dashboard') }}" class="btn btn-gold rounded-pill px-4 fw-bold">
                                        <i class="fa-solid fa-user-plus me-1"></i>Daftarkan Kontingen
                                    </a>
                                @endif
                                <a href="#info-biaya" class="btn btn-outline-light rounded-pill px-4 fw-semibold">
                                    <i class="fa-solid fa-list-check me-1"></i>Info &amp; Biaya
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="p-3 rounded-4 bg-dark bg-opacity-50 border border-white border-opacity-25 text-center">
                        @php
                            $countdownTarget = $isOpen
                                ? $event->reg_deadline
                                : ($event->eventStartTimestamp() !== PHP_INT_MAX
                                    ? date('Y-m-d 08:00:00', $event->eventStartTimestamp())
                                    : $event->reg_deadline);
                        @endphp
                        <div class="small font-mono {{ $isOpen ? 'text-warning' : 'text-info' }} fw-bold mb-1">
                            <i class="fa-solid fa-clock me-1"></i>{{ $isOpen ? 'BATAS PENDAFTARAN' : 'MENUJU HARI PELAKSANAAN' }}
                        </div>
                        <div class="small opacity-75 mb-2">{{ $isOpen ? $event->reg_deadline_display : $event->date_display }}</div>
                        <div data-countdown="{{ $countdownTarget }}" class="mb-2"></div>
                        @if ($event->athletes_count > 0)
                            <div class="small font-mono text-gold">Target Peserta: {{ number_format($event->athletes_count) }} Pesilat</div>
                        @else
                            <div class="small font-mono text-gold">{{ $event->arenas }} Gelanggang &middot; Digital Scoring 818project</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @include('partials.event-extra-docs', ['event' => $event])

        <div class="row g-4">
            <!-- Left Main Content -->
            <div class="{{ $posterUrl ? 'col-lg-8' : 'col-12' }}">
                @if (!empty($event->description))
                <div class="bento-card p-4 mb-4">
                    <h4 class="font-combat fw-bold mb-2"><i class="fa-solid fa-circle-info text-info me-2"></i>INFORMASI KEJUARAAN</h4>
                    <p class="small text-muted-custom mb-3" style="line-height:1.7;">{{ $event->description }}</p>
                    <div class="row g-2 small font-mono">
                        <div class="col-md-6"><span class="text-muted-custom">Penyelenggara:</span> <strong class="text-white">{{ $event->organizer }}</strong></div>
                        <div class="col-md-6"><span class="text-muted-custom">Gelanggang:</span> <strong class="text-gold">{{ $event->arenas }} Gelanggang</strong></div>
                        <div class="col-md-6"><span class="text-muted-custom">Pelaksanaan:</span> <strong class="text-white">{{ $event->date_display }}</strong></div>
                        <div class="col-md-6"><span class="text-muted-custom">Venue:</span> <strong class="text-white">{{ $event->venue }}</strong></div>
                    </div>
                </div>
                @endif

                <!-- Timeline -->
                @if (count($timelineList) > 0)
                <div class="bento-card p-4 mb-4">
                    <h4 class="font-combat fw-bold mb-3"><i class="fa-solid fa-timeline text-info me-2"></i>JADWAL &amp; TAHAPAN KEGIATAN</h4>
                    <div class="row g-3">
                        @foreach ($timelineList as $idx => $tl)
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
                @endif

                <!-- Nomor Pertandingan -->
                @if (count($categoriesList) > 0)
                <div class="bento-card p-4 mb-4">
                    <h4 class="font-combat fw-bold mb-3"><i class="fa-solid fa-trophy text-gold me-2"></i>NOMOR PERTANDINGAN</h4>
                    <div class="row g-3">
                        @foreach ($categoriesList as $cat)
                            <div class="col-md-6">
                                <div class="p-3 rounded-3 h-100" style="background: rgba(15,23,42,0.55); border: 1px solid rgba(255,255,255,0.08);">
                                    <div class="fw-bold text-info mb-1">{{ $cat['name'] }}</div>
                                    <div class="small text-muted-custom">{{ $cat['detail'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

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
                                @if (count($feesList) > 0)
                                    @foreach ($feesList as $fee)
                                        <tr>
                                            <td class="fw-semibold">{{ $fee['kategori'] }}</td>
                                            <td class="text-end font-mono fw-bold text-gold">{{ $fee['biaya'] }}</td>
                                        </tr>
                                    @endforeach
                                @elseif ($event->fee_tanding > 0)
                                    <tr>
                                        <td class="fw-semibold">Kategori Tanding &amp; Seni (Sesuai Proposal Resmi)</td>
                                        <td class="text-end font-mono fw-bold text-gold">Rp {{ number_format($event->fee_tanding, 0, ',', '.') }}</td>
                                    </tr>
                                @else
                                    <tr>
                                        <td class="fw-semibold text-muted-custom" colspan="2">Rincian biaya lengkap tercantum pada Proposal Resmi PDF.</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    @if (!empty($event->bank_acc) && $event->bank_acc !== '-')
                    <div class="p-3 rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: rgba(56,189,248,0.08); border: 1px solid rgba(56,189,248,0.28);">
                        <div class="small font-mono">
                            <span class="text-info fw-bold">{{ $event->bank_name }}</span> &middot;
                            No. Rek: <strong class="text-white">{{ $event->bank_acc }}</strong> &middot;
                            a.n. {{ $event->bank_holder }}
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3" data-copy-text="{{ $event->bank_acc }}">
                            <i class="fa-regular fa-copy me-1"></i>Salin Rekening
                        </button>
                    </div>
                    @endif
                </div>

                <!-- Persyaratan & Kontak Panitia -->
                <div class="row g-4">
                    <div class="{{ count($contactsList) > 0 || !empty($info['secretariat']) ? 'col-md-6' : 'col-12' }}">
                        <div class="bento-card p-4 h-100">
                            <h5 class="font-combat fw-bold mb-3"><i class="fa-solid fa-clipboard-check text-success me-2"></i>PERSYARATAN PESERTA</h5>
                            <ul class="small text-muted-custom ps-3 mb-0 d-flex flex-column gap-2">
                                @foreach (($event->requirements ?? []) as $req)
                                    <li>{{ $req }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    @if (count($contactsList) > 0 || !empty($info['secretariat']))
                    <div class="col-md-6">
                        <div class="bento-card p-4 h-100">
                            <h5 class="font-combat fw-bold mb-3"><i class="fa-brands fa-whatsapp text-success me-2"></i>KONTAK PANITIA</h5>
                            <ul class="list-unstyled small mb-3 d-flex flex-column gap-2">
                                @foreach ($contactsList as $ct)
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
                    @endif
                </div>
            </div>

            <!-- Right Poster Column -->
            @if ($posterUrl)
            <div class="col-lg-4">
                <div class="bento-card p-3 sticky-top" style="top: 88px;">
                    <div class="small font-mono text-muted-custom text-center mb-2">POSTER RESMI KEJUARAAN</div>
                    <img src="{{ $posterUrl }}" alt="Poster {{ $event->title }}" class="img-fluid rounded-3 shadow mb-3 w-100">
                    @if (!empty($info['proposal_pdf']))
                        <a href="{{ asset($info['proposal_pdf']) }}" target="_blank" rel="noopener" class="btn btn-crimson w-100 rounded-pill fw-semibold">
                            <i class="fa-solid fa-file-arrow-down me-2"></i>Unduh Proposal Lengkap (PDF)
                        </a>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>
</section>
@endsection
