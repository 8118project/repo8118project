@extends('layouts.app')
@section('title', 'Fitur & Modul Terintegrasi')

@section('content')
@php
    $waUrl = 'https://wa.me/' . config('silat.wa') . '?text=' . rawurlencode('Halo 818project, saya ingin konsultasi paket modul Digital Scoring & VAR.');
    $phases = [
        [
            'tag' => 'TAHAP 1 · PRA-EVENT',
            'accent' => 'text-info',
            'title' => 'Pendaftaran, Verifikasi & Drawing Bagan',
            'desc' => 'Menyiapkan seluruh data atlet, dokumen, pembayaran, dan bagan pertandingan sebelum kontingen tiba di GOR.',
            'items' => [
                ['Website & Pendaftaran Online', 'Formulir dinamis per kategori usia, gender, dan kelas berat badan.'],
                ['Portal Kontingen & Import Excel', 'Official mendaftarkan atlet secara mandiri beserta unggah berkas wajib.'],
                ['Verifikasi Pembayaran', 'Invoice otomatis, unggah bukti transfer, dan rekap administrasi panitia.'],
                ['ID Card Digital QR', 'Cetak massal kartu peserta, official, dan panitia lengkap dengan QR timbang badan.'],
                ['Drawing Bagan & Jadwal', 'Pembuatan bagan gugur Prestasi/Pemasalan serta distribusi partai multi-gelanggang otomatis.'],
            ],
        ],
        [
            'tag' => 'TAHAP 2 · HARI-H ARENA',
            'accent' => 'text-crimson',
            'title' => 'Digital Scoring, VAR 4-Kamera & Live Schedule',
            'desc' => 'Seluruh perangkat gelanggang berjalan di jaringan LAN lokal dengan sinkronisasi publik secara langsung.',
            'items' => [
                ['Digital Scoring PB IPSI & PERSILAT', 'Konsensus 3 juri real-time, panel Dewan, serta penilaian Seni/Jurus TGR.'],
                ['VAR 4-Kamera Slow-Motion 0.25x', 'Putar ulang multi-sudut untuk validasi jatuhan/pelanggaran lengkap dengan log keputusan Dewan.'],
                ['API Live Match Schedule', 'Sinkronisasi antrean partai dan papan skor langsung dari gelanggang ke halaman publik.'],
                ['Overlay Broadcast OBS & YouTube', 'Tampilan skor siaran langsung yang mengikuti papan skor arena secara otomatis.'],
            ],
        ],
        [
            'tag' => 'TAHAP 3 · PASCA-EVENT',
            'accent' => 'text-success',
            'title' => 'Rekap Medali, Juara Umum & Sertifikat QR',
            'desc' => 'Menutup kejuaraan tanpa rekap manual ulang dan memastikan data resmi langsung terarsip.',
            'items' => [
                ['Rekap Medali & Juara Umum Otomatis', 'Klasemen perolehan emas, perak, dan perunggu terkunci begitu partai final disahkan.'],
                ['Sertifikat QR Instan', 'Cetak massal sertifikat pemenang, peserta, dan official bernomor seri serta QR verifikasi.'],
            ],
        ],
    ];
@endphp

<section class="py-5">
    <div class="container-1440">
        <div class="row align-items-end justify-content-between g-3 mb-5">
            <div class="col-lg-8">
                <h1 class="font-combat display-3 mb-2" style="color: var(--text-primary); line-height: 0.98;">
                    EKOSISTEM 11 MODUL SCORING &amp; VAR
                </h1>
                <p class="text-muted-custom mb-0" style="font-size: 1.05rem; max-width: 62ch;">
                    Satu alur data terhubung dari pendaftaran kontingen, drawing bagan, penilaian digital sesuai regulasi PB IPSI &amp; PERSILAT, hingga sertifikat QR.
                </p>
            </div>
            <div class="col-lg-auto d-flex flex-wrap gap-2">
                <a href="{{ route('scoring') }}" class="btn btn-outline-light-custom rounded-3 px-4 py-2 fw-semibold">Coba Demo Scoring</a>
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-crimson rounded-3 px-4 py-2 fw-semibold">
                    <i class="fa-brands fa-whatsapp me-2" aria-hidden="true"></i>Konsultasi Paket
                </a>
            </div>
        </div>

        <div class="d-flex flex-column gap-5">
            @foreach ($phases as $phase)
                <div class="row g-4 align-items-start pt-4 border-top" style="border-color: var(--border-hairline) !important;">
                    <div class="col-lg-4">
                        <div class="font-mono small fw-bold {{ $phase['accent'] }} mb-2">{{ $phase['tag'] }}</div>
                        <h2 class="font-display fw-bold fs-3 mb-2" style="color: var(--text-primary);">{{ $phase['title'] }}</h2>
                        <p class="text-muted-custom mb-0" style="font-size: 0.95rem;">{{ $phase['desc'] }}</p>
                    </div>
                    <div class="col-lg-8">
                        <div class="row g-3">
                            @foreach ($phase['items'] as $item)
                                <div class="col-md-6">
                                    <div class="bento-card glass-card-hover p-4 h-100">
                                        <h3 class="font-display fw-bold fs-5 mb-2" style="color: var(--text-primary);">{{ $item[0] }}</h3>
                                        <p class="small text-muted-custom mb-0 lh-base">{{ $item[1] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
