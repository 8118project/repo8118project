@extends('layouts.app')
@section('title', 'Fitur & 11 Modul Terintegrasi')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width:760px;">
            <div class="section-kicker justify-content-center mb-2"><i class="fa-solid fa-cubes"></i> 11 Connected Modules</div>
            <h1 class="section-heading display-4 mb-3">EKOSISTEM LENGKAP SCORING &amp; VAR 818PROJECT</h1>
            <p class="text-muted-custom">Terintegrasi dari pendaftaran online, live match schedule API, digital scoring sesuai peraturan dan regulasi PB IPSI dan PERSILAT terbaru, hingga sertifikat QR.</p>
        </div>

        <div class="row g-3">
            @foreach ([
                ['01','Pra-Event','Website & Pendaftaran Online','Formulir dinamis per kategori usia & kelas berat badan.'],
                ['02','Pra-Event','Portal Kontingen & Import Excel','Pendaftaran mandiri kontingen dan validasi berkas online.'],
                ['03','Pra-Event','Verifikasi Pembayaran','Invoice otomatis, upload bukti transfer, dan rekap administrasi.'],
                ['04','Pra-Event','ID Card Digital QR','Cetak massal ID Card Atlet, Official & Panitia ber-QR.'],
                ['05','Pra-Event','Drawing Bagan & Jadwal','Generate bagan gugur & jadwal multi-gelanggang otomatis.'],
                ['06','Hari-H','API Live Match Schedule','Sinkronisasi antrean partai & skor real-time dari arena ke web.'],
                ['07','Hari-H','Digital Scoring PB IPSI & PERSILAT','Konsensus 3 juri real-time, panel Dewan, serta Seni/Jurus.'],
                ['08','Hari-H','VAR 4-Kamera Slow-Motion','Putar ulang multi-sudut hingga 0.25x & log keputusan Dewan.'],
                ['09','Pasca-Event','Sertifikat QR & Rekap Medali','Klasemen Juara Umum otomatis & cetak sertifikat anti salah ketik.'],
            ] as $m)
                <div class="col-md-6 col-lg-4">
                    <div class="glass-card glass-card-hover p-4 h-100">
                        <span class="badge bg-danger bg-opacity-25 text-crimson font-mono mb-2">{{ $m[0] }} · {{ $m[1] }}</span>
                        <h5 class="font-display fw-bold fs-4 mb-1">{{ $m[2] }}</h5>
                        <p class="small text-muted-custom mb-0">{{ $m[3] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
