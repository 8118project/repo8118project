@extends('layouts.app')
@section('title', 'Tentang 818project')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="row g-4 align-items-center mb-4">
            <div class="col-lg-7">
                <div class="section-kicker mb-2"><i class="fa-solid fa-shield-halved"></i> Profil 818project</div>
                <h1 class="section-heading display-4 mb-3">INOVASI DIGITAL SCORING &amp; VAR UNTUK PENCAK SILAT</h1>
                <p class="text-muted-custom mb-4"><strong>818project Pencak Silat Scoring dan VAR</strong> menghadirkan infrastruktur penilaian digital, VAR 4-kamera, dan portal manajemen kejuaraan yang terintegrasi real-time dengan sistem arena lokal.</p>
                <div class="bento-card p-3">
                    <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                        <li><i class="fa-solid fa-location-dot text-crimson me-2"></i>{{ config('silat.address') }}</li>
                        <li><i class="fa-brands fa-whatsapp text-success me-2"></i><a href="https://wa.me/{{ config('silat.wa') }}" target="_blank" rel="noopener" class="text-reset text-decoration-none fw-semibold">{{ config('silat.phone') }}</a></li>
                        <li><i class="fa-solid fa-envelope text-warning me-2"></i><a href="mailto:{{ config('silat.email') }}" class="text-reset text-decoration-none">{{ config('silat.email') }}</a></li>
                        <li><i class="fa-brands fa-instagram me-2" style="color:#f472b6;"></i><a href="{{ config('silat.ig_url') }}" target="_blank" rel="noopener" class="text-reset text-decoration-none">{{ config('silat.ig') }}</a></li>
                        <li><i class="fa-brands fa-youtube text-danger me-2"></i><a href="{{ config('silat.youtube_url') }}" target="_blank" rel="noopener" class="text-reset text-decoration-none">{{ config('silat.youtube') }}</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="glass-card p-4">
                    <h5 class="font-display fw-bold fs-4 mb-3">HUBUNGI TIM 818PROJECT</h5>
                    <form id="contactForm818" class="d-grid gap-3">
                        <input type="text" name="name" required class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="Nama Panitia / Instansi">
                        <input type="text" name="whatsapp" required class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="Nomor WhatsApp">
                        <textarea name="message" rows="3" required class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="Rencana kejuaraan Anda..."></textarea>
                        <button type="submit" class="btn btn-crimson rounded-pill fw-bold">Kirim Konsultasi</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.getElementById('contactForm818').addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData(this);
    fetch((window.APP_BASE_URL || '') + '/api/v1/contact', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ name: fd.get('name'), whatsapp: fd.get('whatsapp'), message: fd.get('message') })
    }).then(function () { e.target.reset(); showToast818('Pesan konsultasi tersimpan di database!'); });
});
</script>
@endpush
