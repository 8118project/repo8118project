@extends('layouts.app')
@section('title', 'Tentang 818project')

@section('content')
<section class="py-5">
    <div class="container-1440">
        <div class="row g-4 g-lg-5 align-items-start">
            <div class="col-lg-7">
                <div class="section-kicker mb-2"><i class="fa-solid fa-shield-halved text-crimson" aria-hidden="true"></i>PENCAK SILAT SCORING SYSTEM &middot; VIDEO ASSISTANT REFEREE (VAR) &middot; BROADCASTING / STREAMING</div>
                <h1 class="font-combat display-3 mb-3" style="color: var(--text-primary); line-height: 0.98;">
                    INFRASTRUKTUR DIGITAL SCORING &amp; VAR PENCAK SILAT
                </h1>
                <p class="text-muted-custom mb-2" style="font-size: 1.03rem; line-height: 1.65; max-width: 58ch; text-align: justify; hyphens: auto;">
                    <strong>Digital Scoring System</strong> adalah hardware dan software aplikasi pertandingan <strong>Pencak Silat</strong> yang menggantikan pencatatan kertas manual juri dengan <strong>Gadget Tablet berbasis aplikasi</strong> serta papan skor penonton di <strong>layar LCD atau proyektor</strong> secara real-time.
                </p>
                <p class="text-muted-custom mb-3" style="font-size: 0.98rem; line-height: 1.65; max-width: 58ch; text-align: justify; hyphens: auto;">
                    Dirancang untuk meningkatkan profesionalitas dan objektivitas seluruh perangkat pertandingan pada kategori <strong>Tanding</strong> maupun <strong>Jurus TGR</strong>.
                </p>
                <p class="text-muted-custom mb-4" style="font-size: 0.97rem; line-height: 1.68; max-width: 58ch; text-align: justify; hyphens: auto;">
                    Mengacu penuh pada standar <strong>PB IPSI (Peraturan Munas IPSI, Peraturan Pertandingan 2022, dan revisi terakhir 2025)</strong> dengan sinkronisasi data atlet, wasit, dan juri real-time melalui server intranet maupun internet serta riwayat skor tersimpan rapi di database.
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
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <a href="https://wa.me/{{ config('silat.wa') }}" target="_blank" rel="noopener" class="text-reset text-decoration-none fw-semibold">{{ config('silat.phone') }}</a>
                                <span class="text-muted-custom">/</span>
                                <a href="https://wa.me/{{ config('silat.wa_2') }}" target="_blank" rel="noopener" class="text-reset text-decoration-none fw-semibold">{{ config('silat.phone_2') }}</a>
                            </div>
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
                <div class="auth-brutal-card p-4">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <span class="font-mono text-gold fw-bold" style="font-size:0.7rem;letter-spacing:0.1em;">
                            <i class="fa-solid fa-headset me-1" aria-hidden="true"></i>KONSULTASI &amp; ESTIMASI
                        </span>
                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 font-mono" style="font-size:0.68rem;">RESPON CEPAT WA</span>
                    </div>
                    <h2 class="font-combat fs-2 mb-1" style="color: var(--text-primary); line-height: 1;">HUBUNGI TIM 818PROJECT</h2>
                    <p class="small text-muted-custom mb-3">Isi detail rencana kejuaraan Anda — otomatis tersimpan &amp; langsung terhubung ke WhatsApp Tim 818project.</p>

                    <form id="contactForm818" class="d-grid gap-3">
                        <div>
                            <label class="form-label small fw-semibold mb-1 d-block">Layanan yang Dibutuhkan</label>
                            <div class="row row-cols-2 g-2">
                                @foreach (['Digital Scoring', 'VAR 4-Kamera', 'Live Streaming', 'Pendaftaran Event', 'Sponsorship', 'Event Organizer'] as $idx => $svc)
                                    <div class="col">
                                        <label class="d-flex align-items-center gap-2 px-2 py-2 rounded-2 small w-100 h-100" style="background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.14);cursor:pointer;">
                                            <input type="checkbox" name="services[]" value="{{ $svc }}" class="form-check-input m-0 flex-shrink-0" {{ $idx < 2 ? 'checked' : '' }}>
                                            <span class="text-truncate">{{ $svc }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label for="contactName" class="form-label small fw-semibold mb-1">Nama Panitia / Instansi / Nama Event</label>
                            <input type="text" id="contactName" name="name" required class="form-control auth-input" placeholder="Contoh: IPSI Kota Surabaya / Piala Walikota 2026">
                        </div>

                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label for="contactWa" class="form-label small fw-semibold mb-1">Nomor WhatsApp</label>
                                <input type="tel" id="contactWa" name="whatsapp" required class="form-control auth-input" placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="col-sm-6">
                                <label for="contactArenas" class="form-label small fw-semibold mb-1">Rencana Jml. Gelanggang</label>
                                <select id="contactArenas" name="arenas" class="form-select auth-input">
                                    <option value="2 Gelanggang">2 Gelanggang</option>
                                    <option value="3 Gelanggang" selected>3 Gelanggang</option>
                                    <option value="4 Gelanggang">4 Gelanggang</option>
                                    <option value="5+ Gelanggang">5+ Gelanggang</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="contactMsg" class="form-label small fw-semibold mb-1">Rencana Kejuaraan (Tanggal, Lokasi &amp; Estimasi Atlet)</label>
                            <textarea id="contactMsg" name="message" rows="3" required class="form-control auth-input" placeholder="Contoh: 18–20 Des 2026 di GOR Jatidiri, estimasi ±1.000 peserta..."></textarea>
                        </div>

                        <div id="contactFormError" class="small text-danger d-none" role="alert"></div>

                        <button type="submit" id="contactSubmitBtn" class="btn btn-brutal-crimson py-2-5">
                            <i class="fa-brands fa-whatsapp me-2" aria-hidden="true"></i>KIRIM &amp; LANJUT KE WHATSAPP
                        </button>

                        <div class="text-center small text-muted-custom">
                            Atau hubungi langsung:
                            <a href="https://wa.me/{{ config('silat.wa') }}" target="_blank" rel="noopener" class="text-crimson fw-semibold text-decoration-none">{{ config('silat.phone') }}</a>
                            &middot;
                            <a href="https://wa.me/{{ config('silat.wa_2') }}" target="_blank" rel="noopener" class="text-crimson fw-semibold text-decoration-none">{{ config('silat.phone_2') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- PROLOG MODUL SOFTWARE, KUALIFIKASI MULTI-EVENT & PERANGKAT HARDWARE -->
        <div class="row g-4 mt-4" id="kualifikasi">
            <!-- Dukungan Software Tanding & TGR -->
            <div class="col-lg-6">
                <div class="bento-card p-4 h-100">
                    <div class="section-kicker mb-2"><i class="fa-solid fa-laptop-code text-crimson" aria-hidden="true"></i>DUKUNGAN SOFTWARE</div>
                    <h2 class="font-combat fs-2 mb-3" style="color: var(--text-primary);">KATEGORI TANDING &amp; SENI TGR</h2>
                    <div class="row g-3 small">
                        <div class="col-sm-6">
                            <div class="p-3 rounded-3 h-100" style="background: var(--bg-subtle); border: 1px solid var(--border-hairline);">
                                <div class="font-mono fw-bold text-crimson mb-2">KATEGORI TANDING</div>
                                <ul class="list-unstyled text-muted-custom mb-0 d-grid gap-2">
                                    <li><i class="fa-solid fa-check text-success me-2" aria-hidden="true"></i><strong>Timer:</strong> Start/stop waktu bersih maupun waktu kotor.</li>
                                    <li><i class="fa-solid fa-check text-success me-2" aria-hidden="true"></i><strong>Display Screen:</strong> Nama pesilat, kontingen, kelas, gender, partai, babak &amp; skor 3/4/6 juri real-time.</li>
                                    <li><i class="fa-solid fa-check text-success me-2" aria-hidden="true"></i><strong>Monitor Dewan Juri:</strong> Detail nilai, penalti real-time &amp; rekapitulasi format <strong>PDF</strong>.</li>
                                    <li><i class="fa-solid fa-check text-success me-2" aria-hidden="true"></i><strong>Input Poin Juri:</strong> Pukulan, tendangan, lengkap tombol hapus/koreksi.</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 rounded-3 h-100" style="background: var(--bg-subtle); border: 1px solid var(--border-hairline);">
                                <div class="font-mono fw-bold text-gold mb-2">KATEGORI SENI TGR (4/6 JURI)</div>
                                <ul class="list-unstyled text-muted-custom mb-0 d-grid gap-2">
                                    <li><i class="fa-solid fa-check text-success me-2" aria-hidden="true"></i><strong>Jurus Lengkap:</strong> Tunggal, Ganda/Tunggal Bebas, dan Beregu.</li>
                                    <li><i class="fa-solid fa-check text-success me-2" aria-hidden="true"></i><strong>Timer &amp; Display Screen TGR:</strong> Tampilan penilaian real-time di layar arena.</li>
                                    <li><i class="fa-solid fa-check text-success me-2" aria-hidden="true"></i><strong>Monitor Dewan TGR:</strong> Detail nilai, penalti &amp; rekap PDF.</li>
                                    <li><i class="fa-solid fa-check text-success me-2" aria-hidden="true"></i><strong>Page Juri &amp; Result Ranking:</strong> Rekapitulasi peringkat TGR otomatis.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Paket Perangkat Hardware 1 Gelanggang -->
            <div class="col-lg-6">
                <div class="bento-card p-4 h-100">
                    <div class="section-kicker mb-2"><i class="fa-solid fa-microchip text-info" aria-hidden="true"></i>SPESIFIKASI ARENA</div>
                    <h2 class="font-combat fs-2 mb-3" style="color: var(--text-primary);">PERANGKAT HARDWARE PER 1 GELANGGANG</h2>
                    <div class="table-responsive">
                        <table class="table table-818 align-middle mb-2 small tabular-nums">
                            <thead>
                                <tr>
                                    <th>Perangkat</th>
                                    <th class="text-center" style="width:76px;">Jumlah</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td class="fw-semibold">Tablet</td><td class="text-center font-mono fw-bold text-gold">7</td><td class="text-muted-custom">3 juri tanding / 4–6 juri jurus, 1 timer, 1 dewan wasit</td></tr>
                                <tr><td class="fw-semibold">Monitor Portable</td><td class="text-center font-mono fw-bold">1</td><td class="text-muted-custom">Monitor Ketua Pertandingan</td></tr>
                                <tr><td class="fw-semibold">Laptop Server</td><td class="text-center font-mono fw-bold">1</td><td class="text-muted-custom">Server application (Tanding &amp; Jurus)</td></tr>
                                <tr><td class="fw-semibold">TV Android 43&quot; + Tripod</td><td class="text-center font-mono fw-bold">1</td><td class="text-muted-custom">Display nilai penonton real-time</td></tr>
                                <tr><td class="fw-semibold">Router Wireless</td><td class="text-center font-mono fw-bold">1</td><td class="text-muted-custom">Jaringan intranet nirkabel</td></tr>
                                <tr><td class="fw-semibold">Pengkabelan &amp; Kelistrikan</td><td class="text-center font-mono fw-bold">1 set</td><td class="text-muted-custom">Termasuk lampu babak/timer &amp; lampu Ketua Pertandingan</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Rekam Jejak Kualifikasi Multi-Event Resmi -->
            <div class="col-12">
                <div class="bento-card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                        <div>
                            <div class="section-kicker mb-1"><i class="fa-solid fa-trophy text-gold" aria-hidden="true"></i>KUALIFIKASI &amp; REKAM JEJAK RESMI</div>
                            <h2 class="font-combat fs-2 mb-0" style="color: var(--text-primary);">PORTFOLIO MULTI-EVENT DIGITAL SCORING &amp; VAR (2018–2025)</h2>
                        </div>
                        <span class="bento-metric-pill">PENGPROV IPSI JAWA TENGAH</span>
                    </div>
                    <div class="row g-3 small">
                        <div class="col-md-4">
                            <div class="p-3 rounded-3 h-100" style="background: var(--bg-subtle); border: 1px solid var(--border-hairline);">
                                <div class="font-mono fw-bold text-crimson mb-2">MULTI-EVENT 2025 (SCORING &amp; VAR)</div>
                                <ul class="list-unstyled text-muted-custom mb-0 d-grid gap-1">
                                    <li>&bull; BK Porprov Jawa Tengah 2025</li>
                                    <li>&bull; PON Bela Diri Kudus Jawa Tengah 2025</li>
                                    <li>&bull; POMNAS 2025 (UMS Surakarta)</li>
                                    <li>&bull; Porprov Provinsi Bali 2025</li>
                                    <li>&bull; Kejurnas Remaja 2025 (Padepokan TMII)</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded-3 h-100" style="background: var(--bg-subtle); border: 1px solid var(--border-hairline);">
                                <div class="font-mono fw-bold text-gold mb-2">MULTI-EVENT 2024 (SCORING &amp; VAR)</div>
                                <ul class="list-unstyled text-muted-custom mb-0 d-grid gap-1">
                                    <li>&bull; PON Pencak Silat Aceh–Sumut, Medan 2024</li>
                                    <li>&bull; Prapopnas Kemenpora Zona II 2024, Surakarta</li>
                                    <li>&bull; Prapopnas Kemenpora Zona III 2024, Surakarta</li>
                                    <li>&bull; Kejurnas Remaja PB IPSI Semarang 2024</li>
                                    <li>&bull; POPDA Jawa Tengah, Semarang 2024</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded-3 h-100" style="background: var(--bg-subtle); border: 1px solid var(--border-hairline);">
                                <div class="font-mono fw-bold text-info mb-2">MULTI-EVENT 2018–2023</div>
                                <ul class="list-unstyled text-muted-custom mb-0 d-grid gap-1">
                                    <li>&bull; Kejurnas PPLP Sulteng, Palu 2023</li>
                                    <li>&bull; Babak Kualifikasi PON / Kejurnas IPSI Surakarta 2023</li>
                                    <li>&bull; Porprov Jateng Rembang 2023 &amp; Piala KASAD Bandung 2023</li>
                                    <li>&bull; POMNAS Sumatera Barat Padang 2022 &amp; Indonesia Open TMII 2022</li>
                                    <li>&bull; ASG ASEAN School Games Semarang 2019 &amp; Porprov Surakarta 2018</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rekam Jejak Arsip Event Terlaksana Tahun 2026 (Dinamis dari Database) -->
            @if (isset($events2026) && $events2026->count() > 0)
            <div class="col-12" id="rekam-event-2026">
                <div class="bento-card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                        <div>
                            <div class="section-kicker mb-1"><i class="fa-solid fa-calendar-check text-success" aria-hidden="true"></i>ARSIP KEJUARAAN TERLAKSANA 2026</div>
                            <h2 class="font-combat fs-2 mb-0" style="color: var(--text-primary);">REKAM JEJAK SEBAGIAN EVENT TAHUN 2026 ({{ $events2026->count() }} EVENT)</h2>
                        </div>
                        <a href="{{ route('live-schedule') }}" class="btn btn-outline-light-custom btn-sm rounded-3 px-3">Lihat Semua History &rarr;</a>
                    </div>
                    <div class="poster-event-grid">
                        @foreach ($events2026 as $ev)
                            @include('partials.event-poster-card', [
                                'ev' => $ev,
                                'showStats' => true,
                                'cta' => 'LIHAT REKAP & ARSIP',
                            ])
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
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
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>MENGIRIM...';

    var fd = new FormData(form);
    var services = fd.getAll('services[]').join(', ') || 'Digital Scoring & VAR';
    var arenas = fd.get('arenas') || '3 Gelanggang';
    var name = (fd.get('name') || '').trim();
    var wa = (fd.get('whatsapp') || '').trim();
    var msg = (fd.get('message') || '').trim();
    var fullMessage = '[' + services + ' | ' + arenas + '] ' + msg;

    var waText = 'Halo Tim 818project, saya ingin konsultasi kejuaraan:\n' +
        '• Panitia/Instansi/Event: ' + name + '\n' +
        '• No. WA: ' + wa + '\n' +
        '• Layanan: ' + services + '\n' +
        '• Rencana Jml. Gelanggang: ' + arenas + '\n' +
        '• Detail Rencana: ' + msg;
    var waUrl = 'https://wa.me/' + @json(config('silat.wa')) + '?text=' + encodeURIComponent(waText);

    fetch((window.APP_BASE_URL || '') + '/api/v1/contact', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ name: name, whatsapp: wa, message: fullMessage })
    })
    .then(function (res) {
        if (!res.ok) throw new Error('Gagal menyimpan pesan. Mengalihkan langsung ke WhatsApp...');
        form.reset();
        if (typeof showToast818 === 'function') {
            showToast818('Konsultasi tersimpan! Membuka WhatsApp Tim 818project...');
        }
        window.open(waUrl, '_blank', 'noopener');
    })
    .catch(function (err) {
        errEl.textContent = err.message || 'Terjadi gangguan jaringan. Silakan lanjut via WhatsApp.';
        errEl.classList.remove('d-none');
        window.open(waUrl, '_blank', 'noopener');
    })
    .finally(function () {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-brands fa-whatsapp me-2" aria-hidden="true"></i>KIRIM &amp; LANJUT KE WHATSAPP';
    });
});
</script>
@endpush
