<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak ID Card Atlet — 818project</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { background: #0f172a; color: #e2e8f0; font-family: system-ui, -apple-system, sans-serif; }
        .id-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
            gap: 18px;
        }
        .id-card {
            background: #ffffff;
            color: #0f172a;
            border-radius: 14px;
            overflow: hidden;
            border: 2px solid #cbd5e1;
            box-shadow: 0 10px 25px rgba(0,0,0,0.35);
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .id-card-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #b91c1c 100%);
            color: #fff;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .id-card-header img {
            width: 38px; height: 38px; object-fit: contain; background: rgba(255,255,255,0.95); border-radius: 8px; padding: 3px;
        }
        .id-photo {
            width: 78px; height: 96px; border-radius: 10px; object-fit: cover;
            border: 2px solid #e2e8f0; background: #f1f5f9;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 1.5rem; color: #475569; flex-shrink: 0;
        }
        .qr-box {
            width: 82px; height: 82px; padding: 4px; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        @media print {
            body { background: #fff !important; color: #000 !important; }
            .no-print { display: none !important; }
            .id-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .id-card { box-shadow: none !important; border: 1.5px solid #94a3b8 !important; }
        }
    </style>
</head>
<body class="p-3 p-md-4">
    <div class="container-fluid" style="max-width: 1200px;">
        <div class="no-print d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 p-3 rounded-4 bg-dark border border-secondary">
            <div>
                <h4 class="mb-0 fw-bold text-white"><i class="fa-solid fa-id-card text-warning me-2"></i>Cetak ID Card &amp; QR Atlet ({{ $athletes->count() }} Kartu)</h4>
                <div class="small text-secondary">Gunakan kertas A4 portrait untuk mencetak 4–6 kartu per halaman.</div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fa-solid fa-arrow-left me-1"></i>Kembali ke Dashboard</a>
                <button type="button" onclick="window.print()" class="btn btn-danger btn-sm rounded-pill px-4 fw-bold"><i class="fa-solid fa-print me-1"></i>Cetak / Simpan PDF</button>
            </div>
        </div>

        @if ($athletes->isEmpty())
            <div class="alert alert-warning">Belum ada data atlet untuk dicetak ID Card-nya.</div>
        @else
            <div class="id-grid">
                @foreach ($athletes as $a)
                    @php
                        $photo = $a->docs['photo'] ?? null;
                        $initials = collect(explode(' ', trim($a->name)))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('');
                        $isVerified = $a->status === 'Terverifikasi';
                        $isLunas = $a->payment_status === 'Lunas';
                    @endphp
                    <div class="id-card">
                        <div class="id-card-header">
                            <img src="{{ asset('assets/img/logo-818project.png') }}" alt="818project">
                            <div class="min-w-0">
                                <div style="font-size:0.65rem;letter-spacing:0.6px;opacity:0.85;font-weight:700;">ATLET PASS · 818PROJECT</div>
                                <div class="fw-bold text-truncate" style="font-size:0.82rem;">{{ $a->event_name }}</div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="d-flex gap-3 align-items-start mb-3">
                                @if ($photo)
                                    <img src="{{ asset($photo) }}" alt="{{ $a->name }}" class="id-photo">
                                @else
                                    <div class="id-photo">{{ $initials ?: '818' }}</div>
                                @endif
                                <div class="min-w-0 flex-grow-1">
                                    <div class="fw-bold" style="font-size:0.95rem;line-height:1.2;">{{ $a->name }}</div>
                                    <div class="text-primary fw-semibold mt-1" style="font-size:0.78rem;">{{ $a->contingent }}</div>
                                    @if ($a->school)
                                        <div class="text-muted" style="font-size:0.72rem;">{{ $a->school }}</div>
                                    @endif
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        <span class="badge bg-dark" style="font-size:0.68rem;">{{ $a->jenjang }}</span>
                                        <span class="badge {{ $a->gender === 'Putri' ? 'bg-danger' : 'bg-primary' }}" style="font-size:0.68rem;">{{ $a->gender }}</span>
                                        <span class="badge {{ strtoupper((string)$a->competition_type) === 'PRESTASI' ? 'bg-danger' : 'bg-info text-dark' }}" style="font-size:0.68rem;">{{ $a->competition_type ?: 'PEMASALAN' }}</span>
                                        @if ($a->height)<span class="badge bg-secondary" style="font-size:0.68rem;">{{ $a->height }}</span>@endif
                                        @if ($a->weight)<span class="badge bg-secondary" style="font-size:0.68rem;">{{ $a->weight }}</span>@endif
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
                                <div class="min-w-0">
                                    <div class="text-muted" style="font-size:0.66rem;font-weight:700;">KATEGORI &amp; KELAS</div>
                                    <div class="fw-bold text-dark" style="font-size:0.82rem;">{{ $a->category }}</div>
                                    <div class="text-secondary" style="font-size:0.76rem;">{{ $a->class_name }}</div>
                                    <div class="mt-2 d-flex flex-wrap gap-1">
                                        <span class="badge {{ $isVerified ? 'bg-success' : 'bg-warning text-dark' }}" style="font-size:0.66rem;">{{ $a->status }}</span>
                                        <span class="badge {{ $isLunas ? 'bg-success' : 'bg-danger' }}" style="font-size:0.66rem;">{{ $a->payment_status ?: 'Belum Bayar' }}</span>
                                    </div>
                                    <div class="font-monospace fw-bold mt-1" style="font-size:0.74rem;color:#1e3a8a;">{{ $a->qr_code }}</div>
                                </div>
                                <div class="qr-box" data-qr="{{ $a->qr_code }}|{{ $a->name }}|{{ $a->contingent }}"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        document.querySelectorAll('.qr-box[data-qr]').forEach(function (el) {
            if (typeof QRCode !== 'undefined') {
                new QRCode(el, {
                    text: el.getAttribute('data-qr'),
                    width: 72,
                    height: 72,
                    correctLevel: QRCode.CorrectLevel.M
                });
            } else {
                el.textContent = el.getAttribute('data-qr').split('|')[0];
            }
        });
    </script>
</body>
</html>
