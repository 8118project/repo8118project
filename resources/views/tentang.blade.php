@extends('layouts.app')
@section('title', 'Tentang 818project')

@section('content')
<section class="py-5">
    <div class="container-1440">
        <div class="row g-4 g-lg-5 align-items-start">
            <div class="col-lg-7">
                <h1 class="font-combat display-3 mb-3" style="color: var(--text-primary); line-height: 0.98;">
                    INFRASTRUKTUR DIGITAL SCORING &amp; VAR PENCAK SILAT
                </h1>
                <p class="text-muted-custom mb-4" style="font-size: 1.05rem; line-height: 1.7; max-width: 60ch;">
                    <strong>818project Pencak Silat Scoring dan VAR</strong> menghadirkan perangkat lunak penilaian digital, sistem VAR 4-kamera, dan portal manajemen kejuaraan yang terhubung langsung dengan jaringan lokal GOR serta tim operator berpengalaman.
                </p>

                <div class="bento-card p-4">
                    <h2 class="font-display fw-bold fs-5 mb-3" style="color: var(--text-primary);">Kontak Resmi &amp; Kanal Media</h2>
                    <ul class="list-unstyled mb-0 d-flex flex-column gap-3" style="font-size: 0.95rem;">
                        <li class="d-flex align-items-start gap-3">
                            <i class="fa-solid fa-location-dot text-crimson mt-1" aria-hidden="true"></i>
                            <span class="text-muted-custom">{{ config('silat.address') }}</span>
                        </li>
                        <li class="d-flex align-items-center gap-3">
                            <i class="fa-brands fa-whatsapp text-success" aria-hidden="true"></i>
                            <a href="https://wa.me/{{ config('silat.wa') }}" target="_blank" rel="noopener" class="text-reset text-decoration-none fw-semibold">{{ config('silat.phone') }}</a>
                        </li>
                        <li class="d-flex align-items-center gap-3">
                            <i class="fa-solid fa-envelope text-gold" aria-hidden="true"></i>
                            <a href="mailto:{{ config('silat.email') }}" class="text-reset text-decoration-none">{{ config('silat.email') }}</a>
                        </li>
                        <li class="d-flex align-items-center gap-3">
                            <i class="fa-brands fa-instagram" style="color:#f472b6;" aria-hidden="true"></i>
                            <a href="{{ config('silat.ig_url') }}" target="_blank" rel="noopener" class="text-reset text-decoration-none">{{ config('silat.ig') }}</a>
                        </li>
                        <li class="d-flex align-items-center gap-3">
                            <i class="fa-brands fa-youtube text-danger" aria-hidden="true"></i>
                            <a href="{{ config('silat.youtube_url') }}" target="_blank" rel="noopener" class="text-reset text-decoration-none">{{ config('silat.youtube') }}</a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="bento-card p-4 p-lg-4">
                    <h2 class="font-display fw-bold fs-4 mb-1" style="color: var(--text-primary);">Hubungi Tim 818project</h2>
                    <p class="small text-muted-custom mb-4">Kirim detail rencana kejuaraan Anda untuk estimasi perangkat dan jadwal tim onsite.</p>

                    <form id="contactForm818" class="d-grid gap-3">
                        <div>
                            <label for="contactName" class="form-label small fw-semibold mb-1">Nama Panitia / Instansi</label>
                            <input type="text" id="contactName" name="name" required class="form-control" placeholder="Contoh: IPSI Kota Surabaya">
                        </div>
                        <div>
                            <label for="contactWa" class="form-label small fw-semibold mb-1">Nomor WhatsApp</label>
                            <input type="tel" id="contactWa" name="whatsapp" required class="form-control" placeholder="08xxxxxxxxxx">
                        </div>
                        <div>
                            <label for="contactMsg" class="form-label small fw-semibold mb-1">Rencana Kejuaraan</label>
                            <textarea id="contactMsg" name="message" rows="4" required class="form-control" placeholder="Tuliskan tanggal pelaksanaan, jumlah gelanggang, dan estimasi peserta..."></textarea>
                        </div>
                        <div id="contactFormError" class="small text-danger d-none" role="alert"></div>
                        <button type="submit" id="contactSubmitBtn" class="btn btn-crimson rounded-3 py-2 fw-semibold">
                            Kirim Konsultasi
                        </button>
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
    var form = this;
    var btn = document.getElementById('contactSubmitBtn');
    var errEl = document.getElementById('contactFormError');
    errEl.classList.add('d-none');
    btn.disabled = true;
    btn.textContent = 'Mengirim...';

    var fd = new FormData(form);
    fetch((window.APP_BASE_URL || '') + '/api/v1/contact', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ name: fd.get('name'), whatsapp: fd.get('whatsapp'), message: fd.get('message') })
    })
    .then(function (res) {
        if (!res.ok) throw new Error('Gagal mengirim pesan. Periksa isian Anda atau hubungi via WhatsApp.');
        form.reset();
        showToast818('Pesan konsultasi berhasil dikirim. Tim 818project akan segera menghubungi Anda.');
    })
    .catch(function (err) {
        errEl.textContent = err.message || 'Terjadi gangguan jaringan. Silakan coba lagi.';
        errEl.classList.remove('d-none');
    })
    .finally(function () {
        btn.disabled = false;
        btn.textContent = 'Kirim Konsultasi';
    });
});
</script>
@endpush
